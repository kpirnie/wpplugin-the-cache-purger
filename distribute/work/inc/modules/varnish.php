<?php

/** 
 * VARNISH module
 * 
 * This file contains the varnish purge methods
 * 
 * @since 8.1
 * @author Kevin Pirnie <me@kpirnie.com>
 * @package The Cache Purger
 * 
 */

// We don't want to allow direct access to this
defined('ABSPATH') || die('No direct script access allowed');

// check if this trait already exists
if (! trait_exists('VARNISH')) {

    /**
     * Trait FILE
     *
     * This trait contains the varnish purge methods
     *
     * @since 8.1
     * @author Kevin Pirnie <me@kpirnie.com>
     * @package The Cache Purger
     *
     */
    trait VARNISH
    {

        /** 
         * purge_varnish_caches
         * 
         * This method attempts to delete the varnish based caches
         * 
         * @since 8.1
         * @access private
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void This method does not return anything
         * 
         */
        private function purge_varnish_caches(): void
        {
            do_action('tcp_pre_varnish_purge');

            $_target = KPCPC::get_origin_purge_target();
            if ($_target) {
                KPCPC::purge_origin_urls($_target, array('X-Purge-Method' => 'default'));
                KPCPC::write_log("\t\tVARNISH PURGE");
            }

            do_action('tcp_post_varnish_purge');
        }
    }
}
