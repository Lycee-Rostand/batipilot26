document.querySelectorAll('[data-dropzone]').forEach(dropZone => {
    // Évite de brancher deux fois les écouteurs si le script est chargé en double
    if (dropZone.dataset.dropzoneReady) return;
    dropZone.dataset.dropzoneReady = '1';

    const input = dropZone.querySelector('[data-dropzone-input]');
    const filename = dropZone.querySelector('[data-dropzone-filename]');
    const preview = dropZone.querySelector('[data-dropzone-preview]');

    if (!input || !filename || !preview) {
        console.error('Dropzone: missing required element', dropZone);
        return;
    }

    // État initial (photo actuelle en édition), restauré si la sélection est vidée
    const initialPreview = Array.from(preview.children);
    const initialLabel = filename.textContent.trim();
    let objectUrl = null;

    // Uniquement les fichiers .jpg (ni .jpeg, ni .jfif, ni les autres variantes)
    function isJpg(file) {
        return /\.jpg$/i.test(file.name) && file.type === 'image/jpeg';
    }

    function updatePreview() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        const file = input.files[0];

        if (!file) {
            preview.replaceChildren(...initialPreview);
            filename.textContent = initialLabel;
            return;
        }

        objectUrl = URL.createObjectURL(file);

        const img = document.createElement('img');
        img.src = objectUrl;
        img.alt = file.name;
        img.className = 'dropzone__thumbnail';

        preview.replaceChildren(img);
        filename.textContent = file.name;
    }

    function reject() {
        input.value = '';
        updatePreview();
        filename.textContent = 'Format refusé : seules les images .jpg sont acceptées.';
    }

    // Ouverture du sélecteur de fichier
    dropZone.addEventListener('click', () => input.click());
    input.addEventListener('click', e => e.stopPropagation());

    dropZone.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            input.click();
        }
    });

    // Sélection via la fenêtre de dialogue
    input.addEventListener('change', () => {
        const file = input.files[0];
        if (file && !isJpg(file)) {
            reject();
            return;
        }
        updatePreview();
    });

    // Glisser-déposer
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(type => {
        dropZone.addEventListener(type, e => {
            e.preventDefault();
            e.stopPropagation();
        });
    });

    ['dragenter', 'dragover'].forEach(type => {
        dropZone.addEventListener(type, () => dropZone.classList.add('drag-over'));
    });

    dropZone.addEventListener('dragleave', e => {
        if (!(e.relatedTarget instanceof Node) || !dropZone.contains(e.relatedTarget)) {
            dropZone.classList.remove('drag-over');
        }
    });

    dropZone.addEventListener('drop', e => {
        dropZone.classList.remove('drag-over');

        const file = e.dataTransfer.files[0];
        if (!file) return;

        if (!isJpg(file)) {
            reject();
            return;
        }

        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        input.files = dataTransfer.files;

        updatePreview();
    });
});