<?php
/**
 * Plugin Name:       AppCave Kit
 * Plugin URI:        https://example.com/appcave-kit/
 * Description:       App data for one-app sites: enter the app and its versions once, and show them on the landing page, the download page and in structured data. Adds a version picker, version history, checksum verifier and app details blocks.
 * Version:           0.7.0
 * Requires at least: 7.1
 * Requires PHP:      7.4
 * Author:            Mozi2WP
 * Author URI:        https://example.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       appcave-kit
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'APPCAVE_KIT_VERSION', '0.7.0' );
define( 'APPCAVE_KIT_FILE', __FILE__ );
define( 'APPCAVE_KIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'APPCAVE_KIT_URL', plugin_dir_url( __FILE__ ) );

require_once APPCAVE_KIT_DIR . 'includes/data.php';
require_once APPCAVE_KIT_DIR . 'includes/upload.php';
require_once APPCAVE_KIT_DIR . 'includes/settings.php';
require_once APPCAVE_KIT_DIR . 'includes/bindings.php';
require_once APPCAVE_KIT_DIR . 'includes/blocks.php';
require_once APPCAVE_KIT_DIR . 'includes/download.php';
require_once APPCAVE_KIT_DIR . 'includes/schema.php';

/**
 * Is the plugin set up with at least one version?
 *
 * This is the public function themes check with function_exists() to decide
 * whether to use the plugin's blocks and bindings instead of static demo copy.
 *
 * @return bool
 */
function appcave_kit_is_ready() {
	return null !== appcave_kit_latest_version();
}

/**
 * Translations (WordPress.org language packs load these automatically; this
 * covers a manual install with a languages folder).
 */
function appcave_kit_load_textdomain() {
	load_plugin_textdomain( 'appcave-kit', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'appcave_kit_load_textdomain', 0 );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function appcave_kit_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=appcave-kit' ) ),
			esc_html__( 'Settings', 'appcave-kit' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'appcave_kit_action_links' );
