import { startTransfer } from './transfer';

const HTTP_UNPROCESSABLE = 422;
const HTTP_TOO_LARGE = 413;

function failureMessage(xhr) {
    const body = xhr.response;

    if (xhr.status === HTTP_UNPROCESSABLE && body?.errors?.apk?.[0]) {
        return body.errors.apk[0];
    }

    if (xhr.status === HTTP_TOO_LARGE) {
        return body?.message ?? 'El archivo supera el límite de subida del servidor.';
    }

    return 'No se pudo subir el archivo. Recarga la página e inténtalo de nuevo.';
}

export function lockFormOnSubmit(form) {
    const submit = form.querySelector('[type="submit"]');
    const idleLabel = submit.textContent;
    const output = form.querySelector('[data-transfer]');
    const error = form.querySelector('[data-upload-error]');

    const lock = () => {
        form.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        submit.textContent = submit.dataset.busyLabel ?? idleLabel;
    };

    const unlock = () => {
        form.removeAttribute('aria-busy');
        submit.disabled = false;
        submit.textContent = idleLabel;
    };

    const send = () => {
        const meter = startTransfer(output, { label: 'Subiendo' });
        const xhr = new XMLHttpRequest();

        const fail = (message) => {
            meter.stop();
            output.hidden = true;
            error.textContent = message;
            error.hidden = false;
            unlock();
        };

        error.hidden = true;
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.responseType = 'json';

        xhr.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) {
                meter.update(event.loaded, event.total);
            }
        });
        xhr.upload.addEventListener('load', () => meter.setNote('Archivo enviado, validando y guardando en el servidor…'));

        xhr.addEventListener('load', () => {
            if (xhr.status >= 200 && xhr.status < 300 && xhr.response?.redirect) {
                meter.finish('Subido');
                window.location.assign(xhr.response.redirect);

                return;
            }

            if (xhr.status === 200 && xhr.response === null) {
                // La sesión expiró y el servidor respondió con la página de acceso.
                window.location.reload();

                return;
            }

            fail(failureMessage(xhr));
        });
        xhr.addEventListener('error', () => fail('Se perdió la conexión durante la subida. Inténtalo de nuevo.'));

        xhr.send(new FormData(form));
    };

    form.addEventListener('submit', (event) => {
        lock();

        if (output && error) {
            event.preventDefault();
            send();
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            unlock();
        }
    });
}
