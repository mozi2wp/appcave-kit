<?php
/**
 * Structured data (JSON-LD): MobileApplication, FAQPage and BreadcrumbList.
 *
 * - MobileApplication (a SoftwareApplication type) on the front page and on
 *   any page with the version picker.
 * - FAQPage from the Details blocks inside a section with the id "faq" (the
 *   AppCave FAQ pattern), or inside any Group with the class "appcave-faq".
 * - BreadcrumbList (Home › page) on pages with the version picker.
 *
 * The page is collected while it renders and printed in the footer, which
 * search engines read the same as the head. When a known SEO plugin is
 * active, FAQPage and BreadcrumbList are left to it. Switch any type off with
 * the "appcave_kit_schema_types" filter, or everything with
 * add_filter( 'appcave_kit_schema_types', '__return_empty_array' ).
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collected page facts: 'download' (bool) and 'faq' (list of [question, answer]).
 *
 * @param string     $what  What to record: 'download' or 'faq'.
 * @param array|null $value For 'faq': [question, answer].
 * @return array Everything recorded so far.
 */
function appcave_kit_schema_mark( $what = '', $value = null ) {
	static $page = array(
		'download' => false,
		'faq'      => array(),
	);
	if ( 'download' === $what ) {
		$page['download'] = true;
	} elseif ( 'faq' === $what && is_array( $value ) ) {
		// Keyed by question, so a page rendered twice (excerpts, SEO plugins) adds nothing new.
		$page['faq'][ md5( $value[0] ) ] = $value;
	}
	return $page;
}

/**
 * Is a known SEO plugin active?
 *
 * @return bool
 */
function appcave_kit_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SLIM_SEO_VER' );

	/**
	 * Filters whether an SEO plugin that prints its own FAQ and breadcrumb data is active.
	 *
	 * @param bool $active Detected value.
	 */
	return (bool) apply_filters( 'appcave_kit_seo_plugin_active', $active );
}

/**
 * Collect FAQ entries from the FAQ section while it renders.
 *
 * @param string $block_content Rendered Group block.
 * @param array  $block         Parsed block.
 * @return string Unchanged content.
 */
function appcave_kit_collect_faq( $block_content, $block ) {
	$classes = isset( $block['attrs']['className'] ) ? ' ' . $block['attrs']['className'] . ' ' : '';
	$anchor  = isset( $block['attrs']['anchor'] ) ? (string) $block['attrs']['anchor'] : '';
	$is_faq  = 'faq' === $anchor || false !== strpos( $classes, ' appcave-faq ' )
		|| preg_match( '/^\s*<section\b[^>]*\bid="faq"/', $block_content );
	if ( ! $is_faq ) {
		return $block_content;
	}

	if ( preg_match_all( '#<details\b[^>]*>\s*<summary\b[^>]*>(.*?)</summary>(.*?)</details>#is', $block_content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$question = trim( wp_strip_all_tags( $match[1] ) );
			$answer   = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $match[2] ) ) );
			if ( '' !== $question && '' !== $answer ) {
				appcave_kit_schema_mark( 'faq', array( html_entity_decode( $question, ENT_QUOTES, 'UTF-8' ), html_entity_decode( $answer, ENT_QUOTES, 'UTF-8' ) ) );
			}
		}
	}
	return $block_content;
}
add_filter( 'render_block_core/group', 'appcave_kit_collect_faq', 20, 2 );

/**
 * The app as a MobileApplication.
 *
 * @return array|null
 */
function appcave_kit_schema_app() {
	$latest = appcave_kit_latest_version();
	$app    = appcave_kit_get_app();
	if ( ! $latest || '' === $app['name'] ) {
		return null;
	}

	$data = array(
		'@type'               => 'MobileApplication',
		'@id'                 => home_url( '/#app' ),
		'name'                => $app['name'],
		'url'                 => home_url( '/' ),
		'operatingSystem'     => '' !== $app['min_os'] ? $app['min_os'] : 'Android',
		'applicationCategory' => $app['category'],
		'softwareVersion'     => $latest['version'],
		'offers'              => array(
			'@type'         => 'Offer',
			'price'         => '' !== $app['price'] ? $app['price'] : '0',
			'priceCurrency' => $app['currency'],
		),
	);
	if ( '' !== $app['tagline'] ) {
		$data['description'] = $app['tagline'];
	}
	if ( '' !== $latest['date'] ) {
		$data['datePublished'] = $latest['date'];
	}
	if ( '' !== $latest['size_label'] ) {
		$data['fileSize'] = $latest['size_label'];
	}
	if ( '' !== $latest['url'] ) {
		$data['downloadUrl'] = $latest['url'];
	}
	if ( '' !== $latest['changelog'] ) {
		$data['releaseNotes'] = str_replace( "\r\n", "\n", $latest['changelog'] );
	} elseif ( '' !== $latest['note'] ) {
		$data['releaseNotes'] = $latest['note'];
	}
	if ( $app['icon_id'] ) {
		$icon = wp_get_attachment_image_url( (int) $app['icon_id'], 'full' );
		if ( $icon ) {
			$data['image'] = $icon;
		}
	}
	if ( '' !== $app['developer'] ) {
		$data['author'] = array(
			'@type' => 'Organization',
			'name'  => $app['developer'],
		);
	}
	if ( '' !== $app['age_rating'] ) {
		$data['contentRating'] = $app['age_rating'];
	}
	$profiles = wp_list_pluck( appcave_kit_community_links(), 1 );
	if ( $profiles ) {
		$data['sameAs'] = array_values( $profiles );
	}
	return $data;
}

/**
 * Print the collected JSON-LD.
 */
function appcave_kit_print_schema() {
	if ( is_admin() || is_feed() || ! appcave_kit_is_ready() ) {
		return;
	}

	$page  = appcave_kit_schema_mark();
	$types = array( 'MobileApplication', 'FAQPage', 'BreadcrumbList' );
	if ( appcave_kit_seo_plugin_active() ) {
		$types = array( 'MobileApplication' );
	}
	/**
	 * Filters which structured data types the plugin prints.
	 *
	 * @param string[] $types MobileApplication, FAQPage, BreadcrumbList.
	 * @param array    $page  What was found on this page: download (bool), faq (list).
	 */
	$types = (array) apply_filters( 'appcave_kit_schema_types', $types, $page );

	$graph = array();
	if ( in_array( 'MobileApplication', $types, true ) && ( is_front_page() || $page['download'] ) ) {
		$app = appcave_kit_schema_app();
		if ( $app ) {
			$graph[] = $app;
		}
	}
	if ( in_array( 'FAQPage', $types, true ) && $page['faq'] && is_singular() ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink() . '#faq',
			'mainEntity' => array_map(
				static function ( $item ) {
					return array(
						'@type'          => 'Question',
						'name'           => $item[0],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $item[1],
						),
					);
				},
				array_values( $page['faq'] )
			),
		);
	}
	if ( in_array( 'BreadcrumbList', $types, true ) && $page['download'] && is_singular() && ! is_front_page() ) {
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array(
				array(
					'@type'    => 'ListItem',
					'position' => 1,
					'name'     => __( 'Home', 'appcave-kit' ),
					'item'     => home_url( '/' ),
				),
				array(
					'@type'    => 'ListItem',
					'position' => 2,
					'name'     => wp_strip_all_tags( get_the_title() ),
					'item'     => get_permalink(),
				),
			),
		);
	}

	/**
	 * Filters the JSON-LD graph before it is printed.
	 *
	 * @param array $graph List of schema.org nodes.
	 */
	$graph = (array) apply_filters( 'appcave_kit_schema', $graph );
	if ( ! $graph ) {
		return;
	}

	$json = wp_json_encode(
		array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $graph ),
		),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
	);
	if ( $json ) {
		wp_print_inline_script_tag(
			$json,
			array(
				'type' => 'application/ld+json',
				'id'   => 'appcave-kit-schema',
			)
		);
	}
}
add_action( 'wp_footer', 'appcave_kit_print_schema', 20 );
