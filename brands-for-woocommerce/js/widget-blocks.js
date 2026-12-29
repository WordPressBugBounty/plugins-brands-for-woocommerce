(function (wp, data) {
    'use strict';
    if (!data) { return; }
    const { createElement: el, Fragment, useState, useEffect } = wp.element;
    const { __, sprintf } = wp.i18n;
    const editor = wp.blockEditor || wp.editor;
    const ui = wp.components;
    const ssr = wp.serverSideRender || {};
    const ServerSideRender = ssr.ServerSideRender || ssr.default || wp.serverSideRender || ui.ServerSideRender;
    const blocks = {
        'brand-description': [__('BeRocket Product Brands Description', 'brands-for-woocommerce'), 'media-text', 'brb_description'],
        'brands-list': [__('BeRocket Brands List', 'brands-for-woocommerce'), 'screenoptions', 'brb_brands_list'],
        'brands-products': [__('BeRocket Brands Products', 'brands-for-woocommerce'), 'products', 'brb_products_list'],
        'product-brand-info': [__('BeRocket Product Brand Info', 'brands-for-woocommerce'), 'info-outline', 'brb_prod_binfo']
    };
    const labels = {
        asc: __('Ascending', 'brands-for-woocommerce'), desc: __('Descending', 'brands-for-woocommerce'),
        title: __('Product title', 'brands-for-woocommerce'), name: __('Product name', 'brands-for-woocommerce'),
        date: __('Creation date', 'brands-for-woocommerce'), modified: __('Last modified', 'brands-for-woocommerce'),
        rand: __('Random', 'brands-for-woocommerce'), random: __('Random', 'brands-for-woocommerce'),
        alphabet: __('Alphabetical', 'brands-for-woocommerce'), products: __('Product count', 'brands-for-woocommerce'),
        order: __('Brand order', 'brands-for-woocommerce'), slug: __('Slug', 'brands-for-woocommerce'),
        description: __('Description', 'brands-for-woocommerce'), all: __('All brands', 'brands-for-woocommerce'),
        top: __('Top level only', 'brands-for-woocommerce'), children: __('Child brands only', 'brands-for-woocommerce'),
        current_child: __('Children of the current brand', 'brands-for-woocommerce'),
        expand: __('Expanded hierarchy', 'brands-for-woocommerce'), by_click: __('Expand on click', 'brands-for-woocommerce'),
        left: __('Left', 'brands-for-woocommerce'), right: __('Right', 'brands-for-woocommerce'),
        center: __('Center', 'brands-for-woocommerce'), none: __('None', 'brands-for-woocommerce'),
        above: __('Above name', 'brands-for-woocommerce'), under: __('Below name', 'brands-for-woocommerce'),
        cover: __('Cover', 'brands-for-woocommerce'), contain: __('Contain', 'brands-for-woocommerce'),
        fill: __('Fill', 'brands-for-woocommerce')
    };
    const sizes = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

    // Search on demand and resolve saved IDs independently of the current page of results.
    function Picker({ label, ids, change, product, help }) {
        const [search, setSearch] = useState('');
        const [matches, setMatches] = useState([]);
        const [names, setNames] = useState({});
        const [error, setError] = useState(false);
        const base = product ? data.productBase : data.brandBase;
        const path = '/wp/v2/' + base + '?_fields=id,' + (product ? 'title&status=publish' : 'name');
        const toOption = item => ({
            value: String(item.id),
            label: wp.htmlEntities.decodeEntities(product ? item.title.rendered : item.name) + ' (#' + item.id + ')'
        });
        useEffect(() => {
            let active = true;
            const timer = setTimeout(() => {
                const query = /^\d+$/.test(search) ? '&include=' + search : '&search=' + encodeURIComponent(search);
                wp.apiFetch({ path: path + '&per_page=25' + query }).then(items => {
                    if (active) { setMatches(items.map(toOption)); setError(false); }
                }).catch(() => { if (active) { setError(true); setMatches([]); } });
            }, 250);
            return () => { active = false; clearTimeout(timer); };
        }, [path, search]);
        useEffect(() => {
            let active = true;
            const missing = ids.filter(id => !names[id]);
            for (let i = 0; i < missing.length; i += 100) {
                wp.apiFetch({ path: path + '&per_page=100&include=' + missing.slice(i, i + 100).join(',') })
                    .then(items => {
                        if (!active) { return; }
                        const found = {};
                        items.map(toOption).forEach(item => { found[item.value] = item.label; });
                        setNames(old => ({ ...old, ...found }));
                    }).catch(() => { if (active) { setError(true); } });
            }
            return () => { active = false; };
        }, [path, ids.join(',')]);
        function add(value) {
            const id = Number(value);
            if (!Number.isInteger(id) || id < 1 || ids.includes(id)) { return; }
            const item = matches.find(option => Number(option.value) === id);
            if (item) { setNames(old => ({ ...old, [id]: item.label })); }
            change(ids.concat(id));
            setSearch('');
        }
        const options = matches.filter(item => !ids.includes(Number(item.value)));
        const input = ui.ComboboxControl
            ? el(ui.ComboboxControl, { ...sizes, label, value: null, options, onChange: add, onFilterValueChange: setSearch,
                placeholder: __('Search by name or ID', 'brands-for-woocommerce'), help })
            : el(ui.TextControl, { label, help, value: search, type: 'number', min: 1, onChange: setSearch,
                placeholder: __('Type an ID and press Enter', 'brands-for-woocommerce'),
                onKeyDown: event => {
                    if (event.key === 'Enter') { event.preventDefault(); add(search); }
                } });
        return el('div', { className: 'br-brands-picker' }, input,
            error && el('p', { role: 'alert' }, __('Could not load choices. Try searching again.', 'brands-for-woocommerce')),
            ids.map(id => {
                const name = names[id] || sprintf(__('Unavailable (#%d)', 'brands-for-woocommerce'), id);
                return el('div', { className: 'br-brands-choice', key: id }, el('span', null, name),
                    el(ui.Button, { icon: 'no-alt', size: 'small', label: sprintf(__('Remove %s', 'brands-for-woocommerce'), name),
                        onClick: () => change(ids.filter(other => other !== id)) }));
            }));
    }

    function Edit(props) {
        const slug = props.name.split('/')[1];
        const a = props.attributes;
        const schema = data.schemas[slug];
        const list = slug === 'brands-list';
        const info = slug === 'product-brand-info';
        const products = slug === 'brands-products';
        const description = !list && !products;
        const blockProps = editor.useBlockProps ? editor.useBlockProps() : { className: props.className };
        const set = key => value => props.setAttributes({ [key]: value });
        const panel = (title, open, ...children) => el(ui.PanelBody, { title, initialOpen: open }, ...children);
        const toggle = (key, label) => el(ui.ToggleControl, { ...sizes, label, checked: a[key], onChange: set(key) });
        const select = (key, label, values = schema[key].enum) => el(ui.SelectControl, {
            ...sizes, label, value: values.includes(a[key]) ? a[key] : values[0], onChange: set(key), options: values.map(value => ({ value, label: labels[value] || value }))
        });
        function number(key, label, min, max, help) {
            return el(ui.TextControl, { ...sizes, label, help, type: 'number', min, max, step: 1, value: a[key],
                onChange: value => set(key)(Math.max(min, Math.min(max, parseInt(value, 10) || 0))) });
        }
        const all = __('Use 0 for all.', 'brands-for-woocommerce');
        const productLimit = products ? __('Use 0 for all. The editor previews up to 12 products when unlimited.', 'brands-for-woocommerce') : all;
        const automatic = __('Leave empty to use the current product or brand archive.', 'brands-for-woocommerce');
        const pick = (key, label, help) => el(Picker, { key, label, help, ids: a[key], product: key === 'productIds', change: set(key) });
        const sorting = () => el(Fragment, null,
            select('orderby', __('Order by', 'brands-for-woocommerce')),
            !['rand', 'random'].includes(a.orderby) && select('order', __('Order', 'brands-for-woocommerce')));
        const slides = () => a.slider && number('slides_to_scroll', __('Slides to scroll', 'brands-for-woocommerce'), 0, 1000,
            __('Use 0 for the global slider setting.', 'brands-for-woocommerce'));
        function imagePanel(prefix, title) {
            const key = prefix + '_display';
            function size(side, label, unitLabel) {
                const field = prefix + '_' + side;
                return el('div', { className: 'br-brands-dimension' },
                    el(ui.TextControl, { ...sizes, type: 'number', label, min: 0, step: 'any', placeholder: __('Auto', 'brands-for-woocommerce'),
                        value: a[field], onChange: set(field) }),
                    select(field + '_units', unitLabel));
            }
            return panel(title, false, toggle(key, __('Display', 'brands-for-woocommerce')),
                a[key] && el(Fragment, null,
                    size('width', __('Width', 'brands-for-woocommerce'), __('Unit', 'brands-for-woocommerce')),
                    size('height', __('Height', 'brands-for-woocommerce'), __('Unit', 'brands-for-woocommerce')),
                    select(prefix + '_fit', __('Fit', 'brands-for-woocommerce')),
                    select(prefix + '_align', __('Alignment', 'brands-for-woocommerce'))));
        }
        function productControls() {
            return el(Fragment, null,
                number('columns', __('Columns', 'brands-for-woocommerce'), 1, 12),
                sorting(), toggle('slider', __('Slider', 'brands-for-woocommerce')), slides(),
                !a.slider && number('per_page', __('Products per page', 'brands-for-woocommerce'), 0, 1000, productLimit),
                products && !a.slider && toggle('hide_pagination', __('Hide pagination', 'brands-for-woocommerce')),
                toggle('hide_brands', __('Hide brands', 'brands-for-woocommerce')),
                products && toggle('hide_labels', __('Hide BeRocket labels', 'brands-for-woocommerce')));
        }
        const source = panel(info ? __('Products', 'brands-for-woocommerce') : __('Brands', 'brands-for-woocommerce'), true,
            el(ui.TextControl, { ...sizes, label: __('Block title', 'brands-for-woocommerce'), value: a.title, onChange: set('title') }),
            info && pick('productIds', __('Select products', 'brands-for-woocommerce'), automatic),
            info && toggle('featured', __('Featured brands only', 'brands-for-woocommerce')),
            info && number('limit', __('Brand limit', 'brands-for-woocommerce'), 0, 100, all),
            !info && description && toggle('featured', __('Show the newest featured brand', 'brands-for-woocommerce')),
            !info && !a.featured && pick('brandIds', __('Select brands', 'brands-for-woocommerce'),
                list ? __('Leave empty to include all brands.', 'brands-for-woocommerce') : automatic),
            list && pick('excludeIds', __('Exclude brands', 'brands-for-woocommerce')),
            list && toggle('hide_empty', __('Hide brands with no products', 'brands-for-woocommerce')),
            list && toggle('out_of_stock', __('Hide brands with only out-of-stock products', 'brands-for-woocommerce')),
            list && toggle('category_only', __('Only brands assigned to the current category', 'brands-for-woocommerce')),
            list && toggle('featured_first', __('Featured brands first', 'brands-for-woocommerce')),
            list && number('brands_number', __('Brand limit', 'brands-for-woocommerce'), 0, 10000, all),
            list && sorting());
        const layout = list && panel(__('Layout', 'brands-for-woocommerce'), true,
            toggle('use_name', __('Show brand names', 'brands-for-woocommerce')),
            a.use_name && toggle('count', __('Show product counts', 'brands-for-woocommerce')),
            number('per_row', __('Brands per row', 'brands-for-woocommerce'), 1, 100),
            toggle('slider', __('Slider', 'brands-for-woocommerce')), slides(),
            select('hierarchy', __('Brand hierarchy', 'brands-for-woocommerce'),
                schema.hierarchy.enum.filter(value => !a.slider || !['expand', 'by_click'].includes(value))));
        const style = list && panel(__('Spacing and border', 'brands-for-woocommerce'), false,
            number('padding', __('Padding (px)', 'brands-for-woocommerce'), 0, 10000),
            number('margin', __('Margin (px)', 'brands-for-woocommerce'), 0, 10000),
            number('border_width', __('Border width (px)', 'brands-for-woocommerce'), 0, 10000),
            a.border_width > 0 && el(ui.BaseControl, { label: __('Border color', 'brands-for-woocommerce') },
                el(ui.ColorPalette, { value: a.border_color, onChange: color => set('border_color')(color || '#000000'),
                    colors: ['#000000', '#ffffff', '#64748b', '#d1d5db', '#2563eb', '#dc2626'].map(color => ({ color, name: color })) })));
        const details = description && panel(__('Brand details', 'brands-for-woocommerce'), true,
            toggle('display_title', __('Show brand title', 'brands-for-woocommerce')),
            toggle('display_description', __('Show description', 'brands-for-woocommerce')),
            toggle('display_categories', __('Show categories', 'brands-for-woocommerce')),
            toggle('display_link', __('Show external link', 'brands-for-woocommerce')));
        const previewArgs = { br_brand_preview: 1 };
        if (props.context && props.context.postType === 'product' && props.context.postId) {
            previewArgs.post_id = props.context.postId;
        }
        return el(Fragment, null,
            el(editor.InspectorControls, null,
                el('div', { className: 'br-brands-inspector' },
                    source, layout, details,
                    list && imagePanel('img', __('Logo', 'brands-for-woocommerce')),
                    description && imagePanel('thumbnail', __('Thumbnail', 'brands-for-woocommerce')),
                    description && imagePanel('banner', __('Banner', 'brands-for-woocommerce')),
                    style,
                    products && panel(__('Products', 'brands-for-woocommerce'), true, productControls()),
                    description && panel(__('Related products', 'brands-for-woocommerce'), false,
                        toggle('related_products_display', __('Show related products', 'brands-for-woocommerce')),
                        a.related_products_display && productControls()))),
            el('div', blockProps,
                el('div', { className: 'br-brands-block-preview', style: { '--br-preview-columns': list ? a.per_row : a.columns } },
                    el(ui.Disabled, null, el(ServerSideRender, {
                        block: props.name, attributes: a, httpMethod: 'POST', urlQueryArgs: previewArgs
                    })))));
    }

    Object.keys(blocks).forEach(slug => {
        const [title, icon, shortcode] = blocks[slug];
        wp.blocks.registerBlockType('berocket/' + slug, {
            apiVersion: data.apiVersion, title, icon, category: 'widgets',
            keywords: ['BeRocket', __('brands', 'brands-for-woocommerce'), shortcode],
            usesContext: ['postId', 'postType'],
            attributes: data.schemas[slug], supports: { html: false, customClassName: false },
            edit: Edit, save: () => null
        });
    });
})(window.wp, window.brBrandsBlocks);
