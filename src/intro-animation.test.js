import {
	getIntroPositions,
	getIntroClip,
	getImageLoadingState,
} from './intro-animation';

describe( 'getIntroPositions', () => {
	test.each( [
		[ 50, [ 50, 62, 38 ] ],
		[ 90, [ 90, 100, 78 ] ],
		[ 10, [ 10, 22, 0 ] ],
	] )( 'produces bounded extrema from %i%%', ( initial, expected ) => {
		expect( getIntroPositions( initial ) ).toEqual( expected );
	} );

	test( 'preserves the configured starting position', () => {
		const positions = getIntroPositions( 35 );
		expect( positions[ 0 ] ).toBe( 35 );
	} );
} );

describe( 'getIntroClip', () => {
	test( 'keeps diagonal polygons interpolable across the midpoint', () => {
		expect( getIntroClip( 38, 'diagonal' ) ).toBe(
			'polygon(0% 0%, 76% 0%, 0% 76%)'
		);
		expect( getIntroClip( 62, 'diagonal' ) ).toBe(
			'polygon(0% 0%, 124% 0%, 0% 124%)'
		);
	} );
} );

describe( 'getImageLoadingState', () => {
	test( 'waits until both images are complete', () => {
		expect(
			getImageLoadingState( [
				{ complete: true, naturalWidth: 100 },
				{ complete: false, naturalWidth: 0 },
			] )
		).toEqual( { ready: false, failed: false, pending: true } );
	} );

	test( 'blocks animation after an image failure', () => {
		expect(
			getImageLoadingState( [
				{ complete: true, naturalWidth: 100 },
				{ complete: true, naturalWidth: 0 },
			] )
		).toEqual( { ready: false, failed: true, pending: false } );
	} );

	test( 'is ready only when both images loaded', () => {
		expect(
			getImageLoadingState( [
				{ complete: true, naturalWidth: 100 },
				{ complete: true, naturalWidth: 200 },
			] )
		).toEqual( { ready: true, failed: false, pending: false } );
	} );
} );
