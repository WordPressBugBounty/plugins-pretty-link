<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

/**
 * Site owner's choices for the AI (MCP) settings tab: a read-only mode and
 * a list of switched-off switches. A switch is an ability's family (see
 * {@see Ability::withFamily()}) or, for an ability without one, the ability
 * itself. Stores what's off rather than what's on, so switches added later
 * (by an update or an add-on) start on, except the ones in
 * {@see self::DEFAULT_OFF}, which stay off until the site owner turns them on.
 * Read-only mode is on until the site owner turns it off, so nothing can
 * change links until someone decides it may.
 */
final class Settings
{
    public const OPTION = 'prli_mcp_settings';

    /**
     * Switches that start off: changing site-wide settings is a bigger step
     * than managing links, so it needs its own decision.
     */
    public const DEFAULT_OFF = [Ability::PREFIX . 'family-change-settings'];

    /**
     * Current settings.
     *
     * @return array{read_only: bool, disabled: string[]}
     */
    public static function get(): array
    {
        $stored = get_option(self::OPTION, []);
        $stored = is_array($stored) ? $stored : [];
        return [
            'read_only' => array_key_exists('read_only', $stored) ? (bool) $stored['read_only'] : true,
            'disabled'  => array_values(array_unique(array_merge(
                self::names($stored['disabled'] ?? []),
                array_diff(self::DEFAULT_OFF, self::names($stored['enabled'] ?? []))
            ))),
        ];
    }

    /**
     * Save settings. Keys left out keep their current value.
     *
     * @param array<string, mixed> $values `read_only` and/or `disabled`.
     *
     * @return void
     */
    public static function save(array $values): void
    {
        $settings = self::get();
        if (array_key_exists('read_only', $values)) {
            $settings['read_only'] = (bool) $values['read_only'];
        }
        if (array_key_exists('disabled', $values)) {
            $settings['disabled'] = self::names($values['disabled']);
        }
        // Default-off switches are stored as the ones turned on.
        update_option(self::OPTION, [
            'read_only' => $settings['read_only'],
            'disabled'  => array_values(array_diff($settings['disabled'], self::DEFAULT_OFF)),
            'enabled'   => array_values(array_diff(self::DEFAULT_OFF, $settings['disabled'])),
        ], false);
    }

    /**
     * Whether an ability may run.
     *
     * @param string  $switch   The ability's switch: its family, or its own name.
     * @param boolean $readonly Whether the ability only reads data.
     *
     * @return boolean
     */
    public static function allows(string $switch, bool $readonly): bool
    {
        return self::blockReason($switch, $readonly) === '';
    }

    /**
     * Why an ability can't run: `disabled` (its switch is off on the tab),
     * `read_only` (a write ability while read-only mode is on), or '' when
     * it can.
     *
     * @param string  $switch   The ability's switch: its family, or its own name.
     * @param boolean $readonly Whether the ability only reads data.
     *
     * @return string
     */
    public static function blockReason(string $switch, bool $readonly): string
    {
        $settings = self::get();
        if (in_array($switch, $settings['disabled'], true)) {
            return 'disabled';
        }
        if ($settings['read_only'] && !$readonly) {
            return 'read_only';
        }
        return '';
    }

    /**
     * Keep only well-formed switch names.
     *
     * @param mixed $raw Submitted list.
     *
     * @return string[]
     */
    private static function names($raw): array
    {
        $names = [];
        foreach ((array) $raw as $name) {
            if (is_string($name) && preg_match('#^[a-z0-9-]+/[a-z0-9-]+$#', $name) === 1) {
                $names[] = $name;
            }
        }
        return array_values(array_unique($names));
    }
}
