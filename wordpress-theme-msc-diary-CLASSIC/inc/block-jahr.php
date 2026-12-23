<?php
/**
 * Block: msc-diary/jahr – Jahres-Kalender („Kalender“-Ansicht).
 *
 * Das ganze Jahr auf einen Blick: zwölf Monatsblätter mit allen Tagen.
 * Tage mit Einträgen sind dunkel hervorgehoben und tragen (falls
 * vorhanden) das Beitragsbild des ersten Eintrags. Ein Klick auf einen
 * Monat öffnet das Kalenderblatt des Monats, ein Klick auf einen Tag mit
 * genau einem Beitrag öffnet diesen Beitrag, ein Tag mit mehreren
 * Beiträgen das Kalenderblatt der Woche mit dem Tag als Anker
 * (?kalender=…&kalendertag=…#msc-kal-tag).
 *
 * Oben steht die Jahreszahl: „Vor/Heute/Zurück“ sind echte Links über die
 * URL-Variable ?jahr=2026 (ohne JavaScript funktionsfähig); die
 * Jahreszahl selbst öffnet eine kleine Jahres-Auswahl (Jahre mit
 * Einträgen, JavaScript-only wie die Datums-Wahl im Zeitraum-
 * Steuerelement). Mit JavaScript tauscht assets/js/jahr.js das Jahr per
 * REST aus (Route /jahr).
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
function msc_diary_jahr_defaults(): array {
	return array(
		'category'    => '',
		'showThumbs'  => true,
		'allowFuture' => false,
		'accentColor' => '',
		'surfaceColor' => '',
		'textColor'   => '',
		'lineColor'   => '',
		'radius'      => 0,
		'buttonShape' => '',
		'buttonSize'  => '',
	);
}

/**
 * Jahre mit Einträgen (über alle Tagebuch-Beitragstypen, ungefiltert nach
 * Kategorie — die Auswahl ist ein Navigationseinsprung; leere Jahre
 * zeigen die Leer-Meldung). Aufsteigend sortiert.
 *
 * @return string[] 'YYYY'-Liste, ggf. leer.
 */
function msc_diary_years_with_posts(): array {
	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option keine Jahre. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		return array();
	}

	global $wpdb;

	$types      = msc_diary_query_post_types();
	$statuses   = msc_diary_query_post_statuses();
	$in_types   = "('" . implode( "','", array_map( 'esc_sql', $types ) ) . "')";
	$in_status  = "('" . implode( "','", array_map( 'esc_sql', $statuses ) ) . "')";

	$rows = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT DISTINCT YEAR(post_date) FROM {$wpdb->posts}
		 WHERE post_type IN {$in_types} AND post_status IN {$in_status}
		 ORDER BY post_date ASC"
	);

	$years = array();
	foreach ( (array) $rows as $row ) {
		$year = msc_diary_sanitize_year( $row );
		if ( '' !== $year && ! in_array( $year, $years, true ) ) {
			$years[] = $year;
		}
	}

	return $years;
}

/**
 * Enthält das Jahr mindestens einen Eintrag? (Mini-Abfrage, 1 Beitrag.)
 *
 * @param string $year     'YYYY'.
 * @param string $category Optionaler Kategorie-Slug.
 * @return bool
 */
function msc_diary_jahr_has_posts( string $year, string $category = '' ): bool {
	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option keine Einträge. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		return false;
	}

	$bounds = msc_diary_year_bounds( $year );
	if ( ! $bounds ) {
		return false;
	}

	$args = array(
		'post_type'           => msc_diary_query_post_types(),
		'post_status'         => msc_diary_query_post_statuses(),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'posts_per_page'      => 1,
		'fields'              => 'ids',
		'date_query'          => array(
			array(
				'column'    => 'post_date',
				'after'     => $bounds['start']->format( 'Y-m-d H:i:s' ),
				'before'    => $bounds['end']->format( 'Y-m-d H:i:s' ),
				'inclusive' => true,
			),
		),
	);
	if ( '' !== $category ) {
		$args['category_name'] = $category;
	}

	$query = new WP_Query( $args );
	return $query->have_posts();
}

/**
 * Einen Tag des Monatsrasters ausgeben.
 *
 * @param DateTimeImmutable    $date     Tag.
 * @param array<string,mixed>  $day      null oder array('count' => int, 'post' => WP_Post).
 * @param array<string,mixed>  $attrs    Bereinigte Attribute (showThumbs).
 * @param bool                 $preview  Editor-Vorschau: kein Link.
 * @return string
 */
function msc_diary_jahr_day( DateTimeImmutable $date, ?array $day, array $attrs, bool $preview ): string {
	$num = '<span class="msc-jahr__num">' . esc_html( $date->format( 'j' ) ) . '</span>';

	if ( ! $day ) {
		return '<span class="msc-jahr__day">' . $num . '</span>';
	}

	$count    = max( 1, (int) $day['count'] );
	$post     = $day['post'];
	$permalink = (string) get_permalink( $post );
	$title    = (string) get_the_title( $post );

	if ( $count > 1 ) {
		/* Mehrere Beiträge: Kalenderblatt der Woche, der Tag als Anker. */
		$href = '?ansicht=kalender'
			. '&kalender=' . rawurlencode( msc_diary_period_containing( 'week', $date ) )
			. '&kalendertag=' . rawurlencode( $date->format( 'Y-m-d' ) )
			. '#msc-kal-tag';
		$hint = sprintf(
			/* translators: %s: Anzahl Einträge an diesem Tag. */
			_n( '%s Eintrag – Woche öffnen', '%s Einträge – Woche öffnen', $count, 'msc-diary' ),
			number_format_i18n( $count )
		);
	} else {
		$href = $permalink;
		$hint = '' !== $title ? $title : __( '(ohne Titel)', 'msc-diary' );
	}

	/* Beitragsbild des ersten Eintrags (falls vorhanden und gewünscht). */
	$thumb = '';
	if ( ! empty( $attrs['showThumbs'] ) && has_post_thumbnail( $post ) ) {
		$thumb = '<span class="msc-jahr__thumb" aria-hidden="true">'
			. wp_get_attachment_image(
				(int) get_post_thumbnail_id( $post ),
				'thumbnail',
				false,
				array(
					'class'    => 'msc-jahr__img',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'alt'      => '',
				)
			)
			. '</span>';
	}

	$count_badge = $count > 1
		? '<span class="msc-jahr__count">' . esc_html( number_format_i18n( $count ) ) . '</span>'
		: '';

	if ( $preview ) {
		return '<span class="msc-jahr__daylink" aria-disabled="true">' . $thumb . $num . $count_badge . '</span>';
	}

	return '<a class="msc-jahr__daylink" href="' . esc_url( $href ) . '" title="' . esc_attr( $hint ) . '">'
		. $thumb . $num . $count_badge
		. '</a>';
}

/**
 * Jahres-Kalender erzeugen. Von Shortcode und REST-Endpunkt gemeinsam genutzt.
 *
 * @param array<string,mixed> $attrs   Bereinigte Attribute.
 * @param array<string,mixed> $context 'jahr' (REST) bzw. 'deep_link' (Frontend).
 * @return string
 */
function msc_diary_render_jahr( $attrs, array $context = array() ): string {
	$attrs = wp_parse_args( is_array( $attrs ) ? $attrs : array(), msc_diary_jahr_defaults() );

	$attrs['category'] = sanitize_title( (string) $attrs['category'] );

	/* Jahr auflösen: REST-Parameter → ?jahr=-Deep-Link → Vorgabe. */
	$year     = '';
	$explicit = false;
	if ( ! empty( $context['jahr'] ) ) {
		$year = msc_diary_sanitize_year( $context['jahr'] );
		if ( '' !== $year ) {
			$explicit = true;
		}
	}
	if ( '' === $year && ! empty( $context['deep_link'] ) ) {
		$req = isset( $_GET['jahr'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['jahr'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $req ) {
			$year = msc_diary_sanitize_year( $req );
			if ( '' !== $year ) {
				$explicit = true;
			}
		}
	}

	$current = msc_diary_current_year();

	/* Vorgabe: aktuelles Jahr; ist es leer, das jüngste Jahr mit Einträgen. */
	if ( '' === $year ) {
		$year = $current;
		if ( ! msc_diary_jahr_has_posts( $year, $attrs['category'] ) ) {
			foreach ( array_reverse( msc_diary_years_with_posts() ) as $candidate ) {
				if ( (int) $candidate <= (int) $current ) {
					$year = $candidate;
					break;
				}
			}
		}
	}

	/* Zukunftssperre: Ohne allowFuture kein Jahr ab morgen. */
	if ( empty( $attrs['allowFuture'] ) && (int) $year > (int) $current ) {
		$year = $current;
	}

	$bounds = msc_diary_year_bounds( $year );
	if ( ! $bounds ) {
		$year   = $current;
		$bounds = msc_diary_year_bounds( $year );
	}

	$now  = new DateTimeImmutable( 'now', wp_timezone() );
	$prev = sprintf( '%04d', (int) $year - 1 );
	$next = sprintf( '%04d', (int) $year + 1 );

	/* Nächstes Jahr unter der Zukunftssperre ausblenden (beginnt erst morgen). */
	$next_allowed = ! empty( $attrs['allowFuture'] ) || ( (int) $next <= (int) $current );

	$uid     = msc_diary_block_uid( 'msc-jahr' );
	$preview = msc_diary_is_editor_preview();

	/*
	 * Link wie im Kalenderblatt von Hand bauen (kein add_query_arg()):
	 * Im REST-Austausch zeigt REQUEST_URI auf den Endpunkt, nicht auf die
	 * Seite — die relativen ?…-Links lösen ohnehin gegen die aktuelle
	 * Seite auf. Der Ansicht-Deep-Link (?ansicht=…) bleibt erhalten.
	 */
	$href = static function ( string $target ) use ( $uid ): string {
		$params = array();

		if ( isset( $_GET['ansicht'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$kept = sanitize_text_field( (string) wp_unslash( $_GET['ansicht'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $kept ) {
				$params['ansicht'] = rawurlencode( $kept );
			}
		}

		$params['jahr'] = rawurlencode( $target );

		$query = '';
		foreach ( $params as $key => $value ) {
			$query .= ( '' === $query ? '?' : '&' ) . rawurlencode( (string) $key ) . '=' . $value;
		}

		return esc_url( $query . '#' . $uid );
	};

	/* Einträge des Jahres je Tag sammeln (erster Beitrag liefert das Bild). */
	$query_args = array(
		'post_type'           => msc_diary_query_post_types(),
		'post_status'         => msc_diary_query_post_statuses(),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'posts_per_page'      => 1000,
		'orderby'             => array( 'date' => 'ASC' ),
		'date_query'          => array(
			array(
				'column'    => 'post_date',
				'after'     => $bounds['start']->format( 'Y-m-d H:i:s' ),
				'before'    => $bounds['end']->format( 'Y-m-d H:i:s' ),
				'inclusive' => true,
			),
		),
	);
	if ( '' !== $attrs['category'] ) {
		$query_args['category_name'] = $attrs['category'];
	}

	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option nichts. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		$query_args['post__in'] = array( 0 );
	}

	$days = array();
	$query = new WP_Query( $query_args );
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			$key = get_the_date( 'Y-m-d' );
			if ( ! isset( $days[ $key ] ) ) {
				$days[ $key ] = array(
					'count' => 0,
					'post'  => get_post(),
				);
			}
			++$days[ $key ]['count'];
		}
		wp_reset_postdata();
	}

	$root = array(
		sprintf(
			'<div id="%s" data-block="jahr" data-attrs="%s" data-year="%s" %s>',
			esc_attr( $uid ),
			msc_diary_attrs_json( $attrs ),
			esc_attr( $year ),
			msc_diary_root_attributes( 'msc-jahr', $attrs )
		),
	);

	/* Kopf: Jahreszahl (öffnet die Auswahl) + Vor/Heute/Zurück. */
	$root[] = '<header class="msc-jahr__head">';
	$root[] = '<div class="msc-jahr__labelwrap">';

	/* Schritt-Knöpfe direkt neben der Jahreszahl (gleiche Ziele wie die
	 * Vor-/Zurück-Knöpfe in der Kopfzeile, nur kompakter). */
	$step_prev = '<span class="msc-jahr__stepbtn" aria-disabled="true">‹</span>';
	$step_next = '<span class="msc-jahr__stepbtn" aria-disabled="true">›</span>';
	if ( ! $preview ) {
		$step_prev = sprintf(
			'<a class="msc-jahr__stepbtn" href="%1$s" data-nav="prev" aria-label="%2$s" title="%2$s">‹</a>',
			$href( $prev ),
			esc_attr__( 'Vorheriges Jahr', 'msc-diary' )
		);
		if ( $next_allowed ) {
			$step_next = sprintf(
				'<a class="msc-jahr__stepbtn" href="%1$s" data-nav="next" aria-label="%2$s" title="%2$s">›</a>',
				$href( $next ),
				esc_attr__( 'Nächstes Jahr', 'msc-diary' )
			);
		}
	}

	$picker_id = $uid . '-jahrewahl';
	if ( $preview ) {
		$root[] = '<h2 class="msc-jahr__label">' . $step_prev
			. '<span class="msc-jahr__yearbtn" aria-disabled="true">'
			. '<span class="msc-jahr__year">' . esc_html( $year ) . '</span></span>' . $step_next . '</h2>';
	} else {
		$root[] = '<h2 class="msc-jahr__label">' . $step_prev . sprintf(
			'<button type="button" class="msc-jahr__yearbtn" data-yearbtn'
			. ' aria-expanded="false" aria-controls="%1$s" title="%2$s">'
			. '<span class="msc-jahr__year">%3$s</span>'
			. '<svg viewBox="0 0 10 6" width="10" height="6" aria-hidden="true" focusable="false">'
			. '<path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. '<span class="screen-reader-text">%4$s</span></button>',
			esc_attr( $picker_id ),
			esc_attr__( 'Jahr wählen', 'msc-diary' ),
			esc_html( $year ),
			esc_html__( 'Jahr wählen', 'msc-diary' )
		) . $step_next . '</h2>';
	}

	/* Jahres-Auswahl (JS-only): Jahre mit Einträgen plus aktuelles Jahr. */
	if ( ! $preview ) {
		$years = msc_diary_years_with_posts();
		foreach ( array( $current, $year ) as $extra ) {
			if ( '' !== $extra && ! in_array( $extra, $years, true ) ) {
				$years[] = $extra;
			}
		}
		sort( $years );

		$root[] = sprintf(
			'<div id="%1$s" class="msc-jahr__picker" hidden aria-label="%2$s">',
			esc_attr( $picker_id ),
			esc_attr__( 'Jahr wählen', 'msc-diary' )
		);
		$root[] = '<p class="msc-jahr__pickertitle">' . esc_html__( 'Jahr wählen', 'msc-diary' ) . '</p>';
		$root[] = '<div class="msc-jahr__pickergrid">';
		foreach ( $years as $candidate ) {
			$active = $candidate === $year;
			$root[] = sprintf(
				'<a class="msc-jahr__pickeryearbtn%1$s" href="%2$s" data-year="%3$s" aria-pressed="%4$s">%5$s</a>',
				$active ? ' is-active' : '',
				$href( $candidate ),
				esc_attr( $candidate ),
				$active ? 'true' : 'false',
				esc_html( $candidate )
			);
		}
		$root[] = '</div>';
		$root[] = '</div>';
	}

	$root[] = '</div>'; // msc-jahr__labelwrap

	$nav_prev  = '<span class="msc-jahr__navbtn msc-jahr__navbtn--prev" aria-disabled="true">‹</span>';
	$nav_today = sprintf(
		'<span class="msc-jahr__navbtn msc-jahr__navbtn--today%1$s" aria-disabled="true">%2$s</span>',
		$year === $current ? ' is-hidden' : '',
		esc_html__( 'Heute', 'msc-diary' )
	);
	$nav_next = '<span class="msc-jahr__navbtn msc-jahr__navbtn--next" aria-disabled="true">›</span>';

	if ( ! $preview ) {
		$nav_prev = sprintf(
			'<a class="msc-jahr__navbtn msc-jahr__navbtn--prev" href="%1$s" data-nav="prev" aria-label="%2$s" title="%3$s">‹</a>',
			$href( $prev ),
			esc_attr__( 'Vorheriges Jahr', 'msc-diary' ),
			esc_attr__( 'Vorheriges Jahr (←)', 'msc-diary' )
		);
		$nav_today = sprintf(
			'<a class="msc-jahr__navbtn msc-jahr__navbtn--today%1$s" href="%2$s" data-nav="today" title="%3$s">%4$s</a>',
			$year === $current ? ' is-hidden' : '',
			$href( $current ),
			esc_attr__( 'Heute (T)', 'msc-diary' ),
			esc_html__( 'Heute', 'msc-diary' )
		);
		if ( $next_allowed ) {
			$nav_next = sprintf(
				'<a class="msc-jahr__navbtn msc-jahr__navbtn--next" href="%1$s" data-nav="next" aria-label="%2$s" title="%3$s">›</a>',
				$href( $next ),
				esc_attr__( 'Nächstes Jahr', 'msc-diary' ),
				esc_attr__( 'Nächstes Jahr (→)', 'msc-diary' )
			);
		}
	}

	$root[] = '<nav class="msc-jahr__nav" aria-label="' . esc_attr__( 'Jahr blättern', 'msc-diary' ) . '">'
		. $nav_prev . $nav_today . $nav_next
		. '</nav>';

	$root[] = '</header>'; // msc-jahr__head

	if ( ! $days ) {
		$root[] = msc_diary_no_entries(
			sprintf(
				/* translators: %s: Jahr. */
				__( 'Keine Einträge im Jahr %s.', 'msc-diary' ),
				$year
			)
		);
	}

	/* Wochentag-Beschriftung (Reihenfolge gemäß WordPress-Einstellung). */
	$order  = msc_diary_weekday_order();
	$monday = new DateTimeImmutable( 'monday this week', wp_timezone() );
	$labels = array();
	foreach ( array( 0, 1, 2, 3, 4, 5, 6 ) as $dow ) {
		$ref           = $monday->modify( '+' . ( ( $dow - 1 + 7 ) % 7 ) . ' days' );
		$labels[ $dow ] = date_i18n( 'D', $ref->getTimestamp() + (int) ( $ref->getOffset() ) );
	}

	/* Zwölf Monatsblätter. */
	$root[] = '<div class="msc-jahr__grid">';

	for ( $month = 1; $month <= 12; $month++ ) {
		$first = new DateTimeImmutable( sprintf( '%04d-%02d-01', (int) $year, $month ), wp_timezone() );
		$last  = $first->modify( 'last day of this month' );
		$start = ( ( (int) $first->format( 'w' ) - $order[0] ) + 7 ) % 7;

		$root[] = '<section class="msc-jahr__month">';

		$month_link = '?ansicht=kalender&kalender=' . rawurlencode( $first->format( 'Y-m' ) );
		if ( $preview ) {
			$root[] = '<h3 class="msc-jahr__monthhead"><span class="msc-jahr__monthlink" aria-disabled="true">'
				. esc_html( date_i18n( 'F', $first->getTimestamp() + (int) ( $first->getOffset() ) ) )
				. '</span></h3>';
		} else {
			$root[] = '<h3 class="msc-jahr__monthhead"><a class="msc-jahr__monthlink" href="' . esc_url( $month_link ) . '">'
				. esc_html( date_i18n( 'F', $first->getTimestamp() + (int) ( $first->getOffset() ) ) )
				. '</a></h3>';
		}

		$root[] = '<div class="msc-jahr__days" style="--msc-jahr-start:' . (int) $start . '">';

		foreach ( $order as $dow ) {
			$root[] = '<span class="msc-jahr__wd" aria-hidden="true">' . esc_html( $labels[ $dow ] ) . '</span>';
		}

		for ( $blank = 0; $blank < $start; $blank++ ) {
			$root[] = '<span class="msc-jahr__day" aria-hidden="true"></span>';
		}

		for ( $day = $first; $day <= $last; $day = $day->modify( '+1 day' ) ) {
			$root[] = msc_diary_jahr_day( $day, $days[ $day->format( 'Y-m-d' ) ] ?? null, $attrs, $preview );
		}

		$root[] = '</div>';
		$root[] = '</section>';
	}

	$root[] = '</div>'; // msc-jahr__grid
	$root[] = '</div>'; // msc-jahr

	return implode( '', $root );
}
