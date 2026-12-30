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
	FocalPointPicker,
	PanelBody,
	Placeholder,
	RadioControl,
	RangeControl,
	SelectControl,
	TextareaControl,
	TextControl,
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
	labelTextColor: '#ffffff',
	labelBackgroundColor: '#000000',
};

const ASPECT_RATIOS = [
	{
		value: 'original',
		label: __( 'Original', 'playful-sparkle-before-after-slider' ),
	},
	{
		value: '1:1',
		label: __( 'Square - 1:1', 'playful-sparkle-before-after-slider' ),
	},
	{
		value: '4:3',
		label: __( 'Standard - 4:3', 'playful-sparkle-before-after-slider' ),
	},
	{
		value: '3:4',
		label: __( 'Portrait - 3:4', 'playful-sparkle-before-after-slider' ),
	},
	{
		value: '2:3',
		label: __(
			'Classic Portrait - 2:3',
			'playful-sparkle-before-after-slider'
		),
	},
	{
		value: '16:9',
		label: __( 'Wide - 16:9', 'playful-sparkle-before-after-slider' ),
	},
	{
		value: '9:16',
		label: __( 'Tall - 9:16', 'playful-sparkle-before-after-slider' ),
	},
];

/**
 * Shared image display controls for resolution, scale and focal position.
 *
 * @param {Object}                                  props                    Component properties.
 * @param {string}                                  props.sizeSlug           Selected image size slug.
 * @param {string}                                  props.aspectRatio        Configured frame aspect ratio.
 * @param {string}                                  props.scale              Selected image fitting mode.
 * @param {number}                                  props.focalLeft          Horizontal focal position percentage.
 * @param {number}                                  props.focalTop           Vertical focal position percentage.
 * @param {string}                                  props.imageUrl           Preview URL.
 * @param {Array<{value: string, label: string}>}   props.sizeOptions        Available size choices.
 * @param {(value: string) => void}                 props.onSizeChange       Resolution change handler.
 * @param {(value: string) => void}                 props.onScaleChange      Scale change handler.
 * @param {(point: {x: number, y: number}) => void} props.onFocalPointChange Focal point handler.
 * @param {string}                                  props.controlKey         Unique key prefix for the controls.
 * @return {Object} Inspector controls for one image.
 */
function ImageDisplaySettings( {
	sizeSlug,
	aspectRatio,
	scale,
	focalLeft,
	focalTop,
	imageUrl,
	sizeOptions,
	onSizeChange,
	onScaleChange,
	onFocalPointChange,
	controlKey,
} ) {
	const focalPointKey = `${ controlKey }-${ imageUrl }-${ aspectRatio }`;

	return (
		<>
			<SelectControl
				key={ `${ controlKey }-resolution` }
				label={ __(
					'Resolution',
					'playful-sparkle-before-after-slider'
				) }
				value={ sizeSlug }
				options={ sizeOptions }
				onChange={ onSizeChange }
				help={ __(
					'Select the size of the source image.',
					'playful-sparkle-before-after-slider'
				) }
			/>
			<RadioControl
				label={ __( 'Scale', 'playful-sparkle-before-after-slider' ) }
				selected={ scale }
				onChange={ onScaleChange }
				help={ __(
					'Choose how the image fills its display area.',
					'playful-sparkle-before-after-slider'
				) }
				options={ [
					{
						value: 'cover',
						label: __(
							'Cover',
							'playful-sparkle-before-after-slider'
						),
					},
					{
						value: 'contain',
						label: __(
							'Contain',
							'playful-sparkle-before-after-slider'
						),
					},
				] }
			/>
			<FocalPointPicker
				key={ focalPointKey }
				label={ __(
					'Focal point',
					'playful-sparkle-before-after-slider'
				) }
				url={ imageUrl }
				value={ {
					x: ( focalLeft ?? 50 ) / 100,
					y: ( focalTop ?? 50 ) / 100,
				} }
				onChange={ onFocalPointChange }
			/>
		</>
	);
}

/**
 * Convert a block aspect-ratio setting to the CSS presentation form.
 *
 * @param {string} aspectRatio Aspect-ratio value or `original`.
 * @return {string|undefined} CSS ratio, or undefined for the original size.
 */
function getAspectRatioCss( aspectRatio ) {
	if (
		aspectRatio === 'original' ||
		! ASPECT_RATIOS.some( ( item ) => item.value === aspectRatio )
	) {
		return undefined;
	}
	return aspectRatio.replace( ':', ' / ' );
}

/**
 * Render a media picker and preview for the before or after image.
 *
 * @param {Object}                                     props              Component properties.
 * @param {string}                                     props.label        Accessible picker label.
 * @param {string}                                     props.selectLabel  Text for selecting an empty image.
 * @param {string}                                     props.replaceLabel Text for replacing an existing image.
 * @param {string}                                     props.removeLabel  Text for removing an existing image.
 * @param {number}                                     props.id           Selected attachment ID.
 * @param {string}                                     props.url          Selected attachment preview URL.
 * @param {(media: {id: number, url: string}) => void} props.onSelect     Selection handler.
 * @param {() => void}                                 props.onRemove     Removal handler.
 * @return {Object} Media picker markup.
 */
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

/**
 * Render the Gutenberg editor interface for the Before/After Slider block.
 *
 * Uses block attributes for the preview and sidebar controls and updates them
 * through the WordPress block editor data and attribute APIs.
 *
 * @param {Object}                       props               Block edit properties.
 * @param {Object}                       props.attributes    Current block attribute values.
 * @param {(attributes: Object) => void} props.setAttributes Attribute update callback.
 * @return {Object} Block editor UI.
 */
export default function Edit( { attributes, setAttributes } ) {
	const {
		beforeId,
		beforeUrl,
		afterId,
		afterUrl,
		alt,
		caption,
		sizeSlug,
		beforeSizeSlug,
		afterSizeSlug,
		aspectRatio,
		beforeScale,
		afterScale,
		beforeFocalLeft,
		beforeFocalTop,
		afterFocalLeft,
		afterFocalTop,
		lazyLoad,
		introAnimation,
		orientation,
		position,
		borderRadius,
		thumbSize,
		dividerWidth,
		handleColor,
		iconColor,
		labelsEnabled,
		beforeLabel,
		afterLabel,
		beforeLabelPosition,
		afterLabelPosition,
		labelTextColor,
		labelBackgroundColor,
	} = attributes;

	const blockProps = useBlockProps();

	const imageSizes = useSelect(
		( select ) => select( blockEditorStore ).getSettings().imageSizes,
		[]
	);
	const sizeOptions = [
		...( imageSizes || [] )
			.filter( ( { slug } ) => slug !== 'full' )
			.map( ( { slug, name } ) => ( {
				value: slug,
				label: name,
			} ) ),
		{
			value: 'full',
			label: __( 'Full Size', 'playful-sparkle-before-after-slider' ),
		},
	];
	const beforeEffectiveSizeSlug = beforeSizeSlug || sizeSlug || 'large';
	const afterEffectiveSizeSlug = afterSizeSlug || sizeSlug || 'large';

	const effectiveAspectRatio = aspectRatio || 'original';

	// RangeControl passes undefined when reset; fall back to the default.
	/**
	 * Create an attribute updater that restores a numeric default on reset.
	 *
	 * @param {string} key Block attribute key.
	 * @return {(value: number|undefined) => void} RangeControl change handler.
	 */
	const setNumber = ( key ) => ( value ) =>
		setAttributes( {
			[ key ]: value === undefined ? DEFAULTS[ key ] : value,
		} );

	const beforePicker = (
		<ImagePicker
			label={ __(
				'Before image',
				'playful-sparkle-before-after-slider'
			) }
			selectLabel={ __(
				'Select before image',
				'playful-sparkle-before-after-slider'
			) }
			replaceLabel={ __(
				'Replace before image',
				'playful-sparkle-before-after-slider'
			) }
			removeLabel={ __(
				'Remove before image',
				'playful-sparkle-before-after-slider'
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
			label={ __( 'After image', 'playful-sparkle-before-after-slider' ) }
			selectLabel={ __(
				'Select after image',
				'playful-sparkle-before-after-slider'
			) }
			replaceLabel={ __(
				'Replace after image',
				'playful-sparkle-before-after-slider'
			) }
			removeLabel={ __(
				'Remove after image',
				'playful-sparkle-before-after-slider'
			) }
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
				title={ __( 'Images', 'playful-sparkle-before-after-slider' ) }
				initialOpen
			>
				{ beforePicker }
				{ afterPicker }
				<div
					style={ {
						height: '1px',
						background: '#ddd',
						margin: '20px 0',
					} }
				/>
				<SelectControl
					label={ __(
						'Aspect ratio',
						'playful-sparkle-before-after-slider'
					) }
					value={ effectiveAspectRatio }
					options={ ASPECT_RATIOS }
					onChange={ ( value ) =>
						setAttributes( { aspectRatio: value } )
					}
				/>
				<ToggleControl
					label={ __(
						'Lazy load images',
						'playful-sparkle-before-after-slider'
					) }
					checked={ lazyLoad }
					onChange={ ( value ) =>
						setAttributes( { lazyLoad: value } )
					}
					help={
						lazyLoad
							? __(
									'Both images load when they get close to the viewport.',
									'playful-sparkle-before-after-slider'
								)
							: __(
									'Both images load immediately. Use this for a slider at the top of the page.',
									'playful-sparkle-before-after-slider'
								)
					}
				/>
				<ToggleControl
					label={ __(
						'Enable introductory animation',
						'playful-sparkle-before-after-slider'
					) }
					checked={ introAnimation }
					onChange={ ( value ) =>
						setAttributes( { introAnimation: value } )
					}
					help={ __(
						'Once, after the slider enters the viewport, gently reveal both images.',
						'playful-sparkle-before-after-slider'
					) }
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'Before image',
					'playful-sparkle-before-after-slider'
				) }
				initialOpen={ false }
			>
				<ImageDisplaySettings
					key="before-image-settings"
					sizeSlug={ beforeEffectiveSizeSlug }
					aspectRatio={ effectiveAspectRatio }
					scale={ beforeScale || 'cover' }
					focalLeft={ beforeFocalLeft ?? 50 }
					focalTop={ beforeFocalTop ?? 50 }
					imageUrl={ beforeUrl }
					sizeOptions={ sizeOptions }
					controlKey="before"
					onSizeChange={ ( value ) =>
						setAttributes( { beforeSizeSlug: value } )
					}
					onScaleChange={ ( value ) =>
						setAttributes( { beforeScale: value } )
					}
					onFocalPointChange={ ( point ) =>
						setAttributes( {
							beforeFocalLeft: Math.round( point.x * 100 ),
							beforeFocalTop: Math.round( point.y * 100 ),
						} )
					}
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'After image',
					'playful-sparkle-before-after-slider'
				) }
				initialOpen={ false }
			>
				<ImageDisplaySettings
					key="after-image-settings"
					sizeSlug={ afterEffectiveSizeSlug }
					aspectRatio={ effectiveAspectRatio }
					scale={ afterScale || 'cover' }
					focalLeft={ afterFocalLeft ?? 50 }
					focalTop={ afterFocalTop ?? 50 }
					imageUrl={ afterUrl }
					sizeOptions={ sizeOptions }
					controlKey="after"
					onSizeChange={ ( value ) =>
						setAttributes( { afterSizeSlug: value } )
					}
					onScaleChange={ ( value ) =>
						setAttributes( { afterScale: value } )
					}
					onFocalPointChange={ ( point ) =>
						setAttributes( {
							afterFocalLeft: Math.round( point.x * 100 ),
							afterFocalTop: Math.round( point.y * 100 ),
						} )
					}
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'Description',
					'playful-sparkle-before-after-slider'
				) }
				initialOpen={ false }
			>
				<TextareaControl
					label={ __(
						'Alt text',
						'playful-sparkle-before-after-slider'
					) }
					value={ alt }
					rows={ 3 }
					onChange={ ( value ) => setAttributes( { alt: value } ) }
					help={ __(
						'One description for the whole comparison. Describe what the before and after images show. Leave empty only if the image is purely decorative.',
						'playful-sparkle-before-after-slider'
					) }
				/>
				<TextareaControl
					label={ __(
						'Caption',
						'playful-sparkle-before-after-slider'
					) }
					value={ caption }
					rows={ 2 }
					onChange={ ( value ) =>
						setAttributes( { caption: value } )
					}
					help={ __(
						'Shown below the slider as a figure caption.',
						'playful-sparkle-before-after-slider'
					) }
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'Slider settings',
					'playful-sparkle-before-after-slider'
				) }
				initialOpen={ false }
			>
				<SelectControl
					label={ __(
						'Orientation',
						'playful-sparkle-before-after-slider'
					) }
					value={ orientation }
					options={ [
						{
							value: 'horizontal',
							label: __(
								'Horizontal',
								'playful-sparkle-before-after-slider'
							),
						},
						{
							value: 'vertical',
							label: __(
								'Vertical',
								'playful-sparkle-before-after-slider'
							),
						},
						{
							value: 'diagonal',
							label: __(
								'Diagonal',
								'playful-sparkle-before-after-slider'
							),
						},
					] }
					onChange={ ( value ) =>
						setAttributes( { orientation: value } )
					}
					help={ __(
						'Choose the direction the divider moves when dragged.',
						'playful-sparkle-before-after-slider'
					) }
				/>
				<RangeControl
					label={ __(
						'Starting position (%)',
						'playful-sparkle-before-after-slider'
					) }
					help={ __(
						'How much of the before image is visible on load.',
						'playful-sparkle-before-after-slider'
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
						'playful-sparkle-before-after-slider'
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
						'playful-sparkle-before-after-slider'
					) }
					help={ __(
						'44 px or larger is recommended for touch screens.',
						'playful-sparkle-before-after-slider'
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
						'playful-sparkle-before-after-slider'
					) }
					value={ dividerWidth }
					min={ 1 }
					max={ 12 }
					allowReset
					resetFallbackValue={ DEFAULTS.dividerWidth }
					onChange={ setNumber( 'dividerWidth' ) }
				/>
				<PanelColorSettings
					title={ __(
						'Handle colors',
						'playful-sparkle-before-after-slider'
					) }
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
								'playful-sparkle-before-after-slider'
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
							label: __(
								'Arrow icon',
								'playful-sparkle-before-after-slider'
							),
						},
					] }
				/>
			</PanelBody>

			<PanelBody
				title={ __( 'Labels', 'playful-sparkle-before-after-slider' ) }
				initialOpen={ false }
			>
				<ToggleControl
					label={ __(
						'Show labels',
						'playful-sparkle-before-after-slider'
					) }
					checked={ labelsEnabled }
					onChange={ ( value ) =>
						setAttributes( { labelsEnabled: value } )
					}
				/>
				{ labelsEnabled && (
					<>
						<TextControl
							label={ __(
								'Before label',
								'playful-sparkle-before-after-slider'
							) }
							value={ beforeLabel }
							onChange={ ( value ) =>
								setAttributes( { beforeLabel: value } )
							}
						/>
						<SelectControl
							label={ __(
								'Before label position',
								'playful-sparkle-before-after-slider'
							) }
							value={ beforeLabelPosition }
							options={ [
								{
									value: 'top',
									label: __(
										'Top',
										'playful-sparkle-before-after-slider'
									),
								},
								{
									value: 'center',
									label: __(
										'Center',
										'playful-sparkle-before-after-slider'
									),
								},
								{
									value: 'bottom',
									label: __(
										'Bottom',
										'playful-sparkle-before-after-slider'
									),
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { beforeLabelPosition: value } )
							}
						/>
						<TextControl
							label={ __(
								'After label',
								'playful-sparkle-before-after-slider'
							) }
							value={ afterLabel }
							onChange={ ( value ) =>
								setAttributes( { afterLabel: value } )
							}
						/>
						<SelectControl
							label={ __(
								'After label position',
								'playful-sparkle-before-after-slider'
							) }
							value={ afterLabelPosition }
							options={ [
								{
									value: 'top',
									label: __(
										'Top',
										'playful-sparkle-before-after-slider'
									),
								},
								{
									value: 'center',
									label: __(
										'Center',
										'playful-sparkle-before-after-slider'
									),
								},
								{
									value: 'bottom',
									label: __(
										'Bottom',
										'playful-sparkle-before-after-slider'
									),
								},
							] }
							onChange={ ( value ) =>
								setAttributes( { afterLabelPosition: value } )
							}
						/>
						<PanelColorSettings
							title={ __(
								'Label colors',
								'playful-sparkle-before-after-slider'
							) }
							initialOpen={ false }
							colorSettings={ [
								{
									value: labelTextColor,
									onChange: ( color ) =>
										setAttributes( {
											labelTextColor:
												typeof color === 'string' &&
												/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(
													color
												)
													? color
													: DEFAULTS.labelTextColor,
										} ),
									label: __(
										'Text',
										'playful-sparkle-before-after-slider'
									),
								},
								{
									value: labelBackgroundColor,
									onChange: ( color ) =>
										setAttributes( {
											labelBackgroundColor:
												typeof color === 'string' &&
												/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(
													color
												)
													? color
													: DEFAULTS.labelBackgroundColor,
										} ),
									label: __(
										'Background',
										'playful-sparkle-before-after-slider'
									),
								},
							] }
						/>
					</>
				) }
			</PanelBody>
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
							'playful-sparkle-before-after-slider'
						) }
						instructions={ __(
							'Choose a before image and an after image. You can change everything else in the block sidebar.',
							'playful-sparkle-before-after-slider'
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
		'--ps-ba-label-color': labelTextColor,
		'--ps-ba-label-background': labelBackgroundColor,
	};
	const frameAspectRatio = getAspectRatioCss( effectiveAspectRatio );
	const beforeImageStyle = {
		objectFit: beforeScale || 'cover',
		objectPosition: `${ beforeFocalLeft ?? 50 }% ${
			beforeFocalTop ?? 50
		}%`,
	};
	const afterImageStyle = {
		...( frameAspectRatio ? { aspectRatio: frameAspectRatio } : {} ),
		objectFit: afterScale || 'cover',
		objectPosition: `${ afterFocalLeft ?? 50 }% ${ afterFocalTop ?? 50 }%`,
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
						style={ afterImageStyle }
					/>
					<img
						className="ps-ba__img ps-ba__img--before"
						src={ beforeUrl }
						alt=""
						draggable={ false }
						style={ {
							...beforeImageStyle,
							...( orientation === 'diagonal'
								? { clipPath: diagonalGeometry.clipPath }
								: {} ),
						} }
					/>
					{ labelsEnabled && beforeLabel?.trim() && (
						<span
							className={ `ps-ba__label ps-ba__label--before ps-ba__label--${ beforeLabelPosition }` }
							aria-hidden="true"
						>
							{ beforeLabel }
						</span>
					) }
					{ labelsEnabled && afterLabel?.trim() && (
						<span
							className={ `ps-ba__label ps-ba__label--after ps-ba__label--${ afterLabelPosition }` }
							aria-hidden="true"
						>
							{ afterLabel }
						</span>
					) }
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
