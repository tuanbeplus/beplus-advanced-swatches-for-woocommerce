/**
 * Beplus Advanced Swatches for WooCommerce — frontend behaviour.
 *
 * Bundled by Webpack to assets/js/swatches.js. Exposes a small public API on
 * `window.bpaswcSwatches` so themes/blocks can (re)initialise swatches on
 * dynamically injected markup.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

const $ = require( 'jquery' );

( function () {
	'use strict';

	const data = window.bpaswcData || {};

	/**
	 * Whether an element belongs to a display-only swatch instance.
	 *
	 * The Product Swatches block and the [beplus_product_swatches] shortcode
	 * render a static preview with no WooCommerce variations form, so their
	 * swatches must not behave like selectable controls.
	 *
	 * @param {jQuery} $el Element to test.
	 * @return {boolean}
	 */
	function isDisplayOnly( $el ) {
		return $el.closest( '[data-bpaswc-display-only]' ).length > 0;
	}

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
		//    Exclude the plugin's own enhanced <select> so it is never mistaken
		//    for the native control.
		let $select = $form.find( 'select[name="' + name + '"]:not(.bpaswc-select)' );

		// 2. Fallback: WooCommerce exposes the attribute via a data attribute too.
		if ( ! $select.length ) {
			$select = $form.find( 'select[data-attribute_name="' + name + '"]:not(.bpaswc-select)' );
		}

		// 3. Case-insensitive name match. The swatch's data-attribute may be a
		//    raw attribute label (e.g. "Edition") while WooCommerce's field is
		//    "attribute_edition"; matching on lower-cased names keeps the sync
		//    working even when the server did not normalise the value.
		if ( ! $select.length ) {
			const wanted = name.toLowerCase();
			$form.find( 'select:not(.bpaswc-select)' ).each( function () {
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

		// 3. Only hide the global reset CTA when every attribute is a swatch.
		const $form = $group.closest( '.variations_form' );
		updateResetVisibility( $form );
	}

	/**
	 * Show WooCommerce's reset link only when a native dropdown remains visible.
	 *
	 * @param {jQuery} $form Variations form.
	 */
	function updateResetVisibility( $form ) {
		if ( ! $form || ! $form.length ) {
			return;
		}

		let hasVisibleNative = false;
		$form.find( 'select[name^="attribute_"]:not(.bpaswc-select)' ).each( function () {
			const $select = $( this );
			if ( ! $select.hasClass( 'bpaswc-select--hidden' ) && $select.css( 'display' ) !== 'none' ) {
				hasVisibleNative = true;
				return false;
			}
		} );

		const $reset = $form.find( '.reset_variations' );
		if ( hasVisibleNative || ! data.showClear ) {
			// Keep WooCommerce's reset CTA when a native dropdown remains, or
			// when the plugin's per-attribute clear links are disabled (otherwise
			// shoppers would have no way to clear the whole form).
			$reset.removeClass( 'bpaswc-reset--hidden' ).css( { display: '', visibility: '' } );
		} else {
			$reset.addClass( 'bpaswc-reset--hidden' ).css( { display: 'none', visibility: 'hidden' } );
		}
	}

	/**
	 * Mirror WooCommerce's per-option disabled state onto swatch items.
	 *
	 * WooCommerce disables <option> elements as the shopper changes other
	 * attributes; without this the swatches would stay clickable and could
	 * select an unavailable combination.
	 *
	 * @param {jQuery} $groups Swatch group(s) to refresh.
	 */
	function syncAvailability( $groups ) {
		$groups.each( function () {
			const $group = $( this );
			const attribute = $group.data( 'attribute' );
			if ( ! attribute ) {
				return;
			}

			const $select = findNativeSelect( $group, String( attribute ) );
			if ( ! $select.length ) {
				return;
			}

			const availability = {};
			$select.find( 'option' ).each( function () {
				const value = String( $( this ).val() );
				if ( '' !== value ) {
					availability[ value ] = ! $( this ).prop( 'disabled' );
				}
			} );

			// Mirror availability onto an enhanced <select> (select swatch type).
			$group.find( '.bpaswc-select option' ).each( function () {
				const value = String( $( this ).val() );
				if ( '' === value || ! Object.prototype.hasOwnProperty.call( availability, value ) ) {
					return;
				}
				$( this ).prop( 'disabled', ! availability[ value ] );
			} );

			$group.find( '.bpaswc-swatch-item' ).each( function () {
				const $swatch = $( this );
				const value = String( $swatch.data( 'value' ) );
				if ( ! Object.prototype.hasOwnProperty.call( availability, value ) ) {
					return;
				}

				const available = availability[ value ];
				$swatch
					.toggleClass( 'bpaswc-swatch-item--disabled', ! available )
					.toggleClass( 'bpaswc-swatch-item--out-of-stock', ! available )
					.attr( 'aria-disabled', available ? null : 'true' )
					.attr( 'tabindex', available ? '0' : '-1' );

				if ( ! available ) {
					$swatch
						.removeClass( 'bpaswc-swatch-item--selected' )
						.attr( 'aria-pressed', 'false' );
				}
			} );
		} );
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
	 * Reconcile swatch highlights with WooCommerce's native selects.
	 *
	 * WooCommerce emits `reset_data` on every *partial* attribute change
	 * (see its `onFindVariation`), not only on a genuine reset. Blindly
	 * clearing every swatch therefore wiped earlier auto-selections and left
	 * only the last group highlighted. Deriving the state from the native
	 * selects keeps them in sync, while a real reset (all values "") still
	 * clears everything.
	 *
	 * @param {jQuery} $groups Swatch group(s) to reconcile.
	 */
	function syncSelection( $groups ) {
		$groups.each( function () {
			const $group = $( this );
			const attribute = $group.data( 'attribute' );
			if ( ! attribute ) {
				return;
			}

			const $select = findNativeSelect( $group, String( attribute ) );
			const value = $select.length ? String( $select.val() || '' ) : '';

			// Keep any enhanced <select> (the "select" swatch type rendered in
			// block/shortcode contexts) aligned with the native selection.
			$group.find( '.bpaswc-select' ).each( function () {
				if ( String( $( this ).val() || '' ) !== value ) {
					$( this ).val( value );
				}
			} );

			$group.find( '.bpaswc-swatch-item' ).each( function () {
				const $swatch = $( this );
				const isSelected =
					'' !== value &&
					! $swatch.hasClass( 'bpaswc-swatch-item--disabled' ) &&
					String( $swatch.data( 'value' ) ) === value;

				$swatch
					.toggleClass( 'bpaswc-swatch-item--selected', isSelected )
					.attr( 'aria-pressed', isSelected ? 'true' : 'false' );
			} );
		} );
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

			// Enhanced <select> ("select" swatch type) — drive WooCommerce's
			// native dropdown so choosing an option still updates the form.
			$( document ).on( 'change.bpaswc', '.bpaswc-select', this.onSelectChange.bind( this ) );

			// Display-only instances (block/shortcode preview) are informative
			// only — strip interactive semantics so a click never pretends to
			// select a variation.
			$( '[data-bpaswc-display-only] .bpaswc-swatch-item' ).each( function () {
				$( this )
					.removeAttr( 'role' )
					.removeAttr( 'aria-pressed' )
					.attr( 'tabindex', '-1' );
			} );

			// Hide native WooCommerce controls for every rendered swatch group.
			this.hideNativeElements();

			// Re-hide after WooCommerce updates variation values, checks, or shows variations.
			$( document ).on(
				'woocommerce_update_variation_values.bpaswc check_variations.bpaswc show_variation.bpaswc',
				'.variations_form',
				function () {
					const $form = $( this );
					const $groups = $form.find( '.bpaswc-swatch-group' );

					$groups.each( function () {
						hideNativeElements( $( this ) );
					} );

					syncAvailability( $groups );

					// Reflect WooCommerce's (possibly default-preselected)
					// values — including onto any enhanced .bpaswc-select.
					syncSelection( $groups );
					updateResetVisibility( $form );
				}
			);

			// Keep swatch state in sync when WooCommerce resets the form.
			// WooCommerce also fires this for partial selections, so reconcile
			// against the native selects rather than wiping every swatch.
			$( document ).on( 'reset_data', '.variations_form', function () {
				const $form = $( this );
				const $groups = $form.find( '.bpaswc-swatch-group' );

				syncAvailability( $groups );
				syncSelection( $groups );
				updateResetVisibility( $form );
			} );

			syncAvailability( $( '.bpaswc-swatch-group' ) );

			if ( data.autoSelectFirst ) {
				this.autoSelectFirst();
			}
		},

		hideNativeElements: function () {
			$( '.bpaswc-swatch-group' ).each( function () {
				hideNativeElements( $( this ) );
			} );
			$( '.variations_form' ).each( function () {
				updateResetVisibility( $( this ) );
			} );
		},

		onKeydown: function ( e ) {
			if ( isDisplayOnly( $( e.currentTarget ) ) ) {
				return;
			}
			if ( e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32 ) {
				e.preventDefault();
				$( e.currentTarget ).trigger( 'click' );
			}
		},

		onClick: function ( e ) {
			e.preventDefault();

			const $swatch = $( e.currentTarget );

			// Static previews must not select a variation.
			if ( isDisplayOnly( $swatch ) ) {
				return;
			}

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

		onSelectChange: function ( e ) {
			const $select = $( e.currentTarget );

			// A display-only preview holds no state.
			if ( isDisplayOnly( $select ) ) {
				return;
			}

			const $group = $select.closest( '.bpaswc-swatch-group' );
			const attribute = $group.data( 'attribute' ) || $select.data( 'attribute' );

			if ( ! attribute ) {
				return;
			}

			// No native select exists in a pure block context; syncNativeSelect
			// then only emits the selection event, keeping the change harmless.
			syncNativeSelect( $group, String( attribute ), String( $select.val() || '' ) );
		},

		autoSelectFirst: function () {
			$( '.bpaswc-swatch-group' ).each( function () {
				const $group = $( this );

				// Display-only previews never show a preselected state.
				if ( isDisplayOnly( $group ) ) {
					return;
				}

				// Re-read WooCommerce's option states after the previous group's
				// selection; otherwise a now-unavailable first option could be
				// chosen, producing an invalid variation combination.
				syncAvailability( $group );

				const $first = $group
					.find( '.bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)' )
					.first();

				if ( $first.length ) {
					selectSwatch( $first );
					syncNativeSelect( $group, String( $group.data( 'attribute' ) ), String( $first.data( 'value' ) ) );
				}
			} );

			// WooCommerce fires `reset_data` for each intermediate partial
			// selection. Re-apply highlights from the native selects so every
			// group (not just the last) shows its selected item.
			syncSelection( $( '.bpaswc-swatch-group' ) );
		},
	};

	const LoopSwatches = {
		init: function () {
			if ( ! data.loopEnabled ) {
				return;
			}

			$( document ).on( 'click.bpaswc', '.bpaswc-loop-swatches .bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)', this.onClick.bind( this ) );
			$( document ).on( 'keydown.bpaswc', '.bpaswc-loop-swatches .bpaswc-swatch-item:not(.bpaswc-swatch-item--disabled)', this.onKeydown.bind( this ) );
		},

		onClick: function ( e ) {
			e.preventDefault();

			const $swatch = $( e.currentTarget );

			ensureStateLayer( $swatch );
			ripple( $swatch, e );
			selectSwatch( $swatch );

			// Loop swatches select a variation preview in place. They must not
			// navigate to the single-product page: shoppers can still use the
			// product card/link normally after choosing their preferred preview.
			// Image swapping is opt-in via the "Swap Image on Click" setting.
			if ( data.loopImageSwap ) {
				const image = $swatch.data( 'image' );
				if ( image ) {
					this.swapImage( $swatch, String( image ) );
				}
			}
		},

		onKeydown: function ( e ) {
			if ( e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32 ) {
				e.preventDefault();
				$( e.currentTarget ).trigger( 'click' );
			}
		},

		swapImage: function ( $swatch, image ) {
			const $item = $swatch.closest( '.bpaswc-loop-swatches' ).closest( 'li.product, .product' );
			const $img = $item.find( '.woocommerce-loop-product__link img, img.attachment-woocommerce_thumbnail' ).first();

			if ( ! $img.length ) {
				return;
			}

			// The variation payload provides one thumbnail URL. Remove responsive
			// candidates so the browser does not replace that chosen image with the
			// original product image from its existing srcset.
			$img.attr( 'src', image ).removeAttr( 'srcset sizes' );
		},
	};

	/**
	 * Public API.
	 */
	let initialized = false;
	const api = {
		init: function () {
			// Idempotent: delegated handlers are bound to document, so a second
			// call (e.g. from the block view script) must not add duplicates.
			if ( initialized ) {
				return;
			}

			initialized = true;
			SingleSwatches.init();
			LoopSwatches.init();
		},
	};

	window.bpaswcSwatches = api;

	$( function () {
		api.init();
	} );
} )();
