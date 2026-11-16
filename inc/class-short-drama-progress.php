<?php
/** Opt-in account playback memory. Never a purchase, entitlement or verified-view record. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama_Progress {
	const LIMIT = 50;
	public static function boot() {
		add_action( 'wp_ajax_vwvs_drama_progress', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_vwvs_drama_progress', array( __CLASS__, 'handle' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
	}
	public static function actor() { return is_user_logged_in() && current_user_can( 'read' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
	private static function key() { return '_vwvs_drama_progress_s' . get_current_blog_id(); }
	private static function nonce() { return 'vwvs_drama_progress_' . get_current_blog_id() . '_' . get_current_user_id(); }
	private static function defaults() { return array( 'v' => 1, 'enabled' => false, 'generation' => '', 'items' => array() ); }
	private static function error( $kind = 'input' ) {
		$text = array( 'permission' => __( 'Sign in and reload this page before changing watch progress.', 'video-share-vod' ), 'input' => __( 'Choose a valid watch-progress action.', 'video-share-vod' ), 'stale' => __( 'Watch-progress preferences changed. Reload this page before saving.', 'video-share-vod' ), 'media' => __( 'Playback or access changed. Reload the episode before saving progress.', 'video-share-vod' ), 'storage' => __( 'Watch progress could not be saved. Try again shortly.', 'video-share-vod' ) );
		return new \WP_Error( 'vwvs_drama_progress_' . $kind, $text[ $kind ] );
	}
	/** Read exact JSON bytes without PHP deserialization; duplicate/malformed rows fail closed. */
	private static function load( $user ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh exact current-site/user state witnesses atomic writes and privacy changes.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id,meta_value FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key=%s LIMIT 2", $user, self::key() ), ARRAY_A );
		if ( $wpdb->last_error || ! is_array( $rows ) || count( $rows ) > 1 ) { return self::error( 'storage' ); }
		if ( ! $rows ) { return array( 'id' => 0, 'raw' => '', 'record' => self::defaults() ); }
		$raw = $rows[0]['meta_value']; $r = is_string( $raw ) && strlen( $raw ) <= 32768 ? json_decode( $raw, true, 8 ) : null;
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || ! is_bool( $r['enabled'] ?? null ) || ! is_string( $r['generation'] ?? null ) || ! wp_is_uuid( $r['generation'] ) || ! is_array( $r['items'] ?? null ) || count( $r['items'] ) > self::LIMIT || ( ! $r['enabled'] && $r['items'] ) ) { return self::error( 'storage' ); }
		foreach ( $r['items'] as $series => $item ) {
			if ( ! Short_Drama::id( $series ) || ! is_array( $item ) || ! is_int( $item['episode'] ?? null ) || ! Short_Drama::id( $item['episode'] ) || ! is_string( $item['media_key'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $item['media_key'] ) || ! is_numeric( $item['position'] ?? null ) || ! is_finite( (float) $item['position'] ) || $item['position'] < 0 || $item['position'] > 604800 || ! is_bool( $item['completed'] ?? null ) || ! is_int( $item['updated'] ?? null ) ) { return self::error( 'storage' ); }
		}
		return array( 'id' => (int) $rows[0]['umeta_id'], 'raw' => $raw, 'record' => $r );
	}
	private static function store( $user, $before, $record ) {
		global $wpdb; $json = wp_json_encode( $record );
		if ( ! is_string( $json ) || strlen( $json ) > 32768 ) { return false; }
		if ( $before['raw'] === $json ) { return true; }
		if ( ! $before['id'] ) { $ok = add_user_meta( $user, self::key(), wp_slash( $json ), true ); }
		else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact row/user/site/bytes compare-and-swap; never overwrite concurrent progress or erasure.
			$ok = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->usermeta} SET meta_value=%s WHERE umeta_id=%d AND user_id=%d AND meta_key=%s AND BINARY meta_value=BINARY %s", $json, $before['id'], $user, self::key(), $before['raw'] ) );
		}
		wp_cache_delete( $user, 'user_meta' );
		$after = self::load( $user );
		return $ok && ! is_wp_error( $after ) && $after['raw'] === $json;
	}
	/** Bounded per-owner lock; exact state CAS also protects workers outliving an expired lock. */
	private static function change( $user, $callback ) {
		global $wpdb; $key = 'vwvs_drama_lock_s' . get_current_blog_id() . '_u' . $user; $old = get_option( $key );
		if ( is_array( $old ) && is_int( $old['expires'] ?? null ) && $old['expires'] < time() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove only the exact expired lock, never a replacement worker's lock.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s", $key, maybe_serialize( $old ) ) );
			wp_cache_delete( $key, 'options' ); wp_cache_delete( 'alloptions', 'options' );
		}
		$lock = array( 'token' => wp_generate_uuid4(), 'expires' => time() + 60 );
		if ( ! add_option( $key, $lock, '', false ) ) { return self::error( 'storage' ); }
		try {
			$before = self::load( $user ); if ( is_wp_error( $before ) ) { return $before; }
			$record = $callback( $before['record'] ); if ( is_wp_error( $record ) ) { return $record; }
			return self::store( $user, $before, $record ) ? $record : self::error( 'storage' );
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact release cannot delete a replacement lock.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s", $key, maybe_serialize( $lock ) ) );
			wp_cache_delete( $key, 'options' ); wp_cache_delete( 'alloptions', 'options' );
		}
	}
	public static function media( $series, $episode ) {
		$post = Short_Drama::allowed_episode( $series, $episode );
		return $post ? Reader_Media::descriptor( null, $post ) : null;
	}
	public static function state( $series, $episode ) {
		if ( ! self::actor() ) { return self::error( 'permission' ); }
		$loaded = self::load( get_current_user_id() ); if ( is_wp_error( $loaded ) ) { return $loaded; }
		$r = $loaded['record']; $media = self::media( $series, $episode ); $item = $r['items'][ $series ] ?? null;
		$state = array( 'actor_id' => get_current_user_id(), 'site_id' => get_current_blog_id(), 'enabled' => $r['enabled'], 'generation' => $r['generation'], 'media' => $media, 'progress' => null );
		if ( $r['enabled'] && $media && is_array( $item ) && $item['episode'] === $episode && $item['media_key'] === $media['key'] && $item['position'] <= $media['duration'] ) { $state['progress'] = array_intersect_key( $item, array_flip( array( 'position', 'completed', 'updated' ) ) ); }
		return $state;
	}
	public static function resume_episode( $series ) {
		if ( ! self::actor() ) { return 0; }
		$loaded = self::load( get_current_user_id() ); if ( is_wp_error( $loaded ) || ! $loaded['record']['enabled'] ) { return 0; }
		$item = $loaded['record']['items'][ $series ] ?? null;
		if ( ! $item ) { return 0; }
		$media = self::media( $series, $item['episode'] );
		return $media && $media['key'] === $item['media_key'] && $item['position'] <= $media['duration'] ? $item['episode'] : 0;
	}
	/** Unslashed form values. The cookie actor is the only writable owner. */
	public static function request( $fields ) {
		if ( ! self::actor() || ! is_array( $fields ) || ! is_string( $fields['nonce'] ?? null ) || ! wp_verify_nonce( $fields['nonce'], self::nonce() ) ) { return self::error( 'permission' ); }
		$allowed = array( 'action', 'nonce', 'op', 'series', 'episode', 'generation', 'media_key', 'position', 'enabled', 'return_url', '_wp_http_referer' );
		if ( array_diff( array_keys( $fields ), $allowed ) ) { return self::error(); }
		$op = $fields['op'] ?? null; $series = Short_Drama::id( $fields['series'] ?? null ); $episode = Short_Drama::id( $fields['episode'] ?? null );
		if ( ! is_string( $op ) || ! in_array( $op, array( 'state', 'preference', 'progress', 'reset' ), true ) || ! $series || ! $episode ) { return self::error(); }
		if ( 'state' === $op ) { return self::state( $series, $episode ); }
		$generation = $fields['generation'] ?? null;
		if ( ! is_string( $generation ) || ( '' !== $generation && ! wp_is_uuid( $generation ) ) ) { return self::error(); }
		$result = self::change( get_current_user_id(), static function ( $r ) use ( $fields, $op, $series, $episode, $generation ) {
			if ( ! hash_equals( $r['generation'], $generation ) ) { return self::error( 'stale' ); }
			if ( 'preference' === $op ) {
				if ( ! in_array( $fields['enabled'] ?? null, array( '0', '1' ), true ) ) { return self::error(); }
				$r['enabled'] = '1' === $fields['enabled']; $r['generation'] = wp_generate_uuid4();
				if ( ! $r['enabled'] ) { $r['items'] = array(); }
				return $r;
			}
			if ( 'reset' === $op ) { unset( $r['items'][ $series ] ); $r['generation'] = wp_generate_uuid4(); return $r; }
			$position = $fields['position'] ?? null; $media = self::media( $series, $episode );
			if ( ! $r['enabled'] || ! $media || ! is_string( $fields['media_key'] ?? null ) || ! hash_equals( $media['key'], $fields['media_key'] ) || ! is_string( $position ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,3})?$/D', $position ) || (float) $position > $media['duration'] ) { return self::error( 'media' ); }
			unset( $r['items'][ $series ] );
			$r['items'][ $series ] = array( 'episode' => $episode, 'media_key' => $media['key'], 'position' => (float) $position, 'completed' => (float) $position >= max( $media['duration'] * 0.95, $media['duration'] - 1 ), 'updated' => time() );
			// Recent series are retained; no unbounded viewing-history collection.
			while ( count( $r['items'] ) > self::LIMIT ) { unset( $r['items'][ array_key_first( $r['items'] ) ] ); }
			return $r;
		} );
		return is_wp_error( $result ) ? $result : self::state( $series, $episode );
	}
	public static function ajax() {
		nocache_headers();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fixed HTTP method comparison; no request value is rendered or stored.
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_send_json_error( array( 'message' => __( 'Use the watch-progress controls.', 'video-share-vod' ) ), 405 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- request() validates the current actor/site nonce and generation before any change.
		$r = self::request( wp_unslash( $_POST ) );
		if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'message' => $r->get_error_message() ), 'vwvs_drama_progress_permission' === $r->get_error_code() ? 403 : 400 ); }
		wp_send_json_success( $r );
	}
	public static function handle() {
		nocache_headers();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fixed HTTP method comparison; no request value is rendered or stored.
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Use the watch-progress controls.', 'video-share-vod' ), '', array( 'response' => 405 ) ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- request() verifies the owner/site nonce and generation; redirect has no mutation authority.
		$fields = wp_unslash( $_POST ); $result = self::request( $fields );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) ); }
		$return = is_string( $fields['return_url'] ?? null ) ? esc_url_raw( $fields['return_url'] ) : '';
		wp_safe_redirect( wp_validate_redirect( $return, home_url( '/' ) ) ); exit;
	}
	public static function controls( $series, $episode ) {
		if ( ! self::actor() ) { return '<p class="vwvs-drama-progress-login"><a href="' . esc_url( wp_login_url( Short_Drama::link( $series, $episode ) ) ) . '">' . esc_html__( 'Sign in to remember watch progress', 'video-share-vod' ) . '</a></p>'; }
		$s = self::state( $series, $episode ); if ( is_wp_error( $s ) ) { return '<p>' . esc_html( $s->get_error_message() ) . '</p>'; }
		$config = array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( self::nonce() ), 'actor' => get_current_user_id(), 'site' => get_current_blog_id() );
		$html = '<section class="vwvs-drama-progress" data-vwvs-progress="' . esc_attr( wp_json_encode( $config ) ) . '"><h3>' . esc_html__( 'Your watch progress', 'video-share-vod' ) . '</h3><p>' . esc_html__( 'Optional: remember your episode and playback position on your account on this site. Stopping clears remembered positions. Nothing is stored for guests.', 'video-share-vod' ) . '</p>';
		foreach ( array( 'preference', 'reset' ) as $op ) {
			$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-progress-op="' . esc_attr( $op ) . '"><input type="hidden" name="action" value="vwvs_drama_progress"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="series" value="' . esc_attr( $series ) . '"><input type="hidden" name="episode" value="' . esc_attr( $episode ) . '"><input type="hidden" name="generation" value="' . esc_attr( $s['generation'] ) . '"><input type="hidden" name="return_url" value="' . esc_url( Short_Drama::link( $series, $episode ) ) . '">' . wp_nonce_field( self::nonce(), 'nonce', true, false );
			if ( 'preference' === $op ) { $html .= '<input type="hidden" name="enabled" value="' . esc_attr( $s['enabled'] ? '0' : '1' ) . '">'; }
			$html .= '<button type="submit" class="vwvs-drama-progress-button">' . esc_html( 'reset' === $op ? __( 'Start this series over', 'video-share-vod' ) : ( $s['enabled'] ? __( 'Stop remembering and clear progress', 'video-share-vod' ) : __( 'Remember my watch progress', 'video-share-vod' ) ) ) . '</button></form>';
		}
		return $html . '<button type="button" class="vwvs-drama-resume" hidden></button><p class="vwvs-drama-progress-feedback" role="status" aria-live="polite"></p></section>';
	}
	public static function exporter( $items ) { $items['vwvs-short-drama'] = array( 'exporter_friendly_name' => __( 'Short Drama watch progress', 'video-share-vod' ), 'callback' => array( __CLASS__, 'export_data' ) ); return $items; }
	public static function eraser( $items ) { $items['vwvs-short-drama'] = array( 'eraser_friendly_name' => __( 'Short Drama watch progress', 'video-share-vod' ), 'callback' => array( __CLASS__, 'erase_data' ) ); return $items; }
	public static function export_data( $email, $page = 1 ) {
		$user = is_string( $email ) && is_email( $email ) ? get_user_by( 'email', $email ) : null; $data = array();
		if ( $user && 1 === (int) $page ) {
			$loaded = self::load( $user->ID );
			if ( is_wp_error( $loaded ) ) { return $loaded; }
			if ( ! is_wp_error( $loaded ) && $loaded['id'] ) {
				$r = $loaded['record'];
				$data[] = array( 'group_id' => 'vwvs-short-drama', 'group_label' => __( 'Short Drama watch progress', 'video-share-vod' ), 'item_id' => 'vwvs-preference-' . get_current_blog_id(), 'data' => array( array( 'name' => __( 'Remember watch progress', 'video-share-vod' ), 'value' => $r['enabled'] ? __( 'Enabled', 'video-share-vod' ) : __( 'Disabled', 'video-share-vod' ) ) ) );
				foreach ( $r['items'] as $series => $item ) {
					$values = array( __( 'Series ID', 'video-share-vod' ) => $series, __( 'Episode ID', 'video-share-vod' ) => $item['episode'], __( 'Position in seconds', 'video-share-vod' ) => $item['position'], __( 'Completion', 'video-share-vod' ) => $item['completed'] ? __( 'Completed', 'video-share-vod' ) : __( 'In progress', 'video-share-vod' ), __( 'Last updated', 'video-share-vod' ) => gmdate( 'c', $item['updated'] ) );
					$data[] = array( 'group_id' => 'vwvs-short-drama', 'group_label' => __( 'Short Drama watch progress', 'video-share-vod' ), 'item_id' => 'vwvs-series-' . get_current_blog_id() . '-' . $series, 'data' => array_map( static function ( $name, $value ) { return array( 'name' => $name, 'value' => (string) $value ); }, array_keys( $values ), array_values( $values ) ) );
				}
			}
		}
		return array( 'data' => $data, 'done' => true );
	}
	public static function erase_data( $email, $page = 1 ) {
		$user = is_string( $email ) && is_email( $email ) ? get_user_by( 'email', $email ) : null;
		$out = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
		if ( ! $user || 1 !== (int) $page ) { return $out; }
		$before = self::load( $user->ID );
		if ( ! is_wp_error( $before ) && ! $before['id'] ) { return $out; }
		$r = self::change( $user->ID, static function () { $r = self::defaults(); $r['generation'] = wp_generate_uuid4(); return $r; } );
		if ( is_wp_error( $r ) ) { $out['items_retained'] = true; $out['messages'][] = $r->get_error_message(); return $out; }
		$out['items_removed'] = true; $out['items_retained'] = true;
		$out['messages'][] = __( 'Watch positions were removed. A disabled preference is retained so older open pages cannot restore them.', 'video-share-vod' );
		return $out;
	}
	public static function privacy_policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) { wp_add_privacy_policy_content( 'Video Share VOD — Short Drama', '<p>' . esc_html__( 'Short Drama watch progress is off until a signed-in viewer enables it. This site then stores the last episode, playback position, completion state and update time for up to 50 recent series on that account. Guests are not tracked and no watch progress is sent to an external service. Stopping remembering or a personal-data erasure clears watch positions and retains a disabled preference to reject older requests. Progress can be exported with the WordPress personal-data tools. It does not change purchases, memberships, access or media.', 'video-share-vod' ) . '</p>' ); }
	}
}
Short_Drama_Progress::boot();
