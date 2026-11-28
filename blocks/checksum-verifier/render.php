<?php
/**
 * Checksum verifier (design/Download.dc.html, "Check your file is genuine").
 *
 * The comparison runs in the browser against the codes printed in the page.
 * Without JavaScript the form is sent as a GET request and the server shows
 * the same messages.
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
$appcave_kit_state    = wp_interactivity_state( 'appcave-kit' );
$appcave_kit_selected = appcave_kit_selected_version();
$appcave_kit_id       = wp_unique_id( 'appcave-kit-verify-' );
$appcave_kit_res      = (string) $appcave_kit_state['res'];
$appcave_kit_msg      = (string) $appcave_kit_state['msg'];
$appcave_kit_strings  = appcave_kit_verify_strings();
$appcave_kit_hash     = (string) $appcave_kit_state['hash'];
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'appcave-kit-verify' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes it. ?> data-wp-interactive="appcave-kit" id="<?php echo esc_attr( $appcave_kit_id ); ?>">
	<p class="appcave-kit-verify__lede" data-wp-text="state.verifyLede"><?php echo esc_html( sprintf( $appcave_kit_strings['lede'], $appcave_kit_selected['label'] ) ); ?></p>
	<form class="appcave-kit-verify__form" method="get" action="#<?php echo esc_attr( $appcave_kit_id ); ?>" novalidate data-wp-on--submit="actions.verify">
		<input type="hidden" name="<?php echo esc_attr( APPCAVE_KIT_ARG_VERSION ); ?>" value="<?php echo esc_attr( $appcave_kit_selected['id'] ); ?>" data-wp-bind--value="state.selected">
		<label class="appcave-kit-verify__label" for="<?php echo esc_attr( $appcave_kit_id ); ?>-hash"><?php esc_html_e( 'SHA-256 of your file', 'appcave-kit' ); ?></label>
		<div class="appcave-kit-verify__row">
			<input class="appcave-kit-input" id="<?php echo esc_attr( $appcave_kit_id ); ?>-hash" name="<?php echo esc_attr( APPCAVE_KIT_ARG_SHA ); ?>" type="text" spellcheck="false" autocomplete="off" autocapitalize="off"
				placeholder="<?php esc_attr_e( 'e.g. a3f96c1e0b7d…', 'appcave-kit' ); ?>"
				value="<?php echo esc_attr( $appcave_kit_hash ); ?>"
				data-wp-bind--value="state.hash"
				aria-invalid="<?php echo 'bad' === $appcave_kit_res ? 'true' : 'false'; ?>"
				aria-describedby="<?php echo esc_attr( $appcave_kit_id ); ?>-hint <?php echo esc_attr( $appcave_kit_id ); ?>-res"
				data-wp-bind--aria-invalid="state.hashInvalid"
				data-wp-on--input="actions.input">
			<button type="submit" class="wp-element-button appcave-kit-ghost"><?php esc_html_e( 'Check', 'appcave-kit' ); ?></button>
		</div>
		<p class="appcave-kit-hint" id="<?php echo esc_attr( $appcave_kit_id ); ?>-hint"><?php esc_html_e( 'Spaces and capital letters are ignored.', 'appcave-kit' ); ?></p>
		<div id="<?php echo esc_attr( $appcave_kit_id ); ?>-res" aria-live="polite">
			<p class="appcave-kit-res appcave-kit-res--ok" <?php echo 'ok' === $appcave_kit_res ? '' : 'hidden'; ?> data-wp-bind--hidden="state.hideOk">
				<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
				<span data-wp-text="state.msg"><?php echo 'ok' === $appcave_kit_res ? esc_html( $appcave_kit_msg ) : ''; ?></span>
			</p>
			<p class="appcave-kit-res appcave-kit-res--bad" <?php echo 'bad' === $appcave_kit_res ? '' : 'hidden'; ?> data-wp-bind--hidden="state.hideBad">
				<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/></svg>
				<span data-wp-text="state.msg"><?php echo 'bad' === $appcave_kit_res ? esc_html( $appcave_kit_msg ) : ''; ?></span>
			</p>
		</div>
	</form>
</div>
