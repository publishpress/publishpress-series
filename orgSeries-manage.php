<?php
/* This page hooks into the Manage Series page that was automatically added by WordPress custom-taxonomy
*/

//hook into the edit columns on "manage series" page
defined('ABSPATH') || exit;

add_filter('manage_edit-' . ppseries_get_series_slug() . '_columns', 'manage_series_columns');
add_filter('manage_' . ppseries_get_series_slug() . '_custom_column', 'manage_series_columns_action', 1, 3);
add_filter('term_updated_messages', 'ppseries_series_updated_messages');
add_action('' . ppseries_get_series_slug() . '_edit_form_fields', 'edit_series_form_fields', 10, 2);
//hooking into insert_term, update_term and delete_term
add_action('created_' . ppseries_get_series_slug() . '', 'wp_insert_series', 10, 2);
add_action('edited_' . ppseries_get_series_slug() . '', 'wp_update_series', 10, 2);
add_action('delete_' . ppseries_get_series_slug() . '', 'wp_delete_series', 10, 2);
add_action('wp_ajax_pp_series_reordering_terms', 'ajax_pp_series_reordering_terms');
add_action('edited_series_group', 'pp_series_save_group_term_order', 10, 2);

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
if (! empty($_REQUEST['taxonomy']) && in_array($_REQUEST['taxonomy'], [ppseries_get_series_slug(), 'series_group'], true)) {
    add_action('load-edit-tags.php', 'pp_series_edit_tags');
}
add_filter('terms_clauses', 'pp_series_terms_clauses', 10, 3);
add_filter('get_terms_orderby', 'pp_series_get_terms_orderby', 1, 2);

function pp_series_edit_tags()
{
    add_action('admin_print_scripts-edit-tags.php', 'pp_series_term_enqueue_scripts');
    add_action('admin_head-edit-tags.php', 'pp_series_term_admin_head');
    add_action('admin_head-edit-tags.php', 'pp_series_term_help_tab');
    add_action('quick_edit_custom_box', 'pp_series_quick_edit_term_order', 10, 3);
}

/*
 * Order column. WordPress only renders quick_edit_custom_box fields for registered
 * columns, so the Quick Edit "Order" field needs this column to exist.
 * Registered on every request (not only edit-tags.php) so the row returned by
 * the Quick Edit AJAX save keeps the column.
 */
add_filter('manage_edit-' . ppseries_get_series_slug() . '_columns', 'pp_series_term_order_column', 20);
add_filter('manage_edit-series_group_columns', 'pp_series_term_order_column', 20);
add_filter('manage_' . ppseries_get_series_slug() . '_custom_column', 'pp_series_term_order_column_value', 20, 3);
add_filter('manage_series_group_custom_column', 'pp_series_term_order_column_value', 20, 3);
add_filter('manage_edit-' . ppseries_get_series_slug() . '_columns', 'pp_series_term_move_column', 1000);

function pp_series_term_move_column($columns)
{
    // Append after other plugin columns so controls stay at the right edge.
    unset($columns['series_move']);
    $columns['series_move'] = __('Move', 'organize-series');
    return $columns;
}

/*
 * Keep less-used term columns out of the default view; users can show them under
 * Screen Options. Hidden columns are still rendered, so Quick Edit keeps working.
 */
add_filter('default_hidden_columns', 'pp_series_term_order_default_hidden', 10, 2);

function pp_series_term_order_default_hidden($hidden, $screen)
{
    if ($screen && in_array($screen->id, ['edit-' . ppseries_get_series_slug(), 'edit-series_group'], true)) {
        $hidden[] = 'order';
    }

    if ($screen && $screen->id === 'edit-' . ppseries_get_series_slug()) {
        $hidden[] = 'description';
        $hidden[] = 'series_id';
    }

    return $hidden;
}

function pp_series_term_order_column($columns)
{
    $columns['order'] = __('Order', 'organize-series');
    return $columns;
}

function pp_series_term_order_column_value($content, $column_name, $term_id)
{
    if ('order' !== $column_name) {
        return $content;
    }

    $term  = get_term((int) $term_id);
    $order = ($term && !is_wp_error($term) && isset($term->term_order)) ? (int) $term->term_order : 0;

    return $content . '<span class="pp-series-term-order" data-order="' . esc_attr($order) . '">' . esc_html($order) . '</span>';
}

/**
 * Save the Quick Edit order for Series Categories (Series use wp_update_series()).
 * WordPress verifies the nonce for term edits and Quick Edit before this hook.
 */
function pp_series_save_group_term_order($term_id, $tt_id)
{
    global $wpdb;

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WordPress before edited_{taxonomy}.
    if (!isset($_POST['term_order'])) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WordPress before edited_{taxonomy}.
    if (isset($_POST['term_order_original']) && (int) $_POST['term_order_original'] === (int) $_POST['term_order']) {
        return;
    }

    $tax = get_taxonomy('series_group');
    if (!$tax || !current_user_can($tax->cap->edit_terms)) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WordPress before edited_{taxonomy}.
    $wpdb->update($wpdb->terms, array('term_order' => (int) $_POST['term_order']), array('term_id' => (int) $term_id));
    clean_term_cache((int) $term_id, 'series_group');
}

function pp_series_term_enqueue_scripts()
{

    wp_enqueue_script('jquery');
    wp_enqueue_script('jquery-ui-sortable');

    wp_enqueue_script('pp-series-term-order-quick-edit', SERIES_PATH_URL . 'js/term-quick-edit.js', array( 'jquery' ), ORG_SERIES_VERSION, true);
    wp_enqueue_script('pp-series-term-order-reorder', SERIES_PATH_URL . 'js/term-reorder.js', array( 'jquery-ui-sortable', 'wp-a11y' ), ORG_SERIES_VERSION, true);

    wp_localize_script('pp-series-term-order-reorder', 'orderL10n', array(
        'nonce'         => wp_create_nonce('series-order-nonce'),
        'moveColumn'    => get_current_screen()->taxonomy === ppseries_get_series_slug() ? 'series_move' : '',
        'moveUp'        => __('Move up', 'organize-series'),
        'moveDown'      => __('Move down', 'organize-series'),
        /* translators: %s: term name */
        'moveUpLabel'   => __('Move up: %s', 'organize-series'),
        /* translators: %s: term name */
        'moveDownLabel' => __('Move down: %s', 'organize-series'),
        /* translators: 1: term name, 2: new position, 3: number of rows */
        'moved'         => __('%1$s moved to position %2$d of %3$d.', 'organize-series'),
        'saved'         => __('Order saved.', 'organize-series'),
        'error'         => __('The new order could not be saved. Reload the page and try again.', 'organize-series'),
    ));
}

function pp_series_quick_edit_term_order($column_name = '', $screen = '', $name = '')
{

    // Bail if not the `order` column on the `edit-tags` screen for a visible taxonomy
    if (( 'order' !== $column_name ) || ( 'edit-tags' !== $screen ) || ! in_array($name, [ppseries_get_series_slug(), 'series_group'], true)) {
        return false;
    } ?>

    <fieldset>
        <div class="inline-edit-col">
            <label>
                <span class="title"><?php esc_html_e('Order', 'organize-series'); ?></span>
                <span class="input-text-wrap">
                    <input type="number" step="1" class="ptitle" name="term_order" value="" size="11">
                    <input type="hidden" name="term_order_original" value="">
                </span>
            </label>
        </div>
    </fieldset>

    <?php
}

function pp_series_term_help_tab()
{
    get_current_screen()->add_help_tab(array(
        'id'      => 'wp_term_order_help_tab',
        'title'   => __('Term Order', 'organize-series'),
        'content' => '<p>' . __('To reposition an item, drag and drop the row by "clicking and holding" it anywhere and moving it to its new position.', 'organize-series') . '</p>'
            . '<p>' . __('You can also use the "Move up" and "Move down" buttons in each row. They work with the keyboard and save the new order straight away.', 'organize-series') . '</p>',
    ));
}

function pp_series_term_admin_head()
{
    ?>

    <style type="text/css">
        .column-order {
            text-align: center;
            width: 74px;
        }

        .wp-list-table .ui-sortable tr:not(.no-items) {
            cursor: move;
        }

        .pp-series-term-move-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 6px;
        }

        .pp-series-term-move-buttons .button {
            cursor: pointer;
        }

        .taxonomy-<?php echo esc_attr(ppseries_get_series_slug()); ?> .wp-list-table .column-series_move {
            width: 94px;
        }

        .taxonomy-<?php echo esc_attr(ppseries_get_series_slug()); ?> .wp-list-table td.column-series_move .pp-series-term-move-buttons {
            flex-direction: column;
            align-items: flex-start;
            margin-top: 0;
        }

        @media screen and (max-width: 782px) {
            .taxonomy-<?php echo esc_attr(ppseries_get_series_slug()); ?> .wp-list-table th.column-series_move,
            .taxonomy-<?php echo esc_attr(ppseries_get_series_slug()); ?> .wp-list-table td.column-series_move {
                display: table-cell !important;
            }
        }

        .striped.dragging > tbody > .ui-sortable-helper ~ tr:nth-child(even) {
            background: #f9f9f9;
        }

        .striped.dragging > tbody > .ui-sortable-helper ~ tr:nth-child(odd) {
            background: #fff;
        }

        .wp-list-table .to-updating tr,
        .wp-list-table .ui-sortable tr.inline-editor {
            cursor: default;
        }

        .wp-list-table .ui-sortable-placeholder {
            outline: 1px dashed #bbb;
            background: #f1f1f1 !important;
            visibility: visible !important;
        }
        .wp-list-table .ui-sortable-helper {
            background-color: #fff !important;
            outline: 1px solid #bbb;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.175);
        }
        .wp-list-table .ui-sortable-helper .row-actions {
            visibility: hidden;
        }
        .to-row-updating .check-column {
            background: url('<?php echo admin_url('/images/spinner.gif');?>') 10px 9px no-repeat;
        }
        @media print,
        (-o-min-device-pixel-ratio: 5/4),
        (-webkit-min-device-pixel-ratio: 1.25),
        (min-resolution: 120dpi) {
            .to-row-updating .check-column {
                background-image: url('<?php echo admin_url('/images/spinner-2x.gif');?>');
                background-size: 20px 20px;
            }
        }
        .to-row-updating .check-column input {
            visibility: hidden;
        }

        /* Hide optional fields on Add New Series form only. WordPress generates the slug from the name. */
        #col-left .form-field.term-description-wrap,
        #col-left .form-field.term-parent-wrap,
        #col-left .form-field.term-slug-wrap,
        div#side-info-column {
            display: none !important;
        }

        /* Align the Series list with the first field in the compact add form. */
        @media screen and (min-width: 783px) {
            #col-right .col-wrap {
                margin-top: -10px;
            }
        }

    </style>

    <?php
}

function ppseries_series_updated_messages($messages)
{
    $taxonomy = ppseries_get_series_slug();

    $messages[$taxonomy] = array(
        0 => '',
        1 => __('Series added.', 'organize-series'),
        2 => __('Series deleted.', 'organize-series'),
        3 => __('Series updated.', 'organize-series'),
        4 => __('Series not added.', 'organize-series'),
        5 => __('Series not updated.', 'organize-series'),
        6 => __('Series deleted.', 'organize-series'),
    );

    return $messages;
}

// note following function WILL NOT delete the actual image file from the server.  I don't think it's needed at this point.
function wp_delete_series($series_ID, $taxonomy_id)
{
    global $wpdb;
    seriesicons_delete($series_ID);
    wp_reset_series_order_meta_cache('', $series_ID, true);
    $series_part = SERIES_PART_KEY . '_' . $series_ID;
    $wpdb->query($wpdb->prepare("DELETE FROM $wpdb->postmeta WHERE meta_key = %s", $series_part));
}

// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress verifies term create/edit requests before these taxonomy hooks.
function wp_insert_series($series_id, $taxonomy_id)
{
    global $_POST, $wpdb;

    $series_icon = isset($_POST['series_icon_loc']) ? sanitize_text_field(wp_unslash($_POST['series_icon_loc'])) : null;

    if (isset($series_icon) || $series_icon != '') {
        $build_path = seriesicons_url();
        $series_icon = str_replace($build_path, '', $series_icon);
    }

    $series_icon = seriesicons_write($series_id, $series_icon);

    $term_order = isset($_POST['term_order']) ? (int) $_POST['term_order'] : null;
    // Skip when Quick Edit left the order untouched, so a stale value can't undo a drag or Move reorder.
    if (null !== $term_order && !(isset($_POST['term_order_original']) && (int) $_POST['term_order_original'] === $term_order)) {
        ppseries_set_term_order($series_id, $term_order);
    }
}

function wp_update_series($series_id, $taxonomy_id)
{
    global $_POST, $wpdb;
    $series_icon_loc = isset($_POST['series_icon_loc']) ? sanitize_text_field(wp_unslash($_POST['series_icon_loc'])) : '';
    $delete_image = !empty($_POST['delete_image']);
    if (empty($series_icon_loc)) {
        $series_icon_loc = '';
    }
    if (empty($delete_image)) {
        $delete_image = false;
    }

    $series_icon = $series_icon_loc;

    if (!empty($series_icon) || $series_icon != '') {
        $build_path = seriesicons_url();
        $series_icon = str_replace($build_path, '', $series_icon);
    }

    if ($delete_image) {
        seriesicons_delete(absint($series_id));
    } else {
        $series_icon = seriesicons_write(absint($series_id), sanitize_text_field($series_icon));
    }

    $term_order = isset($_POST['term_order']) ? (int) $_POST['term_order'] : null;
    // Skip when Quick Edit left the order untouched, so a stale value can't undo a drag or Move reorder.
    if (null !== $term_order && !(isset($_POST['term_order_original']) && (int) $_POST['term_order_original'] === $term_order)) {
        ppseries_set_term_order($series_id, $term_order);
    }
}

// phpcs:enable WordPress.Security.NonceVerification.Missing

function manage_series_columns($columns)
{
    global $orgseries, $pagenow;
    $columns['posts'] = __('Posts', 'organize-series');
    $columns['series_order'] = __('Series Order', 'organize-series');
    $columns['series_id'] = __('ID', 'organize-series');
    return $columns;
}

function manage_series_columns_action($content, $column_name, $id)
{
    global $orgseries;
    $output = $content;
    if ($column_name == 'series_order') {
        $output .= '<a href="' . admin_url('edit.php?page=manage-issues&action=part&series_ID=' . $id . '') . '" title="' . __('Series Order', 'organize-series') . '">' . __('Series Order', 'organize-series') . ' </a>';
    }

    if ($column_name === 'series_id') {
        $output .= $id;
    }
    return $output;
}


function edit_series_form_fields($series, $taxonomy)
{
    global $orgseries;
    $series_icon = get_series_icon('fit_width=100&fit_height=100&link=0&expand=true&display=0&series=' . $series->term_id);
    $icon_loc = series_get_icons($series->term_id);
    if ($icon_loc || $icon_loc != '') {
        $series_icon_loc = seriesicons_url() . $icon_loc;
    } else {
        $series_icon_loc = '';
    }
    ?>
    <tr class="form-field">
        <th scope="row" valign="top">
            <label for="term_order">
                <?php esc_html_e('Order', 'organize-series'); ?>
            </label>
        </th>
        <td>
        <input name="term_order" id="term_order" type="text" value="<?php echo $series->term_order; ?>" size="11" />
            <p class="description">
                <?php esc_html_e('Terms are usually ordered alphabetically, but you can choose your own order by entering a number (1 for first, etc.) in this field.', 'organize-series'); ?>
            </p>
        </td>
    </tr>

            <tr valign="top">
                <?php if ($series->term_id != '') { ?>
                <th scope="row"><?php esc_html_e('Current series featured image:', 'organize-series'); ?></th><?php
                } ?>
                <td>
                    <?php if ($series_icon != '') {
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            echo $series_icon;
                    } else {
                        echo '<p>' . esc_html__('No featured image currently', 'organize-series') . '</p>';
                    }
                    ?>
                    <div id="selected-icon" role="status" aria-live="polite" aria-atomic="true"></div>
                </td>
            </tr>
            <?php if ($series_icon != '') { ?>
            <tr>
                <th></th>
                <td>
                    <p style="width: 50%;"><label for="delete_image"><input style="margin-top: 0px;" name="delete_image" id="delete_image" type="checkbox" value="true" />  <?php esc_html_e('Delete image? (note: there will not be an image associated with this series if you select this)', 'organize-series'); ?></label></p>
                </td>
            </tr>
            <?php } ?>
            <tr valign="top">
            <th scope="row"><label for="series_icon_loc_display"><?php esc_html_e('Series featured image upload:', 'organize-series'); ?></label></th>
            <td>
                <input id="series_icon_loc_display" type="text" size="36" name="series_icon_loc_display" value="" disabled="disabled"/>
                <input id="upload_image_button" type="button" value="<?php esc_attr_e('Select Image', 'organize-series'); ?>" />
                <p><?php esc_html_e('Upload a featured image for the series.', 'organize-series'); ?></p>
                <input id="series_icon_loc" type="hidden" name="series_icon_loc" />
            </td>
            </tr>
    <?php
}

function ajax_pp_series_reordering_terms()
{
    global $wpdb;

    $return_data = new stdClass();
    $return_data->status = 'error';
    // Bail if required term data is missing
    if (!isset($_POST['terms']) || !isset($_POST['nonce']) || !isset($_POST['tax']) || !is_array($_POST['terms'])) {
        $return_data->message = __('Invalid form data', 'organize-series');
        die(wp_json_encode($return_data));
    }

    $terms = array_map('sanitize_text_field', wp_unslash($_POST['terms']));
    $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
    $tax = sanitize_text_field(wp_unslash($_POST['tax']));

    //bail if invalid nonce
    if (!wp_verify_nonce($nonce, 'series-order-nonce')) {
        $return_data->message = __('Invalid nonce, reload and try again', 'organize-series');
        die(wp_json_encode($return_data));
    }

    // Attempt to get the taxonomy
    $tax = get_taxonomy($tax);

    // Bail if taxonomy does not exist
    if (empty($tax)) {
        $return_data->message = __('Invalid taxonomy', 'organize-series');
        die(wp_json_encode($return_data));
    }

    // Bail if current user cannot assign terms
    if (! current_user_can($tax->cap->edit_terms)) {
        $return_data->message = __('Not enough permission', 'organize-series');
        die(wp_json_encode($return_data));
    }

    $return_data->status = 'success';
    $return_data->message = __('Updated successfully', 'organize-series');

    $terms = array_values(array_filter(array_map('absint', $terms)));
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
    $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
    $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';

    $ordered_ids = pp_series_reorder_full_list($tax->name, $terms, $paged, $search);

    // Only write the terms whose order changes: a move usually touches two rows, not the whole taxonomy.
    global $wpdb;
    $current_orders = array_map('intval', wp_list_pluck($wpdb->get_results($wpdb->prepare(
        "SELECT t.term_id, t.term_order FROM {$wpdb->terms} AS t
        INNER JOIN {$wpdb->term_taxonomy} AS tt ON t.term_id = tt.term_id
        WHERE tt.taxonomy = %s",
        $tax->name
    ), OBJECT_K), 'term_order'));

    $return_data->orders = [];
    foreach ($ordered_ids as $key => $term_id) {
        $new_order = $key + 1;
        if (!isset($current_orders[$term_id]) || $current_orders[$term_id] !== $new_order) {
            ppseries_set_term_order((int) $term_id, $new_order);
        }
        if (in_array($term_id, $terms, true)) {
            $return_data->orders[$term_id] = $new_order;
        }
    }

    die(wp_json_encode($return_data));
}

/**
 * Merge the new order of the rows shown on one list page into the order of every term
 * in the taxonomy, so a reorder on page 2+ doesn't reuse the numbers of page 1.
 *
 * @param string $taxonomy Taxonomy name.
 * @param int[]  $page_ids Term IDs of the page's rows, in their new order.
 * @param int    $paged    List page the rows came from.
 * @param string $search   Search term the list was filtered by, if any.
 * @return int[] Every term ID of the taxonomy, in its new order.
 */
function pp_series_reorder_full_list($taxonomy, $page_ids, $paged, $search = '')
{
    global $wpdb;

    // Same order as the list (term_order), with term_id to break ties so every request agrees.
    $all_ids = array_map('intval', $wpdb->get_col($wpdb->prepare(
        "SELECT t.term_id FROM {$wpdb->terms} AS t
        INNER JOIN {$wpdb->term_taxonomy} AS tt ON t.term_id = tt.term_id
        WHERE tt.taxonomy = %s
        ORDER BY t.term_order ASC, t.term_id ASC",
        $taxonomy
    )));

    $page_ids = array_values(array_intersect($page_ids, $all_ids));
    if (empty($page_ids)) {
        return [];
    }

    if ('' !== $search) {
        // A filtered page doesn't map to a block of positions: keep the slots its rows held.
        $slots = array_keys(array_intersect($all_ids, $page_ids));
        foreach ($slots as $index => $slot) {
            $all_ids[$slot] = $page_ids[$index];
        }

        return $all_ids;
    }

    $per_page = (int) get_user_option("edit_{$taxonomy}_per_page");
    if ($per_page < 1) {
        $per_page = 20;
    }
    /** This filter is documented in wp-admin/includes/class-wp-list-table.php */
    $per_page = (int) apply_filters("edit_{$taxonomy}_per_page", $per_page);
    $offset   = max(0, ($paged - 1) * max(1, $per_page));

    $rest   = array_values(array_diff($all_ids, $page_ids));
    $offset = min($offset, count($rest));
    array_splice($rest, $offset, 0, $page_ids);

    return $rest;
}

function pp_series_terms_clauses($clauses, $taxonomies, $args)
{
    global $wpdb;

    if (!in_array(ppseries_get_series_slug(), $taxonomies) && !in_array('series_group', $taxonomies)) {
        return $clauses;
    }


    if (!$wpdb->get_var("SHOW COLUMNS FROM `{$wpdb->terms}` LIKE 'term_order'")) {
        return $clauses;
    }

    if (is_admin()) {
        //return if use orderby columns
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
        if (isset($_GET['orderby']) && $_GET['orderby'] !=  'term_order') {
            return $clauses;
        }
        if ((!isset($args['ignore_term_order']) ||  (isset($args['ignore_term_order']) && $args['ignore_term_order']  !== true))) {
            $clauses['orderby'] =   'ORDER BY t.term_order';
        }

        return $clauses;
    }

    if ((!isset($args['ignore_term_order']) ||  (isset($args['ignore_term_order'])  &&  $args['ignore_term_order']  !== true) )) {
        $clauses['orderby'] =   'ORDER BY t.term_order';
    }

    return $clauses;
}

function pp_series_get_terms_orderby($orderby, $args)
{
    global $wpdb;

    if (!isset($args['taxonomy'])) {
        return $orderby;
    }

    if (isset($args['ignore_term_order']) && $args['ignore_term_order']  === true) {
        return $orderby;
    }

    if (is_array($args['taxonomy']) && !in_array(ppseries_get_series_slug(), $args['taxonomy']) && !in_array('series_group', $args['taxonomy'])) {
        return $orderby;
    }

    if (!is_array($args['taxonomy']) && !in_array($args['taxonomy'], [ppseries_get_series_slug(), 'series_group'])) {
        return $orderby;
    }

    if (isset($args['orderby']) && $args['orderby'] == "term_order" && $orderby != "term_order") {
        if ($wpdb->get_var("SHOW COLUMNS FROM `{$wpdb->terms}` LIKE 'term_order'")) {
            return "t.term_order";
        }
    }

    return $orderby;
}
/** Save native Series display order, shared with authenticated non-form clients. */
function ppseries_set_term_order($term_id, $order)
{
    global $wpdb;
    $result = $wpdb->update($wpdb->terms, ['term_order' => (int) $order], ['term_id' => (int) $term_id], ['%d'], ['%d']);
    clean_term_cache((int) $term_id);
    return $result !== false;
}

/** Find post objects affected by the native Series order-metadata cleanup. */
function ppseries_get_order_meta_post_ids($series_id, $limit = 1001)
{
    global $wpdb;
    $key = SERIES_PART_KEY . '_' . (int) $series_id;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT post_id FROM $wpdb->postmeta WHERE meta_key = %s ORDER BY post_id LIMIT %d",
        $key,
        max(1, (int) $limit)
    ));
    if ($wpdb->last_error) {
        return new WP_Error('ppseries_order_read_failed', __('Series order metadata could not be read. No cleanup was authorized.', 'organize-series'), ['status' => 500]);
    }
    return array_map('intval', $ids);
}
