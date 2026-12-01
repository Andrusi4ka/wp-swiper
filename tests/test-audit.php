<?php
/**
 * The parts the other tests did not reach (audit 2026-12-01): cloning from
 * the sliders list (admin-post.php, its notice, the columns), What's new
 * (the Dashboard notice, the window, the script's data, "Got it"), the
 * WPBakery list's AJAX, YouTube / Vimeo data from the service (cached,
 * refused, its thumbnail), the preview's page, and the schema rules the
 * audit's clean-up relies on.
 */

class WP_Swiper_Test_Redirect extends Exception {}

class Test_WP_Swiper_Audit extends WP_Swiper_TestCase {

	/** @var string|null Where the last redirect went. */
	private $redirected;

	public function set_up() {
		parent::set_up();
		$this->redirected = null;
	}

	public function tear_down() {
		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();
		remove_all_filters( 'wp_redirect' );
		remove_all_filters( 'pre_http_request' );
		remove_all_filters( 'wp_doing_ajax' );
		remove_all_filters( 'wp_die_ajax_handler' );
		delete_option( WP_Swiper_Whats_New::OPTION_VERSION );
		delete_option( WP_Swiper_Whats_New::OPTION_FROM );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	private function as_role( $role ) {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	// A redirect ends the request: here it throws, with where it went.
	private function catch_redirects() {
		add_filter(
			'wp_redirect',
			function ( $location ) {
				$this->redirected = $location;
				throw new WP_Swiper_Test_Redirect( $location );
			}
		);
	}

	// admin-ajax.php's end (wp_send_json(), a refused nonce) throws, what was printed kept.
	private function ajax( $callback ) {
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter(
			'wp_die_ajax_handler',
			function () {
				return function ( $message ) {
					throw new WPDieException( is_scalar( $message ) ? (string) $message : '' );
				};
			}
		);
		ob_start();
		try {
			call_user_func( $callback );
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		return (string) ob_get_clean();
	}

	/* -------------------------------------------------------------- *
	 * Cloning from the sliders list
	 * -------------------------------------------------------------- */

	public function test_clone_link_needs_its_nonce() {
		$this->as_role( 'administrator' );
		$id                = $this->slider();
		$_GET['post']      = (string) $id;
		$_REQUEST['_wpnonce'] = 'wrong';

		$this->expectException( 'WPDieException' );
		WP_Swiper_Admin::handle_clone();
	}

	public function test_clone_link_makes_a_draft_and_goes_back_to_the_list() {
		$this->as_role( 'administrator' );
		$id                   = $this->slider( null, array( 'effect' => 'cube' ) );
		$_GET['post']         = (string) $id;
		$_REQUEST['_wpnonce'] = wp_create_nonce( WP_Swiper_Admin::CLONE_ACTION . '_' . $id );
		$this->catch_redirects();

		try {
			WP_Swiper_Admin::handle_clone();
		} catch ( WP_Swiper_Test_Redirect $e ) {
			unset( $e );
		}

		$this->assertNotNull( $this->redirected );
		parse_str( (string) wp_parse_url( $this->redirected, PHP_URL_QUERY ), $query );
		$this->assertSame( WP_Swiper_Settings::POST_TYPE, $query['post_type'] );
		$copy = get_post( (int) $query['wp_swiper_cloned'] );
		$this->assertSame( 'draft', $copy->post_status );
		$this->assertSame( 'Test slider (copy)', $copy->post_title );
		$this->assertSame( 'cube', WP_Swiper_Settings::get( $copy->ID )['effect'] );
	}

	public function test_clone_link_refused_to_those_who_may_not_add_sliders() {
		$id = $this->slider();
		$this->as_role( 'editor' );
		$_GET['post']         = (string) $id;
		$_REQUEST['_wpnonce'] = wp_create_nonce( WP_Swiper_Admin::CLONE_ACTION . '_' . $id );

		try {
			WP_Swiper_Admin::handle_clone();
			$this->fail( 'Cloned without the right.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'not allowed to clone', $e->getMessage() );
		}
		$this->assertCount( 1, get_posts( array( 'post_type' => WP_Swiper_Settings::POST_TYPE, 'post_status' => 'any' ) ) );
	}

	public function test_clone_notice_on_the_sliders_list_only_for_a_slider_one_may_edit() {
		$this->as_role( 'administrator' );
		$id   = $this->slider( null, array(), array( 'post_title' => 'Big <b>one</b>' ) );
		$copy = WP_Swiper_Admin::clone_slider( $id );

		$notice = function () {
			ob_start();
			WP_Swiper_Admin::clone_notice();
			return (string) ob_get_clean();
		};
		$_GET['wp_swiper_cloned'] = (string) $copy;

		set_current_screen( 'dashboard' );
		$this->assertSame( '', $notice() );

		set_current_screen( 'edit-' . WP_Swiper_Settings::POST_TYPE );
		$html = $notice();
		$this->assertStringContainsString( 'Slider cloned as a draft:', $html );
		$this->assertStringContainsString( esc_url( get_edit_post_link( $copy ) ), $html );
		// The title escaped.
		$this->assertStringContainsString( 'Big &lt;b&gt;one&lt;/b&gt; (copy)', $html );

		// Not a slider; not for someone who may not edit it.
		$_GET['wp_swiper_cloned'] = (string) self::factory()->post->create();
		$this->assertSame( '', $notice() );
		$_GET['wp_swiper_cloned'] = (string) $copy;
		$this->as_role( 'subscriber' );
		$this->assertSame( '', $notice() );
	}

	public function test_list_columns_before_the_date() {
		$columns = WP_Swiper_Admin::columns(
			array(
				'cb'    => '<input type="checkbox">',
				'title' => 'Title',
				'date'  => 'Date',
			)
		);
		$this->assertSame( array( 'cb', 'title', 'wp_swiper_slides', 'wp_swiper_effect', 'wp_swiper_shortcode', 'date' ), array_keys( $columns ) );
	}

	public function test_list_counts_only_slides_still_in_the_library() {
		$slides = $this->slides( 3 );
		$id     = $this->slider( $slides );
		wp_delete_attachment( $slides[1]['id'], true );

		ob_start();
		WP_Swiper_Admin::column_content( 'wp_swiper_slides', $id );
		$this->assertSame( '2', ob_get_clean() );
	}

	/* -------------------------------------------------------------- *
	 * What's new
	 * -------------------------------------------------------------- */

	private function updated() {
		update_option( WP_Swiper_Whats_New::OPTION_VERSION, '1.0.0' );
		WP_Swiper_Whats_New::track_version();
		$this->as_role( 'administrator' );
	}

	public function test_whats_new_notice_on_the_dashboard_only() {
		$this->updated();
		$notice = function () {
			ob_start();
			WP_Swiper_Whats_New::notice();
			return (string) ob_get_clean();
		};

		set_current_screen( 'dashboard' );
		$html = $notice();
		$this->assertStringContainsString( 'WP Swiper has been updated to ' . WP_SWIPER_VERSION, $html );
		$this->assertStringContainsString( 'wp-swiper-news-open', $html );

		set_current_screen( 'edit-' . WP_Swiper_Settings::POST_TYPE );
		$this->assertSame( '', $notice() );
		set_current_screen( 'edit-post' );
		$this->assertSame( '', $notice() );
	}

	public function test_whats_new_window_lists_the_changes_escaped() {
		$this->updated();
		set_current_screen( 'edit-' . WP_Swiper_Settings::POST_TYPE );

		ob_start();
		WP_Swiper_Whats_New::render_modal();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'role="dialog"', $html );
		$this->assertStringContainsString( "What&#039;s new in WP Swiper " . WP_SWIPER_VERSION, $html );
		$entries = WP_Swiper_Whats_New::entries();
		$this->assertNotEmpty( $entries );
		// Several versions since 1.0.0: each its heading; every item, escaped.
		$this->assertGreaterThan( 1, count( $entries ) );
		$this->assertStringContainsString( '<h3 class="wp-swiper-news__version">' . WP_SWIPER_VERSION . '</h3>', $html );
		foreach ( $entries[ WP_SWIPER_VERSION ] as $item ) {
			$this->assertStringContainsString( '<li>' . esc_html( $item ) . '</li>', $html );
		}
		$this->assertStringContainsString( 'href="' . esc_url( WP_SWIPER_REPOSITORY . 'releases' ) . '" target="_blank" rel="noopener"', $html );

		// Elsewhere, or once seen: nothing.
		set_current_screen( 'edit-post' );
		ob_start();
		WP_Swiper_Whats_New::render_modal();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_whats_new_script_opens_by_itself_on_the_plugins_screens_only() {
		$this->updated();
		$data = function () {
			wp_dequeue_script( 'wp-swiper-whats-new' );
			wp_deregister_script( 'wp-swiper-whats-new' );
			WP_Swiper_Whats_New::enqueue();
			return wp_scripts()->get_data( 'wp-swiper-whats-new', 'data' );
		};

		set_current_screen( 'edit-' . WP_Swiper_Settings::POST_TYPE );
		$plugin = $data();
		$this->assertStringContainsString( '"autoOpen":"1"', $plugin );
		$this->assertStringContainsString( '"action":"' . WP_Swiper_Whats_New::AJAX . '"', $plugin );

		set_current_screen( 'dashboard' );
		$this->assertStringContainsString( '"autoOpen":""', $data() );

		set_current_screen( 'edit-post' );
		wp_dequeue_script( 'wp-swiper-whats-new' );
		wp_deregister_script( 'wp-swiper-whats-new' );
		WP_Swiper_Whats_New::enqueue();
		$this->assertFalse( wp_script_is( 'wp-swiper-whats-new', 'enqueued' ) );
	}

	public function test_whats_new_got_it_needs_the_nonce() {
		$this->updated();
		$_REQUEST['_ajax_nonce'] = 'wrong';
		$this->ajax( array( 'WP_Swiper_Whats_New', 'ajax_seen' ) );
		$this->assertSame( '', get_user_meta( get_current_user_id(), WP_Swiper_Whats_New::META_SEEN, true ) );

		$_REQUEST['_ajax_nonce'] = wp_create_nonce( WP_Swiper_Whats_New::AJAX );
		$out = $this->ajax( array( 'WP_Swiper_Whats_New', 'ajax_seen' ) );
		$this->assertStringContainsString( '"success":true', $out );
		$this->assertSame( WP_SWIPER_VERSION, get_user_meta( get_current_user_id(), WP_Swiper_Whats_New::META_SEEN, true ) );
	}

	/* -------------------------------------------------------------- *
	 * WPBakery: the Slider list again
	 * -------------------------------------------------------------- */

	public function test_wpbakery_list_with_its_nonce_and_the_right_only() {
		$id = $this->slider( null, array(), array( 'post_title' => 'Home banner' ) );

		$this->as_role( 'administrator' );
		$_REQUEST['_ajax_nonce'] = 'wrong';
		$this->assertStringNotContainsString( 'Home banner', $this->ajax( array( 'WP_Swiper_WPBakery', 'ajax_sliders' ) ) );

		$_REQUEST['_ajax_nonce'] = wp_create_nonce( WP_Swiper_WPBakery::LIST_ACTION );
		$out = $this->ajax( array( 'WP_Swiper_WPBakery', 'ajax_sliders' ) );
		$this->assertStringContainsString( '"success":true', $out );
		$this->assertStringContainsString( 'Home banner', $out );
		$this->assertStringContainsString( (string) $id, $out );

		$this->as_role( 'editor' );
		$_REQUEST['_ajax_nonce'] = wp_create_nonce( WP_Swiper_WPBakery::LIST_ACTION );
		$out = $this->ajax( array( 'WP_Swiper_WPBakery', 'ajax_sliders' ) );
		$this->assertStringContainsString( '"success":false', $out );
		$this->assertStringNotContainsString( 'Home banner', $out );
	}

	/* -------------------------------------------------------------- *
	 * YouTube / Vimeo: the service's data
	 * -------------------------------------------------------------- */

	// The service answers once with `body` (null: it fails); returns how many times it was asked.
	private function oembed_answers( $body ) {
		$asked = new ArrayObject();
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( $body, $asked ) {
				$asked[] = $url;
				if ( null === $body ) {
					return new WP_Error( 'http_request_failed', 'Offline' );
				}
				return array(
					'headers'  => array( 'content-type' => 'application/json' ),
					'body'     => wp_json_encode( $body ),
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
				);
			},
			10,
			3
		);
		return $asked;
	}

	public function test_embed_data_from_the_service_cached_for_a_week() {
		$url   = 'https://vimeo.com/123456789';
		$asked = $this->oembed_answers(
			array(
				'type'          => 'video',
				'version'       => '1.0',
				'width'         => 640,
				'height'        => 360,
				'title'         => 'A <b>film</b>',
				'thumbnail_url' => 'https://i.vimeocdn.com/video/1.jpg',
				'html'          => '<iframe></iframe>',
			)
		);
		delete_transient( 'wp_swiper_oembed_' . md5( $url ) );

		$meta = WP_Swiper_Settings::embed_meta( $url );
		$this->assertSame( 640, $meta['width'] );
		$this->assertSame( 360, $meta['height'] );
		$this->assertSame( 'https://i.vimeocdn.com/video/1.jpg', $meta['thumb'] );
		$this->assertStringNotContainsString( '<b>', $meta['title'] );
		$this->assertSame( array( 640, 360 ), WP_Swiper_Settings::slide_size( array( 'embed' => $url, 'id' => 0 ) ) );
		// Vimeo's thumbnail is the service's.
		$this->assertSame( 'https://i.vimeocdn.com/video/1.jpg', WP_Swiper_Settings::embed_thumb( $url )['src'] );

		// Asked once: then from the cache, kept for a week.
		WP_Swiper_Settings::embed_meta( $url );
		$this->assertCount( 1, $asked );
		$timeout = (int) get_option( '_transient_timeout_wp_swiper_oembed_' . md5( $url ) );
		$this->assertGreaterThan( time() + 6 * DAY_IN_SECONDS, $timeout );
	}

	public function test_embed_without_an_answer_asked_again_within_the_hour() {
		$url = 'https://www.youtube.com/watch?v=abcdefghijk';
		$this->oembed_answers( null );
		delete_transient( 'wp_swiper_oembed_' . md5( $url ) );

		$this->assertSame( array(), WP_Swiper_Settings::embed_meta( $url ) );
		$timeout = (int) get_option( '_transient_timeout_wp_swiper_oembed_' . md5( $url ) );
		$this->assertLessThanOrEqual( time() + HOUR_IN_SECONDS, $timeout );
		// Its size: 16:9, a Short 9:16; YouTube's thumbnails need no service.
		$this->assertSame( array( 16, 9 ), WP_Swiper_Settings::slide_size( array( 'embed' => $url, 'id' => 0 ) ) );
		$this->assertSame( 'https://i.ytimg.com/vi/abcdefghijk/maxresdefault.jpg', WP_Swiper_Settings::embed_thumb( $url )['src'] );
	}

	public function test_uninstall_also_removes_the_cached_video_data() {
		$url = 'https://vimeo.com/123456789';
		set_transient( 'wp_swiper_oembed_' . md5( $url ), array( 'width' => 1 ), WEEK_IN_SECONDS );
		update_option( 'wp_swiper_roles', array( 'editor' => array( 'edit' => true ) ) );
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-swiper/wp-swiper.php' );
		}
		include WP_SWIPER_DIR . 'uninstall.php';
		wp_cache_flush();

		$this->assertFalse( get_option( '_transient_wp_swiper_oembed_' . md5( $url ) ) );
		$this->assertFalse( get_option( '_transient_timeout_wp_swiper_oembed_' . md5( $url ) ) );
		$this->assertFalse( get_option( 'wp_swiper_roles' ) );
	}

	/* -------------------------------------------------------------- *
	 * The preview's page
	 * -------------------------------------------------------------- */

	public function test_preview_page_draws_the_posted_slides_and_settings() {
		$this->as_role( 'administrator' );
		$post   = get_post( $this->slider( array(), array(), array( 'post_title' => '</title><script>x</script>' ) ) );
		$images = array( $this->image(), $this->image() );
		$_POST  = array(
			'wp_swiper_slides'   => array(
				'id'      => $images,
				'caption' => array( '<p>One<script>alert(1)</script></p>', '' ),
			),
			'wp_swiper_settings' => array(
				'effect' => 'fade',
				'height' => '321',
			),
		);

		$page = WP_Swiper_Preview::frame( $post );

		$this->assertStringStartsWith( '<!DOCTYPE html>', $page );
		$this->assertStringContainsString( '<meta name="robots" content="noindex, nofollow">', $page );
		// The title escaped; no script from it or the caption.
		$this->assertStringContainsString( '<title>&lt;/title&gt;&lt;script&gt;x&lt;/script&gt;</title>', $page );
		$this->assertStringNotContainsString( '<script>alert', $page );
		$this->assertStringNotContainsString( '<script>x', $page );
		// The posted slides (not the saved ones: none) and settings.
		$this->assertSame( 2, substr_count( $page, 'class="swiper-slide' ) );
		$this->assertStringContainsString( 'wp-swiper--effect-fade', $page );
		$this->assertStringContainsString( '--wp-swiper-height:321px', $page );
		$this->assertStringContainsString( '<div class="wp-swiper-preview-page">', $page );
	}

	public function test_preview_page_of_a_background_fills_the_screen() {
		$this->as_role( 'administrator' );
		$_POST = array(
			'wp_swiper_slides'   => array( 'id' => array( $this->image() ) ),
			'wp_swiper_settings' => array(
				'background'       => '1',
				'background_class' => 'hero',
			),
		);
		$page = WP_Swiper_Preview::frame( get_post( $this->slider() ) );
		$this->assertStringContainsString( '<div class="wp-swiper-preview-page wp-swiper-preview-page--background">', $page );
		$this->assertStringContainsString( 'wp-swiper-preview-block__mode', $page );
	}

	/* -------------------------------------------------------------- *
	 * Schema rules the clean-up relies on
	 * -------------------------------------------------------------- */

	public function test_every_unit_is_set_per_device_as_its_number() {
		// The editor draws a number's unit per device only (render_responsive_field()).
		$fields = WP_Swiper_Settings::fields();
		$units  = 0;
		foreach ( $fields as $key => $field ) {
			if ( empty( $field['unit'] ) ) {
				continue;
			}
			++$units;
			$this->assertNotEmpty( $field['responsive'], $key );
			$this->assertArrayHasKey( $field['unit'], $fields, $key );
			$this->assertNotEmpty( $fields[ $field['unit'] ]['responsive'], $field['unit'] );
		}
		$this->assertGreaterThanOrEqual( 3, $units );
	}

	public function test_no_field_has_a_layout_the_editor_no_longer_draws() {
		foreach ( WP_Swiper_Settings::fields() as $key => $field ) {
			// Sizes side by side ('devices' => 'inline') and a slider on a box of four were removed.
			$this->assertArrayNotHasKey( 'devices', $field, $key );
			if ( ! empty( $field['box'] ) ) {
				$this->assertArrayNotHasKey( 'range', $field, $key );
			}
		}
	}

	public function test_a_description_takes_a_captions_tags_and_links_and_lists() {
		$caption     = WP_Swiper_Settings::caption_tags();
		$description = WP_Swiper_Settings::description_tags();
		$this->assertSame( $caption, array_intersect_key( $description, $caption ) );
		$this->assertSame( array( 'a', 'ul', 'ol', 'li' ), array_keys( array_diff_key( $description, $caption ) ) );
		$this->assertArrayNotHasKey( 'a', $caption );
		$this->assertSame( 'One', WP_Swiper_Settings::sanitize_caption( '<a href="https://x.test">One</a>' ) );
	}

	public function test_slider_and_art_share_the_captions_look() {
		$values = array(
			'caption_color'       => '#112233',
			'caption_bg'          => true,
			'caption_bg_style'    => 'custom',
			'caption_bg_gradient' => 'linear;bottom;#000000@0;#ffffff@100',
		);
		$vars = WP_Swiper_Settings::caption_vars( $this->settings( $values ) );
		$this->assertContains( '--wp-swiper-caption-color:#112233', $vars );
		$this->assertNotEmpty( preg_grep( '/^--wp-swiper-caption-gradient:linear-gradient\(/', $vars ) );
		$this->assertNotEmpty( preg_grep( '/^--wp-swiper-caption-bg-from:/', $vars ) );

		// The slider's block and an Art block both carry all of them.
		$slider = html_entity_decode( $this->root_style( $this->render( $values ) ) );
		$art    = html_entity_decode( $this->render( $values + array( 'effect' => 'art' ) ) );
		$this->assertStringContainsString( 'wp-swiper-art', $art );
		foreach ( $vars as $var ) {
			$this->assertStringContainsString( $var, $slider );
			$this->assertStringContainsString( $var, $art );
		}
	}

	public function test_device_buttons_alike_in_every_per_device_field() {
		$this->as_role( 'administrator' );
		ob_start();
		WP_Swiper_Admin::render_settings_box( get_post( $this->slider() ) );
		$html = ob_get_clean();
		preg_match_all( '#<span class="wp-swiper-devices" role="group".*?</button>\s*</span>#s', $html, $groups );
		$this->assertNotEmpty( $groups[0] );
		$this->assertCount( 1, array_unique( array_map( 'trim', preg_replace( '/\s+/', ' ', $groups[0] ) ) ) );
		$this->assertStringContainsString( 'title="Tablet (768–1024px)"', $groups[0][0] );
	}

	/* -------------------------------------------------------------- *
	 * Video slides in the lightbox and the strip; Carousel with Contain
	 * -------------------------------------------------------------- */

	private function youtube_slide( $poster = 0 ) {
		$url = 'https://youtu.be/dQw4w9WgXcQ';
		// No call to YouTube from the tests: its oEmbed data is already "cached".
		set_transient( 'wp_swiper_oembed_' . md5( $url ), array( 'width' => 1280, 'height' => 720, 'thumb' => '', 'title' => 'Song' ), HOUR_IN_SECONDS );
		return array( 'id' => 0, 'embed' => $url, 'caption' => '', 'link' => '', 'new_tab' => false, 'poster' => $poster );
	}

	private function file_slide( $poster = 0 ) {
		return array( 'id' => $this->video(), 'caption' => '', 'link' => '', 'new_tab' => false, 'poster' => $poster );
	}

	public function test_videos_in_the_lightbox_only_when_asked() {
		$poster = $this->image();
		$slides = array( $this->file_slide( $poster ), $this->youtube_slide() );

		$without = $this->render( array( 'lightbox' => true, 'lightbox_videos' => false ), $slides );
		$this->assertStringNotContainsString( 'data-wp-swiper-video=', $without );
		$this->assertStringNotContainsString( 'data-wp-swiper-embed=', $without );

		$html = html_entity_decode( $this->render( array( 'lightbox' => true, 'lightbox_videos' => true ), $slides ) );
		// The file: its address and its own poster, at its proportions.
		$this->assertMatchesRegularExpression( '#data-wp-swiper-video="[^"]+\.mp4"#', $html );
		$this->assertStringContainsString( 'data-wp-swiper-poster="' . wp_get_attachment_image_url( $poster, 'full' ) . '"', $html );
		$this->assertMatchesRegularExpression( '#data-wp-swiper-ratio="1\.77\d*"#', $html );
		// YouTube: its player's data, its own thumbnail as the poster.
		$this->assertStringContainsString( 'data-wp-swiper-embed="{"provider":"youtube","id":"dQw4w9WgXcQ"', $html );
		$this->assertStringContainsString( 'data-wp-swiper-poster="https://i.ytimg.com/vi/dQw4w9WgXcQ/maxresdefault.jpg"', $html );
	}

	public function test_video_thumbnails_in_the_strip() {
		$poster = $this->image();
		$slides = array( $this->file_slide( $poster ), $this->youtube_slide(), $this->file_slide() );
		$html   = $this->render( array( 'effect' => 'thumbs' ), $slides );

		preg_match_all( '#<div class="swiper-slide wp-swiper__thumb--video".*?</div>#s', $html, $thumbs );
		$this->assertCount( 3, $thumbs[0] );
		// Its poster; YouTube's small thumbnail; none: a dark box.
		$this->assertStringContainsString( 'src="' . wp_get_attachment_image_url( $poster, 'medium' ) . '"', $thumbs[0][0] );
		$this->assertStringContainsString( 'src="https://i.ytimg.com/vi/dQw4w9WgXcQ/mqdefault.jpg"', $thumbs[0][1] );
		$this->assertStringContainsString( 'wp-swiper__thumb-blank', $thumbs[0][2] );
	}

	public function test_carousel_with_contain_takes_the_widest_image() {
		$slides = array(
			array( 'id' => $this->image( 1000, 1000 ), 'caption' => '', 'link' => '', 'new_tab' => false, 'poster' => 0 ),
			array( 'id' => $this->image( 3000, 1000 ), 'caption' => '', 'link' => '', 'new_tab' => false, 'poster' => 0 ),
			array( 'id' => $this->image( 1000, 2000 ), 'caption' => '', 'link' => '', 'new_tab' => false, 'poster' => 0 ),
		);
		$values = array( 'effect' => 'creative', 'creative_style' => 'carousel', 'image_fit' => 'contain' );

		$this->assertStringContainsString( '--wp-swiper-carousel-ratio:3;', $this->root_style( $this->render( $values, $slides ) ) . ';' );
		// Vertical: the tallest.
		$this->assertStringContainsString( '--wp-swiper-carousel-ratio:0.5;', $this->root_style( $this->render( $values + array( 'direction' => 'vertical' ), $slides ) ) . ';' );
		// Cover: none.
		$this->assertStringNotContainsString( 'carousel-ratio', $this->render( array( 'image_fit' => 'cover' ) + $values, $slides ) );
	}

	public function test_woodmart_colors_in_the_palette() {
		$theme = function () {
			return 'woodmart';
		};
		add_filter( 'template', $theme );
		update_option(
			'xts-woodmart-options',
			array(
				'primary-color'   => array( 'idle' => '#83B735' ),
				'secondary-color' => '#fbbc34',
				'link-color'      => array( 'idle' => 'not a color' ),
			)
		);
		$colors = WP_Swiper_Palette::theme_colors();
		remove_filter( 'template', $theme );
		delete_option( 'xts-woodmart-options' );

		$by_name = wp_list_pluck( $colors, 'color', 'name' );
		$this->assertSame( '#83b735', strtolower( $by_name['Primary color'] ) );
		$this->assertSame( '#fbbc34', strtolower( $by_name['Secondary color'] ) );
		// Not a color: none from it.
		$this->assertNotContains( 'not a color', $by_name );
	}
}
