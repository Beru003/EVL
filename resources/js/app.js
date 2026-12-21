import './bootstrap';

document.querySelectorAll('[data-password-field]').forEach((field) => {
    const input = field.querySelector('input');
    const button = field.querySelector('[data-password-toggle]');
    const openIcon = button.querySelector('[data-eye-open]');
    const closedIcon = button.querySelector('[data-eye-closed]');
    button.hidden = false;
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        openIcon.toggleAttribute('hidden', visible);
        closedIcon.toggleAttribute('hidden', !visible);
    });
});

const setupDocumentNavigation = ({ count, label, position, previous, next, render }) => {
    let current = 1;
    const update = async () => {
        await render(current);
        position.textContent = `${label} ${current} dari ${count}`;
        previous.disabled = current === 1;
        next.disabled = current === count;
    };

    previous.addEventListener('click', () => {
        if (current > 1) {
            current -= 1;
            update();
        }
    });
    next.addEventListener('click', () => {
        if (current < count) {
            current += 1;
            update();
        }
    });

    return update;
};

const pdfPreview = document.querySelector('#pdf-preview');

if (pdfPreview) {
    const stage = pdfPreview.querySelector('[data-page-stage]');
    const position = pdfPreview.querySelector('[data-page-position]');
    const previous = pdfPreview.querySelector('[data-page-previous]');
    const next = pdfPreview.querySelector('[data-page-next]');
    const pageCount = document.querySelector('[data-slide-count]');

    (async () => {
        try {
            const response = await fetch(pdfPreview.dataset.fileUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/pdf' },
            });

            if (!response.ok) {
                throw new Error('Dokumen tidak dapat dimuat untuk pratinjau.');
            }

            const pdfBytes = new Uint8Array(await response.arrayBuffer());
            const pdfjs = await import('pdfjs-dist');
            const worker = await import('pdfjs-dist/build/pdf.worker.min.mjs?url');
            pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
            const pdf = await pdfjs.getDocument({ data: pdfBytes }).promise;

            if (pageCount) pageCount.textContent = String(pdf.numPages);

            const renderPage = async (pageNumber) => {
                const page = await pdf.getPage(pageNumber);
                const baseViewport = page.getViewport({ scale: 1 });
                const scale = Math.min(2, (stage.clientWidth - 32) / baseViewport.width);
                const viewport = page.getViewport({ scale });
                const pixelRatio = Math.min(
                    window.devicePixelRatio || 1,
                    4096 / Math.max(viewport.width, viewport.height),
                );
                const canvas = document.createElement('canvas');
                canvas.className = 'pdf-preview-canvas';
                canvas.setAttribute('aria-label', `Halaman ${pageNumber} dari ${pdf.numPages}`);
                canvas.width = Math.floor(viewport.width * pixelRatio);
                canvas.height = Math.floor(viewport.height * pixelRatio);
                canvas.style.width = `${viewport.width}px`;
                canvas.style.height = `${viewport.height}px`;
                await page.render({
                    canvasContext: canvas.getContext('2d'),
                    viewport: page.getViewport({ scale: scale * pixelRatio }),
                }).promise;
                stage.replaceChildren(canvas);
            };

            setupDocumentNavigation({
                count: pdf.numPages,
                label: 'Halaman',
                position,
                previous,
                next,
                render: renderPage,
            })();
        } catch (error) {
            console.error('Gagal memuat pratinjau PDF:', error);
            stage.replaceChildren(Object.assign(document.createElement('p'), {
                className: 'ppt-preview-error',
                textContent: error instanceof Error ? error.message : 'Pratinjau PDF gagal dimuat.',
            }));
            position.textContent = 'Pratinjau tidak tersedia';
            if (pageCount) pageCount.textContent = 'Tidak tersedia';
        }
    })();
}

const pptPreview = document.querySelector('#ppt-preview');

if (pptPreview) {
    const stage = pptPreview.querySelector('[data-slide-stage]');
    const position = pptPreview.querySelector('[data-slide-position]');
    const previous = pptPreview.querySelector('[data-slide-previous]');
    const next = pptPreview.querySelector('[data-slide-next]');
    const slideCount = document.querySelector('[data-slide-count]');

    const showError = (message) => {
        stage.replaceChildren(Object.assign(document.createElement('p'), {
            className: 'ppt-preview-error',
            textContent: message,
        }));
        position.textContent = 'Pratinjau tidak tersedia';
    };

    (async () => {
        try {
            const response = await fetch(pptPreview.dataset.fileUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/octet-stream' },
            });

            if (!response.ok) {
                throw new Error('Dokumen tidak dapat dimuat. Silakan unduh berkas untuk membukanya.');
            }

            const file = await response.blob();
            const { parse, renderSlideToSvg } = await import('@web-ppt/core');
            const presentation = await parse(file);
            const slides = presentation.slides ?? [];

            if (!slides.length) {
                throw new Error('Tidak ada salindia yang dapat ditampilkan dari dokumen ini.');
            }

            if (slideCount) slideCount.textContent = String(slides.length);
            const renderSlide = (slideNumber) => {
                stage.innerHTML = renderSlideToSvg(presentation, slides[slideNumber - 1]);
            };

            const update = setupDocumentNavigation({
                count: slides.length,
                label: 'Salindia',
                position,
                previous,
                next,
                render: renderSlide,
            });
            await update();
        } catch (error) {
            console.error('Gagal memuat pratinjau presentasi:', error);
            showError(error instanceof Error ? error.message : 'Pratinjau gagal dimuat. Silakan unduh dokumen.');
            if (slideCount) slideCount.textContent = 'Tidak tersedia';
        }
    })();
}

const uploadForm = document.querySelector('#form-unggah');

if (uploadForm) {
    const fileInput = uploadForm.querySelector('#input-berkas');
    const dropZone = uploadForm.querySelector('#drop-zone');
    const chooseButton = uploadForm.querySelector('#pilih-berkas');
    const uploadHint = uploadForm.querySelector('#petunjuk-unggah');
    const allowedExtensions = new Set(['pdf', 'ppt', 'pptx']);
    const maximumSize = 20 * 1024 * 1024;
    let isSubmitting = false;

    const showMessage = (message, isError = false) => {
        uploadHint.textContent = message;
        uploadHint.classList.toggle('upload-error', isError);
        uploadHint.setAttribute('role', isError ? 'alert' : 'status');
    };

    const submitFile = (file) => {
        if (!file || isSubmitting) return;

        const extension = file.name.split('.').pop()?.toLowerCase();

        if (!allowedExtensions.has(extension)) {
            showMessage('Format tidak didukung. Pilih file PDF, PPT, atau PPTX.', true);
            return;
        }

        if (file.size > maximumSize) {
            showMessage('Ukuran file melebihi batas 20 MB.', true);
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
        isSubmitting = true;
        chooseButton.disabled = true;
        showMessage(`Mengunggah ${file.name}…`);
        uploadForm.requestSubmit();
    };

    chooseButton.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => submitFile(fileInput.files[0]));

    dropZone.addEventListener('click', (event) => {
        if (event.target === dropZone || event.target.closest('.icon, .unggah-hint')) {
            fileInput.click();
        }
    });

    dropZone.addEventListener('keydown', (event) => {
        if (event.target === dropZone && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            fileInput.click();
        }
    });

    dropZone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropZone.classList.add('is-dragging');
    });

    dropZone.addEventListener('dragleave', (event) => {
        if (!dropZone.contains(event.relatedTarget)) {
            dropZone.classList.remove('is-dragging');
        }
    });

    dropZone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropZone.classList.remove('is-dragging');

        if (event.dataTransfer.files.length > 1) {
            showMessage('Unggah satu dokumen dalam satu waktu.', true);
            return;
        }

        submitFile(event.dataTransfer.files[0]);
    });

    uploadForm.addEventListener('submit', (event) => {
        if (!fileInput.files.length) {
            event.preventDefault();
            showMessage('Pilih atau seret satu dokumen untuk diunggah.', true);
        }
    });
}
