/* PeakMaps — Gutenberg-blokk for [peakmaps_table] */
(function () {
    var blocks     = wp.blocks;
    var el         = wp.element.createElement;
    var Fragment   = wp.element.Fragment;
    var useState   = wp.element.useState;
    var useEffect  = wp.element.useEffect;
    var editor     = wp.blockEditor;
    var components = wp.components;
    var i18n       = wp.i18n;
    var __         = wp.i18n.__;

    var registerBlockType    = blocks.registerBlockType;
    var InspectorControls    = editor.InspectorControls;
    var useBlockProps        = editor.useBlockProps;
    var PanelBody            = components.PanelBody;
    var TextControl          = components.TextControl;
    var SelectControl        = components.SelectControl;
    var ComboboxControl      = components.ComboboxControl;
    var ToggleControl        = components.ToggleControl;
    var CheckboxControl      = components.CheckboxControl;
    var Placeholder          = components.Placeholder;
    var ServerSideRender     = wp.serverSideRender
                               ? wp.serverSideRender.default || wp.serverSideRender
                               : null;

    /* Søkbar nedtrekksliste: ComboboxControl når tilgjengelig, ellers SelectControl. */
    function nuSearchSelect(o) {
        var opts = (o.options || []).filter(function (op) {
            return op && op.value != null && op.label != null
                && String(op.value) !== '' && String(op.value) !== '0';
        }).map(function (op) {
            return { value: String(op.value), label: String(op.label) };
        });
        if (ComboboxControl) {
            // ComboboxControl krasjer i flere WP-versjoner om value ikke finnes i options.
            // Send null når den lagrede verdien ikke er i listen (fri-tekst-feltet viser den uansett).
            var inList = o.value && opts.some(function (op) { return op.value === o.value; });
            return el(ComboboxControl, {
                label:       o.label,
                value:       inList ? o.value : null,
                options:     opts,
                placeholder: o.placeholder,
                help:        o.help,
                allowReset:  true,
                onChange:    function (v) { o.onChange(v == null ? '' : v); }
            });
        }
        return el(SelectControl, {
            label:    o.label,
            value:    o.value,
            options:  [{ value: '', label: o.placeholder }].concat(opts),
            help:     o.help,
            onChange: function (v) { o.onChange(v); }
        });
    }

    var KOLONNER = [
        { value: 'name',     label: __('Name', 'peakmaps') },
        { value: 'hoyde',    label: __('Height (text)', 'peakmaps') },
        { value: 'hoyde_m',  label: __('Height (number)', 'peakmaps') },
        { value: 'lengde',   label: __('Length', 'peakmaps') },
        { value: 'stigning', label: __('Ascent', 'peakmaps') },
        { value: 'kommune',  label: __('Municipality', 'peakmaps') },
        { value: 'fylke',    label: __('County', 'peakmaps') },
        { value: 'besokt',   label: __('Visited', 'peakmaps') },
        { value: 'id',       label: 'ID (slug)' },
        { value: 'posisjon', label: __('Position (UTM)', 'peakmaps') },
        { value: 'gpx',      label: __('GPX track (download)', 'peakmaps') },
        // Off by default: the Name column already links to the same URL, so this only adds a
        // second, duplicate link. Available for anyone who wants an explicit "Read more" column.
        { value: 'lenke',    label: __('Read more (link)', 'peakmaps') },
    ];

    var KNOWN_SHORTCODE_KEYS = ['kommune','fylke','min_hoyde','max_hoyde','kolonner','sorter','retning','grense','filtre','row_numbers'];

    // This block's own stored attribute names (Norwegian, unchanged since this block was
    // first built) are shown below as their current public (English) shortcode attribute
    // names — display only; the actual rendering (PHP render_callback) does this same
    // translation for the shortcode string it actually runs.
    function buildShortcode(a) {
        var parts = ['[peakmaps_table'];
        if (a.kommune)                        parts.push('municipality="'    + a.kommune + '"');
        if (a.fylke)                          parts.push('county="'      + a.fylke + '"');
        if (a.min_hoyde !== '')               parts.push('min_elevation="'  + a.min_hoyde + '"');
        if (a.max_hoyde !== '')               parts.push('max_elevation="'  + a.max_hoyde + '"');
        // Any attribute an add-on registers (e.g. PeakMaps Pro's ex1–ex5) shows up here too,
        // without this file needing to know its name in advance.
        Object.keys(a).forEach(function(k){
            if (KNOWN_SHORTCODE_KEYS.indexOf(k) === -1 && a[k]) {
                parts.push(k + '="' + a[k] + '"');
            }
        });
        if (a.kolonner)                       parts.push('columns="'   + a.kolonner + '"');
        if (a.sorter && a.sorter !== 'hoyde_m') parts.push('sort="'  + a.sorter + '"');
        if (a.retning && a.retning !== 'desc')  parts.push('order="'  + a.retning + '"');
        if (a.grense && a.grense !== 100)       parts.push('limit="'   + a.grense + '"');
        if (a.filtre) parts.push('filters="' + a.filtre + '"');
        if (a.row_numbers)                    parts.push('row_numbers="yes"');
        return parts.join(' ') + ']';
    }

    registerBlockType('nu/topper', {
        title:       __('PeakMaps Peaks', 'peakmaps'),
        description: __('Show a filtered overview of peaks from the database.', 'peakmaps'),
        icon:        'location-alt',
        category:    'widgets',
        keywords:    ['peakmaps', __('peak','peakmaps'), __('mountain','peakmaps'), __('table','peakmaps')],

        attributes: {
            kommune:    { type: 'string',  default: '' },
            fylke:      { type: 'string',  default: '' },
            min_hoyde:  { type: 'string',  default: '' },
            max_hoyde:  { type: 'string',  default: '' },
            // Må være identisk med defaulten i includes/blocks/nu_topper_block.php.
            kolonner:   { type: 'string',  default: 'name,hoyde,kommune,fylke,besokt,gpx' },
            sorter:     { type: 'string',  default: 'hoyde_m' },
            retning:    { type: 'string',  default: 'desc' },
            grense:     { type: 'number',  default: 100 },
            filtre:     { type: 'string',  default: '' },
            row_numbers: { type: 'boolean', default: false },
        },

        edit: function (props) {
            var attributes  = props.attributes;
            var setAttributes = props.setAttributes;
            var blockProps  = useBlockProps({ className: 'nu-topper-block-wrap' });
            var kolArr      = attributes.kolonner ? attributes.kolonner.split(',').map(function(s){ return s.trim(); }) : [];

            // Hent kommune-/fylkeliste én gang (for de søkbare feltene)
            var ks = useState([]); var kommuner = ks[0], setKommuner = ks[1];
            var fs = useState([]); var fylker   = fs[0], setFylker   = fs[1];
            useEffect(function () {
                wp.apiFetch({ path: '/peakmaps/v1/filter-options' })
                    .then(function (d) { setKommuner(d.kommuner || []); setFylker(d.fylker || []); })
                    .catch(function () {});
            }, []);

            function toggleKol(val) {
                var arr = attributes.kolonner
                    ? attributes.kolonner.split(',').map(function(s){ return s.trim(); })
                    : [];
                if (arr.indexOf(val) >= 0) {
                    arr = arr.filter(function(c){ return c !== val; });
                } else {
                    arr.push(val);
                }
                setAttributes({ kolonner: arr.join(',') });
            }

            // Enkel placeholder — ingen ServerSideRender (for treg)
            var filterSummary = [
                attributes.kommune   && __('Municipality: ', 'peakmaps')   + attributes.kommune,
                attributes.fylke     && __('County: ', 'peakmaps')     + attributes.fylke,
                attributes.min_hoyde && __('Min: ', 'peakmaps')       + attributes.min_hoyde + ' m',
                attributes.max_hoyde && __('Max: ', 'peakmaps')      + attributes.max_hoyde + ' m',
            ].filter(Boolean).join(' · ');

            var preview = el('div', {
                style: { padding:'16px 20px', background:'#f0f7f3',
                         border:'2px dashed #2d6a4f', borderRadius:'6px',
                         fontFamily:'system-ui, sans-serif' }
            },
                el('strong', { style: { color:'#1b4332', fontSize:'15px' } }, '📋 ' + __('Peak overview', 'peakmaps')),
                filterSummary
                    ? el('p', { style: { margin:'6px 0 0', fontSize:'13px', color:'#2d6a4f' } }, filterSummary)
                    : el('p', { style: { margin:'6px 0 0', fontSize:'13px', color:'#888' } },
                        __('All peaks — set filters in the side panel', 'peakmaps')),
                el('p', { style: { margin:'4px 0 0', fontSize:'11px', color:'#aaa' } },
                    __('The table is shown on the front end', 'peakmaps'))
            );

            return el(Fragment, null,

                /* ── Sidebar-innstillinger ── */
                el(InspectorControls, null,

                    el(PanelBody, { title: __('Filter', 'peakmaps'), initialOpen: true },

                        nuSearchSelect({
                            label: __('Municipality', 'peakmaps'),
                            value: attributes.kommune,
                            options: kommuner.map(function(k){ return { value:k, label:k }; }),
                            placeholder: __('— All municipalities —', 'peakmaps'),
                            onChange: function(v){ setAttributes({ kommune: v }); }
                        }),

                        el(TextControl, {
                            label: __('Several municipalities (comma-separated)', 'peakmaps'),
                            value: attributes.kommune,
                            placeholder: 'Bergen, Voss, …',
                            help: __('Overrides the dropdown above for several municipalities.', 'peakmaps'),
                            onChange: function(v){ setAttributes({ kommune: v }); }
                        }),

                        nuSearchSelect({
                            label: __('County', 'peakmaps'),
                            value: attributes.fylke,
                            options: fylker.map(function(f){ return { value:f, label:f }; }),
                            placeholder: __('— All counties —', 'peakmaps'),
                            onChange: function(v){ setAttributes({ fylke: v }); }
                        }),

                        el(TextControl, {
                            label: __('Several counties (comma-separated)', 'peakmaps'),
                            value: attributes.fylke,
                            placeholder: 'Vestland, Rogaland, …',
                            help: __('Overrides the dropdown above for several counties.', 'peakmaps'),
                            onChange: function(v){ setAttributes({ fylke: v }); }
                        }),

                        el('div', { style: { display:'flex', gap:'12px' } },
                            el('div', { style: { flex:1 } },
                                el(TextControl, {
                                    label: __('Min. height (m)', 'peakmaps'),
                                    type: 'number',
                                    value: attributes.min_hoyde,
                                    placeholder: '1000',
                                    onChange: function(v){ setAttributes({ min_hoyde: v }); }
                                })
                            ),
                            el('div', { style: { flex:1 } },
                                el(TextControl, {
                                    label: __('Max. height (m)', 'peakmaps'),
                                    type: 'number',
                                    value: attributes.max_hoyde,
                                    placeholder: '2500',
                                    onChange: function(v){ setAttributes({ max_hoyde: v }); }
                                })
                            )
                        ),

                        el('p', { style: { fontSize:'11px', color:'#757575', margin:'14px 0 4px', fontWeight:600 } },
                            __('Extra fields (Pro)', 'peakmaps')
                        ),
                        // Add-ons (e.g. PeakMaps Pro, for its ex1–ex5 filters) can render their own
                        // controls here without this file needing to know about them — they just
                        // define window.peakmapsProTopperFilterControls(el, attributes, setAttributes).
                        (typeof window.peakmapsProTopperFilterControls === 'function')
                            ? window.peakmapsProTopperFilterControls(el, attributes, setAttributes)
                            : el('p', { style: { fontSize:'12px', color:'#757575' } },
                                  __('Requires PeakMaps Pro.', 'peakmaps')),

                    ),

                    el(PanelBody, { title: __('Columns', 'peakmaps'), initialOpen: false },
                        el('p', { style: { fontSize:'12px', color:'#757575', marginTop:0 } },
                            __('Check which columns to show in the table.', 'peakmaps')
                        ),
                        KOLONNER.map(function(col) {
                            return el(CheckboxControl, {
                                key:     col.value,
                                label:   col.label,
                                checked: kolArr.indexOf(col.value) >= 0,
                                onChange: function(){ toggleKol(col.value); }
                            });
                        })
                    ),

                    el(PanelBody, { title: __('Sorting and display', 'peakmaps'), initialOpen: false },

                        el(SelectControl, {
                            label: __('Sort by', 'peakmaps'),
                            value: attributes.sorter,
                            options: [
                                { value: 'hoyde_m', label: __('Height', 'peakmaps') },
                                { value: 'name',    label: __(__('Name A–Å', 'peakmaps'), 'peakmaps') },
                                { value: 'kommune', label: __('Municipality', 'peakmaps') },
                                { value: 'fylke',   label: __('County', 'peakmaps') },
                                { value: 'lengde_m',   label: __('Length', 'peakmaps') },
                                { value: 'stigning_m', label: __('Ascent', 'peakmaps') },
                            ],
                            onChange: function(v){ setAttributes({ sorter: v }); }
                        }),

                        el(SelectControl, {
                            label: __('Sort direction', 'peakmaps'),
                            value: attributes.retning,
                            options: [
                                { value: 'desc', label: __('Highest / latest first', 'peakmaps') },
                                { value: 'asc',  label: __('Lowest / earliest first', 'peakmaps') },
                            ],
                            onChange: function(v){ setAttributes({ retning: v }); }
                        }),

                        el(TextControl, {
                            label: __('Max. number of peaks', 'peakmaps'),
                            type:  'number',
                            value: String(attributes.grense),
                            help:  __('Peaks per page (1–1000)', 'peakmaps'),
                            onChange: function(v){ setAttributes({ grense: parseInt(v, 10) || 100 }); }
                        }),

                        el('div', { style: { margin: '8px 0 4px' } },
                            el('p', { style: { fontSize:'11px', color:'#757575', margin:'0 0 4px', fontWeight:600 } },
                                __('Which fields to show in the filter row', 'peakmaps')
                            ),
                            el('p', { style: { fontSize:'11px', color:'#757575', margin:'0 0 8px' } },
                                __('The filter row itself only appears once at least one field below is checked.', 'peakmaps')
                            ),
                            ['sok','kommune','fylke','hoyde','lengde'].map(function(fieldKey) {
                                var fieldLabels = {
                                    sok:     __('Search', 'peakmaps'),
                                    kommune: __('Municipality', 'peakmaps'),
                                    fylke:   __('County', 'peakmaps'),
                                    hoyde:   __('Min./max. height', 'peakmaps'),
                                    lengde:  __('Min./max. length', 'peakmaps'),
                                };
                                var current = (attributes.filtre || '').split(',').map(function(s){return s.trim();}).filter(Boolean);
                                return el(CheckboxControl, {
                                    key: fieldKey,
                                    label: fieldLabels[fieldKey],
                                    checked: current.indexOf(fieldKey) !== -1,
                                    onChange: function(checked) {
                                        var next = current.filter(function(k){ return k !== fieldKey; });
                                        if (checked) next.push(fieldKey);
                                        setAttributes({ filtre: next.join(',') });
                                    }
                                });
                            }),
                            // Add-ons (e.g. PeakMaps Pro, for its ex1–ex5 fields) can add their own
                            // checkboxes to this same "which fields" list — they just define
                            // window.peakmapsProTopperFieldCheckboxes(el, attributes, setAttributes, CheckboxControl).
                            (typeof window.peakmapsProTopperFieldCheckboxes === 'function')
                                ? window.peakmapsProTopperFieldCheckboxes(el, attributes, setAttributes, CheckboxControl)
                                : null
                        ),

                        el(ToggleControl, {
                            label:   __('Show row numbers', 'peakmaps'),
                            help:    __('Continuous numbering on the far left, regardless of sorting', 'peakmaps'),
                            checked: !!attributes.row_numbers,
                            onChange: function(v){ setAttributes({ row_numbers: !!v }); }
                        })
                    ),

                    el(PanelBody, { title: __('Shortcode (generated)', 'peakmaps'), initialOpen: false },
                        el('p', { style:{ fontSize:'12px', color:'#757575', marginTop:0 } },
                            __('Used automatically — you do not need to copy this.', 'peakmaps')
                        ),
                        el('code', {
                            style:{ display:'block', padding:'8px', background:'#f6f7f7',
                                    borderRadius:'3px', fontSize:'11px', wordBreak:'break-all' }
                        }, buildShortcode(attributes))
                    )
                ),

                /* ── Editor-forhåndsvisning ── */
                el('div', blockProps, preview)
            );
        },

        save: function () {
            return null; // PHP render_callback handterer frontend-rendering
        }
    });

}());
