<?php
/**
 * Block: msc-diary/blaettergalerie – Kalender-Blätter-Stapel.
 *
 * Der neueste Eintrag liegt groß mittig oben, ältere liegen darunter und
 * werden beim Scrollen hochgeblättert (Buch-/Kalenderblock-Effekt). Ohne
 * JavaScript erscheint eine normale, vollwertige Liste.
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
function msc_diary_blaettergalerie_defaults(): array {
	return array(
		'count'         => 8,
		'imageSize'     => 'large',
		'category'      => '',
		'showImages'    => true,
		'showTitle'     => true,
		'showDate'      => true,
		'showExcerpt'   => true,
		'excerptLength' => 20,
		'accentColor'   => '',
		'surfaceColor'  => '',
		'textColor'     => '',
		'lineColor'     => '',
		'radius'        => 0,
		'buttonShape'   => '',
		'buttonSize'    => '',
	);
}

/**
 * Block rendern.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @return string
 */
function msc_diary_render_blaettergalerie( $attributes ): string {
	$attrs = wp_parse_args( is_array( $attributes ) ? $attributes : array(), msc_diary_blaettergalerie_defaults() );

	$attrs['count']         = max( 2, min( 30, (int) $attrs['count'] ) );
	$attrs['excerptLength'] = max( 5, min( 100, (int) $attrs['excerptLength'] ) );
	$attrs['imageSize']     = msc_diary_normalize_image_size( $attrs['imageSize'] );
	$attrs['category']      = sanitize_title( (string) $attrs['category'] );

	$query = msc_diary_entries_query(
		array(
			'count'    => $attrs['count'],
			'category' => $attrs['category'],
			'order'    => 'newest',
		)
	);

	$uid = msc_diary_block_uid( 'msc-bgal' );
	$preview = msc_diary_is_editor_preview();

	$out = array(
		sprintf(
			'<div id="%s" data-block="blaettergalerie" data-attrs="%s" %s>',
			esc_attr( $uid ),
			msc_diary_attrs_json( $attrs ),
			msc_diary_root_attributes( 'msc-bgal', $attrs, array( '--n' => (string) (int) $attrs['count'] ) )
		),
		'<div class="msc-bgal__viewport" data-viewport>',
		'<div class="msc-bgal__track" data-track>',
	);

	if ( ! $query->have_posts() && $preview && ! msc_diary_site_has_entries() ) {
		/* Editor-Vorschau auf leerer Seite: Struktur an Beispiel-Karten zeigen. */
		for ( $i = 0; $i < 3; $i++ ) {
			$out[] = sprintf(
				'<article class="msc-bgal__sheet" style="--i:%d" data-sheet>',
				$i
			);
			$out[] = msc_diary_demo_card(
				$i + 1,
				array(
					'show_images'  => ! empty( $attrs['showImages'] ),
					'show_title'   => ! empty( $attrs['showTitle'] ),
					'show_date'    => ! empty( $attrs['showDate'] ),
					'show_excerpt' => ! empty( $attrs['showExcerpt'] ),
				)
			);
			$out[] = '</article>';
		}

		$out[] = '</div>'; // track
		$out[] = '</div>'; // viewport

		$out[] = '<p class="msc-bgal__hint" data-hint>'
			. esc_html__( 'Scrollen oder tippen, um zu blättern.', 'msc-diary' )
			. '</p>';
	} elseif ( ! $query->have_posts() ) {
		$out[] = msc_diary_no_entries( __( 'Noch keine Einträge zum Blättern.', 'msc-diary' ) );

		$out[] = '</div>'; // track
		$out[] = '</div>'; // viewport
	} else {
		$i = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			$out[] = sprintf(
				'<article class="msc-bgal__sheet" style="--i:%d" data-sheet>',
				$i
			);
			$out[] = msc_diary_entry_card(
				get_post(),
				array(
					'show_image'     => $attrs['showImages'],
					'image_size'     => $attrs['imageSize'],
					'show_title'     => $attrs['showTitle'],
					'show_date'      => $attrs['showDate'],
					'show_excerpt'   => $attrs['showExcerpt'],
					'excerpt_length' => $attrs['excerptLength'],
					'show_comments'  => true,
					'eager'          => $i < 2,
				)
			);
			$out[] = '</article>';
			++$i;
		}
		wp_reset_postdata();

		$out[] = '</div>'; // track
		$out[] = '</div>'; // viewport

		$out[] = '<p class="msc-bgal__hint" data-hint>'
			. esc_html__( 'Scrollen oder tippen, um zu blättern.', 'msc-diary' )
			. '</p>';
	}

	$out[] = '</div>';

	return implode( '', $out );
}
