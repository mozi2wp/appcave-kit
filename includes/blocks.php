<?php
/**
 * Blocks: download card (version picker), version list, checksum verifier and
 * app info, plus the shared Interactivity API state they read from.
 *
 * All four render on the server. A small script module (assets/js/view.js)
 * keeps them in step when a visitor picks a version, checks a code or copies
 * one. Without JavaScript the forms still work through plain GET requests.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query arguments used by the no-JavaScript fallbacks.
 */
const APPCAVE_KIT_ARG_VERSION  = 'appcave-kit-version';
const APPCAVE_KIT_ARG_DOWNLOAD = 'appcave-kit-download';
const APPCAVE_KIT_ARG_SHA      = 'appcave-kit-sha';

/**
 * Register assets and block types.
 */
function appcave_kit_register_blocks() {
	wp_register_style( 'appcave-kit-blocks', APPCAVE_KIT_URL . 'assets/css/blocks.css', array(), APPCAVE_KIT_VERSION );

	$asset = include APPCAVE_KIT_DIR . 'assets/js/editor.asset.php';
	wp_register_script( 'appcave-kit-editor', APPCAVE_KIT_URL . 'assets/js/editor.js', $asset['dependencies'], APPCAVE_KIT_VERSION, true );
	wp_set_script_translations( 'appcave-kit-editor', 'appcave-kit' );

	wp_register_script_module(
		'appcave-kit-view',
		APPCAVE_KIT_URL . 'assets/js/view.js',
		array( '@wordpress/interactivity' ),
		APPCAVE_KIT_VERSION
	);

	foreach ( array( 'download-card', 'version-list', 'checksum-verifier', 'app-info' ) as $block ) {
		register_block_type( APPCAVE_KIT_DIR . 'blocks/' . $block );
	}
}
add_action( 'init', 'appcave_kit_register_blocks' );

/**
 * Editor data: binding values and the settings link.
 */
function appcave_kit_editor_data() {
	if ( ! wp_script_is( 'appcave-kit-editor', 'registered' ) ) {
		return;
	}
	$labels = appcave_kit_value_keys();
	wp_add_inline_script(
		'appcave-kit-editor',
		'window.appcaveKitEditor = ' . wp_json_encode(
			array(
				'values'      => appcave_kit_editor_values(),
				'labels'      => $labels,
				'settingsUrl' => admin_url( 'options-general.php?page=appcave-kit' ),
			)
		) . ';',
		'before'
	);
	wp_enqueue_script( 'appcave-kit-editor' );
}
add_action( 'enqueue_block_editor_assets', 'appcave_kit_editor_data' );

/**
 * Notice shown instead of a block when there is no version yet. Visitors see
 * nothing; people who can fix it see what to do.
 *
 * @return string
 */
function appcave_kit_empty_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return sprintf(
		'<p class="appcave-kit-empty">%s <a href="%s">%s</a></p>',
		esc_html__( 'No app version yet.', 'appcave-kit' ),
		esc_url( admin_url( 'options-general.php?page=appcave-kit' ) ),
		esc_html__( 'Add one in Settings › AppCave Kit.', 'appcave-kit' )
	);
}

/**
 * Version chosen through a no-JavaScript form submit, else the latest.
 *
 * @return array|null
 */
function appcave_kit_selected_version() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only choice of which public version to show.
	$asked = isset( $_GET[ APPCAVE_KIT_ARG_VERSION ] ) ? sanitize_text_field( wp_unslash( $_GET[ APPCAVE_KIT_ARG_VERSION ] ) ) : '';
	if ( '' !== $asked ) {
		$version = appcave_kit_get_version( $asked );
		if ( $version ) {
			return $version;
		}
	}
	return appcave_kit_latest_version();
}

/**
 * Normalise a pasted code: no spaces, lower case.
 *
 * @param string $code Pasted code.
 * @return string
 */
function appcave_kit_normalise_sha( $code ) {
	return strtolower( preg_replace( '/\s+/', '', (string) $code ) );
}

/**
 * Verifier messages (shared by PHP and the script, so both say the same).
 *
 * @return array
 */
function appcave_kit_verify_strings() {
	return array(
		'empty'   => __( 'Paste the SHA-256 code first.', 'appcave-kit' ),
		'invalid' => __( 'That doesn’t look like a SHA-256 code. It should be 64 letters and numbers (0–9, a–f).', 'appcave-kit' ),
		'noMatch' => __( 'No match. Delete the file and download it again from this page.', 'appcave-kit' ),
		/* translators: %s: "Version 2.4.1". */
		'match'   => __( 'Match. This is the official %s file — safe to install.', 'appcave-kit' ),
		/* translators: %s: "Version 2.4.1". */
		'lede'    => __( 'Paste the SHA-256 code your hash-checker app shows for the downloaded file. We’ll compare it with the official code for %s.', 'appcave-kit' ),
		'noCode'  => __( 'There is no official code for this version yet, so it can’t be checked here.', 'appcave-kit' ),
	);
}

/**
 * Compare a pasted code with a version's code.
 *
 * @param string     $input   Pasted code.
 * @param array|null $version Version.
 * @return array [ result ('ok'|'bad'|''), message ].
 */
function appcave_kit_check_sha( $input, $version ) {
	$strings = appcave_kit_verify_strings();
	$code    = appcave_kit_normalise_sha( $input );
	$label   = $version ? $version['label'] : '';
	if ( '' === $code ) {
		return array( 'bad', $strings['empty'] );
	}
	if ( ! preg_match( '/^[0-9a-f]{64}$/', $code ) ) {
		return array( 'bad', $strings['invalid'] );
	}
	if ( ! $version || '' === $version['sha256'] ) {
		return array( 'bad', $strings['noCode'] );
	}
	if ( hash_equals( $version['sha256'], $code ) ) {
		return array( 'ok', sprintf( $strings['match'], $label ) );
	}
	return array( 'bad', $strings['noMatch'] );
}

/**
 * Set up the shared "appcave-kit" Interactivity state once per page.
 *
 * Plain values are sent to the browser. The closures are derived state for
 * the server render only (WordPress does not send them); view.js defines the
 * same names as getters, so the page looks the same before and after the
 * script runs.
 */
function appcave_kit_interactivity_state() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	$selected = appcave_kit_selected_version();
	$versions = array();
	foreach ( appcave_kit_get_versions() as $item ) {
		$versions[ $item['id'] ] = array(
			'label' => $item['label'],
			'size'  => $item['size_label'],
			'date'  => $item['date_label'],
			'note'  => $item['note'],
			'sha'   => $item['sha256'],
			'file'  => $item['file_name'],
		);
	}

	// No-JavaScript check: the form was sent as a GET request.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only comparison, nothing is stored.
	$hash   = isset( $_GET[ APPCAVE_KIT_ARG_SHA ] ) ? sanitize_text_field( wp_unslash( $_GET[ APPCAVE_KIT_ARG_SHA ] ) ) : null;
	$result = null !== $hash ? appcave_kit_check_sha( $hash, $selected ) : array( '', '' );

	$strings = appcave_kit_verify_strings();
	$strings = array_merge(
		$strings,
		array(
			/* translators: 1: "Version 2.4.1", 2: file size. */
			'download'     => __( 'Download %1$s · %2$s', 'appcave-kit' ),
			/* translators: %s: "Version 2.4.1". */
			'downloadOnly' => __( 'Download %s', 'appcave-kit' ),
			'copy'         => __( 'Copy code', 'appcave-kit' ),
			'copied'       => __( 'Copied', 'appcave-kit' ),
			'copiedStatus' => __( 'Checksum copied to clipboard', 'appcave-kit' ),
			'copyFailed'   => __( 'Could not copy. Select the code and copy it by hand.', 'appcave-kit' ),
		)
	);

	$current = static function () {
		$state = wp_interactivity_state( 'appcave-kit' );
		$id    = isset( $state['selected'] ) ? (string) $state['selected'] : '';
		return isset( $state['versions'][ $id ] ) ? $state['versions'][ $id ] : array(
			'label' => '',
			'size'  => '',
			'date'  => '',
			'note'  => '',
			'sha'   => '',
			'file'  => '',
		);
	};
	$field   = static function ( $name ) use ( $current ) {
		return static function () use ( $current, $name ) {
			$version = $current();
			return $version[ $name ];
		};
	};
	$res     = static function () {
		$state = wp_interactivity_state( 'appcave-kit' );
		return isset( $state['res'] ) ? (string) $state['res'] : '';
	};

	wp_interactivity_state(
		'appcave-kit',
		array(
			'selected'      => $selected ? $selected['id'] : '',
			'versions'      => $versions,
			'strings'       => $strings,
			'hash'          => null !== $hash ? $hash : '',
			'res'           => $result[0],
			'msg'           => $result[1],
			'copied'        => false,
			'copyFailed'    => false,

			// Derived state (server render only; view.js has the same getters).
			'selectedLabel' => $field( 'label' ),
			'selectedSize'  => $field( 'size' ),
			'selectedDate'  => $field( 'date' ),
			'selectedSha'   => $field( 'sha' ),
			'selectedFile'  => $field( 'file' ),
			'isSelected'    => static function () {
				$state   = wp_interactivity_state( 'appcave-kit' );
				$context = wp_interactivity_get_context( 'appcave-kit' );
				return isset( $context['id'] ) && (string) $context['id'] === (string) $state['selected'];
			},
			'downloadLabel' => static function () use ( $current, $strings ) {
				$version = $current();
				return '' !== $version['size']
					? sprintf( $strings['download'], $version['label'], $version['size'] )
					: sprintf( $strings['downloadOnly'], $version['label'] );
			},
			'verifyLede'    => static function () use ( $current, $strings ) {
				$version = $current();
				return sprintf( $strings['lede'], $version['label'] );
			},
			'hideOk'        => static function () use ( $res ) {
				return 'ok' !== $res();
			},
			'hideBad'       => static function () use ( $res ) {
				return 'bad' !== $res();
			},
			'hashInvalid'   => static function () use ( $res ) {
				return 'bad' === $res() ? 'true' : 'false';
			},
			'copyLabel'     => static function () use ( $strings ) {
				return $strings['copy'];
			},
			'copyStatus'    => static function () {
				return '';
			},
			// The copy button needs the script; it is shown once the script runs.
			'hideCopy'      => static function () {
				return true;
			},
			'copiedIcon'    => static function () {
				return true;
			},
		)
	);
}
