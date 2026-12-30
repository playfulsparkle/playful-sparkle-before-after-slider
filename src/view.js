/**
 * Before/After Slider – front-end behaviour.
 * Vanilla JS, no dependencies. Pointer Events cover mouse, touch and pen.
 * Keyboard support follows the ARIA "slider" pattern.
 */
import { getDiagonalGeometry } from './geometry';
import { cancelPendingPointerUpdate } from './pointer-lifecycle';
import {
	getIntroPositions,
	getIntroClip,
	getImageLoadingState,
} from './intro-animation';

( function () {
	'use strict';

	const SMALL_STEP = 1;
	const LARGE_STEP = 10;
	const initializedFrames = new WeakMap();

	/**
	 * Clamp a slider percentage to the supported 0-100 range.
	 *
	 * @param {number} value Raw percentage.
	 * @return {number} Constrained percentage.
	 */
	function clamp( value ) {
		return Math.min( 100, Math.max( 0, value ) );
	}

	/**
	 * Initialize pointer, keyboard and intro-animation behavior for one frame.
	 *
	 * Initialization is deduplicated through a WeakMap and the `is-ready` class.
	 * The function also stores teardown state for sliders removed from the DOM.
	 *
	 * @param {HTMLElement} frame Slider frame element.
	 * @return {void}
	 */
	function init( frame ) {
		if (
			initializedFrames.has( frame ) ||
			frame.classList.contains( 'is-ready' )
		) {
			return;
		}

		const handle = frame.querySelector( '.ps-ba__handle' );
		if ( ! handle ) {
			return;
		}

		// Visible and spoken text is translated in render.php and passed in as
		// data attributes, so no English fallbacks belong here.
		const { label, valuetext: template } = frame.dataset;
		const orientation = [ 'vertical', 'diagonal' ].includes(
			frame.dataset.orientation
		)
			? frame.dataset.orientation
			: 'horizontal';
		const divider = frame.querySelector( '.ps-ba__line line' );
		if ( ! divider ) {
			return;
		}
		const beforeImage = frame.querySelector( '.ps-ba__img--before' );

		let value = clamp( parseFloat( frame.dataset.position ) );
		if ( Number.isNaN( value ) ) {
			value = 50;
		}

		let rect = null;
		let pointerId = null;
		let pendingPosition = null;
		let frameRequest = 0;

		/**
		 * Synchronize visual geometry and ARIA state with the current value.
		 *
		 * @return {void}
		 */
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
			if ( template ) {
				handle.setAttribute(
					'aria-valuetext',
					template
						.replace( '{before}', String( now ) )
						.replace( '{after}', String( 100 - now ) )
				);
			}
		}

		/**
		 * Clamp and apply a new slider position.
		 *
		 * @param {number} next Requested percentage.
		 * @return {void}
		 */
		function setValue( next ) {
			value = clamp( next );
			render();
		}

		let introObserver = null;
		let introMotionQuery = null;
		let introMotionChange = null;
		const introInitialValue = value;
		let introStarted = false;
		let introCancelled = false;
		let introEnteredViewport = false;
		let introImageListenersAttached = false;
		let introReady = false;
		let introFailed = false;
		const introImageListeners = [];

		/**
		 * Remove the reduced-motion preference change listener when present.
		 *
		 * @return {void}
		 */
		function removeIntroMotionListener() {
			if ( ! introMotionQuery || ! introMotionChange ) {
				return;
			}
			introMotionQuery.removeEventListener( 'change', introMotionChange );
		}

		/**
		 * Cancel intro animation and preserve a live handle position when possible.
		 *
		 * This also disconnects viewport observation and the motion-preference
		 * listener so cancelled or completed sliders do not retain observers.
		 *
		 * @return {void}
		 */
		function cancelIntroAnimation() {
			if ( introCancelled ) {
				return;
			}

			let capturedPosition = null;
			if ( introStarted ) {
				const frameBounds = frame.getBoundingClientRect();
				const handleBounds = handle.getBoundingClientRect();
				if ( orientation === 'vertical' && frameBounds.height ) {
					capturedPosition =
						( ( handleBounds.top +
							handleBounds.height / 2 -
							frameBounds.top ) /
							frameBounds.height ) *
						100;
				} else if ( orientation !== 'vertical' && frameBounds.width ) {
					capturedPosition =
						( ( handleBounds.left +
							handleBounds.width / 2 -
							frameBounds.left ) /
							frameBounds.width ) *
						100;
				}
			}

			frame.classList.remove( 'is-intro-animating' );
			if ( capturedPosition !== null ) {
				setValue( capturedPosition );
			} else if ( introStarted ) {
				setValue( introInitialValue );
			}

			introCancelled = true;
			if ( introObserver ) {
				introObserver.unobserve( frame );
				introObserver.disconnect();
				introObserver = null;
			}
			removeIntroMotionListener();
		}

		/**
		 * Start the intro animation once prerequisites and viewport state are met.
		 *
		 * @return {void}
		 */
		function startIntroAnimation() {
			if (
				introStarted ||
				introCancelled ||
				introFailed ||
				! introReady ||
				! introEnteredViewport ||
				introMotionQuery?.matches
			) {
				return;
			}

			let lineCoordinates = { x1: 0, y1: 0, x2: 0, y2: 100 };
			if ( orientation === 'diagonal' ) {
				lineCoordinates = { x1: 200, y1: -100, x2: -100, y2: 200 };
			} else if ( orientation === 'vertical' ) {
				lineCoordinates = { x1: 0, y1: 0, x2: 100, y2: 0 };
			}
			Object.keys( lineCoordinates ).forEach( ( coordinate ) => {
				divider.setAttribute(
					coordinate,
					String( lineCoordinates[ coordinate ] )
				);
			} );
			introStarted = true;
			frame.classList.add( 'is-intro-animating' );
		}

		/**
		 * Check both images and start intro animation only after they are ready.
		 *
		 * Event listeners are attached once and removed during frame teardown.
		 *
		 * @return {void}
		 */
		function checkIntroImages() {
			const afterImage = frame.querySelector( '.ps-ba__img--after' );
			const images = [ beforeImage, afterImage ].filter( Boolean );
			const state = getImageLoadingState( images );

			introFailed = state.failed;
			introReady = state.ready;

			if ( state.pending && ! introImageListenersAttached ) {
				introImageListenersAttached = true;
				images.forEach( ( image ) => {
					const onLoaded = () => checkIntroImages();
					const onFailed = () => {
						introFailed = true;
						introReady = false;
					};
					image.addEventListener( 'load', onLoaded, { once: true } );
					image.addEventListener( 'error', onFailed, { once: true } );
					introImageListeners.push( { image, onLoaded, onFailed } );
				} );
			}

			startIntroAnimation();
		}

		/**
		 * Configure CSS keyframes, image readiness and viewport observation.
		 *
		 * Unsupported CSS, reduced-motion preference or unavailable observation
		 * prevents the effect and leaves the slider at its configured position.
		 *
		 * @return {void}
		 */
		function configureIntroAnimation() {
			if ( frame.dataset.introAnimation !== 'true' ) {
				return;
			}

			if (
				! window.CSS ||
				! window.CSS.supports( 'transform-box', 'view-box' )
			) {
				return;
			}

			const positions = getIntroPositions( introInitialValue );
			positions.forEach( ( position, index ) => {
				frame.style.setProperty(
					`--ps-ba-intro-x-${ index }`,
					`${ orientation === 'vertical' ? 50 : position }%`
				);
				frame.style.setProperty(
					`--ps-ba-intro-y-${ index }`,
					`${ orientation === 'horizontal' ? 50 : position }%`
				);
				const offset =
					orientation === 'diagonal' ? 2 * position - 100 : position;
				frame.style.setProperty(
					`--ps-ba-intro-transform-${ index }`,
					`${ orientation === 'vertical' ? 'translateY' : 'translateX' }(${ offset }%)`
				);
				frame.style.setProperty(
					`--ps-ba-intro-clip-${ index }`,
					getIntroClip( position, orientation )
				);
			} );

			introMotionQuery = window.matchMedia
				? window.matchMedia( '(prefers-reduced-motion: reduce)' )
				: { matches: false };
			introMotionChange = () => {
				if ( introMotionQuery.matches ) {
					cancelIntroAnimation();
				}
			};
			introMotionQuery.addEventListener( 'change', introMotionChange );

			checkIntroImages();
			if ( introMotionQuery.matches ) {
				cancelIntroAnimation();
				return;
			}

			if ( ! window.IntersectionObserver ) {
				return;
			}

			introObserver = new window.IntersectionObserver(
				( entries ) => {
					entries.forEach( ( entry ) => {
						if (
							entry.target === frame &&
							entry.isIntersecting &&
							! introEnteredViewport &&
							! introCancelled
						) {
							introEnteredViewport = true;
							introObserver.unobserve( frame );
							introObserver.disconnect();
							introObserver = null;
							startIntroAnimation();
						}
					} );
				},
				{ root: null, rootMargin: '0px', threshold: 0.01 }
			);
			introObserver.observe( frame );
		}

		/**
		 * Convert pointer coordinates into an orientation-specific slider value.
		 *
		 * @param {number} clientX Pointer viewport X coordinate.
		 * @param {number} clientY Pointer viewport Y coordinate.
		 * @return {void}
		 */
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
		/**
		 * Throttle pointer-driven DOM updates to the next animation frame.
		 *
		 * @param {number} clientX Pointer viewport X coordinate.
		 * @param {number} clientY Pointer viewport Y coordinate.
		 * @return {void}
		 */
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

		/**
		 * Begin a drag for a primary mouse, touch or pen pointer.
		 *
		 * @param {PointerEvent} event Pointer down event.
		 * @return {void}
		 */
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
			cancelIntroAnimation();

			pointerId = event.pointerId;
			rect = frame.getBoundingClientRect();
			frame.classList.add( 'is-dragging' );

			try {
				frame.setPointerCapture( pointerId );
			} catch {
				// Capture is a nicety; dragging still works without it.
			}

			// The default mousedown action (also emulated after a tap) would
			// move focus off the handle again and break the keyboard controls.
			event.preventDefault();
			handle.focus( { preventScroll: true } );

			// Wait for movement or release so a touch that starts on the image
			// does not make the slider jump.
			if ( event.pointerType !== 'touch' ) {
				setFromClientPosition( event.clientX, event.clientY );
			}
		}

		/**
		 * Queue a position update for the active pointer.
		 *
		 * @param {PointerEvent} event Pointer move event.
		 * @return {void}
		 */
		function onPointerMove( event ) {
			if ( event.pointerId !== pointerId ) {
				return;
			}
			queueUpdate( event.clientX, event.clientY );
		}

		/**
		 * Finish or cancel the active pointer drag.
		 *
		 * @param {PointerEvent} event  Pointer end, cancel or capture-loss event.
		 * @param {boolean}      commit Whether to apply the final pointer position.
		 * @return {void}
		 */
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

		/**
		 * Apply supported slider keyboard commands and prevent native scrolling.
		 *
		 * Shift accelerates movement from 1 to 10 percentage points.
		 *
		 * @param {KeyboardEvent} event Handle keydown event.
		 * @return {void}
		 */
		function onKeyDown( event ) {
			if ( event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}

			const keys = [ 'PageDown', 'PageUp', 'Home', 'End' ];
			if ( orientation !== 'vertical' ) {
				keys.push( 'ArrowLeft', 'ArrowRight' );
			}
			if ( orientation !== 'horizontal' ) {
				keys.push( 'ArrowDown', 'ArrowUp' );
			}
			if ( ! keys.includes( event.key ) ) {
				return;
			}

			event.preventDefault();
			cancelIntroAnimation();
			const step = event.shiftKey ? LARGE_STEP : SMALL_STEP;
			const current = Math.round( value );
			const next = {
				ArrowLeft: current - step,
				ArrowDown: current - step,
				ArrowRight: current + step,
				ArrowUp: current + step,
				PageDown: current - LARGE_STEP,
				PageUp: current + LARGE_STEP,
				Home: 0,
				End: 100,
			}[ event.key ];
			setValue( next );
		}

		// Progressive enhancement: expose the slider semantics only once the
		// script is running, so no-JS visitors get a static split image.
		handle.removeAttribute( 'aria-hidden' );
		handle.setAttribute( 'role', 'slider' );
		handle.setAttribute( 'tabindex', '0' );
		if ( label ) {
			handle.setAttribute( 'aria-label', label );
		}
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

		/**
		 * Commit the active pointer position when a pointer is released.
		 *
		 * @param {PointerEvent} event Pointer up event.
		 * @return {void}
		 */
		function onPointerUp( event ) {
			endDrag( event, true );
		}
		/**
		 * Cancel a drag without applying a final pointer position.
		 *
		 * @param {PointerEvent} event Pointer cancel event.
		 * @return {void}
		 */
		function onPointerCancel( event ) {
			endDrag( event, false );
		}
		/**
		 * End a drag if pointer capture is lost unexpectedly.
		 *
		 * @param {PointerEvent} event Lost-pointer-capture event.
		 * @return {void}
		 */
		function onLostPointerCapture( event ) {
			endDrag( event, false );
		}
		/**
		 * Restore the final position after the handle intro animation ends.
		 *
		 * @param {AnimationEvent} event CSS animation end event.
		 * @return {void}
		 */
		function onAnimationEnd( event ) {
			if (
				event.target === handle &&
				event.animationName === 'ps-ba-intro-handle' &&
				frame.classList.contains( 'is-intro-animating' )
			) {
				frame.classList.remove( 'is-intro-animating' );
				introCancelled = true;
				setValue( introInitialValue );
				removeIntroMotionListener();
			}
		}

		frame.addEventListener( 'pointerdown', onPointerDown );
		frame.addEventListener( 'pointermove', onPointerMove );
		frame.addEventListener( 'pointerup', onPointerUp );
		frame.addEventListener( 'pointercancel', onPointerCancel );
		frame.addEventListener( 'lostpointercapture', onLostPointerCapture );
		handle.addEventListener( 'keydown', onKeyDown );
		frame.addEventListener( 'animationend', onAnimationEnd );

		render();
		frame.classList.add( 'is-ready' );
		configureIntroAnimation();

		initializedFrames.set( frame, {
			/**
			 * Remove listeners and browser state added by slider initialization.
			 *
			 * @return {void}
			 */
			teardown() {
				initializedFrames.delete( frame );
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

				frame.removeEventListener( 'pointerdown', onPointerDown );
				frame.removeEventListener( 'pointermove', onPointerMove );
				frame.removeEventListener( 'pointerup', onPointerUp );
				frame.removeEventListener( 'pointercancel', onPointerCancel );
				frame.removeEventListener(
					'lostpointercapture',
					onLostPointerCapture
				);
				handle.removeEventListener( 'keydown', onKeyDown );
				frame.removeEventListener( 'animationend', onAnimationEnd );

				introImageListeners.forEach(
					( { image, onLoaded, onFailed } ) => {
						image.removeEventListener( 'load', onLoaded );
						image.removeEventListener( 'error', onFailed );
					}
				);
				if ( introObserver ) {
					introObserver.unobserve( frame );
					introObserver.disconnect();
					introObserver = null;
				}
				removeIntroMotionListener();

				try {
					if ( pointerId !== null ) {
						frame.releasePointerCapture( pointerId );
					}
				} catch {
					// Capture may already be released.
				}

				pointerId = null;
				rect = null;
				frame.classList.remove(
					'is-ready',
					'is-dragging',
					'is-intro-animating'
				);
				handle.setAttribute( 'aria-hidden', 'true' );
				handle.removeAttribute( 'role' );
				handle.removeAttribute( 'tabindex' );
				handle.removeAttribute( 'aria-label' );
				handle.removeAttribute( 'aria-describedby' );
				handle.removeAttribute( 'aria-orientation' );
				handle.removeAttribute( 'aria-keyshortcuts' );
				handle.removeAttribute( 'aria-valuemin' );
				handle.removeAttribute( 'aria-valuemax' );
				handle.removeAttribute( 'aria-valuenow' );
				handle.removeAttribute( 'aria-valuetext' );
			},
		} );
	}

	/**
	 * Initialize every slider in the current document.
	 *
	 * @return {void}
	 */
	function initAll() {
		document.querySelectorAll( '[data-ps-ba]' ).forEach( init );
	}

	/**
	 * Initialize sliders found in an inserted DOM subtree.
	 *
	 * @param {Node|null} root Inserted DOM node.
	 * @return {void}
	 */
	function processSubtree( root ) {
		if ( ! root || root.nodeType !== 1 ) {
			return;
		}
		if ( root.matches( '[data-ps-ba]' ) ) {
			init( root );
		}
		root.querySelectorAll( '[data-ps-ba]' ).forEach( init );
	}

	/**
	 * Collect initialized slider frames contained by a removed DOM subtree.
	 *
	 * @param {Node|null}        root   Removed DOM node.
	 * @param {Set<HTMLElement>} frames Set receiving matching frame elements.
	 * @return {void}
	 */
	function collectRemovedFrames( root, frames ) {
		if ( ! root || root.nodeType !== 1 ) {
			return;
		}
		if ( root.matches( '[data-ps-ba]' ) ) {
			frames.add( root );
		}
		root.querySelectorAll( '[data-ps-ba]' ).forEach( ( frame ) => {
			frames.add( frame );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}

	// Page builders and themes may insert sliders through AJAX or preview
	// updates after the initial DOMContentLoaded event.
	if ( window.MutationObserver ) {
		/**
		 * Observe dynamic DOM insertions/removals for page-builder updates.
		 *
		 * @param {MutationRecord[]} mutations DOM mutations to process.
		 * @return {void}
		 */
		const observer = new window.MutationObserver( ( mutations ) => {
			for ( const mutation of mutations ) {
				mutation.addedNodes.forEach( ( node ) => {
					processSubtree( node );
				} );
				if ( mutation.removedNodes.length ) {
					const removedFrames = new Set();
					mutation.removedNodes.forEach( ( node ) => {
						collectRemovedFrames( node, removedFrames );
					} );
					if ( removedFrames.size ) {
						window.setTimeout( () => {
							removedFrames.forEach( ( frame ) => {
								if ( frame.isConnected ) {
									return;
								}
								const state = initializedFrames.get( frame );
								if ( state ) {
									state.teardown();
								}
							} );
						}, 0 );
					}
				}
			}
		} );
		observer.observe( document.documentElement, {
			childList: true,
			subtree: true,
		} );
	}
} )();
