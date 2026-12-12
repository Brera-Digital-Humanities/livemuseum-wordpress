( () => {
	const updateCover = () => {
		const image = document.querySelector(
			'.wp-block-cover__image-background[data-lm-explorer-covers]'
		);

		if ( ! image ) {
			return;
		}

		try {
			const covers = JSON.parse( image.dataset.lmExplorerCovers || '[]' );
			if ( covers.length < 2 ) {
				return;
			}

			const storageKey = 'livemuseumExplorerCover';
			const current = image.getAttribute( 'src' );
			const previous = window.localStorage.getItem( storageKey );

			if ( current !== previous ) {
				window.localStorage.setItem( storageKey, current );
				return;
			}

			const available = covers.filter( ( cover ) => cover !== previous );
			const next =
				available[ Math.floor( Math.random() * available.length ) ];

			image.removeAttribute( 'srcset' );
			image.removeAttribute( 'sizes' );
			image.setAttribute( 'src', next );
			window.localStorage.setItem( storageKey, next );
		} catch {
			// Se storage o JSON non sono disponibili, resta valida la scelta casuale server-side.
		}
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', updateCover, {
			once: true,
		} );
	} else {
		updateCover();
	}
} )();
