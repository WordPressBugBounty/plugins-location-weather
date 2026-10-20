import { __ } from '@wordpress/i18n';
import ToggleCard from '../../dashboard-parts/toggleCard';

const Blocks = ( { blockSettings, blockShowHideHandler } ) => {
	return (
		<div className="spl-weather-blocks-settings-container">
			<div className="splw-blocks-header-title">
				<h3 className="spl-weather-blocks-setting-title">{ __( 'Weather & AQI Blocks', 'location-weather' ) }</h3>
				<p className="splw-blocks-subtitle">
					{ __(
						'Turn blocks on or off as needed to improve performance.',
						'location-weather'
					) }
				</p>
			</div>
			<div className="spl-weather-blocks-settings-card-wrapper">
				{ blockSettings?.map( ( card, i ) => (
					<ToggleCard
						key={ i }
						attributes={ card }
						blockShowHideHandler={ blockShowHideHandler }
					/>
				) ) }
			</div>
		</div>
	);
};

export default Blocks;
