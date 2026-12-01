<?php

/** 
 * FILE module
 * 
 * This file contains the file purge methods
 * 
 * @since 8.1
 * @author Kevin Pirnie <me@kpirnie.com>
 * @package The Cache Purger
 * 
 */

// We don't want to allow direct access to this
defined('ABSPATH') || die('No direct script access allowed');

// check if this trait already exists
if (! trait_exists('FILE')) {

    /**
     * Trait FILE
     *
     * This trait contains the file purge methods
     *
     * @since 8.1
     * @author Kevin Pirnie <me@kpirnie.com>
     * @package The Cache Purger
     *
     */
    trait FILE
    {

        /** 
         * purge_file_caches
         * 
         * This method attempts to delete the file based caches
         * 
         * @since 8.1
         * @access private
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         * 
         * @return void This method does not return anything
         * 
         */
        private function purge_file_caches(): void
        {

            // implement hook
            do_action('tcp_pre_file_purge');

            // only purge the canonical cache directory under wp-content
            $_content = realpath(WP_CONTENT_DIR);
            if ($_content !== false) {
                $_cache_path = $_content . DIRECTORY_SEPARATOR . 'cache';
                if (! is_link($_cache_path) && realpath($_cache_path) === $_cache_path && is_dir($_cache_path)) {
                    KPCPC::write_log("\tFILE PURGE");
                    $this->full_delete($_cache_path);
                }
            }

            do_action('tcp_post_file_purge');
        }

        /**
         * Remove cache contents without following symbolic links.
         *
         * @since 8.1
         * @access private
         * @author Kevin Pirnie <me@kpirnie.com>
         * @package The Cache Purger
         *
         * @param string $_path Canonical path to the cache directory.
         * @return void
         */
        private function full_delete(string $_path): void
        {
            try {
                $_entries = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($_path, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST,
                    RecursiveIteratorIterator::CATCH_GET_CHILD
                );
                foreach ($_entries as $_entry) {
                    $_entry_path = $_entry->getPathname();
                    if ($_entry->isLink() || realpath($_entry_path) !== $_entry_path) {
                        continue;
                    }

                    if ($_entry->isDir()) {
                        @rmdir($_entry_path);
                    } elseif ($_entry->isFile()) {
                        wp_delete_file_from_directory($_entry_path, $_path);
                    }
                }
            } catch (UnexpectedValueException $_exception) {
                KPCPC::write_log("\tCould not read the file cache directory.");
            }
        }
    }
}
