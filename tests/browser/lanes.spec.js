// Lanes (cases.php "lanes", "lanes-columns"; 2026-12-01, the audit): the
// lanes fill the block whatever the tilt, neighbours move the other way,
// copies are hidden from screen readers, hover and the lightbox stop them,
// reduced motion keeps them still, and Swiper is not loaded.
const { test, expect } = require( '@playwright/test' );

const FIXTURE = '/wp-content/plugins/' + require( 'path' ).basename( require( 'path' ).resolve( __dirname, '../..' ) ) + '/tests/browser/fixture.php';

async function open( page, name ) {
	const errors = [];
	const files = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'console', ( message ) => {
		if ( 'error' === message.type() ) {
			errors.push( message.text() );
		}
	} );
	page.on( 'request', ( request ) => files.push( request.url() ) );
	await page.goto( FIXTURE + '?case=' + name );
	await page.waitForSelector( '.wp-swiper--effect-lanes.wp-swiper--ready .wp-swiper-lanes__lane' );
	return { errors, files };
}

// Each lane's track: where it is along its lane now, and whether it moves.
function tracks( page ) {
	return page.$$eval( '.wp-swiper-lanes__track', ( list ) => list.map( ( track ) => {
		const m = new DOMMatrix( getComputedStyle( track ).transform );
		const animation = track.getAnimations()[ 0 ];
		return { x: m.m41, y: m.m42, state: animation ? animation.playState : 'none' };
	} ) );
}

test.describe( 'moving', () => {
	test.use( { contextOptions: { reducedMotion: 'no-preference' } } );

	test( 'rows: no Swiper, neighbours the other way, the block covered, copies hidden', async ( { page } ) => {
		const { errors, files } = await open( page, 'lanes' );
		expect( errors ).toEqual( [] );
		expect( files.some( ( url ) => /\/lanes\.js/.test( url ) ) ).toBe( true );
		expect( files.some( ( url ) => /swiper-bundle/.test( url ) ) ).toBe( false );

		// The tilt takes more lanes than the 3 set (the corners); every one moving.
		const before = await tracks( page );
		expect( before.length ).toBeGreaterThanOrEqual( 3 );
		expect( before.every( ( lane ) => 'running' === lane.state ) ).toBe( true );
		await page.waitForTimeout( 400 );
		const after = await tracks( page );
		const steps = after.map( ( lane, i ) => lane.x - before[ i ].x );
		// Each moved (a loop may wrap round: its sign then flips, not its size).
		steps.forEach( ( step ) => expect( Math.abs( step ) ).toBeGreaterThan( 5 ) );
		// Neighbours the other way: alternate signs (a wrapped one aside, rare in 0.4 s).
		const signs = steps.map( Math.sign );
		let opposite = 0;
		for ( let i = 1; i < signs.length; i++ ) {
			opposite += signs[ i ] !== signs[ i - 1 ] ? 1 : 0;
		}
		expect( opposite ).toBeGreaterThanOrEqual( signs.length - 2 );

		// The stage, turned, leaves no corner of the block empty.
		const covered = await page.evaluate( () => {
			const block = document.querySelector( '.wp-swiper-lanes' ).getBoundingClientRect();
			const points = [ [ 2, 2 ], [ block.width - 2, 2 ], [ 2, block.height - 2 ], [ block.width - 2, block.height - 2 ], [ block.width / 2, block.height / 2 ] ];
			return points.map( ( [ x, y ] ) => {
				const hit = document.elementFromPoint( block.left + x, block.top + y );
				// The turned stage under it (a lane, or the gap between two), not the bare block.
				return !! ( hit && hit.closest( '.wp-swiper-lanes__stage' ) );
			} );
		} );
		expect( covered ).toEqual( [ true, true, true, true, true ] );

		// One set of the 6 photos per lane for screen readers; the copies hidden.
		const counts = await page.$$eval( '.wp-swiper-lanes__track', ( list ) => list.map( ( track ) => ( {
			shown: track.querySelectorAll( '.swiper-slide:not([aria-hidden="true"])' ).length,
			copies: track.querySelectorAll( '.swiper-slide[aria-hidden="true"]' ).length,
		} ) ) );
		counts.forEach( ( lane ) => {
			expect( lane.shown ).toBeGreaterThan( 0 );
			expect( lane.shown ).toBeLessThanOrEqual( 6 );
			expect( lane.copies ).toBeGreaterThanOrEqual( lane.shown );
		} );
	} );

	test( 'hover and the lightbox stop every lane', async ( { page } ) => {
		await open( page, 'lanes' );
		const block = page.locator( '.wp-swiper-lanes' );
		await block.hover( { position: { x: 30, y: 30 } } );
		await expect.poll( async () => ( await tracks( page ) ).every( ( lane ) => 'paused' === lane.state ) ).toBe( true );
		await page.mouse.move( 0, 0 );
		await expect.poll( async () => ( await tracks( page ) ).every( ( lane ) => 'running' === lane.state ) ).toBe( true );

		// A copy clicked: the lightbox with each photo once, from the one clicked.
		const copy = page.locator( '.wp-swiper-lanes__track .swiper-slide[aria-hidden="true"]' ).first();
		const index = Number( await copy.getAttribute( 'data-wp-swiper-index' ) );
		await copy.dispatchEvent( 'click' );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toBeVisible();
		await expect( page.locator( '.wp-swiper-lightbox__counter' ) ).toHaveText( ( index + 1 ) + ' / 6' );
		expect( ( await tracks( page ) ).every( ( lane ) => 'paused' === lane.state ) ).toBe( true );
		await page.keyboard.press( 'Escape' );
		await expect( page.locator( '.wp-swiper-lightbox' ) ).toHaveCount( 0 );
		await expect.poll( async () => ( await tracks( page ) ).every( ( lane ) => 'running' === lane.state ) ).toBe( true );
	} );

	test( 'columns: upright lanes, moving up and down, as many as set for the device', async ( { page }, testInfo ) => {
		const { errors } = await open( page, 'lanes-columns' );
		expect( errors ).toEqual( [] );
		const lanes = await page.$$eval( '.wp-swiper-lanes__lane', ( list ) => list.map( ( lane ) => lane.getBoundingClientRect() ) );
		// No tilt: just the lanes set (3; 2 on a phone), taller than wide.
		expect( lanes.length ).toBe( 'mobile' === testInfo.project.name ? 2 : 3 );
		lanes.forEach( ( box ) => expect( box.height ).toBeGreaterThan( box.width ) );
		// Each photo 3:4.
		const photo = await page.locator( '.wp-swiper-lanes__track .swiper-slide' ).first().boundingBox();
		expect( photo.width / photo.height ).toBeCloseTo( 0.75, 1 );

		const before = await tracks( page );
		await page.waitForTimeout( 400 );
		const after = await tracks( page );
		after.forEach( ( lane, i ) => {
			expect( lane.x ).toBe( before[ i ].x );
			expect( Math.abs( lane.y - before[ i ].y ) ).toBeGreaterThan( 5 );
		} );
	} );
} );

test.describe( 'reduced motion', () => {
	// A context option (playwright.config.js's top-level reducedMotion is not applied).
	test.use( { contextOptions: { reducedMotion: 'reduce' } } );

	test( 'the lanes stand still', async ( { page } ) => {
		const { errors } = await open( page, 'lanes' );
		expect( errors ).toEqual( [] );
		const list = await tracks( page );
		expect( list.length ).toBeGreaterThanOrEqual( 3 );
		expect( list.map( ( lane ) => lane.state ) ).toEqual( list.map( () => 'none' ) );
	} );
} );
