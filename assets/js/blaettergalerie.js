/**
 * MSC Diary – Block „Blättergalerie“.
 *
 * Der neueste Eintrag liegt groß oben, ältere Blätter stapeln sich darunter
 * und werden beim Scrollen hochgezogen (Kalenderblock-Effekt). Die Grund-
 * optik stammt aus dem CSS (position: sticky, html.js); dieses Skript liefert
 * die Politur: Fortschritt --p pro Blatt (Schrumpfen beim Überblättern),
 * sanftes Einrasten, Tipp zum Weiterblättern und Tastatur-Fokus.
 *
 * Ohne JavaScript bleibt eine normale, vollwertige Liste (html.no-js).
 *
 * @package MSC_Diary
 */

( function () {
	'use strict';

	var reduceMotion = window.matchMedia
		&& window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/**
	 * Einen Stapel initialisieren.
	 *
	 * @param {HTMLElement} root .msc-bgal-Instanz.
	 */
	function init( root ) {
		if ( root.dataset.bgalInit === '1' ) {
			return;
		}
		root.dataset.bgalInit = '1';

		var viewport = root.querySelector( '[data-viewport]' );
		var track = root.querySelector( '[data-track]' );
		var hint = root.querySelector( '[data-hint]' );

		if ( ! viewport || ! track ) {
			return;
		}

		var sheets = Array.prototype.slice.call( track.querySelectorAll( '[data-sheet]' ) );
		if ( ! sheets.length ) {
			return;
		}

		/* Tastatur: Ansicht fokussierbar machen (Pfeiltasten scrollen nativ). */
		viewport.setAttribute( 'tabindex', '0' );
		viewport.setAttribute( 'role', 'region' );
		if ( hint ) {
			viewport.setAttribute( 'aria-label', hint.textContent.trim() );
		}

		var frame = 0;
		var snapTimer = 0;
		var scrolled = false;

		/**
		 * Fortschritt --p (0–1) je Blatt setzen: 0 = liegt frei, 1 = überblättert.
		 */
		function measure() {
			frame = 0;
			var viewRect = viewport.getBoundingClientRect();
			var current = null;

			sheets.forEach( function ( sheet ) {
				var rect = sheet.getBoundingClientRect();
				var height = rect.height || 1;
				var covered = ( viewRect.top - rect.top ) / height;
				covered = Math.max( 0, Math.min( 1, covered ) );
				sheet.style.setProperty( '--p', covered.toFixed( 4 ) );
				sheet.classList.toggle( 'is-past', covered >= 0.999 );
				if ( covered < 0.5 && ! current ) {
					current = sheet;
				}
			} );

			sheets.forEach( function ( sheet ) {
				sheet.classList.toggle( 'is-current', sheet === current );
			} );
		}

		/**
		 * Sanft zum nächsten freien Blatt blättern (Tipp / aktiviertes Element).
		 *
		 * @param {number} direction 1 = vor, -1 = zurück.
		 */
		function flip( direction ) {
			var viewRect = viewport.getBoundingClientRect();
			var target = null;

			if ( direction > 0 ) {
				for ( var i = 0; i < sheets.length; i++ ) {
					var rect = sheets[ i ].getBoundingClientRect();
					if ( rect.top > viewRect.top + 1 ) {
						target = sheets[ i ];
						break;
					}
				}
			} else {
				for ( var j = sheets.length - 1; j >= 0; j-- ) {
					var rect2 = sheets[ j ].getBoundingClientRect();
					if ( rect2.top < viewRect.top - 1 ) {
						target = sheets[ j ];
						break;
					}
				}
			}

			if ( target ) {
				viewport.scrollTo( {
					top: target.offsetTop - viewport.offsetTop,
					behavior: reduceMotion ? 'auto' : 'smooth',
				} );
			}
		}

		/**
		 * Nach dem Scrollen auf das nächstgelegene Blatt einrasten.
		 */
		function snap() {
			var viewRect = viewport.getBoundingClientRect();
			var best = null;
			var bestDist = Infinity;

			sheets.forEach( function ( sheet ) {
				var rect = sheet.getBoundingClientRect();
				var dist = Math.abs( rect.top - viewRect.top );
				if ( dist < bestDist ) {
					bestDist = dist;
					best = sheet;
				}
			} );

			if ( best && bestDist > 4 ) {
				viewport.scrollTo( {
					top: best.offsetTop - viewport.offsetTop,
					behavior: reduceMotion ? 'auto' : 'smooth',
				} );
			}
		}

		viewport.addEventListener( 'scroll', function () {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( measure );
			}
			if ( hint && ! scrolled ) {
				scrolled = true;
				root.classList.add( 'is-scrolled' );
			}
			window.clearTimeout( snapTimer );
			snapTimer = window.setTimeout( snap, 160 );
		}, { passive: true } );

		/* Tipp auf ein freies Blatt (nicht auf Links/Schaltflächen) blättert weiter. */
		track.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a, button, input, textarea, select, dialog' ) ) {
				return;
			}
			flip( 1 );
		} );

		measure();

		/* Nach dem Laden und bei Größenänderungen neu messen. */
		window.addEventListener( 'load', measure );
		if ( typeof ResizeObserver === 'function' ) {
			var ro = new ResizeObserver( function () {
				if ( ! frame ) {
					frame = window.requestAnimationFrame( measure );
				}
			} );
			ro.observe( viewport );
		}
	}

	function boot() {
		document.querySelectorAll( '.msc-bgal[data-attrs]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
