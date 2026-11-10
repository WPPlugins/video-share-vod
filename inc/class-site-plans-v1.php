<?php
/** Retained plan-rule privacy when the optional membership provider is unavailable. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\\Site_Plans_V1', false ) ) {
final class Site_Plans_V1 {
 private static $providers = array();
 public static function register( $type, $guard ) {
  if ( ! is_string( $type ) || ! preg_match( '/^[a-z0-9_-]{1,20}$/D', $type ) || ! is_callable( $guard ) ) { return; }
  self::$providers[ $type ] = $guard;
  add_filter( 'rest_prepare_' . $type, array( __CLASS__, 'rest' ), 1001, 3 );
 }
 public static function boot() {
  add_filter( 'the_content', array( __CLASS__, 'body' ), -1 );
  add_filter( 'get_the_excerpt', array( __CLASS__, 'excerpt' ), -1, 2 );
  add_action( 'template_redirect', array( __CLASS__, 'headers' ), 0 );
 }
 private static function marked( $post ) {
  if ( ! $post instanceof \WP_Post || ! isset( self::$providers[ $post->post_type ] ) ) { return false; }
  $rules = get_post_meta( $post->ID, '_vwpm_site_plans_v1', true ); return '' !== $rules && array() !== $rules;
 }
 /** A current MP renderer retains native purchase confirmation; otherwise only the native guard can permit a body. */
 private static function hide( $post ) {
  if ( ! self::marked( $post ) || is_callable( array( '\\VideoWhisper\\PaidContent\\Site_Memberships', 'media_access_v1' ) ) ) { return false; }
  try { return true !== call_user_func( self::$providers[ $post->post_type ], $post ); } catch ( \Throwable $error ) { return true; }
 }
 public static function body( $body ) { return self::hide( get_post() ) ? '' : $body; }
 public static function excerpt( $excerpt, $post = null ) { return self::hide( get_post( $post ) ) ? '' : $excerpt; }
 public static function headers() {
  $post = get_queried_object(); if ( ! self::marked( $post ) ) { return; }
  if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
  if ( ! headers_sent() ) { nocache_headers(); }
 }
 public static function rest( $response, $post, $request ) {
  if ( ! self::hide( $post ) || ( 'edit' === $request->get_param( 'context' ) && current_user_can( 'edit_post', $post->ID ) ) ) { return $response; }
  $data = $response->get_data();
  foreach ( array( 'content', 'excerpt' ) as $key ) { if ( is_array( $data[ $key ] ?? null ) ) { foreach ( array( 'rendered', 'raw' ) as $field ) { if ( array_key_exists( $field, $data[ $key ] ) ) { $data[ $key ][ $field ] = ''; } } if ( array_key_exists( 'protected', $data[ $key ] ) ) { $data[ $key ]['protected'] = true; } } }
  $response->set_data( $data ); return $response;
 }
}
Site_Plans_V1::boot();
}
