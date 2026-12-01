<?php

/** 
 * Cache Purger Common
 * 
 * This file contains the plugins common functionality
 * 
 * @since 8.1
 * @author Kevin Pirnie <me@kpirnie.com>
 * @package The Cache Purger
 * 
 */

// We don't want to allow direct access to this
defined('ABSPATH') || die('No direct script access allowed');

// check if this class already exists
if (! class_exists('KP_Cache_Purge_Common')) {

    /** 
     * Class KP_Cache_Purge_Common
     * 
     * Class for building out the common functionality for the plugin
     * 
     * @since 8.1
     * @access public
     * @author Kevin Pirnie <me@kpirnie.com>
     * @package The Cache Purger
     *  
     */
    class KP_Cache_Purge_Common
    {

        /** 
         * initialize_plugin
         * 
         * Initialize the plugin
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function initialize_plugin(): void
        {

            // once the plugins are loaded, fire up the admin
            add_action('plugins_loaded', function (): void {

                // fire up the plugin settings
                $setts = new KP_Cache_Purge_Admin();
                $setts->kpcp_admin();
            }, PHP_INT_MAX);

            // register our admin hooks
            self::register_admin_hooks();

            // register our cron hooks
            self::register_cron_hooks();

            // fire up the processor class
            $_processor = new KP_Cache_Purge_Processor();

            // run the processing
            $_processor->process();

            // clean up
            unset($_processor);
        }

        /** 
         * register_admin_hooks
         * 
         * Register the admin hooks for the plugin
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        private static function register_admin_hooks(): void
        {

            // hook the manual purge and log purge into admin-post
            add_action('admin_post_tcp_cache_purge', [__CLASS__, 'handle_manual_purge']);
            add_action('admin_post_tcp_log_purge', [__CLASS__, 'handle_log_purge']);

            // hook for clearing the purge log ajainly
            add_action('wp_ajax_tcp_clear_log', [__CLASS__, 'ajax_clear_log']);

            // move both legacy logs even if logging has since been disabled
            add_action('admin_init', function (): void {
                if (current_user_can('manage_options') && ! get_option('kpcp_private_logs_migrated')) {
                    if (self::get_log_path() !== '' && self::get_log_path('exceptions') !== '') {
                        update_option('kpcp_private_logs_migrated', true, false);
                    }
                }
            });

            // we'll need a message in wp-admin for PHP 8 compatibility
            add_action('admin_notices', function (): void {

                // if the site is under PHP 8.2
                if (version_compare(PHP_VERSION, '8.2', '<')) {

                    // show this notice
?>
                    <div class="notice notice-info is-dismissible">
                        <?php echo wp_kses_post(__("<h3>PHP Upgrade Notice</h3><p>To maintain optimal security standards, this will be the final version that supports PHP versions lower than 8.2. Your site must be upgraded in order to update the plugin to future versions.</p><p>Please see here for up to date PHP version information: <a href='https://www.php.net/supported-versions.php' target='_blank'>https://www.php.net/supported-versions.php</a></p>", 'the-cache-purger')); ?>
                    </div>
                <?php

                }

                if (get_transient('tcp_purge_notice')) {
                    delete_transient('tcp_purge_notice');
                ?>
                    <div class="notice notice-success is-dismissible">
                        <?php
                        echo wp_kses_post(__("<p>The cache purge has initialized.</p><p>The majority is run in the background, so please wait around 2 minutes for it to complete.</p>", 'the-cache-purger'));
                        ?>
                    </div>
<?php
                }
            }, PHP_INT_MAX);
        }

        /** 
         * ajax_clear_log
         * 
         * Handle the ajaxian clearing of the log
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function ajax_clear_log(): void
        {
            check_ajax_referer('tcp_log_purge');
            if (! current_user_can('manage_options')) {
                wp_send_json_error(['message' => __('Unauthorized', 'the-cache-purger')]);
            }
            if (! self::do_log_purge()) {
                wp_send_json_error(['message' => __('Could not clear the purge log.', 'the-cache-purger')], 500);
            }
            wp_send_json_success(['message' => __('Log cleared.', 'the-cache-purger')]);
        }

        /** 
         * handle_manual_purge
         * 
         * Handle the manual cache purge request
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function handle_manual_purge(): void
        {

            // only allow POST requests
            if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') {
                wp_die(__('Invalid request method.', 'the-cache-purger'), '', 405); // phpcs:ignore: WordPress.Security.EscapeOutput.OutputNotEscaped
            }

            // make sure the current user is allowed to purge
            if (! current_user_can(apply_filters('tcp_purge_capability', 'manage_options'))) {
                wp_die(__('Unauthorized', 'the-cache-purger'), '', 403); // phpcs:ignore: WordPress.Security.EscapeOutput.OutputNotEscaped
            }

            // check the nonce as well
            check_admin_referer('tcp_cache_purge');

            // setup the cache purger
            $_cp = new KP_Cache_Purge();

            // purge
            $_cp->kp_do_purge();

            // log the purge
            KPCPC::write_log("Manual Cache Cleared");

            // clean it up
            unset($_cp);

            // the a transient for showing the notice and safely redirect back
            set_transient('tcp_purge_notice', true, 60);
            wp_safe_redirect(wp_get_referer() ?: admin_url());
            exit;
        }

        /** 
         * handle_log_purge
         * 
         * Handle the log purge request
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function handle_log_purge(): void
        {

            // only allow POST requests
            if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') {
                wp_die(__('Invalid request method.', 'the-cache-purger'), '', 405); // phpcs:ignore: WordPress.Security.EscapeOutput.OutputNotEscaped
            }

            // make sure the current user is allowed to purge the log
            if (! current_user_can('manage_options')) {
                wp_die(__('Unauthorized', 'the-cache-purger'), '', 403); // phpcs:ignore: WordPress.Security.EscapeOutput.OutputNotEscaped
            }

            // verify the wp nonce was passed as well
            check_admin_referer('tcp_log_purge');

            // clear the log
            if (! self::do_log_purge()) {
                wp_die(esc_html__('Could not clear the purge log.', 'the-cache-purger'), '', 500);
            }

            // safely redirect back
            wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=kpcp_settings&tab=log'));
            exit;
        }

        /** 
         * register_cron_hooks
         * 
         * Register the cron hooks for the plugin
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        private static function register_cron_hooks(): void
        {

            // hook into the wordpress initialization
            add_action('init', function (): void {

                // get our options
                $_opts = KPCPC::get_options();

                // get our wp cron schedule info
                $_schedules = wp_get_schedules();

                // maybe schedule the cache purge
                self::maybe_schedule_cache_purge($_opts, $_schedules);

                // maybe schedule the log purge
                self::maybe_schedule_log_purge($_opts, $_schedules);

                // maybe run the long purge
                self::maybe_run_long_purge();
            }, PHP_INT_MAX);
        }

        /** 
         * maybe_schedule_cache_purge
         * 
         * Schedule the cache purge if it is allowed and not already scheduled
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @param object $_opts The options object
         * @param array $_schedules The available cron schedules
         * 
         * @return void Returns nothing
         * 
         */
        private static function maybe_schedule_cache_purge(object $_opts, array $_schedules): void
        {

            // check if scheduled purges are allowed
            if (! filter_var(($_opts->cron_schedule_allowed) ?? false, FILTER_VALIDATE_BOOLEAN)) {

                // it's off, so make sure nothing is left scheduled
                if (as_has_scheduled_action('kpcpc_the_purge')) {
                    as_unschedule_all_actions('kpcpc_the_purge');
                }

                return;
            }

            // setup our action
            add_action('kpcpc_the_purge', [__CLASS__, 'do_the_actual_purge']);

            // if it's already scheduled, bail out
            if (as_has_scheduled_action('kpcpc_the_purge')) {
                return;
            }

            // throw a hook here
            do_action('tcp_cron_cache_purge');

            // get our schedule
            $_schedule = ($_opts->cron_schedule_builtin) ?? 'hourly';

            // schedule the event
            as_schedule_recurring_action(time(), $_schedules[$_schedule]['interval'], 'kpcpc_the_purge');
        }

        /** 
         * maybe_schedule_log_purge
         * 
         * Schedule the log purge if it is allowed and not already scheduled
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @param object $_opts The options object
         * @param array $_schedules The available cron schedules
         * 
         * @return void Returns nothing
         * 
         */
        private static function maybe_schedule_log_purge(object $_opts, array $_schedules): void
        {

            // check if logging is enabled
            $_log_enabled = filter_var(($_opts->should_log) ?? false, FILTER_VALIDATE_BOOLEAN);

            // check if log purging is allowed
            $_lp_allowed  = filter_var(($_opts->cron_log_purge_allowed) ?? false, FILTER_VALIDATE_BOOLEAN);

            // if either isn't set, bail out
            if (! $_log_enabled || ! $_lp_allowed) {

                // one of them is off, so make sure nothing is left scheduled
                if (as_has_scheduled_action('kpcpc_the_log_purge')) {
                    as_unschedule_all_actions('kpcpc_the_log_purge');
                }

                return;
            }

            // setup the action
            add_action('kpcpc_the_log_purge', [__CLASS__, 'do_log_purge']);

            // if it's already scheduled, bail out
            if (as_has_scheduled_action('kpcpc_the_log_purge')) {
                return;
            }

            // throw a hook here
            do_action('tcp_cron_log_purge');

            // get our schedule
            $_schedule = ($_opts->cron_log_purge_schedule) ?? 'weekly';

            // schedule the event
            as_schedule_recurring_action(time(), $_schedules[$_schedule]['interval'], 'kpcpc_the_log_purge');
        }

        /** 
         * maybe_run_long_purge
         * 
         * Schedule the long purge if it is needed and not already scheduled
         * 
         * @since 8.1
         * @access private
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        private static function maybe_run_long_purge(): void
        {

            // check if we're currently purging
            if (! filter_var((get_transient('tcp_is_doing_cache_purge')) ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return;
            }

            // setup the action
            add_action('kptcp_long_purge', [__CLASS__, 'do_the_long_purge']);

            // if it's already scheduled, bail out
            if (as_next_scheduled_action('kptcp_long_purge')) {
                return;
            }

            // throw a hook here
            do_action('tcp_long_cache_purge');

            // schedule it to run once as soon as possible
            as_schedule_single_action(time() + 5, 'kptcp_long_purge');
        }

        /** 
         * do_the_long_purge
         * 
         * Perform the long purging
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function do_the_long_purge(): void
        {

            // fire up the cache purge
            $_cp = new KP_Cache_Purge();

            // run the long runner
            $_cp->kp_do_long_purge();

            // the long purge is done, drop the flag so it doesn't reschedule
            delete_transient('tcp_is_doing_cache_purge');

            // clean up
            unset($_cp);
        }

        /** 
         * do_log_purge
         * 
         * Clean the log
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return bool Whether the purge log was cleared
         * 
         */
        public static function do_log_purge(): bool
        {
            $_path = self::get_log_path();

            return $_path !== '' && (! file_exists($_path) || file_put_contents($_path, '', LOCK_EX) !== false);
        }

        /** 
         * do_the_actual_purge
         * 
         * Perform the actual purging
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void Returns nothing
         * 
         */
        public static function do_the_actual_purge(): void
        {

            // run the purge!
            $_cp = new KP_Cache_Purge();

            // purge
            $_cp->kp_do_purge();

            // log the purge
            KPCPC::write_log("CRONJOB Cache Cleared");

            // clean it up
            unset($_cp);
        }


        /** 
         * get_options
         * 
         * Public method pull to the options
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return object Returns the nullable object for all options
         * 
         */
        public static function get_options(): ?object
        {

            // hold a static cache so we only hit the db once per request
            static $_cached = null;

            // if we already have it, return it
            if ($_cached !== null) {
                return $_cached;
            }

            // get the options
            $_option = get_option('kpcp_settings');

            // try to convert the value to an array
            $_opts = maybe_unserialize($_option);

            // cache it
            $_cached = (object) $_opts;

            // return it
            return $_cached;
        }

        /** 
         * get_post_types_for_select
         * 
         * Public method pull to gather all public post types for a select box
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return array Returns an array of posts types
         * 
         */
        public static function get_post_types_for_select(): array
        {

            // setup a return array
            $_ret = array();

            // the first item needs to be NONE
            $_ret['none'] = __(' -- None -- ', 'the-cache-purger');

            // see if we've already got this in cache
            $_post_types = wp_cache_get('kpcp_post_types', 'kpcp_post_types');

            // check if we're already cached
            if ($_post_types) {

                // we are, so return the object
                return $_post_types;

                // we aren't cached yet
            } else {

                // get the inherent post types
                $_the_pts = get_post_types(array('_builtin' => false, 'public' => true,), 'names');

                // check if we have any
                if (empty($_the_pts)) {

                    // we don't yet because they aren't registered as of this point, we'll need to try to get them from the existing posts

                    // fire up the wpdb global
                    global $wpdb;

                    // run a query to get all post types
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- result is cached in the wp_cache_set below
                    $_pts = $wpdb->get_results("SELECT DISTINCT post_type FROM $wpdb->posts WHERE post_status = 'publish' AND post_type NOT IN ( 'nav_menu_item', 'page', 'post', 'acf-field-group', 'attachment', 'custom_css', 'customize_changeset' ) ORDER BY post_type ASC;", ARRAY_A);

                    // make sure we have some
                    if ($_pts) {

                        // loop over them
                        foreach ($_pts as $_pt) {

                            // add the post type to the returnable array
                            $_ret[$_pt['post_type']] = ucwords(__(str_replace('_', ' ', $_pt['post_type']), 'the-cache-purger')); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
                        }
                    }
                } else {

                    // loop over them
                    foreach ($_the_pts as $_pt) {

                        // add the post type to the returnable array
                        $_ret[$_pt] = ucwords(__(str_replace('_', ' ', $_pt), 'the-cache-purger')); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
                    }
                }

                // set the array to the cache for 1 hour
                wp_cache_add('kpcp_post_types', $_ret, 'kpcp_post_types', HOUR_IN_SECONDS);
            }

            // return the array
            return (is_array($_ret)) ? $_ret : array();
        }

        /** 
         * get_posts_for_select
         * 
         * Public method pull to gather all posts for a select box
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @param string $_type The type of posts we are going to pull
         * 
         * @return array Returns an array of posts
         * 
         */
        public static function get_posts_for_select(string $_type = 'posts'): array
        {

            // setup a return array
            $_ret = array();

            // the first item needs to be NONE
            $_ret[0] = __(' -- None -- ', 'the-cache-purger');

            // see if we've already got this in cache
            $_posts = wp_cache_get("kpcp_posts_$_type", "kpcp_posts_$_type");

            // we do
            if ($_posts) {

                // return the merged arrays
                return array_merge($_ret, $_posts);

                // we don't
            } else {

                // hold the query variable
                $_qry = null;

                // hold the recordset variable
                $_rs = null;

                // if it's posts we want
                if ($_type == 'posts') {

                    // query for our posts
                    $_qry = new WP_Query(array('posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC', 'post_status' => 'publish', 'post_type' => 'post'));

                    // the recordset
                    $_rs = $_qry->get_posts();
                }

                // if it's pages we want
                if ($_type == 'pages') {

                    // query for our pages
                    $_qry = new WP_Query(array('posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC', 'post_status' => 'publish', 'post_type' => 'page'));

                    // the recordset
                    $_rs = $_qry->get_posts();
                }

                // if it's CPTs we want
                if ($_type == 'cpts') {

                    // get our publicly queryable post types that are not builtin... ie... CPTs
                    $_pts = get_post_types(array('_builtin' => false, 'public' => true, 'publicly_queryable' => true,), 'names', 'and');

                    // make sure this is not empty
                    if (! empty($_pts)) {

                        // query for our cpts
                        $_qry = new WP_Query(array('posts_per_page' => -1, 'orderby' => 'menu_order', 'order' => 'ASC', 'post_status' => 'publish', 'post_type' => $_pts));

                        // the recordset
                        $_rs = $_qry->get_posts();
                    }

                    // clean up the post types
                    unset($_pts);
                }

                // make sure there is something for our recordset
                if ($_rs) {

                    // loop over the recordset
                    foreach ($_rs as $_post) {

                        // add the id as an array index, and the title to the return array
                        $_ret[$_post->ID] = __($_post->post_title, 'the-cache-purger'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
                    }

                    // cache the return for 1 hour
                    wp_cache_add("kpcp_posts_$_type", $_ret, "kpcp_posts_$_type", HOUR_IN_SECONDS);
                }
            }

            // return the array
            return $_ret;
        }

        /** 
         * get_urls
         * 
         * Public method pull to gather all public URLs
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return array Returns an array of URLs
         * 
         */
        public static function get_urls(): array
        {

            // see if we've already got this in cache
            $_urls = wp_cache_get("kpcp_urls", "kpcp_urls");

            // if we have it in our cache already
            if ($_urls) {

                // return it
                return $_urls;

                // we don't    
            } else {

                // hold our return array
                $_ret = array();

                // all we're interested in is publicly accessible posts/pages
                $_post_types = get_post_types(array('public' => true,), 'names');

                // setup some arguments
                $_args = array(
                    'no_found_rows' => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                    'fields' => 'ids',
                    'post_type' => $_post_types,
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                );

                // our query for all public posts
                $_qry = new WP_Query($_args);

                // fire up the recordset
                $_rs = $_qry->get_posts();

                // make sure we have a recordset
                if ($_rs) {

                    // loop and and populate the URL array with the posts permalinks
                    foreach ($_rs as $_id) {

                        // add it to the return array
                        $_ret[] = get_permalink($_id);
                    }
                }

                // cache it for 1 hour
                wp_cache_add("kpcp_urls", $_ret, "kpcp_urls", HOUR_IN_SECONDS);

                // return the array
                return $_ret;
            }
        }

        /** 
         * get_actions
         * 
         * Public method pull to gather all actions we need to hook into 
         * for each section the cache is configured to be purged for
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return array Returns an array of categorized action objects
         * 
         */
        public static function get_actions(): array
        {

            // return the array
            return array(
                'menu' => array('wp_update_nav_menu', 'wp_delete_nav_menu'),
                'post' => array('save_post', 'edit_post', 'trashed_post'),
                'page' => array('save_post', 'edit_post', 'trashed_post'),
                'cpt' => array('save_post', 'edit_post', 'trashed_post'),
                'tax' => array('saved_term', 'delete_term'),
                'cat' => array('saved_category', 'delete_category'),
                'widget' => array('wp_ajax_save-widget', 'wp_ajax_widgets-order', 'sidebar_admin_setup'),
                'customizer' => array('customize_save_after'),
                'gf' => array('gform_after_save_form', 'gform_post_form_trashed'),
                'acf' => array('acf/update_field_group', 'acf/trash_field_group'),
                'settings' => array('woocommerce_settings_saved', 'pre_set_transient_settings_errors', 'update_option_kpcp_settings'), // no matter what, we'll purge on this
                'plugin' => array('activated_plugin', 'deactivated_plugin'), // no matter what, we'll purge on this
                'updates' => array('upgrader_process_complete', '_core_updated_successfully', 'after_db_upgrade'), // no matter what, we'll purge on this
            );
        }

        /**
         * Resolve the endpoint used for PageSpeed and Varnish purges.
         *
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         *
         * @return array Endpoint URL, site URL parts, request headers, and probe response.
         */
        public static function get_origin_purge_target(): array
        {
            $_home = get_home_url();
            $_site = wp_parse_url($_home);
            if (empty($_site['host']) || ! in_array($_site['scheme'] ?? '', array('http', 'https'), true)) {
                return array();
            }

            $_headers = array();
            if (defined('TCP_PURGE_ORIGIN_HOST')) {
                $_host = TCP_PURGE_ORIGIN_HOST;
                if (! is_string($_host) || ! filter_var($_host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($_host, FILTER_VALIDATE_IP)) {
                    return array();
                }

                $_base = 'https://' . $_host;
                $_headers['Host'] = $_site['host'] . (isset($_site['port']) ? ':' . $_site['port'] : '');
                $_response = wp_remote_head($_base . ($_site['path'] ?? '/'), array('headers' => $_headers, 'redirection' => 0, 'sslverify' => true));
            } else {
                $_base = $_site['scheme'] . '://' . $_site['host'] . (isset($_site['port']) ? ':' . $_site['port'] : '');
                $_response = wp_remote_head($_home, array('redirection' => 0, 'sslverify' => true));
            }

            $_status = wp_remote_retrieve_response_code($_response);
            if (is_wp_error($_response) || $_status < 200 || ($_status >= 300 && $_status < 400)
                || wp_remote_retrieve_header($_response, 'cf-ray')
                || str_contains(strtolower((string) wp_remote_retrieve_header($_response, 'server')), 'cloudflare')) {
                return array();
            }

            return array($_base, $_site, $_headers, $_response);
        }

        /**
         * Send purge requests for the site's own permalinks.
         *
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         *
         * @param array $_target Endpoint URL and site URL parts.
         * @param array $_headers Headers specific to the cache integration.
         * @return void
         */
        public static function purge_origin_urls(array $_target, array $_headers = array()): void
        {
            list($_base, $_site, $_origin_headers) = $_target;
            $_args = array(
                'method'      => 'PURGE',
                'redirection' => 0,
                'sslverify'   => true,
                'headers'     => $_origin_headers + $_headers,
            );

            foreach (self::get_urls() as $_url) {
                $_link = wp_parse_url($_url);
                if (strcasecmp($_link['host'] ?? '', $_site['host']) !== 0
                    || ($_link['scheme'] ?? '') !== $_site['scheme']
                    || ($_link['port'] ?? null) !== ($_site['port'] ?? null)) {
                    continue;
                }

                $_path = $_link['path'] ?? '/';
                $_query = isset($_link['query']) ? '?' . $_link['query'] : '';
                wp_remote_request($_base . $_path . $_query, $_args);
            }
        }

        /** 
         * get_log_path
         * 
         * Public method to get the protected path for a log file
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return string Returns the full path to the log file
         * 
         */
        public static function get_log_path(string $_type = 'purge'): string
        {

            if (! in_array($_type, array('purge', 'exceptions'), true)) {
                return '';
            }

            // use a private directory outside the web roots
            $_base = defined('TCP_PRIVATE_LOG_DIR') ? TCP_PRIVATE_LOG_DIR : sys_get_temp_dir();
            if (! is_string($_base) || $_base === '' || ($_base = realpath($_base)) === false) {
                return '';
            }

            foreach (array(ABSPATH, WP_CONTENT_DIR, wp_upload_dir()['basedir'], $_SERVER['DOCUMENT_ROOT'] ?? '') as $_root) {
                $_root = $_root !== '' ? realpath($_root) : false;
                if ($_root !== false && str_starts_with(wp_normalize_path($_base) . '/', rtrim(wp_normalize_path($_root), '/') . '/')) {
                    return '';
                }
            }

            $_dir = $_base . '/the-cache-purger-' . hash_hmac('sha256', ABSPATH . '|' . get_current_blog_id(), wp_salt());
            if ((! is_dir($_dir) && ! @mkdir($_dir, 0700) && ! is_dir($_dir)) || is_link($_dir)) {
                return '';
            }

            $_permissions = fileperms($_dir);
            if ($_permissions === false || ($_permissions & 0077) !== 0 || ! is_writable($_dir) || (function_exists('posix_geteuid') && fileowner($_dir) !== posix_geteuid())) {
                return '';
            }

            $_path = $_dir . '/' . $_type . '.log';
            if (is_link($_path) || (file_exists($_path) && ! is_file($_path))) {
                return '';
            }

            // bring the old logs into private storage before using the new path
            $_legacy_name = $_type === 'purge' ? 'purge.log' : 'purge-exceptions.log';
            $_legacy_paths = array(ABSPATH . 'wp-content/' . $_legacy_name);
            $_salt = get_option('kpcp_log_salt');
            if (is_string($_salt) && $_salt !== '') {
                $_legacy_paths[] = wp_upload_dir()['basedir'] . '/the-cache-purger/' . $_type . '-' . substr(wp_hash($_type . $_salt), 0, 16) . '.log';
            }

            foreach ($_legacy_paths as $_legacy) {
                if (! is_file($_legacy) || is_link($_legacy)) {
                    continue;
                }

                $_log = fopen($_path, 'c+b');
                if ($_log === false) {
                    return '';
                }

                if (! flock($_log, LOCK_EX)) {
                    fclose($_log);
                    return '';
                }

                clearstatcache(true, $_legacy);
                $_migrated = ! file_exists($_legacy);
                if (! $_migrated && is_file($_legacy) && ! is_link($_legacy) && fseek($_log, 0, SEEK_END) === 0) {
                    $_offset = ftell($_log);
                    $_old_log = fopen($_legacy, 'rb');
                    if ($_old_log !== false) {
                        if ($_offset !== false) {
                            $_old_stat = fstat($_old_log);
                            $_migrated = $_old_stat !== false
                                && stream_copy_to_stream($_old_log, $_log) === $_old_stat['size']
                                && fflush($_log);
                        }
                        fclose($_old_log);
                        $_migrated = $_migrated && unlink($_legacy);
                        if (! $_migrated && $_offset !== false) {
                            ftruncate($_log, $_offset);
                        }
                    }
                }

                fclose($_log);
                if (! $_migrated) {
                    return '';
                }
            }

            return $_path;
        }

        /** 
         * write_log
         * 
         * Public method to write to a cache purge log
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void This method does not return anything
         * 
         */
        public static function write_log(string $_msg): void
        {

            // get our setting
            $_should_log = filter_var((KPCPC::get_options()->should_log) ?? false, FILTER_VALIDATE_BOOLEAN);

            // let's make sure we should be logging
            if ($_should_log) {

                // set a path to hold the purge log
                $_path = self::get_log_path();
                if ($_path === '') {
                    return;
                }

                // I want to append a timestamp to the message
                $_message = '[' . current_time('mysql') . ']: ' . $_msg . PHP_EOL;

                // unfortunately we cannot use wp's builtin filesystem hanlders for this
                // the put_contents method only writes/overwrites contents, and does not append
                // we need this to append the content

                // append the message to the purge log file
                file_put_contents($_path, $_message, FILE_APPEND | LOCK_EX);
            }
        }

        /** 
         * write_error
         * 
         * Public method to write to a exception log
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void This method does not return anything
         * 
         */
        public static function write_error(string $_msg): void
        {

            // get our setting
            $_should_log = filter_var((KPCPC::get_options()->should_log) ?? false, FILTER_VALIDATE_BOOLEAN);

            // let's make sure we should be logging
            if (! $_should_log) {
                return;
            }

            // set a path to hold the exception log
            $_path = self::get_log_path('exceptions');
            if ($_path === '') {
                return;
            }

            // I want to append a timestamp to the message
            $_message = '[' . current_time('mysql') . ']: ' . $_msg . PHP_EOL;

            // unfortunately we cannot use wp's builtin filesystem hanlders for this
            // the put_contents method only writes/overwrites contents, and does not append
            // we need this to append the content

            // append the message to the purge log file
            file_put_contents($_path, $_message, FILE_APPEND | LOCK_EX);
        }

        /** 
         * arr_or_empty
         * 
         * Public method to return either an array or an empty array
         * 
         * @since 8.1
         * @access public
         * @static
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @param var $_val The value to check
         * 
         * @return array Returns either the array or an empty one
         * 
         */
        public static function arr_or_empty($_val): array
        {

            // return either the array or an empty array
            return (is_array($_val) && ! empty($_val)) ? $_val : array();
        }
    }
}
