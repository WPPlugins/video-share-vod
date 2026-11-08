<?php
/** Progressive private video delivery, retaining the complete native VOD access decision. */
namespace VideoWhisper\VideoShareVOD;
use VideoWhisper\Media\Private_Origin_V1 as Origin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Private_Delivery {
 const META = '_vwvs_private_origin_v1';
 public static function boot() { add_action( 'admin_post_vwvs_private_video', array( __CLASS__, 'serve' ) ); add_action( 'admin_post_nopriv_vwvs_private_video', array( __CLASS__, 'serve' ) ); }
 public static function marked( $id ) { return metadata_exists( 'post', $id, self::META ); }
 public static function source( $post ) {
  $o = \VWvideoShare::getOptions();
  if ( ! $post instanceof \WP_Post || ! is_array( $o ) || $post->post_type !== ( $o['custom_post'] ?? 'video' ) || ! self::marked( $post->ID ) ) { return false; }
  if ( is_user_logged_in() && is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) { return false; }
  if ( 'publish' !== $post->post_status && ( ! get_current_user_id() || ! current_user_can( 'read_post', $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) || ! in_array( $post->post_status, array( 'draft', 'pending', 'private' ), true ) ) ) { return false; }
  if ( $post->post_password || '' !== \VWvideoShare::video_access_error( $post, $o ) ) { return false; }
  $r = get_post_meta( $post->ID, Creator_Media::RECORD, true ); $tag = get_post_meta( $post->ID, self::META, true );
  if ( ! is_array( $tag ) || 1 !== ( $tag['v'] ?? null ) || get_current_blog_id() !== ( $tag['site_id'] ?? null ) || (int) $post->post_author !== ( $tag['owner_id'] ?? null ) || ! is_array( $r ) || 'private' !== ( $r['storage'] ?? '' ) || 'accepted' !== ( $r['state'] ?? '' ) || (int) $post->post_author !== ( $r['owner_id'] ?? null ) || get_current_blog_id() !== ( $r['blog_id'] ?? null ) || ! is_int( $r['size'] ?? null ) ) { return false; }
  $scope = Origin::scope( (int) $post->post_author ); $path = Origin::file( get_post_meta( $post->ID, 'video-source-file', true ), (int) $post->post_author );
  if ( ! $scope || ! $path || ! is_string( $r['file'] ?? null ) || $path !== $scope . '/' . $r['file'] || filesize( $path ) !== $r['size'] || ! is_string( $r['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $scope ), $r['root_id'] ) || empty( $r['playable'] ) ) { return false; }
  $ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ); $types = array( 'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg' );
  $duration = get_post_meta( $post->ID, 'video-duration', true ); if ( ! isset( $types[ $ext ] ) || ! is_numeric( $duration ) || $duration <= 0 || $duration > 604800 ) { return false; }
  clearstatcache( true, $path ); $stat = @stat( $path ); if ( ! $stat ) { return false; }
  $key = hash( 'sha256', wp_json_encode( array( 1, get_current_blog_id(), $post->ID, (int) $post->post_author, $path, array_intersect_key( $stat, array_flip( array( 'dev', 'ino', 'size', 'mtime', 'ctime' ) ) ), (int) $duration ) ) );
  return array( 'path' => $path, 'key' => $key, 'mime' => $types[ $ext ] );
 }
 private static function nonce( $id, $key ) { return wp_create_nonce( 'vwvs_private_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $key ); }
 public static function url( $post, $source ) { return add_query_arg( array( 'action' => 'vwvs_private_video', 'post_id' => $post->ID, 'key' => $source['key'], 'nonce' => self::nonce( $post->ID, $source['key'] ) ), admin_url( 'admin-post.php' ) ); }
 public static function player( $post, $options ) {
  $source = self::source( $post );
  if ( ! $source ) { return '<p class="ui warning message">' . esc_html__( 'This private video needs playback preparation or storage review before it can play.', 'video-share-vod' ) . '</p>'; }
  \VWvideoShare::enqueueUI();
  $poster = Media_Promotions::poster( (int) $post->ID );
  $html = '<section class="vwvs-private-player ui segment"><h3><i class="film icon" aria-hidden="true"></i>' . esc_html__( 'Watch video', 'video-share-vod' ) . '</h3><video' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . ' controls playsinline preload="metadata" style="width:100%;height:auto;max-height:80vh" aria-label="' . esc_attr__( 'Full video', 'video-share-vod' ) . '"><source src="' . esc_url( self::url( $post, $source ) ) . '" type="' . esc_attr( $source['mime'] ) . '"></video></section>';
  return apply_filters( 'videowhisper_vod_player_markup_v1', $html, $post->ID, 'html5', $options );
 }
 public static function serve() {
  if ( headers_sent() ) { exit; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Current user/site/post/source nonce is verified below and native grants are rechecked.
  $f = wp_unslash( $_GET ); $id = is_string( $f['post_id'] ?? null ) && preg_match( '/^[1-9][0-9]{0,9}$/D', $f['post_id'] ) ? (int) $f['post_id'] : 0;
  $s = $id ? self::source( get_post( $id ) ) : false;
  if ( ! $s || ! is_string( $f['key'] ?? null ) || ! is_string( $f['nonce'] ?? null ) || ! hash_equals( $s['key'], $f['key'] ) || ! wp_verify_nonce( $f['nonce'], 'vwvs_private_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $f['key'] ) ) { if ( ! Origin::discard_output() || headers_sent() ) { exit; } nocache_headers(); header( 'Cache-Control: private, no-store' ); status_header( 403 ); exit; }
  $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
  Origin::stream( $s['path'], $s['mime'], false, $method );
 }
}
Private_Delivery::boot();
