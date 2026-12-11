<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use WP_Error;

/**
 * What AI assistants did through the Pretty Links abilities, for the
 * Activity list on the AI (MCP) options tab. One row per ability run, kept
 * for {@see self::RETENTION_DAYS} days.
 */
final class ActivityLog
{
    public const RETENTION_DAYS = 90;

    /**
     * Set while a prune has run in the last day, so pruning costs one query
     * a day rather than one per ability call.
     */
    private const PRUNED_TRANSIENT = 'prli_mcp_log_pruned';

    /**
     * Longest `details` (the ability input as JSON) kept per row.
     */
    private const DETAILS_MAX = 2000;

    /**
     * Record one ability run.
     *
     * @param string  $ability  Full ability name.
     * @param boolean $readonly Whether the ability only reads.
     * @param mixed   $input    Ability input.
     * @param mixed   $result   Ability result, or a WP_Error.
     *
     * @return void
     */
    public static function record(string $ability, bool $readonly, $input, $result): void
    {
        global $wpdb;

        $failed = $result instanceof WP_Error;
        $wpdb->insert(
            self::table(),
            [
                'created_at' => current_time('mysql', true),
                'user_id'    => get_current_user_id(),
                'client'     => mb_substr(Connection::currentClient(), 0, 100),
                'ability'    => $ability,
                'readonly'   => $readonly ? 1 : 0,
                'outcome'    => $failed ? 'error' : 'ok',
                'summary'    => mb_substr($failed ? $result->get_error_message() : self::target($input, $result), 0, 255),
                'details'    => mb_substr((string) wp_json_encode($input), 0, self::DETAILS_MAX),
            ],
            ['%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s']
        );

        self::maybePrune();
    }

    /**
     * One page of log rows, newest first.
     *
     * @param integer $page        1-based page.
     * @param integer $perPage     Rows per page.
     * @param boolean $changesOnly Leave out read-only look-ups.
     *
     * @return array{items: list<array<string, mixed>>, total: int, pages: int}
     */
    public static function page(int $page, int $perPage, bool $changesOnly): array
    {
        global $wpdb;
        $table = self::table();
        $where = $changesOnly ? 'WHERE readonly = 0' : '';

        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} {$where}");
        $rows  = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
                $perPage,
                ($page - 1) * $perPage
            ),
            ARRAY_A
        );

        $items = [];
        foreach ($rows as $row) {
            $user    = get_userdata((int) $row['user_id']);
            $time    = strtotime($row['created_at'] . ' UTC');
            $items[] = [
                'id'       => (int) $row['id'],
                'time'     => wp_date(get_option('date_format') . ' ' . get_option('time_format'), $time),
                'ago'      => human_time_diff($time),
                'user'     => $user ? (string) $user->display_name : '',
                'client'   => (string) $row['client'],
                'ability'  => (string) $row['ability'],
                'readonly' => (bool) $row['readonly'],
                'outcome'  => (string) $row['outcome'],
                'summary'  => (string) $row['summary'],
                'details'  => (string) $row['details'],
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'pages' => (int) ceil($total / max(1, $perPage)),
        ];
    }

    /**
     * Short "what it touched" line: the link's short URL when the result is a
     * link, otherwise the ID it was called with.
     *
     * @param mixed $input  Ability input.
     * @param mixed $result Ability result.
     *
     * @return string
     */
    private static function target($input, $result): string
    {
        if (is_array($result) && !empty($result['pretty_url'])) {
            return (string) $result['pretty_url'];
        }
        if (is_array($input) && !empty($input['id'])) {
            return '#' . (int) $input['id'];
        }
        return '';
    }

    /**
     * Delete rows past the retention window, at most once a day.
     *
     * @return void
     */
    private static function maybePrune(): void
    {
        if (get_transient(self::PRUNED_TRANSIENT)) {
            return;
        }
        global $wpdb;
        $table = self::table();
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table} WHERE created_at < %s",
                gmdate('Y-m-d H:i:s', time() - self::RETENTION_DAYS * DAY_IN_SECONDS)
            )
        );
        set_transient(self::PRUNED_TRANSIENT, 1, DAY_IN_SECONDS);
    }

    /**
     * Full table name.
     *
     * @return string
     */
    private static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'prli_mcp_log';
    }
}
