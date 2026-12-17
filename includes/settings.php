<?php
if (!defined('ABSPATH')) exit;

function sb_get_settings() {

    $defaults = [
        'pagination_mode'   => 'scroll', // 'scroll' | 'pages'
        'posts_per_page'    => 10,
        'scroll_batch_size' => 3,
    ];

    $saved = get_option('sb_settings', []);

    return wp_parse_args(is_array($saved) ? $saved : [], $defaults);
}

function sb_sanitize_settings($input) {

    $input = is_array($input) ? $input : [];

    return [
        'pagination_mode'   => (isset($input['pagination_mode']) && $input['pagination_mode'] === 'pages')
            ? 'pages'
            : 'scroll',
        'posts_per_page'    => isset($input['posts_per_page'])
            ? min(100, max(1, intval($input['posts_per_page'])))
            : 10,
        'scroll_batch_size' => isset($input['scroll_batch_size'])
            ? min(50, max(1, intval($input['scroll_batch_size'])))
            : 3,
    ];
}

add_action('admin_init', function () {
    register_setting('sb_settings_group', 'sb_settings', [
        'type'              => 'array',
        'sanitize_callback' => 'sb_sanitize_settings',
        'default'           => [],
    ]);
});

add_action('admin_menu', function () {
    add_submenu_page(
        'site-brain-help',
        'Site Brain Settings',
        'Settings',
        'manage_options',
        'site-brain-settings',
        'sb_settings_page'
    );
});

function sb_settings_page() {

    $s = sb_get_settings();
    ?>
    <div class="wrap">
        <h1>Site Brain — Settings</h1>

        <form method="post" action="options.php">
            <?php settings_fields('sb_settings_group'); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Archive Display</th>
                    <td>
                        <label>
                            <input type="radio" name="sb_settings[pagination_mode]" value="scroll"
                                <?php checked($s['pagination_mode'], 'scroll'); ?>>
                            Infinite scroll
                        </label>
                        <br>
                        <label>
                            <input type="radio" name="sb_settings[pagination_mode]" value="pages"
                                <?php checked($s['pagination_mode'], 'pages'); ?>>
                            Classic page numbers
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sb_posts_per_page">Projects per page</label></th>
                    <td>
                        <input type="number" min="1" max="100" id="sb_posts_per_page"
                               name="sb_settings[posts_per_page]"
                               value="<?php echo esc_attr($s['posts_per_page']); ?>">
                        <p class="description">How many projects show initially, and per page in classic mode.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sb_scroll_batch_size">Projects loaded per scroll</label></th>
                    <td>
                        <input type="number" min="1" max="50" id="sb_scroll_batch_size"
                               name="sb_settings[scroll_batch_size]"
                               value="<?php echo esc_attr($s['scroll_batch_size']); ?>">
                        <p class="description">Infinite scroll mode only — how many more projects load each time the user scrolls to the bottom.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
    <?php
}

add_action('pre_get_posts', function ($query) {

    if (is_admin() || !$query->is_main_query()) return;
    if (!$query->is_post_type_archive('site_brain')) return;

    $settings = sb_get_settings();
    $query->set('posts_per_page', $settings['posts_per_page']);
});
