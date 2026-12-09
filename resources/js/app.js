import './bootstrap';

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

            let currentSlide = 0;
            const render = () => {
                stage.innerHTML = renderSlideToSvg(presentation, slides[currentSlide]);
                position.textContent = `Salindia ${currentSlide + 1} dari ${slides.length}`;
                if (slideCount) slideCount.textContent = String(slides.length);
                previous.disabled = currentSlide === 0;
                next.disabled = currentSlide === slides.length - 1;
            };

            previous.addEventListener('click', () => {
                if (currentSlide > 0) {
                    currentSlide -= 1;
                    render();
                }
            });
            next.addEventListener('click', () => {
                if (currentSlide < slides.length - 1) {
                    currentSlide += 1;
                    render();
                }
            });

            render();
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
