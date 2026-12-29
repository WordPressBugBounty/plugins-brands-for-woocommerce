(function ($) {
    'use strict';
    $(window).on('elementor/frontend/init', function () {
        const hooks = window.elementorFrontend.hooks;
        hooks.addAction('frontend/element_ready/berocket-brand-catalog.default', function ($scope) {
            $scope.find('.berocket_brand_name_letters .button').first().trigger('click');
        });
        ['brands-list', 'brands-products', 'brand-description', 'product-brand-info'].forEach(function (slug) {
            hooks.addAction('frontend/element_ready/berocket-' + slug + '.default', function ($scope) {
                if ($scope.find('.br_slick_slider, .br_product_list_slider').length && window.brBrandSliderInit) {
                    window.brBrandSliderInit($scope);
                }
            });
        });
    });
})(window.jQuery);
