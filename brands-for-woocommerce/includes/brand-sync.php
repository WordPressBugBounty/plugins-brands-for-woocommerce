<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Manual, additive brand import. The active storefront taxonomy never changes. */
final class BeRocket_Brands_Sync {
    public static function sources() {
        // Only registered integrations may be selected. Never accept meta keys from a request.
        return array(
            'berocket_brand' => array(
                'label' => __( 'BeRocket Brands', 'brands-for-woocommerce' ),
                'order' => 'br_brand_order', 'image' => 'brand_image_url', 'image_type' => 'url',
            ),
            'product_brand' => array(
                'label' => __( 'WooCommerce Brands', 'brands-for-woocommerce' ),
                'order' => 'order', 'image' => 'thumbnail_id', 'image_type' => 'id',
            ),
        );
    }

    private static function allowed() {
        return ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' ) )
            && current_user_can( 'manage_product_terms' ) && current_user_can( 'edit_product_terms' );
    }

    public static function field() {
        if ( ! self::allowed() ) {
            return esc_html__( 'You need permission to manage brands to use this tool.', 'brands-for-woocommerce' );
        }
        wp_enqueue_script( 'br-brands-sync', plugins_url( '../js/brand-sync.js', __FILE__ ),
            array( 'berocket_product_brand_admin' ), filemtime( __DIR__ . '/../js/brand-sync.js' ), true );
        wp_localize_script( 'br-brands-sync', 'brBrandSync', array(
            'nonce' => wp_create_nonce( 'br_brands_sync' ),
            'checking' => __( 'Checking brands…', 'brands-for-woocommerce' ),
            'working' => __( 'Syncing brands… Keep this tab open.', 'brands-for-woocommerce' ),
            'error' => __( 'The request failed. Preview again to resume. Changes already made are kept.', 'brands-for-woocommerce' ),
        ) );
        $sources = self::sources();
        ob_start();
        ?>
        <div class="br-brands-sync">
            <div class="br-brands-sync-controls">
                <?php foreach ( array( 'from' => __( 'From', 'brands-for-woocommerce' ), 'to' => __( 'To', 'brands-for-woocommerce' ) ) as $key => $label ) : ?>
                    <label>
                        <span><?php echo esc_html( $label ); ?></span>
                        <select id="br-brands-sync-<?php echo esc_attr( $key ); ?>">
                            <?php foreach ( $sources as $taxonomy => $source ) : ?>
                                <option value="<?php echo esc_attr( $taxonomy ); ?>" <?php selected( $taxonomy, 'from' === $key ? 'berocket_brand' : 'product_brand' ); ?>><?php echo esc_html( $source['label'] ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endforeach; ?>
            </div>
            <label class="br-sync-products">
                <input type="checkbox" <?php checked( current_user_can( 'assign_product_terms' ) ); ?> <?php disabled( ! current_user_can( 'assign_product_terms' ) ); ?>>
                <?php esc_html_e( 'Include product assignments', 'brands-for-woocommerce' ); ?>
            </label>
            <p class="description"><?php esc_html_e( 'Match brands by slug and create missing brands. No brands or product assignments are removed.', 'brands-for-woocommerce' ); ?></p>
            <div class="br-sync-status" role="status" aria-live="polite"></div>
            <div class="br-sync-actions">
                <input type="button" class="button action br-sync-preview" value="<?php esc_attr_e( 'Preview changes', 'brands-for-woocommerce' ); ?>">
                <button type="button" class="button br-settings-v2-action br-sync-apply" hidden><?php esc_html_e( 'Sync Brands', 'brands-for-woocommerce' ); ?></button>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function prepare( $from, $to, $products ) {
        $sources = self::sources();
        if ( $from === $to || ! isset( $sources[ $from ], $sources[ $to ] ) ) {
            throw new RuntimeException( __( 'Choose two different brand sources.', 'brands-for-woocommerce' ) );
        }
        if ( ! self::allowed() || ( $products && ! current_user_can( 'assign_product_terms' ) ) ) {
            throw new RuntimeException( __( 'You do not have permission to sync these brands.', 'brands-for-woocommerce' ) );
        }
        // The add-on normally leaves its taxonomy unregistered in WooCommerce mode.
        // Expose it only to this request, without menus, REST routes or rewrite rules.
        if ( ! taxonomy_exists( 'berocket_brand' ) && in_array( 'berocket_brand', array( $from, $to ), true ) ) {
            register_taxonomy( 'berocket_brand', 'product', array(
                'public' => false, 'hierarchical' => true, 'rewrite' => false, 'query_var' => false,
                'update_count_callback' => '_update_post_term_count',
                'capabilities' => array(
                    'manage_terms' => 'manage_product_terms', 'edit_terms' => 'edit_product_terms',
                    'assign_terms' => 'assign_product_terms', 'delete_terms' => 'delete_product_terms',
                ),
            ) );
        }
        foreach ( array( $from, $to ) as $taxonomy ) {
            if ( ! is_object_in_taxonomy( 'product', $taxonomy ) ) {
                throw new RuntimeException( sprintf( __( '%s is unavailable. Check that the integration is enabled.', 'brands-for-woocommerce' ), $sources[ $taxonomy ]['label'] ) );
            }
        }
    }

    /** Snapshot IDs and slugs, ordered parent first, so batches can stop between any two terms. */
    public static function plan( $from, $to, $products ) {
        self::prepare( $from, $to, $products );
        $query = array( 'hide_empty' => false, 'orderby' => 'term_id', 'update_term_meta_cache' => false );
        $source = get_terms( array( 'taxonomy' => $from ) + $query );
        $dest = get_terms( array( 'taxonomy' => $to, 'fields' => 'id=>slug' ) + $query );
        if ( is_wp_error( $source ) || is_wp_error( $dest ) ) {
            throw new RuntimeException( __( 'Unable to read brands.', 'brands-for-woocommerce' ) );
        }
        $dest = array_flip( $dest );
        $children = $map = $slugs = array();
        $matches = 0;
        foreach ( $source as $term ) {
            $children[ $term->parent ][] = $term->term_id;
            $slugs[ $term->term_id ] = $term->slug;
            $map[ $term->term_id ] = (int) ( $dest[ $term->slug ] ?? 0 );
            if ( $map[ $term->term_id ] ) { ++$matches; }
        }
        $ids = $children[0] ?? array();
        for ( $i = 0; $i < count( $ids ); ++$i ) {
            foreach ( $children[ $ids[ $i ] ] ?? array() as $child ) { $ids[] = $child; }
        }
        if ( count( $ids ) !== count( $source ) ) {
            throw new RuntimeException( __( 'Check the source brands for missing parents or circular hierarchies.', 'brands-for-woocommerce' ) );
        }
        $job = compact( 'from', 'to', 'products', 'ids', 'map', 'slugs', 'matches' ) + array(
            'index' => 0, 'created' => 0, 'updated' => 0, 'images' => 0,
            'object' => 0, 'relationship' => 0, 'checked' => 0, 'added' => 0, 'skipped' => 0,
        );
        $job['links'] = $products && $ids ? self::relationships( $job, true ) : 0;
        return $job;
    }

    private static function metadata( $term_id, $source, $target, &$job ) {
        $values = array();
        foreach ( array( 'brand_banner_url', 'br_brand_category', 'br_brand_tooltip', 'br_brand_related', 'br_brand_featured', 'br_brand_url' ) as $key ) {
            $value = get_term_meta( $term_id, $key, true );
            if ( '' !== $value && array() !== $value ) { $values[ $key ] = $value; }
        }
        $order = get_term_meta( $term_id, $source['order'], true );
        if ( '' !== $order ) { $values[ $target['order'] ] = absint( $order ); }

        $image = get_term_meta( $term_id, $source['image'], true );
        if ( is_scalar( $image ) && $image ) {
            $url = 'url' === $source['image_type'] ? esc_url_raw( $image ) : wp_get_attachment_image_url( absint( $image ), 'full' );
            $converted = $url && 'id' === $target['image_type'] ? attachment_url_to_postid( $url ) : $url;
            if ( $converted ) {
                $values[ $target['image'] ] = $converted;
            } else {
                // WooCommerce needs an attachment ID. Never erase a thumbnail or fetch a remote URL.
                ++$job['images'];
            }
        }
        return $values;
    }

    private static function sync_term( &$job, $id ) {
        $sources = self::sources();
        $from = $job['from'];
        $to = $job['to'];
        $term = get_term( $id, $from );
        $target_id = $job['map'][ $id ];
        $existing = get_term_by( 'slug', $job['slugs'][ $id ], $to );
        if ( ! $term instanceof WP_Term || $term->slug !== $job['slugs'][ $id ]
            || (int) ( $existing->term_id ?? 0 ) !== $target_id
            || ( $term->parent && empty( $job['map'][ $term->parent ] ) ) ) {
            throw new RuntimeException( __( 'Brands changed after the preview. Preview again before continuing.', 'brands-for-woocommerce' ) );
        }
        $parent = $term->parent ? $job['map'][ $term->parent ] : 0;
        $meta = self::metadata( $id, $sources[ $from ], $sources[ $to ], $job );
        $fields = array( 'name' => $term->name, 'parent' => $parent );
        if ( '' !== $term->description ) { $fields['description'] = $term->description; }
        $changed = false;
        if ( ! $existing ) {
            $result = wp_insert_term( wp_slash( $term->name ), $to, wp_slash( array( 'slug' => $term->slug ) + $fields ) );
            if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
            $target_id = (int) $result['term_id'];
            $job['map'][ $id ] = $target_id;
            ++$job['created'];
        } else {
            foreach ( $fields as $field => $value ) {
                if ( (string) $existing->$field !== (string) $value ) {
                    $result = wp_update_term( $target_id, $to, wp_slash( $fields ) );
                    if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
                    $changed = true;
                    break;
                }
            }
        }
        foreach ( $meta as $key => $value ) {
            $old = get_term_meta( $target_id, $key, true );
            if ( $old === $value || ( is_scalar( $old ) && is_scalar( $value ) && (string) $old === (string) $value ) ) {
                continue;
            }
            $result = update_term_meta( $target_id, $key, wp_slash( $value ) );
            if ( is_wp_error( $result ) || false === $result ) {
                throw new RuntimeException( sprintf( __( 'Could not save brand fields for %s.', 'brands-for-woocommerce' ), $term->name ) );
            }
            $changed = true;
        }
        if ( $existing && $changed ) { ++$job['updated']; }
    }

    /** Read actual product assignments in stable order, independent of published term counts. */
    private static function relationships( $job, $count = false ) {
        global $wpdb;
        $select = $count ? 'COUNT(*)' : 'r.object_id, r.term_taxonomy_id, t.term_id';
        $sql = "SELECT $select FROM {$wpdb->term_relationships} r
            INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id
            INNER JOIN {$wpdb->posts} p ON p.ID = r.object_id
            WHERE t.taxonomy = %s AND p.post_type = 'product' AND p.post_status NOT IN ('trash', 'auto-draft')
            AND (r.object_id > %d OR (r.object_id = %d AND r.term_taxonomy_id > %d))";
        if ( ! $count ) { $sql .= ' ORDER BY r.object_id, r.term_taxonomy_id LIMIT 100'; }
        $sql = $wpdb->prepare( $sql, $job['from'], $job['object'], $job['object'], $job['relationship'] );
        $result = $count ? (int) $wpdb->get_var( $sql ) : $wpdb->get_results( $sql );
        if ( $wpdb->last_error ) { throw new RuntimeException( __( 'Unable to read product assignments.', 'brands-for-woocommerce' ) ); }
        return $result;
    }

    public static function step( &$job ) {
        self::prepare( $job['from'], $job['to'], $job['products'] );
        $total = count( $job['ids'] );
        $previous = wp_defer_term_counting();
        try {
            if ( $job['index'] < $total ) {
                foreach ( array_slice( $job['ids'], $job['index'], 25 ) as $id ) {
                    self::sync_term( $job, $id );
                    ++$job['index'];
                }
                return $job['index'] === $total && ! $job['links'];
            }
            if ( ! $job['links'] ) { return true; }
            wp_defer_term_counting( true );
            $rows = self::relationships( $job );
            foreach ( $rows as $row ) {
                $job['object'] = (int) $row->object_id;
                $job['relationship'] = (int) $row->term_taxonomy_id;
                ++$job['checked'];
                $target_id = $job['map'][ $row->term_id ] ?? 0;
                if ( ! $target_id || ! current_user_can( 'edit_post', $job['object'] ) ) {
                    ++$job['skipped'];
                    continue;
                }
                if ( has_term( $target_id, $job['to'], $job['object'] ) ) { continue; }
                $result = wp_add_object_terms( $job['object'], array( $target_id ), $job['to'] );
                if ( is_wp_error( $result ) || ! $result ) {
                    throw new RuntimeException( __( 'Unable to add a product assignment. Preview again to continue.', 'brands-for-woocommerce' ) );
                }
                ++$job['added'];
            }
            return count( $rows ) < 100;
        } finally {
            wp_defer_term_counting( $previous );
            BeRocket_product_brand::getInstance()->clear_cache( '', true );
        }
    }

    private static function message( $job, $stage ) {
        $total = count( $job['ids'] );
        if ( ! $total ) { return __( 'No brands found in the source taxonomy.', 'brands-for-woocommerce' ); }
        if ( 'preview' === $stage ) {
            $text = sprintf( __( 'Brands to create: %1$d. Matching slugs: %2$d.', 'brands-for-woocommerce' ), $total - $job['matches'], $job['matches'] );
            if ( $job['products'] ) { $text .= ' ' . sprintf( __( 'Product assignments to check: %d.', 'brands-for-woocommerce' ), $job['links'] ); }
            return $text . ' ' . __( 'Source names, hierarchy and populated fields will replace matching destination values.', 'brands-for-woocommerce' );
        }
        if ( 'progress' === $stage ) {
            return sprintf( __( 'Brands processed: %1$d of %2$d. Product assignments checked: %3$d of %4$d. Keep this tab open.', 'brands-for-woocommerce' ),
                $job['index'], $total, $job['checked'], $job['links'] );
        }
        $text = sprintf( __( 'Sync complete. Created: %1$d. Updated: %2$d. Unchanged: %3$d.', 'brands-for-woocommerce' ),
            $job['created'], $job['updated'], $total - $job['created'] - $job['updated'] );
        if ( $job['products'] ) { $text .= ' ' . sprintf( __( 'Product assignments added: %d.', 'brands-for-woocommerce' ), $job['added'] ); }
        if ( $job['skipped'] ) { $text .= ' ' . sprintf( __( 'Product assignments skipped: %d.', 'brands-for-woocommerce' ), $job['skipped'] ); }
        if ( $job['images'] ) { $text .= ' ' . sprintf( __( 'Logos not found in the Media Library: %d. Existing logos were kept.', 'brands-for-woocommerce' ), $job['images'] ); }
        return $text;
    }

    public static function ajax() {
        if ( ! check_ajax_referer( 'br_brands_sync', 'nonce', false ) || ! self::allowed() ) {
            wp_send_json_error( array( 'message' => __( 'Access denied. Refresh the settings page and try again.', 'brands-for-woocommerce' ) ), 403 );
        }
        $key = 'br_brands_sync_' . get_current_user_id();
        try {
            $op = sanitize_key( wp_unslash( $_POST['operation'] ?? '' ) );
            if ( 'preview' === $op ) {
                $job = self::plan( sanitize_key( wp_unslash( $_POST['from'] ?? '' ) ),
                    sanitize_key( wp_unslash( $_POST['to'] ?? '' ) ), ! empty( $_POST['products'] ) );
                $stage = 'preview';
                $done = empty( $job['ids'] );
            } else {
                $job = get_transient( $key );
                if ( 'apply' !== $op || empty( $job['token'] ) || $job['token'] !== ( $_POST['token'] ?? '' ) ) {
                    throw new RuntimeException( __( 'This preview has expired. Preview again to continue.', 'brands-for-woocommerce' ) );
                }
                $done = self::step( $job );
                $stage = $done ? 'done' : 'progress';
            }
            $token = '';
            if ( $done ) {
                delete_transient( $key );
            } else {
                $token = $job['token'] = wp_generate_uuid4();
                if ( ! set_transient( $key, $job, 30 * MINUTE_IN_SECONDS ) ) {
                    throw new RuntimeException( __( 'Unable to store sync progress. Preview again to continue.', 'brands-for-woocommerce' ) );
                }
            }
            wp_send_json_success( array( 'token' => $token, 'message' => self::message( $job, $stage ) ) );
        } catch ( RuntimeException $error ) {
            wp_send_json_error( array( 'message' => $error->getMessage() ), 400 );
        }
    }
}
