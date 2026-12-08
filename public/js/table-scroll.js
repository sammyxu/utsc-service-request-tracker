// table-scroll.js | Keeps a focused link clear of the sticky Number column in
// a sideways-scrolling table region (S2, S5). The region's scroll padding
// clears that column only when the browser scrolls, and browsers do not
// scroll a link that is already partly in view when it takes focus, so Tab
// could leave a Title link half under the column. This scrolls the focused
// control into view itself, which honours the padding. Without it the region
// still scrolls with the arrow keys.

for (const region of document.querySelectorAll('.table-scroll')) {
    region.addEventListener('focusin', (event) => {
        const control = event.target;
        const cell = control instanceof Element && control !== region ? control.closest('th, td') : null;

        // The first cell of a row is the sticky column itself.
        if (cell !== null && cell.previousElementSibling !== null) {
            control.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    });
}
