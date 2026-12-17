<?php
// if (!defined('ABSPATH')) exit;

// function sb_handle_zip_upload($post_id, $file) {

//     if ($file['type'] !== 'application/zip') return false;
//     if ($file['size'] > 150 * 1024 * 1024) return false;

//     $dir = sb_post_dir($post_id);
//     wp_mkdir_p($dir);

//     $versions = get_post_meta($post_id, '_sb_files', true);
//     if (!is_array($versions)) $versions = [];

//     $v = count($versions) + 1;
//     $name = sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME));
//     $filename = "{$name}.v{$v}.zip";

//     move_uploaded_file($file['tmp_name'], $dir . $filename);

//     $versions[] = [
//         'file' => $filename,
//         'time' => time(),
//         'size' => filesize($dir . $filename),
//     ];

//     update_post_meta($post_id, '_sb_files', $versions);
//     return true;
// }
function sb_handle_zip_upload($post_id, $file) {

    $allowed_types = [
        'application/zip',
        'application/octet-stream' // .wpress usually maps here
    ];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['zip', 'wpress'])) {
        return false;
    }

    if ($file['size'] > 500 * 1024 * 1024) { // 500MB
        return false;
    }

    $dir = sb_post_dir($post_id);
    wp_mkdir_p($dir);

    $versions = get_post_meta($post_id, '_sb_files', true);
    if (!is_array($versions)) $versions = [];

    $v = count($versions) + 1;
    $name = sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME));
    $filename = "{$name}.v{$v}.{$ext}";

    move_uploaded_file($file['tmp_name'], $dir . $filename);

    $versions[] = [
        'file' => $filename,
        'time' => time(),
        'size' => filesize($dir . $filename),
    ];

    update_post_meta($post_id, '_sb_files', $versions);
    return true;
}
