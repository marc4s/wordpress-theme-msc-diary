/**
 * MSC Diary – gemeinsames Script der Raster-Ansichten (Galerie,
 * Zweispaltig, Liste). Die Wurzeln tragen data-block="eintraege-galerie |
 * zweispaltig | liste"; die REST-Route ergibt sich daraus.
 *
 * Drei Dinge hängen hier dran:
 *
 * 1. „Mehr Einträge laden“ hängt die nächste Seite per REST an (Liste der
 *    li-Elemente aus der Antwort), ohne die Seite neu zu laden. Mit
 *    Zeitraum-Steuerelement (periodNav) wird innerhalb des gewählten
 *    Zeitraums nachgeladen. Ohne JavaScript bleibt der Block vollständig
 *    sichtbar gerendert; der Button wird per CSS unter html.no-js
 *    ausgeblendet.
 * 2. Zeitraum-Steuerelement (msc-pnav): Umschalter (Woche/Monat/Quartal),
 *    Vor/Heute/Zurück und die Auswahl der Eintragszahl (25/50/100/alle)
 *    holen den neuen Stand per REST und ersetzen den Block im DOM. Ohne
 *    JavaScript sind alle Schaltflächen echte Links (?galerie=…,
 *    ?anzahl=…). Bei REST-Fehlern greift der Link als Fallback.
 * 3. Leuchtkasten für Bilder mit data-lightbox="1" (delegiert, damit auch
 *    nachgeladene Einträge funktionieren).
 *
 * @package MSC_Diary
 */

( function () {
	'use strict';

	var request = window.mscDiaryRequest;

	/* Wurzeln und Listen-Markup der drei Ansichten. */
	var ROOTS = '.msc-egal[data-attrs], .msc-zwei[data-attrs], .msc-list[data-attrs]';
	var CONTAINERS = '.msc-egal__grid, .msc-zwei__grid, .msc-list__list';
	var ITEMS = 'li.msc-egal__item, li.msc-zwei__item, li.msc-list__item';

	/**
	 * Ist das Element die Wurzel einer der drei Ansichten?
	 *
	 * @param {Element} element Zu prüfendes Element.
	 * @return {boolean}
	 */
	function isViewRoot( element ) {
		return !! element && (
			element.classList.contains( 'msc-egal' ) ||
			element.classList.contains( 'msc-zwei' ) ||
			element.classList.contains( 'msc-list' )
		);
	}

	/**
	 * REST-Route der Ansicht aus data-block (eintraege-galerie |
	 * zweispaltig | liste).
	 *
	 * @param {HTMLElement} root Block-Instanz.
	 * @return {string} Route oder '', wenn unbekannt.
	 */
	function routeOf( root ) {
		var block = root.getAttribute( 'data-block' ) || '';
		if ( 'eintraege-galerie' === block || 'zweispaltig' === block || 'liste' === block ) {
			return '/' + block;
		}
		return '';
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

	/* --- Datums-Wahl: Helfer ------------------------------------------------ */

	var MONTHS = [ 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
	var WEEKDAYS = [ 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So' ];
	var MONTH_KEYS = {
		jan: 0, januar: 0, feb: 1, februar: 1, mar: 2, mär: 2, märz: 2, maerz: 2,
		apr: 3, april: 3, mai: 4, jun: 5, juni: 5, jul: 6, juli: 6, aug: 7, august: 7,
		sep: 8, sept: 8, september: 8, okt: 9, oktober: 9, oct: 9, nov: 10, november: 10,
		dez: 11, dezember: 11, dec: 11, december: 11
	};

	function pad2( num ) {
		return ( num < 10 ? '0' : '' ) + num;
	}

	function toISO( date ) {
		return date.getFullYear() + '-' + pad2( date.getMonth() + 1 ) + '-' + pad2( date.getDate() );
	}

	function parseISO( value ) {
		var match = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec( String( value || '' ).trim() );
		if ( ! match ) {
			return null;
		}
		var date = new Date( +match[ 1 ], +match[ 2 ] - 1, +match[ 3 ] );
		return (
			date.getFullYear() === +match[ 1 ] &&
			date.getMonth() === +match[ 2 ] - 1 &&
			date.getDate() === +match[ 3 ]
		) ? date : null;
	}

	function daysInMonth( year, zeroBasedMonth ) {
		return new Date( year, zeroBasedMonth + 1, 0 ).getDate();
	}

	/* Zweistellige Jahre: 00–49 → 2000er, 50–99 → 1900er. */
	function expandYear( year ) {
		return year < 100 ? year + ( year < 50 ? 2000 : 1900 ) : year;
	}

	function makeDate( year, month, day ) {
		if ( month < 1 || month > 12 || day < 1 || day > daysInMonth( year, month - 1 ) ) {
			return null;
		}
		return new Date( year, month - 1, day );
	}

	/* Montag der ISO-Woche 1 = Montag der Woche, die den 4. Januar enthält. */
	function weekStartDate( year, week ) {
		var jan4 = new Date( year, 0, 4 );
		var week1Monday = new Date( year, 0, 4 - ( ( jan4.getDay() + 6 ) % 7 ) );
		return new Date( week1Monday.getFullYear(), week1Monday.getMonth(), week1Monday.getDate() + ( week - 1 ) * 7 );
	}

	/* ISO-Kalenderwoche eines Datums (Donnerstag-Regel). */
	function isoWeekOf( date ) {
		var thursday = new Date( date.getFullYear(), date.getMonth(), date.getDate() );
		thursday.setDate( thursday.getDate() - ( ( thursday.getDay() + 6 ) % 7 ) + 3 );
		var week1 = weekStartDate( thursday.getFullYear(), 1 );
		var week = 1 + Math.round( ( thursday - week1 ) / 604800000 );
		return thursday.getFullYear() + '-W' + pad2( week );
	}

	/* Periode des aktiven Modus, die das Datum enthält. */
	function periodForDate( mode, date ) {
		if ( 'week' === mode ) {
			return isoWeekOf( date );
		}
		if ( 'quarter' === mode ) {
			return date.getFullYear() + '-Q' + ( Math.floor( date.getMonth() / 3 ) + 1 );
		}
		return date.getFullYear() + '-' + pad2( date.getMonth() + 1 );
	}

	/* Erster Tag einer Periode (Markierung im Kalenderblatt). */
	function periodStartDate( mode, period ) {
		var match;
		if ( 'week' === ( mode || '' ) && ( match = /^(\d{4})-W(\d{1,2})$/i.exec( period || '' ) ) ) {
			return weekStartDate( +match[ 1 ], +match[ 2 ] );
		}
		if ( 'quarter' === ( mode || '' ) && ( match = /^(\d{4})-Q([1-4])$/i.exec( period || '' ) ) ) {
			return new Date( +match[ 1 ], ( +match[ 2 ] - 1 ) * 3, 1 );
		}
		match = /^(\d{4})-(\d{2})$/.exec( period || '' );
		return match ? new Date( +match[ 1 ], +match[ 2 ] - 1, 1 ) : null;
	}

	/**
	 * Freizügiges Parsen von Datumsangaben (Eingabefeld der Datums-Wahl).
	 * Versteht z. B. 2026-12-09, 9.12.2026, 9-12-26, 9/12/26 (Notfall
	 * US-Reihenfolge), 9.12. (aktuelles Jahr), 2026-12, 12.2026,
	 * „9. Dezember 2026“, „Dezember 2026“, 2026-W50 und 2026-Q4.
	 *
	 * @param {string} raw Eingabetext.
	 * @return {Date|null} Datum (Monats-Sprünge: erster Tag des Monats).
	 */
	function parseDateValue( raw ) {
		var text = String( raw || '' ).trim().toLowerCase().replace( /\s+/g, ' ' );
		if ( ! text ) {
			return null;
		}
		var match;

		/* Deep-Link-Formate: 2026-W50, 2026-Q4. */
		if ( ( match = /^(\d{4})-w(\d{1,2})$/.exec( text ) ) ) {
			return weekStartDate( +match[ 1 ], +match[ 2 ] );
		}
		if ( ( match = /^(\d{4})-q([1-4])$/.exec( text ) ) ) {
			return new Date( +match[ 1 ], ( +match[ 2 ] - 1 ) * 3, 1 );
		}

		/* „9. Dezember 2026“ / „9 dez 26“. */
		match = /^(\d{1,2})\.?\s+([a-zäöü]+)\.?(?:\s+(\d{1,4}))?$/.exec( text );
		if ( match && Object.prototype.hasOwnProperty.call( MONTH_KEYS, match[ 2 ] ) ) {
			return makeDate( match[ 3 ] ? expandYear( +match[ 3 ] ) : new Date().getFullYear(), MONTH_KEYS[ match[ 2 ] ] + 1, +match[ 1 ] );
		}

		/* „Dezember 2026“ / „dez 26“ – Sprung zum Monatsanfang. */
		match = /^([a-zäöü]+)\.?(?:\s+(\d{1,4}))?$/.exec( text );
		if ( match && Object.prototype.hasOwnProperty.call( MONTH_KEYS, match[ 1 ] ) ) {
			return makeDate( match[ 2 ] ? expandYear( +match[ 2 ] ) : new Date().getFullYear(), MONTH_KEYS[ match[ 1 ] ] + 1, 1 );
		}

		var digits = text.replace( /\s+/g, '' ).replace( /[-/.]+$/, '' ); /* Schlusszeichen vertragen („9.12.“) */

		/* YYYY-MM-DD (Anzeige- und Deep-Link-Format). */
		if ( ( match = /^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$/.exec( digits ) ) ) {
			return makeDate( +match[ 1 ], +match[ 2 ], +match[ 3 ] );
		}
		/* D.M.Y (deutsch, auch zweistellig): 9.12.2026, 9-12-26. */
		if ( ( match = /^(\d{1,2})[-/.](\d{1,2})[-/.](\d{2,4})$/.exec( digits ) ) ) {
			var dayYear = expandYear( +match[ 3 ] );
			var asDMY = makeDate( dayYear, +match[ 2 ], +match[ 1 ] );
			return asDMY || makeDate( dayYear, +match[ 1 ], +match[ 2 ] ); /* sonst M/D/Y versuchen */
		}
		/* YYYY-MM: 2026-12. */
		if ( ( match = /^(\d{4})[-/.](\d{1,2})$/.exec( digits ) ) ) {
			return makeDate( +match[ 1 ], +match[ 2 ], 1 );
		}
		/* M.Y: 12.2026. */
		if ( ( match = /^(\d{1,2})[-/.](\d{4})$/.exec( digits ) ) ) {
			return makeDate( +match[ 2 ], +match[ 1 ], 1 );
		}
		/* D.M. – Jahr bleibt das aktuelle: 9.12. */
		if ( ( match = /^(\d{1,2})[-/.](\d{1,2})$/.exec( digits ) ) ) {
			return makeDate( new Date().getFullYear(), +match[ 2 ], +match[ 1 ] );
		}
		return null;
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
		if ( ! isViewRoot( fresh ) ) {
			return null;
		}
		oldRoot.replaceWith( fresh );
		return fresh;
	}

	/**
	 * URL auf den aktuellen Stand bringen (Verlaufseintrag).
	 *
	 * @param {HTMLElement} root Frische Block-Instanz (data-period/data-anzahl).
	 */
	function pushState( root ) {
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'galerie', root.getAttribute( 'data-period' ) || '' );
			url.searchParams.set( 'anzahl', root.getAttribute( 'data-anzahl' ) || '100' );
			url.hash = root.id;
			window.history.pushState( { mscGalerie: url.searchParams.get( 'galerie' ) }, '', url );
		} catch ( err ) {
			/* URL-API nicht verfügbar – Verlauf einfach nicht pflegen. */
		}
	}

	/**
	 * Schaltfläche „Mehr laden“ verdrahten.
	 *
	 * @param {HTMLButtonElement} btn button.msc-more__btn[data-more].
	 */
	function initMore( btn ) {
		if ( btn.dataset.moreInit === '1' ) {
			return;
		}
		btn.dataset.moreInit = '1';

		var label = btn.textContent;
		var busy = false;

		btn.addEventListener( 'click', function () {
			if ( busy ) {
				return;
			}
			var root = document.getElementById( btn.getAttribute( 'data-more' ) );
			var route = root ? routeOf( root ) : '';
			if ( ! root || ! route || typeof request !== 'function' ) {
				return;
			}

			var offset = parseInt( root.getAttribute( 'data-offset' ), 10 ) || 0;
			var params = {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				offset: offset,
			};

			/* Mit Zeitraum-Steuerelement innerhalb der Periode nachladen. */
			var period = root.getAttribute( 'data-period' );
			if ( period ) {
				params.mode = root.getAttribute( 'data-mode' ) || 'month';
				params.period = period;
				params.anzahl = root.getAttribute( 'data-anzahl' ) || '100';
			}

			busy = true;
			btn.disabled = true;
			btn.setAttribute( 'aria-busy', 'true' );
			btn.textContent = btn.getAttribute( 'data-loading' ) || '…';

			request( route, params ).then( function ( data ) {
				var tpl = document.createElement( 'template' );
				tpl.innerHTML = data.html;

				var container = root.querySelector( CONTAINERS );
				var fresh = tpl.content ? tpl.content : tpl;
				var count = 0;

				if ( container ) {
					var items = fresh.querySelectorAll( ITEMS );
					Array.prototype.forEach.call( items, function ( item ) {
						container.appendChild( item );
					} );
					count = items.length;
				}

				root.setAttribute( 'data-offset', String( offset + count ) );

				/* „Mehr laden“-Block ersetzen oder entfernen. */
				var oldMore = root.querySelector( '.msc-more' );
				var newMore = fresh.querySelector( '.msc-more' );
				if ( oldMore ) {
					if ( newMore ) {
						oldMore.replaceWith( newMore );
						var freshBtn = newMore.querySelector( '.msc-more__btn' );
						if ( freshBtn ) {
							initMore( freshBtn );
						}
					} else {
						oldMore.remove();
					}
				}
			} ).catch( function () {
				btn.disabled = false;
				btn.textContent = label;
			} ).finally( function () {
				busy = false;
				btn.removeAttribute( 'aria-busy' );
			} );
		} );
	}

	/**
	 * Eine Ansicht initialisieren: „Mehr laden“ und, mit
	 * Zeitraum-Steuerelement, die Klick-Delegation für Umschalter,
	 * Vor/Zurück und Eintragszahl.
	 *
	 * @param {HTMLElement} root Block-Instanz (msc-egal | msc-zwei | msc-list).
	 */
	function init( root ) {
		if ( root.dataset.ansichtenInit === '1' ) {
			return;
		}
		root.dataset.ansichtenInit = '1';

		root.querySelectorAll( '.msc-more__btn[data-more]' ).forEach( initMore );

		var busy = false;

		/**
		 * Zeitraum laden: REST-Austausch der Wurzel, Verlauf pflegen.
		 * Benutzt von der Klick-Delegation (Umschalter/Vor/Zurück/Eintragszahl)
		 * und der Datums-Wahl. Fällt auf normale Navigation zurück
		 * (fallbackHref), wenn keine REST-Verbindung besteht.
		 *
		 * @param {string} mode         week | month | quarter.
		 * @param {string} period       Periode (2026-W50 / 2026-12 / 2026-Q4).
		 * @param {string} anzahl       Eintragszahl (25/50/100/0).
		 * @param {string} fallbackHref URL für den Fallback ohne REST.
		 */
		function exchange( mode, period, anzahl, fallbackHref ) {
			var route = routeOf( root );
			if ( '' === period || busy ) {
				return;
			}
			if ( ! route || typeof request !== 'function' ) {
				if ( fallbackHref ) {
					window.location.href = fallbackHref;
				}
				return;
			}

			busy = true;
			root.classList.add( 'is-loading' );
			root.setAttribute( 'aria-busy', 'true' );

			request( route, {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				offset: 0,
				mode: mode,
				period: period,
				anzahl: anzahl,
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

		root.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '[data-switch], [data-nav], [data-load]' );
			if ( ! trigger || ! root.contains( trigger ) ) {
				return;
			}
			/* Platzhalter ohne Ziel (Editor-Vorschau, Zukunftssperre) ignorieren. */
			if ( 'A' !== trigger.tagName || ! trigger.getAttribute( 'href' ) ) {
				return;
			}

			var mode = trigger.getAttribute( 'data-switch' ) || root.getAttribute( 'data-mode' ) || 'month';
			var period = trigger.hasAttribute( 'data-load' )
				? ( root.getAttribute( 'data-period' ) || '' )
				: ( trigger.getAttribute( 'data-period' ) || '' );
			var anzahl = trigger.hasAttribute( 'data-load' )
				? ( trigger.getAttribute( 'data-load' ) || '100' )
				: ( root.getAttribute( 'data-anzahl' ) || '100' );

			if ( '' === period ) {
				return;
			}

			event.preventDefault();
			exchange( mode, period, anzahl, trigger.href );
		} );

		initDatePicker( root, exchange );
	}

	/**
	 * URL für den Sprung zu einer Periode (Fallback ohne REST, Deep-Link
	 * wie in den Links des Zeitraum-Steuerelements).
	 *
	 * @param {HTMLElement} root   Block-Instanz (data-anzahl, id).
	 * @param {string}      period Periode.
	 * @return {string} URL oder ''.
	 */
	function jumpUrlFor( root, period ) {
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'galerie', period );
			url.searchParams.set( 'anzahl', root.getAttribute( 'data-anzahl' ) || '100' );
			url.hash = root.id;
			return url.href;
		} catch ( err ) {
			return '';
		}
	}

	var pickersWired = false;

	/**
	 * Offene Datums-Popovers bei Klick außerhalb schließen (ein globaler
	 * Listener für alle Instanzen; Klicks auf Auslöser oder im Popover
	 * selbst schließen nicht).
	 */
	function watchPickers() {
		if ( pickersWired ) {
			return;
		}
		pickersWired = true;
		document.addEventListener( 'click', function ( event ) {
			document.querySelectorAll( '.msc-pnav__picker:not([hidden])' ).forEach( function ( openPicker ) {
				var wrap = openPicker.closest( '.msc-pnav__labelwrap' );
				if ( wrap && wrap.contains( event.target ) ) {
					return;
				}
				openPicker.hidden = true;
				var btn = wrap ? wrap.querySelector( '[data-datebtn]' ) : null;
				if ( btn ) {
					btn.setAttribute( 'aria-expanded', 'false' );
				}
			} );
		} );
	}

	/**
	 * Datums-Wahl verdrahten: Die Kalender-Schaltfläche neben dem Label
	 * öffnet ein Popover mit einem Monats-Kalenderblatt (nur ein Blatt,
	 * Jahr oben mittig, Monat mit ‹/› wechselbar) und einem Eingabefeld,
	 * das gängige Datumsangaben versteht (z. B. 9.12.2026, 2026-12-09,
	 * „Dezember 2026“, 2026-W50) und als YYYY-MM-DD anzeigt. Enter oder
	 * ein Tag-Klick springt zum Datum — im aktiven Zeitraum-Modus wird die
	 * enthaltende Periode geladen. JavaScript-only; ohne JS bleibt
	 * Schaltfläche und Popover versteckt, Vor/Heute/Zurück bleiben Links.
	 *
	 * @param {HTMLElement} root     Block-Instanz.
	 * @param {Function}    exchange Zeitraum laden (siehe init()).
	 */
	function initDatePicker( root, exchange ) {
		var picker = root.querySelector( '.msc-pnav__picker' );
		var datebtn = root.querySelector( '[data-datebtn]' );
		if ( ! picker || ! datebtn || picker.dataset.pickerInit === '1' ) {
			return;
		}
		picker.dataset.pickerInit = '1';

		var grid = picker.querySelector( '.msc-pnav__pickergrid' );
		var yearEl = picker.querySelector( '.msc-pnav__pickeryear' );
		var nameEl = picker.querySelector( '.msc-pnav__pickername' );
		var input = picker.querySelector( '[data-pickerinput]' );
		if ( ! grid || ! yearEl || ! nameEl || ! input ) {
			return;
		}

		var view = { year: 0, month: 0 }; /* Monat 0-basiert. */
		var selected = '';

		function jump( date ) {
			var mode = root.getAttribute( 'data-mode' ) || 'month';
			var period = periodForDate( mode, date );
			exchange( mode, period, root.getAttribute( 'data-anzahl' ) || '100', jumpUrlFor( root, period ) );
		}

		function render() {
			yearEl.textContent = String( view.year );
			nameEl.textContent = MONTHS[ view.month ];

			var first = new Date( view.year, view.month, 1 );
			var start = new Date( view.year, view.month, 1 - ( ( first.getDay() + 6 ) % 7 ) ); /* Montag */
			var todayISO = toISO( new Date() );
			var html = '';

			WEEKDAYS.forEach( function ( day ) {
				html += '<span class="msc-pnav__pickerwd">' + day + '</span>';
			} );

			for ( var i = 0; i < 42; i++ ) {
				var day = new Date( start.getFullYear(), start.getMonth(), start.getDate() + i );
				var iso = toISO( day );
				var classes = [ 'msc-pnav__pickerday' ];
				if ( day.getMonth() !== view.month ) {
					classes.push( 'is-out' );
				}
				if ( iso === todayISO ) {
					classes.push( 'is-today' );
				}
				if ( iso === selected ) {
					classes.push( 'is-selected' );
				}
				html += '<button type="button" class="' + classes.join( ' ' ) + '" data-date="' + iso + '"'
					+ ' aria-label="' + iso + '" aria-pressed="' + ( iso === selected ? 'true' : 'false' ) + '">'
					+ day.getDate() + '</button>';
			}
			grid.innerHTML = html;
		}

		function open() {
			var start = periodStartDate( root.getAttribute( 'data-mode' ), root.getAttribute( 'data-period' ) );
			selected = toISO( start || new Date() );
			var ref = parseISO( selected ) || new Date();
			view.year = ref.getFullYear();
			view.month = ref.getMonth();
			input.value = selected;
			input.classList.remove( 'is-invalid' );
			render();
			picker.hidden = false;
			datebtn.setAttribute( 'aria-expanded', 'true' );
			input.focus();
			input.select();
		}

		function close() {
			if ( picker.hidden ) {
				return;
			}
			picker.hidden = true;
			datebtn.setAttribute( 'aria-expanded', 'false' );
		}

		datebtn.addEventListener( 'click', function () {
			if ( picker.hidden ) {
				open();
			} else {
				close();
			}
		} );

		picker.addEventListener( 'click', function ( event ) {
			var day = event.target.closest( '[data-date]' );
			if ( day ) {
				var parsed = parseISO( day.getAttribute( 'data-date' ) );
				close();
				if ( parsed ) {
					jump( parsed );
				}
				return;
			}
			if ( event.target.closest( '[data-pickerprev]' ) ) {
				view.month -= 1;
				if ( view.month < 0 ) {
					view.month = 11;
					view.year -= 1;
				}
				render();
				return;
			}
			if ( event.target.closest( '[data-pickernext]' ) ) {
				view.month += 1;
				if ( view.month > 11 ) {
					view.month = 0;
					view.year += 1;
				}
				render();
			}
		} );

		input.addEventListener( 'input', function () {
			input.classList.remove( 'is-invalid' );
		} );

		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' !== event.key ) {
				return;
			}
			event.preventDefault();
			var parsed = parseDateValue( input.value );
			if ( ! parsed ) {
				input.classList.add( 'is-invalid' );
				input.select();
				return;
			}
			selected = toISO( parsed );
			input.value = selected; /* Anzeige immer YYYY-MM-DD. */
			input.classList.remove( 'is-invalid' );
			close();
			jump( parsed );
		} );

		picker.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! picker.hidden ) {
				event.stopPropagation();
				close();
				datebtn.focus();
			}
		} );

		watchPickers();
	}

	/**
	 * Leuchtkasten öffnen (delegiert für alle Ansichts-Instanzen).
	 *
	 * @param {HTMLAnchorElement} link Link mit data-lightbox="1".
	 */
	function openLightbox( link ) {
		var root = link.closest( '.msc-egal, .msc-zwei, .msc-list' );
		var dialog = root ? root.querySelector( 'dialog.msc-lightbox' ) : null;
		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return; /* Ohne <dialog>-Unterstützung öffnet der Datei-Link normal. */
		}

		var img = dialog.querySelector( '.msc-lightbox__img' );
		if ( img ) {
			img.src = link.getAttribute( 'href' );
			img.alt = '';
		}
		if ( ! dialog.open ) {
			dialog.showModal();
		}
	}

	function initLightboxes() {
		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a[data-lightbox="1"]' );
			if ( link && link.closest( '.msc-egal, .msc-zwei, .msc-list' ) ) {
				event.preventDefault();
				openLightbox( link );
				return;
			}

			/* Schließen: ×-Schaltfläche oder Klick auf den Hintergrund. */
			var dialog = event.target.closest( 'dialog.msc-lightbox' );
			if ( dialog && dialog.open ) {
				if ( event.target.closest( '.msc-lightbox__close' ) || event.target === dialog ) {
					dialog.close();
				}
			}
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
	 * Tastaturnavigation (nur mit Zeitraum-Steuerelement): ←/→ blättern die
	 * Zeiträume, T springt zum heutigen. Gilt nur, wenn kein Kalenderblatt
	 * auf der Seite liegt — dessen Kürzel haben dort Vorrang.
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

		var roots = document.querySelectorAll( ROOTS + '[data-period]' );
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
	 * Vor-/Zurück-Navigation: Zustand aus der URL holen und Blätter neu laden.
	 */
	window.addEventListener( 'popstate', function () {
		var roots = document.querySelectorAll( ROOTS + '[data-period]' );
		if ( ! roots.length ) {
			return;
		}
		var params = new URLSearchParams( window.location.search );
		var period = params.get( 'galerie' ) || '';
		var anzahl = params.get( 'anzahl' );
		if ( '' === period && null === anzahl ) {
			return;
		}
		Array.prototype.forEach.call( roots, function ( root ) {
			var route = routeOf( root );
			if ( ! route ) {
				return;
			}
			var mode = ( period && modeFromPeriod( period ) ) || root.getAttribute( 'data-mode' ) || 'month';
			root.classList.add( 'is-loading' );
			request( route, {
				attrs: root.getAttribute( 'data-attrs' ) || '{}',
				offset: 0,
				mode: mode,
				period: period || root.getAttribute( 'data-period' ) || '',
				anzahl: null !== anzahl ? anzahl : ( root.getAttribute( 'data-anzahl' ) || '100' ),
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
		document.addEventListener( 'DOMContentLoaded', function () {
			initLightboxes();
			boot();
		} );
	} else {
		initLightboxes();
		boot();
	}
} )();
