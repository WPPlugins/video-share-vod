<?php
/** Shared Free media approval policy; it removes review gates, never native permissions. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\Approval_V1', false ) ) {
final class Approval_V1 {
 const OPTION = 'vw_media_approval_v1';
 private static $providers = array();
 private static $reviewing = array();
 private static $ui = '';
 public static function ui( $id ) { if ( ! self::$ui ) { self::$ui = $id; } return self::$ui === $id; }
 public static function boot() {
  add_filter( 'wp_insert_post_data', array( __CLASS__, 'filter_post' ), 50, 4 );
  add_action( 'publish_future_post', array( __CLASS__, 'scheduled' ), 1 );
 }
 public static function register( $id, $type, $publish, $ready, $scope = null, $mode = null ) {
  if ( is_string( $id ) && is_string( $type ) && preg_match( '/^[a-z0-9_-]{1,20}$/D', $type ) && is_callable( $publish ) && is_callable( $ready ) ) { self::$providers[ $id ] = array( 'type' => $type, 'publish' => $publish, 'ready' => $ready, 'scope' => $scope, 'mode' => $mode ); }
 }
 public static function providers() { return self::$providers; }
 public static function provider( $post ) {
  if ( ! $post instanceof \WP_Post ) { return false; }
  foreach ( self::$providers as $id => $p ) { if ( $p['type'] === $post->post_type && ( ! is_callable( $p['scope'] ) || true === call_user_func( $p['scope'], $post ) ) ) { return array_merge( $p, array( 'id' => $id ) ); } }
  return false;
 }
 public static function policy() {
  $p = get_option( self::OPTION, null );
  if ( null === $p ) { return array( 'mode' => 'native', 'roles' => array( 'administrator', 'editor' ), 'configured' => false ); }
  if ( ! is_array( $p ) || 1 !== ( $p['v'] ?? null ) || get_current_blog_id() !== ( $p['site_id'] ?? null ) || ! in_array( $p['mode'] ?? '', array( 'native', 'roles', 'moderated', 'none' ), true ) || ! is_array( $p['roles'] ?? null ) || count( $p['roles'] ) > 100 ) { return array( 'mode' => 'invalid', 'roles' => array(), 'configured' => true ); }
  foreach ( $p['roles'] as $role ) { if ( ! is_string( $role ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,80}$/D', $role ) ) { return array( 'mode' => 'invalid', 'roles' => array(), 'configured' => true ); } }
  return $p + array( 'configured' => true );
 }
 public static function member( $user ) { return is_int( $user ) && $user > 0 && get_userdata( $user ) && ( ! is_multisite() || is_user_member_of_blog( $user ) ); }
 public static function trusted( $user ) {
  $r = get_user_meta( $user, 'vw_media_trust_s' . get_current_blog_id(), true );
  return self::member( $user ) && is_array( $r ) && 1 === ( $r['v'] ?? null ) && $user === ( $r['user_id'] ?? null ) && get_current_blog_id() === ( $r['site_id'] ?? null ) && 'approved' === ( $r['state'] ?? '' );
 }
 public static function mode( $user, $legacy = 'review' ) {
  if ( ! self::member( $user ) ) { return 'review'; }
  $p = self::policy();
  if ( 'invalid' === $p['mode'] ) { return 'review'; }
  if ( self::trusted( $user ) ) { return 'direct'; }
  if ( 'native' === $p['mode'] ) { return 'direct' === $legacy ? 'direct' : 'review'; }
  if ( 'none' === $p['mode'] ) { return 'direct'; }
  $roles = get_userdata( $user )->roles;
  $automatic = 'moderated' === $p['mode'] ? array( 'administrator' ) : $p['roles'];
  return array_intersect( $roles, $automatic ) ? 'direct' : 'review';
 }
 public static function effective( $post, $user ) {
  $provider = self::provider( $post ); $previous = get_current_user_id(); wp_set_current_user( $user );
  try { return $provider && is_callable( $provider['mode'] ) ? call_user_func( $provider['mode'] ) : self::mode( $user ); } finally { wp_set_current_user( $previous ); }
 }
 public static function manages() { return current_user_can( 'manage_options' ) && current_user_can( 'promote_users' ); }
 public static function set_trust( $user, $approved, $expected = null ) {
  if ( ! self::manages() || ! is_bool( $approved ) || ! self::member( $user ) || ! current_user_can( 'edit_user', $user ) ) { return new \WP_Error( 'permission' ); }
  $key = 'vw_media_trust_s' . get_current_blog_id(); $before = get_user_meta( $user, $key, true );
  if ( null !== $expected && ( ! is_string( $expected ) || ! hash_equals( hash( 'sha256', serialize( $before ) ), $expected ) ) ) { return new \WP_Error( 'stale' ); }
  $record = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'user_id' => $user, 'state' => $approved ? 'approved' : 'revoked', 'actor_id' => get_current_user_id(), 'updated' => time(), 'revision' => wp_generate_uuid4() );
  return ( '' === $before ? add_user_meta( $user, $key, $record, true ) : update_user_meta( $user, $key, $record, $before ) ) ? true : new \WP_Error( 'save' );
 }
 public static function normalize( $input ) {
  if ( ! is_array( $input ) || array_diff( array_keys( $input ), array( 'mode', 'roles' ) ) || ! in_array( $input['mode'] ?? null, array( 'native', 'roles', 'moderated', 'none' ), true ) || ! is_array( $input['roles'] ?? null ) || count( $input['roles'] ) > 100 ) { return false; }
  foreach ( $input['roles'] as $role ) { if ( ! is_string( $role ) || ! get_role( $role ) ) { return false; } }
  $roles = array_values( array_unique( $input['roles'] ) );
  foreach ( $roles as $role ) { if ( ! is_string( $role ) || ! get_role( $role ) ) { return false; } }
  sort( $roles ); return array( 'mode' => $input['mode'], 'roles' => $roles );
 }
 public static function preview( $input ) {
  $values = self::normalize( $input ); if ( ! self::manages() || ! $values ) { return new \WP_Error( 'permission' ); }
  $p = array( 'v' => 1, 'actor' => get_current_user_id(), 'site' => get_current_blog_id(), 'expires' => time() + 1800, 'before' => hash( 'sha256', serialize( get_option( self::OPTION, null ) ) ), 'values' => $values );
  $body = base64_encode( wp_json_encode( $p ) ); return $body . '.' . hash_hmac( 'sha256', $body, wp_salt( 'nonce' ) . self::OPTION );
 }
 public static function apply( $ticket ) {
  if ( ! self::manages() || ! is_string( $ticket ) || strlen( $ticket ) > 20000 || ! preg_match( '/^([A-Za-z0-9+\/=]+)\.([a-f0-9]{64})$/D', $ticket, $m ) || ! hash_equals( hash_hmac( 'sha256', $m[1], wp_salt( 'nonce' ) . self::OPTION ), $m[2] ) ) { return new \WP_Error( 'permission' ); }
  $p = json_decode( base64_decode( $m[1], true ), true, 12 );
  if ( ! is_array( $p ) || 1 !== ( $p['v'] ?? null ) || get_current_user_id() !== ( $p['actor'] ?? null ) || get_current_blog_id() !== ( $p['site'] ?? null ) || ! is_int( $p['expires'] ?? null ) || $p['expires'] <= time() || ! is_string( $p['before'] ?? null ) || ! hash_equals( hash( 'sha256', serialize( get_option( self::OPTION, null ) ) ), $p['before'] ) || ! self::normalize( $p['values'] ?? null ) ) { return new \WP_Error( 'stale' ); }
  $before = get_option( self::OPTION, null );
  if ( ! hash_equals( $p['before'], hash( 'sha256', serialize( $before ) ) ) ) { return new \WP_Error( 'stale' ); }
  $value = $p['values'] + array( 'v' => 1, 'site_id' => get_current_blog_id(), 'actor_id' => get_current_user_id(), 'updated' => time(), 'revision' => wp_generate_uuid4() );
  if ( null === $before ) { return add_option( self::OPTION, $value, '', false ) ? true : new \WP_Error( 'stale' ); }
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic replacement of the exact administrator-reviewed policy; stale previews cannot overwrite a later change.
  $changed = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $value ), self::OPTION, maybe_serialize( $before ) ) );
  wp_cache_delete( self::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' );
  return 1 === $changed ? true : new \WP_Error( 'stale' );
 }
 public static function can_review( $post ) {
  $provider = self::provider( $post ); $type = $post instanceof \WP_Post ? get_post_type_object( $post->post_type ) : false;
  return $provider && $type && self::member( get_current_user_id() ) && current_user_can( 'edit_post', $post->ID ) && current_user_can( 'read_post', $post->ID ) && current_user_can( $type->cap->publish_posts ) && true === call_user_func( $provider['publish'], $post );
 }
 public static function ready( $post ) { $p = self::provider( $post ); return $p && true === call_user_func( $p['ready'], $post ); }
 public static function approve( $id, $future = false ) {
  $p = get_post( $id );
  if ( ! self::can_review( $p ) || ! self::ready( $p ) || ! in_array( $p->post_status, array( 'draft', 'pending', 'private' ), true ) || ( (int) $p->post_author === get_current_user_id() && 'review' === self::effective( $p, get_current_user_id() ) && ! self::manages() ) || ( $future && ( ! self::manages() || ! current_user_can( 'edit_user', (int) $p->post_author ) || ! self::member( (int) $p->post_author ) ) ) ) { return new \WP_Error( 'permission' ); }
  self::$reviewing[ $id ] = get_current_user_id();
  try { $result = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true ); } finally { unset( self::$reviewing[ $id ] ); }
  if ( is_wp_error( $result ) || 'publish' !== get_post_status( $id ) ) { return new \WP_Error( 'save' ); }
  update_post_meta( $id, '_vw_media_approved_v1', array( 'site_id' => get_current_blog_id(), 'owner_id' => (int) $p->post_author, 'actor_id' => get_current_user_id(), 'at' => time() ) );
  return $future ? self::set_trust( (int) $p->post_author, true ) : true;
 }
 /** Prospective moderation never unpublishes existing customer content. */
 public static function filter_post( $data, $postarr, $raw, $update ) {
  if ( ! in_array( $data['post_status'] ?? '', array( 'publish', 'future' ), true ) ) { return $data; }
  $id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0; $old = $id ? get_post( $id ) : null;
  if ( $old && 'publish' === $old->post_status ) { return $data; }
  $p = $old ?: new \WP_Post( (object) array( 'ID' => 0, 'post_type' => $data['post_type'] ?? '', 'post_author' => $data['post_author'] ?? 0, 'post_status' => $data['post_status'] ) );
  if ( ! self::provider( $p ) ) { return $data; }
  if ( $old && ! self::ready( $old ) ) { $data['post_status'] = 'pending'; return $data; }
  if ( isset( self::$reviewing[ $id ] ) && self::$reviewing[ $id ] === get_current_user_id() ) { return $data; }
  if ( $old && (int) $p->post_author !== get_current_user_id() && self::can_review( $old ) ) { return $data; }
  $policy = self::policy();
  if ( ( $policy['configured'] || self::trusted( (int) $p->post_author ) ) && 'review' === self::effective( $p, (int) $p->post_author ) ) { $data['post_status'] = 'pending'; }
  return $data;
 }
 public static function scheduled( $id ) {
  $p = get_post( $id ); if ( ! $p || 'future' !== $p->post_status || ! self::provider( $p ) ) { return; }
  $policy = self::policy(); $author = get_userdata( (int) $p->post_author ); $type = get_post_type_object( $p->post_type );
  $previous = get_current_user_id(); wp_set_current_user( (int) $p->post_author );
  try { $provider = self::provider( $p ); $native = $provider && true === call_user_func( $provider['publish'], $p ); } finally { wp_set_current_user( $previous ); }
  if ( ! self::ready( $p ) || ! $native || ( ( $policy['configured'] || metadata_exists( 'user', (int) $p->post_author, 'vw_media_trust_s' . get_current_blog_id() ) ) && ( 'review' === self::effective( $p, (int) $p->post_author ) || ! self::member( (int) $p->post_author ) || ! $type || ! user_can( $author, $type->cap->publish_posts ) ) ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) ); }
 }
}
Approval_V1::boot();
}
