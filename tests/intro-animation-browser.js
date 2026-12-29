/**
 * Run after building: node tests\intro-animation-browser.js
 * Requires Google Chrome and the Playwright bundled with @wordpress/scripts.
 */
const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );
const { chromium } = require(
	require.resolve( '@playwright/test', {
		paths: [ require.resolve( '@wordpress/scripts/package.json' ) ],
	} )
);

const build = path.join( __dirname, '..', 'build' );
const image =
	'data:image/svg+xml,' +
	encodeURIComponent(
		'<svg xmlns="http://www.w3.org/2000/svg" width="500" height="160"><rect width="500" height="160" fill="red"/></svg>'
	);

async function setup( page, orientation, position ) {
	await page.setContent( `
		<div class="ps-ba__frame" dir="ltr" data-ps-ba data-intro-animation="true"
			data-orientation="${ orientation }" data-position="${ position }"
			style="width: 500px; --ps-ba-pos: ${ position }%">
			<img class="ps-ba__img ps-ba__img--after" src="${ image }">
			<img class="ps-ba__img ps-ba__img--before" src="${ image }">
			<svg class="ps-ba__line" viewBox="0 0 100 100" preserveAspectRatio="none"><line></line></svg>
			<div class="ps-ba__handle"></div>
		</div>
	` );
	await page.addStyleTag( { path: path.join( build, 'style-index.css' ) } );
	await page.evaluate( () => {
		window.CSS.registerProperty = undefined;
	} );
	await page.addScriptTag( { path: path.join( build, 'view.js' ) } );
}

async function measure( page ) {
	return page.evaluate( () => {
		const frame = document.querySelector( '.ps-ba__frame' );
		const handle = frame.querySelector( '.ps-ba__handle' );
		const imageElement = frame.querySelector( '.ps-ba__img--before' );
		const line = frame.querySelector( '.ps-ba__line line' );
		const svg = frame.querySelector( '.ps-ba__line' );
		const bounds = frame.getBoundingClientRect();
		const animations = frame.getAnimations( { subtree: true } );
		animations.forEach( ( animation ) => animation.pause() );
		const samples = [];

		for ( let time = 0; time <= 5980; time += 20 ) {
			animations.forEach( ( animation ) => {
				animation.currentTime = time;
			} );
			const handleBounds = handle.getBoundingClientRect();
			const x =
				( ( handleBounds.left + handleBounds.width / 2 - bounds.left ) /
					bounds.width ) *
				100;
			const y =
				( ( handleBounds.top + handleBounds.height / 2 - bounds.top ) /
					bounds.height ) *
				100;
			const point = svg.createSVGPoint();
			point.x = Number( line.getAttribute( 'x1' ) );
			point.y = Number( line.getAttribute( 'y1' ) );
			const linePoint = point.matrixTransform( line.getScreenCTM() );
			const lineX =
				( ( linePoint.x - bounds.left ) / bounds.width ) * 100;
			const lineY =
				( ( linePoint.y - bounds.top ) / bounds.height ) * 100;
			const clip = window.getComputedStyle( imageElement ).clipPath;
			const orientation = frame.dataset.orientation;
			const position = orientation === 'vertical' ? y : x;
			let linePosition = lineX;
			let clipPosition;
			if ( orientation === 'vertical' ) {
				linePosition = lineY;
			} else if ( orientation === 'diagonal' ) {
				linePosition = ( lineX + lineY ) / 2;
			}
			if ( orientation === 'diagonal' ) {
				const coordinates = Array.from(
					clip.matchAll( /(-?[\d.]+)(?:px|%)/g ),
					( match ) => Number( match[ 1 ] )
				);
				clipPosition = coordinates[ 2 ] / 2;
			} else {
				clipPosition = 100 - Number( clip.match( /([\d.]+)%/ )[ 1 ] );
			}
			samples.push( { time, position, linePosition, clipPosition } );
		}
		return samples;
	} );
}

async function main() {
	const browser = await chromium.launch( { channel: 'chrome' } );
	try {
		for ( const [ orientation, initial ] of [
			[ 'horizontal', 35 ],
			[ 'vertical', 65 ],
			[ 'diagonal', 50 ],
			[ 'diagonal', 5 ],
			[ 'diagonal', 95 ],
		] ) {
			const page = await browser.newPage( {
				reducedMotion: 'no-preference',
			} );
			await setup( page, orientation, initial );
			await page.waitForSelector( '.is-intro-animating' );
			const samples = await measure( page );
			const first = samples[ 0 ].position;
			const last = samples[ samples.length - 1 ].position;
			assert.ok( Math.abs( first - initial ) < 0.03 );
			assert.ok( Math.abs( last - initial ) < 0.03 );
			for ( let index = 0; index < samples.length; index++ ) {
				const sample = samples[ index ];
				assert.ok(
					Math.abs( sample.position - sample.linePosition ) < 0.03,
					`${ orientation }: divider out of sync at ${ sample.time }ms`
				);
				assert.ok(
					Math.abs( sample.position - sample.clipPosition ) < 0.03,
					`${ orientation }: reveal out of sync at ${ sample.time }ms`
				);
				if ( index ) {
					assert.ok(
						Math.abs(
							sample.position - samples[ index - 1 ].position
						) < 0.7,
						`${ orientation }: position jumped at ${ sample.time }ms`
					);
				}
			}
			assert.ok(
				samples[ 18 ].position > first,
				`${ orientation }: position did not interpolate`
			);
			assert.ok( samples[ 6 ].position > first );
			assert.ok( samples[ 12 ].position > samples[ 6 ].position );

			const cancellation = await page.evaluate( () => {
				const frame = document.querySelector( '.ps-ba__frame' );
				const handle = frame.querySelector( '.ps-ba__handle' );
				frame
					.getAnimations( { subtree: true } )
					.forEach( ( animation ) => {
						animation.currentTime = 1100;
					} );
				const before = handle.getBoundingClientRect();
				frame.dispatchEvent(
					new window.PointerEvent( 'pointerdown', {
						bubbles: true,
						pointerType: 'touch',
						pointerId: 1,
						isPrimary: true,
					} )
				);
				const after = handle.getBoundingClientRect();
				return {
					dx: Math.abs( before.left - after.left ),
					dy: Math.abs( before.top - after.top ),
					running: frame.classList.contains( 'is-intro-animating' ),
				};
			} );
			assert.ok( cancellation.dx < 0.1 && cancellation.dy < 0.1 );
			assert.equal( cancellation.running, false );
			await page.close();
		}

		const page = await browser.newPage( {
			reducedMotion: 'no-preference',
		} );
		await setup( page, 'diagonal', 35 );
		await page.waitForSelector( '.is-intro-animating' );
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.waitForFunction(
			() =>
				! document
					.querySelector( '.ps-ba__frame' )
					.classList.contains( 'is-intro-animating' )
		);
		assert.equal(
			await page
				.locator( '.ps-ba__handle' )
				.evaluate(
					( handle ) =>
						window.getComputedStyle( handle ).animationName
				),
			'none'
		);
		await page.close();
		process.stdout.write(
			'Browser animation interpolation checks passed.\n'
		);
	} finally {
		await browser.close();
	}
}

main().catch( ( error ) => {
	process.stderr.write( `${ error.stack || error }\n` );
	process.exitCode = 1;
} );
