const UNITS = ['B', 'KB', 'MB', 'GB'];
const BYTES_PER_UNIT = 1024;
const MS_PER_SECOND = 1000;
const SECONDS_PER_MINUTE = 60;
const SECONDS_PER_HOUR = 3600;
const TICK_MS = 500;

export function formatBytes(bytes) {
    let value = bytes;
    let unit = 0;

    while (value >= BYTES_PER_UNIT && unit < UNITS.length - 1) {
        value /= BYTES_PER_UNIT;
        unit++;
    }

    const decimals = unit === 0 ? 0 : 1;

    return `${value.toLocaleString('es-CO', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    })} ${UNITS[unit]}`;
}

export function formatDuration(ms) {
    const totalSeconds = Math.floor(ms / MS_PER_SECOND);
    const hours = Math.floor(totalSeconds / SECONDS_PER_HOUR);
    const minutes = Math.floor((totalSeconds % SECONDS_PER_HOUR) / SECONDS_PER_MINUTE);
    const seconds = String(totalSeconds % SECONDS_PER_MINUTE).padStart(2, '0');

    return hours > 0
        ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}`
        : `${minutes}:${seconds}`;
}

/**
 * Pinta en `output` el avance de una transferencia: porcentaje, bytes, velocidad y tiempo.
 * El tiempo se repinta solo cada TICK_MS para que se note que la página sigue viva aunque no lleguen bytes.
 */
export function startTransfer(output, { label, total = 0 }) {
    const startedAt = performance.now();
    let loaded = 0;
    let expected = total;
    let note = null;

    const elapsed = () => performance.now() - startedAt;

    const paint = () => {
        const time = formatDuration(elapsed());

        if (note) {
            output.textContent = `${note} · ${time}`;

            return;
        }

        const seconds = elapsed() / MS_PER_SECOND;
        const speed = seconds > 0 ? `${formatBytes(loaded / seconds)}/s` : null;
        const progress = expected > 0
            ? [`${Math.min(100, Math.floor((loaded / expected) * 100))}%`, `${formatBytes(loaded)} de ${formatBytes(expected)}`]
            : [formatBytes(loaded)];

        output.textContent = `${label} ${[...progress, speed, time].filter(Boolean).join(' · ')}`;
    };

    const timer = setInterval(paint, TICK_MS);
    output.hidden = false;
    paint();

    return {
        update(newLoaded, newTotal = expected) {
            loaded = newLoaded;
            expected = newTotal;
            paint();
        },
        setNote(text) {
            note = text;
            paint();
        },
        finish(text) {
            clearInterval(timer);
            output.textContent = `${text} · ${formatBytes(loaded)} en ${formatDuration(elapsed())}`;
        },
        stop() {
            clearInterval(timer);
        },
    };
}
