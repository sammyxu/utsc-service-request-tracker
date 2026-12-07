// session-timeout.js | The session time-out warning (S9, D-32, WCAG 2.2.1).
// Opens #session-timeout 5 minutes before data-lifetime-minutes elapses since
// page load and focuses its heading. Stay Signed In posts to the keep-alive
// URL with the X-CSRF-TOKEN header and restarts the timer, any number of
// times; Esc on the warning does the same, so the warning never goes away
// without extending the session. Any response other than 204 shows the
// failure text and Go Back, which (like Esc from then on) closes the dialog
// so typed text can be copied from the page. It never pings unprompted, and
// it stays idle until the layout renders the keep-alive URL.

const dialog = document.getElementById('session-timeout');
const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
const lifetime = Number(dialog?.dataset.lifetimeMinutes);

if (dialog instanceof HTMLDialogElement && typeof dialog.showModal === 'function' && dialog.dataset.keepAliveUrl && token && lifetime > 0) {
    const warnAfter = Math.max(lifetime - 5, 0) * 60 * 1000;
    const heading = dialog.querySelector('#session-timeout-title');
    const failure = dialog.querySelector('[data-session-timeout-failure]');
    const dismiss = dialog.querySelector('[data-session-timeout-dismiss]');
    const stay = dialog.querySelector('[data-session-timeout-stay]');
    let deadline = 0;
    let timer = 0;
    let warned = false;

    const open = () => {
        if (warned) {
            return;
        }

        warned = true;
        failure.hidden = true;
        failure.textContent = '';
        dismiss.hidden = true;
        dialog.showModal();
        heading.focus();
    };

    const arm = () => {
        window.clearTimeout(timer);
        warned = false;
        deadline = Date.now() + warnAfter;
        timer = window.setTimeout(open, warnAfter);
    };

    const keepAlive = async () => {
        let status = 0;

        try {
            const response = await fetch(dialog.dataset.keepAliveUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                credentials: 'same-origin',
            });
            status = response.status;
        } catch {
            status = 0;
        }

        if (status === 204) {
            dialog.close();
            arm();
            return;
        }

        failure.textContent = dialog.dataset.failureText ?? '';
        failure.hidden = false;
        dismiss.hidden = false;

        if (!dialog.open) {
            dialog.showModal();
        }

        failure.focus();
    };

    // Timers in background tabs can fire late; check again when the tab returns.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() >= deadline) {
            open();
        }
    });

    stay.addEventListener('click', keepAlive);

    // The dialog's Esc event. While the warning shows, Esc closes it and
    // extends the session like Stay Signed In; after a failure it only closes.
    dialog.addEventListener('cancel', () => {
        if (failure.hidden) {
            keepAlive();
        }
    });

    arm();
}
