<?php
/** Explicitly published promotional clips shared by VOD and aggregate listings. */
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Public_Preview {
	const META_KEY = '_vwvs_public_preview_v1';
	const MAX_BYTES = 8388608;
	private static $resolved = array();
	private static $errors = array();

	public static function register() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'save_post' ), 40, 3 );
		add_filter( 'redirect_post_location', array( __CLASS__, 'redirect' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'clean_post_cache', array( __CLASS__, 'clear_cache' ) );
	}

	public static function clear_cache( $id ) { unset( self::$resolved[ get_current_blog_id() . ':' . (int) $id ] ); }

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function editable( $post ) {
		$options = \VWvideoShare::getOptions();
		return $post instanceof \WP_Post && $post->post_type === ( $options['custom_post'] ?? 'video' ) && current_user_can( 'edit_post', $post->ID );
	}

	private static function uploads() {
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) || ! is_string( $uploads['basedir'] ?? null ) || ! is_string( $uploads['baseurl'] ?? null ) ) { return false; }
		$root = realpath( $uploads['basedir'] );
		$url = wp_parse_url( $uploads['baseurl'] ); $home = wp_parse_url( home_url( '/' ) );
		if ( ! $root || ! is_array( $url ) || ! is_array( $home ) || ! in_array( $url['scheme'] ?? '', array( 'https', 'http' ), true ) || ( $url['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || strtolower( $url['host'] ?? '' ) !== strtolower( $home['host'] ?? '' ) || (int) ( $url['port'] ?? ( 'https' === $url['scheme'] ? 443 : 80 ) ) !== (int) ( $home['port'] ?? ( 'https' === ( $home['scheme'] ?? '' ) ? 443 : 80 ) ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['query'] ) || isset( $url['fragment'] ) ) { return false; }
		return array( 'root' => untrailingslashit( wp_normalize_path( $root ) ), 'url' => untrailingslashit( $uploads['baseurl'] ) );
	}

	private static function canonical( $path ) {
		if ( ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		$real = realpath( $path );
		return $real && is_file( $real ) ? wp_normalize_path( $real ) : false;
	}

	/** Require a separately uploaded clip; never substitute an original or an adaptive playback file. */
	private static function source( $post, $attachment_id, $uploads ) {
		$attachment = get_post( $attachment_id );
		$path = $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type && 'video/mp4' === $attachment->post_mime_type ? self::canonical( get_attached_file( $attachment_id, true ) ) : false;
		if ( ! $path || ! str_starts_with( $path, $uploads['root'] . '/' ) || str_starts_with( $path, $uploads['root'] . '/vwvs-public-previews/' ) || 'mp4' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) { return false; }
		foreach ( array( 'video-source-file', 'picture-source-file', 'download-source-file' ) as $key ) {
			$body = get_post_meta( $post->ID, $key, true );
			if ( $body && ! is_string( $body ) ) { return false; }
			if ( self::canonical( $body ) === $path ) { return false; }
		}
		$adaptive = get_post_meta( $post->ID, 'video-adaptive', true );
		if ( $adaptive && ! is_array( $adaptive ) ) { return false; }
		foreach ( (array) $adaptive as $format ) {
			if ( is_array( $format ) && self::canonical( $format['file'] ?? '' ) === $path ) { return false; }
		}
		return array( 'path' => $path, 'attachment' => $attachment );
	}

	/** Only a validated immutable public copy is returned; reads create nothing. */
	public static function resolve( $post_id ) {
		$id = self::id( $post_id );
		$key = get_current_blog_id() . ':' . $id;
		if ( array_key_exists( $key, self::$resolved ) ) { return self::$resolved[ $key ]; }
		self::$resolved[ $key ] = false;
		$post = $id ? get_post( $id ) : null;
		$options = \VWvideoShare::getOptions();
		$record = $id ? get_post_meta( $id, self::META_KEY, true ) : null;
		if ( ! $post instanceof \WP_Post || $post->post_type !== ( $options['custom_post'] ?? 'video' ) || 'publish' !== $post->post_status || post_password_required( $post ) || ! is_array( $record ) || 1 !== ( $record['v'] ?? null ) || get_current_blog_id() !== ( $record['site_id'] ?? null ) || $id !== ( $record['post_id'] ?? null ) || 'independent_public_preview' !== ( $record['purpose'] ?? null ) || ! self::id( $record['approved_by'] ?? null ) || ! is_int( $record['approved_at'] ?? null ) || $record['approved_at'] < 1 || ! self::id( $record['attachment_id'] ?? null ) || ! is_int( $record['width'] ?? null ) || ! is_int( $record['height'] ?? null ) || min( $record['width'], $record['height'] ) < 1 || max( $record['width'], $record['height'] ) > 1280 || ! is_numeric( $record['duration'] ?? null ) || ! is_finite( (float) $record['duration'] ) || $record['duration'] <= 0 || $record['duration'] > 30 || ! is_string( $record['sha256'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $record['sha256'] ) ) { return false; }
		$uploads = self::uploads();
		if ( ! $uploads || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $uploads['root'] ), $record['root_id'] ) || ! is_string( $record['file'] ?? null ) || ! preg_match( '/\Avwvs-public-previews\/site-' . get_current_blog_id() . '\/post-' . $id . '-[a-f0-9-]{36}\.mp4\z/', $record['file'] ) ) { return false; }
		$source = self::source( $post, $record['attachment_id'], $uploads );
		if ( ! $source || ! is_string( $record['source_path_sha256'] ?? null ) || ! hash_equals( hash( 'sha256', $source['path'] ), $record['source_path_sha256'] ) ) { return false; }
		$path = self::canonical( $uploads['root'] . '/' . $record['file'] );
		if ( ! $path || $path !== $uploads['root'] . '/' . $record['file'] || filesize( $path ) > self::MAX_BYTES || ! hash_equals( $record['sha256'], hash_file( 'sha256', $path ) ) ) { return false; }
		self::$resolved[ $key ] = array( 'url' => $uploads['url'] . '/' . $record['file'], 'width' => $record['width'], 'height' => $record['height'], 'duration' => (float) $record['duration'] );
		return self::$resolved[ $key ];
	}

	private static function error() {
		return new \WP_Error( 'vwvs_public_preview', __( 'The public preview could not be saved. Choose a separate MP4 clip up to 30 seconds, 8 MB and 1280 pixels on its longest side.', 'video-share-vod' ) );
	}

	/** Explicit owner/editor approval publishes a separate bounded clip. */
	public static function set( $post_id, $attachment_id, $approved, $nonce ) {
		$id = self::id( $post_id ); $post = $id ? get_post( $id ) : null;
		if ( ! is_bool( $approved ) || ! self::editable( $post ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwvs_public_preview_' . $id ) ) { return self::error(); }
		unset( self::$resolved[ get_current_blog_id() . ':' . $id ] );
		if ( ! $approved ) { delete_post_meta( $id, self::META_KEY ); return true; }
		$uploads = self::uploads();
		$attachment_id = self::id( $attachment_id );
		$source = $uploads && $attachment_id ? self::source( $post, $attachment_id, $uploads ) : false;
		if ( ! $source || ! current_user_can( 'edit_post', $attachment_id ) || ! is_readable( $source['path'] ) || filesize( $source['path'] ) > self::MAX_BYTES || filesize( $source['path'] ) < 1 ) { return self::error(); }
		if ( ! function_exists( 'wp_read_video_metadata' ) ) { require_once ABSPATH . 'wp-admin/includes/media.php'; }
        $seconds = null;
        $observer = static function( $metadata, $file, $format, $raw ) use ( $source, &$seconds ) { if ( wp_normalize_path( $file ) === wp_normalize_path( $source['path'] ) && is_array( $raw ) ) { $seconds = $raw['playtime_seconds'] ?? null; } return $metadata; };
        add_filter( 'wp_read_video_metadata', $observer, PHP_INT_MAX, 4 );
        try { $metadata = wp_read_video_metadata( $source['path'] ); } finally { remove_filter( 'wp_read_video_metadata', $observer, PHP_INT_MAX ); }
        if ( is_array( $metadata ) && is_numeric( $seconds ) && is_finite( (float) $seconds ) && $seconds > 0 ) { $metadata['length'] = (float) $seconds; }
		$width = (int) ( $metadata['width'] ?? 0 ); $height = (int) ( $metadata['height'] ?? 0 ); $duration = (float) ( $metadata['length'] ?? 0 );
		if ( ! is_array( $metadata ) || min( $width, $height ) < 1 || max( $width, $height ) > 1280 || ! is_finite( $duration ) || $duration <= 0 || $duration > 30 || 'video/mp4' !== ( $metadata['mime_type'] ?? '' ) ) { return self::error(); }
		$before = get_post_meta( $id, self::META_KEY, true );
		$hash = hash_file( 'sha256', $source['path'] );
		if ( is_array( $before ) && $attachment_id === ( $before['attachment_id'] ?? null ) && $hash === ( $before['sha256'] ?? null ) && self::resolve( $id ) ) { return true; }
		if ( is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < filesize( $source['path'] ) ) { return self::error(); }
		$folder = $uploads['root'] . '/vwvs-public-previews/site-' . get_current_blog_id();
		if ( ! wp_mkdir_p( $folder ) || wp_normalize_path( realpath( $folder ) ) !== $folder ) { return self::error(); }
		$file = 'vwvs-public-previews/site-' . get_current_blog_id() . '/post-' . $id . '-' . wp_generate_uuid4() . '.mp4';
		$target = $uploads['root'] . '/' . $file;
		if ( file_exists( $target ) || ! copy( $source['path'], $target ) ) { return self::error(); }
		if ( ! hash_equals( $hash, hash_file( 'sha256', $target ) ) || ! self::editable( get_post( $id ) ) ) { wp_delete_file( $target ); return self::error(); }
		$record = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'post_id' => $id, 'attachment_id' => $attachment_id, 'file' => $file, 'root_id' => hash( 'sha256', $uploads['root'] ), 'source_path_sha256' => hash( 'sha256', $source['path'] ), 'sha256' => $hash, 'width' => $width, 'height' => $height, 'duration' => $duration, 'approved_by' => get_current_user_id(), 'approved_at' => time(), 'purpose' => 'independent_public_preview' );
		if ( false === update_post_meta( $id, self::META_KEY, $record ) ) { wp_delete_file( $target ); return self::error(); }
		unset( self::$resolved[ get_current_blog_id() . ':' . $id ] );
		if ( is_multisite() ) { clean_dirsize_cache( $target ); }
		return true;
	}

	public static function add_meta_box( $type, $post ) {
		if ( self::editable( $post ) ) { add_meta_box( 'vwvs-public-preview', __( 'Public hover preview', 'video-share-vod' ), array( __CLASS__, 'meta_box' ), $type, 'side' ); }
	}

	public static function meta_box( $post ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form escapes all values internally.
		echo self::form( $post->ID );
	}

	public static function form( $post_id ) {
		$post = get_post( $post_id );
		if ( ! self::editable( $post ) ) { return ''; }
		$record = get_post_meta( $post_id, self::META_KEY, true );
		$attachment_id = is_array( $record ) ? self::id( $record['attachment_id'] ?? null ) : 0;
		return '<div class="vwvs-public-preview"><input type="hidden" name="vwvs_preview_form" value="1"><input type="hidden" name="vwvs_preview_nonce" value="' . esc_attr( wp_create_nonce( 'vwvs_public_preview_' . $post_id ) ) . '"><label>' . esc_html__( 'Promotional clip attachment ID', 'video-share-vod' ) . '<input type="number" min="1" step="1" name="vwvs_preview_attachment" value="' . esc_attr( $attachment_id ?: '' ) . '"></label><p><label><input type="checkbox" name="vwvs_preview_approved" value="1"' . checked( (bool) $record, true, false ) . '> ' . esc_html__( 'Publish this independent promotional clip for hover previews', 'video-share-vod' ) . '</label></p><p class="description">' . esc_html__( 'Upload a separate MP4 clip to Media Library, then enter its attachment ID. Maximum 30 seconds, 8 MB and 1280 pixels on the longest side. Do not select private content or a full-length video.', 'video-share-vod' ) . '</p><p class="description">' . esc_html__( 'Saving publishes a separate copy that anyone with its link can view. Turning this off stops new listings from using it; shared or cached copies may remain public.', 'video-share-vod' ) . '</p></div>';
	}

	public static function save_post( $id, $post, $update ) {
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $_POST['vwvs_preview_form'] ) || ! is_string( $_POST['vwvs_preview_form'] ) || '1' !== wp_unslash( $_POST['vwvs_preview_form'] ) ) { return; }
		$nonce = isset( $_POST['vwvs_preview_nonce'] ) && is_string( $_POST['vwvs_preview_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwvs_preview_nonce'] ) ) : '';
		$attachment = isset( $_POST['vwvs_preview_attachment'] ) && is_string( $_POST['vwvs_preview_attachment'] ) ? wp_unslash( $_POST['vwvs_preview_attachment'] ) : '';
		$approved = isset( $_POST['vwvs_preview_approved'] ) && is_string( $_POST['vwvs_preview_approved'] ) && '1' === wp_unslash( $_POST['vwvs_preview_approved'] );
		$result = self::set( $id, $attachment, $approved, $nonce );
		if ( is_wp_error( $result ) ) { self::$errors[ $id ] = true; }
	}

	public static function redirect( $location ) {
		return self::$errors ? add_query_arg( 'vwvs_preview_error', 1, $location ) : $location;
	}

	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only notice; no mutation.
		if ( current_user_can( 'upload_files' ) && isset( $_GET['vwvs_preview_error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( self::error()->get_error_message() ) . '</p></div>';
		}
	}
}
Public_Preview::register();
