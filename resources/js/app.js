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

import './document-preview';
import './evaluation-processing';
import './navigation-progress';

document.querySelectorAll('.navbar').forEach((navbar) => {
    const toggle = navbar.querySelector('.navbar-menu-toggle');
    const menu = navbar.querySelector('.navbar-links');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
        navbar.classList.toggle('menu-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    };
    navbar.classList.add('menu-ready');
    toggle.hidden = false;
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    navbar.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!navbar.contains(event.target) || event.target.closest('.navbar-links a')) setOpen(false);
    });
    window.matchMedia('(max-width: 1024px), (hover: none) and (pointer: coarse) and (max-width: 1366px)')
        .addEventListener('change', () => setOpen(false));
});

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
