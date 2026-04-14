<?php
/**
 * Ingesta de artículos desde molde .md.
 *
 * Toma el array que devolvió el parser y:
 *   1. Busca si ya existe un artículo con ese `numero`.
 *   2. Si existe y el source_md5 coincide, no hace nada (idempotente).
 *   3. Si existe pero el hash cambió, lo actualiza.
 *   4. Si no existe, lo crea.
 *
 * Todo lo escribe con wp_insert_post / wp_update_post + update_post_meta.
 * Los bodies:
 *   - NORMAL → post_content (editor principal de WP)
 *   - FÁCIL  → meta _gf_body_facil_html
 *   - EXPERTO → meta _gf_body_experto_html
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ingesta principal: toma parseado, escribe en WP.
 *
 * @param array $parsed Resultado de gf_iapp_parse_molde().
 * @return array|WP_Error {
 *     @type int    post_id   ID del post creado o actualizado.
 *     @type string action    'created', 'updated' o 'unchanged'.
 *     @type string slug      Slug final del post.
 *     @type string permalink
 *     @type array  warnings  Mensajes sobre campos auto-inferidos.
 * }
 */
function gf_iapp_ingest( $parsed ) {
	if ( ! is_array( $parsed ) || empty( $parsed['meta'] ) ) {
		return new \WP_Error( 'gf_ingest_bad_input', __( 'Datos parseados inválidos.', 'gf-ia-primera-plana' ) );
	}

	$meta     = $parsed['meta'];
	$bodies   = $parsed['bodies'];
	$hash     = $parsed['source_md5'];
	$warnings = isset( $parsed['warnings'] ) ? $parsed['warnings'] : array();

	// Padding 4 dígitos.
	$numero = str_pad( (string) intval( $meta['numero'] ), 4, '0', STR_PAD_LEFT );

	// Buscar artículo existente por _gf_numero.
	$existing = gf_iapp_find_articulo_by_numero( $numero );

	$post_data = array(
		'post_type'    => 'gf_articulo',
		'post_status'  => 'publish',
		'post_title'   => sanitize_text_field( $meta['titulo'] ),
		'post_name'    => sanitize_title( $meta['slug'] ),
		'post_content' => wp_kses_post( $bodies['normal'] ),
		'post_excerpt' => sanitize_text_field( $meta['dek'] ),
	);

	// Autor: mapear por display_name, con fallback al current user.
	if ( ! empty( $meta['autor'] ) ) {
		$user = get_user_by( 'slug', sanitize_title( $meta['autor'] ) );
		if ( ! $user ) {
			$users = get_users(
				array(
					'search'         => '*' . esc_attr( $meta['autor'] ) . '*',
					'search_columns' => array( 'display_name', 'user_login' ),
					'number'         => 1,
				)
			);
			$user = ! empty( $users ) ? $users[0] : null;
		}
		if ( $user ) {
			$post_data['post_author'] = $user->ID;
		}
	}

	// Fecha de publicación.
	if ( ! empty( $meta['fecha_publicacion'] ) ) {
		$ts = strtotime( $meta['fecha_publicacion'] );
		if ( $ts ) {
			$post_data['post_date']     = gmdate( 'Y-m-d H:i:s', $ts );
			$post_data['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', $ts );
		}
	}

	// ──────────────────────────────────────────────
	//  Crear vs actualizar (idempotencia)
	// ──────────────────────────────────────────────
	$action = 'created';
	if ( $existing ) {
		$existing_hash = get_post_meta( $existing->ID, '_gf_source_hash', true );
		if ( $existing_hash === $hash ) {
			return array(
				'post_id'   => $existing->ID,
				'action'    => 'unchanged',
				'slug'      => $existing->post_name,
				'permalink' => get_permalink( $existing->ID ),
				'warnings'  => $warnings,
			);
		}
		$post_data['ID'] = $existing->ID;
		$post_id         = wp_update_post( $post_data, true );
		$action          = 'updated';
	} else {
		$post_id = wp_insert_post( $post_data, true );
	}

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	// ──────────────────────────────────────────────
	//  Tiempo de lectura auto-calculado si viene en 0
	// ──────────────────────────────────────────────
	$reading_time = isset( $meta['tiempo_lectura_min'] ) ? intval( $meta['tiempo_lectura_min'] ) : 0;
	if ( 0 === $reading_time && ! empty( $bodies['normal'] ) ) {
		$word_count   = str_word_count( wp_strip_all_tags( $bodies['normal'] ) );
		$reading_time = max( 1, (int) ceil( $word_count / 220 ) );
	}

	// ──────────────────────────────────────────────
	//  Meta fields
	// ──────────────────────────────────────────────
	$meta_map = array(
		// Identidad.
		'_gf_numero'             => $numero,
		'_gf_dek'                => isset( $meta['dek'] ) ? $meta['dek'] : '',
		'_gf_kicker'             => isset( $meta['kicker'] ) ? $meta['kicker'] : '',
		'_gf_autor'              => isset( $meta['autor'] ) ? $meta['autor'] : 'Germán Falcioni',

		// Edición.
		'_gf_edicion_numero'     => isset( $meta['edicion'] ) ? (string) $meta['edicion'] : '',
		'_gf_es_portada'         => ! empty( $meta['es_portada'] ),
		'_gf_mostrar_curso_box'  => ! empty( $meta['mostrar_curso_box'] ),
		'_gf_mostrar_cafe_box'   => ! empty( $meta['mostrar_cafe_box'] ),

		// Lectura.
		'_gf_nivel_default'      => gf_iapp_sanitize_nivel( $meta['nivel_default'] ),
		'_gf_tiempo_lectura_min' => $reading_time,

		// TL;DR + pull quote.
		'_gf_tldr'               => isset( $meta['tldr'] ) ? $meta['tldr'] : '',
		'_gf_pull_quote'         => isset( $meta['pull_quote'] ) ? $meta['pull_quote'] : '',

		// Imagen.
		'_gf_imagen_caption'     => isset( $meta['imagen_caption'] ) ? $meta['imagen_caption'] : '',
		'_gf_prompt_imagen'      => isset( $meta['prompt_imagen'] ) ? $meta['prompt_imagen'] : '',

		// Bodies alternos (normal va en post_content).
		'_gf_body_facil_html'    => $bodies['facil'],
		'_gf_body_experto_html'  => $bodies['experto'],

		// Editorial / origen (campos de la tarea programada).
		'_gf_categoria_editorial' => isset( $meta['categoria_editorial'] ) ? $meta['categoria_editorial'] : ( isset( $meta['categoria'] ) ? $meta['categoria'] : '' ),
		'_gf_importancia'         => isset( $meta['importancia'] ) ? $meta['importancia'] : '',
		'_gf_fuente_principal'    => isset( $meta['fuente_principal'] ) ? $meta['fuente_principal'] : '',
		'_gf_fuentes_secundarias' => isset( $meta['fuentes_secundarias'] ) ? ( is_array( $meta['fuentes_secundarias'] ) ? implode( "\n", $meta['fuentes_secundarias'] ) : $meta['fuentes_secundarias'] ) : '',

		// Control de idempotencia.
		'_gf_source_hash'        => $hash,
		'_gf_siguiente_articulo' => isset( $meta['siguiente_articulo'] ) ? (string) $meta['siguiente_articulo'] : '',
	);

	foreach ( $meta_map as $k => $v ) {
		update_post_meta( $post_id, $k, $v );
	}

	// Preguntas → JSON.
	if ( ! empty( $meta['preguntas'] ) && is_array( $meta['preguntas'] ) ) {
		update_post_meta( $post_id, '_gf_preguntas', gf_iapp_sanitize_preguntas( $meta['preguntas'] ) );
	} else {
		update_post_meta( $post_id, '_gf_preguntas', wp_json_encode( array() ) );
	}

	// ──────────────────────────────────────────────
	//  Taxonomías
	// ──────────────────────────────────────────────
	// Pilar (único).
	if ( ! empty( $meta['pilar'] ) ) {
		$term = get_term_by( 'slug', $meta['pilar'], 'gf_pilar' );
		if ( $term ) {
			wp_set_object_terms( $post_id, array( $term->term_id ), 'gf_pilar', false );
		}
	}

	// Sección (única).
	if ( ! empty( $meta['seccion'] ) ) {
		$term = get_term_by( 'slug', $meta['seccion'], 'gf_seccion' );
		if ( $term ) {
			wp_set_object_terms( $post_id, array( $term->term_id ), 'gf_seccion', false );
		}
	}

	// ──────────────────────────────────────────────
	//  Tags libres → se mapean a la taxonomía built-in 'post_tag'
	//  (gf_articulo no la tiene registrada por default, así que la
	//  guardamos como meta `_gf_temas` en vez de tax).
	// ──────────────────────────────────────────────
	if ( ! empty( $meta['temas'] ) && is_array( $meta['temas'] ) ) {
		$clean = array_map( 'sanitize_text_field', $meta['temas'] );
		update_post_meta( $post_id, '_gf_temas', wp_json_encode( $clean ) );
	}

	return array(
		'post_id'   => $post_id,
		'action'    => $action,
		'slug'      => get_post_field( 'post_name', $post_id ),
		'permalink' => get_permalink( $post_id ),
		'warnings'  => $warnings,
	);
}

/**
 * Busca un artículo existente por _gf_numero meta.
 *
 * @param string $numero 4 dígitos.
 * @return WP_Post|null
 */
function gf_iapp_find_articulo_by_numero( $numero ) {
	$q = new \WP_Query(
		array(
			'post_type'      => 'gf_articulo',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => 1,
			'meta_query'     => array(
				array(
					'key'   => '_gf_numero',
					'value' => $numero,
				),
			),
			'no_found_rows'  => true,
		)
	);
	if ( $q->have_posts() ) {
		return $q->posts[0];
	}
	return null;
}
