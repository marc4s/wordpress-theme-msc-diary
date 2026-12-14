<?php
/**
 * Block: msc-diary/liste – Listenansicht („Listmode“).
 *
 * Kompakte Zeilen: kleines quadratisches Thumbnail links, daneben Titel,
 * Meta-Zeile (Datum, Kommentarzahl, durch Punkte getrennt) und kurzer
 * Textauszug. Mit dem gemeinsamen Zeitraum-Steuerelement
 * (inc/period-nav.php): Woche/Monat/Quartal, Vor/Heute/Zurück und
 * Lade-Auswahl 25/50/100/alle; ohne JavaScript als echte Links über
 * ?galerie= (Periode) und ?anzahl= (Eintragszahl).
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Standardwerte des Blocks.
 *
 * @return array<string,mixed>
 */
function msc_diary_liste_defaults(): array {
	return array(
		'count'          => 12,
		'timeframe'      => 'all',
		'order'          => 'newest',
		'periodNav'      => true,
		'anzahl'         => 100,
		'columns'        => 4,
		'imageSize'      => 'thumbnail',
		'category'       => '',
		'showImages'     => true,
		'showTitle'      => true,
		'showDate'       => true,
		'showExcerpt'    => true,
		'excerptLength'  => 30,
		'showComments'   => false,
		'lightbox'       => true,
		'loadMore'       => true,
		'accentColor'    => '',
		'surfaceColor'   => '',
		'textColor'      => '',
		'lineColor'      => '',
		'radius'         => 0,
		'buttonShape'    => '',
		'buttonSize'     => '',
	);
}

/**
 * Eine Listen-Zeile: Thumbnail (oder Datums-Platzhalter), Titel,
 * Meta-Zeile, Auszug.
 *
 * @param WP_Post             $post Beitrag.
 * @param array<string,mixed> $args show_image, image_size, show_title,
 *                                  show_date, show_excerpt, excerpt_length,
 *                                  show_comments, lightbox, eager.
 * @return string
 */
function msc_diary_liste_item( WP_Post $post, array $args = array() ): string {
	$permalink = (string) get_permalink( $post );
	$title     = (string) get_the_title( $post );

	/* Thumbnail: kleines Quadrat, beim Leuchtkasten auf die volle Datei verlinkt. */
	$thumb = '';
	if ( ! empty( $args['show_image'] ) && has_post_thumbnail( $post ) ) {
		$id = (int) get_post_thumbnail_id( $post );

		$link = empty( $args['lightbox'] )
			? $permalink
			: (string) wp_get_attachment_image_url( $id, 'full' );

		$thumb = '<a class="msc-list__thumb" href="' . esc_url( $link ) . '"'
			. ( ! empty( $args['lightbox'] ) ? ' data-lightbox="1"' : '' )
			. ' tabindex="-1" aria-hidden="true">'
			. wp_get_attachment_image(
				$id,
				msc_diary_normalize_image_size( $args['image_size'] ?? 'thumbnail' ),
				false,
				array(
					'class'    => 'msc-list__img',
					'loading'  => empty( $args['eager'] ) ? 'lazy' : 'eager',
					'decoding' => 'async',
				)
			)
			. '</a>';
	} elseif ( ! empty( $args['show_image'] ) ) {
		/* Kein Beitragsbild: dezenter Datums-Platzhalter. */
		$thumb = '<span class="msc-list__thumb msc-list__thumb--empty" aria-hidden="true">'
			. '<span class="msc-list__ph-day">' . esc_html( get_the_date( 'd', $post ) ) . '</span>'
			. '<span class="msc-list__ph-mon">' . esc_html( date_i18n( 'M', (int) get_post_timestamp( $post ) ) ) . '</span>'
			. '</span>';
	}

	$body = array();

	if ( ! empty( $args['show_title'] ) ) {
		$body[] = '<h3 class="msc-list__title">'
			. '<a class="msc-list__title-link" href="' . esc_url( $permalink ) . '">'
			. esc_html( '' !== $title ? $title : __( '(ohne Titel)', 'msc-diary' ) )
			. '</a></h3>';
	}

	$meta = array();

	if ( ! empty( $args['show_date'] ) ) {
		$meta[] = '<time class="msc-list__date" datetime="' . esc_attr( (string) get_the_date( 'c', $post ) ) . '">'
			. esc_html( get_the_date( '', $post ) )
			. '</time>';
	}

	if ( ! empty( $args['show_comments'] ) && ( comments_open( $post ) || (int) get_comments_number( $post ) > 0 ) ) {
		$n = (int) get_comments_number( $post );
		$meta[] = '<a class="msc-list__comments" href="' . esc_url( (string) get_comments_link( $post ) ) . '">'
			. esc_html(
				sprintf(
					/* translators: %s: Anzahl Kommentare. */
					_n( '%s Kommentar', '%s Kommentare', $n, 'msc-diary' ),
					number_format_i18n( $n )
				)
			)
			. '</a>';
	}

	if ( $meta ) {
		$body[] = '<p class="msc-list__meta">' . implode( '', $meta ) . '</p>';
	}

	if ( ! empty( $args['show_excerpt'] ) ) {
		$length = isset( $args['excerpt_length'] ) ? max( 5, (int) $args['excerpt_length'] ) : 30;
		$excerpt = wp_trim_words( (string) get_the_excerpt( $post ), $length, ' …' );
		if ( '' !== $excerpt ) {
			$body[] = '<p class="msc-list__excerpt">' . esc_html( $excerpt ) . '</p>';
		}
	}

	return '<li class="msc-list__item">'
		. '<article class="msc-list__post">'
		. $thumb
		. '<div class="msc-list__body">' . implode( '', $body ) . '</div>'
		. '</article></li>';
}

/**
 * Block rendern.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @param array<string,mixed> $context    Intern: 'offset', 'mode', 'period',
 *                                        'anzahl' (REST) bzw. 'deep_link' (Frontend).
 * @return string
 */
function msc_diary_render_liste( $attributes, $context = array() ): string {
	$attrs = wp_parse_args( is_array( $attributes ) ? $attributes : array(), msc_diary_liste_defaults() );

	$attrs['count']         = max( 1, min( 50, (int) $attrs['count'] ) );
	$attrs['columns']       = max( 1, min( 6, (int) ( $attrs['columns'] ?? 4 ) ) );
	$attrs['excerptLength'] = max( 5, min( 100, (int) $attrs['excerptLength'] ) );
	$attrs['imageSize']     = msc_diary_normalize_image_size( $attrs['imageSize'] );
	$attrs['category']      = sanitize_title( (string) $attrs['category'] );
	$attrs['order']         = 'oldest' === $attrs['order'] ? 'oldest' : 'newest';
	$attrs['timeframe']     = is_string( $attrs['timeframe'] ) ? $attrs['timeframe'] : 'all';

	$offset = isset( $context['offset'] ) ? max( 0, (int) $context['offset'] ) : 0;
	$state  = msc_diary_period_nav_state( $attrs, $context );

	$uid     = msc_diary_block_uid( 'msc-list' );
	$preview = msc_diary_is_editor_preview();

	$out = array(
		sprintf(
			'<div id="%s" data-block="liste" data-attrs="%s" data-offset="%d"%s %s>',
			esc_attr( $uid ),
			msc_diary_attrs_json( $attrs ),
			$offset,
			$state
				? sprintf(
					' data-mode="%s" data-period="%s" data-anzahl="%d"',
					esc_attr( $state['mode'] ),
					esc_attr( $state['period'] ),
					(int) $state['anzahl']
				)
				: '',
			msc_diary_root_attributes( 'msc-list', $attrs )
		),
	);

	if ( $state ) {
		$out[] = msc_diary_period_nav_head( $state, $uid, $preview );
	}

	if ( $state ) {
		/* Zeitraum-Modus: Periode statt Tage-Filter; timeframe gilt hier nicht. */
		$query = msc_diary_period_nav_query(
			$state,
			$offset,
			array(
				'category'  => $attrs['category'],
				'order'     => $attrs['order'],
				'load_more' => ! empty( $attrs['loadMore'] ),
			)
		);
	} else {
		$query = msc_diary_entries_query(
			array(
				'count'     => $attrs['count'],
				'offset'    => $offset,
				'days'      => msc_diary_timeframe_days( $attrs['timeframe'] ),
				'category'  => $attrs['category'],
				'order'     => $attrs['order'],
				'count_all' => ! empty( $attrs['loadMore'] ),
			)
		);
	}

	if ( ! $query || ! $query->have_posts() ) {
		$out[] = msc_diary_no_entries(
			$state
				? sprintf(
					/* translators: %s: lesbarer Zeitraum, z. B. „Dezember 2026“. */
					__( 'Keine Einträge im Zeitraum „%s“.', 'msc-diary' ),
					$state['label']
				)
				: __( 'Keine Einträge im gewählten Zeitraum.', 'msc-diary' )
		);
	} else {
		$out[] = '<ul class="msc-list__list' . ( $attrs['columns'] > 1 ? ' msc-list__list--multi' : '' )
			. '" style="--cols:' . (int) $attrs['columns'] . '">';
		$i     = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			$out[] = msc_diary_liste_item(
				get_post(),
				array(
					'show_image'     => $attrs['showImages'],
					'image_size'     => $attrs['imageSize'],
					'show_title'     => $attrs['showTitle'],
					'show_date'      => $attrs['showDate'],
					'show_excerpt'   => $attrs['showExcerpt'],
					'excerpt_length' => $attrs['excerptLength'],
					'show_comments'  => $attrs['showComments'],
					'lightbox'       => $attrs['lightbox'],
					'eager'          => $i < 2,
				)
			);
			++$i;
		}
		wp_reset_postdata();
		$out[] = '</ul>';

		$found = (int) $query->found_posts;
		$shown = $offset + $query->post_count;
		if ( ! empty( $attrs['loadMore'] ) && $shown < $found ) {
			$out[] = msc_diary_more_markup( $uid );
		}
	}

	if ( ! empty( $attrs['lightbox'] ) ) {
		$out[] = msc_diary_lightbox_markup();
	}

	$out[] = '</div>';

	return implode( '', $out );
}
