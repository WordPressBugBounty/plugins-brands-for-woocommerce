<?php
defined( 'ABSPATH' ) || exit;

$links = array();
$premium_slug = $this->cc->values['premium_slug'] ?? '';
$free_slug = $this->cc->values['free_slug'] ?? '';
$filter_name = $setup_style['name_for_filters'];
$labels = array(
    'documentation'  => __( 'Documentation', 'BeRocket_domain' ),
    'support'        => __( 'Support', 'BeRocket_domain' ),
    'plugin_website' => __( 'Plugin website', 'BeRocket_domain' ),
);
if ( ! $setup_style['hide_header_links'] ) {
    if ( $premium_slug !== '' ) {
        $links['documentation'] = array(
            'text' => '<i class="fa fa-book"></i>',
            'link' => apply_filters( 'brfr_docs_link_' . $filter_name, "https://docs.berocket.com/plugin/{$premium_slug}" ),
        );
    }

    $has_paid_support = berocket_has_premium( $this->cc->info ) && $this->plugin_version_capability > 10;
    $support_url = $has_paid_support
        ? ( $premium_slug === '' ? '' : "https://berocket.com/support/support-{$premium_slug}" )
        : ( $free_slug === '' ? '' : "https://wordpress.org/support/plugin/{$free_slug}/" );
    if ( $support_url !== '' ) {
        $links['support'] = array(
            'text' => '<i class="fa fa-support"></i>',
            'link' => apply_filters( 'brfr_support_link_' . $filter_name, $support_url ),
        );
    }
    $links = apply_filters( 'brfr_header_links_' . $filter_name, $links );

    if ( ! $has_paid_support && $free_slug !== '' ) {
        $plugin_url = "https://wordpress.org/plugins/{$free_slug}/";
    } else {
        $plugin_url = $premium_slug === '' ? ( $plugin_info['PluginURI'] ?? '' ) : "https://berocket.com/{$premium_slug}/";
    }
    if ( $plugin_url !== '' && ! isset( $links['plugin_website'] ) ) {
        $links['plugin_website'] = array( 'link' => $plugin_url );
    }
}
?>
<aside class="br-settings-v2-rail" aria-label="<?php esc_attr_e( 'Resources', 'BeRocket_domain' ); ?>">
    <?php if ( ! empty( $links ) ) : ?>
        <div class="br-settings-v2-resource-card">
            <h2><?php esc_html_e( 'Resources', 'BeRocket_domain' ); ?></h2>
            <ul>
                <?php foreach ( $links as $key => $link ) : ?>
                    <?php if ( empty( $link['link'] ) ) { continue; } ?>
                    <?php $label = $link['label'] ?? $labels[ $key ] ?? ucwords( str_replace( array( '-', '_' ), ' ', $key ) ); ?>
                    <li>
                        <a href="<?php echo esc_url( $link['link'] ); ?>" target="_blank" rel="noopener">
                            <span><?php echo esc_html( $label ); ?></span>
                            <span class="dashicons dashicons-external" aria-hidden="true"></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php
    if ( ! $setup_style['hide_additional_blocks'] ) {
        $plugin_premium_template = $this->info['plugin_dir'] . '/templates/premium.php';
        require_once ( berocket_has_premium( $this->cc->info ) && file_exists( $plugin_premium_template ) )
            ? $plugin_premium_template
            : dirname( __DIR__, 2 ) . '/premium.php';
    }
    ?>
    <div class="br-settings-v2-preview-control"></div>
</aside>
