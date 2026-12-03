---
name: project_release_contents
description: "Only assets/, build/, classes/, languages/, index.php, readme.txt, uninstall.php, wp-basic-elements.php are released"
metadata:
  type: project
  updated: 2026-12-03
---

A release, both on wordpress.org and in GitHub's "Source code" zip/tar.gz on a GitHub Release,
contains only:

- `assets/`, `build/`, `classes/`, `languages/`
- `index.php`, `readme.txt`, `uninstall.php`, `wp-basic-elements.php`

Nothing else ships: no agent setup, docs, config, tooling or Git/GitHub files.

**Why:** on 2026-12-03 the v6.1.0 GitHub Release's automatic source archives contained the whole
repository (agents, `.claude/`, `.codex/`, `docs/`, configs), although the wordpress.org deploy was
clean. The owner: "Only these files should be released to github ZIP files and to WordPress.
Remember this!"

**How to apply:** two lists enforce it and must stay in step. `.distignore` controls the wordpress.org
deploy. The `export-ignore` lines in `.gitattributes` control `git archive` and GitHub's source
archives. When a new tracked file is added outside the eight paths above, add it to both in the same
commit. `build/` is untracked, so GitHub's source archives cannot contain it; only the deploy ships it.
Before a release, check the archive with
`git archive HEAD | tar -t` and the deploy list against `.distignore`. GitHub archives use the
`.gitattributes` of the tagged commit, so the fix only applies to tags made after it. See
[[project_release_branches]].
