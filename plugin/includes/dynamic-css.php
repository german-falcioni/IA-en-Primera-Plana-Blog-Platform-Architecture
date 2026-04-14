<?php
/**
 * dynamic-css.php
 *
 * Inyecta un <style> en <head> solo en las vistas del plugin
 * (single + archive + preview del Customizer) con todas las CSS
 * custom properties calculadas desde el Customizer.
 *
 * Patrón: se sobreescriben las variables ya declaradas en
 * blog-frontend.css dentro del scope .gf-blog-article + body.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ¿Debemos inyectar el style block ahora?
 *
 * @return bool
 */
function gf_iapp_should_print_dynamic_css() {
	if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
		return true;
	}
	return gf_iapp_is_blog_view();
}

/**
 * Print del style dinámico en wp_head.
 *
 * @return void
 */
function gf_iapp_print_dynamic_css() {
	if ( ! gf_iapp_should_print_dynamic_css() ) {
		return;
	}

	$defs = gf_iapp_defaults();
	$css  = gf_iapp_build_dynamic_css( $defs );

	echo "\n<style id=\"gf-iapp-dynamic-css\">\n" . $css . "\n</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'gf_iapp_print_dynamic_css', 99 );

/**
 * Construye el CSS dinámico a partir de las options.
 *
 * @param array $defs Defaults (de gf_iapp_defaults()).
 * @return string CSS crudo.
 */
function gf_iapp_build_dynamic_css( $defs ) {

	// ── 1. Colores de body (las vars globales que usa el CSS del artículo). ──
	$body_vars = array(
		'--gf-c-bg'          => gf_iapp_opt_color( 'body', 'bg' ),
		'--gf-c-ink'         => gf_iapp_opt_color( 'body', 'ink' ),
		'--gf-c-ink-2'       => gf_iapp_opt_color( 'body', 'ink' ),
		'--gf-c-mute'        => gf_iapp_opt_color( 'body', 'mute' ),
		'--gf-c-mute-2'      => gf_iapp_opt_color( 'body', 'mute' ),
		'--gf-c-line'        => gf_iapp_opt_color( 'body', 'line' ),
		'--gf-c-accent'      => gf_iapp_opt_color( 'body', 'accent' ),
		'--gf-c-accent-soft' => gf_iapp_opt_color( 'body', 'accent_soft' ),
		'--gf-c-accent-dark' => gf_iapp_opt_color( 'body', 'accent' ),
		'--gf-c-bg-alt'      => '#f3f3f1',
	);

	// ── 2. Tipografía desktop (defaults sin media query). ──
	$typo_desktop = array(
		'--gf-f-title'    => gf_iapp_opt_typo( 'h1', 'desktop' ) . 'px',
		'--gf-f-h2'       => gf_iapp_opt_typo( 'h2', 'desktop' ) . 'px',
		'--gf-f-h3'       => gf_iapp_opt_typo( 'h3', 'desktop' ) . 'px',
		'--gf-f-dek'      => gf_iapp_opt_typo( 'dek', 'desktop' ) . 'px',
		'--gf-f-body-sz'  => gf_iapp_opt_typo( 'body', 'desktop' ) . 'px',
		'--gf-f-body-lg'  => ( gf_iapp_opt_typo( 'body', 'desktop' ) + 2 ) . 'px',
		'--gf-f-label'    => gf_iapp_opt_typo( 'label', 'desktop' ) . 'px',
		'--gf-f-small'    => gf_iapp_opt_typo( 'small', 'desktop' ) . 'px',
	);

	// ── 3. Layout / spacing vars. ──
	$layout_vars = array(
		'--gf-wrap'     => gf_iapp_opt( 'spacing_section_wrap', $defs['spacing']['section_wrap']['default'] ) . '%',
		'--gf-wrap-max' => gf_iapp_opt( 'spacing_section_max',  $defs['spacing']['section_max']['default'] ) . 'px',
	);

	$all_vars = array_merge( $body_vars, $typo_desktop, $layout_vars );

	// ── Construcción del CSS ──
	$out  = "/* gf-iapp dynamic CSS — generated from Customizer */\n";
	$out .= "body.gf-iapp-standalone,\n.gf-blog-article {\n";
	foreach ( $all_vars as $k => $v ) {
		$out .= "  {$k}: " . gf_iapp_escape_css_value( $v ) . ";\n";
	}
	$out .= "}\n";

	// ── Body standalone directo (no usa las vars). ──
	$out .= "body.gf-iapp-standalone {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'body', 'bg' ) ) . ";\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'body', 'ink' ) ) . ";\n";
	$out .= "}\n";

	// ── Nav mínima (override directo, no usa vars generales). ──
	$out .= ".gf-iapp-nav {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'nav', 'bg' ) ) . ";\n";
	$out .= '  border-bottom-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'nav', 'line' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-iapp-nav .gf-iapp-logo {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'nav', 'ink' ) ) . ";\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'nav', 'desktop' ) . "px;\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_nav', $defs['weights']['nav']['default'] ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-iapp-nav .gf-iapp-back {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'nav', 'mute' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-iapp-nav .gf-iapp-back:hover {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'nav', 'accent' ) ) . ";\n";
	$out .= "}\n";

	// ── Masthead (color + padding + letter-spacing). ──
	$masthead_py = intval( gf_iapp_opt( 'spacing_masthead_py', $defs['spacing']['masthead_py']['default'] ) );
	$out .= ".gf-blog-article .gf-masthead {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'masthead', 'bg' ) ) . ";\n";
	$out .= '  border-bottom-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'masthead', 'line' ) ) . ";\n";
	$out .= '  padding: ' . $masthead_py . 'px 0 ' . max( 0, $masthead_py - 8 ) . "px;\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-masthead .gf-brand {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'masthead', 'ink' ) ) . ";\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'masthead_brand', 'desktop' ) . "px;\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_masthead', $defs['weights']['masthead']['default'] ) ) . ";\n";
	$out .= '  letter-spacing: ' . gf_iapp_escape_css_value( gf_iapp_opt( 'extra_ls_masthead', $defs['extras']['ls_masthead']['default'] ) ) . "px;\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-masthead .gf-brand em {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'masthead', 'accent' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-masthead .gf-tag {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'masthead', 'mute' ) ) . ";\n";
	$out .= "}\n";

	// ── Article head (padding + h1 pesos + letter-spacing + kicker color). ──
	$head_py = intval( gf_iapp_opt( 'spacing_head_py', $defs['spacing']['head_py']['default'] ) );
	$out .= ".gf-blog-article .gf-article-head {\n";
	$out .= '  padding: ' . $head_py . 'px 0 ' . max( 0, $head_py - 24 ) . "px;\n";
	$out .= '  border-bottom-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'head', 'line' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-art-kicker {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'head', 'accent' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-article-head h1 {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'head', 'ink' ) ) . ";\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_h1', $defs['weights']['h1']['default'] ) ) . ";\n";
	$out .= '  letter-spacing: ' . gf_iapp_escape_css_value( gf_iapp_opt( 'extra_ls_h1', $defs['extras']['ls_h1']['default'] ) ) . "px;\n";
	$out .= '  line-height: ' . gf_iapp_escape_css_value( gf_iapp_opt( 'extra_lh_h1', $defs['extras']['lh_h1']['default'] ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-article-head .gf-dek {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'head', 'mute' ) ) . ";\n";
	$out .= "}\n";

	// ── TL;DR box. ──
	$tldr_p = intval( gf_iapp_opt( 'spacing_tldr_p', $defs['spacing']['tldr_p']['default'] ) );
	$out .= ".gf-blog-article .gf-art-tldr {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'tldr', 'bg' ) ) . ";\n";
	$out .= '  border-left-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'tldr', 'line' ) ) . ";\n";
	$out .= '  padding: ' . $tldr_p . 'px ' . ( $tldr_p + 4 ) . "px;\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-art-tldr .gf-lab,\n.gf-blog-article .gf-art-tldr .gf-credit {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'tldr', 'accent' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-art-tldr p {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'tldr', 'ink' ) ) . ";\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'tldr_text', 'desktop' ) . "px;\n";
	$out .= "}\n";

	// ── Lectura selector. ──
	$out .= ".gf-blog-article .gf-lectura {\n";
	$out .= '  border-top-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'line' ) ) . ";\n";
	$out .= '  border-bottom-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'line' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-lectura-lab {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'mute' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-lectura-title {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'ink' ) ) . ";\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'lectura_title', 'desktop' ) . "px;\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-lec-opt {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'bg' ) ) . ";\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'ink' ) ) . ";\n";
	$out .= '  border-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'line' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-lec-opt:hover {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'accent_soft' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-lec-opt.on {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'ink' ) ) . ";\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'bg' ) ) . ";\n";
	$out .= '  border-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'lectura', 'ink' ) ) . ";\n";
	$out .= "}\n";

	// ── Body del artículo (H2/H3 sizes + weights + blockquote). ──
	$out .= ".gf-blog-article .gf-art-body {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'body', 'ink' ) ) . ";\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'body', 'desktop' ) . "px;\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_body', $defs['weights']['body']['default'] ) ) . ";\n";
	$out .= '  line-height: ' . gf_iapp_escape_css_value( gf_iapp_opt( 'extra_lh_body', $defs['extras']['lh_body']['default'] ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-art-body h2 {\n";
	$out .= "  font-family: var(--gf-f-sans);\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'h2', 'desktop' ) . "px;\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_h2', $defs['weights']['h2']['default'] ) ) . ";\n";
	$out .= "  letter-spacing: -0.3px;\n";
	$out .= "  line-height: 1.25;\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'body', 'ink' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-art-body h3 {\n";
	$out .= "  font-family: var(--gf-f-sans);\n";
	$out .= '  font-size: ' . gf_iapp_opt_typo( 'h3', 'desktop' ) . "px;\n";
	$out .= '  font-weight: ' . intval( gf_iapp_opt( 'weight_h3', $defs['weights']['h3']['default'] ) ) . ";\n";
	$out .= "  letter-spacing: 0;\n";
	$out .= "  line-height: 1.3;\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'body', 'ink' ) ) . ";\n";
	$out .= "}\n";
	$out .= "/* Drop cap desactivado */\n";
	$out .= ".gf-blog-article .gf-art-body p:first-of-type::first-letter {\n";
	$out .= "  font-size: inherit; font-weight: inherit; float: none;\n";
	$out .= "  line-height: inherit; padding: 0; color: inherit;\n";
	$out .= "}\n";

	// ── CAFÉ box. ──
	$cafe_p = intval( gf_iapp_opt( 'spacing_cafe_p', $defs['spacing']['cafe_p']['default'] ) );
	$out .= ".gf-blog-article .gf-cafe-box {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'cafe', 'bg' ) ) . ";\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'cafe', 'ink' ) ) . ";\n";
	$out .= '  border-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'cafe', 'line' ) ) . ";\n";
	$out .= '  padding: ' . $cafe_p . 'px ' . ( $cafe_p + 4 ) . "px;\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-cafe-box .lab {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'cafe', 'accent' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-cafe-box .formula strong,\n.gf-blog-article .gf-cafe-box .formula b {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'cafe', 'accent' ) ) . ";\n";
	$out .= "}\n";

	// ── Sidebar. ──
	$out .= ".gf-blog-article .gf-side-box {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'sidebar', 'bg' ) ) . ";\n";
	$out .= '  border-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'sidebar', 'line' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-side-box .gf-lab {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'sidebar', 'accent' ) ) . ";\n";
	$out .= "}\n";
	$out .= ".gf-blog-article .gf-pull-quote {\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'sidebar', 'ink' ) ) . ";\n";
	$out .= "}\n";

	// ── Footer del artículo. ──
	$out .= ".gf-blog-article .gf-blog-footer {\n";
	$out .= '  background: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'footer', 'bg' ) ) . ";\n";
	$out .= '  color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'footer', 'ink' ) ) . ";\n";
	$out .= '  border-top-color: ' . gf_iapp_escape_css_value( gf_iapp_opt_color( 'footer', 'line' ) ) . ";\n";
	$out .= "}\n";

	// ── Layout gap + padding. ──
	$layout_py  = intval( gf_iapp_opt( 'spacing_layout_py',  $defs['spacing']['layout_py']['default'] ) );
	$layout_gap = intval( gf_iapp_opt( 'spacing_layout_gap', $defs['spacing']['layout_gap']['default'] ) );
	$out .= ".gf-blog-article .gf-art-layout {\n";
	$out .= '  padding: ' . $layout_py . "px 0;\n";
	$out .= '  gap: ' . $layout_gap . "px;\n";
	$out .= "}\n";

	/*
	 * ─── Media queries por dispositivo ─────────────
	 *  Sobreescribimos las CSS vars de tamaños en tablet y mobile.
	 */
	$tablet = array(
		'--gf-f-title'   => gf_iapp_opt_typo( 'h1', 'tablet' ) . 'px',
		'--gf-f-h2'      => gf_iapp_opt_typo( 'h2', 'tablet' ) . 'px',
		'--gf-f-h3'      => gf_iapp_opt_typo( 'h3', 'tablet' ) . 'px',
		'--gf-f-dek'     => gf_iapp_opt_typo( 'dek', 'tablet' ) . 'px',
		'--gf-f-body-sz' => gf_iapp_opt_typo( 'body', 'tablet' ) . 'px',
		'--gf-f-label'   => gf_iapp_opt_typo( 'label', 'tablet' ) . 'px',
		'--gf-f-small'   => gf_iapp_opt_typo( 'small', 'tablet' ) . 'px',
	);
	$mobile = array(
		'--gf-f-title'   => gf_iapp_opt_typo( 'h1', 'mobile' ) . 'px',
		'--gf-f-h2'      => gf_iapp_opt_typo( 'h2', 'mobile' ) . 'px',
		'--gf-f-h3'      => gf_iapp_opt_typo( 'h3', 'mobile' ) . 'px',
		'--gf-f-dek'     => gf_iapp_opt_typo( 'dek', 'mobile' ) . 'px',
		'--gf-f-body-sz' => gf_iapp_opt_typo( 'body', 'mobile' ) . 'px',
		'--gf-f-label'   => gf_iapp_opt_typo( 'label', 'mobile' ) . 'px',
		'--gf-f-small'   => gf_iapp_opt_typo( 'small', 'mobile' ) . 'px',
	);

	$out .= "@media (max-width: 1024px) {\n  body.gf-iapp-standalone, .gf-blog-article {\n";
	foreach ( $tablet as $k => $v ) {
		$out .= "    {$k}: " . gf_iapp_escape_css_value( $v ) . ";\n";
	}
	$out .= "  }\n";
	$out .= "  .gf-blog-article .gf-article-head h1 { font-size: " . gf_iapp_opt_typo( 'h1', 'tablet' ) . "px; }\n";
	$out .= "  .gf-blog-article .gf-masthead .gf-brand { font-size: " . gf_iapp_opt_typo( 'masthead_brand', 'tablet' ) . "px; }\n";
	$out .= "}\n";

	$out .= "@media (max-width: 640px) {\n  body.gf-iapp-standalone, .gf-blog-article {\n";
	foreach ( $mobile as $k => $v ) {
		$out .= "    {$k}: " . gf_iapp_escape_css_value( $v ) . ";\n";
	}
	$out .= "  }\n";
	$out .= "  .gf-blog-article .gf-article-head h1 { font-size: " . gf_iapp_opt_typo( 'h1', 'mobile' ) . "px; }\n";
	$out .= "  .gf-blog-article .gf-masthead .gf-brand { font-size: " . gf_iapp_opt_typo( 'masthead_brand', 'mobile' ) . "px; }\n";
	$out .= "  .gf-iapp-nav .gf-iapp-logo { font-size: " . gf_iapp_opt_typo( 'nav', 'mobile' ) . "px; }\n";
	$out .= "}\n";

	return $out;
}

/**
 * Escapa valores que van dentro de CSS — básico anti-injection.
 *
 * @param string $v
 * @return string
 */
function gf_iapp_escape_css_value( $v ) {
	$v = (string) $v;
	// Quitamos cualquier cosa que no sea alfanumérica, espacios, #, ., %, +, -, comas, paréntesis.
	$v = preg_replace( '/[^\w\s#.,%+\-()]/', '', $v );
	return $v;
}
