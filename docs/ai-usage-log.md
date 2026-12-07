# AI Usage Log

**Status:** Living Record | **Started:** 2026-12-06 | **Related:** [Planning Documents](plans-and-milestones/README.md)

## In Short

- The log records where AI tools were used on the Campus IT Service Request Tracker, what they produced, and how the output was checked.
- It is a living record: Sam adds one entry per working session or significant task (see How to Add an Entry).
- The first entry covers the planning pass, the second the U of T design tokens and brand skill (Q-12), and the third the walkthrough in which Sam settled the open decisions and brief questions. No application code has been written yet.
- The README's AI Usage section will be written from this log. Section 5 of the brief cannot be obtained (Q-02), so the section follows the plan's default structure.
- The approach to AI usage is set out in [AI Usage Approach](plans-and-milestones/02-project-plan.md#ai-usage-approach).

## How to Add an Entry

Add one entry per working session or significant task: the date, the tool and model, what was asked, what was produced, what Sam changed or rejected, and how the result was verified. Commits that include AI-generated code also carry a `Co-Authored-By` trailer (D-33).

## Entries

### 2026-12-06 | Requirements Review and Planning

- **Tool:** Claude Code in VS Code, using multi-agent workflows: Claude Opus 5.5 for the analyses, design and writing; Claude Sonnet 5.5 for the document reviews and fixes.
- **Asked:** review the brief in full detail and draft a comprehensive plan; no code yet.
- **Process:**
  1. Seven independent specialist analyses of the brief: requirements, domain and lifecycle, REST API, security and privacy, testing, architecture and stack, and UX.
  2. Each analysis was condensed into a digest, and one architect agent reconciled the digests into a single design reference (the "design spine").
  3. Six independent critics reviewed the design: brief coverage, internal consistency, technical accuracy, constraints and conventions, a security red team, and reviewer and user experience. They raised 103 issues; the architect applied 70 fixes and recorded the 19 rejected or partly adopted issues with reasons.
  4. Writer agents turned the design into the documents in `docs/plans-and-milestones`, `docs/features` and `docs/wireframes`, and a separate reviewer-editor checked each document set against the design.
  5. A final cross-document check: a scripted audit of IDs, names, messages, links and conventions, plus a navigation review; its 25 issues were fixed.
  6. The main Claude session reviewed the key design sections and gathered the reviews' unresolved findings into DP-01 to DP-17 in the requirements review.
- **Produced:** 29 planning documents (8 plans, 11 feature files, 10 wireframe files). No application code was written.
- **Verified by:** the automated critics checked claims against the brief, the Laravel 13 documentation, and a scratch install of `laravel/framework` 13.45 and `laravel/sanctum` 4.5. **Sam's review of every document, and confirmation of the decisions flagged for confirmation, is pending.**
- **Known limits:** the pasted brief lacked the lifecycle transition table and section 5, so the lifecycle in these documents is provisional (D-05) and the AI Usage section of the README cannot be finalized yet.

### 2026-12-06 | U of T Design Tokens and Brand Skill (Q-12)

- **Tool:** Claude Code in VS Code, using Claude Opus 5.5 and two multi-agent workflows: eight agents for gathering, building and a first review, then two for a second review.
- **Asked:** bring the design skill and the U of T design tokens from the Call Stipends project into this project. The request answered Q-12 (D-34).
- **Process:**
  1. An inventory of the Call Stipends sources, read only: its brand skill and web styling guidelines, its resident tokens, admin theme, page-scoped token blocks and slide-deck tokens. Its Filament skill and its Faculty of Medicine logos were left out (D-02, A-21).
  2. A PHP contrast checker was written first and validated against ratios already documented in both projects: the plan's badge table and Call Stipends' hand-measured values.
  3. The tokens were consolidated into `public/css/tokens.css`, keeping the plan's role names, with every pairing the design relies on written as a machine-checked `@contrast` annotation.
  4. The workflow mined Call Stipends for lessons, located every planning passage the decision affected, wrote the skill, updated the documents and ran four adversarial reviews (tokens and contrast, brand fidelity, plan consistency, skill quality), which raised 47 findings.
  5. The main session checked each finding against the files and against Call Stipends, fixed the confirmed ones and left the decisions to Sam. Among the fixes: the checker skipped malformed annotations without failing; the header band had no hover or Sign Out states; derived shades carried the brand prefix; the skill was too long and restated its rules.
  6. A second review (skill and tokens | planning documents) of the rewritten work raised 19 findings, several confirmed in a headless browser, and the main session fixed the confirmed ones. Among them: the skip link left no room for its focus ring; a transparent-border current-item bar showed under every nav item in forced colours; annotations that began with a named colour or a capitalized keyword were still skipped.
- **Produced:** `public/css/tokens.css` (new); `.claude/skills/uoft-brand/SKILL.md` (adapted from the Call Stipends brand skill), `scripts/contrast.php` and its self-test `scripts/tests/annotations.css` (new), `reference/web-styling-guidelines.md` (copied unchanged) and `reference/lessons-from-call-stipends.md` (new); updates to 13 planning documents recording Q-12, D-34 and A-21.
- **Verified by:** the checker (`php .claude/skills/uoft-brand/scripts/contrast.php`), its self-test (`scripts/tests/annotations.css`, which must end "2 passed | 18 failed") and the two reviews. **Sam's review of the tokens, the skill and the document changes is pending.**
- **Known limits:** no logos until IITS approves them (A-21); Trade Gothic Next renders only where it is installed; no dark mode; the checker is a manual step until Sam decides whether CI runs it.

### 2026-12-06 | Decision Walkthrough

- **Tool:** Claude Code in VS Code, Claude Opus 5.5.
- **Asked:** guide Sam through the ten items waiting on Sam: D-01, D-02, D-05, D-07, D-15, D-16 and D-24, and Q-01 to Q-03.
- **Process:** Claude Code explained each item, recommended an option and set out the trade-offs, with previews of the affected screens and API responses, in two question dialogs. Sam answered each one.
- **Decided by Sam:** every recommended option. Sam also reported that the lifecycle table and sections 1, 3, 4 and 5 are missing from Sam's copy of the brief and cannot be obtained, because the brief's author cannot be contacted (Q-08), and confirmed about 30 hours or more of available time. Claude Code made no decision on Sam's behalf.
- **Produced:** the answers recorded across 28 planning documents: decision statuses, open questions, the M0 and M6 gates, the lifecycle callouts, the risks and the README plan for the genuine-gap case.
- **Verified by:** a scripted all-or-nothing edit in which every replacement had to match exactly once, a sweep for leftover "waiting" and "when the table arrives" wording, and the link and anchor checker.
