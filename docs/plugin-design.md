# Plugin Design

Technical architecture of the `gf-ia-primera-plana` WordPress plugin — module breakdown, registration patterns, and design principles.

## Plugin Identity

```
Plugin Name:       IA en Primera Plana
Version:           0.9.5
Requires at least: WordPress 6.4
Requires PHP:      8.1
Text Domain:       gf-ia-primera-plana
Prefix:            gf_ (for CPTs, taxonomies, meta keys, options, nonces)
```

## Module Architecture

The plugin uses a flat `includes/` structure with explicit `require_once` loading. No autoloader — this is deliberate. The codebase is small enough that PSR-4 + Composer would add complexity without benefit. The main file documents the planned upgrade path.

### Load Order

Load order matters because some modules depend on others:

```
1. settings-defaults.php    ← FIRST: provides gf_iapp_defaults() used by everything
2. cpt.php                  ← Custom Post Types
3. taxonomies.php           ← Taxonomies (depends on CPTs being known)
4. meta.php                 ← Meta field schema + sanitizers
5. yaml-mini.php            ← YAML frontmatter parser
6. markdown-mini.php        ← Markdown → HTML converter
7. parser.php               ← Article molde parser (uses yaml-mini + markdown-mini)
8. ingest.php               ← Ingestion engine (uses parser output)
9. admin-ingest.php         ← Admin UI for ingestion
10. demo-article.php        ← Demo content seeder
11. admin-menu.php          ← Top-level admin menu
12. enqueue.php             ← CSS/JS asset registration
13. template-loader.php     ← Template override system
14. activator.php           ← Activation/deactivation hooks
15. customizer.php          ← WordPress Customizer sections (uses settings-defaults)
16. dynamic-css.php         ← CSS custom properties (uses settings-defaults)
17. og-tags.php             ← Open Graph meta tags
```

### Hook Registration

All hooks are registered in the main plugin file, not scattered across modules:

```php
// CPTs and taxonomies on 'init' (WordPress convention)
add_action( 'init', 'gf_iapp_register_cpts',       10 );
add_action( 'init', 'gf_iapp_register_taxonomies', 11 );

// Meta fields registered after CPTs (priority 12)
add_action( 'init', 'gf_iapp_register_article_meta', 12 );

// Activation / deactivation
register_activation_hook(   GF_IAPP_FILE, 'gf_iapp_on_activate'   );
register_deactivation_hook( GF_IAPP_FILE, 'gf_iapp_on_deactivate' );
```

## Constants

```php
GF_IAPP_VERSION   → '0.9.5'
GF_IAPP_FILE      → Main plugin file path
GF_IAPP_DIR       → Plugin directory path (with trailing slash)
GF_IAPP_URL       → Plugin URL (for assets)
GF_IAPP_BASENAME  → Plugin basename (for admin links)
GF_IAPP_PREFIX    → 'gf_' (stable prefix — never changes after deployment)
```

## Meta Field System

The meta system is centralized in `meta.php` with a single function `gf_iapp_articulo_meta_schema()` that returns the complete schema. This is the **only place** in the codebase that knows which fields exist — the parser, ingestion engine, and templates all reference it.

Each field specifies:

```php
'_gf_numero' => array(
    'type'              => 'string',
    'default'           => '',
    'sanitize_callback' => 'gf_iapp_sanitize_numero',
)
```

Fields are registered with `register_post_meta()` which gives them:
- REST API exposure (`show_in_rest: true`)
- Proper sanitization on save
- Capability gating (`edit_posts` required)
- Default value support

### Custom Sanitizers

The plugin provides dedicated sanitizers for domain-specific validation:

| Sanitizer | Purpose |
|-----------|---------|
| `gf_iapp_sanitize_numero` | Validates 4-digit zero-padded numbers (#0001) |
| `gf_iapp_sanitize_nivel` | Validates reading level (facil/normal/experto), handles accented characters |
| `gf_iapp_sanitize_bool` | Permissive boolean: accepts 'true'/'1'/'yes'/'si'/'sí' |
| `gf_iapp_sanitize_preguntas` | Validates Q&A array, caps at 5 entries, returns JSON |

## Template System

The plugin includes its own templates that override the theme's:

| Template | Purpose |
|----------|---------|
| `single-gf_articulo.php` | Individual article page |
| `archive-gf_articulo.php` | Article listing page |
| `taxonomy-gf_seccion.php` | Section archive page |

### Standalone Rendering

The article template (`single-gf_articulo.php`) is deliberately standalone — it renders its own `<html>`, `<head>`, and `<body>` without calling `get_header()` or `get_footer()`. This is because the main theme (`germanfalcioni v23`) is a single-page application with no separate `header.php` / `footer.php`.

The template still calls `wp_head()` and `wp_footer()` so WordPress and other plugins can inject their scripts, styles, and meta tags normally.

### Kicker Construction

The article template builds a newspaper-style kicker from multiple sources:

```
Sección · Pilar · Edición #0042
```

This is assembled from taxonomy terms + meta fields at render time, not stored as a single string.

## Customizer Integration

The plugin registers its own WordPress Customizer sections for colors and content — independent of the theme's Customizer settings. This includes dynamic CSS injection via CSS custom properties, so color changes preview live without page reload.

## Asset Loading

- **Frontend:** `blog-frontend.css` (typography and layout) + `lectura-switcher.js` (reading level switching + progress bar)
- **Admin:** Customizer preview script for live color updates
- **Conditional loading:** Assets only load on `gf_articulo` and `gf_edicion` pages

## Activation & Deactivation

On activation:
1. Seed the 4 canonical pillars and 4 canonical sections as taxonomy terms
2. Flush rewrite rules (so the custom URL slugs work immediately)
3. Optionally create a demo article

On deactivation:
- Flush rewrite rules (remove custom URL patterns)
- Does NOT delete content (articles, editions, taxonomies persist)

On uninstall (`uninstall.php`):
- Full cleanup: deletes all `gf_articulo` and `gf_edicion` posts, associated meta, taxonomy terms, and plugin options

## Design Principles

1. **Single source of truth.** Meta schema in one place. Canonical terms in one place. Defaults in one place. If it's defined twice, it's a bug.

2. **Graceful degradation.** The theme includes static fallback cards when the plugin isn't active. The plugin's templates work without the theme.

3. **Idempotent operations.** Re-importing the same Markdown file does nothing. Re-activating the plugin doesn't duplicate taxonomy terms. Defensive by default.

4. **WordPress conventions.** Standard hooks, standard naming, standard template hierarchy. No framework magic — a WordPress developer can read this code without learning a new DSL.
