<?php
/**
 * Gemeinsames Zeitraum-Steuerelement der Raster-Ansichten (Galerie,
 * Zweispaltig, Liste): Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück
 * und Auswahl, wie viele Einträge pro Zeitraum geladen werden
 * (25/50/100/alle). Die Kalenderblatt-Logik in inc/periods.php bleibt
 * unangetastet – dieses Steuerelement teilt sich deren Zeitraum-Mathematik.
 *
 * Markup: msc-pnav__* (Stil in assets/css/base.css, Abschnitt „Zeitraum-
 * Steuerelement“). Alle Schaltflächen sind echte Links über die
 * URL-Variablen ?galerie= (Periode) und ?anzahl= (Eintragszahl) und
 * funktionieren ohne JavaScript; mit JavaScript fängt
 * assets/js/ansichten.js die Klicks ab und tauscht den Block per REST aus.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Zeitraum in Tage übersetzen (0 = unbegrenzt) — für den timeframe-Filter
 * der Ansichten ohne Zeitraum-Steuerelement.
 *
 * @param mixed $timeframe Schlüssel.
 * @return int
 */
function msc_diary_timeframe_days( $timeframe ): int {
	$map = array(
		'7d'   => 7,
		'30d'  => 30,
		'90d'  => 90,
		'365d' => 365,
	);

	$tf = is_string( $timeframe ) ? $timeframe : 'all';

	return isset( $map[ $tf ] ) ? $map[ $tf ] : 0;
}

/**
 * Auswahl der zu ladenden Eintragszahl (Frontend-Steuerelement).
 *
 * @return int[] Erlaubte Werte (0 = alle).
 */
function msc_diary_period_nav_load_steps(): array {
	return array( 25, 50, 100, 0 );
}

/**
 * Zustand des Zeitraum-Steuerelements auflösen (Modus, Periode, Eintragszahl,
 * Nachbarn). Von Shortcode (Deep-Link ?galerie=/&anzahl=) und REST-Endpunkt
 * gemeinsam genutzt; null, wenn periodNav abgeschaltet ist.
 *
 * Ohne allowFuture-Attribut greift wie im Kalenderblatt eine Zukunftssperre:
 * Deep-Links in zukünftige Zeiträume zeigen den aktuellen Zeitraum, „Vor“
 * erscheint nur für bereits begonnene Zeiträume.
 *
 * @param array<string,mixed> $attrs   Bereinigte Attribute (liest periodNav).
 * @param array<string,mixed> $context 'mode', 'period', 'anzahl' (REST) bzw. 'deep_link' (Frontend).
 * @return array<string,mixed>|null
 */
function msc_diary_period_nav_state( array $attrs, array $context = array() ): ?array {
	if ( empty( $attrs['periodNav'] ) ) {
		return null;
	}

	$mode = msc_diary_normalize_mode( $context['mode'] ?? 'month' );

	$period = '';
	if ( ! empty( $context['period'] ) ) {
		$period = msc_diary_sanitize_period( $mode, (string) $context['period'] );
	}

	if ( '' === $period && ! empty( $context['deep_link'] ) ) {
		$req = isset( $_GET['galerie'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['galerie'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $req ) {
			$req_mode = msc_diary_mode_from_period( $req );
			if ( '' !== $req_mode ) {
				$p = msc_diary_sanitize_period( $req_mode, $req );
				if ( '' !== $p ) {
					$mode   = $req_mode;
					$period = $p;
				}
			}
		}
	}

	if ( '' === $period ) {
		$period = msc_diary_current_period( $mode );
	}

	$now    = new DateTimeImmutable( 'now', wp_timezone() );
	$bounds = msc_diary_period_bounds( $mode, $period );

	/* Zukunftssperre: Eine Periode, die erst in der Zukunft beginnt, zeigen wir nicht. */
	if ( $bounds && $bounds['start'] > $now ) {
		$period = msc_diary_current_period( $mode );
		$bounds = msc_diary_period_bounds( $mode, $period );
	}

	$steps   = msc_diary_period_nav_load_steps();
	$default = isset( $attrs['anzahl'] ) ? (int) $attrs['anzahl'] : 100;
	if ( ! in_array( $default, $steps, true ) ) {
		$default = 100;
	}

	if ( isset( $context['anzahl'] ) ) {
		$anzahl = (int) $context['anzahl'];
	} elseif ( isset( $_GET['anzahl'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$anzahl = absint( wp_unslash( $_GET['anzahl'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} else {
		$anzahl = $default;
	}
	if ( ! in_array( $anzahl, $steps, true ) ) {
		$anzahl = $default;
	}

	$neighbors = msc_diary_period_neighbors( $mode, $period );

	/* Nächsten Zeitraum unter der Zukunftssperre ausblenden (Start in der Zukunft). */
	$next        = $neighbors['next'];
	$next_bounds = msc_diary_period_bounds( $mode, $next );
	if ( $next_bounds && $next_bounds['start'] > $now ) {
		$next = '';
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

	return array(
		'mode'   => $mode,
		'period' => $period,
		'label'  => msc_diary_period_label( $mode, $period ),
		'anzahl' => $anzahl,
		'prev'   => $neighbors['prev'],
		'next'   => $next,
		'today'  => msc_diary_current_period( $mode ),
		'modes'  => $modes,
	);
}

/**
 * WP_Query für den Zeitraum des Steuerlements: Eintragszahl aus der
 * Lade-Auswahl (posts_per_page, -1 = alle), Sortierung, Offset für
 * „Mehr laden“ innerhalb der Periode. post_type/post_status setzt
 * msc_diary_period_query_args() über die gemeinsamen Helfer.
 *
 * @param array<string,mixed> $state  Zustand aus msc_diary_period_nav_state().
 * @param int                 $offset Start-Offset („Mehr laden“).
 * @param array<string,mixed> $opts   category, order ('newest'|'oldest'), load_more (bool).
 * @return WP_Query|null null bei ungültiger Periode.
 */
function msc_diary_period_nav_query( array $state, int $offset, array $opts = array() ): ?WP_Query {
	$query_args = msc_diary_period_query_args(
		(string) $state['mode'],
		(string) $state['period'],
		array( 'category' => sanitize_title( (string) ( $opts['category'] ?? '' ) ) )
	);

	if ( empty( $query_args ) ) {
		return null;
	}

	$anzahl = (int) $state['anzahl'];

	$query_args['posts_per_page'] = $anzahl > 0 ? $anzahl : -1;
	$query_args['orderby']        = array( 'date' => ( 'oldest' === ( $opts['order'] ?? '' ) ) ? 'ASC' : 'DESC' );
	/* „Mehr laden“ braucht die Gesamtzahl innerhalb der Periode. */
	$query_args['no_found_rows'] = empty( $opts['load_more'] ) || 0 === $anzahl;

	if ( $offset > 0 ) {
		$query_args['offset'] = $offset;
	}

	return new WP_Query( $query_args );
}

/**
 * Kopf des Zeitraum-Steuerelements: Umschalter, Auswahl der zu ladenden
 * Eintragszahl, lesbares Label und Vor/Heute/Zurück. Alle Schaltflächen
 * sind echte Links (?galerie=…, ?anzahl=…) und funktionieren ohne
 * JavaScript; mit JavaScript fängt assets/js/ansichten.js die Klicks ab
 * und tauscht den Block per REST aus.
 *
 * @param array<string,mixed> $state   Zustand aus msc_diary_period_nav_state().
 * @param string              $uid     Block-ID für den Sprung-Anker.
 * @param bool                $preview Editor-Vorschau: Schaltflächen ohne Ziel.
 * @return string
 */
function msc_diary_period_nav_head( array $state, string $uid, bool $preview ): string {
	$anzahl = (int) $state['anzahl'];

	/*
	 * Link wie im Kalenderblatt von Hand bauen (kein add_query_arg()):
	 * Im REST-Austausch zeigt REQUEST_URI auf den Endpunkt, nicht auf die
	 * Seite — die relativen ?…-Links lösen ohnehin gegen die aktuelle
	 * Seite auf. Ansicht- und Kalender-Deep-Links anderer Ansichten
	 * bleiben erhalten (Startseiten-Umschalter ?ansicht=…).
	 */
	$href = static function ( string $period, int $value ) use ( $uid ): string {
		$params = array();

		foreach ( array( 'ansicht', 'kalender' ) as $keep ) {
			if ( isset( $_GET[ $keep ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$kept = sanitize_text_field( (string) wp_unslash( $_GET[ $keep ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( '' !== $kept ) {
					$params[ $keep ] = rawurlencode( $kept );
				}
			}
		}

		$params['galerie'] = rawurlencode( $period );
		$params['anzahl']  = (string) max( 0, $value );

		$query = '';
		foreach ( $params as $key => $value ) {
			$query .= ( '' === $query ? '?' : '&' ) . rawurlencode( (string) $key ) . '=' . $value;
		}

		return esc_url( $query . '#' . $uid );
	};

	$out = array( '<header class="msc-pnav__head">' );

	/* Umschalter Woche/Monat/Quartal. */
	$names = array(
		'week'    => __( 'Woche', 'msc-diary' ),
		'month'   => __( 'Monat', 'msc-diary' ),
		'quarter' => __( 'Quartal', 'msc-diary' ),
	);

	$out[] = '<div class="msc-pnav__switch" role="group" aria-label="' . esc_attr__( 'Zeitraum wählen', 'msc-diary' ) . '">';
	foreach ( $state['modes'] as $m ) {
		if ( $preview ) {
			$out[] = sprintf(
				'<span class="msc-pnav__switchbtn%1$s" aria-disabled="true" aria-pressed="%2$s">%3$s</span>',
				$m['active'] ? ' is-active' : '',
				$m['active'] ? 'true' : 'false',
				esc_html( $names[ $m['mode'] ] )
			);
		} else {
			$out[] = sprintf(
				'<a class="msc-pnav__switchbtn%1$s" href="%2$s" data-switch="%3$s" data-period="%4$s" aria-pressed="%5$s">%6$s</a>',
				$m['active'] ? ' is-active' : '',
				$href( $m['period'], $anzahl ),
				esc_attr( $m['mode'] ),
				esc_attr( $m['period'] ),
				$m['active'] ? 'true' : 'false',
				esc_html( $names[ $m['mode'] ] )
			);
		}
	}
	$out[] = '</div>';

	/* Auswahl der zu ladenden Eintragszahl. */
	$labels = array(
		25  => '25',
		50  => '50',
		100 => '100',
		0   => __( 'Alle', 'msc-diary' ),
	);

	$out[] = '<div class="msc-pnav__load" role="group" aria-label="' . esc_attr__( 'Einträge pro Ladevorgang', 'msc-diary' ) . '">';
	foreach ( msc_diary_period_nav_load_steps() as $value ) {
		$active = $value === $anzahl;
		$label  = (string) $labels[ $value ];

		if ( $preview ) {
			$out[] = sprintf(
				'<span class="msc-pnav__loadbtn%1$s" aria-disabled="true" aria-pressed="%2$s">%3$s</span>',
				$active ? ' is-active' : '',
				$active ? 'true' : 'false',
				esc_html( $label )
			);
		} else {
			$out[] = sprintf(
				'<a class="msc-pnav__loadbtn%1$s" href="%2$s" data-load="%3$s" aria-pressed="%4$s">%5$s</a>',
				$active ? ' is-active' : '',
				$href( $state['period'], $value ),
				(string) $value,
				$active ? 'true' : 'false',
				esc_html( $label )
			);
		}
	}
	$out[] = '</div>';

	/*
	 * Bezeichnung + Datums-Wahl: Neben dem Label liegt die Kalender-
	 * Schaltfläche (JS-only), die ein Popover mit einem Monats-Kalenderblatt
	 * öffnet — Jahr mittig, Monat mit ‹/› wechselbar, darunter ein
	 * Eingabefeld, das gängige Datumsangaben versteht (z. B. 9.12.2026,
	 * 2026-12-09, „Dezember 2026“, 2026-W50) und als YYYY-MM-DD anzeigt.
	 * Enter springt zum Datum im gerade aktiven Zeitraum-Modus. Ohne
	 * JavaScript bleiben Schaltfläche und Popover versteckt; Vor/Heute/
	 * Zurück arbeiten weiterhin als echte Links.
	 */
	$bounds    = msc_diary_period_bounds( (string) $state['mode'], (string) $state['period'] );
	$start     = $bounds ? $bounds['start']->format( 'Y-m-d' ) : '';
	$picker_id = $uid . '-picker';

	$out[] = '<div class="msc-pnav__labelwrap">';
	$out[] = '<h2 class="msc-pnav__label">' . esc_html( $state['label'] ) . '</h2>';

	if ( ! $preview ) {
		$out[] = sprintf(
			'<button type="button" class="msc-pnav__datebtn" data-datebtn aria-expanded="false" aria-controls="%1$s" title="%2$s">'
			. '<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">'
			. '<rect x="2.5" y="4" width="15" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/>'
			. '<path d="M2.5 8h15" stroke="currentColor" stroke-width="1.4"/>'
			. '<path d="M6.5 2.5v3M13.5 2.5v3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
			. '</svg><span class="screen-reader-text">%3$s</span></button>',
			esc_attr( $picker_id ),
			esc_attr__( 'Datum wählen', 'msc-diary' ),
			esc_html__( 'Datum wählen', 'msc-diary' )
		);
		$out[] = sprintf(
			'<div id="%1$s" class="msc-pnav__picker" hidden data-start="%2$s">'
			. '<div class="msc-pnav__pickerhead"><span class="msc-pnav__pickeryear"></span>'
			. '<div class="msc-pnav__pickermonth">'
			. '<button type="button" class="msc-pnav__pickerbtn" data-pickerprev aria-label="%3$s">‹</button>'
			. '<span class="msc-pnav__pickername"></span>'
			. '<button type="button" class="msc-pnav__pickerbtn" data-pickernext aria-label="%4$s">›</button>'
			. '</div></div>'
			. '<div class="msc-pnav__pickergrid"></div>'
			. '<label class="msc-pnav__pickerfield"><span class="screen-reader-text">%5$s</span>'
			. '<input type="text" class="msc-pnav__pickerinput" data-pickerinput value="%2$s"'
			. ' placeholder="2026-12-09" autocomplete="off" spellcheck="false" inputmode="numeric"></label>'
			. '</div>',
			esc_attr( $picker_id ),
			esc_attr( $start ),
			esc_attr__( 'Monat zurück', 'msc-diary' ),
			esc_attr__( 'Monat vor', 'msc-diary' ),
			esc_attr__( 'Datum, z. B. 9.12.2026 oder 2026-12-09, dann Eingabetaste', 'msc-diary' )
		);
	}

	$out[] = '</div>';
	/* Vor/Heute/Zurück — feste Positionen wie im Kalenderblatt. */
	$nav_prev  = '<span class="msc-pnav__navbtn msc-pnav__navbtn--prev" aria-disabled="true">‹</span>';
	$nav_today = sprintf(
		'<span class="msc-pnav__navbtn msc-pnav__navbtn--today%1$s" aria-disabled="true">%2$s</span>',
		$state['today'] === $state['period'] ? ' is-hidden' : '',
		esc_html__( 'Heute', 'msc-diary' )
	);
	$nav_next = '<span class="msc-pnav__navbtn msc-pnav__navbtn--next" aria-disabled="true">›</span>';

	if ( ! $preview ) {
		$nav_prev = sprintf(
			'<a class="msc-pnav__navbtn msc-pnav__navbtn--prev" href="%1$s" data-nav="prev" data-period="%2$s" aria-label="%3$s" title="%4$s">‹</a>',
			$href( $state['prev'], $anzahl ),
			esc_attr( $state['prev'] ),
			esc_attr__( 'Vorheriger Zeitraum', 'msc-diary' ),
			esc_attr__( 'Vorheriger Zeitraum (←)', 'msc-diary' )
		);
		$nav_today = sprintf(
			'<a class="msc-pnav__navbtn msc-pnav__navbtn--today%1$s" href="%2$s" data-nav="today" data-period="%3$s" title="%4$s">%5$s</a>',
			$state['today'] === $state['period'] ? ' is-hidden' : '',
			$href( $state['today'], $anzahl ),
			esc_attr( $state['today'] ),
			esc_attr__( 'Heute (T)', 'msc-diary' ),
			esc_html__( 'Heute', 'msc-diary' )
		);
		if ( '' !== $state['next'] ) {
			$nav_next = sprintf(
				'<a class="msc-pnav__navbtn msc-pnav__navbtn--next" href="%1$s" data-nav="next" data-period="%2$s" aria-label="%3$s" title="%4$s">›</a>',
				$href( $state['next'], $anzahl ),
				esc_attr( $state['next'] ),
				esc_attr__( 'Nächster Zeitraum', 'msc-diary' ),
				esc_attr__( 'Nächster Zeitraum (→)', 'msc-diary' )
			);
		}
	}

	$out[] = '<nav class="msc-pnav__nav" aria-label="' . esc_attr__( 'Zeitraum blättern', 'msc-diary' ) . '">'
		. $nav_prev . $nav_today . $nav_next
		. '</nav>';

	$out[] = '</header>';

	return implode( '', $out );
}
