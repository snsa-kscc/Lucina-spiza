/**
 * Make Apple Pay / Google Pay behave like "Naruči s obvezom plaćanja" when the
 * digital-content consent box is not ticked: show the checkbox's validation error
 * and scroll to it, instead of opening the wallet sheet.
 *
 * The wallet buttons live in Stripe iframes, so their clicks never reach this
 * document. While consent is missing, a transparent layer from
 * digital-consent.css covers them; a click on it lands on the buttons' wrapper.
 * Only a class on <body> is toggled, nothing is inserted into the React tree.
 */
( function () {
	var SELECTOR = 'input[id$="-digital_content_consent"]';
	var BUTTONS = '.wc-block-components-express-payment__event-buttons';
	var CLASS = 'lucina-consent-missing';

	function box() {
		return document.querySelector( SELECTOR );
	}

	function sync() {
		var el = box();
		document.body.classList.toggle( CLASS, !! el && ! el.checked );
	}

	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches && event.target.matches( SELECTOR ) ) {
			sync();
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var el = box();
		if ( ! el || el.checked || ! event.target.closest || ! event.target.closest( BUTTONS ) ) {
			return;
		}

		event.preventDefault();

		// Same error the order button reveals: WooCommerce keeps it registered but hidden.
		if ( window.wp && wp.data ) {
			wp.data.dispatch( 'wc/store/validation' ).showValidationError( el.id );
		}

		el.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		el.focus( { preventScroll: true } );
	}, true );

	// The checkbox is rendered (and re-rendered) by the block checkout after load.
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
