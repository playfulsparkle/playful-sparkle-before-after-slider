import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	PanelColorSettings,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import {
	BaseControl,
	Button,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { getDiagonalGeometry } from './geometry';

const DEFAULTS = {
	position: 50,
	borderRadius: 0,
	thumbSize: 44,
	dividerWidth: 3,
	handleColor: '#ffffff',
	iconColor: '#1e1e1e',
};

function ImagePicker( {
	label,
	selectLabel,
	replaceLabel,
	removeLabel,
	id,
	url,
	onSelect,
	onRemove,
} ) {
	return (
		<div className="ps-ba-picker">
			<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
			{ url && (
				<img className="ps-ba-picker__preview" src={ url } alt="" />
			) }
			<div className="ps-ba-picker__actions">
				<MediaUploadCheck>
					<MediaUpload
						allowedTypes={ [ 'image' ] }
						value={ id }
						onSelect={ ( media ) =>
							onSelect( {
								id: media.id,
								url:
									( media.sizes &&
										media.sizes.large &&
										media.sizes.large.url ) ||
									media.url,
							} )
						}
						render={ ( { open } ) => (
							<Button
								variant={ url ? 'secondary' : 'primary' }
								onClick={ open }
							>
								{ url ? replaceLabel : selectLabel }
							</Button>
						) }
					/>
				</MediaUploadCheck>
				{ url && (
					<Button
						variant="tertiary"
						isDestructive
						onClick={ onRemove }
					>
						{ removeLabel }
					</Button>
				) }
			</div>
		</div>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		beforeId,
		beforeUrl,
		afterId,
		afterUrl,
		alt,
		caption,
		sizeSlug,
		lazyLoad,
		orientation,
		position,
		borderRadius,
		thumbSize,
		dividerWidth,
		handleColor,
		iconColor,
	} = attributes;

	const blockProps = useBlockProps();

	const imageSizes = useSelect(
		( select ) => select( blockEditorStore ).getSettings().imageSizes,
		[]
	);
	const sizeOptions = [
		...( imageSizes || [] ).map( ( { slug, name } ) => ( {
			value: slug,
			label: name,
		} ) ),
		{ value: 'full', label: __( 'Full Size', 'ps-before-after-slider' ) },
	];

	// RangeControl passes undefined when reset; fall back to the default.
	const setNumber = ( key ) => ( value ) =>
		setAttributes( {
			[ key ]: value === undefined ? DEFAULTS[ key ] : value,
		} );

	const beforePicker = (
		<ImagePicker
			label={ __( 'Before image', 'ps-before-after-slider' ) }
			selectLabel={ __(
				'Select before image',
				'ps-before-after-slider'
			) }
			replaceLabel={ __(
				'Replace before image',
				'ps-before-after-slider'
			) }
			removeLabel={ __(
				'Remove before image',
				'ps-before-after-slider'
			) }
			id={ beforeId }
			url={ beforeUrl }
			onSelect={ ( { id, url } ) =>
				setAttributes( { beforeId: id, beforeUrl: url } )
			}
			onRemove={ () => setAttributes( { beforeId: 0, beforeUrl: '' } ) }
		/>
	);

	const afterPicker = (
		<ImagePicker
			label={ __( 'After image', 'ps-before-after-slider' ) }
			selectLabel={ __( 'Select after image', 'ps-before-after-slider' ) }
			replaceLabel={ __(
				'Replace after image',
				'ps-before-after-slider'
			) }
			removeLabel={ __( 'Remove after image', 'ps-before-after-slider' ) }
			id={ afterId }
			url={ afterUrl }
			onSelect={ ( { id, url } ) =>
				setAttributes( { afterId: id, afterUrl: url } )
			}
			onRemove={ () => setAttributes( { afterId: 0, afterUrl: '' } ) }
		/>
	);

	const inspector = (
		<InspectorControls>
			<PanelBody
				title={ __( 'Images', 'ps-before-after-slider' ) }
				initialOpen
			>
				{ beforePicker }
				{ afterPicker }
				<SelectControl
					label={ __( 'Image size', 'ps-before-after-slider' ) }
					value={ sizeSlug }
					options={ sizeOptions }
					onChange={ ( value ) =>
						setAttributes( { sizeSlug: value } )
					}
					help={ __(
						'Both images are served responsively at this size.',
						'ps-before-after-slider'
					) }
				/>
				<ToggleControl
					label={ __( 'Lazy load images', 'ps-before-after-slider' ) }
					checked={ lazyLoad }
					onChange={ ( value ) =>
						setAttributes( { lazyLoad: value } )
					}
					help={
						lazyLoad
							? __(
									'Both images load when they get close to the viewport.',
									'ps-before-after-slider'
								)
							: __(
									'Both images load immediately. Use this for a slider at the top of the page.',
									'ps-before-after-slider'
								)
					}
				/>
			</PanelBody>

			<PanelBody
				title={ __( 'Description', 'ps-before-after-slider' ) }
				initialOpen
			>
				<TextareaControl
					label={ __( 'Alt text', 'ps-before-after-slider' ) }
					value={ alt }
					rows={ 3 }
					onChange={ ( value ) => setAttributes( { alt: value } ) }
					help={ __(
						'One description for the whole comparison. Describe what the before and after images show. Leave empty only if the image is purely decorative.',
						'ps-before-after-slider'
					) }
				/>
				<TextareaControl
					label={ __( 'Caption', 'ps-before-after-slider' ) }
					value={ caption }
					rows={ 2 }
					onChange={ ( value ) =>
						setAttributes( { caption: value } )
					}
					help={ __(
						'Shown below the slider as a figure caption.',
						'ps-before-after-slider'
					) }
				/>
			</PanelBody>

			<PanelBody
				title={ __( 'Slider settings', 'ps-before-after-slider' ) }
				initialOpen
			>
				<SelectControl
					label={ __( 'Orientation', 'ps-before-after-slider' ) }
					value={ orientation }
					options={ [
						{
							value: 'horizontal',
							label: __( 'Horizontal', 'ps-before-after-slider' ),
						},
						{
							value: 'vertical',
							label: __( 'Vertical', 'ps-before-after-slider' ),
						},
						{
							value: 'diagonal',
							label: __( 'Diagonal', 'ps-before-after-slider' ),
						},
					] }
					onChange={ ( value ) =>
						setAttributes( { orientation: value } )
					}
					help={ __(
						'Choose the direction the divider moves when dragged.',
						'ps-before-after-slider'
					) }
				/>
				<RangeControl
					label={ __(
						'Starting position (%)',
						'ps-before-after-slider'
					) }
					help={ __(
						'How much of the before image is visible on load.',
						'ps-before-after-slider'
					) }
					value={ position }
					min={ 0 }
					max={ 100 }
					allowReset
					resetFallbackValue={ DEFAULTS.position }
					onChange={ setNumber( 'position' ) }
				/>
				<RangeControl
					label={ __(
						'Border radius (px)',
						'ps-before-after-slider'
					) }
					value={ borderRadius }
					min={ 0 }
					max={ 100 }
					allowReset
					resetFallbackValue={ DEFAULTS.borderRadius }
					onChange={ setNumber( 'borderRadius' ) }
				/>
				<RangeControl
					label={ __(
						'Drag thumb size (px)',
						'ps-before-after-slider'
					) }
					help={ __(
						'44 px or larger is recommended for touch screens.',
						'ps-before-after-slider'
					) }
					value={ thumbSize }
					min={ 24 }
					max={ 96 }
					allowReset
					resetFallbackValue={ DEFAULTS.thumbSize }
					onChange={ setNumber( 'thumbSize' ) }
				/>
				<RangeControl
					label={ __(
						'Divider width (px)',
						'ps-before-after-slider'
					) }
					value={ dividerWidth }
					min={ 1 }
					max={ 12 }
					allowReset
					resetFallbackValue={ DEFAULTS.dividerWidth }
					onChange={ setNumber( 'dividerWidth' ) }
				/>
			</PanelBody>

			<PanelColorSettings
				title={ __( 'Handle colors', 'ps-before-after-slider' ) }
				initialOpen={ false }
				colorSettings={ [
					{
						value: handleColor,
						onChange: ( color ) =>
							setAttributes( {
								handleColor:
									typeof color === 'string' &&
									/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(
										color
									)
										? color
										: DEFAULTS.handleColor,
							} ),
						label: __(
							'Divider and thumb',
							'ps-before-after-slider'
						),
					},
					{
						value: iconColor,
						onChange: ( color ) =>
							setAttributes( {
								iconColor:
									typeof color === 'string' &&
									/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(
										color
									)
										? color
										: DEFAULTS.iconColor,
							} ),
						label: __( 'Arrow icon', 'ps-before-after-slider' ),
					},
				] }
			/>
		</InspectorControls>
	);

	// Empty state: both images are required.
	if ( ! beforeUrl || ! afterUrl ) {
		return (
			<>
				{ inspector }
				<div { ...blockProps }>
					<Placeholder
						className="ps-ba-placeholder"
						icon="image-flip-horizontal"
						label={ __(
							'Before/After Slider',
							'ps-before-after-slider'
						) }
						instructions={ __(
							'Choose a before image and an after image. You can change everything else in the block sidebar.',
							'ps-before-after-slider'
						) }
					>
						{ beforePicker }
						{ afterPicker }
					</Placeholder>
				</div>
			</>
		);
	}

	const frameStyle = {
		'--ps-ba-pos': `${ position }%`,
		'--ps-ba-radius': `${ borderRadius }px`,
		'--ps-ba-thumb': `${ thumbSize }px`,
		'--ps-ba-line': `${ dividerWidth }px`,
		'--ps-ba-color': handleColor,
		'--ps-ba-icon': iconColor,
	};
	const diagonalGeometry = getDiagonalGeometry( position );
	let lineCoordinates;
	if ( orientation === 'vertical' ) {
		lineCoordinates = { x1: 0, y1: position, x2: 100, y2: position };
	} else if ( orientation === 'diagonal' ) {
		lineCoordinates = diagonalGeometry.line;
	} else {
		lineCoordinates = { x1: position, y1: 0, x2: position, y2: 100 };
	}

	return (
		<>
			{ inspector }
			<figure { ...blockProps }>
				<div
					className="ps-ba__frame"
					data-orientation={ orientation }
					dir="ltr"
					style={ frameStyle }
				>
					<img
						className="ps-ba__img ps-ba__img--after"
						src={ afterUrl }
						alt={ alt }
						draggable={ false }
					/>
					<img
						className="ps-ba__img ps-ba__img--before"
						src={ beforeUrl }
						alt=""
						draggable={ false }
						style={
							orientation === 'diagonal'
								? { clipPath: diagonalGeometry.clipPath }
								: undefined
						}
					/>
					<svg
						className="ps-ba__line"
						viewBox="0 0 100 100"
						preserveAspectRatio="none"
						aria-hidden="true"
						focusable="false"
					>
						<line { ...lineCoordinates } />
					</svg>
					<div className="ps-ba__handle" aria-hidden="true">
						<span className="ps-ba__thumb">
							<svg
								viewBox="0 0 24 24"
								aria-hidden="true"
								focusable="false"
							>
								<path
									fill="none"
									stroke="currentColor"
									strokeWidth="2.5"
									strokeLinecap="round"
									strokeLinejoin="round"
									d="M9 6l-6 6 6 6M15 6l6 6-6 6"
								/>
							</svg>
						</span>
					</div>
				</div>
				{ caption && (
					<figcaption className="ps-ba__caption">
						{ caption }
					</figcaption>
				) }
			</figure>
		</>
	);
}
