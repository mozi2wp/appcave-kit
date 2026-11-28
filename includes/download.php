<?php
/**
 * Download redirect for the version picker form.
 *
 * The picker submits ?appcave-kit-version=2.4.0&appcave-kit-download=1 to the
 * page it is on; this sends the visitor on to that version's file. Only
 * addresses stored in the settings are ever used, so it cannot be turned into
 * an open redirect.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect to the chosen version's file.
 */
function appcave_kit_download_redirect() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public download link; nothing is changed.
	if ( empty( $_GET[ APPCAVE_KIT_ARG_DOWNLOAD ] ) || empty( $_GET[ APPCAVE_KIT_ARG_VERSION ] ) ) {
		return;
	}
	$version = appcave_kit_get_version( sanitize_text_field( wp_unslash( $_GET[ APPCAVE_KIT_ARG_VERSION ] ) ) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! $version || '' === $version['url'] ) {
		return;
	}

	/**
	 * Fires before a visitor is sent to a version's file.
	 *
	 * @param array $version The version (see appcave_kit_get_versions()).
	 */
	do_action( 'appcave_kit_before_download', $version );

	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	// The address is one the site owner entered, possibly on another host (a CDN).
	wp_redirect( esc_url_raw( $version['url'] ), 302, 'AppCave Kit' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Stored, admin-entered address only.
	exit;
}
add_action( 'template_redirect', 'appcave_kit_download_redirect', 1 );
