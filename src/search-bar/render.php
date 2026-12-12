<?php
/**
 * Render server-side del blocco livemuseum/search-bar.
 *
 * @var array $attributes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$placeholder   = isset( $attributes['placeholder'] ) ? (string) $attributes['placeholder'] : '';
$button_label  = isset( $attributes['buttonLabel'] ) ? (string) $attributes['buttonLabel'] : '';
$category_slug = 'explorer';
$action_url    = home_url( '/' );
$category      = get_category_by_slug( $category_slug );

if ( $category instanceof WP_Term ) {
	$category_url = get_category_link( $category->term_id );
	if ( ! is_wp_error( $category_url ) ) {
		$action_url = $category_url;
	}
}

$wrapper_attrs = get_block_wrapper_attributes(
	array( 'class' => 'lm-search-bar' )
);
?>
<form
	<?php echo $wrapper_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	action="<?php echo esc_url( $action_url ); ?>"
	method="get"
	role="search"
>
	<input type="hidden" name="category_name" value="<?php echo esc_attr( $category_slug ); ?>" />
	<input
		class="lm-search-bar__input"
		type="search"
		name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php echo esc_attr( $placeholder ); ?>"
		aria-label="<?php echo esc_attr( '' !== $placeholder ? $placeholder : __( 'Cerca', 'livemuseum' ) ); ?>"
	/>
	<button class="lm-search-bar__button" type="submit">
		<?php echo esc_html( '' !== $button_label ? $button_label : __( 'Cerca', 'livemuseum' ) ); ?>
	</button>
</form>
