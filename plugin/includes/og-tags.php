<?php
/**
 * Open Graph meta tags para IA en Primera Plana.
 *
 * Genera og:title, og:description, og:image, og:type, og:url y
 * twitter:card para que los links compartidos en LinkedIn, Twitter,
 * WhatsApp, etc. muestren una tarjeta rica con imagen y texto.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imprime las meta tags Open Graph en el <head>.
 *
 * Se ejecuta en wp_head con prioridad 5 (antes de scripts/CSS).
 *
 * @return void
 */
function gf_iapp_print_og_tags() {

	// Solo actuar en páginas del plugin (single artículo o archive).
	if ( ! is_singular( 'gf_articulo' ) && ! is_post_type_archive( 'gf_articulo' ) && ! is_tax( 'gf_pilar' ) && ! is_tax( 'gf_seccion' ) ) {
		return;
	}

	$tags = array();

	// ── Single artículo ──────────────────────────────────────
	if ( is_singular( 'gf_articulo' ) ) {
		$post_id = get_the_ID();
		$title   = get_the_title( $post_id );
		$dek     = get_post_meta( $post_id, '_gf_dek', true );
		$url     = get_permalink( $post_id );

		// Descripción: dek si existe, sino excerpt, sino TL;DR truncado.
		$description = '';
		if ( ! empty( $dek ) ) {
			$description = $dek;
		} else {
			$tldr = get_post_meta( $post_id, '_gf_tldr', true );
			if ( ! empty( $tldr ) ) {
				$description = wp_strip_all_tags( $tldr );
				$description = mb_strimwidth( $description, 0, 200, '…' );
			}
		}

		// Imagen: featured image si existe, sino fallback a OG default del plugin.
		$image = '';
		if ( has_post_thumbnail( $post_id ) ) {
			$thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'large' );
			if ( $thumb ) {
				$image = $thumb[0];
			}
		}
		if ( empty( $image ) ) {
			$image = gf_iapp_og_default_image();
		}

		$tags['og:type']  = 'article';
		$tags['og:title'] = $title;
		$tags['og:url']   = $url;

		if ( ! empty( $description ) ) {
			$tags['og:description'] = $description;
		}
		if ( ! empty( $image ) ) {
			$tags['og:image'] = $image;
		}

		$tags['og:site_name']    = 'IA en Primera Plana';
		$tags['og:locale']       = 'es_ES';
		$tags['twitter:card']    = 'summary_large_image';
		$tags['twitter:title']   = $title;
		if ( ! empty( $description ) ) {
			$tags['twitter:description'] = $description;
		}
		if ( ! empty( $image ) ) {
			$tags['twitter:image'] = $image;
		}

	// ── Archive / Taxonomy ───────────────────────────────────
	} else {
		$title       = 'IA en Primera Plana — Germán Falcioni';
		$description = 'Guías prácticas, análisis de fondo y las últimas noticias sobre inteligencia artificial — explicadas para que cualquier persona pueda entenderlas y aplicarlas.';
		$url         = get_post_type_archive_link( 'gf_articulo' );
		$image       = gf_iapp_og_default_image();

		if ( is_tax() ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) ) {
				$title = $term->name . ' — IA en Primera Plana';
				$url   = get_term_link( $term );
			}
		}

		$tags['og:type']        = 'website';
		$tags['og:title']       = $title;
		$tags['og:description'] = $description;
		$tags['og:url']         = is_string( $url ) ? $url : '';
		$tags['og:site_name']   = 'IA en Primera Plana';
		$tags['og:locale']      = 'es_ES';

		if ( ! empty( $image ) ) {
			$tags['og:image'] = $image;
		}

		$tags['twitter:card']        = 'summary_large_image';
		$tags['twitter:title']       = $title;
		$tags['twitter:description'] = $description;
		if ( ! empty( $image ) ) {
			$tags['twitter:image'] = $image;
		}
	}

	// ── Imprimir ─────────────────────────────────────────────
	echo "\n<!-- IA en Primera Plana · Open Graph -->\n";
	foreach ( $tags as $property => $content ) {
		if ( empty( $content ) ) {
			continue;
		}
		$attr = ( 0 === strpos( $property, 'twitter:' ) ) ? 'name' : 'property';
		printf(
			'<meta %s="%s" content="%s" />' . "\n",
			$attr,
			esc_attr( $property ),
			esc_attr( $content )
		);
	}
	echo "<!-- / Open Graph -->\n";
}

/**
 * Devuelve la URL de la imagen OG por defecto del plugin.
 *
 * Busca el archivo og-default.jpg en la carpeta assets/img/ del plugin.
 * Si no existe, devuelve string vacío.
 *
 * @return string URL de la imagen o vacío.
 */
function gf_iapp_og_default_image() {
	$file = GF_IAPP_DIR . 'assets/img/og-default.jpg';
	if ( file_exists( $file ) ) {
		return GF_IAPP_URL . 'assets/img/og-default.jpg?v=' . GF_IAPP_VERSION;
	}
	return '';
}

// Hook.
add_action( 'wp_head', 'gf_iapp_print_og_tags', 5 );
