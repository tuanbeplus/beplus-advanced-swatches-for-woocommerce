/**
 * Beplus Advanced Swatches for WooCommerce — frontend behaviour.
 *
 * Bundled by Webpack to assets/js/swatches.js. Exposes a small public API on
 * `window.bpaswcSwatches` so themes/blocks can (re)initialise swatches on
 * dynamically injected markup.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

/* global bpaswcData */
const $ = require( 'jquery' );

( function ( $bpaswc ) {
	'use strict';

	const data = window.bpaswcData || {};

	/**
	 * Ensure a swatch has its MD3 state-layer overlay element.
	 *
	 * Server-rendered swatches already include the layer; this covers markup
	 * injected dynamically (AJAX variation forms, blocks) before a press.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 */
	function ensureStateLayer( $swatch ) {
		if ( ! $swatch.children( '.bpaswc-swatch-item__state' ).length ) {
			$swatch.prepend( '<span class="bpaswc-swatch-item__state" aria-hidden="true"></span>' );
		}
	}

	/**
	 * Resolve the native WooCommerce <select> DOM node for an attribute.
	 *
	 * @param {jQuery} $group    Swatch group element.
	 * @param {string} attribute Attribute name (e.g. attribute_pa_color).
	 * @return {jQuery} Matching select (may be empty).
	 */
	function findNativeSelect( $group, attribute ) {
		const name = attribute.indexOf( 'attribute_' ) === 0 ? attribute : 'attribute_' + attribute;
		const $form = $group.closest( '.variations_form' );

		// 1. Exact name match (WooCommerce's canonical form: attribute_pa_color).
		let $select = $form.find( 'select[name="' + name + '"]' );

		// 2. Fallback: WooCommerce exposes the attribute via a data attribute too.
		if ( ! $select.length ) {
			$select = $form.find( 'select[data-attribute_name="' + name + '"]' );
		}

		// 3. Case-insensitive name match. The swatch's data-attribute may be a
		//    raw attribute label (e.g. "Edition") while WooCommerce's field is
		//    "attribute_edition"; matching on lower-cased names keeps the sync
		//    working even when the server did not normalise the value.
		if ( ! $select.length ) {
			const wanted = name.toLowerCase();
			$form.find( 'select' ).each( function () {
				const candidate = (
					$( this ).attr( 'name' ) ||
					$( this ).attr( 'data-attribute_name' ) ||
					''
				).toLowerCase();

				if ( candidate === wanted ) {
					$select = $( this );
					return false;
				}
			} );
		}

		return $select;
	}

	/**
	 * Hide the native WooCommerce elements (select dropdown, row label, and reset CTA).
	 *
	 * Swatches provide their own integrated label in the group header and
	 * clear link, making the WooCommerce table <th class="label"> and
	 * .reset_variations link redundant on the single product page.
	 *
	 * @param {jQuery} $group Swatch group element.
	 */
	function hideNativeElements( $group ) {
		const attribute = $group.data( 'attribute' );
		if ( ! attribute ) {
			return;
		}

		// 1. Hide the native <select>.
		findNativeSelect( $group, String( attribute ) )
			.addClass( 'bpaswc-select--hidden' )
			.attr( 'style', 'display:none !important;' );

		// 2. Hide WooCommerce's row label (<th class="label">).
		const $row = $group.closest( 'tr' );
		if ( $row.length ) {
			$row.find( 'th.label' )
				.addClass( 'bpaswc-label--hidden' )
				.attr( 'style', 'display:none !important;' );
		}

		// 3. Hide WooCommerce's default reset variations clear CTA.
		const $form = $group.closest( '.variations_form' );
		if ( $form.length ) {
			$form.find( '.reset_variations' )
				.addClass( 'bpaswc-reset--hidden' )
				.attr( 'style', 'display:none !important; visibility:hidden !important;' );
		}
	}

	/**
	 * Emit a Material Design 3 ink ripple inside a swatch's state layer.
	 *
	 * The ripple span is injected under `.bpaswc-swatch-item__state`, sized and
	 * positioned from the pointer coordinates, then removed once the CSS
	 * animation finishes.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 * @param {Event}  e        Originating pointer/keyboard event.
	 */
	function ripple( $swatch, e ) {
		const $state = $swatch.children( '.bpaswc-swatch-item__state' );
		if ( ! $state.length ) {
			return;
		}

		// Respect users who prefer reduced motion.
		if ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}

		const rect = $swatch[0].getBoundingClientRect();
		const size = Math.max( rect.width, rect.height );
		let x = rect.width / 2;
		let y = rect.height / 2;

		if ( e && typeof e.clientX === 'number' && rect.width ) {
			x = e.clientX - rect.left;
			y = e.clientY - rect.top;
		}

		const $span = $( '<span class="bpaswc-ripple" aria-hidden="true"></span>' );
		$span.css( {
			width: size + 'px',
			height: size + 'px',
			left: x - size / 2 + 'px',
			top: y - size / 2 + 'px',
		} );

		$state.append( $span );
		window.setTimeout( function () {
			$span.remove();
		}, 400 );
	}

	/**
	 * Mark a swatch as selected within its group.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 */
	function selectSwatch( $swatch ) {
		const $group = $swatch.closest( '.bpaswc-swatch-group' );

		$group
			.find( '.bpaswc-swatch-item' )
			.removeClass( 'bpaswc-swatch-item--selected' )
			.attr( 'aria-pressed', 'false' );

		$swatch
			.addClass( 'bpaswc-swatch-item--selected' )
			.attr( 'aria-pressed', 'true' );
	}

	/**
	 * Push a value into WooCommerce's native select and notify it.
	 *
	 * @param {jQuery} $group    Swatch group.
	 * @param {string} attribute Attribute form name.
	 * @param {string} value     Chosen term slug.
	 */
	function syncNativeSelect( $group, attribute, value ) {
		const $select = findNativeSelect( $group, attribute );
		if ( $select.length ) {
			$select.val( value ).trigger( 'change' );
		}

		$( document ).trigger( 'bpaswc:swatch_selected', [ attribute, value, $group ] );
	}

	const SingleSwatches = {
		init: function () {
				$( document ).on(
					'click.bpaswc',
					'.bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)',
					this.onClick.bind( this )
				);
	
				$( document ).on(
					'keydown.bpaswc',
					'.bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)',
					this.onKeydown.bind( this )
				);
	
				$( document ).on( 'click.bpaswc', '.bpaswc-swatch-clear', this.onClear.bind( this ) );
	
				// Hide native WooCommerce controls for every rendered swatch group.
				this.hideNativeElements();
	
				// Re-hide after WooCommerce updates variation values, checks, or shows variations.
				$( document ).on(
					'woocommerce_update_variation_values.bpaswc check_variations.bpaswc show_variation.bpaswc',
					'.variations_form',
					function () {
						const $form = $( this );
						$form.find( '.bpaswc-swatch-group' ).each( function () {
							hideNativeElements( $( this ) );
						} );
						$form.find( '.reset_variations' )
							.addClass( 'bpaswc-reset--hidden' )
							.attr( 'style', 'display:none !important; visibility:hidden !important;' );
					}
				);
	
				// Keep swatch state in sync when WooCommerce resets the form.
				$( document ).on( 'reset_data', '.variations_form', function () {
					$( this )
						.find( '.bpaswc-swatch-item' )
						.removeClass( 'bpaswc-swatch-item--selected' )
						.attr( 'aria-pressed', 'false' );
				} );
	
				if ( data.autoSelectFirst ) {
					this.autoSelectFirst();
				}
			},
	
			hideNativeElements: function () {
				$( '.bpaswc-swatch-group' ).each( function () {
					hideNativeElements( $( this ) );
				} );
				$( '.variations_form .reset_variations' )
					.addClass( 'bpaswc-reset--hidden' )
					.attr( 'style', 'display:none !important; visibility:hidden !important;' );
			},

		onKeydown: function ( e ) {
			if ( e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32 ) {
				e.preventDefault();
				$( e.currentTarget ).trigger( 'click' );
			}
		},

		onClick: function ( e ) {
			e.preventDefault();

			const $swatch = $( e.currentTarget );
			const $group = $swatch.closest( '.bpaswc-swatch-group' );
			const attribute = $group.data( 'attribute' );
			const value = $swatch.data( 'value' );

			// Material Design 3 press feedback.
			ensureStateLayer( $swatch );
			ripple( $swatch, e );

			selectSwatch( $swatch );
			syncNativeSelect( $group, String( attribute ), String( value ) );
		},

		onClear: function ( e ) {
			e.preventDefault();

			const $group = $( e.currentTarget ).closest( '.bpaswc-swatch-group' );
			const attribute = $group.data( 'attribute' );

			$group
				.find( '.bpaswc-swatch-item' )
				.removeClass( 'bpaswc-swatch-item--selected' )
				.attr( 'aria-pressed', 'false' );

			syncNativeSelect( $group, String( attribute ), '' );
		},

		autoSelectFirst: function () {
			$( '.bpaswc-swatch-group' ).each( function () {
				const $group = $( this );
				const $first = $group
					.find( '.bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)' )
					.first();

				if ( $first.length ) {
					selectSwatch( $first );
					syncNativeSelect( $group, String( $group.data( 'attribute' ) ), String( $first.data( 'value' ) ) );
				}
			} );
		},
	};

	const LoopSwatches = {
		init: function () {
			if ( ! data.loopEnabled ) {
				return;
			}

			$( document ).on( 'mouseenter.bpaswc focusin.bpaswc', '.bpaswc-loop-swatches .bpaswc-swatch-item', this.onHover.bind( this ) );
			$( document ).on( 'mouseleave.bpaswc focusout.bpaswc', '.bpaswc-loop-swatches .bpaswc-swatch-item', this.onLeave.bind( this ) );
		},

		onHover: function ( e ) {
			if ( ! data.loopImageSwap ) {
				return;
			}

			const $swatch = $( e.currentTarget );
			const image = $swatch.data( 'image' );
			if ( ! image ) {
				return;
			}

			const $item = $swatch.closest( '.bpaswc-loop-swatches' ).closest( 'li.product, .product' );
			const $img = $item.find( '.woocommerce-loop-product__link img, img.attachment-woocommerce_thumbnail' ).first();

			if ( $img.length ) {
				if ( ! $img.data( 'bpaswcOriginal' ) ) {
					$img.data( 'bpaswcOriginal', $img.attr( 'src' ) );
				}
				$img.attr( 'src', image );
			}
		},

		onLeave: function ( e ) {
			if ( ! data.loopImageSwap ) {
				return;
			}

			const $swatch = $( e.currentTarget );
			const $item = $swatch.closest( '.bpaswc-loop-swatches' ).closest( 'li.product, .product' );
			const $img = $item.find( '.woocommerce-loop-product__link img, img.attachment-woocommerce_thumbnail' ).first();

			if ( $img.length && $img.data( 'bpaswcOriginal' ) ) {
				$img.attr( 'src', $img.data( 'bpaswcOriginal' ) );
			}
		},
	};

	/**
	 * Public API.
	 */
	const api = {
		init: function () {
			SingleSwatches.init();
			LoopSwatches.init();
		},
	};

	window.bpaswcSwatches = api;

	$( function () {
		api.init();
	} );
} )( $ );
