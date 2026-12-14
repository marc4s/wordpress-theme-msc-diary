<?php
/**
 * Shortcodes für die Tagebuch-Ansichten (klassisches Theme).
 *
 * [msc_kalenderblatt]    – Einträge eines Zeitraums als „Papierblatt"
 * [msc_blaettergalerie]  – Blättergalerie mit Buch-Effekt
 * [msc_eintraege_galerie]– Galerie (konfigurierbares Raster)
 * [msc_zweispaltig]      – zweispaltige Ansicht (zwei Spalten großer Karten)
 * [msc_liste]            – Listenansicht (kompakte Zeilen)
 * [msc_jahr]             – Jahres-Kalender („Kalender")
 *
 * Die Shortcodes rufen exakt dieselben Render-Funktionen auf wie früher
 * die Blöcke – Markup, Klassen und JS-Verträge bleiben identisch.
 * Attribute werden wie im Block-Editor benannt (z. B. showExcerpt="nein",
 * align="wide", className="is-style-papier"); zusätzlich ist class="" als
 * Alias für className erlaubt.
 *
 * Der Frühfilter auf the_content (Priorität 8, vor wpautop) expandiert die
 * Ansichts-Shortcodes vorab, damit wpautop das empfindliche Markup (SVG,
 * data-Attribute, dialog-Elemente) nicht mit Leerzeilen-<p>s zerschießt.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode-Tagnamen der Ansichten (für den wpautop-Frühfilter).
 *
 * @return string[]
 */
function msc_diary_shortcode_tags(): array {
	return array(
		'msc_kalenderblatt',
		'msc_blaettergalerie',
		'msc_eintraege_galerie',
		'msc_zweispaltig',
		'msc_liste',
		'msc_jahr',
	);
}

/**
 * Shortcode-Attribute normalisieren und gegen ein Block-Schema bereinigen.
 *
 * Shortcode-Attribute kommen immer als Strings – boolesche Werte würden
 * sonst im Schema-Sanitizer ((bool) "false") zu true. Daher hier pro
 * Schematyp vornormalisieren:
 *
 * - bool:   "" (= Attribut ohne Wert) sowie 1/true/yes/on/ja/an → true,
 *           0/false/no/off/nein/aus → false
 * - int:    nur reine Ziffernfolgen → int, sonst Schema-Clamping
 * - enum:   bleibt String (Sanitizer wirft Unbekanntes weg)
 * - alle:   "" ohne Bool-Schema wird verworfen (= Default behalten)
 *
 * Danach läuft alles über denselben Sanitizer wie die REST-Routen und wird
 * gegen die Block-Defaults gemergt – inklusive className/align.
 *
 * @param string $block Block-Slug (kalenderblatt | blaettergalerie | eintraege-galerie | zweispaltig | liste | jahr).
 * @param array  $raw   Rohe Shortcode-Attribute.
 * @return array<string,mixed>
 */
function msc_diary_prepare_shortcode_atts( string $block, array $raw ): array {
	// class="" als bequemer Alias für className (klassischer Editor).
	if ( isset( $raw['class'] ) && ! isset( $raw['className'] ) ) {
		$raw['className'] = $raw['class'];
	}
	unset( $raw['class'] );

	$schemas = msc_diary_attr_schemas();
	$schema  = isset( $schemas[ $block ] ) ? $schemas[ $block ] : array();

	$normalized = array();
	foreach ( $raw as $key => $value ) {
		if ( ! array_key_exists( $key, $schema ) || ! is_string( $value ) ) {
			$normalized[ $key ] = $value;
			continue;
		}

		$type  = (string) $schema[ $key ]['type'];
		$value = trim( $value );

		if ( 'bool' === $type ) {
			if ( '' === $value ) {
				$normalized[ $key ] = true;
				continue;
			}
			$lower = strtolower( $value );
			if ( in_array( $lower, array( '0', 'false', 'no', 'off', 'nein', 'aus' ), true ) ) {
				$normalized[ $key ] = false;
			} else {
				$normalized[ $key ] = true;
			}
			continue;
		}

		if ( '' === $value ) {
			// Leerer String bei Nicht-Bools: Feld einfach weglassen (Default).
			continue;
		}

		if ( 'int' === $type && preg_match( '/^-?\d+$/', $value ) ) {
			$normalized[ $key ] = (int) $value;
			continue;
		}

		$normalized[ $key ] = $value;
	}

	$attrs = msc_diary_sanitize_attrs( $block, $normalized );

	$defaults = array();
	if ( 'kalenderblatt' === $block ) {
		$defaults = msc_diary_kalenderblatt_defaults();
	} elseif ( 'blaettergalerie' === $block ) {
		$defaults = msc_diary_blaettergalerie_defaults();
	} elseif ( 'eintraege-galerie' === $block ) {
		$defaults = msc_diary_eintraege_galerie_defaults();
	} elseif ( 'zweispaltig' === $block ) {
		$defaults = msc_diary_zweispaltig_defaults();
	} elseif ( 'liste' === $block ) {
		$defaults = msc_diary_liste_defaults();
	} elseif ( 'jahr' === $block ) {
		$defaults = msc_diary_jahr_defaults();
	}

	return wp_parse_args( $attrs, $defaults );
}

/**
 * [msc_kalenderblatt] – Kalenderblatt-Ansicht (Woche/Monat/Quartal).
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_kalenderblatt( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'kalenderblatt', is_array( $atts ) ? $atts : array() );

	$view = msc_diary_kalenderblatt_view( $attrs, array( 'deep_link' => true ) );

	return $view['html'];
}

/**
 * [msc_blaettergalerie] – Blättergalerie mit Buch-Effekt.
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_blaettergalerie( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'blaettergalerie', is_array( $atts ) ? $atts : array() );

	return msc_diary_render_blaettergalerie( $attrs );
}

/**
 * [msc_eintraege_galerie] – Galerie (konfigurierbares Eintrags-Raster).
 *
 * Mit periodNav arbeitet das Zeitraum-Steuerelement über die URL-Variablen
 * ?galerie= (Periode) und ?anzahl= (Eintragszahl) – auch ohne JavaScript.
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_eintraege_galerie( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'eintraege-galerie', is_array( $atts ) ? $atts : array() );

	return msc_diary_render_eintraege_galerie( $attrs, array( 'deep_link' => true ) );
}

/**
 * [msc_zweispaltig] – zweispaltige Ansicht (zwei Spalten großer Karten).
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_zweispaltig( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'zweispaltig', is_array( $atts ) ? $atts : array() );

	return msc_diary_render_zweispaltig( $attrs, array( 'deep_link' => true ) );
}

/**
 * [msc_liste] – Listenansicht (kompakte Zeilen mit kleinem Thumbnail).
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_liste( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'liste', is_array( $atts ) ? $atts : array() );

	return msc_diary_render_liste( $attrs, array( 'deep_link' => true ) );
}

/**
 * [msc_jahr] – Jahres-Kalender (zwölf Monatsblätter, „Kalender“-Ansicht).
 *
 * Ohne JavaScript über die URL-Variable ?jahr=2026 blättern; Monate und
 * Tage sind echte Links (Kalenderblatt bzw. Beitrag).
 *
 * @param array|string $atts Shortcode-Attribute.
 * @return string
 */
function msc_diary_shortcode_jahr( $atts ): string {
	$attrs = msc_diary_prepare_shortcode_atts( 'jahr', is_array( $atts ) ? $atts : array() );

	return msc_diary_render_jahr( $attrs, array( 'deep_link' => true ) );
}

/**
 * Shortcodes registrieren.
 */
function msc_diary_register_shortcodes(): void {
	add_shortcode( 'msc_kalenderblatt', 'msc_diary_shortcode_kalenderblatt' );
	add_shortcode( 'msc_blaettergalerie', 'msc_diary_shortcode_blaettergalerie' );
	add_shortcode( 'msc_eintraege_galerie', 'msc_diary_shortcode_eintraege_galerie' );
	add_shortcode( 'msc_zweispaltig', 'msc_diary_shortcode_zweispaltig' );
	add_shortcode( 'msc_liste', 'msc_diary_shortcode_liste' );
	add_shortcode( 'msc_jahr', 'msc_diary_shortcode_jahr' );
}

/**
 * Die Raster-Ansichts-Shortcodes VOR wpautop expandieren (the_content, Prio 8).
 *
 * wpautop läuft auf Priorität 10 und würde um die mehrzeilige Ausgabe
 * zusätzliche <p>-Tags setzen; der reguläre do_shortcode-Lauf (Prio 11)
 * käme zu spät. Deshalb hier vorab nur unsere Tags ersetzen – alles andere
 * (inkl. anderer Shortcodes) bleibt unangetastet. Rekursiv ist das
 * gefahrlos: In der eingefügten Ausgabe stecken keine Shortcode-Tags mehr.
 *
 * @param string $content Beitragstext.
 * @return string
 */
function msc_diary_expand_view_shortcodes( $content ): string {
	if ( ! is_string( $content ) || false === strpos( $content, '[' ) ) {
		return $content;
	}

	$pattern = get_shortcode_regex( msc_diary_shortcode_tags() );

	return (string) preg_replace_callback(
		"/$pattern/",
		static function ( array $m ): string {
			return do_shortcode_tag( $m );
		},
		$content
	);
}

msc_diary_register_shortcodes();
add_filter( 'the_content', 'msc_diary_expand_view_shortcodes', 8 );
