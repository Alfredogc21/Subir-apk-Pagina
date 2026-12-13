import { startTransfer } from './transfer';

const PRIMARY_BUTTON = 0;

function isPlainClick(event) {
    return event.button === PRIMARY_BUTTON && !(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey);
}

function saveBlob(blob, filename) {
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');

    anchor.href = url;
    anchor.download = filename;
    document.body.append(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url), 0);
}

/**
 * Descarga el APK con fetch para poder mostrar el avance. Si algo no cuadra (sesión vencida,
 * 404, navegador sin streams) cede el control a la descarga normal del enlace.
 */
export function trackDownload(link) {
    const output = link.parentElement.querySelector('[data-transfer]');

    if (!output || !window.fetch) {
        return;
    }

    link.addEventListener('click', async (event) => {
        if (!isPlainClick(event)) {
            return;
        }

        event.preventDefault();

        if (link.getAttribute('aria-disabled') === 'true') {
            return;
        }

        link.setAttribute('aria-disabled', 'true');

        const meter = startTransfer(output, { label: 'Descargando', total: Number(link.dataset.size) || 0 });

        try {
            const response = await fetch(link.href, { credentials: 'same-origin' });

            if (response.redirected || !response.ok || !response.body) {
                meter.stop();
                output.hidden = true;
                window.location.assign(link.href);

                return;
            }

            const total = Number(response.headers.get('Content-Length')) || Number(link.dataset.size) || 0;
            const reader = response.body.getReader();
            const chunks = [];
            let loaded = 0;

            for (;;) {
                const { done, value } = await reader.read();

                if (done) {
                    break;
                }

                chunks.push(value);
                loaded += value.length;
                meter.update(loaded, total);
            }

            saveBlob(new Blob(chunks, { type: response.headers.get('Content-Type') ?? '' }), link.dataset.filename);
            meter.finish('Descargado');
        } catch {
            meter.stop();
            output.textContent = 'La descarga se interrumpió. Inténtalo de nuevo.';
        } finally {
            link.removeAttribute('aria-disabled');
        }
    });
}
