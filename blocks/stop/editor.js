/**
 * Editor side of the Stop block. The stop comes from the address (?stop=…) when visitors choose one
 * in a Stop search block, so the editor previews the search field they see without it.
 */
( function ( blocks, blockEditor, components, element, i18n, ServerSideRender ) {
	const el = element.createElement;
	const { __ } = i18n;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { Disabled, PanelBody } = components;

	blocks.registerBlockType( 'ptd-gtfs-schedules/stop', {
		edit() {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'How this page works', 'ptd-gtfs-schedules' ) },
						el( 'p', null, __( 'Every Stop search block on the site leads to the page with this block, adding the chosen stop to the address. Visitors then see its next departures and its lines.', 'ptd-gtfs-schedules' ) ),
						el( 'p', null, __( 'Without a stop in the address, visitors see the search field.', 'ptd-gtfs-schedules' ) )
					)
				),
				el( Disabled, null, el( ServerSideRender, { block: 'ptd-gtfs-schedules/stop' } ) )
			);
		},
	} );
} )( wp.blocks, wp.blockEditor, wp.components, wp.element, wp.i18n, wp.serverSideRender );
