<?php
defined( 'ABSPATH' ) || exit;

$has_rail = ! $setup_style['hide_header_links'] || ! $setup_style['hide_additional_blocks'];
$form_id = 'br-settings-v2-form-' . sanitize_key( $setup_style['name_for_filters'] );
?>
<div class="br-settings-v2-workspace<?php echo $has_rail ? ' br-settings-v2-with-rail' : ''; ?>">
    <aside class="br-settings-v2-sidebar">
        <?php if ( ! $setup_style['hide_header'] ) : ?>
            <div class="br-settings-v2-brand">
                <img src="<?php echo esc_url( plugins_url( 'assets/settings/v2/berocket-logo.png', BeRocket_framework_file ) ); ?>" width="40" height="40" alt="">
                <div>
                    <strong><?php echo esc_html( $setup_style['header_name'] ); ?></strong>
                    <span><?php esc_html_e( 'by BeRocket', 'BeRocket_domain' ); ?></span>
                </div>
            </div>
        <?php endif; ?>
        <nav class="br-settings-v2-navigation" aria-label="<?php esc_attr_e( 'Plugin settings', 'BeRocket_domain' ); ?>">
            <ul class="side"><?php echo $page_menu; ?></ul>
        </nav>
        <?php
        if ( ! $setup_style['hide_additional_blocks']
            && isset( $this->plugin_version_capability )
            && $this->plugin_version_capability <= 5
            && ! file_exists( $this->info['plugin_dir'] . '/templates/premium.php' )
        ) {
            $review = apply_filters( 'berocket_rate_plugin_window', '', br_get_value_from_array( $this->cc->info, 'id' ) );
            if ( $review ) {
                echo '<div class="br-settings-v2-review">', $review, '</div>';
            }
        }
        ?>
    </aside>

    <section class="content br-settings-v2-main" aria-labelledby="<?php echo esc_attr( $form_id . '-title' ); ?>">
        <div class="br-settings-v2-page-heading">
            <div class="br-settings-v2-heading-copy">
                <div class="title br-settings-v2-tab-title" id="<?php echo esc_attr( $form_id . '-title' ); ?>" role="heading" aria-level="1">
                    <?php echo $title; ?>
                </div>
                <?php if ( ! $setup_style['hide_header'] && $setup_style['header_description'] !== '' ) : ?>
                    <p class="br-settings-v2-description"><?php echo esc_html( $setup_style['header_description'] ); ?></p>
                <?php endif; ?>
            </div>
            <?php if ( ! $setup_style['hide_form'] && ! $setup_style['hide_save_button'] ) : ?>
                <button class="button button-primary not_berocket_button br-settings-v2-save" type="submit" form="<?php echo esc_attr( $form_id ); ?>">
                    <span class="dashicons dashicons-yes" aria-hidden="true"></span>
                    <span><?php esc_html_e( 'Save Changes', 'BeRocket_domain' ); ?></span>
                </button>
            <?php endif; ?>
        </div>
        <?php if ( ! $setup_style['hide_form'] ) : ?>
            <form id="<?php echo esc_attr( $form_id ); ?>" data-plugin="<?php echo esc_attr( $this->cc->info['plugin_name'] ); ?>"
                class="br_framework_submit_form <?php echo esc_attr( $this->cc->info['plugin_name'] . '_submit_form' ); ?><?php echo isset( $this->plugin_version_capability ) && $this->plugin_version_capability <= 5 ? ' show_premium' : ''; ?>"
                method="post" action="options.php">
                <?php settings_fields( $this->cc->values['option_page'] ); ?>
        <?php endif; ?>
        <?php echo $page_content; ?>
        <?php if ( ! $setup_style['hide_save_button'] ) : ?>
            <div class="br_save_error"></div>
        <?php endif; ?>
        <?php if ( ! $setup_style['hide_form'] ) : ?>
            </form>
        <?php endif; ?>
    </section>

    <?php if ( $has_rail ) : ?>
        <?php include __DIR__ . '/sidebar.php'; ?>
    <?php endif; ?>
</div>
