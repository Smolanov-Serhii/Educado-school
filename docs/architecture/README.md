# Project architecture maps

- [Language tests](../LANGUAGE-TESTS.md) — editor guide, scoring, lead attribution, local checks and manual transfer.

- [Employee instructions](../instructions/README.md) — Ukrainian Word manual, admin links, editing and publication controls.

- [Production multilingual release](../MULTILINGUAL-PRODUCTION-RELEASE-2026-12-12.md) — database backup, deployed scope, post-release parity and remaining image/publication work.

- [Specification review](../MULTILINGUAL-SPECIFICATION-REVIEW.md) — agreed overrides, currency/readiness controls, observed checks and remaining release work.

- [Multilingual implementation and local sync](../MULTILINGUAL.md) — work in progress, Ukrainian/Russian/English.
- [Multilingual architecture](MULTILINGUAL_ARCHITECTURE.md) — verified source/data consumers and pending verification.
- [Mobile header variants](../MOBILE-HEADER-AUDIT-2026-12-12.md) — banner/menu geometry, scrolling, locales and restored local configuration.
- [Language publication](../LANGUAGE-PUBLICATION.md) — ACF controls for guest visibility, authenticated preview and Yoast sitemap.
- [Ukrainian production parity](../UK-PRODUCTION-PARITY-2026-12-12.md) — source restoration, full rendered comparison, media hashes and import invariants.
- [Indexing and release checks](../MULTILINGUAL-SEO-RELEASE.md) — local guard boundaries, live production SEO checks and transfer exclusions.

- [Architecture](ARCHITECTURE.md)
- [Data relations](DATABASE_RELATIONS.md)
- [Change impact](IMPACT_MAP.md)
- FILE_INDEX.json: detected source files, languages and SHA256; not a semantic graph.

GitNexus is working and indexes the current authored sources (2026-12-12). The old Node 14 launcher was replaced with compatible-runtime selection; the project's Node version was preserved. See [GitNexus coverage and refresh](GITNEXUS.md). Refresh: `./scripts/refresh-architecture.ps1`; read-only verification: `python scripts/verify-architecture-index.py`.
- [SEO release](../SEO-RELEASE-2026-11-06.md)
- [Production-to-local sync](../LOCAL-PRODUCTION-SYNC-2026-11-06.md)

Initialized by the global project-architecture-audit skill. Codex reviews relevant flows during code tasks and maintains these maps after changes. Existing narrative maps are never overwritten by the initializer.

- [Historical heading sizes and build validation](../HEADING-TYPOGRAPHY-2026-11-06.md)
- [Production specification recheck](../SEO-PRODUCTION-AUDIT-2026-11-06.md)

- [Language pricing v2 and filling guide](../LANGUAGE-PRICING-DESIGN.md)

- [Course store design, ACF fields and local verification](../MARKET-DESIGN.md)
- [Blog editor, ACF table and FAQ fields, production release](../BLOG-POSTS-2026-11-27.md)
