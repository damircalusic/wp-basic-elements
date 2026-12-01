---
name: feedback_no_scripted_code_rewrites
description: "Bulk source edits are made by hand and read back; never a regex or scripted rewrite over PHP"
metadata:
  type: feedback
---

When a change needs many source edits, make each edit by hand and read the result. Do not run a
regex or scripted replacement over PHP.

**Why:** on 2026-11-06, in the owner's Tactical project, a scripted rewrite of conditions corrupted
PHP across 29 files in ways that still parsed (`php -l` passed), and swapping `?:` for `??` silently
changed behavior. The owner had to catch the errors.

**How to apply:** after any bulk change, diff every edited file and read each changed line, then run
`php -l` and a focused phpcs on the changed files. `??` only falls back on null/missing; `?:` also
falls back on `false`, `0` and `''`, so never swap one for the other mechanically.
