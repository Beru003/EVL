const panel = document.querySelector('[data-evaluation-process]');

if (panel) {
    const message = panel.querySelector('[data-process-message]');
    const retry = panel.querySelector('[data-process-retry]');
    const progress = panel.querySelector('[data-process-progress]');
    const percent = panel.querySelector('[data-process-percent]');
    let submitting = false;
    let stopped = false;
    let failures = 0;
    let submissionFailures = 0;
    let timer;

    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': panel.dataset.csrf };
    const showRetry = (text) => {
        stopped = true;
        message.textContent = text;
        retry.hidden = false;
    };
    const submit = () => {
        if (submitting) return;
        submitting = true;
        // The status endpoint remains available while this request does the work.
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
    const poll = async () => {
        if (stopped) return;
        try {
            const response = await fetch(panel.dataset.statusUrl, { credentials: 'same-origin', headers, cache: 'no-store' });
            if (!response.ok) throw new Error('Status unavailable');
            const state = await response.json();
            failures = 0;
            const value = Math.max(0, Math.min(100, Number(state.progress) || 0));
            progress.value = value;
            percent.textContent = `${value}%`;
            message.textContent = state.stage;
            if (state.status === 'complete') {
                stopped = true;
                window.location.replace(panel.dataset.resultUrl);
                return;
            }
            if (state.status === 'failed') {
                showRetry('Evaluasi gagal diproses. Silakan coba lagi.');
                return;
            }
            if (state.status === 'pending' && !submitting) submit();
        } catch {
            failures++;
            if (failures >= 3) {
                showRetry('Koneksi terputus. Muat ulang halaman atau coba lagi.');
                return;
            }
        }
        timer = setTimeout(poll, 2500);
    };
    retry.addEventListener('click', () => {
        stopped = false;
        failures = 0;
        submissionFailures = 0;
        retry.hidden = true;
        submit();
        poll();
    });
    if (panel.dataset.status !== 'failed') poll();
    window.addEventListener('pagehide', () => { stopped = true; clearTimeout(timer); });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && panel.dataset.status !== 'failed') {
            stopped = false;
            poll();
        }
    });
}
