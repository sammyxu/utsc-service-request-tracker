// confirm-dialog.js | The confirm steps as modal dialogs (S7, post-Must queue).
// Loaded only on detail pages with a confirm-step trigger (S4, S6). Each
// trigger is a one-button GET form to its confirm page, and its
// data-confirm-dialog names the step's <dialog>, which the page carries in a
// <template> after the footer, rendered from the same step as the confirm
// page. The first time a trigger is used, the dialog is cloned into the page
// (importNode, never an HTML string) and kept, so a typed note survives Go
// Back; showModal() opens it with focus on its heading. Its form is the
// confirm page's form, so it posts the same fields, and success and
// validation errors come back exactly as they do from the page. Go Back
// (formmethod="dialog") and Esc close it, and focus returns to the trigger.
// Without showModal(), or without the dialog, the trigger opens the confirm
// page as before.

const dialogs = new Map();
const openers = new WeakMap();

// The dialog with this id, placed in the page out of the template that holds
// it the first time it is asked for and kept from then on; null without one.
const dialogFor = (id) => {
    if (dialogs.has(id)) {
        return dialogs.get(id);
    }

    let dialog = null;

    for (const template of document.querySelectorAll('template')) {
        const source = template.content.getElementById(id);

        if (source !== null && source.localName === 'dialog') {
            dialog = document.importNode(source, true);
            template.after(dialog);

            // Go Back submits with formmethod="dialog", which closes the dialog
            // and sends nothing. Its submit event stops here, so submit-once.js
            // (which listens on the document) never marks the form busy.
            dialog.addEventListener('submit', (event) => {
                if (event.submitter?.formMethod === 'dialog') {
                    event.stopPropagation();
                }
            });

            // Go Back and Esc alike: focus returns to the trigger.
            dialog.addEventListener('close', () => {
                openers.get(dialog)?.focus();
            });

            break;
        }
    }

    dialogs.set(id, dialog);

    return dialog;
};

if (typeof HTMLDialogElement === 'function' && typeof HTMLDialogElement.prototype.showModal === 'function') {
    for (const trigger of document.querySelectorAll('form[data-confirm-dialog]')) {
        trigger.addEventListener('submit', (event) => {
            const dialog = dialogFor(trigger.dataset.confirmDialog ?? '');

            if (!(dialog instanceof HTMLDialogElement)) {
                return;
            }

            try {
                dialog.showModal();
            } catch {
                return;
            }

            event.preventDefault();
            openers.set(dialog, event.submitter ?? trigger.querySelector('button'));
            dialog.querySelector('[autofocus]')?.focus();
        });
    }

    // A page restored from the back-forward cache shows its triggers, not a
    // dialog left open by a change that has already been sent.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        for (const dialog of dialogs.values()) {
            if (dialog?.open) {
                dialog.close();
            }
        }
    });
}
