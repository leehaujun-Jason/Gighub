// Runs only in the isolated view fixture. Drag events use synthetic File objects.
(() => {
    const report = document.createElement('output');
    report.id = 'picker-check-result';
    document.body.append(report);
    const panels = [...document.querySelectorAll('[data-attachment-picker]')];
    let passed = 0;
    const expect = (condition, name) => {
        if (!condition) throw Error(name);
        passed++;
    };
    const drop = (panel, files) => {
        const transfer = new DataTransfer();
        for (const file of files) transfer.items.add(file);
        panel.querySelector('[data-attachment-browse]').dispatchEvent(
            new DragEvent('drop', {bubbles: true, cancelable: true, dataTransfer: transfer})
        );
    };
    const txt = name => new File(['Synthetic file for attachment checks'], name);
    const pick = panel => panel.querySelector('input[type=file]');
    const countLabel = panel => panel.querySelector('[data-attachment-count]').textContent;
    try {
        for (const panel of panels) {
            const input = pick(panel);
            const saved = [...panel.querySelectorAll('[data-attachment-remove-saved]')];
            const image = panel.hasAttribute('data-preview-images');
            const first = image
                ? new File([Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/bWQAAAAASUVORK5CYII='), c=>c.charCodeAt(0))], 'Evidence.png', {type:'image/png'})
                : txt('New documentation.txt');
            expect(panel.hasAttribute('data-enhanced'), 'shared picker setup');
            if (saved.length) {
                expect(countLabel(panel).startsWith('5 of 5'), 'saved files count');
                drop(panel,[first]);
                expect(!input.files.length && !panel.querySelector('[data-attachment-error]').hidden, 'full job rejects extra file');
                saved[0].click();
                expect(countLabel(panel).startsWith('4 of 5'), 'pending deletion releases slot');
            }
            drop(panel,[first, ...(!input.multiple ? [] : [txt('Invalid.exe')])]);
            expect(input.files.length===1 && input.files[0].name===first.name,'drop selects expected file');
            expect(panel.querySelector('[data-attachment-meter]').value===first.size+saved.filter(box=>!box.checked)
                .reduce((sum,box)=>sum+Number(box.dataset.sizeBytes),0),'meter uses exact retained and selected bytes');
            if (input.multiple) expect(!panel.querySelector('[data-attachment-error]').hidden,'unsupported file reported without clearing valid file');
            if (image) expect(panel.querySelector('img.gh-attachment-thumbnail')?.src.startsWith('blob:'),'evidence thumbnail retained');
            if (!input.multiple) {
                drop(panel,[txt('First candidate.txt'),txt('Second candidate.txt')]);
                expect(input.files[0].name===first.name,'single input rejects multi-file drop without clearing selection');
                drop(panel,[txt('Replacement.txt')]);
                expect(input.files.length===1 && input.files[0].name==='Replacement.txt','single input replaces pending selection');
            }
            if(saved.length) {
                saved[0].click();
                expect(saved[0].checked,'cannot restore a saved row over the count limit');
                const form = input.form;
                const publish = form.querySelector('[name=intent][value=publish]');
                const fields = new FormData(form,publish);
                expect(fields.get('intent')==='publish' && fields.get('remove_documents[]')==='1','form retains publish and removal controls');
            }
            panel.querySelector('.gh-attachment-remove').click();
            expect(input.files.length===0,'selected file is removable');
            drop(panel,[first]);
        }
        if (panels.length>1) {
            const firstImage = pick(panels[0]).files[0];
            panels[0].querySelector('.gh-attachment-remove').click();
            expect(!pick(panels[0]).files.length && pick(panels[1]).files.length===1,'separate evidence forms keep independent files');
            drop(panels[0],[firstImage]);
        }
        report.textContent='PASS '+passed+' browser attachment checks';
    } catch(error) {
        report.textContent='FAIL '+error.message;
    }
})();
