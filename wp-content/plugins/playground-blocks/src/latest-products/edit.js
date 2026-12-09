import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Editor UI for the dynamic Latest products block.
 * The visible list comes from render.php, not from save().
 *
 * @param {{ attributes: Object, setAttributes: ( next: Object ) => void }} props Block props from the editor.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { count = 3, title = '' } = attributes;
	const blockProps = useBlockProps( {
		className: 'playground-latest-products-editor',
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Products', 'playground-blocks' ) }>
					<TextControl
						label={ __( 'Heading', 'playground-blocks' ) }
						value={ title }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
					<RangeControl
						label={ __( 'Number of items', 'playground-blocks' ) }
						value={ count }
						onChange={ ( value ) =>
							setAttributes( { count: value } )
						}
						min={ 1 }
						max={ 12 }
					/>
					<p>
						{ __(
							'This preview is rendered by PHP in render.php.',
							'playground-blocks'
						) }
					</p>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<ServerSideRender
					block="playground/latest-products"
					attributes={ attributes }
				/>
			</div>
		</>
	);
}
