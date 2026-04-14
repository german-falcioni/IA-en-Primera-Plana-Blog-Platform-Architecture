<?php
/**
 * Taxonomías de IA en Primera Plana.
 *
 * Tres taxonomías, todas atadas a gf_articulo:
 *
 *   - gf_pilar    → jerárquica (como categorías). 4 pilares fijos:
 *                   historia-fundamentos, analisis, metodo-cafe, ia-aplicada.
 *                   Los términos se siembran en activación.
 *
 *   - gf_seccion  → jerárquica también. Sub-temas de cada pilar, más
 *                   orgánicos (ej. "Semana de Claude", "Casos pyme").
 *                   El usuario los crea a mano o por YAML.
 *
 *   - gf_nivel    → NO se expone al usuario como taxonomía visible.
 *                   Es un campo meta del artículo (nivel_default: facil/
 *                   normal/experto). Lo dejamos fuera por ahora —
 *                   lo implementamos como post_meta en el Step de ingesta.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra las taxonomías del plugin.
 *
 * @return void
 */
function gf_iapp_register_taxonomies() {

	/*
	 * ─────────────────────────────────────────────
	 *  Taxonomía: gf_pilar
	 * ─────────────────────────────────────────────
	 */
	$pilar_labels = array(
		'name'              => _x( 'Pilares', 'taxonomy general name',  'gf-ia-primera-plana' ),
		'singular_name'     => _x( 'Pilar',   'taxonomy singular name', 'gf-ia-primera-plana' ),
		'search_items'      => __( 'Buscar pilares',      'gf-ia-primera-plana' ),
		'all_items'         => __( 'Todos los pilares',   'gf-ia-primera-plana' ),
		'parent_item'       => __( 'Pilar padre',         'gf-ia-primera-plana' ),
		'parent_item_colon' => __( 'Pilar padre:',        'gf-ia-primera-plana' ),
		'edit_item'         => __( 'Editar pilar',        'gf-ia-primera-plana' ),
		'update_item'       => __( 'Actualizar pilar',    'gf-ia-primera-plana' ),
		'add_new_item'      => __( 'Agregar nuevo pilar', 'gf-ia-primera-plana' ),
		'new_item_name'     => __( 'Nombre del nuevo pilar', 'gf-ia-primera-plana' ),
		'menu_name'         => __( 'Pilares', 'gf-ia-primera-plana' ),
	);

	register_taxonomy(
		'gf_pilar',
		array( 'gf_articulo' ),
		array(
			'labels'            => $pilar_labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => 'blog/pilar',
				'with_front' => false,
			),
		)
	);

	/*
	 * ─────────────────────────────────────────────
	 *  Taxonomía: gf_seccion
	 * ─────────────────────────────────────────────
	 */
	$seccion_labels = array(
		'name'              => _x( 'Secciones', 'taxonomy general name',  'gf-ia-primera-plana' ),
		'singular_name'     => _x( 'Sección',   'taxonomy singular name', 'gf-ia-primera-plana' ),
		'search_items'      => __( 'Buscar secciones',      'gf-ia-primera-plana' ),
		'all_items'         => __( 'Todas las secciones',   'gf-ia-primera-plana' ),
		'parent_item'       => __( 'Sección padre',         'gf-ia-primera-plana' ),
		'parent_item_colon' => __( 'Sección padre:',        'gf-ia-primera-plana' ),
		'edit_item'         => __( 'Editar sección',        'gf-ia-primera-plana' ),
		'update_item'       => __( 'Actualizar sección',    'gf-ia-primera-plana' ),
		'add_new_item'      => __( 'Agregar nueva sección', 'gf-ia-primera-plana' ),
		'new_item_name'     => __( 'Nombre de la nueva sección', 'gf-ia-primera-plana' ),
		'menu_name'         => __( 'Secciones', 'gf-ia-primera-plana' ),
	);

	register_taxonomy(
		'gf_seccion',
		array( 'gf_articulo' ),
		array(
			'labels'            => $seccion_labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => 'blog/seccion',
				'with_front' => false,
			),
		)
	);
}

/**
 * Devuelve los 4 pilares canónicos (slug → nombre humano).
 *
 * Esta lista es la ÚNICA fuente de verdad para el código PHP.
 * Debe coincidir exactamente con lo que dice el brief y el MOLDE-articulo.
 *
 * @return array<string,string>
 */
function gf_iapp_get_pilares_canonicos() {
	return array(
		'historia-fundamentos' => __( 'Historia y Fundamentos', 'gf-ia-primera-plana' ),
		'analisis'             => __( 'IA en el panorama',      'gf-ia-primera-plana' ),
		'metodo-cafe'          => __( 'Método CAFÉ',            'gf-ia-primera-plana' ),
		'ia-aplicada'          => __( 'IA Aplicada',            'gf-ia-primera-plana' ),
	);
}

/**
 * Devuelve las 4 secciones canónicas (slug → nombre humano).
 *
 * Mismo criterio que los pilares: única fuente de verdad. Alineado
 * con lo que dice MOLDE-articulo.md líneas 48-54.
 *
 * @return array<string,string>
 */
function gf_iapp_get_secciones_canonicas() {
	return array(
		'primera-plana' => __( 'Primera Plana',   'gf-ia-primera-plana' ),
		'analisis'      => __( 'Análisis',        'gf-ia-primera-plana' ),
		'guia-practica' => __( 'Guía Práctica',   'gf-ia-primera-plana' ),
		'breves'        => __( 'Breves',          'gf-ia-primera-plana' ),
	);
}
