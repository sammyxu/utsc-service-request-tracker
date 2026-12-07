// confirm-dialog.js | The confirm steps as modal dialogs (S7, post-Must queue).
// Each confirm-step trigger on S4 and S6 is a one-button GET form whose
// data-confirm-dialog names its <dialog>. Used for the first time, the dialog
// is cloned from its server-rendered <template> (importNode, never an HTML
// string) and kept, so a typed note survives Go Back. showModal() opens it
// with focus on its heading. Its form is the confirm page's form, so it posts
// the same fields, and success and validation errors come back as they do
// from the page. Go Back (formmethod="dialog") and Esc close it, and focus
// returns to the trigger. Without showModal(), or without the template, the
// trigger opens the confirm page as before.

const supported = typeof HTMLDialogElement === 'function'
    && typeof HTMLDialogElement.prototype.showModal === 'function';

const dialogs = new Map();

const dialogFor = (trigger) => {
    const id = trigger.dataset.confirmDialog ?? '';

    if (dialogs.has(id)) {
        return dialogs.get(id);
    }

    const template = id === '' ? null : document.getElementById(`${id}-template`);
    const source = template instanceof HTMLTemplateElement ? template.content.firstElementChild : null;

    if (source === null || source.localName !== 'dialog' || source.id !== id) {
        return null;
    }

    const dialog = document.importNode(source, true);
    template.after(dialog);

    // Go Back submits with formmethod="dialog", which closes the dialog and
    // sends nothing. It stops here, so submit-once.js (listening on the
    // document) never marks the form busy.
    dialog.addEventListener('submit', (event) => {
        if (event.submitter?.getAttribute('formmethod') === 'dialog') {
            event.stopPropagation();
        }
    });

    // Go Back and Esc alike: focus returns to the trigger.
    dialog.addEventListener('close', () => {
        trigger.querySelector('button')?.focus();
    });

    dialogs.set(id, dialog);

    return dialog;
};

if (supported) {
    for (const trigger of document.querySelectorAll('form[data-confirm-dialog]')) {
        trigger.addEventListener('submit', (event) => {
            const dialog = dialogFor(trigger);

            if (dialog === null) {
                return;
            }

            try {
                dialog.showModal();
            } catch {
                return;
            }

            event.preventDefault();
            document.getElementById(dialog.getAttribute('aria-labelledby') ?? '')?.focus();
        });
    }

    // A page restored from the back-forward cache shows its triggers again,
    // not a dialog left open by a submission that has already happened.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            for (const dialog of dialogs.values()) {
                if (dialog.open) {
                    dialog.close();
                }
            }
        }
    });
}
