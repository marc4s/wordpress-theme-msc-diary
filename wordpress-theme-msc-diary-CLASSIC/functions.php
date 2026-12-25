<?php
/**
 * MSC Diary – Theme-Bootstrap (klassisches Theme).
 *
 * Alles läuft über WordPress-Kern: Beiträge, Beitragsbilder, Kategorien,
 * REST-API, Shortcodes und PHP-Templates. Keine eigenen Datenbanktabellen.
 * Die sechs Tagebuch-Ansichten werden über die Shortcodes
 * [msc_kalenderblatt], [msc_blaettergalerie], [msc_eintraege_galerie],
 * [msc_zweispaltig], [msc_liste] und [msc_jahr]
 * in Beiträge/Seiten eingebunden (siehe inc/shortcodes.php).
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MSC_DIARY_VERSION', '2.9.2' );
define( 'MSC_DIARY_REST_NAMESPACE', 'msc-diary/v1' );

require_once get_theme_file_path( 'inc/periods.php' );
require_once get_theme_file_path( 'inc/render.php' );
require_once get_theme_file_path( 'inc/period-nav.php' );
require_once get_theme_file_path( 'inc/block-kalenderblatt.php' );
require_once get_theme_file_path( 'inc/block-blaettergalerie.php' );
require_once get_theme_file_path( 'inc/block-eintraege-galerie.php' );
require_once get_theme_file_path( 'inc/block-zweispaltig.php' );
require_once get_theme_file_path( 'inc/block-liste.php' );
require_once get_theme_file_path( 'inc/block-jahr.php' );
require_once get_theme_file_path( 'inc/shortcodes.php' );
require_once get_theme_file_path( 'inc/rest.php' );
require_once get_theme_file_path( 'inc/customizer.php' );
require_once get_theme_file_path( 'inc/template-tags.php' );

/**
 * Theme-Grundeinstellungen.
 */
function msc_diary_setup(): void {
	load_theme_textdomain( 'msc-diary', get_theme_file_path( 'languages' ) );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 400,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Hauptmenü', 'msc-diary' ),
		)
	);
}
add_action( 'after_setup_theme', 'msc_diary_setup' );

/**
 * Scripts registrieren (früh; Enqueue unten im wp_enqueue_scripts-Lauf).
 */
function msc_diary_register_assets(): void {
	$ver = MSC_DIARY_VERSION;

	wp_register_script( 'msc-diary-rest', get_theme_file_uri( 'assets/js/rest.js' ), array(), $ver, true );
	wp_localize_script(
		'msc-diary-rest',
		'mscDiary',
		array(
			'root' => esc_url_raw( rest_url( MSC_DIARY_REST_NAMESPACE ) ),
		)
	);

	wp_register_script( 'msc-diary-kalenderblatt', get_theme_file_uri( 'assets/js/kalenderblatt.js' ), array( 'msc-diary-rest' ), $ver, true );
	wp_register_script( 'msc-diary-blaettergalerie', get_theme_file_uri( 'assets/js/blaettergalerie.js' ), array( 'msc-diary-rest' ), $ver, true );
	/* Gemeinsames Script der Raster-Ansichten (Galerie, Zweispaltig, Liste). */
	wp_register_script( 'msc-diary-ansichten', get_theme_file_uri( 'assets/js/ansichten.js' ), array( 'msc-diary-rest' ), $ver, true );
	/* Jahres-Kalender („Kalender“-Ansicht). */
	wp_register_script( 'msc-diary-jahr', get_theme_file_uri( 'assets/js/jahr.js' ), array( 'msc-diary-rest' ), $ver, true );
}
add_action( 'init', 'msc_diary_register_assets', 0 );

/**
 * Frontend-Stylesheets und -Scripts.
 *
 * Styles kommen komplett mit (früher lud wp_enqueue_block_style sie nur bei
 * Block-Einsatz; ohne Blöcke ist die pauschale Ausgabe der kleinen Dateien
 * der saubere Ersatz). Scripts tun ohne passendes Markup nichts.
 */
function msc_diary_frontend_assets(): void {
	$ver = MSC_DIARY_VERSION;

	wp_enqueue_style( 'msc-diary-style', get_stylesheet_uri(), array(), $ver );
	wp_enqueue_style( 'msc-diary-site', get_theme_file_uri( 'assets/css/site.css' ), array( 'msc-diary-style' ), $ver );
	wp_enqueue_style( 'msc-diary-base', get_theme_file_uri( 'assets/css/base.css' ), array( 'msc-diary-site' ), $ver );
	wp_enqueue_style( 'msc-diary-variations', get_theme_file_uri( 'assets/css/variations.css' ), array( 'msc-diary-base' ), $ver );
	/* Farbvariationen (Customizer „Tagebuch-Farben“) — Preset-Overrides auf body.msc-scheme-*. */
	wp_enqueue_style( 'msc-diary-schemes', get_theme_file_uri( 'assets/css/schemes.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-kalenderblatt', get_theme_file_uri( 'assets/css/kalenderblatt.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-blaettergalerie', get_theme_file_uri( 'assets/css/blaettergalerie.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-eintraege-galerie', get_theme_file_uri( 'assets/css/eintraege-galerie.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-zweispaltig', get_theme_file_uri( 'assets/css/zweispaltig.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-liste', get_theme_file_uri( 'assets/css/liste.css' ), array( 'msc-diary-variations' ), $ver );
	wp_enqueue_style( 'msc-diary-jahr', get_theme_file_uri( 'assets/css/jahr.css' ), array( 'msc-diary-variations' ), $ver );

	wp_enqueue_script( 'msc-diary-rest' );
	wp_enqueue_script( 'msc-diary-kalenderblatt' );
	wp_enqueue_script( 'msc-diary-blaettergalerie' );
	wp_enqueue_script( 'msc-diary-ansichten' );
	wp_enqueue_script( 'msc-diary-jahr' );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'msc_diary_frontend_assets' );

/**
 * <html class="no-js"> setzen und per Script auf "js" umschalten.
 * So lassen sich Steuerlemente wie „Mehr laden" ohne JavaScript sauber ausblenden.
 */
function msc_diary_no_js_class( string $output ): string {
	return $output . ' class="no-js"';
}
add_filter( 'language_attributes', 'msc_diary_no_js_class' );

function msc_diary_no_js_swap(): void {
	echo "<script>document.documentElement.classList.remove('no-js');document.documentElement.classList.add('js');</script>\n";
}
add_action( 'wp_head', 'msc_diary_no_js_swap', 0 );

/**
 * Suchergebnisse auf die Tagebuch-Inhalte zuschneiden.
 *
 * Die Standard-Suche durchsucht nur veröffentlichte Inhalte und lässt
 * private Beiträge für Besucher ohne Leserechte außen vor. Die
 * Tagebuch-Ansichten zeigen dagegen bewusst auch private Einträge (die
 * Site liegt hinter Basic Auth) und berücksichtigen den Post-Typ 'blog'.
 * Damit die Suche dieselben Einträge findet wie die Ansichten, setzt
 * dieser Filter Post-Typ und -Status über die gemeinsamen Helfer.
 *
 * Greift für jede Such-Abfrage (Haupt-Query und Block-Query der
 * Such-Vorlage), nicht nur für die Haupt-Query.
 *
 * @param WP_Query $query Die abzufragende Query.
 */
function msc_diary_search_query( WP_Query $query ): void {
	if ( is_admin() ) {
		return;
	}
	// Haupt-Query (?s=…) UND Block-Query-Blöcke der Such-Vorlage abdecken:
	// is_search() ist bei abgeleiteten Queries nicht immer verlässlich
	// gesetzt, deshalb zusätzlich auf das Such-Query-Var 's' prüfen.
	if ( ! $query->is_search() && ! $query->get( 's' ) ) {
		return;
	}
	$query->set( 'post_type', msc_diary_query_post_types() );
	$query->set( 'post_status', msc_diary_query_post_statuses() );
}
add_action( 'pre_get_posts', 'msc_diary_search_query' );

/**
 * Gast-Sperre für die Haupt-Query (Liste/Archiv/Suche/Feed).
 *
 * Die Query-Helfer der Ansichten sperren bereits; diese Filter-Stelle
 * deckt die übrigen Haupt-Queries ab: index.php/archive.php/search.php
 * und den Feed. Ohne is_main_query()-Prüfung, damit auch abgeleitete
 * Queries erfasst werden — Einzelansichten bleiben ausgenommen.
 *
 * @param WP_Query $query Die abzufragende Query.
 */
function msc_diary_guest_gate_main_query( WP_Query $query ): void {
	if ( is_admin() || ! msc_diary_entries_gated_for_visitor() ) {
		return;
	}
	if ( $query->is_singular() ) {
		return; // Einzelansicht: Zugangsschutz schützt ohnehin.
	}
	$types = (array) ( $query->get( 'post_type' ) ? $query->get( 'post_type' ) : msc_diary_query_post_types() );
	if ( array_intersect( $types, msc_diary_query_post_types() ) === array() ) {
		return; // Andere Post-Typen (Seiten, Medien) nicht antasten.
	}
	$query->set( 'post__in', array( 0 ) );
}
add_action( 'pre_get_posts', 'msc_diary_guest_gate_main_query' );
