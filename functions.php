<?php
/**
 * LiveMuseum — child theme di Twenty Twenty-Five.
 *
 * @package livemuseum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Enqueue: header child + bundle SCSS globale, dipendenti dallo style del parent.
add_action(
	'wp_enqueue_scripts',
	static function () {
		$theme_dir = get_stylesheet_directory();
		$theme_uri = get_stylesheet_directory_uri();

		$style_css = $theme_dir . '/style.css';
		wp_enqueue_style(
			'livemuseum-style',
			$theme_uri . '/style.css',
			array( 'twentytwentyfive-style' ),
			file_exists( $style_css ) ? (string) filemtime( $style_css ) : '1.0.0'
		);

		$global_css = $theme_dir . '/build/style/style-style.css';
		if ( file_exists( $global_css ) ) {
			wp_enqueue_style(
				'livemuseum-global',
				$theme_uri . '/build/style/style-style.css',
				array( 'twentytwentyfive-style', 'livemuseum-style' ),
				(string) filemtime( $global_css )
			);
		}

		$random_cover_js = $theme_dir . '/assets/js/home-random-cover.js';
		if ( is_front_page() && file_exists( $random_cover_js ) ) {
			wp_enqueue_script(
				'livemuseum-home-random-cover',
				$theme_uri . '/assets/js/home-random-cover.js',
				array(),
				(string) filemtime( $random_cover_js ),
				true
			);
		}
	},
	20
);

// Registra tutti i blocchi compilati in build/<blocco>/block.json.
add_action(
	'init',
	static function () {
		$build_dir = get_stylesheet_directory() . '/build';
		if ( ! is_dir( $build_dir ) ) {
			return;
		}

		foreach ( glob( $build_dir . '/*', GLOB_ONLYDIR ) as $block_dir ) {
			if ( file_exists( $block_dir . '/block.json' ) ) {
				register_block_type( $block_dir );
			}
		}
	}
);

// Cache busting: forza ?ver=filemtime() sugli asset di /build/.
$livemuseum_filemtime_versioning = static function ( $src ) {
	if ( ! is_string( $src ) || '' === $src ) {
		return $src;
	}

	$theme_uri = get_stylesheet_directory_uri();
	if ( strpos( $src, $theme_uri . '/build/' ) === false ) {
		return $src;
	}

	$relative = substr( $src, strlen( $theme_uri ) );
	$path     = get_stylesheet_directory() . strtok( $relative, '?' );

	if ( ! file_exists( $path ) ) {
		return $src;
	}

	$src = remove_query_arg( 'ver', $src );
	return add_query_arg( 'ver', (string) filemtime( $path ), $src );
};

add_filter( 'style_loader_src', $livemuseum_filemtime_versioning, 99 );
add_filter( 'script_loader_src', $livemuseum_filemtime_versioning, 99 );

// Traduzioni frontend di riserva per stringhe core/TT5 non coperte dal language pack installato.
$livemuseum_frontend_strings = array(
	'Skip to content'                                                                                => 'Vai al contenuto',
	'Search'                                                                                         => 'Cerca',
	'Search results'                                                                                 => 'Risultati della ricerca',
	'Search results for: &#8220;%s&#8221;'                                                       => 'Risultati della ricerca per: &#8220;%s&#8221;',
	'Search results for: "%s"'                                                                      => 'Risultati della ricerca per: "%s"',
	'Page not found'                                                                                => 'Pagina non trovata',
	'The page you are looking for doesn\'t exist, or it has been moved. Please try searching using the form below.' => 'La pagina che stai cercando non esiste oppure è stata spostata. Prova a cercarla usando il modulo qui sotto.',
	'Nothing Found'                                                                                 => 'Nessun risultato',
	'Sorry, but nothing matched your search terms. Please try again with some different keywords.' => 'Nessun contenuto corrisponde ai termini cercati. Prova con parole chiave diverse.',
	'Read more'                                                                                     => 'Leggi tutto',
	'Previous'                                                                                      => 'Precedente',
	'Previous:'                                                                                     => 'Precedente:',
	'Previous Page'                                                                                 => 'Pagina precedente',
	'Next'                                                                                          => 'Successivo',
	'Next:'                                                                                         => 'Successivo:',
	'Next Page'                                                                                     => 'Pagina successiva',
	'Post navigation'                                                                               => 'Navigazione articoli',
	'Open menu'                                                                                     => 'Apri menu',
	'Close menu'                                                                                    => 'Chiudi menu',
	'Close'                                                                                         => 'Chiudi',
	'Comments'                                                                                      => 'Commenti',
	'Leave a Reply'                                                                                 => 'Lascia un commento',
	'Submit'                                                                                        => 'Invia',
);

$livemuseum_translate_frontend = static function ( $translation, $text ) use ( $livemuseum_frontend_strings ) {
	if ( is_admin() || ! isset( $livemuseum_frontend_strings[ $text ] ) ) {
		return $translation;
	}

	return $livemuseum_frontend_strings[ $text ];
};

add_filter( 'gettext', $livemuseum_translate_frontend, 20, 3 );
add_filter( 'gettext_with_context', $livemuseum_translate_frontend, 20, 4 );

add_filter(
	'excerpt_length',
	static function () {
		return 28;
	},
	999
);

// Abilita i controlli colore (testo + sfondo) sui singoli link di navigazione.
add_filter(
	'register_block_type_args',
	static function ( $args, $name ) {
		if ( 'core/navigation-link' === $name ) {
			if ( ! isset( $args['supports'] ) || ! is_array( $args['supports'] ) ) {
				$args['supports'] = array();
			}
			$args['supports']['color'] = array(
				'text'       => true,
				'background' => true,
			);
		}
		return $args;
	},
	10,
	2
);

// Varianti di stile hover selezionabili dall'editor sui link di navigazione.
add_action(
	'init',
	static function () {
		register_block_style(
			'core/navigation-link',
			array(
				'name'  => 'hover-underline',
				'label' => __( 'Sottolineato in hover', 'livemuseum' ),
			)
		);
		register_block_style(
			'core/navigation-link',
			array(
				'name'  => 'hover-accent',
				'label' => __( 'Colore accent in hover', 'livemuseum' ),
			)
		);
	}
);

// Marca il link della pagina corrente con aria-current="page" (il blocco Navigation non lo fa; stile in _main-navbar.scss).
add_filter(
	'render_block_core/navigation',
	static function ( $content ) {
		if ( is_admin() || '' === trim( (string) $content ) ) {
			return $content;
		}

		// Path canonico della richiesta corrente (senza slash iniziale/finale).
		if ( is_front_page() || is_home() ) {
			$current = '';
		} elseif ( is_singular() ) {
			$current = (string) wp_parse_url( get_permalink(), PHP_URL_PATH );
		} else {
			$obj = get_queried_object();
			$link = ( $obj instanceof WP_Term ) ? get_term_link( $obj ) : '';
			$current = ( $link && ! is_wp_error( $link ) ) ? (string) wp_parse_url( $link, PHP_URL_PATH ) : null;
		}
		if ( null === $current ) {
			return $content;
		}
		$current = trim( $current, '/' );

		return preg_replace_callback(
			'/<a\s[^>]*href="([^"]*)"[^>]*>/i',
			static function ( $m ) use ( $current ) {
				if ( false !== stripos( $m[0], 'aria-current' ) ) {
					return $m[0];
				}
				$path = trim( (string) wp_parse_url( html_entity_decode( $m[1] ), PHP_URL_PATH ), '/' );
				if ( $path !== $current ) {
					return $m[0];
				}
				return preg_replace( '/^<a\s/i', '<a aria-current="page" ', $m[0] );
			},
			$content
		);
	}
);

// In home usa l'immagine in evidenza di un articolo casuale (esclusa la categoria Explorer) come sfondo della barra di ricerca.
add_filter(
	'render_block_core/cover',
	static function ( $block_content ) {
		if ( ! is_front_page() || false === strpos( $block_content, 'lm-search-bar' ) ) {
			return $block_content;
		}

		static $cover_updated = false;
		if ( $cover_updated ) {
			return $block_content;
		}

		$explorer_category = get_category_by_slug( 'explorer' );

		// Bastano pochi candidati casuali: il JS ne usa uno diverso se coincide con l'ultimo mostrato.
		$post_ids = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 10,
				'category__not_in'    => $explorer_category instanceof WP_Term ? array( (int) $explorer_category->term_id ) : array(),
				'meta_key'            => '_thumbnail_id',
				'orderby'             => 'rand',
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		$covers = array();
		foreach ( $post_ids as $post_id ) {
			$attachment_id = get_post_thumbnail_id( $post_id );
			$image_url     = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'large' ) : '';

			if ( $image_url ) {
				$covers[ $image_url ] = (int) $attachment_id;
			}
		}

		if ( empty( $covers ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $block_content;
		}

		$cover_urls    = array_keys( $covers );
		$selected_url = $cover_urls[ wp_rand( 0, count( $cover_urls ) - 1 ) ];
		$attachment_id = $covers[ $selected_url ];
		$processor     = new WP_HTML_Tag_Processor( $block_content );

		if (
			! $processor->next_tag(
				array(
					'tag_name'   => 'IMG',
					'class_name' => 'wp-block-cover__image-background',
				)
			)
		) {
			return $block_content;
		}

		$processor->set_attribute( 'src', $selected_url );
		$processor->set_attribute( 'data-lm-covers', wp_json_encode( $cover_urls ) );
		$processor->set_attribute( 'fetchpriority', 'high' );
		$processor->set_attribute( 'loading', 'eager' );

		$srcset = wp_get_attachment_image_srcset( $attachment_id, 'large' );
		$sizes  = wp_get_attachment_image_sizes( $attachment_id, 'large' );
		if ( $srcset ) {
			$processor->set_attribute( 'srcset', $srcset );
		}
		if ( $sizes ) {
			$processor->set_attribute( 'sizes', $sizes );
		}

		$image_classes = (string) $processor->get_attribute( 'class' );
		$image_classes = preg_replace( '/\bwp-image-\d+\b/', '', $image_classes );
		$image_classes = trim( preg_replace( '/\s+/', ' ', $image_classes ) . ' wp-image-' . $attachment_id );
		$processor->set_attribute( 'class', $image_classes );

		$cover_updated = true;
		return $processor->get_updated_html();
	},
	10,
	1
);
