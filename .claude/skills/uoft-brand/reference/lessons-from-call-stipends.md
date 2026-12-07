# Lessons from Call Stipends

Background for [SKILL.md](../SKILL.md): why its rules exist. The PGME Call Stipends project is an earlier U of T application (Laravel and Filament) that applied the same brand. These lessons come from a review of its stylesheets on 2026-12-06; each one is already a rule in the skill, so nothing here needs to be read for a routine styling task.

## Lessons

1. **Compute every ratio; never type one.** Call Stipends recorded contrast ratios in comments, measured by hand, and nothing re-ran them. Several drifted from their colours, and most of those overstated: one comment called U of T Blue on white 12.6:1, where the checker gives 11.73:1, and a "3.25:1 everywhere" promise measured 3.2498 on one surface. Pairings nobody wrote down slipped below AA unnoticed. Hence the `@contrast` annotations and the checker.
2. **Keep one token file, because every copy drifts.** Its colours lived in at least nine places (a resident token file, literal hex in the admin theme, page-scoped style blocks, slide decks, wireframes, email) and ended up with several navies and two families of greys. A fix in one copy reached one page. Hence `tokens.css` as the only home of a colour value, with the CSP ruling out the style blocks that let the copies multiply.
3. **Draw focus with an outline, measured on every surface it can sit on.** No single ring colour worked everywhere: its navy top bar needed a white ring because a navy one would be invisible there, and one teal ring failed on the decks' blue slides. Where a select swapped its outline for a pale halo, the indicator nearly disappeared. Hence two focus tokens, `:focus-visible` outlines only, and never a halo, wash or box-shadow as the indicator.
4. **One state, one tone, everywhere.** The same status showed in different colours on different pages. Hence one mapping in `components.css`, documented once in Badge Colours, with text and a distinct icon carrying the meaning.
5. **Light accents never carry white text.** Lime, yellow and sky blue were used as Filament's success, warning and info colours, which put white labels on them at 2.18:1, 1.65:1 and 1.90:1 until each button got a hand-picked dark ink. Hence tone pairs: a dark ink derived from the hue, on a pale tint.
6. **Keep one muted ink, and never fade text.** Lighter "secondary" greys and opacity on context rows took text below 4.5:1. Hence a single `--color-text-muted`, annotated on the darkest light surface, and quieter text made with size or weight.
7. **Text needs a deeper teal than the brand's, and links need underlines.** Brand teal falls to 4.45:1 on the tinted panel both projects use, and a deep teal is too close to body text to mark a link by colour alone. Hence `--shade-teal` for text and underlined links.
8. **Mark the current item with a 3:1 bar, not a wash.** A 12% white wash on a navy sidebar measured about 1.4:1, so a 3px bar had to be added. Hence `--color-nav-current`, drawn with a border or underline, which forced colours keeps.
9. **Write only the weights that exist.** Its Adobe Fonts kit served 400 and 700, but the CSS asked for 500, 600 and 800, which silently rendered at 400 or 700. Here Arial renders and has the same two weights. Hence `--font-weight-regular` and `--font-weight-bold` only.
10. **Write Title Case into the copy, never with CSS.** `text-transform: capitalize` capitalized short words that Title Case keeps lowercase ("On" mid-phrase), and uppercase turned a unit's name into a different-looking word. Hence case written in the source, so the visible text, the accessible name and the tests agree.
11. **Do not port the root scaling.** Its `html { font-size: 120% }` offset Trade Gothic Next's small x-height inside Filament. Arial needs no such help, and rem sizes here assume the reader's own default.
12. **Own every text-and-fill pairing.** Its framework generated shade ramps and text pairings from the brand hexes, and the theme had to override the ones that failed (lesson 5). Hence hand-picked, annotated pairings, with no generated palette.

## Where the Tokens Came From

Ported on 2026-12-06 and consolidated into `public/css/tokens.css`, every value re-verified with the checker:

- Brand rules: `skills/uoft-brand-skill.md` and `uoft-brand/web-styling-guidelines.md` (copied unchanged as [web-styling-guidelines.md](web-styling-guidelines.md)).
- Resident tokens: `public/css/resident/tokens.css` (U of T Blue and its hover shade).
- Admin theme: `resources/css/filament/admin/theme.css` (the magenta hover shade, and the practice of dark inks on the light accents).
- Slide-deck tokens: `docs/presentations/.src-notifications-decks/base.css` (the page and panel neutrals and the deep teal for text).

The other values (the tone pairs, the header and focus colours, the shades' roles) were derived here with the checker. The Call Stipends brand skill also listed two Temerty wordmark colours (`--uoft-blue-dark` and `--uoft-teal-alt` there); they are logo colours, not palette colours, and were not carried over.
