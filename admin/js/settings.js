/******/ (function() { // webpackBootstrap
/******/ 	var __webpack_modules__ = ({

/***/ "jquery":
/*!*************************!*\
  !*** external "jQuery" ***!
  \*************************/
/***/ (function(module) {

"use strict";
module.exports = window["jQuery"];

/***/ })

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
!function() {
/*!**********************************!*\
  !*** ./admin/js/src/settings.js ***!
  \**********************************/
/**
 * Beplus Advanced Swatches for WooCommerce — admin scripts (settings, term meta, product panel).
 *
 * Bundled by Webpack to admin/js/settings.js.
 *
 * @package BeplusAdvancedSwatchesForWoocommerce
 */

const $ = __webpack_require__( /*! jquery */ "jquery" );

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
		// Works in both the term-meta screen (.bpaswc-term-field parent) and
		// the product editor (.bpaswc-multicolor-cell parent).
		function syncColorRepeaterState( $repeater ) {
			const minRaw = $repeater.data( 'min' );
			const min    = minRaw !== undefined ? parseInt( minRaw, 10 ) : 2;
			const max    = parseInt( $repeater.data( 'max' ), 10 ) || 5;
			const count  = $repeater.children( '.bpaswc-color-row' ).length;

			// Add button: sibling in product panel, or ancestor .bpaswc-term-field on term screen.
			const $addBtn = $repeater.siblings( '.bpaswc-multicolor-actions' ).find( '.bpaswc-add-color' )
				.add( $repeater.closest( '.bpaswc-term-field' ).find( '.bpaswc-add-color' ) );

			$addBtn.prop( 'disabled', count >= max );
			$repeater.children( '.bpaswc-color-row' ).find( '.bpaswc-remove-color' ).prop( 'disabled', count <= min );

			// Reset preview when all rows are removed.
			if ( count === 0 ) {
				$repeater.siblings( '.bpaswc-multicolor-actions' ).find( '.bpaswc-multicolor-preview' )
					.css( { 'background-color': '', 'background-image': '' } );
			}
		}

		$( '.bpaswc-colors-repeater' ).each( function () {
			syncColorRepeaterState( $( this ) );
		} );

		$( document ).on( 'click', '.bpaswc-add-color', function ( e ) {
			e.preventDefault();
			// Find $repeater: sibling in product panel, or via .bpaswc-term-field on term screen.
			let $repeater = $( this ).closest( '.bpaswc-multicolor-actions' ).siblings( '.bpaswc-colors-repeater' );
			if ( ! $repeater.length ) {
				$repeater = $( this ).closest( '.bpaswc-term-field' ).find( '.bpaswc-colors-repeater' );
			}
			if ( ! $repeater.length ) { return; }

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
			// Trigger preview update.
			$repeater.find( '.bpaswc-color-picker' ).first().trigger( 'change' );
		} );

		$( document ).on( 'click', '.bpaswc-remove-color', function ( e ) {
			e.preventDefault();
			const $repeater = $( this ).closest( '.bpaswc-colors-repeater' );
			const minRaw = $repeater.data( 'min' );
			const min    = minRaw !== undefined ? parseInt( minRaw, 10 ) : 2;

			if ( $repeater.children( '.bpaswc-color-row' ).length <= min ) {
				return;
			}

			$( this ).closest( '.bpaswc-color-row' ).remove();
			syncColorRepeaterState( $repeater );
			// Trigger preview update.
			$repeater.find( '.bpaswc-color-picker' ).first().trigger( 'change' );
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
	 * Documentation tab: accordion + 2-level TOC with scroll-spy.
	 *
	 * L1 = section anchors  (#bpaswc-doc-<id>)
	 * L2 = accordion button anchors  (#bpaswc-acc-btn-<key>)
	 *
	 * @param {jQuery} $root Settings root element.
	 */
	function initDocsTab( $root ) {
		const $docs = $root.find( '#bpaswc-docs-root' );
		if ( ! $docs.length ) {
			return;
		}

		// ── Scroll-spy lock ───────────────────────────────────────────────
		// When the user clicks a TOC link we animate a scroll programmatically.
		// During that animation the scroll-spy must not override the active
		// state we set by click — otherwise both sources race and flicker.
		// We hold a timer ID; while it is set, updateToc() is a no-op.
		let spyLockTimer = null;

		function lockSpy( ms ) {
			clearTimeout( spyLockTimer );
			spyLockTimer = setTimeout( function () {
				spyLockTimer = null;
			}, ms );
		}

		function spyLocked() {
			return spyLockTimer !== null;
		}

		// ── Accordion open/close ──────────────────────────────────────────
		function openAccordion( $item ) {
			const $btn  = $item.find( '.bpaswc-docs__acc-header' ).first();
			const $body = $item.find( '.bpaswc-docs__acc-body' ).first();
			$btn.attr( 'aria-expanded', 'true' );
			$item.addClass( 'is-open' );
			$body.removeAttr( 'hidden' ).hide().slideDown( 200 );
		}

		function closeAccordion( $item ) {
			const $btn  = $item.find( '.bpaswc-docs__acc-header' ).first();
			const $body = $item.find( '.bpaswc-docs__acc-body' ).first();
			$btn.attr( 'aria-expanded', 'false' );
			$item.removeClass( 'is-open' );
			$body.slideUp( 180, function () {
				$body.attr( 'hidden', '' );
			} );
		}

		$docs.on( 'click', '.bpaswc-docs__acc-header', function () {
			const $item = $( this ).closest( '.bpaswc-docs__accordion' );
			if ( $( this ).attr( 'aria-expanded' ) === 'true' ) {
				closeAccordion( $item );
			} else {
				openAccordion( $item );
			}
		} );

		$docs.on( 'keydown', '.bpaswc-docs__acc-header', function ( e ) {
			if ( e.key === ' ' || e.key === 'Enter' ) {
				e.preventDefault();
				$( this ).trigger( 'click' );
			}
		} );

		// ── TOC active state ──────────────────────────────────────────────
		function setTocActive( sectionId, childId ) {
			$docs.find( '.bpaswc-docs__toc-link--l1' ).removeClass( 'is-active' );
			$docs.find( '.bpaswc-docs__toc-link--l2' ).removeClass( 'is-active' );

			if ( sectionId ) {
				$docs.find( '.bpaswc-docs__toc-link--l1[data-bpaswc-toc="' + sectionId + '"]' ).addClass( 'is-active' );
			}
			if ( childId ) {
				$docs.find( '.bpaswc-docs__toc-link--l2[data-bpaswc-toc-child="' + childId + '"]' ).addClass( 'is-active' );
			}
		}

		// ── TOC L1 click ──────────────────────────────────────────────────
		$docs.on( 'click', '.bpaswc-docs__toc-link--l1', function ( e ) {
			e.preventDefault();
			const id      = String( $( this ).data( 'bpaswc-toc' ) || '' );
			const $target = $( '#bpaswc-doc-' + id );
			if ( ! $target.length ) { return; }

			// Lock spy for scroll duration + buffer.
			lockSpy( 600 );
			setTocActive( id, null );
			$( 'html, body' ).animate( { scrollTop: $target.offset().top - 32 }, 280 );
		} );

		// ── TOC L2 click ──────────────────────────────────────────────────
		$docs.on( 'click', '.bpaswc-docs__toc-link--l2', function ( e ) {
			e.preventDefault();
			const childId  = String( $( this ).data( 'bpaswc-toc-child' ) || '' );
			const parentId = String( $( this ).data( 'bpaswc-toc-parent' ) || '' );
			const $btn     = $( '#bpaswc-acc-btn-' + childId );
			if ( ! $btn.length ) { return; }

			// Open accordion if closed.
			const $item = $btn.closest( '.bpaswc-docs__accordion' );
			if ( $btn.attr( 'aria-expanded' ) !== 'true' ) {
				openAccordion( $item );
			}

			// Lock spy long enough to cover slide (200ms) + scroll (280ms) + buffer.
			lockSpy( 800 );
			setTocActive( parentId, childId );

			// Scroll after slide animation finishes.
			setTimeout( function () {
				$( 'html, body' ).animate( { scrollTop: $btn.offset().top - 48 }, 280 );
			}, 220 );
		} );

		// ── Scroll-spy ───────────────────────────────────────────────────
		if ( typeof IntersectionObserver === 'undefined' ) {
			return;
		}

		/**
		 * Pick the section / accordion-button closest to — but still above —
		 * the upper 30% of the viewport.
		 *
		 * Strategy: keep a Map of every observed element → its latest
		 * boundingClientRect.top. On each tick we pick the entry whose top
		 * is the largest value that is still <= 30% of window height.
		 * This means "the last heading that has scrolled past the 30% mark",
		 * which is reliable in both scroll directions and handles tall sections.
		 */
		const TRIGGER_RATIO = 0.30; // 30% from the top of the viewport

		// Map<Element, number>  — latest top value from getBoundingClientRect.
		const sectionTops = new Map();
		const accBtnTops  = new Map();

		function pickActive( topMap ) {
			const threshold = window.innerHeight * TRIGGER_RATIO;
			let best = null;
			let bestTop = -Infinity;

			topMap.forEach( function ( top, el ) {
				if ( top <= threshold && top > bestTop ) {
					bestTop = top;
					best = el;
				}
			} );

			return best;
		}

		function updateToc() {
			// Skip while a TOC click animation is in flight.
			if ( spyLocked() ) { return; }

			// ── L1 ──────────────────────────────────────────────────────
			const bestSection = pickActive( sectionTops );
			const sectionId   = bestSection
				? bestSection.id.replace( 'bpaswc-doc-', '' )
				: '';

			$docs.find( '.bpaswc-docs__toc-link--l1' ).removeClass( 'is-active' );
			if ( sectionId ) {
				$docs.find( '.bpaswc-docs__toc-link--l1[data-bpaswc-toc="' + sectionId + '"]' ).addClass( 'is-active' );
			}

			// ── L2 ──────────────────────────────────────────────────────
			// Consider all accordion buttons inside the active section,
			// regardless of open/closed state — the TOC highlight follows
			// the scroll position whether the accordion is open or not.
			const filteredBtns = new Map();
			accBtnTops.forEach( function ( top, el ) {
				if ( sectionId && ! $( el ).closest( '#bpaswc-doc-' + sectionId ).length ) { return; }
				filteredBtns.set( el, top );
			} );

			const bestBtn = pickActive( filteredBtns );
			const childId = bestBtn
				? bestBtn.id.replace( 'bpaswc-acc-btn-', '' )
				: '';

			$docs.find( '.bpaswc-docs__toc-link--l2' ).removeClass( 'is-active' );
			if ( childId ) {
				$docs.find( '.bpaswc-docs__toc-link--l2[data-bpaswc-toc-child="' + childId + '"]' ).addClass( 'is-active' );
			}
		}

		// L1 observer — track every section's top position.
		const l1Observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					sectionTops.set( entry.target, entry.boundingClientRect.top );
				} );
				updateToc();
			},
			// Wide rootMargin so sections are observed while partially off-screen.
			{ rootMargin: '0px 0px -10% 0px', threshold: [ 0, 0.1, 0.5, 1 ] }
		);

		$docs.find( '.bpaswc-docs__section' ).each( function () {
			// Seed the map with the initial position.
			sectionTops.set( this, this.getBoundingClientRect().top );
			l1Observer.observe( this );
		} );

		// L2 observer — track every accordion button's top position.
		const l2Observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					accBtnTops.set( entry.target, entry.boundingClientRect.top );
				} );
				updateToc();
			},
			{ rootMargin: '0px 0px -10% 0px', threshold: [ 0, 1 ] }
		);

		$docs.find( '.bpaswc-docs__acc-header' ).each( function () {
			accBtnTops.set( this, this.getBoundingClientRect().top );
			l2Observer.observe( this );
		} );

		// Also update on scroll (rAF-throttled) so the "best" recalculates
		// smoothly even when no intersection event fires mid-scroll.
		let rafPending = false;
		function onScroll() {
			if ( rafPending ) { return; }
			rafPending = true;
			window.requestAnimationFrame( function () {
				rafPending = false;
				// Refresh all tops from live DOM.
				sectionTops.forEach( function ( _, el ) {
					sectionTops.set( el, el.getBoundingClientRect().top );
				} );
				accBtnTops.forEach( function ( _, el ) {
					accBtnTops.set( el, el.getBoundingClientRect().top );
				} );
				updateToc();
			} );
		}

		window.addEventListener( 'scroll', onScroll, { passive: true } );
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

		/**
		 * Walk a dot-less path array into a nested object, writing `value` at
		 * the final key. An empty-string key (from PHP's `[]` append notation)
		 * means "push onto an array" — we collect those into a JS array.
		 */
		function setPath( obj, path, value ) {
			let bucket = obj;

			for ( let i = 0; i < path.length - 1; i++ ) {
				const key = path[ i ];
				if ( typeof bucket[ key ] !== 'object' || null === bucket[ key ] ) {
					bucket[ key ] = {};
				}
				bucket = bucket[ key ];
			}

			const lastKey = path[ path.length - 1 ];

			if ( '' === lastKey ) {
				// PHP [] append — accumulate as array.
				const parentKey = path[ path.length - 2 ];

				// Re-walk to parent's parent so we can replace the array ref.
				let parent = obj;
				for ( let i = 0; i < path.length - 2; i++ ) {
					parent = parent[ path[ i ] ];
				}

				if ( ! Array.isArray( parent[ parentKey ] ) ) {
					parent[ parentKey ] = [];
				}
				parent[ parentKey ].push( value );
			} else {
				bucket[ lastKey ] = value;
			}
		}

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

			setPath( payload[ attrName ], path, value );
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
	 * Products → Attributes screen: keep the "Multi-Color Layout" row visible
	 * only while the selected swatch type is Multi-Color, and hide the group
	 * layout rows for the Select type (a dropdown group has nothing to arrange;
	 * the data layer forces `inline` for it on the product page anyway).
	 */
	function initAttributeConfig() {
		const $type = $( 'select[name="bpaswc_swatch_type"]' );
		if ( ! $type.length ) {
			return;
		}

		const sync = function () {
			const value = String( $type.val() );
			$( '.bpaswc-attr-layout-field' ).toggle( 'multicolor' === value );
			$( '.bpaswc-attr-grouplayout-field, .bpaswc-attr-gridcolumns-field' ).toggle( 'select' !== value );
		};

		$type.on( 'change', sync );
		sync();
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

		/**
		 * Update the multicolor preview swatch whenever a color picker inside
		 * a product-panel repeater changes value.
		 */
		function updateMulticolorPreview( $repeater ) {
			const colors = [];
			$repeater.find( '.bpaswc-color-picker' ).each( function () {
				const v = String( $( this ).val() || '' ).trim();
				if ( v ) {
					colors.push( v );
				}
			} );

			const $preview = $repeater.siblings( '.bpaswc-multicolor-actions' ).find( '.bpaswc-multicolor-preview' );

			if ( ! $preview.length ) {
				return;
			}

			if ( ! colors.length ) {
				$preview.css( { 'background-color': '', 'background-image': '' } );
				return;
			}

			if ( 1 === colors.length ) {
				$preview.css( { 'background-color': colors[ 0 ], 'background-image': '' } );
				return;
			}

			// Build a simple linear-gradient left→right for the preview.
			const stop = 100 / colors.length;
			const stops = colors.map( function ( c, i ) {
				return c + ' ' + ( i * stop ) + '%, ' + c + ' ' + ( ( i + 1 ) * stop ) + '%';
			} );
			$preview.css( {
				'background-color': '',
				'background-image': 'linear-gradient(to right, ' + stops.join( ', ' ) + ')',
			} );
		}

		$( document ).on( 'change', '#bpaswc_swatches_panel .bpaswc-colors-repeater--product .bpaswc-color-picker', function () {
			const $repeater = $( this ).closest( '.bpaswc-colors-repeater--product' );
			updateMulticolorPreview( $repeater );
		} );

		// React to swatch type changes: swap the visible table column and
		// (re)initialize color pickers when the Color swatch type is chosen.
		/**
		 * Show the image tip notice when at least one attr card is set to image type.
		 */
		function syncImageTip() {
			const hasImage = $( '.bpaswc-attr-card[data-bpaswc-effective="image"]' ).length > 0;
			$( '[data-bpaswc-tip="image"]' ).toggle( hasImage );
		}

		$( document ).on( 'change', '.bpaswc-attr-type', function () {
			const $select = $( this );
			const $card = $select.closest( '.bpaswc-attr-card' );
			const chosen = $select.val();

			// "Inherit Default" must restore the type the server resolved from the
			// attribute/global settings, not keep whatever was picked last.
			const effective = 'default' === chosen
				? ( $card.attr( 'data-bpaswc-inherited' ) || 'select' )
				: chosen;

			$card.attr( 'data-bpaswc-effective', effective );

			if ( 'color' === effective ) {
				setTimeout( function () {
					initColorPickers( $card );
				}, 30 );
			}

			syncImageTip();
		} );

		// Set initial visibility on page load.
		syncImageTip();

		// Override toggle — show/hide the terms table for button/select types.
		$( document ).on( 'change', '.bpaswc-override-terms-toggle', function () {
			$( this ).closest( '.bpaswc-attr-card' ).toggleClass( 'bpaswc-override-on', $( this ).is( ':checked' ) );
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
	 * WooCommerce opens the General tab by default, so a valid hash (e.g. an
	 * old bookmark to `post.php?post=<id>&action=edit#bpaswc_swatches_panel`)
	 * is turned into a click on the matching tab link. The Swatch Overview
	 * screen no longer appends that hash — its Edit link goes to the product
	 * page as-is. The hash is validated first to avoid building a selector
	 * from arbitrary input.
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

		// Attribute screen: type → multi-color layout visibility.
		initAttributeConfig();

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

}();
/******/ })()
;
//# sourceMappingURL=settings.js.map