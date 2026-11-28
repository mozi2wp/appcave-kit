<?php
/**
 * APK uploads: allow the file type for administrators and hash files on upload.
 *
 * Security note: an APK is an executable for Android. Only users who can
 * manage options (administrators) may upload one, and the plugin never runs
 * or unpacks it. Site owners are responsible for the files they host.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MIME type of APK files.
 */
const APPCAVE_KIT_APK_MIME = 'application/vnd.android.package-archive';

/**
 * Post meta key for an attachment's SHA-256.
 */
const APPCAVE_KIT_SHA_META = '_appcave_kit_sha256';

/**
 * May the current user upload APK files?
 *
 * @return bool
 */
function appcave_kit_can_upload_apk() {
	/**
	 * Filters whether the current user may upload .apk files.
	 *
	 * @param bool $allowed Default: users who can manage options.
	 */
	return (bool) apply_filters( 'appcave_kit_can_upload_apk', current_user_can( 'manage_options' ) );
}

/**
 * Add .apk to the allowed upload types for administrators.
 *
 * @param array $mimes Extension => MIME type.
 * @return array
 */
function appcave_kit_upload_mimes( $mimes ) {
	if ( appcave_kit_can_upload_apk() ) {
		$mimes['apk'] = APPCAVE_KIT_APK_MIME;
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'appcave_kit_upload_mimes' );

/**
 * WordPress compares the file's real type with its extension. An APK is a ZIP
 * archive, and PHP's fileinfo reports it as one of several types; accept those
 * for .apk files only, and only for users allowed to upload them.
 *
 * @param array       $data     Values for the extension, MIME type and corrected file name.
 * @param string      $file     Full path to the file.
 * @param string      $filename The name of the file.
 * @param string[]    $mimes    Allowed MIME types keyed by extension.
 * @param string|bool $real_mime The actual MIME type or false.
 * @return array
 */
function appcave_kit_check_filetype( $data, $file, $filename, $mimes, $real_mime = false ) {
	if ( ! empty( $data['ext'] ) || ! appcave_kit_can_upload_apk() ) {
		return $data;
	}
	if ( 'apk' !== strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
		return $data;
	}

	$accepted = array( APPCAVE_KIT_APK_MIME, 'application/zip', 'application/java-archive', 'application/x-zip-compressed', 'application/octet-stream' );
	if ( is_string( $real_mime ) && in_array( $real_mime, $accepted, true ) ) {
		$data['ext']  = 'apk';
		$data['type'] = APPCAVE_KIT_APK_MIME;
	}
	return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'appcave_kit_check_filetype', 10, 5 );

/**
 * SHA-256 of an attachment, computed once and stored in post meta.
 *
 * @param int  $attachment_id Attachment ID.
 * @param bool $refresh       Recompute even when stored.
 * @return string 64 hex characters, or ''.
 */
function appcave_kit_attachment_sha256( $attachment_id, $refresh = false ) {
	$attachment_id = (int) $attachment_id;
	if ( $attachment_id <= 0 ) {
		return '';
	}

	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_readable( $file ) ) {
		return '';
	}

	$stored = (string) get_post_meta( $attachment_id, APPCAVE_KIT_SHA_META, true );
	$mtime  = (string) filemtime( $file );
	if ( ! $refresh && preg_match( '/^([0-9a-f]{64}):(\d+)$/', $stored, $match ) && $match[2] === $mtime ) {
		return $match[1];
	}

	$sha = hash_file( 'sha256', $file );
	if ( ! is_string( $sha ) ) {
		return '';
	}
	// The file time is kept with the code, so a replaced file is hashed again.
	update_post_meta( $attachment_id, APPCAVE_KIT_SHA_META, $sha . ':' . $mtime );
	return $sha;
}

/**
 * Size in bytes of an attachment's file.
 *
 * @param int $attachment_id Attachment ID.
 * @return int
 */
function appcave_kit_attachment_size( $attachment_id ) {
	$file = get_attached_file( (int) $attachment_id );
	return ( $file && is_readable( $file ) ) ? (int) filesize( $file ) : 0;
}

/**
 * Hash APK files as soon as they are uploaded.
 *
 * @param int $attachment_id New attachment ID.
 */
function appcave_kit_hash_on_upload( $attachment_id ) {
	if ( APPCAVE_KIT_APK_MIME === get_post_mime_type( $attachment_id ) ) {
		appcave_kit_attachment_sha256( $attachment_id, true );
	}
}
add_action( 'add_attachment', 'appcave_kit_hash_on_upload' );

/**
 * Give the media picker the code, so the settings screen can fill the field
 * as soon as a file is chosen.
 *
 * @param array   $response   Attachment data for JavaScript.
 * @param WP_Post $attachment Attachment.
 * @return array
 */
function appcave_kit_attachment_js( $response, $attachment ) {
	if ( APPCAVE_KIT_APK_MIME === $attachment->post_mime_type && current_user_can( 'manage_options' ) ) {
		$response['appcaveKitSha256'] = appcave_kit_attachment_sha256( $attachment->ID );
	}
	return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'appcave_kit_attachment_js', 10, 2 );
