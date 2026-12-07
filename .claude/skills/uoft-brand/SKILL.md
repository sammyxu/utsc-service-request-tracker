---
name: uoft-brand
description: U of T brand styling for the Campus IT Service Request Tracker. Covers the design tokens in public/css/tokens.css, the WCAG contrast checker, and the rules for colour, type, focus, buttons, links, badges, messages, forms, tables, dialogs and the U of T Blue header band, under a strict CSP with no web fonts, CDNs, Tailwind or Filament. Use it when you change CSS in public/css; change the markup, classes, icons or visible copy of a Blade layout, view or component; choose a colour, size, radius, shadow or icon; add a lifecycle state, priority or message type; check contrast, focus visibility, reflow or forced colours; or port styling from the Call Stipends project.
---

# U of T Brand Styling

The visual rules for the Campus IT Service Request Tracker: its U of T design tokens, how their contrast is checked, and where this project departs from the U of T brand guide. Follow it for any change to how a page looks, so every screen keeps the same tokens, contrast and copy.

## In Short

- `public/css/tokens.css` is the only file that holds colour values. Components use roles (`--color-*`) and tone pairs (`--tone-*`), never a brand token or a literal colour.
- Every pairing the design relies on is an `@contrast` annotation. `php .claude/skills/uoft-brand/scripts/contrast.php` must exit 0 before CSS lands, and its figures are the only ratios to quote.
- Minimums: 4.5:1 for all text | 3:1 for input edges, focus rings and the current-item bar | 6:1 for state and priority badges. Colour never stands alone.
- The look: a U of T Blue header band, white surfaces on a light page, U of T Blue headings and primary buttons, deep-teal underlined links, U of T Magenta for danger.
- Arial renders everywhere Trade Gothic Next is not installed: no web fonts, CDNs, inline styles, Tailwind, Filament, logos or dark mode.
- Title Case for headings, labels, column headers, nav items and buttons, written into the copy; sentence case for body copy, hints and messages; " | " between inline items.

## Source of Truth

`public/css/tokens.css` defines every token in four tiers; read it for values, because this skill names tokens and does not restate them.

1. **Brand palette (`--uoft-*`):** the seven colours exactly as the guide gives them. Nothing else uses this prefix.
2. **Shades (`--shade-*`):** `--shade-blue`, `--shade-teal` and `--shade-magenta`, darker versions derived for contrast. They are project values, not brand colours.
3. **Tone pairs (`--tone-<hue>-ink` on `--tone-<hue>-tint`):** blue, teal, amber, green, purple, magenta, grey and slate, each ink at least 6:1 on its tint.
4. **Roles:** `--color-*`, `--font-*`, `--line-height-*`, `--radius`, `--radius-pill`, `--shadow-*`, `--focus-*`, `--control-min-height`, `--icon-size`, `--width-*`, `--space-*` and `--motion-*`.

`base.css`, `layout.css` and `components.css` use tiers 3 and 4 only: never `--uoft-*` or `--shade-*`, and never a hex, `rgb()`, `hsl()` or named colour (`currentColor`, `transparent` and system colours inside `@media (forced-colors: active)` excepted). Data reaches CSS as a data attribute holding the value itself, such as `data-state="in_progress"`; PHP never emits a colour, and icons use `currentColor`. D-34 records the decision: Sam answered Q-12 on 2026-12-06 by bringing these tokens and this skill over from the Call Stipends project.

### To Change or Add a Token

1. Edit the value, or add the token to the right tier under a name that says what it does. Several roles share a value on purpose: U of T Blue (heading, accent, focus, link hover, header), `--shade-teal` (links and the teal tone) and `--shade-magenta` (danger hover and the magenta tone). To change one role, give it its own value rather than editing what it shares, and give a new state of a component its own role when no existing role fits.
2. Annotate every new pairing in `tokens.css`, the only file the checker reads (an annotation anywhere else fails the run): each text, border or indicator colour on every surface it can sit on, in every state (rest, hover, pressed, current, focus). A new surface, such as a row-hover tint, is a new `--color-*` role declared there, with text, muted text, link, link hover and focus annotated on it.
3. Run the checker until it exits 0. **Never delete, narrow or lower an annotation to get there:** a FAIL means the colour changes or the element moves to a surface where it passes. Dropping a surface from an annotation needs Sam's approval, and so does rewriting a `<` trap that starts failing (the pairing now passes, but the rule it guards, such as underlined links, stays).
4. Keep the documents in step: a changed mapping goes into the Badge Colours table in `docs/wireframes/README.md`, and a change to anything D-34 names (in `docs/plans-and-milestones/02-project-plan.md`) is a design decision to confirm with Sam.

Declare each token once (the checker fails on a repeat), and write the breakpoints, 40rem and 64rem, literally in `@media`: custom properties do not work in media conditions.

## Project Rules That Win

Where the brand guide or Call Stipends says otherwise, these hold here.

| Rule | Why |
|---|---|
| No web fonts, CDNs or remote `@import`: no Adobe Fonts kit, no Kepler | D-22: the CSP sends `font-src 'self'` and `style-src 'self'`, and the project uses no CDNs |
| No `style` attributes, `<style>` blocks or Blade `@style` | D-22: `style-src 'self'` blocks them all |
| No Tailwind, Vite or Filament: Call Stipends' `theme.css`, its `fi-*` hooks and the `->colors([...])` palette in its `AdminPanelProvider.php` do not apply | D-02, confirmed by Sam on 2026-12-06 (Q-07): hand-written CSS with no build step |
| No logos or crest, and no favicon made from one; never the Temerty Faculty of Medicine marks | A-21: logo use needs IITS approval. The Temerty marks belong to another division |
| The page and tinted panels are cool neutrals, not the guide's tints of the secondary and accent colours | A project choice: links and muted text keep wide margins on them |
| No dark mode | Every pairing would need a second annotated token set |
| Never set the root font size | Call Stipends' `html { font-size: 120% }` offset Trade Gothic Next's small x-height inside Filament; here Arial renders, and rem sizes assume the reader's own default |

## The U of T Palette

| Name | PMS | Hex | Token | Text It Carries | Role Here |
|---|---|---|---|---|---|
| U of T Blue | 655 | #1E3765 | `--uoft-blue` | White | Header band, headings, primary buttons, link hover, the focus ring on light surfaces |
| Teal | 633 | #007894 | `--uoft-teal` | White | None directly: teal text uses `--shade-teal` |
| Purple | 2613 | #6D247A | `--uoft-purple` | White | The purple tone (Cancelled) |
| Magenta | 227 | #AB1368 | `--uoft-magenta` | White | `--color-danger` |
| Sky Blue | 2985 | #6FC7EA | `--uoft-sky-blue` | Black only | The current-item bar on the header band |
| Yellow | 7406 | #F1C500 | `--uoft-yellow` | Black only | The focus ring inside the header band; source of the amber tone |
| Lime Green | 376 | #8DBF2E | `--uoft-lime` | Black only | Source of the green tone; never a fill |

Purple, magenta, sky blue, yellow and lime green are accents: small areas only, never a large background, the header or the footer, and never dominant.

## Roles and Tones

- **Surfaces:** `--color-page` | `--color-surface` for cards, tables, forms, dialogs and messages | `--color-surface-alt` for tinted panels (Demo Accounts, Latest Note, queue filters), the worst case that every text, link, edge and focus colour is annotated on.
- **Text:** `--color-text` | `--color-text-muted`, the only quiet ink | `--color-heading` | `--color-link` and `--color-link-hover`.
- **Edges:** `--color-border-input` for text inputs, textareas and selects | `--color-border-subtle` for card edges, table rules and dividers, which are decorative and never mark a control.
- **Accent, danger and header:** `--color-accent`, `--color-accent-hover`, `--color-on-accent` | `--color-danger`, `--color-danger-hover`, `--color-on-danger` | `--color-header-bg`, `--color-header-text`, `--color-header-text-muted`, `--color-nav-current`.
- **Focus:** `--color-focus` on light surfaces and tints | `--color-focus-inverse` inside the header band.
- **Banner and backdrop:** `--color-banner-text` on `--color-banner-bg` | `--color-backdrop`, the only translucent token, behind an open dialog.

The tone mapping lives once in `components.css` and is documented in the Badge Colours table of `docs/wireframes/README.md`; like the lifecycle, it is provisional (D-05).

- **States:** New → blue | In Progress → amber | On Hold → grey | Resolved → green | Closed → slate | Cancelled → purple, with a dashed border | unmapped → grey.
- **Priorities:** High → magenta | Medium → amber | Low → grey.
- **Messages:** success → green | information → teal | environment banner → amber. The error summary and field errors use `--color-danger` on `--color-surface`, not a tone.

A new state arrives through the lifecycle procedure (Dropping In the Official Table, step 5, in `docs/plans-and-milestones/03-domain-and-data-design.md`) and needs a mapping and an icon, not a token. Pick the tone by meaning: arriving → blue | being worked → amber | paused or waiting → grey | done but reopenable → green | final → slate | withdrawn → purple. So "Waiting for Parts" maps to grey, like On Hold, and takes an icon no other state or priority uses. Add the mapping to `components.css` and a row to Badge Colours; until then the grey default shows it with its text and icon.

## Contrast

- **Text:** 4.5:1 at every size, links and headings included (WCAG 1.4.3).
- **Non-text:** 3:1 for input edges, focus rings and the current-item bar against what surrounds them (1.4.11, 2.4.7). A ring sits outside its element, so measure it against the surface around the element.
- **Badges:** 6:1 for every tone pair, and colour never stands alone (RC.11).

```sh
php .claude/skills/uoft-brand/scripts/contrast.php                                   # every annotation in tokens.css
php .claude/skills/uoft-brand/scripts/contrast.php '#FFFFFF' '#8DBF2E'               # one pair by hex
php .claude/skills/uoft-brand/scripts/contrast.php --color-link --color-surface-alt  # one pair by token name
php .claude/skills/uoft-brand/scripts/contrast.php --tokens                          # every colour token as hex
```

- `@contrast <fg> on <bg>[, <bg>...] >= <n>` marks a pairing the design relies on; `@contrast <fg> on <bg>[, <bg>...] < <n>` keeps a failing pairing as a warning, so the trap stays recorded. Operands are tokens or hex colours; any other form fails rather than being skipped, and prose quotes the keyword ("@contrast"). Exit codes and options: `--help`, or [scripts/contrast.php](scripts/contrast.php).
- Ratios are compared unrounded and shown truncated, never rounded up: quote the figure the checker prints. Translucent colours are refused, so text, edges and indicators are always opaque tokens.
- If you change the checker, its self-test must still end "2 passed | 18 failed": `php .claude/skills/uoft-brand/scripts/contrast.php .claude/skills/uoft-brand/scripts/tests/annotations.css`.

### Traps

Each of these is a `<` annotation in `tokens.css`; run the checker to see the figures.

| Pairing That Fails | So |
|---|---|
| White text on lime green (2.18:1), yellow (1.65:1) or sky blue (1.90:1) | Light accents carry black text only; the green and amber tones use derived dark inks |
| Brand teal as text on the tinted panel | Teal text uses `--shade-teal`. Brand teal already fails here, so a lighter link has almost no room: find the limit with the one-pair command and tell the user how little there is |
| A link against body text | Colour alone cannot mark a link, so links are underlined |
| `--color-border-subtle` as a control edge | Inputs use `--color-border-input` |
| The page's link colours on the header band | Band text uses the header tokens |
| Each focus ring on the other's ground: blue on the band, yellow on light surfaces and the amber banner | Two rings; see Focus and the skip link |
| Sky blue as a focus ring on white | Sky blue appears only as the current-item bar |

## Typography

- `--font-sans` is "Trade Gothic Next", Arial, sans-serif, and no web font loads, so design, screenshot and test line wrapping in Arial. `--font-mono` is a system stack for code only, such as the error page's Reference.
- `--font-weight-regular` (400) for body copy and `--font-weight-bold` (700) for headings, labels, buttons and the product name; write no other weight. Arial has only these two faces, so the guide's 600 and 800 would render as 700 anyway.
- `--font-size-base` for body copy, hints and error messages, since the guide's 16px minimum for body copy covers text people must read and act on | `--font-size-small` for metadata and badges only | `--font-size-h1` to `--font-size-h3` for headings. Make text quieter with size or weight, never with a lighter grey or opacity.
- `--line-height-body` and `--line-height-heading`; `font-variant-numeric: tabular-nums` for request numbers, dates and numeric columns.
- Title Case for headings, page titles, labels and legends, option labels, column headers, nav items, tab names and button labels: articles, conjunctions and prepositions of four letters or fewer stay lowercase mid-phrase ("Put on Hold"), verb particles are capitalized ("Take Over", "Sign In"), and the first and last words are capitalized. Sentence case for body copy, hints, messages, dialog bodies and the environment banner. The full rules are the Copy Conventions in `docs/wireframes/README.md`.
- Write the case into `lang/en/*.php` and the Blade source, never with `text-transform`, so the visible text, the accessible name and the tests all match.
- If a licence that allows self-hosting Trade Gothic Next is ever obtained, ask Sam to amend D-34 and A-21 first; then add `@font-face` with the files under `public/fonts` and `font-display: swap`, and retest wrapping at 320px.

## Components

Forced colours drops shadows and repaints backgrounds but keeps borders and outlines, so anything whose edge matters carries a border (transparent if need be), and shadows stay decorative. Hover-only changes go inside `@media (hover: hover)`, and hover is never the only cue.

### Header Band

- `--color-header-bg` with `--color-header-text` for the product name, nav items, user name and Sign Out; `--color-header-text-muted` for the role. No logo.
- The product name, nav items and user name keep `--color-header-text` at rest, on hover and when pressed: hover adds or thickens an underline (the current item keeps its bar), with no fill, wash or opacity.
- The current item has `aria-current="page"` and a 3px `--color-nav-current` bar on that item only: `text-decoration: underline 3px var(--color-nav-current)` with a `text-underline-offset`, which forced colours keeps under the current item. Never a box-shadow, which forced colours drops, and never a transparent border on the other items, which forced colours paints as a bar under every item. Its text matches the other items; detail and confirm pages keep the parent's bar without `aria-current`.
- Sign Out in the band is not the Secondary button: a transparent background, a 1px border and label in `--color-header-text`, and inside `@media (hover: hover)` it inverts to a `--color-header-text` fill with a `--color-header-bg` label. The session dialog's Sign Out sits on `--color-surface` and is a Secondary button.
- Focus in the band uses `--color-focus-inverse`.
- The skip link is the first element in `<body>`, before `<header>`, visually hidden until focused. Focused, it shows in normal flow as an `inline-block`, underlined `--color-link` on `--color-surface`, with a margin of at least `calc(var(--focus-width) + var(--focus-offset))` on every side so its `--color-focus` ring lands on the light page. Never make it a full-width strip at the viewport edge, which cuts the ring off, and never lay it over the band, where the blue ring disappears.
- Dark fills are rare: the header band, primary buttons and the one filled danger button. Table headers, panels, dialogs, Sign In and the footer stay light; the footer is `--color-text-muted` on `--color-page`.
- No sticky header and no hamburger: below 40rem the items wrap in DOM order.

### Buttons and Links

- One shape for every button: `--radius`, `--control-min-height`, `--font-weight-bold`, a Title Case label, the same padding everywhere, and a 1px border (in the fill's own token on filled buttons). No shadows.
- **Primary:** `--color-accent` fill, `--color-on-accent` label, `--color-accent-hover` on hover.
- **Secondary:** `--color-accent` label and border on `--color-surface`; hover and pressed fill with `--color-surface-alt`.
- **Danger:** outlined, `--color-danger` label and border (Cancel Request), with a `--color-surface-alt` hover. The final "Yes" of a confirm step is the only filled one: `--color-danger` fill, `--color-on-danger` label, `--color-danger-hover` on hover.
- A busy button (`aria-disabled`, "Submitting…") keeps its colours and takes `cursor: progress`. Never fade anything that holds text.
- Links are `--color-link`, underlined at rest and on hover, with `--color-link-hover` (a hover may thicken the underline, never remove it). Only the band's nav items and product name go without an underline. A link inside a tinted message takes the tone's ink and stays underlined.

### Focus

- Every focusable element: `:focus-visible { outline: var(--focus-width) solid var(--color-focus); outline-offset: var(--focus-offset); }`, with `--color-focus-inverse` in the band. Use `:focus-visible`, not `:focus`.
- Never `outline: none` without a replacement outline, and never a box-shadow, halo or background wash as the indicator: forced colours removes those.
- A new surface or tint that holds a focusable element needs its own focus annotation.

### Badges

- `<x-badge.state>` and `<x-badge.priority>` emit `data-state` or `data-priority` with the enum value, and `components.css` maps it to a tone pair, with grey as the default.
- Tone ink for the text and icon on the tone tint | `--radius-pill` | `--font-size-small`. Badges are not interactive: no hover, no motion.
- Text plus a decorative Heroicon (`aria-hidden="true"`, `currentColor`, `--icon-size`), with a distinct icon shape for each state and each priority, because some share a tone. The icon maps live in the badge components (`resources/views/components/badge/state.blade.php` and `badge/priority.blade.php`, built in M4) and in the Icon column M4 adds to Badge Colours; a new state takes a Heroicon not already listed. Never an upward chevron (`chevron-up`, `chevron-double-up`, `chevron-up-down`) or a ^ or ▲ glyph: that is the U of T caret, which this site may not use as an icon, bullet, arrow or sort cue.
- A 1px border on every badge, transparent by default so the pill survives forced colours; Cancelled's is dashed in its ink. Outside tables, a visually hidden "State:" or "Priority:" prefix.

### Messages

- One message block per page, at the top of `<main>` before the H1: the error summary or a flash message, never both.
- Success takes the green tone and information the teal tone: ink text and icon on the tint, a 1px ink border, `--radius`, and a visually hidden "Success:" or "Information:" prefix. Each takes focus on load, with no auto-dismiss and no close button.
- The error summary sits on `--color-surface` with a `--color-danger` border, the heading "There Is a Problem", `role="alert"`, and one underlined `--color-danger` link per error, in field order.

### Forms

- Labels above their inputs, in `--font-weight-bold` and Title Case; hints in `--color-text-muted` at `--font-size-base`, linked with `aria-describedby`. Placeholders never carry meaning.
- Text inputs, textareas and selects: `--color-surface`, a 1px `--color-border-input` edge, `--radius`, `--control-min-height` and `--font-size-base` (smaller text makes iOS Safari zoom on focus).
- Radios stay native with `accent-color: var(--color-accent)` and a fixed 1.25rem size; put no border, background, radius or minimum height on the input itself. The 44px target is the label row (`min-height: var(--control-min-height)`, flex-aligned). Browsers draw the unchecked edge, so check radios in Safari during the manual pass.
- In error: a `--color-danger` edge, `aria-invalid="true"`, and the message in `--color-danger` at `--font-size-base` after a visually hidden "Error:"; a radio group's error goes on its `<fieldset>`.

### Cards, Panels and Tables

- Cards: `--color-surface`, a 1px `--color-border-subtle` edge, `--shadow-card` and `--radius`. Do not overuse them: request lists are tables.
- Tables: `<caption>`, `<th scope="col">`, the Title cell as `<th scope="row">` with its link underlined, `--color-border-subtle` rules, Title Case headers written in the source, and tabular numerals. A row or hover tint is a new `--color-*` role in `tokens.css` (step 2 of To Change or Add a Token).
- Below 40rem a table sits in a focusable sideways-scrolling region (`role="region"`, `tabindex="0"`, labelled by the caption); the sticky Number column needs an opaque `--color-surface` background.
- The History timeline's rail and dots are decorative: `aria-hidden`, in `--color-border-subtle`.

### Dialog, Motion and Banner

- `<dialog>`: `--color-surface`, a 1px `--color-border-subtle` edge, `--radius`, `--shadow-dialog`, and `width: min(var(--width-dialog), 100% - 2rem)`, which fits at 320px only with `box-sizing: border-box` (set once in `base.css` for every element and pseudo-element); `::backdrop` uses `--color-backdrop`.
- The dialog fades in and rises by `--motion-rise` over `--motion-duration` with `--motion-easing`, only inside `@media (prefers-reduced-motion: no-preference)`. Nothing else animates.
- The environment banner: `--color-banner-text` on `--color-banner-bg`, full width at the top of the header, in sentence case. It is not a message and takes no focus; anything focusable added to it uses `--color-focus`.

## Checking Your Work

- [ ] `php .claude/skills/uoft-brand/scripts/contrast.php` exits 0, every new pairing is annotated, and no annotation was weakened.
- [ ] From M4, once the stylesheets and `resources/views` exist, these print nothing. Review any hit by eye: an anchor such as `#add` can look like hex, and a comment that names a colour after a colon also matches.

  ```sh
  grep -rniE '#[0-9A-Fa-f]{3,8}\b|%23[0-9A-Fa-f]{3,8}|\b(rgba?|hsla?|hwb|lab|lch|oklab|oklch|color-mix|color)\(|:[^;{}]*(^|[^-[:alnum:]])(white|black|red|green|blue|grey|gray|navy|teal|purple|yellow|orange|lime|skyblue|aliceblue|silver|magenta)([^-[:alnum:]]|$)' public/css --exclude=tokens.css
  grep -rnE '(fill|stroke|color)="(#|rgb|hsl|white|black)|<style|style=|@style\(' resources/views
  grep -rnE 'text-transform|font-weight:[[:space:]]*([0-9]|bold|lighter|bolder)' public/css --exclude=tokens.css
  grep -rnE 'chevron-(up|double-up|up-down)' resources/views
  ```

- [ ] Tabbing shows a ring on every control: U of T Blue on light surfaces and tints, yellow in the band; the skip link's ring shows on all four sides.
- [ ] At 320px wide and at 200% zoom nothing is clipped, hidden or overlapping (dialogs included), and the header wraps in DOM order.
- [ ] In forced colours (Chrome DevTools, Rendering, emulate `forced-colors: active`) the focus ring, badges, button and input edges and message boxes still show, and the current-item bar shows under the current item only.
- [ ] Badges show text and a distinct icon, and an unmapped state renders grey.
- [ ] Copy follows the Copy Conventions; then run the manual accessibility pass in `docs/wireframes/README.md` (keyboard only, VoiceOver with Safari, 200% and 400% zoom, forced colours, reduced motion, axe DevTools, the Nu HTML Checker).

## Reference

- [reference/web-styling-guidelines.md](reference/web-styling-guidelines.md): the U of T web styling guide. Read it before quoting the brand, or for anything beyond this skill (gradients, photography, the caret, layout patterns). Newer guidance lives on the brand portal, https://brand.utoronto.ca/document/13#/websites/web-styling.
- [reference/lessons-from-call-stipends.md](reference/lessons-from-call-stipends.md): why these rules exist, and the Call Stipends files the tokens came from.
- Call Stipends is reference only: never edit it, never open its `.env` files, and never copy a value from it without passing it through `tokens.css` and the checker.
