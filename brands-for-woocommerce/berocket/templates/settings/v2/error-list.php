<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="berocket_plugin_errors_list">
    <div class="br-account-errors-heading">
        <h2><?php esc_html_e( 'Error List', 'BeRocket_domain' ); ?>
            <span class="br-account-errors-count"><?php echo count( $errors ); ?></span>
        </h2>
        <?php if ( $errors ) : ?>
            <button type="button" class="button not_berocket_button br-settings-v2-action berocket_clear_errors_notices"
                    value="<?php echo esc_attr( $plugin_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'berocket_error_notices_get' ) ); ?>">
                <span class="dashicons dashicons-trash" aria-hidden="true"></span>
                <?php esc_html_e( 'Clear errors for plugin', 'BeRocket_domain' ); ?>
            </button>
        <?php endif; ?>
    </div>
    <?php if ( ! $errors ) : ?>
        <p class="br-account-errors-empty">
            <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
            <?php esc_html_e( 'No errors found for this plugin.', 'BeRocket_domain' ); ?>
        </p>
    <?php endif; ?>
    <?php foreach ( $errors as $error ) :
        $has_details = ! empty( $error['data'] );
        $timestamp = $error['time'] ?? current_time( 'timestamp' );
        ?>
        <?php if ( $has_details ) : ?>
            <details class="berocket_plugin_error">
                <summary class="br-account-error-row">
                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        <?php else : ?>
            <div class="berocket_plugin_error br-account-error-row">
        <?php endif; ?>
                <time datetime="<?php echo esc_attr( date( 'Y-m-d\TH:i:s', $timestamp ) ); ?>"><?php echo esc_html( date( 'Y-m-d H:i:s', $timestamp ) ); ?></time>
                <span class="br-account-error-message"><?php echo esc_html( $error['message'] ?? __( 'No error message', 'BeRocket_domain' ) ); ?></span>
        <?php if ( $has_details ) :
            $data = print_r( $error['data'], true );
            if ( is_array( $error['data'] ) ) {
                $data = substr( $data, 8, -2 );
            }
            ?>
                </summary>
                <pre><?php echo esc_html( $data ); ?></pre>
            </details>
        <?php else : ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
