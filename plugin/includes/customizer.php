<?php
/**
 * customizer.php
 *
 * Registra un Panel propio ("IA en Primera Plana — Blog") con 16
 * secciones dentro, siguiendo el patrón del theme v23c.
 *
 * Todas las settings son `type => 'option'` (no theme_mod) para que
 * si el día de mañana el usuario cambia de theme, los ajustes del
 * blog no se pierdan.
 *
 * @package GF\IAPrimeraPlana
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizadores reutilizables.
 */
function gf_iapp_sanitize_choice( $val, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$choices = $control ? $control->choices : array();
	return array_key_exists( $val, $choices ) ? $val : $setting->default;
}
function gf_iapp_sanitize_float( $val ) {
	return is_numeric( $val ) ? (string) floatval( $val ) : '';
}
function gf_iapp_sanitize_url_or_empty( $val ) {
	$val = trim( (string) $val );
	if ( '' === $val ) {
		return '';
	}
	return esc_url_raw( $val );
}

/**
 * Registro principal — hook `customize_register`.
 *
 * @param WP_Customize_Manager $c
 * @return void
 */
function gf_iapp_customize_register( $c ) {
	$defs = gf_iapp_defaults();

	/*
	 * ─────────────────────────────────────────────────────
	 *  Panel raíz
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_panel( 'gf_iapp_blog', array(
		'title'       => __( 'IA en Primera Plana — Blog', 'gf-ia-primera-plana' ),
		'description' => __( 'Personaliza todo el diario: colores por sección, tipografías por dispositivo, pesos, espaciado y textos. Los cambios solo afectan a las vistas del plugin (single de artículo + archive).', 'gf-ia-primera-plana' ),
		'priority'    => 160,
	) );

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 1 — Contenido base
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_content', array(
		'title'    => __( '① Textos principales (nombre, nav)', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 10,
	) );

	$content_fields = array(
		'masthead_brand_1' => array( 'Masthead — brand parte 1',  'text' ),
		'masthead_brand_2' => array( 'Masthead — brand parte 2 (itálica)', 'text' ),
		'masthead_tagline' => array( 'Masthead — tagline',        'textarea' ),
		'nav_logo'         => array( 'Nav — logo',                'text' ),
		'nav_back_text'    => array( 'Nav — texto link "Volver"', 'text' ),
		'nav_back_url'     => array( 'Nav — URL link "Volver" (vacío = home/#blog)', 'url' ),
	);
	$pri = 10;
	foreach ( $content_fields as $k => $meta ) {
		$id = "gf_iapp_content_{$k}";
		$c->add_setting( $id, array(
			'default'           => $defs['content'][ $k ],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'url' === $meta[1] ? 'gf_iapp_sanitize_url_or_empty' : ( 'textarea' === $meta[1] ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
		) );
		$c->add_control( $id, array(
			'label'    => $meta[0],
			'section'  => 'gf_iapp_s_content',
			'type'     => 'textarea' === $meta[1] ? 'textarea' : ( 'url' === $meta[1] ? 'url' : 'text' ),
			'priority' => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 2 — Labels y copy UI
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_labels', array(
		'title'    => __( '② Textos del artículo (TL;DR, lectura, preguntas)', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 15,
	) );

	$label_fields = array(
		'tldr_label'         => array( 'TL;DR — label',                 'text' ),
		'tldr_credit'        => array( 'TL;DR — crédito',               'text' ),
		'lectura_label'      => array( 'Lectura — label',               'text' ),
		'lectura_title'      => array( 'Lectura — título',              'text' ),
		'lectura_opt_facil'  => array( 'Lectura — opción Fácil',        'text' ),
		'lectura_opt_normal' => array( 'Lectura — opción Normal',       'text' ),
		'lectura_opt_experto'=> array( 'Lectura — opción Experto',      'text' ),
		'preguntas_label'    => array( 'Preguntas — label',             'text' ),
		'preguntas_title'    => array( 'Preguntas — título',            'text' ),
		'preguntas_foot'     => array( 'Preguntas — pie de sección',    'text' ),
		'sidebar_progress_label' => array( 'Sidebar — label progreso',  'text' ),
		'sidebar_author_label'   => array( 'Sidebar — label autor',     'text' ),
	);
	$pri = 10;
	foreach ( $label_fields as $k => $meta ) {
		$id = "gf_iapp_content_{$k}";
		$c->add_setting( $id, array(
			'default'           => $defs['content'][ $k ],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$c->add_control( $id, array(
			'label'    => $meta[0],
			'section'  => 'gf_iapp_s_labels',
			'type'     => 'text',
			'priority' => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 3 — Autor, footer y redes
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_author_footer', array(
		'title'    => __( '③ Autor, footer y redes sociales', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 20,
	) );

	$af_fields = array(
		'author_role'     => array( 'Autor — rol',                  'text' ),
		'author_bio'      => array( 'Autor — bio (sidebar)',        'textarea' ),
		'footer_name'     => array( 'Footer — nombre',              'text' ),
		'footer_year'     => array( 'Footer — año',                 'text' ),
		'footer_rights'   => array( 'Footer — derechos',            'text' ),
		'social_linkedin' => array( 'LinkedIn URL',                 'url' ),
		'social_whatsapp' => array( 'WhatsApp número (sin +)',      'text' ),
	);
	$pri = 10;
	foreach ( $af_fields as $k => $meta ) {
		$id = "gf_iapp_content_{$k}";
		$c->add_setting( $id, array(
			'default'           => $defs['content'][ $k ],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'url' === $meta[1] ? 'gf_iapp_sanitize_url_or_empty' : ( 'textarea' === $meta[1] ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
		) );
		$c->add_control( $id, array(
			'label'    => $meta[0],
			'section'  => 'gf_iapp_s_author_footer',
			'type'     => 'textarea' === $meta[1] ? 'textarea' : ( 'url' === $meta[1] ? 'url' : 'text' ),
			'priority' => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 4 — Archive (/blog/articulos/)
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_archive', array(
		'title'    => __( '④ Página de archivo (listado)', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 25,
	) );

	$archive_fields = array(
		'archive_kicker' => array( 'Kicker',             'text' ),
		'archive_h1'     => array( 'Título H1',          'text' ),
		'archive_sub'    => array( 'Subtítulo',          'textarea' ),
		'archive_empty'  => array( 'Mensaje sin artículos', 'textarea' ),
	);
	$pri = 10;
	foreach ( $archive_fields as $k => $meta ) {
		$id = "gf_iapp_content_{$k}";
		$c->add_setting( $id, array(
			'default'           => $defs['content'][ $k ],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'textarea' === $meta[1] ? 'sanitize_textarea_field' : 'sanitize_text_field',
		) );
		$c->add_control( $id, array(
			'label'    => $meta[0],
			'section'  => 'gf_iapp_s_archive',
			'type'     => 'textarea' === $meta[1] ? 'textarea' : 'text',
			'priority' => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Secciones 5–13 — COLORES por sección × 6 slots
	 * ─────────────────────────────────────────────────────
	 */
	$slot_labels = array(
		'bg'          => 'Fondo',
		'ink'         => 'Texto principal',
		'mute'        => 'Texto secundario',
		'line'        => 'Línea / borde',
		'accent'      => 'Acento',
		'accent_soft' => 'Acento suave',
	);

	$color_sections_order = array( 'nav', 'masthead', 'head', 'tldr', 'lectura', 'body', 'cafe', 'sidebar', 'footer' );
	$priority = 30;
	foreach ( $color_sections_order as $section_key ) {
		$section_def = $defs['colors'][ $section_key ];
		$section_id  = "gf_iapp_s_color_{$section_key}";

		$c->add_section( $section_id, array(
			'title'    => sprintf( __( 'Color: %s', 'gf-ia-primera-plana' ), $section_def['label'] ),
			'panel'    => 'gf_iapp_blog',
			'priority' => $priority,
		) );

		$sub_pri = 10;
		foreach ( $slot_labels as $slot => $slot_label ) {
			$setting_id = "gf_iapp_color_{$section_key}_{$slot}";
			$c->add_setting( $setting_id, array(
				'default'           => $section_def[ $slot ],
				'type'              => 'option',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'sanitize_hex_color',
			) );
			$c->add_control( new WP_Customize_Color_Control( $c, $setting_id, array(
				'label'    => $slot_label,
				'section'  => $section_id,
				'priority' => $sub_pri,
			) ) );
			$sub_pri += 5;
		}

		$priority += 2;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Secciones 14–16 — TIPOGRAFÍA × 3 dispositivos
	 * ─────────────────────────────────────────────────────
	 */
	$devices = array(
		'desktop' => array( 'label' => 'Tipografía: Computadora', 'idx' => 0, 'priority' => 70 ),
		'tablet'  => array( 'label' => 'Tipografía: Tablet',      'idx' => 1, 'priority' => 72 ),
		'mobile'  => array( 'label' => 'Tipografía: Teléfono',    'idx' => 2, 'priority' => 74 ),
	);

	foreach ( $devices as $device_key => $device ) {
		$section_id = "gf_iapp_s_typo_{$device_key}";
		$c->add_section( $section_id, array(
			'title'    => __( $device['label'], 'gf-ia-primera-plana' ),
			'panel'    => 'gf_iapp_blog',
			'priority' => $device['priority'],
		) );

		$sub_pri = 10;
		foreach ( $defs['typo'] as $elem_key => $elem_def ) {
			$setting_id = "gf_iapp_typo_{$elem_key}_{$device_key}";
			$default    = $elem_def['sizes'][ $device['idx'] ];
			$c->add_setting( $setting_id, array(
				'default'           => $default,
				'type'              => 'option',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'absint',
			) );
			$c->add_control( $setting_id, array(
				'label'       => $elem_def['label'] . ' (px)',
				'section'     => $section_id,
				'type'        => 'number',
				'input_attrs' => array( 'min' => 6, 'max' => 200, 'step' => 1 ),
				'priority'    => $sub_pri,
			) );
			$sub_pri += 5;
		}
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 17 — Pesos y extras (letter/line)
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_weights', array(
		'title'    => __( 'Grosor de letras (bold, regular, etc.)', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 80,
	) );

	$weight_choices = array(
		'300' => 'Light',
		'400' => 'Regular',
		'500' => 'Medium',
		'600' => 'SemiBold',
		'700' => 'Bold',
		'800' => 'ExtraBold',
		'900' => 'Black',
	);
	$pri = 10;
	foreach ( $defs['weights'] as $w_key => $w_def ) {
		$setting_id = "gf_iapp_weight_{$w_key}";
		$c->add_setting( $setting_id, array(
			'default'           => $w_def['default'],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		$c->add_control( $setting_id, array(
			'label'    => 'Peso ' . $w_def['label'],
			'section'  => 'gf_iapp_s_weights',
			'type'     => 'select',
			'choices'  => $weight_choices,
			'priority' => $pri,
		) );
		$pri += 5;
	}

	foreach ( $defs['extras'] as $e_key => $e_def ) {
		$setting_id = "gf_iapp_extra_{$e_key}";
		$c->add_setting( $setting_id, array(
			'default'           => $e_def['default'],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'gf_iapp_sanitize_float',
		) );
		$c->add_control( $setting_id, array(
			'label'       => $e_def['label'],
			'section'     => 'gf_iapp_s_weights',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => $e_def['min'],
				'max'  => $e_def['max'],
				'step' => $e_def['step'],
			),
			'priority'    => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  Sección 18 — Espaciado
	 * ─────────────────────────────────────────────────────
	 */
	$c->add_section( 'gf_iapp_s_spacing', array(
		'title'    => __( 'Espaciado (márgenes y padding)', 'gf-ia-primera-plana' ),
		'panel'    => 'gf_iapp_blog',
		'priority' => 85,
	) );

	$pri = 10;
	foreach ( $defs['spacing'] as $s_key => $s_def ) {
		$setting_id = "gf_iapp_spacing_{$s_key}";
		$c->add_setting( $setting_id, array(
			'default'           => $s_def['default'],
			'type'              => 'option',
			'transport'         => 'postMessage',
			'sanitize_callback' => 'absint',
		) );
		$c->add_control( $setting_id, array(
			'label'       => $s_def['label'],
			'section'     => 'gf_iapp_s_spacing',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => isset( $s_def['min'] ) ? $s_def['min'] : 0,
				'max'  => isset( $s_def['max'] ) ? $s_def['max'] : 500,
				'step' => 1,
			),
			'priority'    => $pri,
		) );
		$pri += 5;
	}

	/*
	 * ─────────────────────────────────────────────────────
	 *  HOME EDITORIAL (V1) — secciones 19 a 24
	 * ─────────────────────────────────────────────────────
	 */

	// Helper local — registra un grupo de fields de content.
	$register_content_group = function( $section_id, $title, $priority, $fields ) use ( $c, $defs ) {
		$c->add_section( $section_id, array(
			'title'    => $title,
			'panel'    => 'gf_iapp_blog',
			'priority' => $priority,
		) );
		$sub_pri = 10;
		foreach ( $fields as $k => $meta ) {
			$id       = "gf_iapp_content_{$k}";
			$field_type = $meta[1];
			$default  = isset( $defs['content'][ $k ] ) ? $defs['content'][ $k ] : '';

			$c->add_setting( $id, array(
				'default'           => $default,
				'type'              => 'option',
				'transport'         => 'postMessage',
				'sanitize_callback' => 'url' === $field_type
					? 'gf_iapp_sanitize_url_or_empty'
					: ( 'textarea' === $field_type || 'html' === $field_type
						? 'wp_kses_post'
						: 'sanitize_text_field' ),
			) );
			$c->add_control( $id, array(
				'label'    => $meta[0],
				'section'  => $section_id,
				'type'     => ( 'textarea' === $field_type || 'html' === $field_type )
					? 'textarea'
					: ( 'url' === $field_type ? 'url' : 'text' ),
				'priority' => $sub_pri,
			) );
			$sub_pri += 5;
		}
	};

	// 19 — Home: Cabecera (lo que se ve arriba del todo).
	$register_content_group( 'gf_iapp_s_home_masthead', __( 'Home — Cabecera', 'gf-ia-primera-plana' ), 90, array(
		'dateline_location'   => array( 'Ubicación (ej: "En vivo · Santiago, Chile")', 'text' ),
		'masthead_sub'        => array( 'Subtítulo debajo del nombre',   'textarea' ),
	) );

	// 20 — Home: Banner del curso.
	$register_content_group( 'gf_iapp_s_home_nudge', __( 'Home — Banner del curso', 'gf-ia-primera-plana' ), 92, array(
		'course_nudge_text' => array( 'Texto del banner (permite HTML)',  'html' ),
		'course_nudge_btn'  => array( 'Texto del botón',                  'text' ),
		'course_nudge_url'  => array( 'URL del botón',                    'url' ),
	) );

	// 21 — Home: Breves del día.
	$register_content_group( 'gf_iapp_s_home_breves', __( 'Home — Breves del día (5 noticias cortas)', 'gf-ia-primera-plana' ), 94, array(
		'breves_label' => array( 'Breves — label',         'text' ),
		'breves_h2'    => array( 'Breves — título',        'text' ),
		'breves_ts'    => array( 'Breves — timestamp',     'text' ),
		'breve_1_n'    => array( 'Breve 1 — n°',           'text' ),
		'breve_1_txt'  => array( 'Breve 1 — texto (HTML)', 'html' ),
		'breve_1_when' => array( 'Breve 1 — cuándo',       'text' ),
		'breve_2_n'    => array( 'Breve 2 — n°',           'text' ),
		'breve_2_txt'  => array( 'Breve 2 — texto (HTML)', 'html' ),
		'breve_2_when' => array( 'Breve 2 — cuándo',       'text' ),
		'breve_3_n'    => array( 'Breve 3 — n°',           'text' ),
		'breve_3_txt'  => array( 'Breve 3 — texto (HTML)', 'html' ),
		'breve_3_when' => array( 'Breve 3 — cuándo',       'text' ),
		'breve_4_n'    => array( 'Breve 4 — n°',           'text' ),
		'breve_4_txt'  => array( 'Breve 4 — texto (HTML)', 'html' ),
		'breve_4_when' => array( 'Breve 4 — cuándo',       'text' ),
		'breve_5_n'    => array( 'Breve 5 — n°',           'text' ),
		'breve_5_txt'  => array( 'Breve 5 — texto (HTML)', 'html' ),
		'breve_5_when' => array( 'Breve 5 — cuándo',       'text' ),
	) );

	// 22 — Artículo individual: CAFÉ box + Next + Curso.
	$register_content_group( 'gf_iapp_s_single_extras', __( 'Artículo — Método CAFÉ, siguiente y curso', 'gf-ia-primera-plana' ), 96, array(
		'cafe_box_label'   => array( 'CAFÉ — label',                'text' ),
		'cafe_box_formula' => array( 'CAFÉ — fórmula (HTML)',       'html' ),
		'next_art_label'   => array( 'Next — label',                'text' ),
		'curso_label'      => array( 'Curso — label',               'text' ),
		'curso_h4'         => array( 'Curso — nombre',              'text' ),
		'curso_text'       => array( 'Curso — descripción',         'textarea' ),
		'curso_btn_text'   => array( 'Curso — botón texto',         'text' ),
		'curso_btn_url'    => array( 'Curso — botón URL',           'url' ),
	) );

	// 23 — Vista de sección (taxonomy view).
	$register_content_group( 'gf_iapp_s_seccion', __( 'Vista de sección (categorías)', 'gf-ia-primera-plana' ), 98, array(
		'seccion_sup'        => array( 'Hero — superior',     'text' ),
		'seccion_filter_all' => array( 'Filtro "Todos"',      'text' ),
	) );
}
add_action( 'customize_register', 'gf_iapp_customize_register' );

/**
 * Enqueue del JS de live preview en el preview frame del Customizer.
 *
 * @return void
 */
function gf_iapp_customize_preview_js() {
	wp_enqueue_script(
		'gf-iapp-customizer-preview',
		GF_IAPP_URL . 'assets/js/customizer-preview.js',
		array( 'jquery', 'customize-preview' ),
		GF_IAPP_VERSION,
		true
	);
}
add_action( 'customize_preview_init', 'gf_iapp_customize_preview_js' );
