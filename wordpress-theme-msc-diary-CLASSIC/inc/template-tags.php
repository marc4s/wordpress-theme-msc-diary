<?php
/**
 * Template-Helfer für die klassischen PHP-Templates.
 *
 * Die Beitrags-Karte der Übersichts-Templates (Index/Archiv/Suche) bildet
 * das frühere post-template-Markup 1:1 nach (Bild 4:3, Datum, Titel,
 * Auszug mit „Weiterlesen“). Styles: assets/css/site.css.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eine Beitrags-Karte für die 2-spaltigen Übersichts-Loops ausgeben.
 *
 * Muss innerhalb des Loops laufen. Markup wie früher wp:post-featured-image
 * (isLink, 4/3, Radius 12) + wp:post-date + wp:post-title + wp:post-excerpt.
 *
 * @return void
 */
function msc_diary_loop_card(): void {
	?>
	<article <?php post_class( 'msc-card' ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="msc-card__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php the_post_thumbnail( 'large', array( 'class' => 'msc-card__img', 'alt' => '' ) ); ?>
			</a>
		<?php endif; ?>
		<p class="msc-card__date"><?php echo esc_html( get_the_date() ); ?></p>
		<h2 class="msc-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php
		$excerpt = wp_trim_words( (string) get_the_excerpt(), 24, ' …' );
		if ( '' !== $excerpt ) {
			?>
			<p class="msc-card__excerpt">
				<?php echo esc_html( $excerpt ); ?>
				<a class="msc-card__more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Weiterlesen', 'msc-diary' ); ?></a>
			</p>
			<?php
		}
		?>
	</article>
	<?php
}

/**
 * Schlagwörter-/Kategorie-Zeile der Einzelansicht (klein, Tinte weich).
 *
 * @param string $taxonomy  Taxonomie-Slug (category | post_tag).
 * @param string $prefix    Präfix, z. B. „Kategorie: “.
 * @param string $separator Trenner zwischen Begriffen.
 * @return void
 */
function msc_diary_terms_line( string $taxonomy, string $prefix, string $separator = ', ' ): void {
	$list = get_the_term_list( get_the_ID(), $taxonomy, esc_html( $prefix ), esc_html( $separator ) );
	if ( is_string( $list ) && '' !== $list ) {
		echo '<p class="msc-terms ' . ( 'post_tag' === $taxonomy ? 'msc-terms--tags' : 'msc-terms--cats' ) . '">' . $list . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- get_the_term_list escaped die Links selbst.
	}
}

/**
 * Beitrags-Navigation der Einzelansicht (vorheriger/nächster Beitrag mit Titel).
 *
 * @return void
 */
function msc_diary_post_navigation(): void {
	$prev = get_previous_post();
	$next = get_next_post();
	if ( ! $prev && ! $next ) {
		return;
	}
	?>
	<nav class="msc-postnav" aria-label="<?php esc_attr_e( 'Beiträge', 'msc-diary' ); ?>">
		<?php if ( $prev instanceof WP_Post ) : ?>
			<a class="msc-postnav__link msc-postnav__link--prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>" rel="prev">
				<span class="msc-postnav__arrow" aria-hidden="true">&larr;</span>
				<span class="msc-postnav__title"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
			</a>
		<?php else : ?>
			<span class="msc-postnav__spacer"></span>
		<?php endif; ?>
		<?php if ( $next instanceof WP_Post ) : ?>
			<a class="msc-postnav__link msc-postnav__link--next" href="<?php echo esc_url( get_permalink( $next ) ); ?>" rel="next">
				<span class="msc-postnav__title"><?php echo esc_html( get_the_title( $next ) ); ?></span>
				<span class="msc-postnav__arrow" aria-hidden="true">&rarr;</span>
			</a>
		<?php endif; ?>
	</nav>
	<?php
}

/**
 * Kommentar-Karte für wp_list_comments (Autor, Datum, Inhalt, Links).
 *
 * @param WP_Comment $comment Kommentar-Objekt.
 * @param array      $args    wp_list_comments-Argumente.
 * @param int        $depth   Verschachtelungstiefe.
 * @return void
 */
function msc_diary_comment_callback( $comment, $args, $depth ): void {
	?>
	<li <?php comment_class( 'msc-comment', $comment ); ?> id="comment-<?php comment_ID(); ?>">
		<article class="msc-comment__card">
			<header class="msc-comment__head">
				<span class="msc-comment__author"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
				<a class="msc-comment__date" href="<?php echo esc_url( get_comment_link( $comment ) ); ?>">
					<time datetime="<?php comment_date( 'c' ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
				</a>
			</header>
			<div class="msc-comment__content">
				<?php if ( '0' === (string) $comment->comment_approved ) : ?>
					<p class="msc-comment__moderation"><em><?php esc_html_e( 'Dein Kommentar wartet auf Freigabe.', 'msc-diary' ); ?></em></p>
				<?php endif; ?>
				<?php comment_text( $comment ); ?>
			</div>
			<p class="msc-comment__links">
				<?php
				comment_reply_link(
					array_merge(
						$args,
						array(
							'depth'     => $depth,
							'max_depth' => isset( $args['max_depth'] ) ? $args['max_depth'] : 2,
							'before'    => '',
							'after'     => '',
						)
					)
				);
				edit_comment_link( __( 'Bearbeiten', 'msc-diary' ), '', '' );
				?>
			</p>
		</article>
	<?php
	// Kein </li> – WordPress schließt verschachtelte Listen selbst.
}

/**
 * Suchformular-Markup (suchform.php-Fallback für get_search_form()).
 *
 * @return void
 */
function msc_diary_search_form(): void {
	$field_id = 'msc-s-' . wp_unique_id();
	$form     = '<form role="search" method="get" class="msc-searchform" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="' . esc_attr( $field_id ) . '">' . esc_html__( 'Suchen', 'msc-diary' ) . '</label>'
		. '<input type="search" id="' . esc_attr( $field_id ) . '" class="msc-searchform__input" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr__( 'Tagebuch durchsuchen …', 'msc-diary' ) . '">'
		. '<button type="submit" class="msc-searchform__btn wp-element-button">' . esc_html__( 'Suchen', 'msc-diary' ) . '</button>'
		. '</form>';
	echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- komplett escaped oben.
}

/**
 * ID der Impressum-Seite (Seite mit dem Slug 'impressum'), 0 wenn keine
 * solche Seite existiert. Wird für den Footer-Link genutzt und um die Seite
 * aus der Navigation (Hauptmenü bzw. Fallback-Seitenliste) herauszuhalten.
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
 * Seiten-Menü-Fallback, wenn kein Menü unter „Hauptmenü" zugewiesen ist:
 * flache Listung der obersten Seiten. Die Impressum-Seite bleibt außen vor
 * (sie gehört in die Fußzeile, nicht in die Kopfzeilen-Navigation).
 *
 * @param array $args wp_nav_menu-Argumente.
 * @return void
 */
function msc_diary_page_menu_fallback( array $args = array() ): void {
	$class = isset( $args['menu_class'] ) ? $args['menu_class'] : 'msc-nav__list';
	echo '<ul class="' . esc_attr( $class ) . '">';
	wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
			'echo'     => true,
			'exclude'  => msc_diary_impressum_page_id(),
		)
	);
	echo '</ul>';
}

/**
 * Impressum-Seite aus zugewiesenen Menüs heraushalten.
 *
 * Der Impressum-Link gehört in die Fußzeile (msc_diary_impressum_link()),
 * nicht in die Navigation der Kopfzeile. Greift für jedes zugewiesene
 * Menü (wp_nav_menu), nicht nur für das Hauptmenü; der Fallback ohne
 * Menü wird bereits über das 'exclude'-Argument in
 * msc_diary_page_menu_fallback() gefiltert.
 *
 * @param array $items Sortierte Menüpunkte (Filter wp_nav_menu_objects).
 * @return array Gefilterte Menüpunkte.
 */
function msc_diary_menu_exclude_impressum( array $items ): array {
	$id = msc_diary_impressum_page_id();
	if ( ! $id ) {
		return $items;
	}
	return array_values(
		array_filter(
			$items,
			static function ( $item ) use ( $id ) {
				return ! ( 'page' === $item->type && (int) $item->object_id === $id );
			}
		)
	);
}
add_filter( 'wp_nav_menu_objects', 'msc_diary_menu_exclude_impressum' );

/**
 * Prüft, ob einer der Begriffe im Text vorkommt (Teilstring,
 * Groß-/Kleinschreibung egal; ohne mbstring ASCII-Fallback).
 *
 * @param string[] $begriffe Suchbegriffe.
 * @param string   $text     Durchsuchter Text (Titel + Artikeltext).
 * @return bool true, wenn mindestens ein Begriff vorkommt.
 */
function msc_diary_rueckblick_trifft( array $begriffe, string $text ): bool {
	foreach ( $begriffe as $begriff ) {
		if ( '' === $begriff ) {
			continue;
		}
		$pos = function_exists( 'mb_stripos' )
			? mb_stripos( $text, $begriff )
			: stripos( $text, $begriff );
		if ( false !== $pos ) {
			return true;
		}
	}
	return false;
}

/**
 * Kommagetrennte Suchbegriffe aus einem String holen (trimmen, Leereinträge
 * und Duplikate weg — Begriffe bleiben so stehen, wie sie eingetragen sind,
 * auch mit Leerzeichen und Umlauten).
 *
 * @param mixed $raw Rohwert, z. B. Customizer-Eintrag "Zugfahrt, Weihnachten".
 * @return string[] Bereinigte Begriffe (ohne Duplikate, leer möglich).
 */
function msc_diary_rueckblick_begriffe( $raw ): array {
	$begriffe = array();
	foreach ( explode( ',', (string) $raw ) as $teil ) {
		$teil = trim( (string) $teil );
		if ( '' !== $teil && ! in_array( $teil, $begriffe, true ) ) {
			$begriffe[] = $teil;
		}
	}
	return $begriffe;
}

/**
 * Begriffs-Filter für den Rückblick aus den Customizer-Einstellungen
 * (Abschnitt „Heutiger Rückblick“): Whitelist 'msc_diary_rueckblick_begriffe'
 * („Nur Beiträge mit diesen Begriffen“) und Blacklist
 * 'msc_diary_rueckblick_begriffe_ausschluss' („Beiträge mit diesen Begriffen
 * ausschließen“), jeweils kommagetrennt.
 *
 * @return array{include: string[], exclude: string[]}
 */
function msc_diary_rueckblick_filter(): array {
	return array(
		'include' => msc_diary_rueckblick_begriffe( get_theme_mod( 'msc_diary_rueckblick_begriffe', '' ) ),
		'exclude' => msc_diary_rueckblick_begriffe( get_theme_mod( 'msc_diary_rueckblick_begriffe_ausschluss', '' ) ),
	);
}

/**
 * Täglicher „Heutiger Rückblick“: ein Beitrag als Vorschlag, klein unter
 * der Kopfzeile (header.php). Der Beitrag wechselt täglich und ist an
 * einem Tag für alle Besucher gleich — gewählt wird per Zufall über die
 * vorhandenen Beiträge:
 *
 * Die Beitrags-IDs werden (stabil nach ID aufsteigend) geladen und mit
 * einer tageweise gesäten Mischung (Fisher-Yates über einen kleinen
 * deterministischen Mischgenerator, Saat = heutiges Datum) neu geordnet;
 * der erste Treffer ist der Rückblick. Über die Tage läuft die Auswahl
 * damit zufällig durch die vorhandenen Beiträge, ohne Zufallsspielstand.
 *
 * Reine Server-Ausgabe — funktioniert ohne JavaScript und zeigt ohne
 * Beiträge nichts an.
 *
 * @param bool  $logo_einzug true: Zeile an den linken Rand des Titel-Texts
 *                           rücken (header.php setzt das bei liegendem
 *                           Custom-Logo — Titel, Menü und Rückblick stehen
 *                           dann auf einer Flucht; Klasse msc-rueckblick--logo).
 * @param array $filter {
 *     Begriffs-Filter als bereinigte Suchbegriffe (msc_diary_rueckblick_filter());
 *     greifen vor dem Mischen und werden gegen Titel und Artikeltext geprüft
 *     (Teilstring, Groß-/Kleinschreibung egal — "urlaub" findet auch
 *     "Urlaubsfotos").
 *
 *     @type string[] $include Nur Beiträge wählen, in deren Titel oder
 *                            Artikeltext mindestens einer dieser Begriffe
 *                            vorkommt (leer = alle).
 *     @type string[] $exclude Beiträge, in deren Titel oder Artikeltext
 *                            einer dieser Begriffe vorkommt, nie wählen
 *                            (Blacklist).
 * }
 * @return string HTML oder ''.
 */
function msc_diary_rueckblick( bool $logo_einzug = false, array $filter = array() ): string {
	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option keinen Rückblick. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		return '';
	}

	$include   = array_values( array_filter( array_map( 'strval', (array) ( $filter['include'] ?? array() ) ) ) );
	$exclude   = array_values( array_filter( array_map( 'strval', (array) ( $filter['exclude'] ?? array() ) ) ) );
	$gefiltert = (bool) ( $include || $exclude );

	$query_args = array(
		'post_type'           => msc_diary_query_post_types(),
		'post_status'         => msc_diary_query_post_statuses(),
		'posts_per_page'      => 1000,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'orderby'             => 'ID',
		'order'               => 'ASC',
	);
	if ( ! $gefiltert ) {
		$query_args['fields'] = 'ids';
	}

	$query = new WP_Query( $query_args );

	/* Whitelist muss im Titel/Artikeltext treffen, Blacklist darf dort nicht
	   treffen — in PHP statt per LIKE-SQL, damit Begriffe mit Leerzeichen
	   und Umlauten exakt so suchen, wie sie eingetragen sind (WP 's' würde
	   die Begriffe in Wörter zerlegen und ODER-verknüpfen). Ohne Filter
	   genügen die IDs. */
	$ids = array();
	foreach ( $query->posts as $beitrag ) {
		if ( $gefiltert ) {
			$text = $beitrag->post_title . "\n" . $beitrag->post_content;
			if ( $include && ! msc_diary_rueckblick_trifft( $include, $text ) ) {
				continue;
			}
			if ( $exclude && msc_diary_rueckblick_trifft( $exclude, $text ) ) {
				continue;
			}
			$ids[] = (int) $beitrag->ID;
		} else {
			$ids[] = (int) $beitrag;
		}
	}
	if ( ! $ids ) {
		return '';
	}

	/* Saat = heutiges Datum in der Site-Zeitzone (gleicher Tag = gleiche Mischung). */
	$seed  = (int) ( new DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Ymd' ) % 2147483647;
	$state = $seed > 0 ? $seed : 1;

	$count = count( $ids );
	for ( $i = $count - 1; $i > 0; $i-- ) {
		$state       = ( $state * 48271 ) % 2147483647; /* Lehmer-Mischgenerator. */
		$j           = $state % ( $i + 1 );
		list( $ids[ $i ], $ids[ $j ] ) = array( $ids[ $j ], $ids[ $i ] );
	}

	$post = get_post( (int) $ids[0] );
	if ( ! $post ) {
		return '';
	}

	$klasse = 'msc-rueckblick' . ( $logo_einzug ? ' msc-rueckblick--logo' : '' );

	return '<p class="' . esc_attr( $klasse ) . '">'
		. '<span class="msc-rueckblick__label">' . esc_html__( 'Heutiger Rückblick:', 'msc-diary' ) . '</span> '
		. '<a class="msc-rueckblick__link" href="' . esc_url( get_permalink( $post ) ) . '">'
		. esc_html( get_the_title( $post ) )
		. '</a></p>';
}
