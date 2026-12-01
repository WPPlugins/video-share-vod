<?php
/** Standalone ordered playlist presentation. A series never grants episode access. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama {
	const META = '_vwvs_short_drama_v1';
	private static $instance = null;
	private static $private_headers = false;
	private static $catalog_options = array();
	public static function register() {
		add_shortcode( 'videowhisper_short_drama', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'videowhisper_recent_series', array( __CLASS__, 'recent_series' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_assets' ) );
	}
	public static function menu() { add_submenu_page( 'video-share', __( 'Short Drama series', 'video-share-vod' ), __( 'Short Drama', 'video-share-vod' ), 'manage_options', 'vwvs-short-drama', array( __CLASS__, 'screen' ) ); }
	private static function options() { $o = \VWvideoShare::getOptions(); return is_array( $o ) ? $o : array(); }
	public static function taxonomy() { return self::options()['custom_taxonomy'] ?? 'playlist'; }
	public static function id( $value ) { return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $value ) ? (int) $value : 0; }
	private static function query( $key, $default = '' ) {
		if ( null === self::$instance && Short_Drama_Routes::current( 'series' ) ) {
			if ( 'vwvs_series' === $key ) { return (string) Short_Drama_Routes::current( 'series' ); }
			if ( 'vwvs_episode' === $key ) { return Short_Drama_Routes::current( 'episode' ) ? (string) Short_Drama_Routes::current( 'episode' ) : $default; }
		}
		if ( null !== self::$instance && self::raw_query( 'vwvs_drama_block' ) !== self::$instance ) { return $default; }
		return self::raw_query( $key, $default );
	}
	private static function raw_query( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation; exact numeric allowlist is applied by each caller.
		if ( ! isset( $_GET[ $key ] ) ) { return $default; }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Reject arrays, overlong values and any normalization; callers apply numeric/search bounds.
		$raw = is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : null;
		return is_string( $raw ) && strlen( $raw ) <= 100 && sanitize_text_field( $raw ) === $raw ? $raw : 'invalid';
	}
	private static function private_response() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard WordPress page-cache exclusion contract.
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) { nocache_headers(); self::$private_headers = true; }
		return self::$private_headers;
	}
	/** Resolve synced blocks before headers without loading assets on unrelated synced pages. */
	private static function contains( $content ) {
		$queue = array( $content ); $seen = array(); $count = 0;
		while ( $queue ) {
			$content = array_shift( $queue );
			if ( has_shortcode( $content, 'videowhisper_short_drama' ) || has_shortcode( $content, 'videowhisper_ott' ) || has_shortcode( $content, 'videowhisper_recent_series' ) ) { return true; }
			$blocks = parse_blocks( $content );
			while ( $blocks ) {
				$block = array_pop( $blocks );
				if ( in_array( $block['blockName'], array( 'videowhisper/short-drama-series', 'videowhisper/short-drama-discovery', 'videowhisper/ott-catalog' ), true ) ) { return true; }
				if ( ++$count > 200 ) { return true; } // Conservative cache exclusion on excessive nesting.
				foreach ( $block['innerBlocks'] as $inner ) { $blocks[] = $inner; }
				if ( 'core/block' === $block['blockName'] ) {
					$id = self::id( $block['attrs']['ref'] ?? null );
					if ( $id && ! isset( $seen[ $id ] ) ) { $seen[ $id ] = true; $p = get_post( $id ); if ( $p && 'wp_block' === $p->post_type ) { $queue[] = $p->post_content; } }
				}
			}
		}
		return false;
	}
	public static function page() { $p = get_queried_object(); return is_singular() && $p instanceof \WP_Post && self::contains( $p->post_content ); }
	public static function headers() { if ( self::page() || self::is_episode_page() ) { self::private_response(); } }
	public static function page_assets() {
		if ( self::page() ) { self::assets(); }
		if ( self::is_episode_page() ) { Listing_Presentation::assets(); }
	}
	private static function is_episode_page() {
		$post = get_queried_object();
		if ( ! is_singular( self::options()['custom_post'] ?? 'video' ) || ! $post instanceof \WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password ) { return false; }
		$terms = get_the_terms( $post, self::taxonomy() );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$record = self::record( $term->term_id );
			if ( ! empty( $record['public'] ) && in_array( (int) $post->ID, $record['episodes'], true ) ) { return true; }
		}
		return false;
	}

	public static function video_page_labels( $post, $options ) {
		return $post instanceof \WP_Post && self::$private_headers && is_singular( $post->post_type ) && get_queried_object_id() === $post->ID
			? self::listing_labels( $post, $options ) : '';
	}
	private static function assets() {
		Workflow_UI::icons();
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_enqueue_style( 'vwvs-short-drama', plugins_url( 'interface/short-drama.css', $file ), array(), \VWvideoShare::VERSION );
		wp_enqueue_script( 'vwvs-short-drama', plugins_url( 'interface/short-drama.js', $file ), array(), '3.15.9', true );
		wp_localize_script( 'vwvs-short-drama', 'vwvsDramaLabels', array(
			'failed' => __( 'Progress could not be saved. Reload the page to check your sign-in and access.', 'video-share-vod' ),
			'remembered' => __( 'Watch progress is remembered on your account.', 'video-share-vod' ),
			'cleared' => __( 'Watch progress is cleared and remembering is off.', 'video-share-vod' ),
			'reset' => __( 'This series starts from the beginning.', 'video-share-vod' ),
			/* translators: %1$s: Saved playback time in minutes and seconds. */
			'resume' => __( 'Resume at %1$s', 'video-share-vod' ),
			'saved' => __( 'Your place is saved.', 'video-share-vod' ),
			'enable' => __( 'Remember my watch progress', 'video-share-vod' ),
			'disable' => __( 'Stop remembering and clear progress', 'video-share-vod' ),
			'showEpisodes' => __( 'Show episodes', 'video-share-vod' ),
			'hideEpisodes' => __( 'Hide episodes', 'video-share-vod' ),
			'autoplayBlocked' => __( 'Press play to continue watching.', 'video-share-vod' ),
		) );
	}
	public static function revision( $id ) {
		$t = get_term( $id, self::taxonomy() );
		return hash( 'sha256', maybe_serialize( array( get_current_blog_id(), self::taxonomy(), self::options()['custom_post'] ?? 'video', $id, $t instanceof \WP_Term ? array( $t->name, $t->description ) : null, get_term_meta( $id, self::META, true ) ) ) );
	}
	public static function record( $id ) {
		$t = get_term( $id, self::taxonomy() ); $r = $t instanceof \WP_Term ? get_term_meta( $id, self::META, true ) : null;
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site_id'] ?? null ) || self::taxonomy() !== ( $r['taxonomy'] ?? null ) || ! is_bool( $r['public'] ?? null ) || ! is_array( $r['episodes'] ?? null ) || ! $r['episodes'] || count( $r['episodes'] ) > 200 || array_values( $r['episodes'] ) !== $r['episodes'] || count( array_unique( $r['episodes'], SORT_REGULAR ) ) !== count( $r['episodes'] ) ) { return false; }
		foreach ( $r['episodes'] as $episode ) { if ( ! is_int( $episode ) || ! self::id( $episode ) ) { return false; } }
		return Short_Drama_Catalog::valid( $r ) ? $r : false;
	}
	private static function error() { return new \WP_Error( 'vwvs_short_drama', __( 'Series could not be saved. Reload it and choose distinct editable videos already assigned to this playlist.', 'video-share-vod' ) ); }
	/** Unsigned metadata cannot grant access; saves require native term AND every selected post permission. */
	public static function save( $fields ) {
		$id = is_array( $fields ) ? self::id( $fields['series'] ?? null ) : 0; $tax = get_taxonomy( self::taxonomy() );
		if ( ! $id || ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) || ! $tax || ! current_user_can( $tax->cap->edit_terms ) || ! current_user_can( 'edit_term', $id ) || ! get_term( $id, self::taxonomy() ) instanceof \WP_Term || ! is_string( $fields['_wpnonce'] ?? null ) || ! wp_verify_nonce( $fields['_wpnonce'], 'vwvs_short_drama_' . $id ) || ! is_string( $fields['revision'] ?? null ) || ! is_string( $fields['episodes'] ?? null ) || strlen( $fields['episodes'] ) > 2400 || ! in_array( $fields['public'] ?? '0', array( '0', '1' ), true ) ) { return self::error(); }
		$parts = explode( ',', $fields['episodes'] ); $ids = array();
		if ( ! $parts || count( $parts ) > 200 ) { return self::error(); }
		foreach ( $parts as $part ) {
			$episode = self::id( trim( $part ) ); $post = $episode ? get_post( $episode ) : null;
			if ( ! $post || $post->post_type !== ( self::options()['custom_post'] ?? 'video' ) || ! current_user_can( 'edit_post', $episode ) || ! has_term( $id, self::taxonomy(), $episode ) || in_array( $episode, $ids, true ) ) { return self::error(); }
			$ids[] = $episode;
		}
		$catalog = Short_Drama_Catalog::fields( $fields, $ids, self::record( $id ) ?: array() );
		if ( false === $catalog ) { return self::error(); }
		return self::with_series_lock( $id, static function () use ( $id, $ids, $fields, $catalog ) {
			wp_cache_delete( $id, 'term_meta' );
			if ( self::revision( $id ) !== $fields['revision'] ) { return self::error(); }
			$record = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'taxonomy' => self::taxonomy(), 'public' => '1' === ( $fields['public'] ?? '0' ), 'episodes' => $ids ) + $catalog;
			if ( ! self::write_record( $id, $record ) ) { return self::error(); }
			if ( ! Short_Drama_Catalog::index( $id, $record['genres'] ) ) { return new \WP_Error( 'vwvs_drama_genre_index', __( 'Series saved, but genre discovery could not be updated. Save this series again to rebuild its genre index.', 'video-share-vod' ) ); }
			return array( 'saved' => true );
		} );
	}

	private static function with_series_lock( $id, $callback ) {
		global $wpdb;
		$key = 'vwvs_short_drama_lock_' . $id;
		$now = time();
		$previous = get_option( $key );
		if ( is_string( $previous ) && preg_match( '/\A([0-9]+):[a-f0-9-]+\z/', $previous, $lease ) && (int) $lease[1] < $now ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Clear only the same expired lock after an interrupted request.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", $key, $previous ) );
			wp_cache_delete( $key, 'options' );
		}
		$token = ( $now + 5 * MINUTE_IN_SECONDS ) . ':' . wp_generate_uuid4();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Insert-only unique lock shared by native series edits and batch assignment.
		if ( 1 !== $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", $key, $token ) ) ) {
			return self::error();
		}
		wp_cache_delete( 'notoptions', 'options' );
		try {
			return $callback();
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Release only this writer's lock.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, $token ) );
			wp_cache_delete( $key, 'options' );
		}
	}

	private static function write_record( $id, $record ) {
		$before = get_term_meta( $id, self::META, true );
		if ( $record !== $before ) {
			$saved = metadata_exists( 'term', $id, self::META ) ? update_term_meta( $id, self::META, $record, $before ) : add_term_meta( $id, self::META, $record, true );
			if ( is_wp_error( $saved ) || ! $saved ) { return false; }
		}
		return $record === get_term_meta( $id, self::META, true );
	}

	/** Guard native playlist roles and channel access independently of the reviewer. */
	public static function assignment_destination_allowed( string $name, string $slug ): bool {
		$options = self::options();
		$key = strtolower( trim( $name ) );
		return ! in_array( $key, array( 'free', 'registered', 'unpublished' ), true ) && ( empty( $options['vod_role_playlist'] ) || ! get_role( $key ) )
			&& ( empty( $options['vwls_channel'] ) || ! get_page_by_path( $slug, OBJECT, array( 'channel' ) ) );
	}

	/** @internal The supported entry point is Series_Assignment_V1. */
	public static function append_drafts( int $id, string $revision, array $drafts ) {
		$tax = get_taxonomy( self::taxonomy() );
		if ( ! $tax || ! current_user_can( 'manage_options' ) || ! current_user_can( $tax->cap->edit_terms ) || ! current_user_can( $tax->cap->assign_terms )
			|| ! current_user_can( 'edit_term', $id ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) )
			|| ! $drafts || count( $drafts ) > 200 || ! array_is_list( $drafts ) ) {
			return self::error();
		}
		return self::with_series_lock( $id, static function () use ( $id, $revision, $drafts, $tax ) {
			wp_cache_delete( $id, 'terms' );
			wp_cache_delete( $id, 'term_meta' );
			$term = get_term( $id, $tax->name );
			$record = self::record( $id );
			if ( ! $term instanceof \WP_Term || ! self::assignment_destination_allowed( $term->name, $term->slug ) || self::revision( $id ) !== $revision || ( ! $record && metadata_exists( 'term', $id, self::META ) ) ) {
				return self::error();
			}
			$record = $record ?: array( 'v' => 1, 'site_id' => get_current_blog_id(), 'taxonomy' => $tax->name, 'public' => false, 'episodes' => array(), 'genres' => array(), 'seasons' => array() );
			$order = array_merge( $record['episodes'], $drafts );
			if ( count( $order ) > 200 || count( array_unique( $order, SORT_REGULAR ) ) !== count( $order ) ) {
				return self::error();
			}
			foreach ( $drafts as $post_id ) {
				if ( ! is_int( $post_id ) || $post_id < 1 ) { return self::error(); }
				clean_post_cache( $post_id );
				$post = get_post( $post_id );
				if ( ! $post || 'draft' !== $post->post_status || $post->post_type !== ( self::options()['custom_post'] ?? 'video' )
					|| ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'read_post', $post_id ) ) {
					return self::error();
				}
			}

			$added = array();
			$saved = false;
			try {
				foreach ( $drafts as $post_id ) {
					if ( has_term( $id, $tax->name, $post_id ) ) { continue; }
					$assigned = wp_set_object_terms( $post_id, array( $id ), $tax->name, true );
					if ( is_wp_error( $assigned ) || ! has_term( $id, $tax->name, $post_id ) ) { return self::error(); }
					$added[] = $post_id;
				}
				$record['episodes'] = $order;
				$saved = self::write_record( $id, $record );
				return $saved ? array( 'saved' => true, 'episodes' => $order ) : self::error();
			} finally {
				if ( ! $saved ) {
					foreach ( $added as $post_id ) { wp_remove_object_terms( $post_id, array( $id ), $tax->name ); }
				}
			}
		} );
	}
	/** Publication/password/playlist checks precede native access. Never expose unpublished titles. */
	private static function episode( $id, $series ) {
		$p = get_post( $id );
		return $p instanceof \WP_Post && $p->post_type === ( self::options()['custom_post'] ?? 'video' ) && 'publish' === $p->post_status && '' === $p->post_password && has_term( $series, self::taxonomy(), $id ) ? $p : null;
	}
	/** For route matching only. The player independently checks viewer access. */
	public static function public_episode( $series, $id ) {
		$record = self::record( $series );
		return ! empty( $record['public'] ) && in_array( (int) $id, $record['episodes'], true ) ? self::episode( $id, $series ) : null;
	}
	/** Shared Free viewing/progress gate; progress is never an access credential. */
	public static function allowed_episode( $series, $id ) {
		$r = self::record( $series );
		if ( ! $r || ! $r['public'] || ! in_array( $id, $r['episodes'], true ) ) { return null; }
		$p = self::episode( $id, $series );
		return $p && '' === \VWvideoShare::video_access_error( $p, self::options() ) ? $p : null;
	}
	public static function link( $series, $episode = 0 ) {
		if ( null === self::$instance ) {
			$url = Short_Drama_Routes::url( $series, $episode, get_the_ID() );
			if ( $url ) { return $url; }
		}
		return add_query_arg( array( 'vwvs_series' => $series, 'vwvs_episode' => $episode ?: false, 'vwvs_drama_block' => self::$instance ?: false ), remove_query_arg( array( 'vwvs_series', 'vwvs_episode', 'vwvs_series_page', 'vwvs_drama_block' ), get_permalink() ?: home_url( '/' ) ) );
	}
	public static function shortcode( $atts = array() ) {
		if ( ! self::private_response() ) { return '<p>' . esc_html__( 'Open a dedicated Short Drama page to browse series and test viewer access.', 'video-share-vod' ) . '</p>'; }
		if ( is_admin() || is_feed() || wp_is_rest_endpoint() ) { return '<p>' . esc_html__( 'Open the page to browse Short Drama series and test viewer access.', 'video-share-vod' ) . '</p>'; }
		self::assets(); $atts = shortcode_atts( array( 'series' => '' ), is_array( $atts ) ? $atts : array(), 'videowhisper_short_drama' );
		$raw = '' === $atts['series'] ? self::query( 'vwvs_series' ) : $atts['series']; $id = self::id( $raw );
		if ( '' !== $raw && ! $id ) { return '<p>' . esc_html__( 'This series is unavailable.', 'video-share-vod' ) . '</p>'; }
		if ( ! $id ) { return self::directory(); }
		$r = self::record( $id ); $term = get_term( $id, self::taxonomy() );
		if ( ! $r || ! $r['public'] || ! $term instanceof \WP_Term ) { return '<p>' . esc_html__( 'This series is unavailable.', 'video-share-vod' ) . '</p>'; }
		$requested_series = self::query( 'vwvs_series' );
		$raw_episode = '' === $atts['series'] || '' === $requested_series || self::id( $requested_series ) === $id ? self::query( 'vwvs_episode' ) : '';
		$current = '' === $raw_episode ? ( Short_Drama_Progress::resume_episode( $id ) ?: $r['episodes'][0] ) : self::id( $raw_episode );
		$index = array_search( $current, $r['episodes'], true );
		if ( false === $index ) { return '<p>' . esc_html__( 'This episode is unavailable.', 'video-share-vod' ) . '</p>'; }
		$post = self::episode( $current, $id ); $allowed = $post && ! \VWvideoShare::video_access_error( $post, self::options() );
		$panel_id = wp_unique_id( 'vwvs-episodes-' );
		$html = '<section class="vwvs-drama" data-vwvs-series="' . esc_attr( $id ) . '" data-vwvs-episode="' . esc_attr( $current ) . '"><header>' . ( '' === $atts['series'] ? '<p><a href="' . esc_url( self::link( 0 ) ) . '">' . Workflow_UI::icon( 'previous' ) . esc_html__( 'Browse series', 'video-share-vod' ) . '</a></p>' : '' ) . '<h2>' . esc_html( $term->name ) . '</h2>' . Short_Drama_Catalog::labels( $r ) . '<p>' . esc_html( wp_strip_all_tags( $term->description ) ) . '</p></header><div class="vwvs-drama-layout"><div class="vwvs-drama-main"><div class="vwvs-drama-stage">';
		if ( OTT_Catalog::features()['watchlist'] ) { $html .= OTT_Library::button( 'series:' . $id ); }
		/* translators: %1$d: Current episode position; %2$d: Total episodes in the series. */
		$position_label = sprintf( __( 'Episode %1$d of %2$d', 'video-share-vod' ), $index + 1, count( $r['episodes'] ) );
		$width = $allowed ? (int) get_post_meta( $current, 'video-width', true ) : 0;
		$height = $allowed ? (int) get_post_meta( $current, 'video-height', true ) : 0;
		$ratio = $width > 0 && $height > 0 ? round( min( 5, max( 0.2, $width / $height ) ), 4 ) : 16 / 9;
		$html .= '<p class="vwvs-drama-current">' . esc_html( $position_label ) . ( $allowed ? ' · ' . esc_html( get_the_title( $post ) ) : '' ) . '</p><div class="vwvs-drama-player"' . ( $allowed ? ' data-vwvs-playable style="--vwvs-video-ratio:' . esc_attr( (string) $ratio ) . '"' : '' ) . '>';
		if ( $allowed ) {
			$html .= \VWvideoShare::videowhisper_player( array( 'video' => (string) $current, 'embed' => '0' ) );
		}
		else {
			$html .= '<p>' . Workflow_UI::icon( 'locked' ) . esc_html__( 'This episode needs access or is not available yet.', 'video-share-vod' ) . '</p>';
			if ( $post ) { $html .= '<p><a href="' . esc_url( add_query_arg( array( 'post_type' => $post->post_type, 'p' => $post->ID ), home_url( '/' ) ) ) . '">' . esc_html__( 'Review episode access and any purchase options', 'video-share-vod' ) . '</a></p>'; }
		}
		$html .= '</div><div class="vwvs-drama-controls" data-vwvs-playback-controls hidden><button type="button" data-vwvs-episodes-toggle aria-expanded="true" aria-controls="' . esc_attr( $panel_id ) . '">' . esc_html__( 'Hide episodes', 'video-share-vod' ) . '</button>';
		if ( $allowed ) {
			$html .= '<label><input type="checkbox" data-vwvs-autoplay> ' . esc_html__( 'Autoplay next episode', 'video-share-vod' ) . '</label><span data-vwvs-autoplay-feedback role="status"></span>';
		}
		$html .= '</div><p class="vwvs-drama-swipe" tabindex="0">' . esc_html__( 'Swipe or use the arrow keys here to move between episodes.', 'video-share-vod' ) . '</p></div><nav class="vwvs-drama-navigation" aria-label="' . esc_attr__( 'Episode navigation', 'video-share-vod' ) . '">';
		foreach ( array( -1, 1 ) as $direction ) {
			$next = $r['episodes'][ $index + $direction ] ?? 0;
			if ( $next ) {
				$attrs = -1 === $direction ? ' data-vwvs-previous' : ' data-vwvs-next';
				if ( 1 === $direction && $allowed && self::allowed_episode( $id, $next ) ) { $attrs .= ' data-vwvs-next-playable'; }
				$html .= '<a class="vwvs-drama-step"' . $attrs . ' href="' . esc_url( self::link( $id, $next ) ) . '">' . Workflow_UI::icon( -1 === $direction ? 'previous' : 'next' ) . esc_html( -1 === $direction ? __( 'Previous episode', 'video-share-vod' ) : __( 'Next episode', 'video-share-vod' ) ) . '</a>';
			}
		}
		$html .= '</nav></div>';
		$extras = $allowed ? Video_License::render( $post, self::options() ) : '';
		if ( $allowed && ! empty( self::options()['rateStarReview'] ) && is_callable( array( '\VWrateStarReview', 'listing_summary' ) ) ) {
			$extras .= '<div class="vwvs-drama-rating">' . \VWrateStarReview::listing_summary( $current, array( 'stars' => true, 'likes' => false ) ) . '<p><a href="' . esc_url( get_permalink( $current ) ) . '">' . esc_html__( 'Rate or review this episode', 'video-share-vod' ) . '</a></p></div>';
		}
		$extras .= Short_Drama_Progress::controls( $id, $current );
		$html .= '<aside id="' . esc_attr( $panel_id ) . '" data-vwvs-episodes><h3>' . esc_html__( 'Episodes', 'video-share-vod' ) . '</h3>';
		$number = 0;
		foreach ( Short_Drama_Catalog::groups( $r ) as $start => $group ) {
			$html .= '<details class="vwvs-drama-season"' . ( in_array( $current, $group['episodes'], true ) ? ' open' : '' ) . '><summary>' . esc_html( $group['title'] ) . '</summary><ol class="vwvs-drama-episodes" start="' . esc_attr( $number + 1 ) . '">';
		foreach ( $group['episodes'] as $episode ) {
			$item = self::episode( $episode, $id ); $can_watch = $item && ! \VWvideoShare::video_access_error( $item, self::options() );
			/* translators: %1$d: Position of an episode in a series. */
			$label = sprintf( __( 'Episode %1$d', 'video-share-vod' ), $number + 1 );
			$html .= '<li><a href="' . esc_url( self::link( $id, $episode ) ) . '"' . ( $current === $episode ? ' aria-current="true"' : '' ) . '>' . Workflow_UI::thumbnail( $can_watch ? $episode : 0 ) . '<span>' . Workflow_UI::icon( $can_watch ? 'play' : 'locked' ) . esc_html( $label ) . ( $can_watch ? ' · ' . esc_html( get_the_title( $item ) ) : ' · ' . esc_html__( 'Access required or unavailable', 'video-share-vod' ) ) . '</span></a></li>'; ++$number;
		}
		$html .= '</ol></details>';
		}
		return $html . '</aside><div class="vwvs-drama-extra">' . $extras . '</div></div></section>';
	}
	/** One query contract for frontend discovery and read-only editor data. Includes one lookahead term. */
	public static function catalog_terms( $genre, $search, $page, $per_page ) {
		if ( ! is_string( $genre ) || ( $genre && ! isset( Short_Drama_Catalog::genres()[ $genre ] ) ) || ! is_string( $search ) || strlen( $search ) > 100 || $search !== sanitize_text_field( $search ) || ! is_int( $page ) || $page < 1 || $page > 1000 || ! is_int( $per_page ) || $per_page < 1 || $per_page > 20 ) { return new \WP_Error( 'vwvs_drama_catalog' ); }
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Bounded opt-in native term discovery, never a media/source query.
		return get_terms( array( 'taxonomy' => self::taxonomy(), 'hide_empty' => false, 'number' => $per_page + 1, 'offset' => ( $page - 1 ) * $per_page, 'orderby' => 'term_id', 'order' => 'DESC', 'search' => $search, 'meta_key' => $genre ? Short_Drama_Catalog::INDEX . $genre : self::META, 'meta_value' => $genre ? '1' : '' ) );
	}
	/** Publish-only shelf. Covers are served only for episodes the visitor may watch. */
	public static function recent_series( $atts = array() ) {
		if ( is_admin() || is_feed() || wp_is_rest_endpoint() || ! self::private_response() ) { return ''; }
		$atts = shortcode_atts( array( 'limit' => '4' ), $atts, 'videowhisper_recent_series' );
		$limit = min( 8, self::id( $atts['limit'] ) ?: 4 );
		// Query the public flag in the v1 record so private series do not take up shelf slots.
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Indexed metadata key and a bounded query. Each result still passes the canonical public check.
		$terms = get_terms( array( 'taxonomy' => self::taxonomy(), 'hide_empty' => false, 'number' => $limit, 'orderby' => 'term_id', 'order' => 'DESC', 'meta_key' => self::META, 'meta_value' => 's:6:"public";b:1;', 'meta_compare' => 'LIKE' ) );
		if ( is_wp_error( $terms ) ) { return ''; }
		$cards = '';
		$count = 0;
		foreach ( $terms as $term ) {
			$url = Short_Drama_Routes::catalog_link( $term->term_id );
			if ( ! $url ) { continue; }
			$record = self::record( $term->term_id );
			$cards .= self::series_card( $term, $record, $url );
			if ( ++$count === $limit ) { break; }
		}
		if ( ! $cards ) { return ''; }
		self::assets();
		$all = Short_Drama_Routes::catalog_link();
		return '<section class="vwvs-drama vwvs-recent-series"><h2>' . esc_html__( 'Recently added series', 'video-share-vod' ) . '</h2><ul class="vwvs-drama-catalog">' . $cards . '</ul>'
			. ( $all ? '<p><a href="' . esc_url( $all ) . '">' . esc_html__( 'Browse all series', 'video-share-vod' ) . '</a></p>' : '' ) . '</section>';
	}

	private static function series_card( $term, $record, $url ) {
		$cover = self::allowed_episode( $term->term_id, $record['episodes'][0] ) ? $record['episodes'][0] : 0;
		return '<li><a class="vwvs-drama-cover" href="' . esc_url( $url ) . '">' . Workflow_UI::thumbnail( $cover ) . '<strong>' . esc_html( $term->name ) . '</strong></a>'
			. Short_Drama_Catalog::labels( $record ) . '<p>' . esc_html( wp_strip_all_tags( $term->description ) ) . '</p></li>';
	}

	/** Listing metadata does not grant access or count unpublished episode slots. */
	public static function listing_labels( $post, $options ) {
		static $published_lists = array();
		if ( 'publish' !== $post->post_status || '' !== $post->post_password ) { return ''; }
		$terms = get_the_terms( $post, self::taxonomy() );
		if ( ! is_array( $terms ) ) { return ''; }
		$output = '';
		foreach ( $terms as $term ) {
			$record = self::record( $term->term_id );
			if ( empty( $record['public'] ) || ! in_array( (int) $post->ID, $record['episodes'], true ) ) { continue; }
			if ( '' !== \VWvideoShare::video_access_error( $post, $options ) ) { return ''; }
			$key = get_current_blog_id() . ':' . $term->term_id;
			$published = $published_lists[ $key ] ??= array_values( array_filter( $record['episodes'], static fn( $id ) => self::episode( $id, $term->term_id ) ) );
			$position = array_search( (int) $post->ID, $published, true );
			$url = Short_Drama_Routes::catalog_link( $term->term_id );
			if ( false === $position || ! $url ) { continue; }
			/* translators: %1$d: Episode position. %2$d: Number of published episodes. */
			$label = sprintf( __( 'Episode %1$d/%2$d', 'video-share-vod' ), $position + 1, count( $published ) );
			$output .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a><span>' . esc_html( $label ) . '</span></li>';
		}
		return $output ? '<ul class="vwvs-listing-series" aria-label="' . esc_attr__( 'Series and episode', 'video-share-vod' ) . '">' . $output . '</ul>' : '';
	}
	/** Blocks reuse the shortcode viewer; request navigation is scoped to the block position. */
	public static function block_view( $kind, $attributes, $instance ) {
		$old_instance = self::$instance; $old_options = self::$catalog_options;
		self::$instance = $instance; self::$catalog_options = $attributes;
		try { return self::shortcode( 'series' === $kind ? array( 'series' => $attributes['series'] ) : array() ); }
		finally { self::$instance = $old_instance; self::$catalog_options = $old_options; }
	}
	private static function directory() {
		$page = min( 1000, self::id( self::query( 'vwvs_series_page', '1' ) ) ?: 1 );
		$genre = self::query( 'vwvs_genre', self::$catalog_options['genre'] ?? '' ); $search = self::query( 'vwvs_search', self::$catalog_options['search'] ?? '' );
		$per_page = (int) ( self::$catalog_options['perPage'] ?? 20 );
		$terms = self::catalog_terms( $genre, $search, $page, $per_page );
		if ( is_wp_error( $terms ) ) { return '<p>' . esc_html__( 'Choose an available genre and series search.', 'video-share-vod' ) . '</p>'; }
		$html = '<section class="vwvs-drama"><h2>' . Workflow_UI::icon( 'series' ) . esc_html__( 'Short drama series', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Choose a story, explore its seasons and pick an episode. Sign in to optionally remember your place across visits.', 'video-share-vod' ) . '</p>';
		if ( self::$catalog_options['showFilters'] ?? true ) {
			$html .= '<form method="get" class="vwvs-drama-catalog-search">' . ( get_option( 'permalink_structure' ) ? '' : '<input type="hidden" name="page_id" value="' . esc_attr( get_queried_object_id() ?: get_the_ID() ) . '">' ) . ( self::$instance ? '<input type="hidden" name="vwvs_drama_block" value="' . esc_attr( self::$instance ) . '">' : '' ) . '<label>' . esc_html__( 'Search series', 'video-share-vod' ) . ' <input name="vwvs_search" maxlength="100" value="' . esc_attr( $search ) . '" type="search"></label><label>' . esc_html__( 'Genre', 'video-share-vod' ) . ' <select name="vwvs_genre"><option value="">' . esc_html__( 'All genres', 'video-share-vod' ) . '</option>';
			foreach ( Short_Drama_Catalog::genres() as $key => $label ) { $html .= '<option value="' . esc_attr( $key ) . '"' . selected( $key, $genre, false ) . '>' . esc_html( $label ) . '</option>'; }
			$html .= '</select></label><button type="submit">' . Workflow_UI::icon( 'search' ) . esc_html__( 'Find series', 'video-share-vod' ) . '</button><a href="' . esc_url( remove_query_arg( array( 'vwvs_search', 'vwvs_genre', 'vwvs_series_page', 'vwvs_series', 'vwvs_episode' ), self::link( 0 ) ) ) . '">' . esc_html__( 'Reset filters', 'video-share-vod' ) . '</a></form>';
		}
		$html .= '<ul class="vwvs-drama-catalog">'; $count = 0;
		foreach ( array_slice( $terms, 0, $per_page ) as $term ) {
			$r = self::record( $term->term_id ); if ( ! $r || ! $r['public'] || ( $genre && ! in_array( $genre, $r['genres'] ?? array(), true ) ) ) { continue; }
			$resume = Short_Drama_Progress::resume_episode( $term->term_id );
			$html .= '<li><a class="vwvs-drama-cover" href="' . esc_url( self::link( $term->term_id ) ) . '">' . Workflow_UI::thumbnail( self::allowed_episode( $term->term_id, $r['episodes'][0] ) ? $r['episodes'][0] : 0 ) . '<strong>' . esc_html( $term->name ) . '</strong>' . '</a>' . Short_Drama_Catalog::labels( $r ) . '<p>' . esc_html( wp_strip_all_tags( $term->description ) ) . '</p>' . ( $resume ? '<a href="' . esc_url( self::link( $term->term_id, $resume ) ) . '">' . esc_html__( 'Continue watching', 'video-share-vod' ) . '</a>' : '' ) . '</li>'; ++$count;
		}
		if ( ! $count ) { $html .= '<li>' . esc_html__( 'No public series on this page yet.', 'video-share-vod' ) . '<p>' . esc_html__( 'Try a different title or genre, or check another page.', 'video-share-vod' ) . '</p></li>'; }
		$html .= '</ul><nav aria-label="' . esc_attr__( 'Series pages', 'video-share-vod' ) . '">';
		foreach ( array( -1, 1 ) as $direction ) {
			if ( ( -1 === $direction && $page > 1 ) || ( 1 === $direction && count( $terms ) > $per_page ) ) {
				$html .= '<a href="' . esc_url( add_query_arg( array( 'vwvs_series_page' => $page + $direction, 'vwvs_genre' => $genre, 'vwvs_search' => $search, 'vwvs_drama_block' => self::$instance ?: false ), get_permalink() ) ) . '">' . esc_html( -1 === $direction ? __( 'Previous series', 'video-share-vod' ) : __( 'More series', 'video-share-vod' ) ) . '</a> ';
			}
		}
		return $html . '</nav></section>';
	}
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) ) { wp_die( esc_html__( 'You cannot manage Short Drama series.', 'video-share-vod' ), '', array( 'response' => 403 ) ); }
		$result = null; $pricing = null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fixed method comparison; no request value is rendered or stored.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- save()/request() check actor, objects, nonce and revision.
			$fields = wp_unslash( $_POST );
			if ( isset( $fields['pricing_action'] ) ) { $pricing = Short_Drama_Pricing::request( $fields ); } else { $result = self::save( $fields ); }
		}
		$id = self::id( self::query( 'series' ) ); $term = $id ? get_term( $id, self::taxonomy() ) : null; $r = $id ? self::record( $id ) : false;
		echo '<div class="wrap vwvs-workflow" data-vwvs-tabs data-vwvs-initial="' . esc_attr( null !== $pricing ? 'price' : 'content' ) . '"><h1>' . esc_html__( 'Short Drama series', 'video-share-vod' ) . '</h1><p>' . esc_html__( 'Turn a playlist into an ordered story. Add its videos first, arrange episodes and seasons, then review optional prices and place the series on a page.', 'video-share-vod' ) . '</p>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed helper escapes its native URLs and translated text.
		echo Workflow_UI::navigation( 'series' );
		if ( $result ) { echo '<div class="notice ' . ( is_wp_error( $result ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'Series order and visibility saved.', 'video-share-vod' ) ) . '</p></div>'; }
		$tax = get_taxonomy( self::taxonomy() );
		if ( ! $tax || ! current_user_can( $tax->cap->edit_terms ) ) { echo '</div>'; return; }
		echo '<div class="vwvs-workflow-actions"><a class="button" href="' . esc_url( add_query_arg( array( 'taxonomy' => self::taxonomy(), 'post_type' => self::options()['custom_post'] ?? 'video' ), admin_url( 'edit-tags.php' ) ) ) . '">' . esc_html__( 'Create or edit native playlists', 'video-share-vod' ) . '</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=video-manage' ) ) . '">' . esc_html__( 'Assign videos to playlists', 'video-share-vod' ) . '</a></div>';
		if ( $term instanceof \WP_Term && current_user_can( 'edit_term', $id ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Helper escapes each fixed tab label.
			echo Workflow_UI::tabs( array( 'content' => __( '1. Episodes and seasons', 'video-share-vod' ), 'price' => __( '2. Optional prices', 'video-share-vod' ), 'pages' => __( '3. Add to a page', 'video-share-vod' ) ) );
			echo '<section id="vwvs-panel-content" class="vwvs-workflow-section"><p><strong>' . esc_html( $r && $r['public'] ? __( 'Listed in the public catalog', 'video-share-vod' ) : __( 'Unlisted series', 'video-share-vod' ) ) . '</strong> · ' . esc_html__( 'Episode access is checked separately.', 'video-share-vod' ) . '</p>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor() escapes object values and labels.
			echo Short_Drama_Picker::editor( $term, $r );
			echo '</section><section id="vwvs-panel-price" class="vwvs-workflow-section">';
			if ( ! $r ) { echo '<p>' . esc_html__( 'Save at least one episode in the first step before reviewing prices.', 'video-share-vod' ) . '</p>'; }
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- screen() escapes every reviewed value.
			else { echo Short_Drama_Pricing::screen( $id, $pricing ); }
			echo '</section><section id="vwvs-panel-pages" class="vwvs-workflow-section"><h2>' . esc_html__( 'Show your story and help visitors discover it', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'In the WordPress page editor, insert Short Drama Series and choose this playlist. Insert Short Drama Discovery for a searchable catalog. Save a draft first to load its read-only previews.', 'video-share-vod' ) . '</p><p>' . esc_html__( 'Review the public series name and introduction in the native playlist editor. Then select public catalog visibility in the first step. Each episode keeps its publication, password, membership and purchase rules.', 'video-share-vod' ) . '</p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwvs-site-setup#vwvs-panel-pages' ) ) . '">' . esc_html__( 'Open starter pages', 'video-share-vod' ) . '</a><details><summary>' . esc_html__( 'Use a shortcode instead of a block', 'video-share-vod' ) . '</summary><p><code>[videowhisper_short_drama series="' . esc_html( $id ) . '"]</code></p><p><code>[videowhisper_short_drama]</code></p><p>' . esc_html__( 'The series shortcode shows this story. The shortcode without a series shows discovery. Preview playback on the published page as a visitor and an intended member.', 'video-share-vod' ) . '</p></details></section><details><summary>' . esc_html__( 'Switch to another playlist', 'video-share-vod' ) . '</summary>';
		}
		else { echo '<section class="vwvs-workflow-section">'; }
		$search = self::query( 'series_search' ); $page = min( 1000, self::id( self::query( 'series_page', '1' ) ) ?: 1 );
		echo '<h2>' . esc_html__( 'Choose a playlist', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Create a playlist for each story, then assign videos to it in Manage videos. Empty playlists appear here too; add videos before saving episode order.', 'video-share-vod' ) . '</p><form method="get"><input type="hidden" name="page" value="vwvs-short-drama"><label for="vwvs-series-search">' . esc_html__( 'Search playlists', 'video-share-vod' ) . '</label> <input type="search" id="vwvs-series-search" name="series_search" maxlength="100" value="' . esc_attr( substr( $search, 0, 100 ) ) . '"> <button class="button">' . esc_html__( 'Search', 'video-share-vod' ) . '</button></form><ul class="vwvs-page-list">';
		$terms = get_terms( array( 'taxonomy' => self::taxonomy(), 'hide_empty' => false, 'number' => 20, 'offset' => ( $page - 1 ) * 20, 'search' => substr( $search, 0, 100 ) ) );
		$count = 0;
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			if ( ! current_user_can( 'edit_term', $t->term_id ) ) { continue; } ++$count;
			echo '<li><strong><a href="' . esc_url( add_query_arg( array( 'page' => 'vwvs-short-drama', 'series' => $t->term_id ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $t->name ) . '</a></strong><span>' . esc_html( self::record( $t->term_id ) ? __( 'Series configured', 'video-share-vod' ) : __( 'Ready to arrange', 'video-share-vod' ) ) . '</span></li>';
		}
		if ( ! $count ) { echo '<li>' . esc_html__( 'No editable playlists found. Create a playlist or try another search.', 'video-share-vod' ) . '</li>'; }
		echo '</ul><p>';
		foreach ( array( -1, 1 ) as $direction ) { if ( $page + $direction > 0 && ( -1 === $direction || ( is_array( $terms ) && 20 === count( $terms ) ) ) ) { echo '<a class="button" href="' . esc_url( add_query_arg( array( 'page' => 'vwvs-short-drama', 'series_page' => $page + $direction, 'series_search' => substr( $search, 0, 100 ) ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( -1 === $direction ? __( 'Previous playlists', 'video-share-vod' ) : __( 'More playlists', 'video-share-vod' ) ) . '</a> '; } }
		echo '</p>' . ( $term instanceof \WP_Term && current_user_can( 'edit_term', $id ) ? '</details>' : '</section>' ) . '<p class="description">' . esc_html__( 'Up to 200 episodes and 24 season headings per series. Save episode changes before reviewing prices. Switching sections retains unsaved form values; switching playlists or leaving the page does not.', 'video-share-vod' ) . '</p></div>';
	}
}
Short_Drama::register();
