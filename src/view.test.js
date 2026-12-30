/** @jest-environment jsdom */ // eslint-disable-line jsdoc/check-tag-names

describe( 'introductory animation interaction', () => {
	let observer;
	let mutationObserver;

	/**
	 * Build a slider fixture, load the frontend module and enter the viewport.
	 *
	 * @param {'horizontal'|'vertical'|'diagonal'} orientation Slider orientation.
	 * @return {HTMLElement} The created frame element.
	 */
	function initializeSlider( orientation = 'diagonal' ) {
		document.body.innerHTML = `
			<div class="ps-ba__frame" data-ps-ba data-intro-animation="true"
				data-orientation="${ orientation }" data-position="50">
				<img class="ps-ba__img--before">
				<img class="ps-ba__img--after">
				<svg class="ps-ba__line"><line></line></svg>
				<div class="ps-ba__handle"></div>
			</div>
		`;
		const frame = document.querySelector( '.ps-ba__frame' );
		frame.querySelectorAll( 'img' ).forEach( ( image ) => {
			Object.defineProperties( image, {
				complete: { value: true },
				naturalWidth: { value: 100 },
			} );
		} );

		jest.isolateModules( () => require( './view' ) );
		document.dispatchEvent( new Event( 'DOMContentLoaded' ) );
		observer.callback( [ { target: frame, isIntersecting: true } ] );
		return frame;
	}

	beforeEach( () => {
		window.CSS = { supports: () => true };
		window.matchMedia = () => ( {
			matches: false,
			addEventListener: jest.fn(),
			removeEventListener: jest.fn(),
		} );
		window.IntersectionObserver = class {
			/**
			 * Capture an IntersectionObserver callback for test-triggered entries.
			 *
			 * @param {(entries: IntersectionObserverEntry[]) => void} callback Observer callback.
			 */
			constructor( callback ) {
				this.callback = callback;
				observer = this;
			}
			/** @return {void} */
			observe() {}
			/** @return {void} */
			unobserve() {}
			/** @return {void} */
			disconnect() {}
		};
		window.MutationObserver = class {
			/**
			 * Capture a MutationObserver callback for test-triggered mutations.
			 *
			 * @param {(mutations: MutationRecord[]) => void} callback Observer callback.
			 */
			constructor( callback ) {
				this.callback = callback;
				mutationObserver = this;
			}
			/** @return {void} */
			observe() {}
		};
	} );

	afterEach( () => {
		jest.restoreAllMocks();
		document.body.innerHTML = '';
	} );

	test( 'touch cancellation preserves the animated diagonal position and geometry', () => {
		const frame = initializeSlider();
		jest.spyOn( frame, 'getBoundingClientRect' ).mockReturnValue( {
			left: 0,
			top: 0,
			width: 400,
			height: 200,
		} );
		jest.spyOn(
			frame.querySelector( '.ps-ba__handle' ),
			'getBoundingClientRect'
		).mockReturnValue( {
			left: 217,
			top: 0,
			width: 40,
			height: 40,
		} );

		const event = new Event( 'pointerdown', { bubbles: true } );
		Object.assign( event, {
			pointerType: 'touch',
			pointerId: 1,
			isPrimary: true,
		} );
		frame.dispatchEvent( event );

		expect( frame.classList.contains( 'is-intro-animating' ) ).toBe(
			false
		);
		expect( frame.style.getPropertyValue( '--ps-ba-pos' ) ).toBe(
			'59.25%'
		);
		expect(
			Number( frame.querySelector( 'line' ).getAttribute( 'y1' ) )
		).toBeCloseTo( 18.5 );
		expect(
			frame.querySelector( '.ps-ba__img--before' ).style.clipPath
		).toContain( '18.5' );
	} );

	test( 'keyboard adjustment starts at the animated position', () => {
		const frame = initializeSlider( 'horizontal' );
		jest.spyOn( frame, 'getBoundingClientRect' ).mockReturnValue( {
			left: 0,
			width: 400,
		} );
		jest.spyOn(
			frame.querySelector( '.ps-ba__handle' ),
			'getBoundingClientRect'
		).mockReturnValue( {
			left: 217,
			width: 40,
		} );

		frame.querySelector( '.ps-ba__handle' ).dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'ArrowRight',
				bubbles: true,
			} )
		);

		expect( frame.style.getPropertyValue( '--ps-ba-pos' ) ).toBe( '60%' );
		expect( frame.querySelector( 'line' ).getAttribute( 'x1' ) ).toBe(
			'60'
		);
	} );

	test.each( [ 'mouse', 'touch' ] )(
		'%s press focuses the handle and keeps focus there',
		( pointerType ) => {
			const frame = initializeSlider( 'horizontal' );
			const down = new Event( 'pointerdown', {
				bubbles: true,
				cancelable: true,
			} );
			Object.assign( down, {
				pointerType,
				pointerId: 1,
				isPrimary: true,
				button: 0,
			} );
			frame.dispatchEvent( down );

			expect( down.defaultPrevented ).toBe( true );
			expect( frame.ownerDocument.activeElement ).toBe(
				frame.querySelector( '.ps-ba__handle' )
			);
		}
	);

	test( 'later interactions do not reset the position after the animation ends', () => {
		const frame = initializeSlider( 'horizontal' );
		const end = new Event( 'animationend', { bubbles: true } );
		end.animationName = 'ps-ba-intro-handle';
		frame.querySelector( '.ps-ba__handle' ).dispatchEvent( end );
		frame.querySelector( '.ps-ba__handle' ).dispatchEvent(
			new window.KeyboardEvent( 'keydown', {
				key: 'ArrowRight',
				bubbles: true,
			} )
		);
		const down = new Event( 'pointerdown', { bubbles: true } );
		Object.assign( down, {
			pointerType: 'touch',
			pointerId: 1,
			isPrimary: true,
		} );
		frame.dispatchEvent( down );

		expect( frame.style.getPropertyValue( '--ps-ba-pos' ) ).toBe( '51%' );
	} );

	test( 'tears down removed sliders and reinitializes recreated sliders once', () => {
		jest.useFakeTimers();
		const frame = initializeSlider( 'horizontal' );
		const handle = frame.querySelector( '.ps-ba__handle' );

		document.body.removeChild( frame );
		mutationObserver.callback( [
			{ addedNodes: [], removedNodes: [ frame ] },
		] );
		jest.runOnlyPendingTimers();

		expect( frame.classList.contains( 'is-ready' ) ).toBe( false );
		expect( handle.getAttribute( 'role' ) ).toBeNull();

		document.body.appendChild( frame );
		mutationObserver.callback( [
			{ addedNodes: [ frame ], removedNodes: [] },
		] );
		mutationObserver.callback( [
			{ addedNodes: [ frame ], removedNodes: [] },
		] );

		expect( frame.classList.contains( 'is-ready' ) ).toBe( true );
		expect( handle.getAttribute( 'role' ) ).toBe( 'slider' );
		jest.useRealTimers();
	} );
} );
