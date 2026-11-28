/**
 * AppCave Kit editor: the four blocks (rendered by the server) and the
 * "appcave-kit/app" bindings source. Plain script, no build step.
 */
( function ( wp ) {
	'use strict';

	const { registerBlockType, registerBlockBindingsSource } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const { __ } = wp.i18n;
	const data = window.appcaveKitEditor || { values: {}, labels: {}, settingsUrl: '' };

	/**
	 * Edit component: a server preview, made inert so links and forms
	 * cannot be used inside the editor, plus optional toggles.
	 *
	 * @param {string} name    Block name.
	 * @param {Array}  toggles List of [attribute, label].
	 * @return {Function} Edit component.
	 */
	function serverEdit( name, toggles ) {
		return function Edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();
			const controls = toggles.length
				? el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Settings', 'appcave-kit' ) },
						toggles.map( ( [ key, label ] ) =>
							el( ToggleControl, {
								key,
								label,
								checked: !! attributes[ key ],
								onChange: ( value ) => setAttributes( { [ key ]: value } ),
								__nextHasNoMarginBottom: true,
							} )
						),
						el(
							'p',
							null,
							el( 'a', { href: data.settingsUrl, target: '_blank', rel: 'noreferrer' }, __( 'Edit the app and its versions', 'appcave-kit' ) )
						)
					)
				)
				: null;

			return el(
				Fragment,
				null,
				controls,
				el(
					'div',
					blockProps,
					el( Disabled, null, el( ServerSideRender, { block: name, attributes } ) )
				)
			);
		};
	}

	const blocks = {
		'appcave-kit/download-card': [],
		'appcave-kit/version-list': [ [ 'showCaption', __( 'Show the table caption', 'appcave-kit' ) ] ],
		'appcave-kit/checksum-verifier': [],
		'appcave-kit/app-info': [ [ 'showChecksum', __( 'Show the SHA-256 and copy button', 'appcave-kit' ) ] ],
	};

	Object.keys( blocks ).forEach( ( name ) => {
		registerBlockType( name, {
			edit: serverEdit( name, blocks[ name ] ),
			save: () => null,
		} );
	} );

	if ( typeof registerBlockBindingsSource === 'function' ) {
		registerBlockBindingsSource( {
			name: 'appcave-kit/app',
			getValues( { bindings } ) {
				const values = {};
				Object.keys( bindings ).forEach( ( attribute ) => {
					const key = bindings[ attribute ].args && bindings[ attribute ].args.key;
					values[ attribute ] = data.values[ key ] || data.labels[ key ] || key;
				} );
				return values;
			},
			canUserEditValue() {
				return false;
			},
			getFieldsList() {
				return Object.keys( data.labels ).map( ( key ) => ( {
					label: data.labels[ key ],
					type: 'string',
					args: { key },
				} ) );
			},
		} );
	}
}( window.wp ) );
