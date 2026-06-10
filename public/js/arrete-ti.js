/**
 * ArreteTi — texte intégral (recherche, zoom, copie, impression, sommaire)
 * buildTexteIntegralCard — HTML de la carte (nécessite esc + formatArreteText fournis par la vue)
 */
(function () {
    'use strict';

    window.ArreteTi = (function () {
        var ZOOM_STEPS = [0.80, 0.88, 0.95, 1.05, 1.18, 1.32];
        var DEFAULT_IDX = 2;
        var state = { zoomIdx: DEFAULT_IDX, currentQuery: '', _t: null };

        function $paper() { return document.getElementById('arreteTexteIntegral'); }
        function $wrap() { return document.getElementById('arreteTexteIntegralWrap'); }
        function $fab() { return document.getElementById('arreteTiTop'); }
        function $count() { return document.getElementById('arreteTiSearchCount'); }

        function paperState(p) {
            if (!p._tiState) p._tiState = { originalHtml: null, matches: [], matchIdx: 0 };
            return p._tiState;
        }

        function toast(msg, icon) {
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: icon || 'success', title: msg, showConfirmButton: false, timer: 1400, timerProgressBar: true });
            }
        }

        function toggle(headerEl) {
            var wrap = $wrap();
            if (!wrap) return;
            var isOpen = wrap.style.display !== 'none';
            if (isOpen) {
                if (window.jQuery) window.jQuery(wrap).slideUp(180);
                else wrap.style.display = 'none';
            } else {
                if (window.jQuery) {
                    window.jQuery(wrap).slideDown(180, function () { bindScrollSpy(); });
                } else {
                    wrap.style.display = 'block';
                    bindScrollSpy();
                }
            }
            if (headerEl) {
                var icon = headerEl.querySelector('.toggle-icon');
                if (icon) {
                    icon.classList.toggle('fa-chevron-down');
                    icon.classList.toggle('fa-chevron-up');
                }
            }
        }

        function applyZoom() {
            var p = $paper();
            if (!p) return;
            p.style.fontSize = ZOOM_STEPS[state.zoomIdx] + 'rem';
        }
        function zoom(delta) {
            if (delta === 0) state.zoomIdx = DEFAULT_IDX;
            else state.zoomIdx = Math.max(0, Math.min(ZOOM_STEPS.length - 1, state.zoomIdx + delta));
            applyZoom();
        }

        function stripHighlights() {
            var p = $paper();
            if (!p) return;
            var s = paperState(p);
            if (s.originalHtml !== null) {
                p.innerHTML = s.originalHtml;
                s.originalHtml = null;
            }
            s.matches = [];
            s.matchIdx = 0;
        }

        function search(q) {
            var p = $paper();
            if (!p) return;
            var cnt = $count();
            var s = paperState(p);
            if (s.originalHtml === null) s.originalHtml = p.innerHTML;
            p.innerHTML = s.originalHtml;
            s.matches = [];
            s.matchIdx = 0;
            state.currentQuery = q || '';
            if (!q || q.length < 2) {
                if (cnt) cnt.textContent = '—';
                return;
            }
            var safe = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            var re = new RegExp('(' + safe + ')', 'gi');
            var walker = document.createTreeWalker(p, NodeFilter.SHOW_TEXT, {
                acceptNode: function (n) {
                    if (!n.nodeValue || !n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                    var parent = n.parentNode && n.parentNode.nodeName;
                    if (parent === 'SCRIPT' || parent === 'STYLE' || parent === 'MARK') return NodeFilter.FILTER_REJECT;
                    return re.test(n.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
                }
            });
            var nodes = [], n;
            re.lastIndex = 0;
            while ((n = walker.nextNode())) nodes.push(n);
            nodes.forEach(function (node) {
                var frag = document.createDocumentFragment();
                var parts = node.nodeValue.split(re);
                parts.forEach(function (part) {
                    if (re.test(part)) {
                        re.lastIndex = 0;
                        var mark = document.createElement('mark');
                        mark.className = 'arrete-ti-hl';
                        mark.textContent = part;
                        frag.appendChild(mark);
                    } else {
                        frag.appendChild(document.createTextNode(part));
                    }
                    re.lastIndex = 0;
                });
                node.parentNode.replaceChild(frag, node);
            });
            s.matches = Array.prototype.slice.call(p.querySelectorAll('mark.arrete-ti-hl'));
            if (s.matches.length) {
                s.matchIdx = 0;
                focusMatch(0);
                if (cnt) cnt.textContent = '1/' + s.matches.length;
            } else {
                if (cnt) cnt.textContent = '0';
            }
        }

        function focusMatch(idx) {
            var p = $paper();
            if (!p) return;
            var cnt = $count();
            var s = paperState(p);
            if (!s.matches.length) return;
            s.matches.forEach(function (m) { m.classList.remove('is-current'); });
            var m = s.matches[idx];
            if (!m) return;
            m.classList.add('is-current');
            var mRect = m.getBoundingClientRect();
            var pRect = p.getBoundingClientRect();
            p.scrollTop += (mRect.top - pRect.top) - p.clientHeight / 3;
            if (cnt) cnt.textContent = (idx + 1) + '/' + s.matches.length;
        }

        function nextMatch(dir) {
            var p = $paper();
            if (!p) return;
            var s = paperState(p);
            if (!s.matches.length) return;
            s.matchIdx = (s.matchIdx + dir + s.matches.length) % s.matches.length;
            focusMatch(s.matchIdx);
        }

        function onSearchKey(e) {
            var cnt = $count();
            if (e.key === 'Enter') {
                e.preventDefault();
                var p = $paper();
                var s = p ? paperState(p) : null;
                if (s && s.matches.length && e.target.value === state.currentQuery) {
                    nextMatch(e.shiftKey ? -1 : 1);
                } else {
                    search(e.target.value);
                }
                return;
            }
            if (e.key === 'Escape') {
                e.target.value = '';
                stripHighlights();
                if (cnt) cnt.textContent = '—';
                return;
            }
            clearTimeout(state._t);
            state._t = setTimeout(function () { search(e.target.value); }, 180);
        }

        function copy() {
            var p = $paper();
            if (!p) return;
            var text = (p.innerText || p.textContent || '').trim();
            if (!text) { toast('Aucun texte à copier', 'warning'); return; }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(
                    function () { toast('Texte copié dans le presse-papier'); },
                    function () { fallbackCopy(text); }
                );
            } else {
                fallbackCopy(text);
            }
        }
        function fallbackCopy(text) {
            var ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.left = '-9999px';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); toast('Texte copié'); } catch (e) { toast('Copie impossible', 'error'); }
            document.body.removeChild(ta);
        }

        function print(title) {
            var p = $paper();
            if (!p) return;
            var w = window.open('', '_blank', 'width=900,height=800');
            if (!w) { toast('Fenêtre bloquée par le navigateur', 'warning'); return; }
            var css = ''
                + 'body{font-family:Georgia,"Times New Roman",serif;padding:32px 42px;max-width:780px;margin:auto;color:#222;line-height:1.75;}'
                + 'h1{font-size:1.3rem;margin:0 0 20px;border-bottom:2px solid #2980b9;padding-bottom:8px;color:#0A1F44;}'
                + '.arrete-block{padding:6px 10px;border-radius:4px;margin:6px 0;line-height:1.7;}'
                + '.arrete-section-vu{background:#f8f9fa;border-left:3px solid #adb5bd;color:#495057;}'
                + '.arrete-section-considerant{background:#eaf2f8;border-left:3px solid #2980b9;color:#1a3c5e;}'
                + '.arrete-section-arrete{background:#e8f5e9;border-left:3px solid #27ae60;color:#1b5e20;font-weight:600;text-align:center;letter-spacing:2px;padding:10px;}'
                + '.arrete-section-article{background:#f0faf4;border-left:4px solid #27ae60;padding:8px 12px;page-break-inside:avoid;}'
                + '.arrete-article-title{font-weight:700;margin-bottom:4px;color:#1b5e20;}'
                + '.arrete-section-annexe{background:#fafaf8;border-left:3px solid #a9794e;padding:8px 12px;}'
                + '.arrete-section-signataire{background:#faf5ff;border-left:3px solid #8e44ad;font-style:italic;padding:8px 12px;}'
                + '.arrete-list{margin:4px 0 4px 18px;} .arrete-block-icon{display:none;}'
                + '.arrete-entete-institution{text-align:center;margin-bottom:1rem;padding:0.75rem;border:1px solid #e2e8f0;border-radius:6px;background:#f8fafc;}'
                + '.arrete-entete-org{font-weight:700;font-size:1.05rem;color:#0f172a;}'
                + '.arrete-entete-service{font-size:0.95rem;color:#475569;margin-top:0.25rem;}'
                + '.arrete-entete-fiche{margin:0 0 1rem 0;}'
                + '.arrete-entete-row{display:grid;grid-template-columns:minmax(120px,220px) 1fr;gap:0.25rem 1rem;padding:0.5rem 0;border-bottom:1px solid #e8eef4;}'
                + '.arrete-entete-row dt{margin:0;font-weight:600;font-size:0.85rem;color:#334155;}'
                + '.arrete-entete-row dd{margin:0;font-size:0.9rem;}'
                + '.arrete-pied{padding:0.75rem 0 0.25rem;}'
                + '.arrete-pied-date{text-align:left;margin-bottom:1rem;font-style:italic;color:#4a235a;line-height:1.5;}'
                + '.arrete-pied-signature{text-align:right;max-width:95%;margin-left:auto;font-style:italic;line-height:1.45;color:#4a235a;}'
                + '.arrete-pied-signature-only{margin-top:0.25rem;}'
                + 'mark.arrete-ti-hl{background:transparent;font-weight:bold;text-decoration:underline;}'
                + '@media print{body{padding:0;} h1{page-break-after:avoid;}}';
            w.document.open();
            w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + (title || 'Arrêté') + '</title><style>' + css + '</style></head><body>');
            w.document.write('<h1>' + (title ? String(title).replace(/</g, '&lt;') : 'Arrêté') + '</h1>');
            w.document.write(p.innerHTML);
            w.document.write('</body></html>');
            w.document.close();
            setTimeout(function () { try { w.focus(); w.print(); } catch (e) {} }, 350);
        }

        function expand(btn) {
            var p = $paper();
            if (!p) return;
            p.classList.toggle('ti-expanded');
            if (btn) {
                var i = btn.querySelector('i');
                var expanded = p.classList.contains('ti-expanded');
                btn.classList.toggle('active', expanded);
                if (i) {
                    i.classList.toggle('fa-expand-arrows-alt', !expanded);
                    i.classList.toggle('fa-compress-arrows-alt', expanded);
                }
                btn.setAttribute('title', expanded ? 'Réduire la zone de lecture' : 'Agrandir la zone de lecture');
            }
        }

        function toTop() {
            var p = $paper();
            if (!p) return;
            p.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function bindScrollSpy() {
            var p = $paper();
            if (!p) return;
            applyZoom();
            p.onscroll = function () {
                var fab = $fab();
                if (fab) fab.classList.toggle('is-visible', p.scrollTop > 120);
                updateTocActive();
            };
            var toc = document.getElementById('arreteTiToc');
            if (toc) {
                toc.querySelectorAll('a[data-anchor]').forEach(function (a) {
                    a.onclick = function (e) {
                        e.preventDefault();
                        var target = document.getElementById(a.getAttribute('data-anchor'));
                        if (!target) return;
                        var rect = target.getBoundingClientRect();
                        var pRect = p.getBoundingClientRect();
                        p.scrollTo({ top: p.scrollTop + (rect.top - pRect.top) - 12, behavior: 'smooth' });
                        toc.querySelectorAll('a').forEach(function (x) { x.classList.remove('is-active'); });
                        a.classList.add('is-active');
                    };
                });
            }
            updateTocActive();
        }

        function updateTocActive() {
            var p = $paper();
            if (!p) return;
            var toc = document.getElementById('arreteTiToc');
            if (!toc) return;
            var anchors = Array.prototype.slice.call(toc.querySelectorAll('a[data-anchor]'));
            if (!anchors.length) return;
            var pTop = p.getBoundingClientRect().top;
            var current = null;
            anchors.forEach(function (a) {
                var el = document.getElementById(a.getAttribute('data-anchor'));
                if (!el) return;
                if (el.getBoundingClientRect().top - pTop < 40) current = a;
            });
            anchors.forEach(function (a) { a.classList.toggle('is-active', a === current); });
        }

        return {
            toggle: toggle, zoom: zoom, search: search, onSearchKey: onSearchKey,
            copy: copy, print: print, expand: expand, toTop: toTop,
            nextMatch: nextMatch
        };
    })();

    /**
     * En-tête administratif (ex. ARS, service, puis Dossier / Immeuble sis / Références cadastrales…)
     * quand le PDF met le libellé sur une ligne et « : valeur » sur la suivante.
     * @param {string[]} lines lignes non vides, déjà trim
     * @param {function(string): string} esc
     */
    window.formatArreteEnteteAdministratif = function (lines, esc) {
        if (!lines || !lines.length) return '';
        var i = 0;
        var titleLines = [];
        while (i < lines.length) {
            var next = lines[i + 1];
            if (next !== undefined && /^\s*:\s*\S/.test(next)) break;
            titleLines.push(lines[i]);
            i++;
        }
        var html = '';
        if (titleLines.length) {
            html += '<div class="arrete-entete-institution">';
            titleLines.forEach(function (t, k) {
                var cls = k === 0 ? 'arrete-entete-org' : 'arrete-entete-service';
                html += '<div class="' + cls + '">' + esc(t) + '</div>';
            });
            html += '</div>';
        }
        var rows = [];
        while (i < lines.length) {
            var labelParts = [];
            while (i < lines.length && !/^\s*:\s*/.test(lines[i])) {
                labelParts.push(lines[i]);
                i++;
            }
            if (i >= lines.length) {
                if (labelParts.length) {
                    rows.push({ label: labelParts.join(' '), value: '', orphan: true });
                }
                break;
            }
            var value = lines[i].replace(/^\s*:\s*/, '');
            i++;
            var valueExtra = [];
            while (i < lines.length) {
                var L = lines[i];
                if (/^\s*:\s*\S/.test(L)) break;
                if (i + 1 < lines.length && /^\s*:\s*\S/.test(lines[i + 1])) break;
                valueExtra.push(L);
                i++;
            }
            rows.push({
                label: labelParts.join(' ').replace(/\s+/g, ' ').trim(),
                value: (value + (valueExtra.length ? '\n' + valueExtra.join('\n') : '')).trim()
            });
        }
        if (rows.length) {
            html += '<dl class="arrete-entete-fiche">';
            rows.forEach(function (r) {
                if (r.orphan) {
                    html += '<div class="arrete-entete-row arrete-entete-row-orphan"><div class="arrete-entete-dd-only">' + esc(r.label) + '</div></div>';
                } else {
                    html += '<div class="arrete-entete-row"><dt>' + esc(r.label) + '</dt><dd>' + esc(r.value).replace(/\n/g, '<br>') + '</dd></div>';
                }
            });
            html += '</dl>';
        }
        return html;
    };

    /**
     * Pied d'acte (Fait à … / fonction signataire) : refusion des coupures PDF + date à gauche, signature à droite.
     * @param {string[]} lines lignes non vides, déjà trim
     * @param {function(string): string} esc
     */
    window.formatArretePiedHtml = function (lines, esc) {
        if (!lines || !lines.length) return '';
        var merged = lines.join(' ').replace(/\s+/g, ' ').trim();
        if (!merged) return '';
        var mois = 'janvier|février|fevrier|mars|avril|mai|juin|juillet|août|aout|septembre|octobre|novembre|décembre|decembre';
        var dateReMois = new RegExp(
            '^(Fait\\s+à\\s+.+?,\\s*le\\s+\\d{1,2}\\s+(?:' + mois + ')\\s+\\d{4})\\s*(.*)$',
            'i'
        );
        var dateReNum = /^(Fait\s+à\s+.+?,\s*le\s+[\d\/\.\s–-]+\d{2,4})\s*(.*)$/i;
        var html = '<div class="arrete-pied">';
        var m = merged.match(dateReMois) || merged.match(dateReNum);
        if (m) {
            var dateLine = (m[1] || '').trim();
            var sigRest = (m[2] || '').trim();
            html += '<div class="arrete-pied-date">' + esc(dateLine) + '</div>';
            if (sigRest) {
                html += '<div class="arrete-pied-signature">' + esc(sigRest) + '</div>';
            }
        } else {
            html += '<div class="arrete-pied-signature arrete-pied-signature-only">' + esc(merged) + '</div>';
        }
        html += '</div>';
        return html;
    };

    /**
     * @param {string} texteIntegral
     * @param {object} ctx  données arrêté (titre, numéro…)
     * @param {function} esc  (s) => html échappé
     * @param {function} formatArreteText  (raw) => html structuré
     */
    window.buildTexteIntegralCard = function (texteIntegral, ctx, esc, formatArreteText) {
        var raw = (texteIntegral || '').toString();
        var wordCount = raw.split(/\s+/).filter(Boolean).length;
        var charCount = raw.length;

        var formatted = formatArreteText(raw);
        var tmp = document.createElement('div');
        tmp.innerHTML = formatted;
        var tocItems = [];
        tmp.querySelectorAll('.arrete-section-article').forEach(function (el, i) {
            var t = (el.querySelector('.arrete-article-title') || el).textContent.trim();
            var anchor = 'ati_art_' + i;
            el.setAttribute('id', anchor);
            tocItems.push({ label: t.replace(/^ARTICLE\s+/i, 'Art. ').slice(0, 40), anchor: anchor, type: 'article' });
        });
        tmp.querySelectorAll('.arrete-section-annexe').forEach(function (el, i) {
            var s = el.querySelector('strong');
            var t = (s ? s.textContent : 'Annexe').trim();
            var anchor = 'ati_anx_' + i;
            el.setAttribute('id', anchor);
            tocItems.push({ label: t.slice(0, 40), anchor: anchor, type: 'annexe' });
        });
        formatted = tmp.innerHTML;

        var tocHtml = '';
        if (tocItems.length > 1) {
            tocHtml = '<div class="arrete-ti-toc" id="arreteTiToc">';
            tocHtml += '<span class="arrete-ti-toc-label"><i class="fas fa-list-ol mr-1" aria-hidden="true"></i>Sommaire</span>';
            tocItems.forEach(function (it) {
                tocHtml += '<a href="#" data-anchor="' + it.anchor + '" class="' + (it.type === 'annexe' ? 'is-annexe' : '') + '">' + esc(it.label) + '</a>';
            });
            tocHtml += '</div>';
        }

        var printTitle = (ctx && (ctx.titreArrete || ctx.numeroArrete)) || 'Arrêté';

        var h = '';
        h += '<div class="card border-0 shadow-sm mb-3 arrete-ti-card">';
        h += '  <div class="card-header border-0 d-flex align-items-center arrete-ti-header" onclick="ArreteTi.toggle(this)">';
        h += '    <div>';
        h += '      <i class="fas fa-file-alt mr-2" style="color:#2980b9;"></i>';
        h += '      <strong>Texte intégral</strong>';
        h += '      <span class="arrete-ti-meta ml-2">';
        h += '        <i class="far fa-file-word"></i> ' + wordCount.toLocaleString('fr-FR') + ' mots';
        if (tocItems.length) {
            var nbArt = tocItems.filter(function (x) { return x.type === 'article'; }).length;
            var nbAnx = tocItems.filter(function (x) { return x.type === 'annexe'; }).length;
            if (nbArt) h += '<span class="dot"></span>' + nbArt + ' article' + (nbArt > 1 ? 's' : '');
            if (nbAnx) h += '<span class="dot"></span>' + nbAnx + ' annexe' + (nbAnx > 1 ? 's' : '');
        }
        h += '<span class="dot"></span>' + Math.round(charCount / 1000) + ' k caractères';
        h += '      </span>';
        h += '    </div>';
        h += '    <i class="fas fa-chevron-down toggle-icon text-muted"></i>';
        h += '  </div>';

        h += '  <div id="arreteTexteIntegralWrap" style="display:none;position:relative;">';
        h += '    <div class="arrete-ti-toolbar d-flex flex-wrap align-items-center" onclick="event.stopPropagation()">';
        h += '      <div class="arrete-ti-search-wrap">';
        h += '        <i class="fas fa-search"></i>';
        h += '        <input type="text" class="form-control form-control-sm" id="arreteTiSearchInput" placeholder="Rechercher dans le texte..." autocomplete="off" onkeyup="ArreteTi.onSearchKey(event)">';
        h += '        <span class="arrete-ti-search-count" id="arreteTiSearchCount">—</span>';
        h += '      </div>';
        h += '      <div class="btn-group btn-group-sm" role="group" aria-label="Outils texte intégral">';
        h += '        <button type="button" class="btn" onclick="ArreteTi.zoom(-1)" title="Réduire la police"><i class="fas fa-search-minus"></i></button>';
        h += '        <button type="button" class="btn" onclick="ArreteTi.zoom(0)" title="Taille par défaut"><span style="font-weight:600;">A</span></button>';
        h += '        <button type="button" class="btn" onclick="ArreteTi.zoom(1)" title="Agrandir la police"><i class="fas fa-search-plus"></i></button>';
        h += '      </div>';
        h += '      <div class="btn-group btn-group-sm" role="group">';
        h += '        <button type="button" class="btn" onclick="ArreteTi.copy()" title="Copier le texte"><i class="far fa-copy"></i></button>';
        h += '        <button type="button" class="btn" data-print-title="' + esc(printTitle) + '" onclick="ArreteTi.print(this.dataset.printTitle)" title="Imprimer"><i class="fas fa-print"></i></button>';
        h += '        <button type="button" class="btn" id="arreteTiExpandBtn" onclick="ArreteTi.expand(this)" title="Agrandir la zone de lecture"><i class="fas fa-expand-arrows-alt"></i></button>';
        h += '      </div>';
        h += '    </div>';
        h += tocHtml;
        h += '    <div class="arrete-ti-paper-shell">';
        h += '    <div class="arrete-ti-paper arrete-texte-integral" id="arreteTexteIntegral">' + formatted + '</div>';
        h += '    </div>';
        h += '    <button type="button" class="arrete-ti-fab" id="arreteTiTop" onclick="ArreteTi.toTop()" title="Haut du texte"><i class="fas fa-arrow-up"></i></button>';
        h += '  </div>';
        h += '</div>';
        return h;
    };
})();
