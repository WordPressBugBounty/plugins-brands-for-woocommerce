<?php
if( ! class_exists('BeRocket_framework_addons') ) {
    class BeRocket_framework_addons {
        public $info;
        public $values;
        public $options;
        public $hook_name;
        function __construct($info, $values, $options) {
            include_once('addon_lib.php');
            $this->info = $info;
            $this->values = $values;
            $this->options = $options;
            $this->hook_name = $info['plugin_name'];
            add_filter('berocket_addons_active_'.$this->hook_name, array($this, 'active_addons'));
            add_filter('brfr_'.$this->hook_name.'_addons', array($this, 'section'), 10, 4);
            add_filter('berocket_addons_info_'.$this->hook_name, array($this, 'sort_deprecated_addons'), 9001, 1);
            add_filter('berocket_addons_info_'.$this->hook_name, array($this, 'sort_paid_addons'), 9000, 1);
            add_filter('brfr_'.$this->hook_name.'_addons_get_info', array($this, 'get_info'), 10, 4);
            add_action('init', array($this, 'init'), 1);

            new BeRocket_framework_libraries(array('tooltip'), $info, $values, $options);

            add_action( 'admin_init', array( $this, 'admin_init' ) );
        }

        function get_info() {
            return $this->info;
        }

        function init() {
            $this->load_addons();
        }

        function admin_init() {
            add_filter( 'BeRocket_style_addon_library_additional_html_' . $this->hook_name, array(
                $this,
                'paid_only_sign'
            ), 10, 3 );
        }
        function load_addons() {
            $addons_exist = $this->get_addons();
            if( ! empty($this->options['addons']) && is_array($this->options['addons']) ) {
                foreach($this->options['addons'] as $addon) {
                    if( is_string($addon) && in_array($addon, $addons_exist, true) && is_file($this->info['plugin_dir']. DIRECTORY_SEPARATOR . 'addons'.$addon) ) {
                        include_once($this->info['plugin_dir']. DIRECTORY_SEPARATOR . 'addons'.$addon);
                    }
                }
            }
        }
        function get_addons() {
            $addon_files = array();
            if( is_dir($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons'.DIRECTORY_SEPARATOR) ) {
                foreach (glob($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons'.DIRECTORY_SEPARATOR.'*.php') as $filename) {
                    $addon_files[] = str_replace($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons', '', $filename);
                }
                foreach(glob($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons'.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR ) as $path) {
                    $dir_name = basename($path);
                    $filename = $path. DIRECTORY_SEPARATOR .$dir_name.'.php';
                    if( file_exists($filename) ) {
                        $addon_files[] = str_replace($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons', '', $filename);
                    }
                }
            }
            return $addon_files;
        }
        function get_addons_info() {
            $addons = $this->get_addons();
            foreach($addons as $addon) {
                if( file_exists($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons'.DIRECTORY_SEPARATOR.$addon) ) {
                    include_once($this->info['plugin_dir'].DIRECTORY_SEPARATOR.'addons'.DIRECTORY_SEPARATOR.$addon);
                }
            }
            $addon_info = apply_filters('berocket_addons_info_'.$this->hook_name, array());
            return $addon_info;
        }
        function sort_paid_addons($addon_info) {
            $plugin_version_capability = apply_filters( 'brfr_get_plugin_version_capability_' . $this->hook_name, 0 );
            if ( empty( $plugin_version_capability ) || $plugin_version_capability < 10 ) {
                $sorted_addon_info = array();
                foreach ( $addon_info as $addon_i => $addon ) {
                    if ( ! empty( $addon[ 'paid' ] ) && ( empty( $plugin_version_capability ) || $plugin_version_capability < 10 ) ) {
                        $sorted_addon_info[] = $addon;
                        unset( $addon_info[ $addon_i ] );
                    }
                    if ( ! empty( $addon[ 'business' ] ) && ( empty( $plugin_version_capability ) || $plugin_version_capability < 100 ) ) {
                        $sorted_addon_info[] = $addon;
                        unset( $addon_info[ $addon_i ] );
                    }
                }

                $addon_info = array_merge( $addon_info, $sorted_addon_info );
            }
            return $addon_info;
        }
        function sort_deprecated_addons($addon_info) {
            $sorted_addon_info = array();
            foreach($addon_info as $addon_i => $addon) {
                if( ! empty($addon['deprecated']) ) {
                    $sorted_addon_info[] = $addon;
                    unset($addon_info[$addon_i]);
                }
            }
            $addon_info = array_merge($addon_info, $sorted_addon_info);
            $addon_info = array_values($addon_info);
            return $addon_info;
        }
        function active_addons($addons = array()) {
            if( ! empty($this->options['addons']) && is_array($this->options['addons']) ) {
                $addons = array_merge($addons, $this->options['addons']);
            }
            return $addons;
        }
        function section($html, $item, $options, $settings_name) {
            if ( ( $item['ui_version'] ?? 1 ) === 2 ) {
                return $this->section_v2( $html, $item, $options, $settings_name );
            }
            $addons = $this->get_addons();
            $addons_info = $this->get_addons_info();
            $html .= '<td colspan="2" class="berocket_addons_list">';
            $elements = array(
                'active'    => array(
                    'title' => __( 'Active Addons', 'BeRocket_domain' ),
                    'html'  => array()
                ),
                'inactive'  => array(
                    'title' => __( 'Inactive Addons', 'BeRocket_domain' ),
                    'html'  => array()
                )
            );
            foreach($addons_info as $addon_i => $addon_info) {
                $checked = isset($options['addons']) && is_array($options['addons']) && in_array($addon_info['addon_file'], $options['addons']);
                $html_array = array(
                    'open_label'            => '<label class="berocket_addon_label" id="berocket_addon_label_'.$addon_i.'">',
                    'input'                 => '<input autocomplete="off" class="berocket_addon_is_active" name="'.$settings_name.'[addons][]" type="checkbox" value="'.$addon_info['addon_file'].'"'.($checked ? ' checked' : '').'>',
                    'open_addon_block'      => '<span class="berocket_addon_block">',
                    'active'                => '<span class="berocket_addon_active"><i class="fa fa-check"></i></span>',
                    'image'                 => '<img src="'.$addon_info['image'].'" class="'.$addon_info['image_class'].'">',
                    'addon_name'            => '<span class="berocket_addon_name">'.$addon_info['addon_name'].'</span>',
                    'close_addon_block'     => '</span>',
                    'close_label'           => '</label>',
                );
                $html_array = apply_filters( 'BeRocket_style_addon_library_additional_html_' . $this->hook_name, $html_array, $addon_info, $item, $options, $settings_name );
                $elements[($checked ? 'active' : 'inactive')]['html'][$addon_info['addon_file']] = implode($html_array);
                if( ! empty($addon_info['tooltip']) ) {
                    BeRocket_tooltip_display::add_tooltip(array('appendTo'  => 'document.body', 'arrow' => true, 'interactive' => true, 'placement' => 'top'), $addon_info['tooltip'], '#berocket_addon_label_'.$addon_i);
                }
            }
            $elements = apply_filters('brfr_addonslib_html_elements', $elements, $addons_info);
            foreach($elements as $element) {
                if( count($element['html']) ) {
                    $html .= '<div>';
                    if( ! empty($element['title']) ) {
                        $html .= '<h3>'.$element['title'].'</h3>';
                    }
                    $html .= implode($element['html']);
                    $html .= '</div>';
                }
            }
            $html .= '</td>';
            return $html;
        }

        private function section_v2( $html, $item, $options, $settings_name ) {
            $addons_info = $this->get_addons_info();
            $elements = array(
                'available' => array( 'title' => __( 'Available add-ons', 'BeRocket_domain' ), 'html' => array() ),
                'locked'    => array( 'title' => __( 'Premium and Business add-ons', 'BeRocket_domain' ), 'html' => array() ),
            );
            $active_addons = (array) ( $options['addons'] ?? array() );
            $input_name = esc_attr( $settings_name . '[addons][]' );

            foreach ( $addons_info as $index => $addon ) {
                $file = $addon['addon_file'];
                $card_id = 'berocket_addon_label_' . $index;
                $name = $addon['addon_name'];
                $label = wp_strip_all_tags( $name );
                $checked = in_array( $file, $active_addons, true );
                $locked = $this->version_check( $addon );
                $slug = basename( str_replace( '\\', '/', $file ), '.php' );
                $details = $this->values['ui_addons'][ $slug ] ?? array();
                $icon = sanitize_html_class( $details['icon'] ?? 'admin-plugins', 'admin-plugins' );
                $description = $details['description'] ?? wp_trim_words(
                    preg_replace( '/<[^>]+>/', ' ', $addon['tooltip'] ?? '' ),
                    22
                );
                $control = '';
                $input = '';

                if ( $locked ) {
                    $business = ! empty( $addon['business'] );
                    $tier = $business ? __( 'Business', 'BeRocket_domain' ) : __( 'Premium', 'BeRocket_domain' );
                    $class = 'br-settings-v2-addon-tier' . ( $business ? ' br-settings-v2-addon-business' : '' );
                    $badge = '<span class="dashicons dashicons-lock" aria-hidden="true"></span>' . esc_html( $tier );
                    $url = $this->addon_upgrade_url();
                    if ( $url ) {
                        $control = '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) .
                            '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label . ' — ' . $tier ) . '">' . $badge . '</a>';
                    } else {
                        $control = '<span class="' . esc_attr( $class ) . '">' . $badge . '</span>';
                    }
                    // Saving other settings must preserve previously enabled add-ons.
                    if ( $checked ) {
                        $input = '<input type="hidden" name="' . $input_name . '" value="' . esc_attr( $file ) . '">';
                    }
                } else {
                    $input = '<input type="checkbox" class="br-settings-v2-addon-toggle" role="switch" autocomplete="off"' .
                        ' name="' . $input_name . '" value="' . esc_attr( $file ) . '" aria-label="' . esc_attr( $label ) . '"' .
                        checked( $checked, true, false ) . '>';
                    $control = '<label class="br-settings-v2-addon-control">' . $input .
                        '<span class="br-settings-v2-addon-state" aria-hidden="true"><span>' . esc_html__( 'Inactive', 'BeRocket_domain' ) .
                        '</span><span>' . esc_html__( 'Active', 'BeRocket_domain' ) . '</span></span></label>';
                    $input = '';
                }

                $parts = array(
                    'open_label'        => '<article id="' . esc_attr( $card_id ) . '" class="br-settings-v2-addon-card">',
                    'image'             => '<span class="br-settings-v2-addon-icon dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>',
                    'open_addon_block'  => '<div class="br-settings-v2-addon-details">',
                    'addon_name'        => '<h4>' . wp_kses_post( $name ) . '</h4>',
                    'description'       => $description !== '' ? '<p>' . esc_html( $description ) . '</p>' : '',
                    'input'             => $input,
                    'active'            => $control,
                    'close_addon_block' => '</div>',
                    'close_label'       => '</article>',
                );
                $parts = apply_filters( 'BeRocket_style_addon_library_additional_html_' . $this->hook_name, $parts, $addon, $item, $options, $settings_name );
                $elements[ $locked ? 'locked' : 'available' ]['html'][ $file ] = implode( $parts );

                if ( ! empty( $addon['tooltip'] ) ) {
                    BeRocket_tooltip_display::add_tooltip( array(
                        'appendTo'    => 'document.body',
                        'arrow'       => true,
                        'interactive' => false,
                        'placement'   => 'top',
                        'duration'    => '[null, 0]',
                    ), $addon['tooltip'], '#' . $card_id );
                }
            }

            $html .= '<td colspan="2" class="berocket_addons_list br-settings-v2-addons">';
            $elements = apply_filters( 'brfr_addonslib_html_elements', $elements, $addons_info );
            foreach ( $elements as $group ) {
                if ( empty( $group['html'] ) ) {
                    continue;
                }
                $html .= '<section class="br-settings-v2-addon-section">';
                if ( ! empty( $group['title'] ) ) {
                    $html .= '<h3>' . esc_html( $group['title'] ) . '</h3>';
                }
                $html .= '<div class="br-settings-v2-addon-grid">' . implode( $group['html'] ) . '</div></section>';
            }
            return $html . '</td>';
        }

        private function addon_upgrade_url() {
            if ( ! berocket_has_premium( $this->info ) || empty( $this->values['premium_slug'] ) ) {
                return '';
            }

            $source = $this->info['plugin_sku'] ?? $this->info['plugin_name'];
            return 'https://berocket.com/' . $this->values['premium_slug'] .
                '?utm_source=plugin&utm_medium=settings&utm_campaign=upgrade&utm_content=addons&utm_term=' . $source;
        }

        function version_check($addon_info) {
            $plugin_version_capability = apply_filters( 'brfr_get_plugin_version_capability_' . $this->hook_name, 0 );
            return ( ( ! empty( $addon_info[ 'paid' ] ) && ( empty( $plugin_version_capability ) || $plugin_version_capability < 10 ) )
                || ( ! empty( $addon_info[ 'business' ] ) && ( empty( $plugin_version_capability ) || $plugin_version_capability < 100 ) ) );
        }

        function paid_only_sign( $html_array, $addon_info, $item = array() ) {
            if ( ( $item['ui_version'] ?? 1 ) === 2 ) {
                return $html_array;
            }

            if ( $this->version_check($addon_info) ) {
                $html = '<i class="berocket_addon_paid_sign fa fa-lock"></i>';
                $upgrade_url = $this->addon_upgrade_url();
                if ( $upgrade_url ) {
                    $html .= '<div class="berocket_addon_paid_get"><a target="_blank" href="' . $upgrade_url . '"><span>
                ';
                    if( ! empty( $addon_info[ 'paid' ] ) ) {
                        $html .= __( 'Go Premium', 'BeRocket_domain' );
                    } else {
                        $html .= __( 'Go Business', 'BeRocket_domain' );
                    }
                    $html .= '
                </span></a></div>';
                }
                $html_array = berocket_insert_to_array($html_array, 'close_addon_block', array('paid_only' => $html));
            }

            return $html_array;
        }
    }
}
