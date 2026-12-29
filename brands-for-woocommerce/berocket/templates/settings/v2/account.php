<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap br_framework_settings br-settings-v2 br-settings-v2-account" data-ui-version="2">
    <hr class="wp-header-end">
    <div class="br-settings-v2-workspace">
        <aside class="br-settings-v2-sidebar">
            <div class="br-settings-v2-brand">
                <img src="<?php echo esc_url( plugins_url( 'assets/settings/v2/berocket-logo.png', BeRocket_framework_file ) ); ?>" width="40" height="40" alt="">
                <strong><?php esc_html_e( 'BeRocket Account', 'BeRocket_domain' ); ?></strong>
            </div>
            <nav class="br-settings-v2-navigation" aria-label="<?php esc_attr_e( 'Account navigation', 'BeRocket_domain' ); ?>">
                <ul class="side">
                    <?php foreach ( $tabs as $tab => $details ) : ?>
                        <li>
                            <a href="<?php echo esc_url( add_query_arg( 'tab', $tab, $page_url ) ); ?>"
                               data-block="br-account-tab-<?php echo esc_attr( $tab ); ?>"<?php if ( $tab === $active_tab ) echo ' class="active" aria-current="page"'; ?>>
                                <span class="dashicons dashicons-<?php echo esc_attr( $details[1] ); ?>" aria-hidden="true"></span>
                                <?php echo esc_html( $details[0] ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </aside>
        <section class="content br-settings-v2-main" aria-labelledby="br-settings-v2-account-title">
            <form id="br-settings-v2-account-form" method="post" action="<?php echo esc_url( $form_action ); ?>" class="account_key_send br_framework_settings">
                <div class="br-settings-v2-page-heading">
                    <div class="title br-settings-v2-tab-title" id="br-settings-v2-account-title" role="heading" aria-level="1">
                        <span class="dashicons dashicons-<?php echo esc_attr( $tabs[$active_tab][1] ); ?>" aria-hidden="true"></span>
                        <?php echo esc_html( $tabs[$active_tab][0] ); ?>
                    </div>
                    <button type="submit" class="button button-primary not_berocket_button br-settings-v2-save">
                        <span class="dashicons dashicons-yes" aria-hidden="true"></span>
                        <span><?php esc_html_e( 'Save Changes', 'BeRocket_domain' ); ?></span>
                    </button>
                </div>
                <div class="br-account-save-error" role="alert"></div>
                <div class="nav-block br-account-tab-account-settings-block<?php echo $active_tab === 'account-settings' ? ' nav-block-active' : ''; ?>">
                    <?php self::account_settings_fields( $options ); ?>
                </div>
            </form>
            <div class="nav-block br-account-tab-tools-block<?php echo $active_tab === 'tools' ? ' nav-block-active' : ''; ?>">
                <?php self::account_tools_fields( $options ); ?>
                <?php if ( ! $network ) do_action( 'BeRocket_framework_updater_account_form_after', self::$plugin_info ); ?>
            </div>
            <div class="nav-block br-account-tab-errors-block berocket_debug_errors<?php echo $active_tab === 'errors' ? ' nav-block-active' : ''; ?>">
                <?php self::account_errors_panel(); ?>
            </div>
        </section>
    </div>
</div>
