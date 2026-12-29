<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Dynamic blocks backed by the same widgets as the brb_* shortcodes. */
class BeRocket_Brands_Widget_Blocks {
    const SCRIPT = 'br-brands-widget-blocks';
    const WIDGETS = BeRocket_Brands_Builder_Widgets::WIDGETS;

    public static function register( $api_version, $dependencies ) {
        wp_register_script( self::SCRIPT, plugins_url( '../js/widget-blocks.js', __FILE__ ),
            array_merge( $dependencies, array( 'wp-api-fetch', 'wp-html-entities' ) ),
            filemtime( __DIR__ . '/../js/widget-blocks.js' ), true );
        wp_register_style( self::SCRIPT, plugins_url( '../css/widget-blocks.css', __FILE__ ),
            array( 'berocket_product_brand_style' ), filemtime( __DIR__ . '/../css/widget-blocks.css' ) );
        foreach ( self::WIDGETS as $slug => $widget ) {
            register_block_type( 'berocket/' . $slug, array(
                'api_version' => $api_version,
                'attributes' => BeRocket_Brands_Builder_Widgets::attributes( $slug ),
                'editor_script' => self::SCRIPT,
                'editor_style' => self::SCRIPT,
                'style' => 'berocket_product_brand_style',
                'uses_context' => array( 'postId', 'postType' ),
                'supports' => array( 'html' => false, 'customClassName' => false ),
                'render_callback' => static function ( $attributes, $content = '', $block = null ) use ( $slug ) {
                    return self::render( $slug, $attributes, $block );
                },
            ) );
        }
    }

    public static function editor_data( $api_version ) {
        $taxonomy = get_taxonomy( BeRocket_product_brand::$taxonomy_name );
        $product_type = get_post_type_object( 'product' );
        $config = array(
            'apiVersion' => $api_version,
            'brandBase' => ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : BeRocket_product_brand::$taxonomy_name,
            'productBase' => ! empty( $product_type->rest_base ) ? $product_type->rest_base : 'product',
        );
        foreach ( self::WIDGETS as $slug => $widget ) {
            $config['schemas'][ $slug ] = BeRocket_Brands_Builder_Widgets::attributes( $slug );
        }
        wp_add_inline_script( self::SCRIPT, 'window.brBrandsBlocks = ' . wp_json_encode( $config ) . ';', 'before' );
        if ( function_exists( 'wp_set_script_translations' ) ) {
            wp_set_script_translations( self::SCRIPT, 'brands-for-woocommerce', dirname( __DIR__ ) . '/languages' );
        }
    }

    private static function render( $slug, $attributes, $block ) {
        $preview = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_GET['br_brand_preview'] );
        $html = BeRocket_Brands_Builder_Widgets::render( $slug, $attributes, $block->context['postId'] ?? get_the_ID(), $preview );
        if ( '' === $html ) { return ''; }
        $class = 'wp-block-berocket-' . $slug;
        $wrapper = function_exists( 'get_block_wrapper_attributes' ) ? get_block_wrapper_attributes( array( 'class' => $class ) )
            : 'class="' . esc_attr( $class ) . '"';
        return '<div ' . $wrapper . '>' . $html . '</div>';
    }
}
