/**
 * WP Swiper slider edit screen: the Slide info window's Button tab (a slide's
 * button, WP_Swiper_Settings_Button; the fields: WP_Swiper_Admin_Button).
 * A part of admin.js, run by it after slideInfo (see there).
 */
( function ( $ ) {
	'use strict';

	var parts = ( window.wpSwiperEditor = window.wpSwiperEditor || { parts: {} } ).parts;

	parts.slideButton = function ( shared ) {
		// From the parts before this one (shared).
		var i18n = shared.i18n;
		var $modal = shared.$modal;
		var slideInput = shared.slideInput;
		var showFontDevice = shared.showFontDevice;
		var words = $.extend( {}, i18n.iconPicker || {} );

		var $panel = $( '#wp-swiper-modal-panel-button' );
		var DEVICES = [ 'desktop', 'tablet', 'mobile' ];
		var SUFFIX = { desktop: '', tablet: '_tablet', mobile: '_mobile' };
		// Its defaults: WP_Swiper_Settings::button_defaults().
		var DEFAULTS = {
			text: '', url: '', new_tab: false, style: 'filled', shape: 'square',
			size: 'default', size_tablet: '', size_mobile: '', color: '#2271b1', text_color: '#ffffff',
			icon_type: 'none', icon: '', icon_svg: '', icon_image: 0, icon_tint: false, icon_position: 'right',
			icon_size: 16, icon_size_tablet: '', icon_size_mobile: '', icon_gap: 8, icon_gap_tablet: '', icon_gap_mobile: ''
		};
		var RANGES = { icon_size: [ 6, 200 ], icon_gap: [ 0, 100 ] };
		// The button being edited (the window's values until Apply).
		var button = $.extend( {}, DEFAULTS );

		// For the parts before it (called when the window opens and applies).
		shared.openButton = openButton;
		shared.applyButton = applyButton;
		shared.buttonOn = function () {
			return shown( button );
		};
		shared.slideHasButton = function ( $slide ) {
			return shown( readSlide( $slide ) );
		};

		// It shows when it has a text or an icon (WP_Swiper_Settings::button_shown()).
		function shown( values ) {
			return $.trim( values.text || '' ) !== '' ||
				( values.icon_type === 'icon' && !! values.icon_svg ) ||
				( values.icon_type === 'image' && ( parseInt( values.icon_image, 10 ) || 0 ) > 0 );
		}

		function readSlide( $slide ) {
			var value = slideInput( $slide, 'button' ).val();
			var saved = {};
			try {
				saved = value ? JSON.parse( value ) : {};
			} catch ( e ) {
				saved = {};
			}
			return $.extend( {}, DEFAULTS, $.isPlainObject( saved ) ? saved : {} );
		}

		/*
		 * When a field applies (WP Swiper's rule: a setting that does nothing now
		 * is greyed and keeps its value): a new window with a link; Corners but
		 * for an underline.
		 */
		var NEEDS = {
			link: function () {
				return $.trim( button.url ) !== '';
			},
			corners: function () {
				return button.style !== 'underline';
			}
		};

		function applyStates() {
			$panel.find( '[data-needs]' ).each( function () {
				var test = NEEDS[ $( this ).attr( 'data-needs' ) ];
				var on = test ? test() : true;
				$( this ).toggleClass( 'is-disabled', ! on );
				$( this ).find( 'input, select, button, textarea' ).prop( 'disabled', ! on );
			} );
			// The icon's own fields: only for its type (child options may hide).
			$panel.find( '[data-icon-type]' ).each( function () {
				this.hidden = ( ' ' + $( this ).attr( 'data-icon-type' ) + ' ' ).indexOf( ' ' + button.icon_type + ' ' ) === -1;
			} );
		}

		// A kept icon ("width height|path") as SVG; '' for none.
		function iconSvg( value ) {
			var m = /^(\d+) (\d+)\|([MmZzLlHhVvCcSsQqTtAa0-9eE.,\s+-]+)$/.exec( String( value || '' ) );
			return m ? '<svg viewBox="0 0 ' + m[ 1 ] + ' ' + m[ 2 ] + '" aria-hidden="true" focusable="false"><path fill="currentColor" d="' + m[ 3 ] + '"/></svg>' : '';
		}

		function iconName( value ) {
			return String( value || '' ).replace( /^[a-z]+\//, '' ).replace( /-/g, ' ' );
		}

		function showIcon() {
			var $row = $panel.find( '[data-icon-type="icon"]' ).first();
			var svg = iconSvg( button.icon_svg );
			$row.find( '.wp-swiper-button-picker__thumb' ).html( svg );
			$row.find( '.wp-swiper-button-picker__name' ).text( svg ? iconName( button.icon ) : '' );
			$row.find( '.wp-swiper-button-icon-pick' ).text( svg ? words.change : words.choose );
		}

		// The image's thumbnail: from the media library (once loaded, cached by wp.media).
		function showImage() {
			var $row = $panel.find( '[data-icon-type="image"]' ).first();
			var $thumb = $row.find( '.wp-swiper-button-picker__thumb' ).empty();
			var $name = $row.find( '.wp-swiper-button-picker__name' ).text( '' );
			var id = parseInt( button.icon_image, 10 ) || 0;
			$row.find( '.wp-swiper-button-image-pick' ).text( id ? words.change : words.choose );
			if ( ! id || ! window.wp || ! window.wp.media ) {
				return;
			}
			var attachment = window.wp.media.attachment( id );
			var draw = function () {
				if ( ( parseInt( button.icon_image, 10 ) || 0 ) !== id ) {
					return;
				}
				var sizes = attachment.get( 'sizes' ) || {};
				var url = ( sizes.thumbnail || sizes.full || {} ).url || attachment.get( 'url' );
				if ( url ) {
					$thumb.html( $( '<img alt="">' ).attr( 'src', url ) );
				}
				$name.text( attachment.get( 'filename' ) || attachment.get( 'title' ) || '' );
			};
			if ( attachment.get( 'url' ) ) {
				draw();
			} else {
				attachment.fetch().done( draw );
			}
		}

		// Tablet and mobile empty: they show what they take (the larger screen's).
		function syncDevices( $control ) {
			var key = $control.attr( 'data-button-devices' );
			var shown = button[ key ];
			DEVICES.forEach( function ( device ) {
				var $field = $control.find( '.wp-swiper-modal__size-input[data-device="' + device + '"]' );
				var own = button[ key + SUFFIX[ device ] ];
				if ( $field.is( 'input' ) ) {
					$field.attr( 'placeholder', device === 'desktop' ? DEFAULTS[ key ] : shown );
				}
				if ( device !== 'desktop' ) {
					$control.find( '.wp-swiper-devices__btn[data-device="' + device + '"]' ).toggleClass( 'has-value', own !== '' && own !== null );
				}
				shown = own !== '' && own !== null ? own : shown;
			} );
		}

		// The button's values into the fields.
		function draw() {
			$panel.find( '[data-button]' ).each( function () {
				var key = $( this ).attr( 'data-button' );
				if ( this.type === 'checkbox' ) {
					this.checked = !! button[ key ];
				} else {
					$( this ).val( button[ key ] );
				}
			} );
			$panel.find( '[data-button-choice]' ).each( function () {
				var value = button[ $( this ).attr( 'data-button-choice' ) ];
				$( this ).children( '[data-value]' ).each( function () {
					$( this ).attr( 'aria-pressed', $( this ).attr( 'data-value' ) === value ? 'true' : 'false' );
				} );
			} );
			$panel.find( '[data-button-devices]' ).each( function () {
				var $control = $( this );
				var key = $control.attr( 'data-button-devices' );
				DEVICES.forEach( function ( device ) {
					$control.find( '.wp-swiper-modal__size-input[data-device="' + device + '"]' ).val( button[ key + SUFFIX[ device ] ] );
				} );
				showFontDevice( $control, DEVICES.indexOf( shared.currentDevice ) !== -1 ? shared.currentDevice : 'desktop' );
				syncDevices( $control );
			} );
			$panel.find( '[data-button-color]' ).each( function () {
				shared.setPickColor( $( this ).find( '.wp-swiper-color-pick' ), button[ $( this ).attr( 'data-button-color' ) ] );
			} );
			showIcon();
			showImage();
			applyStates();
		}

		function openButton( $slide ) {
			button = readSlide( $slide );
			draw();
		}

		// The window's button into the slide (Apply). Only a slide that has had
		// one gets a value (an untouched one stays empty, as before buttons).
		function applyButton( $slide ) {
			var $input = slideInput( $slide, 'button' );
			var same = JSON.stringify( button ) === JSON.stringify( DEFAULTS );
			if ( same && ! $input.val() ) {
				return;
			}
			$input.val( JSON.stringify( button ) );
		}

		// Typed and ticked fields.
		$panel.on( 'input change', '[data-button]', function () {
			var key = $( this ).attr( 'data-button' );
			button[ key ] = this.type === 'checkbox' ? this.checked : $( this ).val();
			applyStates();
			shared.markTabs();
		} );
		// Pressed buttons.
		$panel.on( 'click', '[data-button-choice] > [data-value]', function () {
			var key = $( this ).closest( '[data-button-choice]' ).attr( 'data-button-choice' );
			button[ key ] = $( this ).attr( 'data-value' );
			$( this ).attr( 'aria-pressed', 'true' ).siblings().attr( 'aria-pressed', 'false' );
			applyStates();
			shared.markTabs();
		} );
		// A value per device (the device icons are the window's: admin-colors.js).
		$panel.on( 'input change', '[data-button-devices] .wp-swiper-modal__size-input', function () {
			var $control = $( this ).closest( '[data-button-devices]' );
			var key = $control.attr( 'data-button-devices' );
			var device = $( this ).attr( 'data-device' );
			var value = $( this ).val();
			if ( RANGES[ key ] ) {
				value = value === '' ? '' : Math.max( RANGES[ key ][ 0 ], Math.min( RANGES[ key ][ 1 ], parseInt( value, 10 ) || 0 ) );
				// Desktop always has one.
				if ( device === 'desktop' && value === '' ) {
					value = DEFAULTS[ key ];
				}
			}
			button[ key + SUFFIX[ device ] ] = value;
			syncDevices( $control );
		} );
		// Fill / border and Text color (Pickr: admin-colors.js says wpSwiperColor).
		$panel.on( 'wpSwiperColor', '[data-button-color] .wp-swiper-color-pick', function () {
			button[ $( this ).closest( '[data-button-color]' ).attr( 'data-button-color' ) ] = shared.pickValue( $( this ) );
		} );

		// The icon's image, from the media library.
		var imageFrame = null;
		$panel.on( 'click', '.wp-swiper-button-image-pick', function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			if ( ! imageFrame ) {
				imageFrame = window.wp.media( {
					title: words.imageTitle,
					button: { text: words.imageButton },
					library: { type: 'image' },
					multiple: false
				} );
				imageFrame.on( 'select', function () {
					var chosen = imageFrame.state().get( 'selection' ).first();
					if ( chosen ) {
						button.icon_image = chosen.get( 'id' );
						showImage();
						shared.markTabs();
					}
				} );
			}
			imageFrame.open();
		} );

		/*
		 * The icon picker (as WP Banner's): a dialog of Font Awesome Free's icons,
		 * the list loaded the first time it opens, searched by name and words, by
		 * style. The button keeps the chosen icon's own SVG.
		 */
		var STYLES = { s: 'solid', r: 'regular', b: 'brands' };
		var LIMIT = 300;
		var iconList = null;
		var iconStyle = '';
		var dialog = null;

		function escapeHtml( text ) {
			return String( text ).replace( /[&<>"']/g, function ( c ) {
				return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', '\'': '&#39;' }[ c ];
			} );
		}

		function iconDialog() {
			if ( dialog ) {
				return dialog;
			}
			dialog = document.createElement( 'dialog' );
			dialog.id = 'wp-swiper-icon-picker';
			dialog.className = 'wp-swiper-icon-picker';
			dialog.setAttribute( 'aria-label', words.title );
			dialog.innerHTML = '<div class="wp-swiper-icon-picker__head">' +
				'<input type="search" class="wp-swiper-icon-picker__search" placeholder="' + escapeHtml( words.search ) + '" aria-label="' + escapeHtml( words.search ) + '">' +
				'<div class="wp-swiper-segmented wp-swiper-icon-picker__styles" role="group">' +
				[ [ '', words.all ], [ 's', words.solid ], [ 'r', words.regular ], [ 'b', words.brands ] ].map( function ( style ) {
					return '<button type="button" class="wp-swiper-segmented__btn" data-icon-style="' + style[ 0 ] + '" aria-pressed="' + ( style[ 0 ] === iconStyle ) + '">' + escapeHtml( style[ 1 ] ) + '</button>';
				} ).join( '' ) +
				'</div><button type="button" class="wp-swiper-modal__close wp-swiper-icon-picker__close" aria-label="' + escapeHtml( words.close ) + '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button></div>' +
				'<div class="wp-swiper-icon-picker__grid" role="listbox"></div><p class="wp-swiper-icon-picker__note"></p>';
			document.body.appendChild( dialog );
			$( dialog ).on( 'input', '.wp-swiper-icon-picker__search', drawIcons );
			$( dialog ).on( 'click', function ( e ) {
				var $target = $( e.target );
				if ( e.target === dialog || $target.closest( '.wp-swiper-icon-picker__close' ).length ) {
					dialog.close();
					return;
				}
				var $style = $target.closest( '[data-icon-style]' );
				if ( $style.length ) {
					iconStyle = $style.attr( 'data-icon-style' );
					$( dialog ).find( '[data-icon-style]' ).each( function () {
						$( this ).attr( 'aria-pressed', $( this ).is( $style ) ? 'true' : 'false' );
					} );
					drawIcons();
					return;
				}
				var $pick = $target.closest( '[data-icon]' );
				if ( $pick.length ) {
					var at = $pick.attr( 'data-icon' ).split( ':' );
					var icon = iconList.icons[ Number( at[ 0 ] ) ];
					var svg = icon && icon[ 3 ][ at[ 1 ] ];
					if ( svg ) {
						button.icon = STYLES[ at[ 1 ] ] + '/' + icon[ 0 ];
						button.icon_svg = svg[ 0 ] + ' ' + svg[ 1 ] + '|' + svg[ 2 ];
						showIcon();
						shared.markTabs();
					}
					dialog.close();
					$panel.find( '.wp-swiper-button-icon-pick' ).trigger( 'focus' );
				}
			} );
			return dialog;
		}

		function drawIcons() {
			var d = iconDialog();
			var $grid = $( d ).find( '.wp-swiper-icon-picker__grid' );
			var $note = $( d ).find( '.wp-swiper-icon-picker__note' );
			if ( ! iconList ) {
				$grid.empty();
				$note.text( words.loading );
				return;
			}
			var search = String( $( d ).find( '.wp-swiper-icon-picker__search' ).val() || '' ).toLowerCase().split( /\s+/ ).filter( Boolean );
			var found = [];
			iconList.icons.forEach( function ( icon, i ) {
				var text = ( icon[ 0 ] + ' ' + icon[ 1 ] + ' ' + icon[ 2 ] ).toLowerCase();
				if ( ! search.every( function ( word ) {
					return text.indexOf( word ) !== -1;
				} ) ) {
					return;
				}
				Object.keys( icon[ 3 ] ).forEach( function ( letter ) {
					if ( ! iconStyle || iconStyle === letter ) {
						found.push( [ i, letter ] );
					}
				} );
			} );
			$grid.html( found.slice( 0, LIMIT ).map( function ( at ) {
				var icon = iconList.icons[ at[ 0 ] ];
				var svg = icon[ 3 ][ at[ 1 ] ];
				var chosen = button.icon === STYLES[ at[ 1 ] ] + '/' + icon[ 0 ];
				return '<button type="button" class="wp-swiper-icon-picker__icon' + ( chosen ? ' is-chosen' : '' ) + '" role="option" aria-selected="' + chosen + '" data-icon="' + at[ 0 ] + ':' + at[ 1 ] + '" title="' + escapeHtml( icon[ 1 ] + ' (' + STYLES[ at[ 1 ] ] + ')' ) + '">' +
					iconSvg( svg[ 0 ] + ' ' + svg[ 1 ] + '|' + svg[ 2 ] ) + '<span class="wp-swiper-icon-picker__label">' + escapeHtml( icon[ 1 ] ) + '</span></button>';
			} ).join( '' ) );
			$note.text( ( found.length > LIMIT ? String( words.first || '' ).replace( '%1$d', LIMIT ).replace( '%2$d', found.length ) + ' ' : ( found.length ? '' : words.none + ' ' ) ) + 'Font Awesome Free ' + iconList.version + '.' );
		}

		$panel.on( 'click', '.wp-swiper-button-icon-pick', function () {
			var d = iconDialog();
			$( d ).find( '.wp-swiper-icon-picker__search' ).val( '' );
			drawIcons();
			d.showModal();
			$( d ).find( '.wp-swiper-icon-picker__search' ).trigger( 'focus' );
			if ( ! iconList && i18n.buttonIcons && i18n.buttonIcons.url ) {
				$.getJSON( i18n.buttonIcons.url + '?ver=' + encodeURIComponent( i18n.buttonIcons.version || '' ) ).done( function ( list ) {
					iconList = list;
					drawIcons();
				} ).fail( function () {
					$( d ).find( '.wp-swiper-icon-picker__note' ).text( words.failed );
				} );
			}
		} );

		// Escape in the picker closes only it (the window's own Escape waits).
		shared.iconPickerOpen = function () {
			return !! ( dialog && dialog.open );
		};
	};
}( jQuery ) );
