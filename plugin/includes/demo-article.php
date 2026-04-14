<?php
/**
 * Demo article seeder.
 *
 * Crea (o borra) un artículo de ejemplo con TODOS los campos llenos
 * para que Germán pueda previsualizar el template sin haber escrito
 * el primer artículo real. Se maneja como "draft" por default para
 * no ensuciar la home ni los feeds, y se marca con la meta
 * `_gf_is_demo = 1` así siempre lo podemos identificar y borrar
 * con un click.
 *
 * Handlers:
 *   - gf_iapp_handle_create_demo()  → admin-post hook gf_iapp_create_demo
 *   - gf_iapp_handle_delete_demo()  → admin-post hook gf_iapp_delete_demo
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Devuelve el post_id del artículo demo si existe, 0 si no.
 *
 * @return int
 */
function gf_iapp_get_demo_post_id() {
	$q = new WP_Query(
		array(
			'post_type'      => 'gf_articulo',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				array(
					'key'     => '_gf_is_demo',
					'value'   => '1',
					'compare' => '=',
				),
			),
			'no_found_rows'  => true,
		)
	);
	if ( ! empty( $q->posts ) ) {
		return (int) $q->posts[0];
	}
	return 0;
}

/**
 * Crea el artículo demo (o devuelve el existente). Publica como DRAFT
 * para que no aparezca en listados públicos — pero el usuario puede
 * previsualizarlo con "Ver publicado" desde el editor o cambiarlo a
 * Publicado si quiere verlo en el archivo público.
 *
 * @return int|WP_Error Post ID del demo, o WP_Error si algo falla.
 */
function gf_iapp_create_demo_article() {

	$existing = gf_iapp_get_demo_post_id();
	if ( $existing ) {
		return $existing;
	}

	// ── Contenido NORMAL (body principal del editor) ──────────
	$body_normal = <<<'HTML'
<p>Este es el artículo <strong>de ejemplo</strong> que el plugin genera para que puedas ver cómo se ven las cosas antes de escribir el primer artículo real. Todo lo que ves acá es placeholder editable: podés eliminarlo con un click desde el Dashboard.</p>

<h2>Un subtítulo para probar los H2</h2>
<p>Las <em>itálicas</em>, las <strong>negritas</strong> y los <a href="#">links</a> deberían verse con la tipografía y colores que configuraste en el Customizer. Si algo no te cierra visualmente, andá a <em>Personalizar blog</em> y ajustalo — los cambios se ven en vivo sobre este mismo artículo.</p>

<blockquote><p>Una cita en el medio del texto sirve para probar el estilo de blockquote, que en el prototipo original venía con una barra lateral en color de acento y tipografía serif más grande.</p></blockquote>

<h3>Un H3 más chico</h3>
<p>Las listas también viven en el prototipo. Por ejemplo, tres ideas para que no quede plano:</p>
<ul>
<li>Primera idea para mostrar la viñeta.</li>
<li>Segunda idea, así se ven dos renglones seguidos y podés medir el interlineado.</li>
<li>Tercera idea, para cerrar el trío que tanto nos gusta.</li>
</ul>

<p>Un último párrafo para probar el final del body. Cuando crees un artículo real, acá iría el cierre, una recomendación o una pregunta para el lector.</p>
HTML;

	$body_facil = <<<'HTML'
<p>Este es el <strong>nivel fácil</strong>. Acá va la versión más simple del texto, pensada para alguien que recién llega al tema. Frases cortas, cero jerga, ejemplos cotidianos.</p>
<p>Si cambiás el switcher de nivel en el artículo, deberías ver este texto en lugar del normal.</p>
HTML;

	$body_experto = <<<'HTML'
<p>Este es el <strong>nivel experto</strong>. Acá va la versión con mayor densidad técnica, referencias, matices y supuestos que no se explican — asume que quien lee ya conoce el tema.</p>
<p>El switcher debería permitirte alternar entre los tres niveles en vivo sin recargar la página.</p>
HTML;

	$tldr = 'Este es el TL;DR de un párrafo. Resume la idea central del artículo en pocas líneas, para que quien tenga prisa se lleve algo aunque no siga leyendo. Acá va tu mensaje principal, sin adornos.';

	$pull_quote = 'Una frase destacable del texto que merece romper el ritmo de lectura y quedar grabada.';

	$preguntas = array(
		array(
			'pregunta'  => '¿Para qué sirve un artículo de ejemplo?',
			'respuesta' => 'Para previsualizar el template completo con todos los bloques renderizados, antes de escribir el primer artículo real. Así podés calibrar colores, tipografía, espacios y textos del Customizer sobre algo visualmente representativo.',
		),
		array(
			'pregunta'  => '¿Se puede borrar después?',
			'respuesta' => 'Sí. Desde el Dashboard del plugin tenés un botón "Borrar artículo de ejemplo" que lo elimina limpiamente (incluyendo sus metadatos). Además, el demo viene como borrador por default, así que nunca aparece en el archivo público a menos que vos lo publiques.',
		),
		array(
			'pregunta'  => '¿Puedo modificarlo mientras tanto?',
			'respuesta' => 'Absolutamente. Es un post normal en WP, podés editarlo, cambiarle el título, los bodies, las preguntas, la imagen destacada. Lo único que lo distingue de un artículo normal es la meta interna _gf_is_demo = 1, que el botón usa para identificarlo y borrarlo.',
		),
	);

	// ── Crear el post ─────────────────────────────────────────
	$post_id = wp_insert_post(
		array(
			'post_type'    => 'gf_articulo',
			'post_status'  => 'draft',
			'post_title'   => 'Artículo de ejemplo — previsualización del template',
			'post_content' => $body_normal,
			'post_excerpt' => 'Un artículo demo con todos los campos llenos para que puedas ver cómo se ve el blog antes de escribir el primero real.',
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	// ── Meta del artículo ─────────────────────────────────────
	update_post_meta( $post_id, '_gf_is_demo',              '1' );
	update_post_meta( $post_id, '_gf_numero',               '0000' );
	update_post_meta( $post_id, '_gf_dek',                  'Un artículo demo con todos los campos llenos para que puedas ver cómo se ve el blog antes de escribir el primero real.' );
	update_post_meta( $post_id, '_gf_nivel_default',        'normal' );
	update_post_meta( $post_id, '_gf_tiempo_lectura_min',   5 );
	update_post_meta( $post_id, '_gf_tldr',                 $tldr );
	update_post_meta( $post_id, '_gf_pull_quote',           $pull_quote );
	update_post_meta( $post_id, '_gf_body_facil_html',      $body_facil );
	update_post_meta( $post_id, '_gf_body_experto_html',    $body_experto );
	update_post_meta( $post_id, '_gf_preguntas',            wp_json_encode( $preguntas ) );
	update_post_meta( $post_id, '_gf_imagen_caption',       'Imagen de prueba — reemplazable desde el editor.' );
	update_post_meta( $post_id, '_gf_prompt_imagen',        'Ilustración editorial estilo diario impreso de un artículo sobre IA.' );

	// ── Taxonomías ────────────────────────────────────────────
	// Intentamos asignar términos si existen; si no, los creamos.
	$pilar_term   = term_exists( 'ia-aplicada', 'gf_pilar' );
	if ( ! $pilar_term ) {
		$pilar_term = wp_insert_term( 'IA Aplicada', 'gf_pilar', array( 'slug' => 'ia-aplicada' ) );
	}
	if ( ! is_wp_error( $pilar_term ) && isset( $pilar_term['term_id'] ) ) {
		wp_set_object_terms( $post_id, array( (int) $pilar_term['term_id'] ), 'gf_pilar', false );
	}

	$seccion_term = term_exists( 'primera-plana', 'gf_seccion' );
	if ( ! $seccion_term ) {
		$seccion_term = wp_insert_term( 'Primera Plana', 'gf_seccion', array( 'slug' => 'primera-plana' ) );
	}
	if ( ! is_wp_error( $seccion_term ) && isset( $seccion_term['term_id'] ) ) {
		wp_set_object_terms( $post_id, array( (int) $seccion_term['term_id'] ), 'gf_seccion', false );
	}

	return $post_id;
}

/**
 * Borra el artículo demo + sus metadatos. Idempotente.
 *
 * @return bool True si se borró, false si no existía.
 */
function gf_iapp_delete_demo_article() {
	$demo_id = gf_iapp_get_demo_post_id();
	if ( ! $demo_id ) {
		return false;
	}
	// force delete = true → skip trash, así no queda colgado.
	return (bool) wp_delete_post( $demo_id, true );
}

/**
 * Handler admin-post: crear demo.
 *
 * @return void
 */
function gf_iapp_handle_create_demo() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Permisos insuficientes.', 'gf-ia-primera-plana' ) );
	}
	check_admin_referer( 'gf_iapp_create_demo' );

	$result = gf_iapp_create_demo_article();

	$redirect = admin_url( 'admin.php?page=' . GF_IAPP_MENU_SLUG );

	if ( is_wp_error( $result ) ) {
		$redirect = add_query_arg( 'gf_iapp_msg', 'demo_error', $redirect );
	} else {
		$redirect = add_query_arg(
			array(
				'gf_iapp_msg'     => 'demo_created',
				'gf_iapp_demo_id' => (int) $result,
			),
			$redirect
		);
	}

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_gf_iapp_create_demo', 'gf_iapp_handle_create_demo' );

/**
 * Handler admin-post: borrar demo.
 *
 * @return void
 */
function gf_iapp_handle_delete_demo() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Permisos insuficientes.', 'gf-ia-primera-plana' ) );
	}
	check_admin_referer( 'gf_iapp_delete_demo' );

	$deleted = gf_iapp_delete_demo_article();

	$redirect = add_query_arg(
		'gf_iapp_msg',
		$deleted ? 'demo_deleted' : 'demo_not_found',
		admin_url( 'admin.php?page=' . GF_IAPP_MENU_SLUG )
	);

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_gf_iapp_delete_demo', 'gf_iapp_handle_delete_demo' );
