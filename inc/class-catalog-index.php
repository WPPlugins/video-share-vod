<?php
/** Derived per-site discovery data. Native objects and current access always win. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Catalog_Index {

	const SCHEMA = 'vwvs_catalog_index_schema_v1';
	const STATE = 'vwvs_catalog_index_state_v1';
	const BATCH = 64;
	const SCAN = 512;
	private static $ready = array();

	public static function boot() {
		add_action( 'vwvs_catalog_index_tick_v1', array( __CLASS__, 'tick' ) );
		add_action( 'vwvs_catalog_index_object_v1', array( __CLASS__, 'retry_object' ) );
		add_action( 'save_post', array( __CLASS__, 'post_changed' ), 40 );
		add_action( 'deleted_post', array( __CLASS__, 'post_changed' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) { add_action( $hook, array( __CLASS__, 'post_meta' ), 40, 3 ); }
		foreach ( array( 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $hook ) { add_action( $hook, array( __CLASS__, 'term_meta' ), 40, 3 ); }
		add_action( 'edited_term', array( __CLASS__, 'term_changed' ), 40, 3 );
		add_action( 'delete_term', array( __CLASS__, 'term_changed' ), 40, 3 );
		add_action( 'set_object_terms', array( __CLASS__, 'terms_changed' ), 40, 4 );
	}

	/** Fixed plugin-owned suffixes only; never accepts a request identifier. */
	public static function table( $name ) {
		global $wpdb;
		$names = array( 'items' => 'items', 'tokens' => 'tokens', 'members' => 'members', 'plays' => 'plays' );
		return isset( $names[ $name ] ) ? $wpdb->prefix . 'vwvs_catalog_' . $names[ $name ] . '_v1' : '';
	}

	public static function scope() {
		return substr( hash( 'sha256', wp_json_encode( array( get_current_blog_id(), OTT_Catalog::options()['custom_post'] ?? 'video', Short_Drama::taxonomy() ) ) ), 0, 32 );
	}

	private static function installed() { return '1' === (string) get_option( self::SCHEMA, '' ); }

	public static function ensure() {
		global $wpdb;
		$blog = get_current_blog_id();
		if ( self::installed() ) { return true; }
		if ( isset( self::$ready[ $blog ] ) ) { return self::$ready[ $blog ]; }
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();
		$items = self::table( 'items' ); $tokens = self::table( 'tokens' ); $members = self::table( 'members' ); $plays = self::table( 'plays' );
		dbDelta( "CREATE TABLE $items (
scope char(32) NOT NULL,
object_key varchar(32) NOT NULL,
cursor_key char(64) NOT NULL,
kind varchar(6) NOT NULL,
object_id bigint(20) unsigned NOT NULL,
content_type varchar(16) NOT NULL,
age smallint NOT NULL,
title text NOT NULL,
recent bigint(20) unsigned NOT NULL,
PRIMARY KEY  (scope,object_key),
UNIQUE KEY cursor_lookup (scope,cursor_key),
KEY recent_browse (scope,recent,object_key),
KEY type_browse (scope,content_type,age,recent)
) $collate;" );
		dbDelta( "CREATE TABLE $tokens (
scope char(32) NOT NULL,
object_key varchar(32) NOT NULL,
token varchar(80) NOT NULL,
PRIMARY KEY  (scope,object_key,token),
KEY token_browse (scope,token,object_key)
) $collate;" );
		dbDelta( "CREATE TABLE $members (
scope char(32) NOT NULL,
object_key varchar(32) NOT NULL,
video_id bigint(20) unsigned NOT NULL,
PRIMARY KEY  (scope,object_key,video_id),
KEY video_lookup (scope,video_id,object_key)
) $collate;" );
		dbDelta( "CREATE TABLE $plays (
scope char(32) NOT NULL,
video_id bigint(20) unsigned NOT NULL,
day bigint(20) unsigned NOT NULL,
plays bigint(20) unsigned NOT NULL,
PRIMARY KEY  (scope,video_id,day),
KEY day_browse (scope,day,video_id)
) $collate;" );
		$ok = true;
		foreach ( array( $items, $tokens, $members, $plays ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Verify only fixed plugin-owned derived tables after dbDelta.
			$ok = $ok && $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		}
		self::$ready[ $blog ] = $ok;
		if ( $ok ) { update_option( self::SCHEMA, '1', false ); }
		return $ok;
	}

	public static function state() {
		$r = get_option( self::STATE, array() );
		return is_array( $r ) && self::scope() === ( $r['scope'] ?? '' ) && in_array( $r['phase'] ?? '', array( 'posts', 'series', 'ready' ), true ) ? $r : array( 'scope' => self::scope(), 'phase' => 'posts', 'after' => 0 );
	}

	private static function schedule() {
		if ( ! wp_next_scheduled( 'vwvs_catalog_index_tick_v1' ) ) { wp_schedule_single_event( time() + 10, 'vwvs_catalog_index_tick_v1' ); }
	}

	/** Called only by the capability/nonce-protected native administrator repair form. */
	public static function rebuild() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) || ! self::ensure() ) { return false; }
		$lock = 'vwvs-catalog-build:' . self::scope();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Same connection-owned lock as bounded backfill.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $lock ) ) ) { return false; }
		try {
			update_option( self::STATE, array( 'scope' => self::scope(), 'phase' => 'posts', 'after' => 0 ), false );
			$ok = true;
			foreach ( array( 'items', 'tokens', 'members', 'plays' ) as $name ) { $ok = false !== $wpdb->delete( self::table( $name ), array( 'scope' => self::scope() ), array( '%s' ) ) && $ok; }
			self::schedule();
			return $ok;
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only this connection's exact derived-index lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	/** One bounded backfill batch; no original content or account data is changed. */
	public static function tick() {
		global $wpdb;
		if ( ! self::ensure() ) { return false; }
		if ( 'ready' === self::state()['phase'] ) { return true; }
		$lock = 'vwvs-catalog-build:' . self::scope();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Connection-owned lock serializes this site's derived backfill cursor.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $lock ) ) ) { self::schedule(); return false; }
		try {
			$s = self::state();
			if ( 'ready' === $s['phase'] ) { return true; }
			$after = max( 0, (int) ( $s['after'] ?? 0 ) );
			if ( 'posts' === $s['phase'] ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Native primary-key walk; fixed post type, bounded batch, no unbounded metadata scan.
				$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type=%s AND ID>%d ORDER BY ID ASC LIMIT %d', $wpdb->posts, OTT_Catalog::options()['custom_post'] ?? 'video', $after, self::BATCH ) );
				if ( $ids ) { _prime_post_caches( array_map( 'intval', $ids ), true, true ); }
				foreach ( $ids as $id ) { if ( ! self::sync_video( (int) $id ) ) { self::schedule(); return false; } $s['after'] = (int) $id; }
				if ( count( $ids ) < self::BATCH ) { $s['phase'] = 'series'; $s['after'] = 0; }
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Indexed native taxonomy/term-id walk; source records are validated separately.
				$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT term_id FROM %i WHERE taxonomy=%s AND term_id>%d ORDER BY term_id ASC LIMIT %d', $wpdb->term_taxonomy, Short_Drama::taxonomy(), $after, self::BATCH ) );
				foreach ( $ids as $id ) { if ( ! self::sync_series( (int) $id ) ) { self::schedule(); return false; } $s['after'] = (int) $id; }
				if ( count( $ids ) < self::BATCH ) { $s['phase'] = 'ready'; $s['after'] = 0; }
			}
			update_option( self::STATE, $s, false );
			if ( 'ready' !== $s['phase'] ) { self::schedule(); }
			return 'ready' === $s['phase'];
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only this connection's exact derived-index lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function remove( $key ) {
		global $wpdb; $scope = self::scope(); $ok = true;
		foreach ( array( 'items', 'tokens', 'members' ) as $name ) { $ok = false !== $wpdb->delete( self::table( $name ), array( 'scope' => $scope, 'object_key' => $key ), array( '%s', '%s' ) ) && $ok; }
		return $ok;
	}

	private static function put( $key, $kind, $id, $title, $recent, $meta, $tokens, $members ) {
		global $wpdb; $scope = self::scope();
		$tokens = array_values( array_unique( array_filter( $tokens, static function( $v ) { return is_string( $v ) && (bool) preg_match( '/^(?:term:[0-9]+|genre:[a-z_]+)$/D', $v ) && strlen( $v ) <= 80; } ) ) ); sort( $tokens );
		$members = array_values( array_unique( array_map( 'intval', $members ) ) ); sort( $members );
		$cursor = hash_hmac( 'sha256', wp_json_encode( array( $scope, $key, $title, $recent, $meta['type'], $meta['age'], $tokens, $members ) ), wp_salt( 'auth' ) );
		// No transaction: derived maintenance must never commit a caller's native commerce transaction.
		$ok = false !== $wpdb->delete( self::table( 'tokens' ), array( 'scope' => $scope, 'object_key' => $key ), array( '%s', '%s' ) );
		$ok = false !== $wpdb->delete( self::table( 'members' ), array( 'scope' => $scope, 'object_key' => $key ), array( '%s', '%s' ) ) && $ok;
		foreach ( $tokens as $token ) { $ok = false !== $wpdb->insert( self::table( 'tokens' ), array( 'scope' => $scope, 'object_key' => $key, 'token' => $token ), array( '%s', '%s', '%s' ) ) && $ok; }
		foreach ( $members as $member ) { $ok = false !== $wpdb->insert( self::table( 'members' ), array( 'scope' => $scope, 'object_key' => $key, 'video_id' => $member ), array( '%s', '%s', '%d' ) ) && $ok; }
		if ( $ok ) { $ok = false !== $wpdb->replace( self::table( 'items' ), array( 'scope' => $scope, 'object_key' => $key, 'cursor_key' => $cursor, 'kind' => $kind, 'object_id' => $id, 'content_type' => $meta['type'], 'age' => 'unrated' === $meta['age'] ? -1 : (int) $meta['age'], 'title' => $title, 'recent' => max( 0, (int) $recent ) ), array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%d' ) ); }
		if ( ! $ok ) { self::remove( $key ); }
		return $ok;
	}

	private static function locked( $key, $callback ) {
		global $wpdb; $lock = 'vwvs-index:' . substr( hash( 'sha256', self::scope() . ':' . $key ), 0, 52 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Per-object derived projection lock; never commits a native transaction.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $lock ) ) ) {
			if ( ! wp_next_scheduled( 'vwvs_catalog_index_object_v1', array( $key ) ) ) { wp_schedule_single_event( time() + 5, 'vwvs_catalog_index_object_v1', array( $key ) ); }
			return false;
		}
		try { return $callback(); } finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only the current connection's exact derived lock.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}
	public static function retry_object( $key ) {
		if ( ! self::installed() || ! is_string( $key ) || ! preg_match( '/^(video|series|plays):([1-9][0-9]{0,9})$/D', $key, $m ) ) { return; }
		if ( 'series' === $m[1] ) { self::sync_series( (int) $m[2] ); }
		elseif ( 'plays' === $m[1] ) { self::sync_plays( (int) $m[2] ); }
		else { self::sync_video( (int) $m[2] ); }
	}
	public static function sync_video( $id ) { return self::locked( 'video:' . $id, static function() use ( $id ) { return self::video_projection( $id ); } ); }
	private static function video_projection( $id ) {
		global $wpdb;
		$p = get_post( $id ); $m = OTT_Catalog::metadata( $id );
		if ( ! $p || $p->post_type !== ( OTT_Catalog::options()['custom_post'] ?? 'video' ) || 'publish' !== $p->post_status || $p->post_password || ! $m ) {
			$wpdb->delete( self::table( 'plays' ), array( 'scope' => self::scope(), 'video_id' => $id ), array( '%s', '%d' ) );
			return self::remove( 'video:' . $id );
		}
		$terms = wp_get_object_terms( $id, array_values( array_intersect( array( 'post_tag', 'category' ), get_object_taxonomies( $p->post_type ) ) ), array( 'fields' => 'tt_ids' ) );
		$tokens = array_merge( array_map( static function( $t ) { return 'term:' . $t; }, is_array( $terms ) ? $terms : array() ), array_map( static function( $g ) { return 'genre:' . $g; }, $m['genres'] ) );
		return self::put( 'video:' . $id, 'video', $id, $p->post_title, get_post_time( 'U', true, $p ), $m, $tokens, array( $id ) ) && self::sync_plays( $id );
	}

	public static function sync_series( $id ) { return self::locked( 'series:' . $id, static function() use ( $id ) { return self::series_projection( $id ); } ); }
	private static function series_projection( $id ) {
		$r = Short_Drama::record( $id ); $term = get_term( $id, Short_Drama::taxonomy() );
		if ( ! $r || ! $r['public'] || ! $term instanceof \WP_Term ) { return self::remove( 'series:' . $id ); }
		_prime_post_caches( $r['episodes'], true, true );
		$age = 0; $unrated = false; $recent = 0; $members = array();
		foreach ( $r['episodes'] as $episode ) {
			$p = get_post( $episode ); $m = OTT_Catalog::metadata( $episode );
			if ( $p && 'publish' === $p->post_status && ! $p->post_password ) { $recent = max( $recent, get_post_time( 'U', true, $p ) ); $members[] = $episode; }
			if ( ! $p || 'publish' !== $p->post_status || $p->post_password || ! $m || 'unrated' === $m['age'] ) { $unrated = true; } else { $age = max( $age, (int) $m['age'] ); }
		}
		if ( ! $members ) { return self::remove( 'series:' . $id ); }
		$meta = array( 'type' => 'series', 'age' => $unrated ? 'unrated' : (string) $age );
		return self::put( 'series:' . $id, 'series', $id, $term->name, $recent, $meta, array_map( static function( $g ) { return 'genre:' . $g; }, $r['genres'] ?? array() ), $members );
	}

	private static function sync_plays( $id ) { return self::locked( 'plays:' . $id, static function() use ( $id ) { return self::plays_projection( $id ); } ); }
	private static function plays_projection( $id ) {
		global $wpdb; $scope = self::scope(); $day = (int) floor( time() / DAY_IN_SECONDS );
		$ok = false !== $wpdb->delete( self::table( 'plays' ), array( 'scope' => $scope, 'video_id' => $id ), array( '%s', '%d' ) );
		$days = get_post_meta( $id, '_vwvs_recent_plays_v1', true );
		foreach ( is_array( $days ) ? $days : array() as $date => $count ) {
			if ( is_numeric( $date ) && $date > $day - 7 && $date <= $day && is_int( $count ) && $count > 0 ) { $ok = false !== $wpdb->insert( self::table( 'plays' ), array( 'scope' => $scope, 'video_id' => $id, 'day' => (int) $date, 'plays' => min( 1000000000, $count ) ), array( '%s', '%d', '%d', '%d' ) ) && $ok; }
		}
		return $ok;
	}

	public static function post_changed( $id ) {
		global $wpdb;
		if ( ! self::installed() || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) { return; }
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed indexed reverse lookup of derived series membership.
		$series = $wpdb->get_col( $wpdb->prepare( 'SELECT object_key FROM %i WHERE scope=%s AND video_id=%d', self::table( 'members' ), self::scope(), $id ) );
		if ( get_post_type( $id ) === ( OTT_Catalog::options()['custom_post'] ?? 'video' ) || in_array( 'video:' . $id, $series, true ) ) { self::sync_video( (int) $id ); }
		foreach ( $series as $key ) { if ( str_starts_with( $key, 'series:' ) ) { self::sync_series( (int) substr( $key, 7 ) ); } }
	}
	public static function post_meta( $mid, $id, $key ) {
		if ( ! self::installed() ) { return; }
		if ( OTT_Catalog::META === $key ) { self::post_changed( $id ); }
		elseif ( '_vwvs_recent_plays_v1' === $key && get_post_type( $id ) === ( OTT_Catalog::options()['custom_post'] ?? 'video' ) ) { self::sync_plays( (int) $id ); }
	}
	public static function term_meta( $mid, $id, $key ) { if ( self::installed() && Short_Drama::META === $key ) { self::sync_series( (int) $id ); } }
	public static function term_changed( $id, $tt, $taxonomy ) { if ( self::installed() && Short_Drama::taxonomy() === $taxonomy ) { self::sync_series( (int) $id ); } }
	public static function terms_changed( $id, $terms, $tt, $taxonomy ) { if ( in_array( $taxonomy, array( 'post_tag', 'category' ), true ) ) { self::post_changed( $id ); } }

	private static function profile( $filters ) {
		if ( 'suggested' !== $filters['sort'] ) { return array(); }
		$tokens = OTT_Library::suggestion_tokens(); arsort( $tokens );
		return array_slice( $tokens, 0, 128, true );
	}
	private static function context( $filters, $profile ) { return hash( 'sha256', wp_json_encode( array( self::scope(), get_current_user_id(), wp_get_session_token(), $filters, $profile ) ) ); }
	private static function cursor( $anchor, $direction, $context ) { return $anchor . '.' . hash_hmac( 'sha256', $direction . ':' . $anchor . ':' . $context, wp_salt( 'nonce' ) ); }

	/** Prepared SQL for public source candidates only. Its output is never rendered directly. */
	private static function sql( $filters, $profile ) {
		global $wpdb; $scope = self::scope(); $args = array(); $score = '0';
		if ( 'suggested' === $filters['sort'] && $profile ) {
			$case = array(); foreach ( $profile as $token => $weight ) { $case[] = 'WHEN t.token=%s THEN %d'; $args[] = $token; $args[] = $weight; }
			$score = '(SELECT COALESCE(SUM(CASE ' . implode( ' ', $case ) . ' ELSE 0 END),0) FROM %i t WHERE t.scope=i.scope AND t.object_key=i.object_key)'; $args[] = self::table( 'tokens' );
		} elseif ( 'trending' === $filters['sort'] ) {
			$score = '(SELECT COALESCE(SUM(p.plays),0) FROM %i m JOIN %i p ON p.scope=m.scope AND p.video_id=m.video_id WHERE m.scope=i.scope AND m.object_key=i.object_key AND p.day>%d AND p.day<=%d)';
			$day = (int) floor( time() / DAY_IN_SECONDS ); $args = array( self::table( 'members' ), self::table( 'plays' ), $day - 7, $day );
		}
		$args[] = self::table( 'items' ); $args[] = $scope;
		$where = array( 'i.scope=%s' );
		if ( $filters['kind'] ) { $where[] = 'i.content_type=%s'; $args[] = $filters['kind']; }
		if ( '' !== $filters['age'] ) { $where[] = 'unrated' === $filters['age'] ? 'i.age=-1' : 'i.age>=0 AND i.age<=%d'; if ( 'unrated' !== $filters['age'] ) { $args[] = (int) $filters['age']; } }
		if ( $filters['search'] ) { $where[] = 'i.title LIKE %s'; $args[] = '%' . $wpdb->esc_like( $filters['search'] ) . '%'; }
		if ( $filters['genre'] ) { $where[] = 'EXISTS (SELECT 1 FROM %i g WHERE g.scope=i.scope AND g.object_key=i.object_key AND g.token=%s)'; $args[] = self::table( 'tokens' ); $args[] = 'genre:' . $filters['genre']; }
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Every value/identifier is bound here; expressions are fixed internal maps.
		return $wpdb->prepare( 'SELECT i.object_key,i.cursor_key,i.recent,' . $score . ' AS score FROM %i i WHERE ' . implode( ' AND ', $where ), $args );
	}

	/** Up to 512 native permission rechecks; an opaque continuation removes any total-catalog cap. */
	public static function page( $filters, $after = '', $before = '', $per_page = 48 ) {
		global $wpdb;
		$profile = self::profile( $filters ); $context = self::context( $filters, $profile );
		$direction = $before ? 'before' : 'after'; $cursor = $before ?: $after; $anchor = null;
		if ( $cursor && ( ! is_string( $cursor ) || ! preg_match( '/^([a-f0-9]{64})\.[a-f0-9]{64}$/D', $cursor ) || ! hash_equals( self::cursor( substr( $cursor, 0, 64 ), $direction, $context ), $cursor ) ) ) { return self::cursor_error(); }
		if ( ! self::ensure() ) { return new \WP_Error( 'vwvs_catalog_index', __( 'The catalog could not be prepared. Please try again later.', 'video-share-vod' ) ); }
		self::tick();
		if ( 'ready' !== self::state()['phase'] ) { return array( 'preparing' => true ); }
		$sql = self::sql( $filters, $profile );
		if ( $cursor ) {
			$lookup = $wpdb->prepare( 'q.cursor_key=%s', substr( $cursor, 0, 64 ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Inner query and opaque condition separately prepared; never prepare interpolated search text twice.
			$anchor = $wpdb->get_row( "SELECT q.* FROM ($sql) q WHERE $lookup LIMIT 1", ARRAY_A );
			if ( ! $anchor ) { return self::cursor_error(); }
		}
		$items = array(); $first = null; $last = null; $scanned = 0; $more = false; $per_page = max( 1, min( 48, (int) $per_page ) );
		$operator = 'before' === $direction ? '>' : '<'; $order = 'before' === $direction ? 'ASC' : 'DESC';
		while ( $scanned < self::SCAN ) {
			$where = '';
			if ( $anchor ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Operator is exclusively '<' or '>' from the internal direction map; all anchor values are bound.
				$where = $wpdb->prepare( " WHERE (q.score $operator %d OR (q.score=%d AND q.recent $operator %d) OR (q.score=%d AND q.recent=%d AND q.object_key $operator %s))", $anchor['score'], $anchor['score'], $anchor['recent'], $anchor['score'], $anchor['recent'], $anchor['object_key'] );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Prepared inner query/seek; direction/order are fixed local allowlists and batch size is constant.
			$rows = $wpdb->get_results( "SELECT q.* FROM ($sql) q$where ORDER BY q.score $order,q.recent $order,q.object_key $order LIMIT 64", ARRAY_A );
			if ( null === $rows || $wpdb->last_error ) { return new \WP_Error( 'vwvs_catalog_index', __( 'The catalog could not be prepared. Please try again later.', 'video-share-vod' ) ); }
			if ( ! $rows ) { break; }
			foreach ( $rows as $row ) {
				if ( count( $items ) >= $per_page ) { $more = true; break 2; }
				$first = $first ?: $row; $last = $row; $anchor = $row; ++$scanned;
				$item = OTT_Catalog::item( $row['object_key'] );
				if ( $item && OTT_Catalog::matches( $item, $filters ) ) { $item['score'] = (int) $row['score']; $items[] = $item; }
				if ( $scanned >= self::SCAN ) { $more = true; break 2; }
			}
			if ( count( $rows ) < self::BATCH ) { break; }
		}
		if ( 'before' === $direction ) { $items = array_reverse( $items ); }
		$previous = ''; $next = '';
		if ( $first ) {
			if ( 'before' === $direction ) { $previous = $more ? self::cursor( $last['cursor_key'], 'before', $context ) : ''; $next = self::cursor( $first['cursor_key'], 'after', $context ); }
			else { $previous = $cursor ? self::cursor( $first['cursor_key'], 'before', $context ) : ''; $next = $more ? self::cursor( $last['cursor_key'], 'after', $context ) : ''; }
		}
		return array( 'preparing' => false, 'items' => $items, 'previous' => $previous, 'next' => $next, 'scanned' => $scanned );
	}
	private static function cursor_error() { return new \WP_Error( 'vwvs_catalog_cursor', __( 'This catalog page has changed or its filters no longer match. Start again to browse the current catalog.', 'video-share-vod' ) ); }
}
Catalog_Index::boot();
