<?php
/**
 * A list in the Customizer: add, remove and drag to reorder items, each with its own fields
 * (text, long text, link, choice, or an image from the Media Library). Saved as JSON.
 * The editing is done by admin/home-customizer.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Skrine_Customize_List_Control extends WP_Customize_Control {
	public $type        = 'skrine_list';
	public $schema      = array();
	public $title_field = '';

	public function to_json() {
		parent::to_json();
		$this->json['schema']     = $this->schema;
		$this->json['titleField'] = $this->title_field;
		$this->json['base']       = home_url( '/' );
	}

	public function render_content() {
		?>
		<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<?php if ( $this->description ) : ?>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		<?php endif; ?>
		<input type="hidden" class="sk-list-value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
		<ol class="sk-list"></ol>
		<button type="button" class="button sk-list-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> Add</button>
		<?php
	}
}

/**
 * A photo's focal point in the Customizer: shows the photo chosen in another (image) setting, and a
 * click on it sets the point that must stay in view where the design crops it ("x% y%", saved as text;
 * empty = the middle). Previews show the photo in the shapes it is cropped to on the page.
 * The editing is done by admin/home-customizer.js.
 *   image_setting  the id of the image setting it follows
 *   fallback       the design's own photo, shown while that setting is empty
 *   shapes         [ [ width, height, preview width, caption ], … ]
 */
if ( ! class_exists( 'Skrine_Customize_Focus_Control' ) ) {
	class Skrine_Customize_Focus_Control extends WP_Customize_Control {
		public $type          = 'skrine_focus';
		public $image_setting = '';
		public $fallback      = '';
		public $shapes        = array();

		public function to_json() {
			parent::to_json();
			$this->json['imageSetting'] = $this->image_setting;
			$this->json['fallback']     = $this->fallback;
			$this->json['shapes']       = $this->shapes;
			$this->json['base']         = home_url( '/' );
		}

		public function render_content() {
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<input type="hidden" class="sk-focus-value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
			<div class="sk-focus"></div>
			<?php
		}
	}
}
