import { RichText, useBlockProps } from '@wordpress/block-editor';

/**
 * Static markup stored in post content.
 * The selectors here must match the source selectors in block.json.
 *
 * @param {Object} props            Block props.
 * @param {Object} props.attributes Saved attributes.
 */
export default function save( { attributes } ) {
	const {
		heading = '',
		quote = '',
		author = '',
		role = '',
		mediaUrl,
		mediaAlt = '',
		mediaWidth,
		mediaHeight,
		alignment = 'left',
		backgroundColor = '#f3efe4',
		textColor = '#1e1a17',
	} = attributes;

	const blockProps = useBlockProps.save( {
		className: mediaUrl
			? 'playground-testimonial playground-testimonial--has-image'
			: 'playground-testimonial',
		style: {
			backgroundColor,
			color: textColor,
			textAlign: alignment,
		},
	} );

	return (
		<div { ...blockProps }>
			{ mediaUrl && (
				<img
					className="playground-testimonial__image"
					src={ mediaUrl }
					alt={ mediaAlt || '' }
					width={ mediaWidth || undefined }
					height={ mediaHeight || undefined }
					loading="lazy"
					decoding="async"
				/>
			) }
			<div className="playground-testimonial__body">
				<RichText.Content
					tagName="h3"
					className="playground-testimonial__heading"
					value={ heading }
				/>
				<RichText.Content
					tagName="blockquote"
					className="playground-testimonial__quote"
					value={ quote }
				/>
				<RichText.Content
					tagName="p"
					className="playground-testimonial__author"
					value={ author }
				/>
				<RichText.Content
					tagName="p"
					className="playground-testimonial__role"
					value={ role }
				/>
			</div>
		</div>
	);
}
