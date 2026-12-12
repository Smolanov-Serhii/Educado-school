

<!-- project-architecture-audit:auto -->
For coding tasks, use the global project-architecture-audit skill. Read the existing canonical documentation and docs/architecture/README.md; verify affected dependencies against source and maintain the relevant architecture/data/impact maps after changes. Stack-specific MCP tools must belong to this exact project.

Refresh the local GitNexus index with `./scripts/refresh-architecture.ps1`; it selects a compatible installed Node without changing the project's runtime and checks indexed source hashes. Read-only freshness check: `python scripts/verify-architecture-index.py`. Use the GitNexus repository name `Educado-school`. Generated graph storage stays ignored; reviewed architecture is in `docs/architecture/`.
