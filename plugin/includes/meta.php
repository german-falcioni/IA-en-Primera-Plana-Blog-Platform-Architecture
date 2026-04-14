<?php
/**
 * Post meta de IA en Primera Plana.
 *
 * Registra todas las meta keys del artículo con su sanitizer
 * correspondiente y soporte REST. Cada meta es single (una sola
 * entrada por post) salvo 'preguntas' que va como JSON.
 *
 * Esta lista es el ÚNICO lugar del código que sabe qué campos
 * existen — parser, ingesta y templates leen de acá.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Devuelve el schema de meta fields del CPT gf_articulo.
 *
 * Cada entrada: [type, default, sanitize_cb, single, show_in_rest].
 *
 * @return array<string,array>
 */
function gf_iapp_articulo_meta_schema() {
	return array(
		// ── Identidad ────────────────────────────────────
		'_gf_numero' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'gf_iapp_sanitize_numero',
		),
		'_gf_dek' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_kicker' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_autor' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),

		// ── Edición asociada (vacío = evergreen) ─────────
		'_gf_edicion_numero' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'gf_iapp_sanitize_numero_permissive',
		),
		'_gf_es_portada' => array(
			'type'    => 'boolean',
			'default' => false,
			'sanitize_callback' => 'gf_iapp_sanitize_bool',
		),
		'_gf_mostrar_curso_box' => array(
			'type'    => 'boolean',
			'default' => false,
			'sanitize_callback' => 'gf_iapp_sanitize_bool',
		),
		'_gf_mostrar_cafe_box' => array(
			'type'    => 'boolean',
			'default' => false,
			'sanitize_callback' => 'gf_iapp_sanitize_bool',
		),

		// ── Metadatos ────────────────────────────────────
		'_gf_nivel_default' => array(
			'type'    => 'string',
			'default' => 'normal',
			'sanitize_callback' => 'gf_iapp_sanitize_nivel',
		),
		'_gf_tiempo_lectura_min' => array(
			'type'    => 'integer',
			'default' => 0,
			'sanitize_callback' => 'absint',
		),

		// ── TL;DR + pull quote ───────────────────────────
		'_gf_tldr' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'wp_kses_post',
		),
		'_gf_pull_quote' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		),

		// ── 3 preguntas (array JSON) ─────────────────────
		'_gf_preguntas' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'gf_iapp_sanitize_preguntas',
		),

		// ── Imagen ───────────────────────────────────────
		'_gf_imagen_caption' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_prompt_imagen' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		),

		// ── Los 3 bodies (FÁCIL y EXPERTO acá; NORMAL vive en post_content) ──
		'_gf_body_facil_html' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'wp_kses_post',
		),
		'_gf_body_experto_html' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'wp_kses_post',
		),

		// ── Editorial / origen (campos de la tarea programada) ──
		'_gf_categoria_editorial' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_importancia' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_fuente_principal' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_fuentes_secundarias' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		),

		// ── Ingesta / control de idempotencia ────────────
		'_gf_source_hash' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'_gf_source_filename' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_file_name',
		),

		// ── Relaciones ───────────────────────────────────
		'_gf_siguiente_articulo' => array(
			'type'    => 'string',
			'default' => '',
			'sanitize_callback' => 'gf_iapp_sanitize_numero_permissive',
		),
	);
}

/**
 * Registra las meta keys del artículo.
 *
 * @return void
 */
function gf_iapp_register_article_meta() {
	$schema = gf_iapp_articulo_meta_schema();

	foreach ( $schema as $key => $conf ) {
		register_post_meta(
			'gf_articulo',
			$key,
			array(
				'type'              => $conf['type'],
				'default'           => $conf['default'],
				'single'            => true,
				'sanitize_callback' => $conf['sanitize_callback'],
				'show_in_rest'      => true,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}

/*
 * ─────────────────────────────────────────────────────────────
 *  Sanitizers dedicados
 * ─────────────────────────────────────────────────────────────
 */

/**
 * Valida número 4-dígitos con padding cero (formato #0001).
 *
 * @param mixed $val Valor crudo.
 * @return string String de 4 dígitos o vacío si inválido.
 */
function gf_iapp_sanitize_numero( $val ) {
	$val = (string) $val;
	$val = preg_replace( '/\D/', '', $val );
	if ( '' === $val ) {
		return '';
	}
	return str_pad( substr( $val, 0, 4 ), 4, '0', STR_PAD_LEFT );
}

/**
 * Como el anterior pero permite vacío sin rechazarlo.
 *
 * @param mixed $val Valor crudo.
 * @return string
 */
function gf_iapp_sanitize_numero_permissive( $val ) {
	if ( '' === $val || null === $val ) {
		return '';
	}
	return gf_iapp_sanitize_numero( $val );
}

/**
 * Boolean permisivo: acepta 'true'/'false'/'1'/'0'/true/false.
 *
 * @param mixed $val Valor crudo.
 * @return bool
 */
function gf_iapp_sanitize_bool( $val ) {
	if ( is_bool( $val ) ) {
		return $val;
	}
	$val = strtolower( (string) $val );
	return in_array( $val, array( 'true', '1', 'yes', 'si', 'sí' ), true );
}

/**
 * Nivel válido: facil | normal | experto. Default normal.
 *
 * @param mixed $val Valor crudo.
 * @return string
 */
function gf_iapp_sanitize_nivel( $val ) {
	$val = strtolower( (string) $val );
	// Normalizar tildes.
	$val = strtr( $val, array( 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u' ) );
	$val = trim( $val );
	if ( in_array( $val, array( 'facil', 'normal', 'experto' ), true ) ) {
		return $val;
	}
	return 'normal';
}

/**
 * Valida las 3 preguntas. Acepta array o JSON string, guarda JSON.
 *
 * @param mixed $val Valor crudo.
 * @return string JSON encoded array.
 */
function gf_iapp_sanitize_preguntas( $val ) {
	if ( is_string( $val ) ) {
		$decoded = json_decode( $val, true );
		$val     = is_array( $decoded ) ? $decoded : array();
	}
	if ( ! is_array( $val ) ) {
		return '';
	}

	$clean = array();
	foreach ( $val as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}
		$pregunta  = isset( $entry['pregunta']  ) ? sanitize_text_field( $entry['pregunta']  ) : '';
		$respuesta = isset( $entry['respuesta'] ) ? wp_kses_post(        $entry['respuesta'] ) : '';
		if ( '' === $pregunta ) {
			continue;
		}
		$clean[] = array(
			'pregunta'  => $pregunta,
			'respuesta' => $respuesta,
		);
	}

	return wp_json_encode( array_slice( $clean, 0, 5 ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

/**
 * Lee una meta de artículo con default fallback.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key (sin prefijo).
 * @return mixed
 */
function gf_iapp_get_meta( $post_id, $key ) {
	$full_key = '_gf_' . ltrim( $key, '_gf_' );
	$schema   = gf_iapp_articulo_meta_schema();
	$value    = get_post_meta( $post_id, $full_key, true );
	if ( '' === $value && isset( $schema[ $full_key ]['default'] ) ) {
		return $schema[ $full_key ]['default'];
	}
	return $value;
}

/**
 * Lee las preguntas decodificadas.
 *
 * @param int $post_id Post ID.
 * @return array<int,array{pregunta:string,respuesta:string}>
 */
function gf_iapp_get_preguntas( $post_id ) {
	$raw = get_post_meta( $post_id, '_gf_preguntas', true );
	if ( empty( $raw ) ) {
		return array();
	}
	$decoded = json_decode( $raw, true );
	return is_array( $decoded ) ? $decoded : array();
}

// Registrar meta en init (después de CPT).
add_action( 'init', 'gf_iapp_register_article_meta', 12 );
