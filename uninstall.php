<?php
/**
 * NoIndex Manager — Uninstall script.
 *
 * Runs when the plugin is deleted from the WordPress admin.
 * Removes all plugin data from the database.
 *
 * @package NoIndexManager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin settings.
delete_option( 'noindex_manager_settings' );

// Remove per-post meta.
delete_post_meta_by_key( '_noindex_manager' );

// Remove term meta.
global $wpdb;
$wpdb->delete(
	$wpdb->termmeta,
	array( 'meta_key' => '_noindex_manager_term' ),
	array( '%s' )
);
