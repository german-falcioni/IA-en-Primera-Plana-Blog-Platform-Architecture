<?php
/**
 * Template: taxonomy-gf_seccion.php
 *
 * Vista de sección del blog IA en Primera Plana.
 * Port 1:1 de la vista V3 del mockup-blog-v3 — sec-hero con sup/h1 (con
 * palabra acentuada en <em>) y descripción, tira de filtros con los
 * hermanos de la taxonomía gf_seccion, y grid de tarjetas con los
 * artículos de la sección activa.
 *
 * URL pública: /blog/seccion/{slug}/
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─── Nav ─── */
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

/* ─── Término actual ─── */
$gf_term = get_queried_object();
if ( ! $gf_term || is_wp_error( $gf_term ) ) {
	$gf_term_name = 'Sección';
	$gf_term_desc = '';
	$gf_term_id   = 0;
} else {
	$gf_term_name = $gf_term->name;
	$gf_term_desc = wp_strip_all_tags( term_description( $gf_term->term_id, 'gf_seccion' ) );
	$gf_term_id   = $gf_term->term_id;
}

/* Parto el nombre del término para acentuar la última palabra con <em>,
 * igual que el mockup: "Guía <em>Práctica</em>". */
$gf_term_words = explode( ' ', $gf_term_name );
$gf_term_last  = array_pop( $gf_term_words );
$gf_term_rest  = implode( ' ', $gf_term_words );

/* ─── Filtros: todas las secciones como hermanos ─── */
$gf_all_secs = get_terms( array(
	'taxonomy'   => 'gf_seccion',
	'hide_empty' => false,
) );

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'gf-iapp-standalone' ); ?>>

<!-- ═══ NAV MÍNIMA ═══ -->
<nav class="gf-iapp-nav" aria-label="Navegación del sitio">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gf-iapp-logo"><?php echo esc_html( $gf_logo ); ?></a>
	<div class="gf-iapp-links">
		<?php foreach ( $gf_nav_links as $gf_link ) : ?>
			<a href="<?php echo esc_url( $gf_link['url'] ); ?>"<?php echo ! empty( $gf_link['active'] ) ? ' class="gf-active"' : ''; ?>><?php echo esc_html( $gf_link['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
</nav>

<div class="gf-blog-article gf-blog-seccion">
	<div class="gf-wrap">

		<!-- ═══ HERO DE SECCIÓN ═══ -->
		<header class="gf-sec-hero">
			<span class="gf-sup"><?php echo esc_html( gf_iapp_opt_content( 'seccion_sup' ) ); ?></span>
			<h1>
				<?php if ( $gf_term_rest ) : ?>
					<?php echo esc_html( $gf_term_rest ); ?>
					<em><?php echo esc_html( $gf_term_last ); ?></em>
				<?php else : ?>
					<em><?php echo esc_html( $gf_term_last ); ?></em>
				<?php endif; ?>
			</h1>
			<?php if ( $gf_term_desc ) : ?>
				<p class="gf-desc"><?php echo esc_html( $gf_term_desc ); ?></p>
			<?php endif; ?>
		</header>

		<!-- ═══ FILTROS ═══ -->
		<div class="gf-sec-filters">
			<a href="<?php echo esc_url( get_post_type_archive_link( 'gf_articulo' ) ); ?>" class="gf-filter"><?php echo esc_html( gf_iapp_opt_content( 'seccion_filter_all' ) ); ?></a>
			<?php if ( ! empty( $gf_all_secs ) && ! is_wp_error( $gf_all_secs ) ) : ?>
				<?php foreach ( $gf_all_secs as $gf_s ) : ?>
					<a href="<?php echo esc_url( get_term_link( $gf_s ) ); ?>" class="gf-filter<?php echo ( $gf_s->term_id === $gf_term_id ) ? ' gf-on' : ''; ?>">
						<?php echo esc_html( $gf_s->name ); ?>
					</a>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<!-- ═══ GRID ═══ -->
		<section class="gf-sec-grid">
			<?php if ( have_posts() ) : ?>
				<?php
				$gf_card_idx = 0;
				while ( have_posts() ) :
					the_post();
					$gf_card_idx++;
					$gf_c_class = 'gf-c' . ( ( ( $gf_card_idx - 1 ) % 6 ) + 1 );
					$gf_c_dek   = gf_iapp_get_meta( get_the_ID(), 'dek' );
					$gf_c_min   = intval( gf_iapp_get_meta( get_the_ID(), 'tiempo_lectura_min' ) );

					$gf_c_pil   = wp_get_object_terms( get_the_ID(), 'gf_pilar' );
					$gf_c_kick  = ( ! empty( $gf_c_pil ) && ! is_wp_error( $gf_c_pil ) ) ? $gf_c_pil[0]->name : '';
					$gf_c_tag   = $gf_c_kick ? strtoupper( $gf_c_kick ) : '';
					?>
					<a href="<?php the_permalink(); ?>" class="gf-card">
						<div class="gf-thumb <?php echo esc_attr( $gf_c_class ); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium_large' ); ?>
							<?php endif; ?>
							<?php if ( $gf_c_tag ) : ?>
								<span class="gf-tag"><?php echo esc_html( $gf_c_tag ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( $gf_c_kick ) : ?>
							<span class="gf-kicker"><?php echo esc_html( $gf_c_kick ); ?></span>
						<?php endif; ?>
						<h3 class="gf-title"><?php the_title(); ?></h3>
						<?php if ( $gf_c_dek ) : ?>
							<p class="gf-dek"><?php echo esc_html( $gf_c_dek ); ?></p>
						<?php endif; ?>
						<div class="gf-meta">
							<?php echo esc_html( get_the_date( 'j M' ) ); ?>
							<?php if ( $gf_c_min > 0 ) : ?>
								· <?php echo esc_html( $gf_c_min ); ?> min
							<?php endif; ?>
						</div>
					</a>
					<?php
				endwhile;
				?>
			<?php else : ?>
				<div class="gf-empty-state">
					<p><?php echo esc_html( gf_iapp_opt_content( 'archive_empty' ) ); ?></p>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( have_posts() ) : ?>
			<nav class="gf-pagination" aria-label="Paginación">
				<?php
				the_posts_pagination( array(
					'prev_text' => '← Anteriores',
					'next_text' => 'Siguientes →',
				) );
				?>
			</nav>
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

<?php wp_footer(); ?>
</body>
</html>
