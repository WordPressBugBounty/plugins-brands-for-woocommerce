<?php
if ( ! class_exists('BeRocket_custom_post_sortable_addon_class') ) {
    class BeRocket_custom_post_sortable_addon_class {
        public $post_name;
        public $custom_post;
        function __construct($custom_post) {
            $this->post_name = $custom_post->post_name;
            $this->custom_post = $custom_post;
            if( is_admin() ) {
                add_action('berocket_custom_post_'.$this->post_name.'_admin_init', array($this, 'sortable_admin_init'));
                add_action('berocket_custom_post_'.$this->post_name.'_wc_save_product_before', array($this, 'sortable_wc_save_product_before'), 10, 2);
                add_action('berocket_custom_post_'.$this->post_name.'_wc_save_product_without_check_before', array($this, 'sortable_wc_save_product_before'), 10, 2);
                add_action('berocket_custom_post_'.$this->post_name.'_columns_replace', array($this, 'sortable_columns_replace'), 10, 1);
                add_filter('berocket_custom_post_'.$this->post_name.'_manage_edit_columns', array($this, 'sortable_manage_edit_columns'));
                add_filter('manage_edit-'.$this->post_name.'_sortable_columns', array($this, 'sortable_columns_set'));
            }
            add_filter('berocket_custom_post_'.$this->post_name.'_get_custom_posts_args_default', array($this, 'sortable_get_custom_post'));
            add_action('berocket_custom_post_'.$this->post_name.'_admin_init_only', array($this, 'jquery_sortable_for_posts'));
        }
        public function sortable_admin_init() {
            $this->custom_post->get_custom_posts();
            add_action( 'pre_get_posts', array($this, 'sortable_get_posts'), 999999 );
            if( ! empty($_POST['braction']) && $_POST['braction'] == 'berocket_custom_post_sortable' ) {
                $wp_nonce = $_POST['wp_nonce'] ?? '';
                if ( current_user_can( 'manage_options' ) && is_string($wp_nonce)
                    && wp_verify_nonce( wp_unslash($wp_nonce), 'berocket_sort_posts_' . $this->post_name ) ) {
                    $this->sortable_change();
                }
            }
        }
        public function sortable_change() {
            $entries = isset($_POST['BRsortable']) && is_array($_POST['BRsortable']) ? $_POST['BRsortable'] : array();
            if( isset($_POST['BRsortable_id'], $_POST['BRorder']) ) {
                array_unshift($entries, array('id' => $_POST['BRsortable_id'], 'order' => $_POST['BRorder']));
            }
            foreach($entries as $entry) {
                if( ! is_array($entry) || ! isset($entry['id'], $entry['order'])
                    || ! is_string($entry['id']) || ! ctype_digit($entry['id'])
                    || ! is_string($entry['order']) || ! preg_match('/\A-?[0-9]+\z/', $entry['order']) ) {
                    continue;
                }
                $post_id = (int) $entry['id'];
                if( $post_id > 0 && get_post_type($post_id) === $this->post_name && current_user_can('edit_post', $post_id) ) {
                    update_post_meta($post_id, 'berocket_post_order', (int) $entry['order']);
                }
            }
        }
        public function sortable_get_posts( $query ){
            global $pagenow;
            $post_type = $query->get('post_type');
            if( 'edit.php' == $pagenow && $post_type == $this->post_name && (empty($_GET['orderby']) || $_GET['orderby'] == 'berocket_sortable') ){
                $query->set( 'meta_key', 'berocket_post_order' );
                $query->set( 'orderby', 'meta_value_num' );
                $order = $_GET['order'] ?? '';
                $query->set( 'order', (is_string($order) && strtoupper($order) === 'DESC') ? 'DESC' : 'ASC' );
            }
        }
        public function sortable_get_custom_post($args) {
            if( is_admin() && $this->post_name == br_get_value_from_array($_GET,'post_type') ) {
                $posts_not_ordered = new WP_Query($args);
                $posts_not_ordered = $posts_not_ordered->posts;
            }
            $args = array_merge($args, array(
                'meta_key'         => 'berocket_post_order',
                'orderby'          => 'meta_value_num',
                'order'            => 'ASC',
            ));
            if( is_admin() && $this->post_name == br_get_value_from_array($_GET,'post_type') ) {
                $posts_ordered = new WP_Query($args);
                $posts_ordered = $posts_ordered->posts;
                $posts_fix = array_diff($posts_not_ordered, $posts_ordered);
                foreach($posts_fix as $post_fix_id) {
                    if( current_user_can('edit_post', $post_fix_id) ) {
                        add_post_meta( $post_fix_id, 'berocket_post_order', '0', true );
                    }
                }
            }
            return $args;
        }
        public function sortable_wc_save_product_before( $post_id, $post ) {
            $order_position = get_post_meta( $post_id, 'berocket_post_order', true );
            $order_position = intval($order_position);
            update_post_meta( $post_id, 'berocket_post_order', $order_position );
        }
        public function sortable_columns_replace($column) {
            global $post;
            $post_id = $post->ID;
            $order_position = get_post_meta( $post_id, 'berocket_post_order', true );
            $order_position = intval($order_position);
            switch ( $column ) {
                case "berocket_sortable":
                    echo $this->sortable_html_position($post_id, $order_position);
                    break;
                default:
                    break;
            }
        }
        public function sortable_html_position($post_id, $order) {
            $html = '<span class="berocket_sortable_controls">';
            $nonce = esc_attr( wp_create_nonce('berocket_sort_posts_' . $this->post_name) );
            $post_id = (int) $post_id;
            $order = (int) $order;
            if( $order > 0 ) {
                $html .= '<a href="#order-up" class="berocket_post_set_new_sortable" data-nonce="'.$nonce.'" data-post_id="'.$post_id.'" data-order="'.($order - 1).'" aria-label="'.esc_attr__( 'Move up', 'BeRocket_domain' ).'"><i class="fa fa-arrow-up" aria-hidden="true"></i></a>';
            }
            $html .= '<span class="berocket_post_set_new_sortable_input"><input type="number" min="0" value="'.$order.'" aria-label="'.esc_attr__( 'Order position', 'BeRocket_domain' ).'"><a class="berocket_post_set_new_sortable_set fa fa-arrow-right" data-nonce="'.$nonce.'" data-post_id="'.$post_id.'" href="#order-set" aria-label="'.esc_attr__( 'Apply order', 'BeRocket_domain' ).'"></a></span>';
            $html .= '<a href="#order-down" class="berocket_post_set_new_sortable" data-nonce="'.$nonce.'" data-post_id="'.$post_id.'" data-order="'.($order + 1).'" aria-label="'.esc_attr__( 'Move down', 'BeRocket_domain' ).'"><i class="fa fa-arrow-down" aria-hidden="true"></i></a>';
            return $html . '</span>';
        }
        public function sortable_manage_edit_columns($columns) {
            $columns["berocket_sortable"] = __( "Order", 'BeRocket_domain' );
            return $columns;
        }
        public function jquery_sortable_for_posts() {
            wp_enqueue_script('jquery-ui-sortable');
            $plugin = BeRocket_Framework::post_type_settings_plugin( $this->post_name );
            if ( $plugin && $plugin->settings_ui_version() === 2 ) {
                $plugin->enqueue_settings_ui_style();
                add_filter( 'admin_body_class', static function ( $classes ) {
                    return $classes . ' br-settings-v2-post-list';
                } );
            }
            add_action('in_admin_footer', array($this, 'sortable_in_admin_footer'));
        }
        public function sortable_in_admin_footer() {
            global $wp_query;
            if( $wp_query->is_main_query() && $wp_query->max_num_pages == 1 ) {
                ?>
                <script>
                    jQuery(document).ready(function() {
                        var BRsortable_jquery_ui = function() {
                            if( ! jQuery("#the-list").is(".ui-sortable") ) {
                                jQuery("#the-list .column-name").prepend(jQuery("<i class='fa fa-bars berocket_sortable_handle' aria-hidden='true'></i>"));
                                jQuery("#the-list").sortable({
                                    handle:".berocket_sortable_handle",
                                    axis: "y",
                                    stop: function() {
                                        jQuery("#the-list .berocket_post_set_new_sortable_input input").each(function(i, o) {
                                            jQuery(o).val(i);
                                        });
                                        var BRsortable = [];
                                        jQuery("#the-list .berocket_post_set_new_sortable_input").each(function() {
                                            BRsortable.push({id:jQuery(this).find(".berocket_post_set_new_sortable_set").data('post_id'), order:jQuery(this).find("input").val()});
                                        });
                                        var nonce = "<?php echo wp_create_nonce('berocket_sort_posts_' . $this->post_name); ?>";
                                        jQuery.post(location.href, {braction:'berocket_custom_post_sortable', BRsortable:BRsortable, wp_nonce: nonce}, function(html) {
                                            var $html = jQuery(html);
                                            var $tbody = $html.find('.berocket_post_set_new_sortable').first().parents('tbody').first();
                                            jQuery('.berocket_post_set_new_sortable').first().parents('tbody').first().replaceWith($tbody);
                                            jQuery(document).trigger('BRsortable_loaded_html');
                                        });
                                    }
                                });
                            }
                        }
                        BRsortable_jquery_ui();
                        jQuery(document).on("BRsortable_loaded_html", BRsortable_jquery_ui);
                    });
                </script>
                <?php
            }
        }
        public function sortable_columns_set($columns) {
            $columns['berocket_sortable'] = 'berocket_sortable';
            return $columns;
        }
    }
}
