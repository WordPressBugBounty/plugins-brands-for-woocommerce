<?php
$name_for_condition = $name;
if( ! empty($additional['hook_name']) ) {
    $hook_name = $additional['hook_name'];
} else {
    return false;
}
$condition_types = apply_filters($hook_name.'_types', array());
$is_ui_v2 = ( $additional['ui_version'] ?? 1 ) === 2;
$fields_class = $is_ui_v2 ? 'br-settings-v2-condition-fields' : 'br_current_cond';
if ( $is_ui_v2 ) {
    $global_class = trim( $global_class . ' br-settings-v2 br-settings-v2-main br-settings-v2-editor-panel br-settings-v2-conditions' );
}
$control_labels = array(
    'berocket_remove_condition' => __( 'Remove condition', 'BeRocket_domain' ),
    'berocket_add_condition'    => __( 'Add condition', 'BeRocket_domain' ),
    'br_remove_group'           => __( 'Remove group', 'BeRocket_domain' ),
    'br_add_group'              => __( 'Add group', 'BeRocket_domain' ),
);
$condition_control = static function ( $class, $icon ) use ( $is_ui_v2, $control_labels ) {
    if ( ! $is_ui_v2 ) {
        echo '<span class="button ', esc_attr( $class ), '"><i class="fa fa-', esc_attr( $icon ), '"></i></span>';
        return;
    }
    $label = $control_labels[$class];
    echo '<button type="button" class="button not_berocket_button ', esc_attr( $class ), '">';
    echo '<span class="br-settings-v2-condition-icon br-settings-v2-condition-icon-', esc_attr( $icon ), '" aria-hidden="true"></span>';
    if ( $class === 'berocket_remove_condition' ) {
        echo '<span class="screen-reader-text">', esc_html( $label ), '</span>';
    } else {
        echo '<span>', esc_html( $label ), '</span>';
    }
    echo '</button>';
};
?>
<div class="submitbox<?php if( ! empty($global_class) ) echo ' ' . $global_class; ?>" id="submitpost">
    <?php do_action($hook_name.'_conditions_docs'); ?>
    <div class="berocket_conditions_block">
        <div class="br_condition_example" style="display:none;">
            <div class="br_cond_select" data-current="1">
                <span>
                    <select class="br_cond_type">
                        <?php
                        foreach($condition_types as $condition_type_slug => $condition_type_name) {
                            echo '<option value="', $condition_type_slug, '">', $condition_type_name, '</option>';
                        }
                        do_action($hook_name.'_conditions_select_after');
                        ?>
                    </select>
                </span>
                <?php $condition_control( 'berocket_remove_condition', 'minus' ); ?>
                <div class="<?php echo esc_attr( $fields_class ); ?>">
                </div>
            </div>
            <?php $condition_control( 'berocket_add_condition', 'plus' ); ?>
            <?php $condition_control( 'br_remove_group', 'minus' ); ?>
        </div>
        <div class="br_cond_example" style="display:none;">
            <?php
            foreach($condition_types as $condition_type_slug => $condition_type_name) {
                $condition_html = apply_filters($hook_name . '_type_' . $condition_type_slug, '', '%name%[%id%][%current_id%]', array('is_example' => true));
                if( ! empty($condition_html) ) {
                    echo '<div class="br_cond br_cond_', $condition_type_slug, '">
                    ', $condition_html, '
                    <input type="hidden" name="%name%[%id%][%current_id%][type]" value="', $condition_type_slug, '">
                    </div>';
                }
            }
            ?>
        </div>
        <div class="<?php echo $is_ui_v2 ? 'br-settings-v2-condition-groups' : 'br_conditions'; ?>">
            <?php
            $last_id = 0;
            // Group and condition keys are UI indexes, never trusted HTML.
            // Reindex on read as well to protect against previously stored keys.
            foreach(br_normalize_conditions($value) as $id => $data) {
                $current_id = 1;
                $first_element = true;
                ob_start();
                foreach($data as $current => $conditions) {
                    if( ! is_array($conditions) || ! isset($conditions['type']) || ! is_string($conditions['type']) || ! isset($condition_types[$conditions['type']]) ) {
                        continue;
                    }
                    if( $current > $current_id ) {
                        $current_id = $current;
                    }
                    ?>
                    <div class="br_cond_select" data-current="<?php echo esc_attr($current); ?>">
                        <span>
                            <select class="br_cond_type">
                                <?php
                                foreach($condition_types as $condition_type_slug => $condition_type_name) {
                                    echo '<option value="', $condition_type_slug, '"', ( isset($conditions['type']) && $conditions['type'] == $condition_type_slug ? ' selected' : '' ) , '>', $condition_type_name, '</option>';
                                }
                                do_action($hook_name.'_conditions_select_after');
                                ?>
                            </select>
                        </span>
                        <?php if( ! $first_element ) {
                            $condition_control( 'berocket_remove_condition', 'minus' );
                        } else {
                            $first_element = false;
                        } ?>
                        <div class="<?php echo esc_attr( $fields_class ); ?>">
                            <?php
                            $condition_html = apply_filters($hook_name . '_type_' . $conditions['type'], '', $name_for_condition . '[' . $id . '][' . $current . ']', $conditions);
                            if( ! empty($condition_html) ) {
                                echo '<div class="br_cond br_cond_', esc_attr($conditions['type']), '">
                                ', $condition_html, '
                                <input type="hidden" name="' . esc_attr($name_for_condition . '[' . $id . '][' . $current . '][type]') . '" value="', esc_attr($conditions['type']), '">
                                </div>';
                            }
                            ?>
                        </div>
                    </div>
                    <?php
                }
                ?>
                <?php $condition_control( 'berocket_add_condition', 'plus' ); ?>
                <?php $condition_control( 'br_remove_group', 'minus' ); ?>
                <?php
                $html = ob_get_clean();
                echo '<div class="br_html_condition" data-id="'.esc_attr($id).'" data-current="'.esc_attr($current_id).'">';
                echo $html;
                echo '</div>';
                if( $id > $last_id ) {
                    $last_id = $id;
                }
            }
            $last_id++;
            ?>
            <?php $condition_control( 'br_add_group', 'plus' ); ?>
            <?php
            echo '<span class="br_condition_data"y
                    data-last_id="'.esc_attr($last_id).'"
                    data-condition_name="'.esc_attr($name_for_condition).'">
                </span>';
            ?>
        </div>
    </div>
</div>
