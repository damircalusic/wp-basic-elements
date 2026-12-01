---
name: feedback_ask_before_uncertain_removals
description: Ask the owner before removing a feature, option or stored setting when the intent or data impact is unclear
metadata:
  type: feedback
  updated: 2026-12-01
---

**Why:** the owner wants uncertain removal decisions surfaced before implementation (carried over
from Klässbols). This plugin is public on wordpress.org: removing or renaming an option silently
changes behavior on every site that saved it.

**How to apply:** separate clearly dead code from user-facing options and stored `wpbe_*` settings.
Ask before removing or renaming an option, a settings field, or behavior whose continued need is
unclear. Keep `uninstall.php` in step with the option list.
