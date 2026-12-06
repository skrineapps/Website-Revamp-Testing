<?php
/**
 * Editable page wording.
 * Each design page keeps its header, footer and scripts in the theme; everything inside <main>
 * is the WordPress page's own content (Pages → Edit), one "Custom HTML" block per section.
 * An empty page shows the design's original wording from /content/<slug>.html.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* pages built by the theme and edited in the Customizer, not in the block editor
   (inc/home-settings.php, inc/story-settings.php, inc/china-desk-settings.php): their page content is not used */
function skrine_customizer_pages() {
	// return array( 'home', 'our-story' );
	// return array( 'home', 'our-story', 'china-desk', 'india-desk' );
	// (+ Professional Development: inc/pd-settings.php, now inc/life-pages.php)
	// return array( 'home', 'our-story', 'china-desk', 'india-desk', 'professional-development' );
	// (+ Careers: inc/careers-settings.php)
	// return array( 'home', 'our-story', 'china-desk', 'india-desk', 'professional-development', 'careers' );
	// (+ Skrine Dragons: inc/life-pages.php)
	// return array( 'home', 'our-story', 'china-desk', 'india-desk', 'professional-development', 'careers', 'skrine-dragons' );
	// (+ Sports & Social: inc/life-pages.php)
	// (+ Contact Us: inc/contact-settings.php)
	return array( 'home', 'our-story', 'china-desk', 'india-desk', 'professional-development', 'careers', 'skrine-dragons', 'sports-social', 'social-responsibility', 'skrine-awards', 'contact' );
}

function skrine_page_post( $slug ) {
	if ( $slug === 'home' ) {
		$id = (int) get_option( 'page_on_front' );
		return $id ? get_post( $id ) : null;
	}
	$q = get_queried_object();
	if ( $q instanceof WP_Post && $q->post_name === $slug ) {
		return $q;
	}
	return get_page_by_path( $slug );
}

function skrine_page_content( $slug ) {
	$post = skrine_page_post( $slug );

	// // a page rebuilt with Elementor shows Elementor's layout instead
	// if ( $post && class_exists( '\Elementor\Plugin' ) && get_post_meta( $post->ID, '_elementor_edit_mode', true ) === 'builder' ) {
	// 	if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	// 		while ( have_posts() ) {
	// 			the_post();
	// 			the_content();
	// 		}
	// 		return;
	// 	}
	// 	echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput
	// 	return;
	// }
	// (removed: on a copy of the old site every page was built with Elementor, so the design pages showed the old
	// site's empty Elementor layouts. A page still marked as an Elementor page shows the design's wording instead;
	// Skrine → Import clears the mark.)
	$old_elementor = $post && get_post_meta( $post->ID, '_elementor_edit_mode', true ) === 'builder';

	// the home page is built by the theme and filled from Appearance → Customize → Home page
	// $html = ( $post && 'home' !== $slug ) ? $post->post_content : '';
	// and Our Story likewise: only its values are edited, in Appearance → Customize → Our Story
	// $html = ( $post && ! in_array( $slug, skrine_customizer_pages(), true ) ) ? $post->post_content : '';
	// (an old Elementor page's content is the old site's: not used)
	$html = ( $post && ! $old_elementor && ! in_array( $slug, skrine_customizer_pages(), true ) ) ? $post->post_content : '';
	if ( trim( $html ) === '' ) {
		$file = get_template_directory() . '/content/' . $slug . '.html';
		$html = file_exists( $file ) ? file_get_contents( $file ) : '';
	}
	// (2.17.1: the "Page wording" preview puts the unsaved words in here, inc/page-wording.php)
	$html = apply_filters( 'skrine_page_html', $html, $post, $slug );
	if ( has_blocks( $html ) ) {
		$html = do_blocks( $html );
	}
	// a theme shortcode inside a data-… attribute (the Contact form's data-done="[skrine_contact_done]", its thank-you
	// message): filled in here, as WordPress leaves shortcodes in some attributes as they are (the page showed
	// "[skrine_contact_done]" after sending). The shortcode returns the text already escaped for an attribute.
	$html = preg_replace_callback( '/(\sdata-[a-z0-9-]+=")(\[skrine_[a-z0-9_]+\])(")/i', function ( $m ) {
		return $m[1] . do_shortcode( $m[2] ) . $m[3];
	}, $html );
	echo do_shortcode( $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- editor content
}

/* the block editor: say what the page is, and that the design supplies header and footer */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || $screen->base !== 'post' || $screen->post_type !== 'page' ) {
		return;
	}
	global $post;
	if ( ! $post ) {
		return;
	}
	$slug = (int) get_option( 'page_on_front' ) === $post->ID ? 'home' : $post->post_name;
	// if ( 'home' === $slug || ! file_exists( get_template_directory() . '/content/' . $slug . '.html' ) ) {
	if ( in_array( $slug, skrine_customizer_pages(), true ) || ! file_exists( get_template_directory() . '/content/' . $slug . '.html' ) ) {
		return;
	}
	// (2.17.0: the wording is edited in the "Page wording" box (inc/page-wording.php); this note is for the HTML blocks,
	// which only administrators open now, with "Advanced: edit the HTML")
	if ( function_exists( 'skrine_pw_html_mode' ) && ! skrine_pw_html_mode() ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>Skrine design page.</strong> Each block is one section of the page: edit the wording inside it (the menu is in Appearance → Menus, the footer in Appearance → Customize). '
		. 'Lists such as alerts, news and people are filled in automatically from their own sections in the admin menu.</p></div>';
} );
