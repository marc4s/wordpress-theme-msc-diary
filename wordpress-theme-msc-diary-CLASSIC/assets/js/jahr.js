/**
 * MSC Diary – Ansicht „Kalender“ (Jahresübersicht, [msc_jahr]).
 * Die Wurzel trägt data-block="jahr". Drei Dinge hängen hier dran:
 *
 * 1. Vor/Heute/Zurück (echte Links mit ?jahr=…) holen das neue Jahr per
 *    REST (Route /jahr) und ersetzen den Block im DOM. Ohne JavaScript
 *    funktioniert der Link als Fallback.
 * 2. Die Jahres-Auswahl (Jahre mit Einträgen, JavaScript-only wie die
 *    Datums-Wahl im Zeitraum-Steuerelement): Klick auf die Jahreszahl
 *    öffnet das Popover, ein Klick auf ein Jahr lädt es per REST.
 * 3. Tastatur: ←/→ blättern Jahre, T springt zum aktuellen Jahr — nur,
 *    wenn kein Kalenderblatt auf der Seite liegt (dessen Kürzel haben
 *    dort Vorrang).
 *
 * @package MSC_Diary
 */

( function () {
	'use strict';

	var request = window.mscDiaryRequest;

	var ROOTS = '.msc-jahr[data-attrs]';

	/**
	 * Ist das Element die Wurzel der Jahres-Ansicht?
	 *
	 * @param {Element} element Zu prüfendes Element.
	 * @return {boolean}
	 */
	function isJahrRoot( element ) {
		return !! element && element.classList.contains( 'msc-jahr' );
	}

	/**
	 * REST-HTML als Element einsetzen und das alte Wurzelelement ersetzen.
	 *
	 * @param {HTMLElement} oldRoot Alte Block-Instanz.
	 * @param {string}      html    Vollständiges Block-HTML aus der Antwort.
	 * @return {HTMLElement|null} Neue Instanz.
	 */
	function replaceRoot( oldRoot, html ) {
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html.trim();
		var fresh = tpl.content ? tpl.content.firstElementChild : null;
		if ( ! isJahrRoot( fresh ) ) {
			return null;
		}
		oldRoot.replaceWith( fresh );
		return fresh;
	}

	/**
	 * URL auf den aktuellen Stand bringen (Verlaufseintrag).
	 *
	 * @param {HTMLElement} root Frische Block-Instanz (data-year).
	 */
	function pushState( root ) {
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'jahr', root.getAttribute( 'data-year' ) || '' );
			url.searchParams.delete( 'kalendertag' );
			url.hash = root.id;
			window.history.pushState( { mscJahr: root.getAttribute( 'data-year' ) || '' }, '', url );
		} catch ( err ) {
			/* URL-API nicht verfügbar – Verlauf einfach nicht pflegen. */
		}
	}

	/**
	 * Jahreszahl aus einem Link heraussuchen (?jahr=…).
	 *
	 * @param {string} href Link-Ziel.
	 * @return {string} 'YYYY' oder ''.
	 */
	function yearFromHref( href ) {
		var year = String( href || '' ).replace( /^.*[?&]jahr=(\d{4}).*$/, '$1' );
		return /^\d{4}$/.test( year ) ? year : '';
	}

	/**
	 * Offene Jahres-Auswahl schließen (ein globaler Listener für alle
	 * Instanzen; Klicks auf die Jahreszahl oder im Popover selbst
	 * schließen nicht).
	 */
	var pickersWired = false;

	function watchPickers() {
		if ( pickersWired ) {
			return;
		}
		pickersWired = true;

		document.addEventListener( 'click', function ( event ) {
			document.querySelectorAll( '.msc-jahr__picker:not([hidden])' ).forEach( function ( openPicker ) {
				var wrap = openPicker.closest( '.msc-jahr__labelwrap' );
				if ( wrap && wrap.contains( event.target ) ) {
					return;
				}
				openPicker.hidden = true;
				var btn = wrap ? wrap.querySelector( '[data-yearbtn]' ) : null;
				if ( btn ) {
					btn.setAttribute( 'aria-expanded', 'false' );
				}
			} );
		} );
	}

	/**
	 * Ein Jahres-Kalender initialisieren.
	 *
	 * @param {HTMLElement} root .msc-jahr-Instanz.
	 */
	function init( root ) {
		if ( root.dataset.jahrInit === '1' ) {
			return;
		}
		root.dataset.jahrInit = '1';

		var busy = false;

		/**
		 * Jahr laden: REST-Austausch der Wurzel, Verlauf pflegen. Fällt auf
		 * normale Navigation zurück (fallbackHref), wenn keine REST-
		 * Verbindung besteht.
		 *
		 * @param {string} year         Jahreszahl 'YYYY'.
		 * @param {string} fallbackHref URL für den Fallback ohne REST.
		 */
		function exchange( year, fallbackHref ) {
			if ( '' === year || busy ) {
				return;
			}
			if ( typeof request !== 'function' ) {
				if ( fallbackHref ) {
					window.location.href = fallbackHref;
				}
				return;
			}

			busy = true;
			root.classList.add( 'is-loading' );
			root.setAttribute( 'aria-busy', 'true' );

			request( '/jahr', {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				jahr: year,
			} ).then( function ( data ) {
				var fresh = replaceRoot( root, data.html );
				if ( ! fresh ) {
					window.location.href = fallbackHref || window.location.href;
					return;
				}
				pushState( fresh );
				init( fresh );
			} ).catch( function () {
				/* Fallback: normale Navigation statt AJAX. */
				if ( fallbackHref ) {
					window.location.href = fallbackHref;
				}
			} ).finally( function () {
				busy = false;
				root.classList.remove( 'is-loading' );
				root.removeAttribute( 'aria-busy' );
			} );
		}

		/* Jahres-Auswahl öffnen/schließen. */
		var yearbtn = root.querySelector( '[data-yearbtn]' );
		var picker = root.querySelector( '.msc-jahr__picker' );

		function closePicker() {
			if ( ! picker || picker.hidden ) {
				return;
			}
			picker.hidden = true;
			if ( yearbtn ) {
				yearbtn.setAttribute( 'aria-expanded', 'false' );
			}
		}

		if ( yearbtn && picker ) {
			yearbtn.addEventListener( 'click', function () {
				if ( picker.hidden ) {
					picker.hidden = false;
					yearbtn.setAttribute( 'aria-expanded', 'true' );
					var active = picker.querySelector( '.msc-jahr__pickeryearbtn.is-active' ) || picker.querySelector( '.msc-jahr__pickeryearbtn' );
					if ( active ) {
						active.focus();
					}
				} else {
					closePicker();
					yearbtn.focus();
				}
			} );

			picker.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key && ! picker.hidden ) {
					event.stopPropagation();
					closePicker();
					yearbtn.focus();
				}
			} );

			watchPickers();
		}

		/* Klick-Delegation: Vor/Heute/Zurück, Jahre in der Auswahl. */
		root.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '[data-nav], [data-year]' );
			if ( ! trigger || ! root.contains( trigger ) ) {
				return;
			}
			/* Platzhalter ohne Ziel (Editor-Vorschau, Zukunftssperre) ignorieren. */
			if ( 'A' !== trigger.tagName || ! trigger.getAttribute( 'href' ) ) {
				return;
			}

			var year = trigger.hasAttribute( 'data-year' )
				? ( trigger.getAttribute( 'data-year' ) || '' )
				: yearFromHref( trigger.getAttribute( 'href' ) );
			if ( '' === year ) {
				return;
			}

			event.preventDefault();
			closePicker();
			exchange( year, trigger.href );
		} );
	}

	/**
	 * Steht der Fokus in einem Eingabefeld? Dann Tastenkürzel nicht abfangen.
	 *
	 * @param {Element|null} target Aktives Element.
	 * @return {boolean}
	 */
	function isTypingTarget( target ) {
		if ( ! target ) {
			return false;
		}
		var tag = ( target.tagName || '' ).toLowerCase();
		return 'input' === tag || 'textarea' === tag || 'select' === tag || true === target.isContentEditable;
	}

	/**
	 * Tastaturnavigation: ←/→ blättert Jahre, T springt zum aktuellen.
	 * Gilt nur, wenn kein Kalenderblatt auf der Seite liegt — dessen
	 * Kürzel haben dort Vorrang (dieselbe Regel wie in ansichten.js).
	 */
	document.addEventListener( 'keydown', function ( event ) {
		if ( event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey ) {
			return;
		}
		var key = event.key;
		if ( 'ArrowLeft' !== key && 'ArrowRight' !== key && 't' !== key && 'T' !== key ) {
			return;
		}
		if ( document.querySelector( 'dialog.msc-lightbox[open]' ) ) {
			return;
		}
		if ( document.querySelector( '.msc-kal[data-attrs]' ) ) {
			return;
		}

		var roots = document.querySelectorAll( ROOTS + '[data-year]' );
		if ( ! roots.length ) {
			return;
		}
		var active = document.activeElement;
		if ( isTypingTarget( active ) ) {
			return;
		}
		var root = null;
		Array.prototype.some.call( roots, function ( instance ) {
			if ( active && instance.contains( active ) ) {
				root = instance;
				return true;
			}
			return false;
		} );
		if ( ! root ) {
			root = roots[ 0 ];
		}
		if ( root.classList.contains( 'is-loading' ) ) {
			return;
		}

		var nav = root.querySelector(
			't' === key || 'T' === key
				? '[data-nav="today"]'
				: ( 'ArrowLeft' === key ? '[data-nav="prev"]' : '[data-nav="next"]' )
		);
		if ( ! nav || 'A' !== nav.tagName ) {
			return;
		}
		if ( 't' === key || 'T' === key ) {
			if ( nav.classList.contains( 'is-hidden' ) ) {
				return;
			}
		}
		event.preventDefault();
		nav.click();
	} );

	/**
	 * Vor-/Zurück-Navigation: Zustand aus der URL holen und Jahr neu laden.
	 */
	window.addEventListener( 'popstate', function () {
		var roots = document.querySelectorAll( ROOTS + '[data-year]' );
		if ( ! roots.length ) {
			return;
		}
		var year = '';
		try {
			year = new URLSearchParams( window.location.search ).get( 'jahr' ) || '';
		} catch ( err ) {
			return;
		}
		if ( ! year ) {
			return;
		}
		Array.prototype.forEach.call( roots, function ( root ) {
			if ( typeof request !== 'function' ) {
				return;
			}
			root.classList.add( 'is-loading' );
			root.setAttribute( 'aria-busy', 'true' );
			request( '/jahr', {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				jahr: year,
			} ).then( function ( data ) {
				var fresh = replaceRoot( root, data.html );
				if ( fresh ) {
					init( fresh );
				}
			} ).catch( function () {
				window.location.reload();
			} ).finally( function () {
				root.classList.remove( 'is-loading' );
				root.removeAttribute( 'aria-busy' );
			} );
		} );
	} );

	function boot() {
		document.querySelectorAll( ROOTS ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
