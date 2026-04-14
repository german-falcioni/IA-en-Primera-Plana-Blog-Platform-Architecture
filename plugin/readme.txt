=== IA en Primera Plana ===
Contributors:      germanfalcioni
Tags:              blog, ia, editorial, cpt, reescritura
Requires at least: 6.4
Tested up to:      6.5
Requires PHP:      8.1
Stable tag:        0.1.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Blog editorial sobre IA aplicada, con estética de diario impreso y reescritura por niveles (Fácil / Normal / Experto).

== Description ==

Feature plugin del sitio germanfalcioni.com que habilita el blog **IA en Primera Plana**: un medio editorial con forma de diario, voz en voseo rioplatense y tres niveles de lectura por artículo.

No es un reemplazo del editor de WordPress — es una capa encima:

* Dos Custom Post Types propios: **Edición** (contenedor temporal, #0001, #0002…) y **Artículo** (pieza individual).
* Dos taxonomías: **Pilar** (los 4 ejes fijos del blog) y **Sección** (sub-temas dinámicos).
* Ingesta vía archivos Markdown con frontmatter YAML (pendiente en versiones futuras).
* Tres cuerpos por artículo: Fácil, Normal, Experto — reescritos con el mismo esqueleto factual pero distinta persona-lector y promesa.

== Installation ==

1. Subir la carpeta `gf-ia-primera-plana/` a `wp-content/plugins/`.
2. Activar el plugin desde **Plugins** en el admin de WordPress.
3. En activación, el plugin siembra los 4 pilares canónicos y hace flush de las rewrite rules — las URLs bonitas funcionan de una.

== Changelog ==

= 0.1.0 =
* Esqueleto caminante: CPT Edición, CPT Artículo, taxonomía Pilar (con 4 términos canónicos), taxonomía Sección.
* Activador con seeding idempotente y flush de rewrite rules.
