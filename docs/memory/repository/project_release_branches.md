---
name: project_release_branches
description: "Releases are pushed as a release/x.y.z branch plus a vX.Y.Z tag; first used for 6.1.0 on 2026-12-01"
metadata:
  type: project
  updated: 2026-12-01
---

A release is pushed as its own branch `release/x.y.z` with an annotated tag `vX.Y.Z` on the release
commit. `main` is not moved by the release push; merging the release branch into `main` is a
separate step the owner asks for.

**Why:** on 2026-12-01 the owner asked to "tag it as a new release 6.1.0 … push out a 6.1.0 branch"
after the Argus audit fixes. The `release/` and `v` prefixes keep the branch and tag names from
clashing (a branch and a tag both named `6.1.0` make `git checkout 6.1.0` ambiguous).

**How to apply:** only when the owner asks for a release. Bump the version first
([[feedback_version_bump_and_changelog]]), push the branch and the tag, and leave publishing to
wordpress.org SVN to the owner. Every push still needs the owner's go-ahead
([[feedback_always_commit_and_push]]).
