<?php
define( "BeRocket_product_brand_domain", 'brands-for-woocommerce'); 
define( "product_brand_TEMPLATE_PATH", plugin_dir_path( __FILE__ ) . "templates/" );
load_plugin_textdomain('brands-for-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/');
require_once(plugin_dir_path( __FILE__ ).'berocket/framework.php');
foreach ( glob( __DIR__ . "/includes/*.php" ) as $filename ) {
    include_once($filename);
}
include_once(plugin_dir_path( __FILE__ ) . "includes/admin/funnels.php");

class BeRocket_product_brand extends BeRocket_Framework {
    public static $settings_name = 'br-product_brand-options', $taxonomy_name = 'product_brand';
    const CUSTOM_ADDON = DIRECTORY_SEPARATOR . 'custom_brands_taxonomy' . DIRECTORY_SEPARATOR . 'custom_brands_taxonomy.php';
    const TAXONOMY_OPTION = 'br_brands_taxonomy';

    protected static $instance;
    public $import_export = array();
    protected $plugin_version_capability = 15;
    public $info, $defaults, $values;
    private $attributes;

    private $cache_key = 'br_brands_cache_', $cache_time = 60*60*24, $cache_list = 'br_brands_cache_list';

    function __construct () {
        global $berocket_unique_value;
        $berocket_unique_value = 1;

        $this->info = array(
            'id'          => 19,
            'version'     => BeRocket_product_brand_version,
            'plugin'      => '',
            'slug'        => '',
            'key'         => '',
            'name'        => '',
            'plugin_name' => 'product_brand',
            'has_premium' => false,
            'full_name'   => 'Brands for WooCommerce',
            'norm_name'   => 'Brands',
            'price'       => '24',
            'domain'      => 'brands-for-woocommerce',
            'templates'   => product_brand_TEMPLATE_PATH,
            'plugin_file' => BeRocket_product_brand_file,
            'plugin_dir'  => __DIR__,
        );

        $this->defaults = array(
            'use_cache'                    => 1,
            'thumbnail_display'            => 1,
            'thumbnail_align'              => 'left',
            'thumbnail_fit'                => 'cover',
            'thumbnail_height'             => '',
            'thumbnail_height_units'       => 'px',
            'thumbnail_width'              => 10,
            'thumbnail_width_units'        => '%',
            'banner_display'               => '',
            'banner_align'                 => 'none',
            'banner_fit'                   => 'cover',
            'banner_height'                => '',
            'banner_height_units'          => 'px',
            'banner_width'                 => 100,
            'banner_width_units'           => '%',
            'display_description'          => 1,
            'display_link'                 => 1,
            'link_text'                    => 'Go to the brand website >>',
            'link_open_in_new_tab'         => 1,
            'brand_products_out_of_stock'  => '',
            'related_products_display'     => 1,
            'related_products_columns'     => 3,
            'related_products_per_page'    => 3,
            'related_products_hide_brands' => 1,
            'related_products_order'       => 'asc',
            'related_products_orderby'     => 'title',
            'related_products_slider'      => 1,
            'slider_autoplay'              => 1,
            'slider_autoplay_speed'        => 5000,
            'slider_change_speed'          => 1000,
            'slider_infinite'              => 1,
            'slider_arrows'                => 1,
            'slider_slides_scroll'         => 3,
            'slider_mode'                  => 'slide',
            'slider_ease'                  => 'linear',
            'slider_stop_focus'            => 1,
            'slider_dots'                  => '',
            'slider_dots_color'            => '#00CFFF',
            'slides_to_show'               => '',
            'grayscale_logos'              => '',
            'custom_css'                   => '',
            'global_font_awesome_disable'  => 1,
            'global_fontawesome_version'   => '',
            'script'                       => array(
                'js_page_load' => '',
            ),
            'fontawesome_frontend_disable' => '',
            'fontawesome_frontend_version' => '',
        );

        $this->attributes = array(
            'brand_image_url' => array(
                'type' => 'image',
                "label" => 'Thumbnail',
                'image_name' => 'br_brand_image',
                'default' => '',
            ),
            'brand_banner_url' => array(
                'type' => 'image',
                "label" => 'Banner',
                'image_name' => 'br_brand_banner',
                'default' => '',
            ),
            'br_brand_category' => array(
                'type' => 'category_checklist',
                "label" => 'Categories',
                'description' => 'Product categories',
                'default' => false,
            ),
            'br_brand_tooltip' => array(
                'type' => 'text',
                "label" => 'Tooltip',
                'description' => 'Optional message to pop up on hover or on click',
                'default' => '',
            ),
            'br_brand_related' => array(
                'type' => 'products_selector',
                "label" => 'Related products',
                'description' => 'Products that may be related to this brand',
                'default' => '',
            ),
            'br_brand_order' => array(
                'type' => 'hidden',
                "label" => '',
                'default' => 0,
            ),
            'br_brand_featured' => array(
                'type' => 'checkbox',
                "label" => 'Featured',
                'description' => 'Featured brands can be output first or you may select to show featured brands only',
                'default' => '',
            ),
            'br_brand_url' => array(
                'type' => 'url',
                "label" => 'URL',
                'description' => 'Link to the brand page or to the external website',
                'default' => '',
            ),
        );

        $this->values = array(
            'settings_name' => 'br-product_brand-options',
            'option_page'   => 'br-product_brand',
            'ui_version'     => 2,
            'ui_addons'      => array( 'custom_brands_taxonomy' => array( 'icon' => 'tag' ) ),
            'show_plugin_recommendations' => true,
            'premium_slug'  => 'woocommerce-brands',
            'free_slug'     => 'brands-for-woocommerce',
            'hpos_comp'     => true
        );

        // List of the features missed in free version of the plugin
        $this->feature_list = array();
        $this->framework_data['fontawesome_frontend'] = true;

        $this->active_libraries = array('addons', 'popup');
        // The framework snapshots active add-ons in its constructor, before init.
        $this->select_taxonomy();
        parent::__construct( $this );

        if ( $this->init_validation() ) {
            add_filter( 'berocket_framework_item_content_ajax_button', array( $this, 'ajax_button' ), 10, 6 );

            add_filter( 'berocket_framework_item_content_br_brands_sync', array( 'BeRocket_Brands_Sync', 'field' ) );
            add_action( 'wp_ajax_br_brands_sync', array( 'BeRocket_Brands_Sync', 'ajax' ) );
            add_action( "wp_ajax_br_brands_clear_cache", array ( $this, 'clear_cache_ajax' ) );
            add_action( "wp_ajax_br_get_brands", array ( $this, 'br_get_brands' ) );
            add_action( "wp_ajax_br_get_products", array ( $this, 'br_get_products' ) );
            add_action( "wp_ajax_br_brands_save_order", array ( $this, 'save_order' ) );
            add_action( "wp_ajax_br_brands_save_all_orders", array ( $this, 'save_all_orders' ) );
            add_action( "wp_ajax_brbrand_divi5_preview", array ( $this, 'divi5_preview_ajax' ) );

            add_action( "wp_ajax_br_product_brand_settings_save", array ( $this, 'save_settings' ) );
            add_action( "woocommerce_archive_description", array ( $this, 'description' ), 5 );
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_logo_preset' ) );
            add_action ( "widgets_init", array ( $this, 'widgets_init' ) );

            // WooCommerce handles its own assignments, CSV columns, archives and permalinks.
            if ( self::uses_custom_taxonomy() ) {
                add_action( 'init', array( $this, 'register_taxonomy' ) );
                add_filter( 'woocommerce_structured_data_product', array( $this, 'add_brand_structured_data' ), 99, 2 );
                add_action ( "woocommerce_duplicate_product", array ( $this, 'woocommerce_duplicate_product' ), 10, 2 );

                add_filter( 'woocommerce_product_export_product_default_columns', array ( $this, 'brand_product_export_column_names' ) );
                add_filter( 'woocommerce_product_export_product_column_' . self::$taxonomy_name, array ( $this, 'brand_export_product_column_brand_taxonomy' ), 10, 2 );

                add_filter( 'woocommerce_csv_product_import_mapping_options', array ( $this, 'brand_product_export_column_names' ) );
                add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array ( $this, 'brand_product_import_mapping_default_columns' ) );
                add_filter( 'woocommerce_product_importer_parsed_data', array ( $this, 'brand_product_importer_parsed_data' ), 10, 2 );
                add_filter( 'woocommerce_product_import_inserted_product_object', array ( $this, 'brand_product_import_inserted_product_object' ), 10, 2 );

                add_filter( 'template_include', array( $this, 'template_loader' ) );
                add_action( 'current_screen', array( $this, 'register_permalink_option' ) );
                add_filter( 'parent_file', array( $this, 'select_menu' ) );
                add_filter( 'submenu_file', array( $this, 'select_submenu' ) );
            } else {
                add_action( 'wp', array( $this, 'configure_native_display' ) );
            }
            add_action( 'init', array( $this, 'update_from_older' ) );
            add_filter( 'berocket_filter_filter_type_array', array( $this, 'filter_type_array' ) );
            add_filter( 'BeRocket_updater_menu_order_sub_order', array($this, 'menu_order_sub_order') );

            //WC shortcode compatibility
            add_filter('shortcode_atts_products', array($this, 'wc_shortcode_atts'), 10, 3);
            add_filter('woocommerce_shortcode_products_query', array($this, 'wc_shortcode_query'), 10, 2);

            add_filter( 'br_brands_options_to_update', array($this, 'options_to_update'), 10 );

            add_filter( 'wc_get_template', array($this, 'get_brands_template'), 10, 5 );
            add_filter( 'woocommerce_get_breadcrumb', array($this, 'remove_brand_crumb' ), 20, 2 );
            add_action( 'divi_extensions_init', array($this, 'divi_initialize_extension') );
            add_action( 'et_builder_ready', array($this, 'divi_initialize_current_modules') );
            add_action( 'divi_module_library_modules_dependency_tree', array($this, 'divi_initialize_divi5_modules') );
            add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array($this, 'divi_enqueue_divi5_assets') );
        }
    }

    private function select_taxonomy() {
        $previous = get_option( self::TAXONOMY_OPTION );
        $options = get_option( self::$settings_name );
        $addons = (array) ( $options['addons'] ?? array() );
        // Keep the add-on switch in sync with the framework after a move between operating systems.
        $normalized = array_map( static function ( $file ) {
            return is_string( $file ) ? str_replace( array( '/', '\\' ), DIRECTORY_SEPARATOR, $file ) : $file;
        }, $addons );

        // Activation creates settings even if the merchant never visits the settings page.
        // Mark fresh installs too, so saving with all add-ons off cannot trigger migration.
        if ( false === $previous && is_array( $options ) && ! in_array( self::CUSTOM_ADDON, $normalized, true ) ) {
            $normalized[] = self::CUSTOM_ADDON;
        }
        if ( $normalized !== $addons ) {
            $options['addons'] = $normalized;
            update_option( self::$settings_name, $options );
            wp_cache_delete( self::$settings_name, 'berocket_framework_option' );
        }
        self::$taxonomy_name = in_array( self::CUSTOM_ADDON, $normalized, true ) ? 'berocket_brand' : 'product_brand';
        if ( false === $previous ) {
            add_option( self::TAXONOMY_OPTION, self::$taxonomy_name );
        } elseif ( $previous !== self::$taxonomy_name ) {
            // Wait until the next request has registered exactly the selected taxonomy.
            add_action( 'wp_loaded', array( $this, 'refresh_taxonomy' ) );
        }
    }

    public function refresh_taxonomy() {
        flush_rewrite_rules( false );
        $this->clear_cache( '', true );
        update_option( self::TAXONOMY_OPTION, self::$taxonomy_name );
    }

    public static function uses_custom_taxonomy() {
        return 'berocket_brand' === self::$taxonomy_name;
    }

    public static function order_meta_key() {
        return self::uses_custom_taxonomy() ? 'br_brand_order' : 'order';
    }

    public static function thumbnail_url( $term_id ) {
        if ( self::uses_custom_taxonomy() ) {
            return get_term_meta( $term_id, 'brand_image_url', true );
        }
        $attachment_id = absint( get_term_meta( $term_id, 'thumbnail_id', true ) );
        return $attachment_id ? (string) wp_get_attachment_image_url( $attachment_id, 'full' ) : '';
    }

    /**
     * Supply the first custom brand when WooCommerce or another plugin hasn't provided one.
     */
    public function add_brand_structured_data( $markup, $product = null ) {
        if ( ! is_array( $markup ) || array_key_exists( 'brand', $markup ) || ! ( $product instanceof WC_Product ) ) {
            return $markup;
        }

        $product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
        if ( ! $product_id ) {
            return $markup;
        }

        $terms = get_the_terms( $product_id, self::$taxonomy_name );
        if ( ! is_array( $terms ) || ! $terms ) {
            return $markup;
        }

        $brand = reset( $terms );
        $markup['brand'] = array(
            '@type' => 'Brand',
            'name'  => html_entity_decode( $brand->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
        );
        $logo = self::thumbnail_url( $brand->term_id );
        if ( is_string( $logo ) && preg_match( '~^https?://~i', $logo ) ) {
            $logo = esc_url_raw( $logo, array( 'http', 'https' ) );
            if ( $logo ) {
                $markup['brand']['logo'] = $logo;
            }
        }
        return $markup;
    }

    public function configure_native_display() {
        global $WC_Brands;
        if ( ! $WC_Brands instanceof WC_Brands ) {
            return;
        }
        if ( is_tax( self::$taxonomy_name ) ) {
            remove_action( 'woocommerce_archive_description', array( $WC_Brands, 'brand_description' ) );
        }
        if ( has_action( 'br_brands_show_product' ) && ! empty( $this->get_option()['product_display_brand'] ) ) {
            remove_action( 'woocommerce_product_meta_end', array( $WC_Brands, 'show_brand' ) );
        }
    }

    public function init_translation() {
        if ( self::uses_custom_taxonomy() ) {
            $this->attributes['brand_image_url']['label'] = __( 'Thumbnail', 'brands-for-woocommerce' );
        } else {
            // WooCommerce owns the thumbnail and order on its taxonomy.
            unset( $this->attributes['brand_image_url'], $this->attributes['br_brand_order'] );
        }
        $this->attributes['brand_banner_url']["label"] = __( 'Banner', 'brands-for-woocommerce' );
        $this->attributes['br_brand_category']["label"] = __( 'Categories', 'brands-for-woocommerce' );
        $this->attributes['br_brand_category']["description"] = __( 'Product categories', 'brands-for-woocommerce' );
        $this->attributes['br_brand_tooltip']["label"] = __( 'Tooltip', 'brands-for-woocommerce' );
        $this->attributes['br_brand_tooltip']["description"] = __( 'Optional message to pop up on hover or on click', 'brands-for-woocommerce' );
        $this->attributes['br_brand_related']["label"] = __( 'Related products', 'brands-for-woocommerce' );
        $this->attributes['br_brand_related']["description"] = __( 'Products that may be related to this brand', 'brands-for-woocommerce' );
        $this->attributes['br_brand_featured']["label"] = __( 'Featured', 'brands-for-woocommerce' );
        $this->attributes['br_brand_featured']["description"] = __( 'Featured brands can be output first or you may select to show featured brands only', 'brands-for-woocommerce' );
        $this->attributes['br_brand_url']["label"] = __( 'URL', 'brands-for-woocommerce' );
        $this->attributes['br_brand_url']["description"] = __( 'Link to the brand page or to the external website', 'brands-for-woocommerce' );
    }
    public function init_validation() {
        return ( ( is_plugin_active( 'woocommerce/woocommerce.php' ) || is_plugin_active_for_network( 'woocommerce/woocommerce.php' ) ) && 
            br_get_woocommerce_version() >= 2.1 );
    }
    public function widgets_init() {
        register_widget("berocket_product_brand_widget");
        register_widget("berocket_product_list_widget");
        register_widget("berocket_product_brand_description_widget");
        register_widget("berocket_alphabet_brand_widget");
        register_widget("berocket_product_brands_info_widget");
    }
    public function template_loader( $template ) {
		$find = array( 'woocommerce.php' );
		$file = '';

		if ( is_tax( self::$taxonomy_name ) ) {
			$term = get_queried_object();

			$woocommerce_url = apply_filters( 'woocommerce_template_url', 'woocommerce/' );
            $file   = 'taxonomy-' . $term->taxonomy . '.php';
			$find[] = 'taxonomy-' . $term->taxonomy . '-' . $term->slug . '.php';
			$find[] = $woocommerce_url . 'taxonomy-' . $term->taxonomy . '-' . $term->slug . '.php';
			$find[] = $file;
			$find[] = $woocommerce_url . $file;
		}

		if ( $file ) {
			$template = locate_template( $find );
			if ( ! $template ) $template = product_brand_TEMPLATE_PATH . $file;
		}

		return $template;
	}

    public function get_brands_template( $located, $template_name, $args, $template_path, $default_path ) {
        if ( is_tax( self::$taxonomy_name ) && $template_name == 'loop/result-count.php' ) {
            $located = locate_template( 'woocommerce-' . $this->info['plugin_name'] . '/result-count.php' );
            if ( ! $located ) {
                $located = plugin_dir_path( __FILE__ ) . 'templates/result-count.php';
            }
        }
        return $located;
    }

    public function ajax_button( $html, $field_item, $field_name, $value, $class, $extra ) {
        $html .= '<label>';
        if ( ! empty( $field_item[ 'label_be_for' ] ) ) {
            $html .= "<span class='br_label_be_for'>{$field_item[ 'label_be_for' ]}</span>";
        }
        $html .= "<input type='button' name='$field_name' value='" . htmlentities( $value ) . "' $class $extra />";
        if ( ! empty( $field_item[ 'label_for' ] ) ) {
            $html .= "<span class='br_label_for'>{$field_item[ 'label_for' ]}</span>";
        }
        $html .= '</label>';

        return $html;
    }

	private function product_loop( $query_args, $atts, $loop_name ) {
		global $woocommerce_loop;

		$products                    = new WP_Query( apply_filters( 'woocommerce_shortcode_products_query', $query_args, $atts, $loop_name ) );
		$columns                     = absint( $atts['columns'] );
		$woocommerce_loop['columns'] = $columns;
		$woocommerce_loop['name']    = $loop_name;

		ob_start();
		if ( $products->have_posts() ) {
			?>

			<?php do_action( "woocommerce_shortcode_before_{$loop_name}_loop" ); ?>

			<?php woocommerce_product_loop_start(); ?>

				<?php while ( $products->have_posts() ) : $products->the_post(); ?>

					<?php wc_get_template_part( 'content', 'product' ); ?>

				<?php endwhile; // end of the loop. ?>

			<?php woocommerce_product_loop_end(); ?>

			<?php do_action( "woocommerce_shortcode_after_{$loop_name}_loop" ); ?>

			<?php
		} else {
			do_action( "woocommerce_shortcode_{$loop_name}_loop_no_results" );
		}

		woocommerce_reset_loop();
		wp_reset_postdata();

		return '<div class="woocommerce columns-' . $columns . '">' . ob_get_clean() . '</div>';
	}

    public function register_taxonomy () {
        $permalink_option = get_option( 'berocket_brands_permalink' );
        if( function_exists('wc_get_page_id') ) {
            $shop_page_id = wc_get_page_id( 'shop' );
        } else {
            $shop_page_id = woocommerce_get_page_id( 'shop' );
        }

		$base_slug = $shop_page_id > 0 && get_page( $shop_page_id ) ? get_page_uri( $shop_page_id ) : 'shop';
		$category_base = get_option('woocommerce_prepend_shop_page_to_urls') == "yes" ? trailingslashit( $base_slug ) : '';

		register_taxonomy( self::$taxonomy_name,
			array('product'),
			array(
				'hierarchical'          => true,
				'update_count_callback' => '_update_post_term_count',
				"label"                 => __( 'Brands', 'brands-for-woocommerce'),
				'labels'                => array(
                    'name'                  => __( 'Brands', 'brands-for-woocommerce' ),
                    'back_to_items'         => __( 'Back to Brands', 'brands-for-woocommerce' ),
                    'not_found'             => __( 'No brands found.', 'brands-for-woocommerce' ),
                    'singular_name'         => __( 'Brand', 'brands-for-woocommerce' ),
                    'search_items'          => __( 'Search Brands', 'brands-for-woocommerce' ),
                    'all_items'             => __( 'All Brands', 'brands-for-woocommerce' ),
                    'parent_item'           => __( 'Parent Brand', 'brands-for-woocommerce' ),
                    'parent_item_colon'     => __( 'Parent Brand:', 'brands-for-woocommerce' ),
                    'edit_item'             => __( 'Edit Brand', 'brands-for-woocommerce' ),
                    'update_item'           => __( 'Update Brand', 'brands-for-woocommerce' ),
                    'add_new_item'          => __( 'Add New Brand', 'brands-for-woocommerce' ),
                    'new_item_name'         => __( 'New Brand Name', 'brands-for-woocommerce' )
				),
				'show_ui'               => true,
                'show_in_menu'          => true,
				'show_admin_column'     => true,
				'show_in_nav_menus'     => true,
				'show_in_quick_edit'    => true,
                'show_in_rest'          => true,
				'meta_box_cb'           => 'post_categories_meta_box',
				'capabilities'          => array(
					'manage_terms'          => 'manage_product_terms',
					'edit_terms'            => 'edit_product_terms',
					'delete_terms'          => 'delete_product_terms',
					'assign_terms'          => 'assign_product_terms'
				),

				'rewrite' => array( 
                    'slug' => $category_base . ( empty($permalink_option) ? __( 'brands', 'brands-for-woocommerce' ) : $permalink_option ), 
                    'with_front' => false, 
                    'hierarchical' => true 
                )
			)
		);
    }
    public function init () {
        if ( self::uses_custom_taxonomy() ) {
            add_filter( 'woocommerce_coupon_is_valid', array( $this, 'validate_coupon' ), 10, 3 );
            add_filter( 'woocommerce_coupon_get_discount_amount', array( $this, 'apply_discount' ), null, 5 );
        }

        parent::init();

        $options = $this->get_option();

        BeRocket_tooltip_display::$load_tippy = true;
        add_action('wp_footer', array($this, 'load_scripts_in_footer'), 10);
    }
    public function load_scripts_in_footer() {
        brfr_register_front_assets();

        wp_enqueue_style( 'berocket_product_brand_style' );
        wp_enqueue_style( 'berocket_tippy' );
        wp_enqueue_script( 'berocket_front' );
    }

    public function enqueue_logo_preset() {
        $options = $this->get_option();
        if ( ! empty( $options['grayscale_logos'] ) ) {
            wp_enqueue_style( 'berocket_brand_grayscale_logos', plugins_url( 'css/grayscale-logos.css', __FILE__ ), array(), BeRocket_product_brand_version );
        }
    }
    function wc_get_product_brand_ids( $product_id ) {
        $product_brands = wc_get_product_term_ids( $product_id, self::$taxonomy_name );

        foreach ( $product_brands as $product_cat ) {
            $product_brands = array_merge( $product_brands, get_ancestors( $product_cat, self::$taxonomy_name ) );
        }

        return $product_brands;
    }
    function wc_get_brands_for_coupon( &$coupon ) {
		if ( ! isset( $coupon->in_brands ) && ! isset( $coupon->ex_brands ) ) {
            $coupon->in_brands = get_post_meta( $coupon->get_id(), self::$taxonomy_name, true );
            $coupon->ex_brands = get_post_meta( $coupon->get_id(), 'exclude_berocket_brand', true );
		}

        return $coupon;
    }
    public function validate_coupon( $valid, $coupon, $coupon_class ) {
        if ( ! $valid ) return $valid;

        $valid = false;
        foreach ( $coupon_class->get_items_to_validate() as $item ) {
            if ( $coupon->get_exclude_sale_items() && $item->product && $item->product->is_on_sale() ) {
                continue;
            }
            if( $this->is_coupon_applied_to_product($item->product, $coupon) ) {
                $valid = true;
                break;
            }
        }
        return $valid;
    }
    public function apply_discount($discount, $amount, $cart_item, $single, $coupon) {
        if ( ! is_a( $coupon, 'WC_Coupon' ) || ! $coupon->is_type( array( 'fixed_product', 'percent' ) ) ) {
            return $discount;
        }

        if( $this->is_coupon_applied_to_product($cart_item['data'], $coupon) ) {
            return $discount;
        }

        return 0;
    }
    function is_coupon_applied_to_product($product, $coupon) {
        $this->wc_get_brands_for_coupon($coupon);
        $is_in_brands = ! empty($coupon->in_brands) && is_array($coupon->in_brands) && count($coupon->in_brands) > 0;
        $is_ex_brands = ! empty($coupon->ex_brands) && is_array($coupon->ex_brands) && count($coupon->ex_brands) > 0;
        if ( ! $is_in_brands && ! $is_ex_brands ) {
            return true;
        }
        $product_brands = $this->wc_get_product_brand_ids( $product->get_id() );

        if ( $product->get_parent_id() ) {
            $product_brands = array_merge( $product_brands, $this->wc_get_product_brand_ids( $product->get_parent_id() ) );
        }
        if( ( $is_in_brands && count( array_intersect( $product_brands, $coupon->in_brands ) ) > 0) 
        || (! $is_in_brands && (! $is_ex_brands || count( array_intersect( $product_brands, $coupon->ex_brands ) ) == 0) ) ) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Function adding styles/scripts and settings to admin_init WordPress action
     *
     * @access public
     *
     * @return void
     */
    public function admin_init () {
        parent::admin_init();
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style( 'berocket_widget-colorpicker-style' );
        wp_enqueue_script( 'berocket_widget-colorpicker' );

        global $pagenow;
        if( $pagenow == 'edit-tags.php' && !empty( $_GET['taxonomy'] ) && $_GET['taxonomy'] == self::$taxonomy_name ) {
            if ( ! self::uses_custom_taxonomy() ) {
                // Both sortables would otherwise submit the same drag twice.
                add_action( 'admin_enqueue_scripts', static function () {
                    wp_dequeue_script( 'woocommerce_term_ordering' );
                }, 100 );
            }
            add_filter( 'admin_body_class', static function ( $classes ) {
                return $classes . ' br-brands-term-list';
            } );
        }

        if( in_array( $pagenow, array( 'edit-tags.php', 'term.php' ) )
            && !empty( $_GET['taxonomy'] ) && $_GET['taxonomy'] == self::$taxonomy_name ) {
            wp_enqueue_script( 'berocket_framework_admin' );
            wp_enqueue_style( 'berocket_framework_admin_style' );
            if ( $pagenow === 'edit-tags.php' && $this->settings_ui_version() === 2 ) {
                $this->enqueue_settings_ui_style();
                add_filter( 'admin_body_class', static function ( $classes ) {
                    return $classes . ' br-settings-v2-post-list';
                } );
            }
        }

        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'jquery-ui-autocomplete' );
        wp_enqueue_script( 'berocket_product_brand_admin', plugins_url( 'js/admin.js', __FILE__ ), 
            array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-autocomplete', 'wp-color-picker' ), filemtime( __DIR__ . '/js/admin.js' ) );


        wp_register_style( 'berocket_product_brand_admin_style', plugins_url( 'css/admin.css', __FILE__ ), array(), filemtime( __DIR__ . '/css/admin.css' ) );
        wp_enqueue_style( 'berocket_product_brand_admin_style' );

        wp_localize_script( 'berocket_product_brand_admin', 'brandsHelper',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce('br_brands_admin')
            )
        );

        add_filter( 'berocket_framework_item_content_toggleswitch', array($this, 'toggleswitch'), 10, 8 );

        $taxonomy = self::$taxonomy_name;
        add_action( $taxonomy . '_add_form_fields', array( $this, 'add_field' ) );
        add_action( $taxonomy . '_edit_form_fields', array( $this, 'edit_field' ), 10, 2 );
		add_action( 'created_term', array( $this, 'field_save' ), 10, 3 );
		add_action( 'edit_term', array( $this, 'field_save' ), 10, 3 );
        add_action( 'edit_term', array( $this, 'clear_cache_on_edit_brand' ), 10, 3 );
        add_action( 'created_term', array( $this, 'clear_cache_on_edit_brand' ), 10, 3 );
        add_action( 'delete_term', array( $this, 'clear_cache_on_edit_brand' ), 10, 3 );
        add_action( 'edit_post', array( $this, 'clear_cache_on_edit_post' ), 10, 2 );
        add_action( 'save_post', array( $this, 'clear_cache_on_edit_post' ), 10, 2 );
        if ( self::uses_custom_taxonomy() ) {
            add_filter( 'woocommerce_product_filters', array( $this, 'product_filter' ) );
            add_action( 'woocommerce_coupon_options_usage_restriction', array( $this, 'coupon_field' ) );
            add_action( 'woocommerce_coupon_options_save', array( $this, 'save_coupon' ) );
            add_filter( 'woocommerce_screen_ids', array( $this, 'woocommerce_screen_ids' ) );
        }

        add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'brand_custom_columns' ), 20, 3 );
        add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'brand_columns' ), 20 );
        add_filter( "manage_edit-{$taxonomy}_sortable_columns", array( $this, 'brand_sortable_columns' ) );
        add_action( 'pre_get_terms', array( $this, 'pre_get_brands' ), 5 );
    }

    public function toggleswitch( $html, $field_item, $field_name, $value, $class, $extra, $option_values, $option_deault_values ) {
        $checked = !empty( $option_values ) ? ' checked="checked" ' : '';
        $fade_label = esc_html( $field_item['label_be_for'] );
        $slide_label = esc_html( $field_item['label_for'] );
        $slide_accessible_label = esc_attr( $field_item['label_for'] );
        $html .= "<label class='br_toggleswitch'>
            <span>$fade_label</span>
            <input type='checkbox' role='switch' aria-label='$slide_accessible_label' name='$field_name' value='{$field_item['value']}' $checked $class $extra />
            <span>$slide_label</span>
        </label>";
        return $html;
    }

    public function brand_columns( $columns ) {
        if ( ! self::uses_custom_taxonomy() ) {
            $columns['order'] = __( 'Order', 'brands-for-woocommerce' );
            return $columns;
        }
        $name_position = array_search( 'name', array_keys( $columns ), true );
        $thumbnail = array( 'brand_thumbnail' => __( 'Thumbnail', 'brands-for-woocommerce' ) );
        if ( false === $name_position ) {
            $columns += $thumbnail;
        } else {
            $offset = $name_position + 1;
            $columns = array_slice( $columns, 0, $offset, true ) + $thumbnail + array_slice( $columns, $offset, null, true );
        }
        $columns['brand_description'] = __( 'Description', 'brands-for-woocommerce' );
        $columns['order'] = __( 'Order', 'brands-for-woocommerce' );
        unset( $columns['description'] );
        return $columns;
    }

    public function brand_sortable_columns( $columns ) {
        $columns['order'] = array( 'Order' );
        return $columns;
    }

    public function brand_custom_columns( $value, $name, $term_id ) {
        if ( 'brand_thumbnail' === $name ) {
            $image_url = esc_url( self::thumbnail_url( $term_id ) );
            if ( '' === $image_url ) {
                return '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No thumbnail', 'brands-for-woocommerce' ) . '</span>';
            }
            return '<img src="' . $image_url . '" alt="" width="48" height="48" loading="lazy" decoding="async" />';
        } else if ( $name == 'brand_description' ) {
            $value = wp_trim_words( term_description( $term_id ), 15 );
        } else if ( $name == 'order' ) {
            $order = (int) get_term_meta( $term_id, self::order_meta_key(), true );
            $term_id = (int) $term_id;
            $saving_title = esc_html__( 'Saving...', 'brands-for-woocommerce' );
            $save_title = esc_attr__( 'Save', 'brands-for-woocommerce' );
            $prev_title = esc_attr__( 'Level up', 'brands-for-woocommerce' );
            $next_title = esc_attr__( 'Level down', 'brands-for-woocommerce' );
            $order_label = esc_attr__( 'Order position', 'BeRocket_domain' );
            $nonce = esc_attr( wp_create_nonce( 'br_brands_save_order' ) );

            return "<div class='berocket_brand_sortable_tax berocket_sortable_controls'>
                <a href='#order-up' class='berocket_tax_set_new_sortable berocket_post_set_new_sortable br_brand_order' aria-label='$prev_title'>
                    <i class='fa fa-arrow-up' aria-hidden='true'></i>
                </a>
                <span class='berocket_tax_set_new_sortable_input berocket_post_set_new_sortable_input'>
                    <input class='br_brand_order_input' type='number' min='0' value='$order' aria-label='$order_label' />
                    <a class='berocket_tax_set_new_sortable_set berocket_post_set_new_sortable_set br_brand_order_save fa fa-arrow-circle-right' data-nonce='$nonce' data-term_id='$term_id' href='#order-set' aria-label='$save_title'></a>
                    <span class='br_brand_order_wait'>$saving_title</span>
                </span>
                <a href='#order-down' class='berocket_tax_set_new_sortable berocket_post_set_new_sortable br_brand_order' aria-label='$next_title'>
                    <i class='fa fa-arrow-down' aria-hidden='true'></i>
                </a>
                <i class='fa fa-bars berocket_sortable_handle br-brands-sortable-handler' aria-hidden='true'></i>
            </div>";
        }
        return $value;
    }

    public function pre_get_brands( $query ) {
        global $pagenow;
        if ( ! is_admin()
             || $pagenow !== 'edit-tags.php'
             || ! is_array( $query->query_vars['taxonomy'] ?? null )
             || ! isset( $query->query_vars['taxonomy'][0] )
             || $query->query_vars['taxonomy'][0] !== self::$taxonomy_name ) {
            return $query;
        }

        if ( ! self::uses_custom_taxonomy() ) {
            // Let WooCommerce build its native LEFT JOIN, including brands without order metadata.
            if ( empty( $_GET['orderby'] ) || 'Order' === $_GET['orderby'] ) {
                $query->query_vars['orderby'] = 'menu_order';
                $query->query_vars['order'] = in_array( $_GET['order'] ?? '', array( 'DESC', 'desc' ), true ) ? 'DESC' : 'ASC';
            }
            return $query;
        }

        if( empty($_GET['orderby']) ) {
            $_GET['orderby'] = 'Order';
        } 
        if( empty($_GET['order']) ) {
            $_GET['order'] = 'ASC';
        }

        if ( !empty( $_GET['orderby'] ) && $_GET['orderby'] == 'Order' ) {
            $query->query_vars['orderby'] = 'order_clause';
            $query->query_vars['order'] = isset($_GET['order']) ? $_GET['order'] : "asc";
            // the OR relation and the NOT EXISTS clause allow for terms without a meta_value at all
            $args = array(
                'order_clause' => array(
                    'key' => 'br_brand_order',
                    'type' => 'NUMERIC'
                )
            );
            $query->meta_query = new WP_Meta_Query( $args );
        }
        return $query;
    }

    public function woocommerce_screen_ids($screens) {
        $screens[] = 'edit-' . self::$taxonomy_name;
        return $screens;
    }
    public function register_permalink_option() {
        $screen = get_current_screen();

        if($screen->id == 'options-permalink') {
            $this->save_permalink_option();
            $this->_register_permalink_option();
        }
    }
    public function _register_permalink_option() {
        add_settings_section(
            'berocket_permalinks_brand',
            $this->info['norm_name'],
            array($this, 'permalink_input_section'),
            'permalink'
        );
    }
    function permalink_input_section() {
        set_query_var( 'norm_name', $this->info['norm_name'] );
        $this->br_get_template_part( 'permalink_option' );
    }

    public function save_permalink_option() {
        if ( ! isset( $_POST['berocket_brands_permalink'] ) ) return;
        if ( ! current_user_can( 'manage_options' ) ) return;
        if ( empty( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ) ) return;

        check_admin_referer( 'update-permalink' );
        $option_values = sanitize_title_with_dashes( wp_unslash( $_POST['berocket_brands_permalink'] ) );
        update_option( 'berocket_brands_permalink', $option_values );
    }

    private function get_fields( $term_id = false ) {
        // WordPress already provides the table for edit rows.
        $fields = '';
        foreach ( $this->attributes as $name => $attribute ) {
            $value = $term_id ? get_term_meta( $term_id, $name, true ) : 
                ( isset( $attribute['default'] ) ? $attribute['default'] : '' );
            $type = $attribute['type'];
            $name_attr = esc_attr( $name );
            $type_attr = esc_attr( $type );
            $label = esc_html( $attribute['label'] );
            $value_attr = is_scalar( $value ) ? esc_attr( $value ) : '';

            $fields .= ! $term_id ?
                    "<div class='form-field term-{$name_attr}-wrap'>
                        <label class='br_brand_{$type_attr}' for='{$name_attr}'>{$label}</label>"
                    : "<tr class='form-field term-{$name_attr}-wrap'>
                        <th scope='row'><label class='br_brand_{$type_attr}' for='{$name_attr}'>{$label}</label></th>
                        <td>";

            switch ( $type ) {
                case 'image':
                    $image_value = is_scalar( $value ) ? esc_url_raw( $value ) : '';
                    $select_upload = $value ? 
                        berocket_font_select_upload( '', 'br_brand_options_ajax_load_icon', $attribute['image_name'], $image_value, false)
                        : berocket_font_select_upload( '', 'br_brand_options_ajax_load_icon', $attribute['image_name'], '', false);
                    $fields .=  
                        "<div id='{$name_attr}' class='br_brands_image'>$select_upload</div>";
                    break;
                 
                case 'color':
                    $fields .=  
                        "<input type='text' id='{$name_attr}' name='{$name_attr}' value='{$value_attr}' class='br_brand_colorpicker' />";
                    break;
                 
                case 'checkbox':
                    $is_checked = empty( $value ) ? '' : 'checked="checked"';
                    $fields .=  
                        "<input type='checkbox' id='{$name_attr}' name='{$name_attr}' value='1' $is_checked />";
                    break;
                 
                case 'products_selector':
                    $fields .=  br_products_selector( $name, $value, array(
                        'type' => 'products',
                        'name' => $name,
                        'value' => $value,
                    ));
                    break;

                case 'category_checklist':
                    $cat_ids = empty( $value ) || ! is_array( $value ) ? array() : array_filter( array_map( function( $v ) {
                        $term = get_term_by( 'name', $v, 'product_cat' );
                        return $term instanceof WP_Term ? $term->term_id : 0;
                    }, $value ) );

                    $fields .=  '<ul class="br_brand_product_categories">' 
                        . wp_terms_checklist( 0, array( 
                            'taxonomy'      => 'product_cat', 
                            'walker'        => new Br_Walker_Category_Checklist,
                            'selected_cats' => $cat_ids, 
                            'checked_ontop' => false,
                            'echo'          => false, 
                        ) ) . '</ul>';
                    break;

                default:
                    $args = empty( $attribute['attributes'] ) ? '' 
                        : implode( ' ', array_map( function( $key, $value ) { return esc_attr( $key ) . "='" . esc_attr( $value ) . "'";},
                            array_keys( $attribute['attributes'] ), $attribute['attributes'] ) );
                    $fields .= "<input name='{$name_attr}' id='{$name_attr}' type='{$type_attr}' value='{$value_attr}' $args />";
                    break;
             }
            if ( !empty( $attribute['description'] ) ) {
                $fields .= '<p>' . esc_html( $attribute['description'] ) . '</p>';
            }
            $fields .= ! $term_id ? '</div>' : '</td></tr>';
        }
        $fields .= wp_nonce_field( 'br_brand_fields_' . self::$taxonomy_name, 'br_brand_fields_nonce', false, false );
        return $fields;
    }

    public function add_field () {
        echo $this->get_fields();
    }

    public function edit_field ( $term, $taxonomy ) {
        echo $this->get_fields( $term->term_id );
    }

    public function field_save( $term_id, $tt_id, $taxonomy ) {
        if ( $taxonomy !== self::$taxonomy_name || ! current_user_can( 'edit_term', $term_id ) ) return;
        // Quick edit, imports and REST requests do not submit the extra fields.
        if ( empty( $_POST['br_brand_fields_nonce'] ) ||
            ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['br_brand_fields_nonce'] ) ), 'br_brand_fields_' . $taxonomy ) ) {
            return;
        }
        foreach ( $this->attributes as $name => $attribute ) {
            switch ( $attribute['type'] ) {
                case 'image':
                    $image_name = $attribute['image_name'];
                    if ( isset( $_POST[$image_name] ) ) {
                        $image_url = is_scalar( $_POST[$image_name] ) ? esc_url_raw( wp_unslash( $_POST[$image_name] ) ) : '';
                        update_term_meta( $term_id, $name, $image_url );
                    }
                    break;
             
                case 'checkbox':
                    update_term_meta( $term_id, $name, empty( $_POST[$name] ) ? 0 : 1 );
                    break;

                case 'category_checklist':
                    $categories = array();
                    $posted_categories = isset( $_POST[$name]['product_cat'] ) && is_array( $_POST[$name]['product_cat'] )
                        ? wp_unslash( $_POST[$name]['product_cat'] )
                        : array();
                    foreach ( $posted_categories as $category_name ) {
                        $category_name = sanitize_text_field( $category_name );
                        $category = get_term_by( 'name', $category_name, 'product_cat' );
                        if ( $category instanceof WP_Term ) {
                            $categories[] = $category->name;
                        }
                    }
                    update_term_meta( $term_id, $name, wp_slash( array_values( array_unique( $categories ) ) ) );
                    break;

                case 'products_selector':
                    $products = isset( $_POST[$name] ) ? (array) wp_unslash( $_POST[$name] ) : array();
                    $products = array_values( array_unique( array_filter( array_map( 'absint', $products ) ) ) );
                    update_term_meta( $term_id, $name, $products );
                    break;

                default:
                    if ( isset( $_POST[$name] ) ) {
                        $posted_value = is_scalar( $_POST[$name] ) ? wp_unslash( $_POST[$name] ) : '';
                        if ( 'url' === $attribute['type'] ) {
                            $posted_value = esc_url_raw( $posted_value );
                        } elseif ( 'hidden' === $attribute['type'] ) {
                            $posted_value = absint( $posted_value );
                        } elseif ( 'color' === $attribute['type'] ) {
                            $posted_value = sanitize_hex_color( $posted_value );
                        } else {
                            $posted_value = sanitize_text_field( $posted_value );
                        }
                        update_term_meta( $term_id, $name, wp_slash( $posted_value ) );
                    }
                    break;
            }
        }

        if ( self::uses_custom_taxonomy() && ! metadata_exists( 'term', $term_id, 'br_brand_order' ) ) {
            add_term_meta( $term_id, 'br_brand_order', 0 );
        }
    }

    public function clear_cache_on_edit_brand( $term_id, $tt_id, $taxonomy ) {
        if ( $taxonomy != self::$taxonomy_name ) return;
        $this->clear_cache();
    }

    public function clear_cache_on_edit_post( $post_ID, $post ) {
        $this->clear_cache();
    }

    public function description() {
        if( ! is_tax( self::$taxonomy_name ) ) {
            return;
        }
        $term = get_queried_object();
        if ( ! $term instanceof WP_Term || self::$taxonomy_name !== $term->taxonomy ) {
            return;
        }
        $options = $this->get_option();
        if ( empty( $options['link_text'] ) ) $options['link_text'] = $this->defaults['link_text'];
        
        set_query_var( 'options', $options );
        set_query_var( 'brand_term', $term );
        set_query_var( 'brand_banner', get_term_meta( $term->term_id, 'brand_banner_url', true ) );
        set_query_var( 'brand_thumbnail', self::thumbnail_url( $term->term_id ) );
        set_query_var( 'brand_url', get_term_meta( $term->term_id, 'br_brand_url', true ) );
        set_query_var( 'tooltip', BeRocket_product_brand::get_tooltip( $term->term_id ) );

        $this->br_get_template_part( 'description' );
        remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
        remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
    }
	public function product_filter( $filters ) {
		global $wp_query;

		$current_product_brand = (! empty( $wp_query->query[self::$taxonomy_name] ) ? $wp_query->query[self::$taxonomy_name] : '');
		$terms = get_terms( self::$taxonomy_name );

		if ( empty($terms) ) {
			return $filters;
		}
		$args                  = array(
			'pad_counts'         => 1,
			'count'              => 1,
			'hierarchical'       => 1,
			'hide_empty'         => 1,
			'show_uncategorized' => 1,
			'orderby'            => 'name',
			'selected'           => $current_product_brand,
			'menu_order'         => false
		);

		$filters = $filters . PHP_EOL;
        $taxonomy_name = self::$taxonomy_name;
		$filters .= "<select name='$taxonomy_name' class='dropdown_berocket_brand'>";
		$filters .= '<option value="" ' .  selected( $current_product_brand, '', false ) . '>' . __( 'Select a brand', 'brands-for-woocommerce' ) . '</option>';
		$filters .= wc_walk_category_dropdown_tree( $terms, 0, $args );
		$filters .= "</select>";

		return $filters;
	}
	public function coupon_field () {
		global $post;
        $categories = get_terms( self::$taxonomy_name, 'orderby=name&hide_empty=0' );
		?>
        <div class="options_group">
		<p class="form-field">
            <label for="berocket_brand"><?php _e( 'Product brands', 'brands-for-woocommerce' ); ?></label>
            <select id="berocked_brand" name="berocket_brand[]" style="width: 50%;"  class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php _e( 'Any brand', 'brands-for-woocommerce' ); ?>">
                <?php
                    $category_ids = (array) get_post_meta( $post->ID, self::$taxonomy_name, true );
                    if ( $categories && is_array($categories) ) foreach ( $categories as $cat ) {
                        echo '<option value="' . esc_attr( $cat->term_id ) . '"' . selected( in_array( $cat->term_id, $category_ids ), true, false ) . '>' . esc_html( $cat->name ) . '</option>';
                    }
                ?>
            </select>
            <?php 
            if( function_exists('wc_help_tip') ) {
                echo wc_help_tip( __( 'Products with these brands will be discounted', 'brands-for-woocommerce' ) );
            } ?>
        </p>
		<p class="form-field">
            <label for="exclude_berocket_brand"><?php _e( 'Exclude brands', 'brands-for-woocommerce' ); ?></label>
            <select id="exclude_berocked_brand" name="exclude_berocket_brand[]" style="width: 50%;"  class="wc-enhanced-select" multiple="multiple" data-placeholder="<?php _e( 'No brands', 'brands-for-woocommerce' ); ?>">
                <?php
                    $category_ids = (array) get_post_meta( $post->ID, 'exclude_berocket_brand', true );

                    if ( $categories && is_array($categories) ) foreach ( $categories as $cat ) {
                        echo '<option value="' . esc_attr( $cat->term_id ) . '"' . selected( in_array( $cat->term_id, $category_ids ), true, false ) . '>' . esc_html( $cat->name ) . '</option>';
                    }
                ?>
            </select>
            <?php 
            if( function_exists('wc_help_tip') ) {
                echo wc_help_tip( __( 'Products with these brands will not be discounted', 'brands-for-woocommerce' ) );
            } ?>
        </p>
        </div>
		<?php
	}
    public function save_coupon($post_id) {
		$berocket_brand         = empty( $_POST[self::$taxonomy_name] ) ? array() : $_POST[self::$taxonomy_name];
		$exclude_berocket_brand = empty( $_POST['exclude_berocket_brand'] ) ? array() : $_POST['exclude_berocket_brand'];

		// Save
		update_post_meta( $post_id, self::$taxonomy_name, $berocket_brand );
		update_post_meta( $post_id, 'exclude_berocket_brand', $exclude_berocket_brand );
    }
    public function admin_menu() {
        if( parent::admin_menu() ) {
            add_submenu_page(
                'woocommerce',
                __( $this->info[ 'norm_name' ] . ' settings', $this->info[ 'domain' ] ),
                __( $this->info[ 'norm_name' ], $this->info[ 'domain' ] ),
                'manage_options',
                $this->values[ 'option_page' ],
                array(
                    $this,
                    'option_form'
                )
            );
        }
    }

    public function admin_settings( $tabs_info = array(), $data = array() ) {
        $align_options = array(
            array("value" => "none",  "text" => __( 'none', 'brands-for-woocommerce' )),
            array("value" => "left",  "text" => __( 'Left', 'brands-for-woocommerce' )),
            array("value" => "right", "text" => __( 'Right', 'brands-for-woocommerce' )),
        );

        parent::admin_settings(
            array(
                'General' => array(
                    'icon' => 'cog',
                    'name' => __( 'General', 'brands-for-woocommerce' ),
                ),
                'Brand Page' => array(
                    'icon' => 'sitemap',
                    'name' => __( 'Brand Page', 'brands-for-woocommerce' ),
                ),
                'Slider' => array(
                    'icon' => 'arrows-h',
                    'name' => __( 'Slider', 'brands-for-woocommerce' ),
                ),
                'CSS'     => array(
                    'icon' => 'css3',
                    'name' => __( 'CSS', 'brands-for-woocommerce' ),
                ),
                'Addons' => array(
                    'icon'  => 'cog',
                    'name' => __( 'Addons', 'brands-for-woocommerce' ),
                ),
                'All Brands' => array(
                    'icon' => 'tags',
                    'name' => __( 'All Brands', 'brands-for-woocommerce' ),
                    'link' => esc_url( admin_url( $this->brands_admin_path() ) ),
                ),
            ),
            array(
            'General' => array(
                'cache' => array(
                    "label" => __('Use cache', 'brands-for-woocommerce'),
                    "tr_class" => "br_use_cache",
                    "items" => array(
                        'use_cache' => array(
                            "type"  => "checkbox",
                            // "label" => __('Use cache', 'brands-for-woocommerce'),
                            "class" => "br_brands_display_options",
                            "name"  => "use_cache",
                            "value" => $this->defaults['use_cache'],
                        ),
                        'clear_cache' => array(
                            "type"  => "ajax_button",
                            // "label_be_for" => __('Clear cache', 'brands-for-woocommerce'),
                            "label_for" => __('Clear cache after update shortcodes and widgets', 'brands-for-woocommerce'),
                            "name"  => "clear_cache",
                            'extra' => ' id="br_brands_clear_cache" data-nonce="' . wp_create_nonce('br_brands_clear_cache') . '"data-process="' . __('Clearing...', 'brands-for-woocommerce') . '" data-done="' . __('Cleared', 'brands-for-woocommerce') . '"',
                            'class' => 'button action',
                            "value" => __( 'Clear', 'brands-for-woocommerce' ),
                        ),
                    ),
                ),
                'sync_brands' => array(
                    'label' => __( 'Sync Brands', 'brands-for-woocommerce' ),
                    'type'  => 'br_brands_sync',
                    'name'  => 'sync_brands',
                    'ui_full_width' => true,
                    'value' => '',
                ),
                'shortcodes_explanation' => array(
                    "section"  => "shortcodes_explanation",
                ),
            ),
            'Brand Page' => array(
                'display_description' => array(
                    "type"  => "checkbox",
                    "label" => __('Display description', 'brands-for-woocommerce'),
                    "name"  => "display_description",
                    "value" => $this->defaults['display_description'],
                ),
                'thumbnail' => brfr_image_options( array( 
                    'name' => 'thumbnail', 
                    "label" => __('Thumbnail', 'brands-for-woocommerce'), 
                    'defaults' => $this->defaults, 
                    'align_options' => $align_options ) 
                ),
                'banner' => brfr_image_options( array(
                    'name' => 'banner', 
                    "label" => __('Banner', 'brands-for-woocommerce'), 
                    'defaults' =>  $this->defaults, 
                    'align_options' => $align_options ) 
                ),
                'external_link' => array(
                    "label" => __('External link', 'brands-for-woocommerce'),
                    "tr_class" => "br_nowrap_label",
                    "items" => array(
                        'display_link' => array(
                            "type"         => "checkbox",
                            "label_be_for" => __('Display (if URL for the brand is set)', 'brands-for-woocommerce'),
                            "class"        => "br_brands_display_options",
                            "name"         => "display_link",
                            "value"        => $this->defaults['display_link'],
                        ),
                        'link_text' => array(
                            "type"         => "text",
                            "label_be_for" => __('Text', 'brands-for-woocommerce'),
                            "name"         => "link_text",
                            "value"        => $this->defaults['link_text'],
                        ),
                        'link_open_in_new_tab' => array(
                            "type"         => "checkbox",
                            "label_be_for" => __('Open in new tab', 'brands-for-woocommerce'),
                            "name"         => "link_open_in_new_tab",
                            "value"        => $this->defaults['link_open_in_new_tab'],
                        ),
                    ),
                ),
                'related_products' => array(
                    "label" => __('Related products', 'brands-for-woocommerce'),
                    "tr_class" => "br_nowrap_label",
                    "items" => array(
                        'related_products_display' => array(
                            "type"  => "checkbox",
                            "label_be_for" => __('Display', 'brands-for-woocommerce'),
                            "name"  => "related_products_display",
                            "value" => $this->defaults['related_products_display'],
                            "class" => "br_brands_display_options",
                        ),
                        'brand_products_out_of_stock' => array(
                            "type"  => "selectbox",
                            "label_be_for" => __('Out of stosck products', 'brands-for-woocommerce'),
                            "name"  => "brand_products_out_of_stock",
                            "value" => $this->defaults['brand_products_out_of_stock'],
                            "options"      => array(
                                array( 'value' => '', 'text' => __( 'Show as usual', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'date', 'text' => __( 'Show last', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'modified', 'text' => __( 'Show first', 'brands-for-woocommerce' ) ),
                            ),
                        ),
                        'related_products_columns' => array(
                            "type"         => "number",
                            "label_be_for" => __('Columns', 'brands-for-woocommerce'),
                            "name"         => "related_products_columns",
                            "value"        => $this->defaults['related_products_columns'],
                            "class"        => "br_brand_number",
                        ),
                        'related_products_per_page' => array(
                            "type"         => "number",
                            "label_be_for" => __('Products per page (blank for all)', 'brands-for-woocommerce'),
                            "name"         => "related_products_per_page",
                            "value"        => $this->defaults['related_products_per_page'],
                            "class"        => "br_brand_number",
                            "extra"        => "placeholder='" . __( 'All', 'brands-for-woocommerce' ) . "'",
                        ),
                        'related_products_orderby' => array(
                            "type"         => "selectbox",
                            "label_be_for" => __('Order by', 'brands-for-woocommerce'),
                            "name"         => "related_products_order_by",
                            "options"      => array(
                                array( 'value' => 'title', 'text' => __( 'Product title', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'name', 'text' => __( 'Product name', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'date', 'text' => __( 'Date of creation', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'modified', 'text' => __( 'Last modified date', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'rand', 'text' => __( 'Random', 'brands-for-woocommerce' ) ),
                            ),
                            "value" => $this->defaults['related_products_orderby'],
                        ),
                        'related_products_order' => array(
                            "type"  => "selectbox",
                            "name"  => "related_products_order",
                            "options"  => array(
                                array( 'value' => 'asc', 'text' => __( 'Asc', 'brands-for-woocommerce' ) ),
                                array( 'value' => 'desc', 'text' => __( 'Desc', 'brands-for-woocommerce' ) ),
                            ),
                            "value" => $this->defaults['related_products_order'],
                        ),
                        'related_products_slider' => array(
                            "type"         => "checkbox",
                            "label_be_for" => __('Slider', 'brands-for-woocommerce'),
                            "name"         => "related_products_slider",
                            "value"        => $this->defaults['related_products_slider'],
                        ),
                        'related_products_hide_brands' => array(
                            "type"         => "checkbox",
                            "label_be_for" => __('Hide brands', 'brands-for-woocommerce'),
                            "name"         => "related_products_hide_brands",
                            "value"        => $this->defaults['related_products_hide_brands'],
                        ),
                    ),
                ),
            ),
            'Slider' => array(
                'slider_autoplay' => array(
                    "type"  => "checkbox",
                    "label" => __('Autoplay', 'brands-for-woocommerce'),
                    "name"  => "slider_autoplay",
                    "extra" => " id='br_slider_autoplay'",
                    "class" => "br_has_dependent_options",
                    "value" => $this->defaults['slider_autoplay'],
                ),
                'slider_autoplay_speed' => array(
                    "type"  => "number",
                    "label" => __('Autoplay Speed', 'brands-for-woocommerce'),
                    "label_for" => __('ms', 'brands-for-woocommerce'),
                    "name"  => "slider_autoplay_speed",
                    "class" => "br_slider_autoplay_dependent",
                    "value" => $this->defaults['slider_autoplay_speed'],
                ),
                'slider_change_speed' => array(
                    "type"  => "number",
                    "label" => __('Slide change speed', 'brands-for-woocommerce'),
                    "label_for" => __('ms', 'brands-for-woocommerce'),
                    "name"  => "slider_change_speed",
                    "value" => $this->defaults['slider_change_speed'],
                ),
                'slider_infinite' => array(
                    "type"  => "checkbox",
                    "label" => __('Infinite', 'brands-for-woocommerce'),
                    "name"  => "slider_infinite",
                    "value" => $this->defaults['slider_infinite'],
                ),
                'slider_arrows' => array(
                    "type"  => "checkbox",
                    "label" => __('Show Arrows', 'brands-for-woocommerce'),
                    "name"  => "slider_arrows",
                    "value" => $this->defaults['slider_arrows'],
                ),
                'slider_slides_scroll' => array(
                    "type"  => "number",
                    "label" => __('Brands to Scroll', 'brands-for-woocommerce'),
                    "label_for" => __('maximum brands to scroll for the widget is number of brands per page for this widget', 'brands-for-woocommerce'),
                    "name"  => "slider_slides_scroll",
                    "value" => $this->defaults['slider_slides_scroll'],
                ),
                'slider_mode' => array(
                    "type"  => "toggleswitch",
                    "label" => __('Change slide mode', 'brands-for-woocommerce'),
                    "label_for" => __('Slide', 'brands-for-woocommerce'),
                    "label_be_for" => __('Fade', 'brands-for-woocommerce'),
                    "tr_class" => "br_nowrap_label",
                    "name"  => "slider_mode",
                    "value" => $this->defaults['slider_mode'],
                ),
                'slider_ease' => array(
                    "type"  => "selectbox",
                    "label" => __('Easing', 'brands-for-woocommerce'),
                    "name"  => "slider_ease",
                    "options"  => array(
                        array('value' => 'linear', 'text' => __( 'Linear', 'brands-for-woocommerce' ) ),
                        array('value' => 'ease', 'text' => __( 'Ease', 'brands-for-woocommerce' ) ),
                        array('value' => 'ease-in', 'text' => __( 'Ease in', 'brands-for-woocommerce' ) ),
                        array('value' => 'ease-out', 'text' => __( 'Ease out', 'brands-for-woocommerce' ) ),
                        array('value' => 'ease-in-out', 'text' => __( 'Ease in-out', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(.22,.68,0,1.71)', 'text' => __( 'Cubic Bezier 1', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(.57,.21,.69,1.25)', 'text' => __( 'Cubic Bezier 2', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(0.600,-0.280,0.735,0.045)', 'text' => __( 'Cubic Bezier 3', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(.99,.01,.99,.01)', 'text' => __( 'Cubic Bezier 4', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(.99,.62,.56,.01)', 'text' => __( 'Cubic Bezier 5', 'brands-for-woocommerce' ) ),
                        array('value' => 'cubic-bezier(.59,1.75,.32,-0.61)', 'text' => __( 'Cubic Bezier 6', 'brands-for-woocommerce' ) ),
                    ),
                    "value" => $this->defaults['slider_ease'],
                ),
                'slider_stop_focus' => array(
                    "type"  => "checkbox",
                    "label" => __('Stop Autoscroll on Focus', 'brands-for-woocommerce'),
                    "name"  => "slider_stop_focus",
                    "value" => $this->defaults['slider_stop_focus'],
                ),
                'slider_dots' => array(
                    "type"  => "checkbox",
                    "label" => __('Show dots', 'brands-for-woocommerce'),
                    "name"  => "slider_dots",
                    "extra" => " id='br_slider_dots'",
                    "class" => "br_has_dependent_options",
                    "value" => 1,
                ),
                'slider_dots_color' => array(
                    "type"  => "color",
                    "label" => __('Dots color', 'brands-for-woocommerce'),
                    "name"  => "slider_dots_color",
                    "class" => "br_slider_dots_dependent",
                    "value" => $this->defaults['slider_dots_color'],
                ),
            ),
            'CSS'     => array(
                array(
                    "type"      => "checkbox",
                    "label"     => __( 'Grayscale brand logos', 'brands-for-woocommerce' ),
                    "label_for" => __( 'Show the original colors on hover or focus.', 'brands-for-woocommerce' ),
                    "name"      => "grayscale_logos",
                    "value"     => 1,
                ),
                array(
                    "type"  => "textarea",
                    "label" => __('Custom CSS', 'brands-for-woocommerce'),
                    "name"  => "custom_css",
                ),
            ),
            'Addons'     => array(
                array(
                    "label"   => '',
                    'section' => 'addons'
                ),
            ),
        ) );
    }
    public function section_shortcodes_explanation() {
        $html = '<th scope="row" style="vertical-align: top;">' . __('Shortcodes: click to expand', 'brands-for-woocommerce') . '</th>
            <td>
                <ul class="br_shortcode_info">';
        $shortcodes_info = apply_filters('brbrands_section_shortcodes_explanation_list', array());
        $html .= implode('', $shortcodes_info);
        $html .= '</ul>
            </td>';
        return $html;
    }

    public function filter_type_array($filter_type_array) {
        $filter_type_array[self::$taxonomy_name] = array(
            'name' => __('Brands', 'brands-for-woocommerce'),
            'sameas' => 'custom_taxonomy',
            'attribute' => self::$taxonomy_name,
        );
        return $filter_type_array;
    }
    private function brands_admin_path() {
        return 'edit-tags.php?taxonomy=' . self::$taxonomy_name . '&post_type=product'
            . ( self::uses_custom_taxonomy() ? '&menu=berocket_account' : '' );
    }

    public function menu_order_sub_order($new_sub_order) {
        $new_sub_order[ 'br-product_brand' ][] = array(
            "<span class='berocket_admin_menu_custom_post_submenu'>" . __( 'All Brands', 'brands-for-woocommerce' ) . "</span>",
            'edit_posts',
            $this->brands_admin_path(),
            'Brands',
        );
        return $new_sub_order;
    }
    function select_menu($file) {
        global $plugin_page, $submenu_file;
        if( $submenu_file == htmlentities('edit-tags.php?taxonomy=berocket_brand&post_type=product') ) {
            $plugin_page = 'berocket_account';
        }
        return $file;
    }
    function select_submenu($submenu_file) {
        if( $submenu_file == htmlentities('edit-tags.php?taxonomy=berocket_brand&post_type=product') ) {
            return $this->brands_admin_path();
        }
        return $submenu_file;
    }
    function activation() {
        parent::activation();
        if ( self::uses_custom_taxonomy() ) {
            $this->register_taxonomy();
            flush_rewrite_rules();
        }
    }

    function options_to_update( $options ) {
        $options = array(
            '3.6' => array(
                'update_options' => array(
                    'display_thumbnail' => 'thumbnail',
                ),
                'width_options' => array(
                    'thumbnail_width' => 'thumbnail_width',
                ),
            ),
            // '3.7' => array(
            //     'update_options' => array(
            //         'thumbnail_display' => 'thumbnail',
            //     ),
            // ),
        );
        return $options;
    }

    public function update_from_older() {
        $version = get_option('BeRocket_Framework_plugins_version_check');
        $brand_version = ( empty( $version ) || empty( $version['product_brand'] ) ) ? 0 : $version['product_brand'];

        if ( version_compare( $brand_version, $this->info['version'], '>=' ) ) return;

        $this->plugin_version_check();
        if ( ! self::uses_custom_taxonomy() ) return;
        $terms = get_terms( self::$taxonomy_name, array( 'hide_empty' => false ) );

        $defaults = array_combine ( array_keys( $this->attributes ), array_column( $this->attributes, 'default' ) );
        foreach ( $terms as $term ) {
            $term_meta = get_term_meta( $term->term_id );
            foreach ( $defaults as $key => $default_value ) {
                if ( empty( $term_meta[$key] ) ) {
                    update_term_meta( $term->term_id, $key, $default_value );
                }
            }
        }

        $options = $this->get_option();
        if ( version_compare($brand_version, '3.0.1', '<') ) {
            $version_index = 1;
        } else {
            $version_index = 2;
        }

        if( $version_index == 1 && ! empty($options['product_thumbnail']) ) {
            $options['product_display_brand'] = '1';
            $options['product_display_position'] = 'after_title';
            $options['product_what_to_display_image'] = '1';
            $options['product_display_image_width'] = '35%';
        }
        update_option( $this->values['settings_name'], $options );
    }

    function update_version( $previous, $current ) {
        $options = $this->get_option();
        $update_options = apply_filters( 'br_brands_options_to_update', array() );

        $new_options = array();
        if ( version_compare( $previous, '3.6', '<' ) ) {
            $new_options += $update_options['3.6'];
        } 
        // if ( version_compare( $previous, '3.7', '<' ) ) {
        //     $new_options += $update_options['3.7'];
        // }

        if ( !empty( $new_options['update_options'] ) ) {
            foreach ( $new_options['update_options'] as $old_key => $new_key ) {
                $options[$new_key] = empty( $options[$old_key] ) ? '' : $options[$old_key];
            }
        }

        if ( !empty( $new_options['width_options'] ) ) {
            foreach ( $new_options['width_options'] as $old_key => $new_key ) {
                if ( empty( $options[$old_key] ) ) continue;
                $new_width = intval( $options[$old_key] );
                $units = str_replace( $new_width, '', $options[$old_key] );
                $options[$new_key] = $new_width;
                $options["{$new_key}_units"] = $units;
            }
        }
        if ( ! empty($previous) && version_compare( $previous, '3.8.1', '<' ) ) {
            if( ! isset($options['addons']) || ! is_array($options['addons']) ) {
                $options['addons'] = array();
            }
            if( ! in_array(DIRECTORY_SEPARATOR . 'divi_shortcode' . DIRECTORY_SEPARATOR . 'divi_shortcode.php', $options['addons']) ) {
                $options['addons'][] = DIRECTORY_SEPARATOR . 'divi_shortcode' . DIRECTORY_SEPARATOR . 'divi_shortcode.php';
            }
        }
        $options = apply_filters( 'br_brands_update_version', $options, $previous );

        update_option( $this->values['settings_name'], $options );
        wp_cache_delete( $this->values['settings_name'], 'berocket_framework_option' );
        $this->clear_cache();
    }

    function wc_shortcode_atts($out, $pairs, $atts) {
        if( ! empty($atts['brand']) ) {
            $out['brand'] = $atts['brand'];
        }
        return $out;
    }
    function wc_shortcode_query($query_args, $atts = array()) {
        if ( ! empty( $atts['brand'] ) ) {
			$taxonomy = self::$taxonomy_name;
			$terms    = array_map( 'sanitize_title', explode( ',', $atts['brand'] ) );
			$field    = 'slug';

			if ( $terms && is_numeric( $terms[0] ) ) {
				$field = 'term_id';
				$terms = array_map( 'absint', $terms );
				// Check numeric slugs.
				foreach ( $terms as $term ) {
					$the_term = get_term_by( 'slug', $term, $taxonomy );
					if ( false !== $the_term ) {
						$terms[] = $the_term->term_id;
					}
				}
			}

			if( ! empty($terms) ) {
                $query_args['tax_query'][] = array(
                    'taxonomy' => $taxonomy,
                    'terms'    => $terms,
                    'field'    => $field,
                    'operator' => $atts['terms_operator'],
                );
            }
		}
        return $query_args;
    }

    public static function get_tooltip( $term_id ) {
        $tooltip = get_term_meta ( $term_id, 'br_brand_tooltip', true );
        return self::get_tooltip_data( $tooltip );
    }

    public static function get_tooltip_data( $tooltip ) {
        $class = '';
        if ( is_array( $tooltip ) ) {
            if ( ! empty( $tooltip['class'] ) && is_scalar( $tooltip['class'] ) ) {
                $classes = preg_split( '/\s+/', trim( (string) $tooltip['class'] ) );
                $classes = array_filter( array_map( 'sanitize_html_class', $classes ) );
                $class = implode( ' ', $classes );
            }
            $tooltip = isset( $tooltip['text'] ) ? $tooltip['text'] : ( isset( $tooltip['data'] ) ? $tooltip['data'] : '' );
            $tooltip = preg_replace( '/^data-tippy\s*=\s*([\'\"])(.*)\1$/s', '$2', (string) $tooltip );
        }
        $tooltip = is_scalar( $tooltip ) ? sanitize_text_field( (string) $tooltip ) : '';
        if ( empty( $tooltip ) ) {
            return array( 'class' => '', 'text' => '', 'data' => '' );
        }
        if ( empty( $class ) ) {
            $class = 'br_brand_tippy';
        }

        // Keep the legacy `data` fragment safe for template overrides while new
        // templates consume the plain `text` value in their own attribute context.
        return array(
            'class' => $class,
            'text'  => $tooltip,
            'data'  => "data-tippy='" . esc_attr( $tooltip ) . "'",
        );
    }

    public function get_from_cache( $key ) {
        $options = $this->get_option();
        if ( empty( $options['use_cache'] ) ) return array();
        return get_transient( $key );
    }

    public function set_to_cache( $key, $terms ) {
        $options = $this->get_option();
        if( empty( $options['use_cache'] ) ) {
            return;
        }
        set_transient( $key, $terms, $this->cache_time );
        $cache_list = get_transient( $this->cache_list );
        if ( is_array( $cache_list ) ) {
            if( ! in_array($key, $cache_list) ) {
                $cache_list[] = $key;
            }
        } else {
            $cache_list = array( $key );
        }
        set_transient( $this->cache_list, $cache_list, $this->cache_time );
    }

    public function save_order() {
        check_ajax_referer( 'br_brands_save_order', 'nonce' );
        if ( ! current_user_can( 'manage_product_terms' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to edit brands.', 'brands-for-woocommerce' ) ), 403 );
        }
        $term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
        $order   = isset( $_POST['order'] ) ? absint( $_POST['order'] ) : 0;
        $term = get_term( $term_id, self::$taxonomy_name );
        if ( ! $term instanceof WP_Term ) {
            wp_send_json_error( array( 'message' => __( 'Invalid brand.', 'brands-for-woocommerce' ) ), 400 );
        }

        update_term_meta( $term_id, self::order_meta_key(), $order );
        $this->clear_cache();
        wp_send_json_success();
    }

    public function save_all_orders() {
        check_ajax_referer( 'br_brands_admin', 'nonce' );
        if ( ! current_user_can( 'manage_product_terms' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to edit brands.', 'brands-for-woocommerce' ) ), 403 );
        }
        $term_ids = isset( $_POST['term_ids'] ) && is_array( $_POST['term_ids'] ) ? wp_unslash( $_POST['term_ids'] ) : array();
        foreach ( $term_ids as $order => $term_id ) {
            $order = absint( $order );
            $term_id = absint( str_replace( 'tag-', '', $term_id ) );
            $term = get_term( $term_id, self::$taxonomy_name );
            if ( ! $term instanceof WP_Term ) continue;
            update_term_meta( $term_id, self::order_meta_key(), $order );
        }
        $this->clear_cache();
        wp_send_json_success();
    }

    public $cache_cleared = false;
    public function clear_cache( $needle = '', $force = false ) {
        $options = $this->get_option();
        if( ! $force && (empty( $options['use_cache'] ) || empty( $needle ) && $this->cache_cleared) ) {
            return;
        }
        $cache_list = get_transient( $this->cache_list );
        if ( empty( $cache_list ) || !is_array( $cache_list ) ) return;

        foreach ( $cache_list as $cache_key ) {
            if ( empty( $needle ) || strpos( $cache_key, $needle ) !== false ) {
                delete_transient( $cache_key );
            }
        }
        if( empty( $needle ) ) {
            $this->cache_cleared = true;
            delete_transient($this->cache_list);
        }
    }

    public function clear_cache_ajax() {
        check_ajax_referer( 'br_brands_clear_cache', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to clear this cache.', 'brands-for-woocommerce' ) ), 403 );
        }
        $this->clear_cache('', true);
        wp_send_json_success();
    }

    public function br_get_brands() {
        $nonce = (empty($_REQUEST['nonce']) ? '' : $_REQUEST['nonce']);
        if( ! wp_verify_nonce($nonce, 'br_brands_autocomplete') ) {
            wp_die();
        }
        $params = array( 'hide_empty' => false, 'per_page' => -1, 'taxonomy' => BeRocket_product_brand::$taxonomy_name );
        if( ! empty($_REQUEST['value']) ) {
            $params['name__like'] = sanitize_text_field($_REQUEST['value']);
        }
        $terms = get_terms( $params );
        $brands = wp_json_encode( is_wp_error( $terms ) ? array() : array_column( $terms, 'name' ) );

        echo $brands;
        wp_die();
    }

    public function br_get_products() {
        $nonce = (empty($_REQUEST['nonce']) ? '' : $_REQUEST['nonce']);
        if( ! wp_verify_nonce($nonce, 'br_brands_autocomplete') ) {
            wp_die();
        }
        $products = json_encode( array_column( get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            's' => sanitize_text_field( $_REQUEST['value'] ),
            // 'product_cat'    => 'hoodies',
            'orderby'  => 'post_title',
            'post_status'  => 'publish',
        ) ), 'post_title' ) );

        echo $products;
        wp_die();
    }

    public function woocommerce_duplicate_product( $new_id, $post ) {
        $brands = get_the_terms($post->ID, self::$taxonomy_name );
        if ( empty($brands) ) return;

        $brands_id = wp_list_pluck( $brands, 'term_id' );
        wp_set_post_terms( $new_id, $brands_id, self::$taxonomy_name );
    }

    public function brand_product_export_column_names( $columns ) {
        $columns[ self::$taxonomy_name ] = __( 'Brands BeRocket', 'brands-for-woocommerce' );
        return $columns;
    }

    public function brand_export_product_column_brand_taxonomy( $value, $product ) {
        $terms = get_terms( array( 'object_ids' => $product->get_ID(), 'taxonomy' => self::$taxonomy_name ) );
        if ( is_wp_error( $terms ) ) return $value;

        return implode( ', ', wp_list_pluck( $terms, 'name' ) );
    }

    public function brand_product_import_mapping_default_columns( $columns ) {
        $columns[ __( 'Brands BeRocket', 'brands-for-woocommerce' ) ] = self::$taxonomy_name;
        $columns[ __( 'Brands', 'brands-for-woocommerce' ) ] = self::$taxonomy_name;
        $columns[ 'Brands' ] = self::$taxonomy_name; // Always add English mappings.
        return $columns;
    }

    public function brand_product_importer_parsed_data( $parsed_data, $importer ) {
        if ( empty( $parsed_data[ self::$taxonomy_name ] ) ) return $parsed_data;

        $parsed_data[ self::$taxonomy_name ] = explode( ', ', $parsed_data[ self::$taxonomy_name ] );
        return $parsed_data;
    }

    public function brand_product_import_inserted_product_object( $product, $data ) {
        if ( !is_a( $product, 'WC_Product' ) || empty( $data[ self::$taxonomy_name ] ) ) return $product;

        wp_set_object_terms( $product->get_id(), (array) $data[ self::$taxonomy_name ], self::$taxonomy_name );
        return $product;
    }

    public function remove_brand_crumb( $crumbs, $breadcrumb ) {
        $new_crumbs = array();
        if ( !is_tax( self::$taxonomy_name ) ) return $crumbs;
        foreach ( $crumbs as $key => $crumb ) {
            if ( $crumb[0] !== __( 'Brands', 'brands-for-woocommerce' ) ) {
                $new_crumbs[] = $crumb;
            }
        }
        return $new_crumbs;
    }
    public function divi_initialize_extension() {
        if( class_exists('DiviExtension') ) {
            require_once plugin_dir_path( __FILE__ ) . 'divi/includes/BrandExtension.php';
        }
    }
    public function divi_initialize_current_modules() {
        if( class_exists('ET_Builder_Module') ) {
            require_once plugin_dir_path( __FILE__ ) . 'divi/includes/loader.php';
        }
    }
    public function divi_initialize_divi5_modules( $dependency_tree ) {
        if( class_exists('ET\Builder\Packages\ModuleLibrary\ModuleRegistration') ) {
            require_once plugin_dir_path( __FILE__ ) . 'divi5/includes/loader.php';
            brbrand_divi5_register_modules( $dependency_tree );
        }
    }
    public function divi_enqueue_divi5_assets() {
        if( ! function_exists('et_builder_d5_enabled') || ! et_builder_d5_enabled() ) {
            return;
        }

        brfr_register_front_assets();
        $options = $this->get_option();
        wp_add_inline_style( 'berocket_slick', brfr_add_slider_script( $options, '.brcs_slider_brands' ) );
        wp_enqueue_style( 'berocket_product_brand_style' );

        $asset_path = plugin_dir_path( __FILE__ ) . 'divi5/visual-builder/build/brands-for-woocommerce-divi5.js';
        if( ! file_exists( $asset_path ) || ! class_exists('ET\Builder\VisualBuilder\Assets\PackageBuildManager') ) {
            return;
        }

        \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
            array(
                'name'    => 'brands-for-woocommerce-divi5-visual-builder',
                'version' => BeRocket_product_brand_version,
                'script'  => array(
                    'src'                => add_query_arg(
                        array(
                            'brbrand_ajax_url' => rawurlencode( admin_url( 'admin-ajax.php' ) ),
                            'brbrand_action'   => 'brbrand_divi5_preview',
                            'brbrand_nonce'    => wp_create_nonce( 'brbrand_divi5_preview' ),
                        ),
                        plugin_dir_url( __FILE__ ) . 'divi5/visual-builder/build/brands-for-woocommerce-divi5.js'
                    ),
                    'deps'               => array( 'divi-module-library', 'divi-vendor-wp-hooks', 'br_brands_slider' ),
                    'enqueue_top_window' => false,
                    'enqueue_app_window' => true,
                ),
            )
        );
    }
    public function divi5_preview_ajax() {
        if( ! check_ajax_referer( 'brbrand_divi5_preview', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'brands-for-woocommerce' ) ), 403 );
        }

        if( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) && ! current_user_can( 'edit_theme_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to preview this module.', 'brands-for-woocommerce' ) ), 403 );
        }

        $module_name = empty( $_POST['module'] ) ? '' : sanitize_text_field( wp_unslash( $_POST['module'] ) );
        $attrs_json  = empty( $_POST['attrs'] ) ? '{}' : wp_unslash( $_POST['attrs'] );
        $attrs       = json_decode( $attrs_json, true );

        if( ! is_array( $attrs ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid module attributes.', 'brands-for-woocommerce' ) ), 400 );
        }

        require_once plugin_dir_path( __FILE__ ) . 'divi5/includes/modules.php';
        require_once plugin_dir_path( __FILE__ ) . 'divi5/includes/WidgetRenderer.php';

        $module = brbrand_divi5_get_modules( $module_name );
        if( empty( $module ) ) {
            wp_send_json_error( array( 'message' => __( 'Unknown Divi module.', 'brands-for-woocommerce' ) ), 404 );
        }

        $renderer = new BrBrand_Divi5_Widget_Renderer( $module );
        wp_send_json_success(
            array(
                'html' => $renderer->render_widget( $attrs ),
            )
        );
    }
}

new BeRocket_product_brand;
