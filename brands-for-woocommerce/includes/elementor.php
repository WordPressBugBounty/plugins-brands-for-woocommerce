<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Load Elementor subclasses only after the corresponding base classes are available.
add_action( 'elementor/elements/categories_registered', static function ( $manager ) {
    $manager->add_category( 'berocket-brands', array(
        'title' => __( 'BeRocket Brands', 'brands-for-woocommerce' ),
        'icon' => 'eicon-tags',
    ) );
} );

add_action( 'elementor/controls/register', static function ( $manager ) {
    require_once __DIR__ . '/elementor/picker.php';
    $manager->register( new BeRocket_Brands_Elementor_Picker() );
} );

add_action( 'elementor/widgets/register', static function ( $manager ) {
    require_once __DIR__ . '/elementor/widgets.php';
    $manager->register( new BeRocket_Elementor_Brand_Catalog() );
    $manager->register( new BeRocket_Elementor_Brand_Description() );
    $manager->register( new BeRocket_Elementor_Brands_List() );
    $manager->register( new BeRocket_Elementor_Brands_Products() );
    $manager->register( new BeRocket_Elementor_Product_Brand_Info() );
} );

add_action( 'elementor/preview/enqueue_scripts', static function () {
    // Live widget HTML arrives after the original page assets have been printed.
    brfr_register_front_assets();
    wp_enqueue_script( 'br_brands_catalog' );
    brfr_add_slider_script( BeRocket_product_brand::getInstance()->get_option(), '.brcs_slider_brands' );
    wp_enqueue_script( 'br-brands-elementor-preview', plugins_url( '../js/elementor-preview.js', __FILE__ ),
        array( 'elementor-frontend', 'br_brands_slider', 'br_brands_catalog' ), filemtime( __DIR__ . '/../js/elementor-preview.js' ), true );
} );
