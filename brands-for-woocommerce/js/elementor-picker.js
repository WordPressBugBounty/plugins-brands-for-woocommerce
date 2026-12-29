(function (wp, data) {
    'use strict';

    function register() {
        const Picker = window.elementor.modules.controls.BaseData.extend({
            onReady() {
                const product = this.model.get('product');
                const path = '/wp/v2/' + (product ? data.products : data.brands)
                    + '?_fields=id,' + (product ? 'title&status=publish' : 'name');
                const label = item => wp.htmlEntities.decodeEntities(product ? item.title.rendered : item.name)
                    + ' (#' + item.id + ')';
                const $picker = this.$el.find('.br-brands-picker-select');
                this.$picker = $picker;

                // Preserve unresolved IDs after a taxonomy switch until the user removes them.
                const saved = this.getControlValue();
                const ids = (Array.isArray(saved) ? saved : []).map(Number).filter(id => id > 0);
                ids.forEach(id => $picker.append(new Option(data.missing + ' (#' + id + ')', id, true, true)));
                $picker.select2({
                    width: '100%',
                    placeholder: data.search,
                    ajax: {
                        delay: 250,
                        transport(params, success, failure) {
                            const query = params.data.q || '';
                            const page = params.data.page || 1;
                            const search = /^\d+$/.test(query) ? '&include=' + query : '&search=' + encodeURIComponent(query);
                            const controller = new AbortController();
                            wp.apiFetch({ path: path + '&per_page=25&page=' + page + search, signal: controller.signal, parse: false })
                                .then(async response => {
                                    const items = await response.json();
                                    success({
                                        results: items.map(item => ({ id: String(item.id), text: label(item) })),
                                        pagination: { more: page < Number(response.headers.get('X-WP-TotalPages')) }
                                    });
                                }).catch(error => { if (!controller.signal.aborted) { failure(error); } });
                            return { abort: () => controller.abort() };
                        }
                    }
                }).on('change.brBrands', () => this.setValue(($picker.val() || []).map(Number)));

                for (let i = 0; i < ids.length; i += 100) {
                    const chunk = ids.slice(i, i + 100);
                    wp.apiFetch({ path: path + '&per_page=100&include=' + chunk.join(',') }).then(items => {
                        if (this.$picker !== $picker) { return; }
                        items.forEach(item => {
                            const option = $picker.find('option[value="' + Number(item.id) + '"]');
                            if (option.length) {
                                option.replaceWith(new Option(label(item), item.id, true, option.prop('selected')));
                            }
                        });
                        $picker.trigger('change.select2');
                    }).catch(() => { /* Keep saved IDs available even if a REST lookup fails. */ });
                }
            },
            onBeforeDestroy() {
                if (this.$picker) {
                    this.$picker.off('.brBrands').select2('destroy');
                    this.$picker = null;
                }
            }
        });
        window.elementor.addControlView('br_brand_picker', Picker);
    }

    if (window.elementor && typeof window.elementor.addControlView === 'function' && window.elementor.modules?.controls?.BaseData) {
        register();
    } else {
        window.addEventListener('elementor/init', register, { once: true });
    }
})(window.wp, window.brBrandsElementorPicker);
