<?php
/**
 * Removes AppCave Kit's data when the plugin is deleted from the Plugins screen.
 *
 * Deletes the app settings (option "appcave_kit") and the SHA-256 values stored
 * on uploaded files. The uploaded files themselves stay in the Media Library.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'appcave_kit' );
delete_post_meta_by_key( '_appcave_kit_sha256' );
