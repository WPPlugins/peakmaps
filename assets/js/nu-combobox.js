/**
 * NUCombobox — a lightweight, dependency-free searchable dropdown.
 *
 * It *enhances* a native <select>: the original element stays in the DOM
 * (kept visually hidden) so its value, form submission and existing change
 * handlers keep working untouched. Picking an option sets select.value and
 * dispatches a bubbling "change" event.
 *
 * Usage:
 *   - Auto:   add  data-nu-combobox  to a <select>; enhanced on DOM ready.
 *   - Manual: NUCombobox.enhance(selectElement)  // for dynamically built selects
 */
(function () {
    'use strict';
    if (window.NUCombobox) { return; }

    var __ = (window.wp && wp.i18n && wp.i18n.__)
        ? function (s) { return wp.i18n.__(s, 'peakmaps'); }
        : function (s) { return s; };

    function injectCSS() {
        if (document.getElementById('nu-combobox-css')) { return; }
        var css =
            '.nu-combobox{position:relative;display:inline-block;min-width:160px;max-width:100%;vertical-align:middle}' +
            '.nu-combobox-native{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}' +
            '.nu-combobox-input{width:100%;box-sizing:border-box;padding:5px 26px 5px 9px;border:1px solid #c3c4c7;border-radius:4px;font-size:13px;line-height:1.4;background:#fff;cursor:text}' +
            '.nu-combobox-input:focus{outline:none;border-color:#2d6a4f;box-shadow:0 0 0 1px #2d6a4f}' +
            '.nu-combobox::after{content:"";position:absolute;right:10px;top:50%;width:0;height:0;margin-top:-2px;border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid #888;pointer-events:none}' +
            '.nu-combobox-list{position:absolute;z-index:100001;left:0;right:0;top:calc(100% + 3px);max-height:260px;overflow-y:auto;background:#fff;border:1px solid #c3c4c7;border-radius:4px;box-shadow:0 6px 20px rgba(0,0,0,.14);padding:4px 0;margin:0}' +
            '.nu-combobox-opt{padding:6px 11px;font-size:13px;line-height:1.4;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
            '.nu-combobox-opt.is-active,.nu-combobox-opt:hover{background:#2d6a4f;color:#fff}' +
            '.nu-combobox-opt.is-selected{font-weight:600}' +
            '.nu-combobox-empty{padding:7px 11px;font-size:13px;color:#888}' +
            '.nu-filter-pop .nu-combobox{display:block;width:100%}' +
            '.nu-filter-pop .nu-combobox-input{margin-bottom:0;height:auto}';
        var el = document.createElement('style');
        el.id = 'nu-combobox-css';
        el.textContent = css;
        (document.head || document.documentElement).appendChild(el);
    }

    function labelOf(opt) {
        return (opt.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function enhance(select, opts) {
        if (!select || select.tagName !== 'SELECT' || select.__nuCombo) { return null; }
        opts = opts || {};
        var openOnFocus = (opts.openOnFocus !== false); // default: open list on focus
        select.__nuCombo = true;
        injectCSS();

        var options = Array.prototype.map.call(select.options, function (o) {
            return { value: o.value, label: labelOf(o) };
        });

        var wrap = document.createElement('div');
        wrap.className = 'nu-combobox';

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'nu-combobox-input';
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');

        var list = document.createElement('div');
        list.className = 'nu-combobox-list';
        list.setAttribute('role', 'listbox');
        list.style.display = 'none';

        // Put the wrapper where the select sits, then move the select inside it (hidden).
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(input);
        wrap.appendChild(list);
        wrap.appendChild(select);
        select.classList.add('nu-combobox-native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        var filtered = options.slice();
        var activeIndex = -1;

        function currentLabel() {
            for (var i = 0; i < options.length; i++) {
                if (options[i].value === select.value) { return options[i].label; }
            }
            return '';
        }
        function syncInput() { input.value = currentLabel(); }

        function render(query) {
            var q = (query || '').trim().toLowerCase();
            filtered = q
                ? options.filter(function (o) { return o.label.toLowerCase().indexOf(q) !== -1; })
                : options.slice();
            list.innerHTML = '';
            if (!filtered.length) {
                var none = document.createElement('div');
                none.className = 'nu-combobox-empty';
                none.textContent = __('No matches');
                list.appendChild(none);
                return;
            }
            filtered.forEach(function (o, i) {
                var item = document.createElement('div');
                var cls = 'nu-combobox-opt';
                if (o.value === select.value) { cls += ' is-selected'; }
                if (i === activeIndex) { cls += ' is-active'; }
                item.className = cls;
                item.setAttribute('role', 'option');
                item.textContent = o.label;
                item.addEventListener('mousedown', function (e) {
                    e.preventDefault();   // keep focus on the input, beat the blur handler
                    choose(o);
                });
                list.appendChild(item);
            });
        }

        function isOpen() { return list.style.display !== 'none'; }

        function open(showAll) {
            list.style.display = '';
            input.setAttribute('aria-expanded', 'true');
            render(showAll ? '' : input.value);
            var sel = list.querySelector('.is-selected') || list.children[activeIndex];
            if (sel && sel.scrollIntoView) { sel.scrollIntoView({ block: 'nearest' }); }
        }
        function close() {
            list.style.display = 'none';
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }
        function scrollActive() {
            var el = list.children[activeIndex];
            if (el && el.scrollIntoView) { el.scrollIntoView({ block: 'nearest' }); }
        }
        function choose(o) {
            if (select.value !== o.value) {
                select.value = o.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            input.value = o.label;
            close();
            if (typeof opts.onChoose === 'function') { opts.onChoose(o); }
        }

        syncInput();

        input.addEventListener('focus', function () { input.select(); if (openOnFocus) { open(true); } });
        input.addEventListener('click', function () { if (!isOpen()) { open(true); } });
        input.addEventListener('input', function () {
            activeIndex = -1;
            if (!isOpen()) { open(false); } else { render(input.value); }
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen()) { open(false); }
                activeIndex = Math.min(activeIndex + 1, filtered.length - 1);
                render(input.value); scrollActive();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen()) { open(false); return; }
                activeIndex = Math.max(activeIndex - 1, 0);
                render(input.value); scrollActive();
            } else if (e.key === 'Enter') {
                if (isOpen() && filtered.length) {
                    e.preventDefault();
                    e.stopPropagation();   // let a 2nd Enter reach an outer "apply" handler
                    choose(filtered[activeIndex >= 0 ? activeIndex : 0]);
                }
            } else if (e.key === 'Escape') {
                if (isOpen()) { e.preventDefault(); e.stopPropagation(); close(); syncInput(); }
            }
        });
        input.addEventListener('blur', function () {
            setTimeout(function () {
                if (wrap.contains(document.activeElement)) { return; }
                close();
                // Revert to the current selection if the typed text isn't an exact option.
                var typed = input.value.trim().toLowerCase();
                var match = options.filter(function (o) { return o.label.toLowerCase() === typed; })[0];
                if (!match) { syncInput(); }
            }, 130);
        });

        // Outside-click closes the list; self-removes once the widget is gone from the DOM.
        function onDocClick(e) {
            if (!document.body.contains(wrap)) { document.removeEventListener('click', onDocClick); return; }
            if (!wrap.contains(e.target)) { close(); }
        }
        document.addEventListener('click', onDocClick);

        // Reflect external/programmatic value changes when not actively editing.
        select.addEventListener('change', function () {
            if (document.activeElement !== input) { syncInput(); }
        });

        return { wrap: wrap, input: input };
    }

    function autoEnhance(root) {
        var nodes = (root || document).querySelectorAll('select[data-nu-combobox]');
        Array.prototype.forEach.call(nodes, function (s) { enhance(s); });
    }

    window.NUCombobox = { enhance: enhance, autoEnhance: autoEnhance };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { autoEnhance(); });
    } else {
        autoEnhance();
    }
})();
