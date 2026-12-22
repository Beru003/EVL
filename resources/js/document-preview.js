import { addPdfHighlights, addSvgHighlights } from './document-highlights';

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
                if (pdfPreview.hasAttribute('data-highlight-preview')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'preview-highlight-frame';
                    wrapper.style.width = `${viewport.width}px`;
                    wrapper.append(canvas);
                    const overlay = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    overlay.classList.add('pdf-highlight-overlay');
                    overlay.setAttribute('aria-hidden', 'true');
                    const content = await page.getTextContent();
                    addPdfHighlights(wrapper, overlay, content.items, viewport, scale, pageNumber, pdfjs.Util.transform);
                    stage.replaceChildren(wrapper);
                } else {
                    stage.replaceChildren(canvas);
                }
            };

            await setupDocumentNavigation({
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
                throw new Error('Tidak ada slide yang dapat ditampilkan dari dokumen ini.');
            }

            if (slideCount) slideCount.textContent = String(slides.length);
            const renderSlide = async (slideNumber) => {
                if (pptPreview.hasAttribute('data-highlight-preview')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'preview-highlight-frame';
                    wrapper.innerHTML = renderSlideToSvg(presentation, slides[slideNumber - 1], { textMode: 'svg' });
                    stage.replaceChildren(wrapper);
                    await new Promise((resolve) => requestAnimationFrame(resolve));
                    if (wrapper.isConnected) addSvgHighlights(wrapper, slideNumber);
                } else {
                    stage.innerHTML = renderSlideToSvg(presentation, slides[slideNumber - 1]);
                }
            };

            const update = setupDocumentNavigation({
                count: slides.length,
                label: 'Slide',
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
