<?php
/** Localized native privacy tools and a reviewed, non-destructive retention policy. */
namespace VideoWhisper\VideoShareVOD;
use VideoWhisper\Media\Privacy_V1 as Privacy;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Media_Privacy_Admin {
 public static function boot() {
  add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) ); add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
  add_action( 'admin_init', static function() { if ( function_exists( 'wp_add_privacy_policy_content' ) ) { wp_add_privacy_policy_content( 'VideoWhisper', '<p>' . esc_html__( 'Media workflows store creator and reviewer references, job status, source associations and publishing approvals on this site. Export Personal Data includes permitted workflow details without server paths, credentials or other people’s content. Erase Personal Data minimizes workflow copies, revokes individual future-publishing approval and stops pending jobs. Originals, prepared media, native content, purchases, access grants and necessary ownership/public-approval evidence are retained for separate native review. Finished workflow details are kept unless the administrator enables age-based minimization.', 'video-share-vod' ) . '</p>' ); } } );
 }
 public static function exporter( $items ) { $items['vw-media-workflow'] = array( 'exporter_friendly_name' => __( 'Media jobs and publishing approvals', 'video-share-vod' ), 'callback' => array( __CLASS__, 'export_data' ) ); return $items; }
 public static function eraser( $items ) { $items['vw-media-workflow'] = array( 'eraser_friendly_name' => __( 'Media jobs and publishing approvals', 'video-share-vod' ), 'callback' => array( __CLASS__, 'erase_data' ) ); return $items; }
 private static function error() { return new \WP_Error( 'vw_media_privacy', __( 'The workflow record changed or this privacy batch expired. Restart the WordPress privacy request to review the remaining records.', 'video-share-vod' ) ); }
 public static function export_data( $email, $page = 1 ) {
  $result = Privacy::export( $email, $page ); if ( is_wp_error( $result ) ) { return self::error(); }
  $labels = array( 'record_type' => __( 'Record type', 'video-share-vod' ), 'role' => __( 'Your relationship', 'video-share-vod' ), 'state' => __( 'Workflow state', 'video-share-vod' ), 'created' => __( 'Created timestamp', 'video-share-vod' ), 'updated' => __( 'Updated timestamp', 'video-share-vod' ), 'job_id' => __( 'Job identifier', 'video-share-vod' ), 'item_id' => __( 'Content identifier', 'video-share-vod' ), 'operation' => __( 'Operation key', 'video-share-vod' ), 'title' => __( 'Workflow title', 'video-share-vod' ), 'description' => __( 'Workflow description', 'video-share-vod' ), 'retention_days' => __( 'Retention days', 'video-share-vod' ), 'retained' => __( 'Retention', 'video-share-vod' ) );
  $data = array();
  foreach ( $result['rows'] as $row ) {
   $fields = array(); foreach ( $row['values'] as $key => $value ) { if ( ! isset( $labels[ $key ] ) ) { continue; } if ( 'retained' === $key ) { $value = __( 'Minimal ownership, source and approval references are retained with native content.', 'video-share-vod' ); } elseif ( 'role' === $key ) { $value = 'owner' === $value ? __( 'Content owner', 'video-share-vod' ) : __( 'Workflow or approval actor', 'video-share-vod' ); } $fields[] = array( 'name' => $labels[ $key ], 'value' => is_scalar( $value ) ? esc_html( (string) $value ) : '' ); }
   $data[] = array( 'group_id' => 'vw-media-workflow', 'group_label' => __( 'Media jobs and publishing approvals', 'video-share-vod' ), 'item_id' => 'vw-media-' . get_current_blog_id() . '-' . $row['id'], 'data' => $fields );
  }
  return array( 'data' => $data, 'done' => $result['done'] );
 }
 public static function erase_data( $email, $page = 1 ) {
  $result = Privacy::erase( $email, $page ); if ( is_wp_error( $result ) ) { return self::error(); }
  $result['messages'] = $result['items_retained'] ? array( __( 'Workflow details were minimized and individual future-publishing approval was revoked where applicable. Pending work is stopped. Originals, prepared media, native content, purchases, access grants and minimal ownership/public-approval evidence remain for separate native review.', 'video-share-vod' ) ) : array(); return $result;
 }
 private static function choices() { return array( '0' => __( 'Keep workflow details', 'video-share-vod' ), '30' => __( 'Minimize finished-job details after 30 days', 'video-share-vod' ), '90' => __( 'Minimize finished-job details after 90 days', 'video-share-vod' ), '365' => __( 'Minimize finished-job details after 365 days', 'video-share-vod' ) ); }
 public static function posted() { return isset( $_POST['vw_media_retention_form'] ); }
 public static function section() {
  if ( ! \VideoWhisper\Media\Approval_V1::manages() ) { return; }
  $ticket = ''; $message = ''; $form = array();
  if ( self::posted() ) {
   check_admin_referer( 'vw_media_retention_v1', 'vw_media_retention_nonce' ); $form = wp_unslash( $_POST );
   if ( isset( $form['vw_media_retention_apply'] ) ) { $r = Privacy::apply( $form['ticket'] ?? null ); $message = true === $r ? __( 'Retention settings saved.', 'video-share-vod' ) : __( 'The retention setting changed or this preview expired. Review the current setting and try again.', 'video-share-vod' ); }
   else { $r = Privacy::preview( $form['days'] ?? null ); if ( ! is_wp_error( $r ) ) { $ticket = $r; } else { $message = __( 'Choose a valid retention setting.', 'video-share-vod' ); } }
  }
  echo '<section id="vw-privacy"><h2>' . esc_html__( 'Privacy and retention', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Use the native WordPress tools for confirmed personal-data requests. Workflow exports omit server paths and credentials. Erasure minimizes workflow copies and stops pending work; native content and media remain available for ownership and retention review.', 'video-share-vod' ) . '</p><p><a class="button" href="' . esc_url( admin_url( 'export-personal-data.php' ) ) . '">' . esc_html__( 'Export Personal Data', 'video-share-vod' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'erase-personal-data.php' ) ) . '">' . esc_html__( 'Erase Personal Data', 'video-share-vod' ) . '</a> <a href="' . esc_url( admin_url( 'options-privacy.php' ) ) . '">' . esc_html__( 'Privacy policy guide', 'video-share-vod' ) . '</a></p>';
  if ( $message ) { echo '<div class="notice notice-info inline"><p>' . esc_html( $message ) . '</p></div>'; }
  $choices = self::choices(); $current = (string) Privacy::policy()['days'];
  echo '<p><strong>' . esc_html__( 'Current setting', 'video-share-vod' ) . '</strong>: ' . esc_html( $choices[ $current ] ) . '</p><p>' . esc_html__( 'Minimization keeps originals, prepared files, saved content, prices and access grants. It removes redundant workflow details and disables replay or retry from retained job records. Active jobs are excluded. The source associations needed to prevent duplicate publishing remain.', 'video-share-vod' ) . '</p><form method="post"><input type="hidden" name="vw_media_retention_form" value="1">'; wp_nonce_field( 'vw_media_retention_v1', 'vw_media_retention_nonce' );
  if ( $ticket ) {
   echo '<p><strong>' . esc_html__( 'Proposed setting', 'video-share-vod' ) . '</strong>: ' . esc_html( $choices[ $form['days'] ] ) . '</p><p>' . esc_html__( 'Apply this reviewed policy to eligible finished jobs on the next scheduled retention pass. Minimized details cannot be reconstructed from this workflow record. Native content and retained files are unchanged.', 'video-share-vod' ) . '</p><input type="hidden" name="ticket" value="' . esc_attr( $ticket ) . '"><button class="button button-primary" name="vw_media_retention_apply" value="1">' . esc_html__( 'Apply reviewed retention', 'video-share-vod' ) . '</button> <a href="' . esc_url( add_query_arg( 'section', 'privacy', Media_Workflow_Admin::url() ) ) . '">' . esc_html__( 'Cancel', 'video-share-vod' ) . '</a>';
  } else {
   echo '<label>' . esc_html__( 'Finished workflow details', 'video-share-vod' ) . ' <select name="days">'; foreach ( $choices as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, (string) $key, false ) . '>' . esc_html( $label ) . '</option>'; } echo '</select></label> <button class="button" name="vw_media_retention_preview" value="1">' . esc_html__( 'Review retention change', 'video-share-vod' ) . '</button>';
  }
  echo '</form></section>';
 }
}
