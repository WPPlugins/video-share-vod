<?php
/** Optional OTT catalog. Presentation metadata never establishes an entitlement. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class OTT_Catalog {
	const OPTION = 'vwvs_ott_features_v1';
	const META = '_vwvs_catalog_v1';
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta' ), 20 );
		add_shortcode( 'videowhisper_ott', array( __CLASS__, 'catalog' ) );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ), 1 );
	}
	public static function options() { $o = \VWvideoShare::getOptions(); return is_array( $o ) ? $o : array(); }
	public static function features() {
		$raw = get_option( self::OPTION, array() ); $out = array();
		foreach ( array( 'catalog', 'watchlist', 'history', 'suggestions', 'trending' ) as $key ) { $out[ $key ] = is_array( $raw ) && true === ( $raw[ $key ] ?? false ); }
		return $out;
	}
	public static function private_headers() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		if ( ! headers_sent() ) { nocache_headers(); return true; }
		return false;
	}
	public static function headers() {
		// Exclude authenticated native viewing and all singular documents, including synced blocks,
		// before any personal widget can render. Never cache private account forms in shared HTML.
		if ( is_singular() && ( self::features()['catalog'] || self::features()['watchlist'] || self::features()['history'] || ( is_user_logged_in() && metadata_exists( 'user', get_current_user_id(), OTT_Library::key() ) ) ) ) { self::private_headers(); }
	}
	public static function types() { return array( 'movie' => __( 'Movie', 'video-share-vod' ), 'episode' => __( 'Series episode', 'video-share-vod' ), 'documentary' => __( 'Documentary', 'video-share-vod' ), 'concert' => __( 'Concert', 'video-share-vod' ), 'video' => __( 'Other video', 'video-share-vod' ) ); }
	public static function ages() { return array( 'unrated' => __( 'Unrated', 'video-share-vod' ), '0' => __( 'All ages', 'video-share-vod' ), '7' => __( '7+', 'video-share-vod' ), '13' => __( '13+', 'video-share-vod' ), '16' => __( '16+', 'video-share-vod' ), '18' => __( '18+', 'video-share-vod' ) ); }
	public static function metadata( $id ) {
		$r = get_post_meta( $id, self::META, true );
		$default = array( 'v' => 1, 'type' => 'video', 'age' => 'unrated', 'advice' => '', 'genres' => array() );
		if ( '' === $r ) { return $default; }
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || ! is_string( $r['type'] ?? null ) || ! isset( self::types()[ $r['type'] ] ) || ! is_string( $r['age'] ?? null ) || ! isset( self::ages()[ $r['age'] ] ) || ! is_string( $r['advice'] ?? null ) || strlen( $r['advice'] ) > 600 || sanitize_text_field( $r['advice'] ) !== $r['advice'] || ! is_array( $r['genres'] ?? null ) || count( $r['genres'] ) > 4 || array_values( $r['genres'] ) !== $r['genres'] ) { return false; }
		foreach ( $r['genres'] as $g ) { if ( ! is_string( $g ) || ! isset( Short_Drama_Catalog::genres()[ $g ] ) ) { return false; } }
		return $r;
	}
	public static function video( $id ) {
		$p = get_post( $id ); $o = self::options();
		return $p && $p->post_type === ( $o['custom_post'] ?? 'video' ) && 'publish' === $p->post_status && '' === $p->post_password && '' === \VWvideoShare::video_access_error( $p, $o ) ? $p : false;
	}
	public static function series_url( $id ) {
		if ( Short_Drama_Routes::catalog_link() ) {
			$url = Short_Drama_Routes::catalog_link( $id );
			if ( $url ) { return $url; }
		}
		$current = get_queried_object();
		if ( is_singular() && $current instanceof \WP_Post && 'publish' === $current->post_status && ! $current->post_password && OTT_Block::contains( $current->post_content ) ) { return add_query_arg( 'vwvs_series', $id, get_permalink( $current ) ); }
		$state = get_option( Site_Setup::OPTION, array() ); $ids = is_array( $state ) && is_array( $state['pages'] ?? null ) ? $state['pages'] : array();
		foreach ( array( 'ott_catalog', 'short_drama_catalog' ) as $key ) { $page_id = Short_Drama::id( $ids[ $key ] ?? null ); $p = $page_id ? get_post( $page_id ) : null; if ( $p && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password && ( OTT_Block::contains( $p->post_content ) || has_shortcode( $p->post_content, 'videowhisper_short_drama' ) ) ) { return add_query_arg( 'vwvs_series', $id, get_permalink( $p ) ); } }
		foreach ( array( 'videowhisper_ott', 'videowhisper_short_drama', 'videowhisper/ott-catalog' ) as $code ) { foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'has_password' => false, 's' => $code, 'numberposts' => 10 ) ) as $p ) { if ( OTT_Block::contains( $p->post_content ) || has_shortcode( $p->post_content, 'videowhisper_short_drama' ) ) { return add_query_arg( 'vwvs_series', $id, get_permalink( $p ) ); } } }
		$url = get_term_link( $id, Short_Drama::taxonomy() ); return is_wp_error( $url ) ? '' : $url;
	}
	/** One resolver for every list. Never use saved title/poster copies after permission changes. */
	public static function item( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^(video|series):([1-9][0-9]{0,9})$/D', $key, $m ) ) { return false; }
		$id = (int) $m[2];
		if ( 'video' === $m[1] ) {
			$p = self::video( $id ); $meta = self::metadata( $id ); if ( ! $p || ! $meta ) { return false; }
			$terms = wp_get_object_terms( $id, array_values( array_intersect( array( 'post_tag', 'category' ), get_object_taxonomies( $p->post_type ) ) ), array( 'fields' => 'tt_ids' ) );
			return array( 'key' => $key, 'id' => $id, 'kind' => 'video', 'poster_video' => $id, 'ratio' => self::ratio( $id ), 'search_title' => $p->post_title, 'title' => get_the_title( $p ), 'recent' => get_post_time( 'U', true, $p ), 'url' => get_permalink( $p ), 'poster' => Video_Blocks::public_poster( $id ), 'tokens' => array_merge( array_map( static function( $t ) { return 'term:' . $t; }, is_array( $terms ) ? $terms : array() ), array_map( static function( $g ) { return 'genre:' . $g; }, $meta['genres'] ) ), 'meta' => $meta );
		}
		$r = Short_Drama::record( $id ); $term = get_term( $id, Short_Drama::taxonomy() );
		if ( ! $r || ! $r['public'] || ! $term instanceof \WP_Term ) { return false; }
		$first = false; $age = 0; $unrated = false; $recent = 0;
		foreach ( $r['episodes'] as $episode ) {
			$meta = self::metadata( $episode ); $p = get_post( $episode ); if ( $p && 'publish' === $p->post_status && ! $p->post_password ) { $recent = max( $recent, get_post_time( 'U', true, $p ) ); }
			if ( ! $p || 'publish' !== $p->post_status || $p->post_password || ! $meta || 'unrated' === $meta['age'] ) { $unrated = true; }
			else { $age = max( $age, (int) $meta['age'] ); }
			if ( ! $first && Short_Drama::allowed_episode( $id, $episode ) ) { $first = $episode; }
		}
		$url = self::series_url( $id ); if ( ! $first || ! $url ) { return false; }
		return array( 'key' => $key, 'id' => $id, 'kind' => 'series', 'poster_video' => $first, 'ratio' => self::ratio( $first ), 'title' => $term->name, 'recent' => $recent, 'url' => $url, 'poster' => Video_Blocks::public_poster( $first ), 'tokens' => array_map( static function( $g ) { return 'genre:' . $g; }, $r['genres'] ?? array() ), 'meta' => array( 'type' => 'series', 'age' => $unrated ? 'unrated' : (string) $age, 'advice' => '', 'genres' => $r['genres'] ?? array() ) );
	}
	private static function ratio( $id ) { $width = (int) get_post_meta( $id, 'video-width', true ); $height = (int) get_post_meta( $id, 'video-height', true ); return $width > 0 && $height > 0 ? min( 4, max( .25, $width / $height ) ) : 16 / 9; }
	public static function assets() {
		$file = dirname( __DIR__ ) . '/video-share-vod.php'; Workflow_UI::icons();
		Listing_Presentation::assets();
		wp_enqueue_style( 'vwvs-ott', plugins_url( 'interface/ott.css', $file ), array( 'vwvs-listings' ), '3.15.0' );
	}
	public static function card( $item, $controls = true, $note = '', $layout = null ) {
		if ( null !== $layout ) { return Listing_Presentation::catalog_card( $item, $controls, $note ); }
		$meta = $item['meta']; $type = 'series' === $item['kind'] ? __( 'Series', 'video-share-vod' ) : self::types()[ $meta['type'] ];
		$html = '<article class="vwvs-ott-card"><a class="vwvs-ott-poster" href="' . esc_url( $item['url'] ) . '" aria-label="' . esc_attr( $item['title'] ) . '">';
		$html .= $item['poster'] ? '<img loading="lazy" src="' . esc_url( $item['poster'] ) . '" alt="">' : '<i class="play circle outline icon" aria-hidden="true"></i>';
		$html .= '</a><div class="vwvs-ott-card-body"><p class="vwvs-ott-label">' . esc_html( $type ) . ' · ' . esc_html( self::ages()[ $meta['age'] ] ) . '</p><h3><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3>';
		if ( 'video' === $item['kind'] ) {
			$post = get_post( $item['id'] );
			if ( $post ) { $html .= Short_Drama::listing_labels( $post, self::options() ); }
		}
		if ( $meta['advice'] ) { $html .= '<p>' . esc_html( $meta['advice'] ) . '</p>'; }
		if ( $note ) { $html .= '<p class="description">' . esc_html( $note ) . '</p>'; }
		if ( $controls ) { $html .= OTT_Library::button( $item['key'] ); }
		return $html . '</div></article>';
	}
	public static function candidates() {
		$q = new \WP_Query( array( 'post_type' => self::options()['custom_post'] ?? 'video', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 200, 'fields' => 'ids', 'no_found_rows' => true ) );
		$keys = array_map( static function( $id ) { return 'video:' . $id; }, $q->posts );
		$terms = get_terms( array( 'taxonomy' => Short_Drama::taxonomy(), 'hide_empty' => false, 'number' => 100, 'meta_key' => Short_Drama::META ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) { $keys[] = 'series:' . $term->term_id; }
		return $keys;
	}
	/** Live projection validation after every indexed candidate read. */
	public static function matches( $item, $filters ) {
		$m = $item['meta'];
		return ! ( ( $filters['kind'] && $m['type'] !== $filters['kind'] ) || ( $filters['genre'] && ! in_array( $filters['genre'], $m['genres'], true ) ) || ( $filters['search'] && false === mb_stripos( $item['search_title'] ?? $item['title'], $filters['search'] ) ) || ( '' !== $filters['age'] && ( 'unrated' === $filters['age'] ? 'unrated' !== $m['age'] : ( 'unrated' === $m['age'] || (int) $m['age'] > (int) $filters['age'] ) ) ) );
	}
	public static function catalog( $atts = array() ) {
		if ( is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( is_user_logged_in() && headers_sent() && ! defined( 'DONOTCACHEPAGE' ) ) ) { return ''; }
		if ( ! self::features()['catalog'] ) { return current_user_can( 'manage_options' ) ? '<p><a href="' . esc_url( admin_url( 'admin.php?page=vwvs-ott' ) ) . '">' . esc_html__( 'Review and enable the streaming catalog before publishing this page.', 'video-share-vod' ) . '</a></p>' : ''; }
		self::private_headers(); self::assets();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Existing native read-only series handler validates navigation and access.
		if ( isset( $_GET['vwvs_series'] ) ) { return Short_Drama::shortcode(); }
		$atts = shortcode_atts( array( 'layout' => 'grid', 'perpage' => 48, 'select_layout' => 1 ), is_array( $atts ) ? $atts : array(), 'videowhisper_ott' );
		$default = is_string( $atts['layout'] ) && isset( \VWvideoShare::listing_layouts()[ $atts['layout'] ] ) ? $atts['layout'] : 'grid';
		$per_page = is_scalar( $atts['perpage'] ) && is_numeric( $atts['perpage'] ) ? max( 1, min( 48, (int) $atts['perpage'] ) ) : 48;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Strict allowlisted read-only GET navigation; no native or financial write.
		$in = wp_unslash( $_GET );
		$kind = $in['ott_type'] ?? ''; $age = $in['ott_age'] ?? ''; $search = $in['ott_search'] ?? ''; $genre = $in['ott_genre'] ?? ''; $sort = $in['ott_sort'] ?? 'recent'; $layout = $in['ott_layout'] ?? $default; $after = $in['ott_after'] ?? ''; $before = $in['ott_before'] ?? '';
		if ( ! is_string( $kind ) || ! in_array( $kind, array_merge( array( '', 'series' ), array_keys( self::types() ) ), true ) || ! is_string( $age ) || ( '' !== $age && ! isset( self::ages()[ $age ] ) ) || ! is_string( $search ) || strlen( $search ) > 100 || sanitize_text_field( $search ) !== $search || ! is_string( $genre ) || ( '' !== $genre && ! isset( Short_Drama_Catalog::genres()[ $genre ] ) ) || ! is_string( $sort ) || ! in_array( $sort, array( 'recent', 'suggested', 'trending' ), true ) || ! is_string( $layout ) || ! isset( \VWvideoShare::listing_layouts()[ $layout ] ) || ! is_string( $after ) || ! is_string( $before ) || strlen( $after ) > 129 || strlen( $before ) > 129 || ( $after && $before ) ) { return '<p>' . esc_html__( 'Choose valid catalog filters.', 'video-share-vod' ) . '</p>'; }
		$sorts = array( 'recent' => __( 'Recently added', 'video-share-vod' ) );
		if ( self::features()['suggestions'] ) { $sorts['suggested'] = __( 'Suggested for you', 'video-share-vod' ); }
		if ( self::features()['trending'] ) { $sorts['trending'] = __( 'Trending this week', 'video-share-vod' ); }
		if ( ! isset( $sorts[ $sort ] ) ) { $sort = 'recent'; }
		$filters = array( 'kind' => $kind, 'age' => $age, 'search' => $search, 'genre' => $genre, 'sort' => $sort );
		$navigation = array( 'ott_type' => $kind, 'ott_age' => $age, 'ott_search' => $search, 'ott_genre' => $genre, 'ott_sort' => $sort, 'ott_layout' => $layout );
		$html = '<section class="vwvs-ott"><h2>' . esc_html__( 'Find your next watch', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Explore movies, series, documentaries and concerts. Publisher age guidance helps you browse; it does not verify age or change viewing permissions.', 'video-share-vod' ) . '</p><form method="get" action="' . esc_url( get_permalink() ) . '" class="vwvs-ott-filters"><label>' . esc_html__( 'Search titles', 'video-share-vod' ) . '<input name="ott_search" value="' . esc_attr( $search ) . '" maxlength="100"></label>';
		// GET forms retain only native document routing and this page's saved layout.
		$route = array(); wp_parse_str( (string) wp_parse_url( (string) get_permalink(), PHP_URL_QUERY ), $route );
		foreach ( array( 'p', 'page_id' ) as $key ) { $id = Short_Drama::id( $route[ $key ] ?? null ); if ( $id ) { $html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $id ) . '">'; } }
		if ( is_string( $route['post_type'] ?? null ) && sanitize_key( $route['post_type'] ) === $route['post_type'] && post_type_exists( $route['post_type'] ) ) { $html .= '<input type="hidden" name="post_type" value="' . esc_attr( $route['post_type'] ) . '">'; }
		$html .= '<input type="hidden" name="ott_layout" value="' . esc_attr( $layout ) . '">';
		foreach ( array( 'ott_type' => array( __( 'Content type', 'video-share-vod' ), array( '' => __( 'All types', 'video-share-vod' ), 'series' => __( 'Series', 'video-share-vod' ) ) + self::types(), $kind ), 'ott_age' => array( __( 'Maximum age guidance', 'video-share-vod' ), array( '' => __( 'Any guidance', 'video-share-vod' ) ) + self::ages(), $age ), 'ott_genre' => array( __( 'Genre', 'video-share-vod' ), array( '' => __( 'All genres', 'video-share-vod' ) ) + Short_Drama_Catalog::genres(), $genre ), 'ott_sort' => array( __( 'Discover', 'video-share-vod' ), $sorts, $sort ) ) as $name => $field ) {
			$html .= '<label>' . esc_html( $field[0] ) . '<select name="' . esc_attr( $name ) . '">'; foreach ( $field[1] as $value => $label ) { $html .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, $field[2], false ) . '>' . esc_html( $label ) . '</option>'; } $html .= '</select></label>';
		}
		$html .= '<button class="ui primary button" type="submit"><i class="filter icon" aria-hidden="true"></i>' . esc_html__( 'Find videos', 'video-share-vod' ) . '</button></form>';
		$library = OTT_Library::url(); if ( $library && ( self::features()['watchlist'] || self::features()['history'] ) ) { $html .= '<p><a class="ui basic button" href="' . esc_url( OTT_Library::actor() ? $library : wp_login_url( $library ) ) . '"><i class="bookmark outline icon" aria-hidden="true"></i>' . esc_html__( 'My watchlist and history', 'video-share-vod' ) . '</a></p>'; }
		if ( ! empty( $atts['select_layout'] ) ) {
			$html .= '<nav class="ui tiny buttons vwvs-layout-selector" aria-label="' . esc_attr__( 'Layout', 'video-share-vod' ) . '">';
			foreach ( \VWvideoShare::listing_layouts() as $key => $label ) { $html .= '<a class="ui button' . ( $layout === $key ? ' active' : '' ) . '" href="' . esc_url( self::catalog_url( array_replace( $navigation, array( 'ott_layout' => $key ) ) ) ) . '"' . ( $layout === $key ? ' aria-current="true"' : '' ) . '><i class="' . esc_attr( Listing_Presentation::icons()[ $key ] ) . ' icon" aria-hidden="true"></i>' . esc_html( $label ) . '</a>'; }
			$html .= '</nav>';
		}
		$page = Catalog_Index::page( $filters, $after, $before, $per_page );
		if ( is_wp_error( $page ) ) { return $html . '<p role="status">' . esc_html( $page->get_error_message() ) . '</p><p><a class="ui button" href="' . esc_url( self::catalog_url( $navigation ) ) . '">' . esc_html__( 'Start from the first page', 'video-share-vod' ) . '</a></p></section>'; }
		if ( $page['preparing'] ) {
			// Preserve the old available view only while bounded background migration finishes.
			$items = array(); $scores = OTT_Library::suggestion_tokens();
			foreach ( self::candidates() as $key ) { $item = self::item( $key ); if ( ! $item || ! self::matches( $item, $filters ) ) { continue; } $item['score'] = 'trending' === $sort ? OTT_Library::trend( $item ) : ( 'suggested' === $sort ? array_sum( array_intersect_key( $scores, array_flip( $item['tokens'] ) ) ) : 0 ); $items[] = $item; }
			usort( $items, static function( $a, $b ) { return ( $b['score'] <=> $a['score'] ) ?: ( $b['recent'] <=> $a['recent'] ) ?: strcmp( $b['key'], $a['key'] ); } );
			$page = array( 'preparing' => true, 'items' => array_slice( $items, 0, $per_page ), 'previous' => '', 'next' => '' );
			$html .= '<p role="status">' . esc_html__( 'The complete catalog is being prepared in the background. Initial results remain available; reload this page shortly to browse every prepared title.', 'video-share-vod' ) . '</p>';
		}
		if ( self::features()['suggestions'] ) { $html .= '<p class="description">' . esc_html__( 'Suggestions match tags and genres in your available watchlist and remembered history. Without matches, recent additions appear.', 'video-share-vod' ) . '</p>'; }
		if ( self::features()['trending'] ) { $html .= '<p class="description">' . esc_html__( 'Trending counts approximate qualified plays from viewers who enabled history in the last seven UTC days.', 'video-share-vod' ) . '</p>'; }
		$html .= '<div class="videowhisperVideos vwvs-layout-' . esc_attr( $layout ) . '" data-vwvs-listing>';
		foreach ( $page['items'] as $item ) {
			$note = '';
			if ( 'trending' === $sort ) {
				/* translators: %1$d: Approximate qualified remembered plays over seven UTC days. */
				$note = sprintf( _n( '%1$d remembered play this week', '%1$d remembered plays this week', $item['score'], 'video-share-vod' ), $item['score'] );
			} elseif ( 'suggested' === $sort && $item['score'] > 0 ) { $note = __( 'Matches tags or genres in your available saved titles.', 'video-share-vod' ); }
			$html .= self::card( $item, true, $note, $layout );
		}
		if ( ! $page['items'] ) { $html .= '<p>' . esc_html( $page['next'] ? __( 'No available titles in this portion of the catalog. Continue browsing to check later titles.', 'video-share-vod' ) : __( 'No available titles match these filters.', 'video-share-vod' ) ) . '</p>'; }
		$html .= '</div><nav class="vwvs-catalog-pagination" aria-label="' . esc_attr__( 'Catalog pages', 'video-share-vod' ) . '">';
		if ( $page['previous'] ) { $html .= '<a class="ui button" rel="prev" href="' . esc_url( self::catalog_url( array_replace( $navigation, array( 'ott_before' => $page['previous'] ) ) ) ) . '"><i class="left arrow icon" aria-hidden="true"></i>' . esc_html__( 'Previous', 'video-share-vod' ) . '</a>'; }
		if ( $after || $before ) { $html .= '<a class="ui basic button" href="' . esc_url( self::catalog_url( $navigation ) ) . '">' . esc_html__( 'First page', 'video-share-vod' ) . '</a>'; }
		if ( $page['next'] ) { $html .= '<a class="ui button" rel="next" href="' . esc_url( self::catalog_url( array_replace( $navigation, array( 'ott_after' => $page['next'] ) ) ) ) . '">' . esc_html__( 'Continue browsing', 'video-share-vod' ) . '<i class="right arrow icon" aria-hidden="true"></i></a>'; }
		return $html . '</nav><p class="description">' . esc_html__( 'Every displayed title is checked against your current viewing permissions. Unrated titles are excluded when a numeric age ceiling is selected.', 'video-share-vod' ) . '</p></section>';
	}
	/** A known current document plus allowlisted catalog navigation, never an arbitrary return URL. */
	public static function catalog_url( $values ) {
		$args = array(); foreach ( array( 'ott_type', 'ott_age', 'ott_search', 'ott_genre', 'ott_sort', 'ott_layout', 'ott_after', 'ott_before' ) as $key ) { if ( isset( $values[ $key ] ) && is_string( $values[ $key ] ) && '' !== $values[ $key ] ) { $args[ $key ] = rawurlencode( $values[ $key ] ); } }
		return add_query_arg( $args, get_permalink() ?: home_url( '/' ) );
	}
	public static function menu() { add_submenu_page( 'video-share', __( 'Catalog and discovery', 'video-share-vod' ), __( 'Catalog and discovery', 'video-share-vod' ), 'manage_options', 'vwvs-ott', array( __CLASS__, 'screen' ) ); }
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) ) { return; }
		$before = self::features();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fixed method comparison; fields checked below after nonce.
		$posted = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
		if ( $posted && isset( $_POST['rebuild_catalog'] ) ) {
			check_admin_referer( 'vwvs_catalog_rebuild' );
			$rebuilt = '1' === $_POST['rebuild_catalog'] && Catalog_Index::rebuild();
			echo '<div class="notice ' . ( $rebuilt ? 'notice-success' : 'notice-error' ) . '"><p>' . esc_html( $rebuilt ? __( 'Catalog preparation restarted. Original content, account libraries and purchases were retained.', 'video-share-vod' ) : __( 'Catalog preparation could not restart. Try again after the current preparation finishes.', 'video-share-vod' ) ) . '</p></div>';
		} elseif ( $posted ) {
			check_admin_referer( 'vwvs_ott_settings' );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact allowlist and revision verification.
			$in = wp_unslash( $_POST ); $next = array();
			if ( is_string( $in['revision'] ?? null ) && hash_equals( hash( 'sha256', maybe_serialize( get_option( self::OPTION, array() ) ) ), $in['revision'] ) && '1' === ( $in['confirm'] ?? null ) ) {
				foreach ( $before as $key => $value ) { $next[ $key ] = '1' === ( $in[ $key ] ?? null ); }
				$raw = get_option( self::OPTION, array() ); $saved = false;
				if ( is_array( $raw ) ) { $next = array_replace( $raw, $next ); update_option( self::OPTION, $next, false ); $saved = get_option( self::OPTION ) === $next; } $before = self::features();
				echo '<div class="notice ' . ( $saved ? 'notice-success' : 'notice-error' ) . '"><p>' . esc_html( $saved ? __( 'Discovery choices saved. Each viewer still chooses whether to remember history.', 'video-share-vod' ) : __( 'Reload and review the current discovery choices before saving.', 'video-share-vod' ) ) . '</p></div>';
			} else { echo '<div class="notice notice-error"><p>' . esc_html__( 'Reload and review the current discovery choices before saving.', 'video-share-vod' ) . '</p></div>'; }
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Catalog and discovery', 'video-share-vod' ) . '</h1><p>' . esc_html__( 'Build a streaming catalog for films, series, documentaries and concerts. These optional features also work with other site recipes. Enable the tools you want, then publish their starter pages.', 'video-share-vod' ) . '</p><form method="post">'; wp_nonce_field( 'vwvs_ott_settings' );
		echo '<input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', maybe_serialize( get_option( self::OPTION, array() ) ) ) ) . '">';
		$labels = array( 'catalog' => __( 'Catalog with content type, genre and age-guidance filters', 'video-share-vod' ), 'watchlist' => __( 'Private watchlist for videos and series', 'video-share-vod' ), 'history' => __( 'Optional private watch history and qualified play memory', 'video-share-vod' ), 'suggestions' => __( 'Local tag and genre suggestions from available saved titles', 'video-share-vod' ), 'trending' => __( 'Seven-day trending from remembered qualified plays', 'video-share-vod' ) );
		foreach ( $labels as $key => $label ) { echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1"' . checked( $before[ $key ], true, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
		echo '<p><label><input type="checkbox" name="confirm" value="1" required> ' . esc_html__( 'I reviewed these site-wide choices and will test access as a viewer.', 'video-share-vod' ) . '</label></p>'; submit_button( __( 'Save reviewed features', 'video-share-vod' ) );
		echo '</form><h2>' . esc_html__( 'Place and prepare your catalog', 'video-share-vod' ) . '</h2><p><code>[videowhisper_ott]</code> · <code>[videowhisper_watchlist]</code></p><p>' . esc_html__( 'Use Site setup to review OTT starter drafts, or place these shortcodes on existing pages. Set content type, age guidance, advice and genres in each native video editor. Arrange series in Short Drama; a series uses its highest episode guidance and is unrated if any episode is unrated.', 'video-share-vod' ) . '</p><p>' . esc_html__( 'In the page editor, insert Streaming catalog. Choose OTT showcase for a Justified layout, Video library for Cards, or Compact collection. The block saves its layout, page size and visitor layout controls without changing other pages. Its editor preview explains the structure; open the page as a viewer to test actual titles and access.', 'video-share-vod' ) . '</p><p><code>[videowhisper_ott layout="justified" perpage="24" select_layout="1"]</code></p><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwvs-site-setup' ) ) . '">' . esc_html__( 'Review site recipes', 'video-share-vod' ) . '</a></p>';
		echo '<h2>' . esc_html__( 'Catalog preparation', 'video-share-vod' ) . '</h2><p>' . esc_html( 'ready' === Catalog_Index::state()['phase'] ? __( 'Ready for paginated discovery. Native content changes refresh the catalog automatically.', 'video-share-vod' ) : __( 'Preparation runs in small batches when the catalog is opened and through WordPress scheduled tasks. The initial view remains available while older titles are prepared.', 'video-share-vod' ) ) . '</p><details><summary>' . esc_html__( 'Repair discovery after a bulk import', 'video-share-vod' ) . '</summary><p>' . esc_html__( 'If an import bypassed native WordPress hooks, rebuild the derived catalog. This restarts discovery preparation for this site and its current video configuration. It retains videos, series, settings, private libraries, reviews, purchases and expiry dates.', 'video-share-vod' ) . '</p><form method="post">'; wp_nonce_field( 'vwvs_catalog_rebuild' );
		echo '<input type="hidden" name="rebuild_catalog" value="1">'; submit_button( __( 'Rebuild derived catalog', 'video-share-vod' ), 'secondary' );
		echo '</form></details><details><summary>' . esc_html__( 'Privacy, ratings and delivery', 'video-share-vod' ) . '</summary><p>' . esc_html__( 'Age guidance is publisher-entered, not an official classification, parental lock or age verification. History is private, bounded and opt-in; viewers can clear it. Existing MicroPayments saved content and Short Drama progress remain separate. No third-party recommendation service is contacted. Your hosting and media setup still determine delivery capacity.', 'video-share-vod' ) . '</p></details></div>';
	}
	public static function metabox() { add_meta_box( 'vwvs-ott-meta', __( 'Streaming catalog details', 'video-share-vod' ), array( __CLASS__, 'meta_screen' ), self::options()['custom_post'] ?? 'video', 'side' ); }
	public static function meta_screen( $post ) {
		$r = self::metadata( $post->ID ); if ( ! $r ) { echo '<p>' . esc_html__( 'Stored catalog details need review; they were retained.', 'video-share-vod' ) . '</p>'; return; } wp_nonce_field( 'vwvs_catalog_' . $post->ID, 'vwvs_catalog_nonce' );
		foreach ( array( 'type' => array( __( 'Content type', 'video-share-vod' ), self::types() ), 'age' => array( __( 'Publisher age guidance', 'video-share-vod' ), self::ages() ) ) as $key => $f ) { echo '<p><label>' . esc_html( $f[0] ) . '<select name="vwvs_catalog[' . esc_attr( $key ) . ']">'; foreach ( $f[1] as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, $r[ $key ], false ) . '>' . esc_html( $label ) . '</option>'; } echo '</select></label></p>'; }
		echo '<p><label>' . esc_html__( 'Content advice', 'video-share-vod' ) . '<textarea name="vwvs_catalog[advice]" maxlength="600">' . esc_textarea( $r['advice'] ) . '</textarea></label></p><fieldset><legend>' . esc_html__( 'Genres (up to four)', 'video-share-vod' ) . '</legend>';
		foreach ( Short_Drama_Catalog::genres() as $key => $label ) { echo '<label style="display:block"><input type="checkbox" name="vwvs_catalog[genres][]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $r['genres'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>'; }
		echo '</fieldset><p>' . esc_html__( 'Use local age guidance only after reviewing the content. This is a browse filter, not an age-verification system.', 'video-share-vod' ) . '</p>';
	}
	public static function save_meta( $id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Object-specific nonce verified below before any write.
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || get_post_type( $id ) !== ( self::options()['custom_post'] ?? 'video' ) || ! current_user_can( 'edit_post', $id ) || ! self::metadata( $id ) ) { return; }
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- Strict field validation follows deliberate unslashing.
		$nonce = isset( $_POST['vwvs_catalog_nonce'] ) && is_string( $_POST['vwvs_catalog_nonce'] ) ? wp_unslash( $_POST['vwvs_catalog_nonce'] ) : ''; $f = isset( $_POST['vwvs_catalog'] ) && is_array( $_POST['vwvs_catalog'] ) ? wp_unslash( $_POST['vwvs_catalog'] ) : null;
		if ( ! wp_verify_nonce( $nonce, 'vwvs_catalog_' . $id ) || ! is_array( $f ) || array_diff( array_keys( $f ), array( 'type', 'age', 'advice', 'genres' ) ) || ! is_string( $f['type'] ?? null ) || ! isset( self::types()[ $f['type'] ] ) || ! is_string( $f['age'] ?? null ) || ! isset( self::ages()[ $f['age'] ] ) || ! is_string( $f['advice'] ?? null ) || strlen( $f['advice'] ) > 600 || ! is_array( $f['genres'] ?? array() ) || count( $f['genres'] ?? array() ) > 4 ) { return; }
		foreach ( $f['genres'] ?? array() as $g ) { if ( ! is_string( $g ) || ! isset( Short_Drama_Catalog::genres()[ $g ] ) ) { return; } }
		update_post_meta( $id, self::META, array( 'v' => 1, 'type' => $f['type'], 'age' => $f['age'], 'advice' => sanitize_text_field( $f['advice'] ), 'genres' => array_values( array_unique( $f['genres'] ?? array() ) ) ) );
	}
}
OTT_Catalog::boot();
