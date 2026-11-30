<?php
/**
 * A slide's button (Slide info → Button): its values checked, saved with the
 * slide, its fields in the window.
 *
 * @package WP_Swiper
 */

class Test_WP_Swiper_Button extends WP_Swiper_TestCase {

	private function as_role( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	public function test_nothing_sent_is_the_defaults() {
		$this->assertSame( WP_Swiper_Settings::button_defaults(), WP_Swiper_Settings::sanitize_button( '' ) );
		$this->assertSame( WP_Swiper_Settings::button_defaults(), WP_Swiper_Settings::sanitize_button( 'not json' ) );
		$this->assertSame( WP_Swiper_Settings::button_defaults(), WP_Swiper_Settings::sanitize_button( array( 'unknown' => 'x' ) ) );
		// No switch: a new button has no text, so it does not show.
		$this->assertArrayNotHasKey( 'on', WP_Swiper_Settings::button_defaults() );
		$this->assertSame( '', WP_Swiper_Settings::button_defaults()['text'] );
	}

	public function test_a_button_shows_with_a_text_or_an_icon() {
		$image = $this->image( 64, 64 );
		$this->assertFalse( WP_Swiper_Settings::button_shown( array() ) );
		$this->assertFalse( WP_Swiper_Settings::button_shown( WP_Swiper_Settings::button_defaults() ) );
		// A link alone, or an icon type without its icon: nothing to show.
		$this->assertFalse( WP_Swiper_Settings::button_shown( array( 'url' => '/meny/', 'icon_type' => 'icon' ) ) );
		$this->assertFalse( WP_Swiper_Settings::button_shown( array( 'text' => '   ' ) ) );
		$this->assertTrue( WP_Swiper_Settings::button_shown( array( 'text' => 'Se meny' ) ) );
		$this->assertTrue( WP_Swiper_Settings::button_shown( array( 'icon_type' => 'icon', 'icon_svg' => '448 512|M0 0z' ) ) );
		$this->assertTrue( WP_Swiper_Settings::button_shown( array( 'icon_type' => 'image', 'icon_image' => $image ) ) );
		// An icon kept while its type is None: not shown.
		$this->assertFalse( WP_Swiper_Settings::button_shown( array( 'icon_type' => 'none', 'icon_svg' => '448 512|M0 0z' ) ) );
	}

	public function test_the_menu_has_a_button_page() {
		$this->as_role( 'administrator' );
		$this->assertSame( 'Button', WP_Swiper_Settings::pages()['button'][0] );
		ob_start();
		WP_Swiper_Admin::render_settings_box( get_post( $this->slider( $this->slides( 1 ) ) ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'data-page="button" aria-controls="wp-swiper-page-button"', $html );
		$this->assertSame( 1, preg_match( '#<fieldset class="wp-swiper-settings__section wp-swiper-page" id="wp-swiper-page-button" data-page="button" data-section="layout" hidden><legend>Button</legend>#', $html ) );
		// After Description in the menu.
		$this->assertGreaterThan( strpos( $html, 'data-page="description" aria-controls' ), strpos( $html, 'data-page="button" aria-controls' ) );
		// Its fields: where the buttons sit and when they show.
		$page = substr( $html, strpos( $html, 'id="wp-swiper-page-button"' ) );
		$page = substr( $page, 0, strpos( $page, '</fieldset>' ) );
		$this->assertStringContainsString( 'name="wp_swiper_settings[button_position]"', $page );
		$this->assertStringContainsString( 'name="wp_swiper_settings[button_show]"', $page );
	}

	public function test_placement_settings_are_the_slide_effects() {
		$fields = WP_Swiper_Settings::fields();
		foreach ( array( 'button_position', 'button_show' ) as $key ) {
			$this->assertSame( 'button', $fields[ $key ]['panel'], $key );
			$this->assertSame( array( 'slide' ), $fields[ $key ]['effects'], $key );
			$this->assertSame( 'select', $fields[ $key ]['type'], $key );
		}
		// In a row with the caption, or one of the nine places; per device.
		$this->assertSame( array( 'caption', 'top-left', 'top', 'top-right', 'left', 'center', 'right', 'bottom-left', 'bottom', 'bottom-right' ), array_keys( $fields['button_position']['choices'] ) );
		$this->assertTrue( $fields['button_position']['responsive'] );
		$this->assertSame( 'bottom-left', $fields['button_position']['default'] );
		// Static or on hover.
		$this->assertSame( array( 'always', 'hover' ), array_keys( $fields['button_show']['choices'] ) );
		$this->assertSame( 'always', $fields['button_show']['default'] );

		// Saved, a wrong value back to the default.
		$clean = WP_Swiper_Settings::sanitize( array( 'effect' => 'slide', 'button_position' => 'caption', 'button_position_mobile' => 'top', 'button_show' => 'hover' ) );
		$this->assertSame( 'caption', $clean['button_position'] );
		$this->assertSame( 'top', $clean['button_position_mobile'] );
		$this->assertSame( 'hover', $clean['button_show'] );
		$clean = WP_Swiper_Settings::sanitize( array( 'effect' => 'slide', 'button_position' => 'nowhere', 'button_show' => 'blink' ) );
		$this->assertSame( 'bottom-left', $clean['button_position'] );
		$this->assertSame( 'always', $clean['button_show'] );
	}

	public function test_good_values_are_kept() {
		$image = $this->image( 64, 64 );
		$sent  = array(
			'text'             => 'Se meny',
			'url'              => 'https://example.com/meny/',
			'new_tab'          => true,
			'style'            => 'bordered',
			'shape'            => 'round',
			'size'             => 'large',
			'size_tablet'      => 'small',
			'size_mobile'      => '',
			'color'            => 'rgba(232,75,58,0.5)',
			'text_color'       => '#24201d',
			'icon_type'        => 'icon',
			'icon'             => 'solid/arrow-right',
			'icon_svg'         => '448 512|M438.6 278.6c12.5-12.5 12.5-32.8 0-45.3z',
			'icon_image'       => $image,
			'icon_tint'        => true,
			'icon_position'    => 'left',
			'icon_size'        => 20,
			'icon_size_tablet' => 18,
			'icon_size_mobile' => '',
			'icon_gap'         => 0,
			'icon_gap_tablet'  => '',
			'icon_gap_mobile'  => 4,
		);
		$this->assertSame( $sent, WP_Swiper_Settings::sanitize_button( wp_json_encode( $sent ) ) );
	}

	public function test_wrong_values_take_their_defaults() {
		$clean = WP_Swiper_Settings::sanitize_button(
			array(
				'text'          => '<script>x()</script>Go',
				'url'           => 'javascript:alert(1)',
				'style'         => 'glow',
				'shape'         => array( 'round' ),
				'size'          => 'huge',
				'size_tablet'   => 'huge',
				'color'         => 'red; background:url(x)',
				'icon_type'     => 'emoji',
				'icon'          => '../../etc/passwd',
				'icon_svg'      => '448 512|M0 0"/><script>x()</script>',
				'icon_image'    => 999999,
				'icon_position' => 'top',
				'icon_size'     => 5000,
				'icon_gap'      => -20,
				'icon_gap_mobile' => 'abc',
			)
		);
		$this->assertSame( 'Go', $clean['text'] );
		$this->assertSame( '', $clean['url'] );
		$this->assertSame( 'filled', $clean['style'] );
		$this->assertSame( 'square', $clean['shape'] );
		$this->assertSame( 'default', $clean['size'] );
		$this->assertSame( '', $clean['size_tablet'] );
		$this->assertSame( '#2271b1', $clean['color'] );
		$this->assertSame( 'none', $clean['icon_type'] );
		$this->assertSame( '', $clean['icon'] );
		$this->assertSame( '', $clean['icon_svg'] );
		$this->assertSame( 0, $clean['icon_image'] );
		$this->assertSame( 'right', $clean['icon_position'] );
		// Sizes kept in their ranges.
		$this->assertSame( 200, $clean['icon_size'] );
		$this->assertSame( 0, $clean['icon_gap'] );
		$this->assertSame( '', $clean['icon_gap_mobile'] );
	}

	public function test_links_a_button_takes() {
		foreach ( array( '/contact/', '#form', 'mailto:post@example.com', 'tel:+4741141407', 'https://example.com' ) as $url ) {
			$this->assertNotSame( '', WP_Swiper_Settings::sanitize_button( array( 'url' => $url ) )['url'], $url );
		}
		$this->assertSame( '', WP_Swiper_Settings::sanitize_button( array( 'url' => 'data:text/html,x' ) )['url'] );
	}

	public function test_an_icon_is_a_path_only() {
		$this->assertSame( array( 448, 512, 'M0 0h10v10z' ), WP_Swiper_Settings::parse_button_icon( '448 512|M0 0h10v10z' ) );
		$this->assertNull( WP_Swiper_Settings::parse_button_icon( '0 512|M0 0z' ) );
		$this->assertNull( WP_Swiper_Settings::parse_button_icon( '448 512|<path/>' ) );
		$this->assertNull( WP_Swiper_Settings::parse_button_icon( 'M0 0z' ) );
	}

	public function test_posted_slides_keep_their_buttons() {
		$image = $this->image();
		$video = $this->video();
		$_POST = array(
			'wp_swiper_slides' => array(
				'id'     => array( $image, $video, $image ),
				'button' => array( wp_json_encode( array( 'text' => 'Hovedmeny', 'url' => '/hovedmeny/' ) ), wp_json_encode( array( 'text' => 'Play' ) ), '' ),
			),
		);
		$slides = WP_Swiper_Admin::posted_slides();
		$this->assertSame( 'Hovedmeny', $slides[0]['button']['text'] );
		$this->assertSame( '/hovedmeny/', $slides[0]['button']['url'] );
		// A video slide keeps its button (its own link, not the slide's).
		$this->assertSame( 'Play', $slides[1]['button']['text'] );
		// None sent: none.
		$this->assertSame( array(), $slides[2]['button'] );
	}

	public function test_the_window_has_the_button_blocks_and_the_slide_its_value() {
		$this->as_role( 'administrator' );
		$slides = $this->slides( 2 );
		$slides[0]['button'] = array( 'text' => 'Se meny' );
		ob_start();
		WP_Swiper_Admin::render_slides_box( get_post( $this->slider( $slides ) ) );
		$html = ob_get_clean();

		// Content, Button style and Icon in the Button tab's panel; no Show on.
		$panel = substr( $html, strpos( $html, 'id="wp-swiper-modal-panel-button"' ) );
		$panel = substr( $panel, 0, strpos( $panel, 'class="wp-swiper-modal__foot"' ) );
		foreach ( array( 'Content', 'Button style', 'Icon' ) as $title ) {
			$this->assertStringContainsString( '<h4 class="wp-swiper-button-card__title">' . $title . '</h4>', $panel );
		}
		$this->assertStringNotContainsString( 'Show on', $panel );
		// No switch of its own.
		$this->assertStringNotContainsString( 'data-button="on"', $panel );
		foreach ( array( 'text', 'url', 'new_tab', 'icon_tint' ) as $key ) {
			$this->assertStringContainsString( 'data-button="' . $key . '"', $panel, $key );
		}
		foreach ( array( 'style', 'shape', 'icon_type', 'icon_position' ) as $key ) {
			$this->assertStringContainsString( 'data-button-choice="' . $key . '"', $panel, $key );
		}
		// Background and Corners: tiles with a drawing (as WP Banner's); Type and Position: pressed buttons.
		foreach ( array( 'filled', 'bordered', 'underline', 'square', 'rounded', 'round' ) as $value ) {
			$this->assertStringContainsString( 'wp-swiper-button-choice__sample--' . $value . '"', $panel, $value );
		}
		$this->assertSame( 1, preg_match( '#class="wp-swiper-button-choices"[^>]*data-button-choice="style"#', $panel ) );
		$this->assertSame( 1, preg_match( '#class="wp-swiper-button-choices"[^>]*data-button-choice="shape"#', $panel ) );
		$this->assertSame( 1, preg_match( '#class="wp-swiper-segmented"[^>]*data-button-choice="icon_type"#', $panel ) );
		$this->assertSame( 1, preg_match( '#class="wp-swiper-segmented"[^>]*data-button-choice="icon_position"#', $panel ) );
		foreach ( array( 'size', 'icon_size', 'icon_gap' ) as $key ) {
			$this->assertStringContainsString( 'data-button-devices="' . $key . '"', $panel, $key );
		}
		$this->assertStringContainsString( 'data-button-color="color"', $panel );
		$this->assertStringContainsString( 'data-button-color="text_color"', $panel );

		// Each slide its hidden value: the first one's button, the second none; its mark.
		$this->assertSame( 3, preg_match_all( '#<input type="hidden" name="wp_swiper_slides\[button\]\[\]" value="([^"]*)">#', $html, $values ) );
		$first = json_decode( html_entity_decode( $values[1][0] ), true );
		$this->assertSame( 'Se meny', $first['text'] );
		$this->assertSame( '', $values[1][1] );
		$this->assertSame( 1, preg_match( '#data-mark="button">#', $html ) );
		// The window's part is loaded.
		$this->assertArrayHasKey( 'wp-swiper-admin-slide-button', WP_Swiper_Admin::SCRIPTS );
	}
}
