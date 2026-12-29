<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap br_framework_settings br-settings-v2 br_<?php echo esc_attr( $this->cc->info['plugin_name'] ); ?>_settings" data-ui-version="2">
    <hr class="wp-header-end">
    <?php do_action( 'berocket_above_admin_settings', berocket_isset( $this->plugin_version_capability ), $this ); ?>
    <?php settings_errors(); ?>
    <?php $this->cc->admin_settings(); ?>
    <footer class="br-settings-v2-footer">
        <span><?php esc_html_e( 'UI v2', 'BeRocket_domain' ); ?></span>
    </footer>
</div>
