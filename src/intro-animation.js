export function clampIntroPosition( value ) {
	return Math.min( 100, Math.max( 0, value ) );
}

export function getIntroPositions( initialPosition ) {
	const initial = clampIntroPosition( initialPosition );
	const first = clampIntroPosition( initial + 12 );
	const second = clampIntroPosition( initial - 12 );

	return [ initial, first, second ];
}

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
