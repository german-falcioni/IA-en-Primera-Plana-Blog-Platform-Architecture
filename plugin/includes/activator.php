<?php
/**
 * Activación / desactivación de IA en Primera Plana.
 *
 * En activación:
 *   1. Registra CPTs y taxonomías (para que existan antes del flush).
 *   2. Siembra los 4 pilares canónicos si no existen todavía.
 *   3. Flush de rewrite rules para que las URLs bonitas funcionen de una.
 *
 * En desactivación:
 *   1. Flush rewrite rules (para limpiar las que dejamos).
 *   2. NO borramos datos — eso va en uninstall.php (que todavía no existe).
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Callback de register_activation_hook.
 *
 * @return void
 */
function gf_iapp_on_activate() {

	// 1. Registrar CPTs y taxonomías (necesario antes del flush).
	gf_iapp_register_cpts();
	gf_iapp_register_taxonomies();

	// 2. Sembrar pilares y secciones canónicos.
	gf_iapp_seed_pilares();
	gf_iapp_seed_secciones();

	// 3. Flush de rewrite rules.
	flush_rewrite_rules();
}

/**
 * Callback de register_deactivation_hook.
 *
 * @return void
 */
function gf_iapp_on_deactivate() {
	flush_rewrite_rules();
}

/**
 * Siembra los 4 pilares canónicos del blog.
 *
 * Idempotente: si el término ya existe (por slug) no lo toca.
 *
 * @return void
 */
function gf_iapp_seed_pilares() {
	$pilares = gf_iapp_get_pilares_canonicos();

	foreach ( $pilares as $slug => $nombre ) {
		if ( term_exists( $slug, 'gf_pilar' ) ) {
			continue;
		}
		wp_insert_term( $nombre, 'gf_pilar', array( 'slug' => $slug ) );
	}
}

/**
 * Siembra las 4 secciones canónicas del blog.
 *
 * Idempotente: si el término ya existe (por slug) no lo toca.
 *
 * @return void
 */
function gf_iapp_seed_secciones() {
	$secciones = gf_iapp_get_secciones_canonicas();

	foreach ( $secciones as $slug => $nombre ) {
		if ( term_exists( $slug, 'gf_seccion' ) ) {
			continue;
		}
		wp_insert_term( $nombre, 'gf_seccion', array( 'slug' => $slug ) );
	}
}
