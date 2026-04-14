<?php
/**
 * Enqueue de CSS + JS + fonts del frontend del blog.
 *
 * Solo se cargan en las vistas del plugin (single + archive de
 * gf_articulo) para no contaminar el resto del sitio (que usa el
 * tema germanfalcioni v23 con su propio CSS).
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ¿Estamos en una vista del plugin que necesita los assets del blog?
 *
 * @return bool
 */
function gf_iapp_is_blog_view() {
	return is_singular( 'gf_articulo' ) || is_post_type_archive( 'gf_articulo' );
}

/**
 * Enqueue de assets del frontend.
 *
 * @return void
 */
function gf_iapp_enqueue_frontend() {
	if ( ! gf_iapp_is_blog_view() ) {
		return;
	}

	// Google Fonts (Fraunces + Outfit).
	wp_enqueue_style(
		'gf-iapp-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;0,9..144,800;0,9..144,900;1,9..144,400;1,9..144,600;1,9..144,800&family=Outfit:wght@300;400;500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'gf-iapp-frontend',
		GF_IAPP_URL . 'assets/css/blog-frontend.css',
		array( 'gf-iapp-fonts' ),
		GF_IAPP_VERSION
	);

	// El switcher de nivel solo en single (en archive no hace nada).
	if ( is_singular( 'gf_articulo' ) ) {
		wp_enqueue_script(
			'gf-iapp-lectura',
			GF_IAPP_URL . 'assets/js/lectura-switcher.js',
			array(),
			GF_IAPP_VERSION,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'gf_iapp_enqueue_frontend' );
