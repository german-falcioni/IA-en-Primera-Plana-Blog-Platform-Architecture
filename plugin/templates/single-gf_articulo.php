<?php
/**
 * Template: single-gf_articulo.php
 *
 * Renderiza un artículo del blog IA en Primera Plana con todas las
 * piezas del mockup: masthead, head con kicker + h1 + dek + author,
 * TL;DR, selector de nivel, body (swap client-side), sidebar con
 * progress + pull-quote + autor, 3 preguntas, footer old-school.
 *
 * Un tema puede sobreescribir este template copiándolo a su carpeta
 * raíz como `single-gf_articulo.php`.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Standalone: este template NO usa get_header() / get_footer() porque
 * el theme activo (germanfalcioni v23) es un single-page index.php sin
 * header.php / footer.php separados. Si llamáramos get_header() caeríamos
 * al default genérico de WP y el artículo perdería toda la identidad del
 * sitio. En vez de eso renderizamos nuestro propio <html> con wp_head() /
 * wp_footer() así WordPress y los plugins pueden seguir inyectando sus
 * metas, scripts, fuentes y analytics normalmente.
 *
 * Filosofía: el artículo es su propia unidad — un diario — con una
 * navbar mínima que permite volver al blog de la landing.
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'gf-iapp-standalone' ); ?>>

<?php
// Logo del nav — prioridad: option plugin → theme_mod → default.
$gf_logo = gf_iapp_opt_content( 'nav_logo' );
if ( '' === $gf_logo || 'Germán Falcioni' === $gf_logo ) {
	$gf_logo = function_exists( 'get_theme_mod' )
		? get_theme_mod( 'nav_logo', gf_iapp_opt_content( 'nav_logo' ) )
		: gf_iapp_opt_content( 'nav_logo' );
}

// Navigation links with Blog marked as active
$gf_nav_links = array(
	array( 'label' => 'Servicios',  'url' => home_url( '/#servicios' ) ),
	array( 'label' => 'Curso',      'url' => home_url( '/#curso' ) ),
	array( 'label' => 'Blog',       'url' => get_post_type_archive_link( 'gf_articulo' ), 'active' => true ),
	array( 'label' => 'Sobre mí',   'url' => home_url( '/#sobre-mi' ) ),
	array( 'label' => 'Contacto',   'url' => home_url( '/#contacto' ) ),
);
$gf_nav_links = apply_filters( 'gf_iapp_nav_links', $gf_nav_links );
?>

<!-- ═══ NAVBAR MÍNIMA DEL ARTÍCULO ═══ -->
<nav class="gf-iapp-nav" aria-label="Navegación del sitio">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gf-iapp-logo"><?php echo esc_html( $gf_logo ); ?></a>
	<div class="gf-iapp-links">
		<?php foreach ( $gf_nav_links as $gf_link ) : ?>
			<a href="<?php echo esc_url( $gf_link['url'] ); ?>"<?php echo ! empty( $gf_link['active'] ) ? ' class="gf-active"' : ''; ?>><?php echo esc_html( $gf_link['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
</nav>

<?php
while ( have_posts() ) :
	the_post();

	$post_id = get_the_ID();

	// Recolectar datos.
	$numero            = gf_iapp_get_meta( $post_id, 'numero' );
	$dek               = gf_iapp_get_meta( $post_id, 'dek' );
	$tldr              = gf_iapp_get_meta( $post_id, 'tldr' );
	$pull_quote        = gf_iapp_get_meta( $post_id, 'pull_quote' );
	$nivel_default     = gf_iapp_get_meta( $post_id, 'nivel_default' );
	$lectura_min       = intval( gf_iapp_get_meta( $post_id, 'tiempo_lectura_min' ) );
	$imagen_caption    = gf_iapp_get_meta( $post_id, 'imagen_caption' );
	$body_facil_html   = get_post_meta( $post_id, '_gf_body_facil_html',   true );
	$body_experto_html = get_post_meta( $post_id, '_gf_body_experto_html', true );
	$body_normal_html  = apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) );

	$preguntas = gf_iapp_get_preguntas( $post_id );

	// Si no se definió tiempo de lectura, calcular (200 wpm sobre el NORMAL).
	if ( $lectura_min <= 0 ) {
		$word_count  = str_word_count( wp_strip_all_tags( $body_normal_html ) );
		$lectura_min = max( 1, (int) round( $word_count / 200 ) );
	}

	// Kicker estilo mockup v2: "Sección · Pilar · Edición #NNN".
	$kicker_parts = array();
	$_secs        = wp_get_object_terms( $post_id, 'gf_seccion' );
	if ( ! empty( $_secs ) && ! is_wp_error( $_secs ) ) {
		$kicker_parts[] = $_secs[0]->name;
	}
	$pilares = wp_get_object_terms( $post_id, 'gf_pilar' );
	if ( ! empty( $pilares ) && ! is_wp_error( $pilares ) ) {
		$kicker_parts[] = $pilares[0]->name;
	}
	if ( $numero ) {
		$kicker_parts[] = 'Edición #' . $numero;
	}
	$kicker = implode( ' · ', $kicker_parts );

	// Autor — priorizar el campo meta del artículo (siempre viene bien desde el molde).
	$autor_meta   = gf_iapp_get_meta( $post_id, 'autor' );
	if ( empty( $autor_meta ) || '' === trim( (string) $autor_meta ) ) {
		$autor_meta = '';
	}
	$autor_id     = get_post_field( 'post_author', $post_id );
	$autor_wp     = get_userdata( $autor_id );
	// Usar meta del artículo > display_name de WP > fallback hardcoded.
	$autor_nombre = $autor_meta ? $autor_meta : ( $autor_wp ? $autor_wp->display_name : 'Germán Falcioni' );
	// Si el display_name de WP parece un email, usar el meta o fallback.
	if ( false !== strpos( $autor_nombre, '@' ) ) {
		$autor_nombre = $autor_meta ? $autor_meta : 'Germán Falcioni';
	}
	$autor_ini    = strtoupper( mb_substr( $autor_nombre, 0, 1, 'UTF-8' ) );

	// Fecha.
	$fecha_fmt = get_the_date( 'j F Y', $post_id );

	// Bodies disponibles.
	$bodies_map = array(
		'facil'   => $body_facil_html,
		'normal'  => $body_normal_html,
		'experto' => $body_experto_html,
	);
	$nivel_inicial = in_array( $nivel_default, array( 'facil', 'normal', 'experto' ), true ) ? $nivel_default : 'normal';
	$body_inicial  = $bodies_map[ $nivel_inicial ];

	?>
	<div class="gf-blog-article">
		<div class="gf-progress"></div>

		<div class="gf-wrap">

			<!-- ═══ ARTICLE HEAD ═══ -->
			<header class="gf-article-head">
				<div class="gf-head-text">
					<?php if ( $kicker ) : ?>
						<span class="gf-art-kicker"><?php echo esc_html( $kicker ); ?></span>
					<?php endif; ?>

					<h1><?php the_title(); ?></h1>

					<?php if ( $dek ) : ?>
						<p class="gf-dek"><?php echo esc_html( $dek ); ?></p>
					<?php endif; ?>

					<div class="gf-author-bar">
						<div class="gf-avatar"><?php echo esc_html( $autor_ini ); ?></div>
						<div class="gf-info">
							<span class="gf-name"><?php echo esc_html( $autor_nombre ); ?></span>
							<span class="gf-meta"><?php echo esc_html( $fecha_fmt ); ?></span>
						</div>
						<div class="gf-spacer"></div>
						<span class="gf-read-time">✦ Lectura: <?php echo esc_html( $lectura_min ); ?> min</span>
					</div>
				</div>

				<div class="gf-head-visual">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'full', array( 'alt' => esc_attr( $imagen_caption ? $imagen_caption : get_the_title() ) ) ); ?>
					<?php endif; ?>
				</div>
			</header>

			<!-- ═══ BODY + SIDEBAR ═══ -->
			<div class="gf-art-layout">
				<main class="gf-art-main">

					<?php if ( $tldr ) : ?>
						<div class="gf-art-tldr">
							<span class="gf-lab"><?php echo esc_html( gf_iapp_opt_content( 'tldr_label' ) ); ?></span>
							<p><?php echo esc_html( $tldr ); ?></p>
							<span class="gf-credit"><?php echo esc_html( gf_iapp_opt_content( 'tldr_credit' ) ); ?></span>
						</div>
					<?php endif; ?>

					<div class="gf-lectura">
						<div class="gf-lectura-lab">
							<span class="gf-ai">✦</span>
							<span><?php echo esc_html( gf_iapp_opt_content( 'lectura_label' ) ); ?></span>
						</div>
						<div class="gf-lectura-title"><?php echo esc_html( gf_iapp_opt_content( 'lectura_title' ) ); ?></div>
						<div class="gf-lectura-opts">
							<button class="gf-lec-opt<?php echo 'facil'   === $nivel_inicial ? ' on' : ''; ?>" data-nivel="facil"   type="button"><?php echo esc_html( gf_iapp_opt_content( 'lectura_opt_facil' ) ); ?></button>
							<button class="gf-lec-opt<?php echo 'normal'  === $nivel_inicial ? ' on' : ''; ?>" data-nivel="normal"  type="button"><?php echo esc_html( gf_iapp_opt_content( 'lectura_opt_normal' ) ); ?></button>
							<button class="gf-lec-opt<?php echo 'experto' === $nivel_inicial ? ' on' : ''; ?>" data-nivel="experto" type="button"><?php echo esc_html( gf_iapp_opt_content( 'lectura_opt_experto' ) ); ?></button>
						</div>
					</div>

					<div class="gf-art-body" id="gf-art-body">
						<?php echo wp_kses_post( $body_inicial ); ?>
					</div>

					<!-- Los 3 bodies quedan ocultos para que el JS pueda swappear sin hacer fetch. -->
					<div id="gf-bodies" hidden style="display:none" aria-hidden="true">
						<div data-nivel="facil"><?php   echo wp_kses_post( $body_facil_html );   ?></div>
						<div data-nivel="normal"><?php  echo wp_kses_post( $body_normal_html );  ?></div>
						<div data-nivel="experto"><?php echo wp_kses_post( $body_experto_html ); ?></div>
					</div>

					<?php
					/* ─── CAFÉ BOX — aparece si la meta del artículo lo pide, o si el
					 *    autor deja un label+formula en Customizer y el artículo
					 *    tiene _gf_mostrar_cafe_box = 1. Default: oculto. */
					$gf_mostrar_cafe = (int) gf_iapp_get_meta( $post_id, 'mostrar_cafe_box' );
					$gf_cafe_label   = gf_iapp_get_meta( $post_id, 'cafe_box_label' );
					$gf_cafe_formula = gf_iapp_get_meta( $post_id, 'cafe_box_formula' );
					if ( '' === $gf_cafe_label )   { $gf_cafe_label   = gf_iapp_opt_content( 'cafe_box_label' ); }
					if ( '' === $gf_cafe_formula ) { $gf_cafe_formula = gf_iapp_opt_content( 'cafe_box_formula' ); }
					if ( $gf_mostrar_cafe && $gf_cafe_formula ) :
						?>
						<div class="gf-cafe-box">
							<span class="gf-lab"><?php echo esc_html( $gf_cafe_label ); ?></span>
							<div class="gf-formula"><?php echo wp_kses_post( $gf_cafe_formula ); ?></div>
						</div>
						<?php
					endif;
					?>

				</main>

				<!-- ═══ SIDEBAR ═══ -->
				<aside class="gf-art-side">

					<!-- 1. Autor -->
					<div class="gf-side-box">
						<span class="gf-lab"><?php echo esc_html( gf_iapp_opt_content( 'sidebar_author_label' ) ); ?></span>
						<div class="gf-author-mini">
							<div class="gf-ava"><?php echo esc_html( $autor_ini ); ?></div>
							<div class="gf-info">
								<a href="<?php echo esc_url( home_url( '/#sobre-mi' ) ); ?>" class="gf-name" style="text-decoration:none;color:inherit"><?php echo esc_html( $autor_nombre ); ?></a>
							</div>
						</div>
					</div>

					<!-- 3. Pull quote -->
					<?php if ( $pull_quote ) : ?>
						<?php $gf_pq_clean = preg_replace( '/^[\s\"\'\x{00AB}\x{00BB}\x{2018}\x{2019}\x{201C}\x{201D}]+|[\s\"\'\x{00AB}\x{00BB}\x{2018}\x{2019}\x{201C}\x{201D}]+$/u', '', $pull_quote ); ?>
						<div class="gf-pull-quote"><span class="gf-pq-open">&ldquo;</span><?php echo esc_html( $gf_pq_clean ); ?><span class="gf-pq-close">&rdquo;</span></div>
					<?php endif; ?>

					<!-- 4. Curso relacionado (side-box dark) -->
					<?php
					$gf_curso_h4 = gf_iapp_opt_content( 'curso_h4' );
					if ( $gf_curso_h4 ) :
						?>
						<div class="gf-side-box gf-dark">
							<span class="gf-lab"><?php echo esc_html( gf_iapp_opt_content( 'curso_label' ) ); ?></span>
							<h4><?php echo esc_html( $gf_curso_h4 ); ?></h4>
							<p><?php echo esc_html( gf_iapp_opt_content( 'curso_text' ) ); ?></p>
							<a href="<?php echo esc_url( gf_iapp_opt_content( 'curso_btn_url' ) ); ?>" class="gf-cta-btn" target="_blank" rel="noopener"><?php echo esc_html( gf_iapp_opt_content( 'curso_btn_text' ) ); ?></a>
						</div>
						<?php
					endif;
					?>

				</aside>
			</div>

			<!-- ═══ PREGUNTAS / QUESTIONS — full width dentro del wrap ═══ -->
			<?php if ( ! empty( $preguntas ) ) : ?>
				<section class="gf-questions" aria-label="Preguntas pre-generadas">
					<span class="gf-lab"><?php echo esc_html( gf_iapp_opt_content( 'preguntas_label' ) ); ?></span>
					<h3><?php echo esc_html( gf_iapp_opt_content( 'preguntas_title' ) ); ?></h3>
					<?php
					$gf_q_idx = 0;
					foreach ( $preguntas as $p ) :
						$gf_q_idx++;
						$gf_q_num = str_pad( (string) $gf_q_idx, 2, '0', STR_PAD_LEFT );
						?>
						<div class="gf-q-item" role="button" tabindex="0">
							<span class="gf-n"><?php echo esc_html( $gf_q_num ); ?></span>
							<span class="gf-q"><?php echo esc_html( $p['pregunta'] ); ?></span>
							<span class="gf-arr">→</span>
							<div class="gf-q-answer"><?php echo wp_kses_post( wpautop( $p['respuesta'] ) ); ?></div>
						</div>
					<?php endforeach; ?>
					<!-- footer de preguntas removido -->
				</section>
			<?php endif; ?>

			<!-- ═══ NEXT ARTICLE ═══ -->
			<?php
			$gf_next_post = get_next_post();
			if ( ! $gf_next_post ) {
				$gf_next_post = get_previous_post();
			}
			if ( $gf_next_post ) :
				?>
				<a href="<?php echo esc_url( get_permalink( $gf_next_post ) ); ?>" class="gf-next-art">
					<div>
						<div class="gf-next-lab"><?php echo esc_html( gf_iapp_opt_content( 'next_art_label' ) ); ?></div>
					</div>
					<div class="gf-next-title"><?php echo esc_html( get_the_title( $gf_next_post ) ); ?></div>
					<div class="gf-next-arr">→</div>
				</a>
				<?php
			endif;
			?>

			<!-- ═══ FOOTER ═══ -->
			<?php
			$gf_iapp_linkedin = gf_iapp_opt_content( 'social_linkedin' );
			$gf_iapp_whatsapp = gf_iapp_opt_content( 'social_whatsapp' );
			?>
			<footer class="gf-blog-footer">
				<span class="gf-copy">
					<span class="gf-name"><?php echo esc_html( gf_iapp_opt_content( 'footer_name' ) ); ?></span>
					<span><?php echo esc_html( gf_iapp_opt_content( 'footer_year' ) ); ?></span>
					<span class="gf-sep">·</span>
					<span class="gf-rights"><?php echo esc_html( gf_iapp_opt_content( 'footer_rights' ) ); ?></span>
				</span>
				<div class="gf-socials">
					<?php if ( ! empty( $gf_iapp_linkedin ) ) : ?>
					<a href="<?php echo esc_url( $gf_iapp_linkedin ); ?>" aria-label="LinkedIn" target="_blank" rel="noopener">
						<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
					</a>
					<?php endif; ?>
					<?php if ( ! empty( $gf_iapp_whatsapp ) ) : ?>
					<a href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D/', '', $gf_iapp_whatsapp ) ); ?>" aria-label="WhatsApp" target="_blank" rel="noopener">
						<svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
					</a>
					<?php endif; ?>
				</div>
			</footer>

		</div>
	</div>
	<?php

endwhile;
?>

<?php wp_footer(); ?>
</body>
</html>
<?php
// Fin del template standalone. No hay get_footer() intencionalmente.
