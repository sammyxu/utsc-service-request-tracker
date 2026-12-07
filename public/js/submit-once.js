// submit-once.js | Blocks a second submit of any POST form (S3, S4, S6, S7).
// The clicked button keeps its name and value (aria-disabled, never disabled,
// which would drop them), takes cursor: progress and reads "Submitting…".
// A page restored from the back-forward cache gets its buttons back, child
// nodes and all, so a visually hidden context such as " (SR-0046)" stays
// hidden. Every form works the same without this script; the server
// re-checks everything.

const busy = new WeakMap();

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || form.method !== 'post') {
        return;
    }

    if (busy.has(form)) {
        event.preventDefault();
        return;
    }

    const button = event.submitter instanceof HTMLButtonElement ? event.submitter : null;
    busy.set(form, button === null ? null : { button, nodes: [...button.childNodes] });

    if (button !== null) {
        button.setAttribute('aria-disabled', 'true');
        button.textContent = 'Submitting…';
    }
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    for (const form of document.forms) {
        const entry = busy.get(form);

        if (entry) {
            entry.button.removeAttribute('aria-disabled');
            entry.button.replaceChildren(...entry.nodes);
        }

        busy.delete(form);
    }
});
