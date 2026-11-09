<?php
/** Additive, read-only navigation and guidance for installed content-suite integrations. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\Suite_Admin_Navigation_V1', false ) ) {
final class Suite_Admin_Navigation_V1 {
 public static function boot() {
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 250 );
  add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
  add_action( 'admin_footer', array( __CLASS__, 'help' ), 20 );
 }
 private static function workflow() { return class_exists( __NAMESPACE__ . '\Approval_V1' ) && class_exists( __NAMESPACE__ . '\Jobs_V1' ); }
 private static function pro() { return class_exists( '\VideoWhisper\MediaPro\Recorder_Provider' ); }
 private static function links( $kind ) {
  $links = array();
  if ( 'paid-membership' === $kind ) {
   if ( is_multisite() && current_user_can( 'manage_network_options' ) ) { $links['wallet-review'] = array( 'admin.php?page=vwpm-shared-wallets', __( 'Shared wallet review', 'video-share-vod' ), \VideoWhisper\PaidContent\Commerce_Context::class ); }
   $links['setup'] = array( 'admin.php?page=vwpm-creator-setup', __( 'Creator setup', 'video-share-vod' ), '\VideoWhisper\PaidContent\Creator_Setup' );
   $links['recovery'] = array( 'admin.php?page=vwpm-recorder-recovery', __( 'Saved-media recovery', 'video-share-vod' ), '\VideoWhisper\PaidContent\Recorder_Recovery' );
   $links['downloads'] = array( 'admin.php?page=paid-membership&tab=downloads', __( 'Audio and downloads', 'video-share-vod' ), '\VWpaidMembership' );
   if ( class_exists( '\VideoWhisper\PaidContent\Creator_Storefront' ) && \VideoWhisper\PaidContent\Creator_Storefront::eligible( get_current_user_id() ) ) {
    $links['profile'] = array( 'admin.php?page=vwpm-storefront', __( 'Creator profile', 'video-share-vod' ), '\VideoWhisper\PaidContent\Creator_Storefront' );
    $type = get_post_type_object( 'vwpm_series' );
    if ( $type && current_user_can( $type->cap->create_posts ) ) { $links['series'] = array( 'admin.php?page=vwpm-series-editor', __( 'Collections and series', 'video-share-vod' ), '\VideoWhisper\PaidContent\Series' ); }
   }
  } elseif ( 'video-share-vod' === $kind ) {
   $links['setup'] = array( 'admin.php?page=video-share-creator', __( 'Creator setup', 'video-share-vod' ), '\VideoWhisper\VideoShareVOD\Creator_Onboarding' );
   $links['viewing'] = array( 'admin.php?page=vwvs-viewing-experience', __( 'Viewing experience', 'video-share-vod' ), '\VideoWhisper\VideoShareVOD\Video_Experience' );
  } elseif ( 'recorder' === $kind ) {
   $links['setup'] = array( 'admin.php?page=recorder-setup', __( 'Quick setup', 'video-share-vod' ), '\VideoWhisper\Recorder\Creator_Onboarding' );
  } elseif ( 'ratings' === $kind ) {
   $links['integrations'] = array( 'admin.php?page=rate-star-review#vw-suite-help', __( 'Listing integrations', 'video-share-vod' ), '\VWrateStarReview' );
  }
  if ( self::workflow() && in_array( $kind, array( 'paid-membership', 'video-share-vod', 'recorder' ), true ) ) {
   $links['approval'] = array( 'options-general.php?page=vw-media-workflow&section=approval', __( 'Publishing approval', 'video-share-vod' ), null );
   $links['jobs'] = array( 'options-general.php?page=vw-media-workflow&section=jobs', __( 'Preparation jobs', 'video-share-vod' ), null );
   $links['privacy'] = array( 'options-general.php?page=vw-media-workflow&section=privacy', __( 'Privacy and retention', 'video-share-vod' ), null );
  }
  if ( self::pro() && in_array( $kind, array( 'paid-membership', 'video-share-vod', 'recorder', 'inline-recorder' ), true ) ) { $links['media-pro'] = array( 'options-general.php?page=videowhisper-media-pro', 'Media Pro', null ); }
  return array_filter( $links, static function( $link ) { return null === $link[2] || class_exists( $link[2] ); } );
 }
 public static function toolbar( $bar ) {
  if ( ! is_user_logged_in() ) { return; }
  if ( is_network_admin() ) {
   if ( ! current_user_can( 'manage_network_options' ) || ! class_exists( '\VideoWhisper\PaidContent\Commerce_Review' ) ) { return; }
   if ( ! $bar->get_node( 'videowhisper' ) ) { $bar->add_node( array( 'id' => 'videowhisper', 'title' => 'VideoWhisper' ) ); }
   if ( ! $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'parent' => 'videowhisper', 'id' => 'videowhisper-micropayments', 'title' => 'MicroPayments' ) ); }
   $bar->add_node( array( 'parent' => 'videowhisper-micropayments', 'id' => 'videowhisper-micropayments-suite-legacy', 'title' => esc_html__( 'Legacy commerce review', 'video-share-vod' ), 'href' => network_admin_url( 'settings.php?page=vwpm-commerce-review' ) ) ); return;
  }
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  $groups = array(
   'paid-membership' => array( '\VWpaidMembership', 'videowhisper-micropayments', 'MicroPayments', 'admin.php?page=paid-membership' ),
   'video-share-vod' => array( '\VWvideoShare', 'video-share-vod', 'Video Share VOD', 'admin.php?page=video-share' ),
   'recorder' => array( '\VWvideoPosts', 'videowhisper-recorder', 'Media Capture', 'admin.php?page=recorder' ),
   'inline-recorder' => array( '\VWinlineRecorder', 'videowhisper-irecorder', 'Video Comments Recorder', 'admin.php?page=irecorder' ),
   'ratings' => array( '\VWrateStarReview', 'videowhisper-ratestarreview', 'Rate Star Review', 'admin.php?page=rate-star-review' ),
  );
  foreach ( $groups as $kind => $group ) {
   if ( ! class_exists( $group[0] ) ) { continue; }
   $links = self::links( $kind ); if ( ! $links ) { continue; }
   if ( ! $bar->get_node( 'videowhisper' ) ) { $bar->add_node( array( 'id' => 'videowhisper', 'title' => 'VideoWhisper' ) ); }
   if ( ! $bar->get_node( $group[1] ) ) { $bar->add_node( array( 'parent' => 'videowhisper', 'id' => $group[1], 'title' => esc_html( $group[2] ), 'href' => admin_url( $group[3] ) ) ); }
   foreach ( $links as $key => $link ) { $bar->add_node( array( 'parent' => $group[1], 'id' => $group[1] . '-suite-' . $key, 'title' => esc_html( $link[1] ), 'href' => admin_url( $link[0] ) ) ); }
  }
 }
 private static function page() {
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, allowlisted screen context; no mutation or authorization from this value.
  return isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
 }
 private static function related( $class, $name, $path, $slug ) {
  $active = class_exists( $class );
  $url = $active ? admin_url( $path ) : 'https://wordpress.org/plugins/' . $slug . '/';
  /* translators: %1$s: Plugin product name. */
  $label = sprintf( $active ? __( '%1$s settings', 'video-share-vod' ) : __( 'About %1$s', 'video-share-vod' ), $name );
  echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
 }
 public static function styles() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  wp_enqueue_script( 'vw-suite-admin-navigation-v1', plugins_url( 'suite-admin-navigation.js', __FILE__ ), array(), '1.0.0', true );
  wp_add_inline_style( 'common', '#vw-suite-help{margin-inline:180px 20px;padding-block-end:40px}#wpbody-content #vw-suite-help{margin-inline:2px 20px}body.folded #vw-suite-help{margin-inline-start:56px}@media(max-width:960px){body.auto-fold #vw-suite-help{margin-inline-start:56px}}@media(max-width:782px){#vw-suite-help,body.auto-fold #vw-suite-help,body.folded #vw-suite-help{margin-inline:10px}}' );
 }
 public static function help() {
  $page = self::page();
  if ( is_network_admin() ) {
   if ( 'vwpm-commerce-review' !== $page || ! current_user_can( 'manage_network_options' ) ) { return; }
  } elseif ( ! current_user_can( 'manage_options' ) ) { return; }
  $pages = array( 'vw-media-workflow', 'videowhisper-media-pro', 'vwpm-creator-setup', 'vwpm-recorder-recovery', 'vwpm-storefront', 'vwpm-series-editor', 'recorder-setup', 'video-share-creator', 'vwvs-viewing-experience', 'rate-star-review', 'vwpm-commerce-review', 'vwpm-shared-wallets' );
  if ( ! in_array( $page, $pages, true ) ) { return; }
  echo '<aside class="wrap" id="vw-suite-help" aria-labelledby="vw-suite-help-title"><hr><h2 id="vw-suite-help-title">' . esc_html__( 'About this workflow and related settings', 'video-share-vod' ) . '</h2>';
  if ( in_array( $page, array( 'vwpm-commerce-review', 'vwpm-shared-wallets' ), true ) ) {
   echo '<p>' . esc_html__( 'Network commerce review keeps ambiguous legacy records and shared wallets separate until an authorized network administrator reviews them. Navigation links do not copy balances, adopt records or grant access. Review each native approval before applying it.', 'video-share-vod' ) . '</p>';
  } elseif ( 'videowhisper-media-pro' === $page ) {
   echo '<p>' . esc_html__( 'Media Pro supplies an alternative local recorder app. Choose webcam, microphone, screen and snapshot capture in the recorder setup. Destination plugins manage the saved video, audio or picture; their upload, publishing and audience permissions still apply.', 'video-share-vod' ) . '</p>';
  } elseif ( 'rate-star-review' === $page ) {
   echo '<p>' . esc_html__( 'Rate Star Review owns rating and voting rules, eligible content and paid-vote behavior. Each content plugin separately chooses whether its listings show stars, likes or both. Paid listing votes open the item page; a listing button does not bypass billing.', 'video-share-vod' ) . '</p>';
  } elseif ( 'vwpm-recorder-recovery' === $page ) {
   echo '<p>' . esc_html__( 'Recover a retained recording only after reviewing its source and existing destination. Recovery reconnects verified records; it does not create a second item, publish old drafts or change their price and audience.', 'video-share-vod' ) . '</p>';
  } elseif ( 'vwpm-series-editor' === $page ) {
   echo '<p>' . esc_html__( 'Collections organize existing creator content into a curated order. Review the collection’s visibility and cover separately. Each saved item retains its native price, source and access checks.', 'video-share-vod' ) . '</p>';
  } elseif ( 'vwpm-storefront' === $page ) {
   echo '<p>' . esc_html__( 'The creator profile controls public presentation and links to your existing content. Publishing a profile does not grant new creator permissions or expose private originals.', 'video-share-vod' ) . '</p>';
  } elseif ( 'vwvs-viewing-experience' === $page ) {
   echo '<p>' . esc_html__( 'Viewing settings control the supported video player and optional return-visit features. Playback memory requires the viewer’s separate consent; saved progress does not grant access to a video. Audio history has its own consent and settings.', 'video-share-vod' ) . '</p>';
  } else {
   echo '<p>' . esc_html__( 'Capture or upload media, review its title and destination, then save it. Media Capture creates recordings and snapshots; Video Share VOD manages videos, MicroPayments manages paid audio and downloads, and Picture Gallery manages pictures. Each plugin can also work independently.', 'video-share-vod' ) . '</p>';
   echo '<p>' . esc_html__( 'Publishing approval covers supported shared media workflows. Native ownership, upload and publishing rules still apply. Picture Gallery retains its own approval settings. Change an individual creator’s future-publishing approval in their WordPress user profile.', 'video-share-vod' ) . '</p>';
   echo '<p>' . esc_html__( 'Preparation jobs run in the background using hosting tools and private storage. A prepared video does not approve its poster or trailer for public use. Privacy and retention settings minimize workflow records; originals, saved content, prices and access grants remain for separate review.', 'video-share-vod' ) . '</p>';
  }
  echo '<h3>' . esc_html__( 'Related plugins and settings', 'video-share-vod' ) . '</h3><ul class="ul-disc">';
  self::related( '\VWvideoPosts', 'Media Capture', class_exists( '\VideoWhisper\Recorder\Creator_Onboarding' ) ? 'admin.php?page=recorder-setup' : 'admin.php?page=recorder', 'video-posts-webcam-recorder' );
  self::related( '\VWvideoShare', 'Video Share VOD', class_exists( '\VideoWhisper\VideoShareVOD\Creator_Onboarding' ) ? 'admin.php?page=video-share-creator' : 'admin.php?page=video-share', 'video-share-vod' );
  self::related( '\VWpaidMembership', 'MicroPayments', 'admin.php?page=paid-membership&tab=downloads', 'paid-membership' );
  self::related( '\VWpictureGallery', 'Picture Gallery', 'admin.php?page=picture-gallery&tab=display', 'picture-gallery' );
  self::related( '\VWrateStarReview', 'Rate Star Review', 'admin.php?page=rate-star-review', 'rate-star-review' );
  if ( self::pro() && class_exists( \VW_Updater::class ) ) { echo '<li><a href="' . esc_url( admin_url( 'index.php?page=vw-updater' ) ) . '">' . esc_html__( 'VW Updates: downloads and account connection', 'video-share-vod' ) . '</a></li>'; }
  if ( self::pro() ) { echo '<li><a href="' . esc_url( admin_url( 'options-general.php?page=videowhisper-media-pro' ) ) . '">Media Pro</a></li>'; }
  if ( self::workflow() ) {
   foreach ( array( 'approval' => __( 'Publishing approval', 'video-share-vod' ), 'jobs' => __( 'Preparation jobs', 'video-share-vod' ), 'privacy' => __( 'Privacy and retention', 'video-share-vod' ) ) as $section => $label ) { echo '<li><a href="' . esc_url( admin_url( 'options-general.php?page=vw-media-workflow&section=' . $section ) ) . '">' . esc_html( $label ) . '</a></li>'; }
  }
  echo '<li><a href="' . esc_url( admin_url( 'site-health.php' ) ) . '">' . esc_html__( 'Hosting and site health', 'video-share-vod' ) . '</a></li></ul></aside>';
 }
}
Suite_Admin_Navigation_V1::boot();
}
