<?php
/**
 * Custom Post Types de IA en Primera Plana.
 *
 * Dos CPTs:
 *   - gf_edicion  → la edición del diario (contenedor temporal, #0001, #0002…).
 *   - gf_articulo → el artículo individual (pertenece a una edición, #0100+).
 *
 * Los slugs de URL pública están pensados para que un lector vea:
 *   /blog/edicion/0001/
 *   /blog/articulo/contexto-es-el-motor/
 *
 * Si el día de mañana el usuario cambia las rewrite rules, los SLUGS
 * INTERNOS (gf_edicion / gf_articulo) no se tocan — solo cambia el
 * 'slug' del rewrite array.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra los dos Custom Post Types del plugin.
 *
 * @return void
 */
function gf_iapp_register_cpts() {

	/*
	 * ─────────────────────────────────────────────
	 *  CPT: gf_edicion — La edición del diario
	 * ─────────────────────────────────────────────
	 */
	$edicion_labels = array(
		'name'               => _x( 'Ediciones',  'post type general name', 'gf-ia-primera-plana' ),
		'singular_name'      => _x( 'Edición',    'post type singular name', 'gf-ia-primera-plana' ),
		'menu_name'          => _x( 'Ediciones',  'admin menu',              'gf-ia-primera-plana' ),
		'name_admin_bar'     => _x( 'Edición',    'add new on admin bar',    'gf-ia-primera-plana' ),
		'add_new'            => __( 'Nueva edición',        'gf-ia-primera-plana' ),
		'add_new_item'       => __( 'Agregar nueva edición','gf-ia-primera-plana' ),
		'new_item'           => __( 'Nueva edición',        'gf-ia-primera-plana' ),
		'edit_item'          => __( 'Editar edición',       'gf-ia-primera-plana' ),
		'view_item'          => __( 'Ver edición',          'gf-ia-primera-plana' ),
		'all_items'          => __( 'Todas las ediciones',  'gf-ia-primera-plana' ),
		'search_items'       => __( 'Buscar ediciones',     'gf-ia-primera-plana' ),
		'not_found'          => __( 'No hay ediciones todavía.', 'gf-ia-primera-plana' ),
		'not_found_in_trash' => __( 'No hay ediciones en la papelera.', 'gf-ia-primera-plana' ),
	);

	$edicion_args = array(
		'labels'             => $edicion_labels,
		'description'        => __( 'Edición del blog IA en Primera Plana (contenedor temporal de artículos).', 'gf-ia-primera-plana' ),
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'             => true,
		// Ocultamos del top-level: se expone como submenú de "IA en Primera Plana".
		'show_in_menu'        => false,
		'show_in_admin_bar'   => true,
		'show_in_rest'       => true, // Necesario para el editor de bloques.
		'query_var'          => true,
		'rewrite'            => array(
			'slug'       => 'blog/edicion',
			'with_front' => false,
		),
		'capability_type'    => 'post',
		'has_archive'        => 'blog/ediciones',
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-calendar-alt',
		'supports'           => array(
			'title',
			'editor',
			'thumbnail',
			'excerpt',
			'custom-fields',
			'revisions',
		),
	);

	register_post_type( 'gf_edicion', $edicion_args );

	/*
	 * ─────────────────────────────────────────────
	 *  CPT: gf_articulo — El artículo individual
	 * ─────────────────────────────────────────────
	 */
	$articulo_labels = array(
		'name'               => _x( 'Artículos', 'post type general name', 'gf-ia-primera-plana' ),
		'singular_name'      => _x( 'Artículo',  'post type singular name', 'gf-ia-primera-plana' ),
		'menu_name'          => _x( 'Artículos', 'admin menu',              'gf-ia-primera-plana' ),
		'name_admin_bar'     => _x( 'Artículo',  'add new on admin bar',    'gf-ia-primera-plana' ),
		'add_new'            => __( 'Nuevo artículo',        'gf-ia-primera-plana' ),
		'add_new_item'       => __( 'Agregar nuevo artículo','gf-ia-primera-plana' ),
		'new_item'           => __( 'Nuevo artículo',        'gf-ia-primera-plana' ),
		'edit_item'          => __( 'Editar artículo',       'gf-ia-primera-plana' ),
		'view_item'          => __( 'Ver artículo',          'gf-ia-primera-plana' ),
		'all_items'          => __( 'Todos los artículos',   'gf-ia-primera-plana' ),
		'search_items'       => __( 'Buscar artículos',      'gf-ia-primera-plana' ),
		'not_found'          => __( 'No hay artículos todavía.', 'gf-ia-primera-plana' ),
		'not_found_in_trash' => __( 'No hay artículos en la papelera.', 'gf-ia-primera-plana' ),
	);

	$articulo_args = array(
		'labels'             => $articulo_labels,
		'description'        => __( 'Artículo editorial del blog IA en Primera Plana, con soporte para reescritura en 3 niveles.', 'gf-ia-primera-plana' ),
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'             => true,
		// Ocultamos del top-level: se expone como submenú de "IA en Primera Plana".
		'show_in_menu'        => false,
		'show_in_admin_bar'   => true,
		'show_in_rest'       => true,
		'query_var'          => true,
		'rewrite'            => array(
			'slug'       => 'blog/articulo',
			'with_front' => false,
		),
		'capability_type'    => 'post',
		'has_archive'        => 'blog/articulos',
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-media-document',
		'supports'           => array(
			'title',
			'editor',     // Body NORMAL va en editor; FÁCIL y EXPERTO en meta.
			'thumbnail',
			'excerpt',    // Usado para el dek / bajada.
			'custom-fields',
			'revisions',
			'author',
		),
	);

	register_post_type( 'gf_articulo', $articulo_args );
}
