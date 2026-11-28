<?php
/**
 * Version picker and download button (design/Download.dc.html, .picker + .btn-xl).
 *
 * The picker is a form. With JavaScript, choosing a version updates the
 * button, the checksum verifier and the app details at once. Without it the
 * form still downloads the chosen version (includes/download.php).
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

$appcave_kit_versions = appcave_kit_get_versions();
if ( ! $appcave_kit_versions ) {
	echo appcave_kit_empty_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
	return;
}

appcave_kit_interactivity_state();
$appcave_kit_selected = appcave_kit_selected_version();
$appcave_kit_single   = 1 === count( $appcave_kit_versions );
$appcave_kit_icon     = '<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>';
$appcave_kit_label    = '' !== $appcave_kit_selected['size_label']
	/* translators: 1: "Version 2.4.1", 2: file size. */
	? sprintf( __( 'Download %1$s · %2$s', 'appcave-kit' ), $appcave_kit_selected['label'], $appcave_kit_selected['size_label'] )
	/* translators: %s: "Version 2.4.1". */
	: sprintf( __( 'Download %s', 'appcave-kit' ), $appcave_kit_selected['label'] );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'appcave-kit-dl' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes it. ?> data-wp-interactive="appcave-kit">
	<form class="appcave-kit-dl__form" method="get" action="">
		<?php if ( $appcave_kit_single ) : ?>
			<?php $appcave_kit_v = $appcave_kit_versions[0]; ?>
		<div class="appcave-kit-picker">
			<p class="appcave-kit-picker__legend"><?php esc_html_e( 'Latest version', 'appcave-kit' ); ?></p>
			<div class="appcave-kit-picker__opts">
				<div class="appcave-kit-opt is-selected">
					<span class="appcave-kit-opt__text">
						<strong class="appcave-kit-opt__name"><?php echo esc_html( $appcave_kit_v['label'] ); ?></strong>
						<?php if ( '' !== $appcave_kit_v['note'] ) : ?>
						<span class="appcave-kit-opt__note"><?php echo esc_html( $appcave_kit_v['note'] ); ?></span>
						<?php endif; ?>
					</span>
					<span class="appcave-kit-badge"><?php esc_html_e( 'Recommended', 'appcave-kit' ); ?></span>
					<span class="appcave-kit-opt__size"><?php echo esc_html( $appcave_kit_v['size_label'] ); ?></span>
				</div>
			</div>
			<input type="hidden" name="<?php echo esc_attr( APPCAVE_KIT_ARG_VERSION ); ?>" value="<?php echo esc_attr( $appcave_kit_v['id'] ); ?>">
		</div>
		<?php else : ?>
		<fieldset class="appcave-kit-picker">
			<legend class="appcave-kit-picker__legend"><?php esc_html_e( 'Choose a version', 'appcave-kit' ); ?></legend>
			<div class="appcave-kit-picker__opts">
				<?php foreach ( $appcave_kit_versions as $appcave_kit_v ) : ?>
					<?php $appcave_kit_on = $appcave_kit_v['id'] === $appcave_kit_selected['id']; ?>
				<label class="appcave-kit-opt<?php echo $appcave_kit_on ? ' is-selected' : ''; ?>" data-wp-context="<?php echo esc_attr( wp_json_encode( array( 'id' => $appcave_kit_v['id'] ) ) ); ?>" data-wp-class--is-selected="state.isSelected">
					<input type="radio" name="<?php echo esc_attr( APPCAVE_KIT_ARG_VERSION ); ?>" value="<?php echo esc_attr( $appcave_kit_v['id'] ); ?>" <?php checked( $appcave_kit_on ); ?> data-wp-bind--checked="state.isSelected" data-wp-on--change="actions.select">
					<span class="appcave-kit-opt__text">
						<strong class="appcave-kit-opt__name"><?php echo esc_html( $appcave_kit_v['label'] ); ?></strong>
						<?php if ( '' !== $appcave_kit_v['note'] ) : ?>
						<span class="appcave-kit-opt__note"><?php echo esc_html( $appcave_kit_v['note'] ); ?></span>
						<?php endif; ?>
					</span>
					<?php if ( $appcave_kit_v['latest'] ) : ?>
					<span class="appcave-kit-badge"><?php esc_html_e( 'Recommended', 'appcave-kit' ); ?></span>
					<?php endif; ?>
					<span class="appcave-kit-opt__size"><?php echo esc_html( $appcave_kit_v['size_label'] ); ?></span>
				</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php endif; ?>

		<div class="appcave-kit-dl__action">
			<button type="submit" name="<?php echo esc_attr( APPCAVE_KIT_ARG_DOWNLOAD ); ?>" value="1" class="wp-element-button appcave-kit-dl__button">
				<?php echo $appcave_kit_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<span data-wp-text="state.downloadLabel"><?php echo esc_html( $appcave_kit_label ); ?></span>
			</button>
		</div>
	</form>
</div>
<?php
// Tell the schema output that this page is a download page.
appcave_kit_schema_mark( 'download' );
