/**
 * Bound an introductory-animation position to the slider percentage range.
 *
 * @param {number} value Percentage position.
 * @return {number} Position constrained to 0 through 100.
 */
export function clampIntroPosition( value ) {
	return Math.min( 100, Math.max( 0, value ) );
}

/**
 * Derive the initial and neighboring keyframe positions for intro animation.
 *
 * @param {number} initialPosition Configured starting percentage.
 * @return {[number, number, number]} Initial, +12%, and -12% positions.
 */
export function getIntroPositions( initialPosition ) {
	const initial = clampIntroPosition( initialPosition );
	const first = clampIntroPosition( initial + 12 );
	const second = clampIntroPosition( initial - 12 );

	return [ initial, first, second ];
}

/**
 * Create an orientation-specific CSS clip value for an animation keyframe.
 *
 * @param {number}                             position    Percentage position.
 * @param {'horizontal'|'vertical'|'diagonal'} orientation Slider orientation.
 * @return {string} CSS `inset()` or `polygon()` value.
 */
export function getIntroClip( position, orientation ) {
	if ( orientation === 'vertical' ) {
		return `inset(0 0 ${ 100 - position }% 0)`;
	}
	if ( orientation === 'diagonal' ) {
		const edge = position * 2;
		return `polygon(0% 0%, ${ edge }% 0%, 0% ${ edge }%)`;
	}
	return `inset(0 ${ 100 - position }% 0 0)`;
}

/**
 * Summarize loading state for the two images used by the introductory effect.
 *
 * @param {ArrayLike<HTMLImageElement>} images Image elements to inspect.
 * @return {{ready: boolean, failed: boolean, pending: boolean}}
 * Aggregate readiness, failure and pending flags.
 */
export function getImageLoadingState( images ) {
	let failed = false;
	let pending = false;

	images.forEach( ( image ) => {
		if ( ! image.complete ) {
			pending = true;
			return;
		}
		if ( image.naturalWidth === 0 ) {
			failed = true;
		}
	} );

	return {
		ready: ! failed && ! pending,
		failed,
		pending,
	};
}
