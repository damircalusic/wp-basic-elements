---
name: feedback_always_commit_and_push
description: "Commit and push only when the user asks; every push needs the user's approval"
metadata:
  type: feedback
  updated: 2026-12-01
---

Commit and push only when the user asks for it ("commit and push") in the current
conversation. When they ask, do it without asking again. Never push on your own initiative,
and never tag or release a version unless asked.

**Why:** the owner's rule across projects ("I need to approve push always"), carried over with
the shared agent setup from Klässbols on 2026-12-01. `main` on GitHub is the source for
wordpress.org releases, so an unreviewed push can end up in a release.

**How to apply:** leave finished work uncommitted so the user can review it, then commit
and push when they say so. If they ask for separate commits, group the changes logically and
push only after the last commit. No Co-Authored-By lines ([[feedback_no_agent_attribution]]).
Subagents never push: [[feedback_subagents_never_push]].
