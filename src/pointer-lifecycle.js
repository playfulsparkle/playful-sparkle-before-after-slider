export function cancelPendingPointerUpdate( state, cancelAnimationFrame ) {
	if ( state.frameRequest ) {
		cancelAnimationFrame( state.frameRequest );
		state.frameRequest = 0;
	}
	state.pendingPosition = null;
}
