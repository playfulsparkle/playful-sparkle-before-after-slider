/**
 * Cancel a pending animation-frame pointer update and clear captured coordinates.
 *
 * @param {{frameRequest: number, pendingPosition: {clientX: number, clientY: number}|null}} state
 *                                                                                                                Mutable pointer-update state.
 * @param {(handle: number) => void}                                                         cancelAnimationFrame
 *                                                                                                                Browser-compatible animation-frame cancellation function.
 * @return {void}
 */
export function cancelPendingPointerUpdate( state, cancelAnimationFrame ) {
	if ( state.frameRequest ) {
		cancelAnimationFrame( state.frameRequest );
		state.frameRequest = 0;
	}
	state.pendingPosition = null;
}
