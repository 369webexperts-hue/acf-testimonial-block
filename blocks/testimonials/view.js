/**
 * ACF Testimonial Block: carousel behaviour.
 *
 * Vanilla JavaScript, no jQuery, no dependencies.
 *
 * The slider is built on CSS scroll-snap, so it already works as a
 * swipeable list without JavaScript. This script adds:
 *   - Previous / next buttons and dot navigation
 *   - Arrow key support
 *   - Optional autoplay that pauses on hover, on focus, and with the
 *     pause button, and never runs for users who prefer reduced motion
 *   - Correct ARIA state (only the visible slide is exposed to
 *     assistive tech; announcements are off while autoplay runs)
 *
 * Follows the WAI-ARIA Authoring Practices carousel pattern:
 * https://www.w3.org/WAI/ARIA/apg/patterns/carousel/
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function Carousel( root ) {
		this.root = root;
		this.track = root.querySelector( '.atb-carousel__track' );
		this.slides = Array.prototype.slice.call( root.querySelectorAll( '.atb-carousel__slide' ) );
		this.controls = root.querySelector( '.atb-carousel__controls' );
		this.dots = Array.prototype.slice.call( root.querySelectorAll( '[data-atb-dot]' ) );
		this.pauseBtn = root.querySelector( '[data-atb-pause]' );
		this.delay = parseInt( root.getAttribute( 'data-autoplay' ), 10 ) || 0;
		this.index = 0;
		this.timer = null;
		this.userPaused = false; // Set when the visitor presses pause. Hover/focus never override it.
		this.scrollTimer = null;

		if ( this.slides.length < 2 || ! this.controls ) {
			return;
		}

		this.init();
	}

	Carousel.prototype.init = function () {
		var self = this;

		this.root.classList.add( 'is-enhanced' );
		this.controls.hidden = false;

		this.root.querySelector( '[data-atb-prev]' ).addEventListener( 'click', function () {
			self.goTo( self.index - 1 );
		} );

		this.root.querySelector( '[data-atb-next]' ).addEventListener( 'click', function () {
			self.goTo( self.index + 1 );
		} );

		this.dots.forEach( function ( dot ) {
			dot.addEventListener( 'click', function () {
				self.goTo( parseInt( dot.getAttribute( 'data-atb-dot' ), 10 ) );
			} );
		} );

		// Arrow keys work anywhere inside the carousel.
		this.root.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'ArrowLeft' ) {
				event.preventDefault();
				self.goTo( self.index - 1 );
			} else if ( event.key === 'ArrowRight' ) {
				event.preventDefault();
				self.goTo( self.index + 1 );
			}
		} );

		// Keep state in sync when the visitor swipes or scrolls the track.
		this.track.addEventListener( 'scroll', function () {
			window.clearTimeout( self.scrollTimer );
			self.scrollTimer = window.setTimeout( function () {
				var width = self.track.clientWidth || 1;
				var current = Math.round( self.track.scrollLeft / width );
				if ( current !== self.index ) {
					self.index = current;
					self.update();
				}
			}, 80 );
		}, { passive: true } );

		this.setupAutoplay();
		this.update();
	};

	Carousel.prototype.goTo = function ( i ) {
		var total = this.slides.length;

		// Loop around at either end.
		this.index = ( i + total ) % total;

		this.track.scrollTo( {
			left: this.slides[ this.index ].offsetLeft - this.track.offsetLeft,
			behavior: reduceMotion.matches ? 'auto' : 'smooth',
		} );

		this.update();
	};

	Carousel.prototype.update = function () {
		var self = this;

		this.slides.forEach( function ( slide, i ) {
			var active = i === self.index;
			slide.classList.toggle( 'is-active', active );
			// Hide off-screen slides from screen readers and keyboard focus.
			slide.setAttribute( 'aria-hidden', active ? 'false' : 'true' );
			if ( 'inert' in slide ) {
				slide.inert = ! active;
			}
		} );

		this.dots.forEach( function ( dot, i ) {
			if ( i === self.index ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
		} );
	};

	/* ---------- Autoplay ---------- */

	Carousel.prototype.setupAutoplay = function () {
		var self = this;

		if ( ! this.delay || reduceMotion.matches ) {
			if ( this.pauseBtn ) {
				this.pauseBtn.hidden = true;
			}
			return;
		}

		this.pauseBtn.addEventListener( 'click', function () {
			self.userPaused = ! self.userPaused;
			if ( self.userPaused ) {
				self.stop();
			} else {
				self.start();
			}
			self.updatePauseButton();
		} );

		// Pause while the visitor is reading or using the controls.
		this.root.addEventListener( 'mouseenter', function () {
			self.stop();
		} );
		this.root.addEventListener( 'mouseleave', function () {
			self.start();
		} );
		this.root.addEventListener( 'focusin', function () {
			self.stop();
		} );
		this.root.addEventListener( 'focusout', function ( event ) {
			if ( ! self.root.contains( event.relatedTarget ) ) {
				self.start();
			}
		} );

		// Stop if the visitor turns on reduced motion while the page is open.
		reduceMotion.addEventListener && reduceMotion.addEventListener( 'change', function () {
			if ( reduceMotion.matches ) {
				self.userPaused = true;
				self.stop();
				self.updatePauseButton();
			}
		} );

		this.start();
		this.updatePauseButton();
	};

	Carousel.prototype.start = function () {
		var self = this;

		if ( this.userPaused || ! this.delay ) {
			return;
		}

		window.clearInterval( this.timer );
		// Don't announce every automatic slide change to screen readers.
		this.track.setAttribute( 'aria-live', 'off' );
		this.timer = window.setInterval( function () {
			self.goTo( self.index + 1 );
		}, this.delay );
	};

	Carousel.prototype.stop = function () {
		window.clearInterval( this.timer );
		this.timer = null;
		this.track.setAttribute( 'aria-live', 'polite' );
	};

	Carousel.prototype.updatePauseButton = function () {
		var label = this.userPaused
			? this.pauseBtn.getAttribute( 'data-label-play' )
			: this.pauseBtn.getAttribute( 'data-label-pause' );

		this.pauseBtn.classList.toggle( 'is-paused', this.userPaused );
		this.pauseBtn.querySelector( '.atb-sr-only' ).textContent = label;
	};

	/* ---------- Boot ---------- */

	function boot() {
		var carousels = document.querySelectorAll( '[data-atb-carousel]' );
		Array.prototype.forEach.call( carousels, function ( el ) {
			if ( ! el.atbCarousel ) {
				el.atbCarousel = new Carousel( el );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
