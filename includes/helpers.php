<?php
if (!defined('ABSPATH')) exit;

function sb_upload_base() {
    $upload = wp_upload_dir();
    return trailingslashit($upload['basedir']) . 'site-brain/';
}

function sb_post_dir($post_id) {
    return sb_upload_base() . 'post-' . intval($post_id) . '/';
}

function sb_is_admin() {
    return current_user_can('manage_options');
}
