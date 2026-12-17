import { useBlockProps } from '@wordpress/block-editor';
import { escapeAttribute, escapeHTML } from '@wordpress/escape-html';
import { __ } from '@wordpress/i18n';
import DynamicShortcodeInput from './dynamicShortcode';
import { ShortcodePreviewImage } from './icons';

const Edit = ( { attributes, setAttributes } ) => {
	const shortCodeList = sp_location_weather.shortCodeList;

	const shortcodeUpdate = ( e ) => {
		setAttributes( { shortcode: e.target.value } );
	};

	if ( attributes.isPreview ) {
		return <ShortcodePreviewImage />;
	}

	return (
		<div
			{ ...useBlockProps( {
				className: 'splwp-shortcode-renderer-block',
			} ) }
		>
			<div className="components-placeholder spl-weather-shortcode-placeholder is-large">
				<div className="components-placeholder__label">
					<img
						className="block-editor-block-icon"
						src={ escapeAttribute(
							sp_location_weather.url +
								'/gutenberg-images/lw-icon.svg'
						) }
						alt=""
					/>
					<span>
						{ escapeHTML(
							__( 'Location Weather', 'location-weather' )
						) }
					</span>
				</div>
				{ shortCodeList.length > 0 ? (
					<>
						<div className="components-placeholder__instructions">
							{ __( 'Select a shortcode', 'location-weather' ) }
						</div>
						<DynamicShortcodeInput
							attributes={ attributes }
							shortCodeList={ shortCodeList }
							shortcodeUpdate={ shortcodeUpdate }
						/>
					</>
				) : (
					<div className="components-placeholder__instructions">
						{ escapeHTML(
							__(
								'No shortcode found. Please add a Location Weather block to continue.',
								'location-weather'
							)
						) }
					</div>
				) }
			</div>
		</div>
	);
};

export default Edit;
