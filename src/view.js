/**
 * Before/After Slider – front-end behaviour.
 * Vanilla JS, no dependencies. Pointer Events cover mouse, touch and pen.
 * Keyboard support follows the ARIA "slider" pattern.
 */
import { getDiagonalGeometry } from './geometry';
import { cancelPendingPointerUpdate } from './pointer-lifecycle';

( function () {
	'use strict';

	const SMALL_STEP = 1;
	const LARGE_STEP = 10;

	function clamp( value ) {
		return Math.min( 100, Math.max( 0, value ) );
	}

	function init( frame ) {
		if ( frame.classList.contains( 'is-ready' ) ) {
			return;
		}

		const handle = frame.querySelector( '.ps-ba__handle' );
		if ( ! handle ) {
			return;
		}

		const label = frame.dataset.label || 'Image comparison slider';
		const template =
			frame.dataset.valuetext ||
			'Showing {before}% before, {after}% after';
		const orientation = [ 'vertical', 'diagonal' ].includes(
			frame.dataset.orientation
		)
			? frame.dataset.orientation
			: 'horizontal';
		const beforeImage = frame.querySelector( '.ps-ba__img--before' );
		let divider = frame.querySelector( '.ps-ba__line line' );
		if ( ! divider ) {
			const dividerContainer = frame.querySelector( '.ps-ba__line' );
			if ( dividerContainer ) {
				const svg = document.createElementNS(
					'http://www.w3.org/2000/svg',
					'svg'
				);
				svg.setAttribute( 'class', 'ps-ba__line' );
				svg.setAttribute( 'viewBox', '0 0 100 100' );
				svg.setAttribute( 'preserveAspectRatio', 'none' );
				svg.setAttribute( 'aria-hidden', 'true' );
				const line = document.createElementNS(
					'http://www.w3.org/2000/svg',
					'line'
				);
				svg.appendChild( line );
				dividerContainer.parentNode.replaceChild(
					svg,
					dividerContainer
				);
				divider = line;
			}
		}

		let value = clamp( parseFloat( frame.dataset.position ) );
		if ( Number.isNaN( value ) ) {
			value = 50;
		}

		let rect = null;
		let pointerId = null;
		let pendingPosition = null;
		let frameRequest = 0;

		function render() {
			frame.style.setProperty( '--ps-ba-pos', value + '%' );
			if ( orientation === 'diagonal' ) {
				const geometry = getDiagonalGeometry( value );
				beforeImage.style.clipPath = geometry.clipPath;
				Object.keys( geometry.line ).forEach( ( coordinate ) => {
					divider.setAttribute(
						coordinate,
						String( geometry.line[ coordinate ] )
					);
				} );
			} else if ( orientation === 'vertical' ) {
				divider.setAttribute( 'x1', '0' );
				divider.setAttribute( 'y1', String( value ) );
				divider.setAttribute( 'x2', '100' );
				divider.setAttribute( 'y2', String( value ) );
			} else {
				divider.setAttribute( 'x1', String( value ) );
				divider.setAttribute( 'y1', '0' );
				divider.setAttribute( 'x2', String( value ) );
				divider.setAttribute( 'y2', '100' );
			}
			const now = Math.round( value );
			handle.setAttribute( 'aria-valuenow', String( now ) );
			handle.setAttribute(
				'aria-valuetext',
				template
					.replace( '{before}', String( now ) )
					.replace( '{after}', String( 100 - now ) )
			);
		}

		function setValue( next ) {
			value = clamp( next );
			render();
		}

		function setFromClientPosition( clientX, clientY ) {
			if ( ! rect || ! rect.width ) {
				return;
			}
			const x = ( clientX - rect.left ) / rect.width;
			const y = rect.height ? ( clientY - rect.top ) / rect.height : 0;

			if ( orientation === 'vertical' ) {
				setValue( y * 100 );
			} else if ( orientation === 'diagonal' ) {
				setValue( ( ( x + y ) / 2 ) * 100 );
			} else {
				setValue( x * 100 );
			}
		}

		// Throttle DOM writes to one per animation frame while dragging.
		function queueUpdate( clientX, clientY ) {
			pendingPosition = { clientX, clientY };
			if ( frameRequest ) {
				return;
			}
			frameRequest = window.requestAnimationFrame( function () {
				frameRequest = 0;
				if ( pendingPosition !== null ) {
					setFromClientPosition(
						pendingPosition.clientX,
						pendingPosition.clientY
					);
					pendingPosition = null;
				}
			} );
		}

		function onPointerDown( event ) {
			// Primary button / first touch only.
			if ( event.isPrimary === false ) {
				return;
			}
			if ( event.pointerType === 'mouse' && event.button !== 0 ) {
				return;
			}
			if ( pointerId !== null ) {
				return;
			}

			pointerId = event.pointerId;
			rect = frame.getBoundingClientRect();
			frame.classList.add( 'is-dragging' );

			try {
				frame.setPointerCapture( pointerId );
			} catch {
				// Capture is a nicety; dragging still works without it.
			}

			handle.focus( { preventScroll: true } );

			// Wait for movement or release so a touch that starts on the image
			// does not make the slider jump.
			if ( event.pointerType !== 'touch' ) {
				setFromClientPosition( event.clientX, event.clientY );
			}
		}

		function onPointerMove( event ) {
			if ( event.pointerId !== pointerId ) {
				return;
			}
			queueUpdate( event.clientX, event.clientY );
		}

		function endDrag( event, commit ) {
			if ( event.pointerId !== pointerId ) {
				return;
			}
			cancelPendingPointerUpdate(
				{
					get frameRequest() {
						return frameRequest;
					},
					set frameRequest( nextValue ) {
						frameRequest = nextValue;
					},
					get pendingPosition() {
						return pendingPosition;
					},
					set pendingPosition( nextPosition ) {
						pendingPosition = nextPosition;
					},
				},
				window.cancelAnimationFrame
			);
			if ( commit ) {
				// Tap on touch devices, or the final drag position.
				setFromClientPosition( event.clientX, event.clientY );
			}
			try {
				frame.releasePointerCapture( pointerId );
			} catch {
				// Already released.
			}
			pointerId = null;
			rect = null;
			frame.classList.remove( 'is-dragging' );
		}

		function onKeyDown( event ) {
			if ( event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}

			const step = event.shiftKey ? LARGE_STEP : SMALL_STEP;
			const current = Math.round( value );
			const next = {
				ArrowLeft:
					orientation === 'vertical' ? undefined : current - step,
				ArrowDown:
					orientation === 'horizontal' ? undefined : current - step,
				ArrowRight:
					orientation === 'vertical' ? undefined : current + step,
				ArrowUp:
					orientation === 'horizontal' ? undefined : current + step,
				PageDown: current - LARGE_STEP,
				PageUp: current + LARGE_STEP,
				Home: 0,
				End: 100,
			}[ event.key ];
			if ( next === undefined ) {
				return;
			}

			event.preventDefault();
			setValue( next );
		}

		// Progressive enhancement: expose the slider semantics only once the
		// script is running, so no-JS visitors get a static split image.
		handle.removeAttribute( 'aria-hidden' );
		handle.setAttribute( 'role', 'slider' );
		handle.setAttribute( 'tabindex', '0' );
		handle.setAttribute( 'aria-label', label );
		const instructions = frame.querySelector( '.ps-ba__instructions' );
		if ( instructions && instructions.id ) {
			handle.setAttribute( 'aria-describedby', instructions.id );
		}
		if ( orientation === 'diagonal' ) {
			handle.removeAttribute( 'aria-orientation' );
			handle.setAttribute(
				'aria-keyshortcuts',
				'ArrowLeft ArrowRight ArrowUp ArrowDown PageUp PageDown Home End'
			);
		} else {
			handle.setAttribute( 'aria-orientation', orientation );
			handle.setAttribute(
				'aria-keyshortcuts',
				orientation === 'vertical'
					? 'ArrowUp ArrowDown PageUp PageDown Home End'
					: 'ArrowLeft ArrowRight PageUp PageDown Home End'
			);
		}
		handle.setAttribute( 'aria-valuemin', '0' );
		handle.setAttribute( 'aria-valuemax', '100' );

		frame.addEventListener( 'pointerdown', onPointerDown );
		frame.addEventListener( 'pointermove', onPointerMove );
		frame.addEventListener( 'pointerup', function ( event ) {
			endDrag( event, true );
		} );
		frame.addEventListener( 'pointercancel', function ( event ) {
			endDrag( event, false );
		} );
		frame.addEventListener( 'lostpointercapture', function ( event ) {
			endDrag( event, false );
		} );
		handle.addEventListener( 'keydown', onKeyDown );

		render();
		frame.classList.add( 'is-ready' );
	}

	function initAll() {
		document.querySelectorAll( '[data-ps-ba]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	// Page builders and themes may insert sliders through AJAX or preview
	// updates after the initial DOMContentLoaded event.
	if ( window.MutationObserver ) {
		const observer = new window.MutationObserver( ( mutations ) => {
			for ( const mutation of mutations ) {
				if ( mutation.addedNodes.length ) {
					initAll();
					break;
				}
			}
		} );
		observer.observe( document.documentElement, {
			childList: true,
			subtree: true,
		} );
	}
} )();
