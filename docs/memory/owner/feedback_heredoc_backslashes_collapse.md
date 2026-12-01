---
name: feedback_heredoc_backslashes_collapse
description: "In the agents' Git Bash on Windows, a quoted heredoc still collapses doubled backslashes; use Write/Edit or bytes([92])"
metadata:
  type: feedback
---

A script fed through `python - <<'EOF' … EOF` in the agents' Bash tool receives `\r` where the
script said `\\r`, so it writes a real carriage-return byte.

**Why:** on 2026-10-06, in the owner's Tactical project, this put a stray CR into
`.github/workflows/deploy.yml`; the workflow became invalid and a production deploy silently did
not run.

**How to apply:** never rely on `\\` inside a heredoc-fed script. Use the Write/Edit tools, or build
the backslash with `chr(92)` / `bytes([92])`. After any scripted edit of a YAML or workflow file,
check for stray CR bytes. A `SyntaxWarning: invalid escape sequence` means the backslashes did not
arrive as written.
