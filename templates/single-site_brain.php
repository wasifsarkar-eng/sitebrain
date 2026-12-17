<?php get_header(); the_post(); ?>

<?php
if ( !is_user_logged_in() ) {
    // Replace 'https://your-custom-link.com' with your actual destination URL
    wp_redirect( 'https://sitebrain.customdev.solutions/sign-in/' );
    exit;
}
?>


<div class="container my-5 site-brain-single">

    <!-- HERO -->
    <div class="row mb-5">
        <div class="col-md-5 thumbb">
            <?php if (has_post_thumbnail()): ?>
                <img src="<?php the_post_thumbnail_url('full'); ?>" class="img-fluid rounded shadow">
            <?php endif; ?>
        </div>

        <div class="col-md-7">
            <h1 class="mb-3"><?php the_title(); ?></h1>

            

            <div class="text-muted">
                <?php if ($link = get_post_meta(get_the_ID(), '_sb_project_link', true)): ?>
                <p>
                    <a href="<?php echo esc_url($link); ?>"
                       target="_blank"
                       class="btn btn-outline-primary">
                        Visit Project
                    </a>
                </p>
            <?php endif; ?>

            <div class="text-muted mb-3">
                <div class="category-sb">
                <?php echo get_the_term_list(get_the_ID(), 'sb_category', 'Categories: ', ', '); ?>
                </div>
                <div class="tag-sb">
                <?php echo get_the_term_list(get_the_ID(), 'sb_tag', 'Tags: ', ', '); ?>
                </div>
                <div class="year-sb">
                <?php echo get_the_term_list(get_the_ID(), 'sb_year', 'Year: ', ', '); ?>
                </div>
            </div>
                <?php the_content(); ?>
            </div>
        </div>
    </div>

    <!-- DOWNLOADS -->
    <h3 class="mb-3">Downloads</h3>

    <div class="list-group mb-4">
        <?php
        $files = get_post_meta(get_the_ID(), '_sb_files', true);
        if ($files):
        foreach ($files as $f):
        ?>
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong><?php echo esc_html($f['file']); ?></strong><br>
                    <small class="text-muted">
                        <?php echo size_format($f['size']); ?>
                    </small>
                </div>

                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-primary"
                       href="?sb_download=<?php echo esc_attr($f['file']); ?>&post=<?php the_ID(); ?>">
                        Download
                    </a>

                    <?php if (current_user_can('manage_options')): ?>
                        <button class="btn btn-sm btn-danger sb-delete-zip"
                                data-post="<?php the_ID(); ?>"
                                data-file="<?php echo esc_attr($f['file']); ?>">
                            Delete
                        </button>
                    <?php endif; ?>
                </div>
                
            </div>
        <?php endforeach; else: ?>
            <p>No files uploaded.</p>
        <?php endif; ?>
    </div>

    <!-- ADMIN UPLOAD -->
    <?php if (current_user_can('manage_options')): ?>
        <div class="card p-4">
            <h5>Upload New Version</h5>

            <form id="sb-upload-form" enctype="multipart/form-data">
                <input type="file" name="zip" accept=".zip" required>
                <input type="hidden" name="post_id" value="<?php the_ID(); ?>">

                <div class="progress mt-3" style="height:6px; display:none;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated"></div>
                </div>

                <button class="btn btn-success mt-3">Upload</button>
            </form>
        </div>
    <?php endif; ?>

</div>

<!-- TOAST -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="sbToast" class="toast text-bg-success">
        <div class="toast-body">Upload successful</div>
    </div>
</div>

<?php get_footer(); ?>
