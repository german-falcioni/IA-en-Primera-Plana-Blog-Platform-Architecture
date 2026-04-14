# 📰 IA en Primera Plana — Blog Platform Architecture

**A custom WordPress plugin that powers an AI media blog** with newspaper-style editorial design, a 3-level adaptive reading system (Fácil / Normal / Experto), Markdown-based article ingestion, and structured content taxonomies.

I built IA en Primera Plana as the content arm of my AI consulting practice — a blog that treats AI news and analysis with the editorial rigor of a newspaper. This repo contains the full plugin source code and architecture documentation.

## What is IA en Primera Plana?

IA en Primera Plana ("AI on the Front Page") is an AI-focused editorial blog designed for business professionals, educators, and curious non-technical readers. It borrows the structure and aesthetics of print journalism — editions, sections, bylines, pull quotes — and adds a unique feature: **every article exists in three reading levels** that readers can switch between without reloading the page.

**The problem:** AI content online falls into two extremes — hyper-technical papers aimed at engineers, or shallow "AI will change everything" takes with no substance. Business professionals and educators need content that explains what AI can actually do for them, at a depth that matches their experience.

**The solution:** A structured editorial platform where each article is written in three versions (Fácil, Normal, Experto), organized into content pillars and newspaper-style sections, and published through an automated Markdown ingestion pipeline. One article, three depths, zero page reloads.

## My Role

**Creator, Architect & Editor**

- Designed the full content architecture: two custom post types, two taxonomies, 25+ meta fields
- Built the WordPress plugin from scratch (PHP 8.1, WordPress 6.4+)
- Designed the 3-level adaptive reading system with client-side body swapping
- Created the Markdown → WordPress ingestion pipeline with YAML frontmatter parsing
- Wrote 50+ original articles across four content pillars
- Designed the newspaper-inspired frontend templates and editorial UX

## Architecture Documentation

| Document | Description |
|----------|-------------|
| [Content Architecture](./docs/content-architecture.md) | Pillars, sections, editions, article numbering, and editorial taxonomy |
| [Plugin Design](./docs/plugin-design.md) | Module breakdown, CPT/taxonomy registration, meta schema, and hook system |
| [Adaptive Reading System](./docs/adaptive-reading-system.md) | How the 3-level (Fácil/Normal/Experto) system works end to end |
| [Ingestion Pipeline](./docs/ingestion-pipeline.md) | Markdown parsing, YAML frontmatter, dual-format support, and idempotent publishing |

## Plugin Source Code

The full plugin lives in [`/plugin`](./plugin/) — a standard WordPress plugin that you can drop into `wp-content/plugins/` and activate.

```
plugin/
├── gf-ia-primera-plana.php        # Main plugin file — constants, autoload, hooks
├── includes/
│   ├── cpt.php                    # 2 Custom Post Types (gf_edicion, gf_articulo)
│   ├── taxonomies.php             # 2 Taxonomies (gf_pilar, gf_seccion)
│   ├── meta.php                   # 25+ meta fields with sanitizers and REST support
│   ├── parser.php                 # Markdown molde parser (dual format A/B)
│   ├── ingest.php                 # Idempotent article ingestion engine
│   ├── yaml-mini.php              # Lightweight YAML frontmatter parser
│   ├── markdown-mini.php          # Markdown → HTML converter
│   ├── admin-ingest.php           # WP Admin UI for article ingestion
│   ├── admin-menu.php             # Top-level admin menu registration
│   ├── activator.php              # Activation: seed taxonomies, flush rewrites
│   ├── demo-article.php           # Demo content generator for first activation
│   ├── template-loader.php        # Template override system
│   ├── enqueue.php                # CSS/JS asset loading
│   ├── customizer.php             # WordPress Customizer integration
│   ├── dynamic-css.php            # CSS custom properties from Customizer settings
│   ├── og-tags.php                # Open Graph meta tags for social sharing
│   └── settings-defaults.php      # Centralized default values
├── templates/
│   ├── single-gf_articulo.php     # Article page (standalone HTML, no theme dependency)
│   ├── archive-gf_articulo.php    # Article archive listing
│   └── taxonomy-gf_seccion.php    # Section archive page
├── assets/
│   ├── css/blog-frontend.css      # Newspaper-style article typography
│   ├── js/lectura-switcher.js     # 3-level reading switcher + progress bar
│   ├── js/customizer-preview.js   # Live Customizer preview
│   └── img/og-default.jpg         # Default Open Graph image
├── readme.txt                     # WordPress plugin readme
└── uninstall.php                  # Clean removal of all plugin data
```

## Tech Stack

| Layer | Technology |
|-------|-----------|
| CMS | WordPress 6.4+ (custom plugin) |
| Language | PHP 8.1 |
| Frontend | Vanilla JavaScript + CSS custom properties |
| Content Format | Markdown with YAML frontmatter |
| Post Types | `gf_edicion` (editions), `gf_articulo` (articles) |
| Taxonomies | `gf_pilar` (content pillars), `gf_seccion` (newspaper sections) |
| Template System | Standalone HTML (no theme dependency) |
| Customizer | WordPress Customizer API for colors, content, layout |

## Key Architecture Decisions

### 1. Plugin-first, not theme-dependent

The entire blog system lives in a self-contained plugin. The article template renders its own standalone HTML with `wp_head()`/`wp_footer()` — it doesn't call `get_header()` or `get_footer()` from the theme. This means the blog works regardless of which theme is active, and the content structure survives theme changes.

### 2. Three bodies, one article

Instead of progressive disclosure or collapsible sections, each article is genuinely written three times at different depths. The Normal version lives in WordPress's standard `post_content`; the Fácil and Experto versions are stored as post meta (`_gf_body_facil_html`, `_gf_body_experto_html`). The `lectura-switcher.js` swaps them client-side with zero page reloads — the URL updates via `replaceState` with a `?nivel=` parameter so readers can share links at a specific depth.

### 3. Markdown ingestion over WordPress editor

Articles aren't written in the WordPress block editor. They're authored as Markdown files with YAML frontmatter, then ingested through a parser that supports two formats: a native format with HTML comment delimiters (`<!-- BODY:FACIL -->`) and an alternative format with heading-based delimiters (`## [versión] FÁCIL`). The ingestion is fully idempotent — it checks a source MD5 hash before writing, so re-importing the same file is a no-op.

### 4. Newspaper metaphor throughout

The content model mirrors a real newspaper: Editions (`gf_edicion`) are temporal containers like print issues. Articles (`gf_articulo`) belong to editions. Sections (`gf_seccion`) are like a newspaper's sections — Primera Plana, Análisis, Guía Práctica, Breves. Every article has a sequential number (#0001, #0002...), a kicker, a dek (subtitle), a pull quote, and a TL;DR — all modeled as structured meta fields, not free-form text.

## Content Taxonomy

### Pillars (`gf_pilar`)

| Slug | Name | Focus |
|------|------|-------|
| `historia-fundamentos` | Historia y Fundamentos | Origins, theory, foundational concepts of AI |
| `analisis` | IA en el Panorama | Strategic analysis of AI trends and industry impact |
| `metodo-cafe` | Método CAFÉ | Prompt engineering using the C.A.F.E. framework |
| `ia-aplicada` | IA Aplicada | Practical implementation guides and use cases |

### Sections (`gf_seccion`)

| Slug | Name | Equivalent |
|------|------|-----------|
| `primera-plana` | Primera Plana | Front page — major stories |
| `analisis` | Análisis | Deep dives and opinion |
| `guia-practica` | Guía Práctica | How-to articles |
| `breves` | Breves | Short news items |

## Why This Matters

This project demonstrates a range of technical and product skills:

- **WordPress plugin architecture** — custom post types, taxonomies, meta field schemas with sanitizers, REST API support, template override system, Customizer integration, and clean uninstall
- **Content engineering** — designing a structured editorial system with ingestion pipelines, dual-format parsing, idempotent publishing, and auto-inference of missing metadata
- **Adaptive content UX** — building a reading-level system that genuinely serves different audiences from the same URL, with client-side switching and shareable deep links
- **Information architecture** — organizing 50+ articles into a coherent pillar/section taxonomy inspired by print journalism
- **Production PHP** — PHP 8.1 with proper sanitization, escaping, nonce verification, capability checks, and WordPress coding standards

## Links

- 🌐 [germanfalcioni.com](https://germanfalcioni.com) (blog section)
- 💼 [Germán Falcioni on LinkedIn](https://www.linkedin.com/in/germanfalcioni/)

## License

MIT License — see [LICENSE](LICENSE) for details.
