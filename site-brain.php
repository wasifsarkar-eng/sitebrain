<?php
/*
Plugin Name: Site Brain
Description: Store and manage versioned ZIP files per site/project.
Version: 2.0.9
Author: Muhammad Wasif ♥

*/

if (!defined('ABSPATH')) exit;

define('SB_PATH', plugin_dir_path(__FILE__));
define('SB_URL', plugin_dir_url(__FILE__));

require_once SB_PATH . 'includes/helpers.php';
require_once SB_PATH . 'includes/settings.php';
require_once SB_PATH . 'includes/cpt-site-brain.php';
require_once SB_PATH . 'includes/upload-handler.php';
require_once SB_PATH . 'includes/frontend-submit.php';
require_once SB_PATH . 'includes/downloads.php';
require_once SB_PATH . 'includes/ajax-filters.php';
require_once SB_PATH . 'includes/frontend-files.php';
require_once SB_PATH . 'includes/admin-help.php';
require_once SB_PATH . 'includes/ajax-taxonomy.php';




add_action('wp_enqueue_scripts', function () {

    $post = get_post();

    $is_submit_page = (
        $post &&
        is_page() &&
        has_shortcode($post->post_content, 'site_brain_submit')
    );

    $is_site_brain_view =
        is_post_type_archive('site_brain') ||
        is_singular('site_brain') ||
        $is_submit_page;

    if (!$is_site_brain_view) {
        return;
    }

    /* =========================
     * BOOTSTRAP (CSS ONLY)
     * ========================= */
    wp_enqueue_style(
        'sb-bootstrap',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
        [],
        '5.3.3'
    );

    /* =========================
     * PLUGIN STYLES
     * ========================= */
    wp_enqueue_style(
        'sb-frontend',
        SB_URL . 'assets/css/frontend.css',
        ['sb-bootstrap'],
        '1.0'
    );

    /* =========================
     * SHARED DATA
     * ========================= */
    $sb_settings = sb_get_settings();

    global $wp_query;

    $sb_data = [
        'ajax'        => admin_url('admin-ajax.php'),
        'nonce'       => wp_create_nonce('sb_nonce'),
        'mode'        => $sb_settings['pagination_mode'],
        'perPage'     => $sb_settings['posts_per_page'],
        'scrollBatch' => $sb_settings['scroll_batch_size'],
        'found'       => is_post_type_archive('site_brain') ? intval($wp_query->found_posts) : 0,
    ];

    /* =========================
     * FRONTEND (ARCHIVE / SINGLE)
     * ========================= */
    if (!$is_submit_page) {
        wp_enqueue_script(
            'sb-frontend',
            SB_URL . 'assets/js/frontend.js',
            ['jquery'],
            '1.0',
            true
        );

        wp_localize_script('sb-frontend', 'SB', $sb_data);
    }

    /* =========================
     * SUBMIT PAGE ONLY
     * ========================= */
    if ($is_submit_page) {
        wp_enqueue_script(
            'sb-submit',
            SB_URL . 'assets/js/submit.js',
            ['jquery'],
            '1.0',
            true
        );

        wp_localize_script('sb-submit', 'SB', $sb_data);
    }

});








add_filter('template_include', function ($template) {

    if (is_post_type_archive('site_brain')) {
        $plugin_template = SB_PATH . 'templates/archive-site_brain.php';
        if (file_exists($plugin_template)) {
            return $plugin_template;
        }
    }

    if (is_singular('site_brain')) {
        $plugin_template = SB_PATH . 'templates/single-site_brain.php';
        if (file_exists($plugin_template)) {
            return $plugin_template;
        }
    }

    return $template;
});

