/**
 * WP Swiper, the Lanes effect: rows or columns of photos, each moving on its
 * own in a loop at an even speed (every other one the other way), the whole
 * of them turned by the Tilt. Loaded only where Lanes are shown
 * (WP_Swiper_Render::enqueue_lanes()), after frontend.js, which calls
 * window.wpSwiperLanes() for each (init()). No Swiper: the lightbox loads it
 * when it first opens.
 *
 * The photos wait in a <template> (render: trait-wp-swiper-render-lanes.php).
 * For the device in view they are shared out among the lanes, and each
 * lane's set is repeated along its track as often as it takes to fill the
 * lane and one set more. The track moves by one set's length and starts
 * over, where the next copy stands exactly where the first one was: no jump.
 * Every size is worked out here (inline), again whenever the block resizes.
 */
( function () {
	'use strict';

	var shared = window.wpSwiperShared;
	if ( ! shared ) {
		return;
	}

	var REDUCED = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );

	/**
	 * @param {Element} el     The .wp-swiper-lanes block.
	 * @param {Object}  config { columns, count, gap, tilt (per device), speed,
	 *                         reverse, alternate, pause, ratio (0: each photo's
	 *                         own), fill (false or per device), lightbox (false
	 *                         or { radius }) }.
	 * @return {Object|null} { layout() } (anew, whatever was there).
	 */
	function lanes( el, config ) {
		var root = el.parentNode;
		var stage = el.querySelector( '.wp-swiper-lanes__stage' );
		var pool = el.querySelector( 'template.wp-swiper-lanes__pool' );
		if ( ! stage || ! pool ) {
			return null;
		}
		var slides = [].slice.call( pool.content.children );
		if ( ! slides.length ) {
			return null;
		}
		// A background: moved into its block before it is measured.
		shared.background( root );

		var columns = !! config.columns;
		var speed = Math.max( 5, Number( config.speed ) || 40 );
		// Each lane: { animation, duration } (no animation with reduced motion).
		var moves = [];
		var last = '';
		var hovered = false;
		var inView = true;
		var viewing = false;

		// Width / height of a photo: the set proportions, else its own.
		function ratioOf( slide ) {
			if ( Number( config.ratio ) > 0 ) {
				return Number( config.ratio );
			}
			// render_slide()'s style="--wp-swiper-img-ratio:1.5;…" (read as text:
			// the <template>'s nodes are not on the page).
			var own = /--wp-swiper-img-ratio:\s*([\d.]+)/.exec( slide.getAttribute( 'style' ) || '' );
			return own && Number( own[ 1 ] ) > 0 ? Number( own[ 1 ] ) : 1;
		}

		// A photo's length along a lane `thick` px across it.
		function lengthOf( slide, thick ) {
			return columns ? thick / ratioOf( slide ) : thick * ratioOf( slide );
		}

		/*
		 * Which photos each lane shows (slide indexes): every lane its own, in
		 * turn, while each lane's are enough to fill it (`along` px, `thick`
		 * across) so that none shows twice in view; else every lane all of
		 * them, each starting further on, so that neighbours do not show the
		 * same ones side by side. Counted from the first lane in view (`extra`
		 * more lanes lie past the block's edges on each side for a tilt),
		 * which starts at the first photo.
		 */
		function share( total, extra, along, thick ) {
			var count = slides.length;
			var own = [];
			var enough = true;
			var lane;
			var i;
			for ( lane = 0; lane < total; lane++ ) {
				var nth = ( ( lane - extra ) % total + total ) % total;
				var list = [];
				var length = 0;
				for ( i = nth; i < count; i += total ) {
					list.push( i );
					length += lengthOf( slides[ i ], thick );
				}
				enough = enough && list.length > 0 && length >= along;
				own.push( list );
			}
			if ( enough ) {
				return own;
			}
			var all = [];
			for ( lane = 0; lane < total; lane++ ) {
				var start = Math.floor( ( ( lane - extra ) % total + total ) % total * count / total );
				var turn = [];
				for ( i = 0; i < count; i++ ) {
					turn.push( ( start + i ) % count );
				}
				all.push( turn );
			}
			return all;
		}

		// A photo for a lane, `thick` px across it; copies after the first set
		// are left to the eye only (no screen reader reads them, no Tab stops on them).
		function item( index, thick, copy ) {
			var node = document.importNode( slides[ index ], true );
			var length = lengthOf( slides[ index ], thick );
			node.style.width = ( columns ? thick : length ) + 'px';
			node.style.height = ( columns ? length : thick ) + 'px';
			// The file that fits the photo as drawn (cropped to fill its box).
			var img = node.querySelector( 'img.wp-swiper__image' );
			if ( img ) {
				var own = img.getAttribute( 'width' ) / img.getAttribute( 'height' ) || 1;
				var width = columns ? thick : length;
				var height = columns ? length : thick;
				img.setAttribute( 'sizes', Math.ceil( Math.max( width, height * own ) ) + 'px' );
			}
			if ( copy ) {
				node.setAttribute( 'aria-hidden', 'true' );
				[].forEach.call( node.querySelectorAll( 'a' ), function ( link ) {
					link.setAttribute( 'tabindex', '-1' );
				} );
			}
			return node;
		}

		function stopped() {
			return hovered || ! inView || viewing;
		}

		// Every lane stopped or going, as it should be now.
		function sync() {
			moves.forEach( function ( move ) {
				if ( ! move.animation ) {
					return;
				}
				if ( stopped() ) {
					move.animation.pause();
				} else {
					move.animation.play();
				}
			} );
		}

		/*
		 * A track moving by one set's `length` (px) and over again, at the
		 * speed; `back`: the other way. `progress`: how far into the loop it
		 * starts (0..1, where the lane was before a new layout).
		 */
		function move( track, length, back, progress ) {
			var duration = Math.max( 1, length / speed * 1000 );
			if ( REDUCED || ! track.animate ) {
				return { animation: null, duration: duration };
			}
			var axis = columns ? 'translate3d(0,' : 'translate3d(';
			var end = columns ? 'px,0)' : 'px,0,0)';
			var from = back ? -length : 0;
			var to = back ? 0 : -length;
			var animation = track.animate(
				[ { transform: axis + from + end }, { transform: axis + to + end } ],
				{ duration: duration, iterations: Infinity, easing: 'linear' }
			);
			animation.currentTime = ( progress % 1 ) * duration;
			if ( stopped() ) {
				animation.pause();
			}
			return { animation: animation, duration: duration };
		}

		// Height "Auto" on the device in view: the block fills its column (as a slider does).
		function fitHeight() {
			if ( ! config.fill ) {
				return;
			}
			var on = shared.fills( config );
			root.classList.toggle( 'wp-swiper--fill', on );
			if ( on ) {
				shared.fillHeight( root, true, 0 );
			} else {
				root.style.height = '';
			}
		}

		/*
		 * The lanes for the block's size and the device in view: as many as set
		 * share the block across (rows its height, columns its width), each as
		 * thick as that leaves; the stage, turned by the tilt, as large as the
		 * block's box seen from its own axes (so no corner of the block is left
		 * empty), with as many more lanes on each side as that takes.
		 */
		function layout( force ) {
			fitHeight();
			var width = el.clientWidth;
			var height = el.clientHeight;
			if ( ! width || ! height ) {
				return;
			}
			var device = shared.device();
			var key = [ device, width, height ].join( '|' );
			if ( key === last && ! force ) {
				return;
			}
			last = key;

			var count = Math.max( 1, Number( config.count[ device ] ) || 1 );
			var gap = Math.max( 0, Number( config.gap[ device ] ) || 0 );
			var tilt = Number( config.tilt[ device ] ) || 0;
			var angle = Math.abs( tilt ) * Math.PI / 180;
			var coverWidth = width * Math.cos( angle ) + height * Math.sin( angle );
			var coverHeight = width * Math.sin( angle ) + height * Math.cos( angle );
			var across = columns ? width : height;
			var coverAcross = columns ? coverWidth : coverHeight;
			var along = columns ? coverHeight : coverWidth;
			var thick = Math.max( 1, ( across - gap * ( count - 1 ) ) / count );
			var total = count;
			while ( total * thick + ( total - 1 ) * gap < coverAcross - 0.5 ) {
				total += 2;
			}
			var extra = ( total - count ) / 2;
			var size = total * thick + ( total - 1 ) * gap;

			// Where each lane was in its loop: it goes on from there.
			var progress = moves.map( function ( done ) {
				var at = done.animation ? Number( done.animation.currentTime ) || 0 : 0;
				if ( done.animation ) {
					done.animation.cancel();
				}
				return at / done.duration;
			} );
			moves = [];
			stage.textContent = '';
			stage.style.width = ( columns ? size : along ) + 'px';
			stage.style.height = ( columns ? along : size ) + 'px';
			stage.style.gap = gap + 'px';
			stage.style.transform = 'translate(-50%, -50%) rotate(' + tilt + 'deg)';

			share( total, extra, along, thick ).forEach( function ( list, lane ) {
				var row = document.createElement( 'div' );
				row.className = 'wp-swiper-lanes__lane';
				row.style[ columns ? 'width' : 'height' ] = thick + 'px';
				var track = document.createElement( 'div' );
				track.className = 'wp-swiper-lanes__track';
				track.style.gap = gap + 'px';
				// One set: its photos, each followed by a gap (the last one's leads
				// to the next copy).
				var length = 0;
				list.forEach( function ( index ) {
					length += lengthOf( slides[ index ], thick ) + gap;
				} );
				var copies = Math.max( 2, Math.ceil( along / length ) + 1 );
				for ( var copy = 0; copy < copies; copy++ ) {
					list.forEach( function ( index ) {
						track.appendChild( item( index, thick, copy > 0 ) );
					} );
				}
				row.appendChild( track );
				stage.appendChild( row );
				// The first lane in view as set, its neighbours the other way.
				var odd = ( ( lane - extra ) % 2 + 2 ) % 2 === 1;
				var back = !! config.reverse !== ( !! config.alternate && odd );
				moves.push( move( track, length, back, progress[ lane ] || 0 ) );
			} );
		}

		var queued = false;
		function relayout() {
			if ( queued ) {
				return;
			}
			queued = true;
			requestAnimationFrame( function () {
				queued = false;
				layout( false );
			} );
		}

		layout( true );
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( relayout ).observe( el );
		}
		window.addEventListener( 'resize', relayout );
		if ( config.fill ) {
			window.addEventListener( 'load', relayout );
			shared.watchNeighbours( root, relayout );
		}

		// Out of sight: still (no work for nothing).
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				inView = entries[ entries.length - 1 ].isIntersecting;
				sync();
			} ).observe( el );
		}

		// Pause on hover: every lane stops where it is.
		if ( config.pause ) {
			el.addEventListener( 'mouseenter', function () {
				hovered = true;
				sync();
			} );
			el.addEventListener( 'mouseleave', function () {
				hovered = false;
				sync();
			} );
		}

		// Lightbox: a click on a photo opens it, the others in slide order beside
		// it (each once, whatever copy was clicked); the lanes wait meanwhile.
		if ( config.lightbox ) {
			el.addEventListener( 'click', function ( e ) {
				var slide = e.target.closest( '.swiper-slide' );
				if ( ! slide || ! el.contains( slide ) || e.defaultPrevented || e.target.closest( '.wp-swiper__link' ) || ! slide.matches( shared.LIGHTBOX_SHOWN ) ) {
					return;
				}
				e.preventDefault();
				var real = Number( slide.getAttribute( 'data-wp-swiper-index' ) );
				var items = [];
				var start = 0;
				slides.forEach( function ( node ) {
					if ( ! node.matches( shared.LIGHTBOX_SHOWN ) ) {
						return;
					}
					var index = Number( node.getAttribute( 'data-wp-swiper-index' ) );
					if ( index === real ) {
						start = items.length;
					}
					items.push( shared.lightboxItem( node, index, '' ) );
				} );
				viewing = true;
				sync();
				shared.openLightbox( items, start, function () {
					viewing = false;
					sync();
				}, { radius: config.lightbox.radius, thumbRadius: false, thumbs: false } );
			} );
		}

		requestAnimationFrame( function () {
			root.classList.add( 'wp-swiper--ready' );
		} );

		return {
			layout: function () {
				layout( true );
			}
		};
	}

	window.wpSwiperLanes = lanes;
	// frontend.js already ran (this file came later, say added by a page
	// builder): the Lanes now. Those set up already are left as they are.
	if ( document.readyState !== 'loading' && window.wpSwiperInit ) {
		window.wpSwiperInit();
	}
}() );
