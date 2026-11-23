export function submitOnChange(form) {
    form.addEventListener('change', () => form.requestSubmit());
}
