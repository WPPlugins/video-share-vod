<?php
/** Shared, additive local-private-origin contract. Identical GPL PHP is bundled by each independent Free provider. */
namespace VideoWhisper\Media;
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! class_exists( __NAMESPACE__ . '\\Private_Origin_V1', false ) ) {
final class Private_Origin_V1 {
 const CONTRACT = 1;
 const META = '_vw_private_attachment_v1';
 private static $booted = false;
 public static function boot() {
  if ( self::$booted ) { return; } self::$booted = true;
  add_action( 'plugins_loaded', array( __CLASS__, 'buffer_delivery' ), -1000 );
  add_filter( 'wp_get_attachment_url', array( __CLASS__, 'attachment_url' ), 1000, 2 );
  add_action( 'admin_post_vw_private_preview', array( __CLASS__, 'preview' ) );
  add_action( 'admin_post_nopriv_vw_private_preview', array( __CLASS__, 'preview' ) );
 }
 /** Admin update checks/other callbacks can print before binary handlers run. Buffer only our routes. */
 public static function buffer_delivery() {
  if ( 'admin-post.php' !== ( $GLOBALS['pagenow'] ?? '' ) || headers_sent() ) { return; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Route buffering is not authorization; each handler verifies its current native actor/object/source and nonce.
  $action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
  if ( in_array( $action, array( 'vw_private_preview', 'vwpm_full_audio', 'vwvs_private_video' ), true ) ) { ob_start(); }
 }
 public static function discard_output() { while ( ob_get_level() ) { if ( ! @ob_end_clean() ) { return false; } } return true; }
 public static function actor() { return get_current_user_id() && current_user_can( 'upload_files' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
 private static function inside( $file, $root ) { return $file === $root || str_starts_with( $file, trailingslashit( $root ) ); }
 public static function root() {
  $raw = defined( 'VIDEOWHISPER_PRIVATE_MEDIA_ROOT' ) ? VIDEOWHISPER_PRIVATE_MEDIA_ROOT : null;
  if ( ! is_string( $raw ) || '' === $raw || strlen( $raw ) > 4096 || str_contains( $raw, chr( 0 ) ) || wp_is_stream( $raw ) || is_link( $raw ) ) { return false; }
  $root = realpath( $raw ); if ( ! $root || ! is_dir( $root ) || ! is_readable( $root ) ) { return false; } $root = untrailingslashit( wp_normalize_path( $root ) );
  $up = wp_get_upload_dir(); $web = array( ABSPATH, WP_CONTENT_DIR, $up['basedir'] ?? '' );
  if ( isset( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ) { $web[] = sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ); }
  foreach ( $web as $path ) { $real = is_string( $path ) && '' !== $path ? realpath( $path ) : false; if ( $real ) { $real = untrailingslashit( wp_normalize_path( $real ) ); if ( self::inside( $root, $real ) || self::inside( $real, $root ) ) { return false; } } }
  return $root;
 }
 /** A stable private namespace distinguishes independent WordPress installs sharing a host/root. */
 public static function installation( $create = false ) {
  $key = 'vw_private_origin_install_v1'; $id = get_site_option( $key, null );
  if ( null === $id && $create ) { add_site_option( $key, wp_generate_uuid4() ); $id = get_site_option( $key, null ); }
  return is_string( $id ) && preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $id ) ? $id : false;
 }
 public static function scope( $owner, $create = false ) {
  $root = self::root(); $install = self::installation( $create ); if ( ! $root || ! $install || ! is_int( $owner ) || $owner < 1 ) { return false; }
  $path = $root;
  foreach ( array( 'install-' . $install, 'site-' . get_current_blog_id(), 'owner-' . $owner ) as $segment ) {
   $path .= '/' . $segment; if ( is_link( $path ) || ( ! is_dir( $path ) && ( ! $create || ! wp_mkdir_p( $path ) ) ) || wp_normalize_path( (string) realpath( $path ) ) !== $path ) { return false; }
  }
  return $path;
 }
 public static function file( $path, $owner ) {
  $scope = self::scope( $owner );
  if ( ! $scope || ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) || wp_is_stream( $path ) || is_link( $path ) ) { return false; }
  $real = realpath( $path ); return $real && is_file( $real ) && is_readable( $real ) && str_starts_with( wp_normalize_path( $real ), $scope . '/' ) ? wp_normalize_path( $real ) : false;
 }
 public static function marked( $id ) { return metadata_exists( 'post', $id, self::META ); }
 public static function attachment( $id, $owner_only = true ) {
  $p = get_post( $id ); $r = get_post_meta( $id, self::META, true ); $root = self::root();
  if ( ! $p instanceof \WP_Post || 'attachment' !== $p->post_type || 'private' !== $p->post_status || ! $root || ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site_id'] ?? null ) || (int) $p->post_author !== ( $r['owner_id'] ?? null ) || (int) $p->ID !== ( $r['attachment_id'] ?? null ) || ! in_array( $r['kind'] ?? '', array( 'audio', 'video' ), true ) || ! is_string( $r['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $root ), $r['root_id'] ) ) { return false; }
  if ( $owner_only && ( ! self::actor() || get_current_user_id() !== (int) $p->post_author || ! current_user_can( 'edit_post', $id ) ) ) { return false; }
  $path = self::file( get_attached_file( $id, true ), (int) $p->post_author );
  if ( ! $path || ! is_string( $r['file'] ?? null ) || $path !== $root . '/' . $r['file'] || ! is_int( $r['bytes'] ?? null ) || filesize( $path ) !== $r['bytes'] ) { return false; }
  return array( 'path' => $path, 'marker' => $r );
 }
 public static function bind( $id, $path, $kind, $mime, $provider, $original = '' ) {
  $p = get_post( $id ); $root = self::root(); $path = self::file( $path, get_current_user_id() );
  if ( ! self::actor() || ! $p || (int) $p->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $id ) || ! $root || ! $path || ! in_array( $kind, array( 'audio', 'video' ), true ) ) { return false; }
  $r = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'owner_id' => get_current_user_id(), 'attachment_id' => (int) $id, 'root_id' => hash( 'sha256', $root ), 'file' => substr( $path, strlen( $root ) + 1 ), 'bytes' => filesize( $path ), 'sha256' => hash_file( 'sha256', $path ), 'kind' => $kind, 'mime' => $mime, 'provider' => $provider, 'seek_ready' => 'webm' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || ( $original && $original !== $path ) );
  if ( $original && self::file( $original, get_current_user_id() ) ) { $r['retained_original'] = substr( $original, strlen( $root ) + 1 ); }
  update_attached_file( $id, $path ); wp_update_post( array( 'ID' => $id, 'post_status' => 'private' ) ); update_post_meta( $id, self::META, $r );
  return (bool) self::attachment( $id );
 }
 /** Site serialization includes both capture writes and provider copies; no implicit cleanup. */
 public static function locked( $callback ) {
  $key = 'vw_private_origin_write_v1'; $token = array( 'id' => wp_generate_uuid4(), 'expires' => time() + 600 ); $old = get_option( $key );
  if ( is_array( $old ) && is_int( $old['expires'] ?? null ) && $old['expires'] < time() ) {
   global $wpdb;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact expired lock compare/delete only.
   $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s", $key, maybe_serialize( $old ) ) ); wp_cache_delete( $key, 'options' );
  }
  if ( ! add_option( $key, $token, '', false ) ) { return false; }
  try { return call_user_func( $callback ); } finally { if ( get_option( $key ) === $token ) { delete_option( $key ); } }
 }
 public static function capacity( $bytes ) {
  if ( ! is_int( $bytes ) || $bytes < 1 ) { return false; }
  if ( ! is_multisite() || get_site_option( 'upload_space_check_disabled' ) ) { return true; }
  $root = self::root(); if ( ! $root ) { return false; } $install = self::installation(); if ( ! $install ) { return false; } $site = $root . '/install-' . $install . '/site-' . get_current_blog_id(); $used = 0; $count = 0; $started = microtime( true );
  if ( is_dir( $site ) ) {
   try { $files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $site, \FilesystemIterator::SKIP_DOTS ) ); foreach ( $files as $file ) { if ( ++$count > 100000 || microtime( true ) - $started > 3 || $file->isLink() ) { return false; } if ( $file->isFile() ) { $used += $file->getSize(); } } } catch ( \Throwable $error ) { return false; }
  }
  return $bytes <= max( 0, get_upload_space_available() - $used );
 }
 public static function copy( $source, $destination ) {
  return self::locked( static function() use ( $source, $destination ) {
   if ( ! is_file( $source ) || ! self::capacity( filesize( $source ) ) || file_exists( $destination ) || ! str_starts_with( wp_normalize_path( $destination ), ( self::scope( get_current_user_id(), true ) ?: '\0' ) . '/' ) ) { return false; }
   $parent = dirname( $destination ); if ( is_link( $parent ) || ( ! is_dir( $parent ) && ! wp_mkdir_p( $parent ) ) || wp_normalize_path( (string) realpath( $parent ) ) !== wp_normalize_path( $parent ) ) { return false; }
   // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- A verified local immutable private copy, no overwrite, followed by complete byte comparison.
   return copy( $source, $destination ) && is_file( $destination ) && hash_equals( hash_file( 'sha256', $source ), hash_file( 'sha256', $destination ) );
  } );
 }
 /** Fixed host-owned binaries, argument arrays, local inputs and bounded output/time only. */
 private static function run( $binary, $args, $timeout = 20 ) {
  if ( ! function_exists( 'proc_open' ) || ! is_string( $binary ) || ! str_starts_with( $binary, '/' ) || ! is_file( $binary ) || ! is_executable( $binary ) ) { return false; }
  $pipes = array();
  // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found,WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Fixed host-configured media binary and argument array; never shell/client commands or remote input.
  $p = proc_open( array_merge( array( $binary ), $args ), array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, null, null, array( 'bypass_shell' => true ) );
  // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- These are process pipe handles, which WP_Filesystem cannot close.
  if ( ! is_resource( $p ) ) { return false; } fclose( $pipes[0] ); stream_set_blocking( $pipes[1], false ); stream_set_blocking( $pipes[2], false ); $out = ''; $err = ''; $start = microtime( true ); $status = array();
  do { $out .= stream_get_contents( $pipes[1] ); $err .= stream_get_contents( $pipes[2] ); $status = proc_get_status( $p ); if ( strlen( $out ) + strlen( $err ) > 262144 || microtime( true ) - $start > $timeout ) { proc_terminate( $p, 9 ); $status['exitcode'] = -1; break; } if ( $status['running'] ) { usleep( 20000 ); } } while ( $status['running'] );
  $out .= stream_get_contents( $pipes[1] ); fclose( $pipes[1] ); fclose( $pipes[2] ); $code = proc_close( $p ); return ( $status['exitcode'] ?? $code ) === 0 ? $out : false;
  // phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fclose
 }
 public static function tools() { return defined( 'VIDEOWHISPER_FFMPEG_BINARY' ) && defined( 'VIDEOWHISPER_FFPROBE_BINARY' ) && is_string( VIDEOWHISPER_FFMPEG_BINARY ) && is_string( VIDEOWHISPER_FFPROBE_BINARY ) && function_exists( 'proc_open' ) && is_file( VIDEOWHISPER_FFMPEG_BINARY ) && is_executable( VIDEOWHISPER_FFMPEG_BINARY ) && is_file( VIDEOWHISPER_FFPROBE_BINARY ) && is_executable( VIDEOWHISPER_FFPROBE_BINARY ); }
 public static function probe( $path, $kind ) {
  if ( ! self::tools() || ! is_string( $path ) || ! is_file( $path ) || ! in_array( $kind, array( 'audio', 'video' ), true ) ) { return false; }
  $out = self::run( VIDEOWHISPER_FFPROBE_BINARY, array( '-v', 'error', '-protocol_whitelist', 'file,pipe', '-show_format', '-show_streams', '-of', 'json', $path ) ); $r = is_string( $out ) ? json_decode( $out, true, 20 ) : null;
  $duration = $r['format']['duration'] ?? null; $streams = $r['streams'] ?? null;
  if ( ! is_array( $r ) || ! is_numeric( $duration ) || ! is_finite( (float) $duration ) || $duration <= 0 || $duration > 604800 || ! is_array( $streams ) || count( $streams ) > 8 ) { return false; }
  $audio = false; $video = false; $width = 0; $height = 0;
  foreach ( $streams as $s ) { if ( 'audio' === ( $s['codec_type'] ?? '' ) ) { $audio = true; } elseif ( 'video' === ( $s['codec_type'] ?? '' ) ) { $video = true; $width = (int) ( $s['width'] ?? 0 ); $height = (int) ( $s['height'] ?? 0 ); } }
  if ( 'audio' === $kind ? ( ! $audio || $video ) : ( ! $video || min( $width, $height ) < 1 || max( $width, $height ) > 16384 ) ) { return false; }
  return array( 'duration' => (float) $duration, 'width' => $width, 'height' => $height );
 }
 public static function prepare_webm( $path, $kind ) {
  if ( ! self::tools() || ! self::file( $path, get_current_user_id() ) || 'webm' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) { return false; }
  $output = dirname( $path ) . '/prepared-' . wp_generate_uuid4() . '.webm';
  if ( ! self::capacity( filesize( $path ) + 1048576 ) ) { return false; }
  $args = array( '-v', 'error', '-nostdin', '-protocol_whitelist', 'file,pipe', '-f', 'matroska', '-i', $path, '-map', 'audio' === $kind ? '0:a:0' : '0:v:0' );
  if ( 'video' === $kind ) { $args = array_merge( $args, array( '-map', '0:a:0?' ) ); }
  $args = array_merge( $args, array( '-c', 'copy', '-fflags', '+genpts', '-avoid_negative_ts', 'make_zero', '-fs', (string) ( filesize( $path ) + 1048576 ), '-f', 'webm', '-n', $output ) );
  $out = self::run( VIDEOWHISPER_FFMPEG_BINARY, $args, 120 );
  return false !== $out && self::file( $output, get_current_user_id() ) && self::probe( $output, $kind ) ? $output : false;
 }
 public static function prepare_attachment( $id ) {
  $s = self::attachment( $id ); if ( ! $s ) { return false; }
  if ( ! empty( $s['marker']['seek_ready'] ) ) { return true; }
  return self::locked( static function() use ( $id ) {
   $s = self::attachment( $id ); if ( ! $s ) { return false; } if ( ! empty( $s['marker']['seek_ready'] ) ) { return true; }
   $prepared = self::prepare_webm( $s['path'], $s['marker']['kind'] );
   if ( ! $prepared || ! self::bind( $id, $prepared, $s['marker']['kind'], $s['marker']['mime'], $s['marker']['provider'], $s['path'] ) ) { return false; }
   $r = get_post_meta( $id, '_vw_creator_media_source', true ); if ( ! is_array( $r ) || 'private' !== ( $r['storage'] ?? '' ) ) { return false; }
   $root = self::root(); $r['file'] = substr( $prepared, strlen( $root ) + 1 ); $r['size'] = filesize( $prepared ); $r['sha256'] = hash_file( 'sha256', $prepared ); return false !== update_post_meta( $id, '_vw_creator_media_source', $r );
  } );
 }
 /** Review access follows native attachment permissions; intake/claim ownership stays strict. */
 public static function preview_source( $id ) {
  return self::actor() && current_user_can( 'edit_post', $id ) && current_user_can( 'read_post', $id ) ? self::attachment( $id, false ) : false;
 }
 public static function attachment_url( $url, $id ) {
  if ( ! self::marked( $id ) ) { return $url; } $s = self::preview_source( $id ); if ( ! $s ) { return ''; }
  $key = hash( 'sha256', $s['path'] . '|' . $s['marker']['bytes'] . '|' . $s['marker']['sha256'] );
  return add_query_arg( array( 'action' => 'vw_private_preview', 'attachment_id' => $id, 'key' => $key, 'nonce' => wp_create_nonce( 'vw_private_preview_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $key ) ), admin_url( 'admin-post.php' ) );
 }
 public static function preview() {
  if ( headers_sent() ) { exit; }
  $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Current owner/site/object/source nonce is verified below.
  $f = wp_unslash( $_GET ); $id = ( is_string( $f['attachment_id'] ?? null ) && preg_match( '/^[1-9][0-9]{0,9}$/D', $f['attachment_id'] ) ) ? (int) $f['attachment_id'] : 0; $s = $id ? self::preview_source( $id ) : false;
  if ( ! $s || ! is_string( $f['key'] ?? null ) || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vw_private_preview_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $f['key'] ) || ! hash_equals( hash( 'sha256', $s['path'] . '|' . $s['marker']['bytes'] . '|' . $s['marker']['sha256'] ), $f['key'] ) ) { if ( ! self::discard_output() || headers_sent() ) { exit; } nocache_headers(); status_header( 403 ); exit; }
  self::stream( $s['path'], $s['marker']['mime'], false, $method );
 }
 /** Caller authorizes first. Local immutable stream; identical single-range behavior for all media. */
 public static function stream( $path, $mime, $download, $method ) {
  if ( ! self::discard_output() || headers_sent() ) { exit; }
  nocache_headers(); header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' ); header( 'X-Content-Type-Options: nosniff' ); header( 'Cross-Origin-Resource-Policy: same-origin' ); header( 'Referrer-Policy: same-origin' );
  if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) { status_header( 405 ); header( 'Allow: GET, HEAD' ); exit; }
  $types = array( 'audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/webm', 'audio/wav', 'audio/flac', 'video/mp4', 'video/webm', 'video/ogg', 'image/jpeg' ); if ( ! in_array( $mime, $types, true ) || ! is_file( $path ) ) { status_header( 403 ); exit; }
  $size = filesize( $path ); $start = 0; $end = $size - 1; $status = 200;
  $range = isset( $_SERVER['HTTP_RANGE'] ) && is_string( $_SERVER['HTTP_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) : ''; $if = isset( $_SERVER['HTTP_IF_RANGE'] ) && is_string( $_SERVER['HTTP_IF_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_RANGE'] ) ) : '';
  if ( 'GET' === $method && '' === $if && str_starts_with( $range, 'bytes=' ) && ! str_contains( $range, ',' ) ) {
   if ( strlen( $range ) > 256 || ! preg_match( '/^bytes=([0-9]*)-([0-9]*)$/D', $range, $m ) || '' === $m[1] . $m[2] ) { status_header( 400 ); exit; }
   $number = static function( $v ) { $v = ltrim( $v, '0' ); return strlen( $v ) > 10 ? PHP_INT_MAX : (int) $v; };
   if ( '' === $m[1] ) { $n = $number( $m[2] ); $start = $n ? max( 0, $size - $n ) : $size; } else { $start = $number( $m[1] ); $end = '' === $m[2] ? $size - 1 : min( $end, $number( $m[2] ) ); }
   if ( $start >= $size ) { status_header( 416 ); header( 'Content-Range: bytes */' . $size ); exit; } if ( $start > $end ) { status_header( 400 ); exit; } $status = 206;
  }
  // phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fclose,WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Authorized canonical local file, read-only bounded seekable stream, unavailable in WP_Filesystem.
  $before = @stat( $path ); $handle = @fopen( $path, 'rb' ); $after = $handle ? fstat( $handle ) : false;
  if ( ! $handle || ! $before || ! $after || $before['ino'] !== $after['ino'] || $before['dev'] !== $after['dev'] || $before['size'] !== $after['size'] || 0 !== fseek( $handle, $start ) ) { if ( $handle ) { fclose( $handle ); } status_header( 403 ); exit; }
  while ( ob_get_level() && ob_end_clean() ) {} // Never loop indefinitely on a host-owned nonremovable buffer.
  // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Request-local uncompressed byte-range representation.
  ini_set( 'zlib.output_compression', 'Off' ); status_header( $status ); header( 'Content-Type: ' . $mime ); header( 'Accept-Ranges: bytes' ); header( 'Content-Length: ' . ( $end - $start + 1 ) ); header( 'Content-Disposition: ' . ( $download ? 'attachment' : 'inline' ) ); if ( 206 === $status ) { header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size ); }
  if ( 'HEAD' !== $method ) { $left = $end - $start + 1; while ( $left > 0 && ! feof( $handle ) && ! connection_aborted() ) { $chunk = fread( $handle, min( 65536, $left ) ); if ( false === $chunk || '' === $chunk ) { break; } $left -= strlen( $chunk ); echo $chunk; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Verified binary media MIME and nosniff, not HTML. */ } }
  fclose( $handle ); exit;
  // phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fclose,WordPress.WP.AlternativeFunctions.file_system_operations_fread
 }
}
Private_Origin_V1::boot();
}
