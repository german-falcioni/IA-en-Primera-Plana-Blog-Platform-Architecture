# Adaptive Reading System

How IA en Primera Plana delivers the same article at three different depths — Fácil, Normal, Experto — without page reloads, separate URLs, or dumbed-down content.

## The Core Idea

Every article in the blog exists in three genuine versions, each written at a different depth for a different audience:

| Level | Spanish | Target Reader | Characteristics |
|-------|---------|---------------|-----------------|
| Easy | Fácil | Curious non-technical reader | Shorter, more analogies, no jargon, key takeaway focus |
| Normal | Normal | Business professional | Balanced depth, industry context, practical implications |
| Expert | Experto | Technical practitioner | Code snippets, paper references, implementation details |

These aren't summaries or expansions of one base text — they are three independently written articles about the same topic, each coherent on its own.

## How It Works End to End

```
┌─────────────┐     ┌──────────┐     ┌──────────────┐     ┌────────────┐
│  Markdown   │────▶│  Parser  │────▶│  Ingestion   │────▶│  Template  │
│  (3 bodies) │     │ (PHP)    │     │  (WordPress) │     │  (HTML+JS) │
└─────────────┘     └──────────┘     └──────────────┘     └────────────┘
```

### Step 1: Authoring

Articles are written in Markdown with YAML frontmatter. The three bodies are separated by markers. The plugin supports two formats:

**Format A — HTML comment delimiters (native plugin format):**

```markdown
---
numero: "0042"
titulo: "Contexto es el motor"
nivel_default: normal
---

<!-- BODY:FACIL -->
Content for easy level...
<!-- /BODY:FACIL -->

<!-- BODY:NORMAL -->
Content for normal level...
<!-- /BODY:NORMAL -->

<!-- BODY:EXPERTO -->
Content for expert level...
<!-- /BODY:EXPERTO -->
```

**Format B — Heading-based delimiters (scheduled task format):**

```markdown
---
fecha: 2026-04-14
categoria: LANZAMIENTO
---

# Article Title
## Subtitle / Dek

**TL;DR**
- Key point 1
- Key point 2

## [versión] FÁCIL
Content for easy level...

## [versión] NORMAL
Content for normal level...

## [versión] EXPERTO
Content for expert level...
```

The parser auto-detects which format it's receiving and normalizes both into the same internal structure.

### Step 2: Parsing

The parser (`includes/parser.php`) extracts:

1. **Frontmatter** — YAML key/value pairs via a lightweight parser (`yaml-mini.php`)
2. **Three bodies** — detected by format A markers first, then format B headings as fallback
3. **Source hash** — MD5 of the raw Markdown for idempotency

Each body is converted from Markdown to HTML via `markdown-mini.php`.

Crucially, the parser also **normalizes** the frontmatter — inferring missing fields from the body content. If no `titulo` is provided, it extracts the first H1. If no `dek`, it extracts the first H2. If no `tldr`, it extracts bullet points after `**TL;DR**`. If no `slug`, it generates one from the title. This makes the system tolerant of both minimal and verbose frontmatter.

### Step 3: Ingestion

The ingestion engine (`includes/ingest.php`) takes the parsed result and writes to WordPress:

| Content | Storage Location |
|---------|-----------------|
| Normal body | `post_content` (standard WordPress editor field) |
| Fácil body | `_gf_body_facil_html` (post meta) |
| Experto body | `_gf_body_experto_html` (post meta) |

The ingestion is idempotent:
1. Look up existing article by `_gf_numero`
2. Compare `_gf_source_hash` with stored hash
3. If hashes match → do nothing (`'unchanged'`)
4. If hash differs → update the article (`'updated'`)
5. If no match → create new article (`'created'`)

### Step 4: Rendering

The template (`templates/single-gf_articulo.php`) renders all three bodies into the page as hidden containers:

```html
<!-- Visible article body -->
<div id="gf-art-body">
    <!-- Normal content rendered here by default -->
</div>

<!-- Hidden source containers -->
<div id="gf-bodies" style="display:none">
    <div data-nivel="facil">...Fácil HTML...</div>
    <div data-nivel="normal">...Normal HTML...</div>
    <div data-nivel="experto">...Experto HTML...</div>
</div>
```

### Step 5: Client-Side Switching

The `lectura-switcher.js` script handles level switching:

1. **Button clicks:** Three buttons (`.gf-lec-opt`) with `data-nivel` attributes
2. **Content swap:** Copies the innerHTML from the matching hidden container into `#gf-art-body`
3. **Button state:** Adds/removes `.on` class for visual feedback
4. **URL update:** Uses `history.replaceState()` to add `?nivel=facil` to the URL — no page reload
5. **URL init:** On page load, checks for `?nivel=` parameter and activates that level

This means readers can share links at a specific depth: `germanfalcioni.com/blog/articulo/contexto-es-el-motor/?nivel=experto`

## Reading Level Selector UI

The selector appears between the TL;DR and the article body:

```
┌──────────────────────────────────────┐
│  ☕ Fácil    ☕☕ Normal    ☕☕☕ Experto │
└──────────────────────────────────────┘
```

The active level gets the `.on` class for visual highlighting. The default level is set per-article via the `_gf_nivel_default` meta field.

## Reading Progress

The script also manages a reading progress bar:

- A `<div class="gf-progress">` at the top of the page fills based on scroll position
- An optional sidebar widget shows the same progress as percentage text: "42% leído"
- Both use a single `scroll` event listener with `{ passive: true }` for performance

## Q&A Section

Each article can include up to 5 questions with expandable answers. These are stored as JSON in `_gf_preguntas` and rendered as accordion items. The `lectura-switcher.js` handles the toggle behavior with keyboard accessibility (Enter/Space support).

## Design Rationale

**Why three separate bodies instead of progressive disclosure?**

Progressive disclosure (show/hide sections) creates a disjointed reading experience. The reader encounters content designed for a different audience mid-flow. Three separate bodies means each version has its own narrative arc, transitions, and conclusion — it reads like a complete article at every level.

**Why client-side switching instead of server-side?**

All three bodies are small enough (typically <20KB combined) that sending them all and switching with JavaScript is faster than a server round-trip. It also means the switch is instant and doesn't lose scroll position.

**Why URL parameter instead of cookie?**

A `?nivel=` URL parameter makes levels shareable. If a teacher sends an article to a colleague and they read it at the "Fácil" level, the link preserves that choice. A cookie would default everyone to whatever level the sharer last used.
