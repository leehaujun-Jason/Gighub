document.querySelectorAll('[data-attachment-picker]').forEach(panel => {
    const input = panel.querySelector('input[type=file]');
    const form = input.form;
    let submitting = false;
    let activeSubmitter;
    let submitLabel;
    let loadingTimer;
    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        // Leave the activated button successful during form serialization (e.g. intent=publish).
        loadingTimer = setTimeout(() => {
            if (event.defaultPrevented) { submitting = false; return; }
            activeSubmitter = event.submitter;
            if (activeSubmitter?.tagName === 'BUTTON') {
                submitLabel = activeSubmitter.textContent;
                activeSubmitter.textContent = input.files.length ? 'Uploading and submitting…' : 'Submitting…';
            }
            form.setAttribute('aria-busy', 'true');
        }, 0);
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        clearTimeout(loadingTimer);
        if (activeSubmitter?.tagName === 'BUTTON') activeSubmitter.textContent = submitLabel;
        form.removeAttribute('aria-busy');
    });
    try {
        input.files = new DataTransfer().files;
    } catch {
        return; // Keep the native multiple-file picker.
    }
    const browse = panel.querySelector('[data-attachment-browse]');
    const list = panel.querySelector('[data-attachment-list]');
    const error = panel.querySelector('[data-attachment-error]');
    const meter = panel.querySelector('[data-attachment-meter]');
    const maxFiles = Number(panel.dataset.maxFiles);
    const maxFileBytes = Number(panel.dataset.maxFileBytes);
    const maxTotalBytes = Number(panel.dataset.maxTotalBytes);
    const allowed = new Set(input.accept.toLowerCase().split(',').map(value => value.trim()));
    const files = [];
    const saved = [...panel.querySelectorAll('[data-attachment-remove-saved]')];
    const retained = () => saved.filter(box => !box.checked);
    const retainedBytes = () => retained().reduce((sum, box) => sum + Number(box.dataset.sizeBytes), 0);
    const previewImages = panel.hasAttribute('data-preview-images');
    const submissionUnits = panel.hasAttribute('data-submission-units');
    let urls = [];
    input.hidden = true;
    browse.hidden = false;
    panel.dataset.enhanced = '';
    panel.querySelector('[data-attachment-usage]').hidden = false;

    const size = bytes => {
        if (bytes === 0) return submissionUnits ? '0 MB' : '0 MiB';
        if (bytes < 1024) return bytes + ' B';
        const mb = bytes >= 1048576;
        const unit = mb ? (submissionUnits ? ' MB' : ' MiB') : (submissionUnits ? ' KB' : ' KiB');
        return (bytes / (mb ? 1048576 : 1024)).toLocaleString(undefined, {maximumFractionDigits: 2}) + unit;
    };
    const extension = name => name.includes('.') ? name.split('.').pop().toLowerCase() : '';
    const icons = {zip:'ZIP', xls:'XLS', xlsx:'XLS', csv:'CSV', ppt:'PPT', pptx:'PPT', jpg:'IMG', jpeg:'IMG', png:'IMG', webp:'IMG', pdf:'PDF'};
    const showErrors = messages => {
        error.textContent = messages.join(' ');
        error.hidden = messages.length === 0;
    };
    const total = () => files.reduce((sum, file) => sum + file.size, retainedBytes());
    const count = () => retained().length + files.length;
    const releasePreviews = () => { urls.forEach(URL.revokeObjectURL); urls = []; };
    function updateMeter() {
        const bytes = total();
        const noun = maxFiles === 1 ? 'file' : 'files';
        panel.querySelector('[data-attachment-count]').textContent = count() + ' of ' + maxFiles + ' ' + noun + ' attached';
        panel.querySelector('[data-attachment-size]').textContent = size(bytes) + ' / ' + size(maxTotalBytes);
        meter.value = bytes;
    }
    function render() {
        releasePreviews();
        const transfer = new DataTransfer();
        list.replaceChildren();
        files.forEach((file, index) => {
            transfer.items.add(file);
            const row = document.createElement('li');
            const icon = document.createElement('span');
            icon.className = 'gh-attachment-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = icons[extension(file.name)] || 'DOC';
            const text = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = file.name;
            const bytes = document.createElement('small');
            bytes.textContent = size(file.size);
            if (previewImages) {
                const thumbnail = document.createElement('img');
                thumbnail.className = 'gh-attachment-thumbnail';
                thumbnail.alt = '';
                thumbnail.src = URL.createObjectURL(file);
                urls.push(thumbnail.src);
                text.append(thumbnail);
            }
            text.append(name, bytes);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'gh-attachment-remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', () => {
                if (submitting) return;
                files.splice(index, 1);
                showErrors([]);
                render();
                (list.querySelectorAll('button')[Math.min(index, files.length - 1)] || browse).focus();
            });
            row.append(icon, text, remove);
            list.append(row);
        });
        list.hidden = files.length === 0;
        input.files = transfer.files;
        updateMeter();
    }
    function add(selected) {
        if (submitting) return;
        const messages = new Set();
        if (!input.multiple && selected.length > 1) {
            render();
            showErrors(['Choose one file for this upload.']);
            return;
        }
        for (const file of selected) {
            const typeAllowed = allowed.has('.' + extension(file.name))
                && (!previewImages || !file.type || allowed.has(file.type.toLowerCase()));
            if (!typeAllowed) messages.add(file.name + ': This file type is not supported.');
            else if (!file.size) messages.add(file.name + ' is empty.');
            else if (file.size > maxFileBytes) messages.add(file.name + ' exceeds the ' + size(maxFileBytes) + ' individual file limit.');
            else if (panel.hasAttribute('data-deduplicate') && files.some(item =>
                item.name === file.name && item.size === file.size && item.lastModified === file.lastModified)) continue;
            else if (!input.multiple) files.splice(0, files.length, file);
            else if (count() >= maxFiles) messages.add('You can attach a maximum of ' + maxFiles + ' files, including saved files.');
            else if (total() + file.size > maxTotalBytes) messages.add('The combined attachment size cannot exceed ' + size(maxTotalBytes) + '.');
            else files.push(file);
        }
        render();
        showErrors([...messages]);
    }
    browse.addEventListener('click', () => { if (!submitting) input.click(); });
    input.addEventListener('change', () => add([...input.files]));
    browse.addEventListener('dragover', event => {
        event.preventDefault();
        if (!submitting) browse.classList.add('is-dragging');
    });
    browse.addEventListener('dragleave', () => browse.classList.remove('is-dragging'));
    browse.addEventListener('drop', event => {
        event.preventDefault();
        browse.classList.remove('is-dragging');
        add([...event.dataTransfer.files]);
    });
    saved.forEach(box => box.addEventListener('change', () => {
        if (!box.checked && (count() > maxFiles || total() > maxTotalBytes)) {
            box.checked = true;
            showErrors(['Remove a newly selected file before keeping this saved document.']);
        } else {
            showErrors([]);
        }
        updateMeter();
    }));
    window.addEventListener('pagehide', releasePreviews);
    window.addEventListener('pageshow', event => { if (event.persisted) render(); });
    render();
});
