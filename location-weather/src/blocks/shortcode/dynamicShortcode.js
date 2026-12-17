/**
 * Shortcode select component.
 */
import { __ } from '@wordpress/i18n';
import { decodeEntities } from '@wordpress/html-entities';

const DynamicShortcodeInput = ( {
	attributes: { shortcode },
	shortCodeList,
	shortcodeUpdate,
} ) => (
	<div className="splwp-gutenberg-shortcode">
		<select
			className="splwp-shortcode-selector"
			aria-label={ __( 'Select a shortcode', 'location-weather' ) }
			onChange={ ( e ) => shortcodeUpdate( e ) }
			value={ shortcode }
		>
			<option value={ 0 }>
				{ __( '-- Select a shortcode --', 'location-weather' ) }
			</option>
			{ shortCodeList.map( ( shortcodeItem ) => {
				// PHP sends the title HTML-escaped, while React prints text as is.
				const title = decodeEntities( shortcodeItem.title );
				const label =
					title.length > 35 ? `${ title.substring( 0, 30 ) }....` : title;

				return (
					<option
						value={ shortcodeItem.id.toString() }
						key={ shortcodeItem.id.toString() }
					>
						{ `${ label } #(${ shortcodeItem.id })` }
					</option>
				);
			} ) }
		</select>
	</div>
);

export default DynamicShortcodeInput;
