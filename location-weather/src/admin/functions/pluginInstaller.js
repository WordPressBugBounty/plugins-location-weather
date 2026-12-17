import axios from 'axios';
import { __, sprintf } from '@wordpress/i18n';
import { toastErrorMsg, toastSuccessMsg } from './index';

const setupPlugin = async ( slug, task ) => {
	const formData = new FormData();
	formData.append( 'nonce', splw_admin_settings_localize.nonce );
	formData.append( 'action', 'splw_setup_plugin' );
	formData.append( 'slug', slug );
	formData.append( 'task', task );

	try {
		const { data } = await axios.post( ajaxurl, formData );
		return data?.success
			? { status: data.data.status }
			: { error: data?.data };
	} catch ( error ) {
		return { error: error?.response?.data?.data };
	}
};

// Turn the card's button into the one of the plugin's new status.
const showStatus = ( button, status ) => {
	const next = document.createElement( 'button' );
	next.type = 'button';
	if ( status === 'active' ) {
		next.className = 'button button-disabled';
		next.disabled = true;
		next.textContent = __( 'Active', 'location-weather' );
	} else {
		next.className = 'button button-primary activate-now';
		next.dataset.slug = button.dataset.slug;
		next.dataset.name = button.dataset.name;
		next.textContent = __( 'Activate', 'location-weather' );
	}

	const hadFocus = button === document.activeElement;
	button.replaceWith( next );
	if ( hadFocus ) {
		next.focus();
	}
};

/**
 * Install and activate the "Our Plugins" cards' plugins without leaving the page.
 *
 * @param {HTMLElement|null} container Element that holds the plugin cards.
 */
const initPluginInstaller = ( container ) => {
	container?.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( '.install-now, .activate-now' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();

		// A request for this plugin is already running.
		if ( button.classList.contains( 'updating-message' ) ) {
			return;
		}

		const { slug, name } = button.dataset;
		const task = button.classList.contains( 'install-now' )
			? 'install'
			: 'activate';
		const label = button.textContent;

		// WordPress core styles this class with a spinning icon.
		button.classList.add( 'updating-message' );
		button.setAttribute( 'aria-disabled', 'true' );
		button.textContent =
			task === 'install'
				? __( 'Installing…', 'location-weather' )
				: __( 'Activating…', 'location-weather' );

		const { status, error } = await setupPlugin( slug, task );

		if ( ! status ) {
			button.classList.remove( 'updating-message' );
			button.removeAttribute( 'aria-disabled' );
			button.textContent = label;
			toastErrorMsg(
				typeof error === 'string' && error
					? error
					: __( 'Something Went Wrong', 'location-weather' )
			);
			return;
		}

		showStatus( button, status );
		toastSuccessMsg(
			status === 'active'
				? /* translators: %s: plugin name. */
				  sprintf( __( '%s is active', 'location-weather' ), name )
				: /* translators: %s: plugin name. */
				  sprintf( __( '%s installed', 'location-weather' ), name )
		);
	} );
};

export default initPluginInstaller;
