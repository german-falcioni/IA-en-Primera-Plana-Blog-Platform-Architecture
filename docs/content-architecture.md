# Content Architecture

How IA en Primera Plana organizes 50+ articles into a structured editorial system inspired by print journalism.

## The Newspaper Metaphor

The content model mirrors the structure of a physical newspaper. This isn't a decorative choice — it solves real information architecture problems:

| Newspaper Concept | Digital Implementation | WordPress Object |
|-------------------|----------------------|------------------|
| Print issue | Edition | `gf_edicion` (CPT) |
| Individual story | Article | `gf_articulo` (CPT) |
| Newspaper section | Section | `gf_seccion` (taxonomy) |
| Content beat | Pillar | `gf_pilar` (taxonomy) |
| Issue number | Sequential number | `_gf_numero` (meta) |

## Two Custom Post Types

### Editions (`gf_edicion`)

Editions are temporal containers — the digital equivalent of a print issue. Each edition groups the articles published in a given period and provides editorial context.

- **URL pattern:** `/blog/edicion/0001/`
- **Archive:** `/blog/ediciones/`
- **Numbering:** Sequential 4-digit (#0001, #0002...)
- **Purpose:** Grouping articles, providing editorial narrative, creating a sense of continuity

### Articles (`gf_articulo`)

Articles are the atomic content unit. Each article belongs to one edition (or none, for evergreen content), one pillar, and one section.

- **URL pattern:** `/blog/articulo/contexto-es-el-motor/`
- **Archive:** `/blog/articulos/`
- **Numbering:** #0001–#0050 reserved for evergreen manual articles; #0051+ auto-assigned for edition articles
- **Supports:** Title, editor (Normal body), thumbnail, excerpt (dek), custom fields, revisions, author

## Two Taxonomies

### Pillars (`gf_pilar`) — The "What"

Pillars represent the content beats — the broad thematic areas the blog covers. They are hierarchical (like WordPress categories) and seeded on plugin activation. There are exactly four:

| Slug | Display Name | Content Focus |
|------|-------------|---------------|
| `historia-fundamentos` | Historia y Fundamentos | AI origins, theory, research milestones |
| `analisis` | IA en el Panorama | Industry trends, strategic impact, market analysis |
| `metodo-cafe` | Método CAFÉ | Prompt engineering with the C.A.F.E. framework |
| `ia-aplicada` | IA Aplicada | Real-world implementation, tutorials, case studies |

### Sections (`gf_seccion`) — The "How"

Sections represent the editorial treatment — how the article is framed and presented. They mirror newspaper sections:

| Slug | Display Name | Editorial Voice |
|------|-------------|----------------|
| `primera-plana` | Primera Plana | Front-page treatment — major stories, launches, breaking developments |
| `analisis` | Análisis | Deep dives, opinion pieces, strategic commentary |
| `guia-practica` | Guía Práctica | Step-by-step guides, tutorials, practical how-tos |
| `breves` | Breves | Short news items, quick updates, daily briefs |

### Pillar × Section Matrix

An article has both a pillar and a section. The combination determines its character:

| | Primera Plana | Análisis | Guía Práctica | Breves |
|---|---|---|---|---|
| **Historia y Fundamentos** | Milestone announcement | Historical deep dive | — | Quick fact |
| **IA en el Panorama** | Industry shakeup | Trend analysis | — | News brief |
| **Método CAFÉ** | Framework launch | Technique deep dive | Step-by-step tutorial | Quick tip |
| **IA Aplicada** | Major tool release | Use case analysis | Implementation guide | Tool update |

## Article Metadata Model

Each article carries 25+ structured meta fields. The complete schema is defined in `includes/meta.php` — a single source of truth that the parser, ingestion engine, and templates all reference.

### Identity Fields

| Meta Key | Type | Purpose |
|----------|------|---------|
| `_gf_numero` | string (4 digits) | Sequential article number (#0001) |
| `_gf_dek` | string | Subtitle / deck — the "why you should read this" |
| `_gf_kicker` | string | Category line above the headline |
| `_gf_autor` | string | Author name (independent of WP user) |

### Edition & Display

| Meta Key | Type | Purpose |
|----------|------|---------|
| `_gf_edicion_numero` | string | Parent edition number (empty = evergreen) |
| `_gf_es_portada` | boolean | Whether this is the edition's cover story |
| `_gf_mostrar_curso_box` | boolean | Show "Claude al Máximo" course CTA |
| `_gf_mostrar_cafe_box` | boolean | Show C.A.F.E. framework CTA |

### Reading Experience

| Meta Key | Type | Purpose |
|----------|------|---------|
| `_gf_nivel_default` | string | Default reading level (facil/normal/experto) |
| `_gf_tiempo_lectura_min` | integer | Estimated reading time in minutes |
| `_gf_tldr` | string (HTML) | TL;DR summary displayed above the article |
| `_gf_pull_quote` | string | Featured quote for sidebar display |
| `_gf_preguntas` | string (JSON) | Array of up to 5 Q&A pairs for the article footer |

### Three Article Bodies

| Storage | Level | Description |
|---------|-------|-------------|
| `post_content` (WP editor) | Normal | Standard depth — the default reading experience |
| `_gf_body_facil_html` | Fácil | Simplified version — shorter, less jargon, more analogies |
| `_gf_body_experto_html` | Experto | Technical deep dive — code, papers, implementation details |

### Editorial Metadata

| Meta Key | Type | Purpose |
|----------|------|---------|
| `_gf_categoria_editorial` | string | Source editorial category (Lanzamiento, Investigación, etc.) |
| `_gf_importancia` | string | Editorial priority level |
| `_gf_fuente_principal` | string | Primary source |
| `_gf_fuentes_secundarias` | string | Secondary sources (newline-separated) |
| `_gf_source_hash` | string | MD5 of source Markdown (idempotency control) |
| `_gf_source_filename` | string | Original .md filename |

## Article Numbering Strategy

The numbering system uses a 4-digit sequential scheme with a deliberate split:

- **#0001–#0050:** Reserved for evergreen, manually created articles — foundational content that doesn't belong to any edition
- **#0051+:** Auto-assigned to edition articles — daily/weekly content ingested through the pipeline

When an article arrives without a number, the system queries the database for the next available number >= 51 and assigns it automatically. This ensures evergreen articles maintain stable, memorable numbers while edition content flows in sequentially.

## URL Architecture

```
/blog/
├── edicion/0001/                    → Single edition
├── ediciones/                       → Edition archive
├── articulo/contexto-es-el-motor/   → Single article (slug-based)
├── articulos/                       → Article archive
├── pilar/metodo-cafe/               → Pillar archive
└── seccion/primera-plana/           → Section archive
```

All URLs use `with_front: false` to avoid the WordPress `/blog/blog/` prefix duplication, and the slugs are designed to read naturally in both Spanish and English contexts.
