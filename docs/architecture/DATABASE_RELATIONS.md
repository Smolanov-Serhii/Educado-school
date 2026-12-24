# Database and persistent data relations

Editor table controls use existing HTML content storage. WordPress editors save post content through the existing post flow, and ACF WYSIWYG fields save through ACF's existing metadata flow. The editor extension introduces no new tables, fields or options.

Blog table blocks and FAQ use native ACF post metadata. The optional `template4` row stores its title and HTML under `shablon_{index}_shablon_table_4_*`. The separate `educado_blog_faq` repeater stores question and answer rows. PHP registers both definitions without importing a field group or changing the database schema. On local and production, eight existing FAQ entries on post 1648 were moved from the final text block into the separate repeater. Readback preserved the closing text and 120 other existing metadata keys in each environment.

Reviewed 2026-11-06: WordPress page content and ACF metadata on the exact production site. MariaDB 10.11.19; actual `ecd_postmeta` engine InnoDB, collation `utf8mb4_unicode_520_ci`. Hosting conventions and schema were preserved.

Logical relationship: page ID -> `ecd_postmeta.post_id` -> ACF scalar/group/repeater fields. No foreign-key audit was performed. Target page IDs: 773, 536, 499, 487, 495, 492. Existing field keys and original text are recorded in `scripts/seo-content-20261106.json`; new definitions live in `inc/language-seo.php`.

ACF `link` fields store arrays (`title`, `url`, `target`) even when formatted retrieval returns only a URL. Repeater migrations must update only changed text subfields with `update_sub_field`; formatted repeater values are not a safe storage payload. No prices, forms, students, mail or unrelated options were intentionally changed. The shared homepage reviews heading remains unchanged; new reviews headings are per page.

The full database SQL snapshot is outside the repository at `D:\educado-school-before-seo-20261106.sql`; matching SHA-256 and export details are in the release report. No credentials or SQL dump belong in these maps.

Local production snapshot: 29 tables imported into `educado_school_prod_20261106` on local MySQL 8.0.45 (`127.0.1.30`); previous `educado_school` retained. Local-only `wp-config.php` selects the new database. Native WP-CLI serialized-data replacement changed production URLs to the local HTTPS domain while preserving `guid`. ACF group registration, heading output, attachment paths and local image HTTP responses were checked after import. Full original SQL stays at `D:\educado-school-prod-after-seo-20261106.sql`, outside Git.

Final FAQ correction (`9b7ff4b`): pages 499, 487, 495 and 492 had only the `pitannya` subfield of the lesson-duration question normalized from «онлайн урок» to «онлайн-урок». The guarded `scripts/normalize-faq-lesson-heading.php` was applied to production and local; complete repeater readback confirmed unchanged answers and other rows. Existing SQL snapshots precede this final punctuation correction; reapplying the committed script reproduces it after a restore. No database schema change was needed.

Local snapshot refreshed 2026-11-15. The active local database is `educado_school_prod_20261115` on MySQL 8.0.45 at `127.0.1.30`, with 29 imported production tables. The prior `educado_school_prod_20261110` is retained for rollback. WP-CLI performed 2154 serialized-safe URL replacements, preserving GUID. See the [sync record](../LOCAL-PRODUCTION-SYNC-2026-11-06.md) for the verified SQL checksum and local safeguards.

Pricing v2 adds native ACF postmeta only. Each language page has pricing_visual and the pricing_v2 group, whose course_options, duration_options and level_options repeaters contain permanent IDs and labels. price_rows references those three IDs and stores availability plus price_8/24/48 per lesson. Names and row ordering do not determine identity; removed options retain recoverable stored rows but are excluded from frontend prices. No schema migration was applied. Polish local and production copies are prepared with twelve draft combinations and empty prices. Production initialization wrote only the new pricing fields and preserved existing cni/taba/tegi_tretogo_bloku values.


Pricing adds course_enabled/duration_enabled/level_enabled/format_enabled, a format_options repeater and format_ref per row, all in native postmeta. Native empty-repeaters false values normalize to empty lists. Legacy keys remain three-part without a format; missing legacy format refs map to the first configured format. Chinese rows were explicitly bound to the individual format and then expanded to 24 rows, preserving six existing complete price rows. Disabled-axis key collisions are rejected before saving. No database schema changes were applied.


2026-11-20 group offer (local only): separate postmeta/ACF group `pricing_group` stores `enabled`, `format_ref`, three condition texts, module/course labels and notes, module/course prices, optional previous price, trial note and footnote. `format_ref` logically references `pricing_v2.format_options[].format_id`; there is no SQL FK. No label matching or automatic price derivation. Existing `pricing_v2.price_rows` retain their package amounts and stable references. Two additional copy fields (`school_installments`, `bank_installments`) belong to pricing_v2; the historical installments text remains stored. Local Chinese fixture adds one format without changing any existing option or price row; other pages receive only field definitions.


Production rollout (2026-11-20): native ACF writes scoped to Chinese page 504, appending its group format and creating pricing_group. The full pricing_v2 group and other page groups were not written. Existing Chinese pricing fingerprint matches the pre-feature baseline after excluding additions. Pages 499/492/495 contain production data newer/different from the early local baseline and were retained as-is. Production and local group format IDs are environment-specific; use each page's saved reference.


Store (2026-11-20, local only): `perelk_propozicj[] -> propozic_po_rvnyam[] -> perelk_samih_propozicj[]` retains its native ACF schema: image, topic, duration, lessons, old/new price and external course destination. The image field references an attachment (local reference ID 1748). Additive `market_faq[]` stores question/answer pairs; `market_form` stores independent form copy and lead title. Legal policy URL stays in shared site options. Home copy still comes from page 5's questions fields. User expressly approved replacing both LOCAL store catalogs with ten reference entries; original snapshot is outside Git and production was not mutated. Missing Business B1 amounts remain empty.

The header banner uses existing ACF postmeta on page 5. The two date pickers store `Ymd` values. The image field stores a WordPress attachment ID, which the header resolves to an attachment URL. A local draft round trip through `wp-admin/post.php` preserved all three values after reopening the editor.

The additional ACF group stores `educado_banner_layout`, `educado_banner_text`, `educado_banner_button`, `educado_banner_background` and `educado_banner_width` in the same page's postmeta. The background is a media attachment ID. An empty layout means classic and an empty width means full width. The existing schedule, color and popup theme fields also apply to the separate layout.


Store release (2026-11-25): production pages 895/943 received only `perelk_propozicj`, `nav_label`, `details_label`, `faq_heading`, `market_faq`, `market_form` (six fields including the catalog). Reference image maps local attachment 1748 to production 1755. No full DB import; original production store data archived locally outside Git. Language pricing metadata hashes for thirteen pages and homepage ACF hash were unchanged. Original production page heading fields were retained.


2026-11-25 final store content: original native perelk_propozicj restored (895: 28 offers; 943: 9). Names, duration, lesson counts, both prices, covers and destinations exactly match pre-release production data; only local media URLs differ by environment domain. Reference fixture is historical/local-only, no longer the active catalog. FAQ/form groups and homepage data were guarded unchanged.

2026-11-27 — additive native ACF repeater `pricing_group.levels` (`field_edg_levels`), rows with `label`, required `module_price`/`course_price`, optional `previous_price` and nine optional text overrides. Stored via native postmeta, no custom table or migration. Empty text inherits the corresponding shared group text; prices never inherit. Empty repeater preserves all preexisting singleton group fields. Nested ACF submission field keys are normalized recursively for model validation. No writes to production postmeta were made for this release; all 13 language-page fingerprints remained identical. Standard `pricing_v2` matrix/IDs remain separate.

2026-11-27 follow-up content fill (after the code-only release): Chinese page 504 now has two native `pricing_group.levels` rows, Початковий and Просунутий, each copying the existing 5600/15120/16800 amounts for user-requested verification. Only the new repeater metadata was changed; all preexisting postmeta outside its namespace and all shared group fields compared equal after saving. Initial nested repeater fill required `acf_update_value()` with the registered `field_edg_levels` field and prefixed name `pricing_group_levels`; plain-name `update_field()` did not yield a valid repeater readback. No local DB sync or full production DB import.
# Multilingual data — 2026-12-12

Language publication adds only WordPress options: immutable initial-language baseline `educado_language_publication_defaults`; per-language native ACF booleans `options_educado_language_public_<code>` / `options_educado_language_sitemap_<code>` with ACF field-key pointers. Missing values inherit the installation baseline; subsequently enabled languages default to preview. A hidden language always evaluates false for sitemap even if its remembered sitemap preference is true. Primary language remains available. No schema, content, qTranslate editing-language list or translation mutations are required. See [publication policy](../LANGUAGE-PUBLICATION.md).

The isolated local database `educado_school_multilingual_20261212` retains production schemas/collations. Posts, postmeta, options, terms and term_taxonomy are InnoDB; eleven other tables remain MyISAM and are not converted. Text values use qTranslate uk/ru/en segments in existing rows. ACF static overrides add options under `options_educado_static_text_<hash>` and matching field-key options. Attachment IDs, repeater structure, pricing opt IDs, numeric prices and slugs remain unchanged. The local-only reviewed importer preflights source values and writes through native APIs in a transaction. See [multilingual architecture](MULTILINGUAL_ARCHITECTURE.md).


UK source preservation: a SELECT-only fresh export compared 659 records (including draft pages and attachments), terms/relations, public ACF options and 21 527 metadata rows. After restoration, 32 822 compared values have no content differences; only two new publication-option values are expected additions. Translation imports preserve original dates, comment status, slug and all non-target columns; temporary invariant fixtures were cleaned up. See UK-PRODUCTION-PARITY-2026-12-12.md.

Indexing check: stored blog_public is 1 in both databases. The local pre_option runtime filter does not write a global indexing prohibition; wp-admin reads the stored value. Release verification uses SELECT-only host/indexing/local-domain-reference checks. No schema or production-data changes were made.

## EN currency/publication — 12.12

WordPress native postmeta: educado_currency_en (UAH/EUR/USD), pricing_v2_price_rows_N_price_{8,24,48}_en, pricing_group_*_{module_price,course_price,previous_price}_en. Окремі значення, без зміни вихідних UK-сум. wp_options: options_educado_language_pages_en — масив дозволених post IDs; логічний зв’язок, без SQL FK. Readiness SELECT читає незмінені сегменти postmeta; мутацій схеми немає.
# Publication controls storage — 2026-12-12

Per-record sidebar approval and central ACF checkbox list share the existing `options_educado_language_pages_<code>` array of post IDs. No duplicate postmeta flags, schema migrations or approval resets. Sidebar reads current option and merges/removes only its own ID; central list saves the displayed complete selection. Other locale arrays are independent; default Ukrainian remains outside this override UI.
## Language tests

| Environment | Hub | Test posts | ACF hub group | ACF test group |
| --- | --- | --- | --- | --- |
| Local | 1866 | 1867–1876 | 1878 | 2021 |
| Production | 1867 (published) | 1868–1877 | 1878 | 2021 |

Resolve records by path and groups by key when moving between sites. The identical group IDs are incidental. The two `acf-field-group` records own 188 `acf-field` rows including tabs and nested fields. `group_ed_test_hub` targets the page template and `group_ed_test_test` targets the post type. The ordered relationship `ed_tests` uses `field_ed_tests`. Each test links to a course through `et_course_id`.

`et_blocks[]` holds the level, chapter, advice and questions. Each question has a category, optional passage, prompt and at least two distinct answers. Exactly one answer has the correct flag. The browser receives a zero-based answer index. The questions are shared across UI languages. The interface and recommendations use qTranslate-XT. Visitor answers stay in browser memory.

`_ed_test_info`, `_ed_questions` and `_ed_results` are retained legacy data. The local converter `scripts/migrate-tests-acf.php` marks completed records with `_et_migrated`. Production was converted from its own records. No ongoing synchronization runs between sites.

The two breadcrumb fields per group were removed. The hub now has 128 top-level fields and the test has 36. Old post values are ignored.

Production hub 1867 was already published at the copy update. The update preserved post status and changed 240 bilingual ACF values and 20 corresponding defaults. FAQ and steps support dynamic question counts, durations and block sizes.
