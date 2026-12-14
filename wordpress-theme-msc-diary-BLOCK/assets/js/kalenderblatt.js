/**
 * MSC Diary – Block „Kalenderblatt“.
 *
 * Zeitraum-Wechsel ohne Seitenwechsel: Klicks auf die Schaltflächen holen
 * den neuen Zeitraum per REST und ersetzen das Blatt im DOM. Ohne
 * JavaScript funktionieren die Schaltflächen als normale Links
 * (?kalender=…). Bei REST-Fehlern greift der Link als Fallback.
 *
 * @package MSC_Diary
 */

( function () {
	'use strict';

	var request = window.mscDiaryRequest;
	if ( typeof request !== 'function' ) {
		return;
	}

	/**
	 * Lande-Seite nach einem Zeiträume-Übersprung: -1 = rückwärts gesprungen,
	 * dann öffnet der neue Zeitraum auf seinem letzten Blatt; 0 = vorwärts
	 * bzw. normal (erstes Blatt, Verhalten wie bisher).
	 */
	var periodLanding = 0;

	/**
	 * REST-HTML als Element einsetzen und das alte Wurzelelement ersetzen.
	 *
	 * @param {HTMLElement} oldRoot Alte .msc-kal-Instanz.
	 * @param {string}      html    Vollständiges Block-HTML aus der Antwort.
	 * @return {HTMLElement|null} Neue Instanz.
	 */
	function replaceRoot( oldRoot, html ) {
		var tpl = document.createElement( 'template' );
		tpl.innerHTML = html.trim();
		var fresh = tpl.content ? tpl.content.firstElementChild : null;
		if ( ! fresh || ! fresh.classList.contains( 'msc-kal' ) ) {
			return null;
		}
		oldRoot.replaceWith( fresh );
		return fresh;
	}

	/**
	 * URL-Angabe auf den neuen Zeitraum setzen (Verlaufseintrag).
	 *
	 * @param {string} period Periode, z. B. 2026-12.
	 * @param {string} uid    Neue Block-ID für den Anker.
	 */
	function pushState( period, uid ) {
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'kalender', period );
			url.hash = uid;
			window.history.pushState( { mscKalender: period }, '', url );
		} catch ( err ) {
			/* URL-API nicht verfügbar – Verlauf einfach nicht pflegen. */
		}
	}

	/**
	 * Blatt nach einem Moduswechsel in den Blick nehmen.
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 */
	function reveal( root ) {
		var rect = root.getBoundingClientRect();
		if ( rect.top < 0 || rect.top > window.innerHeight * 0.5 ) {
			root.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	}

	/**
	 * Modus aus einer Periode ableiten (2026-W50 / 2026-12 / 2026-Q4).
	 *
	 * @param {string} period Periode.
	 * @return {string} 'week' | 'month' | 'quarter' | ''.
	 */
	function modeFromPeriod( period ) {
		if ( /-W\d{1,2}$/i.test( period ) ) {
			return 'week';
		}
		if ( /-Q\d$/i.test( period ) ) {
			return 'quarter';
		}
		if ( /^\d{4}-\d{2}$/.test( period ) ) {
			return 'month';
		}
		return '';
	}

	/**
	 * Tages-Abschnitte des Blattes in Buch-Reihenfolge.
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 * @return {HTMLElement[]}
	 */
	function bookDays( root ) {
		var days = Array.prototype.slice.call( root.querySelectorAll( '.msc-kal__day' ) );
		days.sort( function ( a, b ) {
			var ai = parseInt( a.getAttribute( 'data-book-index' ), 10 );
			var bi = parseInt( b.getAttribute( 'data-book-index' ), 10 );
			if ( isNaN( ai ) && isNaN( bi ) ) {
				return 0;
			}
			if ( isNaN( ai ) ) {
				return 1;
			}
			if ( isNaN( bi ) ) {
				return -1;
			}
			return ai - bi;
		} );
		return days;
	}

	/**
	 * Umblätter-Tasten und Bild-Pfeile der offenen Seite pflegen: Sie
	 * stehen immer an derselben Stelle. Am ersten Tag schaltet „Zurück“ in
	 * den vorigen Zeitraum, am letzten Tag „Vor“ in den nächsten — sofern
	 * dieser Zeitraum existiert (Zukunftssperre: Taste dann deaktiviert).
	 * Tooltips zeigen das Kürzel.
	 *
	 * @param {HTMLElement} root  Block-Instanz.
	 * @param {HTMLElement} day   Offene Seite.
	 * @param {number}      index Index der offenen Seite.
	 * @param {number}      count Seitenzahl.
	 */
	function updatePageButtons( root, day, index, count ) {
		var canPrev = !! root.querySelector( '[data-nav="prev"]' );
		var canNext = !! root.querySelector( '[data-nav="next"]' );

		var prev = day.querySelector( '.msc-kal__pagebtn--prev' );
		if ( prev ) {
			var toPeriod = 0 === index;
			prev.disabled = toPeriod && ! canPrev;
			var prevLabel = toPeriod ? 'Vorigen Zeitraum aufschlagen' : 'Vorigen Tag aufschlagen';
			prev.setAttribute( 'aria-label', prevLabel );
			prev.title = prevLabel + ' (←)';
		}

		var next = day.querySelector( '.msc-kal__pagebtn--next' );
		if ( next ) {
			var toNext = count - 1 === index;
			next.disabled = toNext && ! canNext;
			var nextLabel = toNext ? 'Nächsten Zeitraum aufschlagen' : 'Nächsten Tag aufschlagen';
			next.setAttribute( 'aria-label', nextLabel );
			next.title = nextLabel + ' (→)';
		}

		/* Pfeile am Hauptbild: gleiche Randlogik, eigenes Vokabular. */
		var mediaPrev = day.querySelector( '.msc-kal__medianavbtn--prev' );
		if ( mediaPrev ) {
			var mediaToPeriod = 0 === index;
			mediaPrev.disabled = mediaToPeriod && ! canPrev;
			var mediaPrevLabel = mediaToPeriod ? 'Vorigen Zeitraum aufschlagen' : 'Voriger Beitrag';
			mediaPrev.setAttribute( 'aria-label', mediaPrevLabel );
			mediaPrev.title = mediaPrevLabel;
		}

		var mediaNext = day.querySelector( '.msc-kal__medianavbtn--next' );
		if ( mediaNext ) {
			var mediaToNext = count - 1 === index;
			mediaNext.disabled = mediaToNext && ! canNext;
			var mediaNextLabel = mediaToNext ? 'Nächsten Zeitraum aufschlagen' : 'Nächster Beitrag';
			mediaNext.setAttribute( 'aria-label', mediaNextLabel );
			mediaNext.title = mediaNextLabel;
		}
	}

	/**
	 * Bilder einer verdeckten Seite ausblenden: Quellen wandern in
	 * data-Attribute. Die Bildfläche bleibt durch aspect-ratio und die
	 * width/height-Angaben stabil, lazy geladene Bilder werden so nur für
	 * tatsächlich aufgeschlagene Seiten geholt.
	 *
	 * @param {HTMLElement} day Tages-Seite.
	 */
	function stripPageMedia( day ) {
		day.querySelectorAll( '.msc-kal__pagecontent img' ).forEach( function ( img ) {
			if ( img.hasAttribute( 'data-msc-src' ) ) {
				return;
			}
			[ 'src', 'srcset', 'sizes' ].forEach( function ( attr ) {
				var value = img.getAttribute( attr );
				if ( value !== null ) {
					img.setAttribute( 'data-msc-' + attr, value );
					img.removeAttribute( attr );
				}
			} );
		} );
	}

	/**
	 * Bilder einer aufgeschlagenen Seite wieder einsetzen (stehen in der
	 * Regel bereits im Browser-Cache).
	 *
	 * @param {HTMLElement} day Tages-Seite.
	 */
	function restorePageMedia( day ) {
		day.querySelectorAll( '.msc-kal__pagecontent img' ).forEach( function ( img ) {
			[ 'src', 'srcset', 'sizes' ].forEach( function ( attr ) {
				var key = 'data-msc-' + attr;
				if ( img.hasAttribute( key ) ) {
					img.setAttribute( attr, img.getAttribute( key ) );
					img.removeAttribute( key );
				}
			} );
		} );
	}

	/**
	 * Seite im Buch öffnen: Ein Tag sichtbar, die übrigen Tages-Seiten
	 * liegen unsichtbar übereinander in derselben Zelle (das Blatt bleibt
	 * so hoch wie die höchste Seite — die Umblätter-Tasten stehen damit
	 * auf jedem Blatt an gleicher Stelle). Ihre Mini-Seiten-Schaltflächen
	 * sortieren sich in die Spalten davor bzw. danach ein.
	 *
	 * @param {HTMLElement} root  Block-Instanz.
	 * @param {number}      index Index des zu öffnenden Tages.
	 * @param {boolean}     focus Offenen Tag fokussieren (nach dem Umblättern).
	 */
	function setBookPage( root, index, focus ) {
		var days = bookDays( root );
		if ( ! days.length ) {
			return;
		}
		index = Math.max( 0, Math.min( days.length - 1, index ) );

		var slots = {
			before: root.querySelector( '.msc-kal__bookside--before' ),
			after: root.querySelector( '.msc-kal__bookside--after' ),
		};

		days.forEach( function ( day, i ) {
			var open = i === index;
			day.classList.toggle( 'is-open', open );

			if ( open ) {
				day.setAttribute( 'tabindex', '-1' );
				day.removeAttribute( 'aria-hidden' );
				restorePageMedia( day );
				updatePageButtons( root, day, index, days.length );
				if ( focus && typeof day.focus === 'function' ) {
					day.focus( { preventScroll: true } );
				}
			} else {
				day.removeAttribute( 'tabindex' );
				day.setAttribute( 'aria-hidden', 'true' );
				stripPageMedia( day );
			}

			/* Mini-Seiten-Schaltfläche einsortieren — sie bleibt immer im
			 * DOM (sonst findet sie der nächste Durchgang nicht); die der
			 * offenen Seite ist nur ausgeblendet. */
			var face = root.querySelector( '.msc-kal__pageface[data-book-index="' + i + '"]' );
			if ( face ) {
				var slot = i < index ? slots.before : slots.after;
				if ( face.parentElement !== slot ) {
					slot.appendChild( face );
				}
				face.hidden = open;
				face.classList.toggle( 'is-before', ! open && i < index );
				face.classList.toggle( 'is-after', ! open && i > index );
			}
		} );
	}

	/**
	 * Eine Seite vor oder zurück blättern. Am ersten bzw. letzten Tag des
	 * Zeitraums wird stattdessen der angrenzende Zeitraum geladen (wenn es
	 * ihn gibt) — das Buch läuft also über die Periodengrenze weiter.
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 * @param {number}      dir  -1 zurück, +1 vor.
	 */
	function flipBook( root, dir ) {
		if ( root.classList.contains( 'is-loading' ) ) {
			return;
		}
		var days = bookDays( root );
		var current = days.indexOf( root.querySelector( '.msc-kal__day.is-open' ) );
		if ( current < 0 ) {
			return;
		}
		var target = current + dir;
		if ( target < 0 || target > days.length - 1 ) {
			/* Periodengrenze: Zeitraum-Navigation auslösen, wenn vorhanden. */
			var nav = root.querySelector( dir < 0 ? '[data-nav="prev"]' : '[data-nav="next"]' );
			if ( nav ) {
				periodLanding = dir < 0 ? -1 : 0;
				nav.click();
			}
			return;
		}
		setBookPage( root, target, true );
	}

	/**
	 * Schmale, bildhohe Vor-/Zurück-Pfeile seitlich am Hauptbild der Seite
	 * aufsetzen (nur Buchmodus): Ein Klick blättert zum vorigen bzw.
	 * nächsten Tag und über die Periodengrenze hinaus — gleiches Verhalten
	 * wie die Umblätter-Tasten unten auf dem Blatt.
	 *
	 * @param {HTMLElement} content Seiteninhalt (msc-kal__pagecontent).
	 */
	function buildMediaNav( content ) {
		if ( content.querySelector( ':scope > .msc-entry > .msc-kal__medianav' ) ) {
			return;
		}

		var media = content.querySelector( ':scope > .msc-entry .msc-entry__media' );
		if ( ! media ) {
			return;
		}

		var chevronPrev = '<svg viewBox="0 0 8 14" aria-hidden="true" focusable="false">'
			+ '<path d="M7 1 1 7l6 6" fill="none" stroke="currentColor" stroke-width="1.5"'
			+ ' stroke-linecap="round" stroke-linejoin="round"/></svg>';
		var chevronNext = '<svg viewBox="0 0 8 14" aria-hidden="true" focusable="false">'
			+ '<path d="M1 1l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5"'
			+ ' stroke-linecap="round" stroke-linejoin="round"/></svg>';

		var prev = document.createElement( 'button' );
		prev.type = 'button';
		prev.className = 'msc-kal__medianavbtn msc-kal__medianavbtn--prev';
		prev.setAttribute( 'data-medianav', 'prev' );
		prev.setAttribute( 'aria-label', 'Voriger Beitrag' );
		prev.title = 'Voriger Beitrag';
		prev.innerHTML = chevronPrev;

		var next = document.createElement( 'button' );
		next.type = 'button';
		next.className = 'msc-kal__medianavbtn msc-kal__medianavbtn--next';
		next.setAttribute( 'data-medianav', 'next' );
		next.setAttribute( 'aria-label', 'Nächster Beitrag' );
		next.title = 'Nächster Beitrag';
		next.innerHTML = chevronNext;

		var parent = media.parentElement;
		var marker = media.nextSibling;

		var nav = document.createElement( 'div' );
		nav.className = 'msc-kal__medianav';
		nav.appendChild( prev );
		nav.appendChild( media );
		nav.appendChild( next );

		parent.insertBefore( nav, marker );
	}

	/**
	 * Buch-Ansicht aufbauen: Alle Tages-Seiten liegen übereinander in einer
	 * gemeinsamen Zelle — das Blatt ist so hoch wie die höchste Seite, die
	 * Umblätter-Tasten stehen damit unabhängig von der Textlänge immer an
	 * derselben Stelle. Je Tag entsteht eine Mini-Seiten-Schaltfläche mit
	 * kleinem Vorschaubild in den Spalten davor bzw. danach. Nur mit
	 * JavaScript; ohne JS bleibt die gewohnte Liste (no-JS-Vertrag). Bei
	 * weniger als zwei Tagen entfällt sie.
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 */
	function buildBook( root ) {
		var body = root.querySelector( '.msc-kal__body' );
		if ( ! body ) {
			return;
		}

		root.classList.remove( 'msc-kal--book' );

		var days = bookDays( root );
		/* Im Leer-Zustand (Fallback) bleibt es bei der einfachen Liste. */
		if ( days.length < 2 || root.querySelector( '.msc-kal__fallback' ) ) {
			return;
		}

		/* Drei Spalten: Mini-Seiten davor, offene Seite, Mini-Seiten danach. */
		var sideBefore = body.querySelector( ':scope > .msc-kal__bookside--before' );
		var sideAfter = body.querySelector( ':scope > .msc-kal__bookside--after' );
		var pageOpen = body.querySelector( ':scope > .msc-kal__bookpage' );

		if ( ! sideBefore || ! pageOpen || ! sideAfter ) {
			sideBefore = document.createElement( 'div' );
			sideBefore.className = 'msc-kal__bookside msc-kal__bookside--before';
			pageOpen = document.createElement( 'div' );
			pageOpen.className = 'msc-kal__bookpage';
			sideAfter = document.createElement( 'div' );
			sideAfter.className = 'msc-kal__bookside msc-kal__bookside--after';

			Array.prototype.slice.call( body.children ).forEach( function ( child ) {
				if ( ! child.classList.contains( 'msc-kal__bookside' ) && ! child.classList.contains( 'msc-kal__bookpage' ) ) {
					pageOpen.appendChild( child );
				}
			} );
			body.appendChild( sideBefore );
			body.appendChild( pageOpen );
			body.appendChild( sideAfter );
		}

		root.classList.add( 'msc-kal--book' );

		/* Im Buch gehören ←/→ dem Umblättern: Die Zeitraum-Tasten zeigen den
		 * Pfeil-Kürzel nicht mehr an („Heute (T)“ bleibt in beiden Modi gültig). */
		var navPrev = root.querySelector( '[data-nav="prev"]' );
		var navNext = root.querySelector( '[data-nav="next"]' );
		if ( navPrev ) {
			navPrev.title = navPrev.getAttribute( 'aria-label' ) || 'Vorheriger Zeitraum';
		}
		if ( navNext ) {
			navNext.title = navNext.getAttribute( 'aria-label' ) || 'Nächster Zeitraum';
		}

		days.forEach( function ( day, index ) {
			day.setAttribute( 'data-book-index', String( index ) );

			if ( ! day.querySelector( ':scope > .msc-kal__pagecontent' ) ) {
				var head = day.querySelector( '.msc-kal__dayhead' );
				var label = head ? ( head.textContent || '' ).trim() : '';

				var content = document.createElement( 'div' );
				content.className = 'msc-kal__pagecontent';
				while ( day.firstChild ) {
					content.appendChild( day.firstChild );
				}

				/* Mini-Seite (Schaltfläche) mit kleinem Vorschaubild, Tag
				 * und Eintragszahl — das erste Beitragsbild des Tages. */
				var face = document.createElement( 'button' );
				face.type = 'button';
				face.className = 'msc-kal__pageface';
				face.setAttribute( 'data-bookpage', '' );
				face.setAttribute( 'data-book-index', String( index ) );
				face.setAttribute( 'aria-label', label ? label + ' aufschlagen' : 'Seite aufschlagen' );

				var media = content.querySelector( '.msc-entry__img' );
				if ( media ) {
					var thumb = media.cloneNode( false );
					thumb.removeAttribute( 'class' );
					thumb.removeAttribute( 'sizes' );
					thumb.removeAttribute( 'srcset' );
					thumb.setAttribute( 'alt', '' );
					var thumbBox = document.createElement( 'span' );
					thumbBox.className = 'msc-kal__pagethumb';
					thumbBox.setAttribute( 'aria-hidden', 'true' );
					thumbBox.appendChild( thumb );
					face.appendChild( thumbBox );
				}

				var faceDay = document.createElement( 'span' );
				faceDay.className = 'msc-kal__pageday';
				faceDay.textContent = label;
				face.appendChild( faceDay );

				var count = content.querySelectorAll( ':scope > .msc-entry' ).length;
				if ( count ) {
					var faceCount = document.createElement( 'span' );
					faceCount.className = 'msc-kal__pagecount';
					/* Lesetext der Bedienoberfläche; Site-Sprache ist Deutsch. */
					faceCount.textContent = count === 1 ? '1 Eintrag' : count + ' Einträge';
					face.appendChild( faceCount );
				}

				/* Erst einmal rechts parken; setBookPage() sortiert die
				 * Mini-Seiten in die Spalten davor/danach (die offene Seite
				 * bleibt dort nur versteckt — sie muss im DOM bleiben). */
				sideAfter.appendChild( face );

				var btns = document.createElement( 'div' );
				btns.className = 'msc-kal__pagebtns';
				/* Beide Tasten immer an gleicher Stelle; an den Rändern schalten
				 * sie in den angrenzenden Zeitraum oder sind deaktiviert. */
				var prev = document.createElement( 'button' );
				prev.type = 'button';
				prev.className = 'msc-kal__pagebtn msc-kal__pagebtn--prev';
				prev.setAttribute( 'data-page', 'prev' );
				prev.setAttribute( 'aria-label', 'Vorigen Tag aufschlagen' );
				prev.textContent = '‹';
				btns.appendChild( prev );

				var nextPage = document.createElement( 'button' );
				nextPage.type = 'button';
				nextPage.className = 'msc-kal__pagebtn msc-kal__pagebtn--next';
				nextPage.setAttribute( 'data-page', 'next' );
				nextPage.setAttribute( 'aria-label', 'Nächsten Tag aufschlagen' );
				nextPage.textContent = '›';
				btns.appendChild( nextPage );

				day.appendChild( content );
				day.appendChild( btns );

				/* Schmale Vor-/Zurück-Pfeile seitlich am Hauptbild. */
				buildMediaNav( content );
			}
		} );

		setBookPage( root, 0, false );
	}

	/**
	 * Tag-Deep-Link (?kalendertag=YYYY-MM-DD, vom Jahres-Kalender): Im Buch
	 * den gewünschten Tag aufschlagen und das Blatt an den Anfang scrollen.
	 * Ohne JavaScript springt der Browser über den Anker #msc-kal-tag
	 * direkt zum Tages-Abschnitt in der Liste — hier nur der Buch-Modus.
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 */
	function landingDay( root ) {
		var tag = '';
		try {
			tag = new URLSearchParams( window.location.search ).get( 'kalendertag' ) || '';
		} catch ( err ) {
			return;
		}
		if ( ! tag || ! root.classList.contains( 'msc-kal--book' ) ) {
			return;
		}

		var day = root.querySelector( '.msc-kal__day[data-date="' + tag + '"]' );
		if ( ! day ) {
			return;
		}

		var days = bookDays( root );
		var index = days.indexOf( day );
		if ( index < 0 ) {
			return;
		}

		setBookPage( root, index, false );

		var sheet = root.querySelector( '.msc-kal__sheet' );
		if ( sheet && typeof sheet.scrollIntoView === 'function' ) {
			var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			sheet.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'start' } );
		}
	}

	/**
	 * Ein Kalenderblatt initialisieren (Klick-Delegation).
	 *
	 * @param {HTMLElement} root .msc-kal-Instanz.
	 */
	function init( root ) {
		if ( root.dataset.kalInit === '1' ) {
			return;
		}
		root.dataset.kalInit = '1';

		buildBook( root );
		landingDay( root );

		var busy = false;

		/* Buch: Umblätter-Tasten und klickbare Mini-Seiten. Die Mini-Seiten
		 * sind echte Schaltflächen — Enter/Leerstelle feuert ganz normal
		 * Klick; event.detail === 0 kennzeichnet die Tastaturaktivierung,
		 * dann nimmt der Fokus die aufgeschlagene Seite mit. */
		root.addEventListener( 'click', function ( event ) {
			/* Pfeile am Hauptbild: gleiches Umblättern wie die Tasten unten. */
			var arrow = event.target.closest( '[data-medianav]' );
			if ( arrow && root.contains( arrow ) ) {
				event.preventDefault();
				flipBook( root, 'prev' === arrow.getAttribute( 'data-medianav' ) ? -1 : 1 );
				return;
			}

			var flip = event.target.closest( '[data-page]' );
			if ( flip && root.contains( flip ) ) {
				event.preventDefault();
				flipBook( root, 'prev' === flip.getAttribute( 'data-page' ) ? -1 : 1 );
				return;
			}

			var page = event.target.closest( '[data-bookpage]' );
			if ( page && root.contains( page ) ) {
				event.preventDefault();
				var index = parseInt( page.getAttribute( 'data-book-index' ), 10 );
				if ( ! isNaN( index ) ) {
					setBookPage( root, index, 0 === event.detail );
				}
			}
		} );

		root.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '[data-switch], [data-nav]' );
			if ( ! trigger || ! root.contains( trigger ) ) {
				return;
			}

			var mode = trigger.getAttribute( 'data-switch' ) || '';
			var period = trigger.getAttribute( 'data-period' ) || '';
			if ( ! mode && trigger.hasAttribute( 'data-nav' ) ) {
				var current = root.querySelector( '.msc-kal__switchbtn.is-active' );
				mode = current ? current.getAttribute( 'data-switch' ) : '';
				period = trigger.getAttribute( 'href' ).replace( /^.*[?&]kalender=([^&#]*).*$/, '$1' );
				try {
					period = decodeURIComponent( period );
				} catch ( err ) {
					/* Kodiert lassen. */
				}
			}

			if ( ! period ) {
				return;
			}

			event.preventDefault();
			if ( busy ) {
				return;
			}
			busy = true;
			root.classList.add( 'is-loading' );
			root.setAttribute( 'aria-busy', 'true' );

			request( '/kalenderblatt', {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				mode: mode,
				period: period,
			} ).then( function ( data ) {
				var fresh = replaceRoot( root, data.html );
				if ( ! fresh ) {
					window.location.href = trigger.href;
					return;
				}
				pushState( data.period, fresh.id );
				init( fresh );
				if ( -1 === periodLanding ) {
					/* Rückwärts über die Periodengrenze: letztes Blatt aufschlagen. */
					periodLanding = 0;
					var freshDays = bookDays( fresh );
					if ( freshDays.length ) {
						setBookPage( fresh, freshDays.length - 1, false );
					}
				}
				if ( mode ) {
					reveal( fresh );
				}
			} ).catch( function () {
				/* Fallback: normaler Link statt AJAX. */
				window.location.href = trigger.href;
			} ).finally( function () {
				busy = false;
				root.classList.remove( 'is-loading' );
				root.removeAttribute( 'aria-busy' );
			} );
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
	 * Tastaturnavigation: ←/→ blättern (im Buch Seiten — an den Rändern über
	 * die Periodengrenze, sonst Zeiträume), T springt zum heutigen Zeitraum.
	 * Gilt pro Seite für das Kalenderblatt im Blick (Fokus oder erstes Blatt);
	 * Eingabefelder, offene Lightbox und Modifikatortasten sind ausgenommen.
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

		var roots = document.querySelectorAll( '.msc-kal[data-attrs]' );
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

		if ( 'ArrowLeft' === key || 'ArrowRight' === key ) {
			event.preventDefault();
			var dir = 'ArrowLeft' === key ? -1 : 1;
			if ( root.classList.contains( 'msc-kal--book' ) ) {
				flipBook( root, dir );
			} else {
				/* Kein Buch (weniger als zwei Tage): Zeiträume blättern. */
				var nav = root.querySelector( dir < 0 ? '[data-nav="prev"]' : '[data-nav="next"]' );
				if ( nav ) {
					nav.click();
				}
			}
			return;
		}

		/* T: zum heutigen Zeitraum (unsichtbar, wenn wir schon dort sind). */
		event.preventDefault();
		var today = root.querySelector( '[data-nav="today"]' );
		if ( today && ! today.classList.contains( 'is-hidden' ) ) {
			today.click();
		}
	} );

	/**
	 * Vor-/Zurück-Navigation: Zustand aus der URL holen und Blätter neu laden.
	 */
	window.addEventListener( 'popstate', function () {
		var roots = document.querySelectorAll( '.msc-kal[data-attrs]' );
		if ( ! roots.length ) {
			return;
		}
		var period = new URLSearchParams( window.location.search ).get( 'kalender' ) || '';
		var mode = modeFromPeriod( period );
		Array.prototype.forEach.call( roots, function ( root ) {
			if ( ! period ) {
				return;
			}
			root.classList.add( 'is-loading' );
			request( '/kalenderblatt', {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				mode: mode,
				period: period,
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
		document.querySelectorAll( '.msc-kal[data-attrs]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
