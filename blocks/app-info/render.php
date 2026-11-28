<?php
/**
 * App details table with the official SHA-256 and a copy button
 * (design/Download.dc.html sidebar, "File details").
 *
 * Version, size, release date and code follow the version chosen in the
 * picker. Rows whose app value is empty are left out.
 *
 * @package AppCaveKit
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! appcave_kit_get_versions() ) {
	echo appcave_kit_empty_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
	return;
}

appcave_kit_interactivity_state();
$appcave_kit_selected = appcave_kit_selected_version();

// Field => [ default label, English label used in block.json defaults, value, state getter ].
$appcave_kit_fields = array(
	'version'      => array( __( 'Version', 'appcave-kit' ), 'Version', $appcave_kit_selected['label'], 'state.selectedLabel' ),
	'size'         => array( __( 'Size', 'appcave-kit' ), 'Size', $appcave_kit_selected['size_label'], 'state.selectedSize' ),
	'released'     => array( __( 'Released', 'appcave-kit' ), 'Released', $appcave_kit_selected['date_label'], 'state.selectedDate' ),
	'file'         => array( __( 'File name', 'appcave-kit' ), 'File name', $appcave_kit_selected['file_name'], 'state.selectedFile' ),
	'requires'     => array( __( 'Requires', 'appcave-kit' ), 'Requires', appcave_kit_value( 'minOs' ), '' ),
	'tested'       => array( __( 'Tested up to', 'appcave-kit' ), 'Tested up to', appcave_kit_value( 'testedUpTo' ), '' ),
	'architecture' => array( __( 'Architecture', 'appcave-kit' ), 'Architecture', appcave_kit_value( 'architecture' ), '' ),
	'developer'    => array( __( 'Publisher', 'appcave-kit' ), 'Publisher', appcave_kit_value( 'developer' ), '' ),
	'ageRating'    => array( __( 'Age rating', 'appcave-kit' ), 'Age rating', appcave_kit_value( 'ageRating' ), '' ),
	'category'     => array( __( 'Category', 'appcave-kit' ), 'Category', appcave_kit_value( 'category' ), '' ),
	'package'      => array( __( 'Package name', 'appcave-kit' ), 'Package name', appcave_kit_value( 'package' ), '' ),
	'license'      => array( __( 'Licence', 'appcave-kit' ), 'Licence', appcave_kit_value( 'license' ), '' ),
	'price'        => array( __( 'Price', 'appcave-kit' ), 'Price', appcave_kit_value( 'price' ), '' ),
);

$appcave_kit_rows = isset( $attributes['rows'] ) && is_array( $attributes['rows'] ) ? $attributes['rows'] : array();
$appcave_kit_sha  = $appcave_kit_selected['sha256'];
$appcave_kit_any  = '' !== implode( '', wp_list_pluck( appcave_kit_get_versions(), 'sha256' ) );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'appcave-kit-info' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes it. ?> data-wp-interactive="appcave-kit">
	<table class="appcave-kit-details">
		<tbody>
			<?php
			foreach ( $appcave_kit_rows as $appcave_kit_row ) :
				$appcave_kit_field = isset( $appcave_kit_row['field'] ) ? (string) $appcave_kit_row['field'] : '';
				$appcave_kit_label = isset( $appcave_kit_row['label'] ) ? (string) $appcave_kit_row['label'] : '';
				if ( isset( $appcave_kit_fields[ $appcave_kit_field ] ) ) {
					$appcave_kit_def   = $appcave_kit_fields[ $appcave_kit_field ];
					$appcave_kit_label = ( '' === $appcave_kit_label || $appcave_kit_def[1] === $appcave_kit_label ) ? $appcave_kit_def[0] : $appcave_kit_label;
					$appcave_kit_value = $appcave_kit_def[2];
					$appcave_kit_bind  = $appcave_kit_def[3];
				} else {
					// A row with its own text: { "label": "Languages", "value": "English, Urdu" }.
					$appcave_kit_value = isset( $appcave_kit_row['value'] ) ? (string) $appcave_kit_row['value'] : '';
					$appcave_kit_bind  = '';
				}
				if ( '' === $appcave_kit_label || ( '' === $appcave_kit_value && '' === $appcave_kit_bind ) ) {
					continue;
				}
				?>
			<tr>
				<th scope="row"><?php echo esc_html( $appcave_kit_label ); ?></th>
				<td<?php echo '' !== $appcave_kit_bind ? ' data-wp-text="' . esc_attr( $appcave_kit_bind ) . '"' : ''; ?>><?php echo esc_html( $appcave_kit_value ); ?></td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( ! empty( $attributes['showChecksum'] ) && $appcave_kit_any ) : ?>
	<div class="appcave-kit-sha">
		<p class="appcave-kit-sha__label">SHA-256</p>
		<p class="appcave-kit-sha__code"><code data-wp-text="state.selectedSha"><?php echo esc_html( $appcave_kit_sha ); ?></code></p>
		<button type="button" class="wp-element-button appcave-kit-chip" hidden data-wp-bind--hidden="state.hideCopy" data-wp-on--click="actions.copy">
			<svg class="appcave-kit-chip__icon" data-wp-bind--hidden="state.copied" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
			<svg class="appcave-kit-chip__icon" hidden data-wp-bind--hidden="state.copiedIcon" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
			<span data-wp-text="state.copyLabel"><?php esc_html_e( 'Copy code', 'appcave-kit' ); ?></span>
		</button>
		<span class="appcave-kit-sr" aria-live="polite" data-wp-text="state.copyStatus"></span>
	</div>
	<?php endif; ?>
</div>
