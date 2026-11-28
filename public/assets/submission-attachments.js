(() => {
    const panel = document.querySelector('[data-submission-attachments]');
    if (!panel) return;
    const input = panel.querySelector('input[type=file]');
    const form = input.form;
    const submit = form.querySelector('button[type=submit]');
    let submitting = false;
    const submitLabel = submit.textContent;
    form.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submit.disabled = true;
        submit.textContent = input.files.length ? 'Uploading and submitting…' : 'Submitting…';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.textContent = submitLabel;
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
    const allowed = new Set(input.accept.split(',').map(ext => ext.slice(1)));
    const files = [];
    input.hidden = true;
    browse.hidden = false;
    panel.dataset.enhanced = '';
    panel.querySelector('[data-attachment-usage]').hidden = false;

    const size = bytes => {
        if (bytes === 0) return '0 MB';
        if (bytes < 1024) return bytes + ' B';
        const mb = bytes >= 1048576;
        return (bytes / (mb ? 1048576 : 1024)).toLocaleString(undefined, {maximumFractionDigits: 2}) + (mb ? ' MB' : ' KB');
    };
    const extension = name => name.includes('.') ? name.split('.').pop().toLowerCase() : '';
    const icons = {zip:'ZIP', xls:'XLS', xlsx:'XLS', csv:'CSV', ppt:'PPT', pptx:'PPT', jpg:'IMG', jpeg:'IMG', png:'IMG', webp:'IMG', pdf:'PDF'};
    const showErrors = messages => {
        error.textContent = messages.join(' ');
        error.hidden = messages.length === 0;
    };
    const total = () => files.reduce((sum, file) => sum + file.size, 0);
    function render() {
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
        const bytes = total();
        panel.querySelector('[data-attachment-count]').textContent = files.length + ' of ' + maxFiles + ' files attached';
        panel.querySelector('[data-attachment-size]').textContent = size(bytes) + ' / ' + size(maxTotalBytes);
        meter.value = bytes;
    }
    function add(selected) {
        if (submitting) return;
        const messages = new Set();
        let bytes = total();
        for (const file of selected) {
            if (!allowed.has(extension(file.name))) messages.add(file.name + ': This file type is not supported.');
            else if (!file.size) messages.add(file.name + ' is empty.');
            else if (file.size > maxFileBytes) messages.add(file.name + ' exceeds the 50 MB individual file limit.');
            else if (files.length >= maxFiles) messages.add('You can attach a maximum of 5 files per submission.');
            else if (bytes + file.size > maxTotalBytes) messages.add('The combined attachment size cannot exceed 100 MB.');
            else {
                files.push(file);
                bytes += file.size;
            }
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
})();
