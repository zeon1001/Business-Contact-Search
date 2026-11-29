(function () {
    const $ = id => document.getElementById(id), dialog = $('mb-note-dialog');
    if (!dialog) return;
    const endpoint = dialog.dataset.endpoint, fileEndpoint = dialog.dataset.fileEndpoint;
    let uploadLimits=null;
    try { uploadLimits=JSON.parse($('mb-note-dropzone').dataset.uploadLimits); } catch (error) {}
    const uploadsEnabled=Boolean(uploadLimits?.enabled && uploadLimits.max_files>0);
    const formats = ['bold', 'italic', 'underline', 'strike', 'list'];
    const node = (tag, text, className) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; if (className) n.className = className; return n; };
    const button = (text, fn, className = 'btn btn-secondary') => { const n = node('button', text, className); n.type = 'button'; n.addEventListener('click', fn); return n; };
    let editor, current, businessId, refreshList, pending = [], busy = false, sequence = 0;

    function date(value) {
        if (!value) return '';
        const parsed = new Date(value.replace(' ', 'T').replace(/(\.\d{3})\d+$/, '$1') + 'Z');
        return Number.isNaN(parsed.getTime()) ? value + ' UTC' : parsed.toLocaleString();
    }
    function size(bytes) {
        bytes = Number(bytes);
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }
    function dates(note) { return 'Added ' + date(note.created_at) + ' · Edited ' + date(note.updated_at); }
    const limitText=$('mb-note-upload-limits');
    if(limitText)limitText.textContent=!uploadLimits?'Upload limits could not load. Refresh the page before attaching files.':!uploadsEnabled?'File uploads are disabled in PHP configuration.':
        (uploadLimits.file_bytes>0?'Up to '+size(uploadLimits.file_bytes)+' per file. ':'No PHP per-file size limit. ')+uploadLimits.max_files+' files per save. '+
        (uploadLimits.request_bytes>0?size(uploadLimits.request_bytes)+' total request limit, including all files, note content, and upload overhead. ':'No PHP total request size limit. ')+
        'Files upload when you save the note.';
    function uploadError(files,document='') {
        if(files.length&&!uploadsEnabled)return 'File uploads are unavailable. Check the PHP configuration or refresh the page.';
        if(files.length>uploadLimits?.max_files)return 'Choose up to '+uploadLimits.max_files+' files per save, as configured in PHP.';
        const tooLarge=files.find(file=>uploadLimits.file_bytes>0&&file.size>uploadLimits.file_bytes);
        if(tooLarge)return tooLarge.name+' exceeds the '+size(uploadLimits.file_bytes)+' PHP file limit.';
        // Reserve space for multipart fields, filenames, and note content without
        // reading large attachment bodies into browser memory.
        const requestBytes=files.reduce((total,file)=>total+file.size+1024+file.name.length*4,2048+document.length*4);
        if(files.length&&uploadLimits.request_bytes>0&&requestBytes>uploadLimits.request_bytes)return 'These files and the note exceed the '+size(uploadLimits.request_bytes)+' total request limit, including upload overhead. Choose fewer or smaller files.';
        return '';
    }
    async function request(query = '', data) {
        const response = await fetch(endpoint + query, data ? {method: 'POST', headers: {'X-Requested-With': 'XMLHttpRequest'}, body: data} : {});
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || 'The note request failed.');
        return result;
    }
    function fields(action) {
        const data = new FormData(); data.append('action', action); data.append('business_id', businessId);
        if (current) { data.append('note_id', current.id); data.append('revision', current.revision); }
        return data;
    }
    function setBusy(value) {
        busy = value;
        dialog.querySelectorAll('button,input').forEach(n => n.disabled = value);
        $('mb-note-files').disabled=value||!uploadsEnabled;
        $('mb-note-dropzone').setAttribute('aria-disabled', String(value||!uploadsEnabled));
        if (editor) editor.enable(!value);
        if (!editor) $('mb-note-save').disabled = true;
    }
    function ensureEditor() {
        if (editor) return true;
        if (!window.Quill) {
            $('mb-note-status').textContent = 'The text editor could not load. Refresh the page and try again.';
            return false;
        }
        editor = new Quill($('mb-note-editor'), {
            theme: 'snow', formats, placeholder: 'Write a note about this business…',
            modules: {toolbar: [['bold', 'italic', 'underline', 'strike'], [{list: 'bullet'}, {list: 'ordered'}], ['clean']]}
        });
        editor.root.setAttribute('aria-label', 'Note content');
        editor.root.setAttribute('role', 'textbox'); editor.root.setAttribute('aria-multiline', 'true');
        return true;
    }
    function renderAttachments() {
        const list = $('mb-note-attachments'); list.replaceChildren();
        const files = (current?.attachments || []).map(file => ({...file, saved: true}));
        pending.forEach((file, index) => files.push({original_name: file.name, extension: file.name.includes('.') ? file.name.split('.').pop() : '', size_bytes: file.size, index, saved: false}));
        if (!files.length) list.append(node('p', 'No attachments yet.', 'mb-muted'));
        for (const file of files) {
            const row = node('div', undefined, 'mb-file');
            row.append(node('span', (file.extension || 'FILE').toUpperCase(), 'mb-file-icon'));
            const info = node('div', undefined, 'mb-file-info');
            if (file.saved) {
                const download = node('a', file.original_name); download.href = fileEndpoint + '?attachment_id=' + encodeURIComponent(file.id); info.append(download);
            } else info.append(node('strong', file.original_name));
            info.append(node('span', size(file.size_bytes) + (file.saved ? ' · Added ' + date(file.created_at) : ' · Ready to upload'), 'mb-muted'));
            const remove = button(file.saved ? 'Delete file' : 'Remove', () => {
                if (busy) return;
                if (file.saved) return removeAttachment(file.id);
                else { pending.splice(file.index, 1); renderAttachments(); }
            });
            remove.setAttribute('aria-label', (file.saved ? 'Delete ' : 'Remove ') + file.original_name);
            remove.disabled = busy; row.append(info, remove); list.append(row);
        }
    }
    function addFiles(files) {
        if (busy) return;
        const incoming = Array.from(files);
        const error=uploadError([...pending,...incoming],editor?JSON.stringify(editor.getContents()):'');
        if(error){$('mb-note-status').textContent=error;return;}
        pending.push(...incoming); $('mb-note-status').textContent = 'Files are ready. Save the note to upload them.'; renderAttachments();
    }
    async function openNote(id, noteId, refresh) {
        const seq = ++sequence; businessId = id; refreshList = refresh; current = null; pending = [];
        $('mb-note-title').textContent = noteId ? 'Edit note' : 'New note'; $('mb-note-dates').textContent = '';
        $('mb-note-status').textContent = noteId ? 'Loading note…' : '';
        $('mb-note-files').value = ''; $('mb-note-attachments').replaceChildren();
        if (!dialog.open) dialog.showModal();
        const available = ensureEditor(); if (editor) editor.setContents([{insert: '\n'}]); setBusy(true);
        try {
            if (noteId) {
                const result = await request('?business_id=' + encodeURIComponent(id) + '&note_id=' + encodeURIComponent(noteId));
                if (seq !== sequence || !dialog.open) return;
                current = result.note; $('mb-note-dates').textContent = dates(current);
                if (editor) editor.setContents(current.content_delta);
                else $('mb-note-editor').textContent = current.plain_text;
            }
            if (available) $('mb-note-status').textContent = '';
            renderAttachments();
        } catch (error) {
            if (seq === sequence) { $('mb-note-status').textContent = error.message; $('mb-note-save').disabled = true; }
            // A failed load must never turn an existing note into a new note.
            if (seq === sequence) current = {loadFailed: true};
        } finally {
            if (seq === sequence) {
                setBusy(false);
                if (current?.loadFailed) $('mb-note-save').disabled = true;
                else if (editor) editor.focus();
            }
        }
    }
    async function saveNote() {
        if (busy || !editor || current?.loadFailed) return;
        const content=JSON.stringify(editor.getContents()),error=uploadError(pending,content);
        if(error){$('mb-note-status').textContent=error;return;}
        setBusy(true); $('mb-note-status').textContent = pending.length ? 'Saving note and uploading files…' : 'Saving note…';
        try {
            const data = fields('save'); data.append('content_delta', content);
            pending.forEach(file => data.append('attachments[]', file, file.name));
            const result = await request('', data); current = result.note; pending = [];
            dialog.close(); await refreshList();
        } catch (error) { $('mb-note-status').textContent = error.message; }
        finally { setBusy(false); }
    }
    async function removeAttachment(attachmentId) {
        if (busy || !current || current.loadFailed) return;
        setBusy(true); $('mb-note-status').textContent = 'Deleting attachment…';
        try {
            const data = fields('remove_attachment'); data.append('attachment_id', attachmentId);
            const result = await request('', data);
            // Keep unsaved editor text and pending files while refreshing attachment metadata.
            current = {...result.note, revision: current.revision, content_delta: current.content_delta, plain_text: current.plain_text}; $('mb-note-dates').textContent = dates(current);
            $('mb-note-status').textContent = 'Attachment deleted.'; await refreshList();
        } catch (error) { $('mb-note-status').textContent = error.message; }
        finally { setBusy(false); renderAttachments(); }
    }
    async function mount(container, id) {
        const heading = node('div', undefined, 'mb-notes-heading'), count = node('h3', 'Notes');
        const status = node('p', 'Loading notes…', 'mb-muted'), list = node('div', undefined, 'mb-notes-list');
        status.setAttribute('role', 'status');
        const refresh = async () => {
            try {
                const result = await request('?business_id=' + encodeURIComponent(id));
                if (!container.isConnected) return;
                list.replaceChildren(); count.textContent = 'Notes (' + result.notes.length + ')';
                status.textContent = result.notes.length ? 'Select a note to expand and edit it.' : 'No notes yet. Add the first note for this business.';
                for (const note of result.notes) {
                    const row = button('', () => openNote(id, note.id, refresh), 'mb-note-preview');
                    row.setAttribute('aria-haspopup', 'dialog');
                    row.append(node('span', note.preview.trim().replace(/\s+/g, ' ') || (Number(note.attachment_count) ? 'Attachments' : 'Empty note'), 'mb-note-excerpt'));
                    row.append(node('span', dates(note), 'mb-muted'));
                    if (Number(note.attachment_count)) row.append(node('span', note.attachment_count + ' attachment' + (Number(note.attachment_count) === 1 ? '' : 's'), 'mb-note-file-count'));
                    list.append(row);
                }
            } catch (error) {
                status.textContent = error.message;
                const retry = button('Retry loading notes', refresh); list.replaceChildren(retry);
            }
        };
        heading.append(count, button('New note', () => openNote(id, '', refresh), 'btn btn-primary'));
        container.replaceChildren(heading, status, list); await refresh();
    }
    const dropzone = $('mb-note-dropzone');
    dropzone.addEventListener('click', () => { if (!busy&&uploadsEnabled) $('mb-note-files').click(); });
    dropzone.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); if (!busy&&uploadsEnabled) $('mb-note-files').click(); } });
    ['dragenter','dragover'].forEach(type => dropzone.addEventListener(type, event => { event.preventDefault(); if (!busy) dropzone.classList.add('mb-dragging'); }));
    ['dragleave','drop'].forEach(type => dropzone.addEventListener(type, event => { event.preventDefault(); dropzone.classList.remove('mb-dragging'); }));
    dropzone.addEventListener('drop', event => addFiles(event.dataTransfer.files));
    $('mb-note-files').addEventListener('change', event => { addFiles(event.target.files); event.target.value = ''; });
    $('mb-note-save').addEventListener('click', saveNote);
    ['mb-note-close','mb-note-cancel'].forEach(id => $(id).addEventListener('click', () => { if (!busy) dialog.close(); }));
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    dialog.addEventListener('close', () => { sequence++; pending = []; });
    window.ManagedBusinessNotesUI = {mount};
})();
