# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-11-28: The calculators collection is its own add-on (repository setup)

**Decision.** `aether-calculators` (package `uams-web/aether-calculators`, namespace `UAMSWeb\Aether\Calculators`) holds the `calculators` collection, as its own add-on rather than part of the UAMS site or of another add-on. The repository started from `UAMS-Web/statamic-addon-template`. It is MIT licensed, as the other add-ons are: `LICENSE` is the same text as `UAMS-Web/aether-redirects`, and `composer.json` declares `MIT`.

**Why.** The decision to move every remaining collection into an add-on, one per collection family, was made in `UAMS-Web/uams-statamic#1608`, so a site installs only the collections it uses and each add-on registers its page-builder blocks through `aether-page-builder`. The MIT license is the one the other add-ons carry, applied ahead of the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Leaving `calculators` in the site: the site stays the only place the collection can be reused. Folding it into another add-on: no other add-on shares its blueprints or readers. Leaving the license undecided: the template leaves it to a person, and the first release would otherwise ship unlicensed.

**Companion.** `UAMS-Web/uams-statamic#1608`.

## 2026-11-29: The add-on serves the calculators blueprint and defines the search index (UAMS-Web/aether-calculators#5)

**Decision.** The `calculator` blueprint is registered as the namespace `collections.calculators`, the way `aether-people` and `aether-geography` serve their collections' blueprints, so the collection keeps its handle. The add-on defines the `calculators` search index at boot unless the host already defines one. The Bard set `uamsweb_set_calculator` and its view stay in `aether-page-builder`, which registers them.

**Why.** The Calculator Entry field of that set names `search_index: calculators`, so removing the site's definition of the index without another source would break the picker. A host definition wins, so a site that keeps its own is unchanged.

**Rejected.** Leaving the index in the site: the add-on would not work without the host copying a config entry. Moving the set into this add-on in the same change: it registers from `aether-page-builder`'s data files, and a second registration of the same handle with another fieldset is refused.

**Companion.** `UAMS-Web/aether-calculators#5`, `UAMS-Web/uams-statamic#1608` and `UAMS-Web/uams-statamic#1621`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (UAMS-Web/aether-calculators#79)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`, and the lowest-version CI job tests that version with the shared patches applied.

**Why.** Decided by the repository owner for every repository. The `^6.35` floor was never tested, and the add-on needs a `statamic/cms` patch to list its blueprint, which the patch package offers only for the version it pins.

**Rejected.** Keeping `^6.35` and lowering without the patches: the blueprint listing tests fail with "Undefined array key 0".
