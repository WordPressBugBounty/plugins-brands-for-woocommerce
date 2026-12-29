(function ($) {
    'use strict';

    $(function () {
        const panel = document.querySelector('.br-brands-sync');
        if (!panel) { return; }
        const from = panel.querySelector('#br-brands-sync-from');
        const to = panel.querySelector('#br-brands-sync-to');
        const products = panel.querySelector('input[type="checkbox"]');
        const preview = panel.querySelector('.br-sync-preview');
        const apply = panel.querySelector('.br-sync-apply');
        const status = panel.querySelector('.br-sync-status');
        const canAssign = !products.disabled;
        let token = '';

        function reset() {
            token = '';
            apply.hidden = true;
            status.textContent = '';
        }

        // Do not feed these temporary choices into the framework's settings form.
        panel.addEventListener('change', function (event) {
            event.stopPropagation();
            reset();
            if (from.value === to.value) {
                const other = event.target === from ? to : from;
                other.value = Array.from(other.options).find(option => option.value !== event.target.value).value;
            }
        });

        function busy(value) {
            from.disabled = to.disabled = preview.disabled = apply.disabled = value;
            products.disabled = value || !canAssign;
            panel.setAttribute('aria-busy', String(value));
        }

        async function request(operation) {
            busy(true);
            apply.hidden = true;
            status.classList.remove('br-sync-error');
            status.textContent = operation === 'preview' ? brBrandSync.checking : brBrandSync.working;
            try {
                do {
                    const response = await $.post(brandsHelper.ajax_url, {
                        action: 'br_brands_sync', nonce: brBrandSync.nonce, operation, token,
                        from: from.value, to: to.value, products: products.checked ? 1 : 0
                    }, null, 'json');
                    if (!response.success) { throw { responseJSON: response }; }
                    token = response.data.token;
                    status.textContent = response.data.message;
                } while (operation === 'apply' && token);
                apply.hidden = !token;
            } catch (error) {
                reset();
                status.classList.add('br-sync-error');
                status.textContent = error.responseJSON?.data?.message || brBrandSync.error;
            } finally {
                busy(false);
            }
        }

        preview.addEventListener('click', () => request('preview'));
        apply.addEventListener('click', () => {
            if (token) { request('apply'); }
        });
    });
})(jQuery);
