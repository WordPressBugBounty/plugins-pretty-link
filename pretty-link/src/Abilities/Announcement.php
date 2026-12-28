<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use PrettyLinks\Admin\Notices;
use PrettyLinks\Admin\Pages\Options;

/**
 * One-time, dismissible "new: AI (MCP)" notice on the Pretty Links screens,
 * linking to the AI (MCP) options tab. Only queued on WordPress 6.9+, where
 * the feature works; older sites get it after they update.
 */
final class Announcement
{
    public const NOTICE_ID = 'ai-mcp';

    /**
     * Queue the notice once. Safe to call on every admin request.
     *
     * @return void
     */
    public static function maybeRegister(): void
    {
        if (!function_exists('wp_register_ability') || wp_doing_ajax()) {
            return;
        }

        $message = sprintf(
            // translators: %1$s: open link, %2$s: close link.
            __('New: AI assistants like Claude, Grok Build and VS Code can now create your Pretty Links and pull your click reports. %1$sSet up AI (MCP)%2$s', 'pretty-link'),
            '<a href="' . esc_url(admin_url('admin.php?page=' . Options::SLUG . '#ai')) . '">',
            '</a>'
        );

        Notices::addOnce(self::NOTICE_ID, 'info', $message);
    }
}
