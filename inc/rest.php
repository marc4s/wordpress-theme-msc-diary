<?php
/**
 * REST-Endpunkte (Namespace msc-diary/v1) für Blättern ohne Seitenwechsel.
 *
 * Alle Endpunkte sind öffentlich lesbar (Tagebuchdaten), verändern nichts
 * und geben serverseitig gerendertes HTML bzw. kleine Konfigurationslisten
 * zurück.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gemeinsame Design-Attribute-Schemata (alle drei Blöcke).
 *
 * @return array<string,array<string,mixed>>
 */
function msc_diary_design_attr_schema(): array {
	return array(
		'accentColor'  => array( 'type' => 'color' ),
		'surfaceColor' => array( 'type' => 'color' ),
		'textColor'    => array( 'type' => 'color' ),
		'lineColor'    => array( 'type' => 'color' ),
		'radius'       => array( 'type' => 'int', 'min' => 0, 'max' => 30 ),
		'buttonShape'  => array( 'type' => 'enum', 'values' => array( '', 'eckig', 'gerundet', 'rund' ) ),
		'buttonSize'   => array( 'type' => 'enum', 'values' => array( '', 'klein', 'mittel', 'gross' ) ),
	);
}

/**
 * Attribut-Schemata der Blöcke (Feld => Regel).
 *
 * `className`/`align` werden mitgeführt, damit Stil-Vorlagen (is-style-…)
 * und Ausrichtung den Umweg über die eigenen REST-Routen überstehen.
 *
 * @return array<string,array<string,mixed>>
 */
function msc_diary_attr_schemas(): array {
	$wrapper = array(
		'className' => array( 'type' => 'text' ),
		'align'     => array( 'type' => 'enum', 'values' => array( '', 'wide', 'full' ) ),
	);

	return array(
		'kalenderblatt' => array_merge(
			array(
				'mode'            => array( 'type' => 'mode' ),
				'allowModeSwitch' => array( 'type' => 'bool' ),
				'allowFuture'     => array( 'type' => 'bool' ),
				'maxEntries'      => array( 'type' => 'int', 'min' => 0, 'max' => 100 ),
				'imageSize'       => array( 'type' => 'size' ),
				'category'        => array( 'type' => 'slug' ),
				'showImages'      => array( 'type' => 'bool' ),
				'showTitle'       => array( 'type' => 'bool' ),
				'showDate'        => array( 'type' => 'bool' ),
				'showExcerpt'     => array( 'type' => 'bool' ),
				'excerptLength'   => array( 'type' => 'int', 'min' => 5, 'max' => 100 ),
				'emptyFallback'   => array( 'type' => 'bool' ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
		'blaettergalerie' => array_merge(
			array(
				'count'         => array( 'type' => 'int', 'min' => 2, 'max' => 30 ),
				'imageSize'     => array( 'type' => 'size' ),
				'category'      => array( 'type' => 'slug' ),
				'showImages'    => array( 'type' => 'bool' ),
				'showTitle'     => array( 'type' => 'bool' ),
				'showDate'      => array( 'type' => 'bool' ),
				'showExcerpt'   => array( 'type' => 'bool' ),
				'excerptLength' => array( 'type' => 'int', 'min' => 5, 'max' => 100 ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
		'eintraege-galerie' => array_merge(
			array(
				'columns'       => array( 'type' => 'int', 'min' => 1, 'max' => 6 ),
				'count'         => array( 'type' => 'int', 'min' => 1, 'max' => 50 ),
				'timeframe'     => array( 'type' => 'enum', 'values' => array( 'all', '7d', '30d', '90d', '365d' ) ),
				'order'         => array( 'type' => 'enum', 'values' => array( 'newest', 'oldest' ) ),
				'periodNav'     => array( 'type' => 'bool' ),
				'anzahl'        => array( 'type' => 'int', 'min' => 0, 'max' => 100 ),
				'imageSize'     => array( 'type' => 'size' ),
				'category'      => array( 'type' => 'slug' ),
				'showImages'    => array( 'type' => 'bool' ),
				'showTitle'     => array( 'type' => 'bool' ),
				'showDate'      => array( 'type' => 'bool' ),
				'showExcerpt'   => array( 'type' => 'bool' ),
				'showComments'  => array( 'type' => 'bool' ),
				'lightbox'      => array( 'type' => 'bool' ),
				'loadMore'      => array( 'type' => 'bool' ),
				'excerptLength' => array( 'type' => 'int', 'min' => 5, 'max' => 100 ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
		'zweispaltig' => array_merge(
			array(
				'count'         => array( 'type' => 'int', 'min' => 1, 'max' => 50 ),
				'timeframe'     => array( 'type' => 'enum', 'values' => array( 'all', '7d', '30d', '90d', '365d' ) ),
				'order'         => array( 'type' => 'enum', 'values' => array( 'newest', 'oldest' ) ),
				'periodNav'     => array( 'type' => 'bool' ),
				'anzahl'        => array( 'type' => 'int', 'min' => 0, 'max' => 100 ),
				'imageSize'     => array( 'type' => 'size' ),
				'category'      => array( 'type' => 'slug' ),
				'showImages'    => array( 'type' => 'bool' ),
				'showTitle'     => array( 'type' => 'bool' ),
				'showDate'      => array( 'type' => 'bool' ),
				'showExcerpt'   => array( 'type' => 'bool' ),
				'showComments'  => array( 'type' => 'bool' ),
				'lightbox'      => array( 'type' => 'bool' ),
				'loadMore'      => array( 'type' => 'bool' ),
				'excerptLength' => array( 'type' => 'int', 'min' => 5, 'max' => 100 ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
		'liste' => array_merge(
			array(
				'count'         => array( 'type' => 'int', 'min' => 1, 'max' => 50 ),
				'columns'       => array( 'type' => 'int', 'min' => 1, 'max' => 6 ),
				'timeframe'     => array( 'type' => 'enum', 'values' => array( 'all', '7d', '30d', '90d', '365d' ) ),
				'order'         => array( 'type' => 'enum', 'values' => array( 'newest', 'oldest' ) ),
				'periodNav'     => array( 'type' => 'bool' ),
				'anzahl'        => array( 'type' => 'int', 'min' => 0, 'max' => 100 ),
				'imageSize'     => array( 'type' => 'size' ),
				'category'      => array( 'type' => 'slug' ),
				'showImages'    => array( 'type' => 'bool' ),
				'showTitle'     => array( 'type' => 'bool' ),
				'showDate'      => array( 'type' => 'bool' ),
				'showExcerpt'   => array( 'type' => 'bool' ),
				'showComments'  => array( 'type' => 'bool' ),
				'lightbox'      => array( 'type' => 'bool' ),
				'loadMore'      => array( 'type' => 'bool' ),
				'excerptLength' => array( 'type' => 'int', 'min' => 5, 'max' => 100 ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
		'jahr' => array_merge(
			array(
				'category'    => array( 'type' => 'slug' ),
				'showThumbs'  => array( 'type' => 'bool' ),
				'allowFuture' => array( 'type' => 'bool' ),
			),
			msc_diary_design_attr_schema(),
			$wrapper
		),
	);
}

/**
 * Roh-Attribute (Array oder JSON-String) gegen das Schema eines Blocks bereinigen.
 *
 * @param string $block Block-Slug.
 * @param mixed  $raw   Array oder JSON-String.
 * @return array<string,mixed>
 */
function msc_diary_sanitize_attrs( string $block, $raw ): array {
	if ( is_string( $raw ) ) {
		$raw = json_decode( $raw, true );
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$schemas = msc_diary_attr_schemas();
	$schema  = isset( $schemas[ $block ] ) ? $schemas[ $block ] : array();
	$out     = array();

	foreach ( $schema as $key => $rule ) {
		if ( ! array_key_exists( $key, $raw ) ) {
			continue;
		}
		$value = $raw[ $key ];

		switch ( $rule['type'] ) {
			case 'bool':
				$out[ $key ] = (bool) $value;
				break;
			case 'int':
				$out[ $key ] = max( (int) $rule['min'], min( (int) $rule['max'], (int) $value ) );
				break;
			case 'enum':
				if ( is_string( $value ) && in_array( $value, $rule['values'], true ) ) {
					$out[ $key ] = $value;
				}
				break;
			case 'size':
				$out[ $key ] = msc_diary_normalize_image_size( $value );
				break;
			case 'slug':
				$out[ $key ] = sanitize_title( (string) $value );
				break;
			case 'text':
				$out[ $key ] = sanitize_text_field( (string) $value );
				break;
			case 'color':
				$out[ $key ] = msc_diary_sanitize_color( $value );
				break;
			case 'mode':
				$out[ $key ] = msc_diary_normalize_mode( $value );
				break;
		}
	}

	return $out;
}

/**
 * REST-Routen registrieren.
 */
function msc_diary_rest_routes(): void {
	$ns = MSC_DIARY_REST_NAMESPACE;

	register_rest_route(
		$ns,
		'/config',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_config',
		)
	);

	register_rest_route(
		$ns,
		'/kalenderblatt',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_kalenderblatt',
			'args'                => array(
				'attrs'  => array( 'type' => 'string' ),
				'mode'   => array( 'type' => 'string' ),
				'period' => array( 'type' => 'string' ),
			),
		)
	);

	register_rest_route(
		$ns,
		'/blaettergalerie',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_blaettergalerie',
			'args'                => array( 'attrs' => array( 'type' => 'string' ) ),
		)
	);

	register_rest_route(
		$ns,
		'/eintraege-galerie',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_eintraege_galerie',
			'args'                => array(
				'attrs'  => array( 'type' => 'string' ),
				'offset' => array( 'type' => 'integer' ),
				'mode'   => array( 'type' => 'string' ),
				'period' => array( 'type' => 'string' ),
				'anzahl' => array( 'type' => 'integer' ),
			),
		)
	);

	register_rest_route(
		$ns,
		'/zweispaltig',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_zweispaltig',
			'args'                => array(
				'attrs'  => array( 'type' => 'string' ),
				'offset' => array( 'type' => 'integer' ),
				'mode'   => array( 'type' => 'string' ),
				'period' => array( 'type' => 'string' ),
				'anzahl' => array( 'type' => 'integer' ),
			),
		)
	);

	register_rest_route(
		$ns,
		'/liste',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_liste',
			'args'                => array(
				'attrs'  => array( 'type' => 'string' ),
				'offset' => array( 'type' => 'integer' ),
				'mode'   => array( 'type' => 'string' ),
				'period' => array( 'type' => 'string' ),
				'anzahl' => array( 'type' => 'integer' ),
			),
		)
	);

	register_rest_route(
		$ns,
		'/jahr',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'msc_diary_rest_jahr',
			'args'                => array(
				'attrs' => array( 'type' => 'string' ),
				'jahr'  => array( 'type' => 'string' ),
			),
		)
	);
}
add_action( 'rest_api_init', 'msc_diary_rest_routes' );

/**
 * /config: Bildgrößen und Kategorien für die Editor-Steuerelemente.
 *
 * @return WP_REST_Response
 */
function msc_diary_rest_config(): WP_REST_Response {
	$sizes = array();
	foreach ( msc_diary_image_sizes() as $value => $label ) {
		$sizes[] = array(
			'value' => $value,
			'label' => $label,
		);
	}

	return rest_ensure_response( array( 'sizes' => $sizes ) );
}

/**
 * /kalenderblatt: Zeitraum-HTML + Zustand für die Navigation.
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_kalenderblatt( WP_REST_Request $request ): WP_REST_Response {
	$attrs = wp_parse_args(
		msc_diary_sanitize_attrs( 'kalenderblatt', $request->get_param( 'attrs' ) ),
		msc_diary_kalenderblatt_defaults()
	);

	$view = msc_diary_kalenderblatt_view(
		$attrs,
		array(
			'mode'   => (string) $request->get_param( 'mode' ),
			'period' => (string) $request->get_param( 'period' ),
		)
	);

	return rest_ensure_response( $view );
}

/**
 * /blaettergalerie: frisch gerenderte Galerie (Einstellungen im Editor).
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_blaettergalerie( WP_REST_Request $request ): WP_REST_Response {
	$attrs = wp_parse_args(
		msc_diary_sanitize_attrs( 'blaettergalerie', $request->get_param( 'attrs' ) ),
		msc_diary_blaettergalerie_defaults()
	);

	return rest_ensure_response(
		array( 'html' => msc_diary_render_blaettergalerie( $attrs ) )
	);
}

/**
 * Render-Funktion und Defaults eines Raster-Blocks — die drei Ansichten mit
 * (optionalem) Zeitraum-Steuerelement teilen sich die REST-Behandlung.
 *
 * @param string $block Block-Slug (eintraege-galerie | zweispaltig | liste).
 * @return array{defaults: array<string,mixed>, render: callable}|null
 */
function msc_diary_rest_collection_block( string $block ): ?array {
	if ( 'eintraege-galerie' === $block ) {
		return array(
			'defaults' => msc_diary_eintraege_galerie_defaults(),
			'render'   => 'msc_diary_render_eintraege_galerie',
		);
	}
	if ( 'zweispaltig' === $block ) {
		return array(
			'defaults' => msc_diary_zweispaltig_defaults(),
			'render'   => 'msc_diary_render_zweispaltig',
		);
	}
	if ( 'liste' === $block ) {
		return array(
			'defaults' => msc_diary_liste_defaults(),
			'render'   => 'msc_diary_render_liste',
		);
	}

	return null;
}

/**
 * Gemeinsame Behandlung der Raster-Ansichten: nächste Seite für „Mehr
 * laden“ sowie – mit Zeitraum-Steuerelement (periodNav) – komplette Blöcke
 * für geänderte Perioden (?galerie=…) und Eintragszahlen (?anzahl=…).
 *
 * @param string          $block   Block-Slug.
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_collection( string $block, WP_REST_Request $request ): WP_REST_Response {
	$spec = msc_diary_rest_collection_block( $block );
	if ( ! $spec ) {
		return new WP_REST_Response(
			array( 'code' => 'unknown_block', 'message' => 'Unbekannter Block.', 'data' => array( 'status' => 404 ) ),
			404
		);
	}

	$attrs = wp_parse_args(
		msc_diary_sanitize_attrs( $block, $request->get_param( 'attrs' ) ),
		$spec['defaults']
	);

	$offset  = absint( $request->get_param( 'offset' ) );
	$context = array(
		'offset' => $offset,
		'mode'   => (string) $request->get_param( 'mode' ),
		'period' => (string) $request->get_param( 'period' ),
	);

	$anzahl = $request->get_param( 'anzahl' );
	if ( null !== $anzahl && '' !== $anzahl ) {
		$context['anzahl'] = (int) $anzahl;
	}

	$html = call_user_func( $spec['render'], $attrs, $context );

	return rest_ensure_response(
		array(
			'html'   => $html,
			'offset' => $offset,
		)
	);
}

/**
 * /eintraege-galerie (siehe msc_diary_rest_collection()).
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_eintraege_galerie( WP_REST_Request $request ): WP_REST_Response {
	return msc_diary_rest_collection( 'eintraege-galerie', $request );
}

/**
 * /zweispaltig (siehe msc_diary_rest_collection()).
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_zweispaltig( WP_REST_Request $request ): WP_REST_Response {
	return msc_diary_rest_collection( 'zweispaltig', $request );
}

/**
 * /liste (siehe msc_diary_rest_collection()).
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_liste( WP_REST_Request $request ): WP_REST_Response {
	return msc_diary_rest_collection( 'liste', $request );
}

/**
 * /jahr: Jahres-Kalender für die gewählte Jahreszahl neu gerendert.
 *
 * @param WP_REST_Request $request Anfrage.
 * @return WP_REST_Response
 */
function msc_diary_rest_jahr( WP_REST_Request $request ): WP_REST_Response {
	$attrs = wp_parse_args(
		msc_diary_sanitize_attrs( 'jahr', $request->get_param( 'attrs' ) ),
		msc_diary_jahr_defaults()
	);

	return rest_ensure_response(
		array(
			'html' => msc_diary_render_jahr( $attrs, array( 'jahr' => (string) $request->get_param( 'jahr' ) ) ),
			'jahr' => (string) $request->get_param( 'jahr' ),
		)
	);
}
