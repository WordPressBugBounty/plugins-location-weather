import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { AdditionalCodesIcon, AdvancedIcon, APIKeyIcon, ToolsIcon } from '../../icons';
import {
	AdditionalCodes,
	AdvancedControls,
	Tools,
	WeatherAPIKey,
} from './settings-tab-content';
const Settings = ( { setPageAndHash } ) => {
	const [ settingTab, setSettingTab ] = useState( 'weather-api' );
	const [ settingsOptions, setSettingsOptions ] = useState(
		splw_admin_settings_localize?.settings
	);

	const tabs = [
		{
			label: __( 'Weather API Key', 'location-weather' ),
			Icon: APIKeyIcon,
			value: 'weather-api',
			Render: WeatherAPIKey,
		},
		{
			label: __( 'Advanced Controls', 'location-weather' ),
			Icon: AdvancedIcon,
			value: 'advanced',
			Render: AdvancedControls,
		},
		{
			label: __( 'Additional CSS & JS', 'location-weather' ),
			Icon: AdditionalCodesIcon,
			value: 'additional',
			Render: AdditionalCodes,
		},
		{
			label: __( 'Tools', 'location-weather' ),
			Icon: ToolsIcon,
			value: 'tools',
			Render: Tools,
		},
	];
	return (
		<section className="splw-settings-page-container spl-d-flex">
			<div className="splw-setting-tabs-wrapper spl-d-block">
				<ul className="splw-setting-tabs">
					{ tabs?.map( ( { label, value, Icon } ) => (
						<li
							key={ value }
							className={ `splw-setting-tab spl-d-flex sp-cursor-pointer sp-gap-8px${
								settingTab === value ? ' active' : ''
							}` }
							onClick={ () => setSettingTab( value ) }
						>
							<span className="splw-setting-icon">
								<Icon />
							</span>{ ' ' }
							<span>{ label }</span>
						</li>
					) ) }
				</ul>
				<div className="splw-setting-tabs-bottom"></div>
			</div>
			<div className="splw-setting-tab-content">
				{ tabs?.map( ( { value, Render } ) =>
					settingTab === value ? (
						<Render
							settingsOptions={ settingsOptions }
							setSettingsOptions={ setSettingsOptions }
							setPageAndHash={ setPageAndHash }
							key={ value }
						/>
					) : null
				) }
			</div>
		</section>
	);
};

export default Settings;
