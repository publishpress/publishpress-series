<?php
defined('ABSPATH') || exit;

if (!defined('OS_PUBLISHER_VERSION')) {
    define('OS_PUBLISHER_VERSION', '2.2.5.rc.000');
}

if (!function_exists('ppseries_publisher_reorder_series_slice')) {
    /**
     * Put a reordered subset of a series back into the part slots it already holds.
     *
     * The Series Order screen can be paginated, searched or filtered, so the submitted IDs are often only part of the
     * series. Numbered posts in the subset swap places within their own slots; every other post keeps its part.
     * A post without a part number is slotted in right after the post shown above it. When nothing is shown above
     * it, it stays unnumbered unless $number_unnumbered is true, in which case it goes before the first numbered post.
     *
     * @param int[] $ordered_ids       Numbered post IDs of the series in part order.
     * @param int[] $submitted_ids     Post IDs in the order they were submitted.
     * @param bool  $number_unnumbered Also number posts that have nothing above them.
     *
     * @return int[] The new part order.
     */
    function ppseries_publisher_reorder_series_slice($ordered_ids, $submitted_ids, $number_unnumbered = false)
    {
        $ordered_ids   = array_values(array_map('intval', $ordered_ids));
        $submitted_ids = array_values(array_unique(array_map('intval', $submitted_ids)));
        $numbered_ids  = array_values(array_intersect($submitted_ids, $ordered_ids));

        $slots = [];
        foreach ($numbered_ids as $post_id) {
            $slots[] = array_search($post_id, $ordered_ids, true);
        }
        sort($slots);
        foreach ($slots as $index => $slot) {
            $ordered_ids[$slot] = $numbered_ids[$index];
        }

        $first_numbered_id = isset($numbered_ids[0]) ? $numbered_ids[0] : 0;
        $previous_id       = 0;
        foreach ($submitted_ids as $post_id) {
            if (in_array($post_id, $ordered_ids, true)) {
                $previous_id = $post_id;
                continue;
            }

            if ($previous_id > 0) {
                $position = array_search($previous_id, $ordered_ids, true) + 1;
            } elseif ($number_unnumbered) {
                $position = $first_numbered_id > 0 ? array_search($first_numbered_id, $ordered_ids, true) : count($ordered_ids);
            } else {
                continue;
            }

            array_splice($ordered_ids, $position, 0, [$post_id]);
            $previous_id = $post_id;
        }

        return $ordered_ids;
    }
}

if (!function_exists('series_issue_manager_part')) {
    /**
     * Save the order of (some of) the posts in a series.
     *
     * @param int          $series_ID         Series term ID.
     * @param string|int[] $post_IDs          Post IDs in their new order.
     * @param bool         $number_unnumbered Also number posts without a part that have nothing above them.
     */
    function series_issue_manager_part($series_ID, $post_IDs, $number_unnumbered = false)
    {
        $series_ID = (int) $series_ID;
        $post_ids  = ppseries_publisher_parse_post_ids($post_IDs);
        if ($post_ids === [] || !ppseries_publisher_user_can_all_posts($post_ids, 'edit_post')) {
            return;
        }

        foreach ($post_ids as $post_ID) {
            if (
                in_array(get_post_status($post_ID), ['draft', 'future', 'pending'], true)
                && !current_user_can('publish_post', $post_ID)
            ) {
                return;
            }
        }

        $series_post_ids = get_objects_in_term($series_ID, ppseries_get_series_slug());
        if (empty($series_post_ids) || is_wp_error($series_post_ids)) {
            return;
        }
        $post_ids = array_values(array_intersect($post_ids, array_map('intval', $series_post_ids)));

        //publishing numbers the post in each of its series (refresh_series_count_on_status_change).
        foreach ($post_ids as $post_ID) {
            if (in_array(get_post_status($post_ID), ['draft', 'future', 'pending'], true)) {
                wp_update_post(
                    array(
                        'ID' => $post_ID,
                        'post_date' => current_time('mysql'),
                        'post_date_gmt' => '',
                        'post_status' => 'publish'
                    )
                );
            }
        }

        $part_key    = apply_filters('orgseries_part_key', SERIES_PART_KEY, $series_ID);
        $ordered_ids = ppseries_publisher_reorder_series_slice(
            ppseries_get_numbered_series_post_ids($series_ID),
            $post_ids,
            $number_unnumbered
        );

        foreach ($ordered_ids as $offset => $series_post_id) {
            if (!current_user_can('edit_post', $series_post_id)) {
                return;
            }
            $new_part = $offset + 1;
            if ((string) get_post_meta($series_post_id, $part_key, true) !== (string) $new_part) {
                delete_post_meta($series_post_id, $part_key);
                add_post_meta($series_post_id, $part_key, $new_part);
            }
        }
    }
}

if (!function_exists('ppseries_publisher_get_series_post_ids_by_date')) {
    function ppseries_publisher_get_series_post_ids_by_date($series_id, $order = 'ASC')
    {
        $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

        $query = new WP_Query(
            array(
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'order'          => $order,
                'orderby'        => array(
                    'date' => $order,
                    'ID'   => $order,
                ),
                'post_status'    => array( 'publish' ),
                'post_type'      => apply_filters('orgseries_posttype_support', array( 'post' )),
                'posts_per_page' => -1,
                'tax_query'      => array(
                    array(
                        'field'    => 'term_id',
                        'taxonomy' => ppseries_get_series_slug(),
                        'terms'    => array( absint($series_id) ),
                    ),
                ),
            )
        );

        return array_map('absint', $query->posts);
    }
}

if (!function_exists('ppseries_publisher_get_series_post_ids_by_title')) {
    /**
     * Published post IDs of a series in natural title order ("Chapter 2" before "Chapter 10").
     * Posts with the same title keep their publication date order.
     *
     * @param int $series_id Series term ID.
     *
     * @return int[]
     */
    function ppseries_publisher_get_series_post_ids_by_title($series_id)
    {
        $by_date = ppseries_publisher_get_series_post_ids_by_date($series_id, 'ASC');
        $titles  = [];
        foreach ($by_date as $position => $post_id) {
            $titles[$post_id] = [
                trim(html_entity_decode(wp_strip_all_tags(get_the_title($post_id)), ENT_QUOTES, get_bloginfo('charset'))),
                $position,
            ];
        }

        usort($by_date, static function ($a, $b) use ($titles) {
            $compare = strnatcasecmp($titles[$a][0], $titles[$b][0]);
            return $compare !== 0 ? $compare : $titles[$a][1] - $titles[$b][1];
        });

        return $by_date;
    }
}

if (!function_exists('ppseries_publisher_ordering_tool_subactions')) {
    /** Order Tools subactions that rebuild the whole published order of a series. */
    function ppseries_publisher_ordering_tool_subactions()
    {
        return ['date_asc', 'date_desc', 'title_asc'];
    }
}

if (!function_exists('series_issue_manager_pending_order')) {
    function series_issue_manager_pending_order($series_ID, $post_IDs)
    {
        $post_ids = ppseries_publisher_parse_post_ids($post_IDs);
        if ($post_ids === [] || !ppseries_publisher_user_can_all_posts($post_ids, 'edit_post')) {
            return;
        }

        $current_part = 0;
        foreach ($post_ids as $post_ID) {
            if (!current_user_can('edit_post', $post_ID)) {
                return;
            }
            $current_part++;
            $part_key = apply_filters('orgseries_pending_part_key', '_pending_series_part', $series_ID);
            update_post_meta($post_ID, $part_key, $current_part);
        }
    }
}

if (!function_exists('series_issue_manager_publish')) {
    function series_issue_manager_publish($series_ID, $post_IDs, $pub_time, &$published, &$unpublished)
    {
        $post_ids = ppseries_publisher_parse_post_ids($post_IDs);
        if ($post_ids === [] || !ppseries_publisher_user_can_all_posts($post_ids, 'publish_post')) {
            return;
        }

        // take the series out of the unpublished list
        $key = array_search($series_ID, $unpublished);
        if (false !== $key) {
            array_splice($unpublished, $key, 1);
            update_option('im_unpublished_series', $unpublished);
        }
        //if ( !in_array( $series_ID, $published ) )
        {
            // add to the published list
            $published[] = $series_ID;
            sort($published);
            update_option('im_published_series', $published);

            // see if we have a valid publication date/time
            $publish_at = strtotime($pub_time['aa'] . '-' . $pub_time['mm'] . '-' . $pub_time['jj'] . ' ' . $pub_time['hh'] . ':' . $pub_time['mn']);

        if (!$publish_at) {
            $publish_at = strtotime(current_time('mysql'));
        }

            // $post_IDs should have all pending posts' IDs in the series
            $post_ids_in_series = get_objects_in_term($series_ID, ppseries_get_series_slug());
            $counter = 0;
            $current_sn = count($post_ids_in_series) - count($post_ids);

        foreach ($post_ids as $post_ID) {
            if (!current_user_can('edit_post', $post_ID) || !current_user_can('publish_post', $post_ID)) {
                return;
            }
            $current_sn++;
            $post = get_post($post_ID);
            if (!$post) {
                return;
            }
            // set the date to about the appropriate time, keeping a small gap so posts stay in order
            wp_update_post(
                array(
                    'ID' => $post->ID,
                    'post_date' => gmdate('Y-m-d H:i:s', $publish_at - ($counter + 1)),
                    'post_date_gmt' => '',
                    'post_status' => 'publish'
                )
            );

            if ($publish_at > strtotime(current_time('mysql'))) {
                // scheduled
                publisher_wp_set_post_series($post, true, $post_ID, $series_ID, false);
            } else {
                publisher_wp_set_post_series($post, true, $post_ID, $series_ID, false);
            }
            $counter++;
        }
        }
    }
}

if (!function_exists('series_issue_manager_unpublish')) {
    function series_issue_manager_unpublish($series_ID, &$published, &$unpublished)
    {
        $posts = ppseries_publisher_get_unpublish_ids($series_ID);
        if (is_wp_error($posts) || !ppseries_publisher_user_can_all_posts($posts, 'edit_post')) {
            return;
        }

        // take the series out of the published list
        $key = array_search($series_ID, $published);
        if (false !== $key) {
            array_splice($published, $key, 1);
            update_option('im_published_series', $published);
        }
        //if ( !in_array( $series_ID, $unpublished ) )
        {
            // add to the unpublished list
            $unpublished[] = $series_ID;
            sort($unpublished);
            update_option('im_unpublished_series', $unpublished);

            // Keep each part as the pending order, so the Publish Series screen lists the posts in series order.
            // Read them all first: moving a post to pending renumbers the parts of the posts after it.
            $pending_key = apply_filters('orgseries_pending_part_key', '_pending_series_part', $series_ID);
            $parts = [];
        foreach ($posts as $post) {
            $part = wp_series_part($post, $series_ID);
            if (is_numeric($part) && (int) $part > 0) {
                $parts[$post] = (int) $part;
            }
        }

            // change all published posts in the series to pending
        foreach ($posts as $post) {
            if (!current_user_can('edit_post', $post)) {
                return;
            }
            if (in_array(get_post_status($post), ppseries_publisher_unpublish_statuses(), true)) {
                if (isset($parts[$post])) {
                    update_post_meta($post, $pending_key, $parts[$post]);
                }
                wp_update_post(
                    array(
                        'ID' => $post,
                        'post_status' => 'pending'
                    )
                );
                publisher_wp_set_post_series($post, true, $post, $series_ID, true);
            }
        }
        }
    }
}


if (!function_exists('publisher_wp_set_post_series')) {
    function publisher_wp_set_post_series($post, $update, $post_ID = 0, $series_id = array(), $remove_part = false, $part = false)
    {
        $post_ID = (int) $post_ID;
        $post_series = is_array($series_id) ? $series_id : array($series_id);
        $post_series = os_strarr_to_intarr($post_series);


        foreach ($post_series as $ser_id) {
            if ($remove_part) {
                $s_pt = '';
            } else {
                $s_pt = wp_series_part($post_ID, $ser_id);
            }

            if ($remove_part) {
                $series_part_key = apply_filters('orgseries_part_key', SERIES_PART_KEY, $ser_id);
                delete_post_meta($post_ID, $series_part_key);
            } else {
                set_series_order($ser_id, $post_ID, $s_pt, true);
            }
        }

        return;
    }
}

if (!function_exists('series_issue_manager_publish_intercept')) {
    function series_issue_manager_publish_intercept($post_ID, $post)
    {
        /*
        $unpublished = get_option( 'im_unpublished_series' );
        $publishable = TRUE;
        // check if post is in an unpublished series

        foreach ( get_the_series($post_ID) as $series ) {
         if ( in_array( $series->term_id, $unpublished ) ) {
          $publishable = FALSE;
          break;
        }
        }
        // if post is in an unpublished series, change its status to 'pending' instead of 'publish'
        if ( !$publishable ) {
        if ($post->post_status != 'publish') return;

        wp_update_post( array(
          'ID' => $post_ID,
          'post_status' => 'pending'
        ) );
        }
        return;*/
    }
}

if (!function_exists('series_issue_manager_add_series_form')) {
    function series_issue_manager_add_series_form()
    {
        $published = get_option('im_published_series');
        $unpublished = get_option('im_unpublished_series'); ?>
        <div class="form-field" style="display:none;">
            <label for="series_publish">
                <p><?php esc_html_e('Create as unpublished:', 'organize-series') ?>
                    <input style="float:left; width: 20px;" name="series_publish" id="series_publish" type="checkbox" value="unpublish" />
                </p>
                <p><?php esc_html_e('When checked, all posts you assign to this series will remain unpublished until you publish the entire series.', 'organize-series'); ?>
                </p>
            </label>
        </div><?php
    }
}


// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress verifies term create/edit requests before these taxonomy hooks.
if (!function_exists('series_issue_set_publish_status')) {
    function series_issue_set_publish_status($series_id, $taxonomy_id)
    {
        global $_POST;
        $series_publish = isset($_POST['series_publish']) && is_scalar($_POST['series_publish'])
            ? sanitize_text_field(wp_unslash($_POST['series_publish']))
            : null;
        //If "Unpublish" is selected, put series Id into Unpublished array so that new posts in this
        //Series are not accidentally published
        if ($series_publish == 'unpublish') {
            $unpublished = get_option('im_unpublished_series');

            if (!in_array($series_id, $unpublished)) {
                // add to the unpublished list
                $unpublished[] = $series_id;
                sort($unpublished);
                update_option('im_unpublished_series', $unpublished);
            }
        }
    }
}
// phpcs:enable WordPress.Security.NonceVerification.Missing




/**
 * Secondary admin notices function for use with admin_notices hook.
 *
 * Constructs admin notice HTML.
 *
 * @param  string $message Message to use in admin notice. Optional. Default empty string.
 * @param  bool   $success Whether or not a success. Optional. Default true.
 * @return mixed
 */
function pps_publisher_admin_notices_helper($message = '', $success = true)
{
    $class = [];
    $class[] = $success ? 'updated' : 'error';
    $class[] = 'notice is-dismissible';

    $messagewrapstart = '<div id="message" class="' . esc_attr(implode(' ', $class)) . '"><p>';

    $messagewrapend = '</p></div>';

    $action = '';

    /**
     * Filters the custom admin notice for pps_publisher.
     *
     * @param string $value Complete HTML output for notice.
     * @param string $action Action whose message is being generated.
     * @param string $message The message to be displayed.
     * @param string $messagewrapstart Beginning wrap HTML.
     * @param string $messagewrapend Ending wrap HTML.
     */
    return apply_filters(
        'pps_publisher_admin_notice',
        $messagewrapstart . $message . $messagewrapend,
        $action,
        $message,
        $messagewrapstart,
        $messagewrapend
    );
}


function pps_publisher_unpublished_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('The posts in your series were successfully unpublished.', 'organize-series')
    );
}


function pps_publisher_order_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('Congratulations. Your series order was updated successfully.', 'organize-series')
    );
}

function pps_publisher_order_published_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('Congratulations. Your posts were published successfully.', 'organize-series')
    );
}


function pps_publisher_delete_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('Post moved to the Trash.', 'organize-series')
    );
}


function pps_publisher_published_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('Congratulations. Your posts were published successfully.', 'organize-series')
    );
}

function pps_publisher_scheduled_success_message_admin_notice()
{
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo pps_publisher_admin_notices_helper(
        esc_html__('Congratulations. Your posts were scheduled successfully.', 'organize-series')
    );
}

function ppseries_publisher_parse_post_ids($raw)
{
    if (is_array($raw)) {
        $parts = $raw;
    } else {
        $parts = explode(',', (string) $raw);
    }

    $ids = [];
    foreach ($parts as $part) {
        $id = absint($part);
        if ($id > 0) {
            $ids[] = $id;
        }
    }

    return array_values(array_unique($ids));
}

function ppseries_publisher_user_can_all_posts($post_ids, $capability)
{
    foreach (ppseries_publisher_parse_post_ids($post_ids) as $post_id) {
        if (!current_user_can($capability, $post_id)) {
            return false;
        }
    }

    return true;
}

/**
 * Output of the Date column in the Series Order tables.
 *
 * @param WP_Post $post Post shown in the row.
 *
 * @return string Escaped HTML.
 */
function ppseries_publisher_post_date_column($post)
{
    if ('publish' === $post->post_status) {
        $label = __('Published', 'organize-series');
        $date_field = 'date';
    } elseif ('future' === $post->post_status) {
        $label = __('Scheduled', 'organize-series');
        $date_field = 'date';
    } else {
        $label = __('Last Modified', 'organize-series');
        $date_field = 'modified';
    }

    $date = 'modified' === $date_field
        ? get_post_modified_time(get_option('date_format'), false, $post, true)
        : get_the_date(get_option('date_format'), $post);
    $time = 'modified' === $date_field
        ? get_post_modified_time(get_option('time_format'), false, $post, true)
        : get_the_time(get_option('time_format'), $post);

    if (empty($date)) {
        return '&mdash;';
    }

    return esc_html($label) . '<br />' . esc_html(
        sprintf(
            /* translators: 1: Post date, 2: Post time. */
            __('%1$s at %2$s', 'organize-series'),
            $date,
            $time
        )
    );
}

/**
 * Hide the Categories and Tags columns by default on the Series Order screen.
 * Users can show them again under Screen Options.
 *
 * @param string[]  $hidden Columns hidden by default.
 * @param WP_Screen $screen Current screen.
 *
 * @return string[]
 */
function ppseries_publisher_default_hidden_columns($hidden, $screen)
{
    // Only added on the load hook of the Manage Series page.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
    $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
    if (!in_array($action, ['part', 'order'], true)) {
        return $hidden;
    }

    return array_values(array_unique(array_merge((array) $hidden, ['categories', 'tags'])));
}

function ppseries_publisher_die_forbidden()
{
    wp_die(
        esc_html__('Sorry, you are not allowed to perform this action.', 'organize-series'),
        '',
        ['response' => 403]
    );
}

function ppseries_publisher_is_post_request()
{
    $method = isset($_SERVER['REQUEST_METHOD'])
        ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
        : '';

    return $method === 'POST';
}

function ppseries_publisher_nonce_field()
{
    wp_nonce_field('pps-publisher-manage-issues');
}

function ppseries_publisher_require_manage_series_nonce()
{
    check_admin_referer('pps-publisher-manage-issues');
}

function ppseries_publisher_require_series_admin()
{
    if (!current_user_can('manage_publishpress_series')) {
        ppseries_publisher_die_forbidden();
    }
}

function ppseries_publisher_redirect(array $args = [])
{
    $url = add_query_arg(
        array_merge(
            [
                'page' => 'manage-issues',
            ],
            $args
        ),
        admin_url('edit.php')
    );

    wp_safe_redirect($url);
    exit;
}

function pps_publisher_filter_removable_query_args_notice(array $args)
{
    $args[] = 'pps_publisher_notice';
    return $args;
}

function ppseries_publisher_admin_init()
{
    if (!isset($_REQUEST['page']) || $_REQUEST['page'] !== 'manage-issues') {
        return;
    }

    if (!current_user_can('publish_posts')) {
        return;
    }

    $notice = isset($_GET['pps_publisher_notice']) ? sanitize_key(wp_unslash($_GET['pps_publisher_notice'])) : '';
    $notice_callbacks = [
        'unpublished' => 'pps_publisher_unpublished_success_message_admin_notice',
        'published' => 'pps_publisher_published_success_message_admin_notice',
        'scheduled' => 'pps_publisher_scheduled_success_message_admin_notice',
        'order' => 'pps_publisher_order_success_message_admin_notice',
        'order_published' => 'pps_publisher_order_published_success_message_admin_notice',
        'deleted' => 'pps_publisher_delete_success_message_admin_notice',
    ];

    if ($notice === 'pending_order') {
        add_action('admin_notices', function () {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo pps_publisher_admin_notices_helper(
                esc_html__('Congratulations. Your series order was updated successfully.', 'organize-series')
            );
        });
        add_filter('removable_query_args', 'pps_publisher_filter_removable_query_args_notice');
    } elseif (isset($notice_callbacks[$notice])) {
        add_action('admin_notices', $notice_callbacks[$notice]);
        add_filter('removable_query_args', 'pps_publisher_filter_removable_query_args_notice');
    }

    if (
        (
            (isset($_REQUEST['action']) && $_REQUEST['action'] === 'pps-publisher-delete-posts')
            || (isset($_REQUEST['part_action']) && $_REQUEST['part_action'] === 'pps-publisher-delete-posts')
        )
        && isset($_REQUEST['series_post'])
        && isset($_REQUEST['_wpnonce'])
    ) {
        $nonce = sanitize_text_field(wp_unslash($_REQUEST['_wpnonce']));
        if (
            !wp_verify_nonce($nonce, 'bulk-series-parts')
            && !wp_verify_nonce($nonce, 'bulk-series-pendings')
        ) {
            ppseries_publisher_die_forbidden();
        }

        $raw_series_posts = wp_unslash($_REQUEST['series_post']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Scalar and array forms are sanitized immediately below.
        if (is_array($raw_series_posts)) {
            $raw_series_posts = array_map('sanitize_text_field', $raw_series_posts);
        } else {
            $raw_series_posts = sanitize_text_field($raw_series_posts);
        }
        $post_ids = ppseries_publisher_parse_post_ids($raw_series_posts);
        if ($post_ids === [] || !ppseries_publisher_user_can_all_posts($post_ids, 'delete_post')) {
            ppseries_publisher_die_forbidden();
        }

        foreach ($post_ids as $post_id) {
            wp_trash_post($post_id);
        }

        $series_id = isset($_REQUEST['series_ID']) ? absint($_REQUEST['series_ID']) : 0;
        $view = (isset($_REQUEST['action']) && $_REQUEST['action'] === 'list') ? 'list' : 'part';
        $redirect = ['pps_publisher_notice' => 'deleted'];
        if ($series_id > 0) {
            $redirect['action'] = $view;
            $redirect['series_ID'] = $series_id;
        }
        ppseries_publisher_redirect($redirect);
    }

    $action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
    if ($action === 'list' && !current_user_can('manage_publishpress_series')) {
        ppseries_publisher_die_forbidden();
    }

    $has_posts = !empty($_REQUEST['posts']);
    $subaction = isset($_REQUEST['subaction']) ? sanitize_key(wp_unslash($_REQUEST['subaction'])) : '';
    $has_ordering_tool = (
        $action === 'order'
        && in_array($subaction, ppseries_publisher_ordering_tool_subactions(), true)
    );
    $mutating = in_array($action, ['publish', 'unpublish', 'ignore'], true)
        || ($action === 'order' && $has_posts)
        || $has_ordering_tool
        || ($action === 'list' && $has_posts);

    if (!$mutating) {
        return;
    }

    if (!ppseries_publisher_is_post_request()) {
        return;
    }

    ppseries_publisher_require_manage_series_nonce();

    $series_id = isset($_POST['series_ID']) ? absint($_POST['series_ID']) : 0;
    if ($series_id <= 0) {
        ppseries_publisher_die_forbidden();
    }

    $published = get_option('im_published_series');
    $unpublished = get_option('im_unpublished_series');
    if (!is_array($published)) {
        $published = [];
    }
    if (!is_array($unpublished)) {
        $unpublished = [];
    }

    $raw_posts = isset($_POST['posts']) ? sanitize_text_field(wp_unslash($_POST['posts'])) : '';
    $post_ids = ppseries_publisher_parse_post_ids($raw_posts);

    switch ($action) {
        case 'unpublish':
            ppseries_publisher_require_series_admin();
            $posts = ppseries_publisher_get_unpublish_ids($series_id);
            if (is_wp_error($posts) || !ppseries_publisher_user_can_all_posts($posts, 'edit_post')) {
                ppseries_publisher_die_forbidden();
            }
            series_issue_manager_unpublish($series_id, $published, $unpublished);
            ppseries_publisher_redirect(['pps_publisher_notice' => 'unpublished']);
            break;

        case 'publish':
            ppseries_publisher_require_series_admin();
            if ($post_ids === []) {
                ppseries_publisher_redirect(['action' => 'list', 'series_ID' => $series_id]);
            }
            if (!ppseries_publisher_user_can_all_posts($post_ids, 'publish_post')) {
                ppseries_publisher_die_forbidden();
            }

            $pub_time = [
                'mm' => isset($_POST['mm']) ? sanitize_text_field(wp_unslash($_POST['mm'])) : null,
                'jj' => isset($_POST['jj']) ? sanitize_text_field(wp_unslash($_POST['jj'])) : null,
                'aa' => isset($_POST['aa']) ? sanitize_text_field(wp_unslash($_POST['aa'])) : null,
                'hh' => isset($_POST['hh']) ? sanitize_text_field(wp_unslash($_POST['hh'])) : null,
                'mn' => isset($_POST['mn']) ? sanitize_text_field(wp_unslash($_POST['mn'])) : null,
            ];
            $publish_at = strtotime($pub_time['aa'] . '-' . $pub_time['mm'] . '-' . $pub_time['jj'] . ' ' . $pub_time['hh'] . ':' . $pub_time['mn']);
            $notice_key = ($publish_at && $publish_at > strtotime(current_time('mysql'))) ? 'scheduled' : 'published';

            series_issue_manager_publish($series_id, implode(',', $post_ids), $pub_time, $published, $unpublished);
            ppseries_publisher_redirect(['pps_publisher_notice' => $notice_key]);
            break;

        case 'ignore':
            ppseries_publisher_require_series_admin();
            ppseries_publisher_mark_published($series_id, $published, $unpublished);
            ppseries_publisher_redirect();
            break;

        case 'order':
            $subaction = isset($_POST['subaction']) ? sanitize_key(wp_unslash($_POST['subaction'])) : '';
            if ($subaction === 'title_asc') {
                $post_ids = ppseries_publisher_get_series_post_ids_by_title($series_id);
            } elseif (in_array($subaction, array( 'date_asc', 'date_desc' ), true)) {
                $post_ids = ppseries_publisher_get_series_post_ids_by_date(
                    $series_id,
                    $subaction === 'date_desc' ? 'DESC' : 'ASC'
                );
            }

            if ($post_ids === []) {
                ppseries_publisher_redirect(['action' => 'part', 'series_ID' => $series_id]);
            }
            if (!ppseries_publisher_user_can_all_posts($post_ids, 'edit_post')) {
                ppseries_publisher_die_forbidden();
            }

            if ($subaction === 'pending_order') {
                series_issue_manager_pending_order($series_id, implode(',', $post_ids));
                ppseries_publisher_redirect([
                    'action' => 'part',
                    'series_ID' => $series_id,
                    'pps_publisher_notice' => 'pending_order',
                ]);
            }

            foreach ($post_ids as $post_id) {
                $status = get_post_status($post_id);
                if (
                    in_array($status, ['draft', 'future', 'pending'], true)
                    && !current_user_can('publish_post', $post_id)
                ) {
                    ppseries_publisher_die_forbidden();
                }
            }

            series_issue_manager_part($series_id, implode(',', $post_ids), in_array($subaction, ppseries_publisher_ordering_tool_subactions(), true));
            ppseries_publisher_redirect([
                'action' => 'part',
                'series_ID' => $series_id,
                'pps_publisher_notice' => ($subaction === 'published') ? 'order_published' : 'order',
            ]);
            break;

        case 'list':
            if ($post_ids === []) {
                ppseries_publisher_redirect(['action' => 'list', 'series_ID' => $series_id]);
            }
            if (!ppseries_publisher_user_can_all_posts($post_ids, 'edit_post')) {
                ppseries_publisher_die_forbidden();
            }

            $subaction = isset($_POST['subaction']) ? sanitize_key(wp_unslash($_POST['subaction'])) : '';
            if ($subaction === 'pending_order') {
                series_issue_manager_pending_order($series_id, implode(',', $post_ids));
            }
            ppseries_publisher_redirect([
                'action' => 'list',
                'series_ID' => $series_id,
                'pps_publisher_notice' => 'pending_order',
            ]);
            break;
    }
}

add_action('' . ppseries_get_series_slug() . '_add_form_fields', 'series_issue_manager_add_series_form');
//add_filter('save_post', 'series_issue_manager_publish_intercept',3,2);
add_action('created_' . ppseries_get_series_slug() . '', 'series_issue_set_publish_status', 2, 2);
add_action('admin_init', 'ppseries_publisher_admin_init');



class PPS_Publisher_Admin
{
    // class instance
    public static $instance;

    // WP_List_Table object
    public $series_part_table;
    public $series_pending_table;
    public $series_publish_table;

    /**
     * Constructor
     *
     * @return void
     * @author Olatechpro
     */
    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_filter('set_screen_option_pp_series_part_per_page', [$this, 'set_screen_option'], 10, 3);
        add_filter('set_screen_option_pp_series_publisher_per_page', [$this, 'set_screen_option'], 10, 3);
    }

    public function set_screen_option($screen_option, $option, $value)
    {
        return (int) $value;
    }

    /**
     * Singleton instance
     */
    public static function get_instance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Add WP admin menu for Tags
     *
     * @return void
     * @author Olatechpro
     */
    public function admin_menu()
    {
        $page = add_submenu_page(
            'edit.php',
            __('Manage Series Issues', 'organize-series'),
            __('Manage Series', 'organize-series'),
            'publish_posts',
            'manage-issues',
            [$this, 'series_issue_manager_admin']
        );
        add_action("admin_print_styles-$page", [$this, 'series_issue_manager_scripts']);

        add_action("load-$page", [$this, 'screen_option']);
    }

    public function series_issue_manager_scripts()
    {

        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');

        wp_enqueue_script("series_im_sort_articles", plugin_dir_url(__FILE__) . "/js/series_im_sort_articles.js", array('jquery-ui-sortable', 'wp-a11y'), ORG_SERIES_VERSION, true);
        wp_localize_script('series_im_sort_articles', 'seriesImSortArticles', [
            'moveUp'        => __('Move up', 'organize-series'),
            'moveDown'      => __('Move down', 'organize-series'),
            /* translators: %s: post title */
            'moveUpLabel'   => __('Move up: %s', 'organize-series'),
            /* translators: %s: post title */
            'moveDownLabel' => __('Move down: %s', 'organize-series'),
            /* translators: 1: post title, 2: new position, 3: total number of posts */
            'moved'         => __('%1$s moved to position %2$d of %3$d.', 'organize-series'),
            'unsaved'       => __('Order changed. Save to keep the new order.', 'organize-series'),
        ]);
        wp_enqueue_style('series_im_sort_articles', plugin_dir_url(__FILE__) . '/css/series_im_sort_articles.css', array(), ORG_SERIES_VERSION, 'all');
    }

    /**
     * Screen options
     */
    public function screen_option()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
        if (isset($_GET['action']) && $_GET['action'] === 'list') {
            $option = 'per_page';
            $args = [
                'label' => esc_html__('Number of items per page', 'organize-series'),
                'default' => 999,
                'option' => 'pp_series_publisher_per_page'
            ];
            include_once 'series-publish-post-table.php';
            $this->series_publish_table = new PPS_Publisher_Post_Publish_Table();
            add_screen_option($option, $args);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
        if (isset($_GET['action']) && ($_GET['action'] === 'part' || $_GET['action'] === 'order')) {
            $option = 'per_page';
            $args = [
                'label' => esc_html__('Number of items per page', 'organize-series'),
                'default' => 20,
                'option' => 'pp_series_part_per_page'
            ];
            include_once 'series-part-post-table.php';
            include_once 'series-pending-post-table.php';
            $this->series_part_table = new PPS_Publisher_Post_Part_Table();
            $this->series_pending_table = new PPS_Publisher_Post_Pending_Table();
            add_screen_option($option, $args);
            add_filter('default_hidden_columns', 'ppseries_publisher_default_hidden_columns', 10, 2);
        }
    }

    public function series_issue_manager_admin()
    {
        $published = get_option('im_published_series');
        $unpublished = get_option('im_unpublished_series');

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering; no request-driven mutation.
        $series_search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering; no request-driven mutation.
        $series_post_count = isset($_GET['series_post_count']) ? sanitize_key(wp_unslash($_GET['series_post_count'])) : 'all';
        if (!in_array($series_post_count, ['all', 'with-posts', 'empty'], true)) {
            $series_post_count = 'all';
        }

        $series_query_args = [
            'orderby'    => 'name',
            'hide_empty' => $series_post_count === 'with-posts',
        ];
        if ($series_search !== '') {
            $series_query_args['search'] = $series_search;
        }

        $series = get_series($series_query_args);
        if ($series_post_count === 'empty') {
            $series = array_values(
                array_filter(
                    $series,
                    static function ($series_term) {
                        return isset($series_term->count) && (int) $series_term->count === 0;
                    }
                )
            );
        }

        // Make sure the options exist
        if ($published === false) {
            $published = array();
            update_option('im_published_series', $published);
        }
        if ($unpublished === false) {
            $unpublished = array();
            update_option('im_unpublished_series', $unpublished);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
        $series_ID = isset($_GET['series_ID']) ? absint($_GET['series_ID']) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        $can_publish_series = current_user_can('manage_publishpress_series');

        if ($series_ID > 0 && in_array($action, ['part', 'order'], true)) {
            $this->ppseries_publisher_part_output($series_ID);
            $this->ppseries_publisher_pending_output($series_ID);
        } elseif ($series_ID > 0 && $action === 'list') {
            if (!$can_publish_series) {
                ppseries_publisher_die_forbidden();
            }
            $this->ppseries_publisher_publish_output($series_ID);
        } else {
            include_once 'series_im_admin_main.php';
        }
    }

    public function ppseries_publisher_publish_output($series_ID)
    {
        $series = get_term($series_ID);
        $this->series_publish_table->prepare_items();
        ?>

        <div class="wrap pp-series-publisher-wrap series-publish">

            <h1><?php esc_html_e('Publishing Series:', 'organize-series'); ?>
                <?php echo esc_html($series->name); ?>
            </h1>
            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
            if (isset($_REQUEST['s']) && $search = esc_attr(sanitize_text_field(wp_unslash($_REQUEST['s'])))) {
                /* translators: %s: search keywords */
                printf(' <span class="subtitle">' . esc_html__(
                    'Search results for &#8220;%s&#8221;',
                    'organize-series'
                ) . '</span>', esc_html($search));
            }
            ?>
            <div id="poststuff">

                <div id="post-body" class="metabox-holder columns-2">

                    <div id="post-body-content" style="position: relative;">

                        <hr class="wp-header-end">
                        <div id="ajax-response"></div>
                        <form class="search-form wp-clearfix series-publisher-search" method="get">
                            <?php $this->series_publish_table->search_box(esc_html__('Search', 'organize-series'), 'search'); ?>
                        </form>
                        <div class="clear"></div>

                        <form action="<?php echo esc_url(add_query_arg('', '')); ?>" method="post">
                            <?php

                            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                            if (!empty($_REQUEST['orderby'])) {
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                                echo '<input type="hidden" name="orderby" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['orderby']))) . '" />';
                            }
                            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                            if (!empty($_REQUEST['order'])) {
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                                echo '<input type="hidden" name="order" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['order']))) . '" />';
                            }
                            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                            if (!empty($_REQUEST['page'])) {
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                                echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['page']))) . '" />';
                            }
                            ?>
                            <?php $this->series_publish_table->display(); //Display the table
                            ?>
                        </form>
                        <div class="form-wrap edit-term-notes">
                            <p><?php esc_html__('Description here.', 'simple-tags') ?></p>
                        </div>
                    </div>

                    <div id="postbox-container-1" class="postbox-container">
                        <div id="side-sortables" class="meta-box-sortables ui-sortable" style="">


                        <?php if (current_user_can('manage_publishpress_series')) : ?>
                        <div id="submitdiv" class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Publish Series', 'organize-series'); ?>
                                    </h2>
                                </div>
                                <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                    <?php ppseries_publisher_nonce_field(); ?>
                                    <div class="hidden-fields">
                                        <input type="hidden" name="page" id="im_publish_page" value="manage-issues" />
                                        <input type="hidden" name="action" id="im_publish_action" value="publish" />
                                        <input type="hidden" name="series_ID" id="im_publish_series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <input type="hidden" name="posts" class="im_publish_posts" value="" />
                                    </div>
                                    <div class="inside">
                                        <div id="minor-publishing">
                                            <div id="misc-publishing-actions">
                                                <div class="misc-pub-section misc-pub-section-last" style="margin:0;">
                                                    <p><?php esc_html_e('Publication Date/Time:', 'organize-series'); ?></p>
                                                    <div id='timestampdiv'>
                                                        <?php
                                                        global $wp_locale;
                                                        $time_adj = time() + (get_option('gmt_offset') * 3600);
                                                        $jj = gmdate('d', $time_adj);
                                                        $mm = gmdate('m', $time_adj);
                                                        $aa = gmdate('Y', $time_adj);
                                                        $hh = gmdate('H', $time_adj);
                                                        $mn = gmdate('i', $time_adj);
                                                        $ss = gmdate('s', $time_adj);
                                                        $publish_month = '<select id="mm" name="mm" aria-label="' . esc_attr__('Month', 'organize-series') . '">' . "\n";
                                                        for ($i = 1; $i < 13; $i = $i + 1) {
                                                            $publish_month .= "\t\t\t" . '<option value="' . zeroise($i, 2) . '"';
                                                            if ($i == $mm) {
                                                                $publish_month .= ' selected="selected"';
                                                            }
                                                            $publish_month .= '>' . $wp_locale->get_month($i) . "</option>\n";
                                                        }
                                                        $publish_month .= '</select>';
                                                        $publish_day = '<input type="text" id="jj" name="jj" value="' . esc_attr($jj) . '" size="2" maxlength="2" autocomplete="off" aria-label="' . esc_attr__('Day', 'organize-series') . '" />';
                                                        $publish_year = '<input type="text" id="aa" name="aa" value="' . esc_attr($aa) . '" size="4" maxlength="5" autocomplete="off" aria-label="' . esc_attr__('Year', 'organize-series') . '" />';
                                                        $hour = '<input type="text" id="hh" name="hh" value="' . esc_attr($hh) . '" size="2" maxlength="2" autocomplete="off" aria-label="' . esc_attr__('Hour', 'organize-series') . '" />';
                                                        $minute = '<input type="text" id="mn" name="mn" value="' . esc_attr($mn) . '" size="2" maxlength="2" autocomplete="off" aria-label="' . esc_attr__('Minute', 'organize-series') . '" />';
                                                        printf(__('%1$s%2$s, %3$s @ %4$s : %5$s'), $publish_month, $publish_day, $publish_year, $hour, $minute); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                        ?>
                                                    </div>
                                                </div>
                                                <div class="clear"></div>
                                            </div>
                                        </div>
                                        <div id="major-publishing-actions">
                                            <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Publish Series', 'organize-series'); ?>" class="button-primary" name="publish" onclick="var im_post_IDs = new Array(); jQuery('.pp-series-publisher-wrap table.series-parts tbody tr').each( function(){im_post_IDs.push(jQuery(this).attr('id').substring(5));});jQuery('.im_publish_posts').val(im_post_IDs.join(','));" /></div>
                                            <div class="clear"></div>
                                        </div>
                                    </div>
                                </form>
                        </div>
                            <?php
                            $unpublish_ids = ppseries_publisher_get_unpublish_ids($series_ID);
                            if (!is_wp_error($unpublish_ids) && !empty($unpublish_ids)) :
                                $live_count = count(array_filter($unpublish_ids, static function ($id) {
                                    return in_array(get_post_status($id), ['publish', 'private', 'future'], true);
                                }));
                                if ($live_count > 0) :
                                    ?>
                        <div id="pp-series-unpublish-div" class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Unpublish Series', 'organize-series'); ?>
                                    </h2>
                                </div>
                                <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>" onsubmit="return window.confirm(<?php echo esc_attr(wp_json_encode(__('Move all published and scheduled posts in this series back to Pending Review?', 'organize-series'))); ?>);">
                                        <?php ppseries_publisher_nonce_field(); ?>
                                    <input type="hidden" name="page" value="manage-issues" />
                                    <input type="hidden" name="action" value="unpublish" />
                                    <input type="hidden" name="series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                    <div class="inside">
                                        <p>
                                            <?php
                                            echo esc_html(
                                                sprintf(
                                                    /* translators: %d: number of posts */
                                                    _n(
                                                        'Move %d published or scheduled post in this series back to Pending Review. Its series order is kept.',
                                                        'Move %d published or scheduled posts in this series back to Pending Review. Their series order is kept.',
                                                        $live_count,
                                                        'organize-series'
                                                    ),
                                                    $live_count
                                                )
                                            );
                                            ?>
                                        </p>
                                    </div>
                                    <div id="major-publishing-actions">
                                        <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Unpublish Series', 'organize-series'); ?>" class="button" name="unpublish" /></div>
                                        <div class="clear"></div>
                                    </div>
                                </form>
                        </div>
                                    <?php
                                endif;
                            endif;
                            ?>
                        <?php endif; ?>

                            <div id="submitdiv" class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Series Order', 'organize-series'); ?>
                                    </h2>
                                </div>
                                <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                    <?php ppseries_publisher_nonce_field(); ?>
                                    <div class="hidden-fields">
                                        <input type="hidden" name="page" id="im_publish_page" value="manage-issues" />
                                        <input type="hidden" name="action" id="im_publish_action" value="list" />
                                        <input type="hidden" name="subaction" id="im_publish_subaction" value="pending_order" />
                                        <input type="hidden" name="series_ID" id="im_publish_series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <input type="hidden" name="posts" class="im_publish_posts" value="" />
                                    </div>
                                    <div class="inside">
                                        <div id="minor-publishing"></div>
                                        <div id="major-publishing-actions">
                                            <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Update Order', 'organize-series'); ?>" class="button-primary" name="publish" onclick="var im_post_IDs = new Array(); jQuery('.pp-series-publisher-wrap table.series-parts tbody tr').each( function(){im_post_IDs.push(jQuery(this).attr('id').substring(5));});jQuery('.im_publish_posts').val(im_post_IDs.join(','));" /></div>
                                            <div class="clear"></div>
                                        </div>
                                    </div>
                                </form>

                    </div>

                </div>

                <br class="clear" />
            </div>

        </div>

        <?php
    }


    public function ppseries_publisher_part_output($series_ID)
    {
        $series = get_term($series_ID);
        $this->series_part_table->prepare_items();
        ?>

        <div class="wrap pp-series-publisher-wrap series-order">

            <h1><?php esc_html_e('Series Order:', 'organize-series'); ?>
                <?php echo esc_html($series->name); ?>
            </h1>
            <p class="description"><?php esc_html_e('Drag the post names into the order you want them to be in the series, from the first part to the last part.', 'organize-series'); ?>
            </p>
            <div id="poststuff">
                <div id="post-body" class="metabox-holder columns-2">

                    <div id="post-body-content" style="position: relative;">
                        <form action="<?php echo esc_url(admin_url('edit.php')); ?>" method="get">
                            <?php
                            echo '<input type="hidden" name="page" value="manage-issues" />';
                            echo '<input type="hidden" name="action" value="part" />';
                            echo '<input type="hidden" name="series_ID" value="' . esc_attr($series_ID) . '" />';
                            ?>
                            <?php $this->series_part_table->search_box(__('Search Posts', 'organize-series'), 'series-posts'); ?>
                            <?php $this->series_part_table->display(); //Display the table
                            ?>
                        </form>
                        <div class="form-wrap edit-term-notes">
                            <p><?php esc_html__('Description here.', 'simple-tags') ?></p>
                        </div>
                    </div>

                    <div id="postbox-container-1" class="postbox-container">
                        <div id="side-sortables" class="meta-box-sortables ui-sortable" style="">
                            <div id="submitdiv" class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Series Order', 'organize-series'); ?>
                                    </h2>
                                </div>
                                <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                    <?php ppseries_publisher_nonce_field(); ?>
                                    <div class="hidden-fields">
                                        <input type="hidden" name="page" id="im_publish_page" value="manage-issues" />
                                        <input type="hidden" name="action" id="im_publish_action" value="order" />
                                        <input type="hidden" name="subaction" id="im_publish_subaction" value="order" />
                                        <input type="hidden" name="series_ID" id="im_publish_series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <input type="hidden" name="posts" id="im_publish_part_posts" value="" />
                                    </div>
                                    <div class="inside">
                                        <div id="minor-publishing"></div>
                                        <div id="major-publishing-actions">
                                            <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Update Order', 'organize-series'); ?>" class="button-primary" name="publish" onclick="var im_post_IDs = new Array(); jQuery('.pp-series-publisher-wrap.series-order table tbody tr').each( function(){im_post_IDs.push(jQuery(this).attr('id').substring(5));});jQuery('#im_publish_part_posts').val(im_post_IDs.join(','));" />
                                            </div>
                                            <div class="clear"></div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <div id="pp-series-order-tools" class="postbox pp-series-order-tools">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Order Tools', 'organize-series'); ?>
                                    </h2>
                                </div>
                                <div class="inside">
                                    <p><?php esc_html_e('Automatically reorder this series by publication date or title.', 'organize-series'); ?></p>
                                    <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                        <?php ppseries_publisher_nonce_field(); ?>
                                        <input type="hidden" name="page" value="manage-issues" />
                                        <input type="hidden" name="action" value="order" />
                                        <input type="hidden" name="subaction" value="date_asc" />
                                        <input type="hidden" name="series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <p>
                                            <input type="submit" value="<?php esc_attr_e('Order by publication date: Oldest first', 'organize-series'); ?>" class="button" />
                                        </p>
                                    </form>
                                    <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                        <?php ppseries_publisher_nonce_field(); ?>
                                        <input type="hidden" name="page" value="manage-issues" />
                                        <input type="hidden" name="action" value="order" />
                                        <input type="hidden" name="subaction" value="date_desc" />
                                        <input type="hidden" name="series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <p>
                                            <input type="submit" value="<?php esc_attr_e('Order by publication date: Newest first', 'organize-series'); ?>" class="button" />
                                        </p>
                                    </form>
                                    <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                                        <?php ppseries_publisher_nonce_field(); ?>
                                        <input type="hidden" name="page" value="manage-issues" />
                                        <input type="hidden" name="action" value="order" />
                                        <input type="hidden" name="subaction" value="title_asc" />
                                        <input type="hidden" name="series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                        <p>
                                            <input type="submit" value="<?php esc_attr_e('Order by title', 'organize-series'); ?>" class="button" />
                                        </p>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

                <br class="clear" />
            </div>

        </div><?php
    }

    public function ppseries_publisher_pending_output($series_ID)
    {
        $series = get_term($series_ID);
        $this->series_pending_table->prepare_items();
        ?>

    <div class="wrap pp-series-publisher-wrap series-order-pending">

        <h1><?php esc_html_e('Unpublished posts in series:', 'organize-series'); ?>
            <?php echo esc_html($series->name); ?>
        </h1>
        <p class="description"><?php esc_html_e('When these posts are published, they will be added after the last current post in the series.', 'organize-series'); ?>
        </p>
        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">

                <div id="post-body-content" style="position: relative;">
                    <form action="<?php echo esc_url(add_query_arg('', '')); ?>" method="post">
                    <?php

                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                    if (!empty($_REQUEST['orderby'])) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                        echo '<input type="hidden" name="orderby" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['orderby']))) . '" />';
                    }
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                    if (!empty($_REQUEST['order'])) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                        echo '<input type="hidden" name="order" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['order']))) . '" />';
                    }
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                    if (!empty($_REQUEST['page'])) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection or display filter; no request-driven mutation.
                        echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_text_field(wp_unslash($_REQUEST['page']))) . '" />';
                    }
                    ?>
                        <?php $this->series_pending_table->display(); //Display the table
                        ?>
                    </form>
                    <div class="form-wrap edit-term-notes">
                        <p><?php esc_html__('Description here.', 'simple-tags') ?></p>
                    </div>
                </div>

                <div id="postbox-container-1" class="postbox-container">
                    <div id="side-sortables" class="meta-box-sortables ui-sortable" style="">
                        <div id="submitdiv" class="postbox">
                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Unpublished Posts', 'organize-series'); ?>
                                </h2>
                            </div>
                            <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                            <?php ppseries_publisher_nonce_field(); ?>
                                <div class="hidden-fields">
                                    <input type="hidden" name="page" id="im_publish_page" value="manage-issues" />
                                    <input type="hidden" name="action" id="im_publish_action" value="order" />
                                    <input type="hidden" name="subaction" id="im_publish_subaction" value="published" />
                                    <input type="hidden" name="series_ID" id="im_publish_series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                    <input type="hidden" name="posts" class="im_publish_pending_posts" value="" />
                                </div>
                                <div class="inside">
                                    <div id="minor-publishing"></div>
                                    <div id="major-publishing-actions">
                                        <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Publish Unpublished Posts', 'organize-series'); ?>" class="button-primary" name="publish" onclick="var im_post_IDs = new Array(); jQuery('.pp-series-publisher-wrap.series-order-pending table tbody tr').each( function(){im_post_IDs.push(jQuery(this).attr('id').substring(5));});jQuery('.im_publish_pending_posts').val(im_post_IDs.join(','));" />
                                        </div>
                                        <div class="clear"></div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div id="submitdiv" class="postbox">
                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle"><?php esc_html_e('Unpublished Series Order', 'organize-series'); ?>
                                </h2>
                            </div>
                            <form method="post" action="<?php echo esc_url(admin_url('edit.php?page=manage-issues')); ?>">
                            <?php ppseries_publisher_nonce_field(); ?>
                                <div class="hidden-fields">
                                    <input type="hidden" name="page" id="im_publish_page" value="manage-issues" />
                                    <input type="hidden" name="action" id="im_publish_action" value="order" />
                                    <input type="hidden" name="subaction" id="im_publish_subaction" value="pending_order" />
                                    <input type="hidden" name="series_ID" id="im_publish_series_ID" value="<?php echo esc_attr($series_ID); ?>" />
                                    <input type="hidden" name="posts" class="im_publish_pending_posts" value="" />
                                </div>
                                <div class="inside">
                                    <div id="minor-publishing"></div>
                                    <div id="major-publishing-actions">
                                        <div id="publishing-action"><input type="submit" value="<?php esc_attr_e('Update Order', 'organize-series'); ?>" class="button-primary" name="publish" onclick="var im_post_IDs = new Array(); jQuery('.pp-series-publisher-wrap.series-order-pending table tbody tr').each( function(){im_post_IDs.push(jQuery(this).attr('id').substring(5));});jQuery('.im_publish_pending_posts').val(im_post_IDs.join(','));" />
                                        </div>
                                        <div class="clear"></div>
                                    </div>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>

            </div>

            <br class="clear" />
        </div>

    </div><?php
    }
}

function init_pps_publisher()
{
    if (is_admin()) {
        new PPS_Publisher_Admin();
    }
}
add_action('publishpress_series_after_init', 'init_pps_publisher');
add_action('publishpress_series_pro_before_init', 'init_pps_publisher');

/** Mark a Series as published without changing its posts. */
function ppseries_publisher_mark_published($series_id, &$published, &$unpublished)
{
    $unpublished = array_values(array_diff($unpublished, [$series_id]));
    $published = array_values(array_unique(array_merge($published, [$series_id])));
    sort($published);
    update_option('im_unpublished_series', $unpublished);
    update_option('im_published_series', $published);
}

/** Native unpublished-post order screen statuses. */
function ppseries_publisher_pending_statuses()
{
    return ['draft', 'future', 'pending'];
}

/** Status changes in Publish Series must never restore Trash or auto-drafts. */
function ppseries_publisher_unpublish_statuses()
{
    return ['publish', 'private', 'future', 'pending'];
}

/** Share the exact unpublish set between the screen and non-form clients. */
function ppseries_publisher_get_unpublish_ids($series_id)
{
    $ids = get_objects_in_term($series_id, ppseries_get_series_slug());
    if (is_wp_error($ids)) {
        return $ids;
    }
    return array_values(array_filter(array_map('intval', $ids), static function ($id) {
        return in_array(get_post_status($id), ppseries_publisher_unpublish_statuses(), true);
    }));
}
