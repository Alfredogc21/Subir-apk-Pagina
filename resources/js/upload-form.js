export function lockFormOnSubmit(form) {
    const submit = form.querySelector('[type="submit"]');
    const idleLabel = submit.textContent;

    form.addEventListener('submit', () => {
        form.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        submit.textContent = submit.dataset.busyLabel ?? idleLabel;
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        form.removeAttribute('aria-busy');
        submit.disabled = false;
        submit.textContent = idleLabel;
    });
}
