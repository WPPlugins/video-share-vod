<?php
/** Private site/account library. No wallet, receipt or native progress metadata is changed. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class OTT_Library {
	const LIMIT = 100;
	public static function boot() {
		add_shortcode( 'videowhisper_watchlist', array( __CLASS__, 'library' ) );
		add_action( 'admin_post_vwvs_library', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_vwvs_library', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_vwvs_library', array( __CLASS__, 'ajax' ) );
		add_filter( 'videowhisper_vod_player_markup_v1', array( __CLASS__, 'player' ), 30, 4 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy' ) );
	}
	public static function key() { return '_vwvs_ott_library_s' . get_current_blog_id(); }
	public static function actor() { return is_user_logged_in() && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
	public static function nonce() { return wp_create_nonce( 'vwvs_library_' . get_current_blog_id() . '_' . get_current_user_id() ); }
	public static function url() {
		$state = get_option( Site_Setup::OPTION, array() ); $pages = is_array( $state ) && is_array( $state['pages'] ?? null ) ? $state['pages'] : array(); $id = Short_Drama::id( $pages['ott_library'] ?? null ); $p = $id ? get_post( $id ) : null;
		if ( $p && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password && has_shortcode( $p->post_content, 'videowhisper_watchlist' ) ) { return get_permalink( $p ); }
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'has_password' => false, 's' => 'videowhisper_watchlist', 'numberposts' => 10 ) ) as $page ) { if ( has_shortcode( $page->post_content, 'videowhisper_watchlist' ) ) { return get_permalink( $page ); } }
		return '';
	}
	private static function return_url() {
		$url = get_permalink() ?: home_url( '/' ); $args = array();
		foreach ( array( 'ott_type', 'ott_age', 'ott_search', 'ott_genre', 'ott_sort', 'ott_layout', 'ott_after', 'ott_before', 'vwvs_series', 'vwvs_episode', 'vwvs_series_page', 'vwvs_drama_block' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- Retain only bounded sanitized read-only navigation; destination handlers revalidate each filter.
			$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
			$limit = in_array( $key, array( 'ott_after', 'ott_before' ), true ) ? 129 : 100;
			if ( '' !== $value && strlen( $value ) <= $limit && sanitize_text_field( $value ) === $value ) { $args[ $key ] = rawurlencode( $value ); }
		}
		return add_query_arg( $args, $url );
	}
	private static function error() { return new \WP_Error( 'vwvs_library', __( 'The library could not be changed. Reload to check your sign-in, current preferences and access.', 'video-share-vod' ) ); }
	private static function valid_key( $key ) { return is_string( $key ) && (bool) preg_match( '/^(video|series):[1-9][0-9]{0,9}$/D', $key ); }
	public static function load( $user = 0 ) {
		$user = $user ?: get_current_user_id(); $rows = get_user_meta( $user, self::key(), false );
		if ( ! $rows ) { return array( 'raw' => '', 'record' => array( 'v' => 1, 'enabled' => false, 'generation' => '', 'list' => array(), 'history' => array() ) ); }
		if ( 1 !== count( $rows ) || ! is_string( $rows[0] ) || strlen( $rows[0] ) > 100000 ) { return self::error(); }
		$r = json_decode( $rows[0], true, 8 );
		if ( ! is_array( $r ) || array_keys( $r ) !== array( 'v', 'enabled', 'generation', 'list', 'history' ) || 1 !== $r['v'] || ! is_bool( $r['enabled'] ) || ! is_string( $r['generation'] ) || ! wp_is_uuid( $r['generation'] ) || ! is_array( $r['list'] ) || ! is_array( $r['history'] ) || count( $r['list'] ) > self::LIMIT || count( $r['history'] ) > self::LIMIT || ( ! $r['enabled'] && $r['history'] ) ) { return self::error(); }
		foreach ( $r['list'] as $key => $time ) { if ( ! self::valid_key( $key ) || ! is_int( $time ) || $time < 1 ) { return self::error(); } }
		foreach ( $r['history'] as $key => $h ) {
			if ( ! self::valid_key( $key ) || ! str_starts_with( $key, 'video:' ) || ! is_array( $h ) || ! is_string( $h['media'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $h['media'] ) || ! is_int( $h['updated'] ?? null ) || ! is_int( $h['counted'] ?? null ) || ! is_numeric( $h['position'] ?? null ) || ! is_finite( (float) $h['position'] ) || $h['position'] < 0 || $h['position'] > 604800 ) { return self::error(); }
		}
		return array( 'raw' => $rows[0], 'record' => $r );
	}
	private static function store( $before, $record, $user = 0 ) {
		global $wpdb; $user = $user ?: get_current_user_id();
		if ( '' === $record['generation'] ) { $record['generation'] = wp_generate_uuid4(); }
		$json = wp_json_encode( $record ); if ( ! is_string( $json ) || strlen( $json ) > 100000 ) { return false; }
		if ( $before['raw'] === $json ) { return true; }
		if ( '' === $before['raw'] ) { $ok = add_user_meta( $user, self::key(), wp_slash( $json ), true ); }
		else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact site/account/previous-bytes CAS protects concurrent erasure and forms.
			$ok = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->usermeta} SET meta_value=%s WHERE user_id=%d AND meta_key=%s AND BINARY meta_value=BINARY %s", $json, $user, self::key(), $before['raw'] ) ); wp_cache_delete( $user, 'user_meta' );
		}
		$after = self::load( $user ); return $ok && ! is_wp_error( $after ) && $json === $after['raw'];
	}
	private static function locked( $user, $callback ) {
		global $wpdb; $token = 'vwvs-ott:' . substr( hash( 'sha256', get_current_blog_id() . ':' . $user ), 0, 55 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared connection-owned account lock serializes first insert, updates and privacy erasure.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $token ) ) ) { return self::error(); }
		wp_cache_delete( $user, 'user_meta' );
		try { return $callback(); } finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only this connection's exact matching account lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $token ) );
		}
	}
	public static function request( $f ) {
		if ( ! self::actor() || ! is_array( $f ) || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vwvs_library_' . get_current_blog_id() . '_' . get_current_user_id() ) ) { return self::error(); }
		return self::locked( get_current_user_id(), static function() use ( $f ) { return self::change( $f ); } );
	}
	private static function change( $f ) {
		if ( ! self::actor() || ! is_array( $f ) || array_diff( array_keys( $f ), array( 'action', 'op', 'key', 'nonce', 'generation', 'enabled', 'issued', 'proof', 'media', 'position', 'return_url', '_wp_http_referer' ) ) || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vwvs_library_' . get_current_blog_id() . '_' . get_current_user_id() ) ) { return self::error(); }
		$before = self::load(); if ( is_wp_error( $before ) ) { return $before; } $r = $before['record']; $op = $f['op'] ?? null; $features = OTT_Catalog::features();
		if ( ! is_string( $f['generation'] ?? null ) || ! hash_equals( $r['generation'], $f['generation'] ) || ! is_string( $op ) || ! in_array( $op, array( 'add', 'remove', 'preference', 'clear', 'play' ), true ) ) { return self::error(); }
		$increment = 0;
		if ( 'preference' === $op ) {
			if ( ! in_array( $f['enabled'] ?? null, array( '0', '1' ), true ) || ( '1' === $f['enabled'] && ! $features['history'] ) ) { return self::error(); }
			$r['enabled'] = '1' === $f['enabled']; $r['generation'] = wp_generate_uuid4(); if ( ! $r['enabled'] ) { $r['history'] = array(); }
		} elseif ( 'clear' === $op ) { $r['history'] = array(); $r['generation'] = wp_generate_uuid4(); }
		elseif ( in_array( $op, array( 'add', 'remove' ), true ) ) {
			$key = $f['key'] ?? null; if ( ! self::valid_key( $key ) ) { return self::error(); }
			if ( 'remove' === $op ) { unset( $r['list'][ $key ] ); }
			else {
				if ( ! $features['watchlist'] || ! OTT_Catalog::item( $key ) || ( ! isset( $r['list'][ $key ] ) && count( $r['list'] ) >= self::LIMIT ) ) { return self::error(); }
				unset( $r['list'][ $key ] ); $r['list'][ $key ] = time();
			}
		} else {
			$key = $f['key'] ?? null; $issued = Short_Drama::id( $f['issued'] ?? null ); $id = is_string( $key ) && preg_match( '/^video:([1-9][0-9]{0,9})$/D', $key, $m ) ? (int) $m[1] : 0;
			$post = $id ? OTT_Catalog::video( $id ) : false; $media = $post ? Reader_Media::descriptor( null, $post ) : null;
			if ( ! $r['enabled'] || ! $features['history'] || ! $issued || time() - $issued < ( $media ? (int) floor( min( 15, max( 1, $media['duration'] * 0.75 ) ) ) : 15 ) || time() - $issued > 7200 || ! $media || ! is_string( $f['media'] ?? null ) || ! hash_equals( $media['key'], $f['media'] ) || ! is_string( $f['proof'] ?? null ) || ! hash_equals( self::proof( $id, $issued, $media['key'], $r['generation'] ), $f['proof'] ) || ! is_string( $f['position'] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,3})?$/D', $f['position'] ) || (float) $f['position'] < min( 15, max( 1, $media['duration'] * 0.75 ) ) || (float) $f['position'] > $media['duration'] ) { return self::error(); }
			$day = (int) floor( time() / DAY_IN_SECONDS ); $previous = $r['history'][ $key ] ?? array();
			$increment = $features['trending'] && ( $previous['counted'] ?? -1 ) !== $day ? $id : 0;
			unset( $r['history'][ $key ] ); $r['history'][ $key ] = array( 'media' => $media['key'], 'updated' => time(), 'position' => (float) $f['position'], 'counted' => $features['trending'] ? $day : ( $previous['counted'] ?? -1 ) );
			while ( count( $r['history'] ) > self::LIMIT ) { unset( $r['history'][ array_key_first( $r['history'] ) ] ); }
		}
		if ( ! self::store( $before, $r ) ) { return self::error(); }
		if ( $increment ) { self::increment( $increment ); }
		return true;
	}
	public static function proof( $id, $issued, $media, $generation ) { return hash_hmac( 'sha256', wp_json_encode( array( get_current_blog_id(), get_current_user_id(), wp_get_session_token(), $id, $issued, $media, $generation ) ), wp_salt( 'nonce' ) ); }
	private static function increment( $id ) {
		global $wpdb; $lock = 'vwvs-trend:' . hash( 'sha256', get_current_blog_id() . ':' . $id ); $lock = substr( $lock, 0, 64 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed prepared advisory lock serializes approximate discovery counters.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $lock ) ) ) { return; }
		try {
			wp_cache_delete( $id, 'post_meta' ); $days = get_post_meta( $id, '_vwvs_recent_plays_v1', true ); $day = (int) floor( time() / DAY_IN_SECONDS ); $out = array();
			foreach ( is_array( $days ) ? $days : array() as $date => $count ) { if ( is_numeric( $date ) && $date > $day - 7 && $date <= $day && is_int( $count ) && $count > 0 ) { $out[ $date ] = min( 1000000000, $count ); } }
			$out[ $day ] = min( 1000000000, ( $out[ $day ] ?? 0 ) + 1 ); update_post_meta( $id, '_vwvs_recent_plays_v1', $out );
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only this connection's prepared lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}
	public static function trend( $item ) {
		$ids = 'series' === $item['kind'] ? ( Short_Drama::record( $item['id'] )['episodes'] ?? array() ) : array( $item['id'] ); $sum = 0; $day = (int) floor( time() / DAY_IN_SECONDS );
		foreach ( $ids as $id ) { if ( ! OTT_Catalog::video( $id ) ) { continue; } $days = get_post_meta( $id, '_vwvs_recent_plays_v1', true ); foreach ( is_array( $days ) ? $days : array() as $date => $count ) { if ( is_numeric( $date ) && $date > $day - 7 && $date <= $day && is_int( $count ) && $count > 0 && $count <= 1000000000 ) { $sum += $count; } } }
		return $sum;
	}
	public static function suggestion_tokens() {
		if ( ! self::actor() || ! OTT_Catalog::features()['suggestions'] ) { return array(); } $r = self::load(); if ( is_wp_error( $r ) ) { return array(); } $r = $r['record']; $out = array();
		$keys = array_slice( array_unique( array_merge( array_reverse( array_keys( $r['list'] ) ), $r['enabled'] && OTT_Catalog::features()['history'] ? array_reverse( array_keys( $r['history'] ) ) : array() ) ), 0, 50 );
		foreach ( $keys as $key ) { $item = OTT_Catalog::item( $key ); if ( $item ) { foreach ( $item['tokens'] as $token ) { $out[ $token ] = min( 50, ( $out[ $token ] ?? 0 ) + ( isset( $r['list'][ $key ] ) ? 2 : 1 ) ); } } }
		return $out;
	}
	private static function form( $op, $key = '' ) {
		$r = self::load(); if ( is_wp_error( $r ) ) { return ''; }
		return '<form method="post" class="vwvs-library-form" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwvs_library"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="key" value="' . esc_attr( $key ) . '"><input type="hidden" name="nonce" value="' . esc_attr( self::nonce() ) . '"><input type="hidden" name="generation" value="' . esc_attr( $r['record']['generation'] ) . '"><input type="hidden" name="return_url" value="' . esc_url( self::return_url() ) . '">';
	}
	public static function button( $key ) {
		if ( ! self::actor() || ! self::valid_key( $key ) ) { return ''; } $r = self::load(); if ( is_wp_error( $r ) ) { return ''; } $saved = isset( $r['record']['list'][ $key ] ); if ( ! $saved && ! OTT_Catalog::features()['watchlist'] ) { return ''; }
		return self::form( $saved ? 'remove' : 'add', $key ) . '<button type="submit" class="ui tiny basic button"><i class="' . ( $saved ? 'bookmark' : 'bookmark outline' ) . ' icon" aria-hidden="true"></i>' . esc_html( str_starts_with( $key, 'series:' ) ? ( $saved ? __( 'Remove series from watchlist', 'video-share-vod' ) : __( 'Add series to watchlist', 'video-share-vod' ) ) : ( $saved ? __( 'Remove video from watchlist', 'video-share-vod' ) : __( 'Add video to watchlist', 'video-share-vod' ) ) ) . '</button></form>';
	}
	public static function library() {
		if ( is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return ''; }
		if ( ! self::actor() ) { return '<p><a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Sign in to use your private watchlist and watch history.', 'video-share-vod' ) . '</a></p>'; }
		if ( headers_sent() && ! defined( 'DONOTCACHEPAGE' ) ) { return ''; } OTT_Catalog::private_headers(); OTT_Catalog::assets(); $loaded = self::load(); if ( is_wp_error( $loaded ) ) { return '<p>' . esc_html( $loaded->get_error_message() ) . '</p>'; } $r = $loaded['record'];
		$html = '<section class="vwvs-ott vwvs-personal-library"><h2>' . esc_html__( 'My watchlist and history', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Save videos and series for later. History is optional and private to your account on this site. Saving a title does not buy access.', 'video-share-vod' ) . '</p>';
		if ( OTT_Catalog::features()['history'] || $r['enabled'] ) { $html .= self::form( 'preference' ) . '<input type="hidden" name="enabled" value="' . ( $r['enabled'] ? '0' : '1' ) . '"><button class="ui button" type="submit">' . esc_html( $r['enabled'] ? __( 'Stop remembering and clear history', 'video-share-vod' ) : __( 'Remember my watch history', 'video-share-vod' ) ) . '</button></form>'; }
		$html .= self::form( 'clear' ) . '<button class="ui basic button" type="submit">' . esc_html__( 'Clear watch history', 'video-share-vod' ) . '</button></form>';
		foreach ( array( 'list' => __( 'My watchlist', 'video-share-vod' ), 'history' => __( 'Watch history', 'video-share-vod' ) ) as $kind => $label ) {
			$html .= '<h3>' . esc_html( $label ) . '</h3><div class="vwvs-ott-grid">'; $count = 0;
			foreach ( array_reverse( $r[ $kind ], true ) as $key => $row ) { $item = OTT_Catalog::item( $key ); if ( $item ) { ++$count; $html .= OTT_Catalog::card( $item, true, 'history' === $kind ? wp_date( get_option( 'date_format' ), $row['updated'] ) : '' ); } elseif ( 'list' === $kind ) { ++$count; $html .= '<article class="vwvs-ott-card"><p>' . esc_html__( 'A saved title is currently unavailable.', 'video-share-vod' ) . '</p>' . self::button( $key ) . '</article>'; } }
			$html .= $count ? '' : '<p>' . esc_html__( 'No available titles in this list yet.', 'video-share-vod' ) . '</p>'; $html .= '</div>';
		}
		return $html . '<p class="description">' . esc_html__( 'Each list retains up to 100 titles. History records supported full native video playback after a qualified play, and can contribute to approximate seven-day trending. Clearing history can make a later replay count again. Personal suggestions use only currently available saved titles. MicroPayments bookmarks and Short Drama resume positions have their own controls.', 'video-share-vod' ) . '</p></section>';
	}
	public static function player( $html, $id, $player, $options ) {
		if ( ! self::actor() || ! is_string( $html ) || ! in_array( $player, array( 'html5', 'html5-mobile', 'video-js' ), true ) || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return $html; }
		$f = OTT_Catalog::features(); if ( ! $f['watchlist'] && ! $f['history'] ) { return $html; }
		if ( headers_sent() && ! defined( 'DONOTCACHEPAGE' ) ) { return $html; } OTT_Catalog::private_headers(); $post = OTT_Catalog::video( (int) $id ); $r = self::load(); if ( ! $post || is_wp_error( $r ) ) { return $html; }
		$html .= $f['watchlist'] ? self::button( 'video:' . $id ) : '';
		if ( ! $f['history'] || ! $r['record']['enabled'] ) { return $html; } $media = Reader_Media::descriptor( null, $post ); if ( ! $media ) { return $html; }
		$file = dirname( __DIR__ ) . '/video-share-vod.php'; wp_enqueue_script( 'vwvs-ott-history', plugins_url( 'interface/ott-history.js', $file ), array(), '3.14.0', true ); $issued = time();
		return '<div class="vwvs-ott-player" data-vwvs-player="' . esc_attr( wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => self::nonce(), 'key' => 'video:' . $id, 'generation' => $r['record']['generation'], 'media' => $media['key'], 'issued' => (string) $issued, 'threshold' => min( 15, max( 1, $media['duration'] * 0.75 ) ), 'proof' => self::proof( (int) $id, $issued, $media['key'], $r['record']['generation'] ) ) ) ) . '">' . $html . '</div>';
	}
	public static function ajax() {
		nocache_headers();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Service verifies cookie actor, site nonce, generation and access.
		$r = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ? self::request( wp_unslash( $_POST ) ) : self::error(); if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'message' => $r->get_error_message() ), 400 ); } wp_send_json_success( array( 'saved' => true ) );
	}
	public static function handle() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Service validates deliberately unslashed form fields.
		$f = wp_unslash( $_POST ); $r = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ? self::request( $f ) : self::error(); if ( is_wp_error( $r ) ) { wp_die( esc_html( $r->get_error_message() ), '', array( 'response' => 400 ) ); }
		$target = is_string( $f['return_url'] ?? null ) ? wp_validate_redirect( $f['return_url'], home_url( '/' ) ) : home_url( '/' ); wp_safe_redirect( $target ); exit;
	}
	public static function exporter( $e ) { $e['vwvs-ott-library'] = array( 'exporter_friendly_name' => __( 'Video watchlist and history', 'video-share-vod' ), 'callback' => array( __CLASS__, 'export' ) ); return $e; }
	public static function eraser( $e ) { $e['vwvs-ott-library'] = array( 'eraser_friendly_name' => __( 'Video watchlist and history', 'video-share-vod' ), 'callback' => array( __CLASS__, 'erase' ) ); return $e; }
	public static function export( $email, $page = 1 ) {
		$u = get_user_by( 'email', $email ); $r = $u ? self::load( $u->ID ) : null; $data = array();
		if ( 1 === (int) $page && $r && ! is_wp_error( $r ) && $r['raw'] ) { $data[] = array( 'group_id' => 'vwvs-ott-library', 'group_label' => __( 'Video watchlist and history', 'video-share-vod' ), 'item_id' => 'vwvs-library-' . get_current_blog_id(), 'data' => array( array( 'name' => __( 'Site library record', 'video-share-vod' ), 'value' => wp_json_encode( $r['record'] ) ) ) ); }
		return array( 'data' => $data, 'done' => true );
	}
	public static function erase( $email, $page = 1 ) {
		$u = get_user_by( 'email', $email ); $ok = true; $removed = false;
		if ( $u ) {
			$result = self::locked( $u->ID, static function() use ( $u ) {
				$r = self::load( $u->ID ); if ( is_wp_error( $r ) ) { return $r; } if ( ! $r['raw'] ) { return false; }
				$record = array( 'v' => 1, 'enabled' => false, 'generation' => wp_generate_uuid4(), 'list' => array(), 'history' => array() );
				return self::store( $r, $record, $u->ID ) ? true : self::error();
			} ); $ok = ! is_wp_error( $result ); $removed = true === $result;
		}
		return array( 'items_removed' => $removed, 'items_retained' => ! $ok, 'messages' => $ok ? array() : array( __( 'The site library needs administrator review before erasure can finish.', 'video-share-vod' ) ), 'done' => true );
	}
	public static function privacy() { if ( function_exists( 'wp_add_privacy_policy_content' ) ) { wp_add_privacy_policy_content( 'Video Share VOD', '<p>' . esc_html__( 'Optional watchlists and opt-in watch history are stored privately per account and site, up to 100 entries each. History can contribute to approximate aggregate seven-day play counts; it is not sent to a third-party recommendation service. Viewers can clear history or disable it, and WordPress privacy tools export or erase the account library. Aggregate counts are not a personal viewing record. Separate playback or payment providers have their own controls and policies.', 'video-share-vod' ) . '</p>' ); } }
}
OTT_Library::boot();
