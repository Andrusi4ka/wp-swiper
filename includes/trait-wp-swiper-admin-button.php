<?php
/**
 * WP_Swiper_Admin, part: the Slide info window's Button tab.
 *
 * @package WP_Swiper
 */

defined( 'ABSPATH' ) || exit;

/**
 * A slide's button in the Slide info window (WP_Swiper_Settings_Button), as
 * WP Banner's Button element: Content, Button style and Icon, each a block.
 * No names on the fields: admin-slide-button.js reads them into the slide's
 * hidden "button" value (JSON) on Apply. No switch: the button shows when it
 * has a text or an icon. A field greyed (data-needs) does nothing now and
 * keeps its value: Corners of an underline, a new window without a link.
 */
trait WP_Swiper_Admin_Button {

	/**
	 * The Button tab's blocks.
	 */
	private static function button_panel() {
		$sizes = array(
			'extra-small' => __( 'Extra small', 'wp-swiper' ),
			'small'       => __( 'Small', 'wp-swiper' ),
			'default'     => __( 'Default', 'wp-swiper' ),
			'large'       => __( 'Large', 'wp-swiper' ),
			'extra-large' => __( 'Extra large', 'wp-swiper' ),
		);
		?>
		<div class="wp-swiper-button-card">
			<h4 class="wp-swiper-button-card__title"><?php esc_html_e( 'Content', 'wp-swiper' ); ?></h4>
			<p class="description wp-swiper-button-note"><?php esc_html_e( 'The button shows when it has a text or an icon.', 'wp-swiper' ); ?></p>
			<div class="wp-swiper-button-field">
				<label class="wp-swiper-button-field__label" for="wp-swiper-button-text"><?php esc_html_e( 'Text', 'wp-swiper' ); ?></label>
				<input type="text" id="wp-swiper-button-text" class="large-text" data-button="text" maxlength="200" placeholder="<?php esc_attr_e( 'Empty: an icon only', 'wp-swiper' ); ?>">
			</div>
			<div class="wp-swiper-button-field">
				<span class="wp-swiper-button-field__head">
					<label class="wp-swiper-button-field__label" for="wp-swiper-button-url"><?php esc_html_e( 'Link', 'wp-swiper' ); ?></label>
					<?php self::help_tip( __( 'A page address (https://…), a path on this site (/contact/), an anchor (#form), mailto: or tel:. Empty: a button that is not a link. The slide\'s own Link is not used here.', 'wp-swiper' ) ); ?>
				</span>
				<input type="text" id="wp-swiper-button-url" class="large-text" data-button="url" placeholder="https://…" spellcheck="false">
			</div>
			<label class="wp-swiper-modal__new-tab wp-swiper-button-field" data-needs="link">
				<input type="checkbox" data-button="new_tab">
				<?php esc_html_e( 'Open in a new window', 'wp-swiper' ); ?>
			</label>
		</div>

		<div class="wp-swiper-button-card">
			<h4 class="wp-swiper-button-card__title"><?php esc_html_e( 'Button style', 'wp-swiper' ); ?></h4>
			<?php
			self::button_choice(
				'style',
				__( 'Background', 'wp-swiper' ),
				array(
					'filled'    => __( 'Filled', 'wp-swiper' ),
					'bordered'  => __( 'Border', 'wp-swiper' ),
					'underline' => __( 'Underline', 'wp-swiper' ),
				),
				'',
				true
			);
			self::button_choice(
				'shape',
				__( 'Corners', 'wp-swiper' ),
				array(
					'square'  => __( 'Square', 'wp-swiper' ),
					'rounded' => __( 'Rounded', 'wp-swiper' ),
					'round'   => __( 'Round', 'wp-swiper' ),
				),
				'corners',
				true
			);
			self::button_devices( 'size', __( 'Size', 'wp-swiper' ), $sizes, __( 'Preset sizes: padding, height and font size together.', 'wp-swiper' ) );
			?>
			<div class="wp-swiper-button-colors">
				<div class="wp-swiper-button-field">
					<span class="wp-swiper-button-field__head">
						<span class="wp-swiper-button-field__label"><?php esc_html_e( 'Fill / border color', 'wp-swiper' ); ?></span>
						<?php self::help_tip( __( 'Filled: the button\'s color; Border and Underline: their line\'s.', 'wp-swiper' ) ); ?>
					</span>
					<?php self::button_color( 'color', '#2271b1', __( 'Fill / border color', 'wp-swiper' ) ); ?>
				</div>
				<div class="wp-swiper-button-field">
					<span class="wp-swiper-button-field__label"><?php esc_html_e( 'Text color', 'wp-swiper' ); ?></span>
					<?php self::button_color( 'text_color', '#ffffff', __( 'Text color', 'wp-swiper' ) ); ?>
				</div>
			</div>
		</div>

		<div class="wp-swiper-button-card">
			<h4 class="wp-swiper-button-card__title"><?php esc_html_e( 'Icon', 'wp-swiper' ); ?></h4>
			<?php
			self::button_choice(
				'icon_type',
				__( 'Type', 'wp-swiper' ),
				array(
					'none'  => __( 'None', 'wp-swiper' ),
					'icon'  => __( 'Icon', 'wp-swiper' ),
					'image' => __( 'Image', 'wp-swiper' ),
				),
				''
			);
			?>
			<?php // A Font Awesome icon: its picture and name, Choose / Change (the picker, admin-slide-button.js). ?>
			<div class="wp-swiper-button-field" data-icon-type="icon">
				<span class="wp-swiper-button-field__label"><?php esc_html_e( 'Icon', 'wp-swiper' ); ?></span>
				<div class="wp-swiper-button-picker">
					<span class="wp-swiper-button-picker__thumb wp-swiper-button-picker__thumb--icon" aria-hidden="true"></span>
					<span class="wp-swiper-button-picker__name"></span>
					<button type="button" class="button wp-swiper-button-icon-pick"><?php esc_html_e( 'Choose', 'wp-swiper' ); ?></button>
				</div>
				<p class="description"><?php esc_html_e( 'Font Awesome Free. It takes the button\'s Text color.', 'wp-swiper' ); ?></p>
			</div>
			<?php // An image from the media library. ?>
			<div class="wp-swiper-button-field" data-icon-type="image">
				<span class="wp-swiper-button-field__label"><?php esc_html_e( 'Image', 'wp-swiper' ); ?></span>
				<div class="wp-swiper-button-picker">
					<span class="wp-swiper-button-picker__thumb" aria-hidden="true"></span>
					<span class="wp-swiper-button-picker__name"></span>
					<button type="button" class="button wp-swiper-button-image-pick"><?php esc_html_e( 'Choose', 'wp-swiper' ); ?></button>
				</div>
			</div>
			<label class="wp-swiper-modal__new-tab wp-swiper-button-field" data-icon-type="image">
				<input type="checkbox" data-button="icon_tint">
				<?php esc_html_e( 'In the text color', 'wp-swiper' ); ?>
				<?php self::help_tip( __( 'The image\'s shape in the button\'s Text color, e.g. a one-color SVG or PNG icon. Off: the image in its own colors.', 'wp-swiper' ) ); ?>
			</label>
			<div class="wp-swiper-button-icon-more" data-icon-type="icon image">
				<?php
				self::button_choice(
					'icon_position',
					__( 'Position', 'wp-swiper' ),
					array(
						'left'  => __( 'Left', 'wp-swiper' ),
						'right' => __( 'Right', 'wp-swiper' ),
					),
					'on'
				);
				self::button_devices( 'icon_size', __( 'Size (px)', 'wp-swiper' ), array( 6, 200 ), __( 'The icon\'s height; its width follows its proportions.', 'wp-swiper' ) );
				self::button_devices( 'icon_gap', __( 'Gap (px)', 'wp-swiper' ), array( 0, 100 ), __( 'Between the icon and the text.', 'wp-swiper' ) );
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * One value of a few, pressed: tiles, each a small drawing of the button
	 * (Background, Corners: as WP Banner's buttonChoice()), or plain pressed
	 * buttons (Type, Position: as its segmented()).
	 *
	 * @param string $key     The button's key.
	 * @param string $label   Label.
	 * @param array  $choices value => name.
	 * @param string $needs   When it applies (admin-slide-button.js NEEDS); '': always.
	 * @param bool   $tiles   Tiles with a drawing.
	 */
	private static function button_choice( $key, $label, $choices, $needs, $tiles = false ) {
		$id = 'wp-swiper-button-' . str_replace( '_', '-', $key );
		?>
		<div class="wp-swiper-button-field<?php echo $tiles ? ' wp-swiper-button-field--tiles' : ''; ?>"<?php echo '' !== $needs ? ' data-needs="' . esc_attr( $needs ) . '"' : ''; ?>>
			<span class="wp-swiper-button-field__label" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $label ); ?></span>
			<div class="<?php echo $tiles ? 'wp-swiper-button-choices' : 'wp-swiper-segmented'; ?>" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-label" data-button-choice="<?php echo esc_attr( $key ); ?>">
				<?php foreach ( $choices as $value => $name ) : ?>
					<?php if ( $tiles ) : ?>
						<button type="button" class="wp-swiper-button-choice" data-value="<?php echo esc_attr( $value ); ?>" aria-pressed="false"><span class="wp-swiper-button-choice__sample wp-swiper-button-choice__sample--<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $name ); ?></span></button>
					<?php else : ?>
						<button type="button" class="wp-swiper-segmented__btn" data-value="<?php echo esc_attr( $value ); ?>" aria-pressed="false"><?php echo esc_html( $name ); ?></button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A value per device, as the window's Font size: one field with the
	 * desktop / tablet / mobile icons that pick which device's value it shows
	 * (the editor's device, shareDevice()); tablet and mobile empty: the
	 * larger screen's. A list (Size: its presets) or a number (px).
	 *
	 * @param string $key     The button's key (tablet / mobile: _tablet, _mobile).
	 * @param string $label   Label.
	 * @param array  $choices A list's value => name, or a number's [ min, max ].
	 * @param string $help    Its "i".
	 */
	private static function button_devices( $key, $label, $choices, $help ) {
		$devices = array(
			'desktop' => array( __( 'Desktop', 'wp-swiper' ), 'dashicons-desktop' ),
			'tablet'  => array( __( 'Tablet', 'wp-swiper' ), 'dashicons-tablet' ),
			'mobile'  => array( __( 'Mobile', 'wp-swiper' ), 'dashicons-smartphone' ),
		);
		$number  = isset( $choices[0] ) && is_int( $choices[0] );
		$id      = 'wp-swiper-button-' . str_replace( '_', '-', $key );
		?>
		<div class="wp-swiper-modal__size wp-swiper-modal__size--devices wp-swiper-button-field wp-swiper-button-devices" data-prop="button_<?php echo esc_attr( $key ); ?>" data-button-devices="<?php echo esc_attr( $key ); ?>">
			<div class="wp-swiper-modal__size-head">
				<label class="wp-swiper-modal__size-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php self::help_tip( $help ); ?>
				<span class="wp-swiper-devices" role="group" aria-label="<?php esc_attr_e( 'Device', 'wp-swiper' ); ?>">
					<?php foreach ( $devices as $device => $meta ) : ?>
						<button type="button" class="wp-swiper-devices__btn<?php echo 'desktop' === $device ? ' is-active' : ''; ?>" data-device="<?php echo esc_attr( $device ); ?>" aria-pressed="<?php echo 'desktop' === $device ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $meta[0] ); ?>">
							<span class="dashicons <?php echo esc_attr( $meta[1] ); ?>" aria-hidden="true"></span>
						</button>
					<?php endforeach; ?>
				</span>
			</div>
			<span class="wp-swiper-modal__size-field">
				<?php foreach ( $devices as $device => $meta ) : ?>
					<?php
					$attrs = 'class="wp-swiper-modal__size-input" data-device="' . esc_attr( $device ) . '" aria-label="' . esc_attr( $label . ' — ' . $meta[0] ) . '"'
						. ( 'desktop' === $device ? ' id="' . esc_attr( $id ) . '"' : ' hidden' );
					?>
					<?php if ( $number ) : ?>
						<input type="number" min="<?php echo (int) $choices[0]; ?>" max="<?php echo (int) $choices[1]; ?>" step="1" <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
					<?php else : ?>
						<select <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
							<?php if ( 'desktop' !== $device ) : ?>
								<option value=""><?php esc_html_e( 'As on the larger screen', 'wp-swiper' ); ?></option>
							<?php endif; ?>
							<?php foreach ( $choices as $value => $name ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( $number ) : ?>
					<span class="wp-swiper-modal__size-unit">px</span>
				<?php endif; ?>
			</span>
		</div>
		<?php
	}

	/**
	 * A color of the button (always one: no Default), with opacity.
	 *
	 * @param string $key     The button's key.
	 * @param string $default Its default (Pickr's Default).
	 * @param string $label   The swatch's name.
	 */
	private static function button_color( $key, $default, $label ) {
		echo '<span class="wp-swiper-button-color" data-button-color="' . esc_attr( $key ) . '">';
		self::color_pick(
			array(
				'alpha'   => true,
				'default' => $default,
				'label'   => $label,
			)
		);
		echo '</span>';
	}
}
