/* Votes without loading the page again. Without this, the same form is sent and the page comes back with the vote counted. */
document.addEventListener( 'submit', async ( event ) => {
	const form = event.target.closest( '.pknife-vote' );
	const button = event.submitter;
	if ( ! form || ! button ) {
		return;
	}
	event.preventDefault();
	if ( form.ariaBusy === 'true' ) {
		return;
	}
	form.ariaBusy = 'true';
	const data = new FormData( form );
	data.set( button.name, button.value );
	data.set( 'pknife_live', '1' );
	try {
		const answer = await fetch( form.action, { method: 'POST', body: data, credentials: 'same-origin' } );
		const { html } = await answer.json();
		const fresh = document.createRange().createContextualFragment( html ).firstElementChild;
		form.replaceWith( fresh );
		fresh.querySelector( `button[value="${ button.value }"]` ).focus( { preventScroll: true } );
	} catch ( error ) {
		// Sent the usual way, loading the page.
		const way = document.createElement( 'input' );
		way.type = 'hidden';
		way.name = button.name;
		way.value = button.value;
		form.append( way );
		form.submit();
	}
} );
