<?php
/**
 * 2.38.0: Alerts → Card pictures.
 *
 * An alert card (home page, Alerts page, practice area / sector / profile Insights) shows the alert's own
 * Featured image if it has one. Otherwise its picture is picked by subject: words in the title, then its topic
 * or practice (inc/topic-map.php, from js/topic-images.js). Each subject has a stock photo in the theme.
 *
 * Here admins replace a subject's photo with pictures of their own, once, instead of editing every alert.
 * With several pictures for one subject, each alert always gets the same one (picked from its title), so
 * neighbouring cards on the same subject usually show different pictures.
 *
 * Stored in the option skrine_topic_pics: array( 'images/practice/<subject>.jpg' => array( attachment IDs ) ).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* every subject photo the picker can choose, with a readable name: path => name */
function skrine_topic_photo_list() {
	$paths = array();
	foreach ( skrine_topic_keywords() as $rule ) {
		$paths[ $rule[1] ] = true;
	}
	foreach ( skrine_topic_images() as $path ) {
		$paths[ $path ] = true;
	}
	$paths['images/practice/corporate.jpg'] = true; // the fallback
	$list = array();
	foreach ( array_keys( $paths ) as $path ) {
		$name = ucfirst( str_replace( '-', ' ', basename( $path, '.jpg' ) ) );
		$name = str_replace( array( ' and tmt', 'Telecommunications media and technology' ), array( ' and TMT', 'Telecommunications, media and technology' ), $name );
		$list[ $path ] = $name;
	}
	asort( $list );
	return $list;
}

/* the admins' pictures: path => array( full URLs ) (subjects with none are left out) */
function skrine_topic_pics() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	$saved = get_option( 'skrine_topic_pics', array() );
	if ( ! is_array( $saved ) ) {
		return $out;
	}
	foreach ( $saved as $path => $ids ) {
		$urls = array();
		foreach ( (array) $ids as $id ) {
			$u = wp_get_attachment_image_url( (int) $id, 'large' );
			if ( $u ) {
				$urls[] = skrine_abs_url( (string) $u );
			}
		}
		if ( $urls ) {
			$out[ $path ] = $urls;
		}
	}
	return $out;
}

/* the same choice as js/topic-images.js: hash of the title, one of the subject's pictures */
function skrine_topic_pick( $path, $title ) {
	$pics = skrine_topic_pics();
	if ( empty( $pics[ $path ] ) ) {
		return get_template_directory_uri() . '/' . $path;
	}
	$h = 0;
	$t = (string) $title;
	// same as the page script: h = (h * 31 + code) >>> 0, over UTF-16 code units
	$units = function_exists( 'mb_convert_encoding' ) ? unpack( 'n*', mb_convert_encoding( $t, 'UTF-16BE', 'UTF-8' ) ) : array_map( 'ord', str_split( $t ) );
	foreach ( (array) $units as $u ) {
		$h = ( $h * 31 + $u ) % 4294967296;
	}
	return $pics[ $path ][ $h % count( $pics[ $path ] ) ];
}

/* for the page scripts */
add_action( 'wp_head', function () {
	$pics = skrine_topic_pics();
	if ( ! $pics ) {
		return;
	}
	echo '<script>window.SKRINE_TOPIC_PICS = ' . wp_json_encode( (object) $pics, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 1 );

/* ---------- the settings screen ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=skrine_alert', 'Card pictures', 'Card pictures', 'edit_others_posts', 'skrine-card-pictures', 'skrine_topic_pics_page' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'skrine-card-pictures' ) ) {
		return;
	}
	wp_enqueue_media();
} );

function skrine_topic_pics_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$list = skrine_topic_photo_list();
	if ( isset( $_POST['skrine_topic_pics_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['skrine_topic_pics_nonce'] ) ), 'skrine_topic_pics' ) ) {
		$in    = isset( $_POST['pics'] ) && is_array( $_POST['pics'] ) ? wp_unslash( $_POST['pics'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$saved = array();
		foreach ( $list as $path => $name ) {
			$key = md5( $path );
			$ids = isset( $in[ $key ] ) ? array_filter( array_map( 'absint', explode( ',', (string) $in[ $key ] ) ) ) : array();
			if ( $ids ) {
				$saved[ $path ] = array_values( array_unique( $ids ) );
			}
		}
		update_option( 'skrine_topic_pics', $saved, false );
		if ( function_exists( 'skrine_bump_data' ) ) {
			skrine_bump_data();
		}
		echo '<div class="notice notice-success is-dismissible"><p>Card pictures saved. If a page still shows the old pictures, purge the LiteSpeed cache.</p></div>';
	}
	$saved = get_option( 'skrine_topic_pics', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$base  = get_template_directory_uri() . '/';
	?>
	<div class="wrap">
		<h1>Card pictures</h1>
		<p style="max-width:760px">Alert cards on the home page, the Alerts page and the practice area, sector and lawyer pages show a picture.
			An alert with its own <strong>Featured image</strong> always shows that. Every other alert gets a picture for its subject, chosen from words in its title, then its topic or practice area.
			Here you can replace each subject's standard picture with your own. Add several to a subject and the cards take turns, so alerts on the same subject don't all look the same.</p>
		<form method="post">
			<?php wp_nonce_field( 'skrine_topic_pics', 'skrine_topic_pics_nonce' ); ?>
			<table class="widefat striped" style="max-width:1100px">
				<thead><tr><th style="width:220px">Subject</th><th style="width:150px">Standard picture</th><th>Your pictures (used instead)</th></tr></thead>
				<tbody>
				<?php foreach ( $list as $path => $name ) :
					$ids = isset( $saved[ $path ] ) ? array_map( 'absint', (array) $saved[ $path ] ) : array();
					$key = md5( $path );
					?>
					<tr class="sk-tp-row">
						<td><strong><?php echo esc_html( $name ); ?></strong></td>
						<td><img src="<?php echo esc_url( $base . $path ); ?>" alt="" style="width:130px;height:78px;object-fit:cover;border-radius:4px;<?php echo $ids ? 'opacity:.35' : ''; ?>"></td>
						<td>
							<input type="hidden" name="pics[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
							<div class="sk-tp-thumbs" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px">
								<?php foreach ( $ids as $id ) :
									$u = wp_get_attachment_image_url( $id, 'thumbnail' );
									if ( $u ) : ?>
										<img src="<?php echo esc_url( $u ); ?>" alt="" style="width:78px;height:78px;object-fit:cover;border-radius:4px">
									<?php endif;
								endforeach; ?>
							</div>
							<button type="button" class="button sk-tp-choose"><?php echo $ids ? 'Change pictures' : 'Choose pictures'; ?></button>
							<button type="button" class="button-link sk-tp-clear" style="margin-left:8px;<?php echo $ids ? '' : 'display:none'; ?>">Use the standard picture</button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( 'Save card pictures' ); ?>
		</form>
	</div>
	<script>
	jQuery(function ($) {
		$('.sk-tp-row').each(function () {
			var row = $(this), input = row.find('input[type=hidden]'), thumbs = row.find('.sk-tp-thumbs'), std = row.find('td:eq(1) img');
			var show = function (items) {
				thumbs.empty();
				items.forEach(function (a) {
					var u = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
					thumbs.append($('<img alt="">').attr('src', u).css({ width: 78, height: 78, objectFit: 'cover', borderRadius: 4 }));
				});
				input.val(items.map(function (a) { return a.id; }).join(','));
				row.find('.sk-tp-choose').text(items.length ? 'Change pictures' : 'Choose pictures');
				row.find('.sk-tp-clear').toggle(items.length > 0);
				std.css('opacity', items.length ? 0.35 : 1);
			};
			row.find('.sk-tp-choose').on('click', function () {
				var frame = wp.media({ title: 'Pictures for ' + row.find('td:first strong').text(), button: { text: 'Use these pictures' }, library: { type: 'image' }, multiple: 'add' });
				frame.on('open', function () {
					var sel = frame.state().get('selection');
					(input.val() ? input.val().split(',') : []).forEach(function (id) { var a = wp.media.attachment(id); a.fetch(); sel.add(a); });
				});
				frame.on('select', function () { show(frame.state().get('selection').toJSON()); });
				frame.open();
			});
			row.find('.sk-tp-clear').on('click', function () { show([]); });
		});
	});
	</script>
	<?php
}
