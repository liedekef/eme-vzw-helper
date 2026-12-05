/* eme-vzw-helper/assets/js/admin.js */
/* global emeVzw */
(function() {
    'use strict';

    const { nonce, ajaxUrl, i18n } = emeVzw;

    /**
     * Bevestigingsdialog (vervangt window.confirm). Geeft een Promise<boolean>.
     * Esc, klik naast de dialog of "Annuleren" => false.
     */
    function vzwConfirm(message, { title = '', confirmLabel = 'OK', danger = false } = {}) {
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
            footer.append(cancel, ok);
            dlg.appendChild(footer);

            let result = false;
            ok.addEventListener('click', () => { result = true; dlg.close(); });
            cancel.addEventListener('click', () => dlg.close());
            dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
            dlg.addEventListener('close', () => { dlg.remove(); resolve(result); });

            document.body.appendChild(dlg);
            dlg.showModal();
            cancel.focus(); // veilige default bij destructieve acties
        });
    }

    /**
     * Recursieve helper: zet complexe JS-objecten om naar FormData met bracket-keys.
     * Bijv: { board_changes: [{ id: 1 }] } wordt board_changes[0][id]=1
     */
    function buildFormData(data, formData = new FormData(), parentKey = '') {
        for (const key in data) {
            if (!data.hasOwnProperty(key)) continue;
            const value = data[key];
            const formKey = parentKey ? `${parentKey}[${key}]` : key;

            // Recursief voor objecten/arrays (behalve File instances)
            if (typeof value === 'object' && value !== null && !(value instanceof File)) {
                buildFormData(value, formData, formKey);
            } else {
                formData.append(formKey, value);
            }
        }
        return formData;
    }

    function formatCurrency(amount) {
        return new Intl.NumberFormat('nl-BE', {
            style: 'currency', currency: i18n.currency, minimumFractionDigits: 2,
        }).format(amount);
    }
    function parseBE(val) {
        return parseFloat(val.replace(/\./g, '').replace(',', '.')) || 0;
    }
    function esc(s) {
        if (s == null) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    /**
     * Generieke AJAX functie
     * Gebruikt automatisch FormData met recursieve keys voor nested data.
     */
    function ajax(action, data, onSuccess, onError) {
        // Voeg action en nonce toe aan de data
        const payload = { action, nonce, ...data };
        
        // Bouw de FormData met geneste keys
        const formData = buildFormData(payload);

        // Fetch verstuurt FormData als 'multipart/form-data' automatisch
        fetch(ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(r => {
            if (r.success) {
                onSuccess && onSuccess(r.data);
            } else {
                (onError || alert)(r.data || 'Er is een fout opgetreden.');
            }
        })
        .catch(() => (onError || alert)('Verbindingsfout met server.'));
    }

    // Like ajax(), but accepts a ready FormData (used for file uploads).
    function ajaxForm(formData, onSuccess, onError) {
        fetch(ajaxUrl, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(r => {
            if (r.success) { onSuccess && onSuccess(r.data); }
            else { (onError || alert)(r.data || 'Er is een fout opgetreden.'); }
        })
        .catch(() => (onError || alert)('Verbindingsfout met server.'));
    }

    // Helper: find all matching elements inside container
    function findAll(container, selector) {
        return Array.from(container.querySelectorAll(selector));
    }

    /* ════════════════════════════════════════════════════════════════
     * CHECKLIST
     * ════════════════════════════════════════════════════════════════ */

    /* ════════════════════════════════════════════════════════════════
     * CHECKLIST — hover opens details, required on status-yes
     * ════════════════════════════════════════════════════════════════ */

    /**
     * Open/close the <details> element inside a check-item on mouseenter,
     * but only if the item has sub-questions (data-has-subs="1").
     */
    /*
    document.addEventListener('mouseover', function(e) {
        if (!e.target || typeof e.target.closest !== 'function') return;
        const $item = e.target.closest('.vzw-check-item[data-has-subs="1"]');
        if (!$item) return;

        // Only trigger when entering the main vzw-check-item from outside
        const $currentTarget = e.currentTarget;
        const $relatedTarget = e.relatedTarget;
        if ($relatedTarget && $item.contains($relatedTarget)) return;

        const $details = $item.querySelector('details');
        if ($details) $details.open = true;
    }, true);

    document.addEventListener('mouseout', function(e) {
        if (!e.target || typeof e.target.closest !== 'function') return;
        const $item = e.target.closest('.vzw-check-item[data-has-subs="1"]');
        if (!$item) return;

        // Only close when leaving the main vzw-check-item to outside
        const $relatedTarget = e.relatedTarget;
        if ($relatedTarget && $item.contains($relatedTarget)) return;

        const $details = $item.querySelector('details');
        if ($details) $details.open = false;
    }, true);
    */

    // Status button click → save via AJAX, update UI score
    function handleStatusBtn(btn) {
        const $item = btn.closest('.vzw-check-item');
        const checkKey = $item.dataset.key;
        const status = btn.dataset.status;
        const year = document.getElementById('vzw-fiscal-year')?.value || new Date().getFullYear();
        const note = $item.querySelector('.vzw-check-note-input')?.value || '';
        const subs = collectSubAnswers($item);

        // Optimistic UI update
        $item.classList.remove('status-yes', 'status-no', 'status-na', 'status-pending');
        $item.classList.add(`status-${status}`);
        findAll($item, '.vzw-status-btn').forEach(b => {
            b.classList.remove('active-yes', 'active-no', 'active-na', 'active-pending');
        });
        btn.classList.add(`active-${status}`);
        syncSubRequired($item);

        ajax('eme_vzw_save_check', {
            fiscal_year: year,
            check_key: checkKey,
            status: status,
            sub_answers: JSON.stringify(subs),
            notes: note,
        }, function(data) {
            if (data && data.score) updateScoreUI(data.score);
        });
    }

    // Collect sub-question answers from a check-item
    function collectSubAnswers($item) {
        const subs = {};
        findAll($item, '.vzw-sub-input').forEach(function(el) {
            const idx = el.dataset.subidx;
            if (el.type === 'radio') {
                if (el.checked) subs[idx] = el.value;
            } else {
                subs[idx] = el.value;
            }
        });
        return subs;
    }

    // Note input change → auto-save after 800ms debounce
    let noteTimer;
    document.addEventListener('input', function(e) {
        if (!e.target.matches('.vzw-check-note-input, .vzw-sub-input')) return;

        clearTimeout(noteTimer);
        const $item = e.target.closest('.vzw-check-item');
        const checkKey = $item.dataset.key;
        const activeBtn = $item.querySelector('.vzw-status-btn.active-yes, .vzw-status-btn.active-no, .vzw-status-btn.active-na, .vzw-status-btn.active-pending');
        const status = activeBtn?.dataset?.status || 'pending';
        const year = document.getElementById('vzw-fiscal-year')?.value || new Date().getFullYear();

        noteTimer = setTimeout(() => {
            const note = $item.querySelector('.vzw-check-note-input')?.value;
            const subs = collectSubAnswers($item);
            ajax('eme_vzw_save_check', {
                fiscal_year: year,
                check_key: checkKey,
                status: status,
                sub_answers: JSON.stringify(subs),
                notes: note,
            });
        }, 800);
    });

    // Also listen to change event for radio buttons
    document.addEventListener('change', function(e) {
        if (!e.target.matches('.vzw-check-note-input, .vzw-sub-input')) return;
        // Trigger same handler as input
        const event = new Event('input', { bubbles: true });
        e.target.dispatchEvent(event);
    });

    function updateScoreUI(score) {
        // Ring
        const pct = score.score_pct;
        const radius = 32;
        const circ = 2 * Math.PI * radius;
        const offset = circ * (1 - pct / 100);
        const $circle = document.getElementById('score-ring-progress');
        if ($circle) {
            $circle.setAttribute('stroke-dashoffset', offset.toFixed(1));
            $circle.setAttribute('stroke', pct >= 80 ? '#00a32a' : pct >= 50 ? '#dba617' : '#d63638');
        }
        const earnedPointsText = document.getElementById('earned-points-text');
        if (earnedPointsText) earnedPointsText.textContent = score.earned_points;
        const pctText = document.getElementById('score-pct-text');
        if (pctText) pctText.textContent = pct.toFixed(1) + '%';
        const no_answer = document.getElementById('no_answer');
        if (no_answer) no_answer.textContent = score.no_answer;

        // Group scores
        const g = score.by_group;
        if (g.general) {
            const gPct = g.general.max > 0 ? (g.general.earned / g.general.max * 100).toFixed(1) : 0;
            const generalScore = document.getElementById('group-general-score');
            if (generalScore) generalScore.textContent = gPct + '% (' + g.general.earned + '/' + g.general.max + ' pt)';
        }
        if (g.current_year) {
            const yPct = g.current_year.max > 0 ? (g.current_year.earned / g.current_year.max * 100).toFixed(1) : 0;
            const yearScore = document.getElementById('group-current_year-score');
            if (yearScore) yearScore.textContent = yPct + '% (' + g.current_year.earned + '/' + g.current_year.max + ' pt)';
        }
    }

    // Year selector
    document.getElementById('vzw-fiscal-year')?.addEventListener('change', function() {
        window.location = `${window.location.pathname}?page=emevzwhelper-checklist&year=${this.value}`;
    });

    /* ════════════════════════════════════════════════════════════════
     * PUBLICATIONS
     * ════════════════════════════════════════════════════════════════ */

    // Save publication form
    const pubForm = document.getElementById('vzw-pub-form');
    if (pubForm) {
        pubForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const $form = this;
            const $btn = $form.querySelector('.submit-btn');
            const originalText = $btn.textContent;
            $btn.textContent = i18n.saving;
            $btn.disabled = true;

            const data = buildPublicationData($form);
            ajax('eme_vzw_save_publication', data, function(r) {
                $btn.textContent = i18n.saved;
                $btn.disabled = false;
                const pubIdField = $form.querySelector('[name="pub_id"]');
                if (!pubIdField.value) {
                    // New publication — update hidden field and show document buttons
                    pubIdField.value = r.id;
                    const docButtons = document.getElementById('vzw-doc-buttons');
                    if (docButtons) {
                        docButtons.dataset.pubId = r.id;
                        docButtons.style.display = 'block';
                    }
                }
                setTimeout(() => {
                    $btn.textContent = i18n.save;
                    $btn.disabled = false;
                }, 1800);
            }, function(msg) {
                $btn.textContent = i18n.save;
                $btn.disabled = false;
                alert(msg);
            });
        });
    }

    function buildPublicationData($form) {
        return {
            id: $form.querySelector('[name="pub_id"]')?.value || 0,
            av_date: $form.querySelector('[name="av_date"]')?.value,
            av_location: $form.querySelector('[name="av_location"]')?.value || '',
            submitted_date: $form.querySelector('[name="submitted_date"]')?.value,
            published_date: $form.querySelector('[name="published_date"]')?.value,
            bs_payment_ref: $form.querySelector('[name="bs_payment_ref"]')?.value,
            bs_payment_date: $form.querySelector('[name="bs_payment_date"]')?.value,
            bs_payment_amount: $form.querySelector('[name="bs_payment_amount"]')?.value,
            status: $form.querySelector('[name="pub_status"]')?.value,
            notes: $form.querySelector('[name="notes"]')?.value,
            statute_text: $form.querySelector('[name="statute_text"]')?.value || '',
            board_changes: collectBoardChanges(),
        };
    }

    function collectBoardChanges() {
        const changes = [];
        document.querySelectorAll('.vzw-board-change-row').forEach(function(row) {
            const bid = row.querySelector('.bc-board-id')?.value;
            const type = row.querySelector('.bc-change-type')?.value;
            const date = row.querySelector('.bc-effective-date')?.value;
            if (bid) changes.push({ board_id: bid, change_type: type, effective_date: date });
        });
        return changes;
    }

    // Add board change row
    function handleAddBoardChange() {
        const $tmpl = document.getElementById('vzw-board-change-template');
        if (!$tmpl) return;
        const clone = $tmpl.cloneNode(true);
        clone.removeAttribute('id');
        clone.style.display = 'flex';
        document.getElementById('vzw-board-changes-list')?.appendChild(clone);
    }

    // Type volgt de status van de gekozen bestuurder: inactief => ontslag, actief => benoeming.
    // Enkel bij een wijziging door de gebruiker (niet bij het laden), zodat bestaande publicaties intact blijven.
    document.addEventListener('change', function(e) {
        if (!e.target.matches('.bc-board-id')) return;
        const type = e.target.closest('.vzw-board-change-row')?.querySelector('.bc-change-type');
        if (!type) return;
        type.value = e.target.selectedOptions[0]?.parentElement.dataset.inactive === '1' ? 'E' : 'B';
    });

    // Remove row
    function handleRemoveRow(btn) {
        const row = btn.closest('.vzw-board-change-row, .vzw-statute-change-row');
        if (row) row.remove();
    }

    // Generate & open document in new window (print to PDF)
    function handleGenDoc(btn) {
        const pubId = btn.dataset.pubId;
        if (!pubId) return;
        const originalText = btn.textContent;
        btn.textContent = i18n.pleasewait;
        btn.disabled = true;

        const url = `${ajaxUrl}?action=eme_vzw_download_pdf&nonce=${nonce}&pub_id=${pubId}`;
        fetch(url)
        .then(response => response.blob())
        .then(blob => {
            const blobUrl = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = blobUrl;
            const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
            link.download = `Formulieren-${date}.pdf`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(blobUrl);
            btn.disabled = false;
            btn.textContent = originalText;
        })
        .catch(error => {
            console.error('Download failed:', error);
            btn.disabled = false;
            btn.textContent = originalText;
        });
    }

    // Generate Verklaring Bestuursverbod PDF
    function handleGenBestuursverbod(btn) {
        const pubId = btn.dataset.pubId;
        if (!pubId) return;
        const originalText = btn.textContent;
        btn.textContent = i18n.pleasewait;
        btn.disabled = true;

        const url = `${ajaxUrl}?action=eme_vzw_download_bestuursverbod&nonce=${nonce}&pub_id=${pubId}`;
        fetch(url)
        .then(response => response.blob())
        .then(blob => {
            const blobUrl = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = blobUrl;
            const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
            link.download = `Bestuursverbod-${date}.pdf`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(blobUrl);
            btn.disabled = false;
            btn.textContent = originalText;
        })
        .catch(error => {
            console.error('Download failed:', error);
            btn.disabled = false;
            btn.textContent = originalText;
        });
    }

    // Howto dialog
    function handleVzwHowtoSend(btn) {
        const pubId = btn.dataset.pubId || 0;
        const url = `${ajaxUrl}?action=eme_vzw_howto_send&nonce=${nonce}&pub_id=${pubId}`;
        ajax('eme_vzw_howto_send', { pub_id: pubId, nonce: nonce }, function(data) {
            // Create dialog element
            const dialog = document.createElement('dialog');
            dialog.id = "dialog-vzw-howto-send";
            dialog.classList.add("vzw-help-dialog", "vzw-howto-dialog");
            dialog.autofocus = true;

            // Add content from response
            dialog.innerHTML = `
            <div>
                ${data}
                <div class="dialog-footer"><button type="button" commandfor="dialog-vzw-howto-send" command="close">Sluiten</button></div>
            </div>
            `;

            // Add to body and show
            document.body.appendChild(dialog);
            dialog.showModal(); // Opens as modal dialog
            dialog.focus();
            dialog.scrollTop = 0;

            // Optional: Close dialog when clicking backdrop (for modal)
            dialog.addEventListener('click', (e) => {
                if (e.target === dialog) {
                    dialog.close();
                }
            });

            // Optional: Remove from DOM when closed
            dialog.addEventListener('close', () => {
                dialog.remove();
            });
        });
    }

    // Delete publication
    function handleDeletePub(btn) {
        if (!confirm(i18n.confirm_delete_pub)) return;
        const $row = btn.closest('tr');
        ajax('eme_vzw_delete_publication', { id: btn.dataset.id }, function() {
            if ($row) {
                $row.style.transition = 'opacity 0.3s';
                $row.style.opacity = '0';
                setTimeout(() => $row.remove(), 300);
            }
        });
    }

    // Delete board member
    function handleDeleteBoard(btn) {
        if (!confirm(i18n.confirm_delete)) return;
        const $card = btn.closest('.vzw-board-card');
        ajax('eme_vzw_delete_board_member', { id: btn.dataset.id }, function() {
            if ($card) {
                $card.style.transition = 'opacity 0.3s';
                $card.style.opacity = '0';
                setTimeout(() => location.reload(), 350);
            }
        });
    }

    // Reactivate board member
    function handleReactivateBoard(btn) {
        if (!confirm(i18n.confirm_reactivate)) return;
        ajax('eme_vzw_save_board_member', { id: btn.dataset.id, is_active: 1 }, function() {
            location.reload();
        });
    }

    // Purge board member
    async function handlePurgeBoard(btn) {
        const $card = btn.closest('.vzw-board-card');
        const name = $card?.querySelector('h4')?.textContent || '';
        if (!await vzwConfirm(i18n.confirm_purge, { title: name, confirmLabel: i18n.purge, danger: true })) return;
        ajax('eme_vzw_purge_board_member', { id: btn.dataset.id }, function() {
            if ($card) {
                $card.style.transition = 'opacity 0.3s';
                $card.style.opacity = '0';
                setTimeout(() => $card.remove(), 300);
            }
        });
    }

    function handleFindLinks(btn) {
        const container = document.getElementById('vzw-link-suggestions');
        if (!container) return;
        btn.disabled = true;
        container.textContent = i18n.link_search;
        ajax('eme_vzw_suggest_board_links', {}, function(data) {
            btn.disabled = false;
            container.textContent = '';
            const items = data?.items || [];
            if (!items.length) {
                container.textContent = i18n.link_none;
                return;
            }
            const table = document.createElement('table');
            const headRow = document.createElement('tr');
            [i18n.link_board, i18n.link_candidate].forEach(function(label) {
                const th = document.createElement('th');
                th.textContent = label;
                headRow.appendChild(th);
            });
            const thead = document.createElement('thead');
            thead.appendChild(headRow);
            table.appendChild(thead);

            const tbody = document.createElement('tbody');
            items.forEach(function(item) {
                const row = document.createElement('tr');
                const nameCell = document.createElement('td');
                nameCell.textContent = item.board_name;
                row.appendChild(nameCell);
                const choiceCell = document.createElement('td');
                item.choices.forEach(function(choice) {
                    const label = document.createElement('label');
                    label.style.display = 'block';
                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'vzw_link_' + item.board_id;
                    radio.value = choice.person_id;
                    radio.dataset.boardId = item.board_id;
                    radio.className = 'vzw-link-choice';
                    label.appendChild(radio);
                    label.appendChild(document.createTextNode(' ' + choice.label));
                    choiceCell.appendChild(label);
                });
                row.appendChild(choiceCell);
                tbody.appendChild(row);
            });
            table.appendChild(tbody);
            container.appendChild(table);

            const confirm = document.createElement('button');
            confirm.type = 'button';
            confirm.className = 'button button-primary vzw-confirm-links';
            confirm.textContent = i18n.link_confirm;
            container.appendChild(confirm);
        }, function(msg) {
            btn.disabled = false;
            container.textContent = msg;
        });
    }

    function handleConfirmLinks(btn) {
        const selected = Array.from(document.querySelectorAll('.vzw-link-choice:checked'));
        if (!selected.length) {
            alert(i18n.link_select);
            return;
        }
        const links = selected.map(function(radio) {
            return { board_id: radio.dataset.boardId, person_id: radio.value };
        });
        btn.disabled = true;
        ajax('eme_vzw_confirm_board_links', { links: links }, function(data) {
            btn.disabled = false;
            const result = document.getElementById('vzw-sync-result');
            if (result) result.textContent = i18n.link_saved.replace('%d', data?.linked ?? 0);
            const box = document.getElementById('vzw-link-suggestions');
            if (box) box.textContent = '';
            setTimeout(function() { location.reload(); }, 600);
        }, function(msg) {
            btn.disabled = false;
            alert(msg);
        });
    }

    function handleSyncGroup(btn) {
        const result = document.getElementById('vzw-sync-result');
        btn.disabled = true;
        ajax('eme_vzw_sync_board_group', {}, function(data) {
            btn.disabled = false;
            if (result) result.textContent = i18n.sync_done.replace('%d', data?.members ?? 0);
        }, function(msg) {
            btn.disabled = false;
            if (result) result.textContent = msg;
        });
    }

    /* ── Vrijwilligersvergoedingen ───────────────────────────────── */

    // Send a request; when the server reports exceeded ceilings, ask once and resend with force=1.
    function volPost(action, data, onDone) {
        ajax(action, data, onDone, function(err) {
            if (err && typeof err === 'object' && Array.isArray(err.confirm)) {
                vzwConfirm(err.confirm.join('\n') + '\n\n' + i18n.vol_over_limit, { confirmLabel: i18n.vol_save_anyway, danger: true })
                    .then(ok => { if (ok) ajax(action, { ...data, force: 1 }, onDone); });
            } else {
                alert(err);
            }
        });
    }

    function handleVolConfirm(btn) {
        const row = btn.closest('tr');
        const amount = row.querySelector('.vzw-vol-amount').value;
        const typeEl = row.querySelector('.vzw-vol-type');
        const travelEl = row.querySelector('.vzw-vol-travel');
        const kmEl = row.querySelector('.vzw-vol-km');
        const rateEl = row.querySelector('.vzw-vol-km-rate');
        const proofEl = row.querySelector('.vzw-vol-proof');
        const data = { id: btn.dataset.id, amount, comp_type: typeEl ? typeEl.value : 'forfait' };
        if (travelEl) data.travel_mode = travelEl.value;
        if (kmEl) data.km = kmEl.value;
        if (rateEl) data.km_rate = rateEl.value;
        const send = (force) => {
            const fd = new FormData();
            buildFormData({ action: 'eme_vzw_confirm_vol', nonce, ...data, ...(force ? { force: 1 } : {}) }, fd);
            if (proofEl) Array.from(proofEl.files || []).forEach(f => fd.append('files[]', f));
            ajaxForm(fd, () => location.reload(), (err) => {
                if (!force && err && typeof err === 'object' && Array.isArray(err.confirm)) {
                    vzwConfirm(err.confirm.join('\n') + '\n\n' + i18n.vol_over_limit, { confirmLabel: i18n.vol_save_anyway, danger: true })
                        .then(ok => { if (ok) send(true); });
                } else { alert(err); }
            });
        };
        send(false);
    }

    async function handleVolDelete(btn) {
        if (btn.dataset.confirm && !(await vzwConfirm(i18n.vol_confirm_delete, { danger: true }))) return;
        const inFtable = !!btn.closest('#vzw-vol-register-table');
        ajax('eme_vzw_delete_vol', { id: btn.dataset.id }, () => {
            if (inFtable && volTable) reloadVolTables(); else location.reload();
        });
    }

    async function handleVolDeleteUpload(btn) {
        const ok = await vzwConfirm(i18n.confirm_delete || i18n.vol_confirm_delete, { danger: true });
        if (!ok) return;
        const p = btn.closest('.del_upload-button');
        ajax('eme_vzw_del_vol_attachment', { id: p.dataset.id, name: p.dataset.name, type: p.dataset.type, random_id: p.dataset.random_id, key: p.dataset.key }, () => {
            const span = document.getElementById('span_' + p.dataset.random_id);
            if (span) span.remove();
        });
    }

    function handleVolImport(btn) {
        const from = document.getElementById('vzw-vol-import-from').value;
        btn.disabled = true;
        ajax('eme_vzw_import_vol_tasks', { from }, function(r) {
            alert(i18n.vol_imported + ' ' + r.count);
            location.reload();
        }, function(msg) {
            btn.disabled = false;
            alert(msg);
        });
    }

    async function handleVolConfirmRow(btn) {
        const tr = btn.closest('tr');
        const rec = tr?.recordData || {};
        const fd = new FormData();
        buildFormData({
            action: 'eme_vzw_confirm_vol', nonce, id: btn.dataset.id,
            amount: rec.amount ?? 0,
            comp_type: rec.comp_type || 'forfait',
            travel_mode: rec.travel_mode || '',
            km: rec.km ?? '',
            km_rate: rec.km_rate ?? '',
        }, fd);
        ajaxForm(fd, () => { if (volTable) reloadVolTables(); else location.reload(); }, (err) => {
            if (err && typeof err === 'object' && Array.isArray(err.confirm)) {
                vzwConfirm(err.confirm.join('\n') + '\n\n' + i18n.vol_over_limit, { confirmLabel: i18n.vol_save_anyway, danger: true })
                    .then(ok => {
                        if (!ok) return;
                        const fd2 = new FormData();
                        buildFormData({ action: 'eme_vzw_confirm_vol', nonce, id: btn.dataset.id, amount: rec.amount ?? 0, comp_type: rec.comp_type || 'forfait', travel_mode: rec.travel_mode || '', km: rec.km ?? '', km_rate: rec.km_rate ?? '', force: 1 }, fd2);
                        ajaxForm(fd2, () => { if (volTable) reloadVolTables(); else location.reload(); });
                    });
            } else { alert(err); }
        });
    }

    /* ── Single delegated click handler ──────────────────────────── */
    const clickHandlers = {
        'vzw-status-btn':       handleStatusBtn,
        'btn-add-board-change': handleAddBoardChange,
        'vzw-remove-row':       handleRemoveRow,
        'vzw-gen-doc':          handleGenDoc,
        'vzw-howto-send':       handleVzwHowtoSend,
        'vzw-gen-bestuursverbod': handleGenBestuursverbod,
        'vzw-delete-pub':       handleDeletePub,
        'vzw-delete-board':     handleDeleteBoard,
        'vzw-reactivate-board': handleReactivateBoard,
        'vzw-purge-board':      handlePurgeBoard,
        'vzw-find-links':       handleFindLinks,
        'vzw-confirm-links':    handleConfirmLinks,
        'vzw-sync-group':       handleSyncGroup,
        'vzw-vol-confirm':      handleVolConfirm,
        'vzw-vol-confirm-row':  handleVolConfirmRow,
        'vzw-vol-delete':       handleVolDelete,
        'vzw-vol-import':       handleVolImport,
        'del_upload-button':    handleVolDeleteUpload,
    };
    document.addEventListener('click', function(e) {
        for (const [cls, handler] of Object.entries(clickHandlers)) {
            const btn = e.target.closest(`#${cls}, .${cls}`);
            if (btn) { handler(btn, e); return; }
        }
    });

    /* ════════════════════════════════════════════════════════════════
     * VOLUNTEERS FTABLE (register)
     * ════════════════════════════════════════════════════════════════ */
    const volTableContainer = document.getElementById('vzw-vol-register-table');
    const volTotalsContainer = document.getElementById('vzw-vol-totals-table');
    let volTable;
    let volTotalsTable;
    function reloadVolTables() {
        if (volTable) volTable.reload();
        if (volTotalsTable) volTotalsTable.reload();
    }
    function currentVolYear() {
        const u = new URL(window.location.href);
        return u.searchParams.get('year') || String(new Date().getFullYear());
    }
    if (volTableContainer && typeof FTable !== 'undefined') {
        volTable = new FTable('#vzw-vol-register-table', {
            title: (i18n.vol_register || 'Register') + ' ' + currentVolYear(),
            paging: true,
            sorting: true,
            sortingResetButton: true,
            multiSorting: true,
            defaultSorting: 'start_date DESC, person_name ASC, id DESC',
            selecting: false,
            columnSelectButton: true,
            toolbarsearch: true,
            toolbarreset: true,
            actions: {
                listAction: emeVzw.ajaxUrl + '?action=eme_vzw_list_vol&nonce=' + emeVzw.nonce,
            },
            listQueryParams: function () {
                return { year: currentVolYear() };
            },
            fields: {
                id: { key: true, list: false },
                start_date: {
                    title: i18n.vol_date || 'Datum',
                    sorting: true,
                    searchable: false,
                    display: function (data) {
                        const r = data.record;
                        let v = r.start_date ? esc(r.start_date) : '';
                        if (r.end_date && r.end_date !== r.start_date) v += ' – ' + esc(r.end_date);
                        return v;
                    }
                },
                person_name: {
                    title: i18n.vol_person || 'Vrijwilliger',
                    sorting: true,
                    type: 'text',
                    searchPlaceholder: i18n.vol_person || 'Vrijwilliger'
                },
                person_email: {
                    title: i18n.vol_email || 'E-mail',
                    sorting: true,
                    type: 'text',
                    columnSelectable: true,
                    searchPlaceholder: i18n.vol_email || 'E-mail'
                },
                type_label: {
                    title: i18n.vol_type || 'Soort',
                    sorting: false,
                    options: {
                        'forfait'          : 'Forfaitaire vrijwilligersvergoeding',
                        'km'               : 'Kilometervergoeding (auto/fiets)',
                        'public_transport' : 'Verplaatsing openbaar vervoer',
                        'cost_actual'      : 'Werkelijke kostenvergoeding'
                    },
                    columnSelectable: true,
                    searchPlaceholder: i18n.vol_type || 'Soort'
                },
                label: {
                    title: i18n.vol_label || 'Omschrijving',
                    sorting: true,
                    type: 'text',
                    searchPlaceholder: i18n.vol_label || 'Omschrijving'
                },
                detail: {
                    title: i18n.vol_details || 'Details',
                    sorting: false,
                    searchable: false,
                    columnSelectable: true,
                },
                amount: {
                    title: i18n.vol_amount || 'Bedrag',
                    sorting: true,
                    searchable: false,
                    listClass: 'amount',
                    display: function (data) { return esc(data.record.amount_fmt || ''); }
                },
                status: {
                    title: i18n.vol_status || 'Status',
                    sorting: true,
                    options: {
                        confirmed: i18n.vol_status_confirmed || 'Bevestigd',
                        proposed:  i18n.vol_status_proposed  || 'Voorstel',
                        ignored:   i18n.vol_status_ignored   || 'Genegeerd'
                    }
                },
                files_html: {
                    title: i18n.vol_proof || 'Bewijs',
                    sorting: false,
                    searchable: false,
                    columnSelectable: true
                },
                _actions: {
                    title: i18n.vol_actions || 'Acties',
                    sorting: false,
                    searchable: false,
                    display: function (data) {
                        const r = data.record;
                        if (!r.can_manage) return '';
                        let html = '';
                        if (r.status === 'proposed') {
                            html += `<button type="button" class="button button-small vzw-vol-confirm-row" data-id="${esc(String(r.id))}">${esc(i18n.vol_confirm || 'Bevestig')}</button> `;
                            html += `<button type="button" class="button button-small vzw-vol-delete" data-id="${esc(String(r.id))}">${esc(i18n.vol_ignore || 'Negeer')}</button>`;
                        } else {
                            html += `<button type="button" class="button button-small vzw-vol-delete" data-confirm="1" data-id="${esc(String(r.id))}">${esc(i18n.vol_delete || 'Verwijder')}</button>`;
                        }
                        return html;
                    }
                }
            }
        });
        volTable.load();
    }

    // Simple per-person yearly overview: paging only (no sorting or filtering)
    if (volTotalsContainer && typeof FTable !== 'undefined') {
        volTotalsTable = new FTable('#vzw-vol-totals-table', {
            title: (i18n.vol_totals || 'Overzicht per persoon') + ' ' + currentVolYear(),
            paging: true,
            sorting: false,
            selecting: false,
            actions: {
                listAction: emeVzw.ajaxUrl + '?action=eme_vzw_list_vol_totals&nonce=' + emeVzw.nonce,
            },
            listQueryParams: function () {
                return { year: currentVolYear() };
            },
            fields: {
                person_id: { key: true, list: false },
                person_name: { title: i18n.vol_person || 'Vrijwilliger' },
                person_email: { title: i18n.vol_email || 'E-mail' },
                entries:     { title: i18n.vol_entries || 'Aantal' },
                total_fmt:   { title: i18n.vol_total || 'Totaal forfait' },
                pct: {
                    title: i18n.vol_year_limit || 'Jaarplafond',
                    display: function (data) {
                        const r = data.record;
                        if (r.pct === null || r.pct === undefined) return '—';
                        const color = r.level === 'over' ? '#d63638' : (r.level === 'warn' ? '#dba617' : 'inherit');
                        return `<span style="color:${color};font-weight:600">${esc(String(r.pct))}%</span>`;
                    }
                },
                notes: {
                    title: i18n.vol_notes || 'Opmerkingen',
                    display: function (data) { return esc(data.record.notes || ''); }
                }
            }
        });
        volTotalsTable.load();
    }

    /* ════════════════════════════════════════════════════════════════
     * BOARD / CONFIG FORMS
     * ════════════════════════════════════════════════════════════════ */

    const boardForm = document.getElementById('vzw-board-form');
    if (boardForm) {
        boardForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const $btn = this.querySelector('.submit-btn');
            $btn.textContent = i18n.saving;
            $btn.disabled = true;
            const formData = new FormData(this);
            const data = {};
            formData.forEach((value, key) => { data[key] = value; });
            ajax('eme_vzw_save_board_member', data, () => location.reload(), function(msg) {
                $btn.textContent = i18n.save;
                $btn.disabled = false;
                alert(msg);
            });
        });
    }
    const volForm = document.getElementById('vzw-vol-form');
    if (volForm) {
        const typeSel = volForm.querySelector('#vzw-vol-comp-type');
        const travelSel = volForm.querySelector('select[name="travel_mode"]');
        const kmRateInput = volForm.querySelector('input[name="km_rate"]');
        const syncVolType = () => {
            const v = typeSel ? typeSel.value : 'forfait';
            const isKm = v === 'km';
            const isPt = v === 'public_transport';
            const needsProof = isKm || isPt || v === 'cost_actual';
            volForm.querySelectorAll('.vzw-vol-km-only').forEach(el => { el.style.display = isKm ? '' : 'none'; });
            volForm.querySelectorAll('.vzw-vol-proof-only').forEach(el => { el.style.display = needsProof ? '' : 'none'; });
            const amountWrap = volForm.querySelector('.vzw-vol-amount-wrap');
            if (amountWrap) amountWrap.style.display = isKm ? 'none' : '';
        };
        let rateTouched = false; // true once the user typed their own rate
        if (kmRateInput) kmRateInput.addEventListener('input', () => { rateTouched = true; });
        const syncRate = () => {
            if (!typeSel || typeSel.value !== 'km' || !kmRateInput || !travelSel) return;
            const max = parseFloat(travelSel.selectedOptions[0]?.dataset.max || '0') || 0;
            kmRateInput.max = max > 0 ? String(max) : '';
            // default = max rate of the chosen vehicle; keep an own (lower) rate
            if (!rateTouched || !kmRateInput.value || parseFloat(kmRateInput.value) > max) kmRateInput.value = max > 0 ? String(max) : '';
        };
        if (typeSel) { typeSel.addEventListener('change', () => { syncVolType(); syncRate(); }); syncVolType(); }
        if (travelSel) { travelSel.addEventListener('change', syncRate); syncRate(); }
        volForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const persons = Array.from(this.querySelector('select[name="persons[]"]').selectedOptions).map(o => o.value);
            const fd = new FormData(this);
            const data = { persons };
            fd.forEach((value, key) => { if (key !== 'persons[]' && !(value instanceof File)) data[key] = value; });
            const submitVol = (force) => {
                const post = () => {
                    const fd2 = new FormData();
                    buildFormData({ action: 'eme_vzw_save_vol', nonce, ...data, ...(force ? { force: 1 } : {}) }, fd2);
                    this.querySelectorAll('input[type="file"][name="files[]"]').forEach(inp => {
                        Array.from(inp.files || []).forEach(f => fd2.append('files[]', f));
                    });
                    ajaxForm(fd2, () => location.reload(), (err) => {
                        if (!force && err && typeof err === 'object' && Array.isArray(err.confirm)) {
                            vzwConfirm(err.confirm.join('\n') + '\n\n' + i18n.vol_over_limit, { confirmLabel: i18n.vol_save_anyway, danger: true })
                                .then(ok => { if (ok) submitVol(true); });
                        } else { alert(err); }
                    });
                };
                post();
            };
            submitVol(false);
        });
    }
    document.querySelectorAll('.vzw-vol-type').forEach(sel => {
        const row = sel.closest('tr');
        const sync = () => {
            const isKm = sel.value === 'km';
            const kmf = row.querySelector('.vzw-vol-km-fields');
            if (kmf) kmf.style.display = isKm ? '' : 'none';
            const amt = row.querySelector('.vzw-vol-amount');
            if (amt) { amt.disabled = isKm; if (isKm) amt.value = ''; }
            const rate = row.querySelector('.vzw-vol-km-rate');
            const travel = row.querySelector('.vzw-vol-travel');
            if (isKm && rate && travel) {
                const max = parseFloat(travel.selectedOptions[0]?.dataset.max || '0') || 0;
                rate.max = max > 0 ? String(max) : '';
                // default = max rate of the chosen vehicle; keep an own (lower) rate
                if (rate.dataset.touched !== '1' || !rate.value || parseFloat(rate.value) > max) rate.value = max > 0 ? String(max) : '';
            }
        };
        sel.addEventListener('change', sync); sync();
        const travel = row.querySelector('.vzw-vol-travel');
        if (travel) travel.addEventListener('change', sync);
        const rateInp = row.querySelector('.vzw-vol-km-rate');
        if (rateInp) rateInp.addEventListener('input', () => { rateInp.dataset.touched = '1'; });
    });
    const configForm = document.getElementById('vzw-config-form');
    if (configForm) {
        configForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const $btn = this.querySelector('.submit-btn');
            $btn.textContent = i18n.saving;
            $btn.disabled = true;
            const formData = new FormData(this);
            const data = {};
            // keys ending in [] (checkbox lists) are collected into an array
            formData.forEach((value, key) => {
                if (key.endsWith('[]')) { (data[key.slice(0, -2)] ||= []).push(value); } else { data[key] = value; }
            });
            ajax('eme_vzw_save_config', data, function() {
                $btn.textContent = i18n.saved;
                $btn.disabled = false;
                setTimeout(() => {
                    location.reload();
                }, 500);
            }, function(msg) {
                $btn.textContent = i18n.save;
                $btn.disabled = false;
                alert(msg);
            });
        });
    }

    // Legal entity toggle
    const legalEntityCheckbox = document.getElementById('is_legal_entity');
    if (legalEntityCheckbox) {
        legalEntityCheckbox.addEventListener('change', function() {
            const legalFields = document.getElementById('legal-entity-fields');
            const naturalFields = document.getElementById('natural-person-fields');
            if (legalFields) legalFields.style.display = this.checked ? 'block' : 'none';
            if (naturalFields) naturalFields.style.display = this.checked ? 'none' : 'block';
            if (this.checked) {
                const personId = document.getElementById('vzw_person_id');
                const picker = document.getElementById('choose_eme_person');
                if (personId) personId.value = '0';
                if (picker) picker.value = '';
            }
        });
    }

    function initSnapSelectRemote(selector, options = {}) {
        // Convert selector to elements array
        const elements = typeof selector === 'string'
            ? Array.from(document.querySelectorAll(selector))
            : [selector];

        if (!elements.length) return [];

        return Array.from(elements).map(el => {
            // Guard: skip if already initialised
            if (el.snapselectInstance) return el.snapselectInstance;

            if (!el.id) {
                el.id = 'snap-select-' + Math.random().toString(36).slice(2, 11);
            }

            const pagesize = options.pagesize || 30;
            // Build the ajax.url function, incorporating any extra data
            const config = {
                placeholder:    options.placeholder    || undefined,
                defaultText:    options.defaultText    || 'Select',
                closeOnSelect:  !el.multiple,
                showClearButton:     options.showClearButton !== undefined ? options.showClearButton : undefined,
                onItemAdd:      typeof options.onItemAdd    === 'function' ? options.onItemAdd    : undefined,
                onItemDelete:   typeof options.onItemDelete === 'function' ? options.onItemDelete : undefined,
                ajax: {
                    // Allow caller to pass a custom url function (e.g. for state→country cascade)
                    url: options.url || ajaxUrl,
                    cache: options.cache !== undefined ? options.cache : undefined,
                    pagesize: pagesize,
                    data: options.data || {},
                    processResults: function(data, search, page) {
                        // EME backend returns { TotalRecordCount, Records:[{id,text},...] }
                        // or a plain array
                        const records = Array.isArray(data)
                            ? data
                            : (data.Records || []);
                        let hasMore;
                        if (data.hasMore !== undefined) {
                            hasMore = data.hasMore;
                        } else {
                            const total   = data.TotalRecordCount !== undefined
                                ? data.TotalRecordCount
                                : records.length;
                            hasMore = total > page * pagesize;
                            // the next if covers the case where all rows are returned in 1 go, not respecting paging
                            if (data.TotalRecordCount !== undefined && records.length >= data.TotalRecordCount)
                                hasMore = false;
                        }
                        return { results: records, hasMore };
                    },
                }
            };
            const instance = new SnapSelectClass(el, config);

            // Expose a .snapselect property on the element
            el.snapselectInstance = instance;

            return instance;
        });
    }
    initSnapSelectRemote('select.emevzw_snapselect_searchemeperson', {
        placeholder: 'Zoek een bestaande persoon uit Events Made Easy',
        showClearButton: true,
        data: function(search, page) {
            return {
                action: 'eme_vzw_snapselect_searchemeperson',
                eme_admin_nonce: i18n.emeadminnonce,
            };
        },
        onItemAdd: function(value, text) {
            const personId = document.getElementById('vzw_person_id');
            if (personId) personId.value = value;
            // first hide all personal info, then show informational info on the selected person
            // Read extra fields stored on the <option> by SnapSelect
            const opt = this.querySelector(`option[value="${value}"]`);
            const lastname   = document.querySelector('input[name=last_name]');
            const firstname  = document.querySelector('input[name=first_name]');
            const email      = document.querySelector('input[name=email]');
            const phone      = document.querySelector('input[name=phone]');
            const birthdate  = document.querySelector('input[name=birth_date]');
            const birthplace = document.querySelector('input[name=birth_place]');
            const address1   = document.querySelector('input[name=street]');
            const address2   = document.querySelector('input[name=house_number]');
            const zip        = document.querySelector('input[name=postal_code]');
            const city       = document.querySelector('input[name=city]');
            if (lastname)   { lastname.value   = opt?.dataset.lastname   || '';}
            if (firstname)  { firstname.value  = opt?.dataset.firstname  || '';}
            if (email)      { email.value      = opt?.dataset.email      || '';}
            if (phone)      { phone.value      = opt?.dataset.phone      || '';}
            if (birthdate)  { birthdate.value  = opt?.dataset.birthdate  || '';}
            if (birthplace) { birthplace.value = opt?.dataset.birthplace || '';}
            if (address1)   { address1.value   = opt?.dataset.address1   || '';}
            if (address2)   { address2.value   = opt?.dataset.address2   || '';}
            if (zip)        { zip.value        = opt?.dataset.zip        || '';}
            if (city)       { city.value       = opt?.dataset.city       || '';}
        },
        onItemDelete: function() {
            const personId = document.getElementById('vzw_person_id');
            if (personId) personId.value = '0';
        }
    });

})();
