<?php
defined( 'ABSPATH' ) || exit;
?>
<section class="br-settings-v2-premium">
    <h2><?php printf( esc_html__( '%s Premium', 'BeRocket_domain' ), esc_html( $this->cc->info['norm_name'] ) ); ?></h2>
    <details>
        <summary><?php esc_html_e( 'See what’s included', 'BeRocket_domain' ); ?></summary>
        <ul>
            <?php foreach ( $feature_list as $feature ) : ?>
                <?php if ( is_scalar( $feature ) ) : ?>
                    <li><?php echo esc_html( (string) $feature ); ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </details>
    <a class="br-settings-v2-premium-link" href="<?php echo esc_url( $dplugin_link . '#buy_now' ); ?>" target="_blank" rel="noopener">
        <?php esc_html_e( 'Get Premium', 'BeRocket_domain' ); ?>
        <span class="dashicons dashicons-external" aria-hidden="true"></span>
    </a>
</section>
