<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {

    if (!isset($_GET['sb_download'])) return;

    if (!is_user_logged_in()) {
        wp_die('You must be logged in to download this file.', 'Access denied', ['response' => 403]);
    }

    $post_id = intval($_GET['post']);

    if (get_post_type($post_id) !== 'site_brain') {
        wp_die('Invalid file.', 'Not found', ['response' => 404]);
    }

    $file = sanitize_file_name($_GET['sb_download']);

    $path = sb_post_dir($post_id) . $file;
    if (!file_exists($path)) exit;

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($path) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
});
