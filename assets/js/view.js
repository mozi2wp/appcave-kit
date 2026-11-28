/**
 * AppCave Kit front end (script module, Interactivity API).
 *
 * One shared store keeps the version picker, the checksum verifier and the
 * app details in step. Getter names match the derived state the server
 * renders in includes/blocks.php, so nothing changes when the script starts.
 */
import { store, getContext, withSyncEvent } from '@wordpress/interactivity';

const EMPTY = { label: '', size: '', date: '', note: '', sha: '', file: '' };

/**
 * sprintf for "%s" and "%1$s" placeholders.
 *
 * @param {string}    template Text with placeholders.
 * @param {...string} args     Values.
 * @return {string} Text.
 */
function format( template, ...args ) {
	let next = 0;
	return String( template ).replace( /%(?:(\d+)\$)?s/g, ( match, position ) => {
		const index = position ? Number( position ) - 1 : next++;
		return args[ index ] === undefined ? '' : String( args[ index ] );
	} );
}

const wait = ( ms ) => new Promise( ( resolve ) => setTimeout( resolve, ms ) );

const { state } = store( 'appcave-kit', {
	state: {
		get current() {
			return ( state.versions && state.versions[ state.selected ] ) || EMPTY;
		},
		get selectedLabel() {
			return state.current.label;
		},
		get selectedSize() {
			return state.current.size;
		},
		get selectedDate() {
			return state.current.date;
		},
		get selectedSha() {
			return state.current.sha;
		},
		get selectedFile() {
			return state.current.file;
		},
		get isSelected() {
			return getContext().id === state.selected;
		},
		get downloadLabel() {
			const version = state.current;
			return version.size
				? format( state.strings.download, version.label, version.size )
				: format( state.strings.downloadOnly, version.label );
		},
		get verifyLede() {
			return format( state.strings.lede, state.current.label );
		},
		get hideOk() {
			return state.res !== 'ok';
		},
		get hideBad() {
			return state.res !== 'bad';
		},
		get hashInvalid() {
			return state.res === 'bad' ? 'true' : 'false';
		},
		get copyLabel() {
			return state.copied ? state.strings.copied : state.strings.copy;
		},
		get copyStatus() {
			if ( state.copied ) {
				return state.strings.copiedStatus;
			}
			return state.copyFailed ? state.strings.copyFailed : '';
		},
		get hideCopy() {
			return false;
		},
		get copiedIcon() {
			return ! state.copied;
		},
	},
	actions: {
		select() {
			state.selected = getContext().id;
			state.res = '';
			state.msg = '';
			state.copied = false;
		},
		// The field's value lives in state; otherwise a re-render would put
		// back the empty value the server sent.
		input: withSyncEvent( ( event ) => {
			state.hash = event.target.value;
			if ( state.res ) {
				state.res = '';
				state.msg = '';
			}
		} ),
		verify: withSyncEvent( function* ( event ) {
			event.preventDefault();
			const field = event.target.querySelector( '.appcave-kit-input' );
			if ( field ) {
				state.hash = field.value;
			}
			const code = String( state.hash || '' ).replace( /\s+/g, '' ).toLowerCase();
			const strings = state.strings;
			const version = state.current;

			// Clear first, so the live region announces a repeated message again.
			state.res = '';
			state.msg = '';
			yield wait( 60 );

			if ( ! code ) {
				state.msg = strings.empty;
			} else if ( ! /^[0-9a-f]{64}$/.test( code ) ) {
				state.msg = strings.invalid;
			} else if ( ! version.sha ) {
				state.msg = strings.noCode;
			} else if ( code === version.sha ) {
				state.res = 'ok';
				state.msg = format( strings.match, version.label );
				return;
			} else {
				state.msg = strings.noMatch;
			}
			state.res = 'bad';
		} ),
		*copy() {
			state.copyFailed = false;
			try {
				yield navigator.clipboard.writeText( state.selectedSha );
				state.copied = true;
			} catch ( error ) {
				state.copyFailed = true;
				return;
			}
			yield wait( 2000 );
			state.copied = false;
		},
	},
} );
