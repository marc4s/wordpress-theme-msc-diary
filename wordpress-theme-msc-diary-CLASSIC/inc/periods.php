<?php
/**
 * Zeitspannen-Mathematik für das Kalenderblatt: Woche, Monat, Quartal.
 * Rechnet konsequent in der WordPress-Zeitzone (wp_timezone()).
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gültige Kalender-Modi.
 *
 * @return string[]
 */
function msc_diary_modes(): array {
	return array( 'week', 'month', 'quarter' );
}

/**
 * Modus normalisieren.
 *
 * @param mixed $mode Gewünschter Modus.
 * @return string week|month|quarter
 */
function msc_diary_normalize_mode( $mode ): string {
	return in_array( $mode, msc_diary_modes(), true ) ? $mode : 'month';
}

/**
 * Perioden-Kennung bereinigen (z. B. "2026-12", "2026-W50", "2026-Q4").
 *
 * @param string $mode   Modus.
 * @param mixed  $period Rohwert (z. B. aus $_GET oder REST).
 * @return string Leer, wenn ungültig.
 */
function msc_diary_sanitize_period( string $mode, $period ): string {
	$period = is_string( $period ) ? trim( $period ) : '';
	if ( '' === $period || strlen( $period ) > 10 ) {
		return '';
	}

	switch ( $mode ) {
		case 'month':
			if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $period, $m ) ) {
				return '';
			}
			$y = (int) $m[1];
			$n = (int) $m[2];
			if ( $y < 1970 || $y > 9999 || $n < 1 || $n > 12 ) {
				return '';
			}
			return $period;

		case 'quarter':
			if ( ! preg_match( '/^(\d{4})-Q([1-4])$/', $period, $m ) ) {
				return '';
			}
			$y = (int) $m[1];
			if ( $y < 1970 || $y > 9999 ) {
				return '';
			}
			return $period;

		case 'week':
			if ( ! preg_match( '/^(\d{4})-W(\d{1,2})$/', $period, $m ) ) {
				return '';
			}
			$y = (int) $m[1];
			$w = (int) $m[2];
			if ( $y < 1970 || $y > 9999 || $w < 1 || $w > 53 ) {
				return '';
			}
			try {
				$dt = new DateTimeImmutable( sprintf( '%04dW%02d', $y, $w ), wp_timezone() );
			} catch ( Exception $e ) {
				return '';
			}
			// Überschlägt PHP in ein anderes ISO-Jahr/-Woche, war die Eingabe ungültig.
			if ( (int) $dt->format( 'o' ) !== $y || (int) $dt->format( 'W' ) !== $w ) {
				return '';
			}
			return sprintf( '%04d-W%02d', $y, $w );
	}

	return '';
}

/**
 * Aktuelle Perioden-Kennung eines Modus.
 *
 * @param string $mode Modus.
 * @return string
 */
function msc_diary_current_period( string $mode ): string {
	$now = new DateTimeImmutable( 'now', wp_timezone() );
	switch ( $mode ) {
		case 'week':
			return $now->format( 'o' ) . '-W' . $now->format( 'W' );
		case 'quarter':
			return $now->format( 'Y' ) . '-Q' . (string) ( (int) ceil( (int) $now->format( 'n' ) / 3 ) );
		default:
			return $now->format( 'Y-m' );
	}
}

/**
 * Start und Ende einer Periode (lokale Zeitzone, inklusive).
 *
 * @param string $mode   Modus.
 * @param string $period Perioden-Kennung.
 * @return array{start: DateTimeImmutable, end: DateTimeImmutable}|null
 */
function msc_diary_period_bounds( string $mode, string $period ): ?array {
	$tz = wp_timezone();

	try {
		switch ( $mode ) {
			case 'month':
				if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $period, $m ) ) {
					return null;
				}
				$start = new DateTimeImmutable( $m[1] . '-' . $m[2] . '-01 00:00:00', $tz );
				$end   = $start->modify( 'last day of this month 23:59:59' );
				return array( 'start' => $start, 'end' => $end );

			case 'quarter':
				if ( ! preg_match( '/^(\d{4})-Q([1-4])$/', $period, $m ) ) {
					return null;
				}
				$first_month = ( (int) $m[2] - 1 ) * 3 + 1;
				$start       = new DateTimeImmutable( sprintf( '%04d-%02d-01 00:00:00', (int) $m[1], $first_month ), $tz );
				$end         = $start->modify( '+2 months' )->modify( 'last day of this month 23:59:59' );
				return array( 'start' => $start, 'end' => $end );

			case 'week':
				if ( ! preg_match( '/^(\d{4})-W(\d{1,2})$/', $period, $m ) ) {
					return null;
				}
				$start = new DateTimeImmutable( sprintf( '%04dW%02d', (int) $m[1], (int) $m[2] ), $tz );
				if ( (int) $start->format( 'o' ) !== (int) $m[1] || (int) $start->format( 'W' ) !== (int) $m[2] ) {
					return null;
				}
				$end = $start->modify( '+6 days 23:59:59' );
				return array( 'start' => $start, 'end' => $end );
		}
	} catch ( Exception $e ) {
		return null;
	}

	return null;
}

/**
 * Vorherige/nächste Perioden-Kennung.
 *
 * @param string $mode   Modus.
 * @param string $period Perioden-Kennung.
 * @return array{prev: string, next: string}
 */
function msc_diary_period_neighbors( string $mode, string $period ): array {
	$bounds = msc_diary_period_bounds( $mode, $period );
	if ( ! $bounds ) {
		$period = msc_diary_current_period( $mode );
		$bounds = msc_diary_period_bounds( $mode, $period );
	}

	switch ( $mode ) {
		case 'week':
			$prev = $bounds['start']->modify( '-7 days' );
			$next = $bounds['start']->modify( '+7 days' );
			return array(
				'prev' => $prev->format( 'o' ) . '-W' . $prev->format( 'W' ),
				'next' => $next->format( 'o' ) . '-W' . $next->format( 'W' ),
			);
		case 'quarter':
			$prev = $bounds['start']->modify( '-3 months' );
			$next = $bounds['start']->modify( '+3 months' );
			return array(
				'prev' => $prev->format( 'Y' ) . '-Q' . (string) ( (int) ceil( (int) $prev->format( 'n' ) / 3 ) ),
				'next' => $next->format( 'Y' ) . '-Q' . (string) ( (int) ceil( (int) $next->format( 'n' ) / 3 ) ),
			);
		default:
			return array(
				'prev' => $bounds['start']->modify( '-1 month' )->format( 'Y-m' ),
				'next' => $bounds['start']->modify( '+1 month' )->format( 'Y-m' ),
			);
	}
}

/**
 * Lesbares Label einer Periode, z. B. „Dezember 2026“ oder „KW 50 · 7.–13. Dez. 2026“.
 *
 * @param string $mode   Modus.
 * @param string $period Perioden-Kennung.
 * @return string
 */
function msc_diary_period_label( string $mode, string $period ): string {
	$bounds = msc_diary_period_bounds( $mode, $period );
	if ( ! $bounds ) {
		return '';
	}

	switch ( $mode ) {
		case 'month':
			return date_i18n( __( 'F Y', 'msc-diary' ), $bounds['start']->getTimestamp() + (int) ( $bounds['start']->getOffset() ) );
		case 'quarter':
			$months = array(
				1  => __( 'Jan–Mär', 'msc-diary' ),
				4  => __( 'Apr–Jun', 'msc-diary' ),
				7  => __( 'Jul–Sep', 'msc-diary' ),
				10 => __( 'Okt–Dez', 'msc-diary' ),
			);
			$q      = (int) ceil( (int) $bounds['start']->format( 'n' ) / 3 );
			return sprintf(
				/* translators: 1: Quartal, 2: Jahr, 3: Monatsbereich. */
				__( 'Q%1$s %2$s · %3$s', 'msc-diary' ),
				(string) $q,
				$bounds['start']->format( 'Y' ),
				$months[ ( $q - 1 ) * 3 + 1 ]
			);
		case 'week':
			$s = $bounds['start']->getTimestamp() + (int) ( $bounds['start']->getOffset() );
			$e = $bounds['end']->getTimestamp() + (int) ( $bounds['end']->getOffset() );
			return sprintf(
				/* translators: 1: Kalenderwoche, 2: Startdatum, 3: Enddatum. */
				__( 'KW %1$s · %2$s – %3$s', 'msc-diary' ),
				$bounds['start']->format( 'W' ),
				date_i18n( 'j. F', $s ),
				date_i18n( 'j. F Y', $e )
			);
	}

	return $period;
}

/**
 * Wochentag-Reihenfolge gemäß WordPress-Einstellung (0 = Sonntag … 6 = Samstag).
 *
 * @return int[]
 */
function msc_diary_weekday_order(): array {
	$start = (int) get_option( 'start_of_week', 1 );
	return array( $start, ( $start + 1 ) % 7, ( $start + 2 ) % 7, ( $start + 3 ) % 7, ( $start + 4 ) % 7, ( $start + 5 ) % 7, ( $start + 6 ) % 7 );
}

/**
 * WP_Query-Argumente für eine Periode.
 *
 * @param string              $mode   Modus.
 * @param string              $period Perioden-Kennung.
 * @param array<string,mixed> $extra  Zusätzliche Argumente (category, number, offset …).
 * @return array<string,mixed>
 */
function msc_diary_period_query_args( string $mode, string $period, array $extra = array() ): array {
	$bounds = msc_diary_period_bounds( $mode, $period );
	if ( ! $bounds ) {
		return array();
	}

	$args = array(
		'post_type'           => msc_diary_query_post_types(),
		'post_status'         => msc_diary_query_post_statuses(),
		'ignore_sticky_posts' => true,
		'date_query'          => array(
			array(
				'column'    => 'post_date',
				'after'     => $bounds['start']->format( 'Y-m-d H:i:s' ),
				'before'    => $bounds['end']->format( 'Y-m-d H:i:s' ),
				'inclusive' => true,
			),
		),
		'orderby'             => array( 'date' => 'DESC' ),
	);

	/* Nicht-Mitglieder sehen bei aktivierter Zugangs-Option nichts. */
	if ( msc_diary_entries_gated_for_visitor() ) {
		$args['post__in'] = array( 0 );
	}

	if ( isset( $extra['number'] ) ) {
		$args['posts_per_page'] = max( 1, (int) $extra['number'] );
	}
	if ( isset( $extra['offset'] ) && (int) $extra['offset'] > 0 ) {
		$args['offset'] = (int) $extra['offset'];
	}
	if ( ! empty( $extra['category'] ) ) {
		$args['category_name'] = sanitize_title( (string) $extra['category'] );
	}

	return $args;
}

/**
 * Perioden-Kennung, die einen Zeitpunkt enthält (für den Moduswechsel).
 *
 * @param string            $mode Ziel-Modus.
 * @param DateTimeImmutable $date Zeitpunkt.
 * @return string
 */
function msc_diary_period_containing( string $mode, DateTimeImmutable $date ): string {
	switch ( $mode ) {
		case 'week':
			return $date->format( 'o' ) . '-W' . $date->format( 'W' );
		case 'quarter':
			return $date->format( 'Y' ) . '-Q' . (string) ( (int) ceil( (int) $date->format( 'n' ) / 3 ) );
		default:
			return $date->format( 'Y-m' );
	}
}

/**
 * Modus aus einer Perioden-Kennung erkennen (Format ist eindeutig).
 *
 * @param string $period Perioden-Kennung.
 * @return string '' wenn nicht erkennbar.
 */
function msc_diary_mode_from_period( string $period ): string {
	if ( preg_match( '/^\d{4}-W\d{1,2}$/', $period ) ) {
		return 'week';
	}
	if ( preg_match( '/^\d{4}-Q[1-4]$/', $period ) ) {
		return 'quarter';
	}
	if ( preg_match( '/^\d{4}-\d{2}$/', $period ) ) {
		return 'month';
	}
	return '';
}

/**
 * Letzte Periode vor $period, die Einträge enthält (für den Leere-Fallback).
 *
 * Läuft rückwärts über die Nachbarn, begrenzt auf ~48 Schritte (rund ein
 * Jahr), und prüft je Periode mit einer Mini-Abfrage, ob Beiträge liegen.
 *
 * Gesperrter Besucher (Gast-Gate an): frühzeitiges null — die Mini-Abfragen
 * lieferten ohnehin nichts, der Lauf entfällt.
 *
 * @param string $mode     Modus.
 * @param string $period   Ausgangs-Periode.
 * @param string $category Optionaler Kategorie-Slug.
 * @return array{mode: string, period: string}|null '' / null wenn nichts gefunden.
 */
function msc_diary_last_nonempty_period( string $mode, string $period, string $category = '' ): ?array {
	if ( msc_diary_entries_gated_for_visitor() ) {
		return null;
	}

	$current = $period;

	for ( $i = 0; $i < 48; $i++ ) {
		$neighbors = msc_diary_period_neighbors( $mode, $current );
		$prev      = (string) ( $neighbors['prev'] ?? '' );

		if ( '' === $prev ) {
			return null;
		}

		$current = $prev;

		$extra = array( 'number' => 1 );
		if ( '' !== $category ) {
			$extra['category'] = $category;
		}

		$args                = msc_diary_period_query_args( $mode, $current, $extra );
		$args['fields']      = 'ids';
		$args['no_found_rows'] = true;

		$query = new WP_Query( $args );
		if ( $query->have_posts() ) {
			return array(
				'mode'   => $mode,
				'period' => $current,
			);
		}
	}

	return null;
}

/* --- Jahr (Ansicht „Kalender“, inc/block-jahr.php) ------------------------- */

/**
 * Jahreszahl bereinigen (vierstellig, 1970–9999 — dieselbe Grenze wie bei
 * den übrigen Perioden).
 *
 * @param mixed $year Rohwert (z. B. aus $_GET oder REST).
 * @return string 'YYYY' oder '', wenn ungültig.
 */
function msc_diary_sanitize_year( $year ): string {
	$year = is_numeric( $year ) ? (string) (int) $year : trim( (string) $year );
	if ( ! preg_match( '/^(\d{4})$/', $year, $m ) ) {
		return '';
	}
	$y = (int) $m[1];
	if ( $y < 1970 || $y > 9999 ) {
		return '';
	}
	return sprintf( '%04d', $y );
}

/**
 * Aktuelles Jahr (WordPress-Zeitzone).
 *
 * @return string 'YYYY'
 */
function msc_diary_current_year(): string {
	$now = new DateTimeImmutable( 'now', wp_timezone() );
	return $now->format( 'Y' );
}

/**
 * Start und Ende eines Jahres (lokale Zeitzone, inklusive).
 *
 * @param string $year 'YYYY'.
 * @return array{start: DateTimeImmutable, end: DateTimeImmutable}|null
 */
function msc_diary_year_bounds( string $year ): ?array {
	$year = msc_diary_sanitize_year( $year );
	if ( '' === $year ) {
		return null;
	}

	try {
		$tz    = wp_timezone();
		$start = new DateTimeImmutable( $year . '-01-01 00:00:00', $tz );
		$end   = new DateTimeImmutable( $year . '-12-31 23:59:59', $tz );
	} catch ( Exception $e ) {
		return null;
	}

	return array( 'start' => $start, 'end' => $end );
}
