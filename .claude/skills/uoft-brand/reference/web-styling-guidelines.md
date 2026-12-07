# University of Toronto Web Styling Guidelines

*Reference: [U of T Brand - Web Styling](https://brand.utoronto.ca/document/13#/websites/web-styling)*

> **Copied** on 2026-12-06 from the PGME Call Stipends project (`uoft-brand/web-styling-guidelines.md`, added there on 2026-04-27), unchanged below this note. It transcribes the public U of T brand portal; check the portal for newer guidance before relying on a detail. Where this project's own constraints differ (no web fonts or CDNs, no logos), [SKILL.md](../SKILL.md) says which rule wins.

When applying the brand to websites, the goal is to create open and energetic interfaces. The websites use shadows and overlapping elements to give a feeling of dimension and space, vibrant arrangements of image and illustration to provide excitement and momentum to layouts, and subtle animation and gradients to give a sense of upward momentum.

## 1. Colour

Before using the U of T colour palette, ensure familiarity with the core colour guidelines.

### Background colours
- **Light backgrounds (recommended):** Use lighter tints of the brand's secondary colour and accent colours to separate content into sections while keeping a light, open feel.
- **Dark backgrounds:** Use U of T Blue and darker colours sparingly to emphasize important areas of your website.

### Colour accents
- Use secondary or accent colours on iconography or calls to action to add visual interest and help distinguish similar elements.
- Use secondary or accent colours in small background areas to draw attention to announcements and important site content.

### Colour accessibility on web
Always use a contrast checker to ensure text passes WCAG Level AA standards for legibility and accessibility when placing text over a background colour, background image, or when using coloured text.

**Accessible combinations with White Text (and hyperlinked text over a white background):**
- Pantone 655 (HEX #1E3765) – U of T Blue
- Pantone 633 (HEX #007894) – U of T's secondary colour
- Pantone 2613 (HEX #6D247A) – Purple accent colour
- Pantone 227 (HEX #AB1368) – Magenta accent colour

**Accessible combinations with Black Text (and hyperlinked text over a black background):**
- Pantone 2985 (HEX #6FC7EA) – Sky blue accent colour
- Pantone 7406 (HEX #F1C500) – Yellow accent colour
- Pantone 376 (HEX #8DBF2E) – Lime green accent colour

*(Running a contrast check is always advised for different colour combinations).*

### Recommendations
- The primary colour for the university is U of T Blue, PMS 655.
- Use dark backgrounds sparingly.
- Use colour gradients when appropriate to add depth and dimension to site elements and areas.

### Things to Avoid
- Don't use accent colours for large background areas or as your header or footer.
- Don't allow the accent colours or tints to become the dominant colour(s) on your pages.

---

## 2. Typography

### Recommended Fonts
- **Primary font:** Trade Gothic Next (Heavy and Regular).
- **Secondary font (web only):** Kepler (available on Adobe Fonts).

### Recommendations
- Use **Trade Gothic Next** as your primary font.
- You may use **Kepler** as a secondary serif font.
- Body copy should have a minimum font size of **16px** for legibility.
- **Font Weights:** Set body copy in Regular (400 weight) and headings in Bold (600 weight) or Heavy (800 weight).
- Write short, concise pieces of copy separated by headers of various sizes for readability.
- Use CSS web-safe alternate options **Arial** and **Times New Roman** as fallbacks.

### Things to Avoid
- Don't use more than two or three fonts on your website.
- Don't use non-recommended fonts where possible, particularly ones that lack a variety of weights and glyphs.

---

## 3. Using the Caret

You may use the caret as a design element to add visual interest to your website if your site includes the Defy Gravity logo.

### Example Applications
- **Image use:** Incorporate a solid caret into the background of a slider image to add emphasis to a subject.
- **Site element use:** Use a lined caret behind a sidebar section to add depth and visual interest to your layout.

### Recommendations
- Use the caret sparingly as a background element or in imagery (maximum of two instances on a page).
- Choose light, subtle colours and tints that don't overpower other site elements.
- Allow the caret to be cropped by containers or fall off the edge of the page.
- Scale the caret up in size to allow it to interact with other site elements.

### Things to Avoid
- Don't use the caret as an arrow or navigational element.
- Don't use the caret as a small symbol that appears in line with text (e.g., a bullet or an icon beside a heading).
- Don't make the caret a clickable object.
- Don't use the caret repetitively or as a pattern.
- Don't use the caret if your site doesn't include the Defy Gravity logo.

---

## 4. Elements and Layouts

Consistent styling of common elements such as calls to action, cards, and tiles helps create a cohesive look and feel.

### Anatomy of Elements
- **Cards (blocks/tiles):** Typically consist of a white background, image, copy, and a button.
- **Primary CTA buttons:** Most important calls to action; use white text on a dark colour.
- **Secondary CTA buttons:** Less important calls to action; use dark text on a light background colour.

### Recommendations
- Cards should have predominantly white backgrounds. The webpage section containing the cards may have a tinted background.
- Create and apply a consistent style for site buttons (ensure shape, type treatment, and spacing are identical across all pages).
- Add colour for unique elements or important content pieces.
- Round the corners of cards and buttons (at least 10px).
- Add subtle shading behind site elements to add depth and help content stand out.

### Things to Avoid
- Don't overuse cards. Only use them when there is enough content to warrant a multi-card grid, or when the card is used consistently across site pages.
- Don't use overly dark or large shadows behind site elements.

---

## 5. Photography

Photography used in websites should align with the core brand photography guidelines.

### Patterns
- **Headboard images:** Appear "behind" the main content of the page to add visual interest and page context without taking up too much screen space.
- **Image collages:** Arrangements that show a collection of assets in a small area.
- **Gradients on images:** A subtle gradient applied to an image can increase contrast and legibility.
- **Colour tinting images:** Applying a consistent colour tint to repeat elements (like headboards and banners) makes the site feel more cohesive.

### Recommendations
- Use gradients and colour tints subtly. These treatments should enhance the image and not significantly alter it.
- Use abstract and textural images for headboards. Ensure the image can be partially covered without obscuring meaning (e.g., faces, objects).
- Test collages on mobile to make sure they keep their arrangement and proportions when scaling down.
- Ensure photos have square corners wherever possible.

### Things to Avoid
- Don't cover image details with heavy colour overlays.
- Don't include important content in headboard images that could be cut off or covered (e.g., people critical to understanding the image).

---

## 6. Animation and Effects

Animations (lazy-loading, position translating, scaling) can help your website feel active and increase engagement.

### Animation Examples
- Banner images scaling (growing larger) and cross-fading.
- Text and images lazy-loading (fading in as the user scrolls).
- Translating positions (elements "moving up" as they load).

### Recommendations
- Interactive, fade-in or scroll-down effects should be **quick and subtle**.
- Use animation to evoke rising, expansion, or floating.
- Ensure that screens do not appear empty at any point when using lazy loads or scrolling effects.

### Things to Avoid
- Don't use animations that interfere with usability or accessibility.
- Don't overuse animation (too much can cause orientation issues, overwhelm, or dizziness).
- Don't use flashy, aggressive "whooshing" or "fly-in" animations that can be distracting.
