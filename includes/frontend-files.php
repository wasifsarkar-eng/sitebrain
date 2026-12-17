<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_sb_upload_zip', 'sb_admin_upload_zip');
add_action('wp_ajax_sb_delete_zip', 'sb_admin_delete_zip');

function sb_admin_upload_zip() {

    check_ajax_referer('sb_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_die('Unauthorized');

    $post_id = intval($_POST['post_id']);

    if (!empty($_FILES['zip'])) {
        sb_handle_zip_upload($post_id, $_FILES['zip']);
    }

    wp_die('success');
}

function sb_admin_delete_zip() {

    check_ajax_referer('sb_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_die('Unauthorized');

    $post_id = intval($_POST['post_id']);
    $file    = sanitize_file_name($_POST['file']);

    $path = sb_post_dir($post_id) . $file;

    if (file_exists($path)) unlink($path);

    $files = get_post_meta($post_id, '_sb_files', true);
    $files = array_filter($files, fn($f) => $f['file'] !== $file);
    update_post_meta($post_id, '_sb_files', array_values($files));

    wp_die('deleted');
}
