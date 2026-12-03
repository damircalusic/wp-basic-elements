---
name: project_release_branches
description: "Releases: release/x.y.z branch + vX.Y.Z tag; wordpress.org deploy only via GitHub Release publish (owner)"
metadata:
  type: project
  updated: 2026-12-01
---

A release is pushed as its own branch `release/x.y.z` with an annotated tag `vX.Y.Z` on the release
commit. `main` is not moved by the release push; merging the release branch into `main` is a
separate step the owner asks for.

Deployment to wordpress.org SVN is `.github/workflows/deploy.yml` (10up WordPress Plugin Deploy),
added 2026-12-01. It runs only when a GitHub Release is published, builds `build/`, uploads
everything not in `.distignore`, and fails unless the tag matches `Stable tag` and the plugin
`Version`. It needs repository secrets `SVN_USERNAME` and `SVN_PASSWORD`, set by the owner. Before
this, the owner deployed by hand with SVN from their computer.

On wordpress.org SVN the deploy updates `trunk/` and creates `tags/X.Y.Z`. Since 2026-12-03 it also
copies the tag to `branches/X.Y` when that branch does not exist yet (owner: "when we create
version 7.0 … it creates a new branch on WordPress"). This matches the hand-made branches 1.0–6.0:
one per minor version, copied from its first release and not updated afterwards. `branches/6.1` was
missing after the 6.1.0 deploy; the owner created it by hand on 2026-12-03 (SVN r3843529).

**Why:** on 2026-12-01 the owner asked to "tag it as a new release 6.1.0 … push out a 6.1.0 branch",
then for the GitHub Action, with "DO NOT RUN any DEPLOY TO WORDPRESS YET". The `release/` and `v`
prefixes keep branch and tag names from clashing. The owner chose to keep extra fixes in an
unreleased, already tagged version (6.1.0) rather than bump; moving a pushed tag needs a
force-push, which agents are denied, so the owner runs it.

**How to apply:** only when the owner asks for a release. Bump the version first
([[feedback_version_bump_and_changelog]]), push the branch and tag. Never publish a GitHub
Release, run SVN against wordpress.org or trigger the deploy workflow: that is the owner's step.
Every push needs the owner's go-ahead ([[feedback_always_commit_and_push]]).
