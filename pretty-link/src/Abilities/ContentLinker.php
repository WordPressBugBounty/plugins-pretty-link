<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use PrettyLinks\Repositories\Links;
use WP_Error;
use WP_Post;

/**
 * Finds mentions of a phrase in post content and links one of them to a
 * Pretty Link, for the find-link-spots / place-link-in-post abilities.
 *
 * Edits only text, never markup: the content is split on tags, and the one
 * matched phrase is wrapped in an anchor, so every other byte of the post is
 * unchanged. Classic content and plain text blocks are edited directly; any
 * other block type needs the user's explicit go-ahead and working revisions,
 * because changing its saved markup can make the block editor reject it.
 */
final class ContentLinker
{
    /**
     * Blocks whose saved markup is plain text with inline formatting, so
     * wrapping words in a link can't trip the editor's block validation.
     */
    private const SAFE_BLOCKS = [
        'core/paragraph',
        'core/heading',
        'core/list',
        'core/list-item',
        'core/quote',
        'core/freeform',
    ];

    /**
     * Elements whose text is never linked.
     */
    private const SKIP_TAGS = ['a', 'code', 'pre', 'script', 'style', 'textarea', 'button'];

    /**
     * Most spots returned by find().
     */
    private const MAX_SPOTS = 25;

    /**
     * Posts and pages (any editable, public type) that mention the phrase
     * somewhere it could be linked.
     *
     * @param string  $phrase   Text to look for.
     * @param string  $postType Post type, or '' for any public one.
     * @param integer $postId   Limit to one post, or 0.
     *
     * @return array<string, mixed>
     */
    public static function find(string $phrase, string $postType = '', int $postId = 0): array
    {
        $query = [
            'post_type'      => $postType !== '' ? $postType : self::postTypes(),
            'post_status'    => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => 50,
            'no_found_rows'  => true,
        ];
        if ($postId > 0) {
            $query['p'] = $postId;
        } else {
            $query['s'] = $phrase;
        }

        $spots = [];
        foreach (get_posts($query) as $post) {
            if (!current_user_can('edit_post', $post->ID)) {
                continue;
            }
            foreach (self::spotsIn($post, $phrase) as $spot) {
                $spots[] = $spot;
                if (count($spots) >= self::MAX_SPOTS) {
                    break 2;
                }
            }
        }

        return [
            'spots' => $spots,
            'note'  => __('Show these to the user and get their OK before placing a link. Spots marked "safe": false are in blocks that may not survive editing; only place a link there if the user agrees after being told it could break how that part of the post looks.', 'pretty-link'),
        ];
    }

    /**
     * Link one mention of a phrase in a post.
     *
     * @param integer $postId     Post to edit.
     * @param integer $linkId     Pretty Link to link to.
     * @param string  $phrase     Exact text to link.
     * @param integer $occurrence Which mention, counting from 1 in document order.
     * @param boolean $confirmed  The user has agreed to edit a block that isn't plain text.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function place(int $postId, int $linkId, string $phrase, int $occurrence, bool $confirmed)
    {
        $post = self::editablePost($postId);
        if ($post instanceof WP_Error) {
            return $post;
        }
        $link = self::liveLink($linkId);
        if ($link instanceof WP_Error) {
            return $link;
        }

        $spot = self::pick(self::spotsIn($post, $phrase), $occurrence);
        if ($spot === null) {
            return new WP_Error('pretty_links_spot_not_found', __('That text isn\'t in the post (outside existing links) at that position anymore. Run find-link-spots again.', 'pretty-link'));
        }

        $classic = in_array($spot['block'], ['classic', 'core/freeform'], true);
        $content = self::linkOccurrence($post->post_content, $phrase, $occurrence, self::anchorOpen($link, $classic));

        return self::commit($post, $spot, $content, $confirmed, ['pretty_url' => (string) $link['pretty_url']]);
    }

    /**
     * Where a Pretty Link is already used in site content.
     *
     * @param integer $linkId   Pretty Link.
     * @param string  $postType Post type, or '' for any public one.
     * @param integer $postId   Limit to one post, or 0.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function findUses(int $linkId, string $postType = '', int $postId = 0)
    {
        $link = (new Links())->find($linkId);
        if ($link === null) {
            return new WP_Error('pretty_links_not_found', __('That Pretty Link doesn\'t exist.', 'pretty-link'));
        }
        $query = [
            'post_type'      => $postType !== '' ? $postType : self::postTypes(),
            'post_status'    => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => 50,
            'no_found_rows'  => true,
        ];
        if ($postId > 0) {
            $query['p'] = $postId;
        } else {
            $query['s'] = '/' . $link['slug'];
        }

        $uses = [];
        foreach (get_posts($query) as $post) {
            if (!current_user_can('edit_post', $post->ID)) {
                continue;
            }
            foreach (self::usesIn($post, $link) as $use) {
                $uses[] = $use;
                if (count($uses) >= self::MAX_SPOTS) {
                    break 2;
                }
            }
        }
        return [
            'uses' => $uses,
            'note' => __('Show these to the user and get their OK before removing or replacing a link. Uses marked "safe": false are in blocks that may not survive editing.', 'pretty-link'),
        ];
    }

    /**
     * Remove one use of a Pretty Link from a post, keeping its text.
     *
     * @param integer $postId     Post to edit.
     * @param integer $linkId     Pretty Link to remove.
     * @param integer $occurrence Which use, from find-link-uses.
     * @param boolean $confirmed  The user has agreed to edit a block that isn't plain text.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function remove(int $postId, int $linkId, int $occurrence, bool $confirmed)
    {
        return self::rewriteUse($postId, $linkId, $occurrence, $confirmed, null);
    }

    /**
     * Point one use of a Pretty Link at another Pretty Link instead, keeping
     * its text. One edit, so one revision to undo.
     *
     * @param integer $postId     Post to edit.
     * @param integer $linkId     Pretty Link currently used.
     * @param integer $newLinkId  Pretty Link to use instead.
     * @param integer $occurrence Which use, from find-link-uses.
     * @param boolean $confirmed  The user has agreed to edit a block that isn't plain text.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function replace(int $postId, int $linkId, int $newLinkId, int $occurrence, bool $confirmed)
    {
        $newLink = self::liveLink($newLinkId);
        if ($newLink instanceof WP_Error) {
            return $newLink;
        }
        return self::rewriteUse($postId, $linkId, $occurrence, $confirmed, $newLink);
    }

    /**
     * Unwrap (or re-point at `$newLink`) the Nth use of a Pretty Link.
     *
     * @param integer                   $postId     Post to edit.
     * @param integer                   $linkId     Pretty Link currently used.
     * @param integer                   $occurrence Which use, from 1.
     * @param boolean                   $confirmed  Risky block OK'd by the user.
     * @param array<string, mixed>|null $newLink    Replacement link, or null to remove.
     *
     * @return array<string, mixed>|WP_Error
     */
    private static function rewriteUse(int $postId, int $linkId, int $occurrence, bool $confirmed, ?array $newLink)
    {
        $post = self::editablePost($postId);
        if ($post instanceof WP_Error) {
            return $post;
        }
        $link = (new Links())->find($linkId);
        if ($link === null) {
            return new WP_Error('pretty_links_not_found', __('That Pretty Link doesn\'t exist.', 'pretty-link'));
        }

        $spot = self::pick(self::usesIn($post, $link), $occurrence);
        if ($spot === null) {
            return new WP_Error('pretty_links_spot_not_found', __('That link isn\'t used in the post at that position anymore. Run find-link-uses again.', 'pretty-link'));
        }

        $classic = in_array($spot['block'], ['classic', 'core/freeform'], true);
        $count   = 0;
        $content = (string) preg_replace_callback(
            '#(<a\b[^>]*>)(.*?)</a>#is',
            static function (array $m) use ($link, $occurrence, $newLink, $classic, &$count): string {
                if (!self::anchorPointsTo($m[1], $link) || ++$count !== $occurrence) {
                    return $m[0];
                }
                return $newLink === null ? $m[2] : self::anchorOpen($newLink, $classic) . $m[2] . '</a>';
            },
            $post->post_content
        );

        return self::commit($post, $spot, $content, $confirmed, $newLink === null
            ? ['removed' => (string) $link['pretty_url']]
            : [
                'replaced' => (string) $link['pretty_url'],
                'with'     => (string) $newLink['pretty_url'],
            ]);
    }

    /**
     * The post, when it exists, is a supported type, the user can edit it
     * and nobody else has it open.
     *
     * @param integer $postId Post.
     *
     * @return WP_Post|WP_Error
     */
    private static function editablePost(int $postId)
    {
        $post = get_post($postId);
        if (!$post instanceof WP_Post || !in_array($post->post_type, self::postTypes(), true)) {
            return new WP_Error('pretty_links_post_not_found', __('That post doesn\'t exist.', 'pretty-link'));
        }
        if (!current_user_can('edit_post', $post->ID)) {
            return new WP_Error('pretty_links_cannot_edit_post', __('You don\'t have permission to edit that post.', 'pretty-link'));
        }
        if (!function_exists('wp_check_post_lock')) {
            require_once ABSPATH . 'wp-admin/includes/post.php';
        }
        if (wp_check_post_lock($post->ID)) {
            return new WP_Error('pretty_links_post_locked', __('Someone is editing that post right now. Try again once they\'re done.', 'pretty-link'));
        }
        return $post;
    }

    /**
     * A Pretty Link that exists and isn't in the trash.
     *
     * @param integer $linkId Link.
     *
     * @return array<string, mixed>|WP_Error
     */
    private static function liveLink(int $linkId)
    {
        $link = (new Links())->find($linkId);
        if ($link === null || !empty($link['deleted_at'])) {
            return new WP_Error('pretty_links_not_found', __('That Pretty Link doesn\'t exist.', 'pretty-link'));
        }
        return $link;
    }

    /**
     * The spot with this occurrence number, or null.
     *
     * @param list<array<string, mixed>> $spots      Spots.
     * @param integer                    $occurrence Occurrence.
     *
     * @return array<string, mixed>|null
     */
    private static function pick(array $spots, int $occurrence): ?array
    {
        foreach ($spots as $spot) {
            if ($spot['occurrence'] === $occurrence) {
                return $spot;
            }
        }
        return null;
    }

    /**
     * Apply the safety rules and save the edited content as a new revision.
     *
     * @param WP_Post              $post      Post.
     * @param array<string, mixed> $spot      The spot being edited.
     * @param string|null          $content   New content.
     * @param boolean              $confirmed Risky block OK'd by the user.
     * @param array<string, mixed> $extra     Extra fields for the result.
     *
     * @return array<string, mixed>|WP_Error
     */
    private static function commit(WP_Post $post, array $spot, ?string $content, bool $confirmed, array $extra)
    {
        $revisions = self::revisionsWork($post);
        if (!$spot['safe']) {
            if (!$revisions) {
                return new WP_Error(
                    'pretty_links_unsafe_block',
                    sprintf(
                        // translators: %s: block name, e.g. "core/button".
                        __('That spot is inside a %s block, and revisions are off for this post, so a change there couldn\'t be undone. Not editing it. The user can make the change by hand in the editor.', 'pretty-link'),
                        $spot['block']
                    )
                );
            }
            if (!$confirmed) {
                return new WP_Error(
                    'pretty_links_needs_confirmation',
                    sprintf(
                        // translators: %s: block name, e.g. "core/button".
                        __('That spot is inside a %s block. Editing that kind of block may break how that part of the post looks. Ask the user: "Editing this type of block may break your page. Want me to try anyway? You can undo it from the post\'s Revisions screen." Only if they agree, call again with confirm_risky: true.', 'pretty-link'),
                        $spot['block']
                    )
                );
            }
        }

        if ($content === null || $content === $post->post_content) {
            return new WP_Error('pretty_links_spot_not_found', __('Couldn\'t make the change at that spot. Look the spots up again.', 'pretty-link'));
        }

        // Without unfiltered_html, saving runs the whole post through kses,
        // which could strip markup someone else added. Only save when kses
        // would leave the content exactly as it is.
        if (!current_user_can('unfiltered_html') && wp_unslash(wp_filter_post_kses(wp_slash($content))) !== $content) {
            return new WP_Error('pretty_links_content_filtered', __('Saving this post from your account would strip some of its existing markup, so it wasn\'t changed. Ask an administrator to do it, or make the change in the editor.', 'pretty-link'));
        }

        // Core saves the revision after the update, so a post with no
        // revision of its current content would have nothing to restore.
        if ($revisions) {
            wp_save_post_revision($post->ID);
        }
        $before = $revisions ? count(wp_get_post_revisions($post->ID, ['fields' => 'ids'])) : 0;
        $saved  = wp_update_post([
            'ID'           => $post->ID,
            'post_content' => wp_slash($content),
        ], true);
        if (is_wp_error($saved)) {
            return $saved;
        }

        $revisionId = 0;
        if ($revisions) {
            $ids = wp_get_post_revisions($post->ID, ['fields' => 'ids']);
            if (count($ids) > $before) {
                $revisionId = (int) reset($ids);
            }
        }

        return array_merge([
            'post_id'  => $post->ID,
            'title'    => get_the_title($post),
            'edit_url' => (string) get_edit_post_link($post->ID, 'raw'),
            'view_url' => (string) get_permalink($post),
            'block'    => $spot['block'],
            'text'     => $spot['snippet'],
        ], $extra, [
            'undo' => $revisionId > 0
                ? sprintf(
                    // translators: %s: URL of the post's revisions screen.
                    __('Saved as a new revision. To undo, restore the previous revision: %s', 'pretty-link'),
                    admin_url('revision.php?revision=' . $revisionId)
                )
                : __('Revisions are off for this post, so to undo, change it back in the editor.', 'pretty-link'),
        ]);
    }

    /**
     * Every use of a Pretty Link in a post, in document order.
     *
     * @param WP_Post              $post Post.
     * @param array<string, mixed> $link Link.
     *
     * @return list<array<string, mixed>>
     */
    private static function usesIn(WP_Post $post, array $link): array
    {
        $uses       = [];
        $occurrence = 0;
        foreach (self::regions($post) as $region) {
            if (!preg_match_all('#(<a\b[^>]*>)(.*?)</a>#is', $region['html'], $found, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($found as $m) {
                if (!self::anchorPointsTo($m[1], $link)) {
                    continue;
                }
                ++$occurrence;
                $uses[] = [
                    'post_id'    => $post->ID,
                    'title'      => get_the_title($post),
                    'post_type'  => $post->post_type,
                    'status'     => $post->post_status,
                    'occurrence' => $occurrence,
                    'block'      => $region['block'],
                    'safe'       => $region['safe'],
                    'snippet'    => trim(wp_strip_all_tags(html_entity_decode($m[2], ENT_QUOTES))),
                ];
            }
        }
        return $uses;
    }

    /**
     * Whether an opening anchor tag links to this Pretty Link: its full short
     * URL, or its path on this site.
     *
     * @param string               $tag  Opening `<a>` tag.
     * @param array<string, mixed> $link Link.
     *
     * @return boolean
     */
    private static function anchorPointsTo(string $tag, array $link): bool
    {
        if (!preg_match('#\shref\s*=\s*(["\'])(.*?)\1#is', $tag, $m)) {
            return false;
        }
        $href = untrailingslashit(html_entity_decode($m[2], ENT_QUOTES));
        if ($href === untrailingslashit((string) $link['pretty_url'])) {
            return true;
        }
        $parts = wp_parse_url($href);
        $hosts = array_filter([
            wp_parse_url(home_url(), PHP_URL_HOST),
            wp_parse_url((string) $link['pretty_url'], PHP_URL_HOST),
        ]);
        return isset($parts['path'])
            && trim($parts['path'], '/') === trim((string) $link['slug'], '/')
            && (!isset($parts['host']) || in_array($parts['host'], $hosts, true));
    }

    /**
     * Every linkable mention of the phrase in a post, in document order.
     *
     * @param WP_Post $post   Post.
     * @param string  $phrase Text to look for.
     *
     * @return list<array<string, mixed>>
     */
    private static function spotsIn(WP_Post $post, string $phrase): array
    {
        $regions = self::regions($post);

        $spots      = [];
        $occurrence = 0;
        foreach ($regions as $region) {
            foreach (self::matches($region['html'], $phrase) as $snippet) {
                ++$occurrence;
                $spots[] = [
                    'post_id'    => $post->ID,
                    'title'      => get_the_title($post),
                    'post_type'  => $post->post_type,
                    'status'     => $post->post_status,
                    'occurrence' => $occurrence,
                    'block'      => $region['block'],
                    'safe'       => $region['safe'],
                    'snippet'    => $snippet,
                ];
            }
        }
        return $spots;
    }

    /**
     * The post's editable regions: each block's own markup, or the whole
     * classic content.
     *
     * @param WP_Post $post Post.
     *
     * @return list<array{block: string, safe: bool, html: string}>
     */
    private static function regions(WP_Post $post): array
    {
        return has_blocks($post->post_content)
            ? self::blockRegions(parse_blocks($post->post_content))
            : [
                [
                    'block' => 'classic',
                    'safe'  => true,
                    'html'  => $post->post_content,
                ],
            ];
    }

    /**
     * Each block's own markup (not its inner blocks'), in document order.
     * A block's markup after an inner block (a quote's citation, say) is its
     * own region, so numbering matches the order linkOccurrence() counts in.
     *
     * @param array<int, array<string, mixed>> $blocks Parsed blocks.
     *
     * @return list<array{block: string, safe: bool, html: string}>
     */
    private static function blockRegions(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            $name   = (string) ($block['blockName'] ?? 'core/freeform');
            $region = [
                'block' => $name,
                'safe'  => in_array($name, self::SAFE_BLOCKS, true),
                'html'  => '',
            ];
            $inner  = array_values((array) ($block['innerBlocks'] ?? []));
            $next   = 0;
            foreach ((array) ($block['innerContent'] ?? []) as $piece) {
                if (is_string($piece)) {
                    $region['html'] .= $piece;
                    continue;
                }
                $out[]          = $region;
                $region['html'] = '';
                if (isset($inner[$next])) {
                    $out = array_merge($out, self::blockRegions([$inner[$next]]));
                }
                ++$next;
            }
            $out[] = $region;
        }
        return $out;
    }

    /**
     * Snippets around each linkable mention of the phrase in some HTML.
     *
     * @param string $html   Markup.
     * @param string $phrase Text to look for.
     *
     * @return string[]
     */
    private static function matches(string $html, string $phrase): array
    {
        $snippets = [];
        self::walkText($html, $phrase, static function (string $text, int $offset, int $length) use (&$snippets): ?string {
            $start      = max(0, $offset - 60);
            $snippet    = trim(wp_strip_all_tags(html_entity_decode(substr($text, $start, $length + 120), ENT_QUOTES)));
            $snippets[] = ($start > 0 ? '…' : '') . $snippet . '…';
            return null;
        });
        return $snippets;
    }

    /**
     * Wrap the Nth linkable mention of the phrase in an anchor.
     *
     * Walks the whole post in document order, so occurrence numbers match
     * spotsIn(), which numbers block markup in the same order serialization
     * writes it.
     *
     * @param string  $content    Post content.
     * @param string  $phrase     Text to link.
     * @param integer $occurrence Which mention, from 1.
     * @param string  $open       Opening anchor tag.
     *
     * @return string|null The new content, or null when that mention isn't there.
     */
    private static function linkOccurrence(string $content, string $phrase, int $occurrence, string $open): ?string
    {
        $count = 0;
        $done  = false;
        $out   = self::walkText($content, $phrase, static function (string $text, int $offset, int $length) use (&$count, &$done, $occurrence, $open): ?string {
            ++$count;
            if ($done || $count !== $occurrence) {
                return null;
            }
            $done = true;
            return $open . substr($text, $offset, $length) . '</a>';
        });
        return $done ? $out : null;
    }

    /**
     * Visit each mention of the phrase in the text between tags (skipping
     * existing links, code and the like, block comment delimiters, shortcode
     * tags and bare URLs, which may be oEmbeds), and optionally replace it.
     * Markup is never touched.
     *
     * @param string   $html     Markup.
     * @param string   $phrase   Text to look for.
     * @param callable $callback (string $text, int $offset, int $length): ?string replacement.
     *
     * @return string The markup with any replacements applied.
     */
    private static function walkText(string $html, string $phrase, callable $callback): string
    {
        $needle = esc_html($phrase);
        if (trim($needle) === '') {
            return $html;
        }
        $pattern = '/' . (preg_match('/^\w/u', $needle) ? '\b' : '')
            . preg_quote($needle, '/')
            . (preg_match('/\w$/u', $needle) ? '\b' : '') . '/iu';

        $parts = preg_split('/(<!--.*?-->|<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        $skipDepth = 0;
        foreach ($parts as $i => $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<') {
                if (preg_match('#^<(/?)([a-z0-9]+)#i', $part, $m)) {
                    $tag = strtolower($m[2]);
                    if (in_array($tag, self::SKIP_TAGS, true) && substr($part, -2) !== '/>') {
                        $skipDepth += $m[1] === '/' ? -1 : 1;
                        $skipDepth  = max(0, $skipDepth);
                    }
                }
                continue;
            }
            if ($skipDepth > 0 || !preg_match_all($pattern, $part, $found, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            preg_match_all('#\[[^\[\]]*\]|https?://[^\s<]+#i', $part, $protected, PREG_OFFSET_CAPTURE);
            $rebuilt = '';
            $cursor  = 0;
            foreach ($found[0] as [$match, $offset]) {
                foreach ($protected[0] as [$token, $start]) {
                    if ($offset >= $start && $offset < $start + strlen($token)) {
                        continue 2;
                    }
                }
                $replacement = $callback($part, (int) $offset, strlen($match));
                if ($replacement !== null) {
                    $rebuilt .= substr($part, $cursor, $offset - $cursor) . $replacement;
                    $cursor   = $offset + strlen($match);
                }
            }
            $parts[$i] = $rebuilt . substr($part, $cursor);
        }
        return implode('', $parts);
    }

    /**
     * Opening anchor, exactly as the editor's own Pretty Link button writes
     * it (src-js/editor/InlineLinkUI.js for blocks, assets/js/classic-tinymce.js
     * for the classic editor), so that button recognises and can edit it.
     *
     * @param array<string, mixed> $link    Link.
     * @param boolean              $classic Classic editor content (or a Classic block).
     *
     * @return string
     */
    private static function anchorOpen(array $link, bool $classic): string
    {
        $rel   = trim(implode(' ', array_filter([
            !empty($link['nofollow']) ? ($classic ? 'nofollow' : 'nofollow noindex') : '',
            !empty($link['sponsored']) ? 'sponsored' : '',
            !empty($link['new_window']) ? 'noreferrer noopener' : '',
        ])));
        $class = $classic ? 'pretty-link pretty-link-tinymce' : 'pretty-link pretty-link-block-editor';
        return '<a href="' . esc_url((string) $link['pretty_url']) . '" class="' . $class . '"'
            . ($rel !== '' ? ' rel="' . esc_attr($rel) . '"' : '')
            . (!empty($link['new_window']) ? ' target="_blank"' : '')
            . '>';
    }

    /**
     * Whether a change to this post will be kept as a revision.
     *
     * @param WP_Post $post Post.
     *
     * @return boolean
     */
    private static function revisionsWork(WP_Post $post): bool
    {
        return post_type_supports($post->post_type, 'revisions') && wp_revisions_enabled($post);
    }

    /**
     * Public post types with an editor.
     *
     * @return string[]
     */
    private static function postTypes(): array
    {
        return array_values(array_filter(
            get_post_types(['public' => true]),
            static fn (string $type): bool => $type !== 'attachment' && post_type_supports($type, 'editor')
        ));
    }
}
