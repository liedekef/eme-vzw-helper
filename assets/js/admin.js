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

    // Sync sub-question required/enabled state with the parent item's status.
    // When status is "yes" the sub-inputs are required; otherwise they are cleared and disabled.
    function syncSubRequired($item) {
        const activeBtn = $item.querySelector('.vzw-status-btn.active-yes, .vzw-status-btn.active-no, .vzw-status-btn.active-na, .vzw-status-btn.active-pending');
        const status = activeBtn?.dataset?.status;
        const required = status === 'yes';
        findAll($item, '.vzw-sub-input').forEach(function(el) {
            el.required = required;
            el.disabled = !required;
            if (!required) {
                if (el.type === 'radio') el.checked = false;
                else el.value = '';
            }
        });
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

    // Generate statuten PDF
    function handleStatutenPdf(btn) {
        const id = btn.dataset.id;
        if (!id) return;
        const originalText = btn.textContent;
        btn.textContent = i18n.pleasewait;
        btn.disabled = true;

        const url = `${ajaxUrl}?action=eme_vzw_download_statuten_pdf&nonce=${nonce}&id=${id}`;
        fetch(url)
        .then(response => response.blob())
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

    // Delete statuten variant
    async function handleDeleteStatuten(btn) {
        const form = btn.closest('form');
        if (!form) return;
        const title = btn.closest('tr')?.querySelector('td a')?.textContent || '';
        if (!await vzwConfirm(i18n.confirm_delete_statuten, {
            title,
            confirmLabel: i18n.delete,
            danger: true,
        })) return;
        form.submit();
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

    // Delete a single board-member attachment.
    async function handleDeleteBoardAttachment(btn) {
        if (!confirm(i18n.confirm_delete_attachment)) return;
        const parentlink = btn.closest('.del_upload-button');
        const formData = {
            id: parentlink.dataset.id,
            name: parentlink.dataset.name,
            type: parentlink.dataset.type,
            key: parentlink.dataset.key,
            random_id: parentlink.dataset.random_id,
        };
        ajax('eme_vzw_del_board_attachment', formData,
            () => {
                const spanEl = parentlink.closest('div');
                if (spanEl) spanEl.remove();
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
            const count_unlinked = data?.count_unlinked || 0;
            if (!count_unlinked) {
                container.textContent = i18n.all_members_linked;
                return;
            }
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

    /* ── Single delegated click handler ──────────────────────────── */
    const clickHandlers = {
        'vzw-status-btn':       handleStatusBtn,
        'btn-add-board-change': handleAddBoardChange,
        'vzw-remove-row':       handleRemoveRow,
        'vzw-gen-doc':          handleGenDoc,
        'vzw-howto-send':       handleVzwHowtoSend,
        'vzw-gen-bestuursverbod': handleGenBestuursverbod,
        'vzw-statuten-pdf':     handleStatutenPdf,
        'vzw-delete-pub':       handleDeletePub,
        'vzw-delete-statuten':  handleDeleteStatuten,
        'vzw-delete-board':     handleDeleteBoard,
        'vzw-reactivate-board': handleReactivateBoard,
        'vzw-purge-board':      handlePurgeBoard,
        'del_upload-button':    handleDeleteBoardAttachment,
        'vzw-find-links':       handleFindLinks,
        'vzw-confirm-links':    handleConfirmLinks,
        'vzw-sync-group':       handleSyncGroup,
    };
    document.addEventListener('click', function(e) {
        for (const [cls, handler] of Object.entries(clickHandlers)) {
            const btn = e.target.closest(`#${cls}, .${cls}`);
            if (btn) { handler(btn, e); return; }
        }
    });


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
            formData.append('action', 'eme_vzw_save_board_member');
            formData.append('nonce', nonce);
            ajaxForm(formData, () => location.reload(), function(msg) {
                $btn.textContent = i18n.save;
                $btn.disabled = false;
                alert(msg);
            });
        });
    }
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
    /* ════════════════════════════════════════════════════════════════
     * STATUTEN: ask to save pending changes before switching tabs
     * ════════════════════════════════════════════════════════════════ */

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

        document.querySelectorAll('a.nav-tab').forEach(function(link) {
            link.addEventListener('click', async function(e) {
                if (submitting || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                if (snapshot() === initial) return;
                e.preventDefault();
                const save = await vzwConfirm(i18n.statuten_unsaved, {
                    title: i18n.statuten_unsaved_title,
                    confirmLabel: i18n.save,
                });
                if (!save) return;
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

/* Statuten: (re)generate an article from the current form values when it is opened */
(() => {
    // 'toggle' does not bubble, so listen in the capture phase
    document.addEventListener('toggle', async (e) => {
        const box = e.target;
        if (!box.matches?.('details.vzw-article') || !box.open) return;
        const form  = box.closest('form');
        const text  = box.querySelector('.vzw-text');
        const base  = box.querySelector('.vzw-base');
        const clean = text.value === text.defaultValue; // no unsaved manual edits

        const data = new FormData(form);
        data.set('action', 'emevzw_statuten_article');
        data.set('key', box.dataset.key);
        let res;
        try {
            res = await (await fetch(ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' })).json();
        } catch {
            return;
        }
        if (!res?.success) return;
        const d = res.data;

        box.querySelector('.vzw-inactive').hidden = d.active;
        text.disabled = base.disabled = !d.active;
        const summary = box.querySelector('summary');
        const own = summary.querySelector('em');
        summary.textContent = d.active ? `Artikel ${d.nr}. ${box.dataset.title}` : `${box.dataset.title} (niet opgenomen)`;
        if (own) summary.append(' ', own);
        box.querySelector('.vzw-stale').hidden = !(d.active && d.stale);
        if (!d.active) return;

        box.querySelector('.vzw-generated').textContent = d.generated;
        // a saved or unsaved own text always wins over the template
        if (!d.own && clean && text.value === text.defaultValue) {
            text.value = text.defaultValue = d.generated;
            base.value = d.base;
        }
    }, true);
})();
