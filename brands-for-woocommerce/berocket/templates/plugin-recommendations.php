<?php
defined( 'ABSPATH' ) || exit;

$source_plugin = ! empty( $this->info['plugin_sku'] ) ? $this->info['plugin_sku'] : $this->info['plugin_name'];
$tracking = array(
    'utm_source'   => 'plugin',
    'utm_medium'   => 'settings',
    'utm_campaign' => 'plugin_recommendations',
    'utm_term'     => rawurlencode( $source_plugin ),
);
$demo_url = add_query_arg(
    $tracking + array( 'utm_content' => 'sidebar_browse_plugins' ),
    plugins_url( 'assets/premium-demo/index.html', BeRocket_framework_file )
);
$recommendations = array(
    'sidebar_product_filters' => array(
        'label' => __( 'Product Filters', 'BeRocket_domain' ),
        'url'   => 'https://berocket.com/woocommerce-ajax-products-filter/',
    ),
    'sidebar_advanced_product_labels' => array(
        'label' => __( 'Advanced Product Labels', 'BeRocket_domain' ),
        'url'   => 'https://berocket.com/woocommerce-advanced-product-labels/',
    ),
    'sidebar_product_tabs_manager' => array(
        'label' => __( 'Product Tabs Manager', 'BeRocket_domain' ),
        'url'   => 'https://berocket.com/woocommerce-product-tabs-manager/',
    ),
);
?>
<section class="br-plugin-recommendations<?php echo empty( $is_settings_v2 ) ? ' br-plugin-recommendations-legacy' : ''; ?>" aria-label="<?php esc_attr_e( 'More from BeRocket', 'BeRocket_domain' ); ?>">
    <iframe
        class="br-plugin-recommendations-demo"
        src="<?php echo esc_url( $demo_url ); ?>"
        title="<?php esc_attr_e( 'Interactive BeRocket storefront demo', 'BeRocket_domain' ); ?>"
        loading="lazy"
        sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"
    ></iframe>
    <ul class="br-plugin-recommendations-links">
        <?php foreach ( $recommendations as $content => $recommendation ) : ?>
            <?php $link = add_query_arg( $tracking + array( 'utm_content' => $content ), $recommendation['url'] ); ?>
            <li>
                <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">
                    <?php echo esc_html( $recommendation['label'] ); ?>
                    <span class="dashicons dashicons-external" aria-hidden="true"></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
