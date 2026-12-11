<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use PrettyLinks\Admin\Assets;
use PrettyLinks\Options\Store;
use PrettyLinks\Stripe\Helper as StripeHelper;
use WP_Error;

/**
 * Lite's settings in the {@see SettingsRegistry}. Values are read from the
 * options store and saved through the same REST routes as the Options
 * screen, so side effects (cron, click-data wipes) match a manual save.
 * Internal keys (activation state, bookmarklet token) aren't registered.
 */
final class LiteSettings
{
    /**
     * Click retention windows in days, matching Clicks\Cleaner.
     */
    private const RETENTION_DAYS = [
        '30d'  => 30,
        '90d'  => 90,
        '180d' => 180,
        '1yr'  => 365,
        '2yr'  => 730,
    ];

    /**
     * Register Lite's settings.
     *
     * @param SettingsRegistry $registry The registry.
     *
     * @return void
     */
    public static function register(SettingsRegistry $registry): void
    {
        $group = __('Pretty Links', 'pretty-link');
        $bool  = ['type' => 'boolean'];
        $text  = ['type' => 'string'];

        $simple = [
            'link_redirect_type'           => [
                __('Default redirect', 'pretty-link'),
                __('Redirect type new links get unless one is chosen for the link.', 'pretty-link'),
                [
                    'type' => 'string',
                    'enum' => array_column(Assets::redirectTypes(), 'value'),
                ],
            ],
            'link_nofollow'                => [
                __('Default nofollow', 'pretty-link'),
                __('New links get rel="nofollow". Existing links keep their own setting.', 'pretty-link'),
                $bool,
            ],
            'link_sponsored'               => [
                __('Default sponsored', 'pretty-link'),
                __('New links get rel="sponsored", for paid or affiliate links. Existing links keep their own setting.', 'pretty-link'),
                $bool,
            ],
            'link_track_me'                => [
                __('Track clicks on new links', 'pretty-link'),
                __('Whether new links record clicks. Existing links keep their own setting.', 'pretty-link'),
                $bool,
            ],
            'num_slug_chars'               => [
                __('Slug character count', 'pretty-link'),
                __('How many random characters an auto-generated slug has.', 'pretty-link'),
                [
                    'type'    => 'integer',
                    'minimum' => 2,
                ],
            ],
            'allow_slug_spaces'            => [
                __('Allow spaces in slugs', 'pretty-link'),
                __('Keep spaces in slugs instead of turning them into dashes. Only matters on sites that already have slugs with spaces.', 'pretty-link'),
                $bool,
            ],
            'reserved_slug_patterns'       => [
                __('Reserved slug patterns', 'pretty-link'),
                __('Slugs new links may not use, one per line or comma-separated; * is a wildcard.', 'pretty-link'),
                $text,
            ],
            'reserved_slugs_admins_bypass' => [
                __('Allow admins to bypass reserved slugs', 'pretty-link'),
                __('Administrators can create links with reserved slugs.', 'pretty-link'),
                $bool,
            ],
            'links_first_menu_item'        => [
                __('Make the links list the first menu item', 'pretty-link'),
                __('Clicking Pretty Links in the admin menu opens the links list instead of the Dashboard.', 'pretty-link'),
                $bool,
            ],
            'synchronous_click_tracking'   => [
                __('Record clicks synchronously', 'pretty-link'),
                __('Compatibility mode: save each click before redirecting. Only turn on if clicks go missing.', 'pretty-link'),
                $bool,
            ],
            'anonymize_ips'                => [
                __('Anonymize IP addresses', 'pretty-link'),
                __('Zero the last part of visitor IPs on clicks recorded from now on.', 'pretty-link'),
                $bool,
            ],
            'enable_bot_filter'            => [
                __('Filter bots from click counts', 'pretty-link'),
                __('Leave known crawlers and bots out of click counts from now on.', 'pretty-link'),
                $bool,
            ],
            'bot_patterns'                 => [
                __('Blocked bot user-agent patterns', 'pretty-link'),
                __('Extra user-agent patterns to treat as bots, one per line.', 'pretty-link'),
                $text,
            ],
            'prli_exclude_ips'             => [
                __('Blocked IP addresses', 'pretty-link'),
                __('Clicks from these IPs or CIDR ranges aren\'t recorded, one per line (e.g. your own IP).', 'pretty-link'),
                $text,
            ],
            'whitelist_ips'                => [
                __('Allowed IP addresses', 'pretty-link'),
                __('IPs that are never treated as bots, one per line.', 'pretty-link'),
                $text,
            ],
        ];
        // One broad entry (0.0.0.0/0, or "Mozilla") silently stops all tracking.
        $stopsTracking = __('A broad entry can match every visitor and silently stop all click tracking. Check each entry is specific.', 'pretty-link');
        $riskNotes     = [
            'bot_patterns'     => $stopsTracking,
            'prli_exclude_ips' => $stopsTracking,
        ];
        foreach ($simple as $key => [$label, $description, $schema]) {
            $registry->add($key, [
                'label'       => $label,
                'description' => $description,
                'group'       => $group,
                'schema'      => $schema,
                'risk'        => isset($riskNotes[$key]) ? SettingsRegistry::RISKY : SettingsRegistry::SAFE,
                'risk_note'   => $riskNotes[$key] ?? '',
                'get'         => static fn () => (new Store())->get($key),
                'set'         => static fn ($value) => self::save([$key => $value]),
            ]);
        }

        $registry->add('extended_tracking', [
            'label'       => __('Tracking mode', 'pretty-link'),
            'description' => __('"normal" records each click with its referrer, browser and IP; "extended" also works out device and OS; "count" (Simple) only keeps a click count per link, with no dates or details.', 'pretty-link'),
            'group'       => $group,
            'schema'      => [
                'type' => 'string',
                'enum' => ['normal', 'extended', 'count'],
            ],
            'risk'        => SettingsRegistry::RISKY,
            'risk_note'   => __('Switching into or out of Simple ("count") mode permanently deletes all recorded clicks. Switching between normal and extended deletes nothing.', 'pretty-link'),
            'risky_when'  => static fn ($old, $new) => $old === 'count' || $new === 'count',
            'get'         => static fn () => (new Store())->get('extended_tracking'),
            'set'         => static fn ($value) => self::save(['extended_tracking' => $value]),
        ]);

        $registry->add('click_retention', [
            'label'       => __('Auto-delete click data older than', 'pretty-link'),
            'description' => __('How long click records are kept. "never" keeps them forever.', 'pretty-link'),
            'group'       => $group,
            'schema'      => [
                'type' => 'string',
                'enum' => array_merge(['never'], array_keys(self::RETENTION_DAYS)),
            ],
            'risk'        => SettingsRegistry::RISKY,
            'risk_note'   => __('Clicks older than the chosen window are permanently deleted every day, starting within a day.', 'pretty-link'),
            // Only a shorter window deletes anything.
            'risky_when'  => static fn ($old, $new) => $new !== 'never'
                && ($old === 'never' || self::RETENTION_DAYS[$new] < self::RETENTION_DAYS[$old]),
            'get'         => static function () {
                $store = new Store();
                return $store->get('auto_trim_clicks') ? (string) $store->get('auto_trim_window') : 'never';
            },
            'set'         => static fn ($value) => self::save($value === 'never'
                ? ['auto_trim_clicks' => false]
                : [
                    'auto_trim_clicks' => true,
                    'auto_trim_window' => $value,
                ]),
        ]);

        $payments = [
            'prettypay_enabled'           => [
                __('Enable PrettyPay™', 'pretty-link'),
                __('Show PrettyPay™ (Stripe payment links) in the admin. Existing payment links keep working when it\'s off.', 'pretty-link'),
                $bool,
            ],
            'prettypay_thank_you_page_id' => [
                __('PrettyPay™ thank-you page', 'pretty-link'),
                __('ID of the page buyers see after paying, unless a link sets its own. 0 for none.', 'pretty-link'),
                [
                    'type'    => 'integer',
                    'minimum' => 0,
                ],
            ],
            'prettypay_default_currency'  => [
                __('PrettyPay™ default currency', 'pretty-link'),
                __('Currency pre-selected for new PrettyPay™ products, as an ISO code like USD.', 'pretty-link'),
                [
                    'type' => 'string',
                    'enum' => array_keys(StripeHelper::currencies()),
                ],
            ],
        ];
        foreach ($payments as $key => [$label, $description, $schema]) {
            $registry->add($key, [
                'label'       => $label,
                'description' => $description,
                'group'       => $group,
                'schema'      => $schema,
                'get'         => static fn () => (new Store())->get($key),
                'set'         => static function ($value) use ($key) {
                    $result = Ability::data('PUT', '/stripe/settings', [$key => $value]);
                    return is_wp_error($result) ? $result : true;
                },
            ]);
        }
    }

    /**
     * Save Lite options through the Options screen's route.
     *
     * @param array<string, mixed> $values Options to save.
     *
     * @return true|WP_Error
     */
    private static function save(array $values)
    {
        $result = Ability::data('PUT', '/options', ['lite' => $values]);
        return is_wp_error($result) ? $result : true;
    }
}
