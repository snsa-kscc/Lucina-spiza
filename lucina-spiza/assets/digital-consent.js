/**
 * Keep Apple Pay / Google Pay disabled until the digital-content consent box is ticked.
 *
 * Only a class on <body> is toggled; the express buttons and the note are styled
 * from CSS, so nothing is inserted into the React-rendered checkout.
 */
( function () {
	var SELECTOR = 'input[id$="-digital_content_consent"]';
	var CLASS = 'lucina-consent-missing';

	function sync() {
		var box = document.querySelector( SELECTOR );
		document.body.classList.toggle( CLASS, !! box && ! box.checked );
	}

	// The checkbox is rendered (and re-rendered) by the block checkout after load.
	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches && event.target.matches( SELECTOR ) ) {
			sync();
		}
	} );

	var scheduled = false;
	new MutationObserver( function () {
		if ( ! scheduled ) {
			scheduled = true;
			requestAnimationFrame( function () {
				scheduled = false;
				sync();
			} );
		}
	} ).observe( document.body, { childList: true, subtree: true } );

	sync();
} )();
