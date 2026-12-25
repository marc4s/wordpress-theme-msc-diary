<?php
/**
 * MSC Diary – Theme-Bootstrap (Block-Theme).
 *
 * Alles läuft über WordPress-Kern: Beiträge, Beitragsbilder, Kategorien,
 * REST-API, Blöcke und Site-Editor. Keine eigenen Datenbanktabellen.
 *
 * Die sechs Tagebuch-Ansichten sind serverseitig gerenderte Blöcke:
 * msc-diary/kalenderblatt, msc-diary/blaettergalerie,
 * msc-diary/eintraege-galerie, msc-diary/zweispaltig, msc-diary/liste
 * und msc-diary/jahr. Dazu kommen der tägliche Rückblick
 * (msc-diary/rueckblick, z. B. im Header-Template-Part) und der
 * Ansichtsumschalter (msc-diary/ansichten, portiert die klassische
 * Startseite: stellt je nach ?ansicht=-URL-Variable eine der sechs
 * Ansichten dar).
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
require_once get_theme_file_path( 'inc/rueckblick.php' );
require_once get_theme_file_path( 'inc/block-ansichten.php' );
require_once get_theme_file_path( 'inc/rest.php' );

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
}
add_action( 'after_setup_theme', 'msc_diary_setup' );

/**
 * Script-Handles registrieren (früh, damit block.json sie referenzieren kann).
 */
function msc_diary_register_assets(): void {
	$ver = MSC_DIARY_VERSION;

	wp_register_script(
		'msc-diary-editor',
		get_theme_file_uri( 'assets/js/blocks-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
		$ver,
		true
	);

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
	wp_register_script( 'msc-diary-ansichten', get_theme_file_uri( 'assets/js/ansichten.js' ), array( 'msc-diary-rest' ), $ver, true );
	wp_register_script( 'msc-diary-jahr', get_theme_file_uri( 'assets/js/jahr.js' ), array( 'msc-diary-rest' ), $ver, true );

	wp_register_style( 'msc-diary-base', get_theme_file_uri( 'assets/css/base.css' ), array(), $ver );
	wp_register_style( 'msc-diary-variations', get_theme_file_uri( 'assets/css/variations.css' ), array( 'msc-diary-base' ), $ver );
}
add_action( 'init', 'msc_diary_register_assets', 0 );

/**
 * Blockmuster-Kategorie und alle Tagebuch-Blöcke registrieren.
 */
function msc_diary_register_blocks(): void {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'msc-diary',
			array( 'label' => __( 'Tagebuch-Ansichten', 'msc-diary' ) )
		);
	}

	register_block_type(
		get_theme_file_path( 'blocks/kalenderblatt' ),
		array( 'render_callback' => 'msc_diary_render_kalenderblatt' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/blaettergalerie' ),
		array( 'render_callback' => 'msc_diary_render_blaettergalerie' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/eintraege-galerie' ),
		array( 'render_callback' => 'msc_diary_render_eintraege_galerie' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/zweispaltig' ),
		array( 'render_callback' => 'msc_diary_render_zweispaltig' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/liste' ),
		array( 'render_callback' => 'msc_diary_render_liste' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/jahr' ),
		array( 'render_callback' => 'msc_diary_render_jahr' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/rueckblick' ),
		array( 'render_callback' => 'msc_diary_render_rueckblick' )
	);
	register_block_type(
		get_theme_file_path( 'blocks/ansichten' ),
		array( 'render_callback' => 'msc_diary_render_ansichten' )
	);
}
add_action( 'init', 'msc_diary_register_blocks' );

/**
 * Block-eigene Stylesheets: werden nur geladen, wenn der Block im Einsatz ist –
 * auch im Editor (Site-Editor-Vorschau). Kleine Dateien werden inline ausgegeben.
 */
function msc_diary_block_styles(): void {
	$map = array(
		'msc-diary/kalenderblatt'      => 'assets/css/kalenderblatt.css',
		'msc-diary/blaettergalerie'    => 'assets/css/blaettergalerie.css',
		'msc-diary/eintraege-galerie'  => 'assets/css/eintraege-galerie.css',
		'msc-diary/zweispaltig'        => 'assets/css/zweispaltig.css',
		'msc-diary/liste'              => 'assets/css/liste.css',
		'msc-diary/jahr'               => 'assets/css/jahr.css',
		'msc-diary/rueckblick'         => 'assets/css/rueckblick.css',
		'msc-diary/ansichten'          => 'assets/css/ansichten.css',
	);

	foreach ( $map as $block => $rel ) {
		wp_enqueue_block_style(
			$block,
			array(
				'handle' => 'msc-diary-' . sanitize_key( wp_basename( $rel, '.css' ) ),
				'src'    => get_theme_file_uri( $rel ),
				'path'   => get_theme_file_path( $rel ),
				'deps'   => array( 'msc-diary-variations' ),
				'ver'    => MSC_DIARY_VERSION,
			)
		);
	}
}
add_action( 'init', 'msc_diary_block_styles' );

/**
 * Stil-Vorlagen (Block-Styles) für alle sechs Ansichts-Blöcke registrieren.
 * Das zugehörige CSS liegt gemeinsam in assets/css/variations.css und wird
 * über die Enqueue-Map oben mitgeladen. Im Editor erscheinen die Vorlagen
 * unter „Stil“ in den Block-Werkzeugen.
 */
function msc_diary_register_style_variations(): void {
	$blocks = array(
		'msc-diary/kalenderblatt',
		'msc-diary/blaettergalerie',
		'msc-diary/eintraege-galerie',
		'msc-diary/zweispaltig',
		'msc-diary/liste',
		'msc-diary/jahr',
	);

	$styles = array(
		'papier'   => __( 'Papier', 'msc-diary' ),
		'minimal'  => __( 'Minimal', 'msc-diary' ),
		'dunkel'   => __( 'Dunkel', 'msc-diary' ),
		'kontrast' => __( 'Kontrast', 'msc-diary' ),
	);

	foreach ( $blocks as $block ) {
		foreach ( $styles as $slug => $label ) {
			register_block_style(
				$block,
				array(
					'name'  => $slug,
					'label' => $label,
				)
			);
		}
	}
}
add_action( 'init', 'msc_diary_register_style_variations', 20 );

/**
 * Frontend-Scripts (selbstwachend: sie tun nichts, wenn der Block nicht da ist).
 */
function msc_diary_frontend_assets(): void {
	wp_enqueue_script( 'msc-diary-rest' );
	wp_enqueue_script( 'msc-diary-kalenderblatt' );
	wp_enqueue_script( 'msc-diary-blaettergalerie' );
	wp_enqueue_script( 'msc-diary-ansichten' );
	wp_enqueue_script( 'msc-diary-jahr' );
}
add_action( 'wp_enqueue_scripts', 'msc_diary_frontend_assets' );

/**
 * Eigene Block-Kategorie „Tagebuch“ im Editor.
 *
 * @param array  $categories Bestehende Kategorien.
 * @return array
 */
function msc_diary_block_categories( array $categories ): array {
	$categories[] = array(
		'slug'  => 'msc-diary',
		'title' => __( 'Tagebuch', 'msc-diary' ),
		'icon'  => 'book',
	);
	return $categories;
}
add_filter( 'block_categories_all', 'msc_diary_block_categories' );

/**
 * <html class="no-js"> setzen und per Script auf "js" umschalten.
 * So lassen sich Steuerlemente wie „Mehr laden“ ohne JavaScript sauber ausblenden.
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
 * Greift für jede Such-Abfrage (Haupt-Query und die Block-Query der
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
 * Gast-Sperre für die Haupt-Query (Liste/Archiv/Suche/Feed/REST).
 *
 * Die Query-Helfer der Ansichten sperren bereits; diese Filter-Stelle
 * deckt die übrigen Queries ab: die wp:query-Blöcke der Templates
 * (index/archive/search) und den Kern-REST-Endpunkt /wp/v2/posts.
 * Ohne is_main_query()-Prüfung, damit auch abgeleitete Queries
 * (inherit-Blöcke) erfasst werden — Einzelansichten bleiben ausgenommen.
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

/**
 * ID der Impressum-Seite (Slug 'impressum').
 *
 * Gemeinsame Grundlage für den Footer-Link und den Ausschluss der Seite
 * aus der Kopf-Navigation. Gibt 0 zurück, wenn keine solche Seite
 * existiert.
 *
 * @return int Seiten-ID oder 0.
 */
function msc_diary_impressum_page_id(): int {
	$page = get_page_by_path( 'impressum' );
	return $page instanceof WP_Post ? (int) $page->ID : 0;
}

/**
 * Impressum-Link für die Fußzeile: automatisch die Seite mit dem Slug
 * 'impressum' suchen und verlinken. Gibt '' zurück, wenn keine solche
 * Seite existiert — die Fußzeile zeigt dann keine Impressum-Zeile.
 *
 * Reine Server-Ausgabe, funktioniert ohne JavaScript.
 *
 * @return string HTML-Link oder ''.
 */
function msc_diary_impressum_link(): string {
	$id = msc_diary_impressum_page_id();
	if ( ! $id ) {
		return '';
	}
	return sprintf(
		/* translators: 1: Impressum-URL, 2: Linktext. */
		'<a href="%1$s">%2$s</a>',
		esc_url( get_permalink( $id ) ),
		esc_html__( 'Impressum', 'msc-diary' )
	);
}

/**
 * Impressum-Link in den Footer-Part einhängen.
 *
 * Der Footer-Part (parts/footer.html) ist statisches Markup; der Link
 * wird per render_block-Filter auf den Template-Part 'footer' eingefügt
 * (zentriert, vor dem schließenden </footer>). Erscheint nur, wenn eine
 * Seite mit dem Slug 'impressum' existiert.
 *
 * @param string $block_content Gerendertes HTML des Blocks.
 * @param array  $block         Block-Daten (blockName, attrs, …).
 * @return string Angepasstes HTML.
 */
function msc_diary_footer_impressum( string $block_content, array $block ): string {
	if ( ! isset( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] ) {
		return $block_content;
	}
	if ( ! isset( $block['attrs']['slug'] ) || 'footer' !== $block['attrs']['slug'] ) {
		return $block_content;
	}
	$link = msc_diary_impressum_link();
	if ( '' === $link ) {
		return $block_content;
	}
	$zeile = '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . $link . '</p><!-- /wp:paragraph -->';
	return str_replace( '</footer>', $zeile . '</footer>', $block_content );
}
add_filter( 'render_block', 'msc_diary_footer_impressum', 10, 2 );

/**
 * Login-/Logout-Link für die Kopfzeile: für nicht eingeloggte Besucher
 * ein „Anmelden“-Link (wp_login_url), für eingeloggte Besucher der
 * Anzeigename mit einem „Abmelden“-Link (wp_logout_url). Reine
 * Server-Ausgabe mit WordPress-Standardfunktionen, funktioniert ohne
 * JavaScript.
 *
 * Markup-Vertrag (siehe AGENTS.md): .msc-header__auth als Hülle,
 * .msc-header__user nur bei Anmeldung, .msc-header__login bzw.
 * .msc-header__logout als Links.
 *
 * @return string HTML-Link bzw. -Gruppe, nie ''.
 */
function msc_diary_auth_link(): string {
	if ( is_user_logged_in() ) {
		$user = wp_get_current_user();
		/* translators: %s: Anzeigename des eingeloggten Nutzers. */
		$angemeldet = sprintf( __( 'Angemeldet als %s', 'msc-diary' ), $user->display_name );
		return sprintf(
			'<span class="msc-header__auth"><span class="msc-header__user">%1$s</span> <a class="msc-header__logout" href="%2$s">%3$s</a></span>',
			esc_html( $angemeldet ),
			esc_url( wp_logout_url() ),
			esc_html__( 'Abmelden', 'msc-diary' )
		);
	}
	return sprintf(
		'<span class="msc-header__auth"><a class="msc-header__login" href="%1$s">%2$s</a></span>',
		esc_url( wp_login_url() ),
		esc_html__( 'Anmelden', 'msc-diary' )
	);
}

/**
 * Login-/Logout-Link in die Kopfzeile einsetzen: der Header-Part rendert
 * den Link nach dem Rückblick-Block, direkt vor </header>. Ohne den
 * Filter stünde der Link nirgends — der Header-Part selbst wird nicht
 * editiert.
 *
 * @param string $block_content Gerendertes HTML des Blocks.
 * @param array  $block         Block-Daten (blockName, attrs, …).
 * @return string Angepasstes HTML.
 */
function msc_diary_header_auth_link( string $block_content, array $block ): string {
	if ( ! isset( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] ) {
		return $block_content;
	}
	if ( ! isset( $block['attrs']['slug'] ) || 'header' !== $block['attrs']['slug'] ) {
		return $block_content;
	}
	$link = msc_diary_auth_link();
	if ( '' === $link ) {
		return $block_content;
	}
	return str_replace( '</header>', $link . '</header>', $block_content );
}
add_filter( 'render_block', 'msc_diary_header_auth_link', 10, 2 );

/**
 * Impressum-Seite aus der Kopf-Navigation entfernen.
 *
 * Der Navigation-Block im Header-Part (parts/header.html) hat kein
 * ref-Attribut; ohne zugewiesene Navigation fällt WordPress auf einen
 * core/page-list-Block zurück, der alle Seiten listet — inklusive der
 * Impressum-Seite. Dieser Filter entfernt den Impressum-Eintrag aus dem
 * gerenderten Seiten-Liste-Markup, damit oben nur das Impressum in der
 * Fußzeile steht.
 *
 * @param string $block_content Gerendertes HTML des Blocks.
 * @param array  $block         Block-Daten (blockName, attrs, …).
 * @return string Angepasstes HTML.
 */
function msc_diary_page_list_exclude_impressum( string $block_content, array $block ): string {
	$id = msc_diary_impressum_page_id();
	if ( ! $id ) {
		return $block_content;
	}
	$url = get_permalink( $id );
	if ( ! $url ) {
		return $block_content;
	}
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML(
		'<div id="msc-pl-wrap">' . $block_content . '</div>',
		LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
	);
	libxml_clear_errors();
	$wrap = $doc->getElementById( 'msc-pl-wrap' );
	if ( ! $wrap ) {
		return $block_content;
	}
	$target = trailingslashit( $url );
	foreach ( iterator_to_array( $wrap->getElementsByTagName( 'li' ) ) as $li ) {
		foreach ( $li->getElementsByTagName( 'a' ) as $a ) {
			if ( trailingslashit( $a->getAttribute( 'href' ) ) === $target ) {
				$li->parentNode->removeChild( $li );
				break;
			}
		}
	}
	$html = $doc->saveHTML( $wrap );
	$html = preg_replace( '/^<div[^>]*id="msc-pl-wrap"[^>]*>/', '', (string) $html );
	$html = preg_replace( '/<\/div>$/', '', (string) $html );
	return ( null === $html ) ? $block_content : $html;
}
add_filter( 'render_block_core/page-list', 'msc_diary_page_list_exclude_impressum', 10, 2 );
