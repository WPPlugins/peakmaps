/* PeakMaps — admin-side JavaScript */
/* global peakmaps_admin, jQuery */

(function($){
    'use strict';

    var nonce    = (typeof peakmaps_admin !== 'undefined') ? peakmaps_admin.nonce    : '';
    var ajaxUrl  = (typeof peakmaps_admin !== 'undefined') ? peakmaps_admin.ajaxurl  : '';

    var __ = (window.wp && wp.i18n) ? wp.i18n.__ : function(s){return s;};
    var _spf = (window.wp && wp.i18n && wp.i18n.sprintf) ? wp.i18n.sprintf : function(f){var a=arguments,i=1; return String(f).replace(/%[sd]/g,function(){return a[i++];});};

    /* ── Kolonnar: velger ────────────────────────────────────────────────── */
    var STORAGE_KEY = 'peakmaps_admin_cols_v2';

    // Les lagra kolonner fra localStorage
    function getSavedCols() {
        try {
            var saved = localStorage.getItem(STORAGE_KEY);
            return saved ? JSON.parse(saved) : null;
        } catch(e) { return null; }
    }

    // Lagre kolonnval
    function saveCols(hidden) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(hidden)); } catch(e) {}
    }

    // Bruk kolonnval på tabellen
    window.nuApplyCols = function() {
        var hidden = [];
        document.querySelectorAll('.nu-col-check').forEach(function(cb) {
            if (!cb.checked) hidden.push(cb.dataset.col);
        });
        saveCols(hidden);
        applyColsToTable(hidden);
    };

    function applyColsToTable(hidden) {
        var table = document.getElementById('nu-peaks-table');
        if (!table) return;
        var hiddenSet = {};
        (hidden || []).forEach(function(c){ hiddenSet[c] = true; });
        table.querySelectorAll('[data-col]').forEach(function(el) {
            var col = el.dataset.col;
            if (col === 'name' || col === 'synlig') return; // alltid synlig
            el.style.display = hiddenSet[col] ? 'none' : '';
        });
    }

    // Init: les lagra val og sett checkboxar
    function initColPicker() {
        var hidden = getSavedCols() || [];
        var hiddenSet = {};
        hidden.forEach(function(c){ hiddenSet[c] = true; });
        document.querySelectorAll('.nu-col-check').forEach(function(cb) {
            if (hiddenSet[cb.dataset.col]) cb.checked = false;
        });
        applyColsToTable(hidden);
    }

    /* ── Toppeliste ─────────────────────────────────────────────────────── */
    // Peaks per page: the choice in "Show N peaks" is remembered in this browser.
    var GRENSE_KEY = 'peakmaps_admin_grense';
    function getAdminGrense() {
        try { return parseInt(localStorage.getItem(GRENSE_KEY), 10) || 50; } catch(e) { return 50; }
    }
    function setAdminGrense(v) {
        try { localStorage.setItem(GRENSE_KEY, v); } catch(e) {}
    }
    var _nuGrense = getAdminGrense();

    window.nuSetGrense = function(val) {
        _nuGrense = parseInt(val, 10) || 50;
        setAdminGrense(_nuGrense);
        nuLoadList(0);
    };

    window.nuResetFilters = function() {
        var f = window.nuColFilters;
        Object.keys(f).forEach(function(k){ if (k !== 'orderby' && k !== 'order') f[k] = ''; });
        var sb = document.getElementById('nu-quick-search');
        if (sb) sb.value = '';
        nuUpdateActiveFilterUI();
        nuLoadList(0);
    };

    /* ── Per-kolonne filter-popover ─────────────────────────────────────── */
    function nuClosePopover() {
        var p = document.getElementById('nu-filter-pop');
        if (p) p.remove();
    }

    function nuBuildPopover(col, type, anchor) {
        nuClosePopover();
        var f = window.nuColFilters;
        var pop = document.createElement('div');
        pop.className = 'nu-filter-pop';
        pop.id = 'nu-filter-pop';

        var html = '';
        if (type === 'text') {
            var key = (col === 'name') ? 'sok' : col;
            html = '<label>' + __('Search (wildcard: * and ?)','peakmaps') + '</label>'
                 + '<input type="text" id="nu-pop-input" value="' + (f[key]||'').replace(/"/g,'&quot;') + '" placeholder="' + __('Partial match','peakmaps') + '">';
        } else if (type === 'range') {
            html = '<label>' + __('Min. height (m)','peakmaps') + '</label><input type="number" id="nu-pop-min" value="'+(f.min_hoyde||'')+'">'
                 + '<label>' + __('Max. height (m)','peakmaps') + '</label><input type="number" id="nu-pop-max" value="'+(f.max_hoyde||'')+'">';
        } else if (type === 'select') {
            var opts = (col === 'kommune') ? (window.nuKomOpts||[]) : (window.nuFylOpts||[]);
            var cur  = f[col] || '';
            var colLabel = (col === 'kommune') ? __('Municipality','peakmaps') : (col === 'fylke') ? __('County','peakmaps') : col;
            html = '<label>' + colLabel + '</label><select id="nu-pop-input"><option value="">' + __('— All —','peakmaps') + '</option>';
            opts.forEach(function(o){
                var sel = (o.value === cur) ? ' selected' : '';
                html += '<option value="'+String(o.value).replace(/"/g,'&quot;')+'"'+sel+'>'+o.label+'</option>';
            });
            html += '</select>';
        } else if (type === 'besokt') {
            var cb = f.besokt || '';
            html = '<label>' + __('Visited status','peakmaps') + '</label><select id="nu-pop-input">'
                 + '<option value="">' + __('— All —','peakmaps') + '</option>'
                 + '<option value="ja"'  + (cb==='ja'?' selected':'')  + '>' + __('Visited only','peakmaps') + '</option>'
                 + '<option value="nei"' + (cb==='nei'?' selected':'') + '>' + __('Not visited only','peakmaps') + '</option>'
                 + '</select>';
        } else if (type === 'synlig') {
            var cs = f.synlig || '';
            html = '<label>' + __('Visible status','peakmaps') + '</label><select id="nu-pop-input">'
                 + '<option value="">' + __('— All —','peakmaps') + '</option>'
                 + '<option value="ja"'  + (cs==='ja'?' selected':'')  + '>' + __('Visible only','peakmaps') + '</option>'
                 + '<option value="nei"' + (cs==='nei'?' selected':'') + '>' + __('Hidden only','peakmaps') + '</option>'
                 + '</select>';
        }
        html += '<div class="nu-pop-btns">'
              + '<button type="button" class="button button-small" id="nu-pop-clear">' + __('Clear','peakmaps') + '</button>'
              + '<button type="button" class="button button-primary button-small" id="nu-pop-apply">' + __('Apply','peakmaps') + '</button>'
              + '</div>';
        pop.innerHTML = html;
        document.body.appendChild(pop);

        // Gjør kommune/fylke-nedtrekket søkbart (skriv øverst → valg filtreres).
        var combo = null;
        if (type === 'select' && window.NUCombobox) {
            var selEl = pop.querySelector('#nu-pop-input');
            if (selEl) {
                // Don't auto-open the list on focus — it would cover the Apply/Clear
                // buttons. Picking a value applies the filter immediately.
                combo = window.NUCombobox.enhance(selEl, {
                    openOnFocus: false,
                    onChoose: function () { apply(); }
                });
            }
        }

        // Posisjoner under ikonet
        var rect = anchor.getBoundingClientRect();
        pop.style.top  = (rect.bottom + window.scrollY + 4) + 'px';
        pop.style.left = (rect.left + window.scrollX) + 'px';
        // Hald innanfor viewport
        var pr = pop.getBoundingClientRect();
        if (pr.right > window.innerWidth - 10) {
            pop.style.left = (window.innerWidth - pr.width - 10 + window.scrollX) + 'px';
        }

        if (combo && combo.input) {
            combo.input.focus();
        } else {
            var firstInput = pop.querySelector('input,select');
            if (firstInput) firstInput.focus();
        }

        function apply() {
            if (type === 'range') {
                f.min_hoyde = document.getElementById('nu-pop-min').value.trim();
                f.max_hoyde = document.getElementById('nu-pop-max').value.trim();
            } else {
                var key = (col === 'name') ? 'sok' : col;
                f[key] = document.getElementById('nu-pop-input').value.trim();
            }
            nuClosePopover(); nuUpdateActiveFilterUI(); nuLoadList(0);
        }
        function clear() {
            if (type === 'range') { f.min_hoyde=''; f.max_hoyde=''; }
            else { var key=(col==='name')?'sok':col; f[key]=''; }
            nuClosePopover(); nuUpdateActiveFilterUI(); nuLoadList(0);
        }
        document.getElementById('nu-pop-apply').addEventListener('click', apply);
        document.getElementById('nu-pop-clear').addEventListener('click', clear);
        pop.addEventListener('keydown', function(e){ if (e.key==='Enter') apply(); if (e.key==='Escape') nuClosePopover(); });

        // Single-choice dropdowns run the filter the moment a value is picked.
        // (The combobox-enhanced select handles this via its onChoose callback.)
        if (type === 'besokt' || type === 'synlig' || (type === 'select' && !combo)) {
            var nativeSel = document.getElementById('nu-pop-input');
            if (nativeSel) { nativeSel.addEventListener('change', function(){ apply(); }); }
        }
    }

    // Delegert klikk på filter-ikon
    document.addEventListener('click', function(e){
        var icon = e.target.closest && e.target.closest('.nu-colfilter');
        if (icon) {
            e.stopPropagation();
            nuBuildPopover(icon.getAttribute('data-filter-col'), icon.getAttribute('data-filter-type'), icon);
            return;
        }
        // Klikk utanfor popover → lukk
        if (!e.target.closest || !e.target.closest('#nu-filter-pop')) {
            nuClosePopover();
        }
    });

    // ── Per-kolonne filter-state ───────────────────────────────────────────
    window.nuColFilters = window.nuColFilters || {
        q:'', sok:'', kommune:'', fylke:'', min_hoyde:'', max_hoyde:'', besokt:'', synlig:'',
        orderby:'hoyde_m', order:'desc'
    };

    function nuActiveFilterCount() {
        var f = window.nuColFilters, n = 0;
        // orderby/order are sort state, not filters — they always have a non-empty
        // default (hoyde_m/desc), so counting them made this show "2 active filters"
        // permanently even with nothing actually filtered.
        var sortKeys = { orderby: true, order: true };
        Object.keys(f).forEach(function(k){ if (!sortKeys[k] && f[k] !== '' && f[k] != null) n++; });
        return n;
    }
    function nuUpdateActiveFilterUI() {
        var n = nuActiveFilterCount();
        var btn = document.getElementById('nu-active-filters');
        var cnt = document.getElementById('nu-active-count');
        if (btn) btn.style.display = n > 0 ? '' : 'none';
        if (cnt) cnt.textContent = n;
    }

    window.nuLoadList = function(offset) {
        window._nuLastOffset = offset || 0;
        var f = window.nuColFilters;
        $('#nu-list-wrap').css('opacity', '0.5');
        // Forward every key currently in the filter-state object, not just a fixed
        // whitelist — otherwise any add-on-registered filter (e.g. PeakMaps Pro's
        // ex1–ex5) gets set in memory by its own filter popover but silently never
        // reaches the server, since it'd be missing from a hardcoded list here.
        var data = Object.assign( {}, f, {
            action:  'peakmaps_admin_list_peaks',
            offset:  offset || 0,
            grense:  _nuGrense,
            _wpnonce: nonce
        } );
        $.ajax({
            type: 'GET',
            url: ajaxUrl,
            data: data,
            success: function(r) {
                $('#nu-list-wrap').css('opacity', '1');
                if (r && r.success) {
                    $('#nu-list-wrap').html(r.data);
                    applyColsToTable(getSavedCols() || []);
                    nuUpdateActiveFilterUI();
                    nuGpxStatsRun();
                } else {
                    var msg = (r && r.data) ? r.data : __('Unknown error', 'peakmaps');
                    $('#nu-list-wrap').html('<p style="color:#c00">' + _spf(__('Error: %s', 'peakmaps'), msg) + '</p>');
                    console.error('[PeakMaps] listfeil:', r);
                }
            },
            error: function(xhr, status, err) {
                $('#nu-list-wrap').css('opacity', '1');
                var raw = xhr.responseText ? xhr.responseText.substring(0, 300) : __('(empty)', 'peakmaps');
                $('#nu-list-wrap').html(
                    '<p style="color:#c00">' + _spf(__('AJAX error (%s): %s', 'peakmaps'), status, err) + '</p>' +
                    '<pre style="font-size:11px;color:#888;overflow:auto">' + raw + '</pre>'
                );
                console.error('[PeakMaps] AJAX error:', status, err, raw);
            }
        });
    };

    /* ── Kolonnesortering ─────────────────────────────────────────────── */
    window.nuSetSort = function(col){
        if (!col) { return; }
        var f = window.nuColFilters;
        if (f.orderby === col) {
            f.order = (f.order === 'asc') ? 'desc' : 'asc';
        } else {
            f.orderby = col;
            var numeric = (col === 'hoyde_m' || col === 'downloads' || col === 'besokt');
            f.order = numeric ? 'desc' : 'asc';   // tekst startar stigande, tal/dato synkande
        }
        nuLoadList(0);
    };
    function nuSortFromEvent(e){
        var s = e.target && e.target.closest ? e.target.closest('.nu-sort') : null;
        if (s) { e.preventDefault(); window.nuSetSort(s.getAttribute('data-sort')); }
    }
    document.addEventListener('click', nuSortFromEvent);
    document.addEventListener('keydown', function(e){
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') { nuSortFromEvent(e); }
    });

    /* ── Modal: rediger / legg til ──────────────────────────────────────── */
    window.nuSuggestSlug = function(name) {
        if ($('#nu-peak-id').val() !== '0') return;
        var slug = name.toLowerCase()
            .replace(/[^a-z0-9æøå]+/g, '-')
            .replace(/^-|-$/g, '');
        $('#nu-f-slug').val(slug);
    };

    window.nuOpenPeakForm = function(id) {
        $('#nu-peak-id').val(id);
        document.getElementById('nu-peak-form').reset();
        $('#nu-save-status').text('');
        $('#nu-delete-btn').toggle(!!id);
        $('#nu-modal-title').text(id ? __('Edit peak', 'peakmaps') : __('Add new peak', 'peakmaps'));
        $('#nu-f-synlig').prop('checked', true);
        $('#nu-f-vis-markor').prop('checked', true);
        $('#nu-f-slug').val('');
        $('#nu-f-gpx-warn').hide().text('');
        if (id) {
            $('#nu-save-status').text(__('Loading…', 'peakmaps'));
            $.get(ajaxUrl, { action:'peakmaps_get_peak', id:id, _wpnonce:nonce }, function(r){
                $('#nu-save-status').text('');
                if (!r.success) { alert(__('Error: ', 'peakmaps') + (r.data||'ukjent')); return; }
                var p = r.data;
                $('#nu-f-name').val(p.name         || '');
                $('#nu-f-slug').val(p.slug          || '');
                $('#nu-f-hoyde').val(p.hoyde_tekst  || '');
                $('#nu-f-kommune').val(p.kommune    || '');
                $('#nu-f-fylke').val(p.fylke        || '');
                $('#nu-f-pos').val(p.position       || '');
                $('#nu-f-link').val(p.link_url      || '');
                $('#nu-f-gpx').val(p.gpx_url        || '');
                $('#nu-f-besokt').val(p.besokt      || '');
                $('#nu-f-synlig').prop('checked', p.synlig != '0');
                $('#nu-f-vis-markor').prop('checked', p.vis_markor != '0');
                if (p.gpx_warning) { $('#nu-f-gpx-warn').text('⚠ ' + p.gpx_warning).show(); }
                for (var xi = 1; xi <= 5; xi++) {
                    $('#nu-f-ex' + xi).val(p['ex' + xi] || '');
                }
                // Fields an add-on puts in the form (peakmaps_peak_form_fields) with a
                // data-pm-field="<column>" attribute are filled from the peak's row here and
                // sent back on save below — no add-on JavaScript needed for the form.
                $('#nu-peak-form [data-pm-field]').each(function(){
                    var k = this.getAttribute('data-pm-field');
                    if (this.type === 'checkbox') { this.checked = !!p[k] && p[k] != '0'; }
                    else if (p[k] !== undefined && p[k] !== null) { $(this).val(String(p[k])); }
                });
            });
        }
        $('#nu-peak-modal').css('display', 'flex');
        $('#nu-f-name').focus();
    };

    window.nuCloseModal = function() { $('#nu-peak-modal').hide(); };
    $('#nu-peak-modal').on('click', function(e){ if (e.target === this) nuCloseModal(); });

    $('#nu-peak-form').on('submit', function(e){
        e.preventDefault();
        var id = $('#nu-peak-id').val();
        $('#nu-save-btn').prop('disabled', true);
        $('#nu-save-status').text(__('Saving…', 'peakmaps'));
        var data = {
            action:'peakmaps_save_peak', id:id,
            name:        $('#nu-f-name').val(),
            slug:        $('#nu-f-slug').val(),
            hoyde_tekst: $('#nu-f-hoyde').val(),
            kommune:     $('#nu-f-kommune').val(),
            fylke:       $('#nu-f-fylke').val(),
            position:    $('#nu-f-pos').val(),
            link_url:    $('#nu-f-link').val(),
            gpx_url:     $('#nu-f-gpx').val(),
            besokt:      $('#nu-f-besokt').val(),
            synlig:      $('#nu-f-synlig').is(':checked') ? 1 : 0,
            vis_markor:  $('#nu-f-vis-markor').is(':checked') ? 1 : 0,
            _wpnonce:    nonce,
        };
        for (var xi = 1; xi <= 5; xi++) {
            data['ex' + xi] = $('#nu-f-ex' + xi).val();
        }
        $('#nu-peak-form [data-pm-field]').each(function(){
            data[this.getAttribute('data-pm-field')] = this.type === 'checkbox' ? (this.checked ? 1 : 0) : $(this).val();
        });
        $.ajax({ type:'POST', url:ajaxUrl, data:data,
            success:function(r){
                $('#nu-save-btn').prop('disabled', false);
                if (!r.success) { $('#nu-save-status').text(__('Error: ', 'peakmaps') + (r.data||'ukjent')); return; }
                // A warning about the GPX file (can't be read / never reaches the peak) stays
                // visible above the list after the form closes.
                var w = r.data && r.data.warning;
                $('#nu-gpx-notice').toggle(!!w).find('p').text(w ? '⚠ ' + w : '');
                nuCloseModal(); nuLoadList(0);
            },
            error:function(){
                $('#nu-save-btn').prop('disabled', false);
                $('#nu-save-status').text(__('Network error', 'peakmaps'));
            }
        });
    });

    window.nuDeletePeak = function() {
        var id = $('#nu-peak-id').val(), name = $('#nu-f-name').val();
        if (!confirm(_spf(__('Delete «%s»?', 'peakmaps'), name))) return;
        $.ajax({ type:'POST', url:ajaxUrl,
            data:{ action:'peakmaps_delete_peak', id:id, _wpnonce:nonce },
            success:function(r){ if (r.success){ nuCloseModal(); nuLoadList(0); } }
        });
    };

    /* ── Lengde/stigning: beregn manglende i bakgrunnen ─────────────────── */
    // Topper som mangler lagret lengde og stigning (nye, importerte, endret GPX-lenke)
    // beregnes på serveren noen få av gangen så lenge denne siden er åpen. Listen lastes
    // på nytt når alt er ferdig, så tallene dukker opp.
    var _nuGpxRunning = false, _nuGpxDidWork = false;
    window.nuGpxStatsRun = function() {
        if (_nuGpxRunning) return;
        _nuGpxRunning = true;
        var lastLeft = Infinity, stuck = 0;
        (function step() {
            $.ajax({ type:'POST', url:ajaxUrl, data:{ action:'peakmaps_gpx_stats_batch', _wpnonce:nonce },
                success:function(r){
                    if (!r || !r.success) { _nuGpxRunning = false; $('#nu-gpx-progress').hide(); return; }
                    if (r.data.done) _nuGpxDidWork = true;
                    // Safety net: stop if the count stops going down (never loop forever).
                    stuck = r.data.remaining >= lastLeft ? stuck + 1 : 0;
                    lastLeft = r.data.remaining;
                    if (r.data.remaining > 0 && r.data.done > 0 && stuck < 2) {
                        $('#nu-gpx-progress').text(r.data.message).show();
                        step();
                    } else {
                        _nuGpxRunning = false;
                        $('#nu-gpx-progress').hide();
                        if (_nuGpxDidWork) { _nuGpxDidWork = false; nuLoadList(window._nuLastOffset || 0); }
                    }
                },
                error:function(){ _nuGpxRunning = false; $('#nu-gpx-progress').hide(); }
            });
        })();
    };

    /* ── Hendelser for knapper og felt i admin ─────────────────────────────
       Bundet her (delegert, så de også virker på innhold som lastes inn med AJAX)
       i stedet for som onclick/onchange-attributter i HTML-en. */
    $(document)
        .on('change', '.nu-col-check', function(){ nuApplyCols(); })
        .on('click', '#nu-active-filters', function(){ nuResetFilters(); })
        .on('click', '#nu-new-peak', function(){ nuOpenPeakForm(0); })
        .on('click', '.nu-modal-close', function(){ nuCloseModal(); })
        .on('input', '#nu-f-name', function(){ nuSuggestSlug(this.value); })
        .on('click', '#nu-delete-btn', function(){ nuDeletePeak(); })
        .on('click', '#nu-bulk-apply', function(){ nuBulkApply(); })
        .on('click', '#nu-bulk-clear', function(){ nuBulkClear(); })
        .on('click', '.nu-pag-link', function(e){ e.preventDefault(); nuLoadList(parseInt($(this).data('offset'), 10) || 0); })
        .on('change', '.nu-grense-sel', function(){ nuSetGrense(this.value); });

    /* ── Klikk på toppnavnet åpner redigering ────────────────────────────── */
    $(document).on('click', '.nu-edit-peak', function(e){
        e.preventDefault();
        nuOpenPeakForm(parseInt($(this).data('id'), 10) || 0);
    });

    /* ── Toggle synlig ───────────────────────────────────────────────────── */
    $(document).on('click', '.nu-toggle-synlig', function(){
        var btn = $(this);
        btn.prop('disabled', true);
        $.ajax({ type:'POST', url:ajaxUrl,
            data:{ action:'peakmaps_toggle_synlig', id:btn.data('id'), _wpnonce:nonce },
            success:function(r){
                if (!r.success) { btn.prop('disabled', false); return; }
                var s = r.data.synlig;
                btn.text(s ? '\u2713 ' + __('Visible', 'peakmaps') : '\u2715 ' + __('Hidden', 'peakmaps'))
                   .attr('title', s ? __('Click to hide', 'peakmaps') : __('Click to show', 'peakmaps'))
                   .css('color', s ? '#2d7d4f' : '#b32d2e')
                   .prop('disabled', false);
                var row = btn.closest('tr');
                row.css({opacity: s ? 1 : 0.5, background: s ? '' : '#fff8f8'});
            },
            error:function(){ btn.prop('disabled', false); }
        });
    });


    /* ── Masseoppdatering ───────────────────────────────────────────────── */
    function nuUpdateBulkBar() {
        var checked = document.querySelectorAll('.nu-chk-row:checked');
        var bar     = document.getElementById('nu-bulk-bar');
        var cnt     = document.getElementById('nu-bulk-count');
        if (!bar) return;
        if (checked.length > 0) {
            bar.style.display = 'flex';
            cnt.textContent   = _spf(__('%d selected', 'peakmaps'), checked.length);
        } else {
            bar.style.display = 'none';
        }
    }

    window.nuBulkClear = function() {
        document.querySelectorAll('.nu-chk-row,.nu-chk-all,#nu-chk-all').forEach(function(c){ c.checked = false; });
        nuUpdateBulkBar();
    };

    window.nuBulkApply = function() {
        var action = document.getElementById('nu-bulk-action').value;
        var value  = document.getElementById('nu-bulk-value').value.trim();
        var ids    = Array.from(document.querySelectorAll('.nu-chk-row:checked')).map(function(c){ return c.value; });

        if (!action)      { alert(__('Choose an action from the dropdown', 'peakmaps')); return; }
        if (!ids.length)  { alert(__('No peaks selected', 'peakmaps')); return; }
        if (action.startsWith('set_') && action !== 'set_delete' && !value) {
            alert(__('Enter a value (municipality or county name)', 'peakmaps')); return;
        }
        if (action === 'delete') {
            if (!confirm(_spf(__('Delete %d peaks? This cannot be undone.', 'peakmaps'), ids.length))) return;
        }
        if (action === 'copy') {
            var copyMsg = ids.length === 1
                ? _spf(__('Copy %d peak?', 'peakmaps'), ids.length)
                : _spf(__('Copy %d peaks?', 'peakmaps'), ids.length);
            if (!confirm(copyMsg)) return;
        }

        var statusEl = document.getElementById('nu-bulk-count');
        if (statusEl) statusEl.textContent = __('Updating…', 'peakmaps');

        $.ajax({
            type: 'POST', url: ajaxUrl,
            timeout: 60000,
            data: {
                action:      'peakmaps_bulk_action',
                bulk_action: action,
                ids_json:    JSON.stringify(ids),
                value:       value,
                _wpnonce:    nonce
            },
            success: function(r) {
                if (!r.success) { alert(__('Error: ', 'peakmaps') + (r.data || 'ukjent')); nuUpdateBulkBar(); return; }
                nuBulkClear();
                nuLoadList(0);
            },
            error: function(xhr, status, err) {
                alert(__('Error (', 'peakmaps') + status + '): ' + err + (xhr.responseText ? '\n' + xhr.responseText.substring(0,200) : ''));
                nuUpdateBulkBar();
            }
        });
    };

    // Bulk action value-felt: vis/skjul basert på handling
    $(document).on('change', '#nu-bulk-action', function() {
        var needsVal = this.value.startsWith('set_');
        var inp = document.getElementById('nu-bulk-value');
        if (inp) inp.style.display = needsVal ? 'block' : 'none';
    });

    // Merk alle / ingen
    $(document).on('change', '#nu-chk-all', function() {
        var checked = this.checked;
        document.querySelectorAll('.nu-chk-row').forEach(function(c){ c.checked = checked; });
        nuUpdateBulkBar();
    });

    // Enkelt-avkryssing
    $(document).on('change', '.nu-chk-row', function() {
        var all   = document.querySelectorAll('.nu-chk-row').length;
        var check = document.querySelectorAll('.nu-chk-row:checked').length;
        var allCb = document.getElementById('nu-chk-all');
        if (allCb) allCb.indeterminate = check > 0 && check < all;
        if (allCb) allCb.checked = check === all && all > 0;
        nuUpdateBulkBar();
    });

    // Generelt hurtigsøk — debounced
    var _nuSearchTimer = null;
    document.addEventListener('input', function(e){
        if (!e.target || e.target.id !== 'nu-quick-search') return;
        var val = e.target.value;
        clearTimeout(_nuSearchTimer);
        _nuSearchTimer = setTimeout(function(){
            window.nuColFilters.q = val.trim();
            nuUpdateActiveFilterUI();
            nuLoadList(0);
        }, 300);
    });

    $(function(){
        if (document.getElementById('nu-list-wrap')) {
            nuLoadList(0);
            initColPicker();
        }
    });

}(jQuery));
