<?php

/** 
 * PAGESPEED module
 * 
 * This file contains the pagespeed purge methods
 * 
 * @since 8.1
 * @author Kevin Pirnie <me@kpirnie.com>
 * @package The Cache Purger
 * 
 */

// We don't want to allow direct access to this
defined('ABSPATH') || die('No direct script access allowed');

// check if this trait already exists
if (! trait_exists('PAGESPEED')) {

    /**
     * Trait PHP
     *
     * This trait contains the pagespeed purge methods
     *
     * @since 8.1
     * @author Kevin Pirnie <me@kpirnie.com>
     * @package The Cache Purger
     *
     */
    trait PAGESPEED
    {

        /** 
         * purge_pagespeed_caches
         * 
         * This method attempts to purge the PageSpeed Mod caches
         * 
         * @since 8.1
         * @access private
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void This method does not return anything
         * 
         */
        private function purge_pagespeed_caches(): void
        {
            do_action('tcp_pre_pagespeed_purge');

            $_target = KPCPC::get_origin_purge_target();
            if ($_target && (wp_remote_retrieve_header($_target[3], 'x-mod-pagespeed') || wp_remote_retrieve_header($_target[3], 'x-page-speed'))) {
                KPCPC::purge_origin_urls($_target);
                KPCPC::write_log("\t\tPAGESPEED PURGE");
            }

            do_action('tcp_post_pagespeed_purge');
        }
    }
}
