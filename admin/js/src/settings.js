/**
 * Beplus Advanced Swatches for WooCommerce — admin scripts (settings, term meta, product panel).
 *
 * Bundled by Webpack to admin/js/settings.js.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

const $ = require( 'jquery' );

( function ( $ ) {
	'use strict';

	/**
	 * Initialise WordPress color picker on all matching inputs.
	 *
	 * @param {jQuery} [$context] Optional jQuery container context.
	 */
	function initColorPickers( $context ) {
		if ( ! $.fn.wpColorPicker ) {
			return;
		}

		const $scope = $context && $context.length ? $context : $( document );
		$scope.find( '.bpaswc-color-picker' ).each( function () {
			const $input = $( this );

			if ( $input.data( 'wpWpColorPicker' ) || $input.closest( '.wp-picker-container' ).length ) {
				return;
			}

			const defaultColor = $input.data( 'default-color' ) || $input.val() || '#000000';

			$input.wpColorPicker( {
				defaultColor: defaultColor,
				change: function ( event, ui ) {
					const color = ui.color.toString();
					$input
						.val( color )
						.trigger( 'change' )
						.siblings( 'code' )
						.text( color );
				},
				clear: function () {
					$input
						.val( '' )
						.trigger( 'change' )
						.siblings( 'code' )
						.text( '' );
				},
			} );
		} );
	}

	/**
	 * Term meta screen handlers (edit-tags.php & term.php for pa_* taxonomies).
	 */
	function initTermMeta() {
		// Initialize color pickers on load.
		initColorPickers();

		// Swatch image upload handling via WP media modal.
		$( document ).on( 'click', '.bpaswc-upload-image-btn', function ( e ) {
			e.preventDefault();
			const $btn = $( this );
			const $wrapper = $btn.closest( '.bpaswc-term-image-wrapper' );
			const $input = $wrapper.find( 'input[name="bpaswc_image"]' );
			const $preview = $wrapper.find( '.bpaswc-term-image-preview' );
			const $img = $preview.find( 'img' );

			let frame = $btn.data( 'bpaswc_frame' );
			if ( frame ) {
				frame.open();
				return;
			}

			if ( typeof wp === 'undefined' || ! wp.media ) {
				return;
			}

			frame = wp.media( {
				title: ( window.bpaswcAdmin && bpaswcAdmin.i18n && bpaswcAdmin.i18n.chooseImage ) || 'Choose Swatch Image',
				button: {
					text: ( window.bpaswcAdmin && bpaswcAdmin.i18n && bpaswcAdmin.i18n.useImage ) || 'Use this image',
				},
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				const attachment = frame.state().get( 'selection' ).first().toJSON();
				if ( ! attachment ) {
					return;
				}

				$input.val( attachment.id ).trigger( 'change' );
				const thumbUrl = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;
				$img.attr( 'src', thumbUrl );
				$preview.show();
			} );

			$btn.data( 'bpaswc_frame', frame );
			frame.open();
		} );

		// Swatch image remove handling.
		$( document ).on( 'click', '.bpaswc-remove-image-btn', function ( e ) {
			e.preventDefault();
			const $wrapper = $( this ).closest( '.bpaswc-term-image-wrapper' );
			$wrapper.find( 'input[name="bpaswc_image"]' ).val( '' ).trigger( 'change' );
			$wrapper.find( '.bpaswc-term-image-preview' ).hide().find( 'img' ).attr( 'src', '' );
		} );

		// Multi-color repeater: add/remove color rows and re-init pickers.
		function syncColorRepeaterState( $repeater ) {
			const min = parseInt( $repeater.data( 'min' ), 10 ) || 2;
			const max = parseInt( $repeater.data( 'max' ), 10 ) || 5;
			const count = $repeater.children( '.bpaswc-color-row' ).length;
			const $addBtn = $repeater.closest( '.bpaswc-term-field' ).find( '.bpaswc-add-color' );

			$addBtn.prop( 'disabled', count >= max );
			$repeater.children( '.bpaswc-color-row' ).find( '.bpaswc-remove-color' ).prop( 'disabled', count <= min );
		}

		$( '.bpaswc-colors-repeater' ).each( function () {
			syncColorRepeaterState( $( this ) );
		} );

		$( document ).on( 'click', '.bpaswc-add-color', function ( e ) {
			e.preventDefault();
			const $repeater = $( this ).closest( '.bpaswc-term-field' ).find( '.bpaswc-colors-repeater' );
			const max = parseInt( $repeater.data( 'max' ), 10 ) || 5;

			if ( $repeater.children( '.bpaswc-color-row' ).length >= max ) {
				return;
			}

			const template = $repeater.find( 'template.bpaswc-color-row-template' )[ 0 ];
			if ( ! template ) {
				return;
			}

			const row = template.content.firstElementChild.cloneNode( true );
			template.parentNode.insertBefore( row, template );
			initColorPickers( $( row ) );
			syncColorRepeaterState( $repeater );
		} );

		$( document ).on( 'click', '.bpaswc-remove-color', function ( e ) {
			e.preventDefault();
			const $repeater = $( this ).closest( '.bpaswc-colors-repeater' );
			const min = parseInt( $repeater.data( 'min' ), 10 ) || 2;

			if ( $repeater.children( '.bpaswc-color-row' ).length <= min ) {
				return;
			}

			$( this ).closest( '.bpaswc-color-row' ).remove();
			syncColorRepeaterState( $repeater );
		} );

		// After adding term via AJAX on edit-tags.php, reset and re-initialize fields.
		$( document ).ajaxComplete( function ( event, xhr, settings ) {
			if ( ! settings.data || typeof settings.data !== 'string' ) {
				return;
			}

			if ( settings.data.indexOf( 'action=add-tag' ) !== -1 ) {
				const $addTag = $( '#addtag' );
				if ( $addTag.length ) {
					const $colorInput = $addTag.find( '.bpaswc-color-picker' );
					if ( $colorInput.length ) {
						if ( $colorInput.data( 'wpWpColorPicker' ) ) {
							$colorInput.wpColorPicker( 'color', '#000000' );
						} else {
							$colorInput.val( '#000000' );
						}
					}

					// Reset image uploader
					$addTag.find( 'input[name="bpaswc_image"]' ).val( '' );
					$addTag.find( '.bpaswc-term-image-preview' ).hide().find( 'img' ).attr( 'src', '' );
					$addTag.find( '#bpaswc-term-tooltip' ).val( '' );

					// Reset multi-color rows to defaults.
					$addTag.find( '.bpaswc-colors-repeater .bpaswc-color-picker' ).each( function () {
						const $input = $( this );
						if ( $input.data( 'wpWpColorPicker' ) ) {
							$input.wpColorPicker( 'color', '#000000' );
						} else {
							$input.val( '#000000' );
						}
					} );

					// Re-ensure picker is initialized
					initColorPickers( $addTag );
				}
			}
		} );
	}

	/**
	 * Tools tab: export/import of the global settings.
	 *
	 * The exported JSON is already rendered server-side, so export needs no
	 * request. Import posts to the REST route (capability- and nonce-checked)
	 * where the registry sanitizer rebuilds every key, then reloads on the Tools
	 * tab so the other panels show the imported values.
	 *
	 * @param {jQuery} $root Settings root.
	 */
	function initToolsTab( $root ) {
		const admin = window.bpaswcAdmin || {};
		const i18n = admin.i18n || {};

		const $export = $root.find( '#bpaswc-export-json' );
		const $import = $root.find( '#bpaswc-tools-import-json' );
		const $status = $root.find( '#bpaswc-tools-status' );

		if ( ! $export.length && ! $import.length ) {
			return;
		}

		/**
		 * Show inline feedback under the import controls.
		 *
		 * @param {string}  message Text.
		 * @param {boolean} isError Error styling.
		 */
		function setStatus( message, isError ) {
			$status
				.toggleClass( 'is-error', !! isError )
				.toggleClass( 'is-success', ! isError && !! message )
				.text( message || '' );
		}

		// Copy the rendered JSON.
		$root.on( 'click', '#bpaswc-tools-copy', function () {
			const text = String( $export.val() || '' );

			if ( ! text ) {
				return;
			}

			const fallback = function () {
				let copied = false;

				$export.trigger( 'focus' );
				$export[ 0 ].select();

				try {
					copied = document.execCommand( 'copy' );
				} catch ( e ) {
					copied = false;
				}

				setStatus( copied ? i18n.copied : i18n.copyFailed, ! copied );
			};

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( function () {
					setStatus( i18n.copied, false );
				}, fallback );
				return;
			}

			fallback();
		} );

		// Download the rendered JSON as a file.
		$root.on( 'click', '#bpaswc-tools-download', function () {
			const text = String( $export.val() || '' );

			if ( ! text ) {
				return;
			}

			const blob = new Blob( [ text ], { type: 'application/json' } );
			const url = window.URL.createObjectURL( blob );
			const link = document.createElement( 'a' );
			const stamp = new Date().toISOString().slice( 0, 10 );

			link.href = url;
			link.download = 'beplus-swatches-settings-' + stamp + '.json';
			document.body.appendChild( link );
			link.click();
			document.body.removeChild( link );
			window.URL.revokeObjectURL( url );
		} );

		// Load a chosen file into the paste area.
		$root.on( 'change', '#bpaswc-tools-file', function () {
			const file = this.files && this.files[ 0 ];

			if ( ! file ) {
				return;
			}

			const reader = new FileReader();

			reader.onload = function () {
				$import.val( String( reader.result || '' ) );
				setStatus( '', false );
			};

			reader.readAsText( file );
		} );

		// Import: validate locally, then replace the option via REST.
		$root.on( 'click', '#bpaswc-tools-import', function () {
			const raw = String( $import.val() || '' ).trim();

			if ( ! raw ) {
				setStatus( i18n.importEmpty, true );
				return;
			}

			let payload;

			try {
				payload = JSON.parse( raw );
			} catch ( e ) {
				setStatus( i18n.importInvalid + ' ' + e.message, true );
				return;
			}

			if ( ! payload || 'object' !== typeof payload || Array.isArray( payload ) ) {
				setStatus( i18n.importNotObject, true );
				return;
			}

			if ( ! window.confirm( i18n.importConfirm ) ) {
				return;
			}

			if ( ! admin.restUrl || ! admin.nonce ) {
				setStatus( i18n.importFailed, true );
				return;
			}

			const $button = $( this );

			$button.prop( 'disabled', true );
			setStatus( i18n.importing, false );

			$.ajax( {
				url: admin.restUrl + 'settings/import',
				method: 'POST',
				contentType: 'application/json',
				dataType: 'json',
				data: JSON.stringify( payload ),
				beforeSend: function ( xhr ) {
					xhr.setRequestHeader( 'X-WP-Nonce', admin.nonce );
				},
			} )
				.done( function ( response ) {
					const ignored =
						response && Array.isArray( response.ignored ) ? response.ignored : [];
					let message = i18n.importDone;

					if ( ignored.length ) {
						message += ' ' + i18n.importIgnored + ' ' + ignored.join( ', ' );
					}

					setStatus( message, false );

					const url = new URL( window.location.href );
					url.searchParams.set( 'bpaswc_tab', 'tools' );
					url.hash = '';

					window.setTimeout( function () {
						window.location.replace( url.toString() );
					}, 700 );
				} )
				.fail( function ( xhr ) {
					const detail =
						xhr && xhr.responseJSON && xhr.responseJSON.message
							? ' ' + xhr.responseJSON.message
							: '';

					setStatus( i18n.importFailed + detail, true );
					$button.prop( 'disabled', false );
				} );
		} );
	}

	/**
	 * Documentation tab: accordion expand/collapse + TOC scroll-spy.
	 *
	 * @param {jQuery} $root Settings root element.
	 */
	function initDocsTab( $root ) {
		const $docs = $root.find( '#bpaswc-docs-root' );
		if ( ! $docs.length ) {
			return;
		}

		// ── Accordion ────────────────────────────────────────────────────
		$docs.on( 'click', '.bpaswc-docs__acc-header', function () {
			const $btn  = $( this );
			const $item = $btn.closest( '.bpaswc-docs__accordion' );
			const $body = $item.find( '.bpaswc-docs__acc-body' );
			const open  = $btn.attr( 'aria-expanded' ) === 'true';

			if ( open ) {
				$btn.attr( 'aria-expanded', 'false' );
				$item.removeClass( 'is-open' );
				$body.slideUp( 180, function () {
					$body.attr( 'hidden', '' );
				} );
			} else {
				$btn.attr( 'aria-expanded', 'true' );
				$item.addClass( 'is-open' );
				$body.removeAttr( 'hidden' ).hide().slideDown( 200 );
			}
		} );

		// Keyboard: Space/Enter on header (role="button" implied by <button>).
		$docs.on( 'keydown', '.bpaswc-docs__acc-header', function ( e ) {
			if ( e.key === ' ' || e.key === 'Enter' ) {
				e.preventDefault();
				$( this ).trigger( 'click' );
			}
		} );

		// ── TOC scroll-spy (IntersectionObserver) ────────────────────────
		if ( typeof IntersectionObserver === 'undefined' ) {
			return;
		}

		const $tocLinks = $docs.find( '.bpaswc-docs__toc-link' );
		if ( ! $tocLinks.length ) {
			return;
		}

		const observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) {
						return;
					}
					const id = entry.target.id.replace( 'bpaswc-doc-', '' );
					$tocLinks.removeClass( 'is-active' );
					$docs.find( '.bpaswc-docs__toc-link[data-bpaswc-toc="' + id + '"]' ).addClass( 'is-active' );
				} );
			},
			{ rootMargin: '-10% 0px -70% 0px', threshold: 0 }
		);

		$docs.find( '.bpaswc-docs__section' ).each( function () {
			observer.observe( this );
		} );

		// Smooth-scroll TOC links.
		$docs.on( 'click', '.bpaswc-docs__toc-link', function ( e ) {
			const href = $( this ).attr( 'href' );
			if ( ! href || href.charAt( 0 ) !== '#' ) {
				return;
			}
			const $target = $( href );
			if ( ! $target.length ) {
				return;
			}
			e.preventDefault();
			$( 'html, body' ).animate( { scrollTop: $target.offset().top - 32 }, 300 );
		} );
	}

	/**
	 * Settings page handlers.
	 *
	 * @param {jQuery} $root Root element of settings form.
	 */
	function initSettingsPage( $root ) {
		/**
		 * Tab switching.
		 */
		const allowedTabs = [ 'general', 'single', 'loop', 'styling', 'tools', 'documents' ];

		/**
		 * Show one settings tab and remember it for the next save.
		 *
		 * @param {string} tab Tab slug.
		 */
		function showTab( tab ) {
			if ( allowedTabs.indexOf( tab ) === -1 ) {
				tab = 'general';
			}

			$root.find( '.bpaswc-settings__tab' ).removeClass( 'is-active' );
			$root.find( '.bpaswc-settings__tab[data-bpaswc-tab="' + tab + '"]' ).addClass( 'is-active' );

			$root.find( '.bpaswc-settings__panel' ).removeClass( 'is-active' );
			$root.find( '[data-bpaswc-panel="' + tab + '"]' ).addClass( 'is-active' );

			$root.find( '#bpaswc-active-tab' ).val( tab );

			// Tools and Documentation tabs contribute no options.php fields, so
			// the settings submit button would be misleading while they are open.
			const noSaveTabs = [ 'tools', 'documents' ];
			$root.find( '.bpaswc-settings__actions' ).toggle( noSaveTabs.indexOf( tab ) === -1 );

			if ( window.history && window.history.replaceState ) {
				const url = new URL( window.location.href );
				url.hash = 'tab-' + tab;
				window.history.replaceState( null, '', url.toString() );
			}
		}

		$root.on( 'click', '.bpaswc-settings__tab', function ( e ) {
			e.preventDefault();
			showTab( String( $( this ).data( 'bpaswc-tab' ) || '' ) );
		} );

		// Hash wins when the user landed on a tab link; otherwise keep the
		// tab the server restored after save (bpaswc_tab query arg).
		const hashTab = window.location.hash.replace( '#tab-', '' );
		if ( allowedTabs.indexOf( hashTab ) !== -1 ) {
			showTab( hashTab );
		}

		$root.on( 'submit', 'form', function () {
			const current = $root.find( '.bpaswc-settings__tab.is-active' ).data( 'bpaswc-tab' );
			if ( current ) {
				$root.find( '#bpaswc-active-tab' ).val( current );
			}
		} );

		// Server-rendered active tab (e.g. after ?bpaswc_tab=tools) needs the
		// same save-button state without rewriting the URL hash on load.
		const _noSave = [ 'tools', 'documents' ];
		$root
			.find( '.bpaswc-settings__actions' )
			.toggle(
				_noSave.indexOf(
					String( $root.find( '.bpaswc-settings__tab.is-active' ).data( 'bpaswc-tab' ) || '' )
				) === -1
			);

		initToolsTab( $root );
		initDocsTab( $root );

		/**
		 * Shape selection — toggle the border radius row.
		 */
		$root.on( 'change', '[name$="[swatch_shape]"]', function () {
			const isRounded = $( this ).val() === 'rounded';
			$root.find( '.bpaswc-settings__radius-row' ).toggle( isRounded );
		} );

		/**
		 * Tooltip enable — show/hide the dependent fields.
		 */
		$root.on( 'change', '[name$="[tooltip_enabled]"]', function () {
			$root.find( '.bpaswc-tooltip-field' ).toggle( $( this ).is( ':checked' ) );
		} );

		/**
		 * Loop enable — show/hide the dependent fields.
		 */
		$root.on( 'change', '[name$="[enable_loop]"]', function () {
			$root.find( '.bpaswc-loop-field' ).toggle( $( this ).is( ':checked' ) );
		} );

		/**
		 * Range slider live value.
		 */
		$root.on( 'input', '.bpaswc-range__input', function () {
			$( this ).siblings( '.bpaswc-range__value' ).text( $( this ).val() );
		} );

		/**
		 * Keep <code> swatches in sync with their colour inputs.
		 */
		$root.on( 'input change', '.bpaswc-color-picker', function () {
			const $input = $( this );
			const $code = $input.siblings( 'code' );
			if ( $code.length ) {
				$code.text( $input.val() );
			}
		} );
	}

	/**
	 * Read `bpaswc_product_attrs[...]` fields in the Swatches panel and build
	 * the nested payload the REST endpoint expects.
	 *
	 * Checkboxes are only included when checked, matching the PHP save handler
	 * which treats the presence of the key as "on".
	 *
	 * @return {Object} Nested attribute configuration keyed by attribute name.
	 */
	function collectProductAttrConfig() {
		const $panel = $( '#bpaswc_swatches_panel' );
		const payload = {};

		$panel.find( 'input, select, textarea' ).each( function () {
			const $field = $( this );
			const name = $field.attr( 'name' ) || '';
			const match = name.match( /^bpaswc_product_attrs\[([^\]]+)\](.*)$/ );

			if ( ! match ) {
				return;
			}

			const type = ( $field.attr( 'type' ) || '' ).toLowerCase();
			if ( 'button' === type || 'submit' === type || 'file' === type ) {
				return;
			}
			if ( 'checkbox' === type && ! $field.is( ':checked' ) ) {
				return;
			}

			const path = [];
			match[ 2 ].replace( /\[([^\]]*)\]/g, function ( ignored, key ) {
				path.push( key );
				return '';
			} );

			if ( ! path.length ) {
				return;
			}

			const attrName = match[ 1 ];
			const value = 'checkbox' === type ? ( $field.val() || '1' ) : $field.val();

			if ( typeof payload[ attrName ] !== 'object' || null === payload[ attrName ] ) {
				payload[ attrName ] = {};
			}

			let bucket = payload[ attrName ];

			path.forEach( function ( key, index ) {
				if ( index === path.length - 1 ) {
					bucket[ key ] = value;
					return;
				}
				if ( typeof bucket[ key ] !== 'object' || null === bucket[ key ] ) {
					bucket[ key ] = {};
				}
				bucket = bucket[ key ];
			} );
		} );

		return payload;
	}

	/**
	 * Persist the Swatches tab via the REST endpoint (AJAX save, no Update).
	 */
	function saveProductSwatches() {
		const $panel = $( '#bpaswc_swatches_panel' );
		if ( ! $panel.length ) {
			return;
		}

		const admin = window.bpaswcAdmin || {};
		const i18n = admin.i18n || {};
		const $btn = $( '.bpaswc-save-swatches-btn' );
		const $status = $( '.bpaswc-save-swatches-status' );
		const productId = parseInt( $( '#post_ID' ).val(), 10 ) || 0;

		if ( ! productId ) {
			$status
				.removeClass( 'is-success' )
				.addClass( 'is-error' )
				.text( i18n.invalidProduct || 'Save the product once before syncing swatches.' );
			return;
		}

		if ( ! admin.restUrl || ! admin.nonce ) {
			$status
				.removeClass( 'is-success' )
				.addClass( 'is-error' )
				.text( i18n.error || 'Something went wrong.' );
			return;
		}

		$btn.prop( 'disabled', true ).addClass( 'is-busy' );
		$status.removeClass( 'is-success is-error' ).text( i18n.saving || 'Saving…' );

		$.ajax( {
			url: admin.restUrl + 'product-swatches/' + productId,
			method: 'POST',
			contentType: 'application/json',
			data: JSON.stringify( { attributes: collectProductAttrConfig() } ),
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', admin.nonce );
			},
		} )
			.done( function () {
				$status
					.removeClass( 'is-error' )
					.addClass( 'is-success' )
					.text( i18n.swatchesSaved || 'Swatches saved.' );
			} )
			.fail( function ( xhr ) {
				let message = i18n.error || 'Something went wrong.';
				if ( xhr && xhr.responseJSON && xhr.responseJSON.message ) {
					message = xhr.responseJSON.message;
				}
				$status
					.removeClass( 'is-success' )
					.addClass( 'is-error' )
					.text( message );
			} )
			.always( function () {
				$btn.prop( 'disabled', false ).removeClass( 'is-busy' );
			} );
	}

	/**
	 * Re-render the Swatches panel from the server.
	 *
	 * Called after WooCommerce saves the Attributes tab (`woocommerce_attributes_saved`)
	 * so option/value changes show up in the Swatches table without a page reload.
	 */
	function refreshSwatchesPanel() {
		const admin = window.bpaswcAdmin || {};
		const $panel = $( '#bpaswc_swatches_panel' );

		if ( ! $panel.length ) {
			return;
		}

		const productId = parseInt( $( '#post_ID' ).val(), 10 ) || 0;
		if ( ! productId || ! admin.restUrl || ! admin.nonce ) {
			return;
		}

		$panel.css( 'opacity', 0.5 );

		$.ajax( {
			url: admin.restUrl + 'product-swatches/' + productId,
			method: 'GET',
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', admin.nonce );
			},
		} )
			.done( function ( response ) {
				if ( response && typeof response.html === 'string' ) {
					$panel.html( response.html );
					initColorPickers( $panel );
				}
			} )
			.always( function () {
				$panel.css( 'opacity', '' );
			} );
	}

	/**
	 * Product editor swatch tab handlers.
	 */
	function initProductEditor() {
		const $panel = $( '#bpaswc_swatches_panel' );
		if ( ! $panel.length ) {
			return;
		}

		// Initialize color pickers when tab becomes active or on load.
		initColorPickers( $panel );
		$( 'ul.product_data_tabs' ).on( 'click', 'li.swatches_options a, li.bpaswc_swatches a', function () {
			setTimeout( function () {
				initColorPickers( $( '#bpaswc_swatches_panel' ) );
			}, 50 );
		} );

		// React to swatch type changes: swap the visible table column and
		// (re)initialize color pickers when the Color swatch type is chosen.
		$( document ).on( 'change', '.bpaswc-attr-type', function () {
			const $select = $( this );
			const $card = $select.closest( '.bpaswc-attr-card' );
			const chosen = $select.val();

			if ( 'default' === chosen ) {
				// Inherited value is rendered server-side in data-bpaswc-effective.
				return;
			}

			$card.attr( 'data-bpaswc-effective', chosen );

			if ( 'color' === chosen ) {
				setTimeout( function () {
					initColorPickers( $card );
				}, 30 );
			}
		} );

		// Product-level term swatch image upload via WP media modal.
		$( document ).on( 'click', '.bpaswc-product-upload-btn', function ( e ) {
			e.preventDefault();
			const $btn = $( this );
			const $wrapper = $btn.closest( '.bpaswc-term-media' );
			const $input = $wrapper.find( '.bpaswc-term-media__id' );
			const $urlInput = $wrapper.find( '.bpaswc-term-media__url' );
			const $preview = $wrapper.find( '.bpaswc-term-media__preview' );
			const $removeBtn = $wrapper.find( '.bpaswc-product-remove-btn' );

			let frame = $btn.data( 'bpaswc_frame' );
			if ( frame ) {
				frame.open();
				return;
			}

			if ( typeof wp === 'undefined' || ! wp.media ) {
				return;
			}

			frame = wp.media( {
				title: ( window.bpaswcAdmin && bpaswcAdmin.i18n && bpaswcAdmin.i18n.chooseImage ) || 'Choose Swatch Image',
				button: {
					text: ( window.bpaswcAdmin && bpaswcAdmin.i18n && bpaswcAdmin.i18n.useImage ) || 'Use this image',
				},
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				const attachment = frame.state().get( 'selection' ).first().toJSON();
				if ( ! attachment ) {
					return;
				}

				const thumbUrl = ( attachment.sizes && attachment.sizes.thumbnail ) ? attachment.sizes.thumbnail.url : attachment.url;

				$input.val( attachment.id ).trigger( 'change' );
				$urlInput.val( thumbUrl ).trigger( 'change' );

				let $img = $preview.find( 'img' );
				if ( ! $img.length ) {
					$img = $( '<img>' ).attr( { width: 36, height: 36 } ).appendTo( $preview );
				}
				$img.attr( 'src', thumbUrl );
				$preview.show();
				$removeBtn.show();
			} );

			$btn.data( 'bpaswc_frame', frame );
			frame.open();
		} );

		// Product-level term swatch image remove.
		$( document ).on( 'click', '.bpaswc-product-remove-btn', function ( e ) {
			e.preventDefault();
			const $btn = $( this );
			const $wrapper = $btn.closest( '.bpaswc-term-media' );
			$wrapper.find( '.bpaswc-term-media__id' ).val( '' ).trigger( 'change' );
			$wrapper.find( '.bpaswc-term-media__url' ).val( '' ).trigger( 'change' );
			$wrapper.find( '.bpaswc-term-media__preview' ).hide().find( 'img' ).attr( 'src', '' );
			$btn.hide();
		} );

		// AJAX save for the Swatches tab — syncs without clicking Update.
		$( document ).on( 'click', '.bpaswc-save-swatches-btn', function ( e ) {
			e.preventDefault();
			saveProductSwatches();
		} );

		// WooCommerce saves the Attributes tab over AJAX and fires this event;
		// re-render the Swatches panel so new/removed option values appear.
		$( document.body ).on( 'woocommerce_attributes_saved', function () {
			refreshSwatchesPanel();
		} );
	}

	/**
	 * Open the product data tab named by the URL hash.
	 *
	 * The Swatch Overview screen links to
	 * `post.php?post=<id>&action=edit#bpaswc_swatches_panel`. WooCommerce opens
	 * the General tab by default, so a valid hash is turned into a click on the
	 * matching tab link. The hash is validated first to avoid building a
	 * selector from arbitrary input.
	 */
	function openDeepLinkedProductTab() {
		const hash = window.location.hash;

		if ( ! /^#[A-Za-z0-9_-]+$/.test( hash ) ) {
			return;
		}

		$( 'ul.wc-tabs a[href="' + hash + '"]' ).first().trigger( 'click' );
	}

	// Document Ready initialization.
	$( function () {
		// Initialize any color pickers present.
		initColorPickers();

		// Initialize term meta handlers.
		initTermMeta();

		// Initialize product editor handlers.
		initProductEditor();

		// Open the tab targeted by the URL hash (Swatch Overview deep links).
		openDeepLinkedProductTab();

		// Initialize settings page if present. The read-only Swatch Overview
		// reuses the `.bpaswc-settings` layout classes but has no settings form,
		// so require the form before wiring the settings handlers.
		const $root = $( '.bpaswc-settings' ).has( '.bpaswc-settings__form' );
		if ( $root.length ) {
			initSettingsPage( $root );
		}
	} );
} )( $ );
