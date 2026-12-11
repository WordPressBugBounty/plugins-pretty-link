<?php

declare(strict_types=1);

namespace PrettyLinks\Rest\Controllers;

use PrettyLinks\Abilities\Ability;
use PrettyLinks\Abilities\ActivityLog;
use PrettyLinks\Abilities\Connection;
use PrettyLinks\Abilities\Settings;
use PrettyLinks\Addons\AddonInstaller;
use WP_Application_Passwords;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Backs the AI (MCP) options tab: connection status, the MCP Adapter
 * install/activate button, and the per-ability and read-only switches.
 */
class AiController extends BaseController
{
    /**
     * WordPress's MCP Adapter plugin (wordpress.org/plugins/mcp-adapter).
     */
    private const ADAPTER_FILE = 'mcp-adapter/mcp-adapter.php';

    private const ADAPTER_ZIP = 'https://downloads.wordpress.org/plugin/mcp-adapter.zip';

    private const ADAPTER_PAGE = 'https://wordpress.org/plugins/mcp-adapter/';

    /**
     * Step-by-step connection guide for each AI app.
     *
     * Placeholder until the docs page is published.
     */
    private const GUIDE_URL = 'https://prettylinks.com/docs/connect-ai-assistants/';

    /**
     * Set once the MCP Adapter is installed or activated from this tab, so a
     * fresh setup isn't greeted with "already connected?" guidance.
     */
    private const OPTION_SET_UP_HERE = 'prli_mcp_adapter_set_up_here';

    /**
     * Name given to Application Passwords created from the tab.
     */
    private const APP_PASSWORD_NAME = 'Pretty Links AI (MCP)';

    /**
     * Route of the adapter's default MCP server.
     */
    private const SERVER_ROUTE = 'mcp/mcp-adapter-default-server';

    /**
     * Activity log rows per page.
     */
    private const LOG_PER_PAGE = 20;

    /**
     * Registers the AI REST routes.
     *
     * @return void
     */
    public function register(): void
    {
        register_rest_route($this->namespace(), '/ai', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'index'],
                'permission_callback' => $this->permission(),
            ],
            [
                'methods'             => WP_REST_Server::EDITABLE,
                'callback'            => [$this, 'update'],
                'permission_callback' => $this->permission(),
                'args'                => [
                    'read_only' => ['type' => 'boolean'],
                    'disabled'  => [
                        'type'  => 'array',
                        'items' => ['type' => 'string'],
                    ],
                ],
            ],
        ]);

        register_rest_route($this->namespace(), '/ai/log', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'log'],
                'permission_callback' => $this->permission(),
                'args'                => [
                    'page'         => [
                        'type'    => 'integer',
                        'minimum' => 1,
                        'default' => 1,
                    ],
                    'changes_only' => [
                        'type'    => 'boolean',
                        'default' => true,
                    ],
                ],
            ],
        ]);

        register_rest_route($this->namespace(), '/ai/app-password', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'createAppPassword'],
                'permission_callback' => $this->permission(),
            ],
        ]);

        register_rest_route($this->namespace(), '/ai/adapter', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'installAdapter'],
                'permission_callback' => $this->permission(),
            ],
        ]);
    }

    /**
     * Connection status, settings and the list of abilities.
     *
     * @return WP_REST_Response
     */
    public function index(): WP_REST_Response
    {
        return new WP_REST_Response($this->payload());
    }

    /**
     * Save the read-only mode and switched-off abilities.
     *
     * @param WP_REST_Request $request Incoming REST request.
     *
     * @return WP_REST_Response
     */
    public function update(WP_REST_Request $request): WP_REST_Response
    {
        Settings::save(array_intersect_key((array) $request->get_json_params(), array_flip(['read_only', 'disabled'])));
        return new WP_REST_Response($this->payload());
    }

    /**
     * A page of the AI activity log.
     *
     * @param WP_REST_Request $request Incoming REST request.
     *
     * @return WP_REST_Response
     */
    public function log(WP_REST_Request $request): WP_REST_Response
    {
        return new WP_REST_Response(ActivityLog::page(
            (int) $request->get_param('page'),
            self::LOG_PER_PAGE,
            (bool) $request->get_param('changes_only')
        ));
    }

    /**
     * Create an Application Password for the current user so the tab can
     * fill it into the connection config. WordPress returns the password
     * only this once; it's listed (and revocable) on the user's profile.
     *
     * @return WP_REST_Response
     */
    public function createAppPassword(): WP_REST_Response
    {
        $user = wp_get_current_user();
        // Same capability core's own application-passwords endpoint checks.
        if (!current_user_can('create_app_password', $user->ID)) {
            return new WP_REST_Response([
                'code'    => 'forbidden',
                'message' => __('You are not allowed to create Application Passwords.', 'pretty-link'),
            ], 403);
        }
        if (!wp_is_application_passwords_available_for_user($user)) {
            return new WP_REST_Response([
                'code'    => 'app_passwords_unavailable',
                'message' => __('Application Passwords are turned off for your account.', 'pretty-link'),
            ], 400);
        }

        // Dated, so several created over time can be told apart on the profile.
        $name    = sprintf(
            '%s (%s)',
            self::APP_PASSWORD_NAME,
            wp_date(get_option('date_format') . ' ' . get_option('time_format'))
        );
        $created = WP_Application_Passwords::create_new_application_password(
            $user->ID,
            ['name' => $name]
        );
        if (is_wp_error($created)) {
            return new WP_REST_Response([
                'code'    => $created->get_error_code(),
                'message' => $created->get_error_message(),
            ], 400);
        }

        return new WP_REST_Response([
            'password' => WP_Application_Passwords::chunk_password($created[0]),
            'name'     => $name,
        ]);
    }

    /**
     * Install and/or activate the MCP Adapter plugin.
     *
     * @return WP_REST_Response
     */
    public function installAdapter(): WP_REST_Response
    {
        $state = $this->adapterState();
        $cap   = $state === 'missing' ? 'install_plugins' : 'activate_plugins';
        if (!current_user_can($cap)) {
            return new WP_REST_Response([
                'code'    => 'forbidden',
                'message' => __('You do not have permission to install or activate plugins on this site.', 'pretty-link'),
            ], 403);
        }

        $result = (new AddonInstaller())->installFromUrl(self::ADAPTER_ZIP, self::ADAPTER_FILE);
        if (empty($result['success'])) {
            return new WP_REST_Response([
                'code'    => (string) ($result['code'] ?? 'install_failed'),
                'message' => (string) ($result['message'] ?? __('The official WordPress MCP Adapter plugin could not be installed.', 'pretty-link')),
            ], 500);
        }
        update_option(self::OPTION_SET_UP_HERE, true, false);
        return new WP_REST_Response($this->payload());
    }

    /**
     * Everything the tab renders.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $settings  = Settings::get();
        $adapter   = $this->adapterState();
        $connected = Connection::latest() !== null;
        $user      = wp_get_current_user();

        return [
            'wp_supported'      => function_exists('wp_get_abilities'),
            'adapter'           => $adapter,
            'can_install'       => current_user_can($adapter === 'missing' ? 'install_plugins' : 'activate_plugins'),
            'adapter_page'      => self::ADAPTER_PAGE,
            'guide_url'         => self::GUIDE_URL,
            'server_url'        => rest_url(self::SERVER_ROUTE),
            'username'          => (string) $user->user_login,
            'app_passwords'     => wp_is_application_passwords_available_for_user($user)
                && current_user_can('create_app_password', $user->ID),
            'app_password_url'  => admin_url('profile.php#application-passwords-section'),
            'has_app_passwords' => WP_Application_Passwords::get_user_application_passwords($user->ID) !== [],
            'connected'         => $connected,
            // The adapter was already in use before Pretty Links (or an
            // assistant has connected), so existing connections already
            // reach Pretty Links' tools and the tab says so up front.
            'adapter_detected'  => $adapter === 'active'
                && ($connected || !get_option(self::OPTION_SET_UP_HERE)),
            'read_only'         => $settings['read_only'],
            'disabled'          => $settings['disabled'],
            'abilities'         => $this->abilities(),
        ];
    }

    /**
     * `missing`, `inactive` or `active`.
     *
     * @return string
     */
    private function adapterState(): string
    {
        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (!file_exists(WP_PLUGIN_DIR . '/' . self::ADAPTER_FILE)) {
            return 'missing';
        }
        return is_plugin_active(self::ADAPTER_FILE) ? 'active' : 'inactive';
    }

    /**
     * Every Pretty Links ability (Lite's and extensions'), in registration order.
     *
     * @return list<array<string, mixed>>
     */
    private function abilities(): array
    {
        if (!function_exists('wp_get_abilities')) {
            return [];
        }
        $out = [];
        foreach (wp_get_abilities() as $ability) {
            if ($ability->get_category() !== Ability::CATEGORY) {
                continue;
            }
            $meta  = $ability->get_meta();
            $out[] = [
                'name'        => $ability->get_name(),
                'label'       => $ability->get_label(),
                'description' => $ability->get_description(),
                'group'       => (string) ($meta[Ability::META_GROUP] ?? ''),
                'readonly'    => !empty($meta['annotations']['readonly']),
                'examples'    => array_values((array) ($meta[Ability::META_EXAMPLES] ?? [])),
                // The switch this ability shares; its own name when it has no family.
                'switch'      => (string) ($meta[Ability::META_FAMILY] ?? $ability->get_name()),
                'switchLabel' => (string) ($meta[Ability::META_FAMILY_LABEL] ?? $ability->get_label()),
            ];
        }
        return $out;
    }
}
