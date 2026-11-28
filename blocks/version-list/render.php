<?php
/**
 * Version history table (design/Main.dc.html, section "Versions").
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
?>
<figure <?php echo get_block_wrapper_attributes( array( 'class' => 'appcave-kit-versions' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes it. ?>>
	<table>
		<?php if ( ! empty( $attributes['showCaption'] ) ) : ?>
		<caption><?php esc_html_e( 'Each release with its date, size and main changes', 'appcave-kit' ); ?></caption>
		<?php endif; ?>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Version', 'appcave-kit' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Released', 'appcave-kit' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Size', 'appcave-kit' ); ?></th>
				<th scope="col"><?php esc_html_e( 'What changed', 'appcave-kit' ); ?></th>
				<th scope="col"><span class="appcave-kit-sr"><?php esc_html_e( 'Download', 'appcave-kit' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $appcave_kit_versions as $appcave_kit_v ) : ?>
				<?php
				$appcave_kit_changes = '' !== $appcave_kit_v['note'] ? $appcave_kit_v['note'] : implode( ', ', array_filter( array_map( 'trim', preg_split( '/\R/', $appcave_kit_v['changelog'] ) ) ) );
				?>
			<tr>
				<th scope="row">
					<?php
					echo esc_html( $appcave_kit_v['version'] );
					if ( $appcave_kit_v['latest'] ) {
						echo '<span class="appcave-kit-badge">' . esc_html__( 'Latest', 'appcave-kit' ) . '</span>';
					}
					?>
				</th>
				<td><?php echo esc_html( $appcave_kit_v['date_label'] ); ?></td>
				<td><?php echo esc_html( $appcave_kit_v['size_label'] ); ?></td>
				<td><?php echo esc_html( $appcave_kit_changes ); ?></td>
				<td>
					<?php if ( '' !== $appcave_kit_v['url'] ) : ?>
					<a href="<?php echo esc_url( $appcave_kit_v['url'] ); ?>"><?php esc_html_e( 'Download', 'appcave-kit' ); ?><span class="appcave-kit-sr">
						<?php
						/* translators: %s: version number, read by screen readers after the word "Download". */
						echo esc_html( sprintf( __( 'version %s', 'appcave-kit' ), $appcave_kit_v['version'] ) );
						?>
					</span></a>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</figure>
