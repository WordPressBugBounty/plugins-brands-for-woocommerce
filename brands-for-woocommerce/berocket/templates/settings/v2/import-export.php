<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="br-account-import-actions">
    <button type="button" class="brfr_import_export_open button not_berocket_button br-settings-v2-action" aria-controls="brfr-import-export">
        <span class="dashicons dashicons-randomize" aria-hidden="true"></span>
        <?php esc_html_e( 'Import/Export', 'BeRocket_domain' ); ?>
    </button>
</div>
<div id="brfr-import-export" class="brfr_import_export_block" style="display: none;">
    <form class="brfr_import_export_form">
        <input name="action" type="hidden" value="brfr_set_import_settings">
        <input name="nonce" type="hidden" value="<?php echo esc_attr( $nonce ); ?>">
        <div class="brfr-import-header">
            <h3><?php esc_html_e( 'Import/Export', 'BeRocket_domain' ); ?></h3>
            <label class="brfr-import-plugin">
                <?php esc_html_e( 'Select plugin', 'BeRocket_domain' ); ?>
                <select class="brfr_import_export_form_plugin" name="plugin">
                    <?php foreach ( $plugins as $slug => $name ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="brfr_import_result" role="status" style="display:none;">
            <p></p>
            <button type="button" class="notice-dismiss brfr_import_result_dismiss"><span class="screen-reader-text"><?php esc_html_e( 'Dismiss notice', 'BeRocket_domain' ); ?></span></button>
        </div>
        <div class="brfr-import-panels">
            <div class="brfr_export_all">
                <label for="brfr-export"><?php esc_html_e( 'Export', 'BeRocket_domain' ); ?></label>
                <div class="brfr_export_wrap">
                    <textarea id="brfr-export" class="brfr_export" readonly spellcheck="false" aria-describedby="brfr-export-hint"></textarea>
                    <div class="brapf_export_loading brfr-loading" role="status" style="display:none;">
                        <?php esc_html_e( 'Loading settings…', 'BeRocket_domain' ); ?>
                    </div>
                </div>
                <p id="brfr-export-hint"><?php esc_html_e( 'Click the field to select all settings for copying.', 'BeRocket_domain' ); ?></p>
                <p class="brfr-export-error" role="alert" style="display:none;"><?php esc_html_e( 'Could not load the settings. Please try again.', 'BeRocket_domain' ); ?></p>
            </div>
            <div class="brfr_import_all">
                <label for="brfr-import"><?php esc_html_e( 'Import', 'BeRocket_domain' ); ?></label>
                <div class="brfr_import_wrap">
                    <textarea id="brfr-import" name="data" class="brfr_import" spellcheck="false" aria-describedby="brfr-import-hint" placeholder="<?php esc_attr_e( 'Paste exported settings here.', 'BeRocket_domain' ); ?>"></textarea>
                    <div class="brapf_import_loading brfr-loading" role="status" style="display:none;">
                        <?php esc_html_e( 'Importing settings…', 'BeRocket_domain' ); ?>
                    </div>
                </div>
                <p id="brfr-import-hint"><?php esc_html_e( 'Custom JavaScript is transferred only if you have permission to edit it. Import settings only from trusted sources.', 'BeRocket_domain' ); ?></p>
                <button type="submit" class="button not_berocket_button br-settings-v2-action brfr_import_send">
                    <span class="dashicons dashicons-upload" aria-hidden="true"></span>
                    <?php esc_html_e( 'Import', 'BeRocket_domain' ); ?>
                </button>
            </div>
        </div>
        <div class="brfr_import_links_step" style="display:none;">
            <h4><?php esc_html_e( 'Review import', 'BeRocket_domain' ); ?></h4>
            <div class="brfr_import_links_notice"></div>
            <div class="brfr_import_links_list"></div>
            <div class="brfr_import_links_actions">
                <button type="button" class="button not_berocket_button br-settings-v2-action brfr_import_confirm"><?php esc_html_e( 'Confirm import', 'BeRocket_domain' ); ?></button>
                <button type="button" class="button not_berocket_button br-settings-v2-action brfr_import_cancel"><?php esc_html_e( 'Cancel', 'BeRocket_domain' ); ?></button>
                <span class="brapf_import_loading brfr-loading" role="status" style="display:none;"><?php esc_html_e( 'Importing settings…', 'BeRocket_domain' ); ?></span>
            </div>
        </div>
    </form>
    <div class="brfr_backup_all">
        <form class="brfr_backup_form" style="display:none;">
            <input name="action" type="hidden" value="brfr_restore_import_backups">
            <input name="nonce" type="hidden" value="<?php echo esc_attr( $nonce ); ?>">
            <label for="brfr-backup"><?php esc_html_e( 'Restore backup', 'BeRocket_domain' ); ?></label>
            <div class="brfr_backup_form_select"></div>
            <button type="submit" class="button not_berocket_button br-settings-v2-action brfr_backup_form_send"><?php esc_html_e( 'Restore', 'BeRocket_domain' ); ?></button>
            <span class="brfr-loading" role="status" style="display:none;"><?php esc_html_e( 'Restoring settings…', 'BeRocket_domain' ); ?></span>
            <span class="brfr-backup-success" role="status" style="display:none;"><?php esc_html_e( 'Backup restored.', 'BeRocket_domain' ); ?></span>
            <span class="brfr_backup_form_error" role="alert"></span>
        </form>
    </div>
</div>
