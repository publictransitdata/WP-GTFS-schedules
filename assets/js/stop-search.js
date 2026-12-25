/**
 * Shows matching stops under the search field as riders type. They are plain links; the arrow keys
 * move between them and Escape closes them. Without this script the form lists the stops on the stop page.
 */
( function () {
	const TYPING_PAUSE_MS = 250;

	document.querySelectorAll( '[data-gtfs-stop-search]' ).forEach( suggestStops );

	function suggestStops( form ) {
		const field = form.querySelector( 'input[type="search"]' );
		const suggestions = form.querySelector( '[data-gtfs-stop-results]' );
		const status = form.querySelector( '[data-gtfs-stop-status]' );
		const minLength = Number( form.dataset.minLength );
		let typing = 0;
		let request = null;

		function close() {
			clearTimeout( typing );
			request?.abort();
			suggestions.hidden = true;
			status.textContent = '';
		}

		async function search() {
			const url = new URL( form.dataset.gtfsStopSearch );
			url.searchParams.set( 'search', field.value.trim() );
			request = new AbortController();

			const response = await fetch( url, { headers: { Accept: 'application/json' }, signal: request.signal } );

			if ( ! response.ok ) {
				return;
			}

			const { html, summary } = await response.json();

			suggestions.innerHTML = html;
			suggestions.hidden = false;
			status.textContent = summary;
		}

		field.addEventListener( 'input', () => {
			clearTimeout( typing );
			request?.abort();

			if ( field.value.trim().length < minLength ) {
				close();
				return;
			}

			typing = setTimeout( () => search().catch( () => {} ), TYPING_PAUSE_MS );
		} );

		form.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! suggestions.hidden ) {
				event.preventDefault();
				close();
				field.focus();
				return;
			}

			const step = { ArrowDown: 1, ArrowUp: -1 }[ event.key ];

			if ( ! step || suggestions.hidden ) {
				return;
			}

			const stops = [ field, ...suggestions.querySelectorAll( 'a' ) ];
			const index = stops.indexOf( document.activeElement );

			if ( index >= 0 ) {
				event.preventDefault();
				stops[ ( index + step + stops.length ) % stops.length ].focus();
			}
		} );

		form.addEventListener( 'focusout', ( event ) => {
			if ( ! form.contains( event.relatedTarget ) ) {
				close();
			}
		} );
	}
} )();
