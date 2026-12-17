import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Load the Crisp chat widget and open it.
 *
 * Crisp is a third-party service, so its script is only requested after the
 * user asks for a chat by clicking the button.
 */
const openCrispChat = ( websiteId ) => {
	if ( ! window.$crisp ) {
		window.$crisp = [];
		window.CRISP_WEBSITE_ID = websiteId;
		const script = document.createElement( 'script' );
		script.src = 'https://client.crisp.chat/l.js';
		script.async = true;
		document.head.appendChild( script );
	}
	// Commands queued before the script loads run once it is ready.
	window.$crisp.push( [ 'do', 'chat:show' ] );
	window.$crisp.push( [ 'do', 'chat:open' ] );
};

const SupportChat = () => {
	const websiteId =
		window.splw_admin_settings_localize?.crisp_website_id || '';
	const [ started, setStarted ] = useState( false );

	// Once Crisp is loaded it shows its own launcher.
	if ( ! websiteId || started ) {
		return null;
	}

	return (
		<button
			type="button"
			className="splw-support-chat-button"
			title={ __(
				'Opens a live chat with our support team, provided by Crisp.',
				'location-weather'
			) }
			onClick={ () => {
				openCrispChat( websiteId );
				setStarted( true );
			} }
		>
			{ __( 'Chat with us', 'location-weather' ) }
		</button>
	);
};

export default SupportChat;
