<!DOCTYPE html>
<html lang="en" class="h-full bg-[#f4f6f5]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home - Ajath Workspace')</title>
    <script>
        (function () {
            try {
                var matches = document.cookie.match(/humans_21909=/g);
                if (!matches) {
                    document.cookie = 'humans_21909=1; path=/';
                } else if (matches.length > 1) {
                    window.location.replace('/clear-subpath-cookies?redirect=' + encodeURIComponent(window.location.pathname + window.location.search));
                }
            } catch (e) {}

            // Global Basecamp Theme Engine: Always light ('light'), Always dark ('dark'), or Time-bound / Same as OS ('os')
            window.getBasecampAppearance = function () {
                try {
                    return localStorage.getItem('bc_theme_pref_v2') || 'os';
                } catch (e) {
                    return 'os';
                }
            };
            window.isBasecampDarkTime = function () {
                var h = new Date().getHours();
                return (h >= 18 || h < 6);
            };
            window.applyBasecampTheme = function (mode) {
                try {
                    if (mode) {
                        localStorage.setItem('bc_theme_pref_v2', mode);
                        localStorage.setItem('bc_appearance', mode);
                    }
                    var currentMode = mode || window.getBasecampAppearance();
                    var shouldBeDark = false;
                    if (currentMode === 'dark') {
                        shouldBeDark = true;
                    } else if (currentMode === 'light') {
                        shouldBeDark = false;
                    } else {
                        // 'os' (Same as OS / Time-bound: dark from 6:00 PM to 6:00 AM or when OS prefers dark)
                        var osDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                        shouldBeDark = window.isBasecampDarkTime() || osDark;
                    }
                    document.documentElement.classList.toggle('bc-theme-dark', shouldBeDark);
                    if (document.body) {
                        document.body.classList.toggle('bc-theme-dark', shouldBeDark);
                    }
                    window.dispatchEvent(new CustomEvent('bc-theme-changed', {
                        detail: { mode: currentMode, isDark: shouldBeDark }
                    }));
                } catch (e) {}
            };
            window.toggleBasecampDarkLight = function () {
                var isCurrentlyDark = document.documentElement.classList.contains('bc-theme-dark');
                window.applyBasecampTheme(isCurrentlyDark ? 'light' : 'dark');
            };
            window.applyBasecampTheme();
            setInterval(function () {
                window.applyBasecampTheme();
            }, 60000);
            if (window.matchMedia) {
                try {
                    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                        window.applyBasecampTheme();
                    });
                } catch (e) {}
            }
            window.addEventListener('pageshow', function (e) {
                if (e.persisted) {
                    window.applyBasecampTheme();
                    window.location.reload();
                }
            });
        })();
    </script>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo.png') }}?v=20261230">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logo.png') }}?v=20261230">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=20261230">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}?v=20261230">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        basecamp: {
                            green: '#199849',
                            darkGreen: '#127337',
                            canvas: '#f4f6f5',
                            cream: '#fbfaf8',
                        }
                    },
                    fontFamily: {
                        sans: ['-apple-system', 'system-ui', 'BlinkMacSystemFont', 'Aptos', 'Roboto', '"Segoe UI"', 'Helvetica', 'Arial', 'sans-serif', '"Apple Color Emoji"', '"Segoe UI Emoji"', '"Segoe UI Symbol"'],
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@1.79.0/dist/umd/lucide.min.js"></script>
    <!-- Basecamp 5 WYSIWYG Rich Text Editor Engine (Must register before Alpine.js defers) -->
    <script>
        window.bcRichEditor = function (opts) {
            opts = opts || {};
            return {
                editableEl: null,
                hiddenEl: null,
                rootEl: null,
                required: !!opts.required,
                uploadUrl: opts.uploadUrl || '/editor/upload',
                savedRange: null,
                openMenu: null,
                linkUrl: '',
                linkLabel: '',
                statusMsg: '',
                statusError: false,
                recording: false,
                recordSec: 0,
                recordTimer: null,
                mediaRecorder: null,
                mediaStream: null,
                audioChunks: [],
                active: { bold: false, italic: false, strike: false, heading: false, quote: false, code: false, ul: false, ol: false },
                textColors: [
                    { name: 'Default', hex: '#1d2d35' },
                    { name: 'Red', hex: '#dc2626' },
                    { name: 'Orange', hex: '#ea580c' },
                    { name: 'Amber', hex: '#b45309' },
                    { name: 'Green', hex: '#15803d' },
                    { name: 'Blue', hex: '#1b6ac9' },
                    { name: 'Purple', hex: '#7c3aed' },
                    { name: 'Gray', hex: '#6d6a65' }
                ],
                highlightColors: [
                    { name: 'None', hex: 'transparent' },
                    { name: 'Yellow', hex: '#fef08a' },
                    { name: 'Green', hex: '#bbf7d0' },
                    { name: 'Blue', hex: '#bfdbfe' },
                    { name: 'Pink', hex: '#fbcfe8' },
                    { name: 'Orange', hex: '#fed7aa' }
                ],
                init(editable, hidden, root) {
                    this.editableEl = editable;
                    this.hiddenEl = hidden;
                    this.rootEl = root;
                    if (opts.initialHtml && this.editableEl) {
                        this.editableEl.innerHTML = opts.initialHtml;
                    }
                    try { document.execCommand('defaultParagraphSeparator', false, 'div'); } catch (e) {}
                    this.sync(true);
                    const form = root && root.closest('form');
                    if (form) {
                        form.__bcRichEditors = form.__bcRichEditors || [];
                        form.__bcRichEditors.push(this);
                        if (form.__bcRichEditors.length === 1) {
                            form.addEventListener('submit', (e) => {
                                let firstInvalid = null;
                                form.__bcRichEditors.forEach((ed) => {
                                    ed.sync(true);
                                    if (!firstInvalid && ed.required && ed.isEffectivelyEmpty()) {
                                        firstInvalid = ed;
                                    }
                                });
                                if (firstInvalid) {
                                    e.preventDefault();
                                    firstInvalid.setStatus('Please enter some text or attach a file before submitting.', true);
                                    if (firstInvalid.editableEl) firstInvalid.editableEl.focus();
                                }
                            });
                        }
                    }
                    document.addEventListener('selectionchange', () => {
                        if (this.editableEl && document.activeElement === this.editableEl) {
                            this.updateActiveStates();
                        }
                    });
                },
                isEffectivelyEmpty() {
                    if (!this.editableEl) return true;
                    const text = (this.editableEl.innerText || '').replace(/\u00A0/g, ' ').trim();
                    if (text.length > 0) return false;
                    return !this.editableEl.querySelector('img, table, hr, audio, a');
                },
                setStatus(msg, isErr) {
                    this.statusMsg = msg || '';
                    this.statusError = !!isErr;
                    if (msg && !isErr) {
                        setTimeout(() => { if (this.statusMsg === msg) this.statusMsg = ''; }, 3000);
                    }
                },
                saveSelection() {
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0 && this.editableEl && this.editableEl.contains(sel.anchorNode)) {
                        this.savedRange = sel.getRangeAt(0).cloneRange();
                    }
                },
                restoreSelection() {
                    if (!this.editableEl) return;
                    this.editableEl.focus();
                    if (this.savedRange) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.savedRange);
                    }
                },
                sync(silent) {
                    if (!this.editableEl || !this.hiddenEl) return;
                    const empty = this.isEffectivelyEmpty();
                    const html = empty ? '' : this.editableEl.innerHTML.trim();
                    this.hiddenEl.value = html;
                    if (empty && this.editableEl.innerHTML === '<br>') {
                        this.editableEl.innerHTML = '';
                    }
                    if (!silent) {
                        if (this.statusError && !empty) this.statusMsg = '';
                        this.$dispatch('bc-rich-change', { value: html, text: (this.editableEl.innerText || '').trim() });
                    }
                },
                updateActiveStates() {
                    try {
                        this.active.bold = document.queryCommandState('bold');
                        this.active.italic = document.queryCommandState('italic');
                        this.active.strike = document.queryCommandState('strikeThrough');
                        this.active.ul = document.queryCommandState('insertUnorderedList');
                        this.active.ol = document.queryCommandState('insertOrderedList');
                        const block = String(document.queryCommandValue('formatBlock') || '').toLowerCase();
                        this.active.heading = ['h1', 'h2', 'h3', 'h4'].includes(block);
                        this.active.quote = block === 'blockquote';
                        const sel = window.getSelection();
                        let node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                        this.active.code = !!(node && node.closest && (node.closest('code') || node.closest('pre')));
                    } catch (e) {}
                },
                exec(cmd, val) {
                    if (!this.editableEl) return;
                    this.editableEl.focus();
                    try { document.execCommand('styleWithCSS', false, true); } catch (e) {}
                    document.execCommand(cmd, false, val === undefined ? null : val);
                    this.updateActiveStates();
                    this.sync();
                },
                applyHeading(tag) {
                    this.openMenu = null;
                    this.restoreSelection();
                    document.execCommand('formatBlock', false, tag);
                    this.updateActiveStates();
                    this.sync();
                },
                applyColor(cmd, hex) {
                    this.openMenu = null;
                    this.restoreSelection();
                    try { document.execCommand('styleWithCSS', false, true); } catch (e) {}
                    if (cmd === 'hiliteColor' && hex === 'transparent') {
                        document.execCommand('hiliteColor', false, 'transparent');
                        try { document.execCommand('backColor', false, 'transparent'); } catch (e) {}
                    } else {
                        document.execCommand(cmd, false, hex);
                    }
                    this.updateActiveStates();
                    this.sync();
                },
                openLinkPopover() {
                    this.saveSelection();
                    const sel = window.getSelection();
                    let existingHref = '';
                    let selText = sel ? sel.toString() : '';
                    if (sel && sel.anchorNode) {
                        const el = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement;
                        const a = el && el.closest ? el.closest('a') : null;
                        if (a) {
                            existingHref = a.getAttribute('href') || '';
                            if (!selText) selText = a.textContent || '';
                        }
                    }
                    this.linkUrl = existingHref || 'https://';
                    this.linkLabel = selText;
                    this.openMenu = (this.openMenu === 'link' ? null : 'link');
                    if (this.openMenu === 'link') {
                        this.$nextTick(() => {
                            if (this.$refs.linkUrlInput) {
                                this.$refs.linkUrlInput.focus();
                                this.$refs.linkUrlInput.select();
                            }
                        });
                    }
                },
                applyLink() {
                    let url = (this.linkUrl || '').trim();
                    if (!url || url === 'https://') {
                        this.openMenu = null;
                        return;
                    }
                    if (!/^(https?:\/\/|mailto:|\/)/i.test(url)) {
                        url = 'https://' + url;
                    }
                    const label = (this.linkLabel || '').trim();
                    this.openMenu = null;
                    this.restoreSelection();
                    const sel = window.getSelection();
                    const hasSelection = sel && !sel.isCollapsed;
                    if (hasSelection && (!label || label === sel.toString())) {
                        document.execCommand('createLink', false, url);
                        const node = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement);
                        const a = node && node.closest ? node.closest('a') : null;
                        if (a) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener noreferrer'); }
                    } else {
                        const safeText = this.escapeHtml(label || url);
                        const safeUrl = this.escapeHtml(url);
                        document.execCommand('insertHTML', false, '<a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeText + '</a>&nbsp;');
                    }
                    this.sync();
                },
                removeLink() {
                    this.openMenu = null;
                    this.restoreSelection();
                    document.execCommand('unlink', false, null);
                    this.sync();
                },
                toggleQuote() {
                    this.editableEl.focus();
                    const block = String(document.queryCommandValue('formatBlock') || '').toLowerCase();
                    document.execCommand('formatBlock', false, block === 'blockquote' ? 'P' : 'BLOCKQUOTE');
                    this.updateActiveStates();
                    this.sync();
                },
                toggleCode() {
                    this.editableEl.focus();
                    const sel = window.getSelection();
                    const node = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement) : null;
                    const existingPre = node && node.closest ? node.closest('pre') : null;
                    if (existingPre) {
                        document.execCommand('formatBlock', false, 'P');
                    } else if (sel && !sel.isCollapsed && !sel.toString().includes('\n')) {
                        const txt = this.escapeHtml(sel.toString());
                        document.execCommand('insertHTML', false, '<code>' + txt + '</code>&nbsp;');
                    } else {
                        const txt = sel && !sel.isCollapsed ? this.escapeHtml(sel.toString()) : 'code...';
                        document.execCommand('insertHTML', false, '<pre><code>' + txt + '</code></pre><p><br></p>');
                    }
                    this.updateActiveStates();
                    this.sync();
                },
                insertTable(rows, cols) {
                    this.openMenu = null;
                    this.restoreSelection();
                    let html = '<table><thead><tr>';
                    for (let c = 0; c < cols; c++) html += '<th>Header ' + (c + 1) + '</th>';
                    html += '</tr></thead><tbody>';
                    for (let r = 0; r < rows - 1; r++) {
                        html += '<tr>';
                        for (let c = 0; c < cols; c++) html += '<td>&nbsp;</td>';
                        html += '</tr>';
                    }
                    html += '</tbody></table><p><br></p>';
                    document.execCommand('insertHTML', false, html);
                    this.sync();
                },
                insertDivider() {
                    this.editableEl.focus();
                    document.execCommand('insertHTML', false, '<hr><p><br></p>');
                    this.sync();
                },
                async handleFileSelect(ev, imageOnly) {
                    const file = ev && ev.target && ev.target.files ? ev.target.files[0] : null;
                    if (!file) return;
                    ev.target.value = '';
                    await this.uploadAndInsert(file, imageOnly);
                },
                async handleDrop(ev) {
                    const files = ev.dataTransfer && ev.dataTransfer.files ? Array.from(ev.dataTransfer.files) : [];
                    if (!files.length) return;
                    this.saveSelection();
                    for (const f of files) {
                        await this.uploadAndInsert(f, f.type && f.type.startsWith('image/'));
                    }
                },
                async handlePaste(ev) {
                    const items = ev.clipboardData && ev.clipboardData.items ? Array.from(ev.clipboardData.items) : [];
                    const imgItem = items.find((i) => i.type && i.type.startsWith('image/'));
                    if (imgItem) {
                        ev.preventDefault();
                        const f = imgItem.getAsFile();
                        if (f) {
                            this.saveSelection();
                            await this.uploadAndInsert(f, true);
                        }
                        return;
                    }
                    const htmlData = ev.clipboardData ? ev.clipboardData.getData('text/html') : '';
                    const textData = ev.clipboardData ? ev.clipboardData.getData('text/plain') : '';
                    if (!htmlData && textData && /[\r\n]/.test(textData)) {
                        ev.preventDefault();
                        const safeHtml = this.escapeHtml(textData.replace(/\r\n?/g, '\n')).replace(/\n/g, '<br>');
                        document.execCommand('insertHTML', false, safeHtml);
                        this.sync();
                    }
                },
                async uploadAndInsert(file, imageOnly) {
                    this.setStatus('Uploading ' + (file.name || 'file') + '...', false);
                    const fd = new FormData();
                    fd.append('file', file, file.name || 'upload.bin');
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    try {
                        const res = await fetch(this.uploadUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                            body: fd
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.setStatus(data.message || 'Upload failed. Please check file type/size (max 15 MB).', true);
                            return;
                        }
                        this.restoreSelection();
                        const safeUrl = this.escapeHtml(data.url);
                        const safeName = this.escapeHtml(data.name || 'Attachment');
                        const safeSize = this.escapeHtml(data.size || '');
                        if (data.is_image || imageOnly) {
                            document.execCommand('insertHTML', false, '<p><img src="' + safeUrl + '" alt="' + safeName + '"></p><p><br></p>');
                        } else if (data.is_audio) {
                            document.execCommand('insertHTML', false, '<p><audio controls src="' + safeUrl + '"></audio></p><p><br></p>');
                        } else {
                            document.execCommand('insertHTML', false, '<p><a href="' + safeUrl + '" download="' + safeName + '" target="_blank" rel="noopener noreferrer" class="bc-attachment-pill">📎 ' + safeName + (safeSize ? ' (' + safeSize + ')' : '') + '</a></p><p><br></p>');
                        }
                        this.sync();
                        this.setStatus('Uploaded ' + (data.name || 'file'), false);
                    } catch (err) {
                        this.setStatus('Could not upload file. Please try again.', true);
                    }
                },
                async startRecording() {
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                        this.setStatus('Voice recording is not supported in this browser.', true);
                        return;
                    }
                    try {
                        this.mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        this.audioChunks = [];
                        this.mediaRecorder = new MediaRecorder(this.mediaStream);
                        this.mediaRecorder.ondataavailable = (e) => {
                            if (e.data && e.data.size > 0) this.audioChunks.push(e.data);
                        };
                        this.mediaRecorder.start();
                        this.recording = true;
                        this.recordSec = 0;
                        this.recordTimer = setInterval(() => { this.recordSec++; }, 1000);
                    } catch (e) {
                        this.setStatus('Microphone access denied or unavailable.', true);
                    }
                },
                stopRecording(shouldInsert) {
                    if (!this.mediaRecorder) { this.recording = false; return; }
                    clearInterval(this.recordTimer);
                    this.recording = false;
                    const rec = this.mediaRecorder;
                    const stream = this.mediaStream;
                    this.mediaRecorder = null;
                    this.mediaStream = null;
                    rec.onstop = async () => {
                        if (stream) stream.getTracks().forEach((t) => t.stop());
                        if (!shouldInsert || !this.audioChunks.length) return;
                        const mime = rec.mimeType || 'audio/webm';
                        const ext = mime.includes('ogg') ? 'ogg' : (mime.includes('mp4') ? 'm4a' : 'webm');
                        const blob = new Blob(this.audioChunks, { type: mime });
                        const file = new File([blob], 'voice-note-' + Date.now() + '.' + ext, { type: mime });
                        await this.uploadAndInsert(file, false);
                    };
                    try { rec.stop(); } catch (e) { if (stream) stream.getTracks().forEach((t) => t.stop()); }
                },
                escapeHtml(str) {
                    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                }
            };
        };
    </script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.5/dist/cdn.min.js"></script>
    <!-- Firebase SDK (workspace-bb7f2) -->
    <script type="module" src="/js/firebase-init.js?v=20261124_1"></script>
    <style>
        [x-cloak] { display: none !important; }
        html {
            scrollbar-gutter: stable;
            overflow-x: clip;
        }
        body { 
            overflow-x: clip;
            background-color: #fbfaf8; 
            color: #1d2d35; 
            font-family: -apple-system, system-ui, BlinkMacSystemFont, Aptos, Roboto, "Segoe UI", Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
            font-size: 18px;
            letter-spacing: -0.00625em;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            margin: 0;
        }
        /* Global +2px Platform Font Size Scale */
        .text-xs { font-size: 14px !important; }
        .text-sm { font-size: 16px !important; }
        .text-base { font-size: 18px !important; }
        .text-lg { font-size: 20px !important; }
        .text-xl { font-size: 22px !important; }
        .text-2xl { font-size: 26px !important; }
        .text-3xl { font-size: 32px !important; }
        .text-4xl { font-size: 38px !important; }
        .text-\[8\.5px\] { font-size: 10.5px !important; }
        .text-\[9px\] { font-size: 11px !important; }
        .text-\[9\.5px\] { font-size: 11.5px !important; }
        .text-\[10px\] { font-size: 12px !important; }
        .text-\[10\.5px\] { font-size: 12.5px !important; }
        .text-\[11px\] { font-size: 13px !important; }
        .text-\[11\.5px\] { font-size: 13.5px !important; }
        .text-\[12px\] { font-size: 14px !important; }
        .text-\[12\.5px\] { font-size: 14.5px !important; }
        .text-\[13px\] { font-size: 15px !important; }
        .text-\[13\.5px\] { font-size: 15.5px !important; }
        .text-\[14px\] { font-size: 16px !important; }
        .text-\[14\.5px\] { font-size: 16.5px !important; }
        .text-\[15px\] { font-size: 17px !important; }
        .text-\[15\.5px\] { font-size: 17.5px !important; }
        .text-\[16px\] { font-size: 18px !important; }
        .text-\[16\.5px\] { font-size: 18.5px !important; }
        .text-\[17px\] { font-size: 19px !important; }
        .text-\[17\.5px\] { font-size: 19.5px !important; }
        .text-\[18px\] { font-size: 20px !important; }
        .text-\[18\.5px\] { font-size: 20.5px !important; }
        .text-\[19px\] { font-size: 21px !important; }
        .text-\[19\.5px\] { font-size: 21.5px !important; }
        .text-\[20px\] { font-size: 22px !important; }
        .text-\[21px\] { font-size: 23px !important; }
        .text-\[22px\] { font-size: 24px !important; }
        .text-\[24px\] { font-size: 26px !important; }
        .text-\[26px\] { font-size: 28px !important; }
        .text-\[28px\] { font-size: 30px !important; }
        .text-\[30px\] { font-size: 32px !important; }
        .text-\[31px\] { font-size: 33px !important; }
        .text-\[32px\] { font-size: 34px !important; }
        .text-\[34px\] { font-size: 36px !important; }
        .text-\[36px\] { font-size: 38px !important; }
        .text-\[40px\] { font-size: 42px !important; }
        .text-\[42px\] { font-size: 44px !important; }
        .text-\[44px\] { font-size: 46px !important; }
        @media (min-width: 640px) {
            .sm\:text-\[18px\] { font-size: 20px !important; }
            .sm\:text-\[19px\] { font-size: 21px !important; }
            .sm\:text-\[19\.5px\] { font-size: 21.5px !important; }
            .sm\:text-\[20px\] { font-size: 22px !important; }
            .sm\:text-\[27px\] { font-size: 29px !important; }
            .sm\:text-\[28px\] { font-size: 30px !important; }
            .sm\:text-\[29px\] { font-size: 31px !important; }
            .sm\:text-\[30px\] { font-size: 32px !important; }
            .sm\:text-\[31px\] { font-size: 33px !important; }
            .sm\:text-\[32px\] { font-size: 34px !important; }
            .sm\:text-\[34px\] { font-size: 36px !important; }
            .sm\:text-\[36px\] { font-size: 38px !important; }
            .sm\:text-\[46px\] { font-size: 48px !important; }
            .sm\:text-\[48px\] { font-size: 50px !important; }
        }
        h1, h2, h3, h4 {
            letter-spacing: -0.02375em;
        }
        .basecamp-card-shadow { box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04); }
        .basecamp-card-shadow:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08), 0 2px 4px rgba(0,0,0,0.04); }
        .bc-sheet {
            background-color: #ffffff;
            border: 1px solid #e5e2dc;
            border-radius: 10px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }
        /* Pre-Tailwind critical layout & icon lock to prevent left-to-right FOUC shift on load */
        svg { max-width: 100%; }
        .w-3\.5 { width: 0.875rem; } .h-3\.5 { height: 0.875rem; }
        .w-4 { width: 1rem; } .h-4 { height: 1rem; }
        .w-5 { width: 1.25rem; } .h-5 { height: 1.25rem; }
        .w-6 { width: 1.5rem; } .h-6 { height: 1.5rem; }
        .w-7 { width: 1.75rem; } .h-7 { height: 1.75rem; }
        .h-11 { height: 2.75rem; }
        header .bc-header-bar { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; height: 3.5rem; position: relative; }
        @media (min-width: 640px) {
            header .bc-header-bar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; }
        }
        footer { position: fixed; bottom: 0; left: 0; right: 0; height: 2.75rem; }
        footer > div { display: flex; align-items: center; justify-content: space-between; height: 100%; }
        .bc-no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .bc-no-scrollbar::-webkit-scrollbar { display: none; }
        .bc-home-shell { width: 100%; max-width: 1440px; margin-left: auto; margin-right: auto; padding-left: 0; padding-right: 0; padding-top: 0.25rem; }
        .bc-home-left {
            width: 100%;
            min-width: 0;
            text-align: center;
            padding-top: 0.5rem;
            padding-bottom: 0.75rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .bc-home-right {
            width: 100%;
            min-width: 0;
            margin-top: 1.5rem;
            padding-left: 0.25rem;
            padding-right: 0.25rem;
            overflow-wrap: anywhere;
        }
        .bc-home-middle {
            width: 100%;
            max-width: 500px;
            min-width: 0;
            margin-left: auto;
            margin-right: auto;
            container-type: inline-size;
            position: relative;
            transition: max-width 280ms cubic-bezier(0.25, 1.35, 0.5, 1);
        }
        .bc-home-middle.is-expanded {
            width: 100%;
            max-width: 1120px;
        }
        @media (min-width: 1024px) {
            .bc-home-row:not(.is-expanded) {
                display: grid !important;
                grid-template-columns: minmax(170px, 1fr) minmax(420px, 500px) minmax(220px, 1fr);
                align-items: start;
                column-gap: clamp(16px, 2.2vw, 30px);
            }
            .bc-home-row.is-expanded {
                display: flex !important;
                flex-direction: column;
                align-items: center;
                width: 100%;
            }
            .bc-home-left {
                width: 100%;
                max-width: 260px;
                margin: 68px 0 auto auto;
                padding: 0;
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                text-align: right;
            }
            .bc-home-right {
                width: 100%;
                max-width: 340px;
                margin: 68px auto 0 0;
                padding: 0;
                text-align: left;
            }
        }
        .bc-home-well {
            background-color: #f3f2ee;
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
            padding: 16px 16px 40px;
            position: relative;
            min-height: calc(100vh - 96px);
            transition: background-color 260ms ease, padding 260ms ease;
        }
        .bc-home-well.is-expanded {
            background-color: transparent;
            border-radius: 0;
            padding: 4px 0 56px;
            min-height: auto;
        }
        .bc-home-logo {
            height: clamp(44px, 7.2cqi, 68px);
            width: auto;
            transition: height 260ms cubic-bezier(0.25, 1.35, 0.5, 1), transform 260ms cubic-bezier(0.25, 1.35, 0.5, 1);
        }
        .bc-home-prompt {
            font-size: clamp(12.5px, 1.6cqi, 14px);
        }
        .bc-home-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding-top: 4px;
            transition: gap 260ms ease;
        }
        @media (max-width: 479px) {
            .bc-home-grid {
                grid-template-columns: 1fr;
            }
        }
        .bc-home-grid.is-expanded {
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr));
            gap: 12px;
        }
        /* =========================================================================
           Basecamp 5 WYSIWYG Rich-Text Editor & Rendered Content Styles
           ========================================================================= */
        .bc-rich-editable:empty::before {
            content: attr(data-placeholder);
            color: #8c8881;
            pointer-events: none;
            display: block;
        }
        .bc-rich-content { white-space: normal; word-break: break-word; overflow-wrap: break-word; line-height: 1.55; }
        .bc-rich-content > div, .bc-rich-content > p { display: block; }
        .bc-rich-content div:empty, .bc-rich-content p:empty { min-height: 1.4em; }
        .bc-rich-content p { margin: 0.45em 0; }
        .bc-rich-content .bc-mention-inline {
            display: inline-flex; align-items: center; gap: 4px;
            font-weight: 600; color: #1d2d35;
            background: rgba(29, 45, 53, 0.06);
            padding: 0.5px 6px; border-radius: 9999px;
            font-size: 0.94em;
        }
        html.bc-theme-dark .bc-rich-content .bc-mention-inline {
            background: rgba(255, 255, 255, 0.10); color: #e6eaed;
        }
        .bc-rich-content figure { margin: 0.65em 0; }
        .bc-rich-content figcaption { font-size: 0.84em; color: #6d6a65; margin-top: 0.25em; }
        .bc-rich-content p:first-child { margin-top: 0; }
        .bc-rich-content p:last-child { margin-bottom: 0; }
        .bc-rich-content h1, .bc-rich-content h2 { font-size: 1.35em; font-weight: 800; line-height: 1.25; margin: 0.55em 0 0.3em; }
        .bc-rich-content h3, .bc-rich-content h4 { font-size: 1.12em; font-weight: 700; line-height: 1.3; margin: 0.45em 0 0.25em; }
        .bc-rich-content strong, .bc-rich-content b { font-weight: 700; }
        .bc-rich-content em, .bc-rich-content i { font-style: italic; }
        .bc-rich-content s, .bc-rich-content del, .bc-rich-content strike { text-decoration: line-through; }
        .bc-rich-content a { color: #1b6ac9; text-decoration: underline; }
        .bc-rich-content a:hover { color: #124b8f; }
        .bc-rich-content a.bc-attachment-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 7px;
            background: #f4f2ee; border: 1px solid #dcd8d0;
            color: #1d2d35; text-decoration: none; font-size: 0.88em; font-weight: 600;
            margin: 4px 0;
        }
        .bc-rich-content a.bc-attachment-pill:hover { background: #e8e5df; }
        .bc-rich-content ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.4em 0; }
        .bc-rich-content ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.4em 0; }
        .bc-rich-content li { margin: 0.2em 0; }
        .bc-rich-content blockquote {
            border-left: 3px solid #c5c0b7; padding: 0.25em 0 0.25em 0.9em;
            margin: 0.5em 0; color: #4a4640; font-style: italic;
        }
        .bc-rich-content code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.88em; background: #f2f0ec; color: #b91c1c;
            padding: 0.1em 0.35em; border-radius: 4px;
        }
        .bc-rich-content pre {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.86em; background: #f4f3ef; border: 1px solid #e5e2dc;
            border-radius: 6px; padding: 0.7em 0.9em; margin: 0.5em 0; overflow-x: auto;
        }
        .bc-rich-content pre code { background: transparent; color: inherit; padding: 0; }
        .bc-rich-content table { width: 100%; border-collapse: collapse; margin: 0.6em 0; font-size: 0.94em; }
        .bc-rich-content th, .bc-rich-content td { border: 1px solid #d6d2c9; padding: 6px 10px; text-align: left; vertical-align: top; }
        .bc-rich-content th { background: #f6f4f0; font-weight: 700; }
        .bc-rich-content hr { border: 0; border-top: 1px solid #d8d4cc; margin: 0.85em 0; }
        .bc-rich-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 0.4em 0; display: block; border: 1px solid #e7e5e0; }
        html.bc-theme-dark .bc-rich-content img { border-color: #334155; }
        .bc-rich-content audio { max-width: 100%; margin: 0.4em 0; height: 38px; }
        html.bc-theme-dark .bc-rich-content a { color: #58a6ff; }
        html.bc-theme-dark .bc-rich-content a.bc-attachment-pill { background: #28343d; border-color: #3b4954; color: #e6eaed; }
        html.bc-theme-dark .bc-rich-content blockquote { border-left-color: #4b5e69; color: #cbd5e1; }
        html.bc-theme-dark .bc-rich-content code { background: #28343d; color: #fca5a5; }
        html.bc-theme-dark .bc-rich-content pre { background: #182229; border-color: #34414b; color: #e6eaed; }
        html.bc-theme-dark .bc-rich-content th { background: #28343d; }
        html.bc-theme-dark .bc-rich-content th, html.bc-theme-dark .bc-rich-content td { border-color: #3b4954; }
        html.bc-theme-dark .bc-rich-content hr { border-top-color: #3b4954; }

        /* =========================================================================
           Basecamp 1:1 Dark Theme (.bc-theme-dark)
           Active when Appearance is "Always dark", or in "Same as OS" / Time-bound
           mode between 6:00 PM and 6:00 AM (or when OS prefers dark).
           ========================================================================= */
        html.bc-theme-dark,
        html.bc-theme-dark body {
            background-color: #152026 !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark header {
            background-color: #152026 !important;
        }
        html.bc-theme-dark .ajath-logo-light { display: none !important; }
        html.bc-theme-dark .ajath-logo-dark { display: inline-flex !important; }
        html.bc-theme-dark footer {
            background-color: #1c262d !important;
            border-color: #2f3b44 !important;
        }
        html.bc-theme-dark .bc-home-well:not(.is-expanded),
        html.bc-theme-dark .bg-\[\#f6f7f9\] {
            background-color: #1c262d !important;
        }
        html.bc-theme-dark .bg-white,
        html.bc-theme-dark .bg-white\/80,
        html.bc-theme-dark .bg-white\/90,
        html.bc-theme-dark .bg-white\/95,
        html.bc-theme-dark .bg-\[\#fdfcfa\],
        html.bc-theme-dark .bc-sheet {
            background-color: #212c34 !important;
            border-color: #34414b !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark .bc-sheet h1,
        html.bc-theme-dark .bc-sheet h2,
        html.bc-theme-dark .bc-sheet h3,
        html.bc-theme-dark .bc-sheet h4,
        html.bc-theme-dark .bc-sheet p,
        html.bc-theme-dark .bc-sheet strong {
            color: #e6eaed;
        }
        html.bc-theme-dark .bg-\[\#fbfaf8\],
        html.bc-theme-dark .bg-\[\#f4f6f5\],
        html.bc-theme-dark .bg-\[\#f6f4f0\],
        html.bc-theme-dark .bg-\[\#f2f0ec\],
        html.bc-theme-dark .bg-\[\#f3f2ee\],
        html.bc-theme-dark .bg-\[\#f3f4f6\],
        html.bc-theme-dark .bg-\[\#f4f1ea\],
        html.bc-theme-dark .bg-\[\#f4f1ea\]\/95,
        html.bc-theme-dark .bg-\[\#f4f2ee\],
        html.bc-theme-dark .bg-\[\#f5f1ea\],
        html.bc-theme-dark .bg-\[\#f5f3ef\],
        html.bc-theme-dark .bg-\[\#f7f5f0\],
        html.bc-theme-dark .bg-\[\#f7f5f2\],
        html.bc-theme-dark .bg-\[\#f7f5f2\]\/60,
        html.bc-theme-dark .bg-\[\#f7f5f2\]\/80,
        html.bc-theme-dark .bg-\[\#f7f5f2\]\/90,
        html.bc-theme-dark .bg-\[\#f7f6f3\],
        html.bc-theme-dark .bg-\[\#f8fafc\],
        html.bc-theme-dark .bg-\[\#f2efe9\],
        html.bc-theme-dark .bg-\[\#fffef9\],
        html.bc-theme-dark .bg-\[\#fffef8\],
        html.bc-theme-dark .bg-\[\#fffdf7\],
        html.bc-theme-dark .bg-\[\#fff8f6\],
        html.bc-theme-dark .bg-\[\#faf9f7\],
        html.bc-theme-dark .bg-\[\#faf9f6\],
        html.bc-theme-dark .bg-\[\#faf8f5\],
        html.bc-theme-dark .bg-\[\#faf7f2\],
        html.bc-theme-dark .bg-\[\#faf6f0\],
        html.bc-theme-dark .bg-\[\#fafafa\],
        html.bc-theme-dark .bg-\[\#fbf7f0\],
        html.bc-theme-dark .bg-\[\#fbf7f2\],
        html.bc-theme-dark .bg-\[\#fbf9f5\],
        html.bc-theme-dark .bg-\[\#fcf8f4\],
        html.bc-theme-dark .bg-\[\#fcfbf9\],
        html.bc-theme-dark .bg-\[\#f9f8f5\],
        html.bc-theme-dark .bg-\[\#f9f8f6\],
        html.bc-theme-dark .bg-\[\#f7f2e7\],
        html.bc-theme-dark .bg-\[\#f6f6f6\],
        html.bc-theme-dark .bg-\[\#f6f5f1\],
        html.bc-theme-dark .bg-\[\#f6f4fb\],
        html.bc-theme-dark .bg-\[\#f6f4ef\],
        html.bc-theme-dark .bg-\[\#f6f3fc\],
        html.bc-theme-dark .bg-\[\#f6f2ee\],
        html.bc-theme-dark .bg-\[\#f6f2ec\],
        html.bc-theme-dark .bg-\[\#f6f2eb\],
        html.bc-theme-dark .bg-\[\#f5f5f5\],
        html.bc-theme-dark .bg-\[\#f5f2ec\],
        html.bc-theme-dark .bg-\[\#eaebed\],
        html.bc-theme-dark .bg-\[\#ebebeb\],
        html.bc-theme-dark .bg-\[\#e8eef3\],
        html.bc-theme-dark .bg-\[\#eef1f5\],
        html.bc-theme-dark .bg-\[\#e8e5df\],
        html.bc-theme-dark .bg-\[\#e8e4dc\],
        html.bc-theme-dark .bg-\[\#e6e3dd\],
        html.bc-theme-dark .bg-\[\#e5e7eb\],
        html.bc-theme-dark .bg-\[\#e5e2dc\]\/40,
        html.bc-theme-dark .bg-\[\#e5e1d8\],
        html.bc-theme-dark .bg-\[\#e5dfd5\],
        html.bc-theme-dark .bg-\[\#e2dfd9\],
        html.bc-theme-dark .bg-\[\#dfd9ce\],
        html.bc-theme-dark .bg-\[\#dfd8cc\],
        html.bc-theme-dark .bg-\[\#d6d2c9\],
        html.bc-theme-dark .bg-\[\#d1d5db\],
        html.bc-theme-dark .bg-\[\#eceff3\],
        html.bc-theme-dark .bg-\[\#e8ebf0\],
        html.bc-theme-dark .bg-gray-50,
        html.bc-theme-dark .bg-slate-50,
        html.bc-theme-dark .bg-slate-100 {
            background-color: #28343d !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark .bg-\[\#eef8f1\],
        html.bc-theme-dark .bg-\[\#eff9f1\],
        html.bc-theme-dark .bg-\[\#f0fdf4\],
        html.bc-theme-dark .bg-\[\#dcfce7\],
        html.bc-theme-dark .bg-\[\#ecfdf5\],
        html.bc-theme-dark .bg-\[\#e8f5e9\],
        html.bc-theme-dark .bg-\[\#e9f5e9\],
        html.bc-theme-dark .bg-\[\#dcefdc\] {
            background-color: rgba(22, 101, 52, 0.28) !important;
            border-color: #22c55e !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark .bg-\[\#fef2f2\],
        html.bc-theme-dark .bg-\[\#fef2f0\],
        html.bc-theme-dark .bg-\[\#fee2e2\] {
            background-color: rgba(153, 27, 27, 0.28) !important;
            border-color: #ef4444 !important;
            color: #fecaca !important;
        }
        html.bc-theme-dark .hover\:bg-\[\#f6f4f0\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f2f0ec\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f5f3ef\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f7f5f2\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f2efe9\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#fbfaf8\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f9f8f6\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#ebebeb\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#ebe5da\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#e8e5df\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#e8e2d7\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#e6e3dd\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#e8ebf0\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#eceff3\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#efede8\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#dde1e8\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f2f4f7\]:hover,
        html.bc-theme-dark .hover\:bg-slate-50:hover,
        html.bc-theme-dark .hover\:bg-slate-100:hover,
        html.bc-theme-dark .hover\:bg-white:hover {
            background-color: #303e49 !important;
        }
        html.bc-theme-dark .hover\:bg-\[\#eff6ff\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f0f6ff\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f5f9ff\]:hover {
            background-color: #1e3a5f !important;
        }
        html.bc-theme-dark .bg-\[\#fbf0df\],
        html.bc-theme-dark .bg-\[\#fbf0c4\],
        html.bc-theme-dark .bg-\[\#f8ead5\],
        html.bc-theme-dark .bg-\[\#f5ead8\],
        html.bc-theme-dark .bg-\[\#faecd8\],
        html.bc-theme-dark .bg-\[\#f5ebe1\],
        html.bc-theme-dark .bg-\[\#fcf0e1\],
        html.bc-theme-dark .bg-\[\#fae8d4\],
        html.bc-theme-dark .bg-\[\#fdf3e1\],
        html.bc-theme-dark .bg-\[\#fdf4d1\],
        html.bc-theme-dark .bg-\[\#fdfae5\],
        html.bc-theme-dark .bg-\[\#fef7ec\],
        html.bc-theme-dark .bg-\[\#fefce8\],
        html.bc-theme-dark .bg-\[\#fef3c7\] {
            background-color: #493829 !important;
            border-color: #5c4734 !important;
            color: #f5ead8 !important;
        }
        html.bc-theme-dark .bg-\[\#fcf0e1\] span,
        html.bc-theme-dark .bg-\[\#fae8d4\] span {
            color: #f5ead8 !important;
        }
        html.bc-theme-dark .border-\[\#f5dec3\] {
            border-color: #5c4734 !important;
        }
        html.bc-theme-dark .border-\[\#bfd7f6\] {
            border-color: #2b5282 !important;
        }
        html.bc-theme-dark .hover\:bg-\[\#ede0d3\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f7e5ce\]:hover,
        html.bc-theme-dark .hover\:bg-\[\#f5dcc0\]:hover {
            background-color: #574332 !important;
        }
        html.bc-theme-dark .bg-\[\#e6f2fa\],
        html.bc-theme-dark .bg-\[\#e6effa\],
        html.bc-theme-dark .bg-\[\#e8f0fe\],
        html.bc-theme-dark .bg-\[\#eef2ff\],
        html.bc-theme-dark .bg-\[\#eef3fe\],
        html.bc-theme-dark .bg-\[\#eef5fc\],
        html.bc-theme-dark .bg-\[\#eff6ff\],
        html.bc-theme-dark .bg-\[\#dbeafe\],
        html.bc-theme-dark .bg-\[\#d9ebf7\],
        html.bc-theme-dark .bg-\[\#d8ecfa\],
        html.bc-theme-dark .bg-\[\#d6eaf8\],
        html.bc-theme-dark .bg-\[\#d6e8fb\],
        html.bc-theme-dark .bg-\[\#cfe6f7\],
        html.bc-theme-dark .bg-\[\#c5dff2\] {
            background-color: #1e3a5f !important;
            border-color: #2b5282 !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark .bg-\[\#c084fc\],
        html.bc-theme-dark .bg-\[\#c084fc\] .text-\[\#1d2d35\],
        html.bc-theme-dark .bg-\[\#d870ad\],
        html.bc-theme-dark .bg-\[\#2bbbad\],
        html.bc-theme-dark .bc-badge-dark-text,
        html.bc-theme-dark .bg-\[\#facc15\] span {
            color: #1d2d35 !important;
        }
        html.bc-theme-dark .bg-\[\#60a5fa\] {
            color: #0f172a !important;
        }
        html.bc-theme-dark .bg-\[\#fef08a\],
        html.bc-theme-dark .bg-\[\#bbf7d0\],
        html.bc-theme-dark .bg-\[\#f7d460\],
        html.bc-theme-dark .bg-\[\#f7d460\] *,
        html.bc-theme-dark .bg-\[\#f9d976\],
        html.bc-theme-dark .bg-\[\#f9d976\] *,
        html.bc-theme-dark .bg-\[\#fae69e\],
        html.bc-theme-dark .bg-\[\#fae69e\] *,
        html.bc-theme-dark .bg-\[\#fde047\],
        html.bc-theme-dark .bg-\[\#fde047\] *,
        html.bc-theme-dark .bg-\[\#ffd500\],
        html.bc-theme-dark .bg-\[\#ffd500\] *,
        html.bc-theme-dark .bg-\[\#ffd54f\],
        html.bc-theme-dark .bg-\[\#ffd54f\] * {
            color: #1d1c1b !important;
        }
        html.bc-theme-dark .border-\[\#e5e2dc\],
        html.bc-theme-dark .border-\[\#ece9e2\],
        html.bc-theme-dark .border-\[\#e8e5df\],
        html.bc-theme-dark .border-\[\#dcd8d0\],
        html.bc-theme-dark .border-\[\#d6d2c9\],
        html.bc-theme-dark .border-\[\#d8d4cc\],
        html.bc-theme-dark .border-\[\#d4d0c8\],
        html.bc-theme-dark .border-\[\#dedad1\],
        html.bc-theme-dark .border-\[\#e2dfd9\],
        html.bc-theme-dark .border-\[\#e2e5ea\],
        html.bc-theme-dark .border-\[\#dcdfe4\],
        html.bc-theme-dark .border-\[\#f2ece1\],
        html.bc-theme-dark .border-\[\#f0ede8\],
        html.bc-theme-dark .border-\[\#dfe3e8\],
        html.bc-theme-dark .border-\[\#e4e7ec\],
        html.bc-theme-dark .border-\[\#f6f7f9\],
        html.bc-theme-dark .border-slate-100,
        html.bc-theme-dark .border-slate-200,
        html.bc-theme-dark .border-slate-300,
        html.bc-theme-dark .divide-\[\#ece9e2\] > :not([hidden]) ~ :not([hidden]),
        html.bc-theme-dark .divide-\[\#e5e2dc\] > :not([hidden]) ~ :not([hidden]),
        html.bc-theme-dark .divide-\[\#e5e2dc\]\/60 > :not([hidden]) ~ :not([hidden]),
        html.bc-theme-dark .divide-\[\#f2efe9\] > :not([hidden]) ~ :not([hidden]),
        html.bc-theme-dark .divide-\[\#f0ede8\] > :not([hidden]) ~ :not([hidden]) {
            border-color: #34414b !important;
        }
        html.bc-theme-dark .bg-\[\#e5e2dc\],
        html.bc-theme-dark .bg-\[\#ece9e2\] {
            background-color: #34414b !important;
        }
        html.bc-theme-dark .text-\[\#1d2d35\],
        html.bc-theme-dark .text-\[\#1d2d35\]\/85,
        html.bc-theme-dark .text-\[\#1d1c1b\],
        html.bc-theme-dark .text-\[\#1d1c1b\]\/70,
        html.bc-theme-dark .text-\[\#1d1c1b\]\/75,
        html.bc-theme-dark .text-\[\#0e151a\],
        html.bc-theme-dark .text-\[\#131b21\],
        html.bc-theme-dark .text-\[\#28363e\],
        html.bc-theme-dark .text-\[\#283c46\],
        html.bc-theme-dark .text-\[\#37474f\],
        html.bc-theme-dark .text-\[\#4a4640\],
        html.bc-theme-dark .text-\[\#3d3a35\],
        html.bc-theme-dark .text-\[\#334155\],
        html.bc-theme-dark .text-black,
        html.bc-theme-dark .text-slate-900,
        html.bc-theme-dark .text-slate-800,
        html.bc-theme-dark .text-slate-700,
        html.bc-theme-dark .text-gray-900,
        html.bc-theme-dark .text-gray-800,
        html.bc-theme-dark .text-gray-700 {
            color: #e6eaed !important;
        }
        html.bc-theme-dark .text-\[\#6d6a65\],
        html.bc-theme-dark .text-\[\#6d6a65\]\/60,
        html.bc-theme-dark .text-\[\#5c5955\],
        html.bc-theme-dark .text-\[\#4a5560\],
        html.bc-theme-dark .text-\[\#4b5563\],
        html.bc-theme-dark .text-\[\#4b5e69\],
        html.bc-theme-dark .text-\[\#6b7280\],
        html.bc-theme-dark .text-\[\#8c8881\],
        html.bc-theme-dark .text-\[\#87837c\],
        html.bc-theme-dark .text-\[\#9b978f\],
        html.bc-theme-dark .text-\[\#7d7a75\],
        html.bc-theme-dark .text-\[\#7c7872\],
        html.bc-theme-dark .text-\[\#5a656d\],
        html.bc-theme-dark .text-\[\#5c6570\],
        html.bc-theme-dark .text-gray-600,
        html.bc-theme-dark .text-gray-500,
        html.bc-theme-dark .text-slate-600,
        html.bc-theme-dark .text-slate-500 {
            color: #9da7b1 !important;
        }
        html.bc-theme-dark .text-\[\#1b6ac9\],
        html.bc-theme-dark .text-\[\#124b8f\],
        html.bc-theme-dark .text-\[\#1458a6\],
        html.bc-theme-dark .text-\[\#1557a6\],
        html.bc-theme-dark .text-\[\#1557a8\],
        html.bc-theme-dark .text-\[\#1557b8\],
        html.bc-theme-dark .text-\[\#1d64c8\],
        html.bc-theme-dark .text-\[\#1d6ce0\],
        html.bc-theme-dark .text-\[\#2563eb\] {
            color: #58a6ff !important;
        }
        html.bc-theme-dark .text-\[\#1f883d\],
        html.bc-theme-dark .text-\[\#198744\],
        html.bc-theme-dark .text-\[\#1b813e\],
        html.bc-theme-dark .text-\[\#065f46\] {
            color: #4ade80 !important;
        }
        html.bc-theme-dark .text-\[\#9c3016\],
        html.bc-theme-dark .text-\[\#9c2f0f\],
        html.bc-theme-dark .text-\[\#a62c21\],
        html.bc-theme-dark .text-\[\#991b1b\],
        html.bc-theme-dark .text-\[\#b91c1c\],
        html.bc-theme-dark .text-\[\#9c4221\] {
            color: #e68566 !important;
        }
        html.bc-theme-dark .text-\[\#f0efed\],
        html.bc-theme-dark .text-\[\#eceae4\] {
            color: #2c3942 !important;
        }
        html.bc-theme-dark .bg-\[\#eff6ff\]\/70 {
            background-color: rgba(30, 58, 138, 0.28) !important;
            border-color: #3b82f6 !important;
        }
        html.bc-theme-dark .hover\:bg-\[\#dbeafe\]\/60:hover {
            background-color: rgba(30, 58, 138, 0.42) !important;
        }
        html.bc-theme-dark .border-\[\#93c5fd\] {
            border-color: #3b82f6 !important;
        }
        html.bc-theme-dark .bg-\[\#1d1c1b\] {
            background-color: #152026 !important;
            border-color: #4b5563 !important;
            color: #ffffff !important;
        }
        html.bc-theme-dark .bg-\[\#fef08a\]\/85,
        html.bc-theme-dark .bg-\[\#fef08a\]\/70 {
            background-color: rgba(161, 98, 7, 0.42) !important;
            color: #fef08a !important;
        }
        html.bc-theme-dark {
            color-scheme: dark;
        }
        html.bc-theme-dark input[type="radio"],
        html.bc-theme-dark input[type="checkbox"] {
            accent-color: #3b82f6 !important;
            color-scheme: dark;
        }
        html.bc-theme-dark .bc-radio-selected,
        html.bc-theme-dark .bc-custom-radio.is-selected,
        html.bc-theme-dark .rounded-full.bg-\[\#1d2d35\] {
            background-color: #3b82f6 !important;
            border-color: #60a5fa !important;
            box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.25) !important;
        }
        html.bc-theme-dark .bc-radio-unselected,
        html.bc-theme-dark .bc-custom-radio:not(.is-selected) {
            background-color: #152026 !important;
            border-color: #8c969e !important;
        }
        html.bc-theme-dark .bc-radio-dot,
        html.bc-theme-dark .bc-custom-radio-dot,
        html.bc-theme-dark .bc-radio-selected > span,
        html.bc-theme-dark .rounded-full.bg-\[\#1d2d35\] > .rounded-full {
            background-color: #ffffff !important;
        }
        html.bc-theme-dark input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        html.bc-theme-dark select,
        html.bc-theme-dark textarea {
            background-color: #182229 !important;
            border-color: #3b4954 !important;
            color: #e6eaed !important;
        }
        html.bc-theme-dark .bg-\[\#74d38a\] {
            background-color: #74d38a !important;
            border-color: #5cc073 !important;
            color: #052e16 !important;
        }
        html.bc-theme-dark .bg-\[\#74d38a\] span,
        html.bc-theme-dark .bg-\[\#74d38a\] svg {
            color: #052e16 !important;
        }
    </style>
    @php
        $navUser = \Illuminate\Support\Facades\Auth::user();
        $navUserId = $navUser ? (int) $navUser->id : null;
        $navOrgId = (int) (session('active_org_id') ?: ($navUser?->organizations()->first()?->id ?? 1));
        $navUserRole = null;
        if ($navUserId) {
            $navUserRole = \App\Models\OrganizationMember::where('organization_id', $navOrgId)
                ->where('user_id', $navUserId)->value('role');
            if (!$navUserRole) {
                $navUserRole = session('user_role') ?: 'MEMBER';
            }
            $navUserRole = strtoupper((string) $navUserRole);
            session(['user_role' => $navUserRole]);
        } else {
            $navUserRole = strtoupper((string) session('user_role', 'MEMBER'));
        }
        $navIsFullAccess = in_array($navUserRole, ['OWNER', 'ADMIN']);
        $navAccessibleProjectIds = [];
        if (!$navIsFullAccess && $navUserId) {
            $navAccessibleProjectIds = \App\Models\ProjectMember::where('user_id', $navUserId)
                ->pluck('project_id')
                ->map(fn($v) => (int) $v)
                ->all();
        }
        $navNotifPrefs = $navUser ? $navUser->getNotificationPrefs() : ['silenced' => false, 'show_unread_count' => true];
        $navPalette = ['bg-[#0d9488]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#ea580c]', 'bg-[#10b981]', 'bg-[#db2777]', 'bg-[#eab308]'];
        $navInitialsOf = function (?string $name): string {
            $clean = trim(preg_replace('/\s*\([^)]*\)/', '', (string) $name));
            $parts = preg_split('/\s+/', $clean !== '' ? $clean : (string) $name);
            return count($parts) >= 2
                ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1))
                : strtoupper(substr($clean ?: 'U', 0, 2));
        };
        $navSafeAvatar = function ($u): ?string {
            $av = $u?->avatar_url;
            if (!$av || str_contains($av, 'dicebear') || str_contains($av, 'pravatar')) {
                return null;
            }
            return $av;
        };

        $liveNotifs = [];
        $bubbledNotifs = [];
        $navPingDirectory = [];
        $navQuickPingUsers = [];
        $navAllPingThreads = [];
        $navArchivedPingThreads = [];
        $navUnreadCount = 0;

        $navCleanText = function (?string $raw, int $limit = 110): string {
            $decoded = html_entity_decode(strip_tags((string) $raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
            $decoded = trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');
            return \Illuminate\Support\Str::limit($decoded, $limit);
        };

        try {
            // 1. Real per-user WorkspaceNotifications from DB
            if ($navUserId && \Illuminate\Support\Facades\Schema::hasTable('workspace_notifications')) {
                $dbNotifs = \App\Models\WorkspaceNotification::with(['actor', 'project'])
                    ->where('user_id', $navUserId)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit(35)
                    ->get();

                foreach ($dbNotifs as $wn) {
                    $actorName = $wn->actor?->name ?? 'Team Member';
                    $dt = $wn->created_at ? $wn->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
                    $timeStr = $dt->isToday() ? strtolower($dt->format('g:ia')) : ($dt->year === now('Asia/Kolkata')->year ? $dt->format('M j') : $dt->format('M j, Y'));
                    $item = [
                        'id' => 'wn_' . $wn->id,
                        'db_id' => (int) $wn->id,
                        'initials' => $navInitialsOf($actorName),
                        'bg' => $navPalette[($wn->actor_id ?? $wn->id) % count($navPalette)],
                        'avatar' => $navSafeAvatar($wn->actor),
                        'badge_type' => $wn->type === 'file' ? 'file' : ($wn->type === 'task' ? 'task' : 'message'),
                        'title' => $navCleanText($wn->title, 120),
                        'snippet' => $wn->snippet ? $navCleanText($wn->snippet, 120) : null,
                        'meta' => $timeStr . ' · ' . $actorName . ($wn->project ? (' · ' . $wn->project->name) : ''),
                        'url' => \App\Support\Slugger::rewriteUrlString((string) $wn->url),
                        'unread' => !$wn->is_read,
                    ];
                    if ($wn->is_bubbled) {
                        $bubbledNotifs[] = $item;
                    } else {
                        $liveNotifs[] = $item;
                        if (!$wn->is_read) {
                            $navUnreadCount++;
                        }
                    }
                }
            }

            // 2. Supplement Previous Notifications with recent accessible workspace messages/comments/files (ordered strictly by created_at DESC)
            if ($navUserId && count($liveNotifs) < 18) {
                $seenUrls = collect($liveNotifs)->pluck('url')->all();
                $recentDbDiscs = \App\Models\Discussion::with(['author', 'project'])
                    ->whereHas('project', function ($q) use ($navOrgId, $navIsFullAccess, $navAccessibleProjectIds) {
                        $q->where('organization_id', $navOrgId)->where('status', 'ACTIVE');
                        if (!$navIsFullAccess) {
                            $q->whereIn('id', $navAccessibleProjectIds ?: [0]);
                        }
                    })
                    ->when($navUserRole === 'CLIENT', fn($q) => $q->where('is_client_visible', true))
                    ->orderByDesc('created_at')
                    ->limit(20)
                    ->get();

                $nowYearIst = now('Asia/Kolkata')->year;
                foreach ($recentDbDiscs as $rd) {
                    $u = route('projects.discussions.show', [$rd->project_id, $rd->id]);
                    if (in_array($u, $seenUrls, true)) continue;
                    $dAuthor = $rd->author?->name ?? 'Team Member';
                    $dt = $rd->created_at ? $rd->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
                    $timeStr = $dt->isToday() ? strtolower($dt->format('g:ia')) : ($dt->year === $nowYearIst ? $dt->format('M j') : $dt->format('M j, Y'));
                    $liveNotifs[] = [
                        'id' => 'nfy_disc_' . $rd->id,
                        'db_id' => null,
                        'initials' => $navInitialsOf($dAuthor),
                        'bg' => $navPalette[($rd->author_id ?? $rd->id) % count($navPalette)],
                        'avatar' => $navSafeAvatar($rd->author),
                        'badge_type' => 'message',
                        'title' => $navCleanText($rd->title, 120),
                        'snippet' => $navCleanText($rd->content, 120),
                        'meta' => $timeStr . ' · ' . $dAuthor . ' · ' . ($rd->project->name ?? 'Project'),
                        'url' => $u,
                        'unread' => false,
                    ];
                    $seenUrls[] = $u;
                    if (count($liveNotifs) >= 20) break;
                }
            }

            // 3. People directory for + Ping autocomplete (strictly shared-project members with no emails for CLIENT; active org members otherwise)
            if ($navUserId) {
                $navIsClient = $navUserRole === 'CLIENT';
                $activeOrgMembers = \App\Models\OrganizationMember::with('user')
                    ->where('organization_id', $navOrgId)
                    ->where('user_id', '!=', $navUserId)
                    ->where(fn($q) => $q->whereNull('is_active')->orWhere('is_active', true))
                    ->get();

                if ($navIsClient) {
                    $allSearchableIds = \App\Support\WorkspaceAccess::visibleUserIds($navOrgId, $navUser, false);
                } else {
                    $activeUserIds = $activeOrgMembers->pluck('user_id')->map(fn($v) => (int) $v)->all();

                    $activeProjUserIds = \App\Models\ProjectMember::whereHas('project', function ($q) use ($navOrgId) {
                        $q->where('organization_id', $navOrgId)->where('status', 'ACTIVE');
                    })->where('user_id', '!=', $navUserId)->distinct()->pluck('user_id')->map(fn($v) => (int) $v)->all();

                    $recentDiscAuthorIds = \App\Models\Discussion::where('created_at', '>=', now()->subDays(120))
                        ->where('author_id', '!=', $navUserId)
                        ->whereHas('project', fn($q) => $q->where('organization_id', $navOrgId))
                        ->distinct()->pluck('author_id')->filter()->map(fn($v) => (int) $v)->all();

                    $allSearchableIds = array_values(array_unique(array_merge($activeUserIds, $activeProjUserIds, $recentDiscAuthorIds)));
                }
                $roleByUserId = $activeOrgMembers->mapWithKeys(fn($m) => [(int) $m->user_id => (string) ($m->role ?: 'Team Member')])->all();

                $searchableUsers = \App\Models\User::whereIn('id', $allSearchableIds ?: [0])
                    ->where('id', '!=', $navUserId)
                    ->orderBy('name')
                    ->get();
                if ($navIsClient) {
                    $searchableUsers = \App\Support\WorkspaceAccess::dedupePeople($searchableUsers);
                }

                $activeIdSet = [];
                foreach ($searchableUsers as $u) {
                    $uid = (int) $u->id;
                    $activeIdSet[$uid] = true;
                    $navPingDirectory[] = [
                        'id' => $uid,
                        'slug' => \App\Support\Slugger::userSlug($u),
                        'name' => (string) $u->name,
                        'email' => $navIsClient ? '' : (string) ($u->email ?? ''),
                        'role' => (string) ($u->job_title ?: ($roleByUserId[$uid] ?? 'Team Member')),
                        'initials' => $navInitialsOf($u->name),
                        'bg' => $navPalette[$uid % count($navPalette)],
                        'avatar' => $navSafeAvatar($u),
                    ];
                }

                // 4. Real private direct Ping conversations belonging ONLY to auth()->id(), ordered strictly by LATEST MESSAGE created_at DESC (SQL-grouped per partner so high-volume threads never crowd out other partners)
                $partnerStats = \Illuminate\Support\Facades\DB::table('chat_messages')
                    ->selectRaw('CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END as partner_id, MAX(created_at) as last_at', [$navUserId])
                    ->where('type', 'direct')
                    ->where(function ($q) use ($navUserId) {
                        $q->where('sender_id', $navUserId)->orWhere('recipient_id', $navUserId);
                    })
                    ->whereNotNull('sender_id')
                    ->whereNotNull('recipient_id')
                    ->groupBy('partner_id')
                    ->orderByDesc('last_at')
                    ->limit(80)
                    ->get();

                $lastAtByPartner = [];
                foreach ($partnerStats as $ps) {
                    $pid = (int) $ps->partner_id;
                    if ($pid > 0 && $pid !== $navUserId && $ps->last_at) {
                        $lastAtByPartner[$pid] = (string) $ps->last_at;
                    }
                }

                $latestMsgByPartner = [];
                if (!empty($lastAtByPartner)) {
                    $lastTimestamps = array_values(array_unique(array_values($lastAtByPartner)));
                    $candidateMsgs = \App\Models\ChatMessage::with(['sender', 'recipient'])
                        ->where('type', 'direct')
                        ->where(function ($q) use ($navUserId) {
                            $q->where('sender_id', $navUserId)->orWhere('recipient_id', $navUserId);
                        })
                        ->whereIn('created_at', $lastTimestamps)
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->get();

                    foreach ($candidateMsgs as $mp) {
                        $oid = ((int) $mp->sender_id === $navUserId) ? (int) $mp->recipient_id : (int) $mp->sender_id;
                        if (!isset($lastAtByPartner[$oid]) || isset($latestMsgByPartner[$oid])) continue;
                        if ((string) $mp->getRawOriginal('created_at') === $lastAtByPartner[$oid]) {
                            $latestMsgByPartner[$oid] = $mp;
                        }
                    }
                }

                $nowYearIst = now('Asia/Kolkata')->year;
                $groupedPings = [];
                foreach ($lastAtByPartner as $oid => $rawLastAt) {
                    $mp = $latestMsgByPartner[$oid] ?? null;
                    if (!$mp) continue;
                    $other = ((int) $mp->sender_id === $navUserId) ? $mp->recipient : $mp->sender;
                    if (!$other) continue;
                    $dt = $mp->created_at ? $mp->created_at->timezone('Asia/Kolkata') : now('Asia/Kolkata');
                    $prefix = ((int) $mp->sender_id === $navUserId) ? 'You: ' : '';
                    $cleanBody = $navCleanText($mp->content, 72);
                    $dateStr = $dt->isToday()
                        ? strtolower($dt->format('g:ia'))
                        : ($dt->year === $nowYearIst ? $dt->format('M j') : $dt->format('M j, Y'));
                    $groupedPings[$oid] = (object)[
                        'id' => $oid,
                        'name' => (string) $other->name,
                        'initials' => $navInitialsOf($other->name),
                        'bg' => $navPalette[$oid % count($navPalette)],
                        'avatar' => $navSafeAvatar($other),
                        'snippet' => $prefix . ($cleanBody !== '' ? $cleanBody : 'Attachment'),
                        'date' => $dateStr,
                        'is_archived' => !isset($activeIdSet[$oid]) && $dt->lt(now()->subMonths(18)),
                    ];
                }

                foreach ($groupedPings as $th) {
                    if ($th->is_archived) {
                        $navArchivedPingThreads[] = $th;
                    } else {
                        $navAllPingThreads[] = $th;
                    }
                }
                if (empty($navAllPingThreads) && !empty($navArchivedPingThreads)) {
                    $navAllPingThreads = $navArchivedPingThreads;
                    $navArchivedPingThreads = [];
                }

                // 5. Ping someone horizontal 15-circle strip: strictly most recent Ping conversations FIRST (matching Basecamp 5), filling remaining slots with active teammates
                $quickSeen = [];
                foreach (array_merge($navAllPingThreads, $navArchivedPingThreads) as $th) {
                    $navQuickPingUsers[] = $th;
                    $quickSeen[$th->id] = true;
                    if (count($navQuickPingUsers) >= 15) break;
                }
                if (count($navQuickPingUsers) < 15) {
                    foreach ($navPingDirectory as $pd) {
                        if (isset($quickSeen[$pd['id']])) continue;
                        $navQuickPingUsers[] = (object) $pd;
                        $quickSeen[$pd['id']] = true;
                        if (count($navQuickPingUsers) >= 15) break;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        // Dynamic Basecamp 5 Bubble-up schedule labels (IST)
        $istNow = now('Asia/Kolkata');
        $bubbleLaterToday = $istNow->copy()->addHours(3)->startOfHour()->format('D, g:ia');
        $bubbleTomorrow = $istNow->copy()->addDay()->format('D') . ', 8:00am';
        $bubbleWeekend = 'Sat, 8:00am';
        $bubbleNextWeek = 'Mon, 8:00am';
    @endphp
    <script>
        window.BC_LIVE_NOTIFS = @json($liveNotifs, JSON_INVALID_UTF8_SUBSTITUTE);
        window.BC_BUBBLED_NOTIFS = @json($bubbledNotifs, JSON_INVALID_UTF8_SUBSTITUTE);
        window.BC_PING_DIRECTORY = @json($navPingDirectory, JSON_INVALID_UTF8_SUBSTITUTE);
    </script>
</head>
<body x-data="{ 
    navDropdown: false, 
    pingsModal: false, 
    navSearchQuery: '',
    navSelectedIndex: 0,
    includeArchivedSearch: false,
    folders: [],
    addFolder() {
        this.folders.unshift({
            id: Date.now(),
            name: 'New folder',
            projectsCount: 0
        });
    },
    pingFilter: '',
    allRead: {{ $navUnreadCount === 0 ? 'true' : 'false' }},
    unreadCount: {{ (int) $navUnreadCount }},
    showUnreadCount: {{ !empty($navNotifPrefs['show_unread_count']) ? 'true' : 'false' }},
    silencingNotifications: {{ !empty($navNotifPrefs['silenced']) ? 'true' : 'false' }},
    allPingsView: false,
    showArchivedPings: false,
    archivedPingIds: [],
    pingRowMenuId: null,
    newPingInputOpen: false,
    newPingQuery: '',
    newPingDropdownOpen: false,
    newPingSelectedUser: null,
    newPingDirectory: window.BC_PING_DIRECTORY || [],
    filteredPingDirectory() {
        const q = (this.newPingQuery || '').trim().toLowerCase();
        if (!q) return [];
        return (this.newPingDirectory || []).filter(p =>
            (p.name || '').toLowerCase().includes(q) ||
            (p.email || '').toLowerCase().includes(q) ||
            (p.role || '').toLowerCase().includes(q)
        ).slice(0, 20);
    },
    selectNewPingPerson(person) {
        if (!person) return;
        this.newPingSelectedUser = person;
        this.newPingQuery = person.name;
        this.newPingDropdownOpen = false;
        this.$nextTick(() => {
            if (this.$refs.newPingSearchInput) this.$refs.newPingSearchInput.focus();
        });
    },
    submitNewPingDrawer() {
        const q = (this.newPingQuery || '').trim().toLowerCase();
        let target = this.newPingSelectedUser;
        if (!target && q) {
            target = this.filteredPingDirectory()[0] || null;
        }
        if (!target) {
            if (this.$refs.newPingSearchInput) this.$refs.newPingSearchInput.focus();
            return;
        }
        this.newPingInputOpen = false;
        this.newPingQuery = '';
        this.newPingSelectedUser = null;
        this.newPingDropdownOpen = false;
        this.openDrawerPing(target.id);
    },
    activeDrawerPing: null,
    drawerPingLoading: false,
    drawerMessageInput: '',
    bubbleMenuKey: null,
    moreNotifMenuKey: null,
    mutedNotifIds: [],
    bubbledItems: window.BC_BUBBLED_NOTIFS || [],
    newForYouList: window.BC_LIVE_NOTIFS || [],
    get unreadNotifItems() {
        const f = (this.pingFilter || '').trim().toLowerCase();
        return this.newForYouList.filter(item =>
            item.unread && !this.allRead && !this.mutedNotifIds.includes(item.id) &&
            (!f || (item.title + ' ' + item.meta + ' ' + (item.snippet || '')).toLowerCase().includes(f))
        );
    },
    get previousNotifItems() {
        const f = (this.pingFilter || '').trim().toLowerCase();
        return this.newForYouList.filter(item =>
            (!item.unread || this.allRead) && !this.mutedNotifIds.includes(item.id) &&
            (!f || (item.title + ' ' + item.meta + ' ' + (item.snippet || '')).toLowerCase().includes(f))
        );
    },
    markAllNotificationsRead() {
        this.allRead = true;
        this.unreadCount = 0;
        this.newForYouList.forEach(item => { item.unread = false; });
        const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
        fetch('/my/notifications/mark-all-read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
        }).catch(() => {});
    },
    markNotificationRead(item) {
        if (!item || !item.unread) return;
        item.unread = false;
        this.unreadCount = Math.max(0, this.unreadCount - 1);
        if (this.unreadCount === 0) this.allRead = true;
        this.moreNotifMenuKey = null;
        if (item.db_id) {
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/notifications/' + item.db_id + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
            }).catch(() => {});
        }
    },
    markNotificationUnread(item) {
        if (!item) return;
        item.unread = true;
        this.allRead = false;
        this.unreadCount = this.newForYouList.filter(i => i.unread && !this.mutedNotifIds.includes(i.id)).length;
        this.moreNotifMenuKey = null;
        if (item.db_id) {
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/notifications/' + item.db_id + '/unread', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
            }).catch(() => {});
        }
    },
    stopNotifyingItem(item) {
        if (!item) return;
        this.mutedNotifIds.push(item.id);
        this.moreNotifMenuKey = null;
        if (item.unread) {
            item.unread = false;
            this.unreadCount = Math.max(0, this.unreadCount - 1);
        }
        if (item.db_id) {
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/notifications/' + item.db_id + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
            }).catch(() => {});
        }
    },
    toggleSilence() {
        this.bubbleMenuKey = null;
        this.moreNotifMenuKey = null;
        this.silencingNotifications = !this.silencingNotifications;
        const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
        fetch('/my/notifications/silence', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            body: JSON.stringify({ silenced: this.silencingNotifications ? 1 : 0 })
        }).catch(() => {});
    },
    bubbleUpItem(item, whenLabel = 'Now') {
        if (!item) return;
        if (item.db_id) {
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/notifications/' + item.db_id + '/bubble', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ bubbled: 1 })
            }).catch(() => {});
        }
        this.bubbledItems.unshift(Object.assign({}, item, { done: false, bubbleWhen: whenLabel }));
        this.newForYouList = this.newForYouList.filter(i => i.id !== item.id);
        this.unreadCount = this.newForYouList.filter(i => i.unread && !this.mutedNotifIds.includes(i.id)).length;
        this.bubbleMenuKey = null;
    },
    dismissBubbled(idx) {
        const item = this.bubbledItems[idx];
        if (item && item.db_id) {
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/notifications/' + item.db_id + '/bubble', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ bubbled: 0 })
            }).catch(() => {});
        }
        this.bubbledItems.splice(idx, 1);
    },
    async openDrawerPing(userId) {
        if (!userId) return;
        this.pingsModal = true;
        this.allPingsView = false;
        this.bubbleMenuKey = null;
        this.moreNotifMenuKey = null;
        const cached = window.DRAWER_PINGS_DATA && window.DRAWER_PINGS_DATA[userId];
        if (cached) {
            this.activeDrawerPing = cached;
        } else {
            const dirMatch = (this.newPingDirectory || []).find(p => Number(p.id) === Number(userId) || (p.slug && p.slug === String(userId)));
            this.activeDrawerPing = {
                id: dirMatch ? dirMatch.id : userId,
                slug: dirMatch ? dirMatch.slug : String(userId),
                name: dirMatch ? dirMatch.name : 'Loading...',
                initials: dirMatch ? dirMatch.initials : '?',
                bg: dirMatch ? dirMatch.bg : 'bg-[#0d9488]',
                avatar: dirMatch ? dirMatch.avatar : null,
                messages: []
            };
        }
        this.drawerPingLoading = true;
        try {
            const targetKey = (this.activeDrawerPing && this.activeDrawerPing.slug) ? this.activeDrawerPing.slug : userId;
            const res = await fetch('/pings/' + targetKey + '/json', { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const payload = await res.json();
                window.DRAWER_PINGS_DATA = window.DRAWER_PINGS_DATA || {};
                window.DRAWER_PINGS_DATA[userId] = payload;
                this.activeDrawerPing = payload;
            }
        } catch (e) {}
        this.drawerPingLoading = false;
        this.$nextTick(() => {
            const el = document.getElementById('drawer-ping-messages');
            if (el) el.scrollTop = el.scrollHeight;
            const inp = document.getElementById('drawer-ping-input');
            if (inp) inp.focus();
        });
    },
    sendDrawerPing() {
        const text = (this.drawerMessageInput || '').trim();
        if (!text || !this.activeDrawerPing) return;
        const now = new Date();
        let hours = now.getHours();
        const mins = String(now.getMinutes()).padStart(2, '0');
        const ampm = hours >= 12 ? 'pm' : 'am';
        hours = hours % 12 || 12;
        const timeStr = hours + ':' + mins + ampm;
        const hasTodayDivider = (this.activeDrawerPing.messages || []).some(m => m.dateDivider === 'TODAY');
        this.activeDrawerPing.messages.push({
            sender: 'me',
            time: timeStr,
            fullTime: 'Today at ' + timeStr + ' IST',
            dateDivider: hasTodayDivider ? null : 'TODAY',
            text: text
        });
        const targetKey = this.activeDrawerPing.slug || this.activeDrawerPing.id;
        this.drawerMessageInput = '';
        this.$nextTick(() => {
            const inp = document.getElementById('drawer-ping-input');
            if (inp) inp.style.height = 'auto';
            const el = document.getElementById('drawer-ping-messages');
            if (el) el.scrollTop = el.scrollHeight;
        });
        const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
        fetch('/pings/' + targetKey, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: new URLSearchParams({ content: text, _token: token })
        }).catch(() => {});
    },
    profileModal: false,
    editProfileModal: false,
    removeAvatarFlag: false,
    pingDocModal: false,
    activePingDoc: null,
    openPingDoc(doc) {
        if (!doc) return;
        let cleanUrl = doc.url || '';
        if (cleanUrl && !cleanUrl.startsWith('blob:') && !cleanUrl.includes('v=3')) {
            cleanUrl += (cleanUrl.includes('?') ? '&' : '?') + 'v=3';
        }
        this.activePingDoc = Object.assign({}, doc, { url: cleanUrl });
        this.pingDocModal = true;
    },
    attachDrawerPingFile(e) {
        const file = e && e.target && e.target.files ? e.target.files[0] : null;
        if (!file || !this.activeDrawerPing) return;
        const sizeKB = Math.max(1, Math.round(file.size / 1024));
        const sizeLabel = sizeKB > 1024 ? (file.size / (1024 * 1024)).toFixed(2) + ' MB' : sizeKB + ' KB';
        const blobUrl = URL.createObjectURL(file);
        const now = new Date();
        let hours = now.getHours();
        const mins = String(now.getMinutes()).padStart(2, '0');
        const ampm = hours >= 12 ? 'pm' : 'am';
        hours = hours % 12 || 12;
        const timeStr = hours + ':' + mins + ampm;
        const label = file.name + ' (' + sizeLabel + ')';
        this.activeDrawerPing.messages.push({
            sender: 'me',
            time: timeStr,
            fullTime: 'Today at ' + timeStr + ' IST',
            text: label,
            file: {
                name: file.name,
                size: sizeLabel,
                type: file.type || 'Document',
                url: blobUrl,
                thumb: '/uploads/docs/thumb_1791962446.png'
            }
        });
        e.target.value = '';
        this.$nextTick(() => {
            const el = document.getElementById('drawer-ping-messages');
            if (el) el.scrollTop = el.scrollHeight;
        });
    },
    @php
        $navFirstDocsUrl = !empty($navAccessibleProjectIds) ? route('projects.docs', (int) $navAccessibleProjectIds[0]) : route('my.bookmarks');
        $navProfileRoleBadge = match ($navUserRole) {
            'OWNER' => 'Owner',
            'ADMIN' => 'Admin',
            'CLIENT' => 'Client',
            default => '',
        };
    @endphp
    profileUser: {
        id: {{ Auth::id() ?? 0 }},
        slug: '',
        isSelf: false,
        name: '',
        firstName: '',
        initials: '',
        bg: 'bg-[#00897b]',
        roleBadge: '',
        jobTitle: '',
        avatar: null,
        docsUrl: '{{ $navFirstDocsUrl }}'
    },
    openMyProfileModal() {
        @php
            $authEmailLower = Auth::check() ? strtolower(trim(Auth::user()->email ?? '')) : '';
            $authOfficialAvatars = [
                'manjot@ajath.com' => '/uploads/avatars/22369668.png',
                'shachish@ajath.com' => '/uploads/avatars/25036340.png',
                'pawandeep@ajath.com' => '/uploads/avatars/23053551.png',
                'pawandeep.kaur.khalsa@gmail.com' => '/uploads/avatars/23053551.png',
                'gaurav@ajath.com' => '/uploads/avatars/53122994.png',
                'rajesh@ajath.com' => '/uploads/avatars/35685578.png',
                'prashant@ajath.com' => '/uploads/avatars/22369742.png',
                'rishabh@ajath.com' => '/uploads/avatars/51410494.png',
                'shiv@ajath.com' => '/uploads/avatars/52873395.png',
                'harshvardhan@ajath.com' => '/uploads/avatars/47630095.png',
            ];
            $authResolvedAvatar = $authOfficialAvatars[$authEmailLower]
                ?? ((Auth::check() && Auth::user()->avatar_url && !str_contains(Auth::user()->avatar_url, 'dicebear') && !in_array(Auth::user()->avatar_url, array_values($authOfficialAvatars), true))
                    ? Auth::user()->avatar_url
                    : null);
            $authParts = preg_split('/\s+/', trim(Auth::check() ? (Auth::user()->name ?? 'U') : 'Manjot Singh'));
            $authInitials = strtoupper(substr($authParts[0] ?? 'U', 0, 1) . (isset($authParts[1]) ? substr($authParts[1], 0, 1) : ''));
        @endphp
        this.profileUser = {
            id: {{ Auth::id() ?? 1 }},
            slug: '{{ Auth::check() ? \App\Support\Slugger::userSlug(Auth::user()) : 'manjot-singh' }}',
            isSelf: true,
            name: '{{ addslashes(Auth::user()->name ?? "Manjot Singh") }}',
            firstName: '{{ addslashes(explode(" ", trim(Auth::user()->name ?? "Manjot"))[0]) }}',
            initials: '{{ $authInitials }}',
            bg: 'bg-[#1d4ed8]',
            roleBadge: '{{ $navProfileRoleBadge }}',
            jobTitle: '{{ addslashes(Auth::user()->job_title ?: ($navUserRole === "CLIENT" ? "Client" : "Team Member")) }}',
            avatar: {!! $authResolvedAvatar ? "'" . addslashes($authResolvedAvatar) . "'" : 'null' !!},
            docsUrl: '{{ $navFirstDocsUrl }}'
        };
        this.profileModal = true;
    },
    openUserProfile(u) {
        const merged = Object.assign({
            id: 0,
            slug: '',
            isSelf: false,
            name: '',
            firstName: '',
            initials: '',
            bg: 'bg-[#00897b]',
            roleBadge: '',
            jobTitle: '',
            avatar: null,
            docsUrl: '{{ $navFirstDocsUrl }}'
        }, u);
        if (!merged.slug && this.newPingDirectory) {
            const match = this.newPingDirectory.find(p => Number(p.id) === Number(merged.id) || (merged.name && p.name.toLowerCase() === merged.name.toLowerCase()));
            if (match && match.slug) merged.slug = match.slug;
        }
        this.profileUser = merged;
        this.profileModal = true;
    },
    toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
        } else {
            if (document.exitFullscreen) { document.exitFullscreen(); }
        }
    }
}" 
@open-user-profile.window="openUserProfile($event.detail)"
@open-ping-doc.window="openPingDoc($event.detail)"
@keydown.window="if (!['INPUT', 'TEXTAREA'].includes($event.target.tagName) && !$event.target.isContentEditable && ((($event.ctrlKey || $event.metaKey || $event.shiftKey) && ($event.key === 'J' || $event.key === 'j' || $event.code === 'KeyJ')) || $event.key === '/')) { $event.preventDefault(); navDropdown = true; navSelectedIndex = 0; $nextTick(() => $refs.navSearchInput && $refs.navSearchInput.focus()); } if ($event.key === 'Escape') { navDropdown = false; pingsModal = false; profileModal = false; pingDocModal = false; }"
class="min-h-full flex flex-col font-sans antialiased selection:bg-amber-400 selection:text-slate-900">

    <!-- Top Basecamp Header (Exact Basecamp 5 Alignment: Logo Left | Search Center | Pings Right) -->
    <header class="bg-[#fbfaf8] sticky top-0 z-40 transition-all duration-150" :class="pingsModal ? 'sm:mr-[376px]' : ''">
        <div class="w-full px-3 sm:px-5">
            <div class="bc-header-bar">
                
                <!-- Left: Basecamp Logo & Switcher Dropdown + Sub-page Home Button -->
                <div class="flex items-center gap-2 shrink-0 justify-self-start min-w-0">
                    <button @click="navDropdown = !navDropdown; navSelectedIndex = -1; if(navDropdown) $nextTick(() => $refs.navSearchInput && $refs.navSearchInput.focus())" 
                            class="flex items-center gap-1.5 sm:gap-2 px-1.5 sm:px-2 py-1 rounded-full border transition-all group cursor-pointer focus:outline-none min-w-0"
                            :class="navDropdown ? 'border-[#1d70b8] bg-white text-[#1d2d35] shadow-2xs' : 'border-transparent hover:bg-slate-200/50 text-[#1d2d35]'">
                        <!-- Ajath Brand Logo -->
                        <img src="{{ asset('images/ajath-logo.png') }}?v=20261230" alt="Ajath" class="ajath-logo-light h-[24px] sm:h-[26px] w-auto object-contain shrink-0">
                        <span class="ajath-logo-dark hidden items-center gap-1.5 shrink-0">
                            <img src="{{ asset('images/logo.png') }}?v=20261230" alt="Ajath" class="w-6 h-6 object-contain">
                            <span class="font-extrabold text-[17px] tracking-[-0.03em] text-white lowercase leading-none">ajath</span>
                        </span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-[#1d2d35] stroke-[2.2] transition-transform shrink-0" :class="navDropdown ? 'rotate-180 text-blue-600' : ''"></i>
                    </button>

                    @if(!request()->routeIs('home') && !request()->routeIs('dashboard'))
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-1 text-[11.5px] sm:text-[12px] font-medium text-[#1d2d35] bg-[#f2f0ec] hover:bg-[#e6e3dd] rounded-md transition-colors whitespace-nowrap" title="Go to Home">
                        <i data-lucide="home" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Home</span>
                    </a>
                    @endif
                </div>

                <!-- Center: Persistent Basecamp 5 Search Bar (Ctrl+J) — Mathematically Centered -->
                <div class="flex items-center justify-center justify-self-center min-w-0">
                    <!-- Mobile Search Icon Button -->
                    <button type="button"
                            @click="navDropdown = true; navSelectedIndex = 0; $nextTick(() => $refs.navSearchInput && $refs.navSearchInput.focus())"
                            class="md:hidden inline-flex items-center justify-center w-8 h-8 rounded-full bg-white hover:bg-[#f2f0ec] border border-[#dcd8d0] text-[#4a4640] shrink-0 cursor-pointer"
                            title="Search or jump">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                    </button>

                    <!-- Persistent Basecamp 5 Top Search Pill (CTRL+J) -->
                    <button type="button"
                            @click="navDropdown = true; navSelectedIndex = 0; $nextTick(() => $refs.navSearchInput && $refs.navSearchInput.focus())"
                            class="hidden md:inline-flex items-center justify-between gap-3 w-[235px] lg:w-[270px] h-[34px] px-3.5 rounded-[8px] bg-white hover:bg-[#f7f5f2] border border-[#dcd8d0] text-[12px] text-[#6d6a65] transition-colors cursor-pointer shadow-[0_1px_2px_rgba(0,0,0,0.03)]"
                            title="Search or jump anywhere (Ctrl+J or Shift+J)">
                        <span class="truncate">Go, jump, or search...</span>
                        <span class="inline-flex items-center gap-0.5 shrink-0">
                            <kbd class="px-1 py-0.5 text-[9px] font-semibold font-sans bg-[#f4f2ee] text-[#6d6a65] border border-[#d6d2c9] rounded-[3px] leading-none">CTRL</kbd>
                            <kbd class="px-1 py-0.5 text-[9px] font-semibold font-sans bg-[#f4f2ee] text-[#6d6a65] border border-[#d6d2c9] rounded-[3px] leading-none">J</kbd>
                        </span>
                    </button>
                </div>

                <!-- Basecamp Jump & Navigation Dropdown Menu (Centered in header bar on desktop, full-width on mobile) -->
                <div x-show="navDropdown" 
                     x-cloak 
                     @click.outside="navDropdown = false" 
                     class="fixed inset-x-2 top-2 sm:absolute sm:inset-x-auto sm:top-2 sm:left-1/2 sm:-translate-x-1/2 bg-white rounded-[14px] shadow-[0_8px_32px_rgba(0,0,0,0.18)] border border-[#e5e2dc] px-3.5 py-3.5 w-auto sm:w-[492px] max-w-[96vw] max-h-[88vh] overflow-y-auto z-50 font-sans text-left">
                        <!-- Mobile Close Header -->
                        <div class="flex sm:hidden items-center justify-between pb-2.5 mb-2.5 border-b border-[#ece9e2]">
                            <span class="text-[14px] font-extrabold text-[#1d2d35]">Jump &amp; Search</span>
                            <button type="button" @click="navDropdown = false" class="p-1.5 rounded-full hover:bg-[#f2f0ec] text-[#1d2d35] cursor-pointer" aria-label="Close navigation menu">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        
                        <!-- 1. Top 4 Navigation Tiles (Activity, Calendar, Reports, Everything) -->
                        <div class="grid grid-cols-4 gap-2 mb-3">
                            <!-- Activity -->
                            <a href="{{ route('my.activity', ['scope' => 'all']) }}" class="h-[76px] bg-[#f5f5f5] hover:bg-[#ebebeb] rounded-[10px] px-2 flex flex-col items-center justify-center gap-1.5 transition-colors group cursor-pointer text-center">
                                <svg class="w-[24px] h-[24px] text-[#1d2d35]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 17 9 11 13 15 21 7"/>
                                </svg>
                                <span class="text-[14.5px] font-normal text-[#1d2d35] leading-none">Activity</span>
                            </a>

                            <!-- Calendar -->
                            <a href="{{ route('my.events') }}" class="h-[76px] bg-[#f5f5f5] hover:bg-[#ebebeb] rounded-[10px] px-2 flex flex-col items-center justify-center gap-1.5 transition-colors group cursor-pointer text-center">
                                <svg class="w-[24px] h-[24px] text-[#1d2d35]" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M7 2a1 1 0 011 1v1h8V3a1 1 0 112 0v1h1.5A2.5 2.5 0 0122 6.5v13a2.5 2.5 0 01-2.5 2.5h-15A2.5 2.5 0 012 19.5v-13A2.5 2.5 0 014.5 4H6V3a1 1 0 011-1zm-3 7v10.5a.5.5 0 00.5.5h15a.5.5 0 00.5-.5V9H4zm3.5 3h2a.5.5 0 01.5.5v2a.5.5 0 01-.5.5h-2a.5.5 0 01-.5-.5v-2a.5.5 0 01.5-.5zm5 0h2a.5.5 0 01.5.5v2a.5.5 0 01-.5.5h-2a.5.5 0 01-.5-.5v-2a.5.5 0 01.5-.5z"/>
                                </svg>
                                <span class="text-[14.5px] font-normal text-[#1d2d35] leading-none">Calendar</span>
                            </a>

                            <!-- Reports -->
                            <a href="{{ route('reports.index') }}" class="h-[76px] bg-[#f5f5f5] hover:bg-[#ebebeb] rounded-[10px] px-2 flex flex-col items-center justify-center gap-1.5 transition-colors group cursor-pointer text-center">
                                <svg class="w-[24px] h-[24px] text-[#1d2d35]" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M11 2.05V13h10.95A10.001 10.001 0 0112 22C6.477 22 2 17.523 2 12c0-5.185 3.947-9.449 9-9.95zm2 0A10.003 10.003 0 0121.95 11H13V2.05z"/>
                                </svg>
                                <span class="text-[14.5px] font-normal text-[#1d2d35] leading-none">Reports</span>
                            </a>

                            <!-- Everything -->
                            <a href="{{ route('everything.index') }}" class="h-[76px] bg-[#f5f5f5] hover:bg-[#ebebeb] rounded-[10px] px-2 flex flex-col items-center justify-center gap-1.5 transition-colors group cursor-pointer text-center">
                                <svg class="w-[24px] h-[24px] text-[#1d2d35]" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                                </svg>
                                <span class="text-[14.5px] font-normal text-[#1d2d35] leading-none">Everything</span>
                            </a>
                        </div>

                        <!-- 2. Search & Jump Input -->
                        <div class="mb-3.5 relative">
                            <input x-ref="navSearchInput" 
                                   x-model="navSearchQuery"
                                   @input="navSelectedIndex = 0"
                                   @keydown.arrow-down.prevent="navSelectedIndex = Math.min(navSelectedIndex + 1, 25)"
                                   @keydown.arrow-up.prevent="navSelectedIndex = Math.max(navSelectedIndex - 1, 0)"
                                   @keydown.enter.prevent="if ($event.shiftKey && navSearchQuery.trim() !== '') { window.location.href = '{{ route('search.index') }}?q=' + encodeURIComponent(navSearchQuery.trim()) + (includeArchivedSearch ? '&archived=1' : ''); return; } const activeEl = $el.closest('[x-show]').querySelector('[data-nav-active=true]'); if (activeEl && activeEl.href) { window.location.href = activeEl.href; } else if (navSearchQuery.trim() !== '') { window.location.href = '{{ route('search.index') }}?q=' + encodeURIComponent(navSearchQuery.trim()); }"
                                   type="text" 
                                   placeholder="Search or jump to a project, person, or recent page" 
                                   :class="navSearchQuery.trim() !== '' ? 'pr-[132px]' : 'pr-3'"
                                   class="w-full h-[43px] pl-3 bg-white border-[1.5px] border-[#1b6ac9] rounded-[7px] text-[15.5px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none">

                            <!-- "Search for this" inline button inside input when typing -->
                            <a x-show="navSearchQuery.trim() !== ''"
                               x-cloak
                               :href="'{{ route('search.index') }}?q=' + encodeURIComponent(navSearchQuery.trim()) + (includeArchivedSearch ? '&archived=1' : '')"
                               class="absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-[5px] bg-[#f2f0ec] hover:bg-[#e5e2dc] text-[#1d2d35] text-[12.5px] font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-[#1d2d35]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                </svg>
                                <span>Search for this</span>
                            </a>
                        </div>

                        <!-- 3. Section: Recently visited -->
                        <div class="mb-3.5 pb-3.5 border-b border-[#ece9e2]" x-show="navSearchQuery === '' || 'campfire files posted to this chat ajath infotech hq birthday list to-dos ride my cars (edward) - for ndc homes'.includes(navSearchQuery.toLowerCase())">
                            <h3 class="text-[14.5px] font-bold text-[#1d2d35] mb-2">Recently visited</h3>
                            <div class="space-y-1">
                                <!-- Search-Matched Recently Visited Project: Ride My Cars (Edward) - for NDC Homes -->
                                <a href="{{ route('projects.show', 26) }}"
                                   x-show="navSearchQuery.trim() !== '' && 'ride my cars (edward) - for ndc homes'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 0"
                                   :data-nav-active="navSelectedIndex === 0 && 'ride my cars (edward) - for ndc homes'.includes(navSearchQuery.toLowerCase())"
                                   :class="navSelectedIndex === 0 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-2 py-1 -mx-1.5 rounded-full text-[15px] transition-colors group">
                                    <span class="w-[24px] h-[24px] rounded-full bg-[#6d6a65]/30 text-[#1d2d35] inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 3C6.5 3 2 7.5 2 13c0 2.1.7 4 1.8 5.6L9 11l3.5 4.5 2.5-3.5 5.2 6.6c1.1-1.6 1.8-3.5 1.8-5.6 0-5.5-4.5-10-10-10z"/></svg>
                                    </span>
                                    <div class="truncate">
                                        <span class="font-semibold">Ride My Cars (Edward)</span>
                                        <span :class="navSelectedIndex === 0 ? 'text-white/90' : 'text-[#6d6a65] group-hover:text-white/90'" class="text-[13.5px]"> - for NDC Homes</span>
                                    </div>
                                </a>

                                <!-- Item 1: Campfire - Ajath Infotech Pvt Ltd HQ -->
                                <a href="{{ route('projects.chat', 4) }}" 
                                   x-show="navSearchQuery === '' || 'campfire - ajath infotech pvt ltd hq'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 0"
                                   :data-nav-active="navSelectedIndex === 0 && (navSearchQuery === '' || 'campfire - ajath infotech pvt ltd hq'.includes(navSearchQuery.toLowerCase()))"
                                   :class="navSelectedIndex === 0 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15.5px] transition-colors group">
                                    <span class="w-[25px] h-[25px] rounded-full bg-[#49a3df] text-white inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                                    </span>
                                    <div class="truncate">
                                        <span>Campfire</span>
                                        <span :class="navSelectedIndex === 0 ? 'text-white/90' : 'text-[#6d6a65] group-hover:text-white/90'" class="text-[13.5px]"> - Ajath Infotech Pvt Ltd HQ</span>
                                    </div>
                                </a>

                                <!-- Item 2: Files posted to this chat -->
                                <a href="{{ route('projects.chat', 4) }}" 
                                   x-show="navSearchQuery === '' || 'files posted to this chat'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 1"
                                   :data-nav-active="navSelectedIndex === 1"
                                   :class="navSelectedIndex === 1 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15.5px] transition-colors group">
                                    <span class="w-[25px] h-[25px] rounded-full bg-[#f5a623] text-white inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                    </span>
                                    <span class="truncate">Files posted to this chat</span>
                                </a>

                                <!-- Item 3: Ajath Infotech Pvt Ltd HQ -->
                                <a href="{{ route('projects.show', 4) }}" 
                                   x-show="navSearchQuery === '' || 'ajath infotech pvt ltd hq'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 2"
                                   :data-nav-active="navSelectedIndex === 2"
                                   :class="navSelectedIndex === 2 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15.5px] transition-colors group">
                                    <span class="w-[25px] h-[25px] rounded-full bg-[#f5a623] text-white inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                    </span>
                                    <span class="truncate">Ajath Infotech Pvt Ltd HQ</span>
                                </a>

                                <!-- Item 4: Birthday List - Ajath Infotech Pvt Ltd HQ -->
                                <a href="{{ route('projects.tasks', ['id' => 4, 'list' => 'Birthday List']) }}" 
                                   x-show="navSearchQuery === '' || 'birthday list - ajath infotech pvt ltd hq'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 3"
                                   :data-nav-active="navSelectedIndex === 3"
                                   :class="navSelectedIndex === 3 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15.5px] transition-colors group">
                                    <span class="w-[25px] h-[25px] rounded-full bg-[#2ea44f] text-white inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    <div class="truncate">
                                        <span>Birthday List</span>
                                        <span :class="navSelectedIndex === 3 ? 'text-white/90' : 'text-[#6d6a65] group-hover:text-white/90'" class="text-[13.5px]"> - Ajath Infotech Pvt Ltd HQ</span>
                                    </div>
                                </a>

                                <!-- Item 5: To-dos - Ajath Infotech Pvt Ltd HQ -->
                                <a href="{{ route('projects.tasks', 4) }}" 
                                   x-show="navSearchQuery === '' || 'to-dos - ajath infotech pvt ltd hq'.includes(navSearchQuery.toLowerCase())"
                                   @mouseenter="navSelectedIndex = 4"
                                   :data-nav-active="navSelectedIndex === 4"
                                   :class="navSelectedIndex === 4 ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15.5px] transition-colors group">
                                    <span class="w-[25px] h-[25px] rounded-full bg-[#2ea44f] text-white inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    <div class="truncate">
                                        <span>To-dos</span>
                                        <span :class="navSelectedIndex === 4 ? 'text-white/90' : 'text-[#6d6a65] group-hover:text-white/90'" class="text-[13.5px]"> - Ajath Infotech Pvt Ltd HQ</span>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- 4. Section: Projects — See all -->
                        @php
                            $pinnedOrder = [
                                'Ajath Infotech Pvt Ltd HQ' => 1,
                                'Ajath Management - 2026' => 2,
                                'Budfit' => 3,
                                'Dubbly - Video Enhancement' => 4,
                                'Readiverse - AI Development' => 5,
                                'Taskmaster App' => 6,
                                'Stalker AI x Orahi' => 7,
                                'Urban Racks x BrancoSoft' => 8,
                                'Urban Racks x Brancosoft' => 8,
                                'HARSAC Website Development' => 9,
                                'HRMS - Sena Bhawan' => 10,
                            ];
                            $accessOrder = [
                                'Ajath Infotech Pvt Ltd HQ' => 1,
                                'Ajath Management - 2026' => 2,
                                'Budfit' => 3,
                                'Dubbly - Video Enhancement' => 4,
                                'Readiverse - AI Development' => 5,
                                'Taskmaster App' => 6,
                                'Stalker AI x Orahi' => 7,
                                'Urban Racks x BrancoSoft' => 8,
                                'Urban Racks x Brancosoft' => 8,
                                'HARSAC Website Development' => 9,
                                'HRMS - Sena Bhawan' => 10,
                                'Tender' => 11,
                                'Ride My Cars (Edward)' => 12,
                                'Name the project' => 13,
                                'ClubGo' => 14,
                                'Exibine Mobile App' => 15,
                                'Adhyatmah Bharat Version 2.0' => 16,
                                'BIPL APP' => 17,
                                'Adhyatmah Bharat - e Commerce App and Website' => 18,
                                'Gradmo (Ed.Tech) Mobile Apps' => 19,
                                'Three Parcel App' => 20,
                            ];
                            $dropdownProjects = \App\Models\Project::whereNotIn('id', [6, 12, 19, 30, 32])
                                ->when(!$navIsFullAccess, function ($q) use ($navAccessibleProjectIds) {
                                    $q->whereIn('id', $navAccessibleProjectIds ?: [0]);
                                })
                                ->get()
                                ->sortBy(function ($p) use ($accessOrder) {
                                    return sprintf('%02d_%s', $accessOrder[$p->name] ?? 99, strtolower($p->name));
                                });
                            $projectSubtitles = [
                                'Ajath Infotech Pvt Ltd HQ' => 'Company-wide announcemen...',
                                'Budfit' => 'for Healthline - Budget fit',
                                'Dubbly - Video Enhancement' => 'for Healthline',
                                'Readiverse - AI Development' => 'for Healthline',
                                'Taskmaster App' => 'for Healthline',
                                'Stalker AI x Orahi' => 'for Stalkre',
                                'Urban Racks x BrancoSoft' => 'for Urban Racks',
                                'Urban Racks x Brancosoft' => 'for Urban Racks',
                                'HARSAC Website Development' => 'for Client',
                                'HRMS - Sena Bhawan' => 'for Client',
                                'Ride My Cars (Edward)' => 'for NDC Homes',
                                'ClubGo' => 'for ClubGo',
                                'Exibine Mobile App' => 'for Universal Business Identity App',
                                'BIPL APP' => 'for BIPL',
                            ];
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-[14.5px] font-bold text-[#1d2d35] mb-2">
                                <span>
                                    Projects
                                    <span x-show="navSearchQuery.trim() === ''" class="font-normal text-[#6d6a65]">– <a href="{{ route('projects.index') }}" class="text-[#6d6a65] hover:text-[#1d2d35] font-normal underline">See all</a></span>
                                </span>
                            </div>
                            <div class="max-h-[268px] overflow-y-auto space-y-1 pr-1">
                                <!-- Dynamic Folders (e.g. "New folder" / "No projects") matching media_1793274344519_1e749251.jpg -->
                                <template x-for="folder in folders" :key="folder.id">
                                    <div x-show="navSearchQuery.trim() === ''" class="pb-1">
                                        <div class="flex items-center gap-2.5 py-0.5 text-[#1d2d35] text-[15.5px]">
                                            <span class="w-[25px] h-[22px] inline-flex items-center justify-center flex-shrink-0 text-[#6d6a65]">
                                                <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>
                                            </span>
                                            <span class="truncate" x-text="folder.name"></span>
                                        </div>
                                        <div class="pl-[35px] text-[13.5px] italic text-[#8c8881] leading-tight">
                                            No projects
                                        </div>
                                    </div>
                                </template>

                                @foreach($dropdownProjects as $idx => $p)
                                @php
                                    $sub = $projectSubtitles[$p->name] ?? ($p->client_subtitle ? 'for ' . $p->client_subtitle : $p->description);
                                    $isStarredProj = isset($pinnedOrder[$p->name]);
                                    $isArchivedProj = ($p->status === 'ARCHIVED');
                                    $navIdx = 5 + $loop->index;
                                    $navProjSearch = strtolower(preg_replace('/\s+/', ' ', trim($p->name . ' ' . $sub)));
                                @endphp
                                <a href="{{ route('projects.show', $p->id) }}" 
                                   x-show="({{ $isArchivedProj ? 'includeArchivedSearch' : 'true' }}) && ((navSearchQuery.trim() === '' && {{ $loop->index < 20 && !$isArchivedProj ? 'true' : 'false' }}) || (navSearchQuery.trim() !== '' && {{ \Illuminate\Support\Js::from($navProjSearch, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(navSearchQuery.toLowerCase())))"
                                   @mouseenter="navSelectedIndex = {{ $navIdx }}"
                                   :data-nav-active="navSelectedIndex === {{ $navIdx }}"
                                   :class="navSelectedIndex === {{ $navIdx }} ? 'bg-[#1b6ac9] text-white' : 'text-[#1d2d35] hover:bg-[#1b6ac9] hover:text-white'"
                                   class="flex items-center gap-2.5 px-1.5 py-1 -mx-1.5 rounded-full text-[15px] transition-colors group">
                                    @if($isStarredProj)
                                        <span class="w-[24px] h-[24px] rounded-full bg-[#f5a623] text-white inline-flex items-center justify-center flex-shrink-0">
                                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        </span>
                                    @else
                                        <span class="w-[24px] h-[24px] rounded-full bg-[#6d6a65]/30 text-[#1d2d35] inline-flex items-center justify-center flex-shrink-0">
                                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M12 3C6.5 3 2 7.5 2 13c0 2.1.7 4 1.8 5.6L9 11l3.5 4.5 2.5-3.5 5.2 6.6c1.1-1.6 1.8-3.5 1.8-5.6 0-5.5-4.5-10-10-10z"/></svg>
                                        </span>
                                    @endif
                                    <div class="flex items-baseline gap-1.5 truncate">
                                        <span class="truncate">{{ $p->name }}</span>
                                        @if($sub)
                                        <span :class="navSelectedIndex === {{ $navIdx }} ? 'text-white/90' : 'text-[#6d6a65] group-hover:text-white/90'" class="font-normal truncate text-[13.5px]">- {{ $sub }}</span>
                                        @endif
                                    </div>
                                </a>
                                @endforeach
                            </div>
                        </div>

                        <!-- 5. Search Footer: "Search inside all projects [SHIFT][RETURN]" & "Include archived projects" toggle (Matches media_1793293525276_f6e7b7f7.jpg) -->
                        <div x-show="navSearchQuery.trim() !== ''"
                             x-cloak
                             class="mt-3 pt-3 border-t border-[#ece9e2] space-y-2.5">
                            <a :href="'{{ route('search.index') }}?q=' + encodeURIComponent(navSearchQuery.trim()) + (includeArchivedSearch ? '&archived=1' : '')"
                               class="flex items-center justify-between px-1.5 py-1 -mx-1.5 rounded-full hover:bg-[#f2f0ec] transition-colors cursor-pointer group">
                                <div class="flex items-center gap-2.5 text-[14.5px] text-[#1d2d35]">
                                    <span class="w-[24px] h-[24px] rounded-full bg-[#6d6a65]/25 text-[#1d2d35] inline-flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="7"/>
                                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                        </svg>
                                    </span>
                                    <span>Search inside all projects</span>
                                </div>
                                <div class="flex items-center gap-1 flex-shrink-0">
                                    <span class="px-1.5 py-0.5 rounded-[3px] border border-[#8c8881]/70 text-[10px] font-bold uppercase tracking-wider text-[#6d6a65]">SHIFT</span>
                                    <span class="px-1.5 py-0.5 rounded-[3px] border border-[#8c8881]/70 text-[10px] font-bold uppercase tracking-wider text-[#6d6a65]">RETURN</span>
                                </div>
                            </a>

                            <div class="flex items-center justify-between pt-0.5">
                                <span class="text-[14.5px] text-[#1d2d35]">Include archived projects</span>
                                <button type="button"
                                        @click="includeArchivedSearch = !includeArchivedSearch"
                                        :class="includeArchivedSearch ? 'border-[#2573d8] bg-[#2573d8]/15' : 'border-[#8c8881]/70 bg-transparent'"
                                        class="w-[42px] h-[22px] rounded-[5px] border p-0.5 flex items-center transition-colors cursor-pointer">
                                    <span :class="includeArchivedSearch ? 'translate-x-[18px] bg-[#2573d8]' : 'translate-x-0 bg-[#8c8881]'"
                                          class="w-[16px] h-[16px] rounded-[3px] transition-transform block"></span>
                                </button>
                            </div>
                        </div>

                </div>

                <!-- Right: Clean Basecamp 5 Pings + Notifications Trigger -->
                <div class="flex items-center justify-end gap-1.5 shrink-0 justify-self-end min-w-0">
                    <button x-show="!pingsModal"
                            @click="pingsModal = true"
                            :class="silencingNotifications ? 'bg-[#f2f0ec] hover:bg-[#e8e5df] text-[#1d2d35] border-[#e5e2dc]' : 'bg-transparent hover:bg-[#efede8] text-[#1d2d35] border-transparent'"
                            class="flex items-center gap-1.5 px-2 sm:px-2.5 py-1.5 font-medium text-[11.5px] sm:text-[12px] rounded-[8px] border transition-all cursor-pointer whitespace-nowrap">
                        <template x-if="!silencingNotifications">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#1d2d35] fill-current shrink-0" viewBox="0 0 24 24">
                                    <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                                </svg>
                                <span class="hidden sm:inline">Pings +</span>
                                <span class="sm:hidden">Pings</span>
                                <template x-if="showUnreadCount && unreadCount > 0 && !allRead">
                                    <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-[#e53935] text-white text-[10px] font-bold inline-flex items-center justify-center leading-none" x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
                                </template>
                                <template x-if="(!showUnreadCount || unreadCount === 0) && !allRead">
                                    <span class="w-2 h-2 rounded-full bg-[#e53935]"></span>
                                </template>
                                <span class="hidden sm:inline" x-text="!allRead && unreadCount > 0 ? 'New for you' : 'Notifications'">Notifications</span>
                            </span>
                        </template>
                        <template x-if="silencingNotifications">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#c84b31]" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M3.28 2.22a.75.75 0 00-1.06 1.06l18.5 18.5a.75.75 0 101.06-1.06l-2.34-2.34H19a1 1 0 00.8-1.6l-1.3-1.73V10a6.5 6.5 0 00-5.25-6.38V3a1.25 1.25 0 10-2.5 0v.62c-.86.17-1.67.51-2.38.98L3.28 2.22zM6.5 10c0-.47.05-.93.15-1.37l9.22 9.22H5a1 1 0 01-.8-1.6l1.3-1.73V10zm3.05 9.5a2.5 2.5 0 004.9 0h-4.9z"/>
                                </svg>
                                <span class="hidden sm:inline">Pings + Notifications</span>
                                <span class="sm:hidden">Silenced</span>
                            </span>
                        </template>
                    </button>
                </div>

            </div>
        </div>
    </header>

    <!-- Global Flash Alerts -->
    @if(session('success'))
    <div class="bg-emerald-600 text-white text-xs font-semibold px-4 py-2 shadow-sm text-center flex items-center justify-center gap-2 animate-in fade-in" :class="pingsModal ? 'sm:mr-[376px]' : ''">
        <i data-lucide="check-circle" class="w-4 h-4"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="bg-rose-600 text-white text-xs font-semibold px-4 py-2 shadow-sm text-center flex items-center justify-center gap-2 animate-in fade-in" :class="pingsModal ? 'sm:mr-[376px]' : ''">
        <i data-lucide="alert-circle" class="w-4 h-4"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <!-- Main Content Container (Resizes Left Cleanly When Right Pings Drawer Is Open) -->
    <main class="flex-1 pt-0 pb-14 min-w-0 transition-all duration-150"
          :class="pingsModal ? 'w-full sm:w-auto sm:mr-[376px] px-3 sm:px-5 lg:px-6' : 'max-w-[1440px] w-full mx-auto px-3 sm:px-5 lg:px-6'">
        @yield('content')
    </main>

    <!-- Basecamp Floating Bottom Dock: My Stuff (Matches Basecamp 5 Height & Border Alignment) -->
    <div class="fixed bottom-0 left-0 z-40 bg-white border-t border-[#e4e7ec] px-3 sm:px-5 h-[44px] flex items-center transition-all duration-150"
         :class="pingsModal ? 'right-0 sm:right-[376px]' : 'right-0'">
        <div class="w-full flex items-center justify-between">
            <!-- Left: Current User Avatar Profile & "My Account" Popover -->
            @auth
            <div class="relative" x-data="{ accountMenu: false, dockOoo: localStorage.getItem('bc_ooo_active') === '1' }">
                <button type="button" 
                        @click="accountMenu = !accountMenu" 
                        class="flex items-center gap-2 group cursor-pointer focus:outline-none" 
                        title="My Account">
                    <span class="relative w-7 h-7 rounded-full overflow-hidden border border-slate-300 shadow-2xs group-hover:scale-105 transition-transform inline-flex items-center justify-center {{ $authResolvedAvatar ? '' : 'bg-[#0d9488] text-white font-bold text-[11px]' }}">
                        @if($authResolvedAvatar)
                            <img src="{{ $authResolvedAvatar }}" 
                                 class="w-full h-full object-cover">
                        @else
                            <span>{{ $authInitials }}</span>
                        @endif
                        @if($authEmailLower === 'manjot@ajath.com' || Auth::id() == 1)
                            <span x-show="dockOoo" class="absolute bottom-0 inset-x-0 h-[38%] bg-[#facc15] flex items-center justify-center">
                                <span class="text-[6.5px] font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>
                            </span>
                        @endif
                    </span>
                </button>

                <!-- My Account Popover (Matches screenshot media_1793216011051_5814849e.png) -->
                <div x-show="accountMenu" 
                     x-cloak 
                     @click.outside="accountMenu = false" 
                     class="absolute bottom-9 left-0 z-50 w-56 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2.5 animate-in fade-in zoom-in-95">
                    
                    <div class="px-4 pb-2 border-b border-slate-100">
                        <h4 class="text-xs font-black text-[#9c2f0f] tracking-wide">My Account</h4>
                    </div>

                    <div class="py-1 text-xs font-bold text-slate-700">
                        <a href="{{ route('my.profile') }}" @click.prevent="accountMenu = false; openMyProfileModal()" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 hover:text-slate-900 transition-colors cursor-pointer">
                            <i data-lucide="user" class="w-4 h-4 text-slate-500"></i>
                            <span>My Profile</span>
                        </a>

                        <a href="{{ route('my.drafts') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                            <i data-lucide="file-text" class="w-4 h-4 text-slate-500"></i>
                            <span>My Drafts</span>
                        </a>

                        <a href="{{ route('my.boosts') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                            <i data-lucide="rocket" class="w-4 h-4 text-slate-500"></i>
                            <span>My Boosts</span>
                        </a>

                        <a href="{{ route('my.settings') }}" class="flex items-center gap-3 px-4 py-2 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                            <i data-lucide="settings" class="w-4 h-4 text-slate-500"></i>
                            <span>Account & Settings</span>
                        </a>

                        <div class="pt-1 mt-1 border-t border-slate-100">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2 text-rose-600 hover:bg-rose-50 transition-colors text-left font-bold cursor-pointer">
                                    <i data-lucide="log-out" class="w-4 h-4 text-rose-500"></i>
                                    <span>Log out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="w-6"></div>
            @endauth

            <!-- Center: My Tasks, My Events, My Bookmarks, My Activity, My Notes, Invoices & Billing, CRM Activity, Tickets -->
            <nav class="flex-1 flex items-center justify-start md:justify-center gap-1.5 sm:gap-2 lg:gap-3 text-[11px] sm:text-[11.5px] lg:text-[12px] font-normal text-[#1d2d35] overflow-x-auto bc-no-scrollbar py-0.5 mx-2 min-w-0">
                <a href="{{ request()->routeIs('my.tasks') ? route('home') : route('my.tasks') }}" class="transition-colors whitespace-nowrap shrink-0 {{ request()->routeIs('my.tasks') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline' }}">
                    <span class="hidden lg:inline">My </span>Tasks
                </a>
                <a href="{{ request()->routeIs('my.events') ? route('home') : route('my.events') }}" class="transition-colors whitespace-nowrap shrink-0 {{ request()->routeIs('my.events') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline' }}">
                    <span class="hidden lg:inline">My </span>Events
                </a>
                <a href="{{ request()->routeIs('my.bookmarks') ? route('home') : route('my.bookmarks') }}" class="transition-colors whitespace-nowrap shrink-0 {{ request()->routeIs('my.bookmarks') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline' }}">
                    <span class="hidden lg:inline">My </span>Bookmarks
                </a>
                @php $isMyOwnActivity = request()->routeIs('my.activity') && !request()->has('user_id') && !request()->has('scope'); @endphp
                <a href="{{ $isMyOwnActivity ? route('home') : route('my.activity') }}" class="transition-colors whitespace-nowrap shrink-0 {{ $isMyOwnActivity ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline' }}">
                    <span class="hidden lg:inline">My </span>Activity
                </a>
                <a href="{{ request()->routeIs('my.notes') ? route('home') : route('my.notes') }}" class="transition-colors whitespace-nowrap shrink-0 {{ request()->routeIs('my.notes') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline' }}">
                    <span class="hidden lg:inline">My </span>Notes
                </a>
                @if(isset($navUserRole) && in_array(strtoupper((string) $navUserRole), ['OWNER', 'ADMIN'], true))
                    <a href="{{ request()->routeIs('invoices.*') || request()->routeIs('projects.invoices') ? route('home') : route('invoices.index') }}" class="transition-colors whitespace-nowrap shrink-0 inline-flex items-center gap-1 {{ request()->routeIs('invoices.*') || request()->routeIs('projects.invoices') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline text-[#1b6ac9] font-medium' }}">
                        <span class="hidden xl:inline">Invoices &amp; </span><span>Billing</span>
                    </a>
                    <a href="{{ request()->routeIs('crm.activity') ? route('home') : route('crm.activity') }}" class="transition-colors whitespace-nowrap shrink-0 inline-flex items-center gap-1 {{ request()->routeIs('crm.activity') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline text-[#7c3aed] font-semibold' }}">
                        <span>CRM<span class="hidden sm:inline"> Activity</span></span>
                    </a>
                @endif
                @php
                    $dockOpenTickets = 0;
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('support_tickets')) {
                            $dtq = \App\Models\SupportTicket::where('organization_id', (int) session('active_org_id', 1))->where('status', 'OPEN');
                            if (isset($navUserRole) && strtoupper((string) $navUserRole) === 'CLIENT') {
                                $dtq->where(fn ($q) => $q->where('created_by', Auth::id())->orWhere('assigned_to', Auth::id()));
                            }
                            $dockOpenTickets = $dtq->count();
                        }
                    } catch (\Throwable $e) {}
                @endphp
                <a href="{{ request()->routeIs('tickets.*') ? route('home') : route('tickets.index') }}" class="transition-colors whitespace-nowrap shrink-0 inline-flex items-center gap-1 {{ request()->routeIs('tickets.*') ? 'bg-[#1d2d35] text-white font-semibold px-2.5 lg:px-3 py-1 rounded-[6px]' : 'px-1 lg:px-1.5 py-1 hover:underline text-[#f26b4e] font-semibold' }}">
                    <span>Tickets</span>
                    @if($dockOpenTickets > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-[#f26b4e] text-white text-[10px] font-extrabold leading-none">{{ $dockOpenTickets }}</span>
                    @endif
                </a>
            </nav>

            <!-- Right: Maya Multi-Agent AI Hub (HR, Client, PM, UI/UX, iOS, Android, Backend, QA, DevOps) -->
            @php
                $mayaIsClient = isset($navUserRole) && strtoupper((string) $navUserRole) === 'CLIENT';
                $mayaOrgId = (int) session('active_org_id', 1);
                $mayaService = app(\App\Services\MayaAgentService::class);
                $mayaAgentsList = $mayaService->getAgentsForOrg($mayaOrgId, $mayaIsClient);
                $mayaDefaultSlug = $mayaIsClient ? 'client' : 'hr';
                $mayaAvatarUrl = asset('images/maya-avatar.jpg');
            @endphp
            <script>
                window.BC_MAYA_AGENTS = {!! json_encode($mayaAgentsList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
                window.bcSupportWidgetData = function () {
                    const isClient = {{ $mayaIsClient ? 'true' : 'false' }};
                    const initialAgents = Array.isArray(window.BC_MAYA_AGENTS) && window.BC_MAYA_AGENTS.length ? window.BC_MAYA_AGENTS : [];
                    const defaultSlug = '{{ $mayaDefaultSlug }}';
                    const userName = '{{ addslashes(Auth::user()->name ?? 'there') }}';
                    const findBySlug = (list, slug) => list.find((a) => a.slug === slug) || list[0] || {
                        slug: defaultSlug,
                        name: isClient ? 'Client Support' : 'HR Support',
                        short: isClient ? 'CS' : 'HR',
                        color: isClient ? '#1b74d8' : '#f26b4e',
                        tagline: isClient ? 'Project updates, GST invoices & escalations' : 'Leave, payroll, onboarding & HR policies',
                        quick_replies: []
                    };
                    const startAgent = findBySlug(initialAgents, defaultSlug);

                    return {
                        supportOpen: false,
                        supportTab: 'contact',
                        agents: initialAgents,
                        activeSlug: startAgent.slug,
                        agentPickerOpen: false,
                        createAgentOpen: false,
                        newAgentName: '',
                        newAgentTagline: '',
                        newAgentSaving: false,
                        newAgentError: '',
                        isClient: isClient,
                        mayaAvatar: '{{ $mayaAvatarUrl }}',
                        guideSearch: '',
                        selectedGuide: null,
                        aiInput: '',
                        aiTyping: false,
                        ticketStats: { total: 0, open: 0, closed: 0, hr_acknowledged: 0 },
                        recentTickets: [],
                        ticketsLoaded: false,
                        ticketSubject: '',
                        ticketDept: defaultSlug,
                        ticketPriority: 'MEDIUM',
                        ticketSaving: false,
                        ticketNotice: '',
                        quickReplies: Array.isArray(startAgent.quick_replies) ? startAgent.quick_replies : [],
                        aiMessages: [
                            {
                                role: 'assistant',
                                agentSlug: startAgent.slug,
                                agentName: startAgent.name,
                                agentColor: startAgent.color,
                                time: 'Just now',
                                text: isClient
                                    ? 'Hi ' + userName + '! I’m Maya (Client Support). Ask me about project status, deliverables, GST invoices, or escalations.'
                                    : 'Hi ' + userName + '! I’m Maya — your Ajath AI Team Hub with ' + initialAgents.length + ' specialist agents (HR, Client Support, Project Manager, UI/UX, iOS, Android, Backend, QA & DevOps). Pick any specialist above or ask me right here.'
                            }
                        ],
                        currentAgent() {
                            return findBySlug(this.agents, this.activeSlug);
                        },
                        switchAgent(slug, silent = false) {
                            const target = findBySlug(this.agents, this.isClient ? 'client' : slug);
                            if (!target) return;
                            const changed = this.activeSlug !== target.slug;
                            this.activeSlug = target.slug;
                            this.supportTab = 'contact';
                            this.agentPickerOpen = false;
                            this.createAgentOpen = false;
                            this.quickReplies = Array.isArray(target.quick_replies) ? target.quick_replies : [];
                            if (changed && !silent) {
                                this.aiMessages.push({
                                    role: 'assistant',
                                    agentSlug: target.slug,
                                    agentName: target.name,
                                    agentColor: target.color,
                                    time: 'Just now',
                                    text: 'Switched to Maya · ' + target.name + '. ' + (target.tagline || 'How can I help?')
                                });
                                this.scrollChatToBottom();
                            }
                        },
                        switchDepartment(dept) {
                            this.switchAgent(dept);
                        },
                        loadTickets() {
                            const self = this;
                            fetch('{{ route('tickets.index') }}', { headers: { 'Accept': 'application/json' } })
                                .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                                .then(function(data) {
                                    self.ticketsLoaded = true;
                                    if (data && data.stats) self.ticketStats = data.stats;
                                    if (data && Array.isArray(data.tickets)) self.recentTickets = data.tickets;
                                })
                                .catch(function() {});
                        },
                        createQuickTicket() {
                            const subj = (this.ticketSubject || '').trim();
                            if (!subj || this.ticketSaving) return;
                            this.ticketSaving = true;
                            this.ticketNotice = '';
                            const self = this;
                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            fetch('{{ route('tickets.store') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token
                                },
                                body: JSON.stringify({
                                    subject: subj,
                                    department: this.isClient ? 'client' : (this.ticketDept || 'hr'),
                                    priority: this.ticketPriority || 'MEDIUM',
                                    auto_hr_ack: !this.isClient
                                })
                            })
                            .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                            .then(function(data) {
                                self.ticketSaving = false;
                                self.ticketSubject = '';
                                if (data && data.ticket) {
                                    self.ticketNotice = 'Created ' + data.ticket.ticket_number + (data.ticket.hr_acknowledged ? ' · Acknowledged by Maya HR Agent' : '');
                                }
                                self.loadTickets();
                            })
                            .catch(function() {
                                self.ticketSaving = false;
                                self.ticketNotice = 'Could not create ticket.';
                            });
                        },
                        ticketAction(ticketId, action) {
                            const self = this;
                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            fetch('/tickets/' + ticketId + '/' + action, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                            })
                            .then(function() { self.loadTickets(); })
                            .catch(function() {});
                        },
                        createCustomAgent() {
                            const name = (this.newAgentName || '').trim();
                            if (!name || this.newAgentSaving) return;
                            this.newAgentSaving = true;
                            this.newAgentError = '';
                            const self = this;
                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            fetch('{{ route('my.support.agents.store') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token
                                },
                                body: JSON.stringify({
                                    name: name,
                                    tagline: (this.newAgentTagline || '').trim()
                                })
                            })
                            .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                            .then(function(data) {
                                self.newAgentSaving = false;
                                if (data && Array.isArray(data.agents)) {
                                    self.agents = data.agents;
                                }
                                self.newAgentName = '';
                                self.newAgentTagline = '';
                                self.createAgentOpen = false;
                                self.agentPickerOpen = false;
                                if (data && data.agent && data.agent.slug) {
                                    self.switchAgent(data.agent.slug, true);
                                    self.aiMessages.push({
                                        role: 'assistant',
                                        agentSlug: data.agent.slug,
                                        agentName: data.agent.name,
                                        agentColor: data.agent.color,
                                        time: 'Just now',
                                        text: (data.created ? 'Created new specialist agent: ' : 'Agent already exists — switched to: ') + data.agent.name + '. ' + (data.agent.tagline || '')
                                    });
                                    self.scrollChatToBottom();
                                }
                            })
                            .catch(function() {
                                self.newAgentSaving = false;
                                self.newAgentError = 'Could not create agent. Please try again.';
                            });
                        },
                        deleteCustomAgent(slug) {
                            const self = this;
                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            fetch('/support/agents/' + encodeURIComponent(slug), {
                                method: 'DELETE',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token
                                }
                            })
                            .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                            .then(function(data) {
                                if (data && Array.isArray(data.agents)) {
                                    self.agents = data.agents;
                                    if (self.activeSlug === slug) {
                                        self.switchAgent('hr', true);
                                    }
                                }
                            })
                            .catch(function() {});
                        },
                        scrollChatToBottom() {
                            this.$nextTick(function() {
                                const box = document.getElementById('bc-ai-support-scroll');
                                if (box) box.scrollTop = box.scrollHeight;
                            });
                        },
                        formatAiReply(text) {
                            const esc = String(text || '')
                                .replace(/&/g, '&amp;')
                                .replace(/</g, '&lt;')
                                .replace(/>/g, '&gt;');
                            return esc
                                .replace(/(https?:\/\/[^\s<)]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-[#1b6ac9] hover:text-[#1458a6]">$1</a>')
                                .replace(/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/g, '<a href="mailto:$1" class="underline font-semibold text-[#1b6ac9] hover:text-[#1458a6]">$1</a>')
                                .replace(/(^|[\s(])(\/[a-zA-Z0-9_\/\-\?=]+)/g, '$1<a href="$2" class="underline font-semibold text-[#1b6ac9] hover:text-[#1458a6]">$2</a>');
                        },
                        guides: [
                            {
                                title: 'Maya Specialist Agents',
                                summary: 'Switch between HR Support, Client Support, Project Manager, UI/UX Designer, iOS, Android, Backend, QA, and DevOps — or create custom agents.',
                                body: 'Click the Agents button in Maya’s header to pick any built-in specialist or create your own custom agent. Visit /support to browse the full Maya Agent Roster.'
                            },
                            @if(empty($navIsClient))
                            {
                                title: 'HR: Leave & Out of Office',
                                summary: 'Set your Out of Office dates in Account & Settings, notify HR (hr@ajath.com), and coordinate task handoffs before taking time off.',
                                body: 'Open Account & Settings → Out of Office (/my/settings?ooo=1), toggle "I’m out", pick your dates, and save so teammates see your OUT badge. Notify hr@ajath.com and Ping your lead (/pings) with your handoff plan.'
                            },
                            @endif
                            {
                                title: 'Client Support: Deliverables & Questions',
                                summary: 'Track shared project milestones, review Docs & Files, and reach Ajath Client Support directly from Workspace.',
                                body: 'Open /projects to review shared Message Boards, To-dos, Schedule, and Docs & Files. For billing or support questions, email support@ajath.com.'
                            }@if($navIsFullAccess),
                            {
                                title: 'Inviting coworkers and clients',
                                summary: 'Use Invite people from the home screen or Adminland → Manage people to send email invitations to employees, contractors, or clients.',
                                body: 'Go to /account/enrollments/new or Adminland → Manage people (/people) and click + Add people. Choose whether they work at Ajath Infotech Pvt Ltd, a client company, or as a contractor, then send the invitation.'
                            }
                            @endif
                        ],
                        sendAiMessage(customPrompt = null) {
                            const q = (customPrompt || this.aiInput || '').trim();
                            if (!q) return;
                            this.supportTab = 'contact';
                            this.agentPickerOpen = false;
                            this.createAgentOpen = false;
                            const active = this.currentAgent();
                            this.aiMessages.push({
                                role: 'user',
                                agentSlug: active.slug,
                                agentName: active.name,
                                time: 'Just now',
                                text: q
                            });
                            if (!customPrompt) this.aiInput = '';
                            this.aiTyping = true;
                            const self = this;
                            this.scrollChatToBottom();

                            const historyPayload = this.aiMessages.slice(-8).map(function(item) {
                                return { role: item.role, text: item.text };
                            });

                            const fallbackReply = 'I’m Maya (' + active.name + '). Please try again in a moment, or browse /projects, /my/tasks, and /support.';

                            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            fetch('{{ route('my.support.agent') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token
                                },
                                body: JSON.stringify({
                                    message: q,
                                    agent: active.slug,
                                    department: active.slug,
                                    history: historyPayload
                                })
                            })
                            .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                            .then(function(data) {
                                self.aiTyping = false;
                                if (data && Array.isArray(data.agents) && data.agents.length) {
                                    self.agents = data.agents;
                                }
                                if (data && data.agent_slug && !self.isClient) {
                                    self.activeSlug = data.agent_slug;
                                }
                                const resolved = self.currentAgent();
                                if (data && Array.isArray(data.quick_replies) && data.quick_replies.length) {
                                    self.quickReplies = data.quick_replies;
                                }
                                self.aiMessages.push({
                                    role: 'assistant',
                                    agentSlug: resolved.slug,
                                    agentName: (data && data.agent) ? data.agent : resolved.name,
                                    agentColor: resolved.color,
                                    time: 'Just now',
                                    text: (data && data.reply) ? data.reply : fallbackReply
                                });
                                self.scrollChatToBottom();
                            })
                            .catch(function() {
                                self.aiTyping = false;
                                self.aiMessages.push({
                                    role: 'assistant',
                                    agentSlug: active.slug,
                                    agentName: active.name,
                                    agentColor: active.color,
                                    time: 'Just now',
                                    text: fallbackReply
                                });
                                self.scrollChatToBottom();
                            });
                        }
                    };
                };
            </script>
            <div class="relative flex-shrink-0"
                 @open-support-widget.window="supportOpen = true; supportTab = ($event.detail && $event.detail.tab) ? $event.detail.tab : 'contact'; if ($event.detail && ($event.detail.agent || $event.detail.department)) { switchAgent($event.detail.agent || $event.detail.department); }"
                 x-data="bcSupportWidgetData()">
                <button type="button"
                        @click="supportOpen = !supportOpen"
                        class="flex items-center gap-1.5 text-[13px] font-medium text-[#1d2d35] hover:underline transition-colors flex-shrink-0 cursor-pointer"
                        title="Maya — Ajath AI Agents">
                    <span class="relative inline-flex shrink-0">
                        <img src="{{ $mayaAvatarUrl }}" alt="Maya" class="w-5 h-5 rounded-full object-cover border border-[#f26b4e]/70 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-[#22c55e] border border-white absolute -bottom-0.5 -right-0.5"></span>
                    </span>
                    <span class="hidden" :class="pingsModal ? 'xl:inline' : 'lg:inline'">Maya Agents</span>
                </button>

                <!-- Floating Maya Multi-Agent AI Hub Popover -->
                <div x-show="supportOpen"
                     x-cloak
                     @click.outside="supportOpen = false"
                     class="fixed bottom-[48px] right-4 z-[90] w-[380px] max-w-[calc(100vw-24px)] flex flex-col items-end">

                    <!-- Top Floating "Close ✕" Pill -->
                    <button type="button"
                            @click="supportOpen = false"
                            class="mb-2 px-3 py-1 rounded-full bg-[#22292f] hover:bg-[#111518] text-white text-[12px] font-semibold inline-flex items-center gap-1.5 shadow-md cursor-pointer transition-colors">
                        <span>Close</span>
                        <span class="text-[11px] leading-none">✕</span>
                    </button>

                    <!-- Main Popover Card -->
                    <div class="w-full rounded-[12px] overflow-hidden shadow-[0_14px_40px_rgba(0,0,0,0.34)] border border-[#d4d0c8] bg-[#eef1f5] flex flex-col h-[560px] max-h-[calc(100vh-110px)]">

                        <!-- Maya Ajath AI Brand Header -->
                        <div class="bg-gradient-to-r from-[#172536] via-[#1f324a] to-[#263e5c] text-white pt-3 pb-3 px-4 flex-shrink-0">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <div class="flex items-center gap-1 bg-white/10 p-0.5 rounded-full text-[11.5px] font-semibold">
                                    <button type="button"
                                            @click="supportTab = 'contact'"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full transition-colors cursor-pointer"
                                            :class="supportTab === 'contact' ? 'bg-[#f26b4e] text-white shadow-xs' : 'text-white/85 hover:text-white'">
                                        <span>Agents</span>
                                    </button>
                                    <button type="button"
                                            @click="supportTab = 'tickets'; agentPickerOpen = false; createAgentOpen = false; loadTickets()"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full transition-colors cursor-pointer"
                                            :class="supportTab === 'tickets' ? 'bg-[#f26b4e] text-white shadow-xs' : 'text-white/85 hover:text-white'">
                                        <span>Tickets</span>
                                    </button>
                                    <button type="button"
                                            @click="supportTab = 'guides'; selectedGuide = null; agentPickerOpen = false; createAgentOpen = false"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full transition-colors cursor-pointer"
                                            :class="supportTab === 'guides' ? 'bg-[#f26b4e] text-white shadow-xs' : 'text-white/85 hover:text-white'">
                                        <span>Guides</span>
                                    </button>
                                </div>
                                <a href="https://www.ajath.in" target="_blank" rel="noopener noreferrer"
                                   class="text-[11px] font-semibold text-white/80 hover:text-white inline-flex items-center gap-1">
                                    <span>ajath.in</span>
                                    <span>↗</span>
                                </a>
                            </div>

                            <!-- Active Maya Agent Bar -->
                            <div class="flex items-center gap-3 text-left">
                                <div class="relative shrink-0">
                                    <img src="{{ $mayaAvatarUrl }}" alt="Maya AI Agent"
                                         class="w-10 h-10 rounded-full object-cover border-2 border-[#f26b4e] shadow-sm">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#22c55e] border-2 border-[#172536] absolute bottom-0 right-0"></span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h3 class="text-[15px] font-bold tracking-tight leading-tight text-white">Maya</h3>
                                        <span class="px-1.5 py-0.5 rounded text-white text-[10px] font-bold uppercase tracking-wide leading-none"
                                              :style="'background-color:' + (currentAgent().color || '#f26b4e')"
                                              x-text="currentAgent().name"></span>
                                    </div>
                                    <p class="text-[11px] text-white/80 mt-0.5 truncate"
                                       x-text="supportTab === 'guides' ? 'Workspace, HR & Client Help Guides' : (currentAgent().tagline || 'Online')"></p>
                                </div>
                            </div>

                            <!-- Specialist Agent Switcher & "+ New" Controls -->
                            <div x-show="supportTab === 'contact' && !isClient" class="mt-2.5 flex items-center gap-1.5">
                                <button type="button"
                                        @click="agentPickerOpen = !agentPickerOpen; createAgentOpen = false"
                                        class="flex-1 py-1.5 px-2.5 rounded-[7px] text-[12px] font-semibold transition-all cursor-pointer border flex items-center justify-between"
                                        :class="agentPickerOpen ? 'bg-[#f26b4e] text-white border-[#f26b4e]' : 'bg-white/10 text-white border-white/15 hover:bg-white/20'">
                                    <span class="truncate" x-text="'Switch Specialist (' + agents.length + ' Agents)'"></span>
                                    <span class="text-[10px] ml-1" x-text="agentPickerOpen ? '▲' : '▼'"></span>
                                </button>
                                <button type="button"
                                        @click="createAgentOpen = !createAgentOpen; agentPickerOpen = false"
                                        class="py-1.5 px-2.5 rounded-[7px] text-[12px] font-semibold transition-all cursor-pointer border shrink-0"
                                        :class="createAgentOpen ? 'bg-[#f26b4e] text-white border-[#f26b4e]' : 'bg-white/10 text-white border-white/15 hover:bg-white/20'">
                                    + New
                                </button>
                            </div>
                        </div>

                        <!-- Expandable Specialist Agent Roster Drawer -->
                        <div x-show="supportTab === 'contact' && agentPickerOpen && !isClient" x-cloak
                             class="bg-white border-b border-[#dcdfe4] px-3 py-2.5 max-h-[245px] overflow-y-auto flex-shrink-0 text-left">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6b7280] mb-2">
                                Select a Maya Specialist Agent
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <template x-for="ag in agents" :key="ag.slug">
                                    <div @click="switchAgent(ag.slug)"
                                         class="relative rounded-[8px] p-2 border cursor-pointer transition-all flex items-start gap-2"
                                         :class="activeSlug === ag.slug ? 'border-[#f26b4e] ring-1 ring-[#f26b4e]/40 bg-[#f8fafc]' : 'border-[#e2e5ea] bg-[#f8fafc] hover:border-[#93c5fd]'">
                                        <span class="w-6 h-6 rounded-[6px] text-white text-[10px] font-extrabold inline-flex items-center justify-center shrink-0 mt-0.5"
                                              :style="'background-color:' + (ag.color || '#f26b4e')"
                                              x-text="ag.short || 'AI'"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12px] font-bold text-[#1d2d35] truncate" x-text="ag.name"></div>
                                            <div class="text-[10.5px] text-[#6b7280] truncate" x-text="ag.category || 'Specialist'"></div>
                                        </div>
                                        <button type="button"
                                                x-show="!ag.builtin"
                                                @click.stop="deleteCustomAgent(ag.slug)"
                                                title="Remove custom agent"
                                                class="text-[11px] text-[#6b7280] hover:text-[#dc2626] leading-none px-1 cursor-pointer">×</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Inline "+ New Agent" Creator Form -->
                        <div x-show="supportTab === 'contact' && createAgentOpen && !isClient" x-cloak
                             class="bg-white border-b border-[#dcdfe4] px-3.5 py-3 flex-shrink-0 text-left space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[12px] font-bold text-[#1d2d35]">Create Custom Maya Agent</span>
                                <button type="button" @click="createAgentOpen = false" class="text-[11px] text-[#6b7280] hover:underline cursor-pointer">Cancel</button>
                            </div>
                            <input type="text"
                                   x-model="newAgentName"
                                   placeholder="Role name (e.g. SEO Specialist, Security Lead)"
                                   class="w-full h-[34px] px-2.5 rounded-[6px] border border-[#d1d5db] bg-white text-[12.5px] text-[#1d2d35] focus:outline-none focus:border-[#f26b4e]">
                            <input type="text"
                                   x-model="newAgentTagline"
                                   placeholder="Focus / instructions (optional)"
                                   class="w-full h-[34px] px-2.5 rounded-[6px] border border-[#d1d5db] bg-white text-[12.5px] text-[#1d2d35] focus:outline-none focus:border-[#f26b4e]">
                            <div x-show="newAgentError" class="text-[11px] text-[#dc2626]" x-text="newAgentError"></div>
                            <button type="button"
                                    @click="createCustomAgent()"
                                    :disabled="newAgentSaving || !newAgentName.trim()"
                                    class="w-full py-1.5 rounded-[6px] bg-[#f26b4e] hover:bg-[#e0583b] disabled:opacity-50 text-white text-[12px] font-semibold cursor-pointer transition-colors"
                                    x-text="newAgentSaving ? 'Creating...' : 'Create Specialist Agent'"></button>
                        </div>

                        <!-- TAB 1: Maya AI Interactive Chat -->
                        <div x-show="supportTab === 'contact'" class="flex-1 flex flex-col min-h-0 bg-[#eef1f5]">
                            <div id="bc-ai-support-scroll" class="flex-1 overflow-y-auto px-3 py-3 space-y-2.5 text-left">
                                <template x-for="(m, mIdx) in aiMessages" :key="mIdx">
                                    <div class="flex flex-col" :class="m.role === 'user' ? 'items-end' : 'items-start'">
                                        <div class="max-w-[90%] rounded-[10px] px-3 py-2 text-[12.5px] leading-relaxed shadow-2xs"
                                             :class="m.role === 'user' ? 'bg-[#1b74d8] text-white' : 'bg-white text-[#1d2d35] border border-[#e2e5ea]'">
                                            <div x-show="m.role === 'assistant'" class="flex items-center gap-1.5 mb-1">
                                                <img :src="mayaAvatar" alt="Maya" class="w-4 h-4 rounded-full object-cover">
                                                <span class="text-[11px] font-bold"
                                                      :style="'color:' + (m.agentColor || '#f26b4e')"
                                                      x-text="'Maya · ' + (m.agentName || currentAgent().name)"></span>
                                            </div>
                                            <template x-if="m.role === 'assistant'">
                                                <div class="whitespace-pre-line" x-html="formatAiReply(m.text)"></div>
                                            </template>
                                            <template x-if="m.role === 'user'">
                                                <div class="whitespace-pre-line" x-text="m.text"></div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <div x-show="aiTyping" x-cloak class="flex flex-col items-start">
                                    <div class="rounded-[10px] px-3 py-2 text-[12px] bg-white text-[#6b7280] border border-[#e2e5ea] shadow-2xs italic inline-flex items-center gap-2">
                                        <img :src="mayaAvatar" alt="Maya" class="w-4 h-4 rounded-full object-cover">
                                        <span x-text="'Maya (' + currentAgent().name + ') is thinking...'"></span>
                                    </div>
                                </div>

                                <!-- Dynamic Quick Prompt Chips -->
                                <div class="pt-1 flex flex-wrap gap-1.5">
                                    <template x-for="(chip, cIdx) in quickReplies" :key="cIdx">
                                        <button type="button"
                                                @click="sendAiMessage(chip)"
                                                class="px-2.5 py-1 rounded-full bg-white border border-[#d4d0c8] hover:border-[#f26b4e] text-[11.5px] text-[#1d2d35] cursor-pointer transition-colors"
                                                x-text="chip"></button>
                                    </template>
                                </div>
                            </div>

                            <!-- Maya Chat Input -->
                            <form @submit.prevent="sendAiMessage()" class="bg-white border-t border-[#dcdfe4] px-3 py-2.5 flex items-center gap-2 flex-shrink-0">
                                <input type="text"
                                       x-model="aiInput"
                                       :placeholder="'Ask Maya (' + currentAgent().name + ')...'"
                                       class="flex-1 text-[13px] text-[#1d2d35] placeholder-[#6b7280] focus:outline-none bg-transparent">
                                <button type="submit" class="px-3 py-1.5 rounded-[6px] bg-[#f26b4e] hover:bg-[#e0583b] text-white text-[12px] font-semibold cursor-pointer transition-colors">
                                    Send
                                </button>
                            </form>
                        </div>

                        <!-- TAB 2: Maya Quick Tickets & Mini Dashboard -->
                        <div x-show="supportTab === 'tickets'" x-cloak class="flex-1 flex flex-col min-h-0 bg-[#eef1f5]">
                            <div class="px-3 pt-3 pb-2 space-y-2 flex-shrink-0 border-b border-[#dcdfe4] bg-white">
                                <div class="grid grid-cols-3 gap-1.5 text-center">
                                    <div class="rounded-[7px] p-1.5 bg-[#f8fafc] border border-[#e2e5ea]">
                                        <div class="text-[15px] font-black text-[#f26b4e] leading-tight" x-text="ticketStats.open"></div>
                                        <div class="text-[10px] font-bold uppercase text-[#6b7280]">Open</div>
                                    </div>
                                    <div class="rounded-[7px] p-1.5 bg-[#f8fafc] border border-[#e2e5ea]">
                                        <div class="text-[15px] font-black text-[#199849] leading-tight" x-text="ticketStats.closed"></div>
                                        <div class="text-[10px] font-bold uppercase text-[#6b7280]">Closed</div>
                                    </div>
                                    <div class="rounded-[7px] p-1.5 bg-[#f8fafc] border border-[#e2e5ea]">
                                        <div class="text-[15px] font-black text-[#9333ea] leading-tight" x-text="ticketStats.hr_acknowledged"></div>
                                        <div class="text-[10px] font-bold uppercase text-[#6b7280]">HR Ack</div>
                                    </div>
                                </div>
                                <form @submit.prevent="createQuickTicket()" class="space-y-1.5 text-left">
                                    <input type="text" x-model="ticketSubject" required
                                           placeholder="New ticket subject (e.g. Leave request, Bug...)"
                                           class="w-full h-[32px] px-2.5 rounded-[6px] border border-[#d1d5db] bg-white text-[12px] text-[#1d2d35] focus:outline-none focus:border-[#f26b4e]">
                                    <div class="flex items-center gap-1.5">
                                        <select x-show="!isClient" x-model="ticketDept" class="flex-1 h-[30px] px-2 rounded-[6px] border border-[#d1d5db] bg-white text-[11.5px] text-[#1d2d35]">
                                            <template x-for="ag in agents" :key="ag.slug">
                                                <option :value="ag.slug" x-text="ag.name"></option>
                                            </template>
                                        </select>
                                        <select x-model="ticketPriority" class="h-[30px] px-2 rounded-[6px] border border-[#d1d5db] bg-white text-[11.5px] text-[#1d2d35]">
                                            <option value="LOW">Low</option>
                                            <option value="MEDIUM">Medium</option>
                                            <option value="HIGH">High</option>
                                            <option value="URGENT">Urgent</option>
                                        </select>
                                        <button type="submit" :disabled="ticketSaving || !ticketSubject.trim()"
                                                class="h-[30px] px-3 rounded-[6px] bg-[#199849] hover:bg-[#147c3b] disabled:opacity-50 text-white text-[11.5px] font-bold cursor-pointer shrink-0">
                                            + Raise
                                        </button>
                                    </div>
                                    <div x-show="ticketNotice" class="text-[11px] font-semibold text-[#199849]" x-text="ticketNotice"></div>
                                </form>
                            </div>

                            <div class="flex-1 overflow-y-auto px-3 py-2.5 space-y-2 text-left">
                                <template x-if="recentTickets.length === 0">
                                    <div class="text-center py-6 text-[12px] text-[#6b7280]">No tickets yet. Raise one above or open the full dashboard.</div>
                                </template>
                                <template x-for="tk in recentTickets" :key="tk.id">
                                    <div class="bg-white rounded-[8px] p-2.5 border border-[#e2e5ea] space-y-1.5">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <div class="flex items-center gap-1 flex-wrap">
                                                <span class="font-mono text-[10.5px] font-extrabold text-[#1d2d35]" x-text="tk.ticket_number"></span>
                                                <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold text-white"
                                                      :class="tk.status === 'OPEN' ? 'bg-[#f26b4e]' : 'bg-[#199849]'"
                                                      x-text="tk.status"></span>
                                                <span x-show="tk.hr_acknowledged" class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold bg-[#9333ea] text-white">✓ HR Ack</span>
                                            </div>
                                            <span class="text-[10px] text-[#6b7280]" x-text="tk.created_at_human"></span>
                                        </div>
                                        <div class="text-[12.5px] font-bold text-[#1d2d35] leading-snug" x-text="tk.subject"></div>
                                        <div class="text-[11px] text-[#6b7280]" x-text="'Assigned: ' + (tk.assignee_name || 'Unassigned') + ' · ' + (tk.assigned_agent_name || tk.department)"></div>
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            <button type="button" x-show="!isClient && !tk.hr_acknowledged"
                                                    @click="ticketAction(tk.id, 'acknowledge-hr')"
                                                    class="px-2 py-0.5 rounded bg-[#9333ea] hover:bg-[#7e22ce] text-white text-[10.5px] font-bold cursor-pointer">
                                                HR Ack
                                            </button>
                                            <button type="button" x-show="tk.status === 'OPEN'"
                                                    @click="ticketAction(tk.id, 'close')"
                                                    class="px-2 py-0.5 rounded bg-[#199849] hover:bg-[#147c3b] text-white text-[10.5px] font-bold cursor-pointer">
                                                Close
                                            </button>
                                            <button type="button" x-show="tk.status === 'CLOSED'"
                                                    @click="ticketAction(tk.id, 'reopen')"
                                                    class="px-2 py-0.5 rounded bg-[#1b74d8] hover:bg-[#1458a6] text-white text-[10.5px] font-bold cursor-pointer">
                                                Reopen
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="bg-white border-t border-[#dcdfe4] px-3 py-2 flex items-center justify-between flex-shrink-0">
                                <span class="text-[11px] text-[#6b7280]">Full assign &amp; filter dashboard</span>
                                <a href="{{ route('tickets.index') }}" class="text-[12px] font-bold text-[#1b6ac9] hover:underline">
                                    Open Tickets Dashboard ↗
                                </a>
                            </div>
                        </div>

                        <!-- TAB 3: Workspace, HR & Client Guides -->
                        <div x-show="supportTab === 'guides'" x-cloak class="flex-1 flex flex-col min-h-0">
                            <div class="flex-1 overflow-y-auto px-3 py-3 space-y-2.5">
                                <!-- Single Guide Detail View -->
                                <template x-if="selectedGuide">
                                    <div class="bg-white rounded-[8px] p-4 shadow-2xs border border-[#e2e5ea] text-left">
                                        <button type="button" @click="selectedGuide = null" class="text-[12px] font-semibold text-[#1b6ac9] hover:underline mb-2 inline-flex items-center gap-1 cursor-pointer">
                                            ← Back to guides
                                        </button>
                                        <h4 class="text-[15px] font-bold text-[#1d2d35] mb-2" x-text="selectedGuide.title"></h4>
                                        <p class="text-[13px] text-[#4b5563] leading-relaxed mb-4" x-text="selectedGuide.body"></p>
                                        <button type="button"
                                                @click="sendAiMessage('Tell me more about ' + selectedGuide.title)"
                                                class="w-full py-1.5 px-3 rounded-[6px] bg-[#eff6ff] hover:bg-[#dbeafe] text-[#1b6ac9] text-[12.5px] font-semibold transition-colors cursor-pointer">
                                            Ask Maya about this →
                                        </button>
                                    </div>
                                </template>

                                <!-- Guide Cards List -->
                                <template x-if="!selectedGuide">
                                    <div class="space-y-2.5">
                                        <template x-for="(g, gIdx) in guides" :key="gIdx">
                                            <div x-show="!guideSearch || (g.title + ' ' + g.summary).toLowerCase().includes(guideSearch.toLowerCase())"
                                                 @click="selectedGuide = g"
                                                 class="bg-white rounded-[8px] p-3.5 shadow-2xs border border-[#e2e5ea] hover:border-[#93c5fd] transition-colors cursor-pointer text-left">
                                                <div class="text-[13.5px] font-semibold text-[#1b6ac9] mb-1" x-text="g.title"></div>
                                                <p class="text-[12.5px] text-[#4b5563] leading-[1.45]" x-text="g.summary"></p>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <!-- Bottom Search Bar -->
                            <div class="bg-white border-t border-[#dcdfe4] px-3.5 py-2.5 flex items-center gap-2 flex-shrink-0">
                                <input type="text"
                                       x-model="guideSearch"
                                       @keydown.enter.prevent="if (guideSearch.trim()) { sendAiMessage(guideSearch); guideSearch = ''; }"
                                       placeholder="Search guides or ask Maya..."
                                       class="flex-1 text-[13px] text-[#1d2d35] placeholder-[#6b7280] focus:outline-none bg-transparent">
                                <button type="button"
                                        @click="if (guideSearch.trim()) { sendAiMessage(guideSearch); guideSearch = ''; }"
                                        class="text-[#4b5563] hover:text-[#1d2d35] cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pings & Notifications Right Panel (1:1 Basecamp 5 Docked Cool-Gray Sidebar) -->
    <aside x-show="pingsModal" x-cloak class="fixed top-0 right-0 bottom-0 h-screen max-h-screen w-full sm:w-[376px] bg-[#f6f7f9] border-l border-[#e4e7ec] flex flex-col z-50 overflow-hidden" role="complementary" aria-label="Pings and Notifications">
            
            <!-- Top Header: Back Arrow (when in Ping chat or All Pings), Clean '🔔 Pings + Notifications' & Close X -->
            <div class="px-4 pt-3 pb-2.5 flex items-center justify-between flex-shrink-0 bg-[#f6f7f9]">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button"
                            x-show="activeDrawerPing || allPingsView"
                            x-cloak
                            @click="if (activeDrawerPing) { activeDrawerPing = null; } else { allPingsView = false; showArchivedPings = false; }"
                            class="p-1 text-[#1d2d35] hover:bg-black/5 rounded-md transition-colors cursor-pointer"
                            title="Back">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m0 0l6-6m-6 6l6 6"/>
                        </svg>
                    </button>

                    <button type="button"
                            @click="if (activeDrawerPing) { activeDrawerPing = null; } else if (allPingsView) { allPingsView = false; showArchivedPings = false; }"
                            :class="silencingNotifications ? 'bg-[#e8ebf0] px-2.5 py-1 rounded-[7px]' : 'px-1 py-1'"
                            class="inline-flex items-center gap-2 font-semibold text-[14px] text-[#1d2d35] transition-colors cursor-pointer">
                        <template x-if="!silencingNotifications">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#1d2d35] fill-current shrink-0" viewBox="0 0 24 24">
                                    <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                                </svg>
                                <span>Pings + Notifications</span>
                                <span x-show="!allRead && unreadCount > 0" x-cloak class="w-2 h-2 rounded-full bg-[#e53935] inline-block shrink-0"></span>
                            </span>
                        </template>
                        <template x-if="silencingNotifications">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#c84b31]" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M3.28 2.22a.75.75 0 00-1.06 1.06l18.5 18.5a.75.75 0 101.06-1.06l-2.34-2.34H19a1 1 0 00.8-1.6l-1.3-1.73V10a6.5 6.5 0 00-5.25-6.38V3a1.25 1.25 0 10-2.5 0v.62c-.86.17-1.67.51-2.38.98L3.28 2.22zM6.5 10c0-.47.05-.93.15-1.37l9.22 9.22H5a1 1 0 01-.8-1.6l1.3-1.73V10zm3.05 9.5a2.5 2.5 0 004.9 0h-4.9z"/>
                                </svg>
                                <span>Pings + Notifications</span>
                            </span>
                        </template>
                    </button>
                </div>

                <button type="button" @click="pingsModal = false; activeDrawerPing = null; allPingsView = false; showArchivedPings = false; bubbleMenuKey = null; moreNotifMenuKey = null" class="p-1 text-[#1d2d35] hover:bg-black/5 rounded-md transition-colors cursor-pointer" title="Close">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- ========================================================================= -->
            <!-- VIEW A: INLINE PING CHAT INSIDE DRAWER (1:1 Basecamp 5 Match)             -->
            <!-- ========================================================================= -->
            <div x-show="activeDrawerPing" x-cloak class="flex-1 flex flex-col min-h-0 overflow-hidden bg-[#f6f7f9]">
                <!-- Contact Header Bar -->
                <div class="px-4 py-2.5 border-b border-[#e4e7ec] flex items-center justify-between bg-[#f6f7f9] flex-shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <template x-if="activeDrawerPing && activeDrawerPing.avatar">
                            <img :src="activeDrawerPing.avatar" :alt="activeDrawerPing.name" class="w-[42px] h-[42px] rounded-full object-cover flex-shrink-0">
                        </template>
                        <template x-if="activeDrawerPing && !activeDrawerPing.avatar">
                            <span class="w-[42px] h-[42px] rounded-full text-white font-bold text-[15px] flex items-center justify-center flex-shrink-0 select-none"
                                  :class="activeDrawerPing ? activeDrawerPing.bg : 'bg-[#0d9488]'"
                                  x-text="activeDrawerPing ? activeDrawerPing.initials : ''"></span>
                        </template>
                        <div class="min-w-0">
                            <div class="text-[16px] font-extrabold text-[#1d2d35] leading-tight truncate" x-text="activeDrawerPing ? activeDrawerPing.name : ''"></div>
                            <div x-show="!activeDrawerPing || !activeDrawerPing.removed" class="text-[12px] text-[#6d6a65] leading-tight mt-0.5">{{ now()->timezone('Asia/Kolkata')->format('g:i a') }} IST</div>
                        </div>
                    </div>

                    <!-- Expand to Full Page Icon (↗) -->
                    <a :href="activeDrawerPing ? ('/pings/' + (activeDrawerPing.slug || activeDrawerPing.id)) : '#'"
                       class="p-1.5 text-[#4a4640] hover:text-[#1d2d35] hover:bg-black/5 rounded-md transition-colors flex-shrink-0"
                       title="Open Ping in full page">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h6v6M14 10l6.1-6.1M9 21H3v-6M10 14l-6.1 6.1"/>
                        </svg>
                    </a>
                </div>

                <!-- Bottom-Anchored Chat Messages Stream -->
                <div id="drawer-ping-messages" class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-3.5 py-3 bg-[#f6f7f9]">
                    <div class="min-h-full flex flex-col justify-end space-y-2.5">
                        <!-- Intro header shown ONLY when thread has 0 messages (matches Basecamp 5) -->
                        <div x-show="!drawerPingLoading && activeDrawerPing && (!activeDrawerPing.messages || activeDrawerPing.messages.length === 0)" class="my-auto py-8 text-center">
                            <div class="inline-flex items-center justify-center mb-2">
                                <template x-if="activeDrawerPing && activeDrawerPing.avatar">
                                    <img :src="activeDrawerPing.avatar" :alt="activeDrawerPing.name" class="w-[48px] h-[48px] rounded-full object-cover">
                                </template>
                                <template x-if="activeDrawerPing && !activeDrawerPing.avatar">
                                    <span class="w-[48px] h-[48px] rounded-full text-white font-bold text-[16px] flex items-center justify-center select-none"
                                          :class="activeDrawerPing ? activeDrawerPing.bg : 'bg-[#0d9488]'"
                                          x-text="activeDrawerPing ? activeDrawerPing.initials : ''"></span>
                                </template>
                            </div>
                            <div class="text-[14.5px] font-bold text-[#1d2d35]" x-text="activeDrawerPing ? activeDrawerPing.name : ''"></div>
                            <p class="text-[12.5px] text-[#6d6a65] leading-snug mt-1 px-4">
                                Start a private Ping conversation with <span x-text="activeDrawerPing ? activeDrawerPing.name : ''"></span>.
                            </p>
                        </div>

                        <div x-show="drawerPingLoading && (!activeDrawerPing || !activeDrawerPing.messages || activeDrawerPing.messages.length === 0)" class="my-auto py-8 text-center text-[13px] text-[#6d6a65]">
                            Loading conversation...
                        </div>

                        <template x-for="(msg, idx) in (activeDrawerPing ? activeDrawerPing.messages : [])" :key="msg.id || idx">
                            <div>
                                <!-- Real Per-Day IST Date Divider -->
                                <template x-if="msg.dateDivider">
                                    <div class="flex items-center gap-2.5 py-2">
                                        <div class="flex-1 border-t border-[#dfe3e8]"></div>
                                        <span class="text-[10.5px] font-semibold uppercase tracking-wider text-[#6d6a65]" x-text="msg.dateDivider"></span>
                                        <div class="flex-1 border-t border-[#dfe3e8]"></div>
                                    </div>
                                </template>

                                <!-- Incoming Message ('them') -->
                                <template x-if="msg.sender === 'them'">
                                    <div class="flex items-start gap-2">
                                        <div class="w-[26px] flex-shrink-0 mt-0.5">
                                            <template x-if="!msg.hideAvatar">
                                                <div>
                                                    <template x-if="activeDrawerPing.avatar">
                                                        <img :src="activeDrawerPing.avatar" :alt="activeDrawerPing.name" class="w-[26px] h-[26px] rounded-full object-cover">
                                                    </template>
                                                    <template x-if="!activeDrawerPing.avatar">
                                                        <span class="w-[26px] h-[26px] rounded-full text-white font-bold text-[10px] flex items-center justify-center select-none"
                                                              :class="activeDrawerPing.bg"
                                                              x-text="activeDrawerPing.initials"></span>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="bg-[#e8ebf0] rounded-[12px] px-3 py-2 text-[#1d2d35] max-w-[295px]">
                                            <div class="flex items-center gap-1.5 text-[11.5px] leading-tight mb-0.5">
                                                <span x-show="!msg.hideName" class="font-bold text-[#1d2d35]" x-text="activeDrawerPing.name"></span>
                                                <span class="text-[#6d6a65]" :title="msg.fullTime || ''" x-text="msg.time"></span>
                                            </div>
                                            <div class="text-[13.5px] leading-[1.38] text-[#1d2d35] break-words whitespace-pre-wrap" x-text="msg.text"></div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Outgoing Message ('me') — High-Contrast White Bubble on Cool-Gray Canvas -->
                                <template x-if="msg.sender === 'me'">
                                    <div class="flex items-start justify-end gap-2">
                                        <div class="bg-white rounded-[12px] px-3 py-2 text-[#1d2d35] max-w-[295px] shadow-[0_1px_2px_rgba(0,0,0,0.08)]">
                                            <div class="flex items-center justify-end gap-1.5 text-[11.5px] leading-tight mb-0.5">
                                                <span class="text-[#6d6a65]" :title="msg.fullTime || ''" x-text="msg.time"></span>
                                                <span x-show="!msg.hideName" class="font-bold text-[#1d2d35]">Me</span>
                                            </div>
                                            <template x-if="msg.file">
                                                <div @click="openPingDoc(msg.file)" class="mt-1 cursor-pointer bg-[#f6f7f9] hover:bg-[#eceff3] border border-[#dfe3e8] rounded-[8px] p-2 text-left text-[12.5px] font-semibold text-[#1b6ac9]" x-text="msg.file.name"></div>
                                            </template>
                                            <template x-if="!msg.file">
                                                <div class="text-[13.5px] leading-[1.38] text-[#1d2d35] break-words whitespace-pre-wrap" x-text="msg.text"></div>
                                            </template>
                                        </div>

                                        <div class="w-[26px] flex-shrink-0 mt-0.5">
                                            <template x-if="!msg.hideAvatar">
                                                @if($authResolvedAvatar)
                                                    <img src="{{ $authResolvedAvatar }}" alt="Me" class="w-[26px] h-[26px] rounded-full object-cover">
                                                @else
                                                    <span class="w-[26px] h-[26px] rounded-full bg-[#1d4ed8] text-white font-bold text-[10px] flex items-center justify-center select-none">{{ $authInitials }}</span>
                                                @endif
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Bottom Input Box & Toolbar -->
                <div class="px-3.5 pt-2 pb-2.5 border-t border-[#e4e7ec] bg-white">
                    <form @submit.prevent="sendDrawerPing()">
                        <textarea id="drawer-ping-input"
                                  rows="1"
                                  x-model="drawerMessageInput"
                                  autocomplete="off"
                                  placeholder="Type a Ping (Enter to send, Shift+Enter for new line)..."
                                  @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 120) + 'px';"
                                  @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); sendDrawerPing(); }"
                                  class="w-full border-[1.5px] border-[#1b6ac9] rounded-[8px] bg-white px-3 py-2 text-[13.5px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none resize-none leading-[1.4] max-h-[120px] overflow-y-auto block"></textarea>
                    </form>

                    <div class="mt-2 flex items-center justify-between text-[#4a4640] px-0.5">
                        <button type="button" @click="activeDrawerPing = null" class="p-1 hover:text-[#1d2d35] transition-colors cursor-pointer" title="Back">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m0 0l6-6m-6 6l6 6"/>
                            </svg>
                        </button>

                        <div class="flex items-center gap-3 text-[#4a4640]">
                            <button type="button" @click="drawerMessageInput += ' 😊'; document.getElementById('drawer-ping-input').focus()" class="hover:text-[#1d2d35] cursor-pointer" title="Emoji">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path stroke-linecap="round" d="M8 14s1.5 2 4 2 4-2 4-2"/>
                                    <line x1="9" y1="9" x2="9.01" y2="9" stroke-width="2.5" stroke-linecap="round"/>
                                    <line x1="15" y1="9" x2="15.01" y2="9" stroke-width="2.5" stroke-linecap="round"/>
                                </svg>
                            </button>
                            <input id="drawer-ping-file-input" type="file" class="hidden" @change="attachDrawerPingFile($event)">
                            <button type="button" @click="document.getElementById('drawer-ping-file-input').click()" class="hover:text-[#1d2d35] cursor-pointer" title="Attach file">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                </svg>
                            </button>
                            <button type="button" @click="sendDrawerPing()" class="px-2.5 py-0.5 rounded-[5px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white text-[12px] font-semibold cursor-pointer" title="Send Ping">
                                Send
                            </button>
                            <button type="button" @click="pingsModal = false; activeDrawerPing = null" class="hover:text-[#1d2d35] cursor-pointer" title="Close">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- VIEW A2: ALL PINGS LIST INSIDE DRAWER (Ordered Strictly Latest Date DESC) -->
            <!-- ========================================================================= -->
            <div x-show="allPingsView && !activeDrawerPing" x-cloak class="flex-1 flex flex-col min-h-0 overflow-hidden bg-[#f6f7f9]">
                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 pt-2 pb-4">
                    <!-- Sub-header: All Pings & View archived pings pill -->
                    <div class="flex items-center justify-between pb-3">
                        <h3 class="text-[19px] font-extrabold text-[#1d2d35] tracking-tight" x-text="showArchivedPings ? 'Archived Pings' : 'All Pings'">All Pings</h3>
                        <button type="button"
                                @click="showArchivedPings = !showArchivedPings"
                                class="px-2.5 py-1 rounded-[6px] bg-[#e8ebf0] hover:bg-[#dde1e8] text-[12px] font-medium text-[#1d2d35] transition-colors cursor-pointer"
                                x-text="showArchivedPings ? 'Back to All Pings' : 'View archived pings'">
                            View archived pings
                        </button>
                    </div>

                    <h4 class="text-[12.5px] font-bold text-[#1d2d35] mt-1 mb-2" x-text="showArchivedPings ? 'Older / inactive conversations' : 'Previously seen'">Previously seen</h4>

                    <!-- Active / Recent Pings (ordered by latest message created_at DESC) -->
                    <div x-show="!showArchivedPings" class="space-y-0.5">
                        @forelse($navAllPingThreads as $ap)
                        <div x-show="!archivedPingIds.includes({{ $ap->id }}) && (!pingFilter || {{ \Illuminate\Support\Js::from(strtolower($ap->name . ' ' . $ap->snippet), JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(pingFilter.toLowerCase()))"
                             class="relative group rounded-[8px] hover:bg-[#e8ebf0] transition-colors">
                            <a href="{{ route('my.pings.show', $ap->id) }}"
                               @click.prevent="openDrawerPing({{ $ap->id }})"
                               class="flex items-start gap-3 py-2.5 px-2 cursor-pointer">
                                <div class="flex-shrink-0 mt-0.5">
                                    @if($ap->avatar)
                                        <img src="{{ $ap->avatar }}" alt="{{ $ap->name }}" class="w-[38px] h-[38px] rounded-full object-cover">
                                    @else
                                        <span class="w-[38px] h-[38px] rounded-full {{ $ap->bg }} text-white font-bold text-[14px] flex items-center justify-center select-none">{{ $ap->initials }}</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0 pr-6">
                                    <p class="text-[13.5px] font-bold text-[#1d2d35] leading-snug truncate">{{ $ap->name }}</p>
                                    <p class="text-[13px] text-[#334155] leading-[1.32] truncate mt-0.5">{{ $ap->snippet }}</p>
                                    <p class="text-[11.5px] text-[#6d6a65] mt-0.5">{{ $ap->date }}</p>
                                </div>
                            </a>
                            <div class="absolute right-2 top-3" @click.outside="if (pingRowMenuId === {{ $ap->id }}) pingRowMenuId = null">
                                <button type="button"
                                        @click.prevent.stop="pingRowMenuId = (pingRowMenuId === {{ $ap->id }} ? null : {{ $ap->id }})"
                                        :class="pingRowMenuId === {{ $ap->id }} ? '!opacity-100' : ''"
                                        title="More actions"
                                        class="w-7 h-7 rounded-full bg-white/95 hover:bg-white border border-[#dfe3e8] shadow-2xs flex items-center justify-center text-[#1d2d35] opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/></svg>
                                </button>
                                <div x-show="pingRowMenuId === {{ $ap->id }}" x-cloak class="absolute right-0 top-8 z-50 w-[160px] bg-white rounded-[8px] border border-[#dfe3e8] shadow-lg py-1 text-[13px]">
                                    <a href="{{ route('my.pings.show', $ap->id) }}" class="block px-3 py-1.5 text-[#1d2d35] hover:bg-[#f2f4f7]">Open full page</a>
                                    <button type="button" @click.stop="archivedPingIds.push({{ $ap->id }}); pingRowMenuId = null" class="w-full text-left px-3 py-1.5 text-[#1d2d35] hover:bg-[#f2f4f7] cursor-pointer">Archive ping</button>
                                </div>
                            </div>
                        </div>
                        @empty
                        <p class="py-6 text-center text-[13px] text-[#6d6a65]">No private Pings yet. Start a conversation from <a href="{{ route('my.pings') }}" class="text-[#1b6ac9] underline">All Pings</a>.</p>
                        @endforelse
                    </div>

                    <!-- Archived / Older Pings View -->
                    <div x-show="showArchivedPings" x-cloak class="space-y-0.5">
                        @forelse($navArchivedPingThreads as $ap)
                        <a href="{{ route('my.pings.show', $ap->id) }}"
                           @click.prevent="openDrawerPing({{ $ap->id }})"
                           x-show="!pingFilter || {{ \Illuminate\Support\Js::from(strtolower($ap->name . ' ' . $ap->snippet), JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(pingFilter.toLowerCase())"
                           class="flex items-start gap-3 py-2.5 px-2 rounded-[8px] hover:bg-[#e8ebf0] transition-colors cursor-pointer">
                            <div class="flex-shrink-0 mt-0.5">
                                @if($ap->avatar)
                                    <img src="{{ $ap->avatar }}" alt="{{ $ap->name }}" class="w-[38px] h-[38px] rounded-full object-cover opacity-80">
                                @else
                                    <span class="w-[38px] h-[38px] rounded-full {{ $ap->bg }} text-white font-bold text-[14px] flex items-center justify-center select-none opacity-80">{{ $ap->initials }}</span>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[13.5px] font-bold text-[#1d2d35] leading-snug truncate">{{ $ap->name }}</p>
                                <p class="text-[13px] text-[#334155] leading-[1.32] truncate mt-0.5">{{ $ap->snippet }}</p>
                                <p class="text-[11.5px] text-[#6d6a65] mt-0.5">{{ $ap->date }}</p>
                            </div>
                        </a>
                        @empty
                        <p class="py-6 text-center text-[13px] text-[#6d6a65]">No archived Pings. <a href="{{ route('my.pings') }}" class="text-[#1b6ac9] underline">Browse full directory</a></p>
                        @endforelse
                    </div>
                </div>

                <!-- Sticky Bottom Bar for All Pings: ← | Filter... | ✕ -->
                <div class="h-[44px] px-3.5 border-t border-[#e4e7ec] bg-white flex items-center gap-2.5 flex-shrink-0">
                    <button type="button" @click="allPingsView = false; showArchivedPings = false" class="p-1 text-[#6d6a65] hover:text-[#1d2d35] transition-colors cursor-pointer" title="Back">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m0 0l6-6m-6 6l6 6"/>
                        </svg>
                    </button>
                    <input type="text"
                           x-model="pingFilter"
                           placeholder="Filter..."
                           class="flex-1 min-w-0 px-3 py-1 bg-white border border-[#d8d4cc] rounded-[6px] text-[13px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none focus:border-[#1b6ac9]">
                    <button type="button" @click="pingsModal = false; allPingsView = false; showArchivedPings = false" class="p-1 text-[#6d6a65] hover:text-[#1d2d35] transition-colors cursor-pointer" title="Close">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- VIEW B: DEFAULT PINGS & NOTIFICATIONS LIST (1:1 Basecamp 5 Match)         -->
            <!-- ========================================================================= -->
            <div x-show="!activeDrawerPing && !allPingsView" class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 pb-5 space-y-4 bg-[#f6f7f9]">
                
                <!-- 1. Ping someone (15 most recent Ping conversations, horizontal swipe strip) -->
                <div class="space-y-2 pt-1">
                    <div class="flex items-center justify-between">
                        <h4 class="text-[13px] font-bold text-[#1d2d35]">Ping someone</h4>
                        <a href="{{ route('my.pings') }}" @click.prevent="allPingsView = true; showArchivedPings = false" class="text-[12.5px] text-[#5c6570] hover:text-[#1d2d35] hover:underline cursor-pointer">View all Pings</a>
                    </div>

                    <!-- Horizontal Scrollable Circle Strip (+ Ping + up to 15 recent partners) -->
                    <div class="flex items-start gap-2 pt-0.5 overflow-x-auto bc-no-scrollbar pb-1">
                        <!-- + Ping / × Ping Toggle (Dashed Blue Circle) -->
                        <button type="button"
                                @click="newPingInputOpen = !newPingInputOpen; newPingDropdownOpen = false; if (newPingInputOpen) { $nextTick(() => $refs.newPingSearchInput?.focus()); } else { newPingQuery = ''; newPingSelectedUser = null; }"
                                class="flex flex-col items-center gap-1 w-[44px] shrink-0 group cursor-pointer focus:outline-none">
                            <span :class="newPingInputOpen ? 'bg-[#dbeafe] border-[#3b82f6] border-solid' : 'bg-white border-dashed border-[#3b82f6]'"
                                  class="w-[40px] h-[40px] rounded-full border-[1.5px] flex items-center justify-center text-[#1b6ac9] group-hover:bg-[#eff6ff] transition-colors leading-none">
                                <span x-show="!newPingInputOpen" class="text-[20px] font-normal leading-none">+</span>
                                <svg x-show="newPingInputOpen" x-cloak class="w-4 h-4 text-[#1b6ac9]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </span>
                            <span class="text-[11px] text-[#1b6ac9] font-medium truncate w-full text-center">Ping</span>
                        </button>

                        @foreach($navQuickPingUsers as $qp)
                        @php $qpFirst = explode(' ', trim($qp->name))[0]; @endphp
                        <a href="{{ route('my.pings.show', $qp->id) }}" @click.prevent="openDrawerPing({{ $qp->id }})" class="flex flex-col items-center gap-1 w-[44px] shrink-0 group cursor-pointer" title="{{ $qp->name }}">
                            @if(!empty($qp->avatar))
                                <img src="{{ $qp->avatar }}" alt="{{ $qp->name }}" class="w-[40px] h-[40px] rounded-full object-cover group-hover:opacity-90 transition-opacity">
                            @else
                                <span class="w-[40px] h-[40px] rounded-full {{ $qp->bg }} text-white font-bold text-[14px] flex items-center justify-center group-hover:opacity-90 transition-opacity">{{ $qp->initials }}</span>
                            @endif
                            <span class="text-[11px] text-[#5c6570] group-hover:text-[#1d2d35] truncate w-full text-center">{{ $qpFirst }}</span>
                        </a>
                        @endforeach
                    </div>

                    <!-- Inline "Start a private chat..." + "Ping 'em" Row -->
                    <div x-show="newPingInputOpen" x-cloak class="pt-1 relative" @click.outside="newPingDropdownOpen = false">
                        <div class="flex items-center gap-1.5">
                            <div class="flex-1 min-w-0 relative">
                                <input type="text"
                                       x-ref="newPingSearchInput"
                                       x-model="newPingQuery"
                                       @focus="newPingDropdownOpen = true"
                                       @input="newPingSelectedUser = null; newPingDropdownOpen = true"
                                       @keydown.enter.prevent="submitNewPingDrawer()"
                                       @keydown.escape.prevent="newPingInputOpen = false; newPingDropdownOpen = false"
                                       placeholder="Start a private chat..."
                                       class="w-full h-[36px] px-3 bg-white border-[1.5px] border-[#1b6ac9] ring-2 ring-[#1b6ac9]/20 rounded-[7px] text-[13px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none">

                                <!-- Full-Directory Autocomplete Suggestions Popover -->
                                <div x-show="newPingDropdownOpen && newPingQuery.trim().length > 0"
                                     x-cloak
                                     class="absolute left-0 right-0 top-full mt-1 bg-white border border-[#dfe3e8] rounded-[8px] shadow-xl max-h-[240px] overflow-y-auto z-50 py-1">
                                    <template x-for="person in filteredPingDirectory()" :key="person.id">
                                        <button type="button"
                                                @click="selectNewPingPerson(person)"
                                                class="w-full px-3 py-1.5 flex items-center gap-2.5 text-left hover:bg-[#f2f4f7] transition-colors cursor-pointer">
                                            <template x-if="person.avatar">
                                                <img :src="person.avatar" :alt="person.name" class="w-7 h-7 rounded-full object-cover flex-shrink-0">
                                            </template>
                                            <template x-if="!person.avatar">
                                                <span class="w-7 h-7 rounded-full text-white font-bold text-[11px] flex items-center justify-center flex-shrink-0"
                                                      :class="person.bg"
                                                      x-text="person.initials"></span>
                                            </template>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[13px] font-bold text-[#1d2d35] truncate" x-text="person.name"></div>
                                                <div class="text-[11px] text-[#6d6a65] truncate" x-text="person.role || person.email"></div>
                                            </div>
                                        </button>
                                    </template>
                                    <div x-show="filteredPingDirectory().length === 0" class="px-3 py-2 text-[12.5px] text-[#6d6a65]">
                                        No matching people found.
                                    </div>
                                </div>
                            </div>

                            <button type="button"
                                    @click="submitNewPingDrawer()"
                                    class="h-[36px] px-3.5 rounded-[7px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white font-semibold text-[13px] whitespace-nowrap transition-colors cursor-pointer flex-shrink-0">
                                Ping ’em
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. Recently Bubbled Up -->
                <div class="space-y-1.5 pt-1" x-show="bubbledItems.length > 0" x-cloak>
                    <h4 class="text-[13px] font-bold text-[#1d2d35]">Recently Bubbled Up</h4>

                    <template x-for="(bItem, bIdx) in bubbledItems" :key="bItem.id">
                        <a :href="bItem.url"
                           x-show="!pingFilter || (bItem.title + ' ' + (bItem.snippet || '') + ' ' + bItem.meta).toLowerCase().includes(pingFilter.toLowerCase())"
                           class="flex items-start gap-2.5 py-2 px-2 -mx-2 rounded-[8px] hover:bg-[#e8ebf0] transition-colors group relative">
                            <div class="relative flex-shrink-0 mt-0.5">
                                <span class="w-[36px] h-[36px] rounded-full text-white font-bold text-[13px] flex items-center justify-center"
                                      :class="bItem.bg"
                                      x-text="bItem.initials"></span>
                                <span class="absolute -top-0.5 -right-0.5 w-[15px] h-[15px] rounded-full bg-[#1b6ac9] border-[1.5px] border-[#f6f7f9] flex items-center justify-center text-white">
                                    <svg class="w-2 h-2 fill-current" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                                </span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[13.5px] font-bold text-[#1d2d35] leading-snug truncate" x-text="bItem.title"></p>
                                <template x-if="bItem.snippet">
                                    <p class="text-[12.5px] text-[#334155] leading-[1.32] line-clamp-2 mt-0.5" x-text="bItem.snippet"></p>
                                </template>
                                <p class="text-[11.5px] text-[#6d6a65] mt-0.5 truncate" x-text="bItem.meta"></p>
                            </div>
                            <div class="flex-shrink-0 self-center pl-1">
                                <button type="button"
                                        @click.prevent.stop="dismissBubbled(bIdx)"
                                        title="Mark done"
                                        class="w-[20px] h-[20px] rounded-full bg-[#1b6ac9] hover:bg-[#1557a8] text-white inline-flex items-center justify-center cursor-pointer transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </div>
                        </a>
                    </template>
                </div>

                <!-- 3. New for you (Unread section OR Basecamp 5 '✨ Nothing new for you.' card) -->
                <div class="space-y-1">
                    <template x-if="unreadNotifItems.length > 0">
                        <div>
                            <div class="flex items-center justify-between pb-1.5">
                                <h4 class="text-[13px] font-bold text-[#1d2d35]">New for you</h4>
                                <button type="button" @click="markAllNotificationsRead()" class="text-[12.5px] text-[#5c6570] hover:text-[#1d2d35] hover:underline cursor-pointer">Mark all read</button>
                            </div>

                            <template x-for="nItem in unreadNotifItems" :key="nItem.id">
                                <div class="relative group rounded-[8px] hover:bg-[#e8ebf0] transition-colors">
                                    <a :href="nItem.url"
                                       @click="markNotificationRead(nItem)"
                                       class="flex items-start gap-2.5 py-2 px-2">
                                        <div class="relative flex-shrink-0 mt-0.5">
                                            <template x-if="nItem.avatar">
                                                <img :src="nItem.avatar" :alt="nItem.initials" class="w-[36px] h-[36px] rounded-full object-cover">
                                            </template>
                                            <template x-if="!nItem.avatar">
                                                <span class="w-[36px] h-[36px] rounded-full text-white font-bold text-[13px] flex items-center justify-center" :class="nItem.bg" x-text="nItem.initials"></span>
                                            </template>
                                            <span :class="nItem.badge_type === 'file' ? 'bg-[#e39600]' : (nItem.badge_type === 'task' ? 'bg-[#2ea44f]' : 'bg-[#4a90e2]')"
                                                  class="absolute -top-0.5 -right-0.5 w-[15px] h-[15px] rounded-full border-[1.5px] border-[#f6f7f9] flex items-center justify-center text-white">
                                                <svg class="w-2 h-2 fill-current" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                                            </span>
                                        </div>
                                        <div class="flex-1 min-w-0 pr-5">
                                            <p class="text-[13.5px] font-bold text-[#1d2d35] leading-snug truncate" x-text="nItem.title"></p>
                                            <template x-if="nItem.snippet">
                                                <p class="text-[12.5px] text-[#334155] leading-[1.32] line-clamp-2 mt-0.5" x-text="nItem.snippet"></p>
                                            </template>
                                            <p class="text-[11.5px] text-[#6d6a65] mt-0.5 truncate" x-text="nItem.meta"></p>
                                        </div>
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#e53935] inline-block flex-shrink-0 mt-2"></span>
                                    </a>

                                    <!-- Right Hover / Touch Action Controls: Bubble up + ••• More actions -->
                                    <div class="absolute right-2 top-2 flex items-center gap-1 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
                                         :class="(bubbleMenuKey === nItem.id || moreNotifMenuKey === nItem.id) ? '!opacity-100' : ''">
                                        <button type="button"
                                                @click.prevent.stop="moreNotifMenuKey = null; bubbleMenuKey = (bubbleMenuKey === nItem.id ? null : nItem.id)"
                                                title="Bubble up..."
                                                class="w-[28px] h-[28px] rounded-full bg-white hover:bg-[#f2f4f7] border border-[#dfe3e8] shadow-xs flex items-center justify-center cursor-pointer">
                                            <svg class="w-[15px] h-[15px] text-[#1b6ac9] fill-current" viewBox="0 0 20 20">
                                                <circle cx="8" cy="10" r="4.2"/><circle cx="15" cy="5.5" r="1.7"/><circle cx="15" cy="14" r="2.7"/>
                                            </svg>
                                        </button>
                                        <button type="button"
                                                @click.prevent.stop="bubbleMenuKey = null; moreNotifMenuKey = (moreNotifMenuKey === nItem.id ? null : nItem.id)"
                                                title="More actions..."
                                                class="w-[28px] h-[28px] rounded-full bg-white hover:bg-[#f2f4f7] border border-[#dfe3e8] shadow-xs flex items-center justify-center text-[#1d2d35] cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/></svg>
                                        </button>
                                    </div>

                                    <!-- Bubble this up... Popover (Basecamp 5 Radio + Schedule Times) -->
                                    <div x-show="bubbleMenuKey === nItem.id" x-cloak @click.outside="bubbleMenuKey = null" @click.prevent.stop
                                         class="absolute right-2 top-10 z-50 w-[238px] bg-white rounded-[10px] border border-[#dfe3e8] shadow-[0_10px_28px_rgba(0,0,0,0.16)] py-2 text-left text-[13px]">
                                        <div class="px-3.5 pb-1.5 text-[12px] font-semibold text-[#6d6a65]">Bubble this up...</div>
                                        <button type="button" @click.stop="bubbleUpItem(nItem, 'Now')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                            <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Now</span></span>
                                        </button>
                                        <button type="button" @click.stop="bubbleUpItem(nItem, 'Later today')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                            <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Later today</span></span>
                                            <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleLaterToday }}</span>
                                        </button>
                                        <button type="button" @click.stop="bubbleUpItem(nItem, 'Tomorrow')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                            <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Tomorrow</span></span>
                                            <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleTomorrow }}</span>
                                        </button>
                                        <button type="button" @click.stop="bubbleUpItem(nItem, 'This weekend')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                            <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>This weekend</span></span>
                                            <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleWeekend }}</span>
                                        </button>
                                        <button type="button" @click.stop="bubbleUpItem(nItem, 'Next week')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                            <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Next week</span></span>
                                            <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleNextWeek }}</span>
                                        </button>
                                    </div>

                                    <!-- More actions... Popover -->
                                    <div x-show="moreNotifMenuKey === nItem.id" x-cloak @click.outside="moreNotifMenuKey = null" @click.prevent.stop
                                         class="absolute right-2 top-10 z-50 w-[162px] bg-white rounded-[10px] border border-[#dfe3e8] shadow-[0_10px_28px_rgba(0,0,0,0.16)] py-1.5 text-left text-[13px]">
                                        <button type="button" @click.stop="markNotificationRead(nItem)" class="w-full text-left px-3.5 py-1.5 hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">Mark as read</button>
                                        <button type="button" @click.stop="stopNotifyingItem(nItem)" class="w-full text-left px-3.5 py-1.5 hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">Stop notifying</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Clean Basecamp 5 Empty State when All Read -->
                    <template x-if="unreadNotifItems.length === 0">
                        <div class="rounded-[10px] bg-[#eceff3] px-4 py-6 text-center">
                            <div class="text-[16px] leading-none mb-1.5 select-none">✨</div>
                            <p class="text-[13.5px] text-[#5c6570] font-normal">Nothing new for you.</p>
                        </div>
                    </template>
                </div>

                <!-- 4. Previous notifications (Read / Recent Workspace Activity — Chronologically Sorted) -->
                <div class="space-y-1 pt-1" x-show="previousNotifItems.length > 0">
                    <h4 class="text-[13px] font-bold text-[#1d2d35] pb-1">Previous notifications</h4>

                    <template x-for="pItem in previousNotifItems" :key="'prev_' + pItem.id">
                        <div class="relative group rounded-[8px] hover:bg-[#e8ebf0] transition-colors">
                            <a :href="pItem.url"
                               class="flex items-start gap-2.5 py-2 px-2">
                                <div class="relative flex-shrink-0 mt-0.5">
                                    <template x-if="pItem.avatar">
                                        <img :src="pItem.avatar" :alt="pItem.initials" class="w-[36px] h-[36px] rounded-full object-cover">
                                    </template>
                                    <template x-if="!pItem.avatar">
                                        <span class="w-[36px] h-[36px] rounded-full text-white font-bold text-[13px] flex items-center justify-center" :class="pItem.bg" x-text="pItem.initials"></span>
                                    </template>
                                    <span :class="pItem.badge_type === 'file' ? 'bg-[#e39600]' : (pItem.badge_type === 'task' ? 'bg-[#2ea44f]' : 'bg-[#4a90e2]')"
                                          class="absolute -top-0.5 -right-0.5 w-[15px] h-[15px] rounded-full border-[1.5px] border-[#f6f7f9] flex items-center justify-center text-white">
                                        <svg class="w-2 h-2 fill-current" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0 pr-12 sm:pr-2">
                                    <p class="text-[13.5px] font-bold text-[#1d2d35] leading-snug truncate" x-text="pItem.title"></p>
                                    <template x-if="pItem.snippet">
                                        <p class="text-[12.5px] text-[#334155] leading-[1.32] line-clamp-2 mt-0.5" x-text="pItem.snippet"></p>
                                    </template>
                                    <p class="text-[11.5px] text-[#6d6a65] mt-0.5 truncate" x-text="pItem.meta"></p>
                                </div>
                            </a>

                            <!-- Right Hover / Touch Controls: Bubble up... & ••• More actions... -->
                            <div class="absolute right-2 top-2 flex items-center gap-1 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
                                 :class="(bubbleMenuKey === pItem.id || moreNotifMenuKey === pItem.id) ? '!opacity-100' : ''">
                                <button type="button"
                                        @click.prevent.stop="moreNotifMenuKey = null; bubbleMenuKey = (bubbleMenuKey === pItem.id ? null : pItem.id)"
                                        title="Bubble up..."
                                        class="w-[28px] h-[28px] rounded-full bg-white hover:bg-[#f2f4f7] border border-[#dfe3e8] shadow-xs flex items-center justify-center cursor-pointer">
                                    <svg class="w-[15px] h-[15px] text-[#1b6ac9] fill-current" viewBox="0 0 20 20">
                                        <circle cx="8" cy="10" r="4.2"/><circle cx="15" cy="5.5" r="1.7"/><circle cx="15" cy="14" r="2.7"/>
                                    </svg>
                                </button>
                                <button type="button"
                                        @click.prevent.stop="bubbleMenuKey = null; moreNotifMenuKey = (moreNotifMenuKey === pItem.id ? null : pItem.id)"
                                        title="More actions..."
                                        class="w-[28px] h-[28px] rounded-full bg-white hover:bg-[#f2f4f7] border border-[#dfe3e8] shadow-xs flex items-center justify-center text-[#1d2d35] cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/></svg>
                                </button>
                            </div>

                            <!-- Bubble this up... Popover -->
                            <div x-show="bubbleMenuKey === pItem.id" x-cloak @click.outside="bubbleMenuKey = null" @click.prevent.stop
                                 class="absolute right-2 top-10 z-50 w-[238px] bg-white rounded-[10px] border border-[#dfe3e8] shadow-[0_10px_28px_rgba(0,0,0,0.16)] py-2 text-left text-[13px]">
                                <div class="px-3.5 pb-1.5 text-[12px] font-semibold text-[#6d6a65]">Bubble this up...</div>
                                <button type="button" @click.stop="bubbleUpItem(pItem, 'Now')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                    <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Now</span></span>
                                </button>
                                <button type="button" @click.stop="bubbleUpItem(pItem, 'Later today')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                    <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Later today</span></span>
                                    <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleLaterToday }}</span>
                                </button>
                                <button type="button" @click.stop="bubbleUpItem(pItem, 'Tomorrow')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                    <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Tomorrow</span></span>
                                    <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleTomorrow }}</span>
                                </button>
                                <button type="button" @click.stop="bubbleUpItem(pItem, 'This weekend')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                    <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>This weekend</span></span>
                                    <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleWeekend }}</span>
                                </button>
                                <button type="button" @click.stop="bubbleUpItem(pItem, 'Next week')" class="w-full px-3.5 py-1.5 hover:bg-[#f2f4f7] flex items-center justify-between text-[#1d2d35] cursor-pointer">
                                    <span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full border-[1.5px] border-[#6d6a65] inline-block"></span><span>Next week</span></span>
                                    <span class="text-[11.5px] text-[#6d6a65]">{{ $bubbleNextWeek }}</span>
                                </button>
                            </div>

                            <!-- More actions... Popover -->
                            <div x-show="moreNotifMenuKey === pItem.id" x-cloak @click.outside="moreNotifMenuKey = null" @click.prevent.stop
                                 class="absolute right-2 top-10 z-50 w-[162px] bg-white rounded-[10px] border border-[#dfe3e8] shadow-[0_10px_28px_rgba(0,0,0,0.16)] py-1.5 text-left text-[13px]">
                                <button type="button" @click.stop="markNotificationUnread(pItem)" class="w-full text-left px-3.5 py-1.5 hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">Mark as unread</button>
                                <button type="button" @click.stop="stopNotifyingItem(pItem)" class="w-full text-left px-3.5 py-1.5 hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">Stop notifying</button>
                            </div>
                        </div>
                    </template>
                </div>

            </div>

            <!-- Sticky Bottom Bar: Filter... & 🔔 Shhh... / 🔕 Silencing notifications -->
            <div x-show="!activeDrawerPing && !allPingsView" class="h-[44px] px-3.5 border-t border-[#e4e7ec] bg-white flex items-center justify-between gap-2 flex-shrink-0">
                <input type="text" 
                       x-model="pingFilter" 
                       placeholder="Filter..." 
                       class="flex-1 min-w-0 px-3 py-1 bg-white border border-[#d8d4cc] rounded-[6px] text-[13px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none focus:border-[#1b6ac9]">
                <button type="button"
                        @click="toggleSilence()"
                        :class="silencingNotifications ? 'bg-[#c84b31] hover:bg-[#b33f27] text-white font-bold px-3 py-1.5 rounded-[6px]' : 'bg-transparent hover:bg-black/5 text-[#1d2d35] font-normal px-2.5 py-1 rounded-[6px]'"
                        class="inline-flex items-center gap-1.5 text-[12.5px] transition-colors flex-shrink-0 cursor-pointer whitespace-nowrap">
                    <template x-if="!silencingNotifications">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#1d2d35]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span>Shhh...</span>
                        </span>
                    </template>
                    <template x-if="silencingNotifications">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M3.28 2.22a.75.75 0 00-1.06 1.06l18.5 18.5a.75.75 0 101.06-1.06l-2.34-2.34H19a1 1 0 00.8-1.6l-1.3-1.73V10a6.5 6.5 0 00-5.25-6.38V3a1.25 1.25 0 10-2.5 0v.62c-.86.17-1.67.51-2.38.98L3.28 2.22zM6.5 10c0-.47.05-.93.15-1.37l9.22 9.22H5a1 1 0 01-.8-1.6l1.3-1.73V10zm3.05 9.5a2.5 2.5 0 004.9 0h-4.9z"/>
                            </svg>
                            <span>Silencing notifications</span>
                        </span>
                    </template>
                </button>
            </div>
        </aside>

    <!-- Basecamp User Profile Card Modal (Matches Purple Card Screenshot media_1793277554869_1c31c27d.jpg) -->
    <div x-show="profileModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <!-- Dimmed Backdrop -->
        <div class="fixed inset-0 bg-black/40 transition-opacity" @click="profileModal = false"></div>

        <!-- Purple Profile Card -->
        <div class="relative z-10 w-[324px] rounded-[10px] shadow-2xl px-5 pt-6 pb-5 text-center transition-colors"
             :class="profileUser.isSelf ? 'bg-[#c084fc] text-[#1d2d35]' : 'bg-[#8c3eff] text-white'">
            <!-- Avatar Circle -->
            <div class="relative inline-flex flex-col items-center">
                <template x-if="profileUser.avatar">
                    <img :src="profileUser.avatar" :alt="profileUser.name" class="w-[112px] h-[112px] rounded-full object-cover ring-[8px] ring-white/25 shadow-md">
                </template>
                <template x-if="!profileUser.avatar">
                    <div class="w-[112px] h-[112px] rounded-full flex items-center justify-center text-[42px] font-bold text-white ring-[8px] ring-white/25 shadow-md select-none"
                         :class="profileUser.bg || 'bg-[#00897b]'"
                         x-text="profileUser.initials">
                    </div>
                </template>

                <!-- Role Pill Badge (e.g. Owner / Admin / Client) -->
                <template x-if="profileUser.roleBadge">
                    <span class="-mt-3 relative z-10 px-3 py-0.5 rounded-full text-[12px] font-extrabold leading-tight shadow-xs"
                          :class="profileUser.isSelf ? 'bg-[#d870ad] text-[#1d2d35]' : (profileUser.roleBadge === 'Client' ? 'bg-[#f9d976] text-[#1d2d35]' : 'bg-[#5fd4a2] text-[#0b4f35]')"
                          x-text="profileUser.roleBadge"></span>
                </template>
            </div>

            <!-- Name, Job Title, Location, Local Time & Bio -->
            <h3 class="text-[21px] font-bold tracking-[-0.02em] leading-tight mt-2.5"
                :class="profileUser.isSelf ? 'text-[#1d2d35]' : 'text-white'"
                x-text="profileUser.name"></h3>
            <p class="text-[13px] font-bold leading-snug mt-0.5"
               :class="profileUser.isSelf ? 'text-[#1d2d35]' : 'text-white'"
               x-text="profileUser.jobTitle || 'Team Member at Ajath Infotech Pvt Ltd'"></p>
            <template x-if="profileUser.location">
                <p class="text-[13px] font-normal mt-2"
                   :class="profileUser.isSelf ? 'text-[#1d2d35]/85' : 'text-white/95'"
                   x-text="profileUser.location"></p>
            </template>
            <p class="text-[13px] font-normal mt-0.5"
               :class="profileUser.isSelf ? 'text-[#1d2d35]/85' : 'text-white/95'">{{ now()->timezone('Asia/Kolkata')->format('g i a') }} IST</p>
            <template x-if="profileUser.bio">
                <div>
                    <div class="w-24 h-px bg-white/30 mx-auto my-3"></div>
                    <p class="text-[13.5px] font-normal"
                       :class="profileUser.isSelf ? 'text-[#1d2d35]' : 'text-white/95'"
                       x-text="profileUser.bio"></p>
                </div>
            </template>

            <!-- Action Buttons Stack (Self vs Other Member) -->
            <template x-if="profileUser.isSelf">
                <div class="mt-4 space-y-1 text-[13.5px] text-[#1d2d35]">
                    <a href="{{ route('my.activity') }}"
                       class="block w-full py-2 px-3 rounded-[6px] bg-white/30 hover:bg-white/45 font-normal transition-colors">
                        What I’ve been up to
                    </a>
                    <a href="{{ route('my.tasks') }}"
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/25 font-normal transition-colors">
                        My tasks
                    </a>
                    <a href="{{ route('projects.docs', 4) }}"
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/25 font-normal transition-colors">
                        My recently shared files
                    </a>
                    <div class="pt-2"></div>
                    <button type="button"
                            @click="profileModal = false; editProfileModal = true"
                            class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/25 font-normal transition-colors cursor-pointer">
                        Edit my profile
                    </button>
                    <a href="{{ route('my.settings', ['ooo' => 1]) }}"
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/25 font-normal transition-colors">
                        Set Out of Office
                    </a>
                </div>
            </template>

            <template x-if="!profileUser.isSelf">
                <div class="mt-4 space-y-1">
                    <a :href="'/pings/' + (profileUser.slug || profileUser.id)" 
                       class="block w-full py-2 px-3 rounded-[6px] bg-white/25 hover:bg-white/35 text-white text-[13.5px] font-normal transition-colors">
                        Ping <span x-text="profileUser.firstName"></span>
                    </a>
                    <a :href="'/activity/user/' + (profileUser.slug || profileUser.id)" 
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/15 text-white text-[13.5px] font-normal transition-colors">
                        See what <span x-text="profileUser.firstName"></span> has been up to
                    </a>
                    <a :href="'/tasks/user/' + (profileUser.slug || profileUser.id)" 
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/15 text-white text-[13.5px] font-normal transition-colors">
                        See <span x-text="profileUser.firstName"></span>’s tasks
                    </a>
                    <a :href="profileUser.docsUrl || window.BC_DEFAULT_DOCS_URL" 
                       class="block w-full py-1.5 px-3 rounded-[6px] hover:bg-white/15 text-white text-[13.5px] font-normal transition-colors">
                        See <span x-text="profileUser.firstName"></span>’s recently shared files
                    </a>
                </div>
            </template>
        </div>
    </div>

    <!-- Basecamp Edit My Profile Modal (Exact Match to media_1793277548776_7e98a10d.jpg) -->
    @auth
    <div x-show="editProfileModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-black/45 transition-opacity" @click="editProfileModal = false"></div>

        <div class="relative z-10 w-[490px] max-w-[95vw] rounded-[12px] bg-white border border-[#e5e2dc] shadow-2xl px-7 pt-5 pb-6 text-[#1d2d35] my-8">
            <form action="{{ route('my.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="remove_avatar" :value="removeAvatarFlag ? 1 : 0">

                <!-- Top Centered Avatar & Controls -->
                <div class="flex flex-col items-center text-center -mt-9">
                    @if($authResolvedAvatar)
                        <img src="{{ $authResolvedAvatar }}"
                             alt="{{ Auth::user()->name }}"
                             class="w-[104px] h-[104px] rounded-full border-2 border-[#1b6ac9] object-cover shadow-md bg-white">
                    @else
                        <div class="w-[104px] h-[104px] rounded-full border-2 border-[#1b6ac9] bg-[#0d9488] text-white font-bold text-[36px] flex items-center justify-center shadow-md select-none">
                            {{ $authInitials }}
                        </div>
                    @endif

                    <label class="mt-2.5 px-3 py-1 rounded-[6px] border border-[#d6d2c9] bg-white hover:bg-[#f6f4f0] text-[13px] text-[#1d2d35] cursor-pointer transition-colors">
                        <span>Change your avatar...</span>
                        <input type="file" name="avatar" accept="image/*" class="hidden" onchange="this.form.submit()">
                    </label>

                    <button type="button"
                            @click="removeAvatarFlag = true; $el.closest('form').submit()"
                            class="mt-2 text-[12.5px] text-[#1b6ac9] underline hover:opacity-80 cursor-pointer">
                        Remove my avatar and show my initials instead
                    </button>
                </div>

                <!-- Form Fields Matching media_1793277548776_7e98a10d.jpg -->
                <div class="mt-5 space-y-4 text-left">
                    <div>
                        <label class="block text-[14px] font-bold text-[#1d2d35] mb-1">
                            Name <span class="text-[12px] font-normal text-[#6d6a65]">required</span>
                        </label>
                        <input type="text"
                               name="name"
                               required
                               value="{{ Auth::user()->name ?? 'Manjot Singh' }}"
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    </div>

                    <div>
                        <label class="block text-[14px] font-bold text-[#1d2d35] mb-1">
                            Title at Ajath Infotech Pvt Ltd
                        </label>
                        <input type="text"
                               name="job_title"
                               value="{{ str_replace(' at Ajath Infotech Pvt Ltd', '', Auth::user()->job_title ?? 'Global VP & Partner') }}"
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    </div>

                    <div>
                        <label class="block text-[14px] font-bold text-[#1d2d35] mb-1">
                            Location
                        </label>
                        <input type="text"
                               name="location"
                               value=""
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    </div>

                    <div>
                        <label class="block text-[14px] font-bold text-[#1d2d35] mb-1">
                            Current status
                        </label>
                        <input type="text"
                               name="bio"
                               value="{{ Auth::user()->bio ?? '' }}"
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    </div>

                    <div>
                        <label class="block text-[14px] font-bold text-[#1d2d35] mb-1">
                            Email address <span class="text-[12px] font-normal text-[#6d6a65]">required</span>
                        </label>
                        <input type="email"
                               name="email"
                               required
                               value="{{ Auth::user()->email ?? 'Manjot@ajath.com' }}"
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    </div>

                    <div class="pt-1 text-[13.5px] leading-relaxed">
                        <div class="font-bold text-[#1d2d35]">Login info</div>
                        <div class="text-[#1d2d35]">You log in with a password.</div>
                        <a href="{{ route('my.login_option') }}" class="text-[#1b6ac9] underline hover:opacity-80">
                            Set up 2FA or change your login info here.
                        </a>
                    </div>
                </div>

                <div class="mt-6">
                    <button type="submit"
                            class="w-full py-2.5 rounded-[8px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white font-semibold text-[14.5px] transition-colors cursor-pointer">
                        Save my changes
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endauth

    <!-- Basecamp Document Lightbox Viewer Modal (For Ping & Chat Document Attachments) -->
    <div x-show="pingDocModal" x-cloak class="fixed inset-0 z-[70] flex flex-col bg-[#152026]/95 text-white" role="dialog" aria-modal="true">
        <!-- Top Viewer Bar -->
        <div class="h-14 px-4 sm:px-6 border-b border-white/10 flex items-center justify-between gap-4 flex-shrink-0 bg-[#152026]">
            <div class="flex items-center gap-3 min-w-0">
                <span class="px-2 py-0.5 rounded bg-[#c84b31] text-white text-[10px] font-extrabold uppercase tracking-wider flex-shrink-0">PDF</span>
                <div class="min-w-0">
                    <div class="text-[14.5px] font-bold text-white truncate" x-text="activePingDoc ? activePingDoc.name : 'Document'"></div>
                    <div class="text-[11.5px] text-white/65" x-text="activePingDoc ? activePingDoc.size : ''"></div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-shrink-0">
                <a :href="activePingDoc ? activePingDoc.url : '#'"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-[12.5px] font-semibold text-white transition-colors">
                    Open in new tab ↗
                </a>
                <a :href="activePingDoc ? activePingDoc.url : '#'"
                   :download="activePingDoc ? activePingDoc.name : 'document.pdf'"
                   class="px-3.5 py-1.5 rounded-full bg-[#1b6ac9] hover:bg-[#1557a8] text-[12.5px] font-semibold text-white transition-colors">
                    Download
                </a>
                <button type="button"
                        @click="pingDocModal = false"
                        class="ml-1 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white cursor-pointer transition-colors"
                        title="Close viewer (Esc)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Embedded Document Frame -->
        <div class="flex-1 min-h-0 p-2 sm:p-5 flex items-center justify-center overflow-hidden" @click.self="pingDocModal = false">
            <template x-if="pingDocModal && activePingDoc">
                <iframe :src="activePingDoc.url"
                        class="w-full max-w-[1024px] h-full rounded-[8px] bg-white shadow-2xl border border-white/15"
                        title="Document Viewer"></iframe>
            </template>
        </div>
    </div>

    @php
        $bcFallbackProjectId = \App\Models\Project::query()->value('id');
        $bcDefaultDocsUrl = $bcFallbackProjectId ? route('projects.docs', $bcFallbackProjectId, false) : route('projects.index', [], false);
        $bcCleanDocs = function (int $pid) use ($bcDefaultDocsUrl): string {
            $slug = \App\Support\Slugger::projectSlug($pid);
            return \App\Support\Slugger::isValidSlug($slug) ? route('projects.docs', $slug, false) : $bcDefaultDocsUrl;
        };
        $bcCleanUser = function (int $uid, string $fallbackName): string {
            $slug = \App\Support\Slugger::userSlug($uid);
            return \App\Support\Slugger::isValidSlug($slug) ? $slug : \App\Support\Slugger::clean($fallbackName, 'member');
        };
        $bcUsersMap = ($navUserRole === 'CLIENT')
            ? collect($navPingDirectory)->mapWithKeys(fn ($p) => [
                $p['initials'] => [
                    'id' => $p['id'],
                    'slug' => $p['slug'],
                    'firstName' => explode(' ', trim($p['name']))[0] ?? $p['name'],
                    'initials' => $p['initials'],
                    'bg' => $p['bg'],
                    'name' => $p['name'],
                    'roleBadge' => '',
                    'jobTitle' => $p['role'] ?? '',
                    'avatar' => $p['avatar'],
                    'docsUrl' => !empty($navAccessibleProjectIds) ? $bcCleanDocs((int) $navAccessibleProjectIds[0]) : '#',
                ],
            ])->all()
            : [
            'E' => ['id' => 26, 'slug' => $bcCleanUser(26, 'Edward'), 'firstName' => 'Edward', 'initials' => 'E', 'bg' => 'bg-[#e0522b]', 'name' => 'Edward', 'roleBadge' => 'Client', 'jobTitle' => 'Project Owner at NDC Homes', 'avatar' => null, 'docsUrl' => $bcCleanDocs(26)],
            'RO' => ['id' => 53, 'slug' => $bcCleanUser(53, 'Rishabh Ojha'), 'firstName' => 'Rishabh', 'initials' => 'RO', 'bg' => 'bg-[#00796b]', 'name' => 'Rishabh Ojha', 'roleBadge' => '', 'jobTitle' => 'Web Developer at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(26)],
            'RC' => ['id' => 53, 'slug' => $bcCleanUser(53, 'Rishabh Ojha'), 'firstName' => 'Rishabh', 'initials' => 'RO', 'bg' => 'bg-[#00796b]', 'name' => 'Rishabh Ojha', 'roleBadge' => '', 'jobTitle' => 'Web Developer at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(26)],
            'PK' => ['id' => 45, 'slug' => $bcCleanUser(45, 'Pawandeep Kaur'), 'firstName' => 'Pawandeep', 'initials' => 'PK', 'bg' => 'bg-[#00897b]', 'name' => 'Pawandeep Kaur', 'roleBadge' => 'Admin', 'jobTitle' => 'Manager at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(29)],
            'GK' => ['id' => 28, 'slug' => $bcCleanUser(28, 'Gaurav Khulbey'), 'firstName' => 'Gaurav', 'initials' => 'GK', 'bg' => 'bg-[#9333ea]', 'name' => 'Gaurav Khulbey', 'roleBadge' => '', 'jobTitle' => 'Cybersecurity Expert at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'HK' => ['id' => 32, 'slug' => $bcCleanUser(32, 'Harshvardhan Singh'), 'firstName' => 'Harshvardhan', 'initials' => 'HK', 'bg' => 'bg-[#c026d3]', 'name' => 'Harshvardhan Singh', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => '/uploads/avatars/47630095.png', 'docsUrl' => $bcCleanDocs(4)],
            'HS' => ['id' => 32, 'slug' => $bcCleanUser(32, 'Harshvardhan Singh'), 'firstName' => 'Harshvardhan', 'initials' => 'HS', 'bg' => 'bg-[#84cc16]', 'name' => 'Harshvardhan Singh', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => '/uploads/avatars/47630095.png', 'docsUrl' => $bcCleanDocs(4)],
            'RK' => ['id' => 46, 'slug' => $bcCleanUser(46, 'Rajesh Kumar'), 'firstName' => 'Rajesh', 'initials' => 'RK', 'bg' => 'bg-[#db2777]', 'name' => 'Rajesh Kumar', 'roleBadge' => 'Admin', 'jobTitle' => 'Project Lead at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'SK' => ['id' => 60, 'slug' => $bcCleanUser(60, 'Shachish Sneh'), 'firstName' => 'Shachish', 'initials' => 'SS', 'bg' => 'bg-[#4f46e5]', 'name' => 'Shachish Sneh', 'roleBadge' => 'Admin', 'jobTitle' => 'Solution Architect & Technology Master at Ajath Infotech Pvt Ltd', 'location' => 'New Delhi', 'bio' => 'Pain is temporary Pride is forever', 'avatar' => '/uploads/avatars/25036340.png', 'docsUrl' => $bcCleanDocs(4)],
            'SS' => ['id' => 60, 'slug' => $bcCleanUser(60, 'Shachish Sneh'), 'firstName' => 'Shachish', 'initials' => 'SS', 'bg' => 'bg-[#4f46e5]', 'name' => 'Shachish Sneh', 'roleBadge' => 'Admin', 'jobTitle' => 'Solution Architect & Technology Master at Ajath Infotech Pvt Ltd', 'location' => 'New Delhi', 'bio' => 'Pain is temporary Pride is forever', 'avatar' => '/uploads/avatars/25036340.png', 'docsUrl' => $bcCleanDocs(4)],
            'AI' => ['id' => 5, 'slug' => $bcCleanUser(5, 'Ajath Infotech'), 'firstName' => 'Ajath', 'initials' => 'AI', 'bg' => 'bg-[#0d9488]', 'name' => 'Ajath Infotech', 'roleBadge' => 'Admin', 'jobTitle' => 'Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'M' => ['id' => 1, 'slug' => $bcCleanUser(1, 'Manjot Singh'), 'isSelf' => true, 'firstName' => 'Manjot', 'initials' => 'M', 'bg' => 'bg-[#1d4ed8]', 'name' => 'Manjot Singh', 'roleBadge' => 'Owner', 'jobTitle' => 'Global VP & Partner at Ajath Infotech Pvt Ltd', 'avatar' => '/uploads/avatars/22369668.png', 'docsUrl' => $bcCleanDocs(4)],
            'MS' => ['id' => 1, 'slug' => $bcCleanUser(1, 'Manjot Singh'), 'isSelf' => true, 'firstName' => 'Manjot', 'initials' => 'MS', 'bg' => 'bg-[#1d4ed8]', 'name' => 'Manjot Singh', 'roleBadge' => 'Owner', 'jobTitle' => 'Global VP & Partner at Ajath Infotech Pvt Ltd', 'avatar' => '/uploads/avatars/22369668.png', 'docsUrl' => $bcCleanDocs(4)],
            'DMP' => ['id' => 43, 'slug' => $bcCleanUser(43, 'Dr. Muaad Alahmadi'), 'firstName' => 'Dr. Muaad', 'initials' => 'DMP', 'bg' => 'bg-[#1e293b]', 'name' => 'Dr. Muaad Alahmadi', 'roleBadge' => 'Client', 'jobTitle' => 'Product Owner', 'avatar' => null, 'docsUrl' => $bcCleanDocs(8)],
            'DMON' => ['id' => 23, 'slug' => $bcCleanUser(23, 'Doug Morneau'), 'firstName' => 'Doug', 'initials' => 'DMON', 'bg' => 'bg-[#ea580c]', 'name' => 'Doug Morneau', 'roleBadge' => 'Client', 'jobTitle' => 'Product Owner', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'SR' => ['id' => 66, 'slug' => $bcCleanUser(66, 'Srijita Roy'), 'firstName' => 'Srijita', 'initials' => 'SR', 'bg' => 'bg-[#7c3aed]', 'name' => 'Srijita Roy', 'roleBadge' => '', 'jobTitle' => 'AI Consultant', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'A' => ['id' => 4, 'slug' => $bcCleanUser(4, 'AJ'), 'firstName' => 'AJ', 'initials' => 'A', 'bg' => 'bg-[#e11d48]', 'name' => 'AJ', 'roleBadge' => 'Client', 'jobTitle' => 'Product Owner', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'SN' => ['id' => 62, 'slug' => $bcCleanUser(62, 'Shiv Narayan'), 'firstName' => 'Shiv', 'initials' => 'SN', 'bg' => 'bg-[#9333ea]', 'name' => 'Shiv Narayan', 'roleBadge' => '', 'jobTitle' => 'Full Stack Developer at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'NV' => ['id' => 148, 'slug' => $bcCleanUser(148, 'Nirdesh Verma'), 'firstName' => 'Nirdesh', 'initials' => 'NV', 'bg' => 'bg-[#0d9488]', 'name' => 'Nirdesh Verma', 'roleBadge' => '', 'jobTitle' => 'QA Engineer at Borgfy', 'avatar' => '/uploads/avatars/48060513.png', 'docsUrl' => $bcCleanDocs(4)],
            'NA' => ['id' => 147, 'slug' => $bcCleanUser(147, 'Nikhil Aneja'), 'firstName' => 'Nikhil', 'initials' => 'NA', 'bg' => 'bg-[#0284c7]', 'name' => 'Nikhil Aneja', 'roleBadge' => '', 'jobTitle' => 'Recruitment Specialist at ITG', 'avatar' => '/uploads/avatars/48443395.png', 'docsUrl' => $bcCleanDocs(4)],
            'P' => ['id' => 48, 'slug' => $bcCleanUser(48, 'Prashant'), 'firstName' => 'Prashant', 'initials' => 'P', 'bg' => 'bg-[#2563eb]', 'name' => 'Prashant', 'roleBadge' => '', 'jobTitle' => 'Analyst at Ajath Infotech Pvt Ltd', 'avatar' => '/uploads/avatars/22369742.png', 'docsUrl' => $bcCleanDocs(26)],
            'AG' => ['id' => 146, 'slug' => $bcCleanUser(146, 'Ankit G.'), 'firstName' => 'Ankit', 'initials' => 'AG', 'bg' => 'bg-[#d946ef]', 'name' => 'Ankit G.', 'roleBadge' => '', 'jobTitle' => 'Business Development at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(5)],
            'S' => ['id' => 45, 'slug' => $bcCleanUser(45, 'Shubham'), 'firstName' => 'Shubham', 'initials' => 'S', 'bg' => 'bg-[#2ebd85]', 'name' => 'Shubham', 'roleBadge' => '', 'jobTitle' => 'Sn. Php developer at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(48)],
            'RB' => ['id' => 149, 'slug' => $bcCleanUser(149, 'Rudra Banger'), 'firstName' => 'Rudra', 'initials' => 'RB', 'bg' => 'bg-[#92400e]', 'name' => 'Rudra Banger', 'roleBadge' => '', 'jobTitle' => 'Team Member at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'TS' => ['id' => 153, 'slug' => $bcCleanUser(153, 'Tanu Shree'), 'firstName' => 'Tanu', 'initials' => 'TS', 'bg' => 'bg-[#eab308]', 'name' => 'Tanu Shree', 'roleBadge' => '', 'jobTitle' => 'HR Executive at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
            'K' => ['id' => 202, 'slug' => $bcCleanUser(202, 'Kashish'), 'firstName' => 'Kashish', 'initials' => 'K', 'bg' => 'bg-[#10b981]', 'name' => 'Kashish', 'roleBadge' => '', 'jobTitle' => 'Business Analyst at Ajath Infotech Pvt Ltd', 'avatar' => null, 'docsUrl' => $bcCleanDocs(4)],
        ];
    @endphp
    <script>
        lucide.createIcons();

        // Populated on demand from /pings/{userSlug}/json (strictly private to signed-in user)
        window.DRAWER_PINGS_DATA = {};
        window.BC_DEFAULT_DOCS_URL = @json($bcDefaultDocsUrl);
        window.BC_USERS_BY_INITIALS = @json($bcUsersMap);

        window.openUserProfileModal = function(u) {
            if (!u) return;
            const mapped = {
                id: u.id || 45,
                slug: u.slug || null,
                isSelf: !!u.isSelf || u.id == 1 || /manjot/i.test(u.name || ''),
                firstName: u.firstName || (u.name ? u.name.split(' ')[0] : 'Member'),
                initials: u.initials || 'TM',
                bg: u.bg || 'bg-[#00897b]',
                name: u.name || 'Team Member',
                roleBadge: u.roleBadge || (u.role === 'Owner' || u.role === 'Admin' || u.role === 'Client' ? u.role : ''),
                jobTitle: u.jobTitle || u.title || 'Team Member at Ajath Infotech Pvt Ltd',
                location: u.location || '',
                bio: u.bio || '',
                avatar: u.avatar || null,
                docsUrl: u.docsUrl || window.BC_DEFAULT_DOCS_URL
            };
            window.dispatchEvent(new CustomEvent('open-user-profile', { detail: mapped }));
        };

        window.resolveBcUserFromElement = function(el) {
            if (!el) return null;
            const img = el.tagName === 'IMG' ? el : el.querySelector('img');
            if (img) {
                const src = (img.getAttribute('src') || '');
                const alt = (img.getAttribute('alt') || img.getAttribute('title') || el.getAttribute('title') || '').trim();
                if (src.includes('22369668') || src.includes('avatar_1_') || /manjot/i.test(alt) || alt === 'Me') {
                    return window.BC_USERS_BY_INITIALS['M'];
                }
                if (src.includes('25036340') || src.includes('22369672') || src.includes('22369669') || /shachish/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['SK'];
                }
                if (src.includes('22369742') || src.includes('22369670') || /prashant/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['P'];
                }
                if (src.includes('52829137') || src.includes('49471926') || /edward/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['E'];
                }
                if (src.includes('53122994') || src.includes('39059742') || /gaurav/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['GK'];
                }
                if (src.includes('23053551') || /pawandeep/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['PK'];
                }
                if (src.includes('35685578') || src.includes('48563099') || /rajesh/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['RK'];
                }
                if (src.includes('51410494') || /rishabh/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['RO'];
                }
                if (src.includes('52873395') || /shiv/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['SN'];
                }
                if (src.includes('47630095') || /harshvardhan/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['HK'];
                }
                if (src.includes('48060513') || /nirdesh/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['NV'];
                }
                if (src.includes('48443395') || /nikhil/i.test(alt)) {
                    return window.BC_USERS_BY_INITIALS['NA'];
                }
                // Match by alt name against known users
                for (const key in window.BC_USERS_BY_INITIALS) {
                    const u = window.BC_USERS_BY_INITIALS[key];
                    if (alt && (u.name.toLowerCase() === alt.toLowerCase() || alt.toLowerCase().includes(u.firstName.toLowerCase()))) {
                        return u;
                    }
                }
                if (src.includes('/uploads/avatars/') || alt) {
                    const displayName = (alt && alt !== 'Member' && alt !== 'Avatar') ? alt : 'Team Member';
                    const first = displayName.split(' ')[0] || 'Member';
                    const init = displayName.split(' ').map(p => p[0]).join('').toUpperCase().slice(0, 2) || 'TM';
                    return { id: 45, slug: '{{ $bcCleanUser(45, 'Team Member') }}', firstName: first, initials: init, bg: 'bg-[#00897b]', name: displayName, roleBadge: '', jobTitle: 'Team Member at Ajath Infotech Pvt Ltd', avatar: src || null, docsUrl: window.BC_DEFAULT_DOCS_URL };
                }
            }

            // Otherwise check initials text
            if (el.querySelector('svg')) return null;
            const rawText = (el.textContent || '').replace(/OUT$/i, '').trim().toUpperCase();
            if (window.BC_USERS_BY_INITIALS[rawText]) {
                return window.BC_USERS_BY_INITIALS[rawText];
            }
            if (/^[A-Z]{1,4}$/.test(rawText)) {
                const titleAttr = (el.getAttribute('title') || '').trim();
                const displayName = titleAttr || rawText;
                const first = displayName.split(' ')[0] || rawText;
                return { id: 45, slug: '{{ $bcCleanUser(45, 'Team Member') }}', firstName: first, initials: rawText, bg: 'bg-[#00897b]', name: displayName, roleBadge: '', jobTitle: 'Team Member at Ajath Infotech Pvt Ltd', avatar: null, docsUrl: window.BC_DEFAULT_DOCS_URL };
            }
            return null;
        };

        // Ensure Manjot's avatar always uses 22369668.png and displays the yellow OUT badge when Out of Office is active
        window.decorateManjotOooAvatars = function() {
            const oooActive = localStorage.getItem('bc_ooo_active') === '1';
            document.querySelectorAll('img').forEach(function(img) {
                const src = img.getAttribute('src') || '';
                if (src.includes('avatar_1_')) {
                    img.setAttribute('src', '/uploads/avatars/22369668.png');
                }
                const updatedSrc = img.getAttribute('src') || '';
                const isManjot = updatedSrc.includes('22369668.png');
                if (!isManjot) return;
                img.style.cursor = 'pointer';
                // Skip large 104px profile modal avatar
                if (img.classList.contains('w-[104px]')) return;
                const parent = img.parentElement;
                if (!parent) return;
                if (parent.classList.contains('rounded-full') && parent.classList.contains('overflow-hidden')) {
                    if (getComputedStyle(parent).position === 'static') {
                        parent.classList.add('relative');
                    }
                    let badge = parent.querySelector('.bc-ooo-badge');
                    if (oooActive && !badge && !parent.querySelector('span.bg-\\[\\#facc15\\]')) {
                        const rect = parent.getBoundingClientRect();
                        const fontSize = (rect.width && rect.width <= 20) ? '4.8px' : ((rect.width && rect.width <= 28) ? '5.8px' : '6.8px');
                        badge = document.createElement('span');
                        badge.className = 'bc-ooo-badge absolute bottom-0 inset-x-0 h-[36%] bg-[#facc15] flex items-center justify-center pointer-events-none';
                        badge.innerHTML = '<span style="font-size:' + fontSize + '" class="font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>';
                        parent.appendChild(badge);
                    } else if (!oooActive && badge) {
                        badge.remove();
                    }
                } else if (img.classList.contains('rounded-full') && !parent.classList.contains('bc-avatar-ooo-wrap')) {
                    if (!oooActive) return;
                    const wrap = document.createElement('span');
                    wrap.className = 'bc-avatar-ooo-wrap relative inline-flex rounded-full overflow-hidden flex-shrink-0 cursor-pointer';
                    const sizeClasses = ['w-4','h-4','w-5','h-5','w-6','h-6','w-7','h-7','w-8','h-8','w-9','h-9','w-10','h-10','w-[16px]','h-[16px]','w-[18px]','h-[18px]','w-[20px]','h-[20px]','w-[22px]','h-[22px]','w-[24px]','h-[24px]','w-[26px]','h-[26px]','w-[28px]','h-[28px]','w-[30px]','h-[30px]','w-[32px]','h-[32px]','w-[34px]','h-[34px]','w-[36px]','h-[36px]','w-[40px]','h-[40px]','w-[42px]','h-[42px]','w-[44px]','h-[44px]','mt-0.5','-ml-1','border','border-white'];
                    sizeClasses.forEach(c => {
                        if (img.classList.contains(c)) {
                            wrap.classList.add(c);
                        }
                    });
                    img.parentNode.insertBefore(wrap, img);
                    wrap.appendChild(img);
                    img.className = 'w-full h-full object-cover';
                    const rect = wrap.getBoundingClientRect();
                    const fontSize = (rect.width && rect.width <= 20) ? '4.8px' : ((rect.width && rect.width <= 28) ? '5.8px' : '6.8px');
                    const badge = document.createElement('span');
                    badge.className = 'bc-ooo-badge absolute bottom-0 inset-x-0 h-[36%] bg-[#facc15] flex items-center justify-center pointer-events-none';
                    badge.innerHTML = '<span style="font-size:' + fontSize + '" class="font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>';
                    wrap.appendChild(badge);
                }
            });
        };

        document.addEventListener('DOMContentLoaded', function() {
            window.decorateManjotOooAvatars();
            setTimeout(window.decorateManjotOooAvatars, 250);
        });

        // Global delegate so tapping ANY DP/avatar badge across any page opens the User Profile Modal
        document.addEventListener('click', function(e) {
            const target = e.target;
            if (!target || !target.closest) return;
            // Skip bottom-left My Account dock button, project people setup bar, Pings & Notifications drawer, Pings pages, Boost pills, and Profile Modal itself
            if (
                target.closest('[title="My Account"]') ||
                target.closest('[title="Set up who\'s on this project"]') ||
                target.closest('a[href*="/people"]') ||
                target.closest('[role="dialog"]') ||
                target.closest('[aria-label="Pings and Notifications"]') ||
                target.closest('aside[role="complementary"]') ||
                target.closest('[title="Click to remove boost"]') ||
                target.closest('button[data-user-badge]') ||
                window.location.pathname.startsWith('/my/pings') ||
                window.location.pathname.startsWith('/pings')
            ) return;

            const avatarEl = target.closest('img.rounded-full, img[src*="/uploads/avatars/"], span.rounded-full, div.rounded-full');
            if (!avatarEl) return;

            const resolvedUser = window.resolveBcUserFromElement(avatarEl);
            if (resolvedUser) {
                e.preventDefault();
                e.stopPropagation();
                window.dispatchEvent(new CustomEvent('open-user-profile', { detail: resolvedUser }));
            }
        }, true);

        // Global Basecamp Bookmark Toggle & State Sync
        window.applyBookmarkVisual = function(btn, isBookmarked) {
            if (!btn) return;
            const labelEl = btn.querySelector('[data-bookmark-label]') || btn.querySelector('span');
            if (labelEl) {
                labelEl.textContent = isBookmarked ? 'Bookmarked' : 'Bookmark';
            }
            const svgEl = btn.querySelector('svg');
            if (svgEl) {
                svgEl.setAttribute('fill', isBookmarked ? 'currentColor' : 'none');
            }
        };

        window.syncBookmarkButtons = function() {
            let list = [];
            try {
                list = JSON.parse(localStorage.getItem('bc_bookmarks') || '[]');
            } catch (e) {}
            const currentUrl = window.location.pathname + window.location.search;
            const isBookmarked = list.some(function(b) { return b && b.url === currentUrl; });
            document.querySelectorAll('[data-bookmark-label]').forEach(function(span) {
                window.applyBookmarkVisual(span.closest('button'), isBookmarked);
            });
        };

        window.toggleBookmark = function(btn) {
            const currentUrl = window.location.pathname + window.location.search;
            const h1 = document.querySelector('main h1');
            const title = (h1 ? h1.innerText : document.title.split(' - ')[0]).trim();
            const projLink = document.querySelector('main a[href*="/projects/"]');
            const project = (projLink ? projLink.innerText : 'Project').trim();
            const author = @json(Auth::check() ? (Auth::user()->name ?? 'Member') : 'Member');
            const now = new Date();
            let hours = now.getHours();
            const mins = String(now.getMinutes()).padStart(2, '0');
            const ampm = hours >= 12 ? 'pm' : 'am';
            hours = hours % 12 || 12;
            const savedAt = 'Saved today ' + hours + ':' + mins + ampm;

            let list = [];
            try {
                list = JSON.parse(localStorage.getItem('bc_bookmarks') || '[]');
            } catch (e) {}
            const existingIdx = list.findIndex(function(b) { return b && b.url === currentUrl; });
            let isNowBookmarked = false;
            if (existingIdx !== -1) {
                list.splice(existingIdx, 1);
                isNowBookmarked = false;
            } else {
                list.unshift({
                    url: currentUrl,
                    title: title,
                    project: project,
                    author: author,
                    type: 'folder',
                    savedAt: savedAt,
                    timestamp: Date.now()
                });
                isNowBookmarked = true;
            }
            try {
                localStorage.setItem('bc_bookmarks', JSON.stringify(list));
            } catch (e) {}

            window.applyBookmarkVisual(btn, isNowBookmarked);

            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            fetch('/my/bookmarks/toggle', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': token
                },
                body: new URLSearchParams({
                    url: currentUrl,
                    title: title,
                    project: project,
                    author: author,
                    type: 'folder',
                    savedAt: savedAt,
                    _token: token
                })
            }).catch(function() {});
        };

        document.addEventListener('DOMContentLoaded', window.syncBookmarkButtons);
        window.syncBookmarkButtons();

        // =========================================================================
        // Universal Basecamp @Mention Autocomplete Engine (Matches media_1793346439836_4b9bbafa.jpg 1:1)
        // =========================================================================
        (function () {
            @php
                $navMentionPeople = ($navUserRole === 'CLIENT')
                    ? array_map(fn ($p) => [
                        'id' => $p['id'],
                        'name' => $p['name'],
                        'insertName' => $p['name'],
                        'initials' => $p['initials'],
                        'bg' => $p['bg'],
                        'avatar' => $p['avatar'],
                        'ooo' => null,
                    ], $navPingDirectory)
                    : [
                        ['id' => 'group_dm', 'name' => 'Delivery Managers (1)', 'insertName' => 'Delivery Managers', 'isGroup' => true, 'initials' => 'DM', 'bg' => '#1d2d35', 'avatar' => null, 'ooo' => null],
                        ['id' => 4, 'name' => 'Gaurav Khulbey', 'insertName' => 'Gaurav Khulbey', 'initials' => 'GK', 'bg' => '#e879f9', 'avatar' => null, 'ooo' => null],
                        ['id' => 1, 'name' => 'Manjot Singh', 'insertName' => 'Manjot Singh', 'initials' => 'MS', 'bg' => '#1d4ed8', 'avatar' => '/uploads/avatars/22369668.png', 'ooo' => 'OUT (back on Nov 6)'],
                        ['id' => 2, 'name' => 'Pawandeep Kaur', 'insertName' => 'Pawandeep Kaur', 'initials' => 'PK', 'bg' => '#00897b', 'avatar' => null, 'ooo' => null],
                        ['id' => 3, 'name' => 'Prashant', 'insertName' => 'Prashant', 'initials' => 'P', 'bg' => '#0284c7', 'avatar' => '/uploads/avatars/22369670.png', 'ooo' => null],
                        ['id' => 5, 'name' => 'Rajesh Kumar', 'insertName' => 'Rajesh Kumar', 'initials' => 'RK', 'bg' => '#e879f9', 'avatar' => null, 'ooo' => null],
                        ['id' => 6, 'name' => 'Rishabh Ojha', 'insertName' => 'Rishabh Ojha', 'initials' => 'RO', 'bg' => '#00897b', 'avatar' => null, 'ooo' => null],
                        ['id' => 60, 'name' => 'Shachish Sneh', 'insertName' => 'Shachish Sneh', 'initials' => 'SS', 'bg' => '#00a884', 'avatar' => '/uploads/avatars/25036340.png', 'ooo' => null],
                        ['id' => 62, 'name' => 'Shiv Narayan', 'insertName' => 'Shiv Narayan', 'initials' => 'SN', 'bg' => '#9333ea', 'avatar' => null, 'ooo' => null],
                        ['id' => 47, 'name' => 'Harshvardhan Singh', 'insertName' => 'Harshvardhan Singh', 'initials' => 'HS', 'bg' => '#c026d3', 'avatar' => '/uploads/avatars/47630095.png', 'ooo' => null],
                        ['id' => 148, 'name' => 'Nirdesh Verma', 'insertName' => 'Nirdesh Verma', 'initials' => 'NV', 'bg' => '#0d9488', 'avatar' => '/uploads/avatars/48060513.png', 'ooo' => null],
                        ['id' => 147, 'name' => 'Nikhil Aneja', 'insertName' => 'Nikhil Aneja', 'initials' => 'NA', 'bg' => '#0284c7', 'avatar' => '/uploads/avatars/48443395.png', 'ooo' => null],
                    ];
            @endphp
            const MENTION_PEOPLE = {!! json_encode($navMentionPeople, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};

            let menuEl = null;
            let activeField = null;
            let mentionStartIdx = -1;
            let filteredList = [];
            let selectedIdx = 0;

            function ensureMenu() {
                if (menuEl) return menuEl;
                menuEl = document.createElement('div');
                menuEl.id = 'bc-global-mention-menu';
                menuEl.style.cssText = 'position:fixed;z-index:9999;display:none;width:248px;max-height:218px;overflow-y:auto;background:#ffffff;border:1px solid #d8d4cc;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.14);padding:4px;font-family:inherit;';
                document.body.appendChild(menuEl);
                return menuEl;
            }

            function hideMenu() {
                if (menuEl) menuEl.style.display = 'none';
                activeField = null;
                mentionStartIdx = -1;
                filteredList = [];
                selectedIdx = 0;
            }

            function renderMenu() {
                const m = ensureMenu();
                if (!filteredList.length) {
                    hideMenu();
                    return;
                }
                let html = '';
                filteredList.forEach(function (p, idx) {
                    const isSel = idx === selectedIdx;
                    const rowBg = isSel ? '#1b6ac9' : 'transparent';
                    const nameColor = isSel ? '#ffffff' : '#1d2d35';
                    const oooColor = isSel ? 'rgba(255,255,255,0.85)' : '#8c8881';

                    let avatarHtml = '';
                    if (p.isGroup) {
                        avatarHtml = '<span style="width:24px;height:24px;border-radius:9999px;background:#1d2d35;color:#fff;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(255,255,255,0.35);">'
                            + '<svg style="width:14px;height:14px;" viewBox="0 0 24 24" fill="currentColor"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>'
                            + '</span>';
                    } else if (p.avatar) {
                        const outBadge = p.ooo
                            ? '<span style="position:absolute;bottom:-2px;left:50%;transform:translateX(-50%);background:#ffd500;color:#1d2d35;font-size:6.5px;font-weight:900;padding:0 3px;border-radius:2px;line-height:1.2;">OUT</span>'
                            : '';
                        avatarHtml = '<span style="position:relative;width:24px;height:24px;display:inline-flex;flex-shrink:0;">'
                            + '<img src="' + p.avatar + '" alt="" style="width:24px;height:24px;border-radius:9999px;object-fit:cover;">'
                            + outBadge
                            + '</span>';
                    } else {
                        avatarHtml = '<span style="width:24px;height:24px;border-radius:9999px;background:' + p.bg + ';color:#fff;font-weight:700;font-size:10px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' + p.initials + '</span>';
                    }

                    const oooText = p.ooo
                        ? '<span style="font-size:11px;font-weight:400;color:' + oooColor + ';margin-left:5px;white-space:nowrap;">' + p.ooo + '</span>'
                        : '';

                    html += '<button type="button" data-mention-idx="' + idx + '" style="width:100%;display:flex;align-items:center;gap:7px;padding:5px 8px;border:0;border-radius:5px;background:' + rowBg + ';text-align:left;cursor:pointer;">'
                        + avatarHtml
                        + '<div style="min-width:0;flex:1;display:flex;align-items:baseline;overflow:hidden;">'
                        + '<span style="font-size:13.5px;font-weight:500;color:' + nameColor + ';white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + p.name + '</span>'
                        + oooText
                        + '</div>'
                        + '</button>';
                });
                m.innerHTML = html;
                m.querySelectorAll('button[data-mention-idx]').forEach(function (btn) {
                    btn.addEventListener('mouseenter', function () {
                        const i = parseInt(btn.getAttribute('data-mention-idx'), 10);
                        if (!isNaN(i) && i !== selectedIdx) {
                            selectedIdx = i;
                            renderMenu();
                        }
                    });
                    btn.addEventListener('mousedown', function (ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        const i = parseInt(btn.getAttribute('data-mention-idx'), 10);
                        if (filteredList[i]) {
                            insertMention(filteredList[i]);
                        }
                    });
                });
            }

            function positionMenu(el) {
                const m = ensureMenu();
                m.style.visibility = 'hidden';
                m.style.display = 'block';
                const menuH = m.offsetHeight || 218;
                const rect = el.getBoundingClientRect();
                let top = rect.top + 34;
                let left = rect.left + 8;
                if (rect.bottom + menuH + 16 > window.innerHeight || el.getAttribute('name') === 'content') {
                    top = Math.max(12, rect.top - menuH - 8);
                    left = Math.max(12, rect.left + 8);
                }
                if (left + 260 > window.innerWidth) {
                    left = Math.max(12, window.innerWidth - 265);
                }
                m.style.top = top + 'px';
                m.style.left = left + 'px';
                m.style.visibility = 'visible';
                m.style.display = 'block';
            }

            function insertMention(person) {
                if (!activeField || !person) return;
                if (activeField.tagName === 'TEXTAREA' || activeField.tagName === 'INPUT') {
                    const val = activeField.value || '';
                    const caret = typeof activeField.selectionStart === 'number' ? activeField.selectionStart : val.length;
                    const before = val.slice(0, mentionStartIdx);
                    const after = val.slice(caret);
                    const replacement = '@' + (person.insertName || person.name) + ' ';
                    activeField.value = before + replacement + after;
                    const newCaret = before.length + replacement.length;
                    activeField.focus();
                    try {
                        activeField.setSelectionRange(newCaret, newCaret);
                    } catch (e) {}
                    activeField.dispatchEvent(new Event('input', { bubbles: true }));
                }
                hideMenu();
            }

            function handleFieldInput(el) {
                if (!el || (el.tagName !== 'TEXTAREA' && el.tagName !== 'INPUT')) return;
                const val = el.value || '';
                const caret = typeof el.selectionStart === 'number' ? el.selectionStart : val.length;
                const textBeforeCaret = val.slice(0, caret);
                const match = textBeforeCaret.match(/(?:^|\s)@([a-zA-Z0-9_]{0,20})$/);
                if (!match) {
                    hideMenu();
                    return;
                }
                const query = (match[1] || '').toLowerCase();
                mentionStartIdx = textBeforeCaret.lastIndexOf('@');
                activeField = el;
                filteredList = MENTION_PEOPLE.filter(function (p) {
                    return p.name.toLowerCase().includes(query);
                });
                if (!filteredList.length) {
                    hideMenu();
                    return;
                }
                selectedIdx = 0;
                renderMenu();
                positionMenu(el);
            }

            document.addEventListener('input', function (e) {
                const t = e.target;
                if (t && (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && t.type === 'text'))) {
                    handleFieldInput(t);
                }
            }, true);

            document.addEventListener('focusin', function (e) {
                const t = e.target;
                if (t && (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && t.type === 'text'))) {
                    if ((t.value || '').includes('@')) {
                        handleFieldInput(t);
                    }
                }
            }, true);

            document.addEventListener('keyup', function (e) {
                if (['ArrowDown', 'ArrowUp', 'Enter', 'Tab', 'Escape'].includes(e.key)) return;
                const t = e.target;
                if (t && (t.tagName === 'TEXTAREA' || (t.tagName === 'INPUT' && t.type === 'text'))) {
                    handleFieldInput(t);
                }
            }, true);

            document.addEventListener('keydown', function (e) {
                if (!menuEl || menuEl.style.display === 'none' || !filteredList.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    e.stopPropagation();
                    selectedIdx = (selectedIdx + 1) % filteredList.length;
                    renderMenu();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    e.stopPropagation();
                    selectedIdx = (selectedIdx - 1 + filteredList.length) % filteredList.length;
                    renderMenu();
                } else if (e.key === 'Enter' || e.key === 'Tab') {
                    e.preventDefault();
                    e.stopPropagation();
                    insertMention(filteredList[selectedIdx]);
                } else if (e.key === 'Escape') {
                    hideMenu();
                }
            }, true);

            document.addEventListener('click', function (e) {
                if (menuEl && menuEl.style.display !== 'none' && !menuEl.contains(e.target) && e.target !== activeField) {
                    hideMenu();
                }
            });
        })();
    </script>
</body>
</html>
