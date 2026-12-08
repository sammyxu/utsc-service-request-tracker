// focus-on-load.js | Moves focus to the page's one message block (S9): the
// error summary or the success or information message, which carry autofocus
// and tabindex="-1". Browsers do not always honour autofocus after a redirect
// (Chrome sometimes leaves focus on <body>), so this takes over, as the S9
// wireframe allows. It never takes focus from anything the reader has already
// focused, and a page restored from the back-forward cache keeps its focus.

const message = document.querySelector('main [autofocus][tabindex="-1"]');

if (message instanceof HTMLElement && (document.activeElement === null || document.activeElement === document.body)) {
    message.focus();
}
