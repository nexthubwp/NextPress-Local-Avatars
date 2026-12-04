<?php
/**
 * Plugin Name: NextPress Local Avatars
 * Plugin URI: https://nexthubwp.com/plugin/nextpress-local-avatars
 * Description: Upload and manage local profile avatars using the WordPress Media Library.
 * Version: 1.1.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: NextHubwp
 * Author URI: https://nexthubwp.com
 * Text Domain: nextpress-local-avatars
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NPLA_VERSION', '1.1.1' );
define( 'NPLA_FILE', __FILE__ );
define( 'NPLA_PATH', plugin_dir_path( __FILE__ ) );
define( 'NPLA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Bootstrap the plugin.
 */
require_once NPLA_PATH . 'includes/class-nextpress-local-avatars.php';

add_action(
	'plugins_loaded',
	static function () {
		NextPress_Local_Avatars::instance();
	}
);
