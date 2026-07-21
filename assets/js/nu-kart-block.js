/* PeakMaps — Gutenberg-blokk med innebygde filter og kartinnstillinger */
(function () {
    var b  = wp.blocks;
    var el = wp.element.createElement;
    var F  = wp.element.Fragment;
    var u  = wp.element.useState;
    var ue = wp.element.useEffect;
    var um = wp.element.useMemo;
    var IC = wp.blockEditor.InspectorControls;
    var BP = wp.blockEditor.useBlockProps;
    var PB = wp.components.PanelBody;
    var TC = wp.components.TextControl;
    var SC = wp.components.SelectControl;
    var CC = wp.components.ComboboxControl;
    var TG = wp.components.ToggleControl;
    var PH = wp.components.Placeholder;
    var Sp = wp.components.Spinner;
    var __ = wp.i18n.__;

    /* Søkbar nedtrekksliste: ComboboxControl (skrivbar/filtrerbar) når tilgjengelig,
       ellers en vanlig SelectControl med tom-rad som reserveløsning.
       o = { label, value, options:[{value,label}] (uten tom-rad), placeholder, help, onChange } */
    function nuSearchSelect(o) {
        var opts = (o.options || []).filter(function (op) {
            return op && op.value != null && op.label != null
                && String(op.value) !== '' && String(op.value) !== '0';
        }).map(function (op) {
            return { value: String(op.value), label: String(op.label) };
        });
        if (CC) {
            // ComboboxControl krasjer i flere WP-versjoner om value ikke finnes i options.
            // Send null når den lagrede verdien ikke er i listen (fri-tekst-feltet viser den uansett).
            var inList = o.value && opts.some(function (op) { return op.value === o.value; });
            return el(CC, {
                label:       o.label,
                value:       inList ? o.value : null,
                options:     opts,
                placeholder: o.placeholder,
                help:        o.help,
                allowReset:  true,
                onChange:    function (v) { o.onChange(v == null ? '' : v); }
            });
        }
        return el(SC, {
            label:    o.label,
            value:    o.value,
            options:  [{ value: '', label: o.placeholder }].concat(opts),
            help:     o.help,
            onChange: function (v) { o.onChange(v); }
        });
    }

    // All attributes this free plugin itself defines for the map block. Anything an
    // add-on (e.g. PeakMaps Pro) registers on top of this (via the blocks.registerBlockType
    // JS filter, mirroring peakmaps_map_block_attributes on the PHP side) shows up as an
    // extra key in `a` below and is handled generically, without this file needing to
    // know its name in advance.
    var KNOWN_MAP_ATTRS = ['kommune','fylke','min_hoyde','max_hoyde','besokt','loc',
        'width','height','zoom','line_color','line_width','cluster_mode',
        'show_cluster_btn','show_ruter','show_punkter','graph','fullscreen'];

    function nuExtraFilterKeys(a) {
        return Object.keys(a).filter(function(k){ return KNOWN_MAP_ATTRS.indexOf(k) === -1; });
    }

    b.registerBlockType('nu/kart', {
        title:       __('PeakMaps Map', 'peakmaps'),
        description: __('Map with peaks from the database — filters and settings built in.', 'peakmaps'),
        icon:        'location',
        category:    'widgets',
        keywords:    ['peakmaps', __('map','peakmaps'), __('peak','peakmaps'), __('mountain','peakmaps'), 'gpx'],

        attributes: {
            kommune:      { type:'string',  default:'' },
            fylke:        { type:'string',  default:'' },
            min_hoyde:    { type:'string',  default:'' },
            max_hoyde:    { type:'string',  default:'' },
            besokt:       { type:'string',  default:'' },
            loc:          { type:'string',  default:'' },
            width:        { type:'string',  default:'' },
            height:       { type:'string',  default:'' },
            zoom:         { type:'string',  default:'' },
            line_color:   { type:'string',  default:'#d93025' },
            line_width:   { type:'number',  default:3 },
            cluster_mode:     { type:'boolean', default:true },
        show_cluster_btn: { type:'boolean', default:true },
            show_ruter:   { type:'boolean', default:true },
            show_punkter: { type:'boolean', default:true },
            graph:        { type:'boolean', default:false },
            fullscreen:   { type:'boolean', default:true },
        },

        edit: function(props) {
            var a  = props.attributes;
            var sa = props.setAttributes;
            var bp = BP();

            // Globale lister (én gang)
            var ks = u([]); var kommuner = ks[0]; var setKommuner = ks[1];
            var fs = u([]); var fylker   = fs[0]; var setFylker   = fs[1];
            var gl = u(true);var globLoad = gl[0]; var setGlobLoad = gl[1];

            // Matchande topper (debounced)
            var ps = u([]); var peaks    = ps[0]; var setPeaks    = ps[1];
            var pl = u(false); var peakLoad = pl[0]; var setPeakLoad = pl[1];

            // Hent kommuner/fylke én gang
            ue(function(){
                wp.apiFetch({ path: '/peakmaps/v1/filter-options' })
                    .then(function(d){
                        setKommuner(d.kommuner || []);
                        setFylker(d.fylker   || []);
                        setGlobLoad(false);
                    })
                    .catch(function(){ setGlobLoad(false); });
            }, []);

            // Hent matchande topper — 350ms debounce, bare om minst ett filter er sett
            var extraKeys    = nuExtraFilterKeys(a);
            var filterDepsKey = JSON.stringify(
                [a.kommune, a.fylke, a.min_hoyde, a.max_hoyde, a.besokt]
                    .concat(extraKeys.sort().map(function(k){ return a[k]; }))
            );
            ue(function(){
                var hasAnyFilter = !!(a.kommune || a.fylke || a.min_hoyde || a.max_hoyde || a.besokt
                    || extraKeys.some(function(k){ return !!a[k]; }));
                if (!hasAnyFilter) {
                    setPeaks([]);
                    setPeakLoad(false);
                    return;
                }
                var cancelled = false;
                setPeakLoad(true);
                var timer = setTimeout(function(){
                    var p = [];
                    if (a.kommune)   p.push('kommune='   + encodeURIComponent(a.kommune));
                    if (a.fylke)     p.push('fylke='     + encodeURIComponent(a.fylke));
                    if (a.min_hoyde) p.push('min_hoyde=' + encodeURIComponent(a.min_hoyde));
                    if (a.max_hoyde) p.push('max_hoyde=' + encodeURIComponent(a.max_hoyde));
                    if (a.besokt)    p.push('besokt='    + encodeURIComponent(a.besokt));
                    // Add-ons' own filter attributes (e.g. PeakMaps Pro's custom fields) are
                    // forwarded here automatically, whatever they're named.
                    extraKeys.forEach(function(k){
                        if (a[k]) p.push(k + '=' + encodeURIComponent(a[k]));
                    });
                    var path = '/peakmaps/v1/peaks?' + p.join('&');
                    wp.apiFetch({ path: path })
                        .then(function(d){ if (!cancelled) { setPeaks(d||[]); setPeakLoad(false); } })
                        .catch(function(){  if (!cancelled) { setPeaks([]);    setPeakLoad(false); } });
                }, 350);
                return function(){ cancelled = true; clearTimeout(timer); };
            }, [filterDepsKey]);

            // Dropdown-opsjoner
            var komOpts = [{value:'',label:__('— All municipalities —', 'peakmaps')}]
                .concat(kommuner.map(function(k){ return {value:k,label:k}; }));
            var fylOpts = [{value:'',label:__('— All counties —', 'peakmaps')}]
                .concat(fylker.map(function(f){ return {value:f,label:f}; }));
            var locOpts = [{value:'',label:__('— No centering —', 'peakmaps')}]
                .concat(peaks.map(function(p){
                    return { value: p.slug,
                             label: p.name + (p.hoyde_tekst ? ' — '+p.hoyde_tekst : '') };
                }));

            // Sjekk om valt loc framleis finst i peaks-lista (uten sa-kall i useEffect)
            var hasAnyFilter = !!(a.kommune || a.fylke || a.min_hoyde || a.max_hoyde || a.besokt
                || extraKeys.some(function(k){ return !!a[k]; }));
            var locValid = !a.loc || peaks.some(function(p){ return p.slug === a.loc; });
            var locValue = (a.loc && locValid) ? a.loc : '';

            var besoktTxt = a.besokt === 'ja' ? __('Visited only', 'peakmaps')
                          : a.besokt === 'nei' ? __('Not visited only', 'peakmaps') : '';
            // Lets an add-on (e.g. PeakMaps Pro) supply a friendly display label for one of
            // its own attribute keys in this preview text; falls back to the key itself.
            var exInfo = extraKeys
                .filter(function(k){ return !!a[k]; })
                .map(function(k){
                    var label = ( window.peakmapsProAttributeLabel && window.peakmapsProAttributeLabel(k) ) || k;
                    return label + ': ' + a[k];
                });
            var filterInfo = [
                a.kommune   && __('Municipality: ', 'peakmaps') + a.kommune,
                a.fylke     && __('County: ', 'peakmaps')   + a.fylke,
                a.min_hoyde && __('Min: ', 'peakmaps')     + a.min_hoyde + ' m',
                a.max_hoyde && __('Max: ', 'peakmaps')    + a.max_hoyde + ' m',
                besoktTxt,
            ].concat(exInfo).filter(Boolean).join(' · ');

            var locLabel = locValue
                ? ((peaks.find(function(p){ return p.slug===locValue; })||{}).name || locValue)
                : '';

            var hasFilter = hasAnyFilter;

            var preview = hasFilter
                ? el('div',{style:{
                    padding:'20px', background:'#f0f7f3', border:'2px dashed #2d6a4f',
                    borderRadius:'6px', textAlign:'center', fontFamily:'system-ui,sans-serif'}},
                    el('div',{style:{fontSize:'36px'}},'🗺'),
                    el('p',{style:{margin:'8px 0 4px',fontWeight:600,color:'#1b4332'}},__('PeakMaps map', 'peakmaps')),
                    el('p',{style:{fontSize:'12px',color:'#2d6a4f',margin:'4px 0'}},
                        el('strong', {}, filterInfo ? __('Filter: ', 'peakmaps') : ''),
                        filterInfo || __('All peaks (no filter set)', 'peakmaps')),
                    peakLoad
                        ? el('p',{style:{fontSize:'12px',color:'#aaa',margin:'4px 0'}},__('Loading…', 'peakmaps'))
                        : el('p',{style:{fontSize:'12px',color:'#888',margin:'4px 0'}},
                            peaks.length + __(' peaks', 'peakmaps') + (locLabel ? __(' · Center: ', 'peakmaps')+locLabel : '')),
                    el('p',{style:{fontSize:'11px',color:'#aaa',margin:'8px 0 0'}},
                        (a.height !== '' ? a.height : ((window.nuMapDefaults && window.nuMapDefaults.height) || '500px')) + ' · Zoom ' + (a.zoom !== '' ? a.zoom : ((window.nuMapDefaults && window.nuMapDefaults.zoom) || 7)))
                  )
                : el(PH, {icon:'location', label:__('PeakMaps map', 'peakmaps'),
                    instructions:__('Set filters in the side panel to choose which peaks the map shows.', 'peakmaps')});

            return el(F, null,
                el(IC, null,

                    /* ── Filter ── */
                    el(PB, {title:__('Map filter', 'peakmaps'), initialOpen:true},

                        globLoad
                            ? el('div',{style:{display:'flex',gap:8,padding:'4px 0',alignItems:'center'}},
                                el(Sp), el('span',{style:{fontSize:'13px'}},__('Loading…', 'peakmaps')))
                            : el(F, null,
                                nuSearchSelect({label:__('Municipality', 'peakmaps'), value:a.kommune, options:komOpts.slice(1),
                                    placeholder:__('— All municipalities —', 'peakmaps'),
                                    onChange:function(v){sa({kommune:v, loc:''}); }}),
                                el(TC, {label:__('Several municipalities (comma-separated)', 'peakmaps'), value:a.kommune,
                                    placeholder:__('Bergen, Voss, …', 'peakmaps'),
                                    help:__('Overrides the dropdown above for several municipalities.', 'peakmaps'),
                                    onChange:function(v){sa({kommune:v, loc:''}); }}),
                                nuSearchSelect({label:__('County', 'peakmaps'), value:a.fylke, options:fylOpts.slice(1),
                                    placeholder:__('— All counties —', 'peakmaps'),
                                    onChange:function(v){sa({fylke:v, loc:''}); }})
                              ),

                        el('div',{style:{display:'flex',gap:12}},
                            el('div',{style:{flex:1}},
                                el(TC, {label:__('Min. height (m)', 'peakmaps'), type:'number', value:a.min_hoyde,
                                    placeholder:'500',
                                    onChange:function(v){sa({min_hoyde:v, loc:''}); }})),
                            el('div',{style:{flex:1}},
                                el(TC, {label:__('Max. height (m)', 'peakmaps'), type:'number', value:a.max_hoyde,
                                    placeholder:'2500',
                                    onChange:function(v){sa({max_hoyde:v, loc:''}); }}))
                        ),

                        el(SC, {label:__('Visited peaks', 'peakmaps'), value:a.besokt,
                            options:[{value:'',label:__('All peaks', 'peakmaps')},{value:'ja',label:__('Visited only', 'peakmaps')},{value:'nei',label:__('Not visited only', 'peakmaps')}],
                            onChange:function(v){sa({besokt:v, loc:''}); }}),

                        // Add-ons (e.g. PeakMaps Pro, for its ex1–ex5 filters) can add their own
                        // controls here without this file needing to know about them — they just
                        // define window.peakmapsProKartFilterControls(el, attributes, setAttributes).
                        (typeof window.peakmapsProKartFilterControls === 'function')
                            ? window.peakmapsProKartFilterControls(el, a, sa)
                            : null,

                        el('hr',{style:{margin:'12px 0', borderColor:'#e0e0e0'}}),

                        /* Sentertopp — dynamisk basert på filter */
                        peakLoad
                            ? el('div',{style:{display:'flex',gap:8,alignItems:'center',padding:'4px 0'}},
                                el(Sp), el('span',{style:{fontSize:'13px'}},__('Updating peak list…', 'peakmaps')))
                            : peaks.length === 0
                                ? el('p',{style:{fontSize:'13px',color:'#888',margin:'4px 0'}},
                                    hasAnyFilter ? __('No peaks match the filter.', 'peakmaps') : __('Set a filter to load the center-peak list.', 'peakmaps'))
                                : nuSearchSelect({
                                    label:   __('Center the map on peak', 'peakmaps'),
                                    value:   locValue,
                                    options: locOpts.slice(1),
                                    placeholder: __('— No centering —', 'peakmaps'),
                                    help:    peaks.length + __(' peaks available.', 'peakmaps'),
                                    onChange:function(v){ sa({loc:v}); }
                                  })
                    ),

                    /* ── Kartinnstillinger og visning ── */
                    el(PB, {title:__('Map settings', 'peakmaps'), initialOpen:false},
                        el('div',{style:{display:'flex',gap:12}},
                            el('div',{style:{flex:2}},
                                el(TC, {label:__('Width', 'peakmaps'), value:a.width, placeholder:((window.nuMapDefaults && window.nuMapDefaults.width) || '100%'),
                                    onChange:function(v){sa({width:v}); }})),
                            el('div',{style:{flex:1}},
                                el(TC, {label:__('Height', 'peakmaps'), value:a.height, placeholder:((window.nuMapDefaults && window.nuMapDefaults.height) || '500px'),
                                    onChange:function(v){sa({height:v}); }}))
                        ),
                        el(TC, {label:__('Default zoom (1–18)', 'peakmaps'), type:'number', value:a.zoom,
                            placeholder:String((window.nuMapDefaults && window.nuMapDefaults.zoom) || 7),
                            help:__('Leave blank to use the global default zoom from settings.', 'peakmaps'),
                            onChange:function(v){sa({zoom:v}); }}),
                        el(TC, {label:__('Track colour (hex)', 'peakmaps'), value:a.line_color, placeholder:'#d93025',
                            onChange:function(v){sa({line_color:v}); }}),
                        el(TC, {label:__('Line width (px)', 'peakmaps'), type:'number', value:a.line_width || 3,
                            min:1, max:12,
                            onChange:function(v){sa({line_width: parseInt(v,10) || 3}); }}),
                        el('hr',{style:{margin:'12px 0',borderColor:'#e8e8e8'}}),
                        el(TG, {label:__('Cluster mode', 'peakmaps'), checked:a.cluster_mode,
                            help:__('Group nearby markers', 'peakmaps'),
                            onChange:function(v){sa({cluster_mode:v}); }}),
                        el(TG, {label:__('Cluster button', 'peakmaps'), checked:a.show_cluster_btn,
                            help:__('Show «Show all / Cluster» button', 'peakmaps'),
                            onChange:function(v){sa({show_cluster_btn:v}); }}),
                        el(TG, {label:__('GPX tracks', 'peakmaps'), checked:a.show_ruter,
                            onChange:function(v){sa({show_ruter:v}); }}),
                        el(TG, {label:__('Markers', 'peakmaps'), checked:a.show_punkter,
                            onChange:function(v){sa({show_punkter:v}); }}),
                        el(TG, {label:__('Elevation profile', 'peakmaps'), checked:a.graph,
                            help:__('Shown below the map for the active peak', 'peakmaps'),
                            onChange:function(v){sa({graph:v}); }}),
                        el(TG, {label:__('Fullscreen button', 'peakmaps'), checked:a.fullscreen,
                            onChange:function(v){sa({fullscreen:v}); }})
                    )
                ),

                el('div', bp, preview)
            );
        },

        save: function(){ return null; }
    });

}());
