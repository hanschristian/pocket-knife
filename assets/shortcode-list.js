/* List of shortcodes: search, options, and insert (editor) or copy (page). The editor can only be written to with JavaScript. */
( () => {
	const box = document.querySelector( '.pknife-shortcodes' );
	if ( ! box ) {
		return;
	}
	const text = window.pknifeShortcodes;
	const insert = 'insert' === box.dataset.use;
	const plain = ( value ) => value.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	let selected = '';

	const visual = () => {
		const editor = window.tinymce && window.tinymce.get( window.wpActiveEditor );
		return editor && ! editor.isHidden() ? editor : null;
	};
	const selection = () => {
		const editor = visual();
		if ( editor ) {
			return editor.selection.getContent();
		}
		const area = document.getElementById( window.wpActiveEditor );
		return area && 'value' in area ? area.value.slice( area.selectionStart, area.selectionEnd ) : '';
	};

	const build = ( item ) => {
		if ( item.dataset.code ) {
			return item.dataset.code;
		}
		let code = '[' + item.dataset.tag;
		item.querySelectorAll( '[data-name]' ).forEach( ( field ) => {
			// These characters would end the shortcode before time.
			const value = field.value.trim().replace( /"/g, '”' ).replace( /[[\]<>]/g, '' );
			if ( value !== field.dataset.default && '' !== value ) {
				code += ` ${ field.dataset.name }="${ value }"`;
			}
		} );
		code += ']';
		return undefined === item.dataset.content ? code : code + ( selected || item.dataset.content ) + `[/${ item.dataset.tag }]`;
	};

	const pick = ( button ) => {
		const input = button.previousElementSibling;
		const multiple = !! button.dataset.multiple;
		const frame = window.wp.media( { title: text.choose, button: { text: text.choose }, library: { type: button.dataset.library }, multiple: multiple ? 'add' : false } );
		frame.on( 'select', () => {
			const files = frame.state().get( 'selection' ).toJSON();
			input.value = multiple ? 'media: ' + files.map( ( file ) => file.id ).join( ',' ) : files[ 0 ].url;
		} );
		// A modal window covers everything else, so it steps aside meanwhile.
		if ( insert ) {
			box.close();
			frame.on( 'close', () => setTimeout( () => box.showModal() ) );
		}
		frame.open();
	};

	const use = async ( item ) => {
		const code = build( item );
		if ( insert ) {
			box.close();
			window.send_to_editor( visual() && code.includes( '\n' ) ? code.split( '\n' ).map( ( line ) => `<p>${ line }</p>` ).join( '' ) : code );
			return;
		}
		const done = item.querySelector( '.pknife-sc-done' );
		try {
			await navigator.clipboard.writeText( code );
			done.textContent = text.copied;
		} catch ( error ) {
			done.textContent = text.copy + ' ' + code;
		}
	};

	document.addEventListener( 'click', ( event ) => {
		const target = event.target.closest( 'button' );
		if ( ! target ) {
			return;
		}
		if ( insert && target.matches( '.pknife-sc-open' ) ) {
			window.wpActiveEditor = target.dataset.editor;
			selected = selection();
			box.showModal();
		} else if ( target.matches( '.pknife-sc-close' ) ) {
			box.close();
		} else if ( target.matches( '.pknife-sc-media' ) ) {
			pick( target );
		} else if ( target.matches( '.pknife-sc-use' ) ) {
			use( target.closest( '.pknife-sc' ) );
		}
	} );

	const search = box.querySelector( '#pknife-sc-search' );
	search.addEventListener( 'input', () => {
		const wanted = plain( search.value.trim() );
		let found = 0;
		box.querySelectorAll( '.pknife-sc-group' ).forEach( ( group ) => {
			let shown = 0;
			group.querySelectorAll( '.pknife-sc' ).forEach( ( item ) => {
				item.hidden = ! plain( item.querySelector( 'summary' ).textContent ).includes( wanted );
				shown += item.hidden ? 0 : 1;
			} );
			group.hidden = ! shown;
			found += shown;
		} );
		box.querySelector( '.pknife-sc-none' ).hidden = found > 0;
	} );
} )();
