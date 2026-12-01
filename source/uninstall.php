<?php

/** 
 * Uninstall
 * 
 * Process the uninstalling of this plugin
 * 
 * @since 8.1
 * @author Kevin Pirnie <me@kpirnie.com>
 * @package The Cache Purger
 * 
 */

// make sure we're actually supposed to be doing this
if (
	! defined('WP_UNINSTALL_PLUGIN') || ! WP_UNINSTALL_PLUGIN ||
	dirname(WP_UNINSTALL_PLUGIN) != dirname(plugin_basename(__FILE__))
) {
	exit;
}

// remove our settings
delete_option('kpcp_settings');

// remove the log filename salt
delete_option('kpcp_log_salt');

// remove our transients
delete_transient('tcp_purge_notice');
delete_transient('tcp_is_doing_cache_purge');

// if the action scheduler is available, dump our scheduled actions
if (function_exists('as_unschedule_all_actions')) {
	as_unschedule_all_actions('kpcpc_the_purge');
	as_unschedule_all_actions('kpcpc_the_log_purge');
	as_unschedule_all_actions('kptcp_long_purge');
}

// setup the log directory
$_log_dir = wp_upload_dir()['basedir'] . '/the-cache-purger';

// if it exists, dump the logs and the directory itself
if (is_dir($_log_dir)) {

	// remove each of the files in it
	foreach ((glob($_log_dir . '/*') ?: array()) as $_file) {
		wp_delete_file($_file);
	}

	// now remove the directory
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir($_log_dir);
}
