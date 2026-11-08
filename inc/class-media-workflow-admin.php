<?php
/** Native administration for shared media review; this plugin remains independently usable. */
namespace VideoWhisper\VideoShareVOD;
use VideoWhisper\Media\Approval_V1 as Approval;
use VideoWhisper\Media\Jobs_V1 as Jobs;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Media_Workflow_Admin {
 public static function boot() {
  if ( ! Approval::ui( 'video-share-vod' ) ) { return; }
  Media_Privacy_Admin::boot();
  add_action( 'admin_menu', static function() { add_options_page( __( 'Media workflow', 'video-share-vod' ), __( 'Media workflow', 'video-share-vod' ), 'manage_options', 'vw-media-workflow', array( __CLASS__, 'page' ) ); } );
  add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
  add_action( 'admin_post_vw_media_approve_v1', array( __CLASS__, 'approve' ) );
  add_action( 'admin_post_vw_media_job_retry_v1', array( __CLASS__, 'retry' ) );
  add_action( 'show_user_profile', array( __CLASS__, 'profile' ) ); add_action( 'edit_user_profile', array( __CLASS__, 'profile' ) );
  add_action( 'personal_options_update', array( __CLASS__, 'save_profile' ) ); add_action( 'edit_user_profile_update', array( __CLASS__, 'save_profile' ) );
  add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
 }
 public static function url() { return admin_url( 'options-general.php?page=vw-media-workflow' ); }
 public static function notice() {
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation, no setting is changed here.
  $page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
  if ( current_user_can( 'manage_options' ) && in_array( $page, array( 'paid-membership', 'video-share', 'video-share-creator', 'recorder' ), true ) ) { echo '<div class="notice notice-info"><p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review publishing approval modes and background preparation', 'video-share-vod' ) . '</a></p></div>'; }
 }
 private static function labels() { return array( 'native' => __( 'Keep each plugin’s current review setting', 'video-share-vod' ), 'roles' => __( 'Automatically approve selected roles and approved users', 'video-share-vod' ), 'moderated' => __( 'Review everyone except administrators and approved users', 'video-share-vod' ), 'none' => __( 'No moderation: testing or trusted sites', 'video-share-vod' ) ); }
 private static function values( $p ) {
  $labels = self::labels(); echo '<p><strong>' . esc_html( $labels[ $p['mode'] ] ?? __( 'Review required', 'video-share-vod' ) ) . '</strong></p>';
  if ( 'roles' === $p['mode'] ) { echo '<ul>'; foreach ( $p['roles'] as $id ) { $r = get_role( $id ); echo '<li>' . esc_html( $r ? translate_user_role( wp_roles()->roles[ $id ]['name'] ) : $id ) . '</li>'; } echo '</ul>'; }
 }
 public static function page() {
  if ( ! Approval::manages() ) { wp_die( esc_html__( 'You do not have permission to manage media approval.', 'video-share-vod' ), '', array( 'response' => 403 ) ); }
  $ticket = ''; $message = '';
  if ( ! Media_Privacy_Admin::posted() && 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
   check_admin_referer( 'vw_media_policy_v1' ); $form = wp_unslash( $_POST );
   if ( isset( $form['apply'], $form['ticket'] ) && is_string( $form['ticket'] ) ) { $result = Approval::apply( $form['ticket'] ); $message = true === $result ? __( 'Approval settings saved.', 'video-share-vod' ) : __( 'Settings changed or the preview expired. Review the current settings and try again.', 'video-share-vod' ); }
   elseif ( isset( $form['preview'] ) ) { $result = Approval::preview( array( 'mode' => $form['mode'] ?? '', 'roles' => $form['roles'] ?? array() ) ); if ( ! is_wp_error( $result ) ) { $ticket = $result; } else { $message = __( 'Choose a valid approval mode and roles.', 'video-share-vod' ); } }
  }
  echo '<div class="wrap"><h1>' . esc_html__( 'Media workflow', 'video-share-vod' ) . '</h1>';
  if ( $message ) { echo '<div class="notice notice-info"><p>' . esc_html( $message ) . '</p></div>'; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, allowlisted native administration navigation.
  $section = isset( $_GET['section'] ) && is_string( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'approval';
  if ( ! in_array( $section, array( 'approval', 'jobs', 'privacy' ), true ) ) { $section = 'approval'; }
  if ( Media_Privacy_Admin::posted() ) { $section = 'privacy'; }
  $tabs = array( 'approval' => __( 'Publishing approval', 'video-share-vod' ), 'jobs' => __( 'Preparation jobs', 'video-share-vod' ), 'privacy' => __( 'Privacy and retention', 'video-share-vod' ) );
  echo '<nav class="nav-tab-wrapper">'; foreach ( $tabs as $key => $label ) { echo '<a class="nav-tab' . ( $section === $key ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'section', $key, self::url() ) ) . '">' . esc_html( $label ) . '</a>'; } echo '</nav>';
  if ( 'privacy' === $section ) { Media_Privacy_Admin::section(); echo '</div>'; return; }
  if ( 'jobs' === $section ) { self::jobs_section(); echo '</div>'; return; }
  echo '<section id="vw-review"><h2>' . esc_html__( 'Publishing approval', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'These settings cover registered video and audio destinations and posts made by the shared creator workspace. Native upload, publishing, ownership and audience permissions still apply. Picture Gallery and other destinations keep their own review settings.', 'video-share-vod' ) . '</p><h3>' . esc_html__( 'Current setting', 'video-share-vod' ) . '</h3>';
  $current = Approval::policy(); self::values( $current );
  if ( $ticket ) {
   echo '<h3>' . esc_html__( 'Proposed setting', 'video-share-vod' ) . '</h3>'; self::values( array( 'mode' => $form['mode'], 'roles' => $form['roles'] ?? array() ) );
   echo '<p>' . esc_html__( 'This changes future publishing. Earlier drafts and published items are retained. Individual approvals remain until revoked from the user’s profile.', 'video-share-vod' ) . '</p><form method="post">'; wp_nonce_field( 'vw_media_policy_v1' ); echo '<input type="hidden" name="ticket" value="' . esc_attr( $ticket ) . '"><button class="button button-primary" name="apply" value="1">' . esc_html__( 'Apply reviewed settings', 'video-share-vod' ) . '</button> <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Cancel', 'video-share-vod' ) . '</a></form>';
  } else {
   $selected = $current['configured'] ? $current['mode'] : 'roles'; echo '<form method="post">'; wp_nonce_field( 'vw_media_policy_v1' );
   foreach ( self::labels() as $key => $label ) { echo '<p><label><input type="radio" name="mode" value="' . esc_attr( $key ) . '"' . checked( $selected, $key, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
   echo '<fieldset><legend>' . esc_html__( 'Automatically approved roles', 'video-share-vod' ) . '</legend>';
   foreach ( wp_roles()->roles as $key => $role ) { echo '<p><label><input type="checkbox" name="roles[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $current['roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $role['name'] ) ) . '</label></p>'; }
   echo '</fieldset><p>' . esc_html__( 'Administrators and editors are the recommended starting roles. Changing approval never grants a WordPress role or bypasses a plugin’s publishing rules.', 'video-share-vod' ) . '</p><button class="button button-primary" name="preview" value="1">' . esc_html__( 'Review changes', 'video-share-vod' ) . '</button></form>';
  }
  echo '</section></div>';
 }
 public static function jobs_section() {
  echo '<section id="vw-jobs"><h2>' . esc_html__( 'Preparation jobs', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Originals and private preparation results are retained. A completed job does not approve public posters or trailers.', 'video-share-vod' ) . '</p>';
  if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) { echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Automatic WordPress cron is disabled on this site. Configure a hosting cron task to run due WordPress events so preparation can continue in the background.', 'video-share-vod' ) . '</p></div>'; }
  echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Item', 'video-share-vod' ) . '</th><th>' . esc_html__( 'Status', 'video-share-vod' ) . '</th><th>' . esc_html__( 'Actions', 'video-share-vod' ) . '</th></tr></thead><tbody>';
  foreach ( Jobs::list_jobs() as $job ) {
   echo '<tr><td>' . esc_html( $job['id'] ) . '</td><td>' . esc_html( self::state( $job['state'] ) ) . '</td><td>';
   if ( $job['post_id'] && current_user_can( 'edit_post', $job['post_id'] ) ) { echo '<a class="button" href="' . esc_url( get_edit_post_link( $job['post_id'], 'raw' ) ) . '">' . esc_html__( 'Review item', 'video-share-vod' ) . '</a> '; }
   if ( 'failed' === $job['state'] ) { echo '<p>' . esc_html__( 'Preparation stopped. Check hosting tools, destination permissions and the retained source before retrying.', 'video-share-vod' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vw_media_job_retry_v1"><input type="hidden" name="job_id" value="' . esc_attr( $job['id'] ) . '"><input type="hidden" name="revision" value="' . esc_attr( $job['revision'] ) . '">'; wp_nonce_field( 'vw_media_job_retry_' . $job['id'] ); echo '<button class="button">' . esc_html__( 'Retry preparation', 'video-share-vod' ) . '</button></form>'; }
   echo '</td></tr>';
  }
  echo '</tbody></table></section>';
 }
 public static function state( $key ) { $labels = array( 'queued' => __( 'Waiting for preparation', 'video-share-vod' ), 'processing' => __( 'Preparing', 'video-share-vod' ), 'complete' => __( 'Ready for review', 'video-share-vod' ), 'failed' => __( 'Needs attention', 'video-share-vod' ), 'retained' => __( 'Retained record', 'video-share-vod' ) ); return $labels[ $key ] ?? __( 'Needs attention', 'video-share-vod' ); }
 public static function boxes() { foreach ( Approval::providers() as $provider ) { add_meta_box( 'vw-media-review', __( 'Publishing approval', 'video-share-vod' ), array( __CLASS__, 'box' ), $provider['type'], 'side', 'high' ); } }
 public static function box( $post ) {
  if ( ! Approval::provider( $post ) ) { return; }
  echo '<p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review site approval settings', 'video-share-vod' ) . '</a></p>';
  if ( ! Approval::ready( $post ) ) { echo '<p>' . esc_html__( 'Prepare the retained source before approving publication.', 'video-share-vod' ) . '</p>'; return; }
  if ( ! in_array( $post->post_status, array( 'draft', 'pending', 'private' ), true ) || ! Approval::can_review( $post ) ) { return; }
  foreach ( array( false, true ) as $future ) {
   if ( $future && ( ! Approval::manages() || ! current_user_can( 'edit_user', (int) $post->post_author ) || ! Approval::member( (int) $post->post_author ) ) ) { continue; }
   $url = wp_nonce_url( add_query_arg( array( 'action' => 'vw_media_approve_v1', 'post_id' => $post->ID, 'future' => $future ? '1' : '0' ), admin_url( 'admin-post.php' ) ), 'vw_media_approve_' . $post->ID . '_' . ( $future ? '1' : '0' ), 'vw_media_approve_nonce' );
   echo '<p><button class="button" type="submit" name="action" value="vw_media_approve_v1" formmethod="post" formaction="' . esc_url( $url ) . '">' . esc_html( $future ? __( 'Approve and allow future publishing', 'video-share-vod' ) : __( 'Approve this item', 'video-share-vod' ) ) . '</button></p>';
  }
  echo '<p>' . esc_html__( 'Future approval can be revoked from the creator’s user profile. Earlier drafts are not published automatically.', 'video-share-vod' ) . '</p>';
 }
 public static function approve() {
  if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) { wp_die( esc_html__( 'Use the media review form to continue.', 'video-share-vod' ), '', array( 'response' => 405 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below, before changing anything.
  $f = wp_unslash( $_GET ); $id = self::id( $f['post_id'] ?? null ); $future = $f['future'] ?? null;
  if ( ! $id || ! in_array( $future, array( '0', '1' ), true ) ) { wp_die( esc_html__( 'Invalid review request.', 'video-share-vod' ), '', array( 'response' => 400 ) ); }
  check_admin_referer( 'vw_media_approve_' . $id . '_' . $future, 'vw_media_approve_nonce' ); $r = Approval::approve( $id, '1' === $future );
  if ( is_wp_error( $r ) ) { wp_die( esc_html__( 'Review the item and creator’s profile before trying again. The item may already be published; no second copy was created.', 'video-share-vod' ), '', array( 'response' => 409 ) ); }
  wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ); exit;
 }
 public static function id( $v ) { return ( is_int( $v ) || is_string( $v ) ) && preg_match( '/^[1-9][0-9]*$/D', (string) $v ) && (string) (int) $v === (string) $v ? (int) $v : 0; }
 public static function retry() {
  $form = wp_unslash( $_POST ); $id = self::id( $form['job_id'] ?? null ); check_admin_referer( 'vw_media_job_retry_' . $id ); $job = Jobs::get( $id ); $rev = isset( $form['revision'] ) && is_string( $form['revision'] ) ? $form['revision'] : '';
  if ( ! $job || ! hash_equals( $job['revision'], $rev ) || true !== Jobs::retry( $id ) ) { wp_die( esc_html__( 'This job changed or cannot be retried by this account. Refresh its status.', 'video-share-vod' ), '', array( 'response' => 409 ) ); }
  wp_safe_redirect( add_query_arg( 'section', 'jobs', self::url() ) ); exit;
 }
 public static function profile( $user ) {
  if ( ! Approval::manages() || ! Approval::member( (int) $user->ID ) || ! current_user_can( 'edit_user', $user->ID ) ) { return; }
  echo '<h2>' . esc_html__( 'Media publishing approval', 'video-share-vod' ) . '</h2><p><label><input type="checkbox" name="vw_media_trusted" value="1"' . checked( Approval::trusted( (int) $user->ID ), true, false ) . '> ' . esc_html__( 'Allow this user’s future media publishing without moderation', 'video-share-vod' ) . '</label></p><p>' . esc_html__( 'Clear this approval to return the user to the site’s approval mode. Publishing and upload permissions still apply. Earlier drafts and published items are retained.', 'video-share-vod' ) . '</p><p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review site approval settings', 'video-share-vod' ) . '</a></p>';
  wp_nonce_field( 'vw_media_trust_' . $user->ID, 'vw_media_trust_nonce' ); echo '<input type="hidden" name="vw_media_trust_before" value="' . esc_attr( hash( 'sha256', serialize( get_user_meta( $user->ID, 'vw_media_trust_s' . get_current_blog_id(), true ) ) ) ) . '">';
 }
 public static function save_profile( $id ) {
  if ( ! isset( $_POST['vw_media_trust_before'] ) ) { return; }
  $f = wp_unslash( $_POST ); $nonce = $f['vw_media_trust_nonce'] ?? null;
  if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vw_media_trust_' . $id ) || ! is_string( $f['vw_media_trust_before'] ) || ( isset( $f['vw_media_trusted'] ) && '1' !== $f['vw_media_trusted'] ) || true !== Approval::set_trust( (int) $id, isset( $f['vw_media_trusted'] ), $f['vw_media_trust_before'] ) ) { wp_die( esc_html__( 'The approval changed or could not be saved. Reload the user’s profile and review it again.', 'video-share-vod' ), '', array( 'response' => 409 ) ); }
 }
}
Media_Workflow_Admin::boot();
