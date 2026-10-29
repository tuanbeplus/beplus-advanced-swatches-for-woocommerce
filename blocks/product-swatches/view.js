/**
 * Frontend view script for the Product Swatches block.
 *
 * The core swatch/variation behaviour lives in assets/js/swatches.js; this
 * script simply ensures block instances are initialised once the shared
 * handler is available.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

( function () {
	'use strict';

	function initBlockSwatches() {
		if ( window.bpaswcSwatches && typeof window.bpaswcSwatches.init === 'function' ) {
			window.bpaswcSwatches.init( '.bpaswc-block-product-swatches' );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initBlockSwatches );
	} else {
		initBlockSwatches();
	}
} )();
