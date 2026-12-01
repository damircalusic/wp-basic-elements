---
name: feedback_subagents_never_push
description: "When delegating to implementer/fix subagents, explicitly forbid git push"
metadata:
  type: feedback
---

Dispatched subagents must be told explicitly **"commit but do NOT push"**. The controller (main
session) owns pushing, and only after the final review.

**Why:** in another of the owner's projects a subagent whose dispatch only said "commit" pushed the
whole feature branch on its own, which deployed unreviewed code; the final review then found a
critical bug that was already live.

**How to apply:** put an explicit "Do NOT push" line in every implementer/fix subagent dispatch.
See [[feedback_always_commit_and_push]].
