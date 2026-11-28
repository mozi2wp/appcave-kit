/**
 * AppCave Kit settings screen: add and remove versions, pick files and the icon
 * from the Media Library, fill size and SHA-256 from an uploaded file.
 */
( function () {
	'use strict';

	const l10n = window.appcaveKitAdmin || {};
	const list = document.querySelector( '.appcave-kit-versions' );
	const template = document.getElementById( 'appcave-kit-version-template' );
	if ( ! list || ! template ) {
		return;
	}

	function rowTitle( row ) {
		const number = row.querySelector( '.appcave-kit-version__number' ).value.trim();
		row.querySelector( '.appcave-kit-version__title' ).textContent = number
			? ( l10n.rowTitle || 'Version %s' ).replace( '%s', number )
			: l10n.newVersion || 'New version';
	}

	function setLocked( row, locked ) {
		row.querySelectorAll( 'input[type="url"], .appcave-kit-version__size, .appcave-kit-version__sha-input' ).forEach( ( input ) => {
			input.readOnly = locked;
		} );
		row.querySelector( '.appcave-kit-clear-file' ).hidden = ! locked;
	}

	function chooseFile( row ) {
		const frame = window.wp.media( {
			title: l10n.chooseFile,
			button: { text: l10n.useFile },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const file = frame.state().get( 'selection' ).first().toJSON();
			row.querySelector( '.appcave-kit-version__attachment' ).value = file.id;
			row.querySelector( 'input[type="url"]' ).value = file.url;
			row.querySelector( '.appcave-kit-version__size' ).value = file.filesizeInBytes || '';
			row.querySelector( '.appcave-kit-version__sha-input' ).value = file.appcaveKitSha256 || '';
			setLocked( row, true );
			row.querySelector( '.appcave-kit-version__status' ).textContent = file.appcaveKitSha256 ? l10n.filled : l10n.shaPending;
		} );
		frame.open();
	}

	list.addEventListener( 'click', ( event ) => {
		const row = event.target.closest( '.appcave-kit-version' );
		if ( ! row ) {
			return;
		}
		if ( event.target.closest( '.appcave-kit-choose-file' ) ) {
			chooseFile( row );
		} else if ( event.target.closest( '.appcave-kit-clear-file' ) ) {
			row.querySelector( '.appcave-kit-version__attachment' ).value = '0';
			setLocked( row, false );
			row.querySelector( 'input[type="url"]' ).focus();
		} else if ( event.target.closest( '.appcave-kit-remove' ) ) {
			// eslint-disable-next-line no-alert
			if ( window.confirm( l10n.removeAsk ) ) {
				const next = row.nextElementSibling || row.previousElementSibling;
				row.remove();
				const focus = next ? next.querySelector( '.appcave-kit-version__number' ) : document.querySelector( '.appcave-kit-add' );
				if ( focus ) {
					focus.focus();
				}
			}
		}
	} );

	list.addEventListener( 'input', ( event ) => {
		if ( event.target.classList.contains( 'appcave-kit-version__number' ) ) {
			rowTitle( event.target.closest( '.appcave-kit-version' ) );
		}
	} );

	document.querySelector( '.appcave-kit-add' ).addEventListener( 'click', () => {
		const index = 'n' + Date.now();
		const html = template.innerHTML.split( '__INDEX__' ).join( index );
		list.insertAdjacentHTML( 'beforeend', html );
		const row = list.lastElementChild;
		if ( ! list.querySelector( 'input[type="radio"]:checked' ) ) {
			row.querySelector( 'input[type="radio"]' ).checked = true;
		}
		row.querySelector( '.appcave-kit-version__number' ).focus();
	} );

	// App icon.
	const icon = document.querySelector( '.appcave-kit-icon' );
	if ( icon ) {
		icon.querySelector( '.appcave-kit-choose-icon' ).addEventListener( 'click', () => {
			const frame = window.wp.media( {
				title: l10n.chooseIcon,
				button: { text: l10n.useIcon },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', () => {
				const image = frame.state().get( 'selection' ).first().toJSON();
				const src = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
				icon.querySelector( '.appcave-kit-icon__id' ).value = image.id;
				const preview = icon.querySelector( '.appcave-kit-icon__preview' );
				preview.textContent = '';
				const img = document.createElement( 'img' );
				img.src = src;
				img.alt = '';
				img.width = 64;
				img.height = 64;
				preview.appendChild( img );
				icon.querySelector( '.appcave-kit-clear-icon' ).hidden = false;
			} );
			frame.open();
		} );
		icon.querySelector( '.appcave-kit-clear-icon' ).addEventListener( 'click', ( event ) => {
			icon.querySelector( '.appcave-kit-icon__id' ).value = '0';
			icon.querySelector( '.appcave-kit-icon__preview' ).textContent = '';
			event.currentTarget.hidden = true;
			icon.querySelector( '.appcave-kit-choose-icon' ).focus();
		} );
	}
}() );
