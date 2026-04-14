/**
 * customizer-preview.js
 *
 * Live preview para el panel "IA en Primera Plana — Blog" del Customizer.
 * Cuando el usuario mueve un slider o cambia un color, actualizamos
 * el preview al instante sin recargar el iframe.
 *
 * Dos estrategias:
 *   1. Content strings → reemplazo directo de .textContent en los
 *      selectores correspondientes.
 *   2. Colores / tipografía / spacing → inyección de una <style>
 *      id="gf-iapp-live" con las reglas necesarias. Cada cambio
 *      reemplaza su regla específica vía un diccionario in-memory.
 *
 * Para no complicarla, cada setting de color/tipo tiene un handler
 * que sobreescribe una CSS custom property en el scope apropiado.
 */
(function ($) {
	'use strict';

	if (typeof wp === 'undefined' || !wp.customize) {
		return;
	}

	/*
	 * ─── helpers ───────────────────────────────────────
	 */
	var liveStyle = null;
	var liveRules = {};

	function getLiveStyle() {
		if (!liveStyle) {
			liveStyle = document.getElementById('gf-iapp-live-preview');
			if (!liveStyle) {
				liveStyle = document.createElement('style');
				liveStyle.id = 'gf-iapp-live-preview';
				document.head.appendChild(liveStyle);
			}
		}
		return liveStyle;
	}

	function setRule(key, css) {
		liveRules[key] = css;
		getLiveStyle().textContent = Object.values(liveRules).join('\n');
	}

	function setCssVar(scope, varName, value) {
		setRule(scope + '||' + varName, scope + ' { ' + varName + ': ' + value + '; }');
	}

	function setProp(selector, prop, value) {
		setRule(selector + '||' + prop, selector + ' { ' + prop + ': ' + value + '; }');
	}

	function escHtml(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	/*
	 * ─── CONTENIDO (strings) ──────────────────────────
	 *  Mapa: setting_id → función que actualiza el DOM.
	 */
	var contentHandlers = {
		masthead_brand_1: function (v) {
			var el = document.querySelector('.gf-masthead .gf-brand');
			if (el) {
				var em = el.querySelector('em');
				var emText = em ? em.textContent : '';
				el.innerHTML = escHtml(v) + ' <em>' + escHtml(emText) + '</em>';
			}
		},
		masthead_brand_2: function (v) {
			var em = document.querySelector('.gf-masthead .gf-brand em');
			if (em) em.textContent = v;
		},
		masthead_tagline: function (v) {
			var el = document.querySelector('.gf-masthead .gf-tag');
			if (el) el.textContent = v;
		},
		nav_logo: function (v) {
			var el = document.querySelector('.gf-iapp-nav .gf-iapp-logo');
			if (el) el.textContent = v;
		},
		nav_back_text: function (v) {
			var el = document.querySelector('.gf-iapp-nav .gf-iapp-back');
			if (el) el.textContent = v;
		},
		tldr_label: function (v) {
			var el = document.querySelector('.gf-art-tldr .gf-lab');
			if (el) el.textContent = v;
		},
		tldr_credit: function (v) {
			var el = document.querySelector('.gf-art-tldr .gf-credit');
			if (el) el.textContent = v;
		},
		lectura_label: function (v) {
			var el = document.querySelector('.gf-lectura-lab span:last-child');
			if (el) el.textContent = v;
		},
		lectura_title: function (v) {
			var el = document.querySelector('.gf-lectura-title');
			if (el) el.textContent = v;
		},
		lectura_opt_facil: function (v) {
			var el = document.querySelector('.gf-lec-opt[data-nivel="facil"]');
			if (el) el.textContent = v;
		},
		lectura_opt_normal: function (v) {
			var el = document.querySelector('.gf-lec-opt[data-nivel="normal"]');
			if (el) el.textContent = v;
		},
		lectura_opt_experto: function (v) {
			var el = document.querySelector('.gf-lec-opt[data-nivel="experto"]');
			if (el) el.textContent = v;
		},
		preguntas_title: function (v) {
			var el = document.querySelector('.gf-preguntas h2');
			if (el) el.textContent = v;
		},
		author_role: function (v) {
			var el = document.querySelector('.gf-author-mini .gf-role');
			if (el) el.textContent = v;
		},
		author_bio: function (v) {
			var box = document.querySelector('.gf-art-side .gf-side-box:last-child p');
			if (box) box.textContent = v;
		},
		footer_name: function (v) {
			var el = document.querySelector('.gf-blog-footer .gf-copy .gf-name');
			if (el) el.textContent = v;
		},
		footer_year: function (v) {
			// El segundo span dentro de .gf-copy suele ser el año.
			var spans = document.querySelectorAll('.gf-blog-footer .gf-copy span');
			if (spans.length >= 2) spans[1].textContent = v;
		},
		footer_rights: function (v) {
			var el = document.querySelector('.gf-blog-footer .gf-copy .gf-rights');
			if (el) el.textContent = v;
		}
	};

	Object.keys(contentHandlers).forEach(function (key) {
		wp.customize('gf_iapp_content_' + key, function (value) {
			value.bind(contentHandlers[key]);
		});
	});

	/*
	 * ─── COLORES × sección × slot ─────────────────────
	 */
	var colorSections = ['nav', 'masthead', 'head', 'tldr', 'lectura', 'body', 'cafe', 'sidebar', 'footer'];
	var colorSlots = ['bg', 'ink', 'mute', 'line', 'accent', 'accent_soft'];

	// Map a CSS custom property var por (sección, slot) para el body.
	// Como dynamic-css.php escribe reglas específicas a cada selector,
	// replicamos aquí los selectores clave para live preview.
	function applyColor(section, slot, value) {
		var scope = 'body.gf-iapp-standalone, .gf-blog-article';

		// Body section → CSS vars globales.
		if (section === 'body') {
			var varMap = { bg: '--gf-c-bg', ink: '--gf-c-ink', mute: '--gf-c-mute', line: '--gf-c-line', accent: '--gf-c-accent', accent_soft: '--gf-c-accent-soft' };
			if (varMap[slot]) setCssVar(scope, varMap[slot], value);
			if (slot === 'bg') setProp('body.gf-iapp-standalone', 'background', value);
			if (slot === 'ink') setProp('body.gf-iapp-standalone', 'color', value);
			return;
		}

		// Nav mínima.
		if (section === 'nav') {
			if (slot === 'bg')   setProp('.gf-iapp-nav', 'background', value);
			if (slot === 'line') setProp('.gf-iapp-nav', 'border-bottom-color', value);
			if (slot === 'ink')  setProp('.gf-iapp-nav .gf-iapp-logo', 'color', value);
			if (slot === 'mute') setProp('.gf-iapp-nav .gf-iapp-back', 'color', value);
			if (slot === 'accent') setProp('.gf-iapp-nav .gf-iapp-back:hover', 'color', value);
			return;
		}

		// Masthead.
		if (section === 'masthead') {
			if (slot === 'bg')     setProp('.gf-blog-article .gf-masthead', 'background', value);
			if (slot === 'line')   setProp('.gf-blog-article .gf-masthead', 'border-bottom-color', value);
			if (slot === 'ink')    setProp('.gf-blog-article .gf-masthead .gf-brand', 'color', value);
			if (slot === 'mute')   setProp('.gf-blog-article .gf-masthead .gf-tag', 'color', value);
			if (slot === 'accent') setProp('.gf-blog-article .gf-masthead .gf-brand em', 'color', value);
			return;
		}

		// Head.
		if (section === 'head') {
			if (slot === 'line')   setProp('.gf-blog-article .gf-article-head', 'border-bottom-color', value);
			if (slot === 'ink')    setProp('.gf-blog-article .gf-article-head h1', 'color', value);
			if (slot === 'mute')   setProp('.gf-blog-article .gf-article-head .gf-dek', 'color', value);
			if (slot === 'accent') setProp('.gf-blog-article .gf-art-kicker', 'color', value);
			return;
		}

		// TL;DR.
		if (section === 'tldr') {
			if (slot === 'bg')   setProp('.gf-blog-article .gf-art-tldr', 'background', value);
			if (slot === 'line') setProp('.gf-blog-article .gf-art-tldr', 'border-left-color', value);
			if (slot === 'ink')  setProp('.gf-blog-article .gf-art-tldr p', 'color', value);
			if (slot === 'accent') {
				setProp('.gf-blog-article .gf-art-tldr .gf-lab', 'color', value);
				setProp('.gf-blog-article .gf-art-tldr .gf-credit', 'color', value);
			}
			return;
		}

		// Lectura.
		if (section === 'lectura') {
			if (slot === 'line') {
				setProp('.gf-blog-article .gf-lectura', 'border-top-color', value);
				setProp('.gf-blog-article .gf-lectura', 'border-bottom-color', value);
				setProp('.gf-blog-article .gf-lec-opt', 'border-color', value);
			}
			if (slot === 'ink') {
				setProp('.gf-blog-article .gf-lectura-title', 'color', value);
				setProp('.gf-blog-article .gf-lec-opt', 'color', value);
				setProp('.gf-blog-article .gf-lec-opt.on', 'background', value);
				setProp('.gf-blog-article .gf-lec-opt.on', 'border-color', value);
			}
			if (slot === 'mute') setProp('.gf-blog-article .gf-lectura-lab', 'color', value);
			if (slot === 'bg') {
				setProp('.gf-blog-article .gf-lec-opt', 'background', value);
				setProp('.gf-blog-article .gf-lec-opt.on', 'color', value);
			}
			if (slot === 'accent_soft') setProp('.gf-blog-article .gf-lec-opt:hover', 'background', value);
			return;
		}

		// CAFÉ.
		if (section === 'cafe') {
			if (slot === 'bg')   setProp('.gf-blog-article .gf-cafe-box', 'background', value);
			if (slot === 'ink')  setProp('.gf-blog-article .gf-cafe-box', 'color', value);
			if (slot === 'line') setProp('.gf-blog-article .gf-cafe-box', 'border-color', value);
			if (slot === 'accent') {
				setProp('.gf-blog-article .gf-cafe-box .lab', 'color', value);
				setProp('.gf-blog-article .gf-cafe-box .formula strong', 'color', value);
			}
			return;
		}

		// Sidebar.
		if (section === 'sidebar') {
			if (slot === 'bg')   setProp('.gf-blog-article .gf-side-box', 'background', value);
			if (slot === 'line') setProp('.gf-blog-article .gf-side-box', 'border-color', value);
			if (slot === 'ink')  setProp('.gf-blog-article .gf-pull-quote', 'color', value);
			if (slot === 'accent') setProp('.gf-blog-article .gf-side-box .gf-lab', 'color', value);
			return;
		}

		// Footer.
		if (section === 'footer') {
			if (slot === 'bg')   setProp('.gf-blog-article .gf-blog-footer', 'background', value);
			if (slot === 'ink')  setProp('.gf-blog-article .gf-blog-footer', 'color', value);
			if (slot === 'line') setProp('.gf-blog-article .gf-blog-footer', 'border-top-color', value);
			return;
		}
	}

	colorSections.forEach(function (section) {
		colorSlots.forEach(function (slot) {
			var settingId = 'gf_iapp_color_' + section + '_' + slot;
			wp.customize(settingId, function (value) {
				value.bind(function (newval) {
					applyColor(section, slot, newval);
				});
			});
		});
	});

	/*
	 * ─── TIPOGRAFÍA (solo desktop preview, los breakpoints vienen en refresh) ─
	 */
	var typoElements = ['masthead_brand', 'nav', 'h1', 'dek', 'h2', 'h3', 'body', 'tldr_text', 'lectura_title', 'label', 'small'];
	typoElements.forEach(function (elem) {
		var settingId = 'gf_iapp_typo_' + elem + '_desktop';
		wp.customize(settingId, function (value) {
			value.bind(function (newval) {
				var px = parseInt(newval, 10) + 'px';
				switch (elem) {
					case 'masthead_brand':
						setProp('.gf-blog-article .gf-masthead .gf-brand', 'font-size', px);
						break;
					case 'nav':
						setProp('.gf-iapp-nav .gf-iapp-logo', 'font-size', px);
						break;
					case 'h1':
						setProp('.gf-blog-article .gf-article-head h1', 'font-size', px);
						break;
					case 'dek':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-dek', px);
						break;
					case 'h2':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-h2', px);
						setProp('.gf-blog-article .gf-art-body h2', 'font-size', px);
						break;
					case 'h3':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-h3', px);
						setProp('.gf-blog-article .gf-art-body h3', 'font-size', px);
						break;
					case 'body':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-body-sz', px);
						setProp('.gf-blog-article .gf-art-body', 'font-size', px);
						break;
					case 'tldr_text':
						setProp('.gf-blog-article .gf-art-tldr p', 'font-size', px);
						break;
					case 'lectura_title':
						setProp('.gf-blog-article .gf-lectura-title', 'font-size', px);
						break;
					case 'label':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-label', px);
						break;
					case 'small':
						setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-f-small', px);
						break;
				}
			});
		});
	});

	/*
	 * ─── Pesos ─────────────────────────────────────
	 */
	var weightMap = {
		h1:       '.gf-blog-article .gf-article-head h1',
		h2:       '.gf-blog-article .gf-art-body h2',
		h3:       '.gf-blog-article .gf-art-body h3',
		body:     '.gf-blog-article .gf-art-body',
		label:    '.gf-blog-article .gf-lab, .gf-blog-article .gf-art-kicker',
		nav:      '.gf-iapp-nav .gf-iapp-logo',
		masthead: '.gf-blog-article .gf-masthead .gf-brand'
	};
	Object.keys(weightMap).forEach(function (k) {
		wp.customize('gf_iapp_weight_' + k, function (value) {
			value.bind(function (newval) {
				setProp(weightMap[k], 'font-weight', newval);
			});
		});
	});

	/*
	 * ─── Extras (letter/line) ──────────────────────
	 */
	wp.customize('gf_iapp_extra_ls_h1', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-article-head h1', 'letter-spacing', nv + 'px');
		});
	});
	wp.customize('gf_iapp_extra_ls_masthead', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-masthead .gf-brand', 'letter-spacing', nv + 'px');
		});
	});
	wp.customize('gf_iapp_extra_lh_h1', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-article-head h1', 'line-height', nv);
		});
	});
	wp.customize('gf_iapp_extra_lh_body', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-art-body', 'line-height', nv);
		});
	});

	/*
	 * ─── Spacing ───────────────────────────────────
	 */
	wp.customize('gf_iapp_spacing_masthead_py', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-masthead', 'padding', nv + 'px 0 ' + Math.max(0, parseInt(nv, 10) - 8) + 'px');
		});
	});
	wp.customize('gf_iapp_spacing_head_py', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-article-head', 'padding', nv + 'px 0 ' + Math.max(0, parseInt(nv, 10) - 24) + 'px');
		});
	});
	wp.customize('gf_iapp_spacing_layout_py', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-art-layout', 'padding', nv + 'px 0');
		});
	});
	wp.customize('gf_iapp_spacing_layout_gap', function (v) {
		v.bind(function (nv) {
			setProp('.gf-blog-article .gf-art-layout', 'gap', nv + 'px');
		});
	});
	wp.customize('gf_iapp_spacing_tldr_p', function (v) {
		v.bind(function (nv) {
			var n = parseInt(nv, 10);
			setProp('.gf-blog-article .gf-art-tldr', 'padding', n + 'px ' + (n + 4) + 'px');
		});
	});
	wp.customize('gf_iapp_spacing_cafe_p', function (v) {
		v.bind(function (nv) {
			var n = parseInt(nv, 10);
			setProp('.gf-blog-article .gf-cafe-box', 'padding', n + 'px ' + (n + 4) + 'px');
		});
	});
	wp.customize('gf_iapp_spacing_section_wrap', function (v) {
		v.bind(function (nv) {
			setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-wrap', nv + '%');
		});
	});
	wp.customize('gf_iapp_spacing_section_max', function (v) {
		v.bind(function (nv) {
			setCssVar('body.gf-iapp-standalone, .gf-blog-article', '--gf-wrap-max', nv + 'px');
		});
	});

})(jQuery);
