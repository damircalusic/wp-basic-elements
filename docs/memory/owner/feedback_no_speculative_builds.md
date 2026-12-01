---
name: feedback_no_speculative_builds
description: "Don't run npm run build just to \"verify\" a SCSS/JS source change; build/ is untracked"
metadata:
  type: feedback
---

The owner pushed back with "Why are you compiling SCSS?" when an agent in Klässbols ran a build as a
sanity check on a pure CSS edit.

**Why:** `build/` is gitignored here too, so a local build changes nothing that gets committed.

**How to apply:** edit the SCSS/JS source and commit that. Rebuild only when the user asks, when
preparing a release package, or when the local `build/` is stale in a way that matters, and say
why. PHP-only changes never need a build. Exception: a destructive asset deletion,
[[feedback_verify_before_destructive_deletes]].
