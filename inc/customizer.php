<?php
/**
 * Customizer: Grundeinstellungen der Tagebuch-Startseite.
 *
 * Die Startseite (home.php) zeigt vier Ansichten hinter einem Umschalter.
 * Hier lassen sich die Vorgaben einstellen, ohne am Template zu arbeiten:
 *
 * - Standard-Ansicht (kalender | galerie | zwei | liste)
 * - Einträge pro Ladevorgang der Raster-Ansichten (25/50/100/alle) –
 *   die Voreinstellung der Lade-Auswahl im Zeitraum-Steuerelement;
 *   Deep-Links (?anzahl=…) und Shortcode-Attribute (anzahl="…") gehen vor.
 *
 * Alles läuft über WordPress-Kern (get_theme_mod, keine eigenen Tabellen).
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Erlaubte Werte für die Standard-Ansicht.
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
 * Customizer-Panel registrieren (customize_register).
 *
 * @param WP_Customize_Manager $wp_customize Customizer-Instanz.
 * @return void
 */
function msc_diary_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'msc_diary_start',
		array(
			'title'       => __( 'Tagebuch-Startseite', 'msc-diary' ),
			'description' => __( 'Voreinstellungen für die Ansichten auf der Startseite (Beitragsindex). Besucher können über den Umschalter jederzeit selbst wechseln.', 'msc-diary' ),
			'priority'    => 35,
		)
	);

	/* Standard-Ansicht. */
	$wp_customize->add_setting(
		'msc_diary_home_view',
		array(
			'default'           => 'kalender',
			'sanitize_callback' => 'msc_diary_sanitize_home_view',
		)
	);
	$wp_customize->add_control(
		'msc_diary_home_view',
		array(
			'label'   => __( 'Standard-Ansicht', 'msc-diary' ),
			'section' => 'msc_diary_start',
			'type'    => 'select',
			'choices' => array(
				'kalender' => __( 'Kalenderblatt', 'msc-diary' ),
				'galerie'  => __( 'Galerie', 'msc-diary' ),
				'zwei'     => __( 'Zweispaltig', 'msc-diary' ),
				'liste'    => __( 'Liste', 'msc-diary' ),
				'jahr'     => __( 'Kalender (Jahresübersicht)', 'msc-diary' ),
			),
		)
	);

	/* Einträge pro Ladevorgang (Raster-Ansichten mit Zeitraum-Steuerelement). */
	$wp_customize->add_setting(
		'msc_diary_home_anzahl',
		array(
			'default'           => 100,
			'sanitize_callback' => 'msc_diary_sanitize_home_anzahl',
		)
	);
	$wp_customize->add_control(
		'msc_diary_home_anzahl',
		array(
			'label'       => __( 'Einträge pro Ladevorgang', 'msc-diary' ),
			'description' => __( 'Voreingestellte Auswahl der Raster-Ansichten (Galerie, Zweispaltig, Liste): wie viele Einträge pro Zeitraum geladen werden.', 'msc-diary' ),
			'section'     => 'msc_diary_start',
			'type'        => 'select',
			'choices'     => array(
				25  => '25',
				50  => '50',
				100 => '100',
				0   => __( 'Alle', 'msc-diary' ),
			),
		)
	);

	/* Inhaltsbreite: breite Fläche (bisher) oder ganze Fensterbreite. */
	$wp_customize->add_setting(
		'msc_diary_home_width',
		array(
			'default'           => 'wide',
			'sanitize_callback' => 'msc_diary_sanitize_home_width',
		)
	);
	$wp_customize->add_control(
		'msc_diary_home_width',
		array(
			'label'       => __( 'Inhaltsbreite', 'msc-diary' ),
			'description' => __( 'Ansichten füllen die breite Fläche (bis 1200 Pixel) oder die volle Fensterbreite (ab 782 Pixel Bildschirmbreite).', 'msc-diary' ),
			'section'     => 'msc_diary_start',
			'type'        => 'select',
			'choices'     => array(
				'wide' => __( 'Breite Fläche (Standard)', 'msc-diary' ),
				'full' => __( 'Ganze Fensterbreite', 'msc-diary' ),
			),
		)
	);
}
add_action( 'customize_register', 'msc_diary_customize_register' );

/**
 * Standard-Ansicht bereinigen.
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
 * Inhaltsbreite bereinigen (wide|full).
 *
 * @param mixed $value Eingabewert.
 * @return string
 */
function msc_diary_sanitize_home_width( $value ): string {
	return in_array( $value, array( 'wide', 'full' ), true ) ? $value : 'wide';
}
