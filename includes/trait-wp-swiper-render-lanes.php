<?php
/**
 * The Lanes effect's markup and config: rows or columns of photos, each
 * moving on its own in a loop, laid out and moved by lanes.js (lanes.css).
 * Used by WP_Swiper_Render, so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait WP_Swiper_Render_Lanes {

	/**
	 * Lanes: the outer block (the slider's classes and style), an empty stage
	 * and every photo in a <template>. lanes.js shares the photos out among
	 * the lanes of the device in view, repeats each lane's as often as it
	 * takes to fill it and moves them; until then nothing of them loads.
	 *
	 * @param array  $slides   Slides (images only: render_slider() leaves the videos out).
	 * @param array  $settings Slider settings.
	 * @param string $attrs    The outer block's attributes (id, classes, style...).
	 * @return string
	 */
	private static function lanes( $slides, $settings, $attrs ) {
		ob_start();
		?>
		<div<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>>
			<div class="wp-swiper-lanes" data-wp-swiper-lanes="<?php echo esc_attr( wp_json_encode( self::lanes_config( $settings ) ) ); ?>">
				<div class="wp-swiper-lanes__stage"></div>
				<template class="wp-swiper-lanes__pool">
					<?php
					foreach ( $slides as $index => $slide ) {
						self::render_slide( $slide, $index, $settings, false );
					}
					?>
				</template>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * The Lanes' config for lanes.js.
	 *
	 * @param array $settings Slider settings.
	 * @return array
	 */
	public static function lanes_config( $settings ) {
		$per_device = function ( $key, $min, $max ) use ( $settings ) {
			return array_map(
				function ( $value ) use ( $min, $max ) {
					return max( $min, min( $max, (int) $value ) );
				},
				WP_Swiper_Settings::responsive( $settings, $key )
			);
		};
		$background = WP_Swiper_Settings::is_background( $settings );

		return array(
			'columns'   => 'columns' === $settings['lanes_orientation'],
			// Per device: how many share the block, the gap (px), the tilt (°).
			'count'     => $per_device( 'lanes_count', 1, 8 ),
			'gap'       => $per_device( 'lanes_gap', 0, 100 ),
			'tilt'      => $per_device( 'lanes_tilt', -30, 30 ),
			'speed'     => max( 5, min( 500, (int) $settings['lanes_speed'] ) ),
			// The first lane right to left (columns: bottom to top) unless reversed;
			// every other one the other way.
			'reverse'   => 'reverse' === $settings['lanes_direction'],
			'alternate' => (bool) $settings['lanes_alternate'],
			// No pointer reaches a background.
			'pause'     => $settings['lanes_pause'] && ! $background,
			// Width / height of every photo; 0: each its own (--wp-swiper-img-ratio).
			'ratio'     => WP_Swiper_Settings::lanes_ratio( $settings ),
			// Height "Auto": the block fills the free height of its column, per
			// device (false: none).
			'fill'      => WP_Swiper_Settings::fill_config( $settings ),
			'lightbox'  => $settings['lightbox'] ? array(
				'radius' => WP_Swiper_Settings::lightbox_image_radius( $settings ),
			) : false,
		);
	}

	/**
	 * The Lanes effect's own files (lanes.js and .css), after frontend's:
	 * no Swiper (the lightbox loads it when it first opens).
	 */
	public static function enqueue_lanes() {
		self::enqueue( false );
		self::style( 'wp-swiper-lanes' );
		wp_enqueue_script( 'wp-swiper-lanes' );
	}
}
