<?php
/**
 * Admin: página "Cargar artículo".
 *
 * Modo A de ingesta: el usuario sube un archivo .md con el molde,
 * el plugin lo parsea y crea/actualiza el CPT gf_articulo.
 *
 * Flow:
 *   1. Form multipart con input file .md + nonce.
 *   2. Validar upload (MIME, tamaño < 2MB, extensión).
 *   3. Leer contenido → gf_iapp_parse_molde() → gf_iapp_ingest().
 *   4. Mostrar resultado con link al post y acciones.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * El registro del submenú "Cargar desde molde" ahora vive en
 * includes/admin-menu.php, dentro del top-level unificado del plugin.
 * Este archivo solo expone el renderer y el handler del upload.
 */

/**
 * Renderiza la página de ingesta.
 *
 * @return void
 */
function gf_iapp_render_ingest_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Permisos insuficientes.', 'gf-ia-primera-plana' ) );
	}

	$result = null;
	$error  = null;

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$result_or_error = gf_iapp_handle_ingest_upload();
		if ( is_wp_error( $result_or_error ) ) {
			$error = $result_or_error;
		} else {
			$result = $result_or_error;
		}
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Cargar artículo desde molde', 'gf-ia-primera-plana' ); ?></h1>
		<p class="description" style="max-width:720px">
			<?php esc_html_e( 'Subí el archivo .md generado por la tarea programada o escrito a mano. El parser acepta ambos formatos (bodies con <!-- BODY:FÁCIL --> o con ## [versión] FÁCIL) y autocompleta campos faltantes. Si ya existe un artículo con el mismo número, lo actualiza.', 'gf-ia-primera-plana' ); ?>
		</p>

		<?php if ( $error ) : ?>
			<div class="notice notice-error">
				<p><strong><?php esc_html_e( 'Error:', 'gf-ia-primera-plana' ); ?></strong> <?php echo esc_html( $error->get_error_message() ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( $result ) : ?>
			<div class="notice notice-success">
				<p>
					<strong>
						<?php
						switch ( $result['action'] ) {
							case 'created':
								esc_html_e( 'Artículo creado.', 'gf-ia-primera-plana' );
								break;
							case 'updated':
								esc_html_e( 'Artículo actualizado.', 'gf-ia-primera-plana' );
								break;
							case 'unchanged':
								esc_html_e( 'Sin cambios — el archivo coincide byte a byte con el último importado.', 'gf-ia-primera-plana' );
								break;
						}
						?>
					</strong>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $result['post_id'] ) ); ?>">
						<?php esc_html_e( 'Editar en WP', 'gf-ia-primera-plana' ); ?>
					</a>
					<a class="button" target="_blank" href="<?php echo esc_url( $result['permalink'] ); ?>">
						<?php esc_html_e( 'Ver publicado →', 'gf-ia-primera-plana' ); ?>
					</a>
				</p>
			</div>
			<?php if ( ! empty( $result['warnings'] ) ) : ?>
				<div class="notice notice-warning" style="border-left-color:#dba617">
					<p><strong><?php esc_html_e( 'Campos auto-inferidos:', 'gf-ia-primera-plana' ); ?></strong></p>
					<ul style="list-style:disc;padding-left:20px;margin:4px 0 12px">
						<?php foreach ( $result['warnings'] as $w ) : ?>
							<li><?php echo esc_html( $w ); ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="description" style="margin-bottom:8px">
						<?php esc_html_e( 'Estos valores se completaron automáticamente. Podés editarlos en el artículo si necesitás ajustar algo.', 'gf-ia-primera-plana' ); ?>
					</p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<form method="post" enctype="multipart/form-data" style="max-width:720px;margin-top:24px">
			<?php wp_nonce_field( 'gf_iapp_ingest', 'gf_iapp_ingest_nonce' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gf_molde_file"><?php esc_html_e( 'Archivo del molde (.md)', 'gf-ia-primera-plana' ); ?></label></th>
					<td>
						<input type="file" id="gf_molde_file" name="gf_molde_file" accept=".md,.markdown,text/markdown,text/plain" required>
						<p class="description">
							<?php esc_html_e( 'Debe tener frontmatter YAML entre --- y los 3 cuerpos (FÁCIL, NORMAL, EXPERTO). Acepta el formato de la tarea programada directamente.', 'gf-ia-primera-plana' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary button-large">
					<?php esc_html_e( 'Parsear y cargar', 'gf-ia-primera-plana' ); ?>
				</button>
			</p>
		</form>

		<h2 style="margin-top:48px"><?php esc_html_e( '¿Qué hace el parser?', 'gf-ia-primera-plana' ); ?></h2>
		<ul style="list-style:disc;padding-left:20px;max-width:720px">
			<li><?php esc_html_e( 'Acepta dos formatos: el del plugin (<!-- BODY:FÁCIL -->) y el de la tarea programada (## [versión] FÁCIL).', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Auto-infiere campos faltantes: título del H1, dek del H2, TL;DR de los bullets, slug del título, pilar y sección de la categoría editorial.', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Calcula automáticamente el tiempo de lectura si no viene en el frontmatter.', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'El pilar debe ser uno de los 4 canónicos (historia-fundamentos, analisis, metodo-cafe, ia-aplicada).', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'La sección debe ser una de las 4 canónicas (primera-plana, analisis, guia-practica, breves).', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Los 3 cuerpos (FÁCIL, NORMAL, EXPERTO) son obligatorios en ambos formatos.', 'gf-ia-primera-plana' ); ?></li>
			<li><?php esc_html_e( 'Ingesta idempotente: si subís el mismo archivo dos veces, no duplica nada.', 'gf-ia-primera-plana' ); ?></li>
		</ul>
	</div>
	<?php
}

/**
 * Procesa el upload POST, devuelve resultado o WP_Error.
 *
 * @return array|WP_Error
 */
function gf_iapp_handle_ingest_upload() {
	// Nonce check.
	if ( ! isset( $_POST['gf_iapp_ingest_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['gf_iapp_ingest_nonce'] ), 'gf_iapp_ingest' ) ) {
		return new \WP_Error( 'gf_iapp_bad_nonce', __( 'Nonce inválido. Recargá la página y volvé a intentar.', 'gf-ia-primera-plana' ) );
	}

	if ( ! current_user_can( 'edit_posts' ) ) {
		return new \WP_Error( 'gf_iapp_no_cap', __( 'Sin permisos para crear artículos.', 'gf-ia-primera-plana' ) );
	}

	if ( empty( $_FILES['gf_molde_file'] ) || ! isset( $_FILES['gf_molde_file']['error'] ) ) {
		return new \WP_Error( 'gf_iapp_no_file', __( 'No se recibió ningún archivo.', 'gf-ia-primera-plana' ) );
	}

	$file = $_FILES['gf_molde_file'];

	if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
		return new \WP_Error( 'gf_iapp_upload_error', __( 'Error al subir el archivo. Probá con uno más chico.', 'gf-ia-primera-plana' ) );
	}

	// Tamaño < 2MB.
	if ( (int) $file['size'] > 2 * 1024 * 1024 ) {
		return new \WP_Error( 'gf_iapp_too_big', __( 'Archivo demasiado grande (máx 2MB).', 'gf-ia-primera-plana' ) );
	}

	// Extensión.
	$name = isset( $file['name'] ) ? sanitize_file_name( $file['name'] ) : 'molde.md';
	$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, array( 'md', 'markdown', 'txt' ), true ) ) {
		return new \WP_Error( 'gf_iapp_bad_ext', __( 'Extensión inválida. Usá .md o .markdown.', 'gf-ia-primera-plana' ) );
	}

	// Leer contenido.
	$contents = file_get_contents( $file['tmp_name'] );
	if ( false === $contents ) {
		return new \WP_Error( 'gf_iapp_read_fail', __( 'No se pudo leer el archivo.', 'gf-ia-primera-plana' ) );
	}

	// Parsear.
	$parsed = gf_iapp_parse_molde( $contents );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	// Ingestar.
	$result = gf_iapp_ingest( $parsed );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	// Guardar nombre de archivo original.
	update_post_meta( $result['post_id'], '_gf_source_filename', sanitize_file_name( $name ) );

	return $result;
}
