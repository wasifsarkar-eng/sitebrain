<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_sb_add_term', 'sb_add_term');

function sb_add_term() {

    check_ajax_referer('sb_nonce', 'nonce');

    if (!current_user_can('publish_posts')) {
        wp_send_json_error('Permission denied');
    }

    $taxonomy = sanitize_text_field($_POST['taxonomy']);
    $name     = sanitize_text_field($_POST['name']);

    if (!$name || !taxonomy_exists($taxonomy)) {
        wp_send_json_error('Invalid data');
    }

    $term = wp_insert_term($name, $taxonomy);

    if (is_wp_error($term)) {
        wp_send_json_error($term->get_error_message());
    }

    wp_send_json_success([
        'term_id' => $term['term_id'],
        'name'    => $name,
    ]);
}
