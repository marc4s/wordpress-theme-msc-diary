<?php
/**
 * Customizer: Grundeinstellungen der Tagebuch-Startseite und Farbvariation.
 *
 * Die Startseite (home.php) zeigt vier Ansichten hinter einem Umschalter.
 * Hier lassen sich die Vorgaben einstellen, ohne am Template zu arbeiten:
 *
 * - Standard-Ansicht (kalender | galerie | zwei | liste | jahr)
 * - Einträge pro Ladevorgang der Raster-Ansichten (25/50/100/alle) –
 *   die Voreinstellung der Lade-Auswahl im Zeitraum-Steuerelement;
 *   Deep-Links (?anzahl=…) und Shortcode-Attribute (anzahl="…") gehen vor.
 * - Inhaltsbreite (breite Fläche | ganze Fensterbreite)
 *
 * Daneben (site-weit, nicht nur Startseite): die Farbvariation
 * („Tagebuch-Farben“) – wählt eine der Palette in msc_diary_color_schemes();
 * „standard“ lässt das theme.json-Design unverändert, alle anderen setzen
 * die Klasse msc-scheme-<slug> auf <body> (Stile in assets/css/schemes.css).
 * Und der Abschnitt „Heutiger Rückblick“ – schränkt die tägliche
 * Zufallszeile der Kopfzeile nach Begriffen ein (Positiv-/Negativliste,
 * kommagetrennt; geprüft wird gegen Titel und Artikeltext, gelesen von
 * msc_diary_rueckblick_filter()). Daneben der Abschnitt „Tagebuch-Zugang“
 * – blendet die Einträge für nicht eingeloggte Besucher aus
 * (msc_diary_hide_entries_guests, gelesen von
 * msc_diary_entries_gated_for_visitor()).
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
 * Farbvariationen: Slug => Bezeichnung. „standard“ ist das theme.json-
 * Design (Papier & Kupfer) und setzt keine body-Klasse; die übrigen Slugs
 * entsprechen den Blöcken body.msc-scheme-* in assets/css/schemes.css.
 *
 * @return array<string, string>
 */
function msc_diary_color_schemes(): array {
	return array(
		'standard' => __( 'Papier & Kupfer (Standard)', 'msc-diary' ),
		'salbei'   => __( 'Salbei', 'msc-diary' ),
		'ozean'    => __( 'Ozean', 'msc-diary' ),
		'beere'    => __( 'Beere', 'msc-diary' ),
		'nacht'    => __( 'Nacht', 'msc-diary' ),
	);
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
				'jahr'     => __( 'Jahr (Jahres-Kalender)', 'msc-diary' ),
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

	/* Farbvariation (site-weit: alle Ansichten und Templates). */
	$wp_customize->add_section(
		'msc_diary_farben',
		array(
			'title'       => __( 'Tagebuch-Farben', 'msc-diary' ),
			'description' => __( 'Farbliche Stimmung des gesamten Tagebuchs. „Standard“ behält das Papier-&-Kupfer-Design; die Varianten tauschen nur die Farbtöne, kein Layout.', 'msc-diary' ),
			'priority'    => 36,
		)
	);

	$wp_customize->add_setting(
		'msc_diary_color_scheme',
		array(
			'default'           => 'standard',
			'sanitize_callback' => 'msc_diary_sanitize_color_scheme',
		)
	);

	$wp_customize->add_control(
		'msc_diary_color_scheme',
		array(
			'label'   => __( 'Farbvariation', 'msc-diary' ),
			'section' => 'msc_diary_farben',
			'type'    => 'select',
			'choices' => msc_diary_color_schemes(),
		)
	);

	/* „Heutiger Rückblick“ (site-weit: Zufallszeile der Kopfzeile). */
	$wp_customize->add_section(
		'msc_diary_rueckblick',
		array(
			'title'       => __( 'Heutiger Rückblick', 'msc-diary' ),
			'description' => __( 'Die tägliche Zufallszeile unter der Kopfzeile nach Begriffen einschränken — kommagetrennt, geprüft wird gegen Titel und Artikeltext der Beiträge (Groß-/Kleinschreibung egal), leer = alle Beiträge. Innerhalb einer Liste genügt ein Begriff; beide Felder lassen sich kombinieren. Die Tages-Auswahl wandert dann nur durch die passenden Beiträge.', 'msc-diary' ),
			'priority'    => 37,
		)
	);

	/* Whitelist: Begriff muss im Titel/Artikeltext vorkommen. */
	$wp_customize->add_setting(
		'msc_diary_rueckblick_begriffe',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'msc_diary_rueckblick_begriffe',
		array(
			'label'       => __( 'Nur Beiträge mit diesen Begriffen', 'msc-diary' ),
			'description' => __( 'Kommagetrennt, z. B. Zugfahrt, Weihnachten — gewählt wird nur, wenn mindestens ein Begriff im Titel oder Artikeltext vorkommt. Leer = alle.', 'msc-diary' ),
			'section'     => 'msc_diary_rueckblick',
			'type'        => 'text',
		)
	);

	/* Blacklist: Begriff darf im Titel/Artikeltext nicht vorkommen. */
	$wp_customize->add_setting(
		'msc_diary_rueckblick_begriffe_ausschluss',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'msc_diary_rueckblick_begriffe_ausschluss',
		array(
			'label'       => __( 'Beiträge mit diesen Begriffen ausschließen', 'msc-diary' ),
			'description' => __( 'Kommagetrennt; kommt einer dieser Begriffe im Titel oder Artikeltext vor, wird der Beitrag nie gewählt.', 'msc-diary' ),
			'section'     => 'msc_diary_rueckblick',
			'type'        => 'text',
		)
	);

	/* „Tagebuch-Zugang“ (site-weit): Einträge für Nicht-Mitglieder ausblenden. */
	$wp_customize->add_section(
		'msc_diary_zugang',
		array(
			'title'       => __( 'Tagebuch-Zugang', 'msc-diary' ),
			'description' => __( 'Steuert, ob nicht eingeloggte Besucher die Einträge in den Tagebuch-Ansichten sehen. Die Einzelansicht bleibt durch den Zugangsschutz (Basic Auth / Plugin) geschützt.', 'msc-diary' ),
			'priority'    => 38,
		)
	);

	$wp_customize->add_setting(
		'msc_diary_hide_entries_guests',
		array(
			'default'           => false,
			'sanitize_callback' => 'msc_diary_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'msc_diary_hide_entries_guests',
		array(
			'label'       => __( 'Einträge für Nicht-Mitglieder ausblenden', 'msc-diary' ),
			'description' => __( 'Eingeschaltet: Nicht eingeloggte Besucher sehen in allen Tagebuch-Ansichten nur den Leer-Zustand („Keine Einträge …“) statt der Eintragskarten. Eingeloggte Besucher sehen unverändert alles.', 'msc-diary' ),
			'section'     => 'msc_diary_zugang',
			'type'        => 'checkbox',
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

/**
 * Farbvariation bereinigen (Slug aus msc_diary_color_schemes()).
 *
 * @param mixed $value Eingabewert.
 * @return string
 */
function msc_diary_sanitize_color_scheme( $value ): string {
	return is_string( $value ) && array_key_exists( $value, msc_diary_color_schemes() ) ? $value : 'standard';
}

/**
 * Checkbox bereinigen (Wahrheitswert).
 *
 * @param mixed $value Eingabewert.
 * @return bool
 */
function msc_diary_sanitize_checkbox( $value ): bool {
	return (bool) $value;
}

/**
 * Farbvariation als Klasse auf <body> (body_class-Filter).
 *
 * „standard“ (Vorgabe) fügt nichts hinzu — das theme.json-Design bleibt
 * unangetastet, und Seiten ohne eigene Variation zahlen kein Extra-CSS.
 * Die Klassen selbst stehen in assets/css/schemes.css.
 *
 * @param string[] $classes Bestehende Body-Klassen.
 * @return string[]
 */
function msc_diary_scheme_body_class( array $classes ): array {
	$scheme = get_theme_mod( 'msc_diary_color_scheme', 'standard' );
	if ( is_string( $scheme ) && 'standard' !== $scheme && array_key_exists( $scheme, msc_diary_color_schemes() ) ) {
		$classes[] = 'msc-scheme-' . $scheme;
	}
	return $classes;
}
add_filter( 'body_class', 'msc_diary_scheme_body_class' );
