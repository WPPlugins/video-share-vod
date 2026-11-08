<?php
/** Local VOD recipes and delivery remain available with an older optional companion plugin loaded first. */
namespace VideoWhisper\VideoShareVOD;
use VideoWhisper\Media\Private_Origin_V1 as Origin;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Promotional_Origin_V1 {
 public static function boot() {
  add_action( 'plugins_loaded', static function() {
   global $pagenow;
   // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Buffers only this binary route before admin_init; authorization happens in its handler.
   if ( 'admin-post.php' === $pagenow && isset( $_GET['action'] ) && is_string( $_GET['action'] ) && 'vwvs_promo_asset' === wp_unslash( $_GET['action'] ) ) { ob_start(); }
  }, -1000 );
 }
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
 public static function promotions( $path, $owner, $token, $poster_at, $start, $seconds ) {
  if ( ! Origin::tools() || ! Origin::file( $path, $owner ) || ! is_string( $token ) || ! wp_is_uuid( $token ) || ! is_numeric( $poster_at ) || ! is_numeric( $start ) || ! is_numeric( $seconds ) ) { return false; }
  $data = Origin::probe( $path, 'video' );
  if ( ! $data || ! is_finite( (float) $poster_at ) || ! is_finite( (float) $start ) || ! is_finite( (float) $seconds ) || $poster_at < 0 || $poster_at >= $data['duration'] || $start < 0 || $start >= $data['duration'] || $seconds < 0 || $seconds > min( 15, $data['duration'] / 4 ) || $start + $seconds > $data['duration'] ) { return false; }
  return self::locked( static function() use ( $path, $owner, $token, $poster_at, $start, $seconds, $data ) {
   $scope = Origin::scope( $owner, true ); $directory = $scope . '/jobs/' . $token . '/attempt-' . wp_generate_uuid4();
   if ( ! $scope || ! Origin::capacity( 10000000 ) || ! wp_mkdir_p( $directory ) || wp_normalize_path( (string) realpath( $directory ) ) !== $directory ) { return false; }
   $ratio = min( 1, 1280 / max( $data['width'], $data['height'] ) ); $w = max( 2, 2 * (int) floor( $data['width'] * $ratio / 2 ) ); $h = max( 2, 2 * (int) floor( $data['height'] * $ratio / 2 ) );
   $poster = $directory . '/poster.jpg'; $base = array( '-v', 'error', '-nostdin', '-protocol_whitelist', 'file,pipe' );
   $out = self::run( VIDEOWHISPER_FFMPEG_BINARY, array_merge( $base, array( '-ss', (string) $poster_at, '-i', $path, '-map', '0:v:0', '-an', '-sn', '-dn', '-map_metadata', '-1', '-map_chapters', '-1', '-vf', 'scale=' . $w . ':' . $h, '-frames:v', '1', '-q:v', '3', '-fs', '2000000', '-n', $poster ) ), 120 );
   $size = false !== $out && Origin::file( $poster, $owner ) ? wp_getimagesize( $poster ) : false;
   if ( ! $size || 'image/jpeg' !== ( $size['mime'] ?? '' ) || max( $size[0], $size[1] ) > 1280 || filesize( $poster ) > 2000000 ) { return false; }
   $assets = array( 'poster' => array( 'path' => $poster, 'sha256' => hash_file( 'sha256', $poster ), 'bytes' => filesize( $poster ), 'mime' => 'image/jpeg' ) );
   if ( $seconds >= 0.4 ) {
    $trailer = $directory . '/trailer.mp4';
    // Leave room for the AAC frame boundary; validate the actual output below.
    $length = max( 0.1, $seconds - 0.1 );
    $out = self::run( VIDEOWHISPER_FFMPEG_BINARY, array_merge( $base, array( '-ss', (string) $start, '-i', $path, '-t', (string) $length, '-map', '0:v:0', '-map', '0:a:0?', '-sn', '-dn', '-map_metadata', '-1', '-map_chapters', '-1', '-vf', 'scale=' . $w . ':' . $h, '-r', '30', '-c:v', 'libx264', '-preset', 'veryfast', '-pix_fmt', 'yuv420p', '-b:v', '900k', '-maxrate', '1200k', '-bufsize', '2400k', '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', '-fs', '8000000', '-n', $trailer ) ), 120 );
    $probe = false !== $out && Origin::file( $trailer, $owner ) ? Origin::probe( $trailer, 'video' ) : false;
    if ( ! $probe || $probe['duration'] > $seconds || $probe['duration'] > 15 || max( $probe['width'], $probe['height'] ) > 1280 || filesize( $trailer ) > 8000000 ) { return false; }
    $assets['trailer'] = array( 'path' => $trailer, 'sha256' => hash_file( 'sha256', $trailer ), 'bytes' => filesize( $trailer ), 'mime' => 'video/mp4', 'duration' => $probe['duration'] );
   }
   return $assets;
  } );
 }
 public static function stream( $path, $mime, $download, $method ) {
  if ( ! Origin::discard_output() || headers_sent() ) { exit; }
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
Promotional_Origin_V1::boot();
