<?php
/** Native handoff to the published Site Manager review service. Never an agent apply endpoint. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Editorial_Review_V1 {
 private static function error() { return new \WP_Error( 'vwvs_editorial_review', __( 'WordPress review is unavailable for this item or account. Review Site Manager setup and your tool permissions, or use the native item editor.', 'video-share-vod' ) ); }
 /** Require the published late-authorization review contract and the actor's current tools. */
 public static function record( $id ) {
  if ( ! defined( 'VWSM_VERSION' ) || version_compare( VWSM_VERSION, '1.27.0', '<' ) || ! is_callable( array( '\\VWSM_Item_Review', 'create' ) ) || ! is_callable( array( '\\VWSM_Change_Review', 'native_session' ) ) || ! is_callable( array( '\\VWSM_AI_Action_Registry', 'get_actions' ) ) || ! is_callable( array( '\\VWSM_Workflow_Policy', 'content' ) ) || ! Agent_Assistance_V1::item_allowed( get_post( $id ) ) ) { return self::error(); }
  $actions = \VWSM_AI_Action_Registry::get_actions();
  if ( ! isset( $actions['get_content'], $actions['propose_content_changes'] ) ) { return self::error(); }
  $post = \VWSM_Workflow_Policy::post( $id ); if ( is_wp_error( $post ) ) { return self::error(); }
  $record = \VWSM_Workflow_Policy::content()->get_content( $id );
  return is_array( $record ) && is_string( $record['content_version'] ?? null ) && preg_match( '/^[a-f0-9]{64}$/D', $record['content_version'] ) ? $record : self::error();
 }
 /** Cookie/nonce-only native operation. Existing source policy owns storage, retention and final approval. */
 public static function prepare( $input, $expected, $nonce ) {
  $id = is_array( $input ) ? ( $input['post_id'] ?? null ) : null;
  if ( ! is_int( $id ) || $id < 1 || ! is_admin() || ! is_user_logged_in() || (int) wp_validate_auth_cookie( '', 'logged_in' ) !== get_current_user_id() || ! is_callable( array( '\\VWSM_Change_Review', 'native_session' ) ) || ! \VWSM_Change_Review::native_session() || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwvs_editorial_review_' . $id ) ) { return self::error(); }
  $proposal = Agent_Assistance_V1::proposal( $input );
  if ( is_wp_error( $proposal ) || array_diff( array_keys( $proposal['suggestions'] ), array( 'title', 'excerpt' ) ) ) { return self::error(); }
  $record = self::record( $id ); if ( is_wp_error( $record ) ) { return $record; }
  if ( ! is_string( $expected ) || ! preg_match( '/^[a-f0-9]{64}$/D', $expected ) || ! hash_equals( $record['content_version'], $expected ) ) { return new \WP_Error( 'vwvs_editorial_stale', __( 'The item changed after this preview. Reload its current wording and prepare a new review. Nothing was applied.', 'video-share-vod' ) ); }
  $result = \VWSM_Item_Review::create( 'propose_content_changes', array( 'id' => $id, 'expected_version' => $expected, 'changes' => $proposal['suggestions'], 'note' => __( 'Prepared from the content plugin editorial preview. Review only the proposed title and excerpt; retain native publication, access, approval and original media.', 'video-share-vod' ) ) );
  if ( is_wp_error( $result ) ) { return $result; }
  return is_array( $result ) && is_string( $result['proposal_id'] ?? null ) && preg_match( '/^[a-f0-9-]{36}$/D', $result['proposal_id'] ) ? $result : self::error();
 }
 public static function form( array $proposal ) {
  $record = self::record( $proposal['post_id'] );
  if ( is_wp_error( $record ) ) { echo '<p>' . esc_html__( 'Use the native item editor, or enable the optional Site Manager review workflow for this account. Read-only advice does not grant review or write tools.', 'video-share-vod' ) . '</p>'; return; }
  echo '<form method="post"><input type="hidden" name="review_request" value="1"><input type="hidden" name="post_id" value="' . esc_attr( $proposal['post_id'] ) . '"><input type="hidden" name="review_expected_version" value="' . esc_attr( $record['content_version'] ) . '">';
  wp_nonce_field( 'vwvs_editorial_review_' . $proposal['post_id'] );
  foreach ( array( 'title', 'excerpt' ) as $field ) { if ( isset( $proposal['suggestions'][ $field ] ) ) { echo '<input type="hidden" name="' . esc_attr( $field ) . '" value="' . esc_attr( $proposal['suggestions'][ $field ] ) . '">'; } }
  submit_button( __( 'Create private WordPress review', 'video-share-vod' ), 'secondary' );
  echo '<p class="description">' . esc_html__( 'This creates a short-lived review of the current item. Open it in WordPress, check the exact changes and approve there. This button does not apply the wording or change publication.', 'video-share-vod' ) . '</p></form>';
 }
 public static function result( array $result ) {
  $url = add_query_arg( array( 'page' => \VWSM_Change_Review::PAGE, 'proposal' => $result['proposal_id'] ), admin_url( 'admin.php' ) );
  echo '<div class="notice notice-success"><p>' . esc_html__( 'Private review created. The item is unchanged until an authorized reviewer approves its exact wording in WordPress.', 'video-share-vod' ) . '</p></div><p><a class="button button-primary" href="' . esc_url( $url ) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> ' . esc_html__( 'Open WordPress review', 'video-share-vod' ) . '</a></p>';
 }
}
