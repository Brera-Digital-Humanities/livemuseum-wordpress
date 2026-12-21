// Runtime Interactivity API del post-grid: infinite scroll via IntersectionObserver.
import { store, getElement } from '@wordpress/interactivity';
import { parseNextPage, onlyNewCards } from './logic';

const STORE_NAMESPACE = 'livemuseum/post-grid';

// Anticipo con cui si richiede la pagina successiva, per nascondere l'attesa della rete.
const PRELOAD_MARGIN = '600px';

// Lazy-load delle thumbnail (data-src → src, con fade-in al load).
function loadImages( cards ) {
	cards.forEach( ( card ) => {
		const img = card.querySelector( 'img[data-src]' );
		if ( ! img ) {
			return;
		}
		img.classList.add( 'is-loading' );
		const finish = () => {
			img.classList.remove( 'is-loading' );
			img.removeAttribute( 'data-src' );
			img.removeEventListener( 'load', finish );
			img.removeEventListener( 'error', finish );
		};
		img.addEventListener( 'load', finish );
		img.addEventListener( 'error', finish );
		img.src = img.dataset.src;
	} );
}

function initInfiniteScroll( ref, more ) {
	const grid = ref.querySelector( '.lm-post-grid__grid' );
	const labelDefault = more.textContent;
	let isLoading = false;
	let observer = null;

	const loadMore = async () => {
		if ( isLoading ) {
			return;
		}
		isLoading = true;
		more.textContent = more.dataset.labelLoading;

		try {
			const response = await window.fetch( more.href );
			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const { cards, nextUrl } = parseNextPage(
				await response.text(),
				ref.dataset.lmGrid
			);
			const knownIds = [ ...grid.children ].map( ( card ) => card.dataset.postId );
			const newCards = onlyNewCards( cards, knownIds );
			grid.append( ...newCards );
			loadImages( newCards );

			if ( ! nextUrl ) {
				observer.disconnect();
				more.hidden = true;
				ref.querySelector( '.lm-post-grid__status--end' )?.classList.add( 'is-visible' );
				return;
			}

			more.href = nextUrl;
			more.textContent = labelDefault;

			// Riosserva il link: se è ancora vicino al viewport (schermi alti) parte subito un altro batch.
			observer.unobserve( more );
			observer.observe( more );
		} catch {
			// Il link resta visibile: si riprova al click o tornandoci sopra con lo scroll.
			more.textContent = more.dataset.labelError;
		} finally {
			isLoading = false;
		}
	};

	observer = new window.IntersectionObserver(
		( entries ) => {
			if ( entries.some( ( entry ) => entry.isIntersecting ) ) {
				loadMore();
			}
		},
		{ rootMargin: PRELOAD_MARGIN }
	);
	observer.observe( more );

	more.addEventListener( 'click', ( event ) => {
		event.preventDefault();
		loadMore();
	} );
}

store( STORE_NAMESPACE, {
	callbacks: {
		init() {
			const { ref } = getElement();
			if ( ! ref ) {
				return;
			}

			loadImages( ref.querySelectorAll( '.lm-post-grid__card' ) );

			const more = ref.querySelector( '.lm-post-grid__more' );
			if ( more ) {
				initInfiniteScroll( ref, more );
			}
		},
	},
} );
