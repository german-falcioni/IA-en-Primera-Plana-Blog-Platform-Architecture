<?php
/**
 * YAML frontmatter parser minimalista.
 *
 * NO soporta YAML completo — solo lo necesario para MOLDE-articulo.md:
 *
 *   - Scalars: string (quoted o unquoted), int, bool, null.
 *   - Literal blocks con `|`.
 *   - Listas de scalars.
 *   - Listas de mappings (2 niveles).
 *   - Comentarios `#` al final de línea (fuera de strings quoted).
 *   - Comentarios de línea completa `#...`.
 *
 * NO soporta:
 *   - Flow style ({a:b} o [a,b]).
 *   - Nested mappings más allá de listas de mappings.
 *   - Folded scalars `>`.
 *   - Anchors, aliases, tags.
 *   - Multi-documento.
 *
 * Si el día de mañana el molde necesita algo más complejo, se
 * reemplaza este parser por Symfony Yaml (vía Composer).
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parsea un string YAML (frontmatter) y devuelve array asociativo.
 *
 * @param string $yaml Contenido YAML puro (sin los --- delimitadores).
 * @return array|WP_Error
 */
function gf_iapp_yaml_parse( $yaml ) {
	$yaml  = str_replace( "\r\n", "\n", (string) $yaml );
	$lines = explode( "\n", $yaml );

	$i = 0;
	try {
		$result = gf_iapp_yaml_parse_block( $lines, $i, 0 );
	} catch ( \Exception $e ) {
		return new \WP_Error( 'gf_yaml_parse_error', $e->getMessage() );
	}

	return $result;
}

/**
 * Parsea un bloque (mapping) a partir del índice dado.
 *
 * @param array $lines       Lista de líneas.
 * @param int   $i           Índice mutable (por referencia).
 * @param int   $indent_base Indentación mínima que debe respetar el bloque.
 * @return array
 * @throws \Exception Si el parseo falla.
 */
function gf_iapp_yaml_parse_block( array $lines, int &$i, int $indent_base ): array {
	$result = array();
	$count  = count( $lines );

	while ( $i < $count ) {
		$line = $lines[ $i ];

		// Saltear vacías y comentarios.
		if ( gf_iapp_yaml_is_blank_or_comment( $line ) ) {
			$i++;
			continue;
		}

		$ind = gf_iapp_yaml_indent( $line );
		if ( $ind < $indent_base ) {
			return $result;
		}

		$content = substr( $line, $ind );

		// Si empieza con `-`, estamos dentro de una lista y el bloque terminó.
		if ( 0 === strpos( $content, '- ' ) || '-' === rtrim( $content ) ) {
			return $result;
		}

		// Tiene que ser `key:` o `key: value`.
		if ( ! preg_match( '/^([A-Za-z0-9_\-]+)\s*:(.*)$/', $content, $m ) ) {
			throw new \Exception( 'Línea YAML inválida: ' . $line );
		}

		$key         = $m[1];
		$value_raw   = ltrim( $m[2] );
		$value_clean = gf_iapp_yaml_strip_comment( $value_raw );
		$value_clean = trim( $value_clean );

		// Caso 1: `key: |` literal block.
		if ( '|' === $value_clean ) {
			$i++;
			$result[ $key ] = gf_iapp_yaml_read_literal_block( $lines, $i, $ind );
			continue;
		}

		// Caso 2: `key:` sin valor → sub-mapping o lista.
		if ( '' === $value_clean ) {
			$i++;

			// Buscar próxima línea no-vacía / no-comentario.
			$peek_i = $i;
			while ( $peek_i < $count && gf_iapp_yaml_is_blank_or_comment( $lines[ $peek_i ] ) ) {
				$peek_i++;
			}

			if ( $peek_i >= $count ) {
				$result[ $key ] = '';
				continue;
			}

			$peek_line = $lines[ $peek_i ];
			$peek_ind  = gf_iapp_yaml_indent( $peek_line );

			if ( $peek_ind <= $ind ) {
				// No hay hijo real → valor vacío.
				$result[ $key ] = '';
				continue;
			}

			$peek_content = substr( $peek_line, $peek_ind );
			if ( 0 === strpos( $peek_content, '- ' ) || '-' === rtrim( $peek_content ) ) {
				$result[ $key ] = gf_iapp_yaml_parse_list( $lines, $i, $peek_ind );
			} else {
				$result[ $key ] = gf_iapp_yaml_parse_block( $lines, $i, $peek_ind );
			}
			continue;
		}

		// Caso 3: `key: value` scalar.
		$result[ $key ] = gf_iapp_yaml_parse_scalar( $value_clean );
		$i++;
	}

	return $result;
}

/**
 * Parsea una lista (secuencia) a partir de la indentación dada.
 *
 * @param array $lines       Lista de líneas.
 * @param int   $i           Índice mutable (por referencia).
 * @param int   $indent_base Indentación exacta de cada `-`.
 * @return array
 * @throws \Exception
 */
function gf_iapp_yaml_parse_list( array $lines, int &$i, int $indent_base ): array {
	$result = array();
	$count  = count( $lines );

	while ( $i < $count ) {
		$line = $lines[ $i ];
		if ( gf_iapp_yaml_is_blank_or_comment( $line ) ) {
			$i++;
			continue;
		}

		$ind = gf_iapp_yaml_indent( $line );
		if ( $ind < $indent_base ) {
			return $result;
		}
		if ( $ind > $indent_base ) {
			// Extraña. Lo ignoramos.
			$i++;
			continue;
		}

		$content = substr( $line, $ind );
		if ( 0 !== strpos( $content, '-' ) ) {
			return $result;
		}

		// Sacar el `-` y el espacio siguiente.
		$after_dash = ltrim( substr( $content, 1 ) );

		// Caso A: `- key: value` → item es mapping.
		if ( preg_match( '/^([A-Za-z0-9_\-]+)\s*:(.*)$/', $after_dash, $m ) ) {
			$mapping = array();

			// Primer par clave/valor del mapping va en la misma línea del `-`.
			$first_key   = $m[1];
			$first_value = trim( gf_iapp_yaml_strip_comment( ltrim( $m[2] ) ) );

			if ( '|' === $first_value ) {
				$i++;
				$mapping[ $first_key ] = gf_iapp_yaml_read_literal_block( $lines, $i, $indent_base );
			} elseif ( '' === $first_value ) {
				$mapping[ $first_key ] = '';
				$i++;
			} else {
				$mapping[ $first_key ] = gf_iapp_yaml_parse_scalar( $first_value );
				$i++;
			}

			// Pares siguientes del mismo item (indentados más que el `-`).
			$child_indent = $indent_base + 2;
			while ( $i < $count ) {
				$next = $lines[ $i ];
				if ( gf_iapp_yaml_is_blank_or_comment( $next ) ) {
					$i++;
					continue;
				}
				$next_ind = gf_iapp_yaml_indent( $next );
				if ( $next_ind < $child_indent ) {
					break;
				}
				$next_content = substr( $next, $next_ind );

				// Si arranca con `-` al mismo nivel child, es un sub-item y
				// para este molde NO soportamos listas anidadas: cortamos.
				if ( 0 === strpos( $next_content, '- ' ) ) {
					break;
				}

				if ( ! preg_match( '/^([A-Za-z0-9_\-]+)\s*:(.*)$/', $next_content, $mm ) ) {
					break;
				}

				$k = $mm[1];
				$v = trim( gf_iapp_yaml_strip_comment( ltrim( $mm[2] ) ) );

				if ( '|' === $v ) {
					$i++;
					$mapping[ $k ] = gf_iapp_yaml_read_literal_block( $lines, $i, $child_indent );
				} elseif ( '' === $v ) {
					$mapping[ $k ] = '';
					$i++;
				} else {
					$mapping[ $k ] = gf_iapp_yaml_parse_scalar( $v );
					$i++;
				}
			}

			$result[] = $mapping;
			continue;
		}

		// Caso B: `- scalar` item simple.
		$result[] = gf_iapp_yaml_parse_scalar( trim( gf_iapp_yaml_strip_comment( $after_dash ) ) );
		$i++;
	}

	return $result;
}

/**
 * Lee un literal block (`|`) leyendo todas las líneas con indentación
 * mayor a la base. Preserva saltos de línea, strippea indentación común.
 *
 * @param array $lines     Lista de líneas.
 * @param int   $i         Índice mutable.
 * @param int   $base_key  Indentación del `key:` que abrió el block.
 * @return string
 */
function gf_iapp_yaml_read_literal_block( array $lines, int &$i, int $base_key ): string {
	$count           = count( $lines );
	$collected       = array();
	$block_indent    = null;

	while ( $i < $count ) {
		$line = $lines[ $i ];

		// Línea vacía → preserva como salto si ya arrancamos.
		if ( '' === trim( $line ) ) {
			$collected[] = '';
			$i++;
			continue;
		}

		$ind = gf_iapp_yaml_indent( $line );

		// Si la indentación NO es mayor a la clave, el block terminó.
		if ( $ind <= $base_key ) {
			break;
		}

		// Primera línea con contenido fija la indentación del block.
		if ( null === $block_indent ) {
			$block_indent = $ind;
		}

		// Remover prefijo de block_indent (con fallback si hay líneas con menos).
		$strip = min( $block_indent, $ind );
		$collected[] = substr( $line, $strip );
		$i++;
	}

	// Spec YAML `|` (clip): strippear blanks extra, preservar UN newline final.
	while ( count( $collected ) > 1 && '' === end( $collected ) ) {
		array_pop( $collected );
	}

	$out = implode( "\n", $collected );
	// Si terminó con línea vacía, implode deja ya el \n. Si no, agregar uno.
	if ( '' !== $out && "\n" !== substr( $out, -1 ) ) {
		$out .= "\n";
	}
	return $out;
}

/**
 * Parsea un scalar YAML (string, int, bool, null, quoted, unquoted).
 *
 * @param string $raw Valor ya trimeado y sin comentario de trailing.
 * @return string|int|bool|null
 */
function gf_iapp_yaml_parse_scalar( $raw ) {
	$raw = (string) $raw;
	if ( '' === $raw ) {
		return '';
	}

	// Quoted double.
	if ( strlen( $raw ) >= 2 && '"' === $raw[0] && '"' === substr( $raw, -1 ) ) {
		$inner = substr( $raw, 1, -1 );
		return str_replace( array( '\\"', "\\n", "\\t" ), array( '"', "\n", "\t" ), $inner );
	}

	// Quoted single.
	if ( strlen( $raw ) >= 2 && "'" === $raw[0] && "'" === substr( $raw, -1 ) ) {
		return str_replace( "''", "'", substr( $raw, 1, -1 ) );
	}

	// Null.
	$lower = strtolower( $raw );
	if ( 'null' === $lower || '~' === $raw ) {
		return null;
	}

	// Bool.
	if ( 'true'  === $lower || 'yes' === $lower ) {
		return true;
	}
	if ( 'false' === $lower || 'no'  === $lower ) {
		return false;
	}

	// Int.
	if ( preg_match( '/^-?\d+$/', $raw ) ) {
		return intval( $raw );
	}

	// Float.
	if ( preg_match( '/^-?\d+\.\d+$/', $raw ) ) {
		return floatval( $raw );
	}

	// Unquoted string.
	return $raw;
}

/**
 * Devuelve true si la línea está vacía o es un comentario de línea completa.
 *
 * @param string $line Línea cruda.
 * @return bool
 */
function gf_iapp_yaml_is_blank_or_comment( string $line ): bool {
	$t = ltrim( $line );
	if ( '' === $t ) {
		return true;
	}
	return '#' === $t[0];
}

/**
 * Mide la indentación de una línea (cantidad de espacios al inicio).
 *
 * @param string $line Línea cruda.
 * @return int
 */
function gf_iapp_yaml_indent( string $line ): int {
	$i = 0;
	$len = strlen( $line );
	while ( $i < $len && ' ' === $line[ $i ] ) {
		$i++;
	}
	return $i;
}

/**
 * Remueve un comentario trailing `# ...` de un valor, respetando
 * strings quoted. Solo corta en `#` que venga después de espacio
 * (para no romper valores como `#hashtag`).
 *
 * @param string $value Valor crudo (ya sin la key:).
 * @return string
 */
function gf_iapp_yaml_strip_comment( string $value ): string {
	$len    = strlen( $value );
	$quote  = null;
	$result = '';

	for ( $k = 0; $k < $len; $k++ ) {
		$c = $value[ $k ];
		if ( null !== $quote ) {
			$result .= $c;
			if ( $c === $quote && ( $k === 0 || '\\' !== $value[ $k - 1 ] ) ) {
				$quote = null;
			}
			continue;
		}
		if ( '"' === $c || "'" === $c ) {
			$quote = $c;
			$result .= $c;
			continue;
		}
		if ( '#' === $c ) {
			// Solo cortar si viene precedido de espacio o es inicio.
			if ( 0 === $k || ' ' === $value[ $k - 1 ] || "\t" === $value[ $k - 1 ] ) {
				return rtrim( $result );
			}
		}
		$result .= $c;
	}

	return $result;
}
