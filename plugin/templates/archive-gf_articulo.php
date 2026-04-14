<?php
/**
 * Template: archive-gf_articulo.php — v0.7.8
 *
 * HOME EDITORIAL del blog "IA en Primera Plana".
 * Dos secciones principales: La Biblioteca (evergreens) + Últimas Publicaciones (diarios).
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─── Fecha en español (sin depender de locale WP) ─── */
function gf_iapp_fecha_es( $timestamp = null ) {
	if ( null === $timestamp ) {
		$timestamp = current_time( 'timestamp' );
	}
	$dias  = array( 'Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado' );
	$meses = array( '', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
	$d = (int) gmdate( 'w', $timestamp );
	$j = (int) gmdate( 'j', $timestamp );
	$m = (int) gmdate( 'n', $timestamp );
	$y = gmdate( 'Y', $timestamp );
	return $dias[ $d ] . ' ' . $j . ' de ' . $meses[ $m ] . ' ' . $y;
}

/* ─── Nav del sitio ─── */
$gf_logo = gf_iapp_opt_content( 'nav_logo' );
if ( '' === $gf_logo || 'Germán Falcioni' === $gf_logo ) {
	$gf_logo = function_exists( 'get_theme_mod' )
		? get_theme_mod( 'nav_logo', gf_iapp_opt_content( 'nav_logo' ) )
		: gf_iapp_opt_content( 'nav_logo' );
}
$gf_nav_links = array(
	array( 'label' => 'Servicios',  'url' => home_url( '/#servicios' ) ),
	array( 'label' => 'Curso',      'url' => home_url( '/#curso' ) ),
	array( 'label' => 'Blog',       'url' => get_post_type_archive_link( 'gf_articulo' ), 'active' => true ),
	array( 'label' => 'Sobre mí',   'url' => home_url( '/#sobre-mi' ) ),
	array( 'label' => 'Contacto',   'url' => home_url( '/#contacto' ) ),
);
$gf_nav_links = apply_filters( 'gf_iapp_nav_links', $gf_nav_links );

/* ─── Queries ─── */
// Evergreens: Artículos esenciales #0001-#0018
$gf_evergreen_query = new WP_Query( array(
	'post_type'      => 'gf_articulo',
	'posts_per_page' => -1,
	'post_status'    => 'publish',
	'orderby'        => 'meta_value',
	'meta_key'       => '_gf_numero',
	'order'          => 'ASC',
	'meta_query'     => array(
		array(
			'key'     => '_gf_numero',
			'value'   => '0018',
			'compare' => '<=',
			'type'    => 'CHAR',
		),
	),
) );

// Diarios: numero >= 0051, ordenados por número descendente
$gf_diarios_query = new WP_Query( array(
	'post_type'      => 'gf_articulo',
	'posts_per_page' => 6,
	'post_status'    => 'publish',
	'meta_key'       => '_gf_numero',
	'orderby'        => 'meta_value',
	'order'          => 'DESC',
	'meta_query'     => array(
		array(
			'key'     => '_gf_numero',
			'value'   => '0051',
			'compare' => '>=',
			'type'    => 'CHAR',
		),
	),
) );

// Portada: último artículo publicado (cualquiera)
$gf_portada_query = new WP_Query( array(
	'post_type'      => 'gf_articulo',
	'posts_per_page' => 1,
	'post_status'    => 'publish',
	'orderby'        => 'date',
	'order'          => 'DESC',
) );

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'gf-iapp-standalone' ); ?>>

<!-- ═══ NAV ═══ -->
<nav class="gf-iapp-nav" aria-label="Navegación del sitio">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gf-iapp-logo"><?php echo esc_html( $gf_logo ); ?></a>
	<div class="gf-iapp-links">
		<?php foreach ( $gf_nav_links as $gf_link ) : ?>
			<a href="<?php echo esc_url( $gf_link['url'] ); ?>"<?php echo ! empty( $gf_link['active'] ) ? ' class="gf-active"' : ''; ?>><?php echo esc_html( $gf_link['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
	<button class="gf-hamburger" aria-label="Menú" aria-expanded="false">
		<span></span><span></span><span></span>
	</button>
</nav>
<!-- Mobile menu overlay -->
<div class="gf-mob-menu" aria-hidden="true">
	<?php foreach ( $gf_nav_links as $gf_link ) : ?>
		<a href="<?php echo esc_url( $gf_link['url'] ); ?>"<?php echo ! empty( $gf_link['active'] ) ? ' class="gf-active"' : ''; ?>><?php echo esc_html( $gf_link['label'] ); ?></a>
	<?php endforeach; ?>
</div>

<div class="gf-blog-article gf-blog-home">
	<div class="gf-wrap">

		<!-- ═══ MASTHEAD ═══ -->
		<header class="gf-masthead-big">
			<div class="gf-dateline">
				<div class="gf-left">
					<span><?php echo esc_html( gf_iapp_fecha_es() ); ?></span>
				</div>
				<div class="gf-right">
					<span class="gf-dot"></span>
					<span><?php echo esc_html( gf_iapp_opt_content( 'dateline_location' ) ); ?></span>
				</div>
			</div>

			<h1 class="gf-masthead-title">
				<?php echo esc_html( gf_iapp_opt_content( 'masthead_brand_1' ) ); ?>
				<em><?php echo esc_html( gf_iapp_opt_content( 'masthead_brand_2' ) ); ?></em>
			</h1>
			<p class="gf-masthead-sub"><?php echo esc_html( gf_iapp_opt_content( 'masthead_sub' ) ); ?></p>
		</header>

	</div><!-- /.gf-wrap (cerrar para secciones full-bleed) -->

	<!-- ═══ 1. ÚLTIMAS PUBLICACIONES — Diarios #0051+ ═══ -->
	<div class="gf-wrap">
		<section class="gf-ultimas" aria-label="Últimas publicaciones">
			<div class="gf-section-rule">
				<h2>Últimas publicaciones</h2>
				<?php if ( $gf_diarios_query->have_posts() ) : ?>
					<span class="gf-count"><?php echo esc_html( $gf_diarios_query->found_posts ); ?> ediciones</span>
				<?php endif; ?>
			</div>

			<?php if ( $gf_diarios_query->have_posts() ) : ?>
				<div class="gf-bib-grid" id="gf-ultimas-grid" data-per-page="8">
					<?php while ( $gf_diarios_query->have_posts() ) : $gf_diarios_query->the_post();
						$gf_u_id   = get_the_ID();
						$gf_u_num  = gf_iapp_get_meta( $gf_u_id, 'numero' );
						$gf_u_dek  = gf_iapp_get_meta( $gf_u_id, 'dek' );
						$gf_u_min  = intval( gf_iapp_get_meta( $gf_u_id, 'tiempo_lectura_min' ) );
						$gf_u_pil  = wp_get_object_terms( $gf_u_id, 'gf_pilar' );
						$gf_u_tag  = ( ! empty( $gf_u_pil ) && ! is_wp_error( $gf_u_pil ) ) ? $gf_u_pil[0]->name : '';
						?>
						<a href="<?php the_permalink(); ?>" class="gf-bib-card<?php echo has_post_thumbnail( $gf_u_id ) ? ' gf-has-thumb' : ''; ?>">
							<div class="gf-bib-text">
								<div class="gf-bib-top">
									<span class="gf-bib-num">#<?php echo esc_html( $gf_u_num ); ?></span>
									<?php if ( $gf_u_tag ) : ?>
										<span class="gf-bib-tag"><?php echo esc_html( $gf_u_tag ); ?></span>
									<?php endif; ?>
								</div>
								<div class="gf-bib-body">
									<h3><?php the_title(); ?></h3>
									<?php if ( $gf_u_dek ) : ?>
										<p><?php echo esc_html( $gf_u_dek ); ?></p>
									<?php endif; ?>
								</div>
								<div class="gf-bib-foot">
									<?php if ( $gf_u_min > 0 ) : ?>
										<span><?php echo esc_html( $gf_u_min ); ?> min</span>
									<?php endif; ?>
									<span class="gf-bib-arrow">→</span>
								</div>
							</div>
							<?php if ( has_post_thumbnail( $gf_u_id ) ) : ?>
								<div class="gf-bib-img"><img src="<?php echo esc_url( get_the_post_thumbnail_url( $gf_u_id, 'medium_large' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>"></div>
							<?php endif; ?>
						</a>
					<?php endwhile; wp_reset_postdata(); ?>
				</div>
				<div class="gf-pager" data-grid="gf-ultimas-grid">
					<button class="gf-pager-btn gf-pager-prev" aria-label="Página anterior">←</button>
					<span class="gf-pager-info"></span>
					<button class="gf-pager-btn gf-pager-next" aria-label="Página siguiente">→</button>
				</div>
			<?php else : ?>
				<div class="gf-ultimas-empty">
					<span class="gf-star">✦</span>
					<p>Las ediciones diarias arrancan pronto. Mientras tanto, explorá la Biblioteca.</p>
				</div>
			<?php endif; ?>
		</section>
	</div><!-- /.gf-wrap -->

	<!-- ═══ 2. LA BIBLIOTECA — Evergreens #0001-#0018 (grilla paginada) ═══ -->
	<?php if ( $gf_evergreen_query->have_posts() ) : ?>
	<section class="gf-biblioteca" aria-label="Artículos esenciales">
		<div class="gf-wrap">
			<div class="gf-biblioteca-head">
				<div>
					<span class="gf-bib-label">✦ La Biblioteca</span>
					<h2>Artículos esenciales</h2>
				</div>
				<span class="gf-bib-count"><?php echo esc_html( $gf_evergreen_query->found_posts ); ?> artículos de referencia</span>
			</div>
			<div class="gf-bib-grid" id="gf-bib-grid" data-per-page="8">
				<?php while ( $gf_evergreen_query->have_posts() ) : $gf_evergreen_query->the_post();
					$gf_ev_id   = get_the_ID();
					$gf_ev_num  = gf_iapp_get_meta( $gf_ev_id, 'numero' );
					$gf_ev_dek  = gf_iapp_get_meta( $gf_ev_id, 'dek' );
					$gf_ev_min  = intval( gf_iapp_get_meta( $gf_ev_id, 'tiempo_lectura_min' ) );
					$gf_ev_pil  = wp_get_object_terms( $gf_ev_id, 'gf_pilar' );
					$gf_ev_tag  = ( ! empty( $gf_ev_pil ) && ! is_wp_error( $gf_ev_pil ) ) ? $gf_ev_pil[0]->name : '';
					?>
					<a href="<?php the_permalink(); ?>" class="gf-bib-card<?php echo has_post_thumbnail( $gf_ev_id ) ? ' gf-has-thumb' : ''; ?>">
						<div class="gf-bib-text">
							<div class="gf-bib-top">
								<span class="gf-bib-num">#<?php echo esc_html( $gf_ev_num ); ?></span>
								<?php if ( $gf_ev_tag ) : ?>
									<span class="gf-bib-tag"><?php echo esc_html( $gf_ev_tag ); ?></span>
								<?php endif; ?>
							</div>
							<div class="gf-bib-body">
								<h3><?php the_title(); ?></h3>
								<?php if ( $gf_ev_dek ) : ?>
									<p><?php echo esc_html( $gf_ev_dek ); ?></p>
								<?php endif; ?>
							</div>
							<div class="gf-bib-foot">
								<?php if ( $gf_ev_min > 0 ) : ?>
									<span><?php echo esc_html( $gf_ev_min ); ?> min</span>
								<?php endif; ?>
								<span class="gf-bib-arrow">→</span>
							</div>
						</div>
						<?php if ( has_post_thumbnail( $gf_ev_id ) ) : ?>
							<div class="gf-bib-img"><img src="<?php echo esc_url( get_the_post_thumbnail_url( $gf_ev_id, 'medium_large' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>"></div>
						<?php endif; ?>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
			<div class="gf-pager" data-grid="gf-bib-grid">
				<button class="gf-pager-btn gf-pager-prev" aria-label="Página anterior">←</button>
				<span class="gf-pager-info"></span>
				<button class="gf-pager-btn gf-pager-next" aria-label="Página siguiente">→</button>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- ═══ 3. GUÍA PRÁCTICA — Mismo estilo grilla paginada ═══ -->
	<?php
	$gf_guia_query = new WP_Query( array(
		'post_type'      => 'gf_articulo',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => 'meta_value',
		'meta_key'       => '_gf_numero',
		'order'          => 'ASC',
		'tax_query'      => array(
			array(
				'taxonomy' => 'gf_seccion',
				'field'    => 'slug',
				'terms'    => 'guia-practica',
			),
		),
	) );
	?>
	<?php if ( $gf_guia_query->have_posts() ) : ?>
	<section class="gf-biblioteca gf-biblioteca--guia" aria-label="Guía práctica">
		<div class="gf-wrap">
			<div class="gf-biblioteca-head">
				<div>
					<span class="gf-bib-label">✦ Guía práctica</span>
					<h2>Guía práctica</h2>
				</div>
				<span class="gf-bib-count"><?php echo esc_html( $gf_guia_query->found_posts ); ?> guías</span>
			</div>
			<div class="gf-bib-grid" id="gf-guia-grid" data-per-page="8">
				<?php while ( $gf_guia_query->have_posts() ) : $gf_guia_query->the_post();
					$gf_g_id   = get_the_ID();
					$gf_g_num  = gf_iapp_get_meta( $gf_g_id, 'numero' );
					$gf_g_dek  = gf_iapp_get_meta( $gf_g_id, 'dek' );
					$gf_g_min  = intval( gf_iapp_get_meta( $gf_g_id, 'tiempo_lectura_min' ) );
					$gf_g_pil  = wp_get_object_terms( $gf_g_id, 'gf_pilar' );
					$gf_g_tag  = ( ! empty( $gf_g_pil ) && ! is_wp_error( $gf_g_pil ) ) ? $gf_g_pil[0]->name : '';
					?>
					<a href="<?php the_permalink(); ?>" class="gf-bib-card<?php echo has_post_thumbnail( $gf_g_id ) ? ' gf-has-thumb' : ''; ?>">
						<div class="gf-bib-text">
							<div class="gf-bib-top">
								<span class="gf-bib-num">#<?php echo esc_html( $gf_g_num ); ?></span>
								<?php if ( $gf_g_tag ) : ?>
									<span class="gf-bib-tag"><?php echo esc_html( $gf_g_tag ); ?></span>
								<?php endif; ?>
							</div>
							<div class="gf-bib-body">
								<h3><?php the_title(); ?></h3>
								<?php if ( $gf_g_dek ) : ?>
									<p><?php echo esc_html( $gf_g_dek ); ?></p>
								<?php endif; ?>
							</div>
							<div class="gf-bib-foot">
								<?php if ( $gf_g_min > 0 ) : ?>
									<span><?php echo esc_html( $gf_g_min ); ?> min</span>
								<?php endif; ?>
								<span class="gf-bib-arrow">→</span>
							</div>
						</div>
						<?php if ( has_post_thumbnail( $gf_g_id ) ) : ?>
							<div class="gf-bib-img"><img src="<?php echo esc_url( get_the_post_thumbnail_url( $gf_g_id, 'medium_large' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>"></div>
						<?php endif; ?>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
			<div class="gf-pager" data-grid="gf-guia-grid">
				<button class="gf-pager-btn gf-pager-prev" aria-label="Página anterior">←</button>
				<span class="gf-pager-info"></span>
				<button class="gf-pager-btn gf-pager-next" aria-label="Página siguiente">→</button>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<div class="gf-wrap">

		<!-- ═══ COURSE NUDGE ═══ -->
		<a href="<?php echo esc_url( gf_iapp_opt_content( 'course_nudge_url' ) ); ?>" class="gf-course-nudge">
			<span class="gf-nudge-text"><?php echo wp_kses_post( gf_iapp_opt_content( 'course_nudge_text' ) ); ?></span>
			<span class="gf-nudge-btn"><?php echo esc_html( gf_iapp_opt_content( 'course_nudge_btn' ) ); ?></span>
		</a>

		<!-- ═══ BREVES — Últimos artículos no-evergreen (dinámico) ═══ -->
		<?php
		$gf_breves_query = new WP_Query( array(
			'post_type'      => 'gf_articulo',
			'posts_per_page' => 5,
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				array(
					'key'     => '_gf_numero',
					'value'   => '0050',
					'compare' => '>',
					'type'    => 'CHAR',
				),
			),
		) );
		if ( $gf_breves_query->have_posts() ) : ?>
		<div class="gf-breves-wrap">
			<section class="gf-breves">
				<div class="gf-breves-head">
					<div>
						<span class="gf-label">Lo más reciente</span>
						<h2>Lo que está pasando</h2>
					</div>
					<span class="gf-ts">Actualizado <?php echo esc_html( gmdate( 'H:i', current_time( 'timestamp' ) ) ); ?> GMT-3</span>
				</div>
				<?php
				$gf_br_idx = 0;
				while ( $gf_breves_query->have_posts() ) : $gf_breves_query->the_post();
					$gf_br_idx++;
					$gf_br_id   = get_the_ID();
					$gf_br_num  = str_pad( (string) $gf_br_idx, 2, '0', STR_PAD_LEFT );
					$gf_br_ts   = get_post_timestamp( $gf_br_id );
					$gf_br_diff = human_time_diff( $gf_br_ts, current_time( 'timestamp' ) );
					?>
					<a href="<?php the_permalink(); ?>" class="gf-breve-item">
						<span class="gf-n"><?php echo esc_html( $gf_br_num ); ?></span>
						<span class="gf-txt"><?php the_title(); ?></span>
						<span class="gf-when">Hace <?php echo esc_html( $gf_br_diff ); ?></span>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</section>
		</div>
		<?php endif; ?>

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

	</div><!-- /.gf-wrap -->
</div><!-- /.gf-blog-article -->

<script>
(function(){
	/* ─── Hamburger menu ─── */
	var btn=document.querySelector('.gf-hamburger');
	var menu=document.querySelector('.gf-mob-menu');
	if(btn&&menu){
		btn.addEventListener('click',function(){
			var open=menu.classList.toggle('gf-mob-open');
			btn.classList.toggle('gf-ham-open',open);
			btn.setAttribute('aria-expanded',open);
			menu.setAttribute('aria-hidden',!open);
		});
		menu.querySelectorAll('a').forEach(function(a){
			a.addEventListener('click',function(){
				menu.classList.remove('gf-mob-open');
				btn.classList.remove('gf-ham-open');
				btn.setAttribute('aria-expanded','false');
				menu.setAttribute('aria-hidden','true');
			});
		});
	}

	/* ─── Grid pagination ─── */
	document.querySelectorAll('.gf-pager').forEach(function(pager){
		var gridId = pager.getAttribute('data-grid');
		var grid = gridId ? document.getElementById(gridId) : pager.previousElementSibling;
		if(!grid) return;

		var cards = Array.from(grid.querySelectorAll('.gf-bib-card'));
		var perPage = parseInt(grid.getAttribute('data-per-page')) || 8;
		var total = cards.length;
		var totalPages = Math.ceil(total / perPage);
		var current = 0;

		var info = pager.querySelector('.gf-pager-info');
		var prevBtn = pager.querySelector('.gf-pager-prev');
		var nextBtn = pager.querySelector('.gf-pager-next');

		/* Si solo hay 1 página, ocultar pager */
		if(totalPages <= 1){
			pager.style.display = 'none';
			return;
		}

		function render(){
			var start = current * perPage;
			var end = start + perPage;
			cards.forEach(function(card, i){
				card.style.display = (i >= start && i < end) ? '' : 'none';
			});
			info.textContent = (current + 1) + ' / ' + totalPages;
			prevBtn.disabled = (current === 0);
			nextBtn.disabled = (current === totalPages - 1);
		}

		prevBtn.addEventListener('click', function(){
			if(current > 0){ current--; render(); grid.scrollIntoView({behavior:'smooth',block:'nearest'}); }
		});
		nextBtn.addEventListener('click', function(){
			if(current < totalPages - 1){ current++; render(); grid.scrollIntoView({behavior:'smooth',block:'nearest'}); }
		});

		render();
	});
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
