---
name: feedback_version_bump_and_changelog
description: "Every fix or change that is committed bumps the plugin version in all version files and adds a readme.txt changelog entry"
metadata:
  type: feedback
  updated: 2026-12-01
---

When a code fix or change is committed, bump the plugin version and add a changelog entry in the
same commit. Bug fixes bump the patch number (6.0.1 → 6.0.2) unless the owner says otherwise.

**Why:** owner instruction on 2026-12-01 ("Update the plugin version in all files necessary and add
comment to changelog. Always remember this"), given with the Comments admin_menu fix (6.0.2).

**How to apply:** update every version string:
- `wp-basic-elements.php` — `Version:` header and `WPBE_VERSION`
- `readme.txt` — `Stable tag:` and a new `= x.y.z =` entry at the top of `== Changelog ==`, written
  for site owners (what was wrong, what changed)
- `package.json` — `"version"`
- `languages/wp-basic-elements.pot` — `Project-Id-Version` (or regenerate with `npm run i18n` when strings changed)

`package-lock.json` is tracked: its `"version"` follows package.json, and it must be committed
whenever dependencies change, because the deploy workflow runs `npm ci`, which fails on a missing or
out-of-sync lockfile. The deploy also refuses a release whose tag differs from any of the version
strings above. The `.po` headers are left as they are. If several changes
land before a push, they share one version bump. A version that was never released on
wordpress.org may be folded into the next one: on 2026-12-01 the owner merged unreleased 6.0.2 into
6.1.0 (no 6.0.2 changelog entry). Bigger fix rounds or new settings bump the minor version.
Releases get a branch and a tag named after the version (see [[project_release_branches]]). Commit/push rules:
[[feedback_always_commit_and_push]].
