// Logica pura del post-grid: nessun accesso alla pagina corrente, niente Interactivity API.

// Estrae dall'HTML della pagina successiva le card della griglia indicata e l'URL della pagina seguente.
export function parseNextPage( html, gridId ) {
	const doc = new DOMParser().parseFromString( html, 'text/html' );
	const grid = doc.querySelector( `[data-lm-grid="${ gridId }"]` );

	if ( ! grid ) {
		return { cards: [], nextUrl: '' };
	}

	const more = grid.querySelector( '.lm-post-grid__more' );
	return {
		cards: [ ...grid.querySelectorAll( '.lm-post-grid__card' ) ],
		nextUrl: more ? more.getAttribute( 'href' ) : '',
	};
}

// Scarta le card già presenti: se esce un nuovo articolo durante lo scroll, le pagine slittano.
export function onlyNewCards( cards, knownIds ) {
	const known = new Set( knownIds );
	return cards.filter( ( card ) => ! known.has( card.dataset.postId ) );
}
