<?php
/**
 * App data: one option holds the app, its versions and its links.
 *
 * Everything else in the plugin (blocks, bindings, schema, the download
 * redirect) reads through these functions, so a version is entered once and
 * shows up everywhere.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name of the option that stores everything.
 */
const APPCAVE_KIT_OPTION = 'appcave_kit';

/**
 * Empty data set.
 *
 * @return array
 */
function appcave_kit_defaults() {
	return array(
		'app'      => array(
			'name'           => '',
			'tagline'        => '',
			'download_title' => '',
			'category'       => 'UtilitiesApplication',
			'category_label' => '',
			'developer'      => '',
			'package'        => '',
			'min_os'         => '',
			'tested_up_to'   => '',
			'architecture'   => '',
			'age_rating'     => '',
			'license'        => '',
			'price'          => '0',
			'currency'       => 'USD',
			'price_label'    => '',
			'icon_id'        => 0,
		),
		'versions' => array(),
		'links'    => array(
			'support'   => '',
			'privacy'   => '',
			'terms'     => '',
			'community' => '',
		),
	);
}

/**
 * Schema.org application categories offered on the settings screen.
 *
 * @return array Value => label.
 */
function appcave_kit_categories() {
	return array(
		'UtilitiesApplication'        => __( 'Utilities', 'appcave-kit' ),
		'GameApplication'             => __( 'Game', 'appcave-kit' ),
		'SocialNetworkingApplication' => __( 'Social networking', 'appcave-kit' ),
		'CommunicationApplication'    => __( 'Communication', 'appcave-kit' ),
		'EntertainmentApplication'    => __( 'Entertainment', 'appcave-kit' ),
		'MultimediaApplication'       => __( 'Photo, video and music', 'appcave-kit' ),
		'EducationalApplication'      => __( 'Education', 'appcave-kit' ),
		'FinanceApplication'          => __( 'Finance', 'appcave-kit' ),
		'HealthApplication'           => __( 'Health and fitness', 'appcave-kit' ),
		'LifestyleApplication'        => __( 'Lifestyle', 'appcave-kit' ),
		'BusinessApplication'         => __( 'Business', 'appcave-kit' ),
		'TravelApplication'           => __( 'Travel', 'appcave-kit' ),
		'ShoppingApplication'         => __( 'Shopping', 'appcave-kit' ),
		'SecurityApplication'         => __( 'Security', 'appcave-kit' ),
	);
}

/**
 * Stored data merged with the defaults.
 *
 * @return array
 */
function appcave_kit_get_data() {
	$stored   = get_option( APPCAVE_KIT_OPTION, array() );
	$defaults = appcave_kit_defaults();
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}

	return array(
		'app'      => wp_parse_args( isset( $stored['app'] ) && is_array( $stored['app'] ) ? $stored['app'] : array(), $defaults['app'] ),
		'versions' => isset( $stored['versions'] ) && is_array( $stored['versions'] ) ? array_values( $stored['versions'] ) : array(),
		'links'    => wp_parse_args( isset( $stored['links'] ) && is_array( $stored['links'] ) ? $stored['links'] : array(), $defaults['links'] ),
	);
}

/**
 * App fields.
 *
 * @return array
 */
function appcave_kit_get_app() {
	$data = appcave_kit_get_data();
	return $data['app'];
}

/**
 * Links.
 *
 * @return array
 */
function appcave_kit_get_links() {
	$data = appcave_kit_get_data();
	return $data['links'];
}

/**
 * Format a stored Y-m-d date for display.
 *
 * @param string $ymd    Date as Y-m-d.
 * @param string $format PHP date format. Default "j M Y" (24 Oct 2026), as in the design.
 * @return string
 */
function appcave_kit_format_date( $ymd, $format = '' ) {
	if ( '' === $format ) {
		/* translators: Date format for release dates, see https://www.php.net/manual/datetime.format.php */
		$format = __( 'j M Y', 'appcave-kit' );
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $ymd, wp_timezone() );
	return $date ? wp_date( $format, $date->getTimestamp() ) : '';
}

/**
 * File name of a download URL ("kitebox-2.4.1.apk").
 *
 * @param string $url File URL.
 * @return string
 */
function appcave_kit_file_name( $url ) {
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	return '' !== $path ? rawurldecode( wp_basename( $path ) ) : '';
}

/**
 * Versions, newest first, each with the display values the blocks need.
 *
 * Each item: id, version, date, url, size (bytes), sha256, note, changelog,
 * latest (bool), label ("Version 2.4.1"), size_label, date_label, file_name.
 *
 * @return array[]
 */
function appcave_kit_get_versions() {
	static $cache = null;
	static $sig   = '';

	$data = appcave_kit_get_data();
	$now  = md5( (string) wp_json_encode( $data['versions'] ) );
	if ( null !== $cache && $now === $sig ) {
		return $cache;
	}

	$versions = array();
	foreach ( $data['versions'] as $item ) {
		if ( ! is_array( $item ) || empty( $item['version'] ) ) {
			continue;
		}
		$item = wp_parse_args(
			$item,
			array(
				'version'       => '',
				'date'          => '',
				'attachment_id' => 0,
				'url'           => '',
				'size'          => 0,
				'sha256'        => '',
				'note'          => '',
				'changelog'     => '',
				'latest'        => false,
			)
		);

		/* translators: %s: version number. */
		$label = sprintf( __( 'Version %s', 'appcave-kit' ), $item['version'] );

		$item['id']         = (string) $item['version'];
		$item['latest']     = (bool) $item['latest'];
		$item['size']       = (int) $item['size'];
		$item['label']      = $label;
		$item['size_label'] = $item['size'] > 0 ? size_format( $item['size'], 1 ) : '';
		$item['date_label'] = appcave_kit_format_date( $item['date'] );
		$item['file_name']  = appcave_kit_file_name( $item['url'] );
		$versions[]         = $item;
	}

	usort(
		$versions,
		static function ( $a, $b ) {
			return version_compare( $b['version'], $a['version'] );
		}
	);

	// Exactly one "latest": the flagged one, else the highest number.
	$flagged = array_filter( wp_list_pluck( $versions, 'latest' ) );
	$latest  = $flagged ? (int) key( $flagged ) : 0;
	foreach ( $versions as $i => $item ) {
		$versions[ $i ]['latest'] = ( $i === $latest );
	}

	$cache = $versions;
	$sig   = $now;
	return $cache;
}

/**
 * The latest version, or null when there is none.
 *
 * @return array|null
 */
function appcave_kit_latest_version() {
	foreach ( appcave_kit_get_versions() as $item ) {
		if ( $item['latest'] ) {
			return $item;
		}
	}
	return null;
}

/**
 * One version by its number, or null.
 *
 * @param string $id Version number.
 * @return array|null
 */
function appcave_kit_get_version( $id ) {
	foreach ( appcave_kit_get_versions() as $item ) {
		if ( $item['id'] === (string) $id ) {
			return $item;
		}
	}
	return null;
}

/**
 * Display name of the app category.
 *
 * @return string
 */
function appcave_kit_category_label() {
	$app = appcave_kit_get_app();
	if ( '' !== $app['category_label'] ) {
		return $app['category_label'];
	}
	$all = appcave_kit_categories();
	return isset( $all[ $app['category'] ] ) ? $all[ $app['category'] ] : '';
}

/**
 * Display text for the price ("Free" for 0, unless a label was entered).
 *
 * @return string
 */
function appcave_kit_price_label() {
	$app = appcave_kit_get_app();
	if ( '' !== $app['price_label'] ) {
		return $app['price_label'];
	}
	if ( '' === $app['price'] || 0.0 === (float) $app['price'] ) {
		return __( 'Free', 'appcave-kit' );
	}
	return trim( $app['price'] . ' ' . $app['currency'] );
}

/**
 * SHA-256 in groups of four ("a3f9 6c1e …"), as in the hero.
 *
 * @param string $sha Code.
 * @return string
 */
function appcave_kit_spaced_sha( $sha ) {
	return trim( chunk_split( (string) $sha, 4, ' ' ) );
}

/**
 * Value keys shared by Block Bindings and the App info block.
 *
 * @return array Key => label (shown in the editor's bindings menu).
 */
function appcave_kit_value_keys() {
	return array(
		'appName'       => __( 'App name', 'appcave-kit' ),
		'tagline'       => __( 'Tagline', 'appcave-kit' ),
		'downloadTitle' => __( 'Download page heading', 'appcave-kit' ),
		'developer'     => __( 'Developer', 'appcave-kit' ),
		'category'      => __( 'Category', 'appcave-kit' ),
		'package'       => __( 'Package name', 'appcave-kit' ),
		'minOs'         => __( 'Requires', 'appcave-kit' ),
		'testedUpTo'    => __( 'Tested up to', 'appcave-kit' ),
		'architecture'  => __( 'Architecture', 'appcave-kit' ),
		'ageRating'     => __( 'Age rating', 'appcave-kit' ),
		'license'       => __( 'Licence', 'appcave-kit' ),
		'price'         => __( 'Price', 'appcave-kit' ),
		'latestVersion' => __( 'Latest version number', 'appcave-kit' ),
		'latestLabel'   => __( 'Latest version ("Version 2.4.1")', 'appcave-kit' ),
		'latestSize'    => __( 'Latest version: file size', 'appcave-kit' ),
		'latestDate'    => __( 'Latest version: release date', 'appcave-kit' ),
		'latestMonth'   => __( 'Latest version: release month', 'appcave-kit' ),
		'latestNote'    => __( 'Latest version: short note', 'appcave-kit' ),
		'latestUrl'     => __( 'Latest version: download address', 'appcave-kit' ),
		'latestFile'    => __( 'Latest version: file name', 'appcave-kit' ),
		'latestSha'     => __( 'Latest version: SHA-256', 'appcave-kit' ),
		'downloadLabel' => __( 'Download button text ("Download 18.6 MB")', 'appcave-kit' ),
		'supportUrl'    => __( 'Support link', 'appcave-kit' ),
		'privacyUrl'    => __( 'Privacy policy link', 'appcave-kit' ),
		'termsUrl'      => __( 'Terms link', 'appcave-kit' ),
	);
}

/**
 * One value by key, as plain text (or a URL for *Url keys).
 *
 * @param string     $key     A key from appcave_kit_value_keys().
 * @param array|null $version Version to read version keys from; default latest.
 * @return string
 */
function appcave_kit_value( $key, $version = null ) {
	$app   = appcave_kit_get_app();
	$links = appcave_kit_get_links();
	$ver   = null !== $version ? $version : appcave_kit_latest_version();
	$ver   = is_array( $ver ) ? $ver : array();
	$get   = static function ( $field ) use ( $ver ) {
		return isset( $ver[ $field ] ) ? (string) $ver[ $field ] : '';
	};

	switch ( $key ) {
		case 'appName':
			return $app['name'];
		case 'tagline':
			return $app['tagline'];
		case 'downloadTitle':
			if ( '' !== $app['download_title'] ) {
				return $app['download_title'];
			}
			/* translators: %s: app name. */
			return '' !== $app['name'] ? sprintf( __( 'Download %s for Android', 'appcave-kit' ), $app['name'] ) : '';
		case 'developer':
			return $app['developer'];
		case 'category':
			return appcave_kit_category_label();
		case 'package':
			return $app['package'];
		case 'minOs':
			return $app['min_os'];
		case 'testedUpTo':
			return $app['tested_up_to'];
		case 'architecture':
			return $app['architecture'];
		case 'ageRating':
			return $app['age_rating'];
		case 'license':
			return $app['license'];
		case 'price':
			return appcave_kit_price_label();
		case 'latestVersion':
			return $get( 'version' );
		case 'latestLabel':
			return $get( 'label' );
		case 'latestSize':
			return $get( 'size_label' );
		case 'latestDate':
			return $get( 'date_label' );
		case 'latestMonth':
			/* translators: Date format for a release month ("Oct 2026"). */
			return appcave_kit_format_date( $get( 'date' ), __( 'M Y', 'appcave-kit' ) );
		case 'latestNote':
			return $get( 'note' );
		case 'latestUrl':
			return $get( 'url' );
		case 'latestFile':
			return $get( 'file_name' );
		case 'latestSha':
			return $get( 'sha256' );
		case 'downloadLabel':
			/* translators: %s: file size. */
			return '' !== $get( 'size_label' ) ? sprintf( __( 'Download %s', 'appcave-kit' ), $get( 'size_label' ) ) : __( 'Download', 'appcave-kit' );
		case 'supportUrl':
			return $links['support'];
		case 'privacyUrl':
			return $links['privacy'];
		case 'termsUrl':
			return $links['terms'];
	}
	return '';
}
