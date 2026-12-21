<?php
/**
 * Render server-side del blocco livemuseum/post-grid.
 *
 * @var array  $attributes
 * @var string $content
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$show_header     = ! empty( $attributes['showHeader'] );
$heading         = isset( $attributes['heading'] ) ? (string) $attributes['heading'] : '';
$link_label      = isset( $attributes['linkLabel'] ) ? (string) $attributes['linkLabel'] : '';
$link_url        = isset( $attributes['linkUrl'] ) ? (string) $attributes['linkUrl'] : '';
$pagination_mode = isset( $attributes['paginationMode'] ) && 'fixed' === $attributes['paginationMode'] ? 'fixed' : 'infinite';
$post_source     = isset( $attributes['postSource'] ) ? (string) $attributes['postSource'] : 'all';
$category_ids  = isset( $attributes['categoryIds'] ) && is_array( $attributes['categoryIds'] )
	? array_values( array_filter( array_map( 'intval', $attributes['categoryIds'] ) ) )
	: array();
$initial_count = isset( $attributes['initialCount'] ) ? max( 1, (int) $attributes['initialCount'] ) : 12;
$batch_size    = isset( $attributes['batchSize'] ) ? max( 1, (int) $attributes['batchSize'] ) : 12;
$max_posts     = isset( $attributes['maxPosts'] ) ? max( 1, (int) $attributes['maxPosts'] ) : 200;

// Parametro URL con la pagina di questa griglia (es. ?lm-post-grid-1=2): il JS scarica così i batch successivi.
$grid_id     = wp_unique_prefixed_id( 'lm-post-grid-' );
$is_infinite = 'infinite' === $pagination_mode;
$page        = 1;
if ( $is_infinite && isset( $_GET[ $grid_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page = min( 1000, max( 1, (int) $_GET[ $grid_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

$query_args = array(
	'post_type'           => 'post',
	'posts_per_page'      => $max_posts,
	'ignore_sticky_posts' => true,
	'no_found_rows'       => ! $is_infinite,
);

if ( $is_infinite ) {
	$query_args['posts_per_page'] = 1 === $page ? $initial_count : $batch_size;
	$query_args['offset']         = 1 === $page ? 0 : $initial_count + ( $page - 2 ) * $batch_size;
}

$highlight_cat_ids = null;
$hidden_cat_slugs  = array();

switch ( $post_source ) {
	case 'current_category':
		$queried = get_queried_object();
		if ( $queried instanceof WP_Term && 'category' === $queried->taxonomy ) {
			$query_args['category__in'] = array( (int) $queried->term_id );
			$highlight_cat_ids          = array( (int) $queried->term_id );
		}
		break;

	case 'current_search':
		$query_args['s'] = get_search_query( false );

		// Si cerca tra gli articoli: i contenuti della categoria Explorer restano fuori.
		$explorer_category = get_category_by_slug( 'explorer' );
		if ( $explorer_category instanceof WP_Term ) {
			$query_args['category__not_in'] = array( (int) $explorer_category->term_id );
		}

		// Categorie di servizio, non significative come badge nei risultati.
		$hidden_cat_slugs = array( 'home-page', 'uncategorized' );
		break;

	case 'fixed_categories':
		if ( ! empty( $category_ids ) ) {
			$query_args['category__in'] = $category_ids;
			$highlight_cat_ids          = $category_ids;
		}
		break;

	case 'all':
	default:
		break;
}

// Più articoli condividono la stessa data: l'ID come spareggio evita doppioni o salti fra una pagina e l'altra.
$stable_order = static function ( $orderby ) {
	global $wpdb;
	return $orderby . ", {$wpdb->posts}.ID DESC";
};

add_filter( 'posts_orderby', $stable_order );
$query = new WP_Query( $query_args );
remove_filter( 'posts_orderby', $stable_order );

if ( ! $query->have_posts() ) {
	if ( 'current_search' === $post_source ) {
		$empty_wrapper_attrs = get_block_wrapper_attributes(
			array( 'class' => 'lm-post-grid' )
		);
		?>
		<section <?php echo $empty_wrapper_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<p class="lm-post-grid__status is-visible"><?php echo esc_html__( 'Nessun risultato trovato', 'livemuseum' ); ?></p>
		</section>
		<?php
	}
	return '';
}

$cards = array();
while ( $query->have_posts() ) {
	$query->the_post();
	$post_id   = get_the_ID();
	$image_url = has_post_thumbnail( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'large' ) : '';

	$display_cats = array();
	foreach ( get_the_category( $post_id ) as $cat ) {
		if ( in_array( $cat->slug, $hidden_cat_slugs, true ) ) {
			continue;
		}
		if ( null === $highlight_cat_ids || in_array( $cat->term_id, $highlight_cat_ids, true ) ) {
			$display_cats[] = array(
				'name' => $cat->name,
				'link' => get_category_link( $cat->term_id ),
			);
		}
	}

	$cards[] = array(
		'id'         => $post_id,
		'title'      => get_the_title( $post_id ),
		'permalink'  => get_permalink( $post_id ),
		'image'      => $image_url,
		'categories' => $display_cats,
		'date'       => get_the_date( 'F j, Y', $post_id ),
	);
}
wp_reset_postdata();

$has_more = $is_infinite && $query_args['offset'] + count( $cards ) < (int) $query->found_posts;

$wrapper_attrs = get_block_wrapper_attributes(
	array(
		'class'               => 'lm-post-grid',
		'data-wp-interactive' => 'livemuseum/post-grid',
		'data-wp-init'        => 'callbacks.init',
		'data-lm-grid'        => $grid_id,
	)
);
?>
<section <?php echo $wrapper_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $show_header && ( '' !== $heading || '' !== $link_url ) ) : ?>
		<header class="lm-section-header">
			<?php if ( '' !== $heading ) : ?>
				<h2 class="lm-section-header__title"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $link_url ) : ?>
				<a class="lm-section-header__link" href="<?php echo esc_url( $link_url ); ?>">
					<?php echo esc_html( '' !== $link_label ? $link_label : __( 'Scopri di più', 'livemuseum' ) ); ?>
				</a>
			<?php endif; ?>
		</header>
	<?php endif; ?>

	<div class="lm-post-grid__grid">
		<?php foreach ( $cards as $card ) : ?>
			<article class="lm-post-grid__card" data-post-id="<?php echo (int) $card['id']; ?>">
				<div class="lm-post-grid__meta">
						<div class="lm-post-grid__categories">
							<?php foreach ( $card['categories'] as $cat ) : ?>
								<a class="lm-post-grid__category" href="<?php echo esc_url( $cat['link'] ); ?>"><?php echo esc_html( $cat['name'] ); ?></a>
							<?php endforeach; ?>
						</div>
						<time class="lm-post-grid__date"><?php echo esc_html( $card['date'] ); ?></time>
					</div>
					<a class="lm-post-grid__link" href="<?php echo esc_url( $card['permalink'] ); ?>">
						<div class="lm-post-grid__media">
						<?php if ( '' !== $card['image'] ) : ?>
							<img
								class="lm-post-grid__image"
								data-src="<?php echo esc_url( $card['image'] ); ?>"
								alt="<?php echo esc_attr( $card['title'] ); ?>"
								loading="lazy"
							/>
						<?php endif; ?>
						<h3 class="lm-post-grid__title"><?php echo esc_html( $card['title'] ); ?></h3>
					</div>
				</a>
			</article>
		<?php endforeach; ?>
	</div>

	<?php if ( $is_infinite ) : ?>
		<?php if ( $has_more ) : ?>
			<a
				class="lm-post-grid__more"
				href="<?php echo esc_url( add_query_arg( $grid_id, $page + 1 ) ); ?>"
				data-label-loading="<?php echo esc_attr__( 'Caricamento…', 'livemuseum' ); ?>"
				data-label-error="<?php echo esc_attr__( 'Caricamento non riuscito. Riprova', 'livemuseum' ); ?>"
			><?php echo esc_html__( 'Carica altri articoli', 'livemuseum' ); ?></a>
		<?php endif; ?>
		<p class="lm-post-grid__status lm-post-grid__status--end<?php echo $has_more ? '' : ' is-visible'; ?>"><?php echo esc_html__( 'Fine dei risultati', 'livemuseum' ); ?></p>
	<?php endif; ?>
</section>
