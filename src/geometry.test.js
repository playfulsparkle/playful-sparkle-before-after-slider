import {
	getDiagonalGeometry,
	getSliderGeometry,
	getPointerSliderValue,
} from './geometry';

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
			const expected =
				position < 0
					? {
							clipPath: 'polygon(0% 0%, 0% 0%, 0% 0%)',
							line: { x1: 0, y1: 0, x2: 0, y2: 0 },
						}
					: {
							clipPath:
								'polygon(0% 0%, 100% 0%, 100% 100%, 100% 100%, 0% 100%)',
							line: { x1: 100, y1: 100, x2: 100, y2: 100 },
						};
			expect( getDiagonalGeometry( position ) ).toEqual( expected );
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
		expect( getDiagonalGeometry( position ) ).toEqual( {
			clipPath: 'polygon(0% 0%, 100% 0%, 0% 100%)',
			line: { x1: 100, y1: 0, x2: 0, y2: 100 },
		} );
	} );

	describe( 'getSliderGeometry', () => {
		test( 'returns horizontal geometry', () => {
			expect( getSliderGeometry( 35, 'horizontal' ) ).toEqual( {
				clipPath: '',
				line: { x1: 35, y1: 0, x2: 35, y2: 100 },
			} );
		} );

		describe( 'getPointerSliderValue', () => {
			const rect = { left: 100, top: 50, width: 200, height: 100 };

			test( 'converts horizontal pointer coordinates', () => {
				expect(
					getPointerSliderValue( 150, 100, rect, 'horizontal' )
				).toBe( 25 );
			} );

			test( 'converts vertical pointer coordinates', () => {
				expect(
					getPointerSliderValue( 150, 100, rect, 'vertical' )
				).toBe( 50 );
			} );

			test( 'converts diagonal pointer coordinates', () => {
				expect(
					getPointerSliderValue( 200, 100, rect, 'diagonal' )
				).toBe( 50 );
			} );

			test( 'returns null for an unavailable frame width', () => {
				expect(
					getPointerSliderValue( 150, 100, null, 'horizontal' )
				).toBeNull();
			} );
		} );

		test( 'returns vertical geometry', () => {
			expect( getSliderGeometry( '65', 'vertical' ) ).toEqual( {
				clipPath: '',
				line: { x1: 0, y1: 65, x2: 100, y2: 65 },
			} );
		} );

		test( 'returns diagonal geometry', () => {
			expect( getSliderGeometry( 25, 'diagonal' ) ).toEqual( {
				clipPath: 'polygon(0% 0%, 50% 0%, 0% 50%)',
				line: { x1: 50, y1: 0, x2: 0, y2: 50 },
			} );
		} );

		test( 'uses the same 50-percent fallback for invalid values', () => {
			expect( getSliderGeometry( 'invalid', 'horizontal' ) ).toEqual( {
				clipPath: '',
				line: { x1: 50, y1: 0, x2: 50, y2: 100 },
			} );
		} );
	} );

	test.each( [
		[ '25', 25 ],
		[ '75', 75 ],
	] )( 'accepts numeric string %p', ( position, expectedPosition ) => {
		const expected =
			expectedPosition === 25
				? {
						clipPath: 'polygon(0% 0%, 50% 0%, 0% 50%)',
						line: { x1: 50, y1: 0, x2: 0, y2: 50 },
					}
				: {
						clipPath:
							'polygon(0% 0%, 100% 0%, 100% 50%, 50% 100%, 0% 100%)',
						line: { x1: 100, y1: 50, x2: 50, y2: 100 },
					};
		expect( getDiagonalGeometry( position ) ).toEqual( expected );
	} );
} );
