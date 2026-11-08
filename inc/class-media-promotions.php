<?php
/** Private promotional preparation; public copies require a separate, explicit approval. */
namespace VideoWhisper\VideoShareVOD;
use VideoWhisper\Media\Private_Origin_V1 as Origin;
use VideoWhisper\Media\Approval_V1 as Approval;
use VideoWhisper\Media\Jobs_V1 as Jobs;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Media_Promotions {
 const APPROVED = '_vwvs_promo_approved_v1';
 public static function boot() {
  Jobs::register( 'vod-promotions', array( __CLASS__, 'work' ) );
  add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
  add_action( 'admin_post_vwvs_promo_generate', array( __CLASS__, 'generate' ) );
  add_action( 'admin_post_vwvs_promo_retry', array( __CLASS__, 'retry_action' ) );
  add_action( 'admin_post_vwvs_promo_approve', array( __CLASS__, 'approve_action' ) );
  add_action( 'admin_post_vwvs_promo_asset', array( __CLASS__, 'preview' ) );
  add_action( 'admin_post_nopriv_vwvs_promo_asset', array( __CLASS__, 'preview' ) );
  add_shortcode( 'videowhisper_video_promotions', array( __CLASS__, 'shortcode' ) );
 }
 private static function id( $v ) { return ( is_int( $v ) || is_string( $v ) ) && preg_match( '/^[1-9][0-9]*$/D', (string) $v ) && (string) (int) $v === (string) $v ? (int) $v : 0; }
 private static function error() { return new \WP_Error( 'vwvs_promotions', __( 'Promotional preparation needs review. The original and private results are retained. Refresh the item and check permissions or hosting tools before trying again.', 'video-share-vod' ) ); }
 public static function source( $id ) {
  $post = get_post( $id ); $o = \VWvideoShare::getOptions();
  if ( ! $post || ( $o['custom_post'] ?? 'video' ) !== $post->post_type || ! Approval::member( (int) $post->post_author ) || ! Approval::member( get_current_user_id() ) || ! current_user_can( 'upload_files' ) || ! current_user_can( 'read_post', $id ) || ! current_user_can( 'edit_post', $id ) || ! Creator_Media::allowed() || ! Private_Delivery::source( $post ) || ! Creator_Media::prepared( $post ) || ! metadata_exists( 'post', $id, '_vwvs_private_origin_v1' ) ) { return false; }
  $path = Origin::file( get_post_meta( $id, 'video-source-file', true ), (int) $post->post_author );
  if ( ! $path ) { return false; }
  return array( 'path' => $path, 'post' => $post, 'fingerprint' => hash( 'sha256', wp_json_encode( array( get_current_blog_id(), (int) $post->post_author, $id, $path, filesize( $path ), hash_file( 'sha256', $path ) ) ) ) );
 }
 public static function request( $id, $poster_at, $start, $seconds ) {
  $s = self::source( $id ); $probe = $s ? Origin::probe( $s['path'], 'video' ) : false;
  if ( ! $probe || ! is_numeric( $poster_at ) || ! is_numeric( $start ) || ! is_numeric( $seconds ) ) { return self::error(); }
  foreach ( array( $poster_at, $start, $seconds ) as $n ) { if ( ! is_finite( (float) $n ) ) { return self::error(); } }
  if ( $poster_at < 0 || $poster_at >= $probe['duration'] || $start < 0 || $start >= $probe['duration'] || $seconds < 0 || $seconds > min( 15, $probe['duration'] / 4 ) || $start + $seconds > $probe['duration'] ) { return self::error(); }
  $payload = array( 'source' => $s['fingerprint'], 'poster_at' => (float) $poster_at, 'start' => (float) $start, 'seconds' => (float) $seconds );
  return Jobs::enqueue( 'vod-promotions', $payload, (int) $s['post']->post_author, $id, hash( 'sha256', wp_json_encode( $payload ) ) );
 }
 public static function work( $job ) {
  $s = self::source( $job['post_id'] ); $p = $job['payload'];
  if ( ! $s || ! is_string( $p['source'] ?? null ) || ! hash_equals( $s['fingerprint'], $p['source'] ) || (int) $s['post']->post_author !== $job['owner_id'] ) { return new \WP_Error( 'source_or_permission' ); }
  $assets = Promotional_Origin_V1::promotions( $s['path'], $job['owner_id'], $job['token'], $p['poster_at'] ?? null, $p['start'] ?? null, $p['seconds'] ?? null );
  if ( ! Jobs::checkpoint( $job, array( $job['post_id'] ) ) ) { return new \WP_Error( 'permission' ); }
  $again = self::source( $job['post_id'] );
  return $assets && $again && hash_equals( $s['fingerprint'], $again['fingerprint'] ) ? array( 'post_id' => $job['post_id'], 'source' => $s['fingerprint'], 'assets' => $assets ) : new \WP_Error( 'preparation' );
 }
 private static function asset( $job, $kind ) {
  if ( ! $job || 'vod-promotions' !== $job['kind'] || 'complete' !== $job['state'] || ! Jobs::can_view( $job ) || ! in_array( $kind, array( 'poster', 'trailer' ), true ) ) { return false; }
  $s = self::source( $job['post_id'] ); $a = $job['result']['assets'][ $kind ] ?? null; $scope = Origin::scope( $job['owner_id'] );
  $path = is_array( $a ) ? Origin::file( $a['path'] ?? null, $job['owner_id'] ) : false;
  if ( ! $s || ! is_string( $job['result']['source'] ?? null ) || ! hash_equals( $s['fingerprint'], $job['result']['source'] ) || ! $scope || ! $path || ! str_starts_with( $path, $scope . '/jobs/' . $job['token'] . '/attempt-' ) || filesize( $path ) !== ( $a['bytes'] ?? null ) || ! is_string( $a['sha256'] ?? null ) || ! hash_equals( $a['sha256'], hash_file( 'sha256', $path ) ) || ( 'poster' === $kind ? 'image/jpeg' : 'video/mp4' ) !== ( $a['mime'] ?? null ) ) { return false; }
  return $a;
 }
 public static function poster( $id ) {
  $aid = get_post_thumbnail_id( $id ); $m = $aid ? get_post_meta( $aid, '_vw_public_promotion_v1', true ) : null;
  if ( ! is_array( $m ) || 'poster' !== ( $m['kind'] ?? '' ) || get_current_blog_id() !== ( $m['site_id'] ?? null ) || $id !== ( $m['post_id'] ?? null ) ) { return ''; }
  $approved = get_post_meta( $m['job_id'] ?? 0, self::APPROVED, true );
  return is_array( $approved ) && 'complete' === ( $approved['state'] ?? '' ) && $aid === ( $approved['attachments']['poster'] ?? null ) ? ( wp_get_attachment_image_url( $aid, 'large' ) ?: '' ) : '';
 }
 public static function preview_url( $job, $kind ) {
  if ( ! self::asset( $job, $kind ) ) { return ''; }
  return add_query_arg( array( 'action' => 'vwvs_promo_asset', 'job_id' => $job['id'], 'kind' => $kind, 'revision' => $job['revision'], 'nonce' => wp_create_nonce( 'vwvs_promo_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $job['id'] . '_' . $job['revision'] . '_' . $kind ) ), admin_url( 'admin-post.php' ) );
 }
 public static function preview() {
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exact actor/site/job/revision nonce checked below before media delivery.
  $f = wp_unslash( $_GET ); $job = Jobs::get( self::id( $f['job_id'] ?? null ) ); $kind = $f['kind'] ?? null;
  $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : ''; $a = is_string( $kind ) ? self::asset( $job, $kind ) : false;
  if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || ! $a || ! is_string( $f['revision'] ?? null ) || $f['revision'] !== $job['revision'] || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vwvs_promo_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $job['id'] . '_' . $job['revision'] . '_' . $kind ) ) { if ( ! Origin::discard_output() || headers_sent() ) { exit; } nocache_headers(); status_header( 403 ); exit; }
  Promotional_Origin_V1::stream( $a['path'], $a['mime'], false, $method );
 }
 /** Publish only checked assets from this immutable job revision; never publish the native item. */
 public static function approve( $id, $revision, $selected, $confirmed ) {
  if ( ! is_array( $selected ) || count( $selected ) > 2 ) { return self::error(); }
  foreach ( $selected as $kind ) { if ( ! is_string( $kind ) || ! in_array( $kind, array( 'poster', 'trailer' ), true ) ) { return self::error(); } }
  $job = Jobs::get( $id ); $s = $job ? self::source( $job['post_id'] ) : false;
  if ( ! $s || ! is_string( $revision ) || $revision !== $job['revision'] || true !== $confirmed || ! is_array( $selected ) || ! $selected || array_diff( $selected, array( 'poster', 'trailer' ) ) || count( $selected ) !== count( array_unique( $selected ) ) || ! Approval::can_review( $s['post'] ) || ( (int) $s['post']->post_author === get_current_user_id() && 'direct' !== Creator_Media::mode() && ! Approval::manages() ) ) { return self::error(); }
  foreach ( $selected as $kind ) { if ( ! self::asset( $job, $kind ) ) { return self::error(); } }
  return Origin::locked( static function() use ( $job, $revision, $selected ) {
   $previous = get_post_meta( $job['id'], self::APPROVED, true );
   if ( is_array( $previous ) ) { return $revision === ( $previous['revision'] ?? '' ) && $selected === ( $previous['selected'] ?? null ) && 'complete' === ( $previous['state'] ?? '' ) ? true : self::error(); }
   // An interrupted publication is held for review; retry cannot create public copies twice.
   if ( ! add_post_meta( $job['id'], self::APPROVED, array( 'state' => 'started', 'revision' => $revision, 'selected' => $selected, 'actor_id' => get_current_user_id(), 'at' => time() ), true ) ) { return self::error(); }
   $started = get_post_meta( $job['id'], self::APPROVED, true ); $attachments = array();
   foreach ( $selected as $kind ) {
    clean_post_cache( $job['id'] ); $fresh = Jobs::get( $job['id'] );
    if ( ! $fresh || 'complete' !== $fresh['state'] || $fresh['revision'] !== $revision || get_post_meta( $job['id'], self::APPROVED, true ) !== $started ) { return self::error(); }
    $asset = self::asset( $fresh, $kind ); if ( ! $asset ) { return self::error(); }
    $up = wp_upload_dir(); $folder = $up['path'] ?? ''; $root = $up['basedir'] ?? '';
    if ( ! empty( $up['error'] ) || ! $folder || ! $root || ! Origin::capacity( $asset['bytes'] * 2 + 1048576 ) || is_link( $folder ) || wp_normalize_path( (string) realpath( $folder ) ) !== wp_normalize_path( $folder ) ) { return self::error(); }
    $name = 'approved-promotion-' . wp_generate_uuid4() . ( 'poster' === $kind ? '.jpg' : '.mp4' ); $path = trailingslashit( $folder ) . $name;
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- Exact approved local asset, unique filename, followed by complete byte comparison.
    if ( file_exists( $path ) || ! copy( $asset['path'], $path ) || ! hash_equals( $asset['sha256'], hash_file( 'sha256', $path ) ) ) { return self::error(); }
    $post = get_post( $job['post_id'] );
    $aid = wp_insert_attachment( array( 'post_author' => $job['owner_id'], 'post_parent' => 0, 'post_status' => 'inherit', 'post_mime_type' => $asset['mime'], 'post_title' => $post->post_title ), $path, 0, true );
    if ( is_wp_error( $aid ) || ! $aid ) { return self::error(); }
    require_once ABSPATH . 'wp-admin/includes/image.php'; require_once ABSPATH . 'wp-admin/includes/media.php';
    wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $path ) );
    update_post_meta( $aid, '_vw_public_promotion_v1', array( 'site_id' => get_current_blog_id(), 'post_id' => $job['post_id'], 'job_id' => $job['id'], 'actor_id' => get_current_user_id(), 'approved_at' => time(), 'kind' => $kind ) );
    $attachments[ $kind ] = (int) $aid;
    if ( 'trailer' === $kind ) { $r = Public_Preview::set( $job['post_id'], $aid, true, wp_create_nonce( 'vwvs_public_preview_' . $job['post_id'] ) ); if ( is_wp_error( $r ) ) { return self::error(); } }
    else {
     if ( ! set_post_thumbnail( $job['post_id'], $aid ) ) { return self::error(); }
     if ( class_exists( '\VideoWhisper\PaidContent\Library_Poster' ) ) { $r = \VideoWhisper\PaidContent\Library_Poster::set( $job['post_id'], true, wp_create_nonce( 'vwpm_library_poster_' . $job['post_id'] ) ); if ( is_wp_error( $r ) ) { return self::error(); } }
    }
   }
   return false !== update_post_meta( $job['id'], self::APPROVED, array( 'state' => 'complete', 'revision' => $revision, 'selected' => $selected, 'attachments' => $attachments, 'actor_id' => get_current_user_id(), 'at' => time() ), $started ) ? true : self::error();
  } );
 }
 public static function boxes() { $o = \VWvideoShare::getOptions(); add_meta_box( 'vwvs-promotions', __( 'Public poster and trailer', 'video-share-vod' ), array( __CLASS__, 'box' ), $o['custom_post'] ?? 'video', 'normal', 'high' ); }
 public static function box( $post ) { echo wp_kses( self::panel( $post->ID, true ), self::html() ); }
 private static function html() { $tags = wp_kses_allowed_html( 'post' ); foreach ( array( 'form' => array( 'method', 'action' ), 'input' => array( 'type', 'name', 'value', 'min', 'max', 'step', 'required', 'checked' ), 'button' => array( 'type', 'name', 'value', 'class', 'formaction', 'formmethod' ), 'video' => array( 'controls', 'preload', 'src', 'style' ), 'img' => array( 'src', 'alt', 'style' ), 'label' => array(), 'fieldset' => array(), 'legend' => array() ) as $tag => $attrs ) { foreach ( $attrs as $attr ) { $tags[ $tag ][ $attr ] = true; } } return $tags; }
 public static function shortcode( $atts ) { \VWvideoShare::enqueueUI(); $atts = shortcode_atts( array( 'post_id' => 0 ), $atts ); return self::panel( self::id( $atts['post_id'] ), false ); }
 private static function action_url( $action, $id, $revision = '' ) { return wp_nonce_url( add_query_arg( array( 'action' => $action, 'item_id' => $id, 'revision' => $revision ), admin_url( 'admin-post.php' ) ), $action . '_' . $id . '_' . $revision, 'vwvs_promo_nonce' ); }
 public static function panel( $id, $native = false ) {
  $s = self::source( $id ); if ( ! $s ) { return ''; }
  $html = '<section class="ui segment vwvs-promotions"><h3><i class="image icon" aria-hidden="true"></i>' . esc_html__( 'Public poster and trailer', 'video-share-vod' ) . '</h3><p>' . esc_html__( 'Prepare private promotional files, review them here, then choose which may be public. The full video keeps its existing access rules.', 'video-share-vod' ) . '</p>';
  $url = self::action_url( 'vwvs_promo_generate', $id );
  $html .= $native ? '<div>' : '<form class="ui form" method="post" action="' . esc_url( $url ) . '">';
  $html .= '<p><label>' . esc_html__( 'Poster position in seconds', 'video-share-vod' ) . ' <input type="number" min="0" step="0.1" name="vwvs_poster_at" value="0"></label></p><p><label>' . esc_html__( 'Trailer start in seconds', 'video-share-vod' ) . ' <input type="number" min="0" step="0.1" name="vwvs_trailer_start" value="0"></label></p><p><label>' . esc_html__( 'Trailer length in seconds', 'video-share-vod' ) . ' <input type="number" min="0" max="15" step="0.1" name="vwvs_trailer_seconds" value="0"></label></p><p>' . esc_html__( 'Use zero for a poster only. A trailer may be up to 15 seconds and one quarter of the full video, whichever is shorter.', 'video-share-vod' ) . '</p><button class="button ui small button" type="submit" name="action" value="vwvs_promo_generate" formmethod="post" formaction="' . esc_url( $url ) . '"><i class="cogs icon" aria-hidden="true"></i>' . esc_html__( 'Prepare private previews', 'video-share-vod' ) . '</button>' . ( $native ? '</div>' : '</form>' );
  foreach ( Jobs::list_jobs( (int) $s['post']->post_author ) as $job ) {
   if ( 'vod-promotions' !== $job['kind'] || $id !== $job['post_id'] ) { continue; }
   $html .= '<div class="ui segment"><p>' . esc_html( Media_Workflow_Admin::state( $job['state'] ) ) . '</p>';
   if ( 'failed' === $job['state'] && ( get_current_user_id() === $job['actor_id'] || Approval::manages() ) ) {
    $url = self::action_url( 'vwvs_promo_retry', $job['id'], $job['revision'] );
    $html .= '<p>' . esc_html__( 'Check the retained source, current permissions and hosting tools, then retry preparation.', 'video-share-vod' ) . '</p>' . ( $native ? '<div>' : '<form class="ui form" method="post" action="' . esc_url( $url ) . '">' ) . '<button class="button ui small button" type="submit" name="action" value="vwvs_promo_retry" formmethod="post" formaction="' . esc_url( $url ) . '">' . esc_html__( 'Retry preparation', 'video-share-vod' ) . '</button>' . ( $native ? '</div>' : '</form>' );
   }
   if ( 'complete' === $job['state'] ) {
    foreach ( array( 'poster', 'trailer' ) as $kind ) { $url = self::preview_url( $job, $kind ); if ( $url ) { $html .= 'poster' === $kind ? '<img style="max-width:100%;max-height:260px" src="' . esc_url( $url ) . '" alt="' . esc_attr__( 'Private poster for review', 'video-share-vod' ) . '">' : '<video style="max-width:100%;max-height:260px" controls preload="metadata" src="' . esc_url( $url ) . '"></video>'; } }
    if ( get_post_meta( $job['id'], self::APPROVED, true ) ) { $r = get_post_meta( $job['id'], self::APPROVED, true ); $html .= '<p>' . esc_html( 'complete' === ( $r['state'] ?? '' ) ? __( 'Selected promotional copies were approved for public use.', 'video-share-vod' ) : __( 'Public approval was interrupted. Review the Media Library and current preview settings before continuing.', 'video-share-vod' ) ) . '</p>'; }
    elseif ( Approval::can_review( $s['post'] ) && ( (int) $s['post']->post_author !== get_current_user_id() || 'direct' === Creator_Media::mode() || Approval::manages() ) ) {
     $url = self::action_url( 'vwvs_promo_approve', $job['id'], $job['revision'] ); $html .= $native ? '<div>' : '<form class="ui form" method="post" action="' . esc_url( $url ) . '">';
     foreach ( array( 'poster', 'trailer' ) as $kind ) { if ( self::asset( $job, $kind ) ) { $html .= '<p><label><input type="checkbox" name="vwvs_public_assets[' . esc_attr( $job['id'] ) . '][]" value="' . esc_attr( $kind ) . '"> ' . esc_html( 'poster' === $kind ? __( 'Publish this poster', 'video-share-vod' ) : __( 'Publish this trailer', 'video-share-vod' ) ) . '</label></p>'; } }
     $html .= '<p><label><input type="checkbox" name="vwvs_public_confirm[' . esc_attr( $job['id'] ) . ']" value="1"> ' . esc_html__( 'I approve the selected files for public use. Anyone with their links can view them; shared or cached copies may remain available.', 'video-share-vod' ) . '</label></p><button class="button button-primary ui small primary button" type="submit" name="action" value="vwvs_promo_approve" formmethod="post" formaction="' . esc_url( $url ) . '"><i class="check icon" aria-hidden="true"></i>' . esc_html__( 'Approve selected public previews', 'video-share-vod' ) . '</button>' . ( $native ? '</div>' : '</form>' );
    } else { $html .= '<p>' . esc_html__( 'Ask a reviewer to approve public promotional copies.', 'video-share-vod' ) . '</p>'; }
   }
   $html .= '</div>';
  }
  if ( current_user_can( 'manage_options' ) ) { $html .= '<p><a href="' . esc_url( admin_url( 'options-general.php?page=vw-media-workflow&section=jobs' ) ) . '">' . esc_html__( 'Preparation status and approval settings', 'video-share-vod' ) . '</a></p>'; }
  return $html . '</section>';
 }
 private static function form( $action ) {
  if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) { wp_die( esc_html__( 'Use the media review form to continue.', 'video-share-vod' ), '', array( 'response' => 405 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked immediately below.
  $q = wp_unslash( $_GET ); $id = self::id( $q['item_id'] ?? null ); $revision = $q['revision'] ?? '';
  if ( ! $id || ! is_string( $revision ) ) { wp_die( esc_html__( 'Invalid media review request.', 'video-share-vod' ), '', array( 'response' => 400 ) ); }
  check_admin_referer( $action . '_' . $id . '_' . $revision, 'vwvs_promo_nonce' ); return array( $id, $revision, wp_unslash( $_POST ) );
 }
 public static function generate() {
  list( $id, $revision, $f ) = self::form( 'vwvs_promo_generate' ); $r = self::request( $id, $f['vwvs_poster_at'] ?? null, $f['vwvs_trailer_start'] ?? null, $f['vwvs_trailer_seconds'] ?? null );
  if ( is_wp_error( $r ) ) { wp_die( esc_html( $r->get_error_message() ), '', array( 'response' => 409 ) ); } wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ); exit;
 }
 public static function retry_action() {
  list( $id, $revision ) = self::form( 'vwvs_promo_retry' ); $job = Jobs::get( $id );
  if ( ! $job || ! self::source( $job['post_id'] ) || $revision !== $job['revision'] || true !== Jobs::retry( $id ) ) { wp_die( esc_html( self::error()->get_error_message() ), '', array( 'response' => 409 ) ); }
  wp_safe_redirect( get_edit_post_link( $job['post_id'], 'raw' ) ); exit;
 }
 public static function approve_action() {
  list( $id, $revision, $f ) = self::form( 'vwvs_promo_approve' ); $r = self::approve( $id, $revision, $f['vwvs_public_assets'][ $id ] ?? null, '1' === ( $f['vwvs_public_confirm'][ $id ] ?? null ) );
  if ( is_wp_error( $r ) ) { wp_die( esc_html( $r->get_error_message() ), '', array( 'response' => 409 ) ); } $job = Jobs::get( $id ); wp_safe_redirect( get_edit_post_link( $job['post_id'], 'raw' ) ); exit;
 }
}
Media_Promotions::boot();
