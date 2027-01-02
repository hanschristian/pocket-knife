/* Before and after: moves the line between two images. Without this, both are seen side by side. */
document.querySelectorAll( '.pknife-slider-compare' ).forEach( ( box ) => {
	const range = box.querySelector( 'input[type="range"]' );
	const move = () => box.style.setProperty( '--pknife-line', `${ range.value }%` );
	range.hidden = false;
	box.classList.add( 'pknife-slider-compare-on' );
	range.addEventListener( 'input', move );
	move();
} );
