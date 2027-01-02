/* Cookie notice. Pages arrive with the services of other companies blocked: this starts them only for those who accepted. */
( () => {
	const notice = document.getElementById( 'pknife-consent' );
	if ( ! notice ) {
		return;
	}
	const { version, months, path } = notice.dataset;
	const [ , saved, savedVersion ] = document.cookie.match( /(?:^|; )pknife_consent=(yes|no)-(\w+)/ ) || [];
	const choice = savedVersion === version ? saved : undefined;

	const save = ( value ) => {
		document.cookie = `pknife_consent=${ value }-${ version }; max-age=${ months * 2629800 }; path=${ path }; samesite=lax${ location.protocol === 'https:' ? '; secure' : '' }`;
	};

	// In the order of the page, as the browser would have done.
	const start = async () => {
		document.querySelectorAll( '[data-pknife-frame]' ).forEach( ( box ) => {
			box.replaceWith( document.createRange().createContextualFragment( box.dataset.pknifeFrame ) );
		} );
		for ( const waiting of document.querySelectorAll( 'script[data-pknife-script]' ) ) {
			const script = document.createElement( 'script' );
			for ( const { name, value } of waiting.attributes ) {
				if ( name !== 'type' && name !== 'data-pknife-script' ) {
					script.setAttribute( name, value );
				}
			}
			if ( waiting.dataset.pknifeScript ) {
				script.type = waiting.dataset.pknifeScript;
			}
			script.text = waiting.text;
			script.async = waiting.hasAttribute( 'async' );
			const loaded = script.src && ! script.async ? new Promise( ( done ) => {
				script.onload = done;
				script.onerror = done;
			} ) : null;
			waiting.replaceWith( script );
			await loaded;
		}
	};

	// Cookies of the best-known analytics and ads, which the page can delete.
	const forget = () => {
		const parts = location.hostname.split( '.' );
		const domains = parts.map( ( part, index ) => `; domain=${ parts.slice( index ).join( '.' ) }` ).concat( '' );
		document.cookie.split( '; ' ).map( ( item ) => item.split( '=' )[ 0 ] ).filter( ( name ) => /^(_ga|_gid|_gat|_gcl|__gads|__gpi|_fbp|_fbc|_clck|_clsk|_hj|_tt|_pin|_uet|_pk_)/.test( name ) ).forEach( ( name ) => {
			domains.forEach( ( domain ) => {
				document.cookie = `${ name }=; max-age=0; path=/${ domain }`;
			} );
		} );
	};

	document.querySelectorAll( 'button[data-pknife-consent]' ).forEach( ( button ) => {
		button.hidden = false;
	} );

	let active = choice === 'yes';
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button[data-pknife-consent]' );
		if ( ! button ) {
			return;
		}
		const value = button.dataset.pknifeConsent;
		if ( value === 'open' ) {
			notice.hidden = false;
			notice.focus();
			return;
		}
		save( value );
		notice.hidden = true;
		if ( value === 'yes' && ! active ) {
			active = true;
			start();
		} else if ( value === 'no' && active ) {
			// What is already running can only be stopped by loading the page again.
			forget();
			location.reload();
		}
	} );

	if ( active ) {
		start();
	} else if ( ! choice ) {
		if ( navigator.globalPrivacyControl ) {
			save( 'no' );
		} else {
			notice.hidden = false;
		}
	}
} )();
