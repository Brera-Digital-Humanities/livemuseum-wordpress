import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import './style.scss';

function Edit( { attributes, setAttributes } ) {
	const { exploreUrl } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Link', 'livemuseum' ) } initialOpen={ true }>
					<TextControl
						label={ __( 'URL di Explore', 'livemuseum' ) }
						value={ exploreUrl || '' }
						onChange={ ( v ) => setAttributes( { exploreUrl: v } ) }
						help={ __( 'Sito principale LiveMuseum. Vuoto = https://livemuseum.it/', 'livemuseum' ) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				<ServerSideRender block={ metadata.name } attributes={ attributes } />
			</div>
		</>
	);
}

registerBlockType( metadata.name, { edit: Edit } );
