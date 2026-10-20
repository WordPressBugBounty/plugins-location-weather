import {
	useEffect,
	useRef,
	useState,
	useMemo,
	useCallback,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { copyText, toastErrorMsg, toastSuccessMsg } from '../../functions';
import { useDispatch, resolveSelect, useSelect } from '@wordpress/data';
import {
	SavedTemplatesHeader,
	SavedTemplatesPromo,
	SavedTemplatesTable,
	SavedTemplatesPagination,
	SavedTemplatesFooter,
} from './saved-template-parts';

const SavedTemplates = () => {
	const tableCol = [ 'checkBox', 'title', 'editor_type', 'shortcode', 'date', 'action' ];
	const [ selectBulkValue, setSelectBulkValue ] = useState( '' );
	const [ searchValue, setSearchValue ] = useState( '' );
	const [ currentPage, setCurrentPage ] = useState( 1 );
	const [ allCheck, setAllCheck ] = useState( false );
	const [ checkId, setCheckId ] = useState( [] );
	const [ shortcodeCopied, setShortcodeCopied ] = useState( '' );
	const [ noPostText, setNoPostText ] = useState( false );
	const [ classicShortcodeList, setClassicShortcodeList ] = useState( [] );
	const [ loadingClassic, setLoadingClassic ] = useState( true );
	const timeoutRef = useRef( null );

	// Get Block Editor Templates list via REST API.
	const blockTemplateList = useSelect(
		( select ) =>
			select( 'core' )?.getEntityRecords(
				'postType',
				'spl_weather_template',
				{
					status: 'any',
					per_page: -1,
					search: searchValue,
					_fields: [ 'id', 'modified', 'title', 'status' ],
				}
			) || [],
		[ searchValue ]
	);

	// Fetch Classic Shortcode Posts list via AJAX.
	useEffect( () => {
		const fetchClassicShortcodes = async () => {
			setLoadingClassic( true );
			try {
				const response = await fetch( ajaxurl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams( {
						action: 'splw_get_classic_shortcodes',
						nonce: splw_admin_settings_localize?.nonce || '',
						search: searchValue || '',
					} ),
				} );

				const data = await response.json();
				if ( data.success && data.data?.posts ) {
					setClassicShortcodeList( data.data.posts );
				} else {
					setClassicShortcodeList( [] );
				}
			} catch ( error ) {
				// console.error( 'Error fetching classic shortcodes:', error );
				setClassicShortcodeList( [] );
			} finally {
				setLoadingClassic( false );
			}
		};

		fetchClassicShortcodes();
	}, [ searchValue ] );

	// Combine and sort by modified date (newest first).
	const allTemplates = useMemo(
		() => [ ...blockTemplateList, ...classicShortcodeList ].sort( ( a, b ) => {
			return new Date( b.modified ) - new Date( a.modified );
		} ),
		[ blockTemplateList, classicShortcodeList ]
	);

	// Total count for pagination.
	const [ totalPostCount, setTotalPostCount ] = useState( 0 );

	useEffect( () => {
		setTotalPostCount( blockTemplateList.length + classicShortcodeList.length );
	}, [ blockTemplateList, classicShortcodeList ] );

	// Paginate combined list.
	const savedTemplateList = useMemo(
		() => allTemplates.slice(
			searchValue ? 0 : ( currentPage - 1 ) * 10,
			searchValue ? 10 : currentPage * 10
		),
		[ allTemplates, currentPage, searchValue ]
	);

	// Copy Shortcode Upon Clicking Short code.
	const copyShortCodeHandler = useCallback( ( item ) => {
		const isBlockTemplate = blockTemplateList?.some( ( bt ) => bt.id === item.id );
		const updateValue = isBlockTemplate ? `[location_weather id="${ item.id }"]` : `[location-weather id="${ item.id }"]`;
		const copied = copyText( updateValue );

		if ( copied ) {
			setShortcodeCopied( item.id );
		} else {
			toastErrorMsg(
				__( 'Failed to copy shortcode', 'location-weather' )
			);
		}
	}, [] );

	const checkIdHandler = useCallback(
		( itemId ) => {
			const hasValue = checkId.includes( itemId );
			const updateValue = hasValue
				? checkId?.filter( ( value ) => value !== itemId )
				: [ ...checkId, itemId ];
			setCheckId( updateValue );
			setAllCheck( false );
		},
		[ checkId ]
	);

	// Set Search value with debounce.
	const searchValueHandler = ( e ) => {
		const searchInputValue = e.target?.value;
		if ( timeoutRef.current ) {
			clearTimeout( timeoutRef.current );
		}
		timeoutRef.current = setTimeout( () => {
			setSearchValue( searchInputValue );
		}, 100 );
	};

	// Get Delete entity record.
	const {
		deleteEntityRecord,
		editEntityRecord,
		saveEntityRecord,
		saveEditedEntityRecord,
		invalidateResolution,
	} = useDispatch( 'core' );

	// Helper to determine post type from item.
	const getPostType = useCallback( ( item ) => {
		const isBlockTemplate = blockTemplateList?.some( ( bt ) => bt.id === item.id );
		return isBlockTemplate ? 'spl_weather_template' : 'location_weather';
	}, [ blockTemplateList ] );

	const deleteItemHandler = async ( itemId = null ) => {
		const deleteId = itemId ? [ itemId ] : checkId;
		if ( deleteId?.length < 1 ) {
			return;
		}
		const confirmed = window.confirm(
			__(
				'Are you sure you want to delete this saved template?',
				'location-weather'
			)
		);
		if ( confirmed ) {
			await Promise.all(
				deleteId.map( async ( id ) => {
					try {
						const type = getPostType( { id } );
						// For classic shortcodes, delete via AJAX.
						if ( type === 'location_weather' ) {
							const response = await fetch( ajaxurl, {
								method: 'POST',
								headers: {
									'Content-Type': 'application/x-www-form-urlencoded',
								},
								body: new URLSearchParams( {
									action: 'splw_delete_classic_shortcode',
									nonce: splw_admin_settings_localize?.nonce || '',
									post_id: id,
								} ),
							} );
							const data = await response.json();
							if ( ! data.success ) {
								throw new Error( data.data?.message || 'Delete failed' );
							}
						} else {
							await deleteEntityRecord(
								'postType',
								type,
								id,
								{ force: true }
							);
						}
					} catch ( error ) {
						toastErrorMsg(
							`Error deleting template ID: ${ id }: ${ error } `
						);
					}
				} )
			);
			const updateData = itemId
				? checkId?.filter( ( itemValueId ) => itemValueId !== deleteId[ 0 ] )
				: [];
			setCheckId( updateData );
			// Refresh classic list.
			if ( deleteId.some( ( id ) => ! blockTemplateList?.some( ( bt ) => bt.id === id ) ) ) {
				const response = await fetch( ajaxurl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams( {
						action: 'splw_get_classic_shortcodes',
						nonce: splw_admin_settings_localize?.nonce || '',
						search: searchValue || '',
					} ),
				} );
				const data = await response.json();
				if ( data.success && data.data?.posts ) {
					setClassicShortcodeList( data.data.posts );
				}
			}
			toastSuccessMsg( 'Template deleted successfully.' );
		}
	};

	// Update Post Status.
	const updateStatusHandler = async ( newStatus = 'publish' ) => {
		const updateId = checkId;
		if ( updateId?.length < 1 ) {
			return;
		}
		await Promise.all(
			updateId?.map( async ( id ) => {
				try {
					if ( ! id ) {
						return;
					}
					// Determine post type for this ID
					const postType = getPostType( { id } );

					// For classic shortcodes, update via AJAX.
					if ( postType === 'location_weather' ) {
						const response = await fetch( ajaxurl, {
							method: 'POST',
							headers: {
								'Content-Type': 'application/x-www-form-urlencoded',
							},
							body: new URLSearchParams( {
								action: 'splw_update_classic_status',
								nonce: splw_admin_settings_localize?.nonce || '',
								post_id: id,
								status: newStatus,
							} ),
						} );
						const data = await response.json();
						if ( ! data.success ) {
							throw new Error( data.data?.message || 'Update failed' );
						}
					} else {
						// Check if record exists in the store
						const record = await resolveSelect(
							'core'
						).getEntityRecord( 'postType', postType, id );

						if ( ! record ) {
							return;
						}
						await editEntityRecord(
							'postType',
							postType,
							id,
							{ status: newStatus }
						);
						await saveEditedEntityRecord(
							'postType',
							postType,
							id
						);
					}
				} catch ( error ) {
					toastErrorMsg(
						`Error while updating template ID: ${ id }: ${ error } `
					);
				}
			} )
		);
		// Refresh classic list if any were updated.
		if ( updateId.some( ( id ) => ! blockTemplateList?.some( ( bt ) => bt.id === id ) ) ) {
			const response = await fetch( ajaxurl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded',
				},
				body: new URLSearchParams( {
					action: 'splw_get_classic_shortcodes',
					nonce: splw_admin_settings_localize?.nonce || '',
					search: searchValue || '',
				} ),
			} );
			const data = await response.json();
			if ( data.success && data.data?.posts ) {
				setClassicShortcodeList( data.data.posts );
			}
		}
		toastSuccessMsg( 'Template post status updated successfully.' );
		setCheckId( [] );
	};

	// Bulk Action Function.
	const bulkActionHandler = () => {
		if ( selectBulkValue === '' ) {
			return;
		}
		switch ( selectBulkValue ) {
			case 'publish':
				updateStatusHandler( 'publish' );
				break;

			case 'draft':
				updateStatusHandler( 'draft' );
				break;

			case 'delete':
				deleteItemHandler();
				break;

			default:
				break;
		}
		setCheckId( [] );
		setAllCheck( false );
		setSelectBulkValue( '' );
	};

	const duplicateShortcodeHandler = async ( item ) => {
		try {
			const postType = getPostType( item );

			if ( postType === 'spl_weather_template' ) {
				// Block template duplication.
				const original = await resolveSelect( 'core' ).getEntityRecord(
					'postType',
					'spl_weather_template',
					item.id
				);

				if ( ! original ) {
					toastErrorMsg( 'Template not found' );
					return;
				}

				await saveEntityRecord( 'postType', 'spl_weather_template', {
					title: `${ original.title.raw || '(No title)' } (Copy)`,
					content: original.content?.raw || '',
					meta: original.meta || {},
					status: 'draft',
				} );
			} else {
				// Classic shortcode duplication via AJAX.
				const response = await fetch( ajaxurl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams( {
						action: 'splw_duplicate_classic_shortcode',
						nonce: splw_admin_settings_localize?.nonce || '',
						post_id: item.id,
					} ),
				} );
				const data = await response.json();
				if ( ! data.success ) {
					throw new Error( data.data?.message || 'Duplication failed' );
				}
				// Refresh classic list.
				const refreshResponse = await fetch( ajaxurl, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
					},
					body: new URLSearchParams( {
						action: 'splw_get_classic_shortcodes',
						nonce: splw_admin_settings_localize?.nonce || '',
						search: searchValue || '',
					} ),
				} );
				const refreshData = await refreshResponse.json();
				if ( refreshData.success && refreshData.data?.posts ) {
					setClassicShortcodeList( refreshData.data.posts );
				}
			}

			// Refresh block templates.
			invalidateResolution( 'getEntityRecords', [
				'postType',
				'spl_weather_template',
			] );

			toastSuccessMsg( 'Template duplicated successfully.' );
		} catch ( error ) {
			toastErrorMsg( `Failed to duplicate template: ${ error.message }` );
		}
	};

	useEffect( () => {
		if ( ! shortcodeCopied ) return;

		const timer = setTimeout( () => {
			setShortcodeCopied( '' );
		}, 2000 );

		return () => clearTimeout( timer );
	}, [ shortcodeCopied ] );

	useEffect( () => {
		if ( savedTemplateList?.length < 1 && ! loadingClassic ) {
			if ( timeoutRef.current ) {
				clearTimeout( timeoutRef.current );
			}
			timeoutRef.current = setTimeout( () => {
				setNoPostText( true );
			}, 300 );
		}
	}, [ savedTemplateList, loadingClassic ] );

	// Pagination - memoize to prevent unnecessary recalculations
	const totalPages = useMemo(
		() => Math.ceil( totalPostCount / 10 ),
		[ totalPostCount ]
	);

	const pages = useMemo(
		() => Array.from( { length: totalPages }, ( _, i ) => i + 1 ),
		[ totalPages ]
	);

	return (
		<div className="splw-saved-templates-page-wrapper">
			<div className="splw-saved-templates-page-container">
				<SavedTemplatesHeader
					selectBulkValue={ selectBulkValue }
					setSelectBulkValue={ setSelectBulkValue }
					onApplyBulkAction={ bulkActionHandler }
					onSearch={ searchValueHandler }
				/>
				<SavedTemplatesTable
					tableCol={ tableCol }
					allCheck={ allCheck }
					onAllCheckChange={ () => {
						setAllCheck( ( prev ) => ! prev );
						setCheckId(
							! allCheck
								? savedTemplateList?.map(
										( listItem ) => listItem.id
								  )
								: []
						);
					} }
					savedTemplateList={ savedTemplateList }
					checkId={ checkId }
					shortcodeCopied={ shortcodeCopied }
					noPostText={ noPostText }
					onCheckIdChange={ checkIdHandler }
					onCopyShortCode={ copyShortCodeHandler }
					onDuplicate={ duplicateShortcodeHandler }
					onDelete={ deleteItemHandler }
					blockTemplateList={ blockTemplateList }
				/>
				<SavedTemplatesFooter
					currentPage={ currentPage }
					totalPages={ totalPages }
					totalPostCount={ totalPostCount }
					pages={ pages }
				>
					<SavedTemplatesPagination
						currentPage={ currentPage }
						pages={ pages }
						onPageChange={ setCurrentPage }
					/>
				</SavedTemplatesFooter>
			</div>
			<SavedTemplatesPromo />
		</div>
	);
};

export default SavedTemplates;
