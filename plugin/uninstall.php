<?php
/**
 * Uninstall — IA en Primera Plana
 *
 * Se ejecuta SOLO cuando el usuario borra el plugin desde
 * WP Admin → Plugins → Delete. Desactivar NO dispara esto.
 *
 * Política: conservadora. No tocamos contenido del usuario.
 *   - NO borramos posts de gf_articulo ni gf_edicion.
 *   - NO borramos términos de gf_pilar ni gf_seccion.
 *   - NO borramos postmeta (sigue vinculado a los posts por si
 *     el usuario reinstala el plugin o migra el contenido).
 *   - SÍ borramos options/transients propios del plugin (hoy
 *     no hay, pero dejamos el hook listo para el futuro).
 *
 * Si el usuario algún día quiere wipe total, lo hacemos con
 * un botón explícito en settings. Borrado silencioso por
 * uninstall = receta para perder contenido.
 *
 * @package GF\IAPrimeraPlana
 */

// Seguridad: solo se ejecuta vía WP core al desinstalar.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * ─────────────────────────────────────────────────────────────
 *  Limpieza de options (futura)
 * ─────────────────────────────────────────────────────────────
 *  Cuando el plugin guarde options con prefijo `gf_iapp_*`,
 *  acá los borramos. Por ahora es defensivo.
 */
$gf_iapp_options = array(
	'gf_iapp_version',
	'gf_iapp_settings',
);

foreach ( $gf_iapp_options as $opt ) {
	delete_option( $opt );
	// Multisite-safe.
	if ( function_exists( 'delete_site_option' ) ) {
		delete_site_option( $opt );
	}
}

/*
 * ─────────────────────────────────────────────────────────────
 *  Limpieza de transients propios
 * ─────────────────────────────────────────────────────────────
 */
delete_transient( 'gf_iapp_last_ingest' );

/*
 * ─────────────────────────────────────────────────────────────
 *  Flush de rewrite rules
 * ─────────────────────────────────────────────────────────────
 *  Las reglas de rewrite de los CPTs del plugin quedan huérfanas
 *  después del uninstall. Las limpiamos para que WP regenere.
 */
if ( function_exists( 'flush_rewrite_rules' ) ) {
	flush_rewrite_rules( false );
}
