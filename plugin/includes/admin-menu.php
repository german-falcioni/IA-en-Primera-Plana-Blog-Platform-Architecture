<?php
/**
 * Admin Menu unificado: "IA en Primera Plana".
 *
 * Todo lo del plugin vive bajo UN solo top-level menu.
 * Submenús (en orden):
 *
 *   1. Dashboard              → landing del plugin con accesos rápidos.
 *   2. Ediciones              → listado del CPT gf_edicion.
 *   3. Nueva edición          → editor del CPT gf_edicion.
 *   4. Artículos              → listado del CPT gf_articulo.
 *   5. Nuevo artículo         → editor del CPT gf_articulo.
 *   6. Pilares                → taxonomía gf_pilar.
 *   7. Secciones              → taxonomía gf_seccion.
 *   8. Cargar desde molde     → página de ingesta .md.
 *   9. Personalizar blog →    → atajo al Customizer, panel del plugin.
 *
 * Los CPTs tienen show_in_menu=false en cpt.php para NO aparecer sueltos
 * en el sidebar — así el menú queda limpio y todo ordenado bajo un paraguas.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Slug del top-level menu. Cambiarlo rompe links directos — no tocar
 * una vez publicado.
 */
if ( ! defined( 'GF_IAPP_MENU_SLUG' ) ) {
	define( 'GF_IAPP_MENU_SLUG', 'gf-iapp' );
}

/**
 * Registra el top-level menu del plugin + todos sus submenús.
 *
 * @return void
 */
function gf_iapp_register_admin_menu() {

	// ────────────────────────────────────────────────────────────
	//  Top-level: "IA en Primera Plana"
	// ────────────────────────────────────────────────────────────
	add_menu_page(
		__( 'IA en Primera Plana', 'gf-ia-primera-plana' ), // page title
		__( 'IA en Primera Plana', 'gf-ia-primera-plana' ), // menu title
		'edit_posts',
		GF_IAPP_MENU_SLUG,
		'gf_iapp_render_dashboard_page',
		'dashicons-welcome-widgets-menus',
		25 // posición: debajo de Comments (25), antes de Appearance (60).
	);

	// ────────────────────────────────────────────────────────────
	//  1. Dashboard (entry repetida para renombrar el primer submenú
	//     — si no, WP repite el texto del top-level ahí arriba).
	// ────────────────────────────────────────────────────────────
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Dashboard', 'gf-ia-primera-plana' ),
		__( 'Dashboard', 'gf-ia-primera-plana' ),
		'edit_posts',
		GF_IAPP_MENU_SLUG,
		'gf_iapp_render_dashboard_page'
	);

	// ────────────────────────────────────────────────────────────
	//  2-3. Ediciones
	// ────────────────────────────────────────────────────────────
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Ediciones', 'gf-ia-primera-plana' ),
		__( 'Ediciones', 'gf-ia-primera-plana' ),
		'edit_posts',
		'edit.php?post_type=gf_edicion'
	);
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Nueva edición', 'gf-ia-primera-plana' ),
		__( '↳ Nueva edición', 'gf-ia-primera-plana' ),
		'edit_posts',
		'post-new.php?post_type=gf_edicion'
	);

	// ────────────────────────────────────────────────────────────
	//  4-5. Artículos
	// ────────────────────────────────────────────────────────────
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Artículos', 'gf-ia-primera-plana' ),
		__( 'Artículos', 'gf-ia-primera-plana' ),
		'edit_posts',
		'edit.php?post_type=gf_articulo'
	);
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Nuevo artículo', 'gf-ia-primera-plana' ),
		__( '↳ Nuevo artículo', 'gf-ia-primera-plana' ),
		'edit_posts',
		'post-new.php?post_type=gf_articulo'
	);

	// ────────────────────────────────────────────────────────────
	//  6-7. Taxonomías
	// ────────────────────────────────────────────────────────────
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Pilares', 'gf-ia-primera-plana' ),
		__( 'Pilares', 'gf-ia-primera-plana' ),
		'manage_categories',
		'edit-tags.php?taxonomy=gf_pilar&post_type=gf_articulo'
	);
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Secciones', 'gf-ia-primera-plana' ),
		__( 'Secciones', 'gf-ia-primera-plana' ),
		'manage_categories',
		'edit-tags.php?taxonomy=gf_seccion&post_type=gf_articulo'
	);

	// ────────────────────────────────────────────────────────────
	//  8. Cargar desde molde (página custom)
	// ────────────────────────────────────────────────────────────
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Cargar desde molde', 'gf-ia-primera-plana' ),
		__( 'Cargar desde molde', 'gf-ia-primera-plana' ),
		'edit_posts',
		'gf-iapp-ingest',
		'gf_iapp_render_ingest_page'
	);

	// ────────────────────────────────────────────────────────────
	//  9. Personalizar blog (atajo al Customizer, con autofocus
	//     en el panel del plugin).
	// ────────────────────────────────────────────────────────────
	$customize_url = add_query_arg(
		array(
			'autofocus[panel]' => 'gf_iapp_blog',
			'return'           => rawurlencode( admin_url( 'admin.php?page=' . GF_IAPP_MENU_SLUG ) ),
		),
		admin_url( 'customize.php' )
	);
	add_submenu_page(
		GF_IAPP_MENU_SLUG,
		__( 'Personalizar blog', 'gf-ia-primera-plana' ),
		__( 'Personalizar blog →', 'gf-ia-primera-plana' ),
		'edit_theme_options',
		$customize_url
	);
}
add_action( 'admin_menu', 'gf_iapp_register_admin_menu' );

/**
 * Cuando el usuario está editando un gf_edicion o gf_articulo, WP por
 * default no resalta ningún menú (porque los CPTs tienen show_in_menu
 * = false). Forzamos el highlight al menú "IA en Primera Plana".
 *
 * @param string $parent_file El menú padre actual.
 * @return string
 */
function gf_iapp_parent_file( $parent_file ) {
	global $current_screen;

	if ( ! $current_screen ) {
		return $parent_file;
	}

	$cpts = array( 'gf_edicion', 'gf_articulo' );

	if ( in_array( $current_screen->post_type, $cpts, true ) ) {
		return GF_IAPP_MENU_SLUG;
	}

	return $parent_file;
}
add_filter( 'parent_file', 'gf_iapp_parent_file' );

/**
 * Idem para el submenu highlight cuando estás editando un CPT del plugin:
 * marcamos el submenú "Artículos" o "Ediciones" como activo.
 *
 * @param string $submenu_file El submenu activo actual.
 * @return string
 */
function gf_iapp_submenu_file( $submenu_file ) {
	global $current_screen;

	if ( ! $current_screen ) {
		return $submenu_file;
	}

	if ( 'gf_articulo' === $current_screen->post_type ) {
		return 'edit.php?post_type=gf_articulo';
	}
	if ( 'gf_edicion' === $current_screen->post_type ) {
		return 'edit.php?post_type=gf_edicion';
	}
	// Taxonomías del plugin.
	if ( isset( $current_screen->taxonomy ) ) {
		if ( 'gf_pilar' === $current_screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=gf_pilar&post_type=gf_articulo';
		}
		if ( 'gf_seccion' === $current_screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=gf_seccion&post_type=gf_articulo';
		}
	}

	return $submenu_file;
}
add_filter( 'submenu_file', 'gf_iapp_submenu_file' );

/**
 * Renderiza el Dashboard landing del plugin.
 *
 * Cards de acceso rápido + stats mínimas + guía de primeros pasos.
 *
 * @return void
 */
function gf_iapp_render_dashboard_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Permisos insuficientes.', 'gf-ia-primera-plana' ) );
	}

	// Stats rápidas.
	$count_ed = wp_count_posts( 'gf_edicion' );
	$count_ar = wp_count_posts( 'gf_articulo' );
	$pub_ed   = isset( $count_ed->publish ) ? (int) $count_ed->publish : 0;
	$draft_ed = isset( $count_ed->draft )   ? (int) $count_ed->draft   : 0;
	$pub_ar   = isset( $count_ar->publish ) ? (int) $count_ar->publish : 0;
	$draft_ar = isset( $count_ar->draft )   ? (int) $count_ar->draft   : 0;

	// URLs útiles.
	$url_new_ed    = admin_url( 'post-new.php?post_type=gf_edicion' );
	$url_new_ar    = admin_url( 'post-new.php?post_type=gf_articulo' );
	$url_list_ed   = admin_url( 'edit.php?post_type=gf_edicion' );
	$url_list_ar   = admin_url( 'edit.php?post_type=gf_articulo' );
	$url_ingest    = admin_url( 'admin.php?page=gf-iapp-ingest' );
	$url_pilares   = admin_url( 'edit-tags.php?taxonomy=gf_pilar&post_type=gf_articulo' );
	$url_secciones = admin_url( 'edit-tags.php?taxonomy=gf_seccion&post_type=gf_articulo' );
	$url_customize = add_query_arg(
		array(
			'autofocus[panel]' => 'gf_iapp_blog',
			'return'           => rawurlencode( admin_url( 'admin.php?page=' . GF_IAPP_MENU_SLUG ) ),
		),
		admin_url( 'customize.php' )
	);
	$url_archive = home_url( '/blog/articulos/' );

	// Estado del artículo de ejemplo (para mostrar el botón correcto).
	$demo_id       = function_exists( 'gf_iapp_get_demo_post_id' ) ? gf_iapp_get_demo_post_id() : 0;
	$demo_edit_url = $demo_id ? get_edit_post_link( $demo_id, 'raw' ) : '';
	$demo_view_url = $demo_id ? get_permalink( $demo_id ) : '';

	// Flash messages desde los handlers admin-post.
	$msg = isset( $_GET['gf_iapp_msg'] ) ? sanitize_key( wp_unslash( $_GET['gf_iapp_msg'] ) ) : '';

	?>
	<div class="wrap gf-iapp-dashboard">

		<?php
		// ─────────── Flash notices ───────────
		if ( 'demo_created' === $msg && $demo_id ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php esc_html_e( 'Artículo de ejemplo creado (como borrador). Ya podés previsualizarlo.', 'gf-ia-primera-plana' ); ?>
				<?php if ( $demo_view_url ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'preview', 'true', $demo_view_url ) ); ?>" target="_blank" rel="noopener" class="button button-small" style="margin-left:8px"><?php esc_html_e( 'Ver preview →', 'gf-ia-primera-plana' ); ?></a>
				<?php endif; ?>
			</p></div>
		<?php elseif ( 'demo_deleted' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Artículo de ejemplo eliminado.', 'gf-ia-primera-plana' ); ?></p></div>
		<?php elseif ( 'demo_not_found' === $msg ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'No había artículo de ejemplo para borrar.', 'gf-ia-primera-plana' ); ?></p></div>
		<?php elseif ( 'demo_error' === $msg ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'No se pudo crear el artículo de ejemplo.', 'gf-ia-primera-plana' ); ?></p></div>
		<?php endif; ?>

		<h1 style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
			<span class="dashicons dashicons-welcome-widgets-menus" style="font-size:28px;width:28px;height:28px"></span>
			<?php esc_html_e( 'IA en Primera Plana', 'gf-ia-primera-plana' ); ?>
			<span style="font-size:12px;color:#777;font-weight:400">v<?php echo esc_html( GF_IAPP_VERSION ); ?></span>
		</h1>
		<p class="description" style="max-width:780px;margin-bottom:24px">
			<?php esc_html_e( 'Panel de control del blog. Desde acá gestionás ediciones, artículos, taxonomías y el estilo visual del blog. Todo el plugin vive bajo este menú — no busques artículos o ediciones sueltos en el sidebar.', 'gf-ia-primera-plana' ); ?>
		</p>

		<!-- ─────────────────── Stats ─────────────────── -->
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:28px">

			<div class="card" style="padding:18px 20px;background:#fff;border:1px solid #dcdcde;border-radius:6px">
				<div style="font-size:12px;color:#777;text-transform:uppercase;letter-spacing:.06em"><?php esc_html_e( 'Ediciones', 'gf-ia-primera-plana' ); ?></div>
				<div style="font-size:28px;font-weight:600;line-height:1.2;margin-top:4px">
					<?php echo esc_html( $pub_ed ); ?>
					<?php if ( $draft_ed > 0 ) : ?>
						<span style="font-size:14px;color:#a2a2a2;font-weight:400"> · <?php echo esc_html( $draft_ed ); ?> <?php esc_html_e( 'borrador', 'gf-ia-primera-plana' ); ?></span>
					<?php endif; ?>
				</div>
				<a href="<?php echo esc_url( $url_list_ed ); ?>" style="font-size:12px"><?php esc_html_e( 'Ver todas →', 'gf-ia-primera-plana' ); ?></a>
			</div>

			<div class="card" style="padding:18px 20px;background:#fff;border:1px solid #dcdcde;border-radius:6px">
				<div style="font-size:12px;color:#777;text-transform:uppercase;letter-spacing:.06em"><?php esc_html_e( 'Artículos', 'gf-ia-primera-plana' ); ?></div>
				<div style="font-size:28px;font-weight:600;line-height:1.2;margin-top:4px">
					<?php echo esc_html( $pub_ar ); ?>
					<?php if ( $draft_ar > 0 ) : ?>
						<span style="font-size:14px;color:#a2a2a2;font-weight:400"> · <?php echo esc_html( $draft_ar ); ?> <?php esc_html_e( 'borrador', 'gf-ia-primera-plana' ); ?></span>
					<?php endif; ?>
				</div>
				<a href="<?php echo esc_url( $url_list_ar ); ?>" style="font-size:12px"><?php esc_html_e( 'Ver todos →', 'gf-ia-primera-plana' ); ?></a>
			</div>

			<div class="card" style="padding:18px 20px;background:#fff;border:1px solid #dcdcde;border-radius:6px">
				<div style="font-size:12px;color:#777;text-transform:uppercase;letter-spacing:.06em"><?php esc_html_e( 'Blog público', 'gf-ia-primera-plana' ); ?></div>
				<div style="font-size:14px;margin-top:6px;word-break:break-all"><?php echo esc_html( $url_archive ); ?></div>
				<a href="<?php echo esc_url( $url_archive ); ?>" target="_blank" rel="noopener" style="font-size:12px"><?php esc_html_e( 'Abrir →', 'gf-ia-primera-plana' ); ?></a>
			</div>

		</div>

		<!-- ─────────────────── Acciones rápidas ─────────────────── -->
		<h2><?php esc_html_e( 'Acciones rápidas', 'gf-ia-primera-plana' ); ?></h2>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-bottom:28px">

			<a href="<?php echo esc_url( $url_ingest ); ?>" class="button button-primary button-hero" style="text-align:center;text-decoration:none">
				<?php esc_html_e( '↑ Cargar artículo desde molde', 'gf-ia-primera-plana' ); ?>
			</a>

			<a href="<?php echo esc_url( $url_new_ar ); ?>" class="button button-secondary button-hero" style="text-align:center;text-decoration:none">
				<?php esc_html_e( '+ Nuevo artículo (editor)', 'gf-ia-primera-plana' ); ?>
			</a>

			<a href="<?php echo esc_url( $url_new_ed ); ?>" class="button button-secondary button-hero" style="text-align:center;text-decoration:none">
				<?php esc_html_e( '+ Nueva edición', 'gf-ia-primera-plana' ); ?>
			</a>

			<a href="<?php echo esc_url( $url_customize ); ?>" class="button button-secondary button-hero" style="text-align:center;text-decoration:none">
				<?php esc_html_e( '🎨 Personalizar blog', 'gf-ia-primera-plana' ); ?>
			</a>

		</div>

		<!-- ─────────────────── Artículo de ejemplo ─────────────────── -->
		<h2><?php esc_html_e( 'Previsualizar el blog sin artículos reales', 'gf-ia-primera-plana' ); ?></h2>
		<p class="description" style="max-width:780px">
			<?php esc_html_e( 'Si todavía no escribiste ningún artículo real, podés crear uno de ejemplo (se guarda como borrador, no aparece en el archivo público). Tiene todos los campos llenos — dek, TL;DR, 3 bodies, pull quote, 3 preguntas — para que puedas ajustar colores y tipografía sobre algo visualmente representativo.', 'gf-ia-primera-plana' ); ?>
		</p>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:18px 20px;margin:12px 0 28px;max-width:780px">

			<?php if ( ! $demo_id ) : ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
					<?php wp_nonce_field( 'gf_iapp_create_demo' ); ?>
					<input type="hidden" name="action" value="gf_iapp_create_demo">
					<p style="margin:0 0 12px"><strong><?php esc_html_e( 'Todavía no hay artículo de ejemplo.', 'gf-ia-primera-plana' ); ?></strong></p>
					<button type="submit" class="button button-primary button-large">
						<?php esc_html_e( '↓ Crear artículo de ejemplo', 'gf-ia-primera-plana' ); ?>
					</button>
					<span class="description" style="margin-left:10px"><?php esc_html_e( '(se crea como borrador, podés borrarlo con un click)', 'gf-ia-primera-plana' ); ?></span>
				</form>

			<?php else : ?>

				<p style="margin:0 0 12px">
					<strong><?php esc_html_e( 'Artículo de ejemplo activo.', 'gf-ia-primera-plana' ); ?></strong>
					<span class="description"><?php esc_html_e( 'Está guardado como borrador — solo vos lo ves en preview.', 'gf-ia-primera-plana' ); ?></span>
				</p>

				<p style="margin:0 0 12px">
					<?php if ( $demo_view_url ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'preview', 'true', $demo_view_url ) ); ?>" target="_blank" rel="noopener" class="button button-primary">
							<?php esc_html_e( '👁 Ver preview del artículo', 'gf-ia-primera-plana' ); ?>
						</a>
					<?php endif; ?>
					<?php if ( $demo_edit_url ) : ?>
						<a href="<?php echo esc_url( $demo_edit_url ); ?>" class="button">
							<?php esc_html_e( 'Editar en WP', 'gf-ia-primera-plana' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $url_archive ); ?>" target="_blank" rel="noopener" class="button">
						<?php esc_html_e( 'Ver archivo público', 'gf-ia-primera-plana' ); ?>
					</a>
				</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0" onsubmit="return confirm('¿Borrar el artículo de ejemplo? Esta acción es irreversible.');">
					<?php wp_nonce_field( 'gf_iapp_delete_demo' ); ?>
					<input type="hidden" name="action" value="gf_iapp_delete_demo">
					<button type="submit" class="button button-link-delete" style="padding:0">
						<?php esc_html_e( '🗑 Borrar artículo de ejemplo', 'gf-ia-primera-plana' ); ?>
					</button>
				</form>

			<?php endif; ?>
		</div>

		<!-- ─────────────────── Guía primeros pasos ─────────────────── -->
		<h2><?php esc_html_e( 'Primeros pasos', 'gf-ia-primera-plana' ); ?></h2>
		<ol style="max-width:780px;padding-left:22px;line-height:1.7">
			<li><?php esc_html_e( 'Ajustá el estilo visual en "Personalizar blog" (colores, tipografía, textos). Los valores por defecto ya replican el prototipo aprobado.', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Creá una edición en "Nueva edición" (es el contenedor temporal de cada emisión del diario).', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Cargá artículos con "Cargar desde molde" (un .md con frontmatter YAML y los 3 bodies) — o con "Nuevo artículo" en el editor.', 'gf-ia-primera-plana' ); ?></li>
			<li><?php printf(
				/* translators: %s: archive URL */
				esc_html__( 'Compartí el archivo público: %s', 'gf-ia-primera-plana' ),
				'<code>' . esc_html( $url_archive ) . '</code>'
			); ?></li>
		</ol>

		<!-- ─────────────────── Taxonomías ─────────────────── -->
		<h2><?php esc_html_e( 'Taxonomías', 'gf-ia-primera-plana' ); ?></h2>
		<p>
			<a href="<?php echo esc_url( $url_pilares ); ?>" class="button"><?php esc_html_e( 'Pilares', 'gf-ia-primera-plana' ); ?></a>
			<a href="<?php echo esc_url( $url_secciones ); ?>" class="button"><?php esc_html_e( 'Secciones', 'gf-ia-primera-plana' ); ?></a>
		</p>

	</div>
	<?php
}
