<?php
/** Site-local workflow privacy. Native WordPress privacy tools own request confirmation and authority. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\Privacy_V1', false ) ) {
final class Privacy_V1 {
 const OPTION = 'vw_media_retention_v1';
 const EVENT = 'vw_media_retention_v1';
 const BATCH = 25;
 public static function boot() { add_action( 'init', array( __CLASS__, 'schedule' ), 99 ); add_action( self::EVENT, array( __CLASS__, 'retention' ) ); add_action( 'vw_media_retention_continue_v1', array( __CLASS__, 'retention' ) ); }
 public static function policy() {
  $r = get_option( self::OPTION, null );
  return is_array( $r ) && 1 === ( $r['v'] ?? null ) && get_current_blog_id() === ( $r['site_id'] ?? null ) && in_array( $r['days'] ?? null, array( 0, 30, 90, 365 ), true ) ? $r : array( 'days' => 0 );
 }
 public static function preview( $days ) {
  if ( ! Approval_V1::manages() || ! in_array( $days, array( '0', '30', '90', '365' ), true ) ) { return new \WP_Error( 'permission' ); }
  $r = array( 'v' => 1, 'site' => get_current_blog_id(), 'actor' => get_current_user_id(), 'expires' => time() + 1800, 'before' => hash( 'sha256', serialize( get_option( self::OPTION, null ) ) ), 'days' => (int) $days );
  $body = base64_encode( wp_json_encode( $r ) ); return $body . '.' . hash_hmac( 'sha256', $body, wp_salt( 'nonce' ) . self::OPTION );
 }
 public static function apply( $ticket ) {
  if ( ! Approval_V1::manages() || ! is_string( $ticket ) || strlen( $ticket ) > 4000 || ! preg_match( '/^([A-Za-z0-9+\/=]+)\.([a-f0-9]{64})$/D', $ticket, $m ) || ! hash_equals( hash_hmac( 'sha256', $m[1], wp_salt( 'nonce' ) . self::OPTION ), $m[2] ) ) { return new \WP_Error( 'permission' ); }
  $r = json_decode( base64_decode( $m[1], true ), true, 8 ); $before = get_option( self::OPTION, null );
  if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site'] ?? null ) || get_current_user_id() !== ( $r['actor'] ?? null ) || ! is_int( $r['expires'] ?? null ) || $r['expires'] <= time() || ! in_array( $r['days'] ?? null, array( 0, 30, 90, 365 ), true ) || ! is_string( $r['before'] ?? null ) || ! hash_equals( $r['before'], hash( 'sha256', serialize( $before ) ) ) ) { return new \WP_Error( 'stale' ); }
  $value = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'days' => $r['days'], 'actor_id' => get_current_user_id(), 'updated' => time(), 'revision' => wp_generate_uuid4() );
  if ( null === $before ) { $saved = add_option( self::OPTION, $value, '', false ); }
  else {
   global $wpdb;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic replacement of the exact reviewed retention value.
   $saved = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $value ), self::OPTION, maybe_serialize( $before ) ) ); wp_cache_delete( self::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' );
  }
  if ( $saved ) { self::schedule(); } return $saved ? true : new \WP_Error( 'stale' );
 }
 public static function schedule() {
  if ( self::policy()['days'] ) { if ( ! wp_next_scheduled( self::EVENT ) ) { wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::EVENT ); } }
  else { wp_clear_scheduled_hook( self::EVENT ); wp_clear_scheduled_hook( 'vw_media_retention_continue_v1' ); }
 }
 private static function cursor_valid( $state, $page ) {
  return is_array( $state ) && is_int( $state['page'] ?? null ) && $page === $state['page'] + 1 && is_array( $state['cursor'] ?? null ) && 2 === count( $state['cursor'] ) && in_array( $state['cursor'][0] ?? null, array( '', 'job', 'claim', 'policy', 'trust', 'public', 'item' ), true ) && is_int( $state['cursor'][1] ?? null ) && $state['cursor'][1] >= 0;
 }
 private static function user( $email ) { return is_string( $email ) && is_email( $email ) ? get_user_by( 'email', $email ) : false; }
 /** One prepared, site-table-only union with stable keyset pagination. Stored values are hydrated through native WP APIs. */
 private static function rows( $user, $after = array( '', 0 ) ) {
  global $wpdb;
  $actor = '%' . $wpdb->esc_like( 's:8:"actor_id";i:' . $user . ';' ) . '%'; $owner = '%' . $wpdb->esc_like( 's:8:"owner_id";i:' . $user . ';' ) . '%';
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Fixed site tables, keys and kinds; prepared subject/cursor values, capped batch and freshly verified native identities below.
  $result = $wpdb->get_results( $wpdb->prepare(
   "SELECT * FROM (
    SELECT DISTINCT 'job' AS kind,p.ID AS id,'' AS name FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s AND (p.post_author=%d OR m.meta_value LIKE %s)
    UNION ALL SELECT DISTINCT 'item' AS kind,p.ID AS id,'' AS name FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s AND (p.post_author=%d OR m.meta_value LIKE %s)
    UNION ALL SELECT DISTINCT 'public' AS kind,p.ID AS id,'' AS name FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s AND (p.post_author=%d OR m.meta_value LIKE %s)
    UNION ALL SELECT 'trust' AS kind,umeta_id AS id,meta_key AS name FROM {$wpdb->usermeta} WHERE meta_key=%s AND (user_id=%d OR meta_value LIKE %s)
    UNION ALL SELECT 'policy' AS kind,option_id AS id,option_name AS name FROM {$wpdb->options} WHERE option_name=%s AND option_value LIKE %s
    UNION ALL SELECT 'policy' AS kind,option_id AS id,option_name AS name FROM {$wpdb->options} WHERE option_name=%s AND option_value LIKE %s
    UNION ALL SELECT 'claim' AS kind,option_id AS id,option_name AS name FROM {$wpdb->options} WHERE option_name REGEXP '^_vw_creator_media_claim_[1-9][0-9]*$' AND option_value LIKE %s
   ) records WHERE kind>%s OR (kind=%s AND id>%d) ORDER BY kind,id LIMIT %d",
   Jobs_V1::META, $user, $actor, '_vw_media_approved_v1', $user, $actor, '_vwvs_promo_approved_v1', $user, $actor,
   'vw_media_trust_s' . get_current_blog_id(), $user, $actor, Approval_V1::OPTION, $actor, self::OPTION, $actor, $owner,
   $after[0], $after[0], $after[1], self::BATCH + 1
  ), ARRAY_A );
  return $wpdb->last_error || ! is_array( $result ) ? new \WP_Error( 'privacy_storage' ) : $result;
 }
 private static function hydrate( $row, $user ) {
  $kind = $row['kind']; $id = (int) $row['id']; $post = null;
  if ( 'job' === $kind ) { $data = Jobs_V1::get( $id ); $owner = is_array( $data ) ? $data['owner_id'] : 0; }
  elseif ( 'item' === $kind || 'public' === $kind ) {
   $post = get_post( $id ); $owner = $post ? (int) $post->post_author : 0; $data = get_post_meta( $id, 'item' === $kind ? '_vw_media_approved_v1' : '_vwvs_promo_approved_v1', true );
   if ( 'item' === $kind && ( ! is_array( $data ) || get_current_blog_id() !== ( $data['site_id'] ?? null ) || $owner !== ( $data['owner_id'] ?? null ) ) ) { return false; }
   if ( 'public' === $kind && ! Jobs_V1::get( $id ) ) { return false; }
  } elseif ( 'trust' === $kind ) {
   $meta = get_metadata_by_mid( 'user', $id ); $owner = $meta ? (int) $meta->user_id : 0; $data = $meta ? $meta->meta_value : null;
   if ( ! is_array( $data ) || 1 !== ( $data['v'] ?? null ) || get_current_blog_id() !== ( $data['site_id'] ?? null ) || $owner !== ( $data['user_id'] ?? null ) || ! in_array( $data['state'] ?? '', array( 'approved', 'revoked' ), true ) ) { return false; }
  } elseif ( 'policy' === $kind ) { $data = get_option( $row['name'] ); $owner = 0; if ( ! is_array( $data ) || get_current_blog_id() !== ( $data['site_id'] ?? null ) ) { return false; } }
  elseif ( 'claim' === $kind ) {
   if ( ! preg_match( '/^_vw_creator_media_claim_([1-9][0-9]*)$/D', $row['name'], $m ) ) { return false; }
   $data = get_option( $row['name'] ); $post = get_post( (int) $m[1] ); $ctx = is_array( $data ) ? $data['context'] ?? null : null; $owner = $post ? (int) $post->post_author : 0;
   if ( ! $post || 'attachment' !== $post->post_type || ! is_array( $ctx ) || 1 !== ( $data['schema'] ?? null ) || get_current_blog_id() !== ( $ctx['blog_id'] ?? null ) || (int) $m[1] !== ( $ctx['attachment_id'] ?? null ) || $owner !== ( $ctx['owner_id'] ?? null ) ) { return false; }
  } else { return false; }
  if ( ! is_array( $data ) || ( $owner !== $user && ( $data['actor_id'] ?? null ) !== $user ) ) { return false; }
  return array( 'kind' => $kind, 'id' => $id, 'name' => $row['name'], 'data' => $data, 'owner' => $owner );
 }
 private static function public_record( $r, $user ) {
  $d = $r['data']; $data = array( 'record_type' => $r['kind'], 'role' => $r['owner'] === $user ? 'owner' : 'actor', 'state' => $d['state'] ?? $d['mode'] ?? '', 'created' => (int) ( $d['created'] ?? $d['at'] ?? 0 ), 'updated' => (int) ( $d['updated'] ?? 0 ), 'retained' => true );
  if ( 'job' === $r['kind'] ) { $data['job_id'] = $r['id']; $data['operation'] = $d['kind']; if ( $r['owner'] === $user ) { $data['item_id'] = (int) $d['post_id']; } }
  if ( 'claim' === $r['kind'] ) { $data['title'] = is_string( $d['context']['title'] ?? null ) ? $d['context']['title'] : ''; $data['description'] = is_string( $d['context']['description'] ?? null ) ? $d['context']['description'] : ''; $data['state'] = $d['state'] ?? ''; }
  if ( 'policy' === $r['kind'] && self::OPTION === $r['name'] ) { $data['retention_days'] = (int) ( $d['days'] ?? 0 ); }
  return array( 'id' => $r['kind'] . '-' . $r['id'], 'values' => $data );
 }
 public static function export( $email, $page = 1 ) {
  $user = self::user( $email ); if ( ! $user ) { return array( 'rows' => array(), 'done' => true ); }
  // Export pagination walks stable stored identities, never exposes raw payloads, paths, tokens or another person's details.
  $page = max( 1, (int) $page ); $cursor = array( '', 0 ); $rows = array();
  // Native WordPress invokes pages in sequence. A short subject/site/actor cursor avoids offset shifts from concurrent erasure.
  $key = 'vw_media_export_' . hash( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . $user->ID );
  if ( $page > 1 ) { $state = get_transient( $key ); if ( ! self::cursor_valid( $state, $page ) ) { return new \WP_Error( 'privacy_sequence' ); } $cursor = $state['cursor']; }
  $batch = self::rows( (int) $user->ID, $cursor ); if ( is_wp_error( $batch ) ) { return $batch; }
  foreach ( array_slice( $batch, 0, self::BATCH ) as $raw ) { $cursor = array( $raw['kind'], (int) $raw['id'] ); $r = self::hydrate( $raw, (int) $user->ID ); if ( $r ) { $rows[] = self::public_record( $r, (int) $user->ID ); } }
  $done = count( $batch ) <= self::BATCH; if ( $done ) { delete_transient( $key ); } else { set_transient( $key, array( 'page' => $page, 'cursor' => $cursor ), DAY_IN_SECONDS ); }
  return array( 'rows' => $rows, 'done' => $done );
 }
 /** Erasure retains physical media, native ownership/access and replay-prevention receipts. */
 public static function erase( $email, $page = 1 ) {
  $user = self::user( $email ); if ( ! $user ) { return array( 'items_removed' => false, 'items_retained' => false, 'done' => true ); }
  $page = max( 1, (int) $page ); $cursor = array( '', 0 ); $key = 'vw_media_erase_' . hash( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . $user->ID );
  if ( $page > 1 ) { $state = get_transient( $key ); if ( ! self::cursor_valid( $state, $page ) ) { return new \WP_Error( 'privacy_sequence' ); } $cursor = $state['cursor']; }
  $batch = self::rows( (int) $user->ID, $cursor ); if ( is_wp_error( $batch ) ) { return $batch; } $removed = false; $retained = false;
  foreach ( array_slice( $batch, 0, self::BATCH ) as $raw ) {
   $r = self::hydrate( $raw, (int) $user->ID );
   if ( $r ) { $result = self::erase_record( $r, (int) $user->ID ); if ( is_wp_error( $result ) ) { return $result; } $removed = $removed || $result; $retained = true; }
   else { $retained = true; }
   $cursor = array( $raw['kind'], (int) $raw['id'] );
  }
  $done = count( $batch ) <= self::BATCH; if ( $done ) { delete_transient( $key ); } else { set_transient( $key, array( 'page' => $page, 'cursor' => $cursor ), DAY_IN_SECONDS ); }
  return array( 'items_removed' => $removed, 'items_retained' => $retained, 'done' => $done );
 }
 private static function save_record( $r, $value ) {
  if ( $value === $r['data'] ) { return true; }
  if ( in_array( $r['kind'], array( 'claim', 'policy' ), true ) ) {
   global $wpdb;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Replace only the native record just verified; never overwrite concurrent work or another site's record.
   $saved = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $value ), $r['name'], maybe_serialize( $r['data'] ) ) ); wp_cache_delete( $r['name'], 'options' ); wp_cache_delete( 'alloptions', 'options' ); return $saved;
  }
  if ( 'trust' === $r['kind'] ) { return false !== update_user_meta( $r['owner'], 'vw_media_trust_s' . get_current_blog_id(), $value, $r['data'] ); }
  $key = array( 'job' => Jobs_V1::META, 'item' => '_vw_media_approved_v1', 'public' => '_vwvs_promo_approved_v1' )[ $r['kind'] ];
  return false !== update_post_meta( $r['id'], $key, $value, $r['data'] );
 }
 private static function erase_record( $r, $user ) {
  $d = $r['data']; $new = $d; $owner = $r['owner'] === $user;
  if ( 'job' === $r['kind'] ) { return self::minimize_job( $d, $owner ); }
  if ( 'claim' === $r['kind'] ) { $new['context']['title'] = ''; $new['context']['description'] = ''; $new['privacy_erased'] = true; }
  elseif ( 'trust' === $r['kind'] && $owner ) { $new['state'] = 'revoked'; $new['actor_id'] = 0; $new['privacy_erased'] = true; }
  elseif ( ( $new['actor_id'] ?? null ) === $user ) { $new['actor_id'] = 0; }
  if ( $new !== $d ) { $new['revision'] = wp_generate_uuid4(); if ( ! self::save_record( $r, $new ) ) { return new \WP_Error( 'privacy_changed' ); } }
  return $new !== $d;
 }
 public static function minimize_job( $job, $erase_owner = false, $retention = false ) {
  if ( 'retained' === $job['state'] && 0 === $job['actor_id'] && ( $retention ? ! empty( $job['details_minimized'] ) : ( ! empty( $job['privacy_erased'] ) && ( ! $erase_owner || ! empty( $job['privacy_owner'] ) ) ) ) ) { return false; }
  $before = Jobs_V1::get( $job['id'] ); if ( ! $before || $before !== $job ) { return new \WP_Error( 'privacy_changed' ); }
  if ( $erase_owner || $retention ) {
   $aid = $job['payload']['attachment_id'] ?? 0;
   if ( is_int( $aid ) && $aid > 0 ) {
    $name = '_vw_creator_media_claim_' . $aid; $claim = get_option( $name );
    if ( is_array( $claim ) && $job['owner_id'] === ( $claim['context']['owner_id'] ?? null ) && get_current_blog_id() === ( $claim['context']['blog_id'] ?? null ) && ( $job['payload']['claim_token'] ?? null ) === ( $claim['context']['token'] ?? null ) ) {
     $new_claim = $claim; $new_claim['context']['title'] = ''; $new_claim['context']['description'] = ''; $new_claim[ $retention ? 'details_minimized' : 'privacy_erased' ] = true;
     if ( ! self::save_record( array( 'kind' => 'claim', 'name' => $name, 'data' => $claim ), $new_claim ) ) { return new \WP_Error( 'privacy_changed' ); }
    }
   }
  }
  $new = $job; $new['state'] = 'retained'; $new['phase'] = 'retained'; $new['actor_id'] = 0; $new['error'] = ''; $new['updated'] = time(); $new['revision'] = wp_generate_uuid4();
  unset( $new['result']['response'] );
  if ( ! in_array( $job['kind'], array( 'intake', 'vod-promotions' ), true ) ) { $new['payload'] = array(); }
  if ( $retention ) { $new['details_minimized'] = true; } else { $new['privacy_erased'] = true; if ( $erase_owner ) { $new['privacy_owner'] = true; } }
  if ( false === update_post_meta( $job['id'], Jobs_V1::META, $new, $job ) ) { return new \WP_Error( 'privacy_changed' ); }
  update_post_meta( $job['id'], '_vw_media_job_state', 'retained' ); wp_clear_scheduled_hook( Jobs_V1::EVENT, array( $job['id'] ) );
  return true;
 }
 public static function retention() {
  $days = self::policy()['days']; if ( ! $days ) { return; }
  global $wpdb;
  $cursor = max( 0, (int) get_option( 'vw_media_retention_cursor_v1', 0 ) );
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded keyset sweep of this site's internal finished jobs; actual age and ownership are verified below.
  $ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type=%s AND p.post_status='private' AND p.ID>%d AND m.meta_key='_vw_media_job_state' AND m.meta_value IN ('complete','failed') ORDER BY p.ID ASC LIMIT %d", Jobs_V1::TYPE, $cursor, self::BATCH + 1 ) );
  foreach ( array_slice( $ids, 0, self::BATCH ) as $id ) { $cursor = (int) $id; $job = Jobs_V1::get( $cursor ); if ( $job && in_array( $job['state'], array( 'complete', 'failed' ), true ) && $job['updated'] < time() - $days * DAY_IN_SECONDS ) { self::minimize_job( $job, false, true ); } }
  $more = count( $ids ) > self::BATCH; update_option( 'vw_media_retention_cursor_v1', $more ? $cursor : 0, false );
  if ( $more && ! wp_next_scheduled( 'vw_media_retention_continue_v1' ) ) { wp_schedule_single_event( time() + 300, 'vw_media_retention_continue_v1' ); }

 }
}
Privacy_V1::boot();
}
