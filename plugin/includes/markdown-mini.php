<?php
/**
 * Markdown mini parser.
 *
 * Convierte el Markdown de los bodies del molde a HTML que matchea
 * la estética del mockup (h2 serif, drop cap en el primer párrafo,
 * blockquote con borde accent, tabla con tipografía del blog).
 *
 * Cubre SOLO lo que aparece en MOLDE-articulo.md:
 *
 *   - h2 (##) y h3 (###)
 *   - Párrafos (bloques separados por línea vacía)
 *   - Blockquotes (>), multi-línea
 *   - Listas no ordenadas (- item) y ordenadas (1. item)
 *   - Tablas GFM mínimas
 *   - Bold **x** / __x__
 *   - Italic *x* / _x_
 *   - Inline code `x`
 *   - Links [texto](url)
 *   - Fenced div `:::cafe-box ... :::` (pandoc style)
 *   - Comentarios HTML `<!-- -->` → se eliminan
 *
 * NO soporta: footnotes, task lists, setext headings, code fences
 * multi-línea ``` (para v1 no los usamos en el molde), atajos HTML
 * crudos más complejos.
 *
 * Si el molde crece, se reemplaza por Parsedown Extra.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convierte markdown a HTML.
 *
 * @param string $md Markdown source.
 * @return string HTML.
 */
function gf_iapp_markdown_to_html( $md ) {
	$md = str_replace( "\r\n", "\n", (string) $md );

	// Remover comentarios HTML completos (multi-línea).
	$md = preg_replace( '/<!--.*?-->/s', '', $md );

	// Separar en "bloques" por doble salto de línea.
	$blocks = preg_split( '/\n\s*\n/', trim( $md ) );
	$html   = '';

	foreach ( $blocks as $block ) {
		$block = trim( $block, "\n" );
		if ( '' === $block ) {
			continue;
		}
		$html .= gf_iapp_md_render_block( $block ) . "\n";
	}

	return trim( $html );
}

/**
 * Renderiza un bloque completo a HTML.
 *
 * @param string $block Texto del bloque.
 * @return string HTML.
 */
function gf_iapp_md_render_block( $block ) {
	// Fenced div `:::cafe-box`.
	if ( preg_match( '/^:::([a-z0-9\-]+)\s*\n(.*)\n:::\s*$/s', $block, $m ) ) {
		return gf_iapp_md_render_fenced_div( $m[1], $m[2] );
	}

	// Tabla GFM: primera línea con | y segunda con separadores ---.
	$lines = explode( "\n", $block );
	if ( count( $lines ) >= 2
		&& false !== strpos( $lines[0], '|' )
		&& preg_match( '/^\s*\|?[\s\-:|]+\|?\s*$/', $lines[1] )
	) {
		return gf_iapp_md_render_table( $lines );
	}

	// Blockquote.
	if ( 0 === strpos( ltrim( $lines[0] ), '>' ) ) {
		return gf_iapp_md_render_blockquote( $lines );
	}

	// Heading h3.
	if ( preg_match( '/^###\s+(.+)$/', $lines[0] ) && count( $lines ) === 1 ) {
		$text = preg_replace( '/^###\s+/', '', $lines[0] );
		return '<h3>' . gf_iapp_md_inline( $text ) . '</h3>';
	}

	// Heading h2.
	if ( preg_match( '/^##\s+(.+)$/', $lines[0] ) && count( $lines ) === 1 ) {
		$text = preg_replace( '/^##\s+/', '', $lines[0] );
		return '<h2>' . gf_iapp_md_inline( $text ) . '</h2>';
	}

	// Lista no ordenada.
	if ( preg_match( '/^\s*-\s+/', $lines[0] ) ) {
		return gf_iapp_md_render_list( $lines, 'ul' );
	}

	// Lista ordenada.
	if ( preg_match( '/^\s*\d+\.\s+/', $lines[0] ) ) {
		return gf_iapp_md_render_list( $lines, 'ol' );
	}

	// Párrafo por defecto.
	$text = implode( ' ', array_map( 'trim', $lines ) );
	return '<p>' . gf_iapp_md_inline( $text ) . '</p>';
}

/**
 * Renderiza un fenced div tipo `:::cafe-box`.
 *
 * @param string $name Nombre del div.
 * @param string $body Contenido crudo (con `label:` y `formula:`).
 * @return string HTML.
 */
function gf_iapp_md_render_fenced_div( $name, $body ) {
	$name = sanitize_html_class( $name );

	if ( 'cafe-box' === $name ) {
		$label   = '';
		$formula = '';
		foreach ( explode( "\n", $body ) as $line ) {
			if ( preg_match( '/^\s*label\s*:\s*(.*)$/i', $line, $m ) ) {
				$label = trim( $m[1] );
			} elseif ( preg_match( '/^\s*formula\s*:\s*(.*)$/i', $line, $m ) ) {
				$formula = trim( $m[1] );
			}
		}
		$label_html   = gf_iapp_md_inline( $label );
		$formula_html = gf_iapp_md_inline( $formula );
		return '<div class="gf-cafe-box">'
			. '<span class="lab"><span class="ai">✦</span> ' . $label_html . '</span>'
			. '<div class="formula">' . $formula_html . '</div>'
			. '</div>';
	}

	// Genérico.
	$body_html = gf_iapp_md_inline( $body );
	return '<div class="gf-fenced gf-' . esc_attr( $name ) . '">' . $body_html . '</div>';
}

/**
 * Renderiza una tabla GFM.
 *
 * @param array $lines Líneas del bloque.
 * @return string HTML.
 */
function gf_iapp_md_render_table( array $lines ) {
	$cells_from = function ( $line ) {
		$line = trim( $line );
		$line = preg_replace( '/^\||\|$/', '', $line );
		$cells = array_map( 'trim', explode( '|', $line ) );
		return $cells;
	};

	$header = $cells_from( $lines[0] );
	$rows   = array();
	for ( $r = 2; $r < count( $lines ); $r++ ) {
		if ( '' === trim( $lines[ $r ] ) ) {
			continue;
		}
		$rows[] = $cells_from( $lines[ $r ] );
	}

	$html  = '<table class="gf-table"><thead><tr>';
	foreach ( $header as $h ) {
		$html .= '<th>' . gf_iapp_md_inline( $h ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$html .= '<tr>';
		foreach ( $row as $c ) {
			$html .= '<td>' . gf_iapp_md_inline( $c ) . '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table>';
	return $html;
}

/**
 * Renderiza un blockquote (posible multi-línea).
 *
 * @param array $lines Líneas del bloque (todas empiezan con >).
 * @return string HTML.
 */
function gf_iapp_md_render_blockquote( array $lines ) {
	$collected = array();
	foreach ( $lines as $line ) {
		$line = ltrim( $line );
		if ( 0 === strpos( $line, '>' ) ) {
			$collected[] = ltrim( substr( $line, 1 ) );
		} else {
			$collected[] = $line;
		}
	}
	$text = implode( ' ', array_map( 'trim', $collected ) );
	return '<blockquote>' . gf_iapp_md_inline( $text ) . '</blockquote>';
}

/**
 * Renderiza una lista (ordenada o no).
 *
 * @param array  $lines Líneas del bloque.
 * @param string $tag   'ul' u 'ol'.
 * @return string HTML.
 */
function gf_iapp_md_render_list( array $lines, $tag ) {
	$items = array();
	$re    = ( 'ul' === $tag ) ? '/^\s*-\s+(.*)$/' : '/^\s*\d+\.\s+(.*)$/';
	foreach ( $lines as $line ) {
		if ( preg_match( $re, $line, $m ) ) {
			$items[] = gf_iapp_md_inline( $m[1] );
		}
	}
	$html = "<$tag>";
	foreach ( $items as $it ) {
		$html .= '<li>' . $it . '</li>';
	}
	$html .= "</$tag>";
	return $html;
}

/**
 * Procesa formato inline: bold, italic, code, links.
 *
 * @param string $text Texto plano con marcas.
 * @return string HTML inline.
 */
function gf_iapp_md_inline( $text ) {
	// Proteger `code` inline con placeholders para que los
	// símbolos de dentro no se interpreten.
	$codes = array();
	$text  = preg_replace_callback(
		'/`([^`\n]+)`/',
		function ( $m ) use ( &$codes ) {
			$codes[] = $m[1];
			return "\x00CODE" . ( count( $codes ) - 1 ) . "\x00";
		},
		$text
	);

	// Escape básico.
	$text = esc_html( $text );

	// Links [text](url).
	$text = preg_replace_callback(
		'/\[([^\]]+)\]\(([^)]+)\)/',
		function ( $m ) {
			return '<a href="' . esc_url( $m[2] ) . '">' . $m[1] . '</a>';
		},
		$text
	);

	// Bold **x** o __x__.
	$text = preg_replace( '/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $text );
	$text = preg_replace( '/__([^_\n]+)__/',     '<strong>$1</strong>', $text );

	// Italic *x* o _x_ (solo si no es ** ya procesado).
	$text = preg_replace( '/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $text );
	$text = preg_replace( '/(?<!_)_([^_\n]+)_(?!_)/',     '<em>$1</em>', $text );

	// Restaurar codes.
	$text = preg_replace_callback(
		"/\x00CODE(\d+)\x00/",
		function ( $m ) use ( $codes ) {
			return '<code>' . esc_html( $codes[ (int) $m[1] ] ) . '</code>';
		},
		$text
	);

	return $text;
}
