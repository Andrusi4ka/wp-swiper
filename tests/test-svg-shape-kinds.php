<?php
/**
 * WP_Swiper_Svg_Shape, the shapes and cases test-svg-shape.php leaves out
 * (audit 2026-12-01): ellipses, polygons, polylines, rounded and empty
 * rectangles, a drawing with no viewBox, the less usual transforms, the
 * fill rule from a style, arcs with no radius.
 */

class Test_WP_Swiper_Svg_Shape_Kinds extends WP_Swiper_TestCase {

	private function svg( $body, $view = 'viewBox="0 0 100 100"' ) {
		return '<svg xmlns="http://www.w3.org/2000/svg" ' . $view . '>' . $body . '</svg>';
	}

	// The window of this id.
	private function shape( $data, $id ) {
		foreach ( $data['shapes'] as $shape ) {
			if ( $id === $shape['id'] ) {
				return $shape;
			}
		}
		$this->fail( "No window $id." );
	}

	private function assertBox( $expected, $shape, $delta = 0.002 ) {
		foreach ( $expected as $i => $value ) {
			$this->assertEqualsWithDelta( $value, $shape['box'][ $i ], $delta, "box[$i] of {$shape['id']}" );
		}
	}

	public function test_ellipses_polygons_and_polylines() {
		$data = WP_Swiper_Svg_Shape::parse(
			$this->svg(
				'<ellipse id="oval" cx="50" cy="20" rx="40" ry="10"/>'
				. '<polygon id="tri" points="10,40 90,40 50,90"/>'
				. '<polyline id="open" points="0 95 20 95 20 100"/>'
				// Two points: no inside.
				. '<polygon id="line" points="0,0 10,10"/>'
			)
		);
		$this->assertCount( 3, $data['shapes'] );

		$oval = $this->shape( $data, 'oval' );
		$this->assertBox( array( 0.1, 0.1, 0.8, 0.2 ), $oval );
		$this->assertEqualsWithDelta( M_PI * 40 * 10 / 10000, $oval['area'], 0.003 );

		$tri = $this->shape( $data, 'tri' );
		$this->assertBox( array( 0.1, 0.4, 0.8, 0.5 ), $tri );
		$this->assertEqualsWithDelta( 0.5 * 80 * 50 / 10000, $tri['area'], 0.001 );
		$this->assertMatchesRegularExpression( '/^M(?: (?:[MLCZ]|-?\d+(?:\.\d+)?))+$/', $tri['d'] );

		// A polyline's inside is as if it were closed.
		$this->assertBox( array( 0, 0.95, 0.2, 0.05 ), $this->shape( $data, 'open' ) );
	}

	public function test_rectangles_rounded_and_empty() {
		$data = WP_Swiper_Svg_Shape::parse(
			$this->svg(
				'<rect id="round" x="10" y="10" width="40" height="20" rx="8"/>'
				// Only ry, larger than half of either side.
				. '<rect id="pill" x="10" y="50" width="80" height="20" ry="50"/>'
				. '<rect id="empty" x="0" y="0" width="0" height="10"/>'
			)
		);
		$this->assertSame( array( 'pill', 'round' ), wp_list_pluck( $data['shapes'], 'id' ) );

		$round = $this->shape( $data, 'round' );
		$this->assertBox( array( 0.1, 0.1, 0.4, 0.2 ), $round );
		// The corners cut off: (4 − π) r² less than the box.
		$this->assertEqualsWithDelta( ( 40 * 20 - ( 4 - M_PI ) * 64 ) / 10000, $round['area'], 0.001 );
		$this->assertStringContainsString( ' C ', $round['d'] );

		// Only ry: rx the same (50), each then at most half its side (40, 10),
		// as SVG says: an ellipse as large as the box.
		$pill = $this->shape( $data, 'pill' );
		$this->assertBox( array( 0.1, 0.5, 0.8, 0.2 ), $pill );
		$this->assertEqualsWithDelta( M_PI * 40 * 10 / 10000, $pill['area'], 0.002 );
	}

	public function test_a_drawing_without_a_viewbox() {
		// Its width and height, then.
		$sized = WP_Swiper_Svg_Shape::parse( $this->svg( '<rect id="a" x="20" y="10" width="40" height="40"/>', 'width="200" height="100"' ) );
		$this->assertSame( array( 200.0, 100.0 ), array( $sized['w'], $sized['h'] ) );
		$this->assertBox( array( 0.1, 0.1, 0.2, 0.4 ), $sized['shapes'][0] );

		// Neither: the shapes' own bounds.
		$bare = WP_Swiper_Svg_Shape::parse( $this->svg( '<rect id="a" x="20" y="10" width="40" height="40"/><rect id="b" x="80" y="30" width="20" height="40"/>', '' ) );
		$this->assertSame( array( 80.0, 60.0 ), array( $bare['w'], $bare['h'] ) );
		$this->assertBox( array( 0, 0, 0.5, 2 / 3 ), $this->shape( $bare, 'a' ) );
		$this->assertBox( array( 0.75, 1 / 3, 0.25, 2 / 3 ), $this->shape( $bare, 'b' ) );

		// A viewBox that is no area: as none.
		$flat = WP_Swiper_Svg_Shape::parse( $this->svg( '<rect id="a" x="0" y="0" width="10" height="10"/>', 'viewBox="0 0 0 100" width="20" height="20"' ) );
		$this->assertSame( array( 20.0, 20.0 ), array( $flat['w'], $flat['h'] ) );

		// Nothing with an area at all: no shapes.
		$this->assertNull( WP_Swiper_Svg_Shape::parse( $this->svg( '<rect x="0" y="0" width="0" height="0"/>', '' ) ) );
	}

	public function test_skews_a_matrix_and_a_rotation_about_a_point() {
		$transform = function ( $text ) {
			return array_map(
				function ( $n ) {
					return round( $n, 4 );
				},
				WP_Swiper_Svg_Shape::transform( $text )
			);
		};
		$this->assertSame( array( 1.0, 0.0, 1.0, 1.0, 0.0, 0.0 ), $transform( 'skewX(45)' ) );
		$this->assertSame( array( 1.0, 1.0, 0.0, 1.0, 0.0, 0.0 ), $transform( 'skewY(45)' ) );
		$this->assertSame( array( 2.0, 0.0, 0.0, 3.0, 5.0, 6.0 ), $transform( 'matrix(2 0 0 3 5 6)' ) );
		// A matrix of fewer than six numbers: none.
		$this->assertSame( array( 1.0, 0.0, 0.0, 1.0, 0.0, 0.0 ), $transform( 'matrix(2 0 0)' ) );
		$this->assertSame( array( 2.0, 0.0, 0.0, 2.0, 0.0, 0.0 ), $transform( 'scale(2)' ) );

		// Half a turn about (50, 50): the square moves to the other corner.
		$data = WP_Swiper_Svg_Shape::parse( $this->svg( '<rect id="a" x="0" y="0" width="20" height="20" transform="rotate(180 50 50)"/>' ) );
		$this->assertBox( array( 0.8, 0.8, 0.2, 0.2 ), $data['shapes'][0] );
	}

	public function test_the_fill_rule_from_a_style_or_a_class() {
		$ring = 'M0 0 L100 0 L100 100 L0 100 Z M25 25 L75 25 L75 75 L25 75 Z';
		$data = WP_Swiper_Svg_Shape::parse(
			$this->svg(
				'<style>.hole { fill-rule: evenodd }</style>'
				. '<path id="styled" style="fill-rule: evenodd" d="' . $ring . '"/>'
				. '<path id="classed" class="hole" d="' . $ring . '"/>'
				. '<path id="plain" d="' . $ring . '"/>'
			)
		);
		$this->assertSame( 'evenodd', $this->shape( $data, 'styled' )['rule'] );
		$this->assertSame( 'evenodd', $this->shape( $data, 'classed' )['rule'] );
		$this->assertSame( 'nonzero', $this->shape( $data, 'plain' )['rule'] );
	}

	public function test_an_arc_without_a_radius_is_a_line() {
		$parts = WP_Swiper_Svg_Shape::parse_path( 'M10 10 A0 5 0 0 1 50 10 L50 50 Z' );
		$this->assertCount( 1, $parts );
		$this->assertSame( array( 'L', 50.0, 10.0 ), array_map( array( $this, 'number' ), $parts[0][2][0] ) );

		// A full turn's sweep both ways: the same area.
		$cw  = WP_Swiper_Svg_Shape::parse( $this->svg( '<path id="a" d="M10 50 A40 40 0 1 1 90 50 A40 40 0 1 1 10 50 Z"/>' ) );
		$ccw = WP_Swiper_Svg_Shape::parse( $this->svg( '<path id="a" d="M10 50 A40 40 0 1 0 90 50 A40 40 0 1 0 10 50 Z"/>' ) );
		$this->assertEqualsWithDelta( M_PI * 1600 / 10000, $cw['shapes'][0]['area'], 0.003 );
		$this->assertEqualsWithDelta( $cw['shapes'][0]['area'], $ccw['shapes'][0]['area'], 0.001 );
	}

	public function number( $value ) {
		return is_numeric( $value ) ? (float) $value : $value;
	}
}
