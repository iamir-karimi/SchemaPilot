<?php
/**
 * Plugin Name: SchemaPilot
 * Plugin URI:  https://github.com/schemapilot/schemapilot-wp
 * Description: AI-assisted JSON-LD schema builder for WordPress.
 * Version:     0.1.0
 * Author:      iamir
 * Author URI:  http://iamirs.ir/
 * License:     GPL-2.0-or-later
 * Text Domain: schemapilot
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'SCHEMAPILOT_VERSION', '0.1.0' );
define( 'SCHEMAPILOT_FILE', __FILE__ );
define( 'SCHEMAPILOT_PATH', plugin_dir_path( __FILE__ ) );
define( 'SCHEMAPILOT_URL', plugin_dir_url( __FILE__ ) );
define( 'SCHEMAPILOT_BASENAME', plugin_basename( __FILE__ ) );

if ( file_exists( SCHEMAPILOT_PATH . 'vendor/autoload.php' ) ) {
	require_once SCHEMAPILOT_PATH . 'vendor/autoload.php';
}

add_action(
	'plugins_loaded',
	static function () {
		if ( class_exists( '\SchemaPilot\Plugin' ) ) {
			( new \SchemaPilot\Plugin() )->boot();
		}
	}
);