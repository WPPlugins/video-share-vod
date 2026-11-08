<?php
/** Durable per-site Free media jobs. WP-Cron/CLI execute registered local handlers only. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\Jobs_V1', false ) ) {
final class Jobs_V1 {
 const TYPE = 'vw_media_job'; const META = '_vw_media_job_v1'; const EVENT = 'vw_media_job_v1';
 private static $handlers = array();
 private static $running = array();
 public static function boot() {
  add_action( 'init', array( __CLASS__, 'init' ), 5 ); add_action( self::EVENT, array( __CLASS__, 'run' ) ); add_action( 'vw_media_jobs_sweep_v1', array( __CLASS__, 'sweep' ) );
  add_filter( 'cron_schedules', static function( $s ) { $s['vw_media_five_minutes'] = array( 'interval' => 300, 'display' => 'VideoWhisper' ); return $s; } );
 }
 public static function init() {
  if ( ! post_type_exists( self::TYPE ) ) { register_post_type( self::TYPE, array( 'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'rewrite' => false, 'supports' => array(), 'capability_type' => array( 'vw_media_job', 'vw_media_jobs' ), 'map_meta_cap' => false, 'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'delete_private_posts', 'delete_published_posts' ), 'do_not_allow' ), '_vw_media_owned_v1' => true ) ); }
  if ( ! wp_next_scheduled( 'vw_media_jobs_sweep_v1' ) ) { wp_schedule_event( time() + 300, 'vw_media_five_minutes', 'vw_media_jobs_sweep_v1' ); }
 }
 public static function register( $kind, $handler ) { if ( is_string( $kind ) && preg_match( '/^[a-z0-9-]{1,50}$/D', $kind ) && is_callable( $handler ) ) { self::$handlers[ $kind ] = $handler; } }
 private static function owned_type() { $t = get_post_type_object( self::TYPE ); return $t && ! empty( $t->_vw_media_owned_v1 ); }
 public static function get( $id ) {
  $p = get_post( $id ); $r = $p ? get_post_meta( $p->ID, self::META, true ) : null;
  return self::owned_type() && $p && self::TYPE === $p->post_type && 'private' === $p->post_status && is_array( $r ) && 1 === ( $r['v'] ?? null ) && get_current_blog_id() === ( $r['site_id'] ?? null ) && (int) $p->post_author === ( $r['owner_id'] ?? null ) && (int) $p->ID === ( $r['id'] ?? null ) && is_int( $r['actor_id'] ?? null ) && is_string( $r['token'] ?? null ) && wp_is_uuid( $r['token'] ) ? $r : false;
 }
 private static function fresh( $id ) { clean_post_cache( $id ); return self::get( $id ); }
 public static function can_view( $r ) {
  if ( ! is_array( $r ) || ! Approval_V1::member( get_current_user_id() ) ) { return false; }
  if ( get_current_user_id() === $r['owner_id'] ) { return current_user_can( 'upload_files' ); }
  $p = ! empty( $r['post_id'] ) ? get_post( $r['post_id'] ) : null;
  return ( $p && current_user_can( 'read_post', $p->ID ) && current_user_can( 'edit_post', $p->ID ) ) || ( Approval_V1::manages() && current_user_can( 'edit_user', $r['owner_id'] ) );
 }
 public static function enqueue( $kind, $payload, $owner, $post_id, $dedupe ) {
  if ( ! self::owned_type() || ! isset( self::$handlers[ $kind ] ) || ! Approval_V1::member( get_current_user_id() ) || ! Approval_V1::member( $owner ) || ! is_array( $payload ) || ! is_string( $dedupe ) || strlen( $dedupe ) > 300 ) { return new \WP_Error( 'permission' ); }
  $key = '_vw_media_job_map_' . hash( 'sha256', get_current_blog_id() . ':' . $kind . ':' . $owner . ':' . $dedupe );
  $existing = get_option( $key, null );
  if ( is_array( $existing ) && ! empty( $existing['id'] ) ) { $job = self::get( (int) $existing['id'] ); return $job && $job['owner_id'] === $owner && $job['kind'] === $kind ? $job : new \WP_Error( 'ambiguous' ); }
  $token = wp_generate_uuid4();
  if ( ! add_option( $key, array( 'token' => $token, 'state' => 'creating' ), '', false ) ) { return new \WP_Error( 'ambiguous' ); }
  $id = wp_insert_post( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'post_author' => $owner, 'post_title' => 'Media job', 'meta_input' => array( '_vw_media_job_token' => $token ) ), true );
  if ( is_wp_error( $id ) || ! $id ) { return new \WP_Error( 'save' ); }
  $job = array( 'v' => 1, 'id' => (int) $id, 'token' => $token, 'site_id' => get_current_blog_id(), 'owner_id' => $owner, 'actor_id' => get_current_user_id(), 'post_id' => (int) $post_id, 'kind' => $kind, 'payload' => $payload, 'state' => 'queued', 'phase' => 'waiting', 'attempts' => 0, 'created' => time(), 'updated' => time(), 'revision' => wp_generate_uuid4(), 'result' => array(), 'error' => '' );
  update_post_meta( $id, self::META, $job ); update_post_meta( $id, '_vw_media_job_state', 'queued' );
  if ( ! self::get( $id ) || ! update_option( $key, array( 'id' => (int) $id, 'token' => $token, 'state' => 'saved' ), false ) ) { return new \WP_Error( 'save' ); }
  self::schedule( $id ); return $job;
 }
 private static function schedule( $id, $delay = 1 ) { if ( ! wp_next_scheduled( self::EVENT, array( $id ) ) ) { wp_schedule_single_event( time() + $delay, self::EVENT, array( $id ) ); } }
 /** Refresh request-local caches at long-work boundaries; a revoked actor or replaced lease cannot continue a handoff. */
 public static function checkpoint( $job, $objects = array() ) {
  if ( ! is_array( $job ) || get_current_blog_id() !== ( $job['site_id'] ?? null ) || ! isset( self::$running[ $job['id'] ] ) || get_current_user_id() !== $job['actor_id'] ) { return false; }
  foreach ( array( 'alloptions', 'notoptions', self::lease_key( $job['id'] ), Approval_V1::OPTION, 'VWpaidMembershipOptions', 'VWvideoShareOptions', 'VWvideoRecorderOptions' ) as $key ) { wp_cache_delete( $key, 'options' ); }
  $roles = wp_roles(); wp_cache_delete( $roles->role_key, 'options' ); $roles->for_site( get_current_blog_id() );
  clean_user_cache( $job['actor_id'] ); if ( $job['owner_id'] !== $job['actor_id'] ) { clean_user_cache( $job['owner_id'] ); }
  wp_set_current_user( 0 ); wp_set_current_user( $job['actor_id'] );
  clean_post_cache( $job['id'] ); foreach ( $objects as $id ) { if ( is_int( $id ) && $id > 0 ) { clean_post_cache( $id ); wp_cache_delete( '_vw_creator_media_claim_' . $id, 'options' ); } }
  $lease = get_option( self::lease_key( $job['id'] ) ); $current = self::get( $job['id'] );
  return self::$running[ $job['id'] ] === $lease && $lease['expires'] > time() && $current && 'processing' === $current['state'] && $job['actor_id'] === $current['actor_id'] && $job['owner_id'] === $current['owner_id'] && Approval_V1::member( $job['actor_id'] ) && Approval_V1::member( $job['owner_id'] );
 }
 private static function lease_key( $id ) { return '_vw_media_job_lease_' . $id; }
 private static function lease( $id ) {
  $key = '_vw_media_job_lease_' . $id; $old = get_option( $key );
  if ( is_array( $old ) && is_int( $old['expires'] ?? null ) && $old['expires'] < time() ) {
   global $wpdb;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare/delete only this expired lease, never another running worker's lease.
   $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s", $key, maybe_serialize( $old ) ) ); wp_cache_delete( $key, 'options' );
  }
  $value = array( 'token' => wp_generate_uuid4(), 'expires' => time() + 600 ); return add_option( $key, $value, '', false ) ? $value : false;
 }
 private static function save( $job ) { $job['updated'] = time(); $job['revision'] = wp_generate_uuid4(); update_post_meta( $job['id'], self::META, $job ); update_post_meta( $job['id'], '_vw_media_job_state', $job['state'] ); return $job; }
 public static function run( $id ) {
  if ( ! is_int( $id ) || $id < 1 ) { return false; } $job = self::get( $id );
  if ( ! $job || ! in_array( $job['state'], array( 'queued', 'processing' ), true ) ) { return false; }
  $lease = self::lease( $id ); if ( ! $lease ) { return false; } self::$running[ $id ] = $lease; $previous = get_current_user_id();
  try {
   $job = self::get( $id ); if ( ! $job || ! in_array( $job['state'], array( 'queued', 'processing' ), true ) ) { return false; }
   if ( ( $job['attempts'] ?? 0 ) >= 3 ) { $job['state'] = 'failed'; $job['error'] = 'attempts'; self::save( $job ); return false; }
   $job['state'] = 'processing'; $job['phase'] = 'preparing'; $job['attempts']++; self::save( $job ); self::schedule( $id, 610 );
   if ( ! Approval_V1::member( $job['actor_id'] ) || ! Approval_V1::member( $job['owner_id'] ) ) { $result = new \WP_Error( 'permission' ); }
   elseif ( ! isset( self::$handlers[ $job['kind'] ] ) ) { $result = new \WP_Error( 'dependency' ); }
   else { wp_set_current_user( $job['actor_id'] ); $result = call_user_func( self::$handlers[ $job['kind'] ], $job ); }
   $current = self::fresh( $id ); if ( ! $current || 'processing' !== $current['state'] || $job['actor_id'] !== $current['actor_id'] || ! empty( $current['privacy_erased'] ) || get_option( '_vw_media_job_lease_' . $id ) !== $lease ) { return false; }
   if ( is_wp_error( $result ) ) { $data = $result->get_error_data(); $post = is_array( $data ) && is_int( $data['post_id'] ?? null ) ? get_post( $data['post_id'] ) : null; if ( $post && (int) $post->post_author === $job['owner_id'] && current_user_can( 'read_post', $post->ID ) && current_user_can( 'edit_post', $post->ID ) ) { $job['post_id'] = (int) $post->ID; } $job['state'] = 'failed'; $job['error'] = sanitize_key( $result->get_error_code() ); $job['phase'] = 'review'; }
   elseif ( is_array( $result ) ) { $job['state'] = 'complete'; $job['phase'] = 'ready'; $job['error'] = ''; $job['result'] = $result; if ( ! empty( $result['post_id'] ) ) { $job['post_id'] = (int) $result['post_id']; } }
   else { $job['state'] = 'failed'; $job['phase'] = 'review'; $job['error'] = 'processing'; }
   self::save( $job ); wp_clear_scheduled_hook( self::EVENT, array( $id ) ); return 'complete' === $job['state'];
  } catch ( \Throwable $error ) { if ( is_array( $job ) && ( $current = self::fresh( $id ) ) && 'processing' === $current['state'] && empty( $current['privacy_erased'] ) && $job['actor_id'] === $current['actor_id'] && get_option( '_vw_media_job_lease_' . $id ) === $lease ) { $job['state'] = 'failed'; $job['error'] = 'processing'; $job['phase'] = 'review'; self::save( $job ); } return false; }
  finally { unset( self::$running[ $id ] ); wp_set_current_user( $previous ); if ( get_option( '_vw_media_job_lease_' . $id ) === $lease ) { delete_option( '_vw_media_job_lease_' . $id ); } }
 }
 public static function retry( $id ) {
  $job = self::get( $id ); if ( ! $job || ! self::can_view( $job ) || 'failed' !== $job['state'] || ( get_current_user_id() !== $job['actor_id'] && ! Approval_V1::manages() ) ) { return new \WP_Error( 'permission' ); }
  $job['state'] = 'queued'; $job['phase'] = 'waiting'; $job['error'] = ''; $job['attempts'] = 0; self::save( $job ); self::schedule( $id ); return true;
 }
 public static function list_jobs( $owner = null ) {
  $args = array( 'post_type' => self::TYPE, 'post_status' => 'private', 'posts_per_page' => 30, 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true );
  if ( ! Approval_V1::manages() || null !== $owner ) { $args['author'] = null === $owner ? get_current_user_id() : $owner; }
  $out = array(); foreach ( get_posts( $args ) as $p ) { $job = self::get( $p->ID ); if ( $job && self::can_view( $job ) ) { $out[] = $job; } } return $out;
 }
 public static function sweep() {
  $ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'posts_per_page' => 20, 'fields' => 'ids', 'orderby' => 'modified', 'order' => 'ASC', 'meta_key' => '_vw_media_job_state', 'meta_value' => array( 'queued', 'processing' ), 'meta_compare' => 'IN', 'no_found_rows' => true ) );
  foreach ( $ids as $id ) { self::schedule( (int) $id ); }
 }
}
Jobs_V1::boot();
}
