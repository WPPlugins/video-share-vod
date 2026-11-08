<?php
/** Optional full HTML5 playback adapter. Samples, ads and embeds do not register a player. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Reader_Media {
	public static function register() {
		add_filter( 'videowhisper_reader_media_v1', array( __CLASS__, 'descriptor' ), 10, 2 );
		add_filter( 'videowhisper_vod_player_markup_v1', array( __CLASS__, 'markup' ), 10, 4 );
	}
	public static function descriptor( $value, $post ) {
		$o = \VWvideoShare::getOptions();
		if ( ! is_array( $o ) || ! $post instanceof \WP_Post || $post->post_type !== ( $o['custom_post'] ?? 'video' ) || 'publish' !== $post->post_status || $post->post_password || '' !== \VWvideoShare::video_access_error( $post, $o ) ) { return $value; }
		$d = get_post_meta( $post->ID, 'video-duration', true );
		if ( ! is_numeric( $d ) || ! is_finite( (float) $d ) || $d <= 0 || $d > 604800 ) { return $value; }
        if ( Private_Delivery::marked( $post->ID ) ) {
            $verified = Private_Delivery::source( $post );
            return $verified ? array( 'v' => 1, 'kind' => 'video', 'provider' => 'video-share-vod', 'key' => hash( 'sha256', wp_json_encode( array( 1, $verified['key'], (int) ceil( $d ) ) ) ), 'duration' => (int) ceil( $d ) ) : $value;
        }
		$source = get_post_meta( $post->ID, 'video-source-file', true ); $adaptive = get_post_meta( $post->ID, 'video-adaptive', true ); $identities = array();
		$files = array( $source );
		if ( is_array( $adaptive ) ) { foreach ( array_slice( $adaptive, 0, 20 ) as $a ) { if ( is_array( $a ) && ! in_array( $a['id'] ?? '', array( 'preview', 'thumb' ), true ) && is_string( $a['file'] ?? null ) ) { $files[] = $a['file']; } } }
		$upload = wp_get_upload_dir(); $roots = array( $o['uploadsPath'] ?? '', $upload['basedir'] ?? '', \VideoWhisper\Media\Private_Origin_V1::scope( (int) $post->post_author ) ?: '' );
		foreach ( $files as $path ) {
			if ( ! is_string( $path ) || ! in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), array( 'mp4', 'm4v', 'webm', 'ogv', 'ogg' ), true ) || '' === $path || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) || wp_is_stream( $path ) ) { continue; }
			$real = realpath( $path ); if ( ! $real || ! is_file( $real ) || ! is_readable( $real ) ) { continue; }
			foreach ( $roots as $root ) {
				$root = is_string( $root ) && '' !== $root && ! str_contains( $root, chr( 0 ) ) ? realpath( $root ) : false;
				if ( $root && str_starts_with( wp_normalize_path( $real ), trailingslashit( wp_normalize_path( $root ) ) ) ) { $identities[] = array( $real, filesize( $real ), filemtime( $real ) ); break; }
			}
		}
		if ( ! $identities ) { return $value; }
		$players = array_intersect_key( $o, array_flip( array( 'player_default', 'player_ios', 'player_safari', 'player_android', 'player_firefox_mac', 'originalBackup' ) ) );
		$key = hash( 'sha256', wp_json_encode( array( 1, get_current_blog_id(), $post->ID, ceil( $d ), $identities, $players ) ) );
		return array( 'v' => 1, 'kind' => 'video', 'provider' => 'video-share-vod', 'key' => $key, 'duration' => (int) ceil( $d ) );
	}
	public static function markup( $html, $id, $player, $options ) {
		if ( ! is_string( $html ) || ! in_array( $player, array( 'html5', 'html5-mobile' ), true ) || ! is_user_logged_in() || ! is_singular( $options['custom_post'] ?? 'video' ) || (int) get_queried_object_id() !== (int) $id || is_embed() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_callable( array( '\\VideoWhisper\\PaidContent\\Reader_State', 'media' ) ) ) { return $html; }
		$media = \VideoWhisper\PaidContent\Reader_State::media( get_post( $id ) );
		return $media ? '<div class="vwpm-full-playback" data-reader-player="' . esc_attr( $id ) . '" data-reader-marker="' . esc_attr( \VideoWhisper\PaidContent\Reader_State::marker( $id, $media['key'] ) ) . '">' . $html . '</div>' : $html;
	}
}
Reader_Media::register();
