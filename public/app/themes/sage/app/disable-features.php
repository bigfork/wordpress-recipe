<?php

declare(strict_types=1);

/**
 * Disable x-powered-by header
 */
add_filter('acorn/powered_by', '__return_false');

/**
 * Disable Wordpress forcing typographic quotes etc
 */
add_action('init', function () {
    remove_filter('the_content', 'wptexturize');
    remove_filter('acf_the_content', 'wptexturize');
});

/**
 * Disable author templates
 */
add_action('template_redirect', function () {
    if (is_author()) {
        wp_redirect(get_home_url(), 301);
        exit();
    }
});

/**
 * Disable featured image for pages
 */
add_action('init', fn() =>remove_post_type_support('page', 'thumbnail'));

/**
 * Disable the Customizer - nobody gets the cap, so core hides every link and blocks customize.php
 */
add_filter(
    'map_meta_cap',
    fn(array $caps, string $cap) => $cap === 'customize' ? ['do_not_allow'] : $caps,
    10,
    2,
);

/**
 * Disable the Design (site editor) and Fonts (font library) screens
 */
add_action('admin_menu', function (): void {
    remove_submenu_page('themes.php', 'site-editor.php');
    remove_submenu_page('themes.php', 'font-library.php');
});

add_action('admin_init', function (): void {
    global $pagenow;

    if (in_array($pagenow, ['site-editor.php', 'font-library.php'], true)) {
        wp_safe_redirect(admin_url());
        exit;
    }
});

/**
 * Disable emojis
 */
add_action('init', function () {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter(
        'tiny_mce_plugins',
        fn($plugins) => is_array($plugins)
            ? array_diff($plugins, ['wpemoji'])
            : [],
    );
    add_filter(
        'wp_resource_hints',
        function ($urls, $relation_type) {
            if ('dns-prefetch' == $relation_type) {
                /** This filter is documented in wp-includes/formatting.php */
                $emoji_svg_url = apply_filters(
                    'emoji_svg_url',
                    'https://s.w.org/images/core/emoji/2/svg/',
                );

                $urls = array_diff($urls, [$emoji_svg_url]);
            }

            return $urls;
        },
        10,
        2,
    );
});

add_action('wp_footer', fn () => wp_dequeue_style('core-block-supports'));

// Disable support for comments and trackbacks in post types
add_action('admin_init', function () {
    $post_types = get_post_types();
    foreach ($post_types as $post_type) {
        if (post_type_supports($post_type, 'comments')) {
            remove_post_type_support($post_type, 'comments');
            remove_post_type_support($post_type, 'trackbacks');
        }
    }
});

// Close comments on the front-end
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_filter('comments_array', fn($comments) => [], 10, 2);

// Remove comments page in menu
add_action('admin_menu', fn() => remove_menu_page('edit-comments.php'));

// Redirect any user trying to access comments page
add_action('admin_init', function () {
    global $pagenow;
    if ($pagenow == 'edit-comments.php') {
        wp_redirect(admin_url());
        exit();
    }
});

// Remove comments metabox from dashboard
add_action(
    'admin_init',
    fn() => remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal'),
);

// Remove comments links from admin bar
add_action('init', function () {
    if (is_admin_bar_showing()) {
        remove_action('admin_bar_menu', 'wp_admin_bar_comments_menu', 60);
    }
});

add_action('wp_before_admin_bar_render', function () {
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('comments');
});

// Remove Meta Generator: <meta name="generator" content="WordPress x.x" />
// and <meta name="generator" content="WooCommerce x.x.x" />
remove_action('wp_head', 'wp_generator');

// Remove the EditURI/RSD
// Like: <link rel="EditURI" type="application/rsd+xml" title="RSD" href="http://localhost/wp/xmlrpc.php?rsd" />
remove_action('wp_head', 'rsd_link');

// Remove it if you don't know what is Windows Live Writer
// <link rel="wlwmanifest" type="application/wlwmanifest+xml" href="http://localhost/wp/wp-includes/wlwmanifest.xml" />
remove_action('wp_head', 'wlwmanifest_link');

// Remove page/post's short links
// Like: <link rel='shortlink' href='http://localhost/wp/?p=5' />
remove_action('wp_head', 'wp_shortlink_wp_head');

// Remove page/post's short links in HTTP header
remove_action('template_redirect', 'wp_shortlink_header', 11);

// Remove feed links
// Like: <link rel="alternate" type="application/rss+xml" title="WP Site &raquo; Feed" href="http://localhost/wp/feed/" />
remove_action('wp_head', 'feed_links', 2);

// Remove comment feeds
// Like: <link rel="alternate" type="application/rss+xml" title="WP Site &raquo; Comments Feed" href="http://localhost/wp/comments/feed/" />
remove_action('wp_head', 'feed_links_extra', 3);

// Disable REST API link tag
remove_action('wp_head', 'rest_output_link_wp_head', 10);

// Disable oEmbed Discovery Links
remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);

// Disable REST API link in HTTP headers
remove_action('template_redirect', 'rest_output_link_header', 11, 0);

// Disable the /random/ URL endpoint
add_filter('wp_enable_random_content_redirect', '__return_false');
