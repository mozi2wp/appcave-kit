<?php
/**
 * Block Bindings source "appcave-kit/app".
 *
 * Lets ordinary Paragraph, Heading, Button and Image blocks show app data:
 *
 *     <!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"appcave-kit/app","args":{"key":"latestVersion"}}}}} -->
 *
 * Keys are listed in appcave_kit_value_keys(). An empty value leaves the
 * block's own saved text in place.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the source.
 */
function appcave_kit_register_bindings() {
	if ( ! function_exists( 'register_block_bindings_source' ) ) {
		return;
	}
	register_block_bindings_source(
		'appcave-kit/app',
		array(
			'label'              => __( 'AppCave Kit: app data', 'appcave-kit' ),
			'get_value_callback' => 'appcave_kit_binding_value',
		)
	);
}
add_action( 'init', 'appcave_kit_register_bindings' );

/**
 * Value for a bound block attribute.
 *
 * @param array    $source_args    Arguments from the binding ("key").
 * @param WP_Block $block_instance The block.
 * @param string   $attribute_name The bound attribute (content, text, url…).
 * @return string|null Null keeps the block's saved value.
 */
function appcave_kit_binding_value( $source_args, $block_instance, $attribute_name ) {
	$key = isset( $source_args['key'] ) ? (string) $source_args['key'] : '';
	if ( ! array_key_exists( $key, appcave_kit_value_keys() ) ) {
		return null;
	}

	// Image blocks: the app icon.
	if ( 'core/image' === $block_instance->name && in_array( $attribute_name, array( 'url', 'id' ), true ) ) {
		$app = appcave_kit_get_app();
		if ( ! $app['icon_id'] ) {
			return null;
		}
		return 'id' === $attribute_name ? (int) $app['icon_id'] : (string) wp_get_attachment_image_url( (int) $app['icon_id'], 'full' );
	}

	$value = appcave_kit_value( $key );
	if ( '' === $value ) {
		return null;
	}

	if ( 'url' === $attribute_name ) {
		return esc_url( $value );
	}

	// Rich text: the code is set in <code>, in groups of four as in the hero.
	if ( 'latestSha' === $key && 'content' === $attribute_name ) {
		return '<code>' . esc_html( appcave_kit_spaced_sha( $value ) ) . '</code>';
	}

	return esc_html( $value );
}

/**
 * Values for the editor, so bound blocks show real data while editing.
 *
 * @return array
 */
function appcave_kit_editor_values() {
	$values = array();
	foreach ( array_keys( appcave_kit_value_keys() ) as $key ) {
		$values[ $key ] = appcave_kit_value( $key );
	}
	return $values;
}
