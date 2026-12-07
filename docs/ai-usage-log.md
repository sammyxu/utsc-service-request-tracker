# AI Usage Log

**Status:** Living Record | **Started:** 2026-12-06 | **Related:** [Planning Documents](plans-and-milestones/README.md)

## In Short

- The log records where AI tools were used on the Campus IT Service Request Tracker, what they produced, and how the output was checked.
- It is a living record: Sam adds one entry per working session or significant task (see How to Add an Entry).
- The first entry covers the planning pass. No application code has been written yet.
- The README's AI Usage section will be written from this log once section 5 of the brief is available (Q-02).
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
