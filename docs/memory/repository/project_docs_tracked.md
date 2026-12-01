---
name: project_docs_tracked
description: "docs/ (memory, specs, plans) is tracked in Git, never shipped in the plugin release; since 2026-12-01"
metadata:
  type: project
  updated: 2026-12-01
---

`docs/` is **tracked in Git** so Claude Code and Codex share the same memory. It is agent and
developer material only and must **not** ship in the wordpress.org release package, together with
`AGENTS.md`, `CLAUDE.md`, `.claude/`, `.agents/`, `.codex/` and `.github/`.

**Why:** set up on 2026-12-01 when the Claude Code + Codex agent setup was copied from Klässbols.

Layout:
- `docs/memory/` — this memory: MEMORY.md index plus topic folders `owner/` and `repository/`.
- `docs/specs/` — design specs, kept as the record of why.
- `docs/plans/` — implementation plans only while their work is unfinished; delete a plan in the
  commit that finishes its feature.
- `docs/briefs/` — role briefs for a multi-agent round only, deleted when the round closes.

**How to apply:** skills default to `docs/superpowers/specs|plans`; write to `docs/specs` and
`docs/plans` instead. Never commit a secret value. When preparing a release, exclude the paths
above. When committing, follow [[feedback_always_commit_and_push]].
