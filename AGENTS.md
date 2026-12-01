This file is read by every coding agent (Codex, Claude Code). Project memory lives in this repository and never in an agent's private memory. All agents share memory.

# AGENTS.md

Shared instructions for coding agents in this repository. `CLAUDE.md` imports this file with `@AGENTS.md`. Codex and Claude Code are the supported agents; other tools need an equivalent instruction-file import to share this guidance. Keep durable project decisions in this repository and open work in GitHub issues.

## Working Method

- **Report clearly:** give concise progress updates during longer work. In the final handover, state what changed, why, how it was verified, and any remaining limitation.
- **Questions and decisions:** make reasonable, reversible implementation decisions and record material ones here. Ask only when missing information changes the result or an actual access/approval gate blocks the work. Explain the source of a gate and the specific action it blocks.
- **One task queue:** open work, follow-ups and anything waiting on someone are GitHub issues in `damircalusic/wp-basic-elements` (`gh issue list`). Never keep a second task list in memory files, docs or this file. See **Tasks and Handover** below.
- **Testing:** do not add or run tests unless the user asks for tests or verification. When asked, run the narrowest relevant checks and report their actual results. Read-only inspection such as `git diff --check`, `php -l` and `composer phpcs` on changed files may be used to review edits.
- **Delivery:** do not commit, push, tag, release, or contact anyone unless the user asks or has already authorized that specific action. Never add `Co-Authored-By` lines to commit messages. Summarize changed files and verification in the final handover.

## Environment, Access, and Shell

- The preferred terminal on Windows is **Git Bash**. Use Bash syntax there. If a tool provides a different shell, identify it and adapt commands to that shell; PowerShell uses different quoting, wildcard, pipeline, and continuation rules. Do not assume a shell from the operating system alone.
- Work within the repository. Do not edit `vendor/`, `node_modules/` or `build/`.
- `.agents/skills` is a Windows directory symlink to `.claude/skills`. Git for Windows must preserve symlinks (`core.symlinks=true`) when cloning or checking out this repository; Windows may also require Developer Mode or elevation. If the path appears as a regular file or skill discovery fails, check symlink support before making a second copy.
- **Same guardrails for both agents:** `.claude/settings.json` (`ask`/`deny`) and `.codex/rules/wpbe.rules` (`prompt`/`forbidden`) hold the same command rules: every `git push` asks the owner; force-push, `reset --hard`, `clean -f`, recursive `rm`, `sudo` and the other destructive commands are refused. Change both files in the same commit. Codex loads the project rules because the project is trusted, and the strictest matching rule wins; test with `codex execpolicy check --pretty --rules .codex/rules/wpbe.rules -- <command>`.
- Before file-writing or removal commands, confirm the repository root and target paths. Avoid translating shell snippets mechanically across Bash and PowerShell.

## Shared Memory

All agent memory lives in `docs/memory/`, one fact per file, in topic folders (`owner/` how the owner wants us to work, `repository/`), indexed in [`docs/memory/MEMORY.md`](docs/memory/MEMORY.md) under the same headings. Read the index at the start of every session and open the files whose hooks match the task. Claude Code loads it through the import below; Codex reads it as instructed here.

@docs/memory/MEMORY.md

- **Write memory here, as it happens.** When the user states a preference or correction, makes a decision, or work changes state, add or update a memory file in the matching `docs/memory/<topic>/` folder and its line under the same heading in `docs/memory/MEMORY.md` in the same session. A new topic gets a new folder and heading only when no existing one fits. Never use an agent's private memory (Claude's `~/.claude/projects/.../memory/`, Codex memories); it is invisible to the other agent.
- **Sessions are not memory.** Chat transcripts are never a source of truth and are not read to recover state. Anything worth keeping goes into a memory file or a GitHub issue before the session ends.
- **Memory is not a task list.** A memory file may say that follow-ups exist and link the issue; it never lists open work.
- **Format:** frontmatter with `name`, `description` and `metadata.type` (`user`, `feedback`, `project` or `reference`); for feedback and project memories add **Why:** and **How to apply:** lines. Link related memories with `[[name]]`. Update an existing file rather than duplicating it; delete memories that are wrong. Convert relative dates to absolute ones.
- **Scope:** only WP Basic Elements. Other projects' memory does not belong here.

## Repository Skills

Codex discovers repository skills in `.agents/skills/`; Claude Code discovers them in `.claude/skills/`. `.claude/skills/` is the canonical tracked directory and `.agents/skills` points to it. Add or edit each skill once. Read an applicable skill's `SKILL.md` before following its workflow. The `wpbe` skill is the authoritative reference for plugin conventions (Section pattern, Settings, options, assets, translations); `argus` audits the plugin.

## Project Map and Commands

WP Basic Elements is a public wordpress.org plugin (`wp-basic-elements`) that disables unnecessary WordPress features and cleans up the admin. Every option is opt-in. PSR-4-style autoloading maps `WPBE\` to `classes/`; bootstrap is `wp-basic-elements.php` → `WPBE\WPBE::instance()`, which loads translations and then `Settings` and `Optimization` on `init` priority 0 (see the `wpbe` skill for why). Text domain: `wp-basic-elements` (the wordpress.org slug). Each feature is a section class in `classes/Optimization/Section/`; see the `wpbe` skill for the full pattern.

```bash
npm run build          # Production build (JS + SCSS via @wordpress/scripts)
npm run watch          # Dev mode with file watching (alias: npm start)
npm run i18n           # Regenerate POT, update PO, compile MO/PHP/JSON
composer phpcs         # Run PHPCS against all PHP files
composer phpcbf        # Auto-fix PHPCS violations (only when asked)
```

- **`docs/` is tracked in Git and never shipped** in the plugin release. It holds `memory/`, `specs/` (design specs, kept as the record of why) and `plans/` (implementation plans, only while the work is unfinished: delete a plan in the commit that finishes its feature; Git history keeps it). Write new specs to `docs/specs/YYYY-MM-DD-<topic>-design.md` and plans to `docs/plans/YYYY-MM-DD-<topic>.md`, never to `docs/superpowers/`, whatever a skill's default says. Never commit a secret value to `docs/`.
- Release packages exclude `docs/`, `AGENTS.md`, `CLAUDE.md`, `.claude/`, `.agents/`, `.codex/` and `.github/`; `.distignore` is the list. A new tracked file that must not ship goes into `.distignore` in the same commit.
- **Deploying to wordpress.org** is done by `.github/workflows/deploy.yml`, and only when a GitHub Release is published. Agents never publish a GitHub Release, never run SVN commands against wordpress.org, and never trigger that workflow; the owner does.

## Tasks and Handover

GitHub issues in `damircalusic/wp-basic-elements` are the only task queue that Claude Code and Codex share. Both agents use the same GitHub account, so labels and comments, not assignees, say who is doing what.

- **Open as yourself:** an agent creates issues itself, never on the owner's behalf. Use the **Task** template (`.github/ISSUE_TEMPLATE/task.md`: Context, Acceptance, How to verify, Owner decisions), start the body with `**Opened by:** Claude Code` or `**Opened by:** Codex`, and add the matching label `by:claude` or `by:codex` (`by:owner` is the owner's). Example: `gh issue create --title "…" --label by:claude --body-file <file>`. The issue must stand alone without the chat.
- **Start:** at the start of a session, run `gh issue list` and read any issue the task touches. Check the current Git state too; uncommitted work may belong to another session.
- **Claim:** add the `in-progress` label and comment `Claimed by <Claude Code|Codex>` before you start. If it is already `in-progress`, read the last comment and ask before taking it over.
- **Hand over:** when you stop before finishing, comment on the issue with the state, the branch and the next step. The issue must make sense without the chat.
- **Finish:** swap `in-progress` for `ready-for-review` and comment with the commits, what you verified and what you did not.
- **Verify and close:** an agent or session that did not write the fix reads the commits against the issue and closes it with a short verdict, or removes `ready-for-review` and says what is missing. Never verify or close your own fix. The owner may close anything.
- **Owner decisions:** record them in the issue (`Owner decided: …`), and in a memory file when they are durable.
- **Waiting:** add `blocked` and name what it waits on (the owner, a release, an external event).
- **Attribution:** commits never name an agent: no `Co-Authored-By` and no other agent trailer. Who did what lives only in the issue comments. A commit may reference its issue (`#12`).
- **Opening issues:** opening one for a follow-up you found is part of the work you were asked to do. Create, close or comment on issues only for work in this repository.
- **Multi-agent rounds:** when several agents review, fix and verify in parallel, write role briefs (reviewer, fixer, verifier) in `docs/briefs/` for that round, and delete them when the round is closed. Single tasks need none.
