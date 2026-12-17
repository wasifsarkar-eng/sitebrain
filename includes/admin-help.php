<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {

    add_menu_page(
        'Site Brain Help',
        'Site Brain',
        'manage_options',
        'site-brain-help',
        'sb_help_page',
        'dashicons-database'
    );
});

function sb_help_page() {
?>
<div class="wrap">
    <h1>Site Brain — Usage Guide</h1>

    <h2>Shortcodes</h2>
    <code>[site_brain_submit]</code>
    <p>Frontend submission form (logged-in users only)</p>

    <h2>Archive</h2>
    <code>/site-brain/</code>

    <h2>File Storage</h2>
    <pre>/uploads/site-brain/post-{ID}/</pre>

    <h2>Security</h2>
    <ul>
        <li>ZIP only uploads</li>
        <li>Admin-only file delete</li>
        <li>Nonce-protected AJAX</li>
    </ul>

    <h2>Extending</h2>
    <p>Add version rules, download tokens, or permissions here.</p>
</div>
<?php
}
