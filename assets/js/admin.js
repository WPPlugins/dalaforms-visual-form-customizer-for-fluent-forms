/* DalaForms editor. All visual changes are previews until saved. */
(function () {
    'use strict';

    // Custom Designs overview: independent switches, with inline feedback.
    const listData = document.getElementById('vfcff2317-list-data');
    if (listData) {
        const listStatus = document.getElementById('vfcff2317-designs-feedback');
        document.querySelectorAll('[data-switch-context="list"]').forEach((toggle) => {
            toggle.addEventListener('click', async () => {
                if (toggle.disabled) {
                    return;
                }
                const formId = toggle.dataset.activeForm;
                const enabling = toggle.getAttribute('aria-checked') !== 'true';
                const body = new URLSearchParams({
                    action: 'vfcff2317_set_active',
                    nonce: listData.dataset.nonce,
                    form_id: formId,
                    enabled: enabling ? '1' : '0'
                });
                toggle.disabled = true;
                try {
                    const response = await fetch(listData.dataset.ajaxUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                        body: body.toString()
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.data && result.data.message ? result.data.message : 'Unable to change activation.');
                    }
                    const enabled = Boolean(result.data.active);
                    toggle.setAttribute('aria-checked', String(enabled));
                    toggle.setAttribute('aria-label', enabled ? 'Deactivate design' : 'Activate saved design');
                    toggle.classList.toggle('is-on', enabled);
                    const text = toggle.querySelector('.vfcff2317-switch-text');
                    if (text) {
                        text.textContent = enabled ? 'ON' : 'OFF';
                    }
                    const badge = document.querySelector('[data-design-state-label="' + formId + '"]');
                    if (badge) {
                        badge.textContent = result.data.label;
                        badge.className = 'vfcff2317-status vfcff2317-status-' + result.data.status;
                    }
                    vfcff2317RefreshSummary();
                    listStatus.textContent = result.data.message;
                    listStatus.classList.remove('is-error');
                    listStatus.hidden = false;
                } catch (error) {
                    listStatus.textContent = error.message;
                    listStatus.classList.add('is-error');
                    listStatus.hidden = false;
                } finally {
                    toggle.disabled = false;
                }
            });
        });
    }

    // Keep dashboard metrics synchronized with toggles and deletions.
    function vfcff2317RefreshSummary() {
        const rows = document.querySelectorAll('[data-design-row]');
        let liveCount = 0;
        let unpublishedCount = 0;
        rows.forEach((row) => {
            const status = row.querySelector('[data-design-state-label]');
            const state = status && status.className.match(/vfcff2317-status-(original|draft|inactive|active|updates)/);
            if (!state) {
                return;
            }
            if (state[1] === 'active' || state[1] === 'updates') {
                liveCount++;
            }
            if (state[1] === 'draft' || state[1] === 'updates') {
                unpublishedCount++;
            }
        });
        const counts = {saved: rows.length, live: liveCount, unpublished: unpublishedCount};
        Object.keys(counts).forEach((key) => {
            const el = document.querySelector('[data-summary-count="' + key + '"]');
            if (el) {
                el.textContent = String(counts[key]);
            }
        });
    }

    if (listData) {
        const dialog = document.getElementById('vfcff2317-delete-dialog');
        const confirmDelete = document.getElementById('vfcff2317-delete-confirm');
        const cancelDelete = document.getElementById('vfcff2317-delete-cancel');
        const nameLabel = document.getElementById('vfcff2317-delete-name');
        const listStatus = document.getElementById('vfcff2317-designs-feedback');
        let toDelete = null;
        let deleting = false;
        document.querySelectorAll('[data-delete-form]').forEach((button) => {
            button.addEventListener('click', () => {
                if (deleting) {
                    return;
                }
                toDelete = button.dataset.deleteForm;
                nameLabel.textContent = button.dataset.formName;
                if (dialog && typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else if (window.confirm('Delete the saved and published design for ' + button.dataset.formName + '? The form and submissions will remain unchanged.')) {
                    confirmDelete.click();
                }
            });
        });
        if (cancelDelete) {
            cancelDelete.addEventListener('click', () => { dialog.close(); toDelete = null; });
        }
        if (dialog) {
            dialog.addEventListener('close', () => { if (!deleting) { toDelete = null; } });
        }
        if (confirmDelete) {
            confirmDelete.addEventListener('click', async () => {
                if (!toDelete || deleting) {
                    return;
                }
                const formId = toDelete;
                deleting = true;
                confirmDelete.disabled = true;
                cancelDelete.disabled = true;
                try {
                    const response = await fetch(listData.dataset.ajaxUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                        body: new URLSearchParams({action: 'vfcff2317_delete_design', nonce: listData.dataset.nonce, form_id: formId}).toString()
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.success) {
                        throw new Error(payload.data && payload.data.message ? payload.data.message : 'Unable to delete the design.');
                    }
                    const row = document.querySelector('[data-design-row="' + formId + '"]');
                    if (row) {
                        row.remove();
                    }
                    vfcff2317RefreshSummary();
                    if (!document.querySelector('[data-design-row]')) {
                        const table = document.querySelector('.vfcff2317-designs-table');
                        const scroll = table && table.closest('.vfcff2317-table-scroll');
                        if (scroll) {
                            const empty = document.createElement('div');
                            empty.className = 'vfcff2317-list-empty';
                            empty.textContent = 'No custom designs yet. Choose Customize a Form to create your first design.';
                            scroll.replaceWith(empty);
                        }
                    }
                    listStatus.textContent = payload.data.message;
                    listStatus.classList.remove('is-error');
                    listStatus.hidden = false;
                    dialog.close();
                    toDelete = null;
                } catch (error) {
                    listStatus.textContent = error.message;
                    listStatus.classList.add('is-error');
                    listStatus.hidden = false;
                    // The dialog stays open so the user can try again or cancel.
                } finally {
                    deleting = false;
                    confirmDelete.disabled = false;
                    cancelDelete.disabled = false;
                }
            });
        }
    }

    const root = document.getElementById('vfcff2317-workspace');
    if (!root) {
        return;
    }

    const formId = Number(root.dataset.formId);
    const ajaxUrl = root.dataset.ajaxUrl;
    const nonce = root.dataset.nonce;
    const blankCss = root.dataset.blankCss;
    const schema = JSON.parse(root.dataset.schema || '{}');
    const saved = JSON.parse(root.dataset.settings || '{}');
    const initialPublished = JSON.parse(root.dataset.published || '{}');
    let draft = Object.assign({}, saved);
    let stored = Object.assign({}, saved);
    let live = Object.assign({}, initialPublished);
    let active = root.dataset.active === '1';
    let previewMode = 'customized';
    let previewFrame = null;
    let iframeReady = false;
    let pending = false;

    const frame = document.getElementById('vfcff2317-preview-frame');
    const stage = document.querySelector('.vfcff2317-iframe-stage');
    const status = document.getElementById('vfcff2317-feedback');
    const dirty = document.getElementById('vfcff2317-dirty');
    const save = document.getElementById('vfcff2317-save');
    const reset = document.getElementById('vfcff2317-reset');
    const activation = document.querySelector('[data-switch-context="editor"]');
    const publishUpdate = document.getElementById('vfcff2317-publish-update');
    const publicationHeading = document.getElementById('vfcff2317-publish-heading');
    const publicationDescription = document.getElementById('vfcff2317-publish-description');
    const publicationGuide = document.getElementById('vfcff2317-publish-guide');
    const previewGuide = document.getElementById('vfcff2317-preview-guide');
    const livePreviewButton = root.querySelector('[data-preview-mode="published"]');

    const presets = {
        original: {},
        modern: {container_bg:'#ffffff',container_padding:22,container_radius:12,field_bg:'#ffffff',field_border:'#cbd5e1',field_radius:9,field_min_height:44,label_color:'#334155',label_weight:'600',button_bg:'#2563eb',button_text:'#ffffff',button_radius:9,button_hover:'#1d4ed8',focus_color:'#2563eb',field_gap:18},
        minimal: {container_bg:'#ffffff',container_padding:12,container_radius:0,field_bg:'#ffffff',field_border:'#94a3b8',field_radius:2,field_min_height:42,label_color:'#111827',label_weight:'500',button_bg:'#252b35',button_text:'#ffffff',button_radius:2,button_hover:'#111827',focus_color:'#374151',field_gap:16},
        soft: {container_bg:'#faf6ff',container_padding:26,container_radius:20,field_bg:'#ffffff',field_border:'#d9c5ec',field_radius:15,field_min_height:48,label_color:'#6b4a8e',label_weight:'600',button_bg:'#9463ce',button_text:'#ffffff',button_radius:14,button_hover:'#7e49bc',focus_color:'#9463ce',field_gap:20},
        corporate: {container_bg:'#f3f7fb',container_padding:24,container_radius:8,field_bg:'#ffffff',field_border:'#bdcddd',field_radius:5,field_min_height:44,label_color:'#1e3a5f',label_weight:'600',button_bg:'#124e78',button_text:'#ffffff',button_radius:5,button_hover:'#0d3b5c',focus_color:'#124e78',field_gap:18},
        nature: {container_bg:'#f3faf5',container_padding:24,container_radius:14,field_bg:'#ffffff',field_border:'#abd2bc',field_radius:10,field_min_height:45,label_color:'#1f513d',label_weight:'600',button_bg:'#188b64',button_text:'#ffffff',button_radius:10,button_hover:'#116d4e',focus_color:'#188b64',field_gap:19}
    };

    function same(a, b) {
        const keysA = Object.keys(a).sort();
        const keysB = Object.keys(b).sort();
        return keysA.length === keysB.length && keysA.every((key, index) => key === keysB[index] && String(a[key]) === String(b[key]));
    }

    function showStatus(message, isError) {
        status.textContent = message;
        status.hidden = false;
        status.classList.toggle('is-error', Boolean(isError));
    }

    function markDirty() {
        const changed = !same(draft, stored);
        dirty.hidden = !changed;
        save.disabled = pending || !changed;
    }

    function updatePublication() {
        const staged = !same(stored, live);
        const unsaved = !same(draft, stored);
        if (active) {
            publicationHeading.textContent = staged ? 'Saved update is not live yet' : 'Your design is live';
            publicationDescription.textContent = staged
                ? 'Your website is still showing the last published version. The saved draft is not live.'
                : 'Visitors see the published design. Any additional edits stay private until you explicitly publish them.';
            publicationGuide.textContent = unsaved
                ? 'Step 1: Save Draft. Step 2: Publish Update to apply the new design to your website.'
                : staged
                    ? 'Your saved draft is ready. Click Publish Update to apply it to your website.'
                    : 'To publish future edits: Save Draft, then Publish Update. Saving alone never changes your website.';
        } else {
            publicationHeading.textContent = 'Original form is live';
            publicationDescription.textContent = 'Your website shows the original Fluent Forms design. Changes in this editor are private.';
            publicationGuide.textContent = unsaved
                ? 'Step 1: Save Draft. Step 2: switch Activate Design to ON to publish it.'
                : Object.keys(stored).length
                    ? 'Your design is saved but not active. Switch Activate Design to ON when ready.'
                    : 'Choose a style, click Save Draft, then switch Activate Design to ON.';
        }
        publicationGuide.classList.toggle('has-pending-update', active && staged);
        activation.classList.toggle('is-on', active);
        activation.setAttribute('aria-checked', String(active));
        activation.setAttribute('aria-label', active ? 'Deactivate design' : 'Activate saved design');
        activation.querySelector('.vfcff2317-switch-text').textContent = active ? 'ON' : 'OFF';
        // Keep the action visible on active designs, even while disabled, so
        // the two-step save/publish workflow is always easy to understand.
        publishUpdate.hidden = !active;
        publishUpdate.disabled = pending || !staged || unsaved || Object.keys(stored).length === 0;
        publishUpdate.title = unsaved ? 'Save your draft before publishing.' :
            (staged ? 'Publish the saved changes to your website.' : 'No unpublished changes.');
        livePreviewButton.hidden = !active;
        if (!active && previewMode === 'published') {
            activatePreviewMode('customized');
        }
    }

    function syncSavedState(result) {
        if (result.draft) {
            stored = Object.assign({}, result.draft);
        }
        if (result.published) {
            live = Object.assign({}, result.published);
        }
        active = Boolean(result.active);
        updatePublication();
        markDirty();
        if (previewMode === 'published') {
            schedulePreview(true);
        }
    }

    function updatePresetSelection() {
        const buttons = root.querySelectorAll('[data-preset]');
        buttons.forEach((button) => {
            const preset = presets[button.dataset.preset];
            const selected = same(draft, preset);
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
    }

    function refreshControls() {
        root.querySelectorAll('[data-setting]').forEach((element) => {
            const key = element.dataset.setting;
            if (!(key in schema)) {
                return;
            }
            const value = Object.prototype.hasOwnProperty.call(draft, key) ? draft[key] : schema[key].default;
            element.value = value;
            const colorReadout = root.querySelector('[data-color-readout="' + key + '"]');
            if (colorReadout) {
                colorReadout.textContent = String(value).toUpperCase();
            }
            const output = root.querySelector('[data-output="' + key + '"]');
            if (output) {
                output.textContent = String(value) + ' px';
            }
            const clear = root.querySelector('[data-clear="' + key + '"]');
            if (clear) {
                clear.hidden = !Object.prototype.hasOwnProperty.call(draft, key);
            }
        });
        updatePresetSelection();
        markDirty();
        updatePublication();
    }

    function activatePreviewMode(mode) {
        previewMode = mode;
        root.querySelectorAll('[data-preview-mode]').forEach((button) => {
            const selected = button.dataset.previewMode === mode;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        if (previewGuide) {
            const messages = {
                customized: 'You are previewing your design draft. Nothing changes on your website until you publish.',
                original: 'This is the original Fluent Forms appearance without custom styling.',
                published: 'This is the currently published design that visitors see on your website.'
            };
            previewGuide.textContent = messages[mode] || messages.customized;
        }
        schedulePreview(true);
    }

    function cssHref() {
        const stylesForPreview = previewMode === 'published' ? live : draft;
        if (previewMode === 'original' || Object.keys(stylesForPreview).length === 0) {
            return blankCss;
        }
        const query = new URLSearchParams({
            action: 'vfcff2317_preview_css',
            form_id: String(formId),
            nonce: nonce,
            draft: JSON.stringify(stylesForPreview)
        });
        return ajaxUrl + '?' + query.toString();
    }

    function applyPreview() {
        if (!iframeReady) {
            return;
        }
        try {
            frame.contentWindow.postMessage({
                namespace: 'vfcff2317',
                type: 'update-preview-stylesheet',
                stylesheetUrl: cssHref(),
                settings: previewMode === 'original' ? {} : (previewMode === 'published' ? live : draft)
            }, new URL(frame.src).origin);
        } catch (error) {
            showStatus('The preview could not be updated.', true);
        }
    }

    function schedulePreview() {
        // A single update per animation frame follows the slider continuously.
        if (previewFrame !== null) {
            cancelAnimationFrame(previewFrame);
        }
        previewFrame = requestAnimationFrame(() => {
            previewFrame = null;
            applyPreview();
        });
    }

    root.querySelectorAll('[data-section]').forEach((button) => {
        button.addEventListener('click', () => {
            root.querySelectorAll('[data-section]').forEach((other) => {
                const active = other === button;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-pressed', String(active));
            });
            root.querySelectorAll('[data-section-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.sectionPanel !== button.dataset.section;
                panel.classList.toggle('is-active', !panel.hidden);
            });
        });
    });

    root.querySelectorAll('[data-setting]').forEach((input) => {
        const changeHandler = () => {
            const key = input.dataset.setting;
            const definition = schema[key];
            if (!definition) {
                return;
            }
            draft[key] = definition.type === 'number' ? Number(input.value) : input.value;
            const valueLabel = root.querySelector('[data-output="' + key + '"]');
            if (valueLabel) {
                valueLabel.textContent = String(draft[key]) + ' px';
            }
            const colorLabel = root.querySelector('[data-color-readout="' + key + '"]');
            if (colorLabel) {
                colorLabel.textContent = String(draft[key]).toUpperCase();
            }
            const clearButton = root.querySelector('[data-clear="' + key + '"]');
            if (clearButton) {
                clearButton.hidden = false;
            }
            markDirty();
            updatePresetSelection();
            updatePublication();
            if (previewMode !== 'customized') {
                activatePreviewMode('customized');
            } else {
                schedulePreview();
            }
        };
        input.addEventListener('input', changeHandler);
        input.addEventListener('change', changeHandler);
    });

    root.querySelectorAll('[data-clear]').forEach((button) => {
        button.addEventListener('click', () => {
            delete draft[button.dataset.clear];
            refreshControls();
            activatePreviewMode('customized');
        });
    });

    root.querySelectorAll('[data-preset]').forEach((button) => {
        button.addEventListener('click', () => {
            draft = Object.assign({}, presets[button.dataset.preset]);
            refreshControls();
            activatePreviewMode('customized');
        });
    });

    root.querySelectorAll('[data-preview-mode]').forEach((button) => {
        button.addEventListener('click', () => activatePreviewMode(button.dataset.previewMode));
    });

    root.querySelectorAll('[data-device]').forEach((button) => {
        button.addEventListener('click', () => {
            const mobile = button.dataset.device === 'mobile';
            stage.classList.toggle('is-mobile', mobile);
            root.querySelectorAll('[data-device]').forEach((other) => {
                const selected = other === button;
                other.classList.toggle('is-active', selected);
                other.setAttribute('aria-pressed', String(selected));
            });
        });
    });

    async function sendRequest(action, styleObject, extra) {
        const body = new URLSearchParams(Object.assign({
            action: action,
            nonce: nonce,
            form_id: String(formId),
            styles: JSON.stringify(styleObject)
        }, extra || {}));
        const response = await fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
            body: body.toString()
        });
        const payload = await response.json();
        if (!response.ok || !payload.success) {
            throw new Error(payload.data && payload.data.message ? payload.data.message : 'The changes could not be saved.');
        }
        return payload.data;
    }

    save.addEventListener('click', async () => {
        if (pending) {
            return;
        }
        pending = true;
        save.disabled = true;
        activation.disabled = true;
        publishUpdate.disabled = true;
        save.innerHTML = '<span class="dashicons dashicons-update" aria-hidden="true"></span>Saving...';
        const sending = Object.assign({}, draft);
        try {
            const result = await sendRequest('vfcff2317_save', sending);
            syncSavedState(result);
            showStatus(result.message, false);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            pending = false;
            activation.disabled = false;
            save.innerHTML = '<span class="dashicons dashicons-saved" aria-hidden="true"></span>Save Draft';
            refreshControls();
        }
    });

    activation.addEventListener('click', async () => {
        if (pending) {
            return;
        }
        const enabling = !active;
        if (enabling && !same(draft, stored)) {
            showStatus('Save your changes before activating the design. The website is unchanged.', true);
            return;
        }
        if (enabling && Object.keys(stored).length === 0) {
            showStatus('Choose a preset or change a setting, then save the design before activating it.', true);
            return;
        }
        pending = true;
        activation.disabled = true;
        save.disabled = true;
        publishUpdate.disabled = true;
        try {
            const result = await sendRequest('vfcff2317_set_active', {}, {enabled: enabling ? '1' : '0'});
            syncSavedState(result);
            showStatus(result.message, false);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            pending = false;
            activation.disabled = false;
            save.disabled = false;
            refreshControls();
        }
    });

    publishUpdate.addEventListener('click', async () => {
        if (pending) {
            return;
        }
        if (!same(draft, stored)) {
            showStatus('Save your draft before publishing an update.', true);
            return;
        }
        pending = true;
        publishUpdate.disabled = true;
        activation.disabled = true;
        save.disabled = true;
        try {
            const result = await sendRequest('vfcff2317_publish_update', {});
            syncSavedState(result);
            showStatus(result.message, false);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            pending = false;
            activation.disabled = false;
            save.disabled = false;
            refreshControls();
        }
    });

    reset.addEventListener('click', async () => {
        if (pending || !window.confirm('Remove the saved draft AND published design for this form? The original Fluent Forms style will be restored.')) {
            return;
        }
        pending = true;
        reset.disabled = true;
        activation.disabled = true;
        save.disabled = true;
        try {
            const result = await sendRequest('vfcff2317_reset', {});
            draft = {};
            stored = {};
            live = {};
            active = false;
            refreshControls();
            activatePreviewMode('customized');
            showStatus(result.message, false);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            pending = false;
            reset.disabled = false;
            activation.disabled = false;
            save.disabled = false;
            refreshControls();
        }
    });

    frame.addEventListener('load', () => {
        iframeReady = true;
        applyPreview();
    });

    window.addEventListener('beforeunload', (event) => {
        if (!same(draft, stored)) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    refreshControls();
})();
