<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

/**
 * Has an AI assistant actually connected? Answers from two places and keeps
 * the most recent: the MCP Adapter's per-user session records (written the
 * moment a client connects, with the client's name), and our own record of
 * the last time any Pretty Links ability ran (covers sessionless clients).
 */
final class Connection
{
    /**
     * Our record: `['user_id' => int, 'time' => int]`.
     */
    public const OPTION = 'prli_mcp_last_used';

    /**
     * The MCP Adapter's session user meta key (suffixed with the blog ID on
     * multisite).
     */
    private const SESSIONS_META = 'mcp_adapter_sessions';

    /**
     * Only rewrite our record when it's at least this old (seconds), so a
     * busy assistant doesn't write the option on every call.
     */
    private const RECORD_INTERVAL = 60;

    /**
     * Note that an ability just ran.
     *
     * @return void
     */
    public static function recordUse(): void
    {
        $last = get_option(self::OPTION, []);
        $now  = time();
        if (is_array($last) && $now - (int) ($last['time'] ?? 0) < self::RECORD_INTERVAL) {
            return;
        }
        update_option(self::OPTION, [
            'user_id' => get_current_user_id(),
            'time'    => $now,
        ], false);
    }

    /**
     * The most recent sign of a connected assistant, or null if none.
     *
     * @return array{client: string, user: string, time: int}|null
     */
    public static function latest(): ?array
    {
        $latest = null;

        $ours = get_option(self::OPTION, []);
        if (is_array($ours) && !empty($ours['time'])) {
            $latest = [
                'client'  => '',
                'user_id' => (int) ($ours['user_id'] ?? 0),
                'time'    => (int) $ours['time'],
            ];
        }

        foreach (self::sessions() as $session) {
            if ($latest === null || $session['time'] > $latest['time']) {
                $latest = $session;
            }
        }

        if ($latest === null) {
            return null;
        }
        $user = get_userdata($latest['user_id']);
        return [
            'client' => $latest['client'],
            'user'   => $user ? (string) $user->display_name : '',
            'time'   => $latest['time'],
        ];
    }

    /**
     * Name of the MCP client making the current request (e.g. "Claude
     * Desktop"), from the adapter's session for the `Mcp-Session-Id` header.
     * Empty when the request isn't an MCP session.
     *
     * @return string
     */
    public static function currentClient(): string
    {
        $sessionId = isset($_SERVER['HTTP_MCP_SESSION_ID'])
            ? sanitize_text_field(wp_unslash($_SERVER['HTTP_MCP_SESSION_ID']))
            : '';
        if ($sessionId === '') {
            return '';
        }
        $sessions = get_user_meta(get_current_user_id(), self::sessionsKey(), true);
        if (!is_array($sessions) || !isset($sessions[$sessionId]) || !is_array($sessions[$sessionId])) {
            return '';
        }
        return (string) ($sessions[$sessionId]['client_params']['clientInfo']['name'] ?? '');
    }

    /**
     * Each user's most recent MCP Adapter session on this site.
     *
     * @return list<array{client: string, user_id: int, time: int}>
     */
    private static function sessions(): array
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", self::sessionsKey()),
            ARRAY_A
        );

        $out = [];
        foreach ((array) $rows as $row) {
            $sessions = maybe_unserialize($row['meta_value']);
            if (!is_array($sessions)) {
                continue;
            }
            foreach ($sessions as $session) {
                if (!is_array($session) || empty($session['last_activity'])) {
                    continue;
                }
                $out[] = [
                    'client'  => (string) ($session['client_params']['clientInfo']['name'] ?? ''),
                    'user_id' => (int) $row['user_id'],
                    'time'    => (int) $session['last_activity'],
                ];
            }
        }
        return $out;
    }

    /**
     * The adapter's session user meta key on this site.
     *
     * @return string
     */
    private static function sessionsKey(): string
    {
        return is_multisite() ? self::SESSIONS_META . '_' . get_current_blog_id() : self::SESSIONS_META;
    }
}
