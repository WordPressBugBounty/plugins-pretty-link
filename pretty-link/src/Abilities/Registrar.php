<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use PrettyLinks\Admin\Assets;
use PrettyLinks\Support\SiteDate;
use WP_Error;

/**
 * Registers Lite's abilities: link management and click reporting.
 *
 * Exposed to AI agents through the MCP Adapter plugin when a site runs it
 * (abilities carry `meta.mcp.public`). Hooked on the Abilities API actions,
 * which only exist on WordPress 6.9+, so older sites never load this.
 */
final class Registrar
{
    /**
     * Register the shared Pretty Links ability category.
     *
     * @return void
     */
    public static function registerCategory(): void
    {
        wp_register_ability_category(Ability::CATEGORY, [
            'label'       => __('Pretty Links', 'pretty-link'),
            'description' => __('Create and manage Pretty Links short links and report on their clicks.', 'pretty-link'),
        ]);
    }

    /**
     * Register Lite's abilities.
     *
     * @return void
     */
    public static function registerAbilities(): void
    {
        $examples = self::examples();
        $families = self::families();
        foreach (self::definitions() as $name => $args) {
            $args = Ability::withExamples($args, $examples[$name] ?? []);
            $args = Ability::withFamily($args, $families[$name][0], $families[$name][1]);
            wp_register_ability(Ability::PREFIX . $name, $args);
        }

        /**
         * Action: prli_register_abilities
         *
         * Extensions register their own Pretty Links abilities here, built
         * with {@see Ability::args()}. Fires inside `wp_abilities_api_init`
         * (WordPress 6.9+) after Lite's own. Hooking this rather than the
         * core action keeps an extension safe on Pretty Links versions that
         * predate abilities: the action simply never fires there.
         *
         * @api
         */
        do_action('prli_register_abilities');
    }

    /**
     * Apply the AI (MCP) tab's choices to every Pretty Links ability,
     * including extensions'. A switched-off ability stays registered so the
     * tab can list it, but is hidden from MCP and the REST API; a write
     * ability in read-only mode stays visible and refuses with a message
     * saying how to allow it. The permission check reads the settings on
     * every call, so a change on the tab takes effect immediately. Every run
     * is written to the {@see ActivityLog}.
     *
     * @param array<string, mixed> $args Ability args.
     * @param string               $name Ability name.
     *
     * @return array<string, mixed>
     */
    public static function applySettings(array $args, string $name): array
    {
        if (($args['category'] ?? '') !== Ability::CATEGORY) {
            return $args;
        }

        /**
         * Filter: prli_ability_args
         *
         * Change a Pretty Links ability's registration args, e.g. add an
         * extension's own fields to `create-link` / `update-link` input.
         * Same idea as core's `wp_register_ability_args`, but only fires
         * for Pretty Links abilities and only on Pretty Links versions that
         * have them, so extensions can hook it unconditionally.
         *
         * @api
         *
         * @param array<string, mixed> $args Ability args.
         * @param string               $name Full ability name.
         */
        $args     = (array) apply_filters('prli_ability_args', $args, $name);
        $readonly = !empty($args['meta']['annotations']['readonly']);
        $switch   = (string) ($args['meta'][Ability::META_FAMILY] ?? $name);
        // A switched-off ability is hidden outright. A write ability blocked
        // only by read-only mode stays visible, so an assistant asked to make
        // a change can tell the user how to allow it instead of just failing.
        if (Settings::blockReason($switch, $readonly) === 'disabled') {
            $args['meta']['mcp']['public'] = false;
            $args['meta']['show_in_rest']  = false;
        }
        $permission                  = $args['permission_callback'];
        $args['permission_callback'] = static function ($input = null) use ($permission, $switch, $readonly) {
            $reason = Settings::blockReason($switch, $readonly);
            if ($reason === 'read_only') {
                return new WP_Error(
                    'pretty_links_read_only',
                    __('Pretty Links is in read-only mode, so AI assistants can look things up but not make changes. To allow changes, turn off Read-only mode in Pretty Links > Options > AI (MCP).', 'pretty-link')
                );
            }
            if ($reason === 'disabled') {
                return new WP_Error(
                    'pretty_links_ability_off',
                    __('This ability is turned off in Pretty Links > Options > AI (MCP).', 'pretty-link')
                );
            }
            return call_user_func($permission, $input);
        };
        $execute                     = $args['execute_callback'];
        $args['execute_callback']    = static function ($input = null) use ($execute, $name, $readonly) {
            $result = call_user_func($execute, $input);
            ActivityLog::record($name, $readonly, $input, $result);
            return $result;
        };
        return $args;
    }

    /**
     * Ability definitions keyed by name (without the prefix).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function definitions(): array
    {
        $readonly = [
            'readonly'    => true,
            'destructive' => false,
            'idempotent'  => true,
        ];
        $id       = [
            'type'        => 'integer',
            'description' => __('Link ID.', 'pretty-link'),
            'minimum'     => 1,
        ];
        $range    = self::rangeProperties();
        $group    = __('Pretty Links', 'pretty-link');

        return [
            'list-links'               => Ability::args(
                __('List links', 'pretty-link'),
                __('Search and list Pretty Links short links. Each link includes its ID, short URL (pretty_url), target URL, slug, name, redirect type and lifetime click counts. Set "full" to get every setting, or use get-link for one link.', 'pretty-link'),
                Ability::objectSchema([
                    'search'        => [
                        'type'        => 'string',
                        'description' => __('Matches name, slug or target URL.', 'pretty-link'),
                    ],
                    'status'        => [
                        'type'        => 'string',
                        'enum'        => ['any', 'trashed'],
                        'description' => __('"any" lists live links (default); "trashed" lists links in the trash.', 'pretty-link'),
                    ],
                    'redirect_type' => [
                        'type'        => 'string',
                        'description' => __('Only links with this redirect type.', 'pretty-link'),
                    ],
                    'orderby'       => [
                        'type' => 'string',
                        'enum' => ['created_at', 'updated_at', 'name', 'slug', 'url', 'clicks', 'uniques'],
                    ],
                    'order'         => [
                        'type' => 'string',
                        'enum' => ['asc', 'desc'],
                    ],
                    'per_page'      => [
                        'type'    => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                    ],
                    'page'          => [
                        'type'    => 'integer',
                        'minimum' => 1,
                    ],
                    'full'          => [
                        'type'        => 'boolean',
                        'description' => __('Return every setting for each link instead of the basics. Much larger.', 'pretty-link'),
                    ],
                ]),
                static function (array $input) {
                    $full = !empty($input['full']);
                    unset($input['full']);
                    $result = Ability::paged('/links', $input, 'links');
                    if ($full || $result instanceof WP_Error) {
                        return $result;
                    }
                    $result['links'] = array_map([self::class, 'summary'], (array) $result['links']);
                    return $result;
                },
                $readonly,
                $group
            ),
            'get-link'                 => Ability::args(
                __('Get link', 'pretty-link'),
                __('Get one Pretty Link with all of its settings.', 'pretty-link'),
                Ability::objectSchema(['id' => $id], ['id']),
                static function (array $input) {
                    return Ability::data('GET', '/links/' . (int) $input['id']);
                },
                $readonly,
                $group
            ),
            'create-link'              => Ability::args(
                __('Create link', 'pretty-link'),
                __('Create a Pretty Links short link that redirects to a target URL. Leave the slug empty to generate a random one. Returns the new link, including its short URL (pretty_url).', 'pretty-link'),
                Ability::objectSchema(self::linkProperties(), ['url']),
                static function (array $input) {
                    return Ability::data('POST', '/links', $input);
                },
                [
                    'readonly'    => false,
                    'destructive' => false,
                    'idempotent'  => false,
                ],
                $group
            ),
            'update-link'              => Ability::args(
                __('Update link', 'pretty-link'),
                __('Change an existing Pretty Link. Only the fields you pass are changed. Changing the slug changes the short URL, so old copies of it stop working.', 'pretty-link'),
                Ability::objectSchema(array_merge(['id' => $id], self::linkProperties()), ['id']),
                static function (array $input) {
                    $linkId = (int) $input['id'];
                    unset($input['id']);
                    return Ability::data('PUT', '/links/' . $linkId, $input);
                },
                [
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => true,
                ],
                $group
            ),
            'duplicate-link'           => Ability::args(
                __('Duplicate link', 'pretty-link'),
                __('Copy a Pretty Link with all of its settings into a new link. Optionally give the copy its own slug and name; otherwise it gets a generated slug.', 'pretty-link'),
                Ability::objectSchema([
                    'id'   => $id,
                    'slug' => [
                        'type'        => 'string',
                        'description' => __('Slug for the copy, e.g. "deal-2". No leading slash.', 'pretty-link'),
                    ],
                    'name' => [
                        'type'        => 'string',
                        'description' => __('Name for the copy.', 'pretty-link'),
                    ],
                ], ['id']),
                static function (array $input) {
                    $copy = Ability::data('POST', '/links/' . (int) $input['id'] . '/duplicate');
                    $edit = array_intersect_key($input, array_flip(['slug', 'name']));
                    if ($copy instanceof WP_Error || $edit === []) {
                        return $copy;
                    }
                    $updated = Ability::data('PUT', '/links/' . (int) $copy['id'], $edit);
                    if ($updated instanceof WP_Error) {
                        // Don't leave a half-made copy behind.
                        Ability::data('DELETE', '/links/' . (int) $copy['id'], ['force' => true]);
                    }
                    return $updated;
                },
                [
                    'readonly'    => false,
                    'destructive' => false,
                    'idempotent'  => false,
                ],
                $group
            ),
            'trash-link'               => Ability::args(
                __('Move link to trash', 'pretty-link'),
                __('Move a Pretty Link to the trash. Its short URL stops redirecting until the link is restored. Click history is kept.', 'pretty-link'),
                Ability::objectSchema(['id' => $id], ['id']),
                static function (array $input) {
                    return Ability::data('DELETE', '/links/' . (int) $input['id']);
                },
                [
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => true,
                ],
                $group
            ),
            'restore-link'             => Ability::args(
                __('Restore link', 'pretty-link'),
                __('Restore a trashed Pretty Link so its short URL redirects again.', 'pretty-link'),
                Ability::objectSchema(['id' => $id], ['id']),
                static function (array $input) {
                    return Ability::data('POST', '/links/' . (int) $input['id'] . '/restore');
                },
                [
                    'readonly'    => false,
                    'destructive' => false,
                    'idempotent'  => true,
                ],
                $group
            ),
            'get-click-summary'        => Ability::args(
                __('Get click summary', 'pretty-link'),
                __('Total clicks, unique clicks and daily average for a date range, site-wide or for specific links.', 'pretty-link'),
                Ability::objectSchema(array_merge($range, ['link_ids' => Ability::linkIdsProperty()])),
                static function (array $input) {
                    return Ability::data('GET', '/reports/counters', Ability::reportParams($input));
                },
                $readonly,
                $group
            ),
            'get-top-links'            => Ability::args(
                __('Get top links', 'pretty-link'),
                __('The links with the most (or fewest) clicks in a date range.', 'pretty-link'),
                Ability::objectSchema(array_merge($range, [
                    'limit' => [
                        'type'    => 'integer',
                        'minimum' => 1,
                        'maximum' => 50,
                    ],
                    'sort'  => [
                        'type'        => 'string',
                        'enum'        => ['top', 'bottom'],
                        'description' => __('"top" for most clicked (default), "bottom" for least clicked.', 'pretty-link'),
                    ],
                ])),
                static function (array $input) {
                    $links = Ability::data('GET', '/reports/top-links', $input);
                    return $links instanceof WP_Error ? $links : ['links' => $links];
                },
                $readonly,
                $group
            ),
            'list-clicks'              => Ability::args(
                __('List clicks', 'pretty-link'),
                __('Individual click records (time, referrer, browser, country, and so on), newest first. Empty when the site uses count-only tracking.', 'pretty-link'),
                Ability::objectSchema(array_merge($range, [
                    'link_id'  => $id,
                    'unique'   => [
                        'type'        => 'boolean',
                        'description' => __('Only first clicks from each visitor.', 'pretty-link'),
                    ],
                    'per_page' => [
                        'type'    => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                    ],
                    'page'     => [
                        'type'    => 'integer',
                        'minimum' => 1,
                    ],
                ])),
                static function (array $input) {
                    // /clicks has no default range; fill the 30-day default
                    // the schema promises, the same way the report routes do.
                    list($input['from'], $input['to']) = SiteDate::resolvePickerRange(
                        (string) ($input['from'] ?? ''),
                        (string) ($input['to'] ?? '')
                    );
                    return Ability::paged('/clicks', $input, 'clicks');
                },
                $readonly,
                $group
            ),
            'find-link-spots'          => Ability::args(
                __('Find link spots', 'pretty-link'),
                __('Find where a phrase is mentioned in site content (posts, pages and custom post types), so a Pretty Link can be placed there. Returns each spot with its post, a snippet, its occurrence number in the post, its block type, and whether it is safe to edit. Already-linked text and code are skipped. Always show the spots to the user and get their OK before calling place-link-in-post.', 'pretty-link'),
                Ability::objectSchema([
                    'phrase'    => [
                        'type'        => 'string',
                        'minLength'   => 2,
                        'description' => __('The exact words to look for, e.g. "Lumen camera bag".', 'pretty-link'),
                    ],
                    'post_type' => [
                        'type'        => 'string',
                        'description' => __('Only this post type, e.g. "post", "page" or a custom post type. Omit for all.', 'pretty-link'),
                    ],
                    'post_id'   => array_merge($id, ['description' => __('Only this post, page or entry.', 'pretty-link')]),
                ], ['phrase']),
                static function (array $input) {
                    return ContentLinker::find(
                        (string) $input['phrase'],
                        (string) ($input['post_type'] ?? ''),
                        (int) ($input['post_id'] ?? 0)
                    );
                },
                $readonly,
                $group
            ),
            'place-link-in-post'       => Ability::args(
                __('Place link in content', 'pretty-link'),
                __('Turn one mention of a phrase in a post, page or custom post type entry into a Pretty Link, marked up exactly as the editor\'s Pretty Link button would. Use a spot from find-link-spots that the user approved. Plain text (classic content, paragraphs, headings, lists, quotes) is edited directly. Other block types are refused unless the user agrees to the risk and you pass confirm_risky: true; that is refused outright when the post has no revisions to undo with. Saves a revision and returns how to undo.', 'pretty-link'),
                Ability::objectSchema([
                    'post_id'       => $id,
                    'link_id'       => array_merge($id, ['description' => __('The Pretty Link to link to.', 'pretty-link')]),
                    'phrase'        => [
                        'type'        => 'string',
                        'minLength'   => 2,
                        'description' => __('The exact words to turn into the link, as passed to find-link-spots.', 'pretty-link'),
                    ],
                    'occurrence'    => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'description' => __('Which mention in the post, from find-link-spots.', 'pretty-link'),
                    ],
                    'confirm_risky' => [
                        'type'        => 'boolean',
                        'description' => __('Only true after the user explicitly agreed to edit a block that find-link-spots marked safe: false.', 'pretty-link'),
                    ],
                ], ['post_id', 'link_id', 'phrase', 'occurrence']),
                static function (array $input) {
                    return ContentLinker::place(
                        (int) $input['post_id'],
                        (int) $input['link_id'],
                        (string) $input['phrase'],
                        (int) $input['occurrence'],
                        !empty($input['confirm_risky'])
                    );
                },
                [
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => false,
                ],
                $group
            ),
            'find-link-uses'           => Ability::args(
                __('Find link uses', 'pretty-link'),
                __('Find where a Pretty Link is already used in site content (posts, pages and custom post types), with the linked text, its occurrence number in the post, its block type, and whether it is safe to edit. Always show the uses to the user and get their OK before calling remove-link-from-content or replace-link-in-content.', 'pretty-link'),
                Ability::objectSchema([
                    'link_id'   => $id,
                    'post_type' => [
                        'type'        => 'string',
                        'description' => __('Only this post type, e.g. "post", "page" or a custom post type. Omit for all.', 'pretty-link'),
                    ],
                    'post_id'   => array_merge($id, ['description' => __('Only this post, page or entry.', 'pretty-link')]),
                ], ['link_id']),
                static function (array $input) {
                    return ContentLinker::findUses(
                        (int) $input['link_id'],
                        (string) ($input['post_type'] ?? ''),
                        (int) ($input['post_id'] ?? 0)
                    );
                },
                $readonly,
                $group
            ),
            'remove-link-from-content' => Ability::args(
                __('Remove link from content', 'pretty-link'),
                __('Remove one use of a Pretty Link from a post, page or custom post type entry, keeping the linked words as plain text. Use a spot from find-link-uses that the user approved. Same safety rules as place-link-in-post. Saves a revision and returns how to undo.', 'pretty-link'),
                Ability::objectSchema([
                    'post_id'       => $id,
                    'link_id'       => array_merge($id, ['description' => __('The Pretty Link currently used there.', 'pretty-link')]),
                    'occurrence'    => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'description' => __('Which use in the post, from find-link-uses.', 'pretty-link'),
                    ],
                    'confirm_risky' => [
                        'type'        => 'boolean',
                        'description' => __('Only true after the user explicitly agreed to edit a block that find-link-uses marked safe: false.', 'pretty-link'),
                    ],
                ], ['post_id', 'link_id', 'occurrence']),
                static function (array $input) {
                    return ContentLinker::remove(
                        (int) $input['post_id'],
                        (int) $input['link_id'],
                        (int) $input['occurrence'],
                        !empty($input['confirm_risky'])
                    );
                },
                [
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => false,
                ],
                $group
            ),
            'replace-link-in-content'  => Ability::args(
                __('Replace link in content', 'pretty-link'),
                __('Point one use of a Pretty Link at a different Pretty Link, keeping the linked words. Use a spot from find-link-uses that the user approved. Done as one edit, so there is one revision to undo. Same safety rules as place-link-in-post.', 'pretty-link'),
                Ability::objectSchema(array_merge([
                    'post_id'       => $id,
                    'link_id'       => array_merge($id, ['description' => __('The Pretty Link currently used there.', 'pretty-link')]),
                    'occurrence'    => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'description' => __('Which use in the post, from find-link-uses.', 'pretty-link'),
                    ],
                    'confirm_risky' => [
                        'type'        => 'boolean',
                        'description' => __('Only true after the user explicitly agreed to edit a block that find-link-uses marked safe: false.', 'pretty-link'),
                    ],
                ], [
                    'new_link_id' => array_merge($id, ['description' => __('The Pretty Link to use instead.', 'pretty-link')]),
                ]), ['post_id', 'link_id', 'new_link_id', 'occurrence']),
                static function (array $input) {
                    return ContentLinker::replace(
                        (int) $input['post_id'],
                        (int) $input['link_id'],
                        (int) $input['new_link_id'],
                        (int) $input['occurrence'],
                        !empty($input['confirm_risky'])
                    );
                },
                [
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => false,
                ],
                $group
            ),
            'get-settings'             => Ability::args(
                __('Get settings', 'pretty-link'),
                __('Site-wide Pretty Links settings (and those of Pro and any add-ons installed) with their current values. Each has a key, group, label, description, value, a JSON schema of allowed values, and "risky": true when changing it can break shared links, delete data, stop tracking or change access (risk_note says how). Use it to answer "why" questions about how the site behaves, and before update-settings.', 'pretty-link'),
                Ability::objectSchema([
                    'groups' => [
                        'type'        => 'array',
                        'items'       => ['type' => 'string'],
                        'description' => __('Only settings in these groups, e.g. "Pretty Links", "Pretty Links Pro" or an add-on\'s name.', 'pretty-link'),
                    ],
                    'keys'   => [
                        'type'        => 'array',
                        'items'       => ['type' => 'string'],
                        'description' => __('Only these setting keys.', 'pretty-link'),
                    ],
                ]),
                static function (array $input) {
                    return [
                        'settings' => SettingsRegistry::instance()->describe(
                            array_map('strval', (array) ($input['groups'] ?? [])),
                            array_map('strval', (array) ($input['keys'] ?? []))
                        ),
                    ];
                },
                $readonly,
                $group
            ),
            'update-settings'          => Ability::args(
                __('Change settings', 'pretty-link'),
                __('Change one or more site-wide settings in one call, keyed by the keys from get-settings. Values must match each setting\'s schema. If any change is risky, nothing is saved and the error explains what could happen: tell the user, and only if they agree call again with confirm_risky: true. All or nothing: if one change fails, the others are put back. The result lists each change with its old and new value, plus the values to send to undo it.', 'pretty-link'),
                Ability::objectSchema([
                    'settings'      => [
                        'type'                 => 'object',
                        'additionalProperties' => true,
                        'description'          => __('New values keyed by setting key, e.g. {"link_nofollow": false}.', 'pretty-link'),
                    ],
                    'confirm_risky' => [
                        'type'        => 'boolean',
                        'description' => __('Only true after the user explicitly agreed to the risky changes this call makes.', 'pretty-link'),
                    ],
                ], ['settings']),
                static function (array $input) {
                    return SettingsRegistry::instance()->update(
                        (array) $input['settings'],
                        !empty($input['confirm_risky'])
                    );
                },
                [
                    'readonly'    => false,
                    // Some settings wipe click data (tracking mode, retention).
                    'destructive' => true,
                    'idempotent'  => true,
                ],
                $group
            ),
        ];
    }

    /**
     * Switch family (slug, label) per ability.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private static function families(): array
    {
        $view    = ['view-links', __('View links', 'pretty-link')];
        $edit    = ['edit-links', __('Create & edit links', 'pretty-link')];
        $trash   = ['trash-links', __('Trash & restore links', 'pretty-link')];
        $reports = ['view-reports', __('View reports', 'pretty-link')];
        $place   = ['content-links', __('Add & remove links in site content (posts, pages, CPTs)', 'pretty-link')];
        $viewSet = ['view-settings', __('View settings', 'pretty-link')];
        $editSet = ['change-settings', __('Change settings', 'pretty-link')];
        return [
            'list-links'               => $view,
            'get-link'                 => $view,
            'create-link'              => $edit,
            'update-link'              => $edit,
            'duplicate-link'           => $edit,
            'trash-link'               => $trash,
            'restore-link'             => $trash,
            'get-click-summary'        => $reports,
            'get-top-links'            => $reports,
            'list-clicks'              => $reports,
            'find-link-spots'          => $place,
            'place-link-in-post'       => $place,
            'find-link-uses'           => $place,
            'remove-link-from-content' => $place,
            'replace-link-in-content'  => $place,
            'get-settings'             => $viewSet,
            'update-settings'          => $editSet,
        ];
    }

    /**
     * Example prompts per ability, shown on the AI (MCP) tab.
     *
     * @return array<string, string[]>
     */
    private static function examples(): array
    {
        return [
            'list-links'               => [
                __('Show me my 20 newest links.', 'pretty-link'),
                __('Find my links that point to amazon.com.', 'pretty-link'),
            ],
            'get-link'                 => [
                __('What are the settings on my /deal link?', 'pretty-link'),
            ],
            'create-link'              => [
                __('Make a link called /spring-sale that goes to https://example.com/sale.', 'pretty-link'),
                __('Create a nofollow, sponsored link for this affiliate URL: …', 'pretty-link'),
            ],
            'update-link'              => [
                __('Point /deal at https://example.com/new-offer instead.', 'pretty-link'),
                __('Turn on parameter forwarding for /newsletter.', 'pretty-link'),
            ],
            'duplicate-link'           => [
                __('Copy /spring-sale as /summer-sale.', 'pretty-link'),
            ],
            'trash-link'               => [
                __('Move /old-promo to the trash.', 'pretty-link'),
            ],
            'restore-link'             => [
                __('Bring back the /old-promo link I trashed.', 'pretty-link'),
            ],
            'get-click-summary'        => [
                __('How many clicks did my links get last month?', 'pretty-link'),
                __('How is /deal doing this week?', 'pretty-link'),
            ],
            'get-top-links'            => [
                __('Which 10 links got the most clicks in the last 30 days?', 'pretty-link'),
                __('Which links barely get clicked?', 'pretty-link'),
            ],
            'list-clicks'              => [
                __('Show the last 20 clicks on /deal.', 'pretty-link'),
            ],
            'find-link-spots'          => [
                __('Where have I mentioned Lumen camera bags in my posts?', 'pretty-link'),
            ],
            'place-link-in-post'       => [
                __('Link my mentions of "Lumen camera bag" to /lumen. Show me where first.', 'pretty-link'),
            ],
            'find-link-uses'           => [
                __('Where am I using my /lumen link?', 'pretty-link'),
            ],
            'remove-link-from-content' => [
                __('The Lumen deal ended. Take /lumen out of my posts but keep the words.', 'pretty-link'),
            ],
            'replace-link-in-content'  => [
                __('Swap /lumen for /northwind everywhere I link it. Show me each spot first.', 'pretty-link'),
            ],
            'get-settings'             => [
                __('Why aren\'t my clicks showing dates and referrers?', 'pretty-link'),
            ],
            'update-settings'          => [
                __('Set up Pretty Links for my podcast: new links should be 301, nofollow and sponsored.', 'pretty-link'),
            ],
        ];
    }

    /**
     * The basics of a link, for list results small enough for an agent to read.
     *
     * @param array<string, mixed> $link Full link payload.
     *
     * @return array<string, mixed>
     */
    private static function summary(array $link): array
    {
        return array_intersect_key($link, array_flip([
            'id',
            'name',
            'slug',
            'pretty_url',
            'url',
            'redirect_type',
            'clicks',
            'uniques',
            'deleted_at',
        ]));
    }

    /**
     * Writable link fields shared by create and update. Extensions add
     * their own through the core `wp_register_ability_args` filter.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function linkProperties(): array
    {
        return [
            'url'              => [
                'type'        => 'string',
                'description' => __('Target URL the short link redirects to.', 'pretty-link'),
            ],
            'slug'             => [
                'type'        => 'string',
                'description' => __('Path after the site address, e.g. "deal" for example.com/deal. No leading slash.', 'pretty-link'),
            ],
            'name'             => [
                'type'        => 'string',
                'description' => __('Internal name. Defaults to the target page title.', 'pretty-link'),
            ],
            'description'      => ['type' => 'string'],
            'redirect_type'    => [
                'type' => 'string',
                'enum' => array_values(array_map(
                    static fn (array $type): string => (string) $type['value'],
                    Assets::redirectTypes()
                )),
            ],
            'nofollow'         => [
                'type'        => 'boolean',
                'description' => __('Add rel="nofollow".', 'pretty-link'),
            ],
            'sponsored'        => [
                'type'        => 'boolean',
                'description' => __('Add rel="sponsored".', 'pretty-link'),
            ],
            'track_me'         => [
                'type'        => 'boolean',
                'description' => __('Record clicks on this link.', 'pretty-link'),
            ],
            'param_forwarding' => [
                'type'        => 'boolean',
                'description' => __('Pass query parameters on the short URL through to the target.', 'pretty-link'),
            ],
            'new_window'       => [
                'type'        => 'boolean',
                'description' => __('Open in a new tab when inserted into content.', 'pretty-link'),
            ],
        ];
    }

    /**
     * Date-range inputs shared by the report abilities.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function rangeProperties(): array
    {
        return [
            'from' => [
                'type'        => 'string',
                'description' => __('Start day, YYYY-MM-DD in the site timezone. Defaults to 30 days ago.', 'pretty-link'),
            ],
            'to'   => [
                'type'        => 'string',
                'description' => __('End day (inclusive), YYYY-MM-DD in the site timezone. Defaults to today.', 'pretty-link'),
            ],
        ];
    }
}
