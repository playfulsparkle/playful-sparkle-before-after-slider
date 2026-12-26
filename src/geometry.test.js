/* global describe, test, expect */
import { getDiagonalGeometry } from './geometry';

describe( 'getDiagonalGeometry', () => {
	test.each( [
		[ 0, 'polygon(0% 0%, 0% 0%, 0% 0%)', { x1: 0, y1: 0, x2: 0, y2: 0 } ],
		[
			25,
			'polygon(0% 0%, 50% 0%, 0% 50%)',
			{ x1: 50, y1: 0, x2: 0, y2: 50 },
		],
		[
			50,
			'polygon(0% 0%, 100% 0%, 0% 100%)',
			{ x1: 100, y1: 0, x2: 0, y2: 100 },
		],
		[
			75,
			'polygon(0% 0%, 100% 0%, 100% 50%, 50% 100%, 0% 100%)',
			{ x1: 100, y1: 50, x2: 50, y2: 100 },
		],
		[
			100,
			'polygon(0% 0%, 100% 0%, 100% 100%, 100% 100%, 0% 100%)',
			{ x1: 100, y1: 100, x2: 100, y2: 100 },
		],
	] )( 'returns exact geometry at %i%%', ( position, clipPath, line ) => {
		expect( getDiagonalGeometry( position ) ).toEqual( {
			clipPath,
			line,
		} );
	} );

	test.each( [ -20, 120 ] )(
		'clamps out-of-range position %i',
		( position ) => {
			const geometry = getDiagonalGeometry( position );
			const expected = getDiagonalGeometry( position < 0 ? 0 : 100 );
			expect( geometry ).toEqual( expected );
		}
	);

	test.each( [
		null,
		undefined,
		'',
		'   ',
		'invalid',
		NaN,
		Infinity,
		-Infinity,
	] )( 'uses exact fallback geometry for invalid value %p', ( position ) => {
		expect( getDiagonalGeometry( position ) ).toEqual(
			getDiagonalGeometry( 50 )
		);
	} );

	test.each( [
		[ '25', 25 ],
		[ '75', 75 ],
	] )( 'accepts numeric string %p', ( position, expectedPosition ) => {
		expect( getDiagonalGeometry( position ) ).toEqual(
			getDiagonalGeometry( expectedPosition )
		);
	} );
} );
