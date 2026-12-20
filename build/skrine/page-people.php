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

  <!-- (2.41.7) loading screen on every page (css/loader.css, js/loader.js) -->
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/loader.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>" data-no-optimize="1">
  <noscript><style>.sk-loader { display: none; }</style></noscript>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Karla:wght@300;400;500;600;700&family=Merriweather:wght@300;400;700;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/style.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/people.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/people-d1.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/people-mobile-cards.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() ); ?>/css/themes.css?v=<?php echo esc_attr( SKRINE_VERSION ); ?>">
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/design.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/favicon-32.png">
  <link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/favicon-192.png">
  <link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( get_template_directory_uri() ); ?>/images/apple-touch-icon.png">
  <?php wp_head(); ?>
</head>
<body class="page-people page-inner">

  <!-- (2.41.7) loading screen: a plain cover while the page loads; on a slow connection the red logo sweeps in
       at the pace the page loads (css/loader.css, js/loader.js) -->
  <div class="sk-loader" id="skLoader" aria-hidden="true">
    <div class="sk-loader-mark"><img class="sk-loader-ghost skip-lazy" data-no-lazy="1" loading="eager" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"><img class="sk-loader-fill skip-lazy" data-no-lazy="1" loading="eager" src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/skrine-logo-2.png" alt="" width="1250" height="160"></div>
  </div>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/loader.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>" data-no-optimize="1" data-no-defer="1"></script>

  <?php skrine_header( 'is-scrolled' ); ?>

  <main class="people-page people-page--d1 page-main" data-cards="flip">
<?php skrine_page_content( 'people' ); ?>
  </main>

  <!-- ============ PERSON MODAL ============ -->
  <dialog class="person-modal" id="personModal" aria-labelledby="pmName">
    <div class="pm-card" tabindex="-1" autofocus>
      <button type="button" class="pm-close" data-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
      <p class="pm-role" id="pmRole"></p>
      <h2 class="pm-name" id="pmName"></h2>
      <div class="pm-body" id="pmBody"></div>
      <!-- (2.41.4) no previous / next ("2 / 19") in the pop-up
      <footer class="pm-footer">
        <div class="pm-nav">
          <button type="button" id="pmPrev" aria-label="Previous person"><i class="fa-solid fa-chevron-left"></i></button>
          <span id="pmCount"></span>
          <button type="button" id="pmNext" aria-label="Next person"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
      </footer> -->
    </div>
  </dialog>

  <!-- review aid: this page's layouts; the site-wide design pill comes from js/design.js -->
  <!-- review aid (hidden: Layout 1 chosen as the People page; Layout 2 is people-fade.html).
       To bring the switch back, remove this comment wrapper.
  <nav class="layout-switch" aria-label="People page layout">
    <span class="layout-switch-label">Layout</span>
    <a href="people.html">1</a>
    <a href="people-fade.html">2</a>
  </nav>
  -->

  <?php skrine_footer( '' ); ?>

  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/main.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <?php skrine_data( 'people', array( 'people-data.js' ) ); ?>
  <?php skrine_data( 'profiles', array( 'profiles-data.js' ) ); ?>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/people.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>
  <script src="<?php echo esc_url( get_template_directory_uri() ); ?>/js/people-mobile-cards.js?v=<?php echo esc_attr( SKRINE_VERSION ); ?>"></script>   <!-- partner practice areas on phones: tap opens a sheet -->
  <?php wp_footer(); ?>
</body>
</html>
