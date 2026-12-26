/* global describe, test, expect, jest */
import { cancelPendingPointerUpdate } from './pointer-lifecycle';

describe( 'cancelPendingPointerUpdate', () => {
	test.each( [ 'pointerup', 'pointercancel', 'lostpointercapture' ] )(
		'clears scheduled work for %s',
		() => {
			const cancelAnimationFrame = jest.fn();
			const state = {
				frameRequest: 42,
				pendingPosition: { clientX: 20, clientY: 30 },
			};

			cancelPendingPointerUpdate( state, cancelAnimationFrame );

			expect( cancelAnimationFrame ).toHaveBeenCalledWith( 42 );
			expect( state.frameRequest ).toBe( 0 );
			expect( state.pendingPosition ).toBeNull();
		}
	);
} );
