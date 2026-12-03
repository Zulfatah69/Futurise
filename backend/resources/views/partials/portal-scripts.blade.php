<script>
(function () {
    // 1. Progressive Custom Select fallback for browsers without native appearance: base-select
    const supportsBaseSelect = typeof CSS !== 'undefined' && typeof CSS.supports === 'function' && CSS.supports('appearance', 'base-select');

    function closeAllFallbackSelects(exceptWrapper) {
        document.querySelectorAll('.ui-select-fallback.is-open').forEach((wrap) => {
            if (wrap === exceptWrapper) return;
            wrap.classList.remove('is-open');
            const trigger = wrap.querySelector('.ui-select-trigger');
            const menu = wrap.querySelector('.ui-select-menu');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (menu) menu.classList.remove('is-open', 'open-up');
        });
    }

    function enhanceFallbackSelect(selectEl) {
        if (supportsBaseSelect || selectEl.dataset.uiSelectBound === '1') return;
        selectEl.dataset.uiSelectBound = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'ui-select-fallback';

        selectEl.parentNode.insertBefore(wrapper, selectEl);
        wrapper.appendChild(selectEl);
        selectEl.classList.add('visually-hidden');
        selectEl.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'ui-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const labelFor = selectEl.id ? document.querySelector(`label[for="${CSS.escape(selectEl.id)}"]`) : null;
        if (labelFor) {
            if (!labelFor.id) labelFor.id = `${selectEl.id}-label`;
            trigger.setAttribute('aria-labelledby', labelFor.id);
        }

        const triggerText = document.createElement('span');
        triggerText.className = 'ui-select-trigger-text';
        trigger.appendChild(triggerText);

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.setAttribute('stroke-linecap', 'round');
        chevron.setAttribute('stroke-linejoin', 'round');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.classList.add('ui-select-chevron');
        chevron.innerHTML = '<path d="m6 9 6 6 6-6"/>';
        trigger.appendChild(chevron);

        const menu = document.createElement('div');
        menu.className = 'ui-select-menu';
        menu.setAttribute('role', 'listbox');

        const options = Array.from(selectEl.options);
        const optionButtons = [];

        options.forEach((opt, idx) => {
            const optBtn = document.createElement('button');
            optBtn.type = 'button';
            optBtn.className = 'ui-select-option';
            optBtn.setAttribute('role', 'option');
            optBtn.dataset.value = opt.value;
            optBtn.dataset.index = String(idx);
            optBtn.disabled = opt.disabled;

            const span = document.createElement('span');
            span.textContent = opt.textContent.trim();
            optBtn.appendChild(span);

            const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            check.setAttribute('viewBox', '0 0 24 24');
            check.setAttribute('fill', 'none');
            check.setAttribute('stroke', 'currentColor');
            check.setAttribute('stroke-width', '2.5');
            check.setAttribute('stroke-linecap', 'round');
            check.setAttribute('stroke-linejoin', 'round');
            check.setAttribute('aria-hidden', 'true');
            check.classList.add('ui-select-check');
            check.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
            optBtn.appendChild(check);

            optBtn.addEventListener('click', () => {
                selectEl.value = opt.value;
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                syncTriggerAndOptions();
                closeAllFallbackSelects();
                trigger.focus();
            });

            menu.appendChild(optBtn);
            optionButtons.push(optBtn);
        });

        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);

        function syncTriggerAndOptions() {
            const selected = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
            triggerText.textContent = selected ? selected.textContent.trim() : '';
            triggerText.classList.toggle('is-placeholder', !selected || selected.value === '');
            optionButtons.forEach((btn) => {
                const isSelected = btn.dataset.value === selectEl.value;
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
        }

        function openMenu() {
            closeAllFallbackSelects(wrapper);
            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            menu.classList.toggle('open-up', spaceBelow < 240 && rect.top > spaceBelow);
            wrapper.classList.add('is-open');
            menu.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            const selectedBtn = optionButtons.find((b) => b.getAttribute('aria-selected') === 'true') || optionButtons[0];
            if (selectedBtn) selectedBtn.focus();
        }

        trigger.addEventListener('click', () => {
            if (menu.classList.contains('is-open')) {
                closeAllFallbackSelects();
            } else {
                openMenu();
            }
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openMenu();
            }
        });

        menu.addEventListener('keydown', (e) => {
            const activeIdx = optionButtons.indexOf(document.activeElement);
            if (e.key === 'Escape') {
                e.preventDefault();
                closeAllFallbackSelects();
                trigger.focus();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                const next = optionButtons[(activeIdx + 1) % optionButtons.length];
                if (next) next.focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prev = optionButtons[(activeIdx - 1 + optionButtons.length) % optionButtons.length];
                if (prev) prev.focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                if (optionButtons[0]) optionButtons[0].focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                if (optionButtons[optionButtons.length - 1]) optionButtons[optionButtons.length - 1].focus();
            } else if (e.key === 'Tab') {
                closeAllFallbackSelects();
            }
        });

        const form = selectEl.form;

        trigger.setAttribute('aria-invalid', 'false');

        selectEl.addEventListener('invalid', (e) => {
            e.preventDefault();
            wrapper.classList.add('is-invalid');
            trigger.setAttribute('aria-invalid', 'true');
            const firstInvalid = form ? form.querySelector(':invalid') : selectEl;
            if (!firstInvalid || firstInvalid === selectEl) {
                trigger.focus();
            }
        });

        selectEl.addEventListener('change', () => {
            if (selectEl.validity.valid) {
                wrapper.classList.remove('is-invalid');
                trigger.setAttribute('aria-invalid', 'false');
            }
            syncTriggerAndOptions();
        });
        syncTriggerAndOptions();
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.ui-select-fallback')) {
            closeAllFallbackSelects();
        }
    });

    // 2. Modern Drag-and-Drop File Dropzone
    function formatBytes(bytes) {
        if (!bytes) return '0 KB';
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function fileExtLabel(filename) {
        const parts = (filename || '').split('.');
        return parts.length > 1 ? parts.pop().slice(0, 4).toUpperCase() : 'FILE';
    }

    function initDropzone(zone) {
        if (zone.dataset.uiDropzoneBound === '1') return;
        zone.dataset.uiDropzoneBound = '1';

        const input = zone.querySelector('.ui-dropzone-input');
        const filenameEl = zone.querySelector('.ui-dropzone-filename');
        const filesizeEl = zone.querySelector('.ui-dropzone-filesize');
        const badgeEl = zone.querySelector('.ui-dropzone-badge');
        const thumbEl = zone.querySelector('.ui-dropzone-thumb');
        const removeBtn = zone.querySelector('[data-dropzone-remove]');
        const changeBtn = zone.querySelector('[data-dropzone-change]');
        const errorEl = zone.parentElement?.querySelector('.ui-dropzone-error');
        const maxMb = Number(zone.dataset.maxMb || '25');
        let activeObjectUrl = null;

        function clearPreview() {
            if (activeObjectUrl) {
                URL.revokeObjectURL(activeObjectUrl);
                activeObjectUrl = null;
            }
            if (thumbEl) {
                thumbEl.style.display = 'none';
                thumbEl.removeAttribute('src');
            }
            if (badgeEl) badgeEl.style.display = 'inline-flex';
            zone.classList.remove('has-file');
            if (filenameEl) filenameEl.textContent = '';
            if (filesizeEl) filesizeEl.textContent = '';
        }

        function showError(msg) {
            if (!errorEl) return;
            errorEl.textContent = msg || '';
            errorEl.classList.toggle('is-visible', Boolean(msg));
        }

        function applyFile(file) {
            showError('');
            if (!file) {
                clearPreview();
                return;
            }

            if (file.size > maxMb * 1024 * 1024) {
                input.value = '';
                clearPreview();
                showError(`Ukuran berkas melebihi batas maksimal ${maxMb} MB.`);
                return;
            }

            if (filenameEl) filenameEl.textContent = file.name;
            if (filesizeEl) filesizeEl.textContent = formatBytes(file.size);
            if (badgeEl) badgeEl.textContent = fileExtLabel(file.name);

            if (thumbEl && file.type && file.type.startsWith('image/')) {
                if (activeObjectUrl) URL.revokeObjectURL(activeObjectUrl);
                activeObjectUrl = URL.createObjectURL(file);
                thumbEl.src = activeObjectUrl;
                thumbEl.alt = file.name;
                thumbEl.style.display = 'block';
                if (badgeEl) badgeEl.style.display = 'none';
            } else if (thumbEl) {
                thumbEl.style.display = 'none';
                if (badgeEl) badgeEl.style.display = 'inline-flex';
            }

            zone.classList.add('has-file');
        }

        if (!input) return;

        input.addEventListener('change', () => {
            applyFile(input.files && input.files[0] ? input.files[0] : null);
        });

        if (removeBtn) {
            removeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                input.value = '';
                clearPreview();
                showError('');
                input.focus();
            });
        }

        if (changeBtn) {
            changeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                input.click();
            });
        }

        ['dragenter', 'dragover'].forEach((evtName) => {
            zone.addEventListener(evtName, (e) => {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach((evtName) => {
            zone.addEventListener(evtName, () => {
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('is-dragover');
            const droppedFiles = e.dataTransfer?.files;
            if (droppedFiles && droppedFiles.length > 0) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(droppedFiles[0]);
                    input.files = dt.files;
                } catch {}
                applyFile(droppedFiles[0]);
            }
        });
    }

    // 3. Post-interaction validation ARIA sync (:user-invalid + fallback)
    function initPostInteractionAria() {
        const supportsUserInvalid = typeof CSS !== 'undefined' && typeof CSS.supports === 'function' && CSS.supports('selector(:user-invalid)');
        const dirty = new WeakMap();

        const sync = (el) => {
            if (!el.matches?.('input, select, textarea') || el.type === 'hidden') return;
            if (supportsUserInvalid) {
                el.setAttribute('aria-invalid', el.matches(':user-invalid') ? 'true' : 'false');
                return;
            }
            const state = dirty.get(el);
            if (!state || (!state.blurred && !state.submitted)) {
                el.setAttribute('aria-invalid', 'false');
                return;
            }
            const valid = el.checkValidity();
            el.classList.toggle('user-invalid-fallback', !valid);
            el.setAttribute('aria-invalid', valid ? 'false' : 'true');
        };

        document.querySelectorAll('input, select, textarea').forEach((el) => {
            if (el.type !== 'hidden' && !el.hasAttribute('aria-invalid')) {
                el.setAttribute('aria-invalid', 'false');
            }
        });

        document.addEventListener('blur', (e) => {
            const el = e.target;
            if (!el.matches?.('input, select, textarea')) return;
            const state = dirty.get(el) || { interacted: false, blurred: false, submitted: false };
            state.blurred = true;
            dirty.set(el, state);
            sync(el);
        }, true);

        document.addEventListener('input', (e) => {
            const el = e.target;
            if (!el.matches?.('input, textarea')) return;
            const state = dirty.get(el) || { interacted: false, blurred: false, submitted: false };
            state.interacted = true;
            dirty.set(el, state);
            if (state.blurred || el.getAttribute('aria-invalid') === 'true') sync(el);
        });

        document.addEventListener('change', (e) => {
            const el = e.target;
            if (!el.matches?.('input, select, textarea')) return;
            const state = dirty.get(el) || { interacted: false, blurred: false, submitted: false };
            state.interacted = true;
            state.blurred = true;
            dirty.set(el, state);
            sync(el);
        }, true);

        document.addEventListener('invalid', (e) => {
            const el = e.target;
            const state = dirty.get(el) || { interacted: true, blurred: true, submitted: true };
            state.submitted = true;
            dirty.set(el, state);
            sync(el);
        }, true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('select.ui-select').forEach(enhanceFallbackSelect);
        document.querySelectorAll('.ui-dropzone').forEach(initDropzone);
        initPostInteractionAria();
    });

    window.futuriseUi = {
        enhanceSelect: enhanceFallbackSelect,
        initDropzone: initDropzone,
    };
})();
</script>
