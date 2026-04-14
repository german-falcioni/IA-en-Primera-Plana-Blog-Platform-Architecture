<?php
/**
 * settings-defaults.php
 *
 * Única fuente de verdad para todos los valores por defecto del
 * Customizer del plugin. Tanto customizer.php (para registrar
 * settings) como dynamic-css.php (para fallback) leen de acá.
 *
 * Patrón: array anidado por categoría → subcategoría → slot → default.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults completos del plugin.
 *
 * @return array
 */
function gf_iapp_defaults() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}

	$cache = array(

		/*
		 * ─────────────────────────────────────────────────────
		 *  CONTENIDO — strings visibles
		 * ─────────────────────────────────────────────────────
		 */
		'content' => array(
			// Masthead del diario.
			'masthead_brand_1'    => 'IA en',
			'masthead_brand_2'    => 'Primera Plana',
			'masthead_tagline'    => 'El diario de Germán Falcioni sobre IA aplicada',

			// Navbar mínima del artículo.
			'nav_logo'            => 'Germán Falcioni',
			'nav_back_text'       => '← Volver al blog',
			'nav_back_url'        => '', // Vacío = usa blog_nav_url del theme o home/#blog.

			// TL;DR box (mockup v2 usa "TL;DR" + "✦ Resumido con Claude al publicar").
			'tldr_label'          => 'TL;DR',
			'tldr_credit'         => '✦ Resumido con Claude al publicar',

			// Selector de lectura.
			'lectura_label'       => 'Reescritura con IA',
			'lectura_title'       => 'Leelo como…',
			'lectura_opt_facil'   => 'Fácil',
			'lectura_opt_normal'  => 'Normal',
			'lectura_opt_experto' => 'Experto',

			// Preguntas (mockup v2 "Seguí explorando" + "¿Querés profundizar en algo del artículo?").
			'preguntas_label'     => 'Seguí explorando',
			'preguntas_title'     => '¿Querés profundizar en algo del artículo?',
			'preguntas_foot'      => '',

			// Sidebar autor.
			'author_role'         => 'Consultor en IA aplicada',
			'author_bio'          => '+12 años en tecnología. +100 personas formadas en Claude. Base en Punta del Este, Uruguay.',

			// Progreso sidebar.
			'sidebar_progress_label' => 'Tu progreso',
			'sidebar_author_label'   => 'Sobre el autor',

			// Footer del artículo.
			'footer_name'         => 'germán falcioni',
			'footer_year'         => '2026',
			'footer_rights'       => '© Todos los derechos reservados',

			// Redes.
			'social_linkedin'     => 'https://www.linkedin.com/in/germanfalcioni/',
			'social_whatsapp'     => '59894118081',

			// Archive (/blog/articulos/).
			'archive_kicker'      => 'IA en Primera Plana',
			'archive_h1'          => 'Todas las ediciones',
			'archive_sub'         => 'Publicaciones cortas, guías prácticas y lecturas de fondo sobre cómo usar IA sin perderse en el ruido.',
			'archive_empty'       => 'Todavía no hay artículos publicados. Volvé pronto.',

			/* ─── HOME V1 — Masthead editorial ─── */
			'dateline_edicion'    => 'EDICIÓN #042',
			'dateline_fecha'      => 'Sábado 11 de abril 2026',
			'dateline_location'   => 'En vivo · Punta del Este, Uruguay',
			'masthead_sub'        => 'La IA es más fácil de entender y de usar de lo que parece.',
			'masthead_meta_new'   => '3 artículos nuevos hoy',
			'masthead_meta_ai'    => 'Portada generada con Claude · 08:03',
			'masthead_meta_count' => '0 ediciones publicadas',

			/* ─── HOME V1 — Carta del editor ─── */
			'editor_label'        => 'Del editor',
			'editor_msg'          => '"Hoy abrimos con el Método CAFÉ — el marco que uso yo mismo todos los días. Quédense hasta las Breves: Anthropic acaba de soltar algo grande."',
			'editor_sign'         => 'GF<br>11 · 04 · 2026',

			/* ─── HOME V1 — Ediciones anteriores ─── */
			'editions_h3'         => 'Ediciones anteriores',
			'editions_count'      => 'Archivo',

			/* ─── HOME V1 — Portada (fallback cuando no hay artículo destacado) ─── */
			'portada_kicker'      => 'Primera Plana · Guía Práctica',
			'portada_tldr_label'  => 'TL;DR',
			'portada_tldr_credit' => '✦ Resumido con Claude al publicar',
			'portada_caption'     => 'Ilustración editorial · Generada con Claude para la edición #042',

			/* ─── HOME V1 — Sección Guía Práctica ─── */
			'home_guia_h2'        => 'Guía Práctica',
			'home_guia_count'     => '3 nuevas hoy',

			/* ─── HOME V1 — Tarjetas del curso (3 previews) ─── */
			'guia_card_1_tag'     => 'Del curso',
			'guia_card_1_kicker'  => 'Vista previa · Método CAFÉ',
			'guia_card_1_title'   => 'El Método CAFÉ en 2 minutos',
			'guia_card_1_dek'     => 'Cuatro letras. Un marco. La diferencia entre IA genérica y IA hecha para vos.',
			'guia_card_1_meta'    => 'Clase 4 · 3 min',
			'guia_card_1_url'     => '#',

			'guia_card_2_tag'     => 'Del curso',
			'guia_card_2_kicker'  => 'Vista previa · Integraciones',
			'guia_card_2_title'   => 'Claude leyendo tu Drive en vivo',
			'guia_card_2_dek'     => 'Conectá tu Drive y hacé que Claude trabaje con tus documentos sin copiar-pegar.',
			'guia_card_2_meta'    => 'Clase 12 · 4 min',
			'guia_card_2_url'     => '#',

			'guia_card_3_tag'     => 'Del curso',
			'guia_card_3_kicker'  => 'Vista previa · Claude Desktop',
			'guia_card_3_title'   => 'MCP: la llave que abre Claude Desktop',
			'guia_card_3_dek'     => 'Tu compu, tu agenda, tu WhatsApp — todo al alcance de un chat.',
			'guia_card_3_meta'    => 'Clase 22 · 5 min',
			'guia_card_3_url'     => '#',

			/* ─── HOME V1 — Course nudge CTA ─── */
			'course_nudge_text'   => 'Estas son algunas de las <b>35 clases</b> de <em>Claude al Máximo</em>. El curso completo, con Método CAFÉ, MCP, Cowork y desafío final.',
			'course_nudge_btn'    => 'Ver en Udemy →',
			'course_nudge_url'    => 'https://www.udemy.com/course/claude-al-maximo-el-curso-completo-en-espanol/?referralCode=DCA9575CBA2CFF7733D8',

			/* ─── HOME V1 — Dato del día ─── */
			'dato_label'          => '✦ El dato de la edición',
			'dato_num'             => '73',
			'dato_num_suffix'     => '%',
			'dato_copy'           => '"…de los profesionales que usan IA diariamente no aplican ningún marco estructurado al escribir sus prompts. El otro 27% obtiene resultados 4x mejores."',
			'dato_source'         => 'Fuente: Encuesta Anthropic 2026 · Destacado por Claude',

			/* ─── HOME V1 — Breves del día ─── */
			'breves_label'        => 'Breves del día',
			'breves_h2'           => 'Lo que está pasando',
			'breves_ts'           => 'Actualizado 08:03 GMT-3',
			'breve_1_n'           => '01',
			'breve_1_txt'         => '<b>Anthropic</b> libera nueva versión de Claude con ventana de contexto ampliada a un millón de tokens para uso empresarial.',
			'breve_1_when'        => 'Hace 3h',
			'breve_2_n'           => '02',
			'breve_2_txt'         => '<b>OpenAI</b> anuncia integración nativa de ChatGPT con hojas de cálculo de Google, compitiendo directo con Microsoft Copilot.',
			'breve_2_when'        => 'Hace 5h',
			'breve_3_n'           => '03',
			'breve_3_txt'         => '<b>Google</b> muestra un nuevo modo de Gemini orientado a análisis de datos que trabaja sin salir del navegador.',
			'breve_3_when'        => 'Hace 8h',
			'breve_4_n'           => '04',
			'breve_4_txt'         => '<b>Meta</b> abre Llama 4 con licencia comercial más permisiva y promete contextos largos por default.',
			'breve_4_when'        => 'Ayer',
			'breve_5_n'           => '05',
			'breve_5_txt'         => '<b>Uruguay</b> suma 12 nuevos cursos de IA en universidades públicas para el segundo semestre de 2026.',
			'breve_5_when'        => 'Ayer',

			/* ─── SECCIÓN V3 ─── */
			'seccion_sup'         => 'Sección del blog',
			'seccion_filter_all'  => 'Todos',

			/* ─── SINGLE V2 — CAFÉ box defaults ─── */
			'cafe_box_label'      => 'El Método CAFÉ en una línea',
			'cafe_box_formula'    => '<b>C</b>ontexto + <b>A</b>cción + <b>F</b>ormato + <b>E</b>stilo',

			/* ─── SINGLE V2 — Next article label ─── */
			'next_art_label'      => 'Siguiente artículo',

			/* ─── SINGLE V2 — Curso relacionado (sidebar dark) ─── */
			'curso_label'         => '✦ Curso relacionado',
			'curso_h4'            => 'Claude al Máximo',
			'curso_text'          => '35 clases, 20 recursos, Método CAFÉ en profundidad, MCP, Cowork y desafío final de 20 entregables.',
			'curso_btn_text'      => 'Ver en Udemy →',
			'curso_btn_url'       => 'https://www.udemy.com/course/claude-al-maximo-el-curso-completo-en-espanol/?referralCode=DCA9575CBA2CFF7733D8',
		),

		/*
		 * ─────────────────────────────────────────────────────
		 *  COLORES — por sección × 6 slots
		 * ─────────────────────────────────────────────────────
		 *  Slots estándar:
		 *    bg          = fondo
		 *    ink         = texto principal
		 *    mute        = texto secundario
		 *    line        = bordes / líneas
		 *    accent      = acento (naranja)
		 *    accent_soft = acento suave (fondo de boxes)
		 */
		'colors' => array(
			'nav' => array(
				'label'       => 'Nav mínima',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#e6e6e4',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'masthead' => array(
				'label'       => 'Masthead diario',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'head' => array(
				'label'       => 'Encabezado artículo',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'tldr' => array(
				'label'       => 'TL;DR box',
				'bg'          => '#f5e6df',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#CC785C',
				'accent'      => '#B86549',
				'accent_soft' => '#f5e6df',
			),
			'lectura' => array(
				'label'       => 'Selector de lectura',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'body' => array(
				'label'       => 'Cuerpo del artículo',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#c0c0c0',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'cafe' => array(
				'label'       => 'CAFÉ box',
				'bg'          => '#0a0a0a',
				'ink'         => '#fdfdfc',
				'mute'        => '#c0c0c0',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'sidebar' => array(
				'label'       => 'Sidebar',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
			'footer' => array(
				'label'       => 'Footer artículo',
				'bg'          => '#fdfdfc',
				'ink'         => '#0a0a0a',
				'mute'        => '#555555',
				'line'        => '#0a0a0a',
				'accent'      => '#CC785C',
				'accent_soft' => '#f5e6df',
			),
		),

		/*
		 * ─────────────────────────────────────────────────────
		 *  TIPOGRAFÍA — tamaños por elemento × dispositivo
		 * ─────────────────────────────────────────────────────
		 *  [desktop, tablet, mobile] en px.
		 */
		'typo' => array(
			'masthead_brand' => array( 'label' => 'Masthead brand',  'sizes' => array( 32, 26, 22 ) ),
			'nav'            => array( 'label' => 'Nav mínima',      'sizes' => array( 18, 16, 15 ) ),
			'h1'             => array( 'label' => 'Título H1',       'sizes' => array( 76, 56, 40 ) ),
			'dek'            => array( 'label' => 'Bajada / dek',    'sizes' => array( 30, 26, 22 ) ),
			'h2'             => array( 'label' => 'Subtítulo H2',    'sizes' => array( 30, 26, 22 ) ),
			'h3'             => array( 'label' => 'Subtítulo H3',    'sizes' => array( 24, 22, 20 ) ),
			'body'           => array( 'label' => 'Cuerpo body',     'sizes' => array( 22, 20, 18 ) ),
			'tldr_text'      => array( 'label' => 'TL;DR text',      'sizes' => array( 24, 22, 18 ) ),
			'lectura_title'  => array( 'label' => 'Lectura título',  'sizes' => array( 32, 28, 22 ) ),
			'label'          => array( 'label' => 'Labels',          'sizes' => array( 16, 14, 13 ) ),
			'small'          => array( 'label' => 'Texto pequeño',   'sizes' => array( 14, 13, 12 ) ),
		),

		/*
		 * ─────────────────────────────────────────────────────
		 *  PESOS, line-height, letter-spacing
		 * ─────────────────────────────────────────────────────
		 */
		'weights' => array(
			'h1'       => array( 'label' => 'H1',        'default' => '800' ),
			'h2'       => array( 'label' => 'H2',        'default' => '700' ),
			'h3'       => array( 'label' => 'H3',        'default' => '700' ),
			'body'     => array( 'label' => 'Body',      'default' => '400' ),
			'label'    => array( 'label' => 'Labels',    'default' => '700' ),
			'nav'      => array( 'label' => 'Nav',       'default' => '500' ),
			'masthead' => array( 'label' => 'Masthead',  'default' => '800' ),
		),

		'extras' => array(
			'ls_h1'       => array( 'label' => 'Letter-spacing H1 (px)',     'default' => '-2',   'min' => -10, 'max' => 10,  'step' => 0.5 ),
			'ls_masthead' => array( 'label' => 'Letter-spacing masthead',    'default' => '-0.5', 'min' => -5,  'max' => 5,   'step' => 0.1 ),
			'lh_h1'       => array( 'label' => 'Line-height H1',             'default' => '1.0',  'min' => 0.8, 'max' => 1.5, 'step' => 0.02 ),
			'lh_body'     => array( 'label' => 'Line-height body',           'default' => '1.75', 'min' => 1.2, 'max' => 2.4, 'step' => 0.05 ),
		),

		/*
		 * ─────────────────────────────────────────────────────
		 *  ESPACIADO
		 * ─────────────────────────────────────────────────────
		 */
		'spacing' => array(
			'masthead_py'     => array( 'label' => 'Padding masthead (px)',          'default' => '32',  'min' => 0, 'max' => 120 ),
			'head_py'         => array( 'label' => 'Padding encabezado (px)',        'default' => '72',  'min' => 0, 'max' => 160 ),
			'layout_py'       => array( 'label' => 'Padding layout body (px)',       'default' => '64',  'min' => 0, 'max' => 160 ),
			'layout_gap'      => array( 'label' => 'Gap body/sidebar (px)',          'default' => '80',  'min' => 0, 'max' => 160 ),
			'tldr_p'          => array( 'label' => 'Padding TL;DR box (px)',         'default' => '32',  'min' => 0, 'max' => 80 ),
			'cafe_p'          => array( 'label' => 'Padding CAFÉ box (px)',          'default' => '32',  'min' => 0, 'max' => 80 ),
			'section_wrap'    => array( 'label' => 'Ancho del artículo (%)',         'default' => '88',  'min' => 50, 'max' => 100 ),
			'section_max'     => array( 'label' => 'Ancho máximo del artículo (px)', 'default' => '1680','min' => 800, 'max' => 2400 ),
		),
	);

	return $cache;
}

/**
 * Lee una option del plugin con fallback al default.
 *
 * @param string $key    Clave sin el prefijo gf_iapp_.
 * @param mixed  $default Fallback si la option no existe.
 * @return mixed
 */
function gf_iapp_opt( $key, $default = '' ) {
	$v = get_option( 'gf_iapp_' . $key, null );
	if ( null === $v || '' === $v || false === $v ) {
		return $default;
	}
	return $v;
}

/**
 * Lee un string de contenido.
 *
 * @param string $key Clave dentro de defaults['content'].
 * @return string
 */
function gf_iapp_opt_content( $key ) {
	$defs    = gf_iapp_defaults();
	$default = isset( $defs['content'][ $key ] ) ? $defs['content'][ $key ] : '';
	return gf_iapp_opt( 'content_' . $key, $default );
}

/**
 * Lee un color por sección y slot.
 *
 * @param string $section Sección (nav, masthead, head, ...).
 * @param string $slot    Slot (bg, ink, mute, line, accent, accent_soft).
 * @return string
 */
function gf_iapp_opt_color( $section, $slot ) {
	$defs    = gf_iapp_defaults();
	$default = isset( $defs['colors'][ $section ][ $slot ] ) ? $defs['colors'][ $section ][ $slot ] : '#000000';
	return gf_iapp_opt( "color_{$section}_{$slot}", $default );
}

/**
 * Lee un tamaño tipográfico.
 *
 * @param string $element Elemento (h1, h2, body, ...).
 * @param string $device  desktop|tablet|mobile.
 * @return int
 */
function gf_iapp_opt_typo( $element, $device ) {
	$map  = array( 'desktop' => 0, 'tablet' => 1, 'mobile' => 2 );
	$defs = gf_iapp_defaults();
	$idx  = isset( $map[ $device ] ) ? $map[ $device ] : 0;
	$def  = isset( $defs['typo'][ $element ]['sizes'][ $idx ] ) ? $defs['typo'][ $element ]['sizes'][ $idx ] : 16;
	return intval( gf_iapp_opt( "typo_{$element}_{$device}", $def ) );
}
