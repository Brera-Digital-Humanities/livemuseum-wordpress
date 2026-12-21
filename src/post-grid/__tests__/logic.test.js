import { parseNextPage, onlyNewCards } from '../logic';

const card = ( id ) =>
	`<article class="lm-post-grid__card" data-post-id="${ id }"></article>`;

const grid = ( id, ids, next = '' ) => `
	<section data-lm-grid="${ id }">
		<div class="lm-post-grid__grid">${ ids.map( card ).join( '' ) }</div>
		${ next ? `<a class="lm-post-grid__more" href="${ next }">Carica altri</a>` : '' }
	</section>`;

const idsOf = ( cards ) => cards.map( ( c ) => c.dataset.postId );

describe( 'post-grid/logic', () => {
	describe( 'parseNextPage', () => {
		it( 'estrae card e URL della pagina seguente', () => {
			const html = grid( 'lm-post-grid-1', [ 1, 2 ], '/?s=a&amp;lm-post-grid-1=3' );
			const { cards, nextUrl } = parseNextPage( html, 'lm-post-grid-1' );
			expect( idsOf( cards ) ).toEqual( [ '1', '2' ] );
			expect( nextUrl ).toBe( '/?s=a&lm-post-grid-1=3' );
		} );
		it( 'ultima pagina: nextUrl vuoto', () => {
			const html = grid( 'lm-post-grid-1', [ 9 ] );
			expect( parseNextPage( html, 'lm-post-grid-1' ).nextUrl ).toBe( '' );
		} );
		it( 'con più griglie legge solo quella richiesta', () => {
			const html =
				grid( 'lm-post-grid-1', [ 1 ], '/?lm-post-grid-1=3' ) +
				grid( 'lm-post-grid-2', [ 5, 6 ] );
			const { cards, nextUrl } = parseNextPage( html, 'lm-post-grid-2' );
			expect( idsOf( cards ) ).toEqual( [ '5', '6' ] );
			expect( nextUrl ).toBe( '' );
		} );
		it( 'griglia assente: nessuna card e nessuna pagina seguente', () => {
			expect( parseNextPage( '<p>vuoto</p>', 'lm-post-grid-1' ) ).toEqual( {
				cards: [],
				nextUrl: '',
			} );
		} );
	} );

	describe( 'onlyNewCards', () => {
		it( 'scarta le card già presenti', () => {
			const { cards } = parseNextPage( grid( 'g', [ 1, 2, 3 ] ), 'g' );
			expect( idsOf( onlyNewCards( cards, [ '1', '9' ] ) ) ).toEqual( [ '2', '3' ] );
		} );
	} );
} );
