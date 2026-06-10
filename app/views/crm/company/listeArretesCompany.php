<?php
/**
 * Onglet "Arrêtés" dans la fiche société.
 * Affiche les arrêtés liés à la société via les immeubles (wbccgroup_company_immeuble → wbccgroup_arrete_immeuble).
 */
$idCompanyArretes = $company->idCompany ?? 0;
?>
<link rel="stylesheet" href="<?= URLROOT ?>/public/css/arrete-detail-ui.css">
<script src="<?= URLROOT ?>/public/js/arrete-ti.js"></script>

<div class="card-header font-weight-bold d-flex justify-content-between align-items-center" style="background-color: #0A1F44; color: white;">
    <span><i class="fas fa-file-signature mr-2"></i>Arrêtés liés à la société</span>
    <div class="d-flex align-items-center" style="gap:10px;">
        <span id="phase4CompanyStatus" class="d-none" style="font-size:0.82rem;font-weight:400;"></span>
        <button id="btnRunPhase4Company" type="button" class="btn btn-sm btn-warning">
            <i class="fas fa-user-secret mr-1"></i> Enrichissement contact
        </button>
        <button id="btnStopPhase4Company" type="button" class="btn btn-sm btn-danger d-none">
            <i class="fas fa-stop mr-1"></i> Arrêter
        </button>
    </div>
</div>
<div id="phase4CompanyResult" class="d-none px-3 pt-2 pb-1" style="font-size:0.88rem;"></div>
<div class="card-body">
    <div class="table-responsive">
        <table class="table table-bordered table-hover" id="tableArretesCompany" width="100%" cellspacing="0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>N° arrêté</th>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Date arrêté</th>
                    <th>Départ</th>
                    <th>Commune</th>
                    <th>Adresse immeuble</th>
                    <th>Rôle</th>
                    <th>PDF</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <div id="arretesCompanyEmpty" class="text-muted d-none">Aucun arrêté trouvé pour cette société.</div>
</div>

<!-- Modal détails arrêté (company) -->
<div class="modal fade" id="arreteDetailsModalCompany" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl arrete-detail-modal-wide" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1F44; color: #fff;">
                <h5 class="modal-title" id="arreteDetailsModalCompanyLabel">
                    <i class="fas fa-file-signature mr-2"></i>Détails de l'arrêté
                </h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="arreteDetailsContentCompany">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                <a id="arreteDetailsPdfLinkCompany" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-primary d-none">
                    <i class="fas fa-file-pdf mr-2"></i>Voir le PDF
                </a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const idCompany = <?= json_encode($idCompanyArretes) ?>;
    const urlRoot = '<?= URLROOT ?>';

    if (!idCompany) {
        $('#arretesCompanyEmpty').removeClass('d-none');
        return;
    }

    // Enrichissement contact — fire-and-forget + polling
    (function() {
        const LAUNCH_URL  = urlRoot + '/public/json/arrete/arrete.php?action=runPhase4ForCompany';
        const STATUS_URL  = urlRoot + '/public/json/arrete/arrete.php?action=getScrapingStatus';
        const CANCEL_URL  = urlRoot + '/public/json/arrete/arrete.php?action=cancelScraping';

        const $btn     = $('#btnRunPhase4Company');
        const $btnStop = $('#btnStopPhase4Company');
        const $status  = $('#phase4CompanyStatus');
        const $result  = $('#phase4CompanyResult');

        let _pollTimer   = null;
        let _seenRunning = false;
        let _pollCount   = 0;
        let _running     = false;

        function setRunning(on, progressText) {
            _running = on;
            $btn.prop('disabled', on);
            $btnStop.toggleClass('d-none', !on);
            if (on) {
                const prog = progressText ? ' ' + progressText : ' En cours\u2026';
                $status.removeClass('d-none')
                       .html('<span class="spinner-border spinner-border-sm mr-1" style="width:.75rem;height:.75rem;"></span>' + prog);
                $result.addClass('d-none').html('');
            } else {
                $status.addClass('d-none').html('');
            }
        }

        function showResult(ok, msg, detail) {
            const bg    = ok ? '#d4edda' : '#f8d7da';
            const color = ok ? '#155724' : '#721c24';
            const icon  = ok ? 'fa-check-circle' : 'fa-exclamation-circle';
            let html = '<div style="background:' + bg + ';color:' + color + ';border-radius:4px;padding:8px 12px;">' +
                '<i class="fas ' + icon + ' mr-1"></i><strong>' + msg + '</strong>';
            if (detail) html += '<div class="mt-1" style="font-size:0.82rem;opacity:.85;">' + detail + '</div>';
            html += '</div>';
            $result.html(html).removeClass('d-none');
            if (ok) setTimeout(function() { $result.addClass('d-none'); }, 12000);
        }

        function stopPolling() {
            if (_pollTimer) { clearInterval(_pollTimer); _pollTimer = null; }
            _pollCount = 0;
        }

        function startPolling() {
            if (_pollTimer) return;
            _pollTimer = setInterval(poll, 3000);
        }

        function poll() {
            _pollCount++;
            $.ajax({
                url: STATUS_URL,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data && data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                        _seenRunning = true;
                        setRunning(true, data.progress || '');
                    } else if (_seenRunning || _pollCount >= 3) {
                        stopPolling();
                        setRunning(false);
                        _seenRunning = false;
                        table.ajax.reload();
                        const cancelled = data && data.cancel_requested;
                        showResult(!cancelled,
                            cancelled ? 'Enrichissement annul\u00e9.' : 'Enrichissement contact termin\u00e9.',
                            null);
                    }
                }
            });
        }

        $btn.on('click', function() {
            if (!idCompany) { showResult(false, 'Soci\u00e9t\u00e9 introuvable.'); return; }
            if (_running) return;
            setRunning(true);
            _seenRunning = false;
            _pollCount   = 0;

            $.ajax({
                url: LAUNCH_URL,
                type: 'POST',
                dataType: 'json',
                data: { idCompany: idCompany },
                success: function(resp) {
                    if (resp && resp.ok) {
                        setTimeout(startPolling, 800);
                    } else {
                        setRunning(false);
                        showResult(false, 'Erreur lancement enrichissement', resp && resp.error ? resp.error : 'R\u00e9ponse invalide');
                    }
                },
                error: function(xhr) {
                    setRunning(false);
                    showResult(false, 'Erreur r\u00e9seau', xhr.responseText || xhr.statusText);
                }
            });
        });

        $btnStop.on('click', function() {
            $.ajax({
                url: CANCEL_URL,
                type: 'POST',
                complete: function() {
                    stopPolling();
                    setRunning(false);
                    _seenRunning = false;
                    showResult(false, 'Enrichissement annul\u00e9 par l\'utilisateur.');
                }
            });
        });

        $.ajax({
            url: STATUS_URL, type: 'GET', dataType: 'json',
            success: function(data) {
                if (data && data.running && (data.phase === 'phase4' || data.phase === 'enrichissement_contact')) {
                    setRunning(true, data.progress || '');
                    _seenRunning = true;
                    startPolling();
                }
            }
        });
    })();

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ── Modal détails arrêté ────────────────────────────────────────
    function showArreteDetailsCompany(idArrete) {
        if (!idArrete) return;

        $('#arreteDetailsModalCompanyLabel').html('<i class="fas fa-file-signature mr-2"></i>Détails de l\'arrêté');
        $('#arreteDetailsContentCompany').html(
            '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="sr-only">Chargement...</span></div></div>'
        );
        $('#arreteDetailsPdfLinkCompany').addClass('d-none').attr('href', '#');
        $('#arreteDetailsModalCompany').modal('show');

        $.ajax({
            url: urlRoot + '/public/json/arrete/arrete.php?action=getArreteDetails&idArrete=' + idArrete,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    displayArreteDetailsCompany(response.data, idArrete);
                } else {
                    $('#arreteDetailsContentCompany').html(
                        '<div class="alert alert-danger">Erreur: ' + (response.message || 'Erreur inconnue') + '</div>'
                    );
                }
            },
            error: function() {
                $('#arreteDetailsContentCompany').html(
                    '<div class="alert alert-danger">Erreur lors du chargement des détails.</div>'
                );
            }
        });
    }

    function displayArreteDetailsCompany(data, idArrete) {
        const esc = (text) => { if (!text) return ''; const d = document.createElement('div'); d.textContent = text; return d.innerHTML; };
        const formatDate = (dateStr) => {
            if (!dateStr) return '<span class="text-muted">N/A</span>';
            try { const d = new Date(dateStr); if (isNaN(d.getTime())) return esc(dateStr); return d.toLocaleDateString('fr-FR', {year:'numeric',month:'long',day:'numeric'}); } catch(e) { return esc(dateStr); }
        };
        const typeBadge = (type) => {
            if (!type) return '';
            const colors = {'PERIL_IMMINENT':'background:#c0392b;color:#fff','PERIL_ORDINAIRE':'background:#e67e22;color:#fff','INSALUBRITE':'background:#8e44ad;color:#fff','MISE_EN_SECURITE':'background:#2980b9;color:#fff','INTERDICTION_OCCUPER':'background:#e74c3c;color:#fff','EVACUATION':'background:#c0392b;color:#fff','MISE_EN_DEMEURE':'background:#d35400;color:#fff','FERMETURE_ADMIN':'background:#7f8c8d;color:#fff'};
            const labels = {'PERIL_IMMINENT':'Péril imminent','PERIL_ORDINAIRE':'Péril ordinaire','INSALUBRITE':'Insalubrité','MISE_EN_SECURITE':'Mise en sécurité','INTERDICTION_OCCUPER':'Interdiction d\'occuper','EVACUATION':'Évacuation','MISE_EN_DEMEURE':'Mise en demeure','FERMETURE_ADMIN':'Fermeture administrative'};
            const style = colors[type] || 'background:#6c757d;color:#fff';
            return '<span class="badge px-3 py-2" style="' + style + ';font-size:0.85rem;border-radius:4px;">' + esc(labels[type]||type) + '</span>';
        };
        const formatArreteText = (text) => {
            if (!text) return '<span class="text-muted font-italic">Aucun texte disponible</span>';
            let t = text.toString().replace(/\r\n?/g, '\n').trim();
            if (!t) return '<span class="text-muted font-italic">Aucun texte disponible</span>';
            t = t.replace(/(?:Publié|publie)\s+le\s+\d{1,2}\/\d{1,2}\/\d{4}/gi, '');
            if (/envoy[ée]\s+en\s+pr[ée]fecture/i.test(t) && /re[çc]u\s+en\s+pr[ée]fecture/i.test(t)) {
                t = t.replace(/^\s*(?:Publié|publie)\s+le\b.*$/gim, '');
            }
            t = t.replace(/Page\s+\d+\s*\/\s*\d+/gi, '');
            t = t.replace(/^\s*\d{1,3}\s*$/gm, '');
            t = t.replace(/^Arr[êe]t[eé]\s+pr[eé]fectoral\s+n[°o\xb0]\s*\S+[^\n]*/gim, '');
            t = t.trim();
            if (!t) return '<span class="text-muted font-italic">Texte non disponible (PDF scanné)</span>';
            t = t.replace(/\n(VU\s)/gi, '\n\n$1');
            t = t.replace(/\n(CONSID[EÉ]RANT\b)/gi, '\n\n$1');
            t = t.replace(/\n(ARTICLE\s+\d)/gi, '\n\n$1');
            t = t.replace(/\n(ANNEXE\b)/gi, '\n\n$1');
            t = t.replace(/\n(SUR\s+PROPOSITION\b)/gi, '\n\n$1');
            t = t.replace(/\n(Fait\s+[àa]\s+\w)/gi, '\n\n$1');
            t = t.replace(/\n(Pour\s+le\s+pr[eé]fet\b)/gi, '\n\n$1');
            t = t.replace(/\n(Le\s+Pr[eé]fet\b)/gi, '\n\n$1');
            t = t.replace(/\n((?:Le|La)\s+Maire\b)/gi, '\n\n$1');
            t = t.replace(/\n(ARR[ÊE]T[EÉ]\s*\n)/gi, '\n\n$1');
            if (t.split('\n').length < 4 && t.length > 300) {
                t = t
                    .replace(/([;.])\s+(VU\s)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(CONSID[EÉ]RANT\b)/gi, '$1\n\n$2')
                    .replace(/([;:])\s+(ARTICLE\s+\d)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(ANNEXE\b)/gi, '$1\n\n$2')
                    .replace(/([;:])\s+(SUR\s+PROPOSITION\b)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(Fait\s+[àa]\s+\w)/gi, '$1\n\n$2')
                    .replace(/([;.])\s+(Le\s+Pr[eé]fet\b)/gi, '$1\n\n$2');
            }
            t = t.replace(/\n{3,}/g, '\n\n').trim();
            const blocks = t.split(/\n{2,}/).map(b => b.trim()).filter(Boolean);
            const sectionPatterns = [
                { re: /^VU\b/i, cls: 'arrete-section-vu', icon: 'fas fa-eye' },
                { re: /^CONSID[EÉ]RANT\b/i, cls: 'arrete-section-considerant', icon: 'fas fa-balance-scale' },
                { re: /^ARR[ÊE]T[EÉ]\s*$/i, cls: 'arrete-section-arrete', icon: 'fas fa-gavel' },
                { re: /^ARTICLE\s+\d+/i, cls: 'arrete-section-article', icon: 'fas fa-paragraph' },
                { re: /^ANNEXE\b/i, cls: 'arrete-section-annexe', icon: 'fas fa-paperclip' },
                { re: /^SUR\s+PROPOSITION\b/i, cls: 'arrete-section-signataire', icon: 'fas fa-user-tie' },
                { re: /^(?:Fait\s+[àa]|Pour\s+le\s+pr[eé]fet|Le\s+Pr[eé]fet|(?:Le|La)\s+Maire)\b/i, cls: 'arrete-section-signataire', icon: 'fas fa-user-tie' },
            ];
            const fmtLines = (lines) => {
                let html = '';
                let liBuffer = [];
                const flushLi = () => {
                    if (liBuffer.length) {
                        html += '<ul class="arrete-list pl-4">' + liBuffer.join('') + '</ul>';
                        liBuffer = [];
                    }
                };
                lines.forEach((line, i) => {
                    if (/^[-–•]\s+/.test(line)) {
                        liBuffer.push('<li>' + esc(line.replace(/^[-–•]\s+/, '')) + '</li>');
                    } else {
                        flushLi();
                        if (i > 0 && html && !html.endsWith('>')) html += '<br>';
                        html += esc(line);
                    }
                });
                flushLi();
                return html;
            };
            return blocks.map((block, idx) => {
                let lines = block.split('\n').map(l => l.trim()).filter(Boolean);
                if (!lines.length) return '';
                let entetePrefix = '';
                if (idx === 0 && typeof window.formatArreteEnteteAdministratif === 'function') {
                    const jurIdx = lines.findIndex(l =>
                        /^VU\b/i.test(l) || /^CONSID[EÉ]RANT\b/i.test(l) || /^ARTICLE\s+\d/i.test(l) ||
                        /^ARR[ÊE]T[EÉ]\s*$/i.test(l) || /^ANNEXE\b/i.test(l)
                    );
                    if (jurIdx > 0) {
                        entetePrefix = window.formatArreteEnteteAdministratif(lines.slice(0, jurIdx), esc);
                        lines = lines.slice(jurIdx);
                    } else if (jurIdx === -1 && lines.some(l => /^\s*:\s*\S/.test(l))) {
                        entetePrefix = window.formatArreteEnteteAdministratif(lines, esc);
                        lines = [];
                    }
                    if (!lines.length) return entetePrefix;
                }
                let matched = null;
                for (const sp of sectionPatterns) {
                    if (sp.re.test(lines[0])) { matched = sp; break; }
                }
                if (matched && matched.cls === 'arrete-section-article') {
                    const title = '<strong>' + esc(lines[0]) + '</strong>';
                    const body = lines.length > 1 ? '<div class="mt-1" style="padding-left:4px;">' + fmtLines(lines.slice(1)) + '</div>' : '';
                    return entetePrefix + '<div class="arrete-block ' + matched.cls + ' mb-3">' +
                        '<div class="arrete-article-title"><i class="' + matched.icon + ' mr-1"></i>' + title + '</div>' + body + '</div>';
                }
                if (matched && matched.cls === 'arrete-section-annexe') {
                    const colId = 'arrAnnexeCo_' + idx;
                    const body = lines.length > 1 ? fmtLines(lines.slice(1)) : '';
                    return entetePrefix + '<div class="arrete-block ' + matched.cls + ' mb-2">' +
                        '<div style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;" ' +
                        'onclick="var el=document.getElementById(\'' + colId + '\');el.style.display=el.style.display===\'none\'?\'block\':\'none\';">' +
                        '<span><span class="arrete-block-icon"><i class="' + matched.icon + '"></i></span> <strong>' + esc(lines[0]) + '</strong></span>' +
                        '<i class="fas fa-chevron-down text-muted" style="font-size:0.75rem;"></i></div>' +
                        (body ? '<div id="' + colId + '" style="display:none;font-size:0.85rem;padding-top:6px;">' + body + '</div>' : '') + '</div>';
                }
                if (matched && matched.cls === 'arrete-section-signataire' && /^Fait\s+[àa]/i.test(lines[0] || '')) {
                    var piedCo = (typeof window.formatArretePiedHtml === 'function')
                        ? window.formatArretePiedHtml(lines, esc)
                        : fmtLines(lines);
                    return entetePrefix + '<div class="arrete-block ' + matched.cls + ' arrete-section-pied mb-3">' + piedCo + '</div>';
                }
                if (matched) {
                    return entetePrefix + '<div class="arrete-block ' + matched.cls + ' mb-2">' +
                        '<span class="arrete-block-icon"><i class="' + matched.icon + '"></i></span> ' + fmtLines(lines) + '</div>';
                }
                return entetePrefix + '<p class="arrete-block mb-2">' + fmtLines(lines) + '</p>';
            }).join('');
        };

        let html = '<div class="arrete-detail-container">';
        html += '<div class="arrete-header mb-4"><div class="d-flex align-items-start justify-content-between flex-wrap">';
        html += '<div><h4 class="mb-1" style="color:#0A1F44;font-weight:700;">' + esc(data.titreArrete || data.numeroArrete || 'Arrêté') + '</h4>';
        if (data.numeroArrete && data.titreArrete) html += '<span class="text-muted" style="font-size:0.9rem;">Réf. ' + esc(data.numeroArrete) + '</span>';
        html += '</div><div class="text-right mt-1">' + typeBadge(data.typeArrete);
        if (data.dateArrete) html += '<br><small class="text-muted mt-1 d-inline-block"><i class="far fa-calendar-alt mr-1"></i>' + formatDate(data.dateArrete) + '</small>';
        html += '</div></div></div>';

        html += '<div class="row">';
        html += '<div class="col-md-6 mb-3"><div class="card border-0 shadow-sm h-100">';
        html += '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-map-marker-alt mr-2" style="color:#2980b9;"></i><strong>Localisation</strong></div>';
        html += '<div class="card-body py-2"><table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
        html += '<tr><td class="text-muted" style="width:35%;">Commune</td><td class="font-weight-bold">' + esc(data.communeArrete || 'N/A') + '</td></tr>';
        html += '<tr><td class="text-muted">Département</td><td>' + esc(data.departementArrete || 'N/A') + '</td></tr>';
        html += '</table></div></div></div>';
        html += '<div class="col-md-6 mb-3"><div class="card border-0 shadow-sm h-100">';
        html += '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-university mr-2" style="color:#8e44ad;"></i><strong>Autorité</strong></div>';
        html += '<div class="card-body py-2"><table class="table table-sm table-borderless mb-0" style="font-size:0.9rem;">';
        html += '<tr><td class="text-muted" style="width:35%;">Type</td><td class="font-weight-bold">' + esc(data.autoriteType || 'N/A') + '</td></tr>';
        html += '<tr><td class="text-muted">Signataire</td><td>' + esc(data.autoriteEmettrice || 'N/A') + '</td></tr>';
        html += '</table></div></div></div></div>';

        if (data.immeubles) {
            const immeubles = data.immeubles.split('||').filter(Boolean);
            if (immeubles.length > 0) {
                html += '<div class="card border-0 shadow-sm mb-3">';
                html += '<div class="card-header border-0" style="background:#f0f4f8;"><i class="fas fa-building mr-2" style="color:#27ae60;"></i><strong>Immeuble(s)</strong></div>';
                html += '<div class="card-body py-2">';
                immeubles.forEach(function(imm) {
                    const p = imm.split(':');
                    const id = p[0]||'';
                    const num = p[1]||'';
                    const nom = p[2]||num||'';
                    const adr1 = (p[3]||'').trim();
                    const adr2 = (p[4]||'').trim();
                    const adr3 = (p[5]||'').trim();
                    const cp = (p[6]||'').trim();
                    const v = (p[7]||'').trim();
                    const adr = [adr1, adr2, adr3].filter(Boolean).join(', ');
                    const full = [adr, [cp, v].filter(Boolean).join(' ')].filter(Boolean).join(', ');
                    const display = nom || full || 'Immeuble #' + id;
                    if (id) {
                        html += '<div class="d-flex align-items-center py-1"><i class="fas fa-building mr-3" style="color:#27ae60;font-size:1.2rem;"></i><div>';
                        html += '<a href="' + urlRoot + '/CampagneCb/detailImmeuble/' + id + '#arretes" class="font-weight-bold" style="color:#0A1F44;">' + esc(display) + '</a>';
                        if (full && full !== display) html += '<br><small class="text-muted"><i class="fas fa-map-pin mr-1"></i>' + esc(full) + '</small>';
                        html += '</div></div>';
                    }
                });
                html += '</div></div>';
            }
        }

        if (data.mesuresImposees) {
            html += '<div class="card border-0 shadow-sm mb-3">';
            html += '<div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #e67e22;"><i class="fas fa-exclamation-triangle mr-2" style="color:#e67e22;"></i><strong>Mesures imposées</strong></div>';
            html += '<div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' + formatArreteText(data.mesuresImposees) + '</div></div></div>';
        }
        if (data.delaisEcheances) {
            html += '<div class="card border-0 shadow-sm mb-3">';
            html += '<div class="card-header border-0" style="background:#fef5e7;border-left:4px solid #d35400;"><i class="far fa-clock mr-2" style="color:#d35400;"></i><strong>Délais et échéances</strong></div>';
            html += '<div class="card-body"><div class="text-justify" style="font-size:0.9rem;line-height:1.6;">' + formatArreteText(data.delaisEcheances) + '</div></div></div>';
        }

        if (data.texteIntegral && typeof window.buildTexteIntegralCard === 'function') {
            html += window.buildTexteIntegralCard(data.texteIntegral, data, esc, formatArreteText);
        }

        html += '</div>';
        $('#arreteDetailsContentCompany').html(html);

        if (data.pdfPath || data.urlSource) {
            const pdfHref = data.pdfPath
                ? urlRoot + '/public/json/arrete/pdf.php?idArrete=' + idArrete + '&inline=1'
                : data.urlSource;
            $('#arreteDetailsPdfLinkCompany').attr('href', pdfHref).removeClass('d-none');
        }
    }

    const table = $('#tableArretesCompany').DataTable({
        processing: true,
        serverSide: false,
        paging: true,
        pageLength: 10,
        ajax: {
            url: urlRoot + '/public/json/arrete/arrete.php?action=getArretesByCompany',
            type: 'GET',
            data: function(d) { d.idCompany = idCompany; },
            dataSrc: function(json) {
                if (!Array.isArray(json) || json.length === 0) {
                    $('#arretesCompanyEmpty').removeClass('d-none');
                } else {
                    $('#arretesCompanyEmpty').addClass('d-none');
                }
                return json || [];
            },
            error: function() {
                $('#arretesCompanyEmpty').removeClass('d-none').text('Erreur lors du chargement des arrêtés.');
            }
        },
        columns: [
            { data: null, orderable: false, render: function(d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } },
            { data: 'numeroArrete', defaultContent: '', render: function(d) {
                if (!d) return '<span class="text-muted">-</span>';
                return escapeHtml(String(d).length > 12 ? String(d).substring(0,12) + '…' : d);
            }},
            { data: 'titreArrete', defaultContent: '', render: function(d) { return escapeHtml(d || ''); } },
            { data: 'typeArrete', defaultContent: '', render: function(d) {
                if (!d) return '';
                const colors = { PERIL_IMMINENT:'danger', PERIL_ORDINAIRE:'warning', INSALUBRITE:'info', MISE_EN_SECURITE:'primary', EVACUATION:'dark' };
                const c = colors[d] || 'secondary';
                return '<span class="badge badge-' + c + '">' + escapeHtml(d) + '</span>';
            }},
            { data: 'dateArrete', defaultContent: '' },
            { data: 'departementArrete', defaultContent: '', render: function(d) { return escapeHtml(d || ''); } },
            { data: 'communeArrete', defaultContent: '', render: function(d) { return escapeHtml(d || ''); } },
            { data: 'adresseImmeuble', defaultContent: '', render: function(d) { return escapeHtml(d || ''); } },
            { data: 'roleCompany', defaultContent: '', render: function(d) { return d ? '<span class="badge badge-secondary">' + escapeHtml(d) + '</span>' : ''; } },
            { data: null, orderable: false, render: function(d, t, row) {
                const id = row.idArrete;
                if (!id) return '';
                if (row.pdfPath) {
                    const pdfUrl = urlRoot + '/public/json/arrete/pdf.php?idArrete=' + id + '&inline=1';
                    return '<a class="btn btn-sm btn-danger" href="' + pdfUrl + '" target="_blank" onclick="event.stopPropagation();" title="Voir le PDF"><i class="fas fa-file-pdf"></i></a>';
                } else if (row.urlSource) {
                    return '<a class="btn btn-sm btn-outline-danger" href="' + escapeHtml(row.urlSource) + '" target="_blank" onclick="event.stopPropagation();" title="Source"><i class="fas fa-external-link-alt"></i></a>';
                }
                return '';
            }}
        ],
        createdRow: function(row, data) {
            const idArrete = data.idArrete;
            if (idArrete) {
                $(row).css('cursor', 'pointer').attr('title', 'Cliquer pour voir les détails');
                $(row).on('click', function() { showArreteDetailsCompany(idArrete); });
            }
        }
    });
});
</script>
