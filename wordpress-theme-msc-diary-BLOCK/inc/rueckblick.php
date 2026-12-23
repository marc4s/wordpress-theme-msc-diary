<?php
/**
 * „Heutiger Rückblick“ – täglicher Zufallsbeitrag als serverseitiger Block.
 *
 * Portiert aus dem klassischen Theme (inc/template-tags.php): Ein Beitrag
 * wird pro Tag deterministisch gemischt ausgewählt (Lehmer-Generator,
 * Saat = heutiges Datum in der Site-Zeitzone) und als dezente Zeile unter
 * der Kopfzeile verlinkt. Damit zufällig durch die vorhandenen Beiträge,
 * ohne Zufallsspielstand.
 *
 * Reine Server-Ausgabe — funktioniert ohne JavaScript und zeigt ohne
 * Beiträge nichts an. Im Block-Theme als eigener Block (msc-diary/rueckblick),
 * typischerweise im Header-Template-Part unterhalb der Navigation.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rückblick-Zeile rendern (leer ohne Beiträge).
 *
 * @param bool   $logo_einzug  true: Zeile an den linken Rand des Titel-Texts
 *                             rücken (Klasse msc-rueckblick--logo; gesetzt,
 *                             wenn das Header-Template-Part ein liegendes
 *                             Custom-Logo zeigt — Titel, Menü und Rückblick
 *                             stehen dann auf einer Flucht).
 * @param string $extra_klasse Zusätzliche Klassen (className des Blocks).
 * @param array  $filter {
 *     Begriffs-Filter als bereinigte Suchbegriffe; greifen vor dem Mischen
 *     und werden gegen Titel und Artikeltext geprüft (Teilstring,
 *     Groß-/Kleinschreibung egal — "urlaub" findet auch "Urlaubsfotos").
 *
 *     @type string[] $include Nur Beiträge wählen, in deren Titel oder
 *                            Artikeltext mindestens einer dieser Begriffe
 *                            vorkommt (leer = alle).
 *     @type string[] $exclude Beiträge, in deren Titel oder Artikeltext
 *                            einer dieser Begriffe vorkommt, nie wählen.
 * }
 * @return string HTML oder ''.
 */
function msc_diary_rueckblick( bool $logo_einzug = false, string $extra_klasse = '', array $filter = array() ): string {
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
	   und Umlauten exakt so suchen, wie sie eingetragen sind. Ohne Filter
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

	$klasse = trim( 'msc-rueckblick' . ( $logo_einzug ? ' msc-rueckblick--logo' : '' ) . ( '' !== $extra_klasse ? ' ' . $extra_klasse : '' ) );

	return '<p class="' . esc_attr( $klasse ) . '">'
		. '<span class="msc-rueckblick__label">' . esc_html__( 'Heutiger Rückblick:', 'msc-diary' ) . '</span> '
		. '<a class="msc-rueckblick__link" href="' . esc_url( get_permalink( $post ) ) . '">'
		. esc_html( get_the_title( $post ) )
		. '</a></p>';
}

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
 * Kommagetrennte Suchbegriffe aus einem Attribut-String holen (trimmen,
 * Leereinträge und Duplikate weg — Begriffe bleiben so stehen, wie sie
 * eingetragen sind, auch mit Leerzeichen und Umlauten).
 *
 * @param mixed $raw Attribut-Wert, z. B. "Zugfahrt, Weihnachten".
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
 * Block-Callback: msc-diary/rueckblick.
 *
 * @param array<string,mixed> $attributes Block-Attribute.
 * @return string HTML oder ''.
 */
function msc_diary_render_rueckblick( $attributes ): string {
	$attrs = is_array( $attributes ) ? $attributes : array();

	return msc_diary_rueckblick(
		! empty( $attrs['logoEinzug'] ),
		trim( (string) ( $attrs['className'] ?? '' ) ),
		array(
			'include' => msc_diary_rueckblick_begriffe( $attrs['begriffe'] ?? '' ),
			'exclude' => msc_diary_rueckblick_begriffe( $attrs['begriffeAusschluss'] ?? '' ),
		)
	);
}
