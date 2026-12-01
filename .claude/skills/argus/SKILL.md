---
name: argus
version: 1.0.0
description: Use when the user says "argus" (with or without a path argument like "classes/Settings") or asks to audit, review, or check the WP Basic Elements plugin for errors, security issues, or code quality problems.
---

# Argus — WP Basic Elements Code Audit

Named after **Argos Panoptes** (Greek for "all-seeing"), the hundred-eyed giant of Greek mythology. Hera appointed Argus as an ever-vigilant watchman — his countless eyes ensured nothing escaped his gaze. Like the giant, this skill scans the codebase with tireless scrutiny and reports back with its findings.

Scan the WP Basic Elements plugin for security vulnerabilities, code quality issues, and bugs, then generate a structured findings report as a `.txt` file in `argus-reports/`.

## Usage

| Command | What it scans |
|---------|--------------|
| `argus` | The whole plugin (PHP, SCSS, JS) |
| `argus php` | PHP only |
| `argus assets` | `assets/scss/` and `assets/js/` only |
| `argus <path>` | One file or folder, e.g. `argus classes/Settings` or `argus classes/Optimization/Section/REST.php` |

Also triggers when the user asks to "check for errors", "audit", "review code", or "find issues" in the plugin, or asks to generate an issue report before a release.

## Procedure

### 1. Identify the targets

Parse the command to determine scope. Always skip `vendor/`, `node_modules/`, `build/` and `languages/`.

The plugin's scan units are:

- Bootstrap: `wp-basic-elements.php`, `classes/WPBE.php`, `uninstall.php`, `index.php`
- Settings: `classes/Settings/Settings.php`
- Sections: each file in `classes/Optimization/Section/` plus `classes/Optimization/Optimization.php`
- Assets: `assets/scss/` and `assets/js/`

### 1b. Parallelize with subagents

For a full `argus` run:

1. Create a task per scan unit (e.g., "Scanning: Settings", "Scanning: Sections"). This gives the user a visual checklist of progress.
2. Dispatch one subagent per unit using the Agent tool. Each subagent receives its paths, runs steps 2–3, and returns findings in the report format below (it does not write the file). Tell each subagent: read-only, do NOT commit or push.
3. As each subagent completes, mark its task completed with a brief summary (e.g., "1 critical, 0 high, 2 minor") and print `Argus progress: 2/4 units scanned`.
4. Merge the findings into one report (step 4).

For a single path, run steps 2–4 directly without subagents (still create a single task for status).

### 2. Scan PHP files

Use Grep to find dangerous patterns (`$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_SERVER`, `echo $`, `printf(`, `$wpdb->`, `eval(`, `unserialize(`, `include $`) rather than reading every file sequentially. Then read matched files for context. Prioritize the settings sanitizers and renderers, the REST whitelist, and anything that runs on the front end.

Check for:

**Critical (security):**
- XSS: unescaped output (`echo`/`printf` without `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses()`)
- Unsanitized input: superglobals or option values used without `sanitize_*()`, `absint()`, etc.
- Settings `sanitize_callback` that passes untrusted keys or values through unchanged
- Missing CSRF nonce verification on any handler outside the Settings API (`options.php` handles its own nonce)
- SQL injection: variable interpolation in SQL without `$wpdb->prepare()`
- Missing capability checks: admin actions or renders without `current_user_can( 'manage_options' )`
- REST restriction bypass: whitelist matching that lets an unauthenticated request reach a route it should not

**High:**
- Missing `defined( 'ABSPATH' ) || die();` at the top of a PHP file (`uninstall.php` uses `WP_UNINSTALL_PLUGIN`)
- An option name used in a section/Settings that is missing from `uninstall.php`, or vice versa
- A Settings field whose keys do not match the section's static options method (saved value never read, or read but never saved)
- Hooks that change front-end output on sites where the option is off (everything must be opt-in)
- `eval()` or `unserialize()` with untrusted data

**Minor:**
- Bare `__()` / `_e()` in output — the project uses `esc_html__()` / `esc_attr__()` only
- Wrong or missing `wp-basic-elements` text domain
- TODO/FIXME comments indicating unfinished work
- Dead code (commented-out blocks, unused methods)
- Missing parameter or return types
- Deprecated WordPress function usage, or code that breaks the PHP 8.4 / WP 6.9 minimums

### 3. Scan SCSS/JS files

Check for:
- `!important` overuse
- Hardcoded colors/sizes that should use CSS custom properties or WP admin variables
- `console.log` left in production JS
- JS that assumes elements exist outside the WPBE settings page

### 4. Generate the report file

**Filename format:** `argus-issue-plugin-wp-basic-elements.txt` for a full run, or `argus-issue-{slug-of-path}.txt` for a scoped run (e.g., `argus-issue-classes-settings.txt`).

**Report format:**

```
WP Basic Elements — Security & Code Issues
==========================================

CRITICAL:

1. {Issue title}
   File: {relative path} (line {N})
   {Clear description of the issue, what's wrong, and why it's a risk.}

HIGH:

2. Option missing from uninstall
   File: uninstall.php (line 10)
   wpbe_example is registered in Settings.php but never deleted on uninstall,
   leaving data behind on every site that removes the plugin.

MINOR:

3. Unfinished TODO comment
   File: classes/Optimization/Section/REST.php (line 42)
   TODO indicates the whitelist matching is incomplete for nested routes.
```

**Rules:**
- Number issues sequentially across all severity levels
- Always include the relative file path and line number
- Describe the issue in plain language — the reader may not be a developer
- Group by severity: CRITICAL first, then HIGH, then MINOR
- Omit a severity section if no issues found at that level
- Keep descriptions concise: 1-3 lines per issue
- Do NOT include empty SCSS files, missing docblocks, or style preferences as issues

### 5. Place the file

Write the `.txt` file to `argus-reports/` in the plugin root (gitignored). Create the folder if it does not exist.

If no issues are found, tell the user and skip file generation.

Tell the user the file is ready and give a brief summary of findings count by severity. Offer to open a GitHub issue (per `AGENTS.md`) for findings the user wants fixed; do not fix anything unless asked.
