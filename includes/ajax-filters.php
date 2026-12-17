<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_sb_filter', 'sb_ajax_filter');
add_action('wp_ajax_nopriv_sb_filter', 'sb_ajax_filter');

function sb_ajax_filter() {

    check_ajax_referer('sb_nonce', 'nonce');

    $settings = sb_get_settings();

    $tax_query = [];

    if (!empty($_POST['categories'])) {
        $tax_query[] = [
            'taxonomy' => 'sb_category',
            'field'    => 'term_id',
            'terms'    => array_map('intval', $_POST['categories']),
        ];
    }

    if (!empty($_POST['tags'])) {
        $tax_query[] = [
            'taxonomy' => 'sb_tag',
            'field'    => 'term_id',
            'terms'    => array_map('intval', $_POST['tags']),
        ];
    }

    if (!empty($_POST['years'])) {
        $tax_query[] = [
            'taxonomy' => 'sb_year',
            'field'    => 'term_id',
            'terms'    => array_map('intval', $_POST['years']),
        ];
    }

    $offset = isset($_POST['offset']) ? max(0, intval($_POST['offset'])) : 0;
    $limit  = isset($_POST['limit']) ? max(1, min(100, intval($_POST['limit']))) : $settings['posts_per_page'];

    $args = [
        'post_type'      => 'site_brain',
        'posts_per_page' => $limit,
        'offset'         => $offset,
        'tax_query'      => $tax_query,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];

    if (!empty($_POST['sort'])) {
        switch ($_POST['sort']) {
            case 'az':
                $args['orderby'] = 'title';
                $args['order'] = 'ASC';
                break;

            case 'year':
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;

            default:
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
        }
    }

    $q = new WP_Query($args);

    ob_start();

    if ($q->have_posts()) {
        while ($q->have_posts()) {
            $q->the_post();
            ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <a href="<?php the_permalink(); ?>" class="sb-card-link">
                    <div class="card sb-card h-100">

                        <?php if (has_post_thumbnail()): ?>
                            <img src="<?php the_post_thumbnail_url('full'); ?>"
                                 class="card-img-top sb-card-img"
                                 alt="<?php the_title_attribute(); ?>">
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php the_title(); ?></h5>

                            <?php if ($link = get_post_meta(get_the_ID(), '_sb_project_link', true)): ?>
                                <a href="<?php echo esc_url($link); ?>"
                                   target="_blank"
                                   class="btn btn-outline-light btn-sm mt-auto sb-stop-link">
                                    Visit Project
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>
                </a>
            </div>
            <?php
        }
        wp_reset_postdata();
    } elseif ($offset === 0) {
        echo '<div class="col-12"><p>No results found.</p></div>';
    }

    $html = ob_get_clean();

    wp_send_json_success([
        'html'  => $html,
        'found' => (int) $q->found_posts,
        'limit' => $limit,
    ]);
}
