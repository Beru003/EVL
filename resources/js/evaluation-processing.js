const panel = document.querySelector('[data-evaluation-process]');

if (panel) {
    const message = panel.querySelector('[data-process-message]');
    const retry = panel.querySelector('[data-process-retry]');
    let running = false;
    let failures = 0;

    const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));
    const showRetry = (text) => {
        message.textContent = text;
        retry.hidden = false;
    };
    const process = async () => {
        if (running) return;
        running = true;
        retry.hidden = true;
        message.textContent = 'Dokumen sedang diperiksa. Anda dapat meninggalkan halaman ini dan membuka hasil kembali.';
        while (true) {
            try {
                const response = await fetch(panel.dataset.processUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': panel.dataset.csrf },
                });
                if (!response.ok) throw new Error('Request failed');
                const { status } = await response.json();
                failures = 0;
                if (status === 'complete' || status === 'superseded') {
                    window.location.replace(panel.dataset.resultUrl);
                    return;
                }
                if (status === 'failed') {
                    showRetry('Evaluasi gagal diproses. Silakan coba lagi.');
                    break;
                }
                await wait(3000);
            } catch {
                failures++;
                if (failures >= 3) {
                    showRetry('Koneksi terputus. Muat ulang halaman atau coba lagi.');
                    break;
                }
                await wait(3000 * failures);
            }
        }
        running = false;
    };
    retry.addEventListener('click', () => { failures = 0; process(); });
    if (panel.dataset.status !== 'failed') process();
}
