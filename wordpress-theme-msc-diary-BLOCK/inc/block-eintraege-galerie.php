<?php
/**
 * Block: msc-diary/eintraege-galerie – Galerie (konfigurierbares Raster).
 *
 * Bildgröße, Spalten, Anzahl Einträge, Zeitraum, Sortierung, Kategorie,
 * Lightbox und „Mehr laden“ sind frei konfigurierbar. Optional (periodNav)
 * kommt das gemeinsame Zeitraum-Steuerelement dazu (inc/period-nav.php):
 * Woche/Monat/Quartal umschalten, vor/zurück blättern und wählen, wie
 * viele Einträge pro Zeitraum geladen werden (25/50/100/alle). Ohne
 * JavaScript laufen alle Schaltflächen als echte Links über die
 * URL-Variablen ?galerie= (Periode) und ?anzahl= (Eintragszahl).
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
function msc_diary_eintraege_galerie_defaults(): array {
	return array(
		'columns'        => 3,
		'count'          => 12,
		'timeframe'      => 'all',
		'order'          => 'newest',
		'periodNav'      => false,
		'anzahl'         => 100,
		'imageSize'      => 'medium_large',
		'category'       => '',
		'showImages'     => true,
		'showTitle'      => true,
		'showDate'       => true,
		'showExcerpt'    => true,
		'excerptLength'  => 24,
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
 * Block rendern.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @param array<string,mixed> $context    Intern: 'offset', 'mode', 'period',
 *                                        'anzahl' (REST) bzw. 'deep_link' (Frontend).
 * @return string
 */
function msc_diary_render_eintraege_galerie( $attributes, $context = array() ): string {
	$attrs = wp_parse_args( is_array( $attributes ) ? $attributes : array(), msc_diary_eintraege_galerie_defaults() );

	$attrs['columns']       = max( 1, min( 6, (int) $attrs['columns'] ) );
	$attrs['count']         = max( 1, min( 50, (int) $attrs['count'] ) );
	$attrs['excerptLength'] = max( 5, min( 100, (int) $attrs['excerptLength'] ) );
	$attrs['imageSize']     = msc_diary_normalize_image_size( $attrs['imageSize'] );
	$attrs['category']      = sanitize_title( (string) $attrs['category'] );
	$attrs['order']         = 'oldest' === $attrs['order'] ? 'oldest' : 'newest';
	$attrs['timeframe']     = is_string( $attrs['timeframe'] ) ? $attrs['timeframe'] : 'all';

	$offset = isset( $context['offset'] ) ? max( 0, (int) $context['offset'] ) : 0;
	$state  = msc_diary_period_nav_state( $attrs, $context );

	$uid     = msc_diary_block_uid( 'msc-egal' );
	$preview = msc_diary_is_editor_preview();

	$out = array(
		sprintf(
			'<div id="%s" data-block="eintraege-galerie" data-attrs="%s" data-offset="%d"%s %s>',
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
			msc_diary_root_attributes( 'msc-egal', $attrs )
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

		if ( ! $state && msc_diary_is_editor_preview() && ! msc_diary_site_has_entries() ) {
			/* Editor-Vorschau auf leerer Seite: Raster an Beispiel-Karten zeigen. */
			$out[] = '<ul class="msc-egal__grid" style="--cols:' . (int) $attrs['columns'] . '">';
			for ( $d = 1; $d <= min( 6, max( 1, (int) $attrs['columns'] * 2 ) ); $d++ ) {
				$out[] = '<li class="msc-egal__item">'
					. msc_diary_demo_card(
						$d,
						array(
							'show_images'  => ! empty( $attrs['showImages'] ),
							'show_title'   => ! empty( $attrs['showTitle'] ),
							'show_date'    => ! empty( $attrs['showDate'] ),
							'show_excerpt' => ! empty( $attrs['showExcerpt'] ),
						)
					)
					. '</li>';
			}
			$out[] = '</ul>';
		}
	} else {
		$out[] = '<ul class="msc-egal__grid" style="--cols:' . (int) $attrs['columns'] . '">';
		$i     = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			$out[] = '<li class="msc-egal__item">'
				. msc_diary_entry_card(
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
				)
				. '</li>';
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
