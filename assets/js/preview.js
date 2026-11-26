/* Scoped, instantaneous CSSOM preview. No inline <style> elements or style attributes. */
(function () {
    'use strict';

    const body = document.body;
    const editorOrigin = new URL(body.dataset.editorOrigin).origin;
    const formId = Number(body.dataset.formId);
    const stylesheet = document.getElementById('vfcff2317-preview-dynamic-css');
    const schema = JSON.parse(body.dataset.styleSchema || '{}');
    const declarations = JSON.parse(body.dataset.declarationMap || '{}');
    const buttonFit = JSON.parse(body.dataset.buttonFit || '{}');
    const base = '.fluentform.fluentform_wrapper_' + formId;

    function sanitize(settings) {
        const result = {};
        if (!settings || typeof settings !== 'object' || Array.isArray(settings)) {
            return result;
        }
        Object.keys(schema).forEach(function (key) {
            const definition = schema[key];
            const value = settings[key];
            if (value === undefined || value === null) {
                return;
            }
            if (definition.type === 'color' && typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test(value)) {
                result[key] = value.toLowerCase();
            } else if (definition.type === 'number' && typeof value !== 'boolean' && value !== '' && Number.isFinite(Number(value))) {
                result[key] = Math.max(definition.min, Math.min(definition.max, Math.trunc(Number(value))));
            } else if (definition.type === 'choice' && definition.values.includes(String(value))) {
                result[key] = String(value);
            }
        });
        return result;
    }

    function cssValue(value, conversion) {
        if (conversion === 'solid') {
            return 'solid';
        }
        if (conversion === 'px') {
            return value + 'px';
        }
        if (conversion === 'flex-align') {
            return value === 'left' ? 'flex-start' : (value === 'right' ? 'flex-end' : 'center');
        }
        if (conversion === 'focus-ring') {
            return '0 0 0 2px ' + value + '33';
        }
        return String(value);
    }

    // Mutates the preloaded external blank.css stylesheet via CSSOM. This
    // provides in-frame updates during pointer movement with no HTTP delay.
    function replaceRules(settings) {
        const sheet = stylesheet && stylesheet.sheet;
        if (!sheet) {
            return false;
        }
        try {
            const clean = sanitize(settings);
            const rules = new Map();
            Object.keys(declarations).forEach(function (key) {
                if (!Object.prototype.hasOwnProperty.call(clean, key)) {
                    return;
                }
                declarations[key].forEach(function (entry) {
                    const selector = base + entry[0].replace(' form ', ' form.fluent_form_' + formId + ' ');
                    if (!rules.has(selector)) {
                        rules.set(selector, []);
                    }
                    rules.get(selector).push(entry[1] + ':' + cssValue(clean[key], entry[2]) + '!important');
                });
            });
            // Keep long submit labels readable in narrow previews. The
            // properties are supplied by the PHP generator, so the preview
            // uses precisely the same rules as the published stylesheet.
            // An original form remains untouched when no design is selected.
            if (Object.keys(clean).length > 0) {
                const submitSelector = base + ' form.fluent_form_' + formId + ' .ff_submit_btn_wrapper .ff-btn-submit';
                const selectors = [submitSelector, '.elementor-widget-fluent-form-widget .fluentform-widget-wrapper ' + submitSelector];
                selectors.forEach(function (selector) {
                    if (!rules.has(selector)) {
                        rules.set(selector, []);
                    }
                    Object.keys(buttonFit).forEach(function (property) {
                        rules.get(selector).push(property + ':' + buttonFit[property] + '!important');
                    });
                });
            }
            // Apply exactly one frame's complete settings. No untrusted CSS
            // selectors or properties can enter the stylesheet.
            while (sheet.cssRules.length) {
                sheet.deleteRule(0);
            }
            rules.forEach(function (properties, selector) {
                sheet.insertRule(selector + '{' + properties.join(';') + '}', sheet.cssRules.length);
            });
            return true;
        } catch (error) {
            return false;
        }
    }

    window.addEventListener('message', function (event) {
        if (event.source !== window.parent || event.origin !== editorOrigin || !event.data || event.data.namespace !== 'vfcff2317' || event.data.type !== 'update-preview-stylesheet') {
            return;
        }
        if (replaceRules(event.data.settings)) {
            return;
        }
        // Fallback for browsers that disallow editing an external stylesheet.
        try {
            const url = new URL(event.data.stylesheetUrl, editorOrigin);
            if (url.origin === editorOrigin && (url.searchParams.get('action') === 'vfcff2317_preview_css' || url.pathname.endsWith('/assets/css/blank.css'))) {
                stylesheet.href = url.href;
            }
        } catch (error) {
            // An invalid fallback URL never changes the preview.
        }
    });

    document.addEventListener('submit', function (event) {
        if (event.target && event.target.closest('.vfcff2317-preview-content')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
    document.addEventListener('click', function (event) {
        if (event.target && event.target.closest('.vfcff2317-preview-content button[type="submit"], .vfcff2317-preview-content input[type="submit"], .vfcff2317-preview-content a[href]')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
})();
