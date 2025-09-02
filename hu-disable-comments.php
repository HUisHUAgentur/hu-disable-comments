<?php
/*
 * Plugin Name:       Disable Comment Functionality
 * Description:       Completely disable Comment functionality
 * Version:           1.0
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            HUisHU. Digitale Kreativagentur GmbH
 * Author URI:        https://www.huishu-agentur.de
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */
 
if (!defined('ABSPATH')) {
    exit;
}
 
$modified_types = array();
add_action( 'plugins_loaded', 'hu_dsc_init_filters' );
 
function hu_dsc_init_filters() {
    add_action('widgets_init', 'hu_dcf_disable_rc_widget' );
    add_filter('wp_headers', 'hu_dcf_filter_wp_headers' );
    add_action('template_redirect', 'hu_dcf_filter_query_for_comments', 9);   // before redirect_canonical.

    add_action('template_redirect', 'hu_dcf_filter_comments_from_admin_bar' );
    add_action('admin_init', 'hu_dcf_filter_comments_from_admin_bar' );
    add_filter('rest_endpoints', 'hu_dcf_filter_rest_comment_endpoints' );
    add_filter('xmlrpc_methods', 'hu_dcf_disable_xmlrc_comments' );
    add_filter('rest_pre_insert_comment', 'hu_dcf_disable_rest_API_comments', 10, 2);

    add_action('wp_loaded', 'hu_dcf_init_later_filters' );
    // Disable "Latest comments" block in Gutenberg.
    add_action('enqueue_block_editor_assets','hu_dcf_disable_gutenberg_blocks' );
}
 
function hu_dcf_init_later_filters() {
    add_filter('comments_array', 'hu_dcf_filter_existing_comments', 20);
    add_filter('comments_open', '__return_false', 20 );
    add_filter('pings_open', '__return_false', 20 );
    add_filter( 'get_comments_number', 'hu_dcf_filter_comments_number', 20 );
    if (is_admin()) {
        add_action('admin_menu', 'hu_dcf_filter_admin_menu', 9999);
        add_action('admin_print_styles-index.php', 'hu_dcf_add_admin_css');
        add_action('admin_print_styles-profile.php', 'hu_dcf_add_admin_css');
        add_action('wp_dashboard_setup', 'hu_dcf_filter_dashboard' );
        add_filter('pre_option_default_pingback_flag', '__return_zero');
    } else {
        add_action('template_redirect', 'hu_dcf_check_comment_template' );
        add_filter('feed_links_show_comments_feed', '__return_false');
    }
}
 
function hu_dcf_check_comment_template() {
    if (is_singular() ) {
        add_filter('comments_template', 'hu_dcf_insert_dummy_comments_template', 20);
        wp_deregister_script('comment-reply');
        remove_action('wp_head', 'feed_links_extra', 3);
    }
}
 
function hu_dcf_insert_dummy_comments_template() {
    return dirname(__FILE__) . '/blank--comments-template.php';
}
 
/**
 * Remove the X-Pingback HTTP header
*/
function hu_dcf_filter_wp_headers($headers) {
    unset($headers['X-Pingback']);
    return $headers;
}
 
/**
 * remove method wp.newComment
*/
function hu_dcf_disable_xmlrc_comments($methods) {
    unset($methods['wp.newComment']);
    return $methods;
}
 
function hu_dcf_disable_rest_API_comments($prepared_comment, $request) {
    return;
}
 
/**
 * Issue a 403 for all comment feed requests.
*/
function hu_dcf_filter_query_for_comments() {
    if (is_comment_feed()) {
        wp_die(esc_html__('Comments are closed.', 'disable-comments'), '', array('response' => 403));
    }
}
 
/**
 * Remove comment links from the admin bar.
*/
function hu_dcf_filter_comments_from_admin_bar() {
    if (is_admin_bar_showing()) {
        // Remove comments links from admin bar.
        remove_action('admin_bar_menu', 'wp_admin_bar_comments_menu', 60);
    }
}
 
/**
 * Remove the comments endpoint for the REST API
*/
function hu_dcf_filter_rest_comment_endpoints( $endpoints ) {
    if (isset($endpoints['comments'])) {
        unset($endpoints['comments']);
    }
    if (isset($endpoints['/wp/v2/comments'])) {
        unset($endpoints['/wp/v2/comments']);
    }
    if (isset($endpoints['/wp/v2/comments/(?P<id>[\d]+)'])) {
        unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
    }
    return $endpoints;
}
 
function hu_dcf_disable_gutenberg_blocks($hook) {
    wp_enqueue_script('hu-dcf-disable-comment-blocks-gutenberg', plugin_dir_url(__FILE__) . '/disable-comments-block-editor.js', array( 'wp-dom-ready' ), filemtime( plugin_dir_path( __FILE__ ) . '/disable-comments-block-editor.js' ), true );
} 
 
function hu_dcf_filter_admin_menu() {
    global $pagenow;
    if ($pagenow == 'comment.php' || $pagenow == 'edit-comments.php') {
        wp_die(esc_html__('Comments are closed.', 'disable-comments'), '', array('response' => 403));
    }
    remove_menu_page('edit-comments.php');
    if ($pagenow == 'options-discussion.php') {
        wp_die(esc_html__('Comments are closed.', 'disable-comments'), '', array('response' => 403));
    }
    remove_submenu_page('options-general.php', 'options-discussion.php');
}
 
function hu_dcf_filter_dashboard() {
    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
}
 
function hu_dcf_add_admin_css() {
    echo '<style>
        #dashboard_right_now .comment-count,
        #dashboard_right_now .comment-mod-count,
        #latest-comments,
        #welcome-panel .welcome-comments,
        .user-comment-shortcuts-wrap {
            display: none !important;
        }
    </style>';
}
 
function hu_dcf_filter_existing_comments($comments) {
    return array();
}
 

function hu_dcf_filter_comments_number($count) {
    return 0;
}
 
function hu_dcf_disable_rc_widget() {
    unregister_widget('WP_Widget_Recent_Comments');
    add_filter('show_recent_comments_widget_style', '__return_false');
}