<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Shared settings and storefront rendering for the native editor integrations. */
class BeRocket_Brands_Builder_Widgets {
    const WIDGETS = array(
        'brand-description'  => 'berocket_product_brand_description_widget',
        'brands-list'        => 'berocket_product_brand_widget',
        'brands-products'    => 'berocket_product_list_widget',
        'product-brand-info' => 'berocket_product_brands_info_widget',
    );

    private static function choice( $values ) {
        return array( 'type' => 'string', 'default' => $values[0], 'enum' => $values );
    }

    private static function image( $prefix, $align ) {
        $logo = 'img' === $prefix;
        $thumbnail = 'thumbnail' === $prefix;
        return array(
            $prefix . '_display'      => array( 'type' => 'boolean', 'default' => 'banner' !== $prefix ),
            $prefix . '_width'        => array( 'type' => 'string', 'default' => $logo ? '' : ( $thumbnail ? '96' : '100' ) ),
            $prefix . '_width_units'  => self::choice( $thumbnail ? array( 'px', '%', 'em', 'rem' ) : array( '%', 'px', 'em', 'rem' ) ),
            $prefix . '_height'       => array( 'type' => 'string', 'default' => $logo ? '64' : '' ),
            $prefix . '_height_units' => self::choice( array( 'px', '%', 'em', 'rem' ) ),
            $prefix . '_fit'          => self::choice( array( 'cover', 'contain', 'fill', 'none' ) ),
            $prefix . '_align'        => self::choice( $align ),
        );
    }

    public static function attributes( $slug ) {
        $on  = array( 'type' => 'boolean', 'default' => true );
        $off = array( 'type' => 'boolean', 'default' => false );
        $ids = array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'integer', 'minimum' => 1 ) );
        $number = static function ( $value ) {
            return array( 'type' => 'integer', 'default' => $value );
        };
        $common = array(
            'title' => array( 'type' => 'string', 'default' => '' ),
            'order' => self::choice( array( 'asc', 'desc' ) ),
            'slider' => $off,
            'slides_to_scroll' => $number( 0 ),
        );
        if ( 'product-brand-info' !== $slug ) {
            $common['brandIds'] = $ids;
        }
        if ( 'brands-list' === $slug || 'brand-catalog' === $slug ) {
            $common += self::image( 'img', array( 'above', 'left', 'right', 'under', 'none' ) ) + array(
                'excludeIds' => $ids, 'use_name' => $on, 'count' => $on, 'hide_empty' => $on,
                'featured_first' => $on, 'out_of_stock' => $off, 'category_only' => $off,
                'hierarchy' => self::choice( array( 'all', 'top', 'children', 'current_child', 'expand', 'by_click' ) ),
                'orderby' => self::choice( array( 'alphabet', 'products', 'order', 'slug', 'description', 'random' ) ),
            );
            if ( 'brand-catalog' === $slug ) {
                unset( $common['slider'], $common['slides_to_scroll'] );
                return $common + array(
                    'categoryId' => $number( 0 ), 'column' => $number( 2 ), 'show_all' => $on,
                    'groupby' => self::choice( array( 'alphabet', 'category', 'none' ) ),
                    'style' => self::choice( array( 'vertical', 'horizontal' ) ),
                );
            }
            return $common + array(
                'per_row' => $number( 3 ), 'brands_number' => $number( 0 ),
                'padding' => $number( 3 ), 'margin' => $number( 3 ), 'border_width' => $number( 0 ),
                'border_color' => array( 'type' => 'string', 'default' => '#000000' ),
            );
        }

        $common += array(
            'columns' => $number( 4 ), 'per_page' => $number( 8 ), 'hide_brands' => $off,
            'orderby' => self::choice( array( 'title', 'name', 'date', 'modified', 'rand' ) ),
        );
        if ( 'brands-products' === $slug ) {
            return $common + array( 'hide_pagination' => $off, 'hide_labels' => $off );
        }
        if ( 'product-brand-info' === $slug ) {
            $common += array( 'productIds' => $ids, 'limit' => $number( 1 ) );
        }
        return $common + self::image( 'thumbnail', array( 'none', 'left', 'right' ) )
            + self::image( 'banner', array( 'center', 'left', 'right' ) ) + array(
                'featured' => $off, 'display_title' => $on, 'display_description' => $on,
                'display_categories' => $off, 'display_link' => $off, 'related_products_display' => $off,
            );
    }

    public static function category_brands( $category_id ) {
        $category = get_term( $category_id, 'product_cat' );
        if ( ! $category instanceof WP_Term ) { return array(); }
        $brands = get_terms( array(
            'taxonomy' => BeRocket_product_brand::$taxonomy_name, 'hide_empty' => false,
            'meta_query' => array( array( 'key' => 'br_brand_category', 'value' => $category->name, 'compare' => 'LIKE' ) ),
        ) );
        $ids = array();
        if ( ! is_wp_error( $brands ) ) {
            foreach ( $brands as $brand ) {
                $assigned = get_term_meta( $brand->term_id, 'br_brand_category', true );
                if ( is_array( $assigned ) && in_array( $category->name, $assigned, true ) ) {
                    $ids[] = $brand->term_id;
                }
            }
        }
        return $ids;
    }

    private static function preview_message( $text ) {
        return '<p class="br-brands-preview-note">' . esc_html( $text ) . '</p>';
    }

    public static function render( $slug, $attributes, $post_id, $preview, $slider_rows = 1 ) {
        $taxonomy = BeRocket_product_brand::$taxonomy_name;
        $catalog = 'brand-catalog' === $slug;
        $empty = $preview ? self::preview_message( __( 'No results for this selection. Check the brands, products and visibility settings.', 'brands-for-woocommerce' ) ) : '';
        if ( ! taxonomy_exists( $taxonomy ) || ! function_exists( 'wc_get_products' ) ) {
            return $empty;
        }

        // Only pass declared options to widgets. Do not parse text fields as shortcode markup.
        $schema = self::attributes( $slug );
        $args = array();
        foreach ( $schema as $key => $field ) {
            $value = $attributes[ $key ] ?? $field['default'];
            if ( 'array' === $field['type'] ) {
                $value = wp_parse_id_list( $value );
            } elseif ( ! is_scalar( $value ) || ( isset( $field['enum'] ) && ! in_array( $value, $field['enum'], true ) ) ) {
                $value = $field['default'];
            } elseif ( 'boolean' === $field['type'] ) {
                $value = (int) $value;
            } elseif ( 'integer' === $field['type'] ) {
                $value = max( 0, (int) $value );
            }
            $args[ $key ] = $value;
        }
        $title = sanitize_text_field( $args['title'] );
        $brands = $args['brandIds'] ?? array();
        $products = $args['productIds'] ?? array();
        $exclude = $args['excludeIds'] ?? array();
        unset( $args['title'], $args['brandIds'], $args['productIds'], $args['excludeIds'] );
        $note = '';
        $info = 'product-brand-info' === $slug;
        $featured = 'brand-description' === $slug && $args['featured'];
        $list = $catalog || 'brands-list' === $slug;
        if ( ! $list && ! $featured && ! $brands && ! $products ) {
            if ( $post_id && 'product' === get_post_type( $post_id ) ) {
                $products = array( $post_id );
            } elseif ( is_tax( $taxonomy ) ) {
                $brands = array( get_queried_object_id() );
            } elseif ( $preview ) {
                // An example belongs only to the inserter/editor, never to saved content.
                $products = get_posts( array(
                    'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => 1,
                    'tax_query' => array( array( 'taxonomy' => $taxonomy, 'operator' => 'EXISTS' ) ),
                ) );
                if ( ! $products ) { return $empty; }
                $note = self::preview_message( __( 'Example preview. Select a source or display it on a product or brand archive.', 'brands-for-woocommerce' ) );
            } else {
                return '';
            }
        }
        if ( $products && ! $info ) {
            $brands = wp_get_post_terms( $products[0], $taxonomy, array( 'fields' => 'ids' ) );
            if ( is_wp_error( $brands ) || ! $brands ) { return $empty; }
        }
        if ( $brands && ! $featured ) {
            // An ID from the inactive taxonomy must not turn into an unrestricted query.
            $valid = get_terms( array( 'taxonomy' => $taxonomy, 'include' => $brands, 'hide_empty' => false, 'fields' => 'ids' ) );
            if ( is_wp_error( $valid ) || ! $valid ) { return $empty; }
            $brands = array_intersect( $brands, $valid );
        }

        if ( $list ) {
            if ( $catalog && $args['categoryId'] ) {
                $assigned = self::category_brands( $args['categoryId'] );
                $brands = $brands ? array_intersect( $brands, $assigned ) : $assigned;
                if ( ! $brands ) { return $empty; }
            }
            $args['include'] = implode( ',', $brands );
            $args['exclude'] = implode( ',', $exclude );
            if ( ! empty( $args['slider'] ) && in_array( $args['hierarchy'], array( 'expand', 'by_click' ), true ) ) {
                $args['hierarchy'] = 'all';
            }
        } elseif ( $info ) {
            $args['product'] = implode( ',', $products );
        } elseif ( 'brands-products' === $slug ) {
            $args['brands'] = implode( ',', $brands );
            $args['brand_field'] = 'term_id';
        } else {
            $args['id'] = implode( ',', $brands );
        }

        static $instances = array();
        $key = 'brblock_' . substr( md5( $slug . wp_json_encode( $args ) ), 0, 12 );
        $instances[ $key ] = ( $instances[ $key ] ?? 0 ) + 1;
        $args['cache_key'] = $key . '_' . $instances[ $key ];
        $args['br_widget_block'] = true;
        $args['br_block_preview'] = $preview;
        if ( $preview && ! empty( $args['slider'] ) ) {
            // Static block previews need one row. Interactive previews need extra slides.
            $args['br_preview_rows'] = $slider_rows;
        }
        $widget = $catalog ? 'berocket_alphabet_brand_widget' : self::WIDGETS[ $slug ];
        $html = self::render_widget( $widget, $args );
        if ( '' === trim( $html ) ) { return $empty; }

        $heading = '' !== $title ? '<h2 class="widgettitle">' . esc_html( $title ) . '</h2>' : '';
        return $note . $heading . $html;
    }

    private static function render_widget( $widget, $args ) {
        global $wp_query;
        // The legacy widgets pass template data through query vars and run nested product loops.
        $vars = $wp_query->query_vars;
        $loop_globals = array(
            'post', 'product', 'woocommerce_loop', 'id', 'authordata', 'currentday', 'currentmonth',
            'page', 'pages', 'multipage', 'more', 'numpages',
        );
        $saved = array_intersect_key( $GLOBALS, array_flip( $loop_globals ) );
        ob_start();
        try {
            the_widget( $widget, $args );
            return ob_get_contents();
        } finally {
            ob_end_clean();
            $wp_query->query_vars = $vars;
            foreach ( $loop_globals as $name ) {
                if ( array_key_exists( $name, $saved ) ) {
                    $GLOBALS[ $name ] = $saved[ $name ];
                } else {
                    unset( $GLOBALS[ $name ] );
                }
            }
        }
    }
}
