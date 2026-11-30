<?php
/**
 * Settings schema, part: the Lanes effect's own (its Lanes block, its Gap and
 * Image proportions in Size). Rows or columns of photos, each moving on its
 * own in a loop, neighbours the other way; the whole of them can be tilted.
 * Read inside WP_Swiper_Settings::fields() (through settings-fields.php), so
 * `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	// Lanes block (its main one), what follows depends on it.
	'lanes_orientation' => array(
		'section'   => 'layout',
		'effects'   => array( 'lanes' ),
		'label'     => __( 'Lanes', 'wp-swiper' ),
		'type'      => 'select',
		// Shown as a row of buttons, like Direction (admin.js keeps the select behind them).
		'segmented' => true,
		'default'   => 'rows',
		'choices'   => array(
			'rows'    => __( 'Rows', 'wp-swiper' ),
			'columns' => __( 'Columns', 'wp-swiper' ),
		),
	),
	// Across the block: rows share its height, columns its width. With a
	// tilt more of them are drawn past its edges (lanes.js), so its corners
	// are never empty.
	'lanes_count'       => array(
		'section'    => 'layout',
		'effects'    => array( 'lanes' ),
		'label'      => __( 'Number of lanes', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 4,
		'min'        => 1,
		'max'        => 8,
		'step'       => 1,
		'range'      => array( 1, 8 ),
		'help'       => __( 'How many lanes share the block: rows its height, columns its width. With a tilt, more of them are drawn past the edges, so the corners are never empty.', 'wp-swiper' ),
	),
	'lanes_speed'       => array(
		'section' => 'layout',
		'effects' => array( 'lanes' ),
		'label'   => __( 'Speed (px/s)', 'wp-swiper' ),
		'type'    => 'number',
		'default' => 40,
		'min'     => 5,
		'max'     => 500,
		'step'    => 5,
		'range'   => array( 5, 200 ),
	),
	// The first lane's way; the labels are the rows', admin.js names them for
	// columns (bottom to top, top to bottom).
	'lanes_direction'   => array(
		'section' => 'layout',
		'effects' => array( 'lanes' ),
		'label'   => __( 'Scroll direction', 'wp-swiper' ),
		'type'    => 'select',
		'default' => 'normal',
		'choices' => array(
			'normal'  => __( 'Right to left', 'wp-swiper' ),
			'reverse' => __( 'Left to right', 'wp-swiper' ),
		),
		'help'    => __( 'Of the first lane (the top row, the left column).', 'wp-swiper' ),
	),
	'lanes_alternate'   => array(
		'section' => 'layout',
		'effects' => array( 'lanes' ),
		'label'   => __( 'Neighbours the other way', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => true,
		'help'    => __( 'Every other lane moves in the opposite direction. Off: all of them the same way.', 'wp-swiper' ),
	),
	// The whole of the lanes turned (°, per device): + clockwise.
	'lanes_tilt'        => array(
		'section'    => 'layout',
		'effects'    => array( 'lanes' ),
		'label'      => __( 'Tilt (°)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => -8,
		'min'        => -30,
		'max'        => 30,
		'step'       => 1,
		'range'      => array( -30, 30 ),
		'help'       => __( 'The lanes turned as a whole: + clockwise, 0 straight. They grow past the block\'s edges so that it stays filled.', 'wp-swiper' ),
	),
	// Its own (the Controls page is a slider's): the lanes stop where they
	// are while the pointer is over them.
	'lanes_pause'       => array(
		'section' => 'layout',
		'effects' => array( 'lanes' ),
		'label'   => __( 'Pause on hover', 'wp-swiper' ),
		'type'    => 'checkbox',
		'default' => false,
		'help'    => __( 'All the lanes stop where they are while the pointer is over them. Not for a background.', 'wp-swiper' ),
	),

	// Size block (after Height).
	'lanes_gap'         => array(
		'section'    => 'layout',
		'effects'    => array( 'lanes' ),
		'label'      => __( 'Gap (px)', 'wp-swiper' ),
		'type'       => 'number',
		'responsive' => true,
		'default'    => 16,
		'min'        => 0,
		'max'        => 100,
		'step'       => 1,
		'range'      => array( 0, 60 ),
		'help'       => __( 'Between the photos and between the lanes.', 'wp-swiper' ),
	),
	// Every photo of a lane as thick as the lane, as long as these make it
	// (Original: its own proportions).
	'lanes_ratio'       => array(
		'section' => 'layout',
		'effects' => array( 'lanes' ),
		'label'   => __( 'Image proportions', 'wp-swiper' ),
		'type'    => 'select',
		'default' => '4-3',
		'choices' => array(
			'original' => __( 'Original', 'wp-swiper' ),
			'1-1'      => '1:1',
			'4-3'      => '4:3',
			'3-2'      => '3:2',
			'16-9'     => '16:9',
			'3-4'      => '3:4',
			'9-16'     => '9:16',
		),
		'help'    => __( 'Width to height of every photo, cropped to fit. Original: each photo as its own proportions make it.', 'wp-swiper' ),
	),
);
