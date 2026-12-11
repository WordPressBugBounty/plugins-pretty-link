<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use WP_Error;

/**
 * Site-wide settings that AI assistants can read and change through the
 * `get-settings` and `update-settings` abilities.
 *
 * Lite registers its own settings; Pro and add-ons add theirs from the
 * `prli_register_settings` action. Every setting declares a JSON schema
 * and a risk level, and goes through the same checks: values are validated
 * against the schema, a risky change is refused until the user has OK'd
 * it, and a call that fails part-way puts back what it already changed.
 * Anything secret (license or API keys, payment credentials) is simply
 * never registered.
 *
 * @api
 */
final class SettingsRegistry
{
    /**
     * Changing it can't break anything that already exists (defaults for
     * new links, display options and the like).
     *
     * @api
     */
    public const SAFE = 'safe';

    /**
     * Changing it can break shared links, delete data, stop tracking or
     * change who has access, so the user has to OK it first.
     *
     * @api
     */
    public const RISKY = 'risky';

    /**
     * Registered settings, keyed by setting key.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $settings = [];

    /**
     * The registry for this request, built on first use.
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * The registry with every plugin's settings registered.
     *
     * @return self
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
            /**
             * Action: prli_register_settings
             *
             * Register site-wide settings that AI assistants may read and
             * change, with {@see SettingsRegistry::add()}. Only fires on
             * Pretty Links versions that have the registry, so extensions
             * can hook it unconditionally.
             *
             * @api
             *
             * @param SettingsRegistry $registry The registry.
             */
            do_action('prli_register_settings', self::$instance);
        }
        return self::$instance;
    }

    /**
     * Forget the built registry, so the next {@see self::instance()} call
     * collects the settings again. For tests.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * Register a setting.
     *
     * @api
     *
     * @param string               $key Unique key, e.g. `link_nofollow`; extensions should prefix
     *                                  theirs. The first registration of a key wins.
     * @param array<string, mixed> $def {
     *     @type string   $label       Short label, as on the Options screen.
     *     @type string   $description What it does, written for an AI agent.
     *     @type string   $group       Product it belongs to, e.g. "Pretty Links" or an add-on's name.
     *     @type array    $schema      JSON schema for the value (type, enum, minimum, maximum…).
     *     @type string   $risk        {@see self::SAFE} or {@see self::RISKY}.
     *     @type string   $risk_note   For risky settings: what can go wrong, told to the user before they OK it.
     *     @type callable $risky_when  For risky settings where only some changes are risky:
     *                                 receives (old, new) and returns whether this change is.
     *                                 Without it, every change to a risky setting is.
     *     @type callable $get         Returns the current value.
     *     @type callable $set         Receives the new value; returns true or a WP_Error.
     * }
     *
     * @return void
     */
    public function add(string $key, array $def): void
    {
        if (isset($this->settings[$key])) {
            return;
        }
        $this->settings[$key] = [
            'label'       => (string) ($def['label'] ?? $key),
            'description' => (string) ($def['description'] ?? ''),
            'group'       => (string) ($def['group'] ?? ''),
            'schema'      => (array) ($def['schema'] ?? ['type' => 'string']),
            'risk'        => ($def['risk'] ?? self::SAFE) === self::RISKY ? self::RISKY : self::SAFE,
            'risk_note'   => (string) ($def['risk_note'] ?? ''),
            'risky_when'  => is_callable($def['risky_when'] ?? null) ? $def['risky_when'] : null,
            'get'         => $def['get'],
            'set'         => $def['set'],
        ];
    }

    /**
     * Every setting with its current value, optionally narrowed to some
     * groups or keys.
     *
     * @param string[] $groups Only these groups (case-insensitive); empty for all.
     * @param string[] $keys   Only these keys; empty for all.
     *
     * @return list<array<string, mixed>>
     */
    public function describe(array $groups = [], array $keys = []): array
    {
        $groups = array_map('strtolower', $groups);
        $out    = [];
        foreach ($this->settings as $key => $setting) {
            if (($groups !== [] && !in_array(strtolower($setting['group']), $groups, true))
                || ($keys !== [] && !in_array($key, $keys, true))
            ) {
                continue;
            }
            $row = [
                'key'         => $key,
                'group'       => $setting['group'],
                'label'       => $setting['label'],
                'description' => $setting['description'],
                'value'       => $this->current($key),
                'schema'      => $setting['schema'],
                'risky'       => $setting['risk'] === self::RISKY,
            ];
            if ($row['risky']) {
                $row['risk_note'] = $setting['risk_note'];
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * A setting's current value, as its schema's type: older installs can
     * store booleans and numbers as strings ('1', '').
     *
     * @param string $key Setting key.
     *
     * @return mixed
     */
    private function current(string $key)
    {
        $value = call_user_func($this->settings[$key]['get']);
        switch ($this->settings[$key]['schema']['type'] ?? '') {
            case 'boolean':
                return (bool) $value;
            case 'integer':
                return (int) $value;
            default:
                return $value;
        }
    }

    /**
     * Change some settings in one go.
     *
     * Every value is checked first, and nothing is saved if one is invalid
     * or a risky change hasn't been OK'd. If saving fails part-way, the
     * settings already changed are put back.
     *
     * @param array<string, mixed> $values       New values keyed by setting key.
     * @param boolean              $confirmRisky The user has OK'd the risky changes.
     *
     * @return array<string, mixed>|WP_Error
     */
    public function update(array $values, bool $confirmRisky)
    {
        if ($values === []) {
            return new WP_Error('pretty_links_no_settings', __('Pass the settings to change, keyed by setting key. Use get-settings to see them.', 'pretty-link'));
        }

        $unknown = array_diff(array_keys($values), array_keys($this->settings));
        if ($unknown !== []) {
            return new WP_Error(
                'pretty_links_unknown_setting',
                sprintf(
                    // translators: %s: comma-separated setting keys.
                    __('Unknown setting: %s. Use get-settings to see the keys that can be changed.', 'pretty-link'),
                    implode(', ', $unknown)
                )
            );
        }

        $changes = [];
        foreach ($values as $key => $value) {
            $setting = $this->settings[$key];
            $valid   = rest_validate_value_from_schema($value, $setting['schema'], $key);
            if (is_wp_error($valid)) {
                return new WP_Error('pretty_links_invalid_setting', $valid->get_error_message());
            }
            $value = rest_sanitize_value_from_schema($value, $setting['schema'], $key);
            $old   = $this->current($key);
            if ($value === $old) {
                continue;
            }
            $changes[$key] = [
                'old' => $old,
                'new' => $value,
            ];
        }

        if ($changes === []) {
            return [
                'changed' => [],
                'note'    => __('Those settings already had those values, so nothing changed.', 'pretty-link'),
            ];
        }

        $risky = [];
        foreach ($changes as $key => $change) {
            $setting = $this->settings[$key];
            if ($setting['risk'] === self::RISKY
                && ($setting['risky_when'] === null || call_user_func($setting['risky_when'], $change['old'], $change['new']))
            ) {
                $risky[] = sprintf('%s: %s', $setting['label'], $setting['risk_note']);
            }
        }
        if ($risky !== [] && !$confirmRisky) {
            return new WP_Error(
                'pretty_links_needs_confirmation',
                sprintf(
                    // translators: %s: list of risky settings and what each change can do.
                    __('Nothing was changed. These changes are risky: %s Tell the user exactly what could happen and ask if they want to go ahead. Only if they agree, call again with confirm_risky: true.', 'pretty-link'),
                    implode(' ', $risky)
                )
            );
        }

        $applied = [];
        foreach ($changes as $key => $change) {
            $result = call_user_func($this->settings[$key]['set'], $change['new']);
            if (is_wp_error($result)) {
                foreach (array_reverse($applied) as $done) {
                    call_user_func($this->settings[$done]['set'], $changes[$done]['old']);
                }
                return new WP_Error(
                    $result->get_error_code(),
                    sprintf(
                        // translators: 1: setting label, 2: error message.
                        __('Couldn\'t change %1$s: %2$s Nothing was changed.', 'pretty-link'),
                        $this->settings[$key]['label'],
                        $result->get_error_message()
                    )
                );
            }
            $applied[] = $key;
        }

        $changed = [];
        $undo    = [];
        foreach ($changes as $key => $change) {
            $changed[]  = [
                'key'   => $key,
                'label' => $this->settings[$key]['label'],
                'old'   => $change['old'],
                'new'   => $change['new'],
            ];
            $undo[$key] = $change['old'];
        }
        return [
            'changed' => $changed,
            'undo'    => [
                'note'     => __('To put these back, call update-settings with these values.', 'pretty-link'),
                'settings' => $undo,
            ],
        ];
    }
}
