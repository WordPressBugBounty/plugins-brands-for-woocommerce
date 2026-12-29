<?php
// The plugin selects its taxonomy before the framework loads add-ons on init.
class BeRocket_brands_custom_taxonomy_addon extends BeRocket_framework_addon_lib {
    public $addon_file = __FILE__;
    public $plugin_name = 'product_brand';

    public function get_addon_data() {
        return array_merge( parent::get_addon_data(), array(
            'addon_name' => __( 'Custom Brands taxonomy', 'brands-for-woocommerce' ),
            'tooltip'    => __( 'Use separate BeRocket brands instead of WooCommerce brands. Switching does not move brands or product assignments.', 'brands-for-woocommerce' ),
        ) );
    }
}
new BeRocket_brands_custom_taxonomy_addon();
