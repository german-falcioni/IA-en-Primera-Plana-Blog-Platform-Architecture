<?php
/**
 * Parser del molde de artículo — versión flexible.
 *
 * Acepta DOS formatos de entrada:
 *
 * FORMATO A (plugin nativo):
 *   Frontmatter con TODOS los campos + bodies entre
 *   <!-- BODY:FACIL --> ... <!-- /BODY:FACIL -->
 *
 * FORMATO B (tarea programada):
 *   Frontmatter mínimo (fecha, edicion, categoria, importancia, kicker)
 *   + título/dek/TL;DR en el body como H1/H2/**TL;DR**
 *   + bodies separados por ## [versión] FÁCIL / NORMAL / EXPERTO
 *
 * El parser detecta qué formato recibió, extrae los bodies,
 * normaliza los campos del frontmatter (infiere los faltantes)
 * y devuelve el mismo array estructurado que siempre.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parsea un archivo molde y devuelve estructura lista para ingesta.
 *
 * @param string $raw Contenido crudo del .md.
 * @return array|WP_Error {
 *     @type array  meta       Frontmatter YAML parseado + campos inferidos.
 *     @type array  bodies     ['facil' => html, 'normal' => html, 'experto' => html].
 *     @type string source_md5 Hash MD5 del contenido crudo.
 *     @type array  warnings   Mensajes de campos auto-inferidos (info, no errores).
 * }
 */
function gf_iapp_parse_molde( $raw ) {
	$raw      = str_replace( "\r\n", "\n", (string) $raw );
	$hash     = md5( $raw );
	$warnings = array();

	// ── Extraer frontmatter ──
	if ( ! preg_match( '/^---\s*\n(.*?)\n---\s*\n(.*)$/s', $raw, $m ) ) {
		return new \WP_Error(
			'gf_parser_no_frontmatter',
			__( 'El archivo no tiene frontmatter YAML (no se encontraron los delimitadores ---).', 'gf-ia-primera-plana' )
		);
	}

	$yaml_raw = $m[1];
	$body_raw = $m[2];

	$meta = gf_iapp_yaml_parse( $yaml_raw );
	if ( is_wp_error( $meta ) ) {
		return $meta;
	}

	// ── Extraer bodies — probar formato A primero, luego B ──
	$facil   = gf_iapp_parse_extract_body( $body_raw, 'FACIL' );
	$normal  = gf_iapp_parse_extract_body( $body_raw, 'NORMAL' );
	$experto = gf_iapp_parse_extract_body( $body_raw, 'EXPERTO' );

	if ( null === $facil || null === $normal || null === $experto ) {
		// Formato B: bodies separados por ## [versión] FÁCIL / NORMAL / EXPERTO
		$alt = gf_iapp_parse_extract_bodies_alt( $body_raw );
		if ( null === $facil && ! empty( $alt['facil'] ) ) {
			$facil = $alt['facil'];
		}
		if ( null === $normal && ! empty( $alt['normal'] ) ) {
			$normal = $alt['normal'];
		}
		if ( null === $experto && ! empty( $alt['experto'] ) ) {
			$experto = $alt['experto'];
		}
	}

	if ( null === $normal ) {
		return new \WP_Error( 'gf_parser_missing_normal', __( 'No se encontró el body NORMAL. Revisá que el archivo tenga las 3 versiones.', 'gf-ia-primera-plana' ) );
	}
	if ( null === $facil ) {
		return new \WP_Error( 'gf_parser_missing_facil', __( 'No se encontró el body FÁCIL. Revisá que el archivo tenga las 3 versiones.', 'gf-ia-primera-plana' ) );
	}
	if ( null === $experto ) {
		return new \WP_Error( 'gf_parser_missing_experto', __( 'No se encontró el body EXPERTO. Revisá que el archivo tenga las 3 versiones.', 'gf-ia-primera-plana' ) );
	}

	$bodies = array(
		'facil'   => gf_iapp_markdown_to_html( $facil ),
		'normal'  => gf_iapp_markdown_to_html( $normal ),
		'experto' => gf_iapp_markdown_to_html( $experto ),
	);

	// ── Normalizar meta: inferir campos faltantes ──
	$meta = gf_iapp_normalize_meta( $meta, $body_raw, $warnings );

	// ── Validar (solo los campos realmente críticos) ──
	$validation = gf_iapp_validate_meta( $meta );
	if ( is_wp_error( $validation ) ) {
		return $validation;
	}

	return array(
		'meta'       => $meta,
		'bodies'     => $bodies,
		'source_md5' => $hash,
		'warnings'   => $warnings,
	);
}

/**
 * Extrae body con marcadores <!-- BODY:NIVEL --> (formato A).
 */
function gf_iapp_parse_extract_body( $raw, $nivel ) {
	$pattern = '/<!--\s*BODY:' . preg_quote( $nivel, '/' ) . '\s*-->(.*?)<!--\s*\/BODY:' . preg_quote( $nivel, '/' ) . '\s*-->/s';
	if ( ! preg_match( $pattern, $raw, $m ) ) {
		return null;
	}
	return trim( $m[1] );
}

/**
 * Extrae bodies con encabezados ## [versión] FÁCIL / NORMAL / EXPERTO (formato B).
 *
 * @param string $raw Post-frontmatter content.
 * @return array ['facil' => string|null, 'normal' => string|null, 'experto' => string|null]
 */
function gf_iapp_parse_extract_bodies_alt( $raw ) {
	$result = array( 'facil' => null, 'normal' => null, 'experto' => null );

	// Mapa: patrón regex → key.
	$patterns = array(
		'facil'   => '/##\s*\[?\s*versi[oó]n\s*\]?\s*F[AÁ]CIL[^\n]*/iu',
		'normal'  => '/##\s*\[?\s*versi[oó]n\s*\]?\s*NORMAL[^\n]*/iu',
		'experto' => '/##\s*\[?\s*versi[oó]n\s*\]?\s*EXPERTO[^\n]*/iu',
	);

	// Encontrar posiciones de cada header.
	$positions = array();
	foreach ( $patterns as $key => $pat ) {
		if ( preg_match( $pat, $raw, $m, PREG_OFFSET_CAPTURE ) ) {
			$positions[ $key ] = array(
				'start' => $m[0][1] + strlen( $m[0][0] ), // después del header
				'order' => $m[0][1],
			);
		}
	}

	if ( empty( $positions ) ) {
		return $result;
	}

	// Ordenar por posición para saber dónde termina cada sección.
	uasort( $positions, function ( $a, $b ) {
		return $a['order'] - $b['order'];
	} );

	$keys   = array_keys( $positions );
	$count  = count( $keys );
	$length = strlen( $raw );

	for ( $i = 0; $i < $count; $i++ ) {
		$key   = $keys[ $i ];
		$start = $positions[ $key ]['start'];
		$end   = ( $i + 1 < $count ) ? $positions[ $keys[ $i + 1 ] ]['order'] : $length;

		$chunk = substr( $raw, $start, $end - $start );

		// Limpiar: quitar separadores --- al final, quitar "Fuentes consultadas"
		// al final de la última sección, quitar "Editado por..." footer.
		$chunk = preg_replace( '/\n---\s*$/', '', trim( $chunk ) );
		$chunk = preg_replace( '/\n\*\*Fuentes consultadas:\*\*.*$/s', '', $chunk );
		$chunk = preg_replace( '/\n\*Editado por.*$/s', '', $chunk );
		// Quitar comentarios HTML decorativos.
		$chunk = preg_replace( '/<!--[^>]*-->/s', '', $chunk );

		$chunk = trim( $chunk );
		if ( '' !== $chunk ) {
			$result[ $key ] = $chunk;
		}
	}

	return $result;
}

/**
 * Normaliza el frontmatter: infiere campos faltantes del body y de los
 * datos existentes, para que la ingesta no falle.
 *
 * @param array  $meta     Frontmatter YAML parseado.
 * @param string $body_raw Contenido completo post-frontmatter.
 * @param array  &$warnings Mensajes de inferencia.
 * @return array Meta normalizado.
 */
function gf_iapp_normalize_meta( $meta, $body_raw, &$warnings ) {

	// ── titulo: extraer del primer # Heading del body ──
	if ( empty( $meta['titulo'] ) ) {
		if ( preg_match( '/^#\s+(.+)$/m', $body_raw, $m ) ) {
			$meta['titulo'] = trim( str_replace( array( '[', ']' ), '', $m[1] ) );
			$warnings[]     = 'titulo inferido del H1 del body.';
		}
	}

	// ── dek: extraer del primer ## después del H1 (antes de **TL;DR**) ──
	if ( empty( $meta['dek'] ) ) {
		if ( preg_match( '/^#\s+.+\n+##\s+(.+)$/m', $body_raw, $m ) ) {
			$dek_raw = trim( str_replace( array( '[', ']' ), '', $m[1] ) );
			// Quitar marcadores de versión que no son dek.
			if ( false === stripos( $dek_raw, 'versión' ) && false === stripos( $dek_raw, 'version' ) ) {
				$meta['dek'] = $dek_raw;
				$warnings[]  = 'dek inferido del H2 del body.';
			}
		}
	}

	// ── tldr: extraer de **TL;DR** bullets ──
	if ( empty( $meta['tldr'] ) ) {
		if ( preg_match( '/\*\*TL;DR\*\*\s*\n((?:\s*[-\*]\s+.+\n?)+)/i', $body_raw, $m ) ) {
			$bullets = preg_replace( '/^\s*[-\*]\s+/m', '', trim( $m[1] ) );
			$meta['tldr'] = preg_replace( '/\n+/', ' ', $bullets );
			$warnings[]   = 'tldr inferido de los bullets **TL;DR** del body.';
		}
	}

	// ── slug: generar del titulo ──
	if ( empty( $meta['slug'] ) && ! empty( $meta['titulo'] ) ) {
		$meta['slug'] = sanitize_title( $meta['titulo'] );
		$warnings[]   = 'slug auto-generado del título.';
	}

	// ── numero: lógica de asignación ──
	// Rango 0001-0050 = evergreen manual (se respeta tal cual).
	// Rango 0051+     = ediciones diarias (auto-asignado si no viene).
	//
	// Si el artículo trae numero en frontmatter → se respeta.
	// Si NO trae numero → auto-asignar el próximo >= 0051 libre.
	if ( empty( $meta['numero'] ) ) {
		// Auto-asignar el próximo número libre desde 0051.
		$meta['numero'] = gf_iapp_next_available_numero();
		$warnings[]     = 'numero auto-asignado: #' . $meta['numero'] . ' (próximo libre desde 0051).';
	}

	// Pad a 4 dígitos: 1 → "0001", 100 → "0100", 412 → "0412".
	$meta['numero'] = str_pad( $meta['numero'], 4, '0', STR_PAD_LEFT );

	// ── fecha_publicacion: usar fecha si existe ──
	if ( empty( $meta['fecha_publicacion'] ) && ! empty( $meta['fecha'] ) ) {
		$meta['fecha_publicacion'] = $meta['fecha'];
		$warnings[]                = 'fecha_publicacion tomada del campo fecha.';
	}
	if ( empty( $meta['fecha_publicacion'] ) ) {
		$meta['fecha_publicacion'] = gmdate( 'Y-m-d' );
		$warnings[]                = 'fecha_publicacion seteada a hoy.';
	}

	// ── nivel_default: siempre normal si no viene ──
	if ( empty( $meta['nivel_default'] ) ) {
		$meta['nivel_default'] = 'normal';
	}

	// ── autor: default Germán Falcioni ──
	// Si viene como mapping anidado (nombre + bio), aplanar a string.
	if ( is_array( $meta['autor'] ) ) {
		$meta['autor_bio'] = isset( $meta['autor']['bio'] ) ? $meta['autor']['bio'] : '';
		$meta['autor']     = isset( $meta['autor']['nombre'] ) ? $meta['autor']['nombre'] : 'Germán Falcioni';
	}
	if ( empty( $meta['autor'] ) ) {
		$meta['autor'] = 'Germán Falcioni';
	}

	// ── pilar y seccion: inferir de categoria_editorial o categoria ──
	$cat = '';
	if ( ! empty( $meta['categoria_editorial'] ) ) {
		$cat = strtoupper( trim( $meta['categoria_editorial'] ) );
	} elseif ( ! empty( $meta['categoria'] ) ) {
		$cat = strtoupper( trim( $meta['categoria'] ) );
	}

	if ( empty( $meta['pilar'] ) && $cat ) {
		$pilar_map = array(
			'LANZAMIENTO'   => 'ia-aplicada',
			'INVESTIGACION' => 'historia-fundamentos',
			'INVESTIGACIÓN' => 'historia-fundamentos',
			'INDUSTRIA'     => 'analisis',
			'APLICADO'      => 'ia-aplicada',
			'ANALISIS'      => 'analisis',
			'ANÁLISIS'      => 'analisis',
			'BREVE'         => 'analisis',
		);
		if ( isset( $pilar_map[ $cat ] ) ) {
			$meta['pilar'] = $pilar_map[ $cat ];
			$warnings[]    = "pilar inferido de categoría '{$cat}' → {$meta['pilar']}.";
		}
	}

	if ( empty( $meta['seccion'] ) && $cat ) {
		$seccion_map = array(
			'LANZAMIENTO'   => 'primera-plana',
			'INVESTIGACION' => 'analisis',
			'INVESTIGACIÓN' => 'analisis',
			'INDUSTRIA'     => 'primera-plana',
			'APLICADO'      => 'guia-practica',
			'ANALISIS'      => 'analisis',
			'ANÁLISIS'      => 'analisis',
			'BREVE'         => 'breves',
		);
		if ( isset( $seccion_map[ $cat ] ) ) {
			$meta['seccion'] = $seccion_map[ $cat ];
			$warnings[]      = "seccion inferida de categoría '{$cat}' → {$meta['seccion']}.";
		}
	}

	// Fallbacks finales de pilar y seccion.
	if ( empty( $meta['pilar'] ) ) {
		$meta['pilar'] = 'ia-aplicada';
		$warnings[]    = 'pilar default: ia-aplicada.';
	}
	if ( empty( $meta['seccion'] ) ) {
		$meta['seccion'] = 'primera-plana';
		$warnings[]      = 'seccion default: primera-plana.';
	}

	// ── pull_quote: extraer del primer blockquote del body, o del dek ──
	if ( empty( $meta['pull_quote'] ) ) {
		if ( preg_match( '/^>\s*"?(.+?)"?\s*$/m', $body_raw, $m ) ) {
			$meta['pull_quote'] = trim( $m[1], ' ""\'\'' );
			$warnings[]         = 'pull_quote inferido del primer blockquote del body.';
		} elseif ( ! empty( $meta['dek'] ) ) {
			$meta['pull_quote'] = $meta['dek'];
			$warnings[]         = 'pull_quote copiado del dek (no se encontró blockquote).';
		}
	}

	// ── imagen_caption: default razonable ──
	if ( empty( $meta['imagen_caption'] ) ) {
		$meta['imagen_caption'] = ! empty( $meta['titulo'] )
			? 'Ilustración editorial — ' . $meta['titulo']
			: 'Ilustración editorial — IA en Primera Plana';
		$warnings[] = 'imagen_caption auto-generado.';
	}

	// ── kicker: guardar si viene (la tarea lo genera) ──
	// Se almacena como meta extra; el template lo usa si no hay terms.

	// ── tiempo_lectura_min: inferir del body normal si no viene ──
	if ( empty( $meta['tiempo_lectura_min'] ) ) {
		// No podemos calcular acá porque aún no tenemos el HTML, pero
		// el ingest.php lo calcula si llega en 0. Setear 0.
		$meta['tiempo_lectura_min'] = 0;
	}

	// ── mostrar_cafe_box y mostrar_curso_box: defaults razonables ──
	if ( ! isset( $meta['mostrar_curso_box'] ) ) {
		$meta['mostrar_curso_box'] = true;
	}

	return $meta;
}

/**
 * Valida los campos obligatorios del frontmatter (post-normalización).
 *
 * @param array $meta Meta ya normalizado.
 * @return true|WP_Error
 */
function gf_iapp_validate_meta( $meta ) {
	$required = array(
		'numero'           => __( 'Número',                     'gf-ia-primera-plana' ),
		'titulo'           => __( 'Título',                     'gf-ia-primera-plana' ),
		'slug'             => __( 'Slug',                       'gf-ia-primera-plana' ),
		'dek'              => __( 'Dek / bajada',               'gf-ia-primera-plana' ),
		'pilar'            => __( 'Pilar',                      'gf-ia-primera-plana' ),
		'seccion'          => __( 'Sección',                    'gf-ia-primera-plana' ),
		'nivel_default'    => __( 'Nivel por defecto',          'gf-ia-primera-plana' ),
		'autor'            => __( 'Autor',                      'gf-ia-primera-plana' ),
		'fecha_publicacion'=> __( 'Fecha de publicación',       'gf-ia-primera-plana' ),
	);

	foreach ( $required as $key => $label ) {
		if ( ! isset( $meta[ $key ] ) || '' === $meta[ $key ] || null === $meta[ $key ] ) {
			return new \WP_Error(
				'gf_parser_missing_field',
				sprintf( __( 'Falta el campo obligatorio: %s', 'gf-ia-primera-plana' ), $label )
			);
		}
	}

	// Validar pilar canónico.
	$pilares_validos = array_keys( gf_iapp_get_pilares_canonicos() );
	if ( ! in_array( $meta['pilar'], $pilares_validos, true ) ) {
		return new \WP_Error(
			'gf_parser_invalid_pilar',
			sprintf(
				__( 'Pilar inválido: "%1$s". Debe ser uno de: %2$s', 'gf-ia-primera-plana' ),
				$meta['pilar'],
				implode( ', ', $pilares_validos )
			)
		);
	}

	// Validar sección canónica.
	$secciones_validas = array_keys( gf_iapp_get_secciones_canonicas() );
	if ( ! in_array( $meta['seccion'], $secciones_validas, true ) ) {
		return new \WP_Error(
			'gf_parser_invalid_seccion',
			sprintf(
				__( 'Sección inválida: "%1$s". Debe ser una de: %2$s', 'gf-ia-primera-plana' ),
				$meta['seccion'],
				implode( ', ', $secciones_validas )
			)
		);
	}

	// Validar nivel_default.
	$nivel = strtolower( strtr( $meta['nivel_default'], array( 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u' ) ) );
	if ( ! in_array( $nivel, array( 'facil', 'normal', 'experto' ), true ) ) {
		return new \WP_Error(
			'gf_parser_invalid_nivel',
			sprintf(
				__( 'nivel_default inválido: "%s". Debe ser facil, normal o experto.', 'gf-ia-primera-plana' ),
				$meta['nivel_default']
			)
		);
	}

	// Validar número (1-4 dígitos).
	if ( ! preg_match( '/^\d{1,4}$/', (string) $meta['numero'] ) ) {
		return new \WP_Error(
			'gf_parser_invalid_numero',
			sprintf(
				__( 'Número inválido: "%s". Debe ser 1-4 dígitos.', 'gf-ia-primera-plana' ),
				$meta['numero']
			)
		);
	}

	return true;
}

/**
 * Busca el próximo número libre >= 0051 para artículos diarios.
 *
 * Consulta la base de datos por todos los _gf_numero existentes,
 * y devuelve el menor número >= 51 que no esté ocupado.
 *
 * @return string Número con padding de 4 dígitos (e.g. "0051").
 */
function gf_iapp_next_available_numero() {
	global $wpdb;

	// Traer todos los números existentes.
	$existing = $wpdb->get_col(
		"SELECT meta_value FROM {$wpdb->postmeta}
		 WHERE meta_key = '_gf_numero'
		 ORDER BY meta_value ASC"
	);

	// Convertir a enteros para comparar.
	$taken = array();
	foreach ( $existing as $num ) {
		$taken[] = (int) $num;
	}

	// Buscar el primer número libre desde 51.
	$candidate = 51;
	while ( in_array( $candidate, $taken, true ) ) {
		$candidate++;
	}

	return str_pad( (string) $candidate, 4, '0', STR_PAD_LEFT );
}
