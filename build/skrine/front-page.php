<?php
/**
 * Skrine: generated from the design by wordpress-theme/build.js. The wording inside <main> is the page's content in WordPress.
 */
?><!DOCTYPE html>
<html lang="en">
<head>
  <base href="<?php echo esc_url( home_url( '/' ) ); ?>">
  <script>
  /* With <base> at the site root, "#section" links would point at the home page. Keep them on this page. */
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    var a = e.target.closest && e.target.closest("a[href^='#']");
    if (!a) return;
    e.preventDefault();
    var id = a.getAttribute("href").slice(1);
    if (!id) return;
    var t = document.getElementById(decodeURIComponent(id));
    if (t) { t.scrollIntoView({ behavior: "smooth", block: "start" }); history.pushState(null, "", location.pathname + location.search + "#" + id); }
  });
  </script>
<?php skrine_pretty_head(); /* clean addresses: inc/pretty-urls.php */ ?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/loader.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>" data-no-optimize="1">
  <noscript><style>.sk-loader { display: none; }</style></noscript>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Karla:wght@300;400;500;600;700&family=Merriweather:wght@300;400;700;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/style.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/home.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/deals-showcase.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/spotlight-options.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/themes.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/announcement.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/design.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/favicon-32.png">
  <link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/favicon-192.png">
  <link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/apple-touch-icon.png">
  <?php wp_head(); ?>
</head>
<body>

  <!-- loading screen: covers the page until the hero photo is ready (css/loader.css, js/loader.js) -->
  <!-- data-assets: how many style sheets and scripts the page loads (the sweep counts them as they finish) -->
  <div class="sk-loader" id="skLoader" aria-hidden="true" data-assets="<?php echo (int) ( 15 + skrine_data_count( array( 'alerts' => 2, 'publications' => 1, 'news' => 1, 'deals' => 0 ) ) ); ?>" data-hero="1">
    <!-- (Dec 2026) LiteSpeed Cache lazy-loaded the logo (a blank placeholder on the white screen) and deferred
         loader.js (so it started late): data-no-lazy / skip-lazy and data-no-optimize / data-no-defer keep both as they are -->
    <!-- <div class="sk-loader-mark"><img class="sk-loader-ghost" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"><img class="sk-loader-fill" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"></div> -->
    <div class="sk-loader-mark"><img class="sk-loader-ghost skip-lazy" data-no-lazy="1" loading="eager" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"><img class="sk-loader-fill skip-lazy" data-no-lazy="1" loading="eager" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"></div>
  </div>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/loader.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>" data-no-optimize="1" data-no-defer="1"></script>


  <?php skrine_header( '' ); ?>

  <main>
<?php skrine_page_content( 'home' ); ?>
  </main>

  <?php skrine_footer( '' ); ?>

  <!-- In the Spotlight: data + builder, loaded before main.js so its reveal / tilt / carousel set-up includes them -->
  <?php skrine_data( 'alerts', array( 'alerts-data.js', 'alerts-full-data.js' ) ); ?>
  <?php skrine_data( 'publications', array( 'publications-data.js' ) ); ?>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/topic-images.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/spotlight-options.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/main.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <?php skrine_data( 'news', array( 'news-data.js' ) ); ?>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/globe-land.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <?php skrine_data( 'deals' ); ?>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/home.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/deals-showcase.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/hero-immersive.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/announcement.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <?php wp_footer(); ?>
</body>
</html>
