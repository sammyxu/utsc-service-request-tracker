# Presentations

## Tracker Showcase

[`tracker-showcase/index.html`](tracker-showcase/index.html) is an interactive tour of the Campus IT Service Request Tracker: the brief, the people, the lifecycle, the workflow on real screens, the JSON API, errors, concurrency, security, accessibility, architecture, the quality evidence and how AI was used. It has 19 slides.

### Opening It

Open `tracker-showcase/index.html` in a current browser, straight from the repository: it needs no server, build step or network. It reads the app's own colours from `public/css/tokens.css`, so it must stay at this path inside the repository.

| Key | Does |
|---|---|
| Right Arrow, Page Down or Space | Next slide |
| Left Arrow or Page Up | Previous slide |
| Home or End | First or last slide |
| O | All slides |
| N | Speaker notes |
| F | Full screen |

Each slide's address ends in its id (for example `#explorer`), so a link opens that slide. On a phone, swipe left or right. Without JavaScript the slides read as one page, and printing gives one slide per page.

### What Is Interactive

- **Lifecycle Explorer:** pick a state and a viewer to see the buttons the app would offer, press one to move the request, and see what the API answers for every other move.
- **Storyboard:** twelve real screens, from Sign In to Closed, each on a seeded request in that state, step by step or played.
- **API Explorer:** recorded calls with their requests, headers and responses.
- **The Race:** eight simultaneous Start Work posts, before and after the PHP 8.3 write-lock fix.
- **Quality:** the figures and a chart of the tests at each milestone, with its data table.

### Where the Content Comes From

- **The lifecycle** is the app's own `GET /api/v1/meta` response, so the rule table and the explorer follow the code.
- **`tracker-showcase/data.js` and `tracker-showcase/images/`** were captured from a freshly seeded app at the commit named at the top of `data.js`, with every token redacted and only the fictional demo people at `example.com`. Do not edit them by hand: re-run the capture after the app changes.
- **The copy** is in `index.html` and `deck.js`; colours are the app's role and tone tokens only (`deck.css`), so the deck keeps the contrast `contrast.php` checks.

### Re-Running the Capture

The capture seeds a scratch database, serves the app with inline settings (no `.env`), takes the screenshots with Playwright and Chrome, records the API calls with curl and measures the figures. It is a developer tool that runs outside the repository and is not part of the app, which needs no Node.

## Tracker Showcase in PowerPoint

[`samxu-request-tracker-showcase.pptx`](samxu-request-tracker-showcase.pptx) is the same tour as 26 slides for PowerPoint or Keynote, in seven sections (Introduction | The Lifecycle | The Workflow | The API | Safety Nets | Evidence | Close), with the same speaker notes. Where the HTML deck is interactive, it shows the result instead:

- **Lifecycle Explorer:** a map of the seven rules, and a table of the buttons each viewer sees in each state.
- **Storyboard:** six slides of two steps each.
- **API Explorer:** a table of the ten recorded calls, and one call in full.
- **The Race:** before and after the PHP 8.3 write-lock fix, side by side.
- **Quality:** the figures and a native PowerPoint chart of the tests at each milestone, whose data can be edited in PowerPoint.

It is generated, not drawn by hand: a script loads the HTML deck in Chrome and reads its copy, its rendered tables, the explorer's buttons for every state and viewer, the storyboard captions and the speaker notes, and builds the slides with `pptxgenjs` from that and `data.js`. Its colours are the app's role and tone tokens, read from `contrast.php --tokens`, so every text colour sits on a surface `tokens.css` annotates; the type is Arial, and there are no logos. Every screenshot carries the alt text from `data.js`, and every slide title is a real title placeholder. So change the HTML deck, then regenerate this file; do not edit its copy in PowerPoint. The generator is a developer tool kept outside the repository, like the capture.
