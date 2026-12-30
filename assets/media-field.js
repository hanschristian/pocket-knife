/* Image picker for the admin forms. The media library has no way to be opened without JavaScript. */
document.addEventListener( 'click', ( event ) => {
	const box = event.target.closest( '.pknife-media' );
	if ( ! box || ! event.target.matches( '.pknife-media-pick, .pknife-media-clear' ) ) {
		return;
	}
	const input = box.querySelector( 'input' );
	const preview = box.querySelector( '.pknife-media-preview' );
	const clear = box.querySelector( '.pknife-media-clear' );
	const set = ( id, url ) => {
		input.value = id;
		preview.replaceChildren();
		if ( url ) {
			const image = document.createElement( 'img' );
			image.src = url;
			image.alt = '';
			image.style.cssText = 'max-width:200px;height:auto';
			preview.append( image );
		}
		clear.hidden = ! id;
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	};
	if ( event.target.matches( '.pknife-media-clear' ) ) {
		set( '', '' );
		return;
	}
	const frame = wp.media( { title: window.pknifeMediaField.title, button: { text: window.pknifeMediaField.button }, library: { type: 'image' }, multiple: false } );
	frame.on( 'select', () => {
		const file = frame.state().get( 'selection' ).first().toJSON();
		set( file.id, ( file.sizes && file.sizes.medium ? file.sizes.medium : file ).url );
	} );
	frame.open();
} );
