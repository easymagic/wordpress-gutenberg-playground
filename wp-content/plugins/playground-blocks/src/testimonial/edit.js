import { __ } from '@wordpress/i18n';
import {
	AlignmentControl,
	BlockControls,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	ColorPalette,
	PanelBody,
	SelectControl,
} from '@wordpress/components';

const COLORS = [
	{ name: __( 'Sand', 'playground-blocks' ), color: '#f3efe4' },
	{ name: __( 'Paper', 'playground-blocks' ), color: '#ffffff' },
	{ name: __( 'Ink', 'playground-blocks' ), color: '#1e1a17' },
	{ name: __( 'Rust', 'playground-blocks' ), color: '#9a3412' },
	{ name: __( 'Pine', 'playground-blocks' ), color: '#1e4d3a' },
	{ name: __( 'Sea', 'playground-blocks' ), color: '#135e96' },
];

/**
 * Editor UI for the static Testimonial block.
 *
 * @param {{ attributes: Object, setAttributes: ( next: Object ) => void }} props Block props from the editor.
 */
export default function Edit( { attributes, setAttributes } ) {
	const {
		heading = '',
		quote = '',
		author = '',
		role = '',
		mediaId,
		mediaUrl,
		mediaAlt = '',
		mediaWidth,
		mediaHeight,
		alignment = 'left',
		backgroundColor = '#f3efe4',
		textColor = '#1e1a17',
	} = attributes;

	const blockProps = useBlockProps( {
		className: mediaUrl
			? 'playground-testimonial playground-testimonial--has-image'
			: 'playground-testimonial',
		style: {
			backgroundColor,
			color: textColor,
			textAlign: alignment,
		},
	} );

	const onSelectImage = ( media ) => {
		setAttributes( {
			mediaId: media.id,
			mediaUrl: media.url,
			mediaAlt: media.alt || '',
			mediaWidth: media.width,
			mediaHeight: media.height,
		} );
	};

	const onClearImage = () => {
		setAttributes( {
			mediaId: undefined,
			mediaUrl: undefined,
			mediaAlt: '',
			mediaWidth: undefined,
			mediaHeight: undefined,
		} );
	};

	return (
		<>
			<BlockControls>
				<AlignmentControl
					value={ alignment }
					onChange={ ( nextAlign ) =>
						setAttributes( { alignment: nextAlign || 'left' } )
					}
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody
					title={ __( 'Layout', 'playground-blocks' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Text alignment', 'playground-blocks' ) }
						value={ alignment }
						options={ [
							{
								label: __( 'Left', 'playground-blocks' ),
								value: 'left',
							},
							{
								label: __( 'Centre', 'playground-blocks' ),
								value: 'center',
							},
							{
								label: __( 'Right', 'playground-blocks' ),
								value: 'right',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { alignment: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Colours', 'playground-blocks' ) }
					initialOpen={ true }
				>
					<p className="playground-testimonial__control-label">
						{ __( 'Background colour', 'playground-blocks' ) }
					</p>
					<ColorPalette
						colors={ COLORS }
						value={ backgroundColor }
						onChange={ ( color ) =>
							setAttributes( {
								backgroundColor: color || '#f3efe4',
							} )
						}
						clearable={ false }
					/>
					<p className="playground-testimonial__control-label">
						{ __( 'Text colour', 'playground-blocks' ) }
					</p>
					<ColorPalette
						colors={ COLORS }
						value={ textColor }
						onChange={ ( color ) =>
							setAttributes( { textColor: color || '#1e1a17' } )
						}
						clearable={ false }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="playground-testimonial__media">
					{ mediaUrl && (
						<img
							className="playground-testimonial__image"
							src={ mediaUrl }
							alt={ mediaAlt || '' }
							width={ mediaWidth || undefined }
							height={ mediaHeight || undefined }
						/>
					) }
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ onSelectImage }
							allowedTypes={ [ 'image' ] }
							value={ mediaId }
							render={ ( { open } ) => (
								<Button onClick={ open } variant="secondary">
									{ mediaUrl
										? __(
												'Replace image',
												'playground-blocks'
											)
										: __(
												'Add image',
												'playground-blocks'
											) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ mediaUrl && (
						<Button
							variant="link"
							isDestructive
							onClick={ onClearImage }
						>
							{ __( 'Remove image', 'playground-blocks' ) }
						</Button>
					) }
				</div>
				<div className="playground-testimonial__body">
					<RichText
						tagName="h3"
						className="playground-testimonial__heading"
						value={ heading }
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
						placeholder={ __( 'Heading…', 'playground-blocks' ) }
						allowedFormats={ [] }
					/>
					<RichText
						tagName="blockquote"
						className="playground-testimonial__quote"
						value={ quote }
						onChange={ ( value ) =>
							setAttributes( { quote: value } )
						}
						placeholder={ __( 'Quote…', 'playground-blocks' ) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>
					<RichText
						tagName="p"
						className="playground-testimonial__author"
						value={ author }
						onChange={ ( value ) =>
							setAttributes( { author: value } )
						}
						placeholder={ __( 'Name…', 'playground-blocks' ) }
						allowedFormats={ [] }
					/>
					<RichText
						tagName="p"
						className="playground-testimonial__role"
						value={ role }
						onChange={ ( value ) =>
							setAttributes( { role: value } )
						}
						placeholder={ __( 'Role…', 'playground-blocks' ) }
						allowedFormats={ [] }
					/>
				</div>
			</div>
		</>
	);
}
