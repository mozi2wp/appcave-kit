<?php
/**
 * Settings > AppCave Kit: the app, its versions and its links.
 *
 * @package AppCaveKit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the option.
 */
function appcave_kit_register_setting() {
	register_setting(
		'appcave_kit',
		APPCAVE_KIT_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'appcave_kit_sanitize',
			'default'           => appcave_kit_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'appcave_kit_register_setting' );
add_action( 'rest_api_init', 'appcave_kit_register_setting' );

/**
 * Add the page under Settings.
 */
function appcave_kit_admin_menu() {
	add_options_page(
		__( 'AppCave Kit', 'appcave-kit' ),
		__( 'AppCave Kit', 'appcave-kit' ),
		'manage_options',
		'appcave-kit',
		'appcave_kit_render_settings'
	);
}
add_action( 'admin_menu', 'appcave_kit_admin_menu' );

/**
 * Scripts and styles for the settings page only.
 *
 * @param string $hook_suffix Current admin page.
 */
function appcave_kit_admin_assets( $hook_suffix ) {
	if ( 'settings_page_appcave-kit' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'appcave-kit-admin', APPCAVE_KIT_URL . 'assets/css/admin.css', array(), APPCAVE_KIT_VERSION );
	wp_enqueue_script( 'appcave-kit-admin', APPCAVE_KIT_URL . 'assets/js/admin.js', array( 'media-editor' ), APPCAVE_KIT_VERSION, true );
	wp_localize_script(
		'appcave-kit-admin',
		'appcaveKitAdmin',
		array(
			'chooseFile' => __( 'Choose the APK file', 'appcave-kit' ),
			'useFile'    => __( 'Use this file', 'appcave-kit' ),
			'chooseIcon' => __( 'Choose the app icon', 'appcave-kit' ),
			'useIcon'    => __( 'Use this image', 'appcave-kit' ),
			'removeAsk'  => __( 'Remove this version? It is deleted when you save.', 'appcave-kit' ),
			/* translators: %s: version number. */
			'rowTitle'   => __( 'Version %s', 'appcave-kit' ),
			'newVersion' => __( 'New version', 'appcave-kit' ),
			'filled'     => __( 'File size and SHA-256 were filled in from the file.', 'appcave-kit' ),
			'shaPending' => __( 'File size was filled in. The SHA-256 is calculated when you save.', 'appcave-kit' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'appcave_kit_admin_assets' );

/**
 * Sanitize the whole option.
 *
 * @param mixed $input Submitted value.
 * @return array
 */
function appcave_kit_sanitize( $input ) {
	$defaults = appcave_kit_defaults();
	$input    = is_array( $input ) ? wp_unslash( $input ) : array();
	$out      = $defaults;

	// App.
	$app = isset( $input['app'] ) && is_array( $input['app'] ) ? $input['app'] : array();
	foreach ( $defaults['app'] as $key => $default ) {
		$value = isset( $app[ $key ] ) ? $app[ $key ] : $default;
		switch ( $key ) {
			case 'icon_id':
				$out['app'][ $key ] = absint( $value );
				break;
			case 'category':
				$out['app'][ $key ] = array_key_exists( $value, appcave_kit_categories() ) ? $value : $default;
				break;
			case 'price':
				$value              = str_replace( ',', '.', trim( (string) $value ) );
				$out['app'][ $key ] = is_numeric( $value ) && (float) $value >= 0 ? $value : '0';
				break;
			case 'currency':
				$value              = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $value ) );
				$out['app'][ $key ] = 3 === strlen( $value ) ? $value : 'USD';
				break;
			default:
				$out['app'][ $key ] = sanitize_text_field( (string) $value );
		}
	}

	// Links.
	$links = isset( $input['links'] ) && is_array( $input['links'] ) ? $input['links'] : array();
	foreach ( array( 'support', 'privacy', 'terms' ) as $key ) {
		$out['links'][ $key ] = isset( $links[ $key ] ) ? esc_url_raw( trim( (string) $links[ $key ] ) ) : '';
	}
	$out['links']['community'] = isset( $links['community'] ) ? sanitize_textarea_field( (string) $links['community'] ) : '';

	// Versions.
	$rows   = isset( $input['versions'] ) && is_array( $input['versions'] ) ? $input['versions'] : array();
	$latest = isset( $input['latest'] ) ? (string) $input['latest'] : '';
	$seen   = array();
	foreach ( $rows as $index => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$version = trim( sanitize_text_field( isset( $row['version'] ) ? (string) $row['version'] : '' ) );
		$version = preg_replace( '/^v(?=\d)/i', '', $version );
		if ( '' === $version ) {
			$has_other = '' !== trim( implode( '', array_map( 'strval', array_diff_key( $row, array( 'attachment_id' => 1 ) ) ) ) );
			if ( $has_other ) {
				add_settings_error( APPCAVE_KIT_OPTION, 'appcave-kit-no-number', __( 'A version without a version number was not saved.', 'appcave-kit' ) );
			}
			continue;
		}
		if ( ! preg_match( '/^[0-9A-Za-z][0-9A-Za-z.\-+_]{0,31}$/', $version ) ) {
			/* translators: %s: the version number as entered. */
			add_settings_error( APPCAVE_KIT_OPTION, 'appcave-kit-bad-number', sprintf( __( '"%s" is not a valid version number (use letters, numbers, dots and dashes, for example 2.4.1). That version was not saved.', 'appcave-kit' ), $version ) );
			continue;
		}
		if ( isset( $seen[ $version ] ) ) {
			/* translators: %s: version number. */
			add_settings_error( APPCAVE_KIT_OPTION, 'appcave-kit-duplicate', sprintf( __( 'Version %s was entered twice. Only the first one was saved.', 'appcave-kit' ), $version ) );
			continue;
		}
		$seen[ $version ] = true;

		$date = isset( $row['date'] ) ? (string) $row['date'] : '';
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && wp_checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ), $date ) ? $date : '';

		$attachment_id = isset( $row['attachment_id'] ) ? absint( $row['attachment_id'] ) : 0;
		$url           = isset( $row['url'] ) ? esc_url_raw( trim( (string) $row['url'] ) ) : '';
		$size          = isset( $row['size'] ) ? absint( preg_replace( '/[^\d]/', '', (string) $row['size'] ) ) : 0;
		$sha           = isset( $row['sha256'] ) ? strtolower( preg_replace( '/\s+/', '', (string) $row['sha256'] ) ) : '';

		// An uploaded file is the source of truth for its address, size and code.
		if ( $attachment_id > 0 && 'attachment' === get_post_type( $attachment_id ) ) {
			$url  = (string) wp_get_attachment_url( $attachment_id );
			$size = appcave_kit_attachment_size( $attachment_id );
			$sha  = appcave_kit_attachment_sha256( $attachment_id );
		} else {
			$attachment_id = 0;
		}

		if ( '' !== $sha && ! preg_match( '/^[0-9a-f]{64}$/', $sha ) ) {
			/* translators: %s: version number. */
			add_settings_error( APPCAVE_KIT_OPTION, 'appcave-kit-bad-sha-' . $version, sprintf( __( 'The SHA-256 for version %s is not 64 letters and numbers (0–9, a–f), so it was left empty.', 'appcave-kit' ), $version ) );
			$sha = '';
		}
		if ( '' === $url ) {
			/* translators: %s: version number. */
			add_settings_error( APPCAVE_KIT_OPTION, 'appcave-kit-no-file-' . $version, sprintf( __( 'Version %s has no file yet. Its download button will not work until you choose a file or enter an address.', 'appcave-kit' ), $version ), 'warning' );
		}

		$out['versions'][] = array(
			'version'       => $version,
			'date'          => $date,
			'attachment_id' => $attachment_id,
			'url'           => $url,
			'size'          => $size,
			'sha256'        => $sha,
			'note'          => sanitize_text_field( isset( $row['note'] ) ? (string) $row['note'] : '' ),
			'changelog'     => sanitize_textarea_field( isset( $row['changelog'] ) ? (string) $row['changelog'] : '' ),
			'latest'        => (string) $index === $latest,
		);
	}

	return $out;
}

/**
 * One text-like field row in a form table.
 *
 * @param string $name  Field name under appcave_kit[...].
 * @param string $label Label.
 * @param string $value Current value.
 * @param string $hint  Description under the field.
 * @param array  $attrs Extra input attributes.
 */
function appcave_kit_field( $name, $label, $value, $hint = '', $attrs = array() ) {
	$id    = 'appcave-kit-' . sanitize_html_class( str_replace( array( '[', ']' ), array( '-', '' ), $name ) );
	$attrs = wp_parse_args(
		$attrs,
		array(
			'type'  => 'text',
			'class' => 'regular-text',
		)
	);
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( APPCAVE_KIT_OPTION . $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
				<?php
				foreach ( $attrs as $attr => $attr_value ) {
					echo ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"';
				}
				if ( '' !== $hint ) {
					echo ' aria-describedby="' . esc_attr( $id ) . '-hint"';
				}
				?>
			>
			<?php if ( '' !== $hint ) : ?>
				<p class="description" id="<?php echo esc_attr( $id ); ?>-hint"><?php echo esc_html( $hint ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Markup of one version row. $index is a number, or "__INDEX__" in the template.
 *
 * @param string|int $index  Row key.
 * @param array      $row    Stored version.
 * @param bool       $latest Whether this is the latest version.
 */
function appcave_kit_version_row( $index, $row, $latest ) {
	$row   = wp_parse_args(
		$row,
		array(
			'version'       => '',
			'date'          => '',
			'attachment_id' => 0,
			'url'           => '',
			'size'          => 0,
			'sha256'        => '',
			'note'          => '',
			'changelog'     => '',
		)
	);
	$base  = APPCAVE_KIT_OPTION . '[versions][' . $index . ']';
	$id    = 'appcave-kit-v-' . $index;
	$title = '' !== $row['version']
		/* translators: %s: version number. */
		? sprintf( __( 'Version %s', 'appcave-kit' ), $row['version'] )
		: __( 'New version', 'appcave-kit' );
	$locked = $row['attachment_id'] > 0;
	?>
	<fieldset class="appcave-kit-version" data-index="<?php echo esc_attr( $index ); ?>">
		<legend class="appcave-kit-version__title"><?php echo esc_html( $title ); ?></legend>

		<div class="appcave-kit-version__grid">
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-version"><?php esc_html_e( 'Version number', 'appcave-kit' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $id ); ?>-version" name="<?php echo esc_attr( $base ); ?>[version]" value="<?php echo esc_attr( $row['version'] ); ?>" class="appcave-kit-version__number" placeholder="2.4.1" required>
			</p>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-date"><?php esc_html_e( 'Release date', 'appcave-kit' ); ?></label>
				<input type="date" id="<?php echo esc_attr( $id ); ?>-date" name="<?php echo esc_attr( $base ); ?>[date]" value="<?php echo esc_attr( $row['date'] ); ?>">
			</p>
			<p class="appcave-kit-version__latest">
				<input type="radio" id="<?php echo esc_attr( $id ); ?>-latest" name="<?php echo esc_attr( APPCAVE_KIT_OPTION ); ?>[latest]" value="<?php echo esc_attr( $index ); ?>" <?php checked( $latest ); ?>>
				<label for="<?php echo esc_attr( $id ); ?>-latest"><?php esc_html_e( 'Latest version (recommended download)', 'appcave-kit' ); ?></label>
			</p>
		</div>

		<div class="appcave-kit-version__file">
			<input type="hidden" class="appcave-kit-version__attachment" name="<?php echo esc_attr( $base ); ?>[attachment_id]" value="<?php echo esc_attr( (string) $row['attachment_id'] ); ?>">
			<p class="appcave-kit-version__url">
				<label for="<?php echo esc_attr( $id ); ?>-url"><?php esc_html_e( 'File', 'appcave-kit' ); ?></label>
				<input type="url" id="<?php echo esc_attr( $id ); ?>-url" name="<?php echo esc_attr( $base ); ?>[url]" value="<?php echo esc_attr( $row['url'] ); ?>" class="large-text" placeholder="https://" aria-describedby="<?php echo esc_attr( $id ); ?>-file-hint" <?php echo $locked ? 'readonly' : ''; ?>>
				<span class="appcave-kit-version__buttons">
					<button type="button" class="button appcave-kit-choose-file"><?php esc_html_e( 'Upload or choose file', 'appcave-kit' ); ?></button>
					<button type="button" class="button-link appcave-kit-clear-file" <?php echo $locked ? '' : 'hidden'; ?>><?php esc_html_e( 'Use an address instead', 'appcave-kit' ); ?></button>
				</span>
			</p>
			<p class="description" id="<?php echo esc_attr( $id ); ?>-file-hint"><?php esc_html_e( 'Upload the APK to the Media Library and the size and SHA-256 are worked out for you. For a file hosted elsewhere, enter its address and fill both in by hand.', 'appcave-kit' ); ?></p>
			<p class="appcave-kit-version__status" role="status"></p>
		</div>

		<div class="appcave-kit-version__grid">
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-size"><?php esc_html_e( 'File size in bytes', 'appcave-kit' ); ?></label>
				<input type="text" inputmode="numeric" id="<?php echo esc_attr( $id ); ?>-size" name="<?php echo esc_attr( $base ); ?>[size]" value="<?php echo esc_attr( $row['size'] ? (string) $row['size'] : '' ); ?>" class="appcave-kit-version__size" <?php echo $locked ? 'readonly' : ''; ?>>
			</p>
			<p class="appcave-kit-version__sha">
				<label for="<?php echo esc_attr( $id ); ?>-sha">SHA-256</label>
				<input type="text" id="<?php echo esc_attr( $id ); ?>-sha" name="<?php echo esc_attr( $base ); ?>[sha256]" value="<?php echo esc_attr( $row['sha256'] ); ?>" class="large-text code appcave-kit-version__sha-input" spellcheck="false" autocomplete="off" <?php echo $locked ? 'readonly' : ''; ?>>
			</p>
		</div>

		<p>
			<label for="<?php echo esc_attr( $id ); ?>-note"><?php esc_html_e( 'Short note', 'appcave-kit' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $id ); ?>-note" name="<?php echo esc_attr( $base ); ?>[note]" value="<?php echo esc_attr( $row['note'] ); ?>" class="large-text" aria-describedby="<?php echo esc_attr( $id ); ?>-note-hint">
			<span class="description" id="<?php echo esc_attr( $id ); ?>-note-hint"><?php esc_html_e( 'Shown under the version in the picker and in the version history, for example "Faster duplicate scan".', 'appcave-kit' ); ?></span>
		</p>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>-changelog"><?php esc_html_e( 'Changes (one per line)', 'appcave-kit' ); ?></label>
			<textarea id="<?php echo esc_attr( $id ); ?>-changelog" name="<?php echo esc_attr( $base ); ?>[changelog]" rows="3" class="large-text"><?php echo esc_textarea( $row['changelog'] ); ?></textarea>
		</p>

		<p><button type="button" class="button-link button-link-delete appcave-kit-remove"><?php esc_html_e( 'Remove this version', 'appcave-kit' ); ?></button></p>
	</fieldset>
	<?php
}

/**
 * The settings page.
 */
function appcave_kit_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$data     = appcave_kit_get_data();
	$app      = $data['app'];
	$links    = $data['links'];
	$versions = $data['versions'];
	$flagged  = array_keys( array_filter( wp_list_pluck( $versions, 'latest' ) ) );
	$latest   = $flagged ? (int) $flagged[0] : 0;
	$icon     = $app['icon_id'] ? wp_get_attachment_image( (int) $app['icon_id'], array( 64, 64 ) ) : '';
	?>
	<div class="wrap appcave-kit-settings">
		<h1><?php esc_html_e( 'AppCave Kit', 'appcave-kit' ); ?></h1>
		<p class="appcave-kit-intro"><?php esc_html_e( 'Enter your app and its versions once. The landing page, the download page and the structured data for search engines all read from here.', 'appcave-kit' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'appcave_kit' ); ?>

			<h2><?php esc_html_e( 'App', 'appcave-kit' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				appcave_kit_field( '[app][name]', __( 'App name', 'appcave-kit' ), $app['name'], '', array( 'required' => 'required' ) );
				appcave_kit_field( '[app][tagline]', __( 'Tagline', 'appcave-kit' ), $app['tagline'], __( 'One short line about what the app does.', 'appcave-kit' ) );
				appcave_kit_field( '[app][download_title]', __( 'Download page heading', 'appcave-kit' ), $app['download_title'], __( 'Leave empty for "Download [app name] for Android".', 'appcave-kit' ) );
				?>
				<tr>
					<th scope="row"><label for="appcave-kit-category"><?php esc_html_e( 'Category', 'appcave-kit' ); ?></label></th>
					<td>
						<select id="appcave-kit-category" name="<?php echo esc_attr( APPCAVE_KIT_OPTION ); ?>[app][category]">
							<?php foreach ( appcave_kit_categories() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $app['category'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<?php
				appcave_kit_field( '[app][category_label]', __( 'Category as shown', 'appcave-kit' ), $app['category_label'], __( 'Optional, for example "Tools · Storage". Leave empty to show the category above.', 'appcave-kit' ) );
				appcave_kit_field( '[app][developer]', __( 'Developer or publisher', 'appcave-kit' ), $app['developer'] );
				appcave_kit_field( '[app][package]', __( 'Package name', 'appcave-kit' ), $app['package'], '', array( 'placeholder' => 'com.example.app' ) );
				appcave_kit_field( '[app][min_os]', __( 'Requires', 'appcave-kit' ), $app['min_os'], __( 'Minimum Android version, for example "Android 8.0+".', 'appcave-kit' ) );
				appcave_kit_field( '[app][tested_up_to]', __( 'Tested up to', 'appcave-kit' ), $app['tested_up_to'], '', array( 'placeholder' => 'Android 16' ) );
				appcave_kit_field( '[app][architecture]', __( 'Architecture', 'appcave-kit' ), $app['architecture'], '', array( 'placeholder' => 'arm64-v8a, armeabi-v7a' ) );
				appcave_kit_field( '[app][age_rating]', __( 'Age rating', 'appcave-kit' ), $app['age_rating'] );
				appcave_kit_field( '[app][license]', __( 'Licence', 'appcave-kit' ), $app['license'] );
				appcave_kit_field(
					'[app][price]',
					__( 'Price', 'appcave-kit' ),
					$app['price'],
					__( '0 for a free app.', 'appcave-kit' ),
					array(
						'class'     => 'small-text',
						'inputmode' => 'decimal',
					)
				);
				appcave_kit_field(
					'[app][currency]',
					__( 'Currency', 'appcave-kit' ),
					$app['currency'],
					__( 'Three-letter code, for example USD.', 'appcave-kit' ),
					array(
						'class'     => 'small-text',
						'maxlength' => '3',
					)
				);
				appcave_kit_field( '[app][price_label]', __( 'Price as shown', 'appcave-kit' ), $app['price_label'], __( 'Optional, for example "Free · no in-app purchases".', 'appcave-kit' ) );
				?>
				<tr>
					<th scope="row"><?php esc_html_e( 'App icon', 'appcave-kit' ); ?></th>
					<td class="appcave-kit-icon">
						<input type="hidden" class="appcave-kit-icon__id" name="<?php echo esc_attr( APPCAVE_KIT_OPTION ); ?>[app][icon_id]" value="<?php echo esc_attr( (string) $app['icon_id'] ); ?>">
						<span class="appcave-kit-icon__preview"><?php echo wp_kses_post( $icon ); ?></span>
						<button type="button" class="button appcave-kit-choose-icon"><?php esc_html_e( 'Choose image', 'appcave-kit' ); ?></button>
						<button type="button" class="button-link appcave-kit-clear-icon" <?php echo $icon ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'appcave-kit' ); ?></button>
						<p class="description"><?php esc_html_e( 'A square image, at least 512 × 512 pixels. Used in structured data.', 'appcave-kit' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Versions', 'appcave-kit' ); ?></h2>
			<p><?php esc_html_e( 'Visitors can choose any version listed here on the download page. Mark one as the latest; it is the recommended download everywhere else.', 'appcave-kit' ); ?></p>
			<div class="appcave-kit-versions">
				<?php
				foreach ( $versions as $index => $row ) {
					appcave_kit_version_row( $index, $row, $index === $latest );
				}
				if ( ! $versions ) {
					appcave_kit_version_row( 0, array(), true );
				}
				?>
			</div>
			<p><button type="button" class="button appcave-kit-add"><?php esc_html_e( 'Add a version', 'appcave-kit' ); ?></button></p>
			<template id="appcave-kit-version-template"><?php appcave_kit_version_row( '__INDEX__', array(), false ); ?></template>

			<h2><?php esc_html_e( 'Links', 'appcave-kit' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				appcave_kit_field( '[links][support]', __( 'Support', 'appcave-kit' ), $links['support'], '', array( 'type' => 'url' ) );
				appcave_kit_field( '[links][privacy]', __( 'Privacy policy', 'appcave-kit' ), $links['privacy'], '', array( 'type' => 'url' ) );
				appcave_kit_field( '[links][terms]', __( 'Terms', 'appcave-kit' ), $links['terms'], '', array( 'type' => 'url' ) );
				?>
				<tr>
					<th scope="row"><label for="appcave-kit-community"><?php esc_html_e( 'Community links', 'appcave-kit' ); ?></label></th>
					<td>
						<textarea id="appcave-kit-community" name="<?php echo esc_attr( APPCAVE_KIT_OPTION ); ?>[links][community]" rows="4" class="large-text" aria-describedby="appcave-kit-community-hint"><?php echo esc_textarea( $links['community'] ); ?></textarea>
						<p class="description" id="appcave-kit-community-hint"><?php esc_html_e( 'One per line, as "Name | address", for example "Discord | https://discord.gg/…". Added to the structured data as the app\'s profiles.', 'appcave-kit' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Community links as [name, url] pairs.
 *
 * @return array[]
 */
function appcave_kit_community_links() {
	$links = appcave_kit_get_links();
	$out   = array();
	foreach ( preg_split( '/\R/', (string) $links['community'] ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) && '' !== $parts[0] && wp_http_validate_url( $parts[1] ) ) {
			$out[] = array( $parts[0], $parts[1] );
		}
	}
	return $out;
}
