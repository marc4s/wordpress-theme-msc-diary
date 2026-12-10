<?php
/**
 * Block: msc-diary/kalenderblatt – Einträge eines Zeitraums (Woche/Monat/Quartal).
 *
 * Der Besucher kann per Schaltflächen den Zeitraum wechseln (mit und ohne
 * JavaScript); ohne JavaScript funktioniert die Navigation über Links mit
 * der URL-Variable ?kalender=2026-12 usw.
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
function msc_diary_kalenderblatt_defaults(): array {
	return array(
		'mode'            => 'month',
		'allowModeSwitch' => true,
		'allowFuture'     => false,
		'maxEntries'      => 0,
		'imageSize'       => 'medium_large',
		'category'        => '',
		'showImages'      => true,
		'showTitle'       => true,
		'showDate'        => false,
		'showExcerpt'     => true,
		'excerptLength'   => 28,
		'emptyFallback'   => true,
		'accentColor'     => '',
		'surfaceColor'    => '',
		'textColor'       => '',
		'lineColor'       => '',
		'radius'          => 0,
		'buttonShape'     => '',
		'buttonSize'      => '',
	);
}

/**
 * Einträge als Tages-Abschnitte mit Karten ausgeben (Hauptkörper und Fallback).
 *
 * Jeder Tages-Abschnitt trägt data-date="YYYY-MM-DD" (Jahres-Kalender und
 * JS nutzen das als Anker). Mit $anchor_tag bekommt genau dieser Abschnitt
 * zusätzlich die ID msc-kal-tag, auf die Deep-Links
 * (?kalender=…&kalendertag=…#msc-kal-tag) springen.
 *
 * @param WP_Query            $query      Abfrage mit Beiträgen (have_posts() == true).
 * @param array<string,mixed> $attrs      Block-Attribute.
 * @param string              $anchor_tag 'Y-m-d' des zu markierenden Tages oder ''.
 * @return string[] HTML-Teile.
 */
function msc_diary_kalenderblatt_day_sections( WP_Query $query, array $attrs, string $anchor_tag = '' ): array {
	$parts    = array();
	$last_day = '';
	$index    = 0;

	while ( $query->have_posts() ) {
		$query->the_post();
		$post   = get_post();
		$day_id = get_the_date( 'Ymd', $post );
		$iso    = get_the_date( 'Y-m-d', $post );

		if ( $day_id !== $last_day ) {
			if ( '' !== $last_day ) {
				$parts[] = '</section>';
			}
			$parts[] = '<section class="msc-kal__day" data-date="' . esc_attr( $iso ) . '"'
				. ( $anchor_tag === $iso ? ' id="msc-kal-tag"' : '' )
				. '><h3 class="msc-kal__dayhead">'
				. esc_html( date_i18n( __( 'l, j. F Y', 'msc-diary' ), (int) get_post_timestamp( $post ) ) )
				. '</h3>';
			$last_day = $day_id;
		}

		$parts[] = msc_diary_entry_card(
			$post,
			array(
				'show_image'     => $attrs['showImages'],
				'image_size'     => msc_diary_normalize_image_size( $attrs['imageSize'] ),
				'show_title'     => $attrs['showTitle'],
				'show_date'      => $attrs['showDate'],
				'show_excerpt'   => $attrs['showExcerpt'],
				'excerpt_length' => (int) $attrs['excerptLength'],
				'show_comments'  => true,
				'eager'          => $index < 2,
			)
		);
		++$index;
	}

	$parts[] = '</section>';
	wp_reset_postdata();

	return $parts;
}

/**
 * Inhalt bei leerem Zeitraum: Hinweis plus optional Karten der letzten
 * nicht-leeren Periode – in der Editor-Vorschau auf einer leeren Seite
 * stattdessen Beispiel-Karten. Die leere Periode bleibt Navigationsanker
 * (Vor/Zurück wechseln weiter relativ zur gewählten Periode).
 *
 * @param array<string,mixed> $attrs  Attribute.
 * @param string              $mode   Modus.
 * @param string              $period Leere Periode.
 * @param string              $label  Lesbares Label der Periode.
 * @return string[] HTML-Teile.
 */
function msc_diary_kalenderblatt_empty_body( array $attrs, string $mode, string $period, string $label ): array {
	$parts = array(
		msc_diary_no_entries(
			sprintf(
				/* translators: %s: lesbarer Zeitraum, z. B. „Dezember 2026“. */
				__( 'Keine Einträge im Zeitraum „%s“.', 'msc-diary' ),
				$label
			)
		),
	);

	$category = sanitize_title( (string) $attrs['category'] );

	$fallback = ! empty( $attrs['emptyFallback'] )
		? msc_diary_last_nonempty_period( $mode, $period, $category )
		: null;

	if ( $fallback && $fallback['period'] !== $period ) {
		$query = new WP_Query(
			msc_diary_period_query_args(
				$fallback['mode'],
				$fallback['period'],
				array(
					'number'   => (int) $attrs['maxEntries'] > 0 ? min( 100, (int) $attrs['maxEntries'] ) : 100,
					'category' => $category,
				)
			)
		);

		if ( $query->have_posts() ) {
			$parts[] = '<section class="msc-kal__fallback">';
			$parts[] = '<h3 class="msc-kal__fallbackhead">'
				. esc_html(
					sprintf(
						/* translators: %s: lesbarer Zeitraum, z. B. „November 2026“. */
						__( 'Letzte Einträge – %s', 'msc-diary' ),
						msc_diary_period_label( $fallback['mode'], $fallback['period'] )
					)
				)
				. '</h3>';
			$parts   = array_merge( $parts, msc_diary_kalenderblatt_day_sections( $query, $attrs ) );
			$parts[] = '</section>';

			return $parts;
		}
	}

	if ( msc_diary_is_editor_preview() && ! msc_diary_site_has_entries() ) {
		$parts[] = '<section class="msc-kal__fallback msc-kal__fallback--demo">';
		$parts[] = '<h3 class="msc-kal__fallbackhead">' . esc_html__( 'Vorschau mit Beispielen', 'msc-diary' ) . '</h3>';
		$parts[] = '<section class="msc-kal__day"><h4 class="msc-kal__dayhead">' . esc_html( $label ) . '</h4>';

		for ( $i = 1; $i <= 2; $i++ ) {
			$parts[] = msc_diary_demo_card(
				$i,
				array(
					'show_images'  => ! empty( $attrs['showImages'] ),
					'show_title'   => ! empty( $attrs['showTitle'] ),
					'show_date'    => ! empty( $attrs['showDate'] ),
					'show_excerpt' => ! empty( $attrs['showExcerpt'] ),
				)
			);
		}

		$parts[] = '</section>';
		$parts[] = '</section>';
	}

	return $parts;
}

/**
 * Kalenderblatt erzeugen. Von Block-Rendering und REST-Endpunkt gemeinsam genutzt.
 *
 * @param array<string,mixed> $attrs   Bereinigte Attribute.
 * @param array<string,mixed> $context 'mode', 'period' (REST) bzw. 'deep_link' (Frontend).
 * @return array{html:string, mode:string, period:string, label:string, prev:string, next:string, today:string, modes:array}
 */
function msc_diary_kalenderblatt_view( array $attrs, array $context = array() ): array {
	$mode = msc_diary_normalize_mode( $context['mode'] ?? ( $attrs['mode'] ?? 'month' ) );
	$attrs['mode'] = $mode;

	$period = '';
	if ( ! empty( $context['period'] ) ) {
		$period = msc_diary_sanitize_period( $mode, (string) $context['period'] );
	}

	if ( '' === $period && ! empty( $context['deep_link'] ) ) {
		$req = isset( $_GET['kalender'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['kalender'] ) ) : '';
		if ( '' !== $req ) {
			$req_mode = msc_diary_mode_from_period( $req );
			if ( '' !== $req_mode && ( $req_mode === $mode || ! empty( $attrs['allowModeSwitch'] ) ) ) {
				$p = msc_diary_sanitize_period( $req_mode, $req );
				if ( '' !== $p ) {
					$mode          = $req_mode;
					$attrs['mode'] = $mode;
					$period        = $p;
				}
			} elseif ( '' === $req_mode ) {
				$period = msc_diary_sanitize_period( $mode, $req );
			}
		}
	}

	if ( '' === $period ) {
		$period = msc_diary_current_period( $mode );
	}

	$now = new DateTimeImmutable( 'now', wp_timezone() );
	$bounds = msc_diary_period_bounds( $mode, $period );

	/* Zukunftssperre: Ohne allowFuture darf die Periode nicht erst beginnen, wenn sie in der Zukunft liegt. */
	if ( $bounds && empty( $attrs['allowFuture'] ) && $bounds['start'] > $now ) {
		$period = msc_diary_current_period( $mode );
		$bounds = msc_diary_period_bounds( $mode, $period );
	}

	$label     = msc_diary_period_label( $mode, $period );
	$today     = msc_diary_current_period( $mode );
	$neighbors = msc_diary_period_neighbors( $mode, $period );

	/*
	 * Tag-Deep-Link (?kalendertag=YYYY-MM-DD, nur echter Seitenaufruf):
	 * Der Tag bekommt den Anker msc-kal-tag, auf den der Jahres-Kalender
	 * verlinkt („Tag mit mehreren Einträgen“). Nur gültig, wenn er in die
	 * angezeigte Periode fällt — sonst wird er ignoriert.
	 */
	$anchor_tag = '';
	if ( ! empty( $context['deep_link'] ) && $bounds && isset( $_GET['kalendertag'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_tag = sanitize_text_field( (string) wp_unslash( $_GET['kalendertag'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $req_tag, $m ) ) {
			try {
				$tag_date = new DateTimeImmutable( $m[1] . '-' . $m[2] . '-' . $m[3] . ' 12:00:00', wp_timezone() );
			} catch ( Exception $e ) {
				$tag_date = null;
			}
			if ( $tag_date
				&& $tag_date->format( 'Y-m-d' ) === $req_tag
				&& $tag_date >= $bounds['start']->setTime( 0, 0 )
				&& $tag_date <= $bounds['end']->setTime( 23, 59, 59 ) ) {
				$anchor_tag = $req_tag;
			}
		}
	}

	/* Nächster Zeitraum unter der Zukunftssperre ausblenden (Start in der Zukunft). */
	$next = $neighbors['next'];
	if ( '' !== $next && empty( $attrs['allowFuture'] ) ) {
		$next_bounds = msc_diary_period_bounds( $mode, $next );
		if ( $next_bounds && $next_bounds['start'] > $now ) {
			$next = '';
		}
	}

	/* Modus-Wechsel: Ziel-Periode = Periode im neuen Modus, die den aktuellen Start enthält. */
	$modes = array();
	foreach ( msc_diary_modes() as $m ) {
		$modes[] = array(
			'mode'   => $m,
			'period' => msc_diary_period_containing( $m, $bounds['start'] ),
			'active' => $m === $mode,
		);
	}

	$uid = msc_diary_block_uid( 'msc-kal' );
	$href = static function ( string $p ) use ( $uid ): string {
		return '?kalender=' . rawurlencode( $p ) . '#' . $uid;
	};

	$preview = msc_diary_is_editor_preview();

	$out = array(
		sprintf(
			'<div id="%s" data-block="kalenderblatt" data-attrs="%s" %s>',
			esc_attr( $uid ),
			msc_diary_attrs_json( $attrs ),
			msc_diary_root_attributes( 'msc-kal', $attrs )
		),
		'<div class="msc-kal__sheet">',
		'<header class="msc-kal__head">',
	);

	if ( ! empty( $attrs['allowModeSwitch'] ) ) {
		$switch = array( '<div class="msc-kal__switch" role="group" aria-label="' . esc_attr__( 'Zeitraum wählen', 'msc-diary' ) . '">' );
		$names  = array(
			'week'    => __( 'Woche', 'msc-diary' ),
			'month'   => __( 'Monat', 'msc-diary' ),
			'quarter' => __( 'Quartal', 'msc-diary' ),
		);
		foreach ( $modes as $m ) {
			if ( $preview ) {
				/* Editor-Vorschau: nicht klickbar (Modus über die Seitenleiste wechseln). */
				$switch[] = sprintf(
					'<span class="msc-kal__switchbtn%1$s" aria-disabled="true" aria-pressed="%2$s">%3$s</span>',
					$m['active'] ? ' is-active' : '',
					$m['active'] ? 'true' : 'false',
					esc_html( $names[ $m['mode'] ] )
				);
			} else {
				$switch[] = sprintf(
					'<a class="msc-kal__switchbtn%1$s" href="%2$s" data-switch="%3$s" data-period="%4$s" aria-pressed="%5$s">%6$s</a>',
					$m['active'] ? ' is-active' : '',
					esc_url( $href( $m['period'] ) ),
					esc_attr( $m['mode'] ),
					esc_attr( $m['period'] ),
					$m['active'] ? 'true' : 'false',
					esc_html( $names[ $m['mode'] ] )
				);
			}
		}
		$switch[] = '</div>';
		$out[]    = implode( '', $switch );
	}

	$out[] = '<h2 class="msc-kal__label">' . esc_html( $label ) . '</h2>';

	$nav_prev = '<span class="msc-kal__navbtn msc-kal__navbtn--prev" aria-disabled="true">‹</span>';
	$nav_today = sprintf(
		'<span class="msc-kal__navbtn msc-kal__navbtn--today%1$s" aria-disabled="true">%2$s</span>',
		$today === $period ? ' is-hidden' : '',
		esc_html__( 'Heute', 'msc-diary' )
	);
	$nav_next = '<span class="msc-kal__navbtn msc-kal__navbtn--next" aria-disabled="true">›</span>';

	if ( ! $preview ) {
		$nav_prev = sprintf(
			'<a class="msc-kal__navbtn msc-kal__navbtn--prev" href="%1$s" data-nav="prev" aria-label="%2$s" title="%3$s">‹</a>',
			esc_url( $href( $neighbors['prev'] ) ),
			esc_attr__( 'Vorheriger Zeitraum', 'msc-diary' ),
			esc_attr__( 'Vorheriger Zeitraum (←)', 'msc-diary' )
		);
		$nav_today = sprintf(
			'<a class="msc-kal__navbtn msc-kal__navbtn--today%1$s" href="%2$s" data-nav="today" title="%3$s">%4$s</a>',
			$today === $period ? ' is-hidden' : '',
			esc_url( $href( $today ) ),
			esc_attr__( 'Heute (T)', 'msc-diary' ),
			esc_html__( 'Heute', 'msc-diary' )
		);
		if ( '' !== $next ) {
			$nav_next = sprintf(
				'<a class="msc-kal__navbtn msc-kal__navbtn--next" href="%1$s" data-nav="next" aria-label="%2$s" title="%3$s">›</a>',
				esc_url( $href( $next ) ),
				esc_attr__( 'Nächster Zeitraum', 'msc-diary' ),
				esc_attr__( 'Nächster Zeitraum (→)', 'msc-diary' )
			);
		}
	}

	$out[] = '<nav class="msc-kal__nav" aria-label="' . esc_attr__( 'Zeitraum blättern', 'msc-diary' ) . '">'
		. $nav_prev . $nav_today . $nav_next
		. '</nav>';

	$out[] = '</header>'; // msc-kal__head
	$out[] = '<div class="msc-kal__body">';

	$query_args = msc_diary_period_query_args(
		$mode,
		$period,
		array(
			'number'   => (int) $attrs['maxEntries'] > 0 ? min( 100, (int) $attrs['maxEntries'] ) : 100,
			'category' => sanitize_title( (string) $attrs['category'] ),
		)
	);

	if ( empty( $query_args ) ) {
		$out[] = msc_diary_no_entries( __( 'Ungültiger Zeitraum.', 'msc-diary' ) );
	} else {
		$query = new WP_Query( $query_args );

		if ( ! $query->have_posts() ) {
			$out = array_merge( $out, msc_diary_kalenderblatt_empty_body( $attrs, $mode, $period, $label ) );
		} else {
			$out = array_merge( $out, msc_diary_kalenderblatt_day_sections( $query, $attrs, $anchor_tag ) );
		}
	}

	$out[] = '</div>'; // msc-kal__body
	$out[] = '</div>'; // msc-kal__sheet
	$out[] = '</div>'; // msc-kal

	return array(
		'html'   => implode( '', $out ),
		'mode'   => $mode,
		'period' => $period,
		'label'  => $label,
		'prev'   => $neighbors['prev'],
		'next'   => $next,
		'today'  => $today,
		'modes'  => $modes,
	);
}

/**
 * Block rendern.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @return string
 */
function msc_diary_render_kalenderblatt( $attributes ): string {
	$attrs = wp_parse_args( is_array( $attributes ) ? $attributes : array(), msc_diary_kalenderblatt_defaults() );

	$view = msc_diary_kalenderblatt_view(
		$attrs,
		array( 'deep_link' => true )
	);

	return $view['html'];
}
