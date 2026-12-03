
# Shared agent memory

One fact per file in the topic folders beside this index, shared by Claude Code and Codex. Read this index at the start of a
session and open the files whose hook matches the task. One short line per file (under ~120
characters): the hook says when to open it, the file holds the detail. Facts were true when
written; verify names before relying on them. Open work is never here: it is in GitHub issues.

## How the owner wants us to work — `owner/`

- [Commit/push only when asked](owner/feedback_always_commit_and_push.md) — owner approves every push; no releases unless asked
- [No agent attribution](owner/feedback_no_agent_attribution.md) — no Co-Authored-By or any agent trailer; who-did-what goes in the issue
- [Subagents never push](owner/feedback_subagents_never_push.md) — dispatches forbid git push; the controller pushes after review
- [No scripted code rewrites](owner/feedback_no_scripted_code_rewrites.md) — edit PHP by hand; a regex pass corrupted 29 files elsewhere
- [Never lint --fix](owner/feedback_no_lint_fix.md) — --fix reformats the whole workspace; fix own lines by hand
- [Heredoc collapses backslashes](owner/feedback_heredoc_backslashes_collapse.md) — <<'EOF' scripts lose doubled backslashes; use Write/Edit
- [No speculative builds](owner/feedback_no_speculative_builds.md) — don't build to "verify" SCSS/JS; build/ is untracked
- [Verify before destructive deletes](owner/feedback_verify_before_destructive_deletes.md) — one empty Grep is no proof of "unused"
- [Version bump + changelog](owner/feedback_version_bump_and_changelog.md) — every committed fix bumps version in all files + readme changelog
- [Ask before uncertain removals](owner/feedback_ask_before_uncertain_removals.md) — options are public; confirm removals/renames first

## Repository, build and Git — `repository/`

- [Releases and deploy](repository/project_release_branches.md) — release/x.y.z + vX.Y.Z tag; wp.org deploy only when owner publishes a GitHub Release
- [Release contents](repository/project_release_contents.md) — only 8 plugin paths ship to wp.org and GitHub zips; .distignore + .gitattributes
- [docs/ layout, tracked](repository/project_docs_tracked.md) — memory, specs, plans: tracked since 2026-12-01, never in the release
