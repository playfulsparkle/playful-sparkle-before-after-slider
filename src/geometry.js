/**
 * Calculate the clip polygon and divider line for diagonal orientation.
 *
 * Invalid values use the 50 percent midpoint fallback; finite numeric strings
 * and numbers are accepted and clamped to the 0-100 range.
 *
 * @param {number|string|null|undefined} position Percentage position.
 * @return {{clipPath: string, line: {x1: number, y1: number, x2: number, y2: number}}}
 * CSS polygon and SVG line coordinates.
 */
export function getDiagonalGeometry( position ) {
	let safePosition = 50;
	const isNumericString =
		typeof position === 'string' &&
		position.trim() !== '' &&
		Number.isFinite( Number( position ) );
	const isNumeric =
		typeof position === 'number'
			? Number.isFinite( position )
			: isNumericString;

	if ( isNumeric ) {
		safePosition = Math.min(
			100,
			Math.max(
				0,
				typeof position === 'number' ? position : Number( position )
			)
		);
	}
	const progress = Math.min( 100, Math.max( 0, safePosition ) ) / 100;
	const edge = progress * 2;
	const points =
		progress <= 0.5
			? [
					[ 0, 0 ],
					[ edge * 100, 0 ],
					[ 0, edge * 100 ],
				]
			: [
					[ 0, 0 ],
					[ 100, 0 ],
					[ 100, ( edge - 1 ) * 100 ],
					[ ( edge - 1 ) * 100, 100 ],
					[ 0, 100 ],
				];
	const line =
		progress <= 0.5
			? {
					x1: edge * 100,
					y1: 0,
					x2: 0,
					y2: edge * 100,
				}
			: {
					x1: 100,
					y1: ( edge - 1 ) * 100,
					x2: ( edge - 1 ) * 100,
					y2: 100,
				};

	return {
		clipPath: `polygon(${ points.map( ( [ x, y ] ) => `${ x }% ${ y }%` ).join( ', ' ) })`,
		line,
	};
}

/**
 * Calculate the divider line and optional image clip for a slider orientation.
 *
 * @param {number|string|null|undefined}       position    Percentage position.
 * @param {'horizontal'|'vertical'|'diagonal'} orientation Slider orientation.
 * @return {{clipPath: string, line: {x1: number, y1: number, x2: number, y2: number}}}
 * Orientation-specific geometry.
 */
export function getSliderGeometry( position, orientation ) {
	let safePosition = 50;
	let numericPosition = NaN;
	if ( typeof position === 'number' ) {
		numericPosition = position;
	} else if ( typeof position === 'string' && position.trim() !== '' ) {
		numericPosition = Number( position );
	}

	if ( Number.isFinite( numericPosition ) ) {
		safePosition = Math.min( 100, Math.max( 0, numericPosition ) );
	}

	if ( orientation === 'vertical' ) {
		return {
			clipPath: '',
			line: { x1: 0, y1: safePosition, x2: 100, y2: safePosition },
		};
	}
	if ( orientation === 'diagonal' ) {
		return getDiagonalGeometry( safePosition );
	}
	return {
		clipPath: '',
		line: { x1: safePosition, y1: 0, x2: safePosition, y2: 100 },
	};
}

/**
 * Convert pointer coordinates into an orientation-specific slider value.
 *
 * @param {number}                                                          clientX     Pointer viewport X coordinate.
 * @param {number}                                                          clientY     Pointer viewport Y coordinate.
 * @param {{left: number, top: number, width: number, height: number}|null} rect
 *                                                                                      Frame bounds.
 * @param {'horizontal'|'vertical'|'diagonal'}                              orientation Slider orientation.
 * @return {number|null} Slider percentage, or null when the frame cannot be measured.
 */
export function getPointerSliderValue( clientX, clientY, rect, orientation ) {
	if ( ! rect || ! rect.width ) {
		return null;
	}

	const x = ( clientX - rect.left ) / rect.width;
	const y = rect.height ? ( clientY - rect.top ) / rect.height : 0;

	if ( orientation === 'vertical' ) {
		return y * 100;
	}
	if ( orientation === 'diagonal' ) {
		return ( ( x + y ) / 2 ) * 100;
	}
	return x * 100;
}
