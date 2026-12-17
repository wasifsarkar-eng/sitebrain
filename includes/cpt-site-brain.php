<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {

    register_post_type('site_brain', [
        'label' => 'Site Brain',
        'public' => true,
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
        'rewrite' => ['slug' => 'site-brain'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('sb_category', 'site_brain', [
        'label' => 'Categories',
        'hierarchical' => true,
        'show_in_rest' => true,
    ]);

    register_taxonomy('sb_tag', 'site_brain', [
        'label' => 'Tags',
        'hierarchical' => false,
        'show_in_rest' => true,
    ]);

    register_taxonomy('sb_year', 'site_brain', [
        'label' => 'Year',
        'hierarchical' => false,
        'show_in_rest' => true,
    ]);
});
add_action('add_meta_boxes', function () {
    add_meta_box(
        'sb_project_link',
        'Project Link',
        'sb_project_link_metabox',
        'site_brain',
        'side'
    );

    add_meta_box(
        'sb_uploaded_files',
        'Uploaded ZIP Files',
        'sb_uploaded_files_metabox',
        'site_brain',
        'normal'
    );
});

function sb_project_link_metabox($post) {
    $link = get_post_meta($post->ID, '_sb_project_link', true);
    ?>
    <input
        type="url"
        name="sb_project_link"
        value="<?php echo esc_attr($link); ?>"
        style="width:100%"
        placeholder="https://example.com"
    >
    <?php
}
function sb_uploaded_files_metabox($post) {

    $files = get_post_meta($post->ID, '_sb_files', true);

    if (empty($files)) {
        echo '<p>No files uploaded.</p>';
        return;
    }

    echo '<ul>';
    foreach ($files as $f) {
        echo '<li>' . esc_html($f['file']) . '</li>';
    }
    echo '</ul>';

    echo '<p><em>Manage files from frontend or via uploads folder.</em></p>';
}

add_action('save_post_site_brain', function ($post_id) {

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['sb_project_link'])) {
        update_post_meta(
            $post_id,
            '_sb_project_link',
            esc_url_raw($_POST['sb_project_link'])
        );
    }
});

add_filter('manage_site_brain_posts_columns', function ($columns) {

    $new = [];

    foreach ($columns as $key => $label) {
        $new[$key] = $label;

        if ($key === 'title') {
            $new['sb_author']   = 'Author';
            $new['sb_category'] = 'Categories';
            $new['sb_tag']      = 'Tags';
            $new['sb_year']     = 'Year';
            $new['sb_files']    = 'Files';
            $new['sb_link']     = 'Project Link';
        }
    }

    return $new;
});

add_action('manage_site_brain_posts_custom_column', function ($column, $post_id) {

    switch ($column) {

        case 'sb_author':
            $post = get_post($post_id);
            $user = get_userdata($post->post_author);
            echo esc_html($user->display_name);
            break;

        case 'sb_category':
            echo get_the_term_list($post_id, 'sb_category', '', ', ') ?: '—';
            break;

        case 'sb_tag':
            echo get_the_term_list($post_id, 'sb_tag', '', ', ') ?: '—';
            break;

        case 'sb_year':
            echo get_the_term_list($post_id, 'sb_year', '', ', ') ?: '—';
            break;

        case 'sb_files':
            $files = get_post_meta($post_id, '_sb_files', true);
            echo is_array($files) ? count($files) : '0';
            break;

        case 'sb_link':
            $link = get_post_meta($post_id, '_sb_project_link', true);
            if ($link) {
                echo '<a href="' . esc_url($link) . '" target="_blank">View</a>';
            } else {
                echo '—';
            }
            break;
    }
}, 10, 2);


add_filter('manage_edit-site_brain_sortable_columns', function ($columns) {
    $columns['sb_author'] = 'author';
    return $columns;
});
