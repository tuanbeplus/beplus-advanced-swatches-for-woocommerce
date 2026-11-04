/**
 * Frontend view script for the Product Swatches block.
 *
 * The core swatch/variation behaviour lives in assets/js/swatches.js; this
 * script simply ensures the shared handler has been initialised. `init()` is
 * idempotent and binds delegated handlers at document level, so no selector is
 * passed (block swatches are initialised along with every other instance).
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

( function () {
	'use strict';

	function initBlockSwatches() {
		if ( window.bpaswcSwatches && typeof window.bpaswcSwatches.init === 'function' ) {
			window.bpaswcSwatches.init();
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initBlockSwatches );
	} else {
		initBlockSwatches();
	}
} )();
