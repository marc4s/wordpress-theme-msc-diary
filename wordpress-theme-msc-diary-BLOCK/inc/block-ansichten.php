<?php
/**
 * Block „Ansichten“ (msc-diary/ansichten): Umschalter + aktive Ansicht.
 *
 * Portiert aus dem klassischen Theme (home.php + Customizer-Panel
 * „Tagebuch-Startseite“): Der Block zeigt den Ansichtsumschalter
 * (Jahr / Kalenderblatt / Galerie / Zweispaltig / Liste) und darunter die
 * aktuell gewählte Ansicht — gerufen werden die Render-Funktionen der
 * sechs Ansichts-Blöcke direkt, nicht per Shortcode.
 *
 * Ohne JavaScript wechselt der Umschalter per Link (URL-Variable
 * ?ansicht=kalender|galerie|zwei|liste|jahr). Vorgabe-Ansicht und Eintragszahl
 * der Raster-Ansichten stellt man im Block-Editor ein, die Inhaltsbreite über
 * das native Ausrichten des Blocks („Breit“ = breite Fläche, „Vollständig“ =
 * ganze Fensterbreite). Die Deep-Link-Variablen ?ansicht=…, ?kalender=…,
 * ?jahr=… und ?anzahl=… bleiben beim Wechsel erhalten und gehen den Vorgaben
 * vor. Die Ansicht-Render-Funktionen lesen die Zeitraum-Deep-Links
 * (?kalender=, ?jahr=, ?anzahl=) selbst.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Erlaubte Werte für die Vorgabe-Ansicht.
 *
 * @return string[]
 */
function msc_diary_home_views(): array {
	return array( 'kalender', 'galerie', 'zwei', 'liste', 'jahr' );
}

/**
 * Erlaubte Werte für die Eintragszahl (0 = alle).
 *
 * @return int[]
 */
function msc_diary_home_anzahl_steps(): array {
	return array( 25, 50, 100, 0 );
}

/**
 * Vorgabe-Ansicht bereinigen.
 *
 * @param mixed $value Eingabewert.
 * @return string
 */
function msc_diary_sanitize_home_view( $value ): string {
	return in_array( $value, msc_diary_home_views(), true ) ? $value : 'kalender';
}

/**
 * Eintragszahl bereinigen (25/50/100/0).
 *
 * @param mixed $value Eingabewert.
 * @return int
 */
function msc_diary_sanitize_home_anzahl( $value ): int {
	return in_array( (int) $value, msc_diary_home_anzahl_steps(), true ) ? (int) $value : 100;
}

/**
 * Block-Callback: msc-diary/ansichten.
 *
 * Umschalter (msc-viewswitch) + aktive Ansicht. Ohne Beiträge liefern die
 * Ansichts-Render-Funktionen ihre Leer-Meldung (msc-empty) — der
 * Umschalter bleibt sichtbar.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @return string HTML.
 */
function msc_diary_render_ansichten( $attributes ): string {
	$attrs = is_array( $attributes ) ? $attributes : array();

	/* Aktive Ansicht: Deep-Link ?ansicht= geht vor, sonst Block-Vorgabe. */
	$ansicht = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $ansicht, msc_diary_home_views(), true ) ) {
		$ansicht = msc_diary_sanitize_home_view( $attrs['defaultView'] ?? 'kalender' );
	}

	/* Eintragszahl der Raster-Ansichten (die ?anzahl=…-Auflösung übernimmt
	 * das Zeitraum-Steuerelement selbst). */
	$anzahl = msc_diary_sanitize_home_anzahl( $attrs['anzahl'] ?? 100 );

	/* Inhaltsbreite über das native Ausrichten des Blocks: „wide“ (breite
	 * Fläche, Vorgabe) oder „full“ (ganze Fensterbreite). */
	$breite = 'full' === ( $attrs['align'] ?? '' ) ? 'full' : 'wide';

	$nav = array(
		'<nav class="msc-viewswitch" aria-label="' . esc_attr__( 'Ansicht wählen', 'msc-diary' ) . '">',
		"\t" . '<a class="msc-viewswitch__btn' . ( 'jahr' === $ansicht ? ' is-active' : '' ) . '"',
		"\t\t" . 'href="' . esc_url( add_query_arg( 'ansicht', 'jahr' ) ) . '"',
		"\t\t" . 'aria-pressed="' . ( 'jahr' === $ansicht ? 'true' : 'false' ) . '">',
		"\t\t" . esc_html__( 'Jahr', 'msc-diary' ),
		"\t" . '</a>',
		"\t" . '<a class="msc-viewswitch__btn' . ( 'kalender' === $ansicht ? ' is-active' : '' ) . '"',
		"\t\t" . 'href="' . esc_url( add_query_arg( 'ansicht', 'kalender' ) ) . '"',
		"\t\t" . 'aria-pressed="' . ( 'kalender' === $ansicht ? 'true' : 'false' ) . '">',
		"\t\t" . esc_html__( 'Kalenderblatt', 'msc-diary' ),
		"\t" . '</a>',
		"\t" . '<a class="msc-viewswitch__btn' . ( 'galerie' === $ansicht ? ' is-active' : '' ) . '"',
		"\t\t" . 'href="' . esc_url( add_query_arg( 'ansicht', 'galerie' ) ) . '"',
		"\t\t" . 'aria-pressed="' . ( 'galerie' === $ansicht ? 'true' : 'false' ) . '">',
		"\t\t" . esc_html__( 'Galerie', 'msc-diary' ),
		"\t" . '</a>',
		"\t" . '<a class="msc-viewswitch__btn' . ( 'zwei' === $ansicht ? ' is-active' : '' ) . '"',
		"\t\t" . 'href="' . esc_url( add_query_arg( 'ansicht', 'zwei' ) ) . '"',
		"\t\t" . 'aria-pressed="' . ( 'zwei' === $ansicht ? 'true' : 'false' ) . '">',
		"\t\t" . esc_html__( 'Zweispaltig', 'msc-diary' ),
		"\t" . '</a>',
		"\t" . '<a class="msc-viewswitch__btn' . ( 'liste' === $ansicht ? ' is-active' : '' ) . '"',
		"\t\t" . 'href="' . esc_url( add_query_arg( 'ansicht', 'liste' ) ) . '"',
		"\t\t" . 'aria-pressed="' . ( 'liste' === $ansicht ? 'true' : 'false' ) . '">',
		"\t\t" . esc_html__( 'Liste', 'msc-diary' ),
		"\t" . '</a>',
		'</nav>',
	);

	if ( 'galerie' === $ansicht ) {
		$inhalt = msc_diary_render_eintraege_galerie(
			array( 'align' => $breite, 'periodNav' => true, 'anzahl' => $anzahl )
		);
	} elseif ( 'zwei' === $ansicht ) {
		$inhalt = msc_diary_render_zweispaltig(
			array( 'align' => $breite, 'anzahl' => $anzahl )
		);
	} elseif ( 'liste' === $ansicht ) {
		$inhalt = msc_diary_render_liste(
			array( 'align' => $breite, 'anzahl' => $anzahl )
		);
	} elseif ( 'jahr' === $ansicht ) {
		$inhalt = msc_diary_render_jahr( array( 'align' => $breite ) );
	} else {
		$inhalt = msc_diary_render_kalenderblatt( array( 'align' => $breite ) );
	}

	return implode( "\n", $nav ) . "\n" . $inhalt;
}
