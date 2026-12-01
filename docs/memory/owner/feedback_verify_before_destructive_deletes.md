---
name: feedback_verify_before_destructive_deletes
description: "A single \"no Grep matches\" is not proof that a file/asset/option is unused; cross-check before deleting"
metadata:
  type: feedback
---

Before claiming "nothing references this file" ahead of a deletion (assets, images, classes,
options, "unused" files), a single Grep returning no matches is **not** enough evidence. Verify with:

1. A second Grep using a different sub-pattern (the basename without extension, the class name,
   the option key without the `wpbe_` prefix).
2. A scan of likely consumer file types (`.scss`, `.js`, `.php`, `readme.txt`, `uninstall.php`).
3. If there's a build step, run it locally.

**Why:** on 2026-05-22, in the owner's Klässbols project, an agent deleted 45 font files after one
Grep found nothing; they were referenced via `@font-face` and the deploy build broke.

**How to apply:** when about to remove files, classes or options, cross-check as above, or say you
can't be sure and ask the owner to confirm. This is the case where a local build is worth it
([[feedback_no_speculative_builds]]). See also [[feedback_ask_before_uncertain_removals]].
