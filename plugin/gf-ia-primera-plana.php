<?php
/**
 * Plugin Name:       IA en Primera Plana
 * Plugin URI:        https://germanfalcioni.com/blog
 * Description:       Blog editorial sobre IA aplicada, con estética de diario impreso y reescritura por niveles (Fácil / Normal / Experto). Feature plugin del sitio de Germán Falcioni.
 * Version:           0.9.5
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Germán Falcioni
 * Author URI:        https://germanfalcioni.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gf-ia-primera-plana
 * Domain Path:       /languages
 *
 * @package GF\IAPrimeraPlana
 */

// No direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * ─────────────────────────────────────────────────────────────
 *  Constantes base del plugin
 * ─────────────────────────────────────────────────────────────
 */
define( 'GF_IAPP_VERSION',  '0.9.5' );
define( 'GF_IAPP_FILE',     __FILE__ );
define( 'GF_IAPP_DIR',      plugin_dir_path( __FILE__ ) );
define( 'GF_IAPP_URL',      plugin_dir_url(  __FILE__ ) );
define( 'GF_IAPP_BASENAME', plugin_basename( __FILE__ ) );

// Prefijo único para CPTs, taxonomías, meta keys, options, nonces, etc.
// Mantener CORTO y estable: una vez publicado el plugin no se cambia.
define( 'GF_IAPP_PREFIX',   'gf_' );

/*
 * ─────────────────────────────────────────────────────────────
 *  Autoload de includes/
 * ─────────────────────────────────────────────────────────────
 *  El esqueleto caminante carga archivos planos. Cuando el plugin
 *  crezca pasamos a PSR-4 + Composer sin romper nada.
 */
// Defaults + helpers de opciones: cargar PRIMERO porque customizer.php
// y dynamic-css.php dependen de gf_iapp_defaults() / gf_iapp_opt_*.
require_once GF_IAPP_DIR . 'includes/settings-defaults.php';

require_once GF_IAPP_DIR . 'includes/cpt.php';
require_once GF_IAPP_DIR . 'includes/taxonomies.php';
require_once GF_IAPP_DIR . 'includes/meta.php';
require_once GF_IAPP_DIR . 'includes/yaml-mini.php';
require_once GF_IAPP_DIR . 'includes/markdown-mini.php';
require_once GF_IAPP_DIR . 'includes/parser.php';
require_once GF_IAPP_DIR . 'includes/ingest.php';
require_once GF_IAPP_DIR . 'includes/admin-ingest.php';
require_once GF_IAPP_DIR . 'includes/demo-article.php';
require_once GF_IAPP_DIR . 'includes/admin-menu.php';
require_once GF_IAPP_DIR . 'includes/enqueue.php';
require_once GF_IAPP_DIR . 'includes/template-loader.php';
require_once GF_IAPP_DIR . 'includes/activator.php';

// Customizer + CSS dinámico: se registran en hooks internos, pero
// necesitan los helpers de settings-defaults ya cargados.
require_once GF_IAPP_DIR . 'includes/customizer.php';
require_once GF_IAPP_DIR . 'includes/dynamic-css.php';
require_once GF_IAPP_DIR . 'includes/og-tags.php';

/*
 * ─────────────────────────────────────────────────────────────
 *  Hooks de arranque
 * ─────────────────────────────────────────────────────────────
 */

// Registrar CPTs y taxonomías en 'init' (es donde WP espera que ocurra).
add_action( 'init', 'gf_iapp_register_cpts',       10 );
add_action( 'init', 'gf_iapp_register_taxonomies', 11 );

// Activación / desactivación.
register_activation_hook(   GF_IAPP_FILE, 'gf_iapp_on_activate'   );
register_deactivation_hook( GF_IAPP_FILE, 'gf_iapp_on_deactivate' );
