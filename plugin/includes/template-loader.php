<?php
/**
 * Template loader — sirve templates desde el plugin si el tema activo
 * no tiene su propia versión.
 *
 * Pattern estándar de WordPress:
 *   1. Revisa si el tema tiene un template override (template override).
 *   2. Si no, devuelve el template del plugin.
 *
 * Esto hace que el tema pueda sobreescribir single-gf_articulo.php
 * copiándolo a su carpeta raíz, pero por defecto el plugin es
 * autosuficiente.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Intercepta template_include para CPTs del plugin.
 *
 * @param string $template Template resuelto por WP.
 * @return string Template final.
 */
function gf_iapp_template_include( $template ) {
	// ── Single article ──
	if ( is_singular( 'gf_articulo' ) ) {
		$theme_template = locate_template( array( 'single-gf_articulo.php' ) );
		if ( $theme_template ) {
			return $theme_template;
		}
		$plugin_template = GF_IAPP_DIR . 'templates/single-gf_articulo.php';
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}
	}

	// ── Archive (listado de todos los artículos) ──
	if ( is_post_type_archive( 'gf_articulo' ) ) {
		$theme_template = locate_template( array( 'archive-gf_articulo.php' ) );
		if ( $theme_template ) {
			return $theme_template;
		}
		$plugin_template = GF_IAPP_DIR . 'templates/archive-gf_articulo.php';
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}
	}

	// ── Taxonomía "Sección" (gf_seccion) ──
	if ( is_tax( 'gf_seccion' ) ) {
		$theme_template = locate_template( array( 'taxonomy-gf_seccion.php' ) );
		if ( $theme_template ) {
			return $theme_template;
		}
		$plugin_template = GF_IAPP_DIR . 'templates/taxonomy-gf_seccion.php';
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}
	}

	return $template;
}
add_filter( 'template_include', 'gf_iapp_template_include', 99 );
