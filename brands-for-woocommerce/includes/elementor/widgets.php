<?php
use Elementor\Controls_Manager as Controls;
use Elementor\Plugin;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) { exit; }

abstract class BeRocket_Brands_Elementor_Widget extends Widget_Base {
    private $schema;

    public function get_name() { return 'berocket-' . static::SLUG; }
    public function get_categories() { return array( 'berocket-brands' ); }
    public function get_keywords() { return array( 'berocket', 'brands', 'woocommerce', static::SHORTCODE ); }
    public function get_style_depends() { return array( 'berocket_product_brand_style' ); }

    // The same template can be displayed on different products and archives.
    protected function is_dynamic_content(): bool { return true; }

    private function section( $key, $label, $style = false ) {
        $this->start_controls_section( 'br_section_' . $key, array(
            'label' => $label, 'tab' => $style ? Controls::TAB_STYLE : Controls::TAB_CONTENT,
        ) );
    }

    private function field( $key, $label, $options = array(), $condition = array() ) {
        $field = $this->schema[ $key ];
        $control = array( 'label' => $label, 'default' => $field['default'], 'render_type' => 'template' );
        if ( $condition ) { $control['condition'] = $condition; }
        if ( 'boolean' === $field['type'] ) {
            $control['type'] = Controls::SWITCHER;
            $control['return_value'] = 'yes';
            $control['default'] = $field['default'] ? 'yes' : '';
        } elseif ( isset( $field['enum'] ) ) {
            $control['type'] = Controls::SELECT;
            $control['options'] = array();
            $labels = self::labels();
            foreach ( $field['enum'] as $value ) {
                $control['options'][ $value ] = $labels[ $value ] ?? $value;
            }
        } elseif ( 'array' === $field['type'] ) {
            $control['type'] = 'br_brand_picker';
            $control['product'] = 'productIds' === $key;
            $control['label_block'] = true;
        } elseif ( 'integer' === $field['type'] ) {
            $control['type'] = Controls::NUMBER;
            $control['min'] = 0;
            $control['step'] = 1;
        } else {
            $control['type'] = Controls::TEXT;
        }
        $this->add_control( 'br_' . $key, $options + $control );
    }

    private static function labels() {
        return array(
            'asc' => __( 'Ascending', 'brands-for-woocommerce' ), 'desc' => __( 'Descending', 'brands-for-woocommerce' ),
            'title' => __( 'Product title', 'brands-for-woocommerce' ), 'name' => __( 'Product name', 'brands-for-woocommerce' ),
            'date' => __( 'Creation date', 'brands-for-woocommerce' ), 'modified' => __( 'Last modified', 'brands-for-woocommerce' ),
            'rand' => __( 'Random', 'brands-for-woocommerce' ), 'random' => __( 'Random', 'brands-for-woocommerce' ),
            'alphabet' => __( 'Alphabet', 'brands-for-woocommerce' ), 'products' => __( 'Product count', 'brands-for-woocommerce' ),
            'order' => __( 'Brand order', 'brands-for-woocommerce' ), 'slug' => __( 'Slug', 'brands-for-woocommerce' ),
            'description' => __( 'Description', 'brands-for-woocommerce' ), 'all' => __( 'All brands', 'brands-for-woocommerce' ),
            'top' => __( 'Top level only', 'brands-for-woocommerce' ), 'children' => __( 'Child brands only', 'brands-for-woocommerce' ),
            'current_child' => __( 'Children of the current brand', 'brands-for-woocommerce' ),
            'expand' => __( 'Expanded hierarchy', 'brands-for-woocommerce' ), 'by_click' => __( 'Expand on click', 'brands-for-woocommerce' ),
            'left' => __( 'Left', 'brands-for-woocommerce' ), 'right' => __( 'Right', 'brands-for-woocommerce' ),
            'center' => __( 'Center', 'brands-for-woocommerce' ), 'none' => __( 'None', 'brands-for-woocommerce' ),
            'above' => __( 'Above name', 'brands-for-woocommerce' ), 'under' => __( 'Below name', 'brands-for-woocommerce' ),
            'cover' => __( 'Cover', 'brands-for-woocommerce' ), 'contain' => __( 'Contain', 'brands-for-woocommerce' ),
            'fill' => __( 'Fill', 'brands-for-woocommerce' ), 'category' => __( 'Category', 'brands-for-woocommerce' ),
            'vertical' => __( 'Vertical', 'brands-for-woocommerce' ), 'horizontal' => __( 'Horizontal', 'brands-for-woocommerce' ),
        );
    }

    protected function register_controls() {
        $this->schema = BeRocket_Brands_Builder_Widgets::attributes( static::SLUG );
        $catalog = 'brand-catalog' === static::SLUG;
        $list = 'brands-list' === static::SLUG;
        $info = 'product-brand-info' === static::SLUG;
        $description = 'brand-description' === static::SLUG;
        $automatic = __( 'Leave empty to use the current product or brand archive.', 'brands-for-woocommerce' );
        $all = __( 'Use 0 for all.', 'brands-for-woocommerce' );

        $this->section( 'source', __( 'Content', 'brands-for-woocommerce' ) );
        $this->field( 'title', __( 'Widget title', 'brands-for-woocommerce' ), array( 'label_block' => true ) );
        if ( $info ) {
            $this->field( 'productIds', __( 'Products', 'brands-for-woocommerce' ), array( 'description' => $automatic ) );
            $this->field( 'featured', __( 'Featured brands only', 'brands-for-woocommerce' ) );
            $this->field( 'limit', __( 'Brand limit', 'brands-for-woocommerce' ), array( 'max' => 100, 'description' => $all ) );
        } else {
            if ( $description ) {
                $this->field( 'featured', __( 'Show newest featured brand', 'brands-for-woocommerce' ) );
            }
            $this->field( 'brandIds', __( 'Brands', 'brands-for-woocommerce' ), array(
                'description' => $list || $catalog ? __( 'Leave empty for all brands.', 'brands-for-woocommerce' ) : $automatic,
            ), $description ? array( 'br_featured!' => 'yes' ) : array() );
        }
        if ( $list || $catalog ) {
            $this->field( 'excludeIds', __( 'Exclude brands', 'brands-for-woocommerce' ) );
            if ( $catalog ) {
                $this->field( 'categoryId', __( 'Product category', 'brands-for-woocommerce' ), array(
                    'type' => Controls::SELECT2, 'options' => self::categories(), 'label_block' => true, 'default' => '0',
                ) );
            }
            $this->field( 'hide_empty', __( 'Hide brands with no products', 'brands-for-woocommerce' ) );
            $this->field( 'out_of_stock', __( 'Hide brands with only out-of-stock products', 'brands-for-woocommerce' ) );
            $this->field( 'category_only', __( 'Only brands of the current category', 'brands-for-woocommerce' ) );
            $this->field( 'featured_first', __( 'Featured brands first', 'brands-for-woocommerce' ) );
            if ( $list ) {
                $this->field( 'brands_number', __( 'Brand limit', 'brands-for-woocommerce' ), array( 'description' => $all, 'max' => 10000 ) );
            }
            $this->sorting();
        }
        $this->end_controls_section();

        if ( $catalog || $list ) {
            $this->section( 'layout', __( 'Layout', 'brands-for-woocommerce' ) );
            if ( $catalog ) {
                $this->field( 'groupby', __( 'Group by', 'brands-for-woocommerce' ) );
                $this->field( 'show_all', __( 'Show All tab', 'brands-for-woocommerce' ), array(), array( 'br_groupby!' => 'none' ) );
                $this->field( 'style', __( 'Layout', 'brands-for-woocommerce' ) );
                $this->field( 'column', __( 'Columns', 'brands-for-woocommerce' ), array( 'min' => 1, 'max' => 100 ) );
            } else {
                $this->field( 'per_row', __( 'Brands per row', 'brands-for-woocommerce' ), array( 'min' => 1, 'max' => 100 ) );
                $this->slider();
            }
            $this->field( 'hierarchy', __( 'Brand hierarchy', 'brands-for-woocommerce' ), $list ? array(
                'description' => __( 'Sliders display expanded and click-to-expand hierarchies as a flat list.', 'brands-for-woocommerce' ),
            ) : array() );
            $this->field( 'use_name', __( 'Show brand names', 'brands-for-woocommerce' ) );
            $this->field( 'count', __( 'Show product counts', 'brands-for-woocommerce' ), array(), array( 'br_use_name' => 'yes' ) );
            $this->end_controls_section();
            $this->image_controls( 'img', __( 'Logo', 'brands-for-woocommerce' ) );
        }
        if ( $description || $info ) {
            $this->section( 'details', __( 'Brand details', 'brands-for-woocommerce' ) );
            $this->field( 'display_title', __( 'Show brand title', 'brands-for-woocommerce' ) );
            $this->field( 'display_description', __( 'Show description', 'brands-for-woocommerce' ) );
            $this->field( 'display_categories', __( 'Show categories', 'brands-for-woocommerce' ) );
            $this->field( 'display_link', __( 'Show external link', 'brands-for-woocommerce' ) );
            $this->end_controls_section();
            $this->image_controls( 'thumbnail', __( 'Thumbnail', 'brands-for-woocommerce' ) );
            $this->image_controls( 'banner', __( 'Banner', 'brands-for-woocommerce' ) );
        }
        if ( ! $catalog && ! $list ) {
            $this->products( $description || $info );
        }
        $this->section( 'text', __( 'Text', 'brands-for-woocommerce' ), true );
        $this->text_style( 'heading', __( 'Widget title', 'brands-for-woocommerce' ), '.widgettitle' );
        if ( $catalog || $list ) {
            $this->text_style( 'name', __( 'Brand name', 'brands-for-woocommerce' ), '.brand_info a' );
            $this->text_style( 'count', __( 'Product count', 'brands-for-woocommerce' ), '.br_brand_count' );
        } elseif ( $description || $info ) {
            $this->text_style( 'name', __( 'Brand title', 'brands-for-woocommerce' ), '.brand_description_block > h2' );
            $this->text_style( 'body', __( 'Description', 'brands-for-woocommerce' ), '.berocket_brand_description .text' );
            $this->text_style( 'link', __( 'External link', 'brands-for-woocommerce' ), '.br_brand_link' );
        } else {
            $this->text_style( 'product', __( 'Product title', 'brands-for-woocommerce' ), '.woocommerce-loop-product__title' );
            $this->text_style( 'price', __( 'Price', 'brands-for-woocommerce' ), 'ul.products li.product .price' );
        }
        $this->end_controls_section();
        if ( $list ) {
            $this->section( 'spacing', __( 'Spacing and border', 'brands-for-woocommerce' ), true );
            $this->field( 'padding', __( 'Padding (px)', 'brands-for-woocommerce' ), array( 'max' => 10000 ) );
            $this->field( 'margin', __( 'Margin (px)', 'brands-for-woocommerce' ), array( 'max' => 10000 ) );
            $this->field( 'border_width', __( 'Border width (px)', 'brands-for-woocommerce' ), array( 'max' => 10000 ) );
            $this->field( 'border_color', __( 'Border color', 'brands-for-woocommerce' ),
                array( 'type' => Controls::COLOR, 'alpha' => false, 'global' => array( 'active' => false ) ) );
            $this->end_controls_section();
        }
    }

    private function text_style( $key, $label, $selector ) {
        $selector = '{{WRAPPER}} .br-elementor-brands ' . $selector;
        $this->add_control( 'br_text_' . $key, array(
            'label' => $label, 'type' => Controls::COLOR, 'selectors' => array( $selector => 'color: {{VALUE}};' ),
        ) );
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
            'name' => 'br_font_' . $key, 'selector' => $selector,
        ) );
    }

    private static function categories() {
        $options = array( 0 => __( 'All categories', 'brands-for-woocommerce' ) );
        if ( ! Plugin::$instance->editor->is_edit_mode() && ! is_admin() ) { return $options; }
        $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name' ) );
        return is_wp_error( $terms ) ? $options : $options + $terms;
    }

    private function image_controls( $prefix, $label ) {
        $this->section( $prefix, $label );
        $this->field( $prefix . '_display', __( 'Display', 'brands-for-woocommerce' ) );
        $on = array( 'br_' . $prefix . '_display' => 'yes' );
        foreach ( array( 'width' => __( 'Width', 'brands-for-woocommerce' ), 'height' => __( 'Height', 'brands-for-woocommerce' ) ) as $side => $title ) {
            $key = $prefix . '_' . $side;
            $this->field( $key, $title, array(
                'type' => Controls::NUMBER, 'min' => 0, 'step' => 0.1, 'placeholder' => __( 'Auto', 'brands-for-woocommerce' ),
            ), $on );
            $this->field( $key . '_units', 'width' === $side ? __( 'Width unit', 'brands-for-woocommerce' ) : __( 'Height unit', 'brands-for-woocommerce' ), array(), $on );
        }
        $this->field( $prefix . '_fit', __( 'Fit', 'brands-for-woocommerce' ), array(), $on );
        $this->field( $prefix . '_align', __( 'Alignment', 'brands-for-woocommerce' ), array(), $on );
        $this->end_controls_section();
    }

    private function sorting( $condition = array() ) {
        $this->field( 'orderby', __( 'Order by', 'brands-for-woocommerce' ), array(), $condition );
        $this->field( 'order', __( 'Order', 'brands-for-woocommerce' ), array(), $condition + array( 'br_orderby!' => array( 'random', 'rand' ) ) );
    }

    private function slider( $condition = array() ) {
        $this->field( 'slider', __( 'Slider', 'brands-for-woocommerce' ), array(), $condition );
        $this->field( 'slides_to_scroll', __( 'Slides to scroll', 'brands-for-woocommerce' ), array(
            'max' => 1000, 'description' => __( 'Use 0 for the global slider setting.', 'brands-for-woocommerce' ),
        ), $condition + array( 'br_slider' => 'yes' ) );
    }

    private function products( $related ) {
        $this->section( 'products', $related ? __( 'Related products', 'brands-for-woocommerce' ) : __( 'Products', 'brands-for-woocommerce' ) );
        $on = array();
        if ( $related ) {
            $this->field( 'related_products_display', __( 'Show related products', 'brands-for-woocommerce' ) );
            $on['br_related_products_display'] = 'yes';
        }
        $this->field( 'columns', __( 'Columns', 'brands-for-woocommerce' ), array( 'min' => 1, 'max' => 12 ), $on );
        $this->sorting( $on );
        $this->slider( $on );
        $grid = $on + array( 'br_slider!' => 'yes' );
        $this->field( 'per_page', __( 'Products per page', 'brands-for-woocommerce' ), array(
            'max' => 1000, 'description' => __( 'Use 0 for all.', 'brands-for-woocommerce' ),
        ), $grid );
        $this->field( 'hide_brands', __( 'Hide brands', 'brands-for-woocommerce' ), array(), $on );
        if ( ! $related ) {
            $this->field( 'hide_pagination', __( 'Hide pagination', 'brands-for-woocommerce' ), array(), $grid );
            $this->field( 'hide_labels', __( 'Hide BeRocket labels', 'brands-for-woocommerce' ) );
        }
        $this->end_controls_section();
    }

    // Elementor refreshes this PHP output in the preview when a template control changes.
    protected function render() {
        $settings = $this->get_settings_for_display();
        $attributes = array();
        foreach ( BeRocket_Brands_Builder_Widgets::attributes( static::SLUG ) as $key => $field ) {
            $value = $settings[ 'br_' . $key ] ?? null;
            if ( null === $value ) { continue; }
            $attributes[ $key ] = 'boolean' === $field['type'] ? 'yes' === $value : $value;
        }
        $plugin = Plugin::$instance;
        $preview = $plugin->editor->is_edit_mode() || $plugin->preview->is_preview_mode();
        $post_id = get_the_ID();
        if ( 'product' !== get_post_type( $post_id ) && is_singular( 'product' ) ) {
            $post_id = get_queried_object_id();
        }
        $html = BeRocket_Brands_Builder_Widgets::render( static::SLUG, $attributes, $post_id, $preview, 3 );
        if ( '' !== $html ) {
            echo '<div class="br-elementor-brands">' . $html . '</div>';
        }
    }
}

final class BeRocket_Elementor_Brand_Catalog extends BeRocket_Brands_Elementor_Widget {
    const SLUG = 'brand-catalog';
    const SHORTCODE = 'brb_catalog';
    public function get_title() { return __( 'BeRocket Brand Catalog', 'brands-for-woocommerce' ); }
    public function get_icon() { return 'eicon-gallery-grid'; }
    public function get_script_depends() { return array( 'br_brands_catalog' ); }
}

final class BeRocket_Elementor_Brand_Description extends BeRocket_Brands_Elementor_Widget {
    const SLUG = 'brand-description';
    const SHORTCODE = 'brb_description';
    public function get_title() { return __( 'BeRocket Product Brands Description', 'brands-for-woocommerce' ); }
    public function get_icon() { return 'eicon-text-area'; }
}

final class BeRocket_Elementor_Brands_List extends BeRocket_Brands_Elementor_Widget {
    const SLUG = 'brands-list';
    const SHORTCODE = 'brb_brands_list';
    public function get_title() { return __( 'BeRocket Brands List', 'brands-for-woocommerce' ); }
    public function get_icon() { return 'eicon-bullet-list'; }
}

final class BeRocket_Elementor_Brands_Products extends BeRocket_Brands_Elementor_Widget {
    const SLUG = 'brands-products';
    const SHORTCODE = 'brb_products_list';
    public function get_title() { return __( 'BeRocket Brands Products', 'brands-for-woocommerce' ); }
    public function get_icon() { return 'eicon-products'; }
}

final class BeRocket_Elementor_Product_Brand_Info extends BeRocket_Brands_Elementor_Widget {
    const SLUG = 'product-brand-info';
    const SHORTCODE = 'brb_prod_binfo';
    public function get_title() { return __( 'BeRocket Product Brand Info', 'brands-for-woocommerce' ); }
    public function get_icon() { return 'eicon-product-info'; }
}
