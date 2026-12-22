function createEvaluationProcessor(panel) {
    const message = panel.querySelector('[data-process-message]');
    const retry = panel.querySelector('[data-process-retry]');
    const close = panel.querySelector('[data-process-close]');
    const progress = panel.querySelector('[data-process-progress]');
    const percent = panel.querySelector('[data-process-percent]');
    let submitting = false;
    let stopped = false;
    let failures = 0;
    let submissionFailures = 0;
    let timer;
    let generation = 0;

    const setProgress = (value) => {
        progress.value = value;
        progress.parentElement.style.setProperty('--progress', `${value}%`);
    };
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': panel.dataset.csrf };
    const showRetry = (text) => {
        stopped = true;
        message.textContent = text;
        retry.hidden = false;
        if (close) close.hidden = false;
    };
    const submit = () => {
        if (submitting) return;
        submitting = true;
        fetch(panel.dataset.processUrl, { method: 'POST', credentials: 'same-origin', headers })
            .then((response) => {
                if (!response.ok) throw new Error('Processing failed');
                submissionFailures = 0;
            })
            .catch(() => {
                submissionFailures++;
                if (submissionFailures >= 3) showRetry('Koneksi terputus. Silakan coba lagi.');
            })
            .finally(() => { submitting = false; });
    };
    const poll = async (current) => {
        if (stopped || current !== generation) return;
        try {
            const response = await fetch(panel.dataset.statusUrl, { credentials: 'same-origin', headers, cache: 'no-store' });
            if (!response.ok) throw new Error('Status unavailable');
            const state = await response.json();
            if (stopped || current !== generation) return;
            failures = 0;
            const value = Math.max(0, Math.min(100, Number(state.progress) || 0));
            setProgress(value);
            percent.textContent = `${value}%`;
            message.textContent = state.stage;
            if (state.status === 'complete') {
                stopped = true;
                window.location.replace(panel.dataset.resultUrl);
                return;
            }
            if (state.status === 'failed') {
                if (submitting) {
                    timer = setTimeout(() => poll(current), 2500);
                    return;
                }
                showRetry('Evaluasi gagal diproses. Silakan coba lagi.');
                return;
            }
            if (state.status === 'pending' && !submitting) submit();
        } catch {
            failures++;
            if (failures >= 3) {
                showRetry('Koneksi terputus. Silakan coba lagi.');
                return;
            }
        }
        if (!stopped && current === generation) timer = setTimeout(() => poll(current), 2500);
    };
    const start = () => {
        clearTimeout(timer);
        generation++;
        stopped = false;
        failures = 0;
        submissionFailures = 0;
        retry.hidden = true;
        if (close) close.hidden = true;
        setProgress(0);
        percent.textContent = '0%';
        message.textContent = 'Menyiapkan evaluasi…';
        poll(generation);
    };
    const stop = () => {
        stopped = true;
        generation++;
        clearTimeout(timer);
    };
    retry.addEventListener('click', () => {
        submit();
        start();
    });
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && panel.dataset.status !== 'failed' && !panel.matches('dialog:not([open])')) start();
    });
    return { start, stop };
}

const dialog = document.querySelector('[data-evaluation-dialog]');
const form = document.querySelector('[data-evaluation-form]');

if (dialog && form && typeof dialog.showModal === 'function') {
    const processor = createEvaluationProcessor(dialog);
    const error = form.querySelector('[data-evaluation-error]');
    const button = form.querySelector('[type="submit"]');
    const message = dialog.querySelector('[data-process-message]');
    let sending = false;

    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.querySelector('[data-process-close]').addEventListener('click', () => {
        processor.stop();
        dialog.close();
        button.disabled = false;
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || dialog.open) return;
        sending = true;
        error.hidden = true;
        button.disabled = true;
        dialog.querySelector('[data-process-retry]').hidden = true;
        dialog.querySelector('[data-process-close]').hidden = true;
        dialog.querySelector('[data-process-progress]').value = 0;
        dialog.querySelector('.evaluation-track').style.setProperty('--progress', '0%');
        dialog.querySelector('[data-process-percent]').textContent = '0%';
        message.textContent = 'Menyiapkan evaluasi…';
        dialog.showModal();
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json' }, body: new FormData(form),
            });
            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                throw new Error(Object.values(data.errors || {}).flat()[0] || 'Evaluasi belum dapat dimulai. Silakan coba lagi.');
            }
            processor.start();
        } catch (exception) {
            dialog.close();
            error.textContent = exception.message === 'Failed to fetch'
                ? 'Koneksi terputus. Silakan coba lagi.' : exception.message;
            error.hidden = false;
            button.disabled = false;
        } finally {
            sending = false;
        }
    });
} else {
    const panel = document.querySelector('[data-evaluation-process]:not(dialog)');
    if (panel) {
        const processor = createEvaluationProcessor(panel);
        if (panel.dataset.status !== 'failed') processor.start();
    }
}
