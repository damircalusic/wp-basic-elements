---
name: feedback_no_lint_fix
description: "Never run wp-scripts lint-js/lint-style --fix; it reformats the whole workspace, not the file named"
metadata:
  type: feedback
---

`wp-scripts lint-js --fix <file>` (and stylelint `--fix`) reformats every file in the workspace,
not just the path given. Lint without `--fix`, read the reported lines and fix only your own lines
by hand.

**Why:** in the owner's Tactical project it rewrote ~120 unrelated files twice (2026-10-15 and
2026-10-18) even when passed one path; the diffs were unreviewable and had to be reverted. The
JS/SCSS here is not prettier-clean either.

**How to apply:** after any lint or format run, check `git status --short` before committing and
commit only the files you meant to change.
