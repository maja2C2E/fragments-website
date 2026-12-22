<?php
/** Theme setup. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function fragments_setup() {
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'editor-styles' );
    add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'fragments_setup' );
function fragments_styles() {
    wp_enqueue_style( 'fragments', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'fragments_styles' );
/** Project wall mark, unless the administrator has selected a custom Site Icon. */
function fragments_wall_site_icon() {
    if ( ! has_site_icon() ) {
        echo '<link rel="icon" type="image/png" href="' . esc_url( get_theme_file_uri( '/assets/images/favicon-wall-christmas.png' ) ) . '">' . "\n";
    }
}
add_action( 'wp_head', 'fragments_wall_site_icon' );
function fragments_patterns() {
    register_block_pattern_category( 'fragments', array( 'label' => __( 'FragMENTS', 'fragments' ) ) );
}
add_action( 'init', 'fragments_patterns' );

/** Resolve real page URLs, including WordPress installations with plain permalinks. */
function fragments_page_url( $slug ) {
    $page = get_page_by_path( $slug );
    return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}
function fragments_project_pages() {
    return array( 'about' => 'Project', 'research' => 'Research', 'team' => 'Team',
        'open-science' => 'Open Science', 'news' => 'News', 'contact' => 'Contact' );
}
/** Create missing pages only. A two-pass setup resolves all navigation URLs. */
function fragments_create_pages() {
    $created = array();
    $errors = array();
    foreach ( fragments_project_pages() as $slug => $title ) {
        if ( get_page_by_path( $slug ) ) { continue; }
        $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish',
            'post_title' => $title, 'post_name' => $slug ), true );
        if ( is_wp_error( $id ) ) { $errors[] = $title; continue; }
        $created[ $slug ] = $id;
    }
    foreach ( $created as $slug => $id ) {
        ob_start();
        include get_theme_file_path( '/patterns/page-' . $slug . '.php' );
        $content = ob_get_clean();
        $result = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $content ) ), true );
        if ( is_wp_error( $result ) ) { $errors[] = $slug; }
    }
    update_option( 'fragments_setup_errors', $errors );
}
add_action( 'after_switch_theme', 'fragments_create_pages' );

/** Existing installations can add missing pages without switching themes. */
function fragments_setup_menu() {
    add_theme_page( 'FragMENTS setup', 'FragMENTS setup', 'edit_theme_options', 'fragments-setup', 'fragments_setup_screen' );
}
add_action( 'admin_menu', 'fragments_setup_menu' );
function fragments_setup_screen() {
    if ( ! current_user_can( 'edit_theme_options' ) ) { return; }
    echo '<div class="wrap"><h1>FragMENTS website setup</h1><p>Add the project subpages. Existing pages and their content are preserved.</p>';
    $errors = get_option( 'fragments_setup_errors', array() );
    if ( $errors ) { echo '<p>Some pages could not be created: ' . esc_html( implode( ', ', $errors ) ) . '.</p>'; }
    echo '<ul>';
    foreach ( fragments_project_pages() as $slug => $title ) {
        $page = get_page_by_path( $slug );
        echo '<li>' . esc_html( $title ) . ': ';
        if ( $page ) { echo '<a href="' . esc_url( get_edit_post_link( $page->ID ) ) . '">Edit existing page</a>'; }
        else { echo 'Not created'; }
        echo '</li>';
    }
    echo '</ul><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'fragments_create_pages' );
    echo '<input type="hidden" name="action" value="fragments_create_pages">';
    submit_button( 'Create missing pages' );
    echo '</form><p>To refresh an existing page, edit it and insert the corresponding FragMENTS page pattern. This is a manual choice; setup never replaces your text.</p></div>';
}
function fragments_setup_action() {
    if ( ! current_user_can( 'edit_theme_options' ) ) { wp_die( 'Not allowed.' ); }
    check_admin_referer( 'fragments_create_pages' );
    fragments_create_pages();
    wp_safe_redirect( admin_url( 'themes.php?page=fragments-setup' ) );
    exit;
}
add_action( 'admin_post_fragments_create_pages', 'fragments_setup_action' );

/** Preserve previous application links after merging the resource pages. */
function fragments_redirect_applications() {
    if ( is_page( 'applications' ) ) {
        wp_safe_redirect( fragments_page_url( 'open-science' ) . '#applications', 302 );
        exit;
    }
}
add_action( 'template_redirect', 'fragments_redirect_applications' );

/** Omit the retired section from pages saved before the pattern update. */
function fragments_remove_retired_principles( $content, $block ) {
    $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
    if ( is_page( 'open-science' ) && in_array( 'open-principles', $classes, true ) ) {
        return '';
    }
    return $content;
}
add_filter( 'render_block_core/group', 'fragments_remove_retired_principles', 10, 2 );

/** Update the approved introduction on previously saved Project pages. */
function fragments_seismic_intro( $content ) {
    if ( is_page( 'about' ) ) { $content = str_replace( "Historic masonry buildings are an integral part of Zagreb’s city centre. Assessing their seismic response requires understanding how cracks form, how parts of walls move and separate, and how these local mechanisms affect the stability of the building as a whole.", "Historic masonry buildings are an integral part of Zagreb’s city centre. Assessing their seismic response requires understanding how cracks develop, how walls interact, and how local failure mechanisms affect the stability of the building as a whole.", $content ); }
    if ( is_page( 'about' ) ) {
        return str_replace( "Historic masonry is a defining part of Zagreb's downtown — and one of the hardest structural types to assess. Damage develops through contact: blocks separating, sliding and rocking against each other, not through smooth, continuous deformation.", "Historic masonry buildings are an integral part of Zagreb’s city centre. Assessing their seismic response requires understanding how cracks develop, how walls interact, and how local failure mechanisms affect the stability of the building as a whole.", $content );
    }
    return $content;
}
add_filter( 'render_block_core/paragraph', 'fragments_seismic_intro' );

/** Remove the retired full-size collage link from previously saved Research pages. */
function fragments_remove_collage_download( $content ) {
    if ( is_page( 'research' ) && strpos( $content, 'Explore the photographs at full size' ) !== false ) {
        return '';
    }
    return $content;
}
add_filter( 'render_block_core/paragraph', 'fragments_remove_collage_download' );

/** Create the dedicated news category without mixing in default blog posts. */
function fragments_news_category_id() {
    $term = get_term_by( 'slug', 'fragments-news', 'category' );
    if ( $term ) { return (int) $term->term_id; }
    $result = wp_insert_term( 'FragMENTS News', 'category', array( 'slug' => 'fragments-news' ) );
    return is_wp_error( $result ) ? 0 : (int) $result['term_id'];
}
/** Theme updates do not fire after_switch_theme; add only the missing News page. */
function fragments_install_news_page() {
    if ( ! current_user_can( 'edit_theme_options' ) || get_option( 'fragments_news_installed' ) ) { return; }
    if ( ! fragments_news_category_id() ) { return; }
    if ( ! get_page_by_path( 'news' ) ) {
        ob_start();
        include get_theme_file_path( '/patterns/page-news.php' );
        $content = ob_get_clean();
        $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'news', 'post_title' => 'News', 'post_content' => wp_slash( $content ) ), true );
        if ( is_wp_error( $id ) || ! $id ) { return; }
    }
    update_option( 'fragments_news_installed', 1 );
}
add_action( 'admin_init', 'fragments_install_news_page' );
/** Include News in previously saved theme navigation, without duplicate links. */
function fragments_news_navigation( $block ) {
    if ( 'core/navigation' !== $block['blockName'] || strpos( $block['attrs']['className'] ?? '', 'site-nav' ) === false ) { return $block; }
    // Referenced custom menus remain under the editor's control.
    if ( ! empty( $block['attrs']['ref'] ) ) { return $block; }
    foreach ( $block['innerBlocks'] as $child ) {
        if ( strtolower( $child['attrs']['label'] ?? '' ) === 'news' ) { return $block; }
    }
    $item = array( 'blockName' => 'core/navigation-link', 'attrs' => array( 'label' => 'News', 'url' => fragments_page_url( 'news' ), 'kind' => 'custom' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
    $block['innerBlocks'][] = $item;
    $block['innerContent'][] = null;
    return $block;
}
add_filter( 'render_block_data', 'fragments_news_navigation' );

/** Display the confirmed project dates on existing saved Project pages. */
function fragments_project_dates( $content, $block ) {
    $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
    if ( is_page( 'about' ) && in_array( 'duration', $classes, true ) ) {
        return str_replace( 'planned project duration', '1 October 2026 –<br/>30 September 2029', $content );
    }
    return $content;
}
add_filter( 'render_block_core/paragraph', 'fragments_project_dates', 10, 2 );

/** Publish the supplied workshop announcement once; preserve subsequent editorial changes. */
function fragments_install_lmgc90_workshop() {
    if ( ! current_user_can( 'publish_posts' ) || get_option( 'fragments_lmgc90_workshop_installed' ) ) { return; }
    $existing = get_page_by_path( 'lmgc90-workshop-zagreb-2026', OBJECT, 'post' );
    if ( $existing ) {
        update_option( 'fragments_lmgc90_workshop_installed', (int) $existing->ID );
        return;
    }
    $category = fragments_news_category_id();
    if ( ! $category ) { return; }
    ob_start();
    include get_theme_file_path( '/patterns/workshop-lmgc90.php' );
    $content = ob_get_clean();
    $id = wp_insert_post( array(
        'post_type' => 'post', 'post_status' => 'publish',
        'post_name' => 'lmgc90-workshop-zagreb-2026',
        'post_title' => 'LMGC90 Workshop: Modelling masonry structures',
        'post_excerpt' => 'Join Frédéric Dubois in Zagreb on 2–4 December 2026 for three days of theory and guided practice in LMGC90, with a focus on contact mechanics and masonry modelling.',
        'post_content' => wp_slash( $content ),
        'post_category' => array( $category ),
        'comment_status' => 'closed', 'ping_status' => 'closed'
    ), true );
    if ( ! is_wp_error( $id ) && $id ) { update_option( 'fragments_lmgc90_workshop_installed', (int) $id ); }
}
add_action( 'admin_init', 'fragments_install_lmgc90_workshop', 20 );

/** Resolve the workshop post using this installation's permalink structure. */
function fragments_workshop_url() {
    $post = get_page_by_path( 'lmgc90-workshop-zagreb-2026', OBJECT, 'post' );
    return $post ? get_permalink( $post->ID ) : add_query_arg( 'name', 'lmgc90-workshop-zagreb-2026', home_url( '/' ) );
}
/** Add the training directory once, preserving existing Open Science content. */
function fragments_install_training_section() {
    if ( ! current_user_can( 'edit_pages' ) || get_option( 'fragments_training_added' ) ) { return; }
    $page = get_page_by_path( 'open-science' );
    if ( ! $page || ! current_user_can( 'edit_post', $page->ID ) ) { return; }
    if ( strpos( $page->post_content, 'id="training"' ) !== false ) {
        update_option( 'fragments_training_added', 1 );
        return;
    }
    ob_start();
    include get_theme_file_path( '/patterns/training.php' );
    $addition = ob_get_clean();
    $content = $page->post_content;
    $position = strrpos( $content, '</main>' );
    $content = false === $position ? $content . $addition : substr_replace( $content, $addition, $position, 0 );
    $result = wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $content ) ), true );
    if ( ! is_wp_error( $result ) && $result ) { update_option( 'fragments_training_added', 1 ); }
}
add_action( 'admin_init', 'fragments_install_training_section', 30 );

/** Add section illustrations to previously saved Open Science pages. */
function fragments_open_science_visuals( $content, $block ) {
    if ( ! is_page( 'open-science' ) || strpos( $content, 'open-visual' ) !== false ) { return $content; }
    $anchor = $block['attrs']['anchor'] ?? '';
    $visuals = array(
        'repositories' => array( 'workflow-parametric.svg', 'Parameters leading to a masonry block model', 'Scripts & workflows · From parameters to models' ),
        'applications' => array( 'workflow-model.png', 'Three-dimensional masonry building model', 'Research tools · Models and engineering applications' ),
        'resources' => array( 'workflow-fragility.svg', 'Schematic fragility curves, not project results', 'Sharing results · Data, publications and reproducible analysis' ),
        'training' => array( 'lmgc90-workshop-flyer.png', 'LMGC90 workshop flyer, Zagreb, 2–4 December 2026', 'Training & dissemination · LMGC90 workshop' ),
    );
    if ( ! isset( $visuals[$anchor] ) ) { return $content; }
    list( $file, $alt, $caption ) = $visuals[$anchor];
    $figure = '<figure class="wp-block-image open-visual open-visual-' . esc_attr( $anchor ) . '"><img src="' . esc_url( get_theme_file_uri( '/assets/images/' . $file ) ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async"/><figcaption>' . esc_html( $caption ) . '</figcaption></figure>';
    $position = strpos( $content, '</div>' );
    return false === $position ? $content : substr_replace( $content, $figure, $position, 0 );
}
add_filter( 'render_block_core/group', 'fragments_open_science_visuals', 10, 2 );

/** A compact latest-news feature for the project homepage. */
function fragments_latest_news() {
    $category = get_category_by_slug( 'fragments-news' );
    if ( ! $category ) { return ''; }
    $posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 2,
        'category' => $category->term_id, 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true ) );
    if ( ! $posts ) { return ''; }
    $cards = '';
    foreach ( $posts as $news ) {
    $url = get_permalink( $news );
    $title = get_the_title( $news );
    $image = get_the_post_thumbnail( $news->ID, 'medium', array( 'loading' => 'lazy' ) );
    if ( ! $image ) {
        $file = 'lmgc90-workshop-zagreb-2026' === $news->post_name ? 'lmgc90-workshop-flyer.png' : ( 'frederic-dubois-notre-dame-lecture-2026' === $news->post_name ? 'portrait-frederic-dubois.jpg' : 'workflow-model.png' );
        $image = '<img src="' . esc_url( get_theme_file_uri( '/assets/images/' . $file ) ) . '" alt="' . esc_attr( $title ) . '" loading="lazy" decoding="async">';
    }
    $excerpt = $news->post_excerpt ? $news->post_excerpt : wp_strip_all_tags( strip_shortcodes( $news->post_content ) );
    $cards .= '<article class="home-news-card"><a class="home-news-image" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $title ) . '">' . $image . '</a><div><p class="eyebrow"><time datetime="' . esc_attr( get_the_date( 'c', $news ) ) . '">' . esc_html( get_the_date( 'j F Y', $news ) ) . '</time></p><h3><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></h3><p>' . esc_html( wp_trim_words( $excerpt, 36 ) ) . '</p><a class="home-news-read" href="' . esc_url( $url ) . '">Read more <span aria-hidden="true">↗</span></a></div></article>';
    }
    return '<section class="home-news wrap" aria-labelledby="home-news-title"><div class="home-news-heading"><h2 id="home-news-title">Latest news</h2><a href="' . esc_url( fragments_page_url( 'news' ) ) . '">All news <span aria-hidden="true">↗</span></a></div><div class="home-news-grid">' . $cards . '</div></section>';
}
add_shortcode( 'fragments_latest_news', 'fragments_latest_news' );
/** Also support homepage blocks saved before this feature was introduced. */
function fragments_home_news_compat( $content, $block ) {
    if ( ! is_front_page() || ! in_array( 'home-page', preg_split( '/\s+/', $block['attrs']['className'] ?? '' ), true ) ) { return $content; }
    // Older patterns can leave this shortcode as raw text in block templates.
    $content = preg_replace( '/<p\b[^>]*>\s*\[fragments_latest_news\]\s*<\/p>/', '', $content );
    $content = str_replace( '[fragments_latest_news]', '', $content );
    if ( strpos( $content, 'home-news' ) !== false ) { return $content; }
    $position = strpos( $content, '</section>' );
    if ( false === $position ) { return $content; }
    return substr_replace( $content, fragments_latest_news(), $position + strlen( '</section>' ), 0 );
}
add_filter( 'render_block_core/group', 'fragments_home_news_compat', 10, 2 );

/** Show project and PI emails on saved contact pages and footer blocks. */
function fragments_contact_emails( $content, $block ) {
    $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
    if ( is_page( 'contact' ) && in_array( 'contact-details', $classes, true ) ) {
        if ( strpos( $content, 'mailto:fragments@grad.unizg.hr' ) === false ) {
            $position = strpos( $content, '<h3' );
            if ( false !== $position ) { $content = substr_replace( $content, '<div class="project-email-contact"><p class="eyebrow">Project enquiries</p><h2><a href="mailto:fragments@grad.unizg.hr">fragments@grad.unizg.hr</a></h2><p>For research enquiries, collaborations and information about FragMENTS.</p></div>', $position, 0 ); }
        }
        if ( strpos( $content, 'mailto:maja.banicek@grad.unizg.hr' ) === false ) {
            $position = strrpos( $content, '</div>' );
            if ( false !== $position ) { $content = substr_replace( $content, '<p class="pi-email"><a href="mailto:maja.banicek@grad.unizg.hr">maja.banicek@grad.unizg.hr</a></p>', $position, 0 ); }
        }
    }
    if ( in_array( 'footer-bottom', $classes, true ) && strpos( $content, 'mailto:fragments@grad.unizg.hr' ) === false ) {
        $position = strpos( $content, '</p>' );
        if ( false !== $position ) { $content = substr_replace( $content, '<p class="footer-email"><a href="mailto:fragments@grad.unizg.hr">fragments@grad.unizg.hr</a></p>', $position + 4, 0 ); }
    }
    return $content;
}
add_filter( 'render_block_core/group', 'fragments_contact_emails', 10, 2 );

/** Keep the full project title within the image hero on saved homepages. */
function fragments_home_project_title( $content, $block ) {
    if ( ! is_front_page() ) { return $content; }
    $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
    if ( in_array( 'home-project-title', $classes, true ) ) { return ''; }
    if ( in_array( 'hero-content', $classes, true ) ) {
        if ( strpos( $content, 'hero-project-title' ) === false ) {
            $content = preg_replace( '/<h1\b[^>]*>.*?<\/h1>/s', '<h1 class="wp-block-heading hero-project-title"><span>A Non-Smooth Discrete Element Framework</span> <span>for Seismic Fragility Assessment</span> <span>of Historic Masonry Buildings</span></h1>', $content, 1 );
        }
        $content = str_replace( '<p>Research into how masonry buildings respond to earthquakes, from the contact between blocks to the behaviour of an entire structure.</p>', '', $content );
    }
    return $content;
}
add_filter( 'render_block_core/group', 'fragments_home_project_title', 11, 2 );

/** Keep institutional wording consistent in previously saved page and footer blocks. */
function fragments_faculty_name( $content ) {
    return str_replace( 'Faculty of Civil Engineering, University of Zagreb', 'University of Zagreb | Faculty of Civil Engineering', $content );
}
add_filter( 'render_block', 'fragments_faculty_name', 20 );

/** Use the supplied flyer in the workshop's News listing when no featured image is set. */
function fragments_news_workshop_flyer( $content, $block, $instance ) {
    if ( ! is_page( 'news' ) || trim( $content ) !== '' ) { return $content; }
    $post = get_post( $instance->context['postId'] ?? 0 );
    if ( ! $post || 'post' !== $post->post_type || 'lmgc90-workshop-zagreb-2026' !== $post->post_name ) { return $content; }
    $image = '<img src="' . esc_url( get_theme_file_uri( '/assets/images/lmgc90-workshop-flyer.png' ) ) . '" alt="LMGC90 workshop flyer — Zagreb, 2–4 December 2026" width="1489" height="2105" loading="lazy" decoding="async">';
    if ( ! empty( $block['attrs']['isLink'] ) ) {
        $image = '<a href="' . esc_url( get_permalink( $post ) ) . '" aria-label="' . esc_attr( get_the_title( $post ) ) . '">' . $image . '</a>';
    }
    return '<figure class="wp-block-post-featured-image news-workshop-flyer">' . $image . '</figure>';
}
add_filter( 'render_block_core/post-featured-image', 'fragments_news_workshop_flyer', 10, 3 );




/** Publish the guest lecture once, preserving later editorial changes. */
function fragments_notre_dame_lecture_url() {
    $post = get_page_by_path( 'frederic-dubois-notre-dame-lecture-2026', OBJECT, 'post' );
    return $post ? get_permalink( $post ) : add_query_arg( 'name', 'frederic-dubois-notre-dame-lecture-2026', home_url( '/' ) );
}
function fragments_install_notre_dame_lecture() {
    if ( ! current_user_can( 'publish_posts' ) || get_option( 'fragments_notre_dame_lecture_installed' ) ) { return; }
    $existing = get_page_by_path( 'frederic-dubois-notre-dame-lecture-2026', OBJECT, 'post' );
    if ( $existing ) { update_option( 'fragments_notre_dame_lecture_installed', $existing->ID ); return; }
    $category = fragments_news_category_id();
    if ( ! $category ) { return; }
    ob_start(); include get_theme_file_path( '/patterns/lecture-notre-dame.php' ); $content = ob_get_clean();
    $id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish',
        'post_name' => 'frederic-dubois-notre-dame-lecture-2026',
        'post_title' => 'Post-Fire Structural Assessment of Notre-Dame de Paris',
        'post_excerpt' => 'Join Dr Frédéric Dubois on Wednesday, 2 December 2026, from 10:00 to 12:00 in the Great Council Hall, University of Zagreb | Faculty of Civil Engineering.',
        'post_content' => wp_slash( $content ), 'post_category' => array( $category ),
        'comment_status' => 'closed', 'ping_status' => 'closed' ), true );
    if ( ! is_wp_error( $id ) && $id ) { update_option( 'fragments_notre_dame_lecture_installed', $id ); }
}
add_action( 'admin_init', 'fragments_install_notre_dame_lecture', 40 );

/** Replace only the approved programme and timing blocks in the existing workshop. */
function fragments_revise_workshop_blocks( $blocks, $programme, $facts, $note ) {
    foreach ( $blocks as &$block ) {
        $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
        if ( ( $block['attrs']['anchor'] ?? '' ) === 'programme' ) { $block = $programme; continue; }
        if ( in_array( 'workshop-facts', $classes, true ) ) { $block = $facts; continue; }
        if ( ! empty( $block['innerBlocks'] ) ) {
            $block['innerBlocks'] = fragments_revise_workshop_blocks( $block['innerBlocks'], $programme, $facts, $note );
        }
        if ( in_array( 'workshop-poster', $classes, true ) && strpos( serialize_block( $block ), 'workshop-schedule-update' ) === false ) {
            $block['innerBlocks'][] = $note;
            array_splice( $block['innerContent'], max( 0, count( $block['innerContent'] ) - 1 ), 0, array( null ) );
        }
    }
    unset( $block );
    return $blocks;
}
function fragments_update_workshop_schedule() {
    if ( get_option( 'fragments_workshop_schedule_nov23' ) ) { return; }
    $post = get_page_by_path( 'lmgc90-workshop-zagreb-2026', OBJECT, 'post' );
    if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) { return; }
    $content = $post->post_content;
    // Only migrate the expected native block structure; preserve custom replacements.
    if ( strpos( $content, '"anchor":"programme"' ) === false || strpos( $content, 'workshop-facts' ) === false ) { return; }
    ob_start(); include get_theme_file_path( '/patterns/workshop-programme-updated.php' ); $programme = parse_blocks( trim( ob_get_clean() ) );
    ob_start(); include get_theme_file_path( '/patterns/workshop-facts-updated.php' ); $facts = parse_blocks( trim( ob_get_clean() ) );
    $note = parse_blocks( '<!-- wp:paragraph {"className":"workshop-schedule-update"} --><p class="workshop-schedule-update"><strong>Schedule update:</strong> the programme includes the Notre-Dame guest lecture on Wednesday at 10:00 and supersedes the programme on the original flyer. Friday ends at 17:00.</p><!-- /wp:paragraph -->' );
    $updated = fragments_revise_workshop_blocks( parse_blocks( $content ), $programme[0], $facts[0], $note[0] );
    $result = wp_update_post( array( 'ID' => $post->ID, 'post_content' => wp_slash( serialize_blocks( $updated ) ) ), true );
    if ( ! is_wp_error( $result ) && $result ) { update_option( 'fragments_workshop_schedule_nov23', 1 ); }
}
add_action( 'admin_init', 'fragments_update_workshop_schedule', 41 );

/** Portrait thumbnail for the lecture in News when no featured image is selected. */
function fragments_lecture_news_portrait( $content, $block, $instance ) {
    if ( ! is_page( 'news' ) || trim( $content ) !== '' ) { return $content; }
    $post = get_post( $instance->context['postId'] ?? 0 );
    if ( ! $post || 'frederic-dubois-notre-dame-lecture-2026' !== $post->post_name ) { return $content; }
    $image = '<img src="' . esc_url( get_theme_file_uri( '/assets/images/portrait-frederic-dubois.jpg' ) ) . '" alt="Frédéric Dubois" loading="lazy">';
    if ( ! empty( $block['attrs']['isLink'] ) ) { $image = '<a href="' . esc_url( get_permalink( $post ) ) . '">' . $image . '</a>'; }
    return '<figure class="wp-block-post-featured-image news-lecture-portrait">' . $image . '</figure>';
}
add_filter( 'render_block_core/post-featured-image', 'fragments_lecture_news_portrait', 11, 3 );

/** Remove the cancelled Wednesday welcome session from saved workshop posts. */
function fragments_workshop_no_welcome( $content, $block ) {
    if ( ! is_singular( 'post' ) || get_queried_object()->post_name !== 'lmgc90-workshop-zagreb-2026' ) { return $content; }
    $classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
    if ( in_array( 'workshop-session', $classes, true ) && strpos( $content, 'Welcome and course preparation' ) !== false ) { return ''; }
    if ( in_array( 'workshop-facts', $classes, true ) ) {
        $content = preg_replace( '/09:00–17:00 daily(?:<br\s*\/?>Guest lecture: Wednesday at 10:00)?/u', 'Wednesday: guest lecture at 10:00<br/>LMGC90 sessions 13:30–17:00<br/>Thursday &amp; Friday: 09:00–17:00', $content );
    }
    return $content;
}
add_filter( 'render_block_core/group', 'fragments_workshop_no_welcome', 12, 2 );

/** Link the lecture's closing information paragraph to the related workshop. */
function fragments_lecture_workshop_link( $content ) {
    if ( is_singular( 'post' ) && get_queried_object()->post_name === 'frederic-dubois-notre-dame-lecture-2026' && strpos( $content, 'For further information, contact' ) !== false && strpos( $content, 'mailto:fragments@grad.unizg.hr' ) !== false ) {
        return '<p>Explore the <a href="' . esc_url( fragments_workshop_url() ) . '">LMGC90 workshop and programme ↗</a>.</p>';
    }
    return $content;
}
add_filter( 'render_block_core/paragraph', 'fragments_lecture_workshop_link' );

/** Show the confirmed 10:00–12:00 event duration in saved content and news cards. */
function fragments_lecture_event_hours( $content ) {
    $content = str_replace( 'at 10:00 in the Great Council Hall', 'from 10:00 to 12:00 in the Great Council Hall', $content );
    $content = preg_replace( '/(guest lecture (?:at |on Wednesday at )|Guest lecture: Wednesday at )10:00(?![–\d])/u', '${1}10:00–12:00', $content );
    if ( is_singular( 'post' ) ) {
        $slug = get_queried_object()->post_name;
        if ( $slug === 'frederic-dubois-notre-dame-lecture-2026' || $slug === 'lmgc90-workshop-zagreb-2026' ) {
            $content = str_replace( array( '<br/>10:00</p>', '<br>10:00</p>', '<p class="session-time">10:00</p>' ), array( '<br/>10:00–12:00</p>', '<br>10:00–12:00</p>', '<p class="session-time">10:00–12:00</p>' ), $content );
            $content = str_replace( ' The remainder of the morning is reserved for this event.', '', $content );
        }
    }
    return $content;
}
add_filter( 'render_block', 'fragments_lecture_event_hours', 21 );

/** Omit the introductory action links from previously saved lecture posts. */
function fragments_lecture_remove_intro_links( $content, $block ) {
    if ( is_singular( 'post' ) && get_queried_object()->post_name === 'frederic-dubois-notre-dame-lecture-2026' && in_array( 'workshop-actions', preg_split( '/\s+/', $block['attrs']['className'] ?? '' ), true ) ) { return ''; }
    return $content;
}
add_filter( 'render_block_core/group', 'fragments_lecture_remove_intro_links', 12, 2 );

/** Apply the approved November 24 text to the existing posts, retaining IDs and media. */
function fragments_update_lecture_nov24() {
    $lecture = get_page_by_path( 'frederic-dubois-notre-dame-lecture-2026', OBJECT, 'post' );
    if ( $lecture && current_user_can( 'edit_post', $lecture->ID ) && ! get_option( 'fragments_lecture_text_nov24' ) ) {
        ob_start(); include get_theme_file_path( '/patterns/lecture-notre-dame.php' ); $content = ob_get_clean();
        // Keep all existing image URLs; the approved text update must not remove media.
        preg_match_all( '/<img\b[^>]*\bsrc=["\x27]([^"\x27]+)["\x27]/i', $lecture->post_content, $images );
        $preserved = true;
        foreach ( $images[1] as $src ) { if ( strpos( $content, $src ) === false ) { $preserved = false; break; } }
        if ( $preserved ) {
            wp_save_post_revision( $lecture->ID );
            $result = wp_update_post( array( 'ID' => $lecture->ID,
                'post_title' => 'Post-Fire Structural Assessment of Notre-Dame de Paris',
                'post_excerpt' => 'Guest lecture by Dr Frédéric Dubois on Wednesday, 2 December 2026, 10:00–12:00. The event includes the lecture, discussion and informal gathering. LMGC90 practical sessions begin at around 13:00.',
                'post_content' => wp_slash( $content ) ), true );
            if ( ! is_wp_error( $result ) && $result ) { update_option( 'fragments_lecture_text_nov24', 1 ); }
        }
    }
    $workshop = get_page_by_path( 'lmgc90-workshop-zagreb-2026', OBJECT, 'post' );
    if ( $workshop && current_user_can( 'edit_post', $workshop->ID ) && ! get_option( 'fragments_workshop_times_nov24' ) ) {
        if ( strpos( $workshop->post_content, '"anchor":"programme"' ) === false ) { return; }
        ob_start(); include get_theme_file_path( '/patterns/workshop-programme-updated.php' ); $programme = parse_blocks( trim( ob_get_clean() ) );
        ob_start(); include get_theme_file_path( '/patterns/workshop-facts-updated.php' ); $facts = parse_blocks( trim( ob_get_clean() ) );
        $note = parse_blocks( '<!-- wp:paragraph {"className":"workshop-schedule-update"} --><p class="workshop-schedule-update">The 10:00–12:00 event includes the guest lecture, discussion and informal gathering. Practical workshop sessions begin at around 13:00. The revised web programme supersedes the original flyer.</p><!-- /wp:paragraph -->' );
        $updated = fragments_revise_workshop_blocks( parse_blocks( $workshop->post_content ), $programme[0], $facts[0], $note[0] );
        wp_save_post_revision( $workshop->ID );
        $result = wp_update_post( array( 'ID' => $workshop->ID, 'post_content' => wp_slash( serialize_blocks( $updated ) ) ), true );
        if ( ! is_wp_error( $result ) && $result ) { update_option( 'fragments_workshop_times_nov24', 1 ); }
    }
}
add_action( 'admin_init', 'fragments_update_lecture_nov24', 50 );

/** Remove the two introductory schedule explanations from saved lecture posts. */
function fragments_lecture_remove_timing_paragraphs( $content ) {
    if ( ! is_singular( 'post' ) || get_queried_object()->post_name !== 'frederic-dubois-notre-dame-lecture-2026' ) { return $content; }
    $text = trim( wp_strip_all_tags( $content ) );
    if ( in_array( $text, array( 'The 10:00–12:00 time slot covers the entire event, including the lecture, discussion and informal gathering.', 'The lecture and accompanying gathering will replace the morning programme of the first day of the LMGC90 workshop. Practical workshop sessions will begin at around 13:00.' ), true ) ) { return ''; }
    return $content;
}
add_filter( 'render_block_core/paragraph', 'fragments_lecture_remove_timing_paragraphs', 12 );

/** Use the supplied Christmas wordmark in previously saved theme blocks. */
function fragments_christmas_wordmark( $content ) {
    return str_replace( '/assets/images/project-logo.png', '/assets/images/project-logo-christmas.png', $content );
}
add_filter( 'render_block', 'fragments_christmas_wordmark', 25 );
/** Apply the matching wall icon to WordPress-generated browser icon links. */
function fragments_christmas_site_icon( $url ) {
    return get_theme_file_uri( '/assets/images/favicon-wall-christmas.png' );
}
add_filter( 'get_site_icon_url', 'fragments_christmas_site_icon' );
