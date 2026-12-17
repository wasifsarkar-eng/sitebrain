<?php
if (!defined('ABSPATH')) exit;

/**
 * AJAX handler for frontend submission
 */
add_action('wp_ajax_sb_frontend_submit', 'sb_handle_frontend_submit');
add_action('wp_ajax_nopriv_sb_frontend_submit', 'sb_handle_frontend_submit');

add_action('wp_ajax_sb_add_term', function () {

    check_ajax_referer('sb_nonce', 'nonce');

    if (!current_user_can('publish_posts')) {
        wp_send_json_error('Permission denied');
    }

    $taxonomy = sanitize_text_field($_POST['taxonomy'] ?? '');
    $name     = sanitize_text_field($_POST['name'] ?? '');

    if (!$taxonomy || !$name) {
        wp_send_json_error('Invalid taxonomy or name');
    }

    if (!taxonomy_exists($taxonomy)) {
        wp_send_json_error('Taxonomy does not exist');
    }

    $term = wp_insert_term($name, $taxonomy);

    if (is_wp_error($term)) {
        wp_send_json_error($term->get_error_message());
    }

    wp_send_json_success($term);
});





function sb_handle_frontend_submit() {

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Not logged in']);
    }

    if (!isset($_POST['sb_nonce']) || !wp_verify_nonce($_POST['sb_nonce'], 'sb_submit')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }

    if (!current_user_can('publish_posts')) {
        wp_send_json_error(['message' => 'Permission denied']);
    }

    $post_id = wp_insert_post([
        'post_type'    => 'site_brain',
        'post_title'   => sanitize_text_field($_POST['title'] ?? ''),
        'post_content' => wp_kses_post($_POST['content'] ?? ''),
        'post_status'  => 'publish',
    ], true);

    if (is_wp_error($post_id)) {
        wp_send_json_error(['message' => $post_id->get_error_message()]);
    }

    /* -------------------------
     * Project Link
     * ------------------------- */
    if (!empty($_POST['project_link'])) {
        update_post_meta(
            $post_id,
            '_sb_project_link',
            esc_url_raw($_POST['project_link'])
        );
    }

    /* -------------------------
     * Taxonomies
     * ------------------------- */
    if (!empty($_POST['sb_category'])) {
        wp_set_object_terms($post_id, array_map('intval', (array)$_POST['sb_category']), 'sb_category');
    }

    if (!empty($_POST['sb_tag'])) {
        wp_set_object_terms($post_id, array_map('intval', (array)$_POST['sb_tag']), 'sb_tag');
    }

    if (!empty($_POST['sb_year'])) {
        wp_set_object_terms($post_id, intval($_POST['sb_year']), 'sb_year');
    }

    /* -------------------------
     * Featured Image
     * ------------------------- */
    if (!empty($_FILES['featured_image']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $img_id = media_handle_upload('featured_image', $post_id);
        if (!is_wp_error($img_id)) {
            set_post_thumbnail($post_id, $img_id);
        }
    }

    /* -------------------------
     * ZIP Upload
     * ------------------------- */
    if (!empty($_FILES['zip']['name'])) {
        sb_handle_zip_upload($post_id, $_FILES['zip']);
    }

    wp_send_json_success([
        'post_id'  => $post_id,
        'redirect' => get_permalink($post_id),
    ]);
}

/**
 * Shortcode: [site_brain_submit]
 */
add_shortcode('site_brain_submit', function () {

    if (!is_user_logged_in()) {
        return '<p>Please log in.</p>';
    }

    if (!current_user_can('publish_posts')) {
        return '<p>You do not have permission to submit.</p>';
    }

    ob_start();
    ?>

<form method="post" enctype="multipart/form-data" class="sb-submit-form container">

    <div class="row g-4">

        <!-- LEFT -->
        <div class="col-lg-7">

            <div class="sb-glass-card">
                <h4 class="sb-form-title">New Project</h4>

                <div class="mb-3">
                    <label class="form-label">Project Title</label>
                    <input type="text" name="title" class="form-control sb-input" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="content" rows="5" class="form-control sb-input"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Project URL</label>
                    <input type="url" name="project_link" class="form-control sb-input"
                           placeholder="https://example.com" required>
                </div>
            </div>

            <div class="sb-glass-card mt-4">
                <h5 class="sb-section-title">Assets</h5>

                <!-- Featured Image -->
                <div class="mb-3">
                    <label class="form-label">Featured Image</label>

                    <div class="sb-dropzone" data-input="featured_image">
                        <p>Drag & drop image or click</p>
                        <img class="sb-preview" style="display:none;">
                    </div>

                    <input type="file"
                           name="featured_image"
                           accept="image/*"
                           class="sb-file-input d-none" required>
                </div>

                <!-- ZIP -->
                <div class="mb-3">
                    <label class="form-label">ZIP File</label>

                    <div class="sb-dropzone" data-input="zip">
                        <p>Drag & drop .wpress File or click</p>
                        <span class="sb-file-name"></span>
                    </div>

                    <input type="file"
                           name="zip"
                           accept=".zip,.wpress"
                           class="sb-file-input d-none">

                    <small class="text-muted">Zip Or Wpress Files only > max 500MB</small>
                </div>

                <!-- Progress -->
                <div class="sb-upload-progress mt-3 d-none">
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated"
                             role="progressbar"
                             style="width:0%">0%</div>
                    </div>
                </div>

            </div>
        </div>

        <!-- RIGHT -->
        <div class="col-lg-5">
            <div class="sb-glass-card">

                <h5 class="sb-section-title">Classification</h5>

                <div class="mb-3">
                    <label class="form-label">Categories</label>
                    <div class="sb-chip-group">
                        <?php foreach (get_terms(['taxonomy'=>'sb_category','hide_empty'=>false]) as $t): ?>
                            <label class="sb-chip">
                                <input type="checkbox" name="sb_category[]" value="<?php echo esc_attr($t->term_id); ?>">
                                <span><?php echo esc_html($t->name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <div class="sb-add-term mt-2" data-taxonomy="sb_category">
    <input type="text" class="form-control sb-new-term" placeholder="Add new category">
    <button type="button"
            class="btn btn-sm btn-outline-light mt-1 sb-add-term-btn"
            data-taxonomy="sb_category">
        + Add Category
    </button>
</div>




                </div>
                
                <div class="mb-3">
                    <label class="form-label">Tags</label>
                    <div class="sb-chip-group">
                        <?php foreach (get_terms(['taxonomy'=>'sb_tag','hide_empty'=>false]) as $t): ?>
                            <label class="sb-chip">
                                <input type="checkbox" name="sb_tag[]" value="<?php echo esc_attr($t->term_id); ?>">
                                <span><?php echo esc_html($t->name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="sb-add-term mt-2" data-taxonomy="sb_tag">
    <input type="text" class="form-control sb-new-term" placeholder="Add new tag">
    <button type="button"
            class="btn btn-sm btn-outline-light mt-1 sb-add-term-btn"
            data-taxonomy="sb_tag">
        + Add Tag
    </button>
</div>


                </div>

                <div class="mb-3">
                    <label class="form-label">Year</label>
                    <div class="sb-chip-group">
                        <?php foreach (get_terms(['taxonomy'=>'sb_year','hide_empty'=>false]) as $t): ?>
                            <label class="sb-chip sb-chip-radio">
                                <input type="checkbox" name="sb_year" value="<?php echo esc_attr($t->term_id); ?>">
                                <span><?php echo esc_html($t->name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="text-end mt-4">
        <?php wp_nonce_field('sb_submit','sb_nonce'); ?>
        <button type="submit" class="btn sb-glow-btn">
            🚀 Publish Project
        </button>
    </div>

</form>

<?php
    return ob_get_clean();
});
