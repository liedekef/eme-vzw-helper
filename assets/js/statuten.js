/* eme-vzw-helper/assets/js/statuten.js */
/* global emeVzwStatuten */
(function() {
    'use strict';

    const { nonce, ajaxUrl, i18n } = emeVzwStatuten;

    function vzwConfirm(message, { title = '', confirmLabel = 'OK', discardLabel = '', danger = false } = {}) {
        return new Promise(function(resolve) {
            const dlg = document.createElement('dialog');
            dlg.classList.add('vzw-help-dialog', 'vzw-confirm-dialog');
            if (title) {
                const h = document.createElement('h4');
                h.textContent = title;
                dlg.appendChild(h);
            }
            const p = document.createElement('p');
            p.textContent = message;
            dlg.appendChild(p);

            const footer = document.createElement('div');
            footer.className = 'dialog-footer';
            const cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'vzw-btn-cancel';
            cancel.textContent = i18n.cancel;
            const ok = document.createElement('button');
            ok.type = 'button';
            ok.textContent = confirmLabel;
            if (danger) ok.classList.add('vzw-btn-danger');
            let discard = null;
            if (discardLabel) {
                discard = document.createElement('button');
                discard.type = 'button';
                discard.className = 'vzw-btn-discard';
                discard.textContent = discardLabel;
            }
            footer.append(cancel, ...(discard ? [discard] : []), ok);
            dlg.appendChild(footer);

            let result = 'cancel';
            ok.addEventListener('click', () => { result = 'confirm'; dlg.close(); });
            if (discard) discard.addEventListener('click', () => { result = 'discard'; dlg.close(); });
            cancel.addEventListener('click', () => dlg.close());
            dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
            dlg.addEventListener('close', () => { dlg.remove(); resolve(result); });

            document.body.appendChild(dlg);
            dlg.showModal();
            cancel.focus();
        });
    }

    function handleStatutenPdf(btn) {
        const id = btn.dataset.id;
        if (!id) return;
        const originalText = btn.textContent;
        btn.textContent = i18n.pleasewait;
        btn.disabled = true;

        const url = `${ajaxUrl}?action=eme_vzw_download_statuten_pdf&nonce=${nonce}&id=${id}`;
        fetch(url)
        .then(response => {
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            return response.blob();
        })
        .then(blob => {
            const blobUrl = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = blobUrl;
            const filename = btn.dataset.filename || 'document';
            link.download = `Statuten - ${filename}.pdf`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(blobUrl);
            btn.disabled = false;
            btn.textContent = originalText;
        })
        .catch(error => {
            console.error('Download failed:', error);
            alert(i18n.download_failed);
            btn.disabled = false;
            btn.textContent = originalText;
        });
    }

    async function handleDeleteStatuten(btn) {
        const form = btn.closest('form');
        if (!form) return;
        const title = btn.closest('tr')?.querySelector('td a')?.textContent || '';
        if (await vzwConfirm(i18n.confirm_delete_statuten, {
            title,
            confirmLabel: i18n.delete,
            danger: true,
        }) !== 'confirm') return;
        form.submit();
    }

    // removed from the form = removed on save
    async function handleRemoveArticle(btn) {
        const box = btn.closest('.vzw-custom-article');
        if (await vzwConfirm(i18n.confirm_remove_article, {
            title: box.querySelector('legend').textContent,
            confirmLabel: i18n.delete,
            danger: true,
        }) === 'confirm') box.remove();
    }

    document.addEventListener('click', function(e) {
        const removeBtn = e.target.closest('.vzw-remove-article');
        if (removeBtn) { handleRemoveArticle(removeBtn); return; }
        const pdfBtn = e.target.closest('.vzw-statuten-pdf');
        if (pdfBtn) { handleStatutenPdf(pdfBtn); return; }
        const deleteBtn = e.target.closest('.vzw-delete-statuten');
        if (deleteBtn) { handleDeleteStatuten(deleteBtn); }
    });

    const statutenForm = document.getElementById('vzw-statuten-form');
    if (statutenForm) {
        const snapshot = function() {
            return JSON.stringify(Array.from(new FormData(statutenForm).entries()));
        };
        const initial = snapshot();
        let submitting = false;

        const associates = statutenForm.querySelector('select[name="a[associates]"]');
        const toegetredenTab = document.querySelector('a.nav-tab[data-chapter="toegetreden"]');
        if (associates && toegetredenTab) {
            const toggleToegetredenTab = function() {
                toegetredenTab.hidden = associates.value !== 'yes';
            };
            associates.addEventListener('change', toggleToegetredenTab);
            toggleToegetredenTab();
        }

        const applyConditions = function() {
            statutenForm.querySelectorAll('[data-show-if]').forEach(function(el) {
                let show = true;
                let rules;
                try {
                    rules = JSON.parse(el.dataset.showIf);
                } catch {
                    return;
                }
                Object.keys(rules).forEach(function(name) {
                    if (!show) return;
                    const field = statutenForm.querySelector('select[name="a[' + name + ']"], input[name="a[' + name + ']"], textarea[name="a[' + name + ']"]');
                    const value = field ? field.value : '';
                    const rule = rules[name];
                    if (Array.isArray(rule)) {
                        const op = rule[0];
                        const rhs = rule[1];
                        if (op === 'gt') show = parseFloat(value) > parseFloat(rhs);
                        else if (op === 'gte') show = parseFloat(value) >= parseFloat(rhs);
                        else if (op === 'ne') show = value !== String(rhs);
                        else if (op === 'notempty') show = value.trim() !== '';
                        else if (op === 'in') show = (Array.isArray(rhs) ? rhs : [rhs]).map(String).includes(value);
                        else show = value === String(rhs);
                    } else {
                        show = value === String(rule);
                    }
                });
                el.hidden = !show;
                el.style.display = show ? '' : 'none';
            });
        };
        statutenForm.addEventListener('change', applyConditions);
        statutenForm.addEventListener('input', applyConditions);
        applyConditions();

        statutenForm.querySelectorAll('.vzw-use-example').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const target = statutenForm.querySelector('select[name="' + btn.dataset.target + '"], input[name="' + btn.dataset.target + '"], textarea[name="' + btn.dataset.target + '"]');
                if (!target) return;
                let example;
                try {
                    example = JSON.parse(btn.dataset.example);
                } catch {
                    example = btn.dataset.example;
                }
                target.value = example;
                target.dispatchEvent(new Event('input', { bubbles: true }));
                target.focus();
            });
        });

        document.querySelectorAll('a.nav-tab').forEach(function(link) {
            link.addEventListener('click', async function(e) {
                if (submitting || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                if (snapshot() === initial) return;
                e.preventDefault();
                const action = await vzwConfirm(i18n.statuten_unsaved, {
                    title: i18n.statuten_unsaved_title,
                    confirmLabel: i18n.save,
                    discardLabel: i18n.statuten_unsaved_discard,
                });
                if (action === 'cancel') return;
                if (action === 'discard') {
                    window.location.href = link.href;
                    return;
                }
                const redirect = statutenForm.querySelector('input[name="redirect_chapter"]');
                if (redirect) {
                    redirect.value = new URL(link.href, window.location.href).searchParams.get('chapter') || '';
                }
                submitting = true;
                if (statutenForm.requestSubmit) {
                    statutenForm.requestSubmit();
                } else {
                    statutenForm.submit();
                }
            });
        });
    }

    // show the standard text as soon as an article is being changed
    document.addEventListener('input', (e) => {
        if (!e.target.matches?.('textarea.vzw-text')) return;
        const standard = e.target.closest('details').querySelector('.vzw-standard');
        if (e.target.value !== e.target.defaultValue) standard.hidden = false;
    });

    document.addEventListener('toggle', async (e) => {
        const box = e.target;
        if (!box.matches?.('details.vzw-article') || !box.open) return;
        const form = box.closest('form');
        if (!form) return;
        const text = box.querySelector('.vzw-text');
        const base = box.querySelector('.vzw-base');
        const shownBase = box.querySelector('.vzw-shown-base');
        if (!text || !base || !shownBase) return;
        const clean = text.value === text.defaultValue;

        const data = new FormData(form);
        data.set('action', 'emevzw_statuten_article');
        data.set('key', box.dataset.key);
        let res;
        try {
            res = await (await fetch(ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })).json();
        } catch {
            return;
        }
        if (!res?.success) return;
        const d = res.data;

        box.querySelector('.vzw-inactive').hidden = d.active;
        text.disabled = base.disabled = shownBase.disabled = !d.active;
        const summary = box.querySelector('summary');
        const own = summary.querySelector('em');
        summary.textContent = d.active ? `Artikel ${d.nr}. ${box.dataset.title}` : `${box.dataset.title} (niet opgenomen)`;
        if (own) summary.append(' ', own);
        box.querySelector('.vzw-stale').hidden = !(d.active && d.stale);
        const standard = box.querySelector('.vzw-standard');
        standard.hidden = !d.active;
        if (!d.active) return;

        box.querySelector('.vzw-generated').textContent = d.generated;
        if (!d.own && clean && text.value === text.defaultValue) {
            text.value = text.defaultValue = d.generated;
            base.value = d.base;
            shownBase.value = d.shown_base;
        }
        // only worth showing next to a text that differs from it
        standard.hidden = !d.own && text.value === d.generated;
    }, true);
})();
