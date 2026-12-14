/**
 * MSC Diary – Editor für die acht Tagebuch-Blöcke.
 *
 * Alle Blöcke sind serverseitig gerendert: Der Editor zeigt die echte
 * Vorschau über ServerSideRender, die Einstellungen liegen in der
 * Block-Randleiste (InspectorControls). Bildgrößen kommen aus /config.
 *
 * Sechs Ansichts-Blöcke (kalenderblatt, blaettergalerie, eintraege-galerie,
 * zweispaltig, liste, jahr), dazu der tägliche Rückblick (rueckblick) und
 * der Ansichtsumschalter (ansichten).
 *
 * @package MSC_Diary
 */

( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var ServerSideRender = wp.serverSideRender
		? ( wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender )
		: null;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var TextControl = wp.components.TextControl;
	var Placeholder = wp.components.Placeholder;
	var BaseControl = wp.components.BaseControl;
	var ColorPalette = wp.components.ColorPalette;

	/* --- Bildgrößen (aus /config, mit statischer Rückfallebene) ----------- */

	var FALLBACK_SIZES = [
		{ value: 'thumbnail', label: 'Miniatur (Thumbnail)' },
		{ value: 'medium', label: 'Mittel' },
		{ value: 'medium_large', label: 'Mittelgroß (768 px)' },
		{ value: 'large', label: 'Groß (1024 px)' },
		{ value: '1536x1536', label: 'Sehr groß (1536 px)' },
		{ value: '2048x2048', label: 'Maximal (2048 px)' },
		{ value: 'full', label: 'Originalgröße' },
	];

	var sizesPromise = null;

	function loadSizes() {
		if ( sizesPromise ) {
			return sizesPromise;
		}
		sizesPromise = window.fetch( '/wp-json/msc-diary/v1/config', {
			credentials: 'same-origin',
			headers: { Accept: 'application/json' },
		} )
			.then( function ( response ) { return response.ok ? response.json() : null; } )
			.then( function ( data ) {
				return ( data && data.sizes && data.sizes.length ) ? data.sizes : FALLBACK_SIZES;
			} )
			.catch( function () { return FALLBACK_SIZES; } );
		return sizesPromise;
	}

	/**
	 * Bildgrößen-Auswahl; lädt die Liste einmalig nach.
	 */
	function SizeSelect( props ) {
		var state = wp.element.useState( FALLBACK_SIZES );
		var sizes = state[ 0 ];
		var setSizes = state[ 1 ];

		wp.element.useEffect( function () {
			var alive = true;
			loadSizes().then( function ( list ) {
				if ( alive ) {
					setSizes( list );
				}
			} );
			return function () { alive = false; };
		}, [] );

		return el( SelectControl, {
			label: __( 'Bildgröße', 'msc-diary' ),
			value: props.value,
			options: sizes.map( function ( size ) {
				return { value: size.value, label: size.label };
			} ),
			onChange: props.onChange,
		} );
	}

	/* --- Bausteine für die Randleiste ------------------------------------- */

	function toggles( attrs, setAttrs, keys ) {
		var labels = {
			showImages: __( 'Beitragsbilder anzeigen', 'msc-diary' ),
			showTitle: __( 'Titel anzeigen', 'msc-diary' ),
			showDate: __( 'Datum anzeigen', 'msc-diary' ),
			showExcerpt: __( 'Auszug anzeigen', 'msc-diary' ),
			showComments: __( 'Kommentarzahl anzeigen', 'msc-diary' ),
			lightbox: __( 'Bilder in Leuchtkasten öffnen', 'msc-diary' ),
			loadMore: __( '„Mehr Einträge laden“ anbieten', 'msc-diary' ),
			emptyFallback: __( 'Bei leerem Zeitraum letzte Einträge zeigen', 'msc-diary' ),
			showThumbs: __( 'Vorschaubilder an besetzten Tagen zeigen', 'msc-diary' ),
			allowFuture: __( 'Zukünftige Zeiträume ansehen erlauben', 'msc-diary' ),
			periodNav: __( 'Zeitraum-Steuerelement anzeigen', 'msc-diary' ),
			logoEinzug: __( 'Am Logo ausrichten (Einzug)', 'msc-diary' ),
		};
		return keys.map( function ( key ) {
			return el( ToggleControl, {
				key: key,
				label: labels[ key ],
				checked: !! attrs[ key ],
				onChange: function ( value ) {
					var change = {};
					change[ key ] = value;
					setAttrs( change );
				},
			} );
		} );
	}

	function excerptRange( attrs, setAttrs ) {
		return el( RangeControl, {
			label: __( 'Länge des Auszugs (Wörter)', 'msc-diary' ),
			value: attrs.excerptLength,
			min: 5,
			max: 100,
			onChange: function ( value ) { setAttrs( { excerptLength: value } ); },
		} );
	}

	function categoryField( attrs, setAttrs ) {
		return el( TextControl, {
			label: __( 'Kategorie (Slug)', 'msc-diary' ),
			help: __( 'Leer lassen für alle Kategorien.', 'msc-diary' ),
			value: attrs.category,
			onChange: function ( value ) { setAttrs( { category: value } ); },
		} );
	}

	/**
	 * Begriffs-Filter des Rückblicks: Whitelist + Blacklist (kommagetrennt),
	 * geprüft gegen Titel und Artikeltext.
	 */
	function rueckblickFilterFields( attrs, setAttrs ) {
		return [
			el( TextControl, {
				key: 'begriffe',
				label: __( 'Nur Beiträge mit diesen Begriffen', 'msc-diary' ),
				help: __( 'Kommagetrennt, z. B. Zugfahrt, Weihnachten — gewählt wird nur, wenn mindestens ein Begriff im Titel oder Artikeltext vorkommt. Leer = alle.', 'msc-diary' ),
				value: attrs.begriffe,
				onChange: function ( value ) { setAttrs( { begriffe: value } ); },
			} ),
			el( TextControl, {
				key: 'begriffeAusschluss',
				label: __( 'Beiträge mit diesen Begriffen ausschließen', 'msc-diary' ),
				help: __( 'Kommagetrennt; kommt einer dieser Begriffe im Titel oder Artikeltext vor, wird der Beitrag nie gewählt.', 'msc-diary' ),
				value: attrs.begriffeAusschluss,
				onChange: function ( value ) { setAttrs( { begriffeAusschluss: value } ); },
			} ),
		];
	}

	/**
	 * Zeitraum + Sortierung (Raster-Blöcke Galerie/Zweispaltig/Liste).
	 */
	function timeframeOrderSelects( attrs, setAttrs ) {
		return [
			el( SelectControl, {
				key: 'timeframe',
				label: __( 'Zeitraum', 'msc-diary' ),
				value: attrs.timeframe,
				options: [
					{ value: 'all', label: __( 'Alle Einträge', 'msc-diary' ) },
					{ value: '7d', label: __( 'Letzte 7 Tage', 'msc-diary' ) },
					{ value: '30d', label: __( 'Letzte 30 Tage', 'msc-diary' ) },
					{ value: '90d', label: __( 'Letzte 90 Tage', 'msc-diary' ) },
					{ value: '365d', label: __( 'Letzte 365 Tage', 'msc-diary' ) },
				],
				onChange: function ( value ) { setAttrs( { timeframe: value } ); },
			} ),
			el( SelectControl, {
				key: 'order',
				label: __( 'Sortierung', 'msc-diary' ),
				value: attrs.order,
				options: [
					{ value: 'newest', label: __( 'Neueste zuerst', 'msc-diary' ) },
					{ value: 'oldest', label: __( 'Älteste zuerst', 'msc-diary' ) },
				],
				onChange: function ( value ) { setAttrs( { order: value } ); },
			} ),
		];
	}

	/**
	 * Lade-Auswahl des Zeitraum-Steuerelements (25/50/100/alle).
	 */
	function anzahlSelect( attrs, setAttrs ) {
		return el( SelectControl, {
			label: __( 'Einträge pro Zeitraum', 'msc-diary' ),
			help: __( 'Vorgabe der Lade-Auswahl im Zeitraum-Steuerelement.', 'msc-diary' ),
			value: String( attrs.anzahl ),
			options: [
				{ value: '25', label: __( '25 Einträge', 'msc-diary' ) },
				{ value: '50', label: __( '50 Einträge', 'msc-diary' ) },
				{ value: '100', label: __( '100 Einträge', 'msc-diary' ) },
				{ value: '0', label: __( 'Alle Einträge', 'msc-diary' ) },
			],
			onChange: function ( value ) {
				var parsed = parseInt( value, 10 );
				setAttrs( { anzahl: isNaN( parsed ) ? 100 : parsed } );
			},
		} );
	}

	/* --- Design (Farben, Formen, Vorlagen) --------------------------------- */

	/* Farbvorschläge; eigene Farben über den Farbwähler. */
	var DESIGN_COLORS = [
		{ name: __( 'Papier', 'msc-diary' ), color: '#f3ead9' },
		{ name: __( 'Tinte', 'msc-diary' ), color: '#241f1a' },
		{ name: __( 'Tintenlinie', 'msc-diary' ), color: '#4a4238' },
		{ name: __( 'Signal', 'msc-diary' ), color: '#b3402a' },
		{ name: __( 'Tagebuch-Akzent', 'msc-diary' ), color: '#a3552b' },
		{ name: __( 'Petrol', 'msc-diary' ), color: '#2e5d63' },
	];

	function colorField( key, label, attrs, setAttrs ) {
		return el( BaseControl, {
			key: key,
			label: label,
			className: 'msc-editor-color',
		}, el( ColorPalette, {
			colors: DESIGN_COLORS,
			value: attrs[ key ] || '',
			clearable: true,
			onChange: function ( value ) {
				var change = {};
				change[ key ] = value || '';
				setAttrs( change );
			},
		} ) );
	}

	/**
	 * Design-Panel: Farben, Abrundung, Schaltflächen-Form/-Größe.
	 * Stil-Vorlagen (Papier/Minimal/Dunkel/Kontrast) liegen separat unter „Stil“.
	 */
	function designPanel( attrs, setAttrs ) {
		return el( PanelBody, { title: __( 'Design', 'msc-diary' ), initialOpen: false },
			el( 'p', { className: 'components-base-control__help' },
				__( 'Vorlagen wie Papier, Minimal, Dunkel oder Kontrast findest du unter „Stil“ in den Block-Werkzeugen. Hier kannst du alles einzeln nachstellen.', 'msc-diary' ) ),
			colorField( 'accentColor', __( 'Akzentfarbe (Schaltflächen, Markierungen)', 'msc-diary' ), attrs, setAttrs ),
			colorField( 'surfaceColor', __( 'Hintergrundfarbe (Papier)', 'msc-diary' ), attrs, setAttrs ),
			colorField( 'textColor', __( 'Textfarbe', 'msc-diary' ), attrs, setAttrs ),
			colorField( 'lineColor', __( 'Linienfarbe (Rahmen, Trenner)', 'msc-diary' ), attrs, setAttrs ),
			el( RangeControl, {
				label: __( 'Abrundung der Karten (px)', 'msc-diary' ),
				help: __( '0 = Theme-Standard.', 'msc-diary' ),
				value: attrs.radius,
				min: 0,
				max: 30,
				onChange: function ( value ) { setAttrs( { radius: value } ); },
			} ),
			el( SelectControl, {
				label: __( 'Form der Schaltflächen', 'msc-diary' ),
				value: attrs.buttonShape,
				options: [
					{ value: '', label: __( 'Theme-Standard', 'msc-diary' ) },
					{ value: 'eckig', label: __( 'Eckig', 'msc-diary' ) },
					{ value: 'gerundet', label: __( 'Gerundet', 'msc-diary' ) },
					{ value: 'rund', label: __( 'Rund (Pill)', 'msc-diary' ) },
				],
				onChange: function ( value ) { setAttrs( { buttonShape: value } ); },
			} ),
			el( SelectControl, {
				label: __( 'Größe der Schaltflächen', 'msc-diary' ),
				value: attrs.buttonSize,
				options: [
					{ value: '', label: __( 'Theme-Standard', 'msc-diary' ) },
					{ value: 'klein', label: __( 'Klein', 'msc-diary' ) },
					{ value: 'mittel', label: __( 'Mittel', 'msc-diary' ) },
					{ value: 'gross', label: __( 'Groß', 'msc-diary' ) },
				],
				onChange: function ( value ) { setAttrs( { buttonSize: value } ); },
			} )
		);
	}

	/**
	 * Vorschau des serverseitig gerenderten Blocks.
	 */
	function preview( props ) {
		if ( ! ServerSideRender ) {
			return el( Placeholder, { label: props.name.split( '/' )[ 1 ] },
				__( 'Vorschau nicht verfügbar.', 'msc-diary' ) );
		}
		return el( ServerSideRender, {
			block: props.name,
			attributes: props.attributes,
		} );
	}

	/**
	 * Edit-Ansicht: Randleiste + Vorschau.
	 */
	function edit( panels ) {
		return function ( props ) {
			var attrs = props.attributes;
			var setAttrs = props.setAttributes;
			return [
				el( InspectorControls, { key: 'inspector' }, panels( attrs, setAttrs ) ),
				el( 'div', { key: 'preview' }, preview( props ) ),
			];
		};
	}

	/* --- Block: Kalenderblatt --------------------------------------------- */

	registerBlockType( 'msc-diary/kalenderblatt', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Zeitraum', 'msc-diary' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Ansicht', 'msc-diary' ),
						value: attrs.mode,
						options: [
							{ value: 'week', label: __( 'Woche', 'msc-diary' ) },
							{ value: 'month', label: __( 'Monat', 'msc-diary' ) },
							{ value: 'quarter', label: __( 'Quartal', 'msc-diary' ) },
						],
						onChange: function ( value ) { setAttrs( { mode: value } ); },
					} ),
					el( ToggleControl, {
						label: __( 'Umschalter Woche/Monat/Quartal anzeigen', 'msc-diary' ),
						checked: !! attrs.allowModeSwitch,
						onChange: function ( value ) { setAttrs( { allowModeSwitch: value } ); },
					} ),
					el( RangeControl, {
						label: __( 'Maximale Einträge pro Zeitraum', 'msc-diary' ),
						help: __( '0 = unbegrenzt.', 'msc-diary' ),
						value: attrs.maxEntries,
						min: 0,
						max: 100,
						onChange: function ( value ) { setAttrs( { maxEntries: value } ); },
					} ),
					toggles( attrs, setAttrs, [ 'allowFuture' ] ),
				),
				el( PanelBody, { title: __( 'Inhalt', 'msc-diary' ), initialOpen: false },
					toggles( attrs, setAttrs, [ 'showImages', 'showTitle', 'showDate', 'showExcerpt', 'emptyFallback' ] ),
					excerptRange( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Bilder & Filter', 'msc-diary' ), initialOpen: false },
					el( SizeSelect, {
						value: attrs.imageSize,
						onChange: function ( value ) { setAttrs( { imageSize: value } ); },
					} ),
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Blättergalerie -------------------------------------------- */

	registerBlockType( 'msc-diary/blaettergalerie', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Blätterstapel', 'msc-diary' ), initialOpen: true },
					el( RangeControl, {
						label: __( 'Anzahl Einträge', 'msc-diary' ),
						value: attrs.count,
						min: 2,
						max: 30,
						onChange: function ( value ) { setAttrs( { count: value } ); },
					} ),
				),
				el( PanelBody, { title: __( 'Inhalt', 'msc-diary' ), initialOpen: false },
					toggles( attrs, setAttrs, [ 'showImages', 'showTitle', 'showDate', 'showExcerpt' ] ),
					excerptRange( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Bilder & Filter', 'msc-diary' ), initialOpen: false },
					el( SizeSelect, {
						value: attrs.imageSize,
						onChange: function ( value ) { setAttrs( { imageSize: value } ); },
					} ),
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Einträge-Galerie ------------------------------------------- */

	registerBlockType( 'msc-diary/eintraege-galerie', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Galerie', 'msc-diary' ), initialOpen: true },
					el( RangeControl, {
						label: __( 'Spalten (Desktop)', 'msc-diary' ),
						value: attrs.columns,
						min: 1,
						max: 6,
						onChange: function ( value ) { setAttrs( { columns: value } ); },
					} ),
					el( RangeControl, {
						label: __( 'Einträge pro Seite', 'msc-diary' ),
						value: attrs.count,
						min: 1,
						max: 50,
						onChange: function ( value ) { setAttrs( { count: value } ); },
					} ),
					timeframeOrderSelects( attrs, setAttrs ),
					toggles( attrs, setAttrs, [ 'periodNav' ] ),
					anzahlSelect( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Inhalt', 'msc-diary' ), initialOpen: false },
					toggles( attrs, setAttrs, [
						'showImages', 'showTitle', 'showDate', 'showExcerpt',
						'showComments', 'lightbox', 'loadMore',
					] ),
					excerptRange( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Bilder & Filter', 'msc-diary' ), initialOpen: false },
					el( SizeSelect, {
						value: attrs.imageSize,
						onChange: function ( value ) { setAttrs( { imageSize: value } ); },
					} ),
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Zweispaltig ------------------------------------------------ */

	registerBlockType( 'msc-diary/zweispaltig', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Raster', 'msc-diary' ), initialOpen: true },
					el( RangeControl, {
						label: __( 'Einträge pro Seite', 'msc-diary' ),
						value: attrs.count,
						min: 1,
						max: 50,
						onChange: function ( value ) { setAttrs( { count: value } ); },
					} ),
					timeframeOrderSelects( attrs, setAttrs ),
					toggles( attrs, setAttrs, [ 'periodNav' ] ),
					anzahlSelect( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Inhalt', 'msc-diary' ), initialOpen: false },
					toggles( attrs, setAttrs, [
						'showImages', 'showTitle', 'showDate', 'showExcerpt',
						'showComments', 'lightbox', 'loadMore',
					] ),
					excerptRange( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Bilder & Filter', 'msc-diary' ), initialOpen: false },
					el( SizeSelect, {
						value: attrs.imageSize,
						onChange: function ( value ) { setAttrs( { imageSize: value } ); },
					} ),
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Liste ------------------------------------------------------ */

	registerBlockType( 'msc-diary/liste', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Liste', 'msc-diary' ), initialOpen: true },
					el( RangeControl, {
						label: __( 'Einträge pro Seite', 'msc-diary' ),
						value: attrs.count,
						min: 1,
						max: 50,
						onChange: function ( value ) { setAttrs( { count: value } ); },
					} ),
					el( RangeControl, {
						label: __( 'Spalten (Desktop)', 'msc-diary' ),
						help: __( '1 Spalte zeigt Trennlinien zwischen den Zeilen.', 'msc-diary' ),
						value: attrs.columns,
						min: 1,
						max: 6,
						onChange: function ( value ) { setAttrs( { columns: value } ); },
					} ),
					timeframeOrderSelects( attrs, setAttrs ),
					toggles( attrs, setAttrs, [ 'periodNav' ] ),
					anzahlSelect( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Inhalt', 'msc-diary' ), initialOpen: false },
					toggles( attrs, setAttrs, [
						'showImages', 'showTitle', 'showDate', 'showExcerpt',
						'showComments', 'lightbox', 'loadMore',
					] ),
					excerptRange( attrs, setAttrs ),
				),
				el( PanelBody, { title: __( 'Bilder & Filter', 'msc-diary' ), initialOpen: false },
					el( SizeSelect, {
						value: attrs.imageSize,
						onChange: function ( value ) { setAttrs( { imageSize: value } ); },
					} ),
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Jahres-Kalender --------------------------------------------- */

	registerBlockType( 'msc-diary/jahr', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Jahres-Kalender', 'msc-diary' ), initialOpen: true },
					toggles( attrs, setAttrs, [ 'showThumbs', 'allowFuture' ] ),
				),
				el( PanelBody, { title: __( 'Filter', 'msc-diary' ), initialOpen: false },
					categoryField( attrs, setAttrs ),
				),
				designPanel( attrs, setAttrs ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Heutiger Rückblick ------------------------------------------ */

	registerBlockType( 'msc-diary/rueckblick', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Heutiger Rückblick', 'msc-diary' ), initialOpen: true },
					el( 'p', { className: 'components-base-control__help' },
						__( 'Zeigt täglich einen anderen, zufällig gewählten Eintrag – typischerweise im Kopfzeilen-Template-Part unter dem Logo.', 'msc-diary' ) ),
					toggles( attrs, setAttrs, [ 'logoEinzug' ] ),
				),
				el( PanelBody, { title: __( 'Filter', 'msc-diary' ), initialOpen: false },
					rueckblickFilterFields( attrs, setAttrs ),
				),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	/* --- Block: Ansichten (Umschalter + Ansicht) ----------------------------- */

	registerBlockType( 'msc-diary/ansichten', {
		edit: edit( function ( attrs, setAttrs ) {
			return [
				el( PanelBody, { title: __( 'Ansichten', 'msc-diary' ), initialOpen: true },
					el( 'p', { className: 'components-base-control__help' },
						__( 'Stellt je nach URL-Variable ?ansicht= eine der fünf Ansichten dar; ohne Variable die Vorgabe-Ansicht. Die Ausrichtung des Blocks (Breit/Vollständig) steuert die Inhaltsbreite.', 'msc-diary' ) ),
					el( SelectControl, {
						label: __( 'Vorgabe-Ansicht', 'msc-diary' ),
						value: attrs.defaultView,
						options: [
							{ value: 'kalender', label: __( 'Kalenderblatt', 'msc-diary' ) },
							{ value: 'galerie', label: __( 'Galerie', 'msc-diary' ) },
							{ value: 'zwei', label: __( 'Zweispaltig', 'msc-diary' ) },
							{ value: 'liste', label: __( 'Liste', 'msc-diary' ) },
							{ value: 'jahr', label: __( 'Jahres-Kalender', 'msc-diary' ) },
						],
						onChange: function ( value ) { setAttrs( { defaultView: value } ); },
					} ),
					anzahlSelect( attrs, setAttrs ),
				),
			];
		} ),
		save: function () {
			return null;
		},
	} );
} )( window.wp );
