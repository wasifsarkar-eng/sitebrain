<?php get_header(); ?>

<div class="container my-5 site-brain-archive">

    <h1 class="mb-4">Site Brain</h1>

    <div class="row mb-4">
        <div class="col-md-3 sb-filters">
    <h5>Filters</h5>

    <div class="sb-filter-group">
        <div class="sb-filter-header">
            <strong>Categories</strong>
            <span class="sb-toggle">+</span>
        </div>
        <div class="sb-filter-body">
            <?php foreach (get_terms('sb_category') as $t): ?>
                <div class="form-check">
                    <label class="form-check-label"><?= esc_html($t->name) ?>
                    <input class="form-check-input sb-filter sb-category" type="checkbox" value="<?= $t->term_id ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="sb-filter-group">
        <div class="sb-filter-header">
            <strong>Tags</strong>
            <span class="sb-toggle">+</span>
        </div>
        <div class="sb-filter-body">
            <?php foreach (get_terms('sb_tag') as $t): ?>
                <div class="form-check">
                    <label class="form-check-label"><?= esc_html($t->name) ?>
                    <input class="form-check-input sb-filter sb-tag" type="checkbox" value="<?= $t->term_id ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="sb-filter-group">
        <div class="sb-filter-header">
            <strong>More Filters</strong>
            <span class="sb-toggle">+</span>
        </div>
        <div class="sb-filter-body">
            <?php foreach (get_terms('sb_year') as $t): ?>
                <div class="form-check">
                    <label class="form-check-label"><?= esc_html($t->name) ?>
                    <input class="form-check-input sb-filter sb-year" type="checkbox" value="<?= $t->term_id ?>">
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>


        <div class="col-md-9 list-projects">
            <div class="d-flex justify-content-end mb-3">
    <select id="sb-sort" class="form-select w-auto">
        <option value="latest">Latest</option>
        <option value="year">Year</option>
        <option value="az">A–Z</option>
    </select>
</div>


            <div class="row" id="sb-results"
                 data-loaded="<?php echo intval($wp_query->post_count); ?>"
                 data-found="<?php echo intval($wp_query->found_posts); ?>">

<?php while (have_posts()): the_post(); ?>

<div class="col-lg-4 col-md-6 mb-4">
    <div class="card sb-card h-100 position-relative">

        <a href="<?php the_permalink(); ?>" class="sb-card-link">

        <?php if (has_post_thumbnail()): ?>
            <img src="<?php the_post_thumbnail_url('large'); ?>"
                 class="card-img-top sb-card-img"
                 alt="<?php the_title_attribute(); ?>">
        <?php endif; ?>

        <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?php the_title(); ?></h5>

            <?php if ($link = get_post_meta(get_the_ID(), '_sb_project_link', true)): ?>
                <a href="<?php echo esc_url($link); ?>"
                   target="_blank"
                   class="btn btn-outline-light btn-sm mt-auto sb-no-card-click">
                    Visit Project
                </a>
            <?php endif; ?>
        </div>
        </a>
    </div>
</div>

<?php endwhile; ?>


</div>

<div id="sb-scroll-status" class="text-center text-muted mt-3 d-none">
    No more projects.
</div>

<nav id="sb-pagination" class="mt-4"></nav>
        </div>
    </div>

</div>

<?php get_footer(); ?>
