// Progressive enhancement only: every form still posts normally without JavaScript.
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Drawers (native <dialog>) with an exit transition.
document.querySelectorAll('dialog.drawer').forEach((dialog) => {
    const close = () => {
        if (!dialog.open || dialog.classList.contains('is-closing')) return;
        if (reducedMotion) return dialog.close();
        dialog.classList.add('is-closing');
        setTimeout(() => { dialog.classList.remove('is-closing'); dialog.close(); }, 170);
    };

    dialog.addEventListener('cancel', (event) => { event.preventDefault(); close(); });
    dialog.addEventListener('click', (event) => { if (event.target === dialog) close(); });
    dialog.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', close));

    if (dialog.hasAttribute('data-open-on-load')) dialog.showModal();
});

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen)?.showModal());
});

// Live protocol hint under pool URL fields (server-side validation remains authoritative).
document.querySelectorAll('[data-protocol-hint]').forEach((input) => {
    const hint = document.getElementById(input.dataset.protocolHint);
    if (!hint) return;
    const update = () => {
        const value = input.value.trim();
        hint.dataset.state = value.startsWith('stratum+ssl://') ? 'ssl' : value.startsWith('stratum+tcp://') ? 'tcp' : 'unknown';
    };
    input.addEventListener('input', update);
    update();
});

// Copy-to-clipboard buttons.
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const source = document.getElementById(button.dataset.copy);
        const label = button.querySelector('[data-label]');
        if (!source || !label) return;
        try {
            await navigator.clipboard.writeText(source.innerText.trim());
            const original = label.textContent;
            label.textContent = 'Copied';
            setTimeout(() => { label.textContent = original; }, 1600);
        } catch { /* Clipboard unavailable: the text stays selectable. */ }
    });
});

// Avatar picker: file name, local preview and drag-and-drop onto the drop zone.
document.querySelectorAll('input[type=file][data-file-name]').forEach((input) => {
    const name = document.getElementById(input.dataset.fileName);
    const preview = document.getElementById(input.dataset.imagePreview);
    const zone = input.closest('.dropzone');

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (name) name.textContent = file ? `${file.name} · ${Math.max(1, Math.round(file.size / 1024))} KB` : 'No file selected';
        if (preview && file && file.type.startsWith('image/')) {
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        }
    });

    if (!zone) return;
    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('is-dragging')));
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        if (!event.dataTransfer?.files.length) return;
        input.files = event.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
    });
});

// Dismissible notices.
document.querySelectorAll('[data-dismiss]').forEach((button) => {
    button.addEventListener('click', () => button.closest('[data-dismissible]')?.remove());
});
