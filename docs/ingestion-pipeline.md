# Ingestion Pipeline

How articles flow from Markdown files into WordPress — parsing, normalization, validation, and idempotent publishing.

## Pipeline Overview

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│   Markdown   │────▶│    Parse     │────▶│  Normalize   │────▶│   Ingest     │
│   .md file   │     │  YAML + 3    │     │  + validate  │     │  WordPress   │
│              │     │   bodies     │     │  frontmatter │     │  create/     │
│              │     │              │     │              │     │  update/skip │
└──────────────┘     └──────────────┘     └──────────────┘     └──────────────┘
```

## Stage 1: Parsing (`parser.php`)

The parser accepts a raw Markdown string and produces a structured array with four fields:

```php
array(
    'meta'       => array( ... ),   // Frontmatter key/value pairs
    'bodies'     => array(          // Three HTML bodies
        'facil'   => '...',
        'normal'  => '...',
        'experto' => '...',
    ),
    'source_md5' => 'a1b2c3...',   // Hash for idempotency
    'warnings'   => array( ... ),   // Auto-inference messages
)
```

### YAML Frontmatter Extraction

The parser looks for standard YAML delimiters (`---`) and extracts the block between them. A lightweight YAML parser (`yaml-mini.php`) handles the key/value pairs — no Symfony YAML dependency required.

### Dual-Format Body Extraction

The parser supports two Markdown formats and auto-detects which one it's receiving:

**Format A** is tried first — it looks for HTML comment markers:
```
<!-- BODY:FACIL --> ... <!-- /BODY:FACIL -->
<!-- BODY:NORMAL --> ... <!-- /BODY:NORMAL -->
<!-- BODY:EXPERTO --> ... <!-- /BODY:EXPERTO -->
```

**Format B** is the fallback — it looks for heading-based markers:
```
## [versión] FÁCIL
## [versión] NORMAL
## [versión] EXPERTO
```

Format B includes cleanup logic: it strips trailing `---` separators, `**Fuentes consultadas:**` footers, `*Editado por...*` signatures, and decorative HTML comments from each body section.

Both formats produce the same output: three Markdown strings, each converted to HTML via `markdown-mini.php`.

### Validation

After parsing, the system validates that all three bodies are present. A missing body returns a `WP_Error` — partial articles are never ingested.

## Stage 2: Normalization (`parser.php → gf_iapp_normalize_meta()`)

This is the most sophisticated part of the pipeline. The normalizer takes the raw frontmatter and fills in any missing fields by inference, making the system tolerant of both minimal and verbose input.

### Inference Rules

| Field | Inference Logic |
|-------|----------------|
| `titulo` | Extracted from the first `# Heading` in the body |
| `dek` | Extracted from the first `## Heading` after the H1 (if it's not a version header) |
| `tldr` | Extracted from bullet points following `**TL;DR**` |
| `slug` | Generated from the title via `sanitize_title()` |
| `numero` | Auto-assigned: next available number >= 0051 |
| `fecha_publicacion` | Copied from `fecha` field, or defaults to today |
| `nivel_default` | Defaults to `normal` |
| `autor` | Defaults to `Germán Falcioni`; handles nested YAML (nombre + bio) |
| `pilar` | Mapped from `categoria_editorial` (e.g., LANZAMIENTO → ia-aplicada) |
| `seccion` | Mapped from `categoria_editorial` (e.g., LANZAMIENTO → primera-plana) |
| `pull_quote` | Extracted from first blockquote in body, or copied from dek |
| `imagen_caption` | Auto-generated: "Ilustración editorial — {titulo}" |

### Category → Pillar/Section Mapping

When articles arrive from the scheduled task with a `categoria_editorial` field, the normalizer maps it to both a pillar and a section:

| Editorial Category | → Pillar | → Section |
|-------------------|----------|-----------|
| LANZAMIENTO | ia-aplicada | primera-plana |
| INVESTIGACIÓN | historia-fundamentos | analisis |
| INDUSTRIA | analisis | primera-plana |
| APLICADO | ia-aplicada | guia-practica |
| ANÁLISIS | analisis | analisis |
| BREVE | analisis | breves |

### Warnings, Not Errors

Every inference generates a warning message, not an error. These are informational — they tell the operator which fields were auto-filled and how. The pipeline never fails on a missing optional field; it fills it with a reasonable default and reports what it did.

## Stage 3: Validation (`parser.php → gf_iapp_validate_meta()`)

Post-normalization, the validator checks the truly critical fields:

**Required fields:** numero, titulo, slug, dek, pilar, seccion, nivel_default, autor, fecha_publicacion

**Canonical value checks:**
- `pilar` must be one of the 4 canonical pillar slugs
- `seccion` must be one of the 4 canonical section slugs
- `nivel_default` must be facil, normal, or experto
- `numero` must be 1-4 digits

Invalid values return `WP_Error` with a descriptive message.

## Stage 4: Ingestion (`ingest.php`)

The ingestion engine takes the validated, normalized parse result and writes to WordPress.

### Idempotency

Every article is identified by its `_gf_numero` meta field. The ingestion flow:

```
1. Query: is there an existing gf_articulo with this _gf_numero?
   ├── YES → Compare _gf_source_hash with stored hash
   │   ├── Same hash  → Return 'unchanged' (no database writes)
   │   └── Different  → wp_update_post() → Return 'updated'
   └── NO  → wp_insert_post() → Return 'created'
```

This means:
- Re-importing the same file is a no-op (fast, safe)
- Editing and re-importing updates the article in place
- No duplicate articles, ever

### Data Distribution

| Content | WordPress Storage |
|---------|------------------|
| Title | `post_title` |
| Normal body (HTML) | `post_content` |
| Dek / subtitle | `post_excerpt` |
| Fácil body (HTML) | `_gf_body_facil_html` (meta) |
| Experto body (HTML) | `_gf_body_experto_html` (meta) |
| Pillar assignment | `gf_pilar` taxonomy term |
| Section assignment | `gf_seccion` taxonomy term |
| 25+ metadata fields | Individual `_gf_*` meta entries |

### Reading Time Calculation

If the `tiempo_lectura_min` field is 0 or missing, the ingestion engine calculates it from the Normal body at 220 words per minute (rounded up, minimum 1 minute).

### Author Mapping

The `autor` string from the frontmatter is matched to a WordPress user by:
1. Slug match (`sanitize_title('Germán Falcioni')` → `german-falcioni`)
2. Display name search (fuzzy match on `display_name` or `user_login`)
3. Fallback to current user if no match

## Admin Interface

The `admin-ingest.php` module provides a WordPress admin page where the operator can:
- Paste or upload a Markdown file
- See the parse result with warnings
- Confirm and ingest the article
- View the result: post ID, action taken, permalink, and any warnings

## Error Handling

The pipeline uses `WP_Error` throughout — the WordPress standard for recoverable errors. Each stage can return errors that bubble up to the admin interface with descriptive messages:

- `gf_parser_no_frontmatter` — No YAML delimiters found
- `gf_parser_missing_normal` — Normal body not found
- `gf_parser_missing_facil` — Fácil body not found
- `gf_parser_missing_experto` — Experto body not found
- `gf_parser_missing_field` — Required frontmatter field missing
- `gf_parser_invalid_pilar` — Pilar not in canonical list
- `gf_parser_invalid_seccion` — Section not in canonical list
- `gf_parser_invalid_nivel` — Invalid reading level
- `gf_ingest_bad_input` — Malformed parse result
