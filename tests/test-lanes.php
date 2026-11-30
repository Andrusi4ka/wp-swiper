<?php
/**
 * Lanes: an effect of its own, not a slider: rows or columns of photos, each
 * moving on its own in a loop (lanes.js), neighbours the other way, the whole
 * of them tilted.
 */
class Test_WP_Swiper_Lanes extends WP_Swiper_TestCase {

	public function set_up() {
		parent::set_up();
		WP_Swiper_Render::register_assets();
	}

	public function tear_down() {
		wp_dequeue_script( 'wp-swiper-lanes' );
		wp_dequeue_script( 'wp-swiper-slider' );
		wp_dequeue_style( 'wp-swiper-lanes' );
		wp_dequeue_style( 'wp-swiper-slider' );
		wp_dequeue_style( 'swiper' );
		parent::tear_down();
	}

	private function lanes( $values = array(), $slides = null ) {
		return $this->render( array( 'effect' => 'lanes' ) + $values, $slides );
	}

	public function test_an_effect_of_its_own() {
		$fields = WP_Swiper_Settings::fields();
		$this->assertArrayHasKey( 'lanes', $fields['effect']['choices'] );
		$this->assertTrue( WP_Swiper_Settings::is_lanes( $this->settings( array( 'effect' => 'lanes' ) ) ) );
		$this->assertFalse( WP_Swiper_Settings::is_lanes( $this->settings() ) );
		// No Swiper (its lightbox loads it), no descriptions under it.
		$this->assertFalse( WP_Swiper_Render::needs_swiper( array( 'effect' => 'lanes' ) ) );
		$this->assertFalse( WP_Swiper_Settings::can_describe( $this->settings( array( 'effect' => 'lanes' ) ) ) );
		// A background, a shadow (there too), zoom on hover, a gradient; no Ken Burns.
		$this->assertContains( 'lanes', WP_Swiper_Settings::BACKGROUND_EFFECTS );
		$this->assertContains( 'lanes', WP_Swiper_Settings::SHADOW_EFFECTS );
		$this->assertContains( 'lanes', WP_Swiper_Settings::SHADOW_BACKGROUND_EFFECTS );
		$this->assertContains( 'lanes', WP_Swiper_Settings::HOVER_ZOOM_EFFECTS );
		$this->assertContains( 'lanes', WP_Swiper_Settings::GRADIENT_EFFECTS );
		$this->assertNotContains( 'lanes', WP_Swiper_Settings::ZOOM_EFFECTS );
		$this->assertNotContains( 'lanes', WP_Swiper_Settings::SINGLE_SLIDE_EFFECTS );
	}

	public function test_its_fields_and_defaults() {
		$fields = WP_Swiper_Settings::fields();
		foreach ( array( 'lanes_orientation', 'lanes_count', 'lanes_speed', 'lanes_direction', 'lanes_alternate', 'lanes_tilt', 'lanes_pause', 'lanes_gap', 'lanes_ratio' ) as $key ) {
			$this->assertSame( array( 'lanes' ), $fields[ $key ]['effects'], $key );
			$this->assertSame( 'layout', $fields[ $key ]['section'], $key );
		}
		// As in the picture it was made after: four rows, neighbours the other way, tilted.
		$this->assertSame( 'rows', $fields['lanes_orientation']['default'] );
		$this->assertSame( 4, $fields['lanes_count']['default'] );
		$this->assertTrue( $fields['lanes_alternate']['default'] );
		$this->assertSame( -8, $fields['lanes_tilt']['default'] );
		$this->assertSame( array( -30, 30 ), array( $fields['lanes_tilt']['min'], $fields['lanes_tilt']['max'] ) );
		$this->assertSame( '4-3', $fields['lanes_ratio']['default'] );
		// Per device: the count, the gap, the tilt.
		foreach ( array( 'lanes_count', 'lanes_gap', 'lanes_tilt' ) as $key ) {
			$this->assertTrue( $fields[ $key ]['responsive'], $key );
		}

		// Its main block first, then Size (Height, Gap, Image proportions), Look, Background.
		$layout = $this->layout_for( 'lanes' );
		// (Slides: its Slides per view hidden by admin.js, as for every effect not a slider.)
		$this->assertSame( array( 'lanes', 'size' ), array_slice( array_keys( $layout ), 0, 2 ) );
		$this->assertSame( array( 'look', 'background' ), array_slice( array_keys( $layout ), -2 ) );
		$this->assertSame( array( 'lanes_orientation', 'lanes_count', 'lanes_speed', 'lanes_direction', 'lanes_alternate', 'lanes_tilt', 'lanes_pause' ), $layout['lanes'] );
		$this->assertSame( array( 'height', 'lanes_gap', 'lanes_ratio' ), array_slice( $layout['size'], 0, 3 ) );
		$this->assertContains( 'image_shadow', $layout['look'] );
		$this->assertContains( 'background', $layout['background'] );
	}

	public function test_its_proportions() {
		$this->assertSame( round( 4 / 3, 4 ), WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'effect' => 'lanes' ) ) ) );
		$this->assertSame( round( 9 / 16, 4 ), WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'lanes_ratio' => '9-16' ) ) ) );
		$this->assertSame( 1.0, WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'lanes_ratio' => '1-1' ) ) ) );
		$this->assertSame( 0.0, WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'lanes_ratio' => 'original' ) ) ) );
		// Anything else: the default's.
		$this->assertSame( round( 4 / 3, 4 ), WP_Swiper_Settings::lanes_ratio( $this->settings( array( 'lanes_ratio' => '7x2' ) ) ) );

		// On the block for lanes.css; none for Original (each photo its own).
		$this->assertStringContainsString( '--wp-swiper-lanes-ratio:1.7778', $this->root_style( $this->lanes( array( 'lanes_ratio' => '16-9' ) ) ) );
		$this->assertStringNotContainsString( '--wp-swiper-lanes-ratio', $this->root_style( $this->lanes( array( 'lanes_ratio' => 'original' ) ) ) );
	}

	public function test_its_markup() {
		$html    = $this->lanes( array( 'lightbox' => true ) );
		$classes = $this->root_classes( $html );
		$this->assertContains( 'wp-swiper--effect-lanes', $classes );
		$this->assertContains( 'wp-swiper--lanes-rows', $classes );
		$this->assertContains( 'wp-swiper--fit-cover', $classes );
		$this->assertContains( 'wp-swiper--lanes-columns', $this->root_classes( $this->lanes( array( 'lanes_orientation' => 'columns' ) ) ) );
		// An empty stage, every photo once in a <template> (lanes.js repeats them); no Swiper.
		$this->assertStringContainsString( '<div class="wp-swiper-lanes__stage"></div>', $html );
		$this->assertSame( 1, preg_match( '#<template class="wp-swiper-lanes__pool">(.*?)</template>#s', $html, $pool ) );
		$this->assertSame( 3, substr_count( $pool[1], 'class="swiper-slide' ) );
		$this->assertStringNotContainsString( 'data-wp-swiper=', $html );
		$this->assertStringNotContainsString( 'class="swiper"', $html );
		$this->assertStringNotContainsString( 'class="swiper-pagination', $html );
		$this->assertStringNotContainsString( 'class="swiper-button', $html );
		// Their lightbox, and their captions.
		$this->assertContains( 'wp-swiper--lightbox', $classes );
		$this->assertStringContainsString( 'data-wp-swiper-full=', $pool[1] );
		$captioned = $this->lanes( array(), $this->slides( 2, array( 'caption' => 'On the plate' ) ) );
		$this->assertStringContainsString( 'On the plate', $captioned );
	}

	public function test_its_config() {
		$config = $this->config(
			$this->lanes(
				array(
					'lanes_count'        => 5,
					'lanes_count_mobile' => 2,
					'lanes_gap'          => 20,
					'lanes_gap_tablet'   => 10,
					'lanes_tilt'         => 50,
					'lanes_tilt_mobile'  => '0',
					'lanes_speed'        => 70,
					'lanes_direction'    => 'reverse',
					'lanes_alternate'    => false,
					'lanes_pause'        => true,
					'lightbox'           => true,
				)
			),
			'data-wp-swiper-lanes'
		);
		$this->assertFalse( $config['columns'] );
		// Per device, a smaller screen inheriting; the tilt held to ±30.
		$this->assertSame( array( 'desktop' => 5, 'tablet' => 5, 'mobile' => 2 ), $config['count'] );
		$this->assertSame( array( 'desktop' => 20, 'tablet' => 10, 'mobile' => 10 ), $config['gap'] );
		$this->assertSame( array( 'desktop' => 30, 'tablet' => 30, 'mobile' => 0 ), $config['tilt'] );
		$this->assertSame( 70, $config['speed'] );
		$this->assertTrue( $config['reverse'] );
		$this->assertFalse( $config['alternate'] );
		$this->assertTrue( $config['pause'] );
		$this->assertSame( round( 4 / 3, 4 ), $config['ratio'] );
		$this->assertFalse( $config['fill'] );
		$this->assertSame( array( 'radius' ), array_keys( $config['lightbox'] ) );

		// The defaults: alternating, right to left, no pause.
		$config = $this->config( $this->lanes( array( 'lanes_orientation' => 'columns', 'height_unit' => 'auto' ) ), 'data-wp-swiper-lanes' );
		$this->assertTrue( $config['columns'] );
		$this->assertTrue( $config['alternate'] );
		$this->assertFalse( $config['reverse'] );
		$this->assertFalse( $config['pause'] );
		$this->assertSame( array( 'desktop' => -8, 'tablet' => -8, 'mobile' => -8 ), $config['tilt'] );
		// Height "Auto": the block fills its column (lanes.js).
		$this->assertSame( array( 'desktop' => true, 'tablet' => true, 'mobile' => true ), $config['fill'] );
		// A link on a slide: no lightbox.
		$linked = $this->lanes( array( 'lightbox' => true ), $this->slides( 2, array( 'link' => 'https://example.com/' ) ) );
		$this->assertFalse( $this->config( $linked, 'data-wp-swiper-lanes' )['lightbox'] );
	}

	public function test_photos_only() {
		$slides   = $this->slides( 2 );
		$slides[] = array(
			'id'      => $this->video(),
			'caption' => '',
			'link'    => '',
			'new_tab' => false,
			'poster'  => 0,
		);
		$html = $this->lanes( array(), $slides );
		preg_match( '#<template class="wp-swiper-lanes__pool">(.*?)</template>#s', $html, $pool );
		$this->assertSame( 2, substr_count( $pool[1], 'class="swiper-slide' ) );
		$this->assertStringNotContainsString( '<video', $html );

		// Videos only: nothing for a visitor, a word for those who can fix it.
		$videos = array( $slides[2] );
		$this->assertSame( '', $this->lanes( array(), $videos ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'Lanes show photos only', $this->lanes( array(), $videos ) );
	}

	public function test_its_files() {
		// A page of its own (the other tests' files left out).
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;
		WP_Swiper_Render::register_assets();
		$this->lanes();
		$this->assertTrue( wp_script_is( 'wp-swiper-lanes', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'wp-swiper-lanes', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'wp-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'wp-swiper-slider', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'swiper', 'enqueued' ) );
		$this->assertContains( 'wp-swiper', wp_scripts()->query( 'wp-swiper-lanes', 'registered' )->deps );
		// The editor's preview has them too.
		$preview = file_get_contents( WP_SWIPER_DIR . 'includes/class-wp-swiper-preview.php' );
		$this->assertSame( 2, substr_count( $preview, "'wp-swiper-lanes'" ) );
		// frontend.js sets them up once lanes.js is there, and lanes.js after a late load.
		$this->assertStringContainsString( "querySelectorAll( '[data-wp-swiper-lanes]' )", file_get_contents( WP_SWIPER_DIR . 'assets/js/frontend.js' ) );
		$lanes_js = file_get_contents( WP_SWIPER_DIR . 'assets/js/lanes.js' );
		$this->assertStringContainsString( 'window.wpSwiperLanes = lanes;', $lanes_js );
		$this->assertStringContainsString( 'window.wpSwiperInit();', $lanes_js );
	}

	public function test_as_a_background() {
		$html    = $this->lanes(
			array(
				'background'       => true,
				'background_class' => 'hero',
				'lanes_pause'      => true,
				'image_shadow'     => true,
				'lightbox'         => true,
			)
		);
		$classes = $this->root_classes( $html );
		$this->assertContains( 'wp-swiper--background', $classes );
		// Its photos stand apart there too: their shadow stays.
		$this->assertContains( 'wp-swiper--shadow', $classes );
		$config = $this->config( $html, 'data-wp-swiper-lanes' );
		// No pointer reaches it, nor a click.
		$this->assertFalse( $config['pause'] );
		$this->assertFalse( $config['lightbox'] );
		$this->assertStringContainsString( 'data-wp-swiper-bg="hero"', $html );
	}

	public function test_the_editor() {
		$js = $this->admin_js();
		// Not a slider: no Controls (its menu item goes), no Image fit, no Slides per view, no videos.
		$this->assertStringContainsString( "var lanes = effect === 'lanes';", $js );
		$this->assertStringContainsString( "\$controlFields.not( '[data-effects~=\"' + effect + '\"]' ).addClass( 'is-not-applicable' );", $js );
		$this->assertStringContainsString( "lockFit( autoWidth || collage || lanes || background );", $js );
		$this->assertStringContainsString( "field( 'image_fit' ).toggle( ! collage && ! lanes );", $js );
		$this->assertStringContainsString( "field( 'slides_per_view' ).toggle( ! autoWidth && ! single && ! lanes );", $js );
		$this->assertStringContainsString( "field( name ).toggle( hasVideo && ! lanes );", $js );
		// Its direction's words for columns.
		$this->assertStringContainsString( "\$( '#wp-swiper-lanes_orientation' ).val() === 'columns' ? 'vertical' : 'horizontal'", $js );

		// What it can do, under the menu.
		$notes = WP_Swiper_Settings::effect_notes()['effects']['lanes'];
		$this->assertNotEmpty( $notes );
		foreach ( $notes as $point ) {
			$this->assertLessThanOrEqual( 120, strlen( $point ) );
		}
	}
}
