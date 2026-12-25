/**
 * Editor side of the Stop search block: a preview rendered by the server, switched off so that
 * trying the field does not leave the editor.
 */
( function ( blocks, blockEditor, components, element, i18n, ServerSideRender ) {
	const el = element.createElement;
	const { __ } = i18n;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { Disabled, PanelBody } = components;

	blocks.registerBlockType( 'ptd-gtfs-schedules/stop-search', {
		edit() {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'How the search works', 'ptd-gtfs-schedules' ) },
						el( 'p', null, __( 'Stops open on the page with the Stop block. Create that page first.', 'ptd-gtfs-schedules' ) )
					)
				),
				el( Disabled, null, el( ServerSideRender, { block: 'ptd-gtfs-schedules/stop-search' } ) )
			);
		},
	} );
} )( wp.blocks, wp.blockEditor, wp.components, wp.element, wp.i18n, wp.serverSideRender );
