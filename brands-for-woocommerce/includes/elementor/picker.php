<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Remote multi-select shared by Elementor Free and Pro. */
final class BeRocket_Brands_Elementor_Picker extends \Elementor\Base_Data_Control {
    public function get_type() { return 'br_brand_picker'; }
    public function get_default_value() { return array(); }

    public function enqueue() {
        $taxonomy = get_taxonomy( BeRocket_product_brand::$taxonomy_name );
        $product = get_post_type_object( 'product' );
        wp_enqueue_style( 'br-brands-elementor-picker', plugins_url( '../../css/elementor-picker.css', __FILE__ ),
            array(), filemtime( __DIR__ . '/../../css/elementor-picker.css' ) );
        wp_enqueue_script( 'br-brands-elementor-picker', plugins_url( '../../js/elementor-picker.js', __FILE__ ),
            array( 'jquery', 'wp-api-fetch', 'wp-html-entities' ), filemtime( __DIR__ . '/../../js/elementor-picker.js' ), true );
        wp_localize_script( 'br-brands-elementor-picker', 'brBrandsElementorPicker', array(
            'brands' => ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : BeRocket_product_brand::$taxonomy_name,
            'products' => ! empty( $product->rest_base ) ? $product->rest_base : 'product',
            'search' => __( 'Search by name or ID', 'brands-for-woocommerce' ),
            'missing' => __( 'Unavailable', 'brands-for-woocommerce' ),
        ) );
    }

    public function content_template() {
        ?>
        <div class="elementor-control-field">
            <label for="<?php $this->print_control_uid(); ?>" class="elementor-control-title">{{ data.label }}</label>
            <div class="elementor-control-input-wrapper">
                <select id="<?php $this->print_control_uid(); ?>" multiple class="br-brands-picker-select" aria-label="{{ data.label }}"></select>
            </div>
        </div>
        <# if ( data.description ) { #>
            <div class="elementor-control-field-description">{{ data.description }}</div>
        <# } #>
        <?php
    }
}
