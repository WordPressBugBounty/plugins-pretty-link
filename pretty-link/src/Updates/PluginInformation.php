<?php

declare(strict_types=1);

namespace PrettyLinks\Updates;

defined('ABSPATH') || exit;

/**
 * Lets an extension take over the "View details" modal; otherwise leaves it to
 * WordPress.
 *
 * Ground Level's mothership package answers `plugins_api` for our slug and fills the
 * payload (name, version, last_updated, download_link, sections) only when
 * its version check succeeds. It returns the object either way. Core treats
 * ANY non-false return from `plugins_api` as authoritative and stops there, so
 * whenever the licensing server is unreachable, the license is inactive, or
 * the product lookup fails, the user would get a modal containing nothing but
 * a slug.
 *
 * GL runs its payload through the `{slug}_plugin_information` filter before
 * returning it. By default this class returns false from that filter, which
 * makes GL's own callback return false so core carries on to wp.org and builds
 * the modal (listing, version, "Update Now") like it does for any other
 * wp.org plugin. No wp.org request is made here in that case.
 *
 * An extension that supplies its own packages can opt in through the
 * `prli_override_plugin_information` filter. Then a fully empty GL payload is
 * still discarded (falling through to wp.org), and any other payload gets the
 * wp.org listing laid over it, with only GL's version and download link kept
 * so the update installs the right package. If wp.org can't be reached, GL's
 * payload is returned as it is.
 */
class PluginInformation
{
    /**
     * Registers the guard.
     *
     * Priority 5 so it runs ahead of any later enrichment of the payload. When
     * this bails out to false, a later callback that expects an object sees a
     * non-object and passes it straight through.
     *
     * @return void
     */
    public function register(): void
    {
        add_filter('pretty-link_plugin_information', [$this, 'discardEmptyPayload'], 5);
        add_filter('pretty-link_plugin_information', [$this, 'useWordPressOrgListing'], 5);
    }

    /**
     * Falls back to WordPress.org unless an extension overrides the modal and
     * GL's lookup produced something usable.
     *
     * @param  mixed $info The plugin information object GL assembled.
     * @return mixed The object when the override is on and it carries real
     *               data, false otherwise.
     */
    public function discardEmptyPayload($info)
    {
        if (!is_object($info)) {
            return $info;
        }

        /**
         * Filters whether the plugin's "View details" modal is built from the
         * update server's payload instead of WordPress.org's listing.
         *
         * Off by default: the payload is discarded and core builds the modal
         * from wp.org like it does for any other wp.org plugin.
         *
         * @param bool $override True to use the update server's payload.
         */
        if (!apply_filters('prli_override_plugin_information', false)) {
            return false;
        }

        // GL sets every one of these together, and only on a successful check.
        // A payload with none of them is the failure shape — nothing but the
        // slug it was seeded with.
        if (
            empty($info->version)
            && empty($info->download_link)
            && empty($info->sections)
            && empty($info->name)
        ) {
            return false;
        }

        return $info;
    }

    /**
     * Swaps in the wp.org listing, keeping GL's version and download link.
     *
     * Only reached with an object when the override is on; with it off the
     * payload is already false and passes straight through.
     *
     * Calls the wp.org Plugin API directly, the way core's `plugins_api()`
     * does. Going through `plugins_api()` would hit GL's own handler for this
     * slug again and recurse.
     *
     * @param  mixed $info The plugin information object GL assembled.
     * @return mixed The wp.org listing with GL's version and download link, or
     *               the untouched object when wp.org can't be reached.
     */
    public function useWordPressOrgListing($info)
    {
        if (!is_object($info)) {
            return $info;
        }

        $response = wp_remote_get(
            add_query_arg(
                [
                    'action'  => 'plugin_information',
                    'request' => [
                        'slug'   => 'pretty-link',
                        'locale' => get_user_locale(),
                    ],
                ],
                'https://api.wordpress.org/plugins/info/1.2/'
            ),
            ['timeout' => 3]
        );

        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            return $info;
        }

        $listing = json_decode(wp_remote_retrieve_body($response), true);

        // A 200 can still carry a body that isn't a listing; swapping that in
        // would bring the empty modal back.
        if (
            !is_array($listing)
            || isset($listing['error'])
            || empty($listing['name'])
            || empty($listing['sections'])
            || !is_array($listing['sections'])
        ) {
            return $info;
        }

        $listing = (object) $listing;

        // Version and link are a pair. An unlicensed GL check gives a version
        // with an empty link; filling the link from wp.org would put a live
        // "Update Now" in the modal for a package that can't be downloaded.
        if (!empty($info->version)) {
            $listing->version       = $info->version;
            $listing->download_link = $info->download_link ?? '';
        }

        return $listing;
    }
}
