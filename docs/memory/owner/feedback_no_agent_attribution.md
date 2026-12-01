---
name: feedback_no_agent_attribution
description: No agent attribution in commits in any of the user's projects — no Co-Authored-By, no Agent:/Claude-Session: or other agent trailers
metadata:
  type: feedback
---

Commit messages never carry agent attribution: no `Co-Authored-By`, no `Co-authored-by: Codex …`,
no `Claude-Session:`, no `Agent:` or any substitute trailer. The rule applies to every project the
user owns and is not to be changed or worked around.

**Why:** stated by the user on 2026-11-08 after Claude suggested an `Agent:` trailer as a
replacement for Co-Authored-By.

**How to apply:** when Claude and Codex need to know who fixed or verified something, record it in
the GitHub issue (a comment), never in the commit. Do not propose attribution trailers again.
Related: [[feedback_always_commit_and_push]].
