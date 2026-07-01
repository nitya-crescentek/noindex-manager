<?php
/**
 * Plugin Name:       NoIndex Manager
 * Plugin URI:        https://wordpress.org/plugins/noindex-manager/
 * Description:       Easily noindex pages, posts, products, and any custom post type. Add a robots meta tag per post, bulk edit, quick-toggle in post lists, and noindex entire taxonomies.
 * Version:           1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Nitya Saha
 * Author URI:        https://codesocials.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       noindex-manager
 *
 * @package NoIndexManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NIM_VERSION', '1.0.0' );
define( 'NIM_PLUGIN_FILE', __FILE__ );
define( 'NIM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NIM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NIM_META_KEY', '_noindex_manager' );

/**
 * Load all includes.
 */
function nim_load_includes() {
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-settings.php';
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-meta-box.php';
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-post-list.php';
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-taxonomy.php';
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-robots.php';
	require_once NIM_PLUGIN_DIR . 'includes/class-nim-admin-bar.php';
}
add_action( 'plugins_loaded', 'nim_load_includes' );

/**
 * Activation hook — set default options.
 */
function nim_activate() {
	$defaults = array(
		'post_types'           => array( 'page' ),
		'robots_default'       => 'noindex',
		'taxonomy_control'     => true,
		'taxonomies'           => array(),
		'auto_noindex_private' => false,
	);
	if ( ! get_option( 'noindex_manager_settings' ) ) {
		add_option( 'noindex_manager_settings', $defaults );
	}
}
register_activation_hook( __FILE__, 'nim_activate' );
