<?php
/**
 * Royal Personal Finance Plugin Updater
 *
 * Checks for updates from the public GitHub repository manifest and GitHub Releases.
 *
 * @package Royal_Personal_Finance
 */

defined('ABSPATH') || exit;

class Royal_Personal_Finance_Updater {

    /**
     * Full path to the main plugin file.
     *
     * @var string
     */
    private $plugin_file;

    /**
     * Plugin basename (e.g. 'royal-personal-finance/royal-personal-finance.php').
     *
     * @var string
     */
    private $plugin_slug;

    /**
     * URL to the remote royal-personal-finance.json metadata file.
     *
     * @var string
     */
    private $update_json_url;

    /**
     * Transient cache key for remote update metadata.
     *
     * @var string
     */
    private $cache_key = 'royal_personal_finance_update_info_cache';

    /**
     * Constructor.
     *
     * @param string $plugin_file     Full path to the main plugin file.
     * @param string $update_json_url Remote URL to the update manifest JSON.
     */
    public function __construct($plugin_file, $update_json_url) {
        $this->plugin_file     = $plugin_file;
        $this->plugin_slug     = plugin_basename($this->plugin_file);
        $this->update_json_url = $update_json_url;

        add_filter('pre_set_site_transient_update_plugins', [$this, 'check_for_update']);
        add_filter('site_transient_update_plugins', [$this, 'inject_update_info']);
        add_filter('plugins_api', [$this, 'plugin_api_details'], 10, 3);
        add_filter('upgrader_source_selection', [$this, 'fix_source_directory_name'], 10, 4);
        add_action('upgrader_process_complete', [$this, 'purge_update_cache'], 10, 2);
    }

    /**
     * Resolve current installed plugin version.
     *
     * @return string
     */
    private function get_current_version() {
        if (defined('RPF_VERSION') && !empty(RPF_VERSION)) {
            return RPF_VERSION;
        }

        if (!function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin_data = get_plugin_data($this->plugin_file);
        return !empty($plugin_data['Version']) ? $plugin_data['Version'] : '26.12.01';
    }

    /**
     * Return local bundled plugin icon URLs.
     *
     * @return array
     */
    private function get_local_icons() {
        $assets_url = plugin_dir_url($this->plugin_file) . 'assets/images/';
        return [
            '1x' => $assets_url . 'royal-personal-finance-icon-128x128.png',
            '2x' => $assets_url . 'royal-personal-finance-icon-256x256.png',
        ];
    }

    /**
     * Return local bundled plugin banner URLs.
     *
     * @return array
     */
    private function get_local_banners() {
        $assets_url = plugin_dir_url($this->plugin_file) . 'assets/images/';
        return [
            'low'  => $assets_url . 'royal-personal-finance-772x250.jpg',
            'high' => $assets_url . 'royal-personal-finance-1544x500.jpg',
        ];
    }

    /**
     * Fetch remote update metadata with 6-hour transient caching.
     *
     * @param bool $force_refresh Skip cached transient when true.
     * @return object|false
     */
    private function get_remote_update_data($force_refresh = false) {
        if (!$force_refresh && is_admin() && current_user_can('update_plugins') && !empty($_GET['force-check'])) {
            $force_refresh = true;
        }

        $update_data = $force_refresh ? false : get_site_transient($this->cache_key);

        if (false === $update_data) {
            $request_url = add_query_arg('rpf_check', time(), $this->update_json_url);
            $response    = wp_remote_get(
                $request_url,
                [
                    'timeout'   => 10,
                    'sslverify' => true,
                ]
            );

            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                return false;
            }

            $raw_body    = wp_remote_retrieve_body($response);
            $clean_body  = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $raw_body));
            $update_data = json_decode($clean_body);

            if (is_object($update_data) && !empty($update_data->version)) {
                set_site_transient($this->cache_key, $update_data, 6 * HOUR_IN_SECONDS);
            } else {
                return false;
            }
        }

        return $update_data;
    }

    /**
     * Check remote manifest for available plugin updates.
     *
     * @param object $transient WordPress update_plugins transient.
     * @return object
     */
    public function check_for_update($transient) {
        if (!is_object($transient) || empty($transient->checked)) {
            return $transient;
        }

        $update_data = $this->get_remote_update_data();
        if (!is_object($update_data) || empty($update_data->version)) {
            return $transient;
        }

        $current_version = $this->get_current_version();
        $slug            = basename($this->plugin_slug, '.php');
        $icons           = !empty($update_data->icons) ? array_merge($this->get_local_icons(), (array) $update_data->icons) : $this->get_local_icons();
        $banners         = !empty($update_data->banners) ? array_merge($this->get_local_banners(), (array) $update_data->banners) : $this->get_local_banners();

        if (!isset($transient->response) || !is_array($transient->response)) {
            $transient->response = [];
        }
        if (!isset($transient->no_update) || !is_array($transient->no_update)) {
            $transient->no_update = [];
        }

        if (version_compare($current_version, $update_data->version, '<')) {
            $transient->response[$this->plugin_slug] = (object) [
                'id'            => $this->plugin_slug,
                'slug'          => $slug,
                'plugin'        => $this->plugin_slug,
                'new_version'   => $update_data->version,
                'package'       => $update_data->download_url ?? '',
                'url'           => $update_data->homepage ?? 'https://github.com/Royal-Technologies/royal-personal-finance',
                'icons'         => $icons,
                'banners'       => $banners,
                'banners_rtl'   => [],
                'requires'      => $update_data->requires ?? '6.0',
                'tested'        => $update_data->tested ?? '6.7',
                'requires_php'  => $update_data->requires_php ?? '7.4',
                'compatibility' => new stdClass(),
            ];
            unset($transient->no_update[$this->plugin_slug]);
        } else {
            $transient->no_update[$this->plugin_slug] = (object) [
                'id'            => $this->plugin_slug,
                'slug'          => $slug,
                'plugin'        => $this->plugin_slug,
                'new_version'   => $current_version,
                'package'       => '',
                'url'           => $update_data->homepage ?? 'https://github.com/Royal-Technologies/royal-personal-finance',
                'icons'         => $this->get_local_icons(),
                'banners'       => $this->get_local_banners(),
                'banners_rtl'   => [],
                'requires'      => $update_data->requires ?? '6.0',
                'tested'        => $update_data->tested ?? '6.7',
                'requires_php'  => $update_data->requires_php ?? '7.4',
                'compatibility' => new stdClass(),
            ];
            unset($transient->response[$this->plugin_slug]);
        }

        return $transient;
    }

    /**
     * Ensure transient remains clean and WordPress enables Auto-Updates UI.
     *
     * @param object $transient WordPress update_plugins transient.
     * @return object
     */
    public function inject_update_info($transient) {
        if (!is_object($transient)) {
            $transient = new stdClass();
        }

        $current_version = $this->get_current_version();

        if (!empty($transient->response[$this->plugin_slug])) {
            $new_version = $transient->response[$this->plugin_slug]->new_version ?? '';
            if (!empty($new_version) && version_compare($current_version, $new_version, '>=')) {
                unset($transient->response[$this->plugin_slug]);
            }
        }

        if (empty($transient->response[$this->plugin_slug])) {
            if (!isset($transient->no_update) || !is_array($transient->no_update)) {
                $transient->no_update = [];
            }

            if (!isset($transient->no_update[$this->plugin_slug])) {
                $transient->no_update[$this->plugin_slug] = (object) [
                    'id'            => $this->plugin_slug,
                    'slug'          => basename($this->plugin_slug, '.php'),
                    'plugin'        => $this->plugin_slug,
                    'new_version'   => $current_version,
                    'package'       => '',
                    'url'           => 'https://github.com/Royal-Technologies/royal-personal-finance',
                    'icons'         => $this->get_local_icons(),
                    'banners'       => $this->get_local_banners(),
                    'banners_rtl'   => [],
                    'compatibility' => new stdClass(),
                ];
            }
        }

        return $transient;
    }

    /**
     * Provide plugin details for the WordPress "View Details" modal.
     *
     * @param mixed  $result Existing API result.
     * @param string $action Requested action.
     * @param object $args   Plugin API arguments.
     * @return mixed
     */
    public function plugin_api_details($result, $action, $args) {
        $slug = basename($this->plugin_slug, '.php');

        if ('plugin_information' !== $action || empty($args->slug) || $args->slug !== $slug) {
            return $result;
        }

        $update_data = $this->get_remote_update_data();
        if (!is_object($update_data)) {
            return $result;
        }

        if (!function_exists('get_plugin_data')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugin_data = get_plugin_data($this->plugin_file);
        $author_name = !empty($plugin_data['Author']) ? $plugin_data['Author'] : 'Royal Technologies';
        $author_uri  = !empty($plugin_data['AuthorURI']) ? $plugin_data['AuthorURI'] : 'https://www.royaltechbd.com';

        $icons   = !empty($update_data->icons) ? array_merge($this->get_local_icons(), (array) $update_data->icons) : $this->get_local_icons();
        $banners = !empty($update_data->banners) ? array_merge($this->get_local_banners(), (array) $update_data->banners) : $this->get_local_banners();

        return (object) [
            'name'          => !empty($plugin_data['Name']) ? $plugin_data['Name'] : 'Royal Personal Finance',
            'slug'          => $slug,
            'version'       => $update_data->version,
            'author'        => sprintf('<a href="%s">%s</a>', esc_url($author_uri), esc_html($author_name)),
            'homepage'      => $update_data->homepage ?? 'https://github.com/Royal-Technologies/royal-personal-finance',
            'download_link' => $update_data->download_url ?? '',
            'requires'      => $update_data->requires ?? '6.0',
            'tested'        => $update_data->tested ?? '6.7',
            'requires_php'  => $update_data->requires_php ?? '7.4',
            'last_updated'  => $update_data->last_updated ?? '',
            'sections'      => (array) ($update_data->sections ?? []),
            'banners'       => $banners,
            'icons'         => $icons,
        ];
    }

    /**
     * Ensure extracted zip folder matches the plugin directory slug on upgrade.
     *
     * @param string      $source        File source location.
     * @param string      $remote_source Remote file source location.
     * @param WP_Upgrader $upgrader      WP_Upgrader instance.
     * @param array       $hook_extra    Extra arguments passed to hooked filters.
     * @return string
     */
    public function fix_source_directory_name($source, $remote_source, $upgrader, $hook_extra) {
        global $wp_filesystem;

        if (empty($hook_extra['plugin']) || $hook_extra['plugin'] !== $this->plugin_slug) {
            return $source;
        }

        $expected_dir = dirname($this->plugin_slug);
        $current_dir  = basename(untrailingslashit($source));

        if ($current_dir === $expected_dir) {
            return $source;
        }

        $corrected_source = trailingslashit($remote_source) . trailingslashit($expected_dir);
        if ($wp_filesystem && $wp_filesystem->move($source, $corrected_source)) {
            return $corrected_source;
        }

        return $source;
    }

    /**
     * Clear update caches after plugin upgrade completes.
     *
     * @param WP_Upgrader $upgrader WP_Upgrader instance.
     * @param array       $options  Upgrade action details.
     */
    public function purge_update_cache($upgrader, $options) {
        if (isset($options['action'], $options['type']) && 'update' === $options['action'] && 'plugin' === $options['type']) {
            if (isset($options['plugins']) && in_array($this->plugin_slug, (array) $options['plugins'], true)) {
                delete_site_transient('update_plugins');
                delete_site_transient($this->cache_key);
            }
        }
    }
}
