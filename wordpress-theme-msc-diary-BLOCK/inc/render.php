<?php
/**
 * Gemeinsame Render-Helfer für die drei Tagebuch-Blöcke.
 *
 * Alle Ausgaben sind serverseitig (ohne JS funktionsfähig) und nutzen
 * ausschließlich WordPress-Kernfunktionen: Beiträge, Beitragsbilder,
 * Kategorien, Kommentare.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verfügbare Bildgrößen (slug => Label).
 *
 * @return array<string,string>
 */
function msc_diary_image_sizes(): array {
	$sizes = array(
		'thumbnail'    => __( 'Miniatur (Thumbnail)', 'msc-diary' ),
		'medium'       => __( 'Mittel', 'msc-diary' ),
		'medium_large' => __( 'Mittelgroß (768 px)', 'msc-diary' ),
		'large'        => __( 'Groß (1024 px)', 'msc-diary' ),
		'1536x1536'    => __( 'Sehr groß (1536 px)', 'msc-diary' ),
		'2048x2048'    => __( 'Maximal (2048 px)', 'msc-diary' ),
		'full'         => __( 'Originalgröße', 'msc-diary' ),
	);

	foreach ( get_intermediate_image_sizes() as $slug ) {
		if ( ! isset( $sizes[ $slug ] ) ) {
			$sizes[ $slug ] = ucwords( str_replace( array( '_', '-' ), ' ', $slug ) );
		}
	}

	ksort( $sizes );

	/**
	 * Erlaubte Bildgrößen für die Tagebuch-Blöcke.
	 *
	 * @param array<string,string> $sizes slug => Label.
	 */
	return apply_filters( 'msc_diary_image_sizes', $sizes );
}

/**
 * Bildgröße gegen die erlaubte Liste prüfen.
 *
 * @param mixed $size Gewünschte Größe.
 * @return string
 */
function msc_diary_normalize_image_size( $size ): string {
	$sizes = msc_diary_image_sizes();
	$size  = is_string( $size ) ? $size : '';

	return isset( $sizes[ $size ] ) ? $size : 'medium_large';
}

/**
 * Eindeutige ID pro gerenderter Block-Instanz.
 *
 * @param string $prefix Präfix.
 * @return string
 */
function msc_diary_block_uid( string $prefix ): string {
	static $counter = 0;
	++$counter;

	return $prefix . '-' . $counter;
}

/**
 * Attribute als JSON für data-Attribute (HTML-escapet).
 *
 * @param array<string,mixed> $attrs Attribute.
 * @return string
 */
function msc_diary_attrs_json( array $attrs ): string {
	return esc_attr( (string) wp_json_encode( $attrs ) );
}

/**
 * Leere-Liste-Meldung.
 *
 * @param string $message Optional eigene Meldung.
 * @return string
 */
function msc_diary_no_entries( string $message = '' ): string {
	$message = '' !== $message ? $message : __( 'Noch keine Einträge.', 'msc-diary' );

	return '<p class="msc-empty">' . esc_html( $message ) . '</p>';
}

/**
 * Beitragstypen, die als Tagebuch-Eintrag zählen ('post' + eigener Typ 'blog').
 *
 * An genau drei Stellen konsumiert: msc_diary_entries_query(),
 * msc_diary_site_has_entries() und msc_diary_period_query_args() —
 * Änderungen immer hier, nie in den Queries selbst.
 *
 * @return string[] Post-Type-Slugs.
 */
function msc_diary_query_post_types(): array {
	return array( 'post', 'blog' );
}

/**
 * Beitragsstatusse, die die Ansichten laden (veröffentlicht + privat).
 *
 * 'private' ist bewusst ohne Rechteprüfung: Ein explizit gesetztes
 * post_status umgeht die Capability-Checks von WordPress, private
 * Einträge erscheinen also allen Besuchern — gewollt, die Betreiber-Site
 * liegt hinter Basic Auth (wie schon der Schalter „für alle Besucher“
 * in 1.1.1). Einzelansicht und Archive bleiben beim Kern-Verhalten.
 *
 * @return string[] Status-Slugs.
 */
function msc_diary_query_post_statuses(): array {
	return array( 'publish', 'private' );
}

/**
 * Sind Tagebuch-Einträge für den aktuellen Besucher gesperrt?
 *
 * Theme.json-Einstellung `settings.custom.msc.hideEntriesGuests` (Vorgabe
 * false): wenn true und der Besucher nicht eingeloggt ist, zeigen alle
 * Ansichten nur den Leer-Zustand statt der Eintragskarten. Die Sperre
 * greift auf der Query-Ebene (post__in => array( 0 )) und damit auch
 * für die REST-Antworten; die Einzelansicht bleibt unverändert
 * (Zugangsschutz über Basic Auth / Plugin). Das Block-Theme hat keinen
 * Customizer — die Einstellung wird in theme.json gepflegt.
 *
 * @return bool
 */
function msc_diary_entries_gated_for_visitor(): bool {
	$hidden = wp_get_global_settings( array( 'custom', 'msc', 'hideEntriesGuests' ) );
	return (bool) $hidden && ! is_user_logged_in();
}

/**
 * WP_Query für Eintrags-Listen mit gemeinsamen Standardwerten.
 *
 * @param array<string,mixed> $args {
 *     Zusatzargumente.
 *
 *     @type int    $count      Anzahl Einträge (1–50).
 *     @type int    $offset     Übersprungene Einträge.
 *     @type int    $days       Nur Einträge der letzten N Tage (0 = alle).
 *     @type string $category   Kategorie-Slug (leer = alle).
 *     @type string $order      'newest' oder 'oldest'.
 *     @type bool   $count_all  true = found_posts ermitteln (für „Mehr laden“).
 * }
 * @return WP_Query
 */
function msc_diary_entries_query( array $args = array() ): WP_Query {
	$query_args = array(
		'post_type'           => msc_diary_query_post_types(),
		'post_status'         => msc_diary_query_post_statuses(),
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => ( isset( $args['order'] ) && 'oldest' === $args['order'] ) ? 'ASC' : 'DESC',
		'posts_per_page'      => isset( $args['count'] ) ? max( 1, min( 50, (int) $args['count'] ) ) : 12,
		'no_found_rows'       => empty( $args['count_all'] ),
	);

	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option nichts. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		$query_args['post__in'] = array( 0 );
	}

	if ( isset( $args['offset'] ) && (int) $args['offset'] > 0 ) {
		$query_args['offset'] = (int) $args['offset'];
	}

	if ( ! empty( $args['category'] ) ) {
		$query_args['category_name'] = sanitize_title( (string) $args['category'] );
	}

	$days = isset( $args['days'] ) ? absint( $args['days'] ) : 0;
	if ( $days > 0 ) {
		$query_args['date_query'] = array(
			array(
				'column' => 'post_date',
				'after'  => '-' . $days . ' days',
			),
		);
	}

	return new WP_Query( $query_args );
}

/**
 * Eine Beitragsbild-Fläche (inkl. Platzhalter ohne Bild).
 *
 * @param WP_Post $post Beitrag.
 * @param array   $args { show_image, image_size, image_link ('post'|'file'), lightbox, eager }.
 * @return string
 */
function msc_diary_entry_media( WP_Post $post, array $args ): string {
	$size = msc_diary_normalize_image_size( $args['image_size'] ?? 'medium_large' );
	$day  = get_the_date( 'd', $post );
	$mon  = date_i18n( 'M', (int) get_post_timestamp( $post ) );

	$empty = '<span class="msc-entry__ph" aria-hidden="true">'
		. '<span class="msc-entry__ph-day">' . esc_html( $day ) . '</span>'
		. '<span class="msc-entry__ph-mon">' . esc_html( $mon ) . '</span>'
		. '</span>';

	if ( empty( $args['show_image'] ) || ! has_post_thumbnail( $post ) ) {
		return '<figure class="msc-entry__media msc-entry__media--empty">' . $empty . '</figure>';
	}

	$id = (int) get_post_thumbnail_id( $post );

	$img = wp_get_attachment_image(
		$id,
		$size,
		false,
		array(
			'class'    => 'msc-entry__img',
			'loading'  => empty( $args['eager'] ) ? 'lazy' : 'eager',
			'decoding' => 'async',
		)
	);

	$link = 'file' === ( $args['image_link'] ?? 'post' )
		? (string) wp_get_attachment_image_url( $id, 'full' )
		: (string) get_permalink( $post );

	return '<figure class="msc-entry__media">'
		. '<a class="msc-entry__media-link" href="' . esc_url( $link ) . '"'
		. ( ! empty( $args['lightbox'] ) ? ' data-lightbox="1"' : '' )
		. ( 'file' === ( $args['image_link'] ?? 'post' ) && empty( $args['lightbox'] ) ? ' target="_blank" rel="noopener"' : '' )
		. ' tabindex="-1" aria-hidden="true">' . $img . '</a>'
		. '</figure>';
}

/**
 * Eine Eintrags-Karte (Bild, Datum, Titel, Auszug, Kommentarzahl).
 *
 * @param WP_Post              $post Beitrag.
 * @param array<string,mixed>  $args {
 *     show_image, image_size, show_title, show_date, show_excerpt,
 *     excerpt_length, show_comments, lightbox, eager.
 * }
 * @return string
 */
function msc_diary_entry_card( WP_Post $post, array $args = array() ): string {
	$permalink = (string) get_permalink( $post );
	$title     = (string) get_the_title( $post );
	$out       = array();

	$out[] = msc_diary_entry_media(
		$post,
		array(
			'show_image' => $args['show_image'] ?? true,
			'image_size' => $args['image_size'] ?? 'medium_large',
			'image_link' => empty( $args['lightbox'] ) ? 'post' : 'file',
			'lightbox'   => ! empty( $args['lightbox'] ),
			'eager'      => ! empty( $args['eager'] ),
		)
	);

	$body = array();

	if ( ! empty( $args['show_date'] ) ) {
		$body[] = '<p class="msc-entry__date">'
			. '<time datetime="' . esc_attr( (string) get_the_date( 'c', $post ) ) . '">'
			. esc_html( get_the_date( '', $post ) )
			. '</time></p>';
	}

	if ( ! empty( $args['show_title'] ) ) {
		$body[] = '<h3 class="msc-entry__title">'
			. '<a class="msc-entry__title-link" href="' . esc_url( $permalink ) . '">'
			. esc_html( '' !== $title ? $title : __( '(ohne Titel)', 'msc-diary' ) )
			. '</a></h3>';
	}

	if ( ! empty( $args['show_excerpt'] ) ) {
		$length = isset( $args['excerpt_length'] ) ? max( 5, (int) $args['excerpt_length'] ) : 24;
		$excerpt = wp_trim_words( (string) get_the_excerpt( $post ), $length, ' …' );
		if ( '' !== $excerpt ) {
			$body[] = '<p class="msc-entry__excerpt">' . esc_html( $excerpt ) . '</p>';
		}
	}

	if ( ! empty( $args['show_comments'] ) && ( comments_open( $post ) || (int) get_comments_number( $post ) > 0 ) ) {
		$n = (int) get_comments_number( $post );
		$body[] = '<p class="msc-entry__meta">'
			. '<a class="msc-entry__comments" href="' . esc_url( (string) get_comments_link( $post ) ) . '">'
			. esc_html(
				sprintf(
					/* translators: %s: Anzahl Kommentare. */
					_n( '%s Kommentar', '%s Kommentare', $n, 'msc-diary' ),
					number_format_i18n( $n )
				)
			)
			. '</a></p>';
	}

	$out[] = '<div class="msc-entry__body">' . implode( '', $body ) . '</div>';

	return '<article class="msc-entry">' . implode( '', $out ) . '</article>';
}

/**
 * Leuchtkasten (Lightbox) für Galerie-Bilder.
 *
 * @return string
 */
function msc_diary_lightbox_markup(): string {
	return '<dialog class="msc-lightbox" aria-label="' . esc_attr__( 'Bildansicht', 'msc-diary' ) . '">'
		. '<button type="button" class="msc-lightbox__close" aria-label="' . esc_attr__( 'Schließen', 'msc-diary' ) . '">×</button>'
		. '<img class="msc-lightbox__img" alt="" />'
		. '</dialog>';
}

/**
 * „Mehr laden“-Schaltfläche (JS-only, unter html.no-js ausgeblendet).
 *
 * @param string $uid Block-ID der Instanz.
 * @return string
 */
function msc_diary_more_markup( string $uid ): string {
	return '<div class="msc-more">'
		. '<button type="button" class="msc-more__btn" data-more="' . esc_attr( $uid ) . '"'
		. ' data-loading="' . esc_attr__( 'Lade …', 'msc-diary' ) . '">'
		. esc_html__( 'Mehr Einträge laden', 'msc-diary' )
		. '</button></div>';
}

/**
 * Läuft das Rendering als Editor-Vorschau (ServerSideRender)?
 *
 * In der Editor-Vorschau sind Schaltflächen nicht klickbar; dort wird eine
 * nicht interaktive Variante mit Hinweis ausgegeben. Eigene REST-Routen
 * (msc-diary/v1) sind ausgenommen – deren HTML wird beim Blättern live
 * ausgetauscht und muss interaktiv bleiben.
 *
 * @return bool
 */
function msc_diary_is_editor_preview(): bool {
	if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
		return false;
	}

	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	return false !== strpos( $uri, '/wp/v2/block-render' );
}

/**
 * Farbe gegen Hex-Format prüfen ('' oder #rgb / #rrggbb).
 *
 * @param mixed $value Wert.
 * @return string Gültige Farbe oder ''.
 */
function msc_diary_sanitize_color( $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = trim( $value );
	if ( '' === $value ) {
		return '';
	}

	if ( function_exists( 'sanitize_hex_color' ) ) {
		$clean = sanitize_hex_color( $value );

		return $clean ? $clean : '';
	}

	// Rückfallebene, falls formatting.php nicht geladen ist.
	if ( preg_match( '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ) {
		return strtolower( $value );
	}

	return '';
}

/**
 * Inline-Design-Stil (--msc-* Custom Properties) aus Attributen bauen.
 *
 * Nur gesetzte Attribute landen im Stil; der Rest bleibt bei der Vorlage
 * bzw. den Theme-Standardwerten. Inline-Stil schlägt die Vorlage.
 *
 * @param array<string,mixed> $attrs  Attribute.
 * @param array<string,string> $extra Zusätzliche Properties (z. B. --n / --i).
 * @return string Leer = kein style-Attribut nötig. Roh (Aufrufer escapet).
 */
function msc_diary_design_style( array $attrs, array $extra = array() ): string {
	$props = array();

	$colors = array(
		'accentColor'  => '--msc-accent',
		'surfaceColor' => '--msc-surface',
		'textColor'    => '--msc-text',
		'lineColor'    => '--msc-line',
	);
	foreach ( $colors as $key => $prop ) {
		$color = msc_diary_sanitize_color( $attrs[ $key ] ?? '' );
		if ( '' !== $color ) {
			$props[ $prop ] = $color;
		}
	}

	$radius = isset( $attrs['radius'] ) && is_numeric( $attrs['radius'] ) ? (int) $attrs['radius'] : 0;
	if ( $radius > 0 ) {
		$props['--msc-radius'] = min( 30, $radius ) . 'px';
	}

	switch ( $attrs['buttonShape'] ?? '' ) {
		case 'eckig':
			$props['--msc-btn-radius'] = '0px';
			break;
		case 'gerundet':
			$props['--msc-btn-radius'] = '8px';
			break;
		case 'rund':
			$props['--msc-btn-radius'] = '999px';
			break;
	}

	switch ( $attrs['buttonSize'] ?? '' ) {
		case 'klein':
			$props['--msc-btn-pad-y'] = '0.35rem';
			$props['--msc-btn-pad-x'] = '0.9rem';
			$props['--msc-btn-font']  = '0.8rem';
			break;
		case 'mittel':
			$props['--msc-btn-pad-y'] = '0.55rem';
			$props['--msc-btn-pad-x'] = '1.3rem';
			$props['--msc-btn-font']  = '0.88rem';
			break;
		case 'gross':
			$props['--msc-btn-pad-y'] = '0.8rem';
			$props['--msc-btn-pad-x'] = '1.9rem';
			$props['--msc-btn-font']  = '0.95rem';
			break;
	}

	foreach ( $extra as $prop => $value ) {
		if ( is_string( $prop ) && '' !== $prop && '' !== (string) $value && ! isset( $props[ $prop ] ) ) {
			$props[ $prop ] = (string) $value;
		}
	}

	if ( ! $props ) {
		return '';
	}

	$style = '';
	foreach ( $props as $prop => $value ) {
		$style .= $prop . ':' . $value . ';';
	}

	return $style;
}

/**
 * Klassen- und Style-Attribut für die Block-Wurzel.
 *
 * Baut class (Basis + is-style-* + eigene Klassen + Ausrichtung) und den
 * Inline-Design-Stil. Wird von Block-Rendering und REST-Endpunkt gemeinsam
 * genutzt (get_block_wrapper_attributes() ist dort nicht verfügbar).
 *
 * @param string               $base        Basis-Klasse (msc-kal, msc-bgal, msc-egal).
 * @param array<string,mixed>  $attrs       Bereinigte Attribute (inkl. className/align).
 * @param array<string,string> $style_extra Zusätzliche Style-Properties.
 * @return string z. B. class="msc-kal is-style-dunkel" style="--msc-accent:#a3552b;"
 */
function msc_diary_root_attributes( string $base, array $attrs, array $style_extra = array() ): string {
	$classes = array( $base );

	$align = (string) ( $attrs['align'] ?? '' );
	if ( in_array( $align, array( 'wide', 'full' ), true ) ) {
		$classes[] = 'align' . $align;
	}

	$className = trim( (string) ( $attrs['className'] ?? '' ) );
	if ( '' !== $className ) {
		foreach ( preg_split( '/\s+/', $className ) as $cls ) {
			if ( '' !== $cls && ! in_array( $cls, $classes, true ) ) {
				$classes[] = $cls;
			}
		}
	}

	$html  = 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';
	$style = msc_diary_design_style( $attrs, $style_extra );
	if ( '' !== $style ) {
		$html .= ' style="' . esc_attr( $style ) . '"';
	}

	return $html;
}

/**
 * Hat die Seite überhaupt Tagebuch-Einträge (inkl. private)? (Pro Request gecacht.)
 *
 * @return bool
 */
function msc_diary_site_has_entries(): bool {
	static $has = null;

	if ( null !== $has ) {
		return $has;
	}

	$probe = new WP_Query(
		array(
			'post_type'           => msc_diary_query_post_types(),
			'post_status'         => msc_diary_query_post_statuses(),
			'posts_per_page'      => 1,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	$has = $probe->have_posts();

	return $has;
}

/**
 * Eine Beispiel-Karte für die Editor-Vorschau (Seite ohne Einträge).
 *
 * Spiegelt msc_diary_entry_card() in vereinfachter Form – echte Beiträge
 * können nicht vorgetäuscht werden, daher eigenes Markup.
 *
 * @param int                 $index Fortlaufende Nummer (1-basiert).
 * @param array<string,mixed> $args  show_images, show_title, show_date, show_excerpt.
 * @return string
 */
function msc_diary_demo_card( int $index, array $args = array() ): string {
	$args = wp_parse_args(
		$args,
		array(
			'show_images'  => true,
			'show_title'   => true,
			'show_date'    => false,
			'show_excerpt' => true,
		)
	);

	$titles  = array(
		__( 'Erster Tagebucheintrag', 'msc-diary' ),
		__( 'Zweiter Tagebucheintrag', 'msc-diary' ),
		__( 'Dritter Tagebucheintrag', 'msc-diary' ),
		__( 'Vierter Tagebucheintrag', 'msc-diary' ),
		__( 'Fünfter Tagebucheintrag', 'msc-diary' ),
		__( 'Sechster Tagebucheintrag', 'msc-diary' ),
	);
	$days    = array( '07', '14', '21', '28', '05', '11' );
	$months  = array( 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun' );
	$slot    = ( $index - 1 ) % count( $titles );
	$excerpt = __( 'Platzhalter für den Auszug: Sobald der erste Beitrag mit Beitragsbild veröffentlicht ist, erscheint er hier.', 'msc-diary' );

	$out = array();

	if ( ! empty( $args['show_images'] ) ) {
		$out[] = '<figure class="msc-entry__media msc-entry__media--empty">'
			. '<span class="msc-entry__ph" aria-hidden="true">'
			. '<span class="msc-entry__ph-day">' . esc_html( $days[ $slot ] ) . '</span>'
			. '<span class="msc-entry__ph-mon">' . esc_html( $months[ $slot ] ) . '</span>'
			. '</span>'
			. '</figure>';
	}

	$body = array();

	$body[] = '<p class="msc-entry__badge">' . esc_html__( 'Vorschau mit Beispielen', 'msc-diary' ) . '</p>';

	if ( ! empty( $args['show_date'] ) ) {
		$body[] = '<p class="msc-entry__date"><time datetime="2026-01-' . esc_attr( $days[ $slot ] ) . '">'
			. esc_html( $days[ $slot ] ) . '. ' . esc_html( $months[ $slot ] ) . ' 2026'
			. '</time></p>';
	}

	if ( ! empty( $args['show_title'] ) ) {
		$body[] = '<h3 class="msc-entry__title"><span class="msc-entry__title-link">'
			. esc_html( $titles[ $slot ] )
			. '</span></h3>';
	}

	if ( ! empty( $args['show_excerpt'] ) ) {
		$body[] = '<p class="msc-entry__excerpt">' . esc_html( $excerpt ) . '</p>';
	}

	$out[] = '<div class="msc-entry__body">' . implode( '', $body ) . '</div>';

	return '<article class="msc-entry msc-entry--demo">' . implode( '', $out ) . '</article>';
}


