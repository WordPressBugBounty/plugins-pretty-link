<?php

declare(strict_types=1);

namespace PrettyLinks\Abilities;

use PrettyLinks\Admin\Page;
use PrettyLinks\Rest\Router;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Shared plumbing for Pretty Links abilities (WordPress Abilities API, 6.9+).
 *
 * Every ability runs through the matching `pretty-links/v1` REST route via
 * an internal `rest_do_request()`, so abilities get the same validation,
 * permission checks and extension hooks (extension link fields, filters)
 * as the admin UI, with no second code path to keep in sync.
 *
 * Extensions register their own abilities with {@see self::args()} and
 * {@see self::dispatch()} from the `wp_abilities_api_init` action.
 *
 * Nothing here runs below WordPress 6.9: the Abilities API hooks never fire
 * there, so no ability is registered and nothing is exposed.
 *
 * @api
 */
final class Ability
{
    /**
     * Ability category shared by Lite and its extensions.
     *
     * @api
     */
    public const CATEGORY = 'pretty-links';

    /**
     * Ability name prefix (`pretty-links/<ability>`).
     *
     * @api
     */
    public const PREFIX = 'pretty-links/';

    /**
     * Meta key holding the product name an ability is grouped under.
     *
     * @api
     */
    public const META_GROUP = 'pretty_links_group';

    /**
     * Meta key holding example prompts shown next to the ability on the
     * AI (MCP) settings tab.
     *
     * @api
     */
    public const META_EXAMPLES = 'pretty_links_examples';

    /**
     * Meta keys for the switch family an ability belongs to: abilities in
     * one family share a single on/off switch on the AI (MCP) settings tab.
     *
     * @api
     */
    public const META_FAMILY = 'pretty_links_family';

    /**
     * @api
     */
    public const META_FAMILY_LABEL = 'pretty_links_family_label';

    /**
     * Build `wp_register_ability()` args with the shared defaults: the
     * Pretty Links category, the admin capability check, REST + MCP
     * exposure, and the given behaviour annotations.
     *
     * @api
     *
     * @param string               $label       Short human label.
     * @param string               $description What the ability does, written for an AI agent.
     * @param array<string, mixed> $inputSchema JSON schema for the input.
     * @param callable             $execute     Receives the validated input array.
     * @param array<string, bool>  $annotations `readonly`, `destructive` and/or `idempotent`.
     * @param string               $group       Product name the ability is listed under on the
     *                                          AI (MCP) settings tab, e.g. the add-on's name.
     *
     * @return array<string, mixed>
     */
    public static function args(
        string $label,
        string $description,
        array $inputSchema,
        callable $execute,
        array $annotations,
        string $group
    ): array {
        return [
            'label'               => $label,
            'description'         => $description,
            'category'            => self::CATEGORY,
            'input_schema'        => $inputSchema,
            'execute_callback'    => static function ($input = null) use ($execute) {
                Connection::recordUse();
                return $execute((array) ($input ?? []));
            },
            'permission_callback' => [self::class, 'permission'],
            'meta'                => [
                'annotations'  => $annotations,
                'show_in_rest' => true,
                'mcp'          => ['public' => true],
                self::META_GROUP => $group,
            ],
        ];
    }

    /**
     * Attach example prompts (things a site owner might ask an assistant)
     * to ability args built with {@see self::args()}.
     *
     * @api
     *
     * @param array<string, mixed> $args     Ability args.
     * @param string[]             $examples Example prompts.
     *
     * @return array<string, mixed>
     */
    public static function withExamples(array $args, array $examples): array
    {
        $args['meta'][self::META_EXAMPLES] = array_values(array_map('strval', $examples));
        return $args;
    }

    /**
     * Put an ability in a switch family, so it shares one on/off switch on
     * the AI (MCP) settings tab with the rest of the family (e.g. "View
     * links" covers list-links and get-link). Abilities without a family
     * get a switch of their own.
     *
     * @api
     *
     * @param array<string, mixed> $args   Ability args.
     * @param string               $family Family slug, unique within Pretty Links (e.g. `view-links`).
     * @param string               $label  Switch label shown on the tab.
     *
     * @return array<string, mixed>
     */
    public static function withFamily(array $args, string $family, string $label): array
    {
        $args['meta'][self::META_FAMILY]       = self::PREFIX . 'family-' . sanitize_key($family);
        $args['meta'][self::META_FAMILY_LABEL] = $label;
        return $args;
    }

    /**
     * Object input schema with optional properties. The empty-object
     * default lets clients call the ability with no input at all.
     * Empty `properties`/`default` are `stdClass` so they encode as `{}`,
     * not `[]`: strict MCP clients reject the whole tool list otherwise.
     *
     * @api
     *
     * @param array<string, mixed> $properties Property schemas.
     * @param string[]             $required   Required property names.
     *
     * @return array<string, mixed>
     */
    public static function objectSchema(array $properties, array $required = []): array
    {
        $schema = [
            'type'       => 'object',
            'properties' => $properties === [] ? new \stdClass() : $properties,
            'default'    => new \stdClass(),
        ];
        if ($required !== []) {
            $schema['required'] = $required;
            unset($schema['default']);
        }
        return $schema;
    }

    /**
     * Same capability the admin UI and REST routes require.
     *
     * @api
     *
     * @return boolean
     */
    public static function permission(): bool
    {
        return current_user_can(Page::capability());
    }

    /**
     * Run a `pretty-links/v1` REST route in-process.
     *
     * GET and DELETE send `$params` as the query string; other methods send
     * them as the JSON body, which is what the controllers read.
     *
     * @api
     *
     * @param string               $method HTTP method.
     * @param string               $route  Route under the namespace, e.g. `/links/5`.
     * @param array<string, mixed> $params Request parameters.
     *
     * @return WP_REST_Response|WP_Error The response, or an error for any 4xx/5xx.
     */
    public static function dispatch(string $method, string $route, array $params = [])
    {
        $request = new WP_REST_Request($method, '/' . Router::NAMESPACE . $route);
        if (in_array($method, ['GET', 'DELETE'], true)) {
            $request->set_query_params($params);
        } else {
            $request->set_header('Content-Type', 'application/json');
            $request->set_body((string) wp_json_encode((object) $params));
        }

        $response = rest_do_request($request);
        if ($response->get_status() >= 400) {
            return self::toError($response);
        }
        return $response;
    }

    /**
     * Dispatch and return just the response data.
     *
     * @api
     *
     * @param string               $method HTTP method.
     * @param string               $route  Route under the namespace.
     * @param array<string, mixed> $params Request parameters.
     *
     * @return mixed|WP_Error
     */
    public static function data(string $method, string $route, array $params = [])
    {
        $response = self::dispatch($method, $route, $params);
        return $response instanceof WP_Error ? $response : $response->get_data();
    }

    /**
     * Dispatch a paginated list route and return its rows under `$key`
     * along with the `X-WP-Total` / `X-WP-TotalPages` counts.
     *
     * @api
     *
     * @param string               $route  Route under the namespace.
     * @param array<string, mixed> $params Query parameters.
     * @param string               $key    Key the rows are returned under.
     *
     * @return array<string, mixed>|WP_Error
     */
    public static function paged(string $route, array $params, string $key)
    {
        $response = self::dispatch('GET', $route, $params);
        if ($response instanceof WP_Error) {
            return $response;
        }
        $headers = $response->get_headers();
        return [
            $key          => $response->get_data(),
            'total'       => (int) ($headers['X-WP-Total'] ?? 0),
            'total_pages' => (int) ($headers['X-WP-TotalPages'] ?? 0),
        ];
    }

    /**
     * Optional link-id filter for reports.
     *
     * @api
     *
     * @return array<string, mixed>
     */
    public static function linkIdsProperty(): array
    {
        return [
            'type'        => 'array',
            'items'       => [
                'type'    => 'integer',
                'minimum' => 1,
            ],
            'description' => __('Limit to these link IDs. Omit for the whole site.', 'pretty-link'),
        ];
    }

    /**
     * Map report input onto the REST query: `link_ids` goes over the wire
     * as a comma-separated string.
     *
     * @api
     *
     * @param array<string, mixed> $input Ability input.
     *
     * @return array<string, mixed>
     */
    public static function reportParams(array $input): array
    {
        if (isset($input['link_ids'])) {
            $input['link_ids'] = implode(',', array_map('intval', (array) $input['link_ids']));
        }
        return $input;
    }

    /**
     * Turn a failed response into a WP_Error the agent can read. Covers both
     * our controllers' `['error' => code, 'message'|'messages' => …]` bodies
     * and core's `['code' => …, 'message' => …]` ones (bad route, permissions).
     *
     * @param WP_REST_Response $response Failed response.
     *
     * @return WP_Error
     */
    private static function toError(WP_REST_Response $response): WP_Error
    {
        $data    = (array) $response->get_data();
        $code    = (string) ($data['error'] ?? $data['code'] ?? 'request_failed');
        $message = (string) ($data['message'] ?? '');
        if ($message === '' && !empty($data['messages']) && is_array($data['messages'])) {
            $message = implode(' ', array_map('strval', $data['messages']));
        }
        if ($message === '') {
            // Bare codes like `slug_in_use` read as "Slug in use".
            $message = ucfirst(str_replace('_', ' ', $code));
        }
        return new WP_Error('pretty_links_' . $code, $message, ['status' => $response->get_status()]);
    }
}
