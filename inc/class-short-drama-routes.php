<?php
/** Pretty URLs for a designated series catalog. Embedded viewers keep their scoped links. */
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Short_Drama_Routes {
	private static $catalogs = array();
	private static $route = array();

	public static function register() {
		add_action( 'parse_request', array( self::class, 'parse' ) );
		add_action( 'template_redirect', array( self::class, 'redirect_legacy' ), 2 );
		add_filter( 'redirect_canonical', array( self::class, 'redirect_canonical' ), 10, 2 );
		add_filter( 'get_canonical_url', array( self::class, 'canonical' ), 10, 2 );
		add_filter( 'document_title_parts', array( self::class, 'title' ) );
	}

	private static function catalog() {
		$blog = get_current_blog_id();
		if ( array_key_exists( $blog, self::$catalogs ) ) {
			return self::$catalogs[ $blog ];
		}
		$result = null;
		$options = \VWvideoShare::getOptions();
		$setup = get_option( Site_Setup::OPTION, array() );
		$id = Short_Drama::id( $options['shortDramaPage'] ?? 0 ) ?: Short_Drama::id( $setup['pages']['short_drama_catalog'] ?? 0 );
		$page = $id ? get_post( $id ) : get_page_by_path( 'series' );
		// A fixed-series shortcode does not handle catalog navigation.
		if ( $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && '' === $page->post_password
			&& preg_match( '/\[videowhisper_short_drama\s*\/?\]/', $page->post_content ) && (int) get_option( 'page_on_front' ) !== $page->ID ) {
			$result = $page;
		}
		self::$catalogs[ $blog ] = $result;
		return $result;
	}

	private static function slug( $value ) {
		return is_string( $value ) && strlen( $value ) <= 200 && preg_match( '/\A(?:[a-z0-9_-]|%[0-9a-f]{2})+\z/D', $value )
			&& ! in_array( $value, array( 'feed', 'embed', 'page', 'trackback', 'attachment', 'rdf', 'rss', 'rss2', 'atom' ), true ) && ! ctype_digit( $value );
	}

	private static function public_term( $id ) {
		$record = Short_Drama::record( $id );
		return ! empty( $record['public'] ) ? get_term( $id, Short_Drama::taxonomy() ) : null;
	}

	private static function path( $page, $term, $post = null ) {
		$path = get_page_uri( $page ) . '/' . $term->slug;
		return $post ? $path . '/episode/' . $post->post_name : $path;
	}

	private static function route_url( $page, $term, $post = null ) {
		return home_url( user_trailingslashit( '/' . self::path( $page, $term, $post ), 'page' ) );
	}

	private static function pretty() {
		$structure = get_option( 'permalink_structure' );
		return is_string( $structure ) && '' !== $structure && ! str_starts_with( $structure, '/index.php/' );
	}

	/** Cross-page links for feeds, shelves and video cards. */
	public static function catalog_link( $series = 0 ) {
		$page = self::catalog();
		if ( ! $series ) {
			return $page ? get_permalink( $page ) : '';
		}
		$term = self::public_term( $series );
		if ( ! $term instanceof \WP_Term ) {
			return '';
		}
		if ( $page ) {
			return self::url( $series, 0, $page->ID ) ?: add_query_arg( 'vwvs_series', $series, get_permalink( $page ) );
		}
		$url = get_term_link( $term );
		return is_wp_error( $url ) ? '' : $url;
	}

	public static function url( $series, $episode, $page_id ) {
		$page = self::pretty() ? self::catalog() : null;
		$term = $page && $page_id === $page->ID && $series ? self::public_term( $series ) : null;
		if ( ! ( $term instanceof \WP_Term ) || ! self::slug( $term->slug ) ) {
			return '';
		}
		$post = $episode ? Short_Drama::allowed_episode( $series, $episode ) : null;
		if ( $episode && ( ! $post || ! self::slug( $post->post_name ) ) ) {
			return '';
		}
		if ( get_page_by_path( self::path( $page, $term ) ) || ( $post && get_page_by_path( self::path( $page, $term, $post ) ) ) ) {
			return '';
		}
		return self::route_url( $page, $term, $post );
	}

	public static function parse( $wp ) {
		if ( is_admin() || ! self::pretty() || isset( $wp->query_vars['rest_route'] ) ) {
			return;
		}
		$page = self::catalog();
		$prefix = $page ? get_page_uri( $page ) . '/' : '';
		$request = $wp->request;
		if ( ! $prefix || ! str_starts_with( $request, $prefix ) || get_page_by_path( $request ) ) {
			return;
		}
		$parts = explode( '/', substr( $request, strlen( $prefix ) ) );
		if ( ! self::slug( $parts[0] ) || ( 1 !== count( $parts ) && ( 3 !== count( $parts ) || 'episode' !== $parts[1] || ! self::slug( $parts[2] ) ) ) ) {
			return;
		}
		$term = get_term_by( 'slug', $parts[0], Short_Drama::taxonomy() );
		if ( ! $term || empty( Short_Drama::record( $term->term_id )['public'] ) ) {
			return;
		}
		$episode = null;
		if ( isset( $parts[2] ) ) {
			$type = \VWvideoShare::getOptions()['custom_post'] ?? 'video';
			$candidate = get_page_by_path( $parts[2], OBJECT, array( $type ) );
			$episode = $candidate ? Short_Drama::public_episode( $term->term_id, $candidate->ID ) : null;
			if ( ! $episode ) {
				return;
			}
		}
		$wp->query_vars = array( 'page_id' => $page->ID );
		self::$route = array(
			'page' => $page->ID,
			'series' => $term->term_id,
			'episode' => $episode ? $episode->ID : 0,
			'term_name' => $term->name,
			'url' => self::route_url( $page, $term, $episode ),
		);
	}

	public static function current( $key ) {
		return self::$route[ $key ] ?? 0;
	}

	public static function redirect_canonical( $redirect, $requested ) {
		if ( ! self::$route || ! is_page( self::$route['page'] ) ) {
			return $redirect;
		}
		return wp_parse_url( $requested, PHP_URL_PATH ) === wp_parse_url( self::$route['url'], PHP_URL_PATH ) ? false : self::$route['url'];
	}

	public static function canonical( $url, $post ) {
		return self::$route && $post->ID === self::$route['page'] ? self::$route['url'] : $url;
	}

	public static function title( $parts ) {
		if ( self::$route && is_page( self::$route['page'] ) ) {
			$post = self::$route['episode'] ? Short_Drama::allowed_episode( self::$route['series'], self::$route['episode'] ) : null;
			$parts['title'] = ( $post ? get_the_title( $post ) . ' – ' : '' ) . self::$route['term_name'];
		}
		return $parts;
	}

	public static function redirect_legacy() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only request method comparison.
		if ( self::$route || ! is_page() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) || is_preview() ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Legacy viewer links are read-only and resolve native public objects below.
		if ( isset( $_GET['vwvs_drama_block'] ) || ! isset( $_GET['vwvs_series'] ) ) {
			return;
		}
		$series = isset( $_GET['vwvs_series'] ) ? Short_Drama::id( wp_unslash( $_GET['vwvs_series'] ) ) : 0;
		$episode = isset( $_GET['vwvs_episode'] ) ? Short_Drama::id( wp_unslash( $_GET['vwvs_episode'] ) ) : 0;
		if ( ! $series || ( isset( $_GET['vwvs_episode'] ) && ! $episode ) ) {
			return;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$url = self::url( $series, $episode, get_queried_object_id() );
		if ( $url ) {
			// Episode redirects are viewer-dependent. Do not cache a permission-sensitive redirect.
			nocache_headers();
			wp_safe_redirect( $url, $episode ? 302 : 301, 'Video Share VOD' );
			exit;
		}
	}
}

Short_Drama_Routes::register();
