/* Shortcodes: search, options, and insert (editor) or copy (page). The editor can only be written to with JavaScript. */
( () => {
	const box = document.querySelector( '.pknife-shortcodes' );
	if ( ! box ) {
		return;
	}
	const text = window.pknifeShortcodes;
	const insert = 'insert' === box.dataset.use;
	const all = box.querySelector( '.pknife-sc-all' );
	const search = box.querySelector( '#pknife-sc-search' );
	const done = box.querySelector( '.pknife-sc-done' );
	const plain = ( value ) => value.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	let selected = '';
	let last = null;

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

	/* Views: the list, or the options of one shortcode. */

	const showAll = () => {
		box.querySelectorAll( '.pknife-sc' ).forEach( ( item ) => {
			item.hidden = true;
		} );
		all.hidden = false;
		done.textContent = '';
	};
	const showOptions = ( item ) => {
		all.hidden = true;
		item.hidden = false;
		done.textContent = '';
		if ( insert ) {
			box.scrollTop = 0;
		} else {
			box.scrollIntoView( { block: 'nearest' } );
		}
		item.querySelector( 'h2' ).focus( { preventScroll: true } );
	};

	const build = ( item ) => {
		if ( item.dataset.code ) {
			return item.dataset.code;
		}
		let code = '[' + item.dataset.tag;
		item.querySelectorAll( '[data-name]' ).forEach( ( field ) => {
			if ( 'radio' === field.type && ! field.checked ) {
				return;
			}
			// These characters would end the shortcode before time.
			const value = field.value.trim().replace( /"/g, '”' ).replace( /[[\]<>]/g, '' );
			if ( value !== field.dataset.default && '' !== value ) {
				code += ` ${ field.dataset.name }="${ value }"`;
			}
		} );
		code += ']';
		return undefined === item.dataset.content ? code : code + ( selected || item.dataset.content ) + `[/${ item.dataset.tag }]`;
	};

	const use = async ( item ) => {
		const code = build( item );
		if ( insert ) {
			box.close();
			window.send_to_editor( visual() && code.includes( '\n' ) ? code.split( '\n' ).map( ( line ) => `<p>${ line }</p>` ).join( '' ) : code );
			return;
		}
		let message = text.copied;
		try {
			await navigator.clipboard.writeText( code );
		} catch ( error ) {
			message = text.copy;
		}
		const shown = document.createElement( 'code' );
		shown.textContent = code;
		done.replaceChildren( message + ' ', shown );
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

	/* Terms: write part of the name, choose, and write the next one. */

	box.querySelectorAll( '.pknife-terms' ).forEach( ( field ) => {
		const value = field.querySelector( '[data-name]' );
		const input = field.querySelector( '[role="combobox"]' );
		const chosen = field.querySelector( '.pknife-terms-chosen' );
		const list = field.querySelector( '[role="listbox"]' );
		const taxonomy = field.closest( '.pknife-sc' ).querySelector( '[data-name="taxonomy"]' );
		let timer = 0;
		let asked = 0;

		const ids = () => value.value.split( ',' ).filter( Boolean );
		const close = () => {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
		};
		const mark = ( option ) => {
			list.querySelectorAll( '[aria-selected="true"]' ).forEach( ( other ) => other.setAttribute( 'aria-selected', 'false' ) );
			option.setAttribute( 'aria-selected', 'true' );
			option.scrollIntoView( { block: 'nearest' } );
			input.setAttribute( 'aria-activedescendant', option.id );
		};
		const add = ( option ) => {
			const { id, term: name } = option.dataset;
			const item = document.createElement( 'li' );
			const remove = document.createElement( 'button' );
			remove.type = 'button';
			remove.title = `${ text.remove }: ${ name }`;
			remove.setAttribute( 'aria-label', remove.title );
			remove.textContent = '×';
			remove.addEventListener( 'click', () => {
				value.value = ids().filter( ( other ) => other !== id ).join( ',' );
				item.remove();
				input.focus();
			} );
			item.append( name + ' ', remove );
			chosen.append( item );
			value.value = ids().concat( id ).join( ',' );
			input.value = '';
			close();
			input.focus();
		};
		const look = async () => {
			const turn = ++asked;
			const answer = await fetch( `${ text.terms }&tax=${ encodeURIComponent( taxonomy.value ) }&q=${ encodeURIComponent( input.value.trim() ) }` );
			const terms = answer.ok ? await answer.json() : [];
			// Only the last thing written counts.
			if ( turn !== asked || document.activeElement !== input ) {
				return;
			}
			const options = terms.filter( ( term ) => ! ids().includes( String( term.id ) ) ).map( ( term ) => {
				const option = document.createElement( 'li' );
				option.id = `${ list.id }-${ term.id }`;
				option.setAttribute( 'role', 'option' );
				option.setAttribute( 'aria-selected', 'false' );
				option.dataset.id = term.id;
				option.dataset.term = term.name;
				option.textContent = `${ term.name } (${ term.count })`;
				return option;
			} );
			if ( ! options.length ) {
				const none = document.createElement( 'li' );
				none.textContent = text.nothing;
				options.push( none );
			}
			list.replaceChildren( ...options );
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			if ( input.value.trim() && options[ 0 ].dataset.id ) {
				mark( options[ 0 ] );
			}
		};

		input.addEventListener( 'focus', look );
		input.addEventListener( 'input', () => {
			clearTimeout( timer );
			timer = setTimeout( look, 200 );
		} );
		input.addEventListener( 'blur', close );
		input.addEventListener( 'keydown', ( event ) => {
			const options = [ ...list.querySelectorAll( '[role="option"]' ) ];
			const current = options.findIndex( ( option ) => 'true' === option.getAttribute( 'aria-selected' ) );
			if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				if ( list.hidden ) {
					look();
				} else if ( options.length ) {
					mark( options[ ( current + ( 'ArrowDown' === event.key ? 1 : -1 ) + options.length ) % options.length ] || options[ 0 ] );
				}
			} else if ( 'Enter' === event.key ) {
				event.preventDefault();
				if ( ! list.hidden && options[ current ] ) {
					add( options[ current ] );
				}
			} else if ( 'Escape' === event.key && ! list.hidden ) {
				event.preventDefault();
				event.stopPropagation();
				close();
			} else if ( 'Backspace' === event.key && '' === input.value && chosen.lastElementChild ) {
				chosen.lastElementChild.querySelector( 'button' ).click();
			}
		} );
		// Before the field loses the focus, which closes the list.
		list.addEventListener( 'mousedown', ( event ) => {
			event.preventDefault();
			const option = event.target.closest( '[role="option"]' );
			if ( option ) {
				add( option );
			}
		} );
		taxonomy.addEventListener( 'change', () => {
			value.value = '';
			chosen.replaceChildren();
		} );
	} );

	document.addEventListener( 'click', ( event ) => {
		const target = event.target.closest( 'button' );
		if ( ! target ) {
			return;
		}
		if ( insert && target.matches( '.pknife-sc-open' ) ) {
			window.wpActiveEditor = target.dataset.editor;
			selected = selection();
			showAll();
			box.showModal();
			search.focus();
		} else if ( target.matches( '.pknife-sc-close' ) ) {
			box.close();
		} else if ( target.matches( '.pknife-sc-media' ) ) {
			pick( target );
		} else if ( target.matches( '.pknife-sc-tile' ) ) {
			const item = document.getElementById( target.dataset.item );
			last = target;
			if ( item.dataset.options ) {
				showOptions( item );
			} else {
				use( item );
			}
		} else if ( target.matches( '.pknife-sc-back' ) ) {
			showAll();
			last.focus();
		} else if ( target.matches( '.pknife-sc-use' ) ) {
			use( target.closest( '.pknife-sc' ) );
		}
	} );

	search.addEventListener( 'input', () => {
		const wanted = plain( search.value.trim() );
		let found = 0;
		all.querySelectorAll( '.pknife-sc-group' ).forEach( ( group ) => {
			let shown = 0;
			group.querySelectorAll( 'li' ).forEach( ( item ) => {
				const tile = item.firstElementChild;
				item.hidden = ! plain( tile.textContent + tile.title ).includes( wanted );
				shown += item.hidden ? 0 : 1;
			} );
			group.hidden = ! shown;
			found += shown;
		} );
		all.querySelector( '.pknife-sc-none' ).hidden = found > 0;
	} );
} )();
