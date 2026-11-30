<?php
/**
 * WP_Swiper_Settings, part: a slide's button.
 *
 * @package WP_Swiper
 */

defined( 'ABSPATH' ) || exit;

/**
 * A slide's button (Slide info → Button; user's request, 2026-11-30, as WP
 * Banner's Button element without its Show on). Each slide has its own, its
 * look too (user's choice), and its own link only (user's choice: not the
 * slide's Link). Kept in the slide as one array, written by the window as JSON
 * into the slide's hidden "button" value (admin-slide-button.js).
 *
 * Content: Text, Link, Open in a new window. No switch (user's request,
 * 2026-11-30): the button shows when it has a text or an icon (button_shown()). Button style:
 * Background (Filled / Border / Underline), Corners (not for Underline), Size
 * per device (a preset: padding, height and font size), Fill / border color
 * and Text color. Icon: None, a Font Awesome Free icon (its name and its own
 * SVG, "width height|path", so a later list never changes it) or an image
 * from the media library (tinted in the text color or not), left or right of
 * the text, its Size and Gap per device. Tablet and mobile "" (an empty
 * value): the larger screen's.
 *
 * Settings that do nothing now (Corners of an underline, a new window without
 * a link) keep their values, as every greyed setting.
 */
trait WP_Swiper_Settings_Button {

	/**
	 * A new slide's button.
	 *
	 * @return array
	 */
	public static function button_defaults() {
		return array(
			'text'              => '',
			'url'               => '',
			'new_tab'           => false,
			'style'             => 'filled',
			'shape'             => 'square',
			'size'              => 'default',
			'size_tablet'       => '',
			'size_mobile'       => '',
			'color'             => '#2271b1',
			'text_color'        => '#ffffff',
			'icon_type'         => 'none',
			'icon'              => '',
			'icon_svg'          => '',
			'icon_image'        => 0,
			'icon_tint'         => false,
			'icon_position'     => 'right',
			'icon_size'         => 16,
			'icon_size_tablet'  => '',
			'icon_size_mobile'  => '',
			'icon_gap'          => 8,
			'icon_gap_tablet'   => '',
			'icon_gap_mobile'   => '',
		);
	}

	/**
	 * A slide's button as sent (JSON from the window, or an array), checked
	 * value by value; anything unknown or wrong takes its default.
	 *
	 * @param mixed $raw JSON string or array.
	 * @return array See button_defaults().
	 */
	public static function sanitize_button( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = '' === trim( $raw ) ? array() : json_decode( $raw, true );
		}
		$raw = is_array( $raw ) ? $raw : array();
		$out = self::button_defaults();
		// A plain value of the sent ones, else null.
		$get = function ( $key ) use ( $raw ) {
			return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? $raw[ $key ] : null;
		};
		$choose = function ( $key, $list, $fallback ) use ( $get ) {
			$value = $get( $key );
			return null !== $value && in_array( (string) $value, $list, true ) ? (string) $value : $fallback;
		};

		$out['new_tab'] = ! empty( $raw['new_tab'] );
		if ( null !== $get( 'text' ) ) {
			$out['text'] = substr( sanitize_text_field( (string) $get( 'text' ) ), 0, 200 );
		}
		// A page address, a path on the site (/contact/), an #anchor, mailto: or tel:.
		$url        = null !== $get( 'url' ) ? trim( (string) $get( 'url' ) ) : '';
		$out['url'] = '' !== $url ? esc_url_raw( $url, self::BUTTON_PROTOCOLS ) : '';

		$out['style'] = $choose( 'style', self::BUTTON_STYLES, 'filled' );
		$out['shape'] = $choose( 'shape', self::BUTTON_SHAPES, 'square' );
		$sizes        = array_keys( self::BUTTON_SIZES );
		$out['size']  = $choose( 'size', $sizes, 'default' );
		foreach ( array( '_tablet', '_mobile' ) as $suffix ) {
			$out[ 'size' . $suffix ] = $choose( 'size' . $suffix, $sizes, '' );
		}
		foreach ( array( 'color' => '#2271b1', 'text_color' => '#ffffff' ) as $key => $fallback ) {
			$color       = self::sanitize_slide_color( (string) $get( $key ) );
			$out[ $key ] = '' !== $color ? $color : $fallback;
		}

		$out['icon_type'] = $choose( 'icon_type', self::BUTTON_ICON_TYPES, 'none' );
		$icon             = (string) $get( 'icon' );
		$out['icon']      = preg_match( '#^(solid|regular|brands)/[a-z0-9-]{1,80}$#', $icon ) ? $icon : '';
		$svg              = (string) $get( 'icon_svg' );
		$out['icon_svg']  = self::parse_button_icon( $svg ) ? $svg : '';
		$image            = $get( 'icon_image' );
		$out['icon_image'] = null !== $image && absint( $image ) && wp_attachment_is_image( absint( $image ) ) ? absint( $image ) : 0;
		$out['icon_tint']     = ! empty( $raw['icon_tint'] );
		$out['icon_position'] = $choose( 'icon_position', array( 'left', 'right' ), 'right' );
		foreach ( array( 'icon_size' => array( 6, 200, 16 ), 'icon_gap' => array( 0, 100, 8 ) ) as $key => $range ) {
			$value       = $get( $key );
			$out[ $key ] = null !== $value && is_numeric( $value ) ? max( $range[0], min( $range[1], (int) round( $value ) ) ) : $range[2];
			foreach ( array( '_tablet', '_mobile' ) as $suffix ) {
				$value                 = $get( $key . $suffix );
				$out[ $key . $suffix ] = null !== $value && '' !== $value && is_numeric( $value ) ? max( $range[0], min( $range[1], (int) round( $value ) ) ) : '';
			}
		}
		return $out;
	}

	/**
	 * Whether a slide's button shows: it has a text, or an icon (a chosen Font
	 * Awesome icon, or an image), whatever its other values.
	 *
	 * @param array $button See button_defaults().
	 * @return bool
	 */
	public static function button_shown( $button ) {
		if ( ! is_array( $button ) || ! $button ) {
			return false;
		}
		$button = self::sanitize_button( $button );
		return '' !== $button['text']
			|| ( 'icon' === $button['icon_type'] && '' !== $button['icon_svg'] )
			|| ( 'image' === $button['icon_type'] && $button['icon_image'] );
	}

	/**
	 * A button icon kept as Font Awesome's ("width height|path"): [ width,
	 * height, path ], or null for anything else (the path: its commands and
	 * numbers only, so nothing but a path can get into the page).
	 *
	 * @param string $value Kept icon.
	 * @return array|null
	 */
	public static function parse_button_icon( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{1,5}) (\d{1,5})\|(.+)$/s', $value, $m ) || ! (int) $m[1] || ! (int) $m[2] ) {
			return null;
		}
		if ( strlen( $m[3] ) >= 30000 || ! preg_match( '/^[MmZzLlHhVvCcSsQqTtAa0-9eE.,\s+-]+$/', $m[3] ) ) {
			return null;
		}
		return array( (int) $m[1], (int) $m[2], $m[3] );
	}
}
