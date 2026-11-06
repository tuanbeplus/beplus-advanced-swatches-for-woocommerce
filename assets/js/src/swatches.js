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
	 * Read WooCommerce's variation payload from the form.
	 *
	 * WooCommerce publishes every variation (its attribute values, stock flag
	 * and purchasability) as JSON on the form's `data-product_variations`
	 * attribute, so cross-attribute availability can be resolved locally
	 * without an extra request.
	 *
	 * @param {jQuery} $form Variations form.
	 * @return {Array<Object>|null} Variations, or null when not available.
	 */
	function getVariationData( $form ) {
		if ( ! $form || ! $form.length ) {
			return null;
		}

		// jQuery auto-parses the JSON data attribute and caches it per element.
		let variations = $form.data( 'product_variations' );

		if ( ! Array.isArray( variations ) ) {
			const raw = $form.attr( 'data-product_variations' );

			if ( ! raw ) {
				return null;
			}

			try {
				const parsed = JSON.parse( raw );
				variations = Array.isArray( parsed ) ? parsed : null;
			} catch ( e ) {
				return null;
			}
		}

		return variations && variations.length ? variations : null;
	}

	/**
	 * Collect the currently chosen value for every attribute of the form.
	 *
	 * @param {jQuery} $form Variations form.
	 * @return {Object<string, string>} Attribute field name => value.
	 */
	function getChosenAttributes( $form ) {
		const chosen = {};

		$form.find( 'select[name^="attribute_"]:not(.bpaswc-select)' ).each( function () {
			const $select = $( this );
			const name = $select.data( 'attribute_name' ) || $select.attr( 'name' ) || '';

			if ( name ) {
				chosen[ String( name ) ] = String( $select.val() || '' );
			}
		} );

		return chosen;
	}

	/**
	 * Resolve which options of one attribute are still buyable.
	 *
	 * Matching follows WooCommerce's own rules: attributes other than the one
	 * being evaluated constrain the match, an unselected attribute is ignored,
	 * and an empty variation value means "any". On top of that the variation
	 * must be in stock, purchasable and active, so a combination that exists
	 * but cannot be bought is reported as unavailable too.
	 *
	 * @param {Array<Object>} variations Variation payload.
	 * @param {string}        attribute  Attribute field name (attribute_pa_size).
	 * @param {Object}        chosen     Current value per attribute field.
	 * @return {{any: boolean, values: Object<string, boolean>}} Availability.
	 */
	function resolveOptionAvailability( variations, attribute, chosen ) {
		const result = { any: false, values: {} };

		variations.forEach( function ( variation ) {
			const attributes = variation && variation.attributes ? variation.attributes : {};
			let matches = true;

			Object.keys( attributes ).forEach( function ( name ) {
				if ( name === attribute ) {
					return;
				}

				const wanted = chosen[ name ] || '';
				const value = String( attributes[ name ] || '' );

				// Unselected attribute or an "any value" variation: no constraint.
				if ( '' === wanted || '' === value ) {
					return;
				}

				if ( value !== wanted ) {
					matches = false;
				}
			} );

			if ( ! matches ) {
				return;
			}

			const available =
				variation.is_in_stock !== false &&
				variation.is_purchasable !== false &&
				variation.variation_is_active !== false;

			const value = String( attributes[ attribute ] || '' );

			// "Any value" variations cover every option of this attribute.
			if ( '' === value ) {
				result.any = result.any || available;
				return;
			}

			result.values[ value ] = result.values[ value ] === true || available;
		} );

		return result;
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
	 * Remember the server-rendered availability of each swatch.
	 *
	 * The server marks swatches whose every variation is out of stock with
	 * `--disabled` / `--out-of-stock`. WooCommerce's dropdown does *not*
	 * disable those options, so mirroring the select state alone would clear
	 * the classes again on page load. Snapshot the server state once and treat
	 * it as a floor that the dropdown can only add to.
	 *
	 * @param {jQuery} $swatches Swatch item(s) to snapshot.
	 */
	function captureAvailabilitySnapshot( $swatches ) {
		$swatches.each( function () {
			const $swatch = $( this );

			if ( typeof $swatch.attr( 'data-bpaswc-static-disabled' ) === 'undefined' ) {
				$swatch.attr(
					'data-bpaswc-static-disabled',
					$swatch.hasClass( 'bpaswc-swatch-item--disabled' ) ? '1' : '0'
				);
			}

			if ( typeof $swatch.attr( 'data-bpaswc-static-oos' ) === 'undefined' ) {
				$swatch.attr(
					'data-bpaswc-static-oos',
					$swatch.hasClass( 'bpaswc-swatch-item--out-of-stock' ) ? '1' : '0'
				);
			}
		} );
	}

	/**
	 * Monotonic counter for tooltip ids created at runtime.
	 *
	 * @type {number}
	 */
	let dynamicTooltipSequence = 0;

	/**
	 * Return the tooltip element of a swatch, if any.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 * @return {jQuery} Tooltip element(s).
	 */
	function findTooltip( $swatch ) {
		return $swatch.children( '.bpaswc-tooltip' );
	}

	/**
	 * Read the swatch's tooltip text without the server availability suffix.
	 *
	 * The suffix is stripped once and cached on the element, so a reason applied
	 * by the client can be removed again without accumulating suffixes.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 * @return {string} Base tooltip text (empty when the swatch has none).
	 */
	function tooltipBaseText( $swatch ) {
		if ( typeof $swatch.attr( 'data-bpaswc-tooltip-base' ) === 'undefined' ) {
			const $tip = findTooltip( $swatch );
			let text = $tip.length ? $tip.text() : '';
			const stock = String(
				( data.i18n && data.i18n.outOfStock ) || ''
			);

			if ( '' !== stock ) {
				const suffix = ' \u2013 ' + stock;
				if ( text.slice( -suffix.length ) === suffix ) {
					text = text.slice( 0, -suffix.length );
				}
			}

			if ( '' === text ) {
				return '';
			}

			$swatch.attr( 'data-bpaswc-tooltip-base', text );
		}

		return String( $swatch.attr( 'data-bpaswc-tooltip-base' ) );
	}

	/**
	 * Read the swatch's accessible name without any client-added reason.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 * @return {string} Original `aria-label`, or an empty string.
	 */
	function swatchBaseLabel( $swatch ) {
		if ( typeof $swatch.attr( 'data-bpaswc-label-base' ) === 'undefined' ) {
			const label = String( $swatch.attr( 'aria-label' ) || '' );

			if ( '' === label ) {
				return '';
			}

			$swatch.attr( 'data-bpaswc-label-base', label );
		}

		return String( $swatch.attr( 'data-bpaswc-label-base' ) );
	}

	/**
	 * Set (or clear) the reason shown in a swatch's tooltip.
	 *
	 * An unavailable-for-this-combination option never reached the server as
	 * "out of stock", so its reason only exists in the browser. When a reason is
	 * present the tooltip is exposed to assistive tech (`aria-describedby`);
	 * clearing it restores the original text and decoration. A swatch without a
	 * tooltip element falls back to its accessible name, so the reason still
	 * reaches assistive tech when the tooltip setting is off.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 * @param {string} reason  Reason text, or an empty string to restore.
	 */
	function setTooltipReason( $swatch, reason ) {
		const $tip = findTooltip( $swatch );

		if ( ! $tip.length ) {
			const label = swatchBaseLabel( $swatch );

			if ( '' !== label ) {
				$swatch.attr( 'aria-label', '' === reason ? label : label + ' \u2013 ' + reason );
			}

			return;
		}

		const base = tooltipBaseText( $swatch );

		if ( '' === base ) {
			return;
		}

		if ( '' === reason ) {
			$tip.text( base );

			if ( '1' === $swatch.attr( 'data-bpaswc-dynamic-tooltip' ) ) {
				$swatch.removeAttr( 'aria-describedby' ).removeAttr( 'data-bpaswc-dynamic-tooltip' );
				$tip.attr( 'aria-hidden', 'true' );
			}

			return;
		}

		$tip.text( base + ' \u2013 ' + reason );

		let id = $tip.attr( 'id' );

		if ( ! id ) {
			id = 'bpaswc-tooltip-dyn-' + ( ++dynamicTooltipSequence );
			$tip.attr( 'id', id );
			$swatch.attr( 'data-bpaswc-dynamic-tooltip', '1' );
		}

		$tip.removeAttr( 'aria-hidden' );
		$swatch.attr( 'aria-describedby', id );
	}

	/**
	 * Briefly reveal a swatch's tooltip.
	 *
	 * Feedback for a press that cannot select anything (a combination that does
	 * not exist). Silence reads as a broken control.
	 *
	 * @param {jQuery} $swatch Swatch element.
	 */
	function flashTooltip( $swatch ) {
		if ( ! findTooltip( $swatch ).length ) {
			return;
		}

		$swatch.addClass( 'bpaswc-swatch-item--hint' );
		window.setTimeout( function () {
			$swatch.removeClass( 'bpaswc-swatch-item--hint' );
		}, 1400 );
	}

	/**
	 * Mirror variation availability onto the swatches of a group.
	 *
	 * Availability has two sources:
	 * 1. WooCommerce's dropdown — it removes options that cannot combine with
	 *    the current selections, so a missing value also means "unavailable".
	 * 2. The `data-product_variations` payload — WooCommerce leaves options
	 *    enabled when the variation merely has no stock, so the payload is
	 *    needed to dim combinations that exist but cannot be bought.
	 *
	 * Server-rendered disabled/out-of-stock state is never cleared: it is the
	 * baseline captured on load (see `captureAvailabilitySnapshot()`).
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

			const $form = $group.closest( '.variations_form' );
			const $select = findNativeSelect( $group, String( attribute ) );
			if ( ! $select.length ) {
				return;
			}

			const field = String( attribute ).indexOf( 'attribute_' ) === 0
				? String( attribute )
				: 'attribute_' + String( attribute );

			// 1. Options the native dropdown still offers.
			const offered = {};
			$select.find( 'option' ).each( function () {
				const value = String( $( this ).val() );
				if ( '' !== value ) {
					offered[ value ] = ! $( this ).prop( 'disabled' );
				}
			} );

			// 2. Options allowed by the variation payload for the other groups'
			//    current selections (includes stock/purchasability).
			const variations = getVariationData( $form );
			const resolved = variations
				? resolveOptionAvailability( variations, field, getChosenAttributes( $form ) )
				: null;

			const isAvailable = function ( value ) {
				if ( resolved && resolved.any ) {
					return true;
				}

				if ( resolved ) {
					return Object.prototype.hasOwnProperty.call( resolved.values, value )
						? resolved.values[ value ] === true
						: false;
				}

				// No payload (e.g. AJAX-loaded variations): fall back to the
				// dropdown's own state; a value without an option is unavailable.
				return Object.prototype.hasOwnProperty.call( offered, value ) && offered[ value ];
			};

			// Mirror availability onto an enhanced <select> (select swatch type).
			$group.find( '.bpaswc-select option' ).each( function () {
				const value = String( $( this ).val() );
				if ( '' === value ) {
					return;
				}
				$( this ).prop( 'disabled', ! isAvailable( value ) );
			} );

			$group.find( '.bpaswc-swatch-item' ).each( function () {
				const $swatch = $( this );
				const value = String( $swatch.data( 'value' ) );

				captureAvailabilitySnapshot( $swatch );

				const staticDisabled = '1' === $swatch.attr( 'data-bpaswc-static-disabled' );
				const staticOos = '1' === $swatch.attr( 'data-bpaswc-static-oos' );
				const available = isAvailable( value );
				const disabled = staticDisabled || ! available;

				// Unavailable swatches stay focusable so shoppers can inspect
				// them (tooltip). A swatch WooCommerce still offers in the
				// dropdown is *selectable* even when it is out of stock: the
				// selection is delegated to WooCommerce, which then reports
				// "out of stock" — that is the native dropdown's behaviour and
				// what D-019 restores.
				const selectable =
					Object.prototype.hasOwnProperty.call( offered, value ) && offered[ value ] === true;

				// The server already labelled genuinely out-of-stock options;
				// only a combination resolved in the browser needs a reason.
				// Leaving the server markup untouched keeps its suffix and its
				// `aria-describedby` intact.
				if ( ! staticOos ) {
					setTooltipReason(
						$swatch,
						available ? '' : String( ( data.i18n && data.i18n.unavailable ) || '' )
					);
				}

				$swatch
					.toggleClass( 'bpaswc-swatch-item--disabled', disabled )
					.toggleClass( 'bpaswc-swatch-item--out-of-stock', staticOos )
					.attr( 'aria-disabled', selectable ? null : 'true' )
					.attr( 'tabindex', '0' );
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
					'' !== value && String( $swatch.data( 'value' ) ) === value;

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
				'.bpaswc-swatch-item',
				this.onClick.bind( this )
			);

			$( document ).on(
				'keydown.bpaswc',
				'.bpaswc-swatch-item',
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

			// Loop cards have no form state, so `syncAvailability()` never runs
			// for them and their server-rendered disabled items stay
			// `tabindex="-1"`. Make them focusable so keyboard and touch
			// shoppers can still read the tooltip; they stay non-selectable and
			// keep `aria-disabled="true"` (D-019).
			$( '.bpaswc-loop-swatches .bpaswc-swatch-item--disabled' ).attr( 'tabindex', '0' );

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

			// Unavailable swatches stay clickable for inspection (tooltip), but
			// a value WooCommerce no longer offers — a combination that does
			// not exist — must not be pushed into the native select. Loop /
			// block instances have no native select at all, so only the
			// single-product form can upgrade a disabled swatch to selectable.
			if ( $swatch.hasClass( 'bpaswc-swatch-item--disabled' ) ) {
				const $select = findNativeSelect( $group, String( attribute ) );

				if ( ! $select.length ) {
					return;
				}

				const offered = $select.find( 'option' ).filter( function () {
					return String( this.value ) === String( value ) && ! this.disabled;
				} );

				if ( ! offered.length ) {
					// Nothing can be selected, so explain it instead of acting
					// like a broken control (D-019).
					flashTooltip( $swatch );
					return;
				}
			}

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
