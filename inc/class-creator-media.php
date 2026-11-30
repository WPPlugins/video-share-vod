<?php
/** Draft-first adapter for accepted creator uploads and recordings. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Media {
	const RECORD = '_vwvs_creator_media_v1';

	public static function register() {
        add_action( 'init', array( __CLASS__, 'approval' ), 99 );
		add_filter( 'videowhisper_creator_media_providers_v1', array( __CLASS__, 'providers' ) );
	}

	public static function providers( $providers ) {
		$providers = is_array( $providers ) ? $providers : array();
		$o = self::options();
		$providers['video-share-vod'] = array(
			'label' => __( 'Video Share VOD', 'video-share-vod' ), 'kind' => 'video', 'private_origin' => (bool) \VideoWhisper\Media\Private_Origin_V1::root(),
			'post_type' => $o['custom_post'] ?? 'video', 'publish_mode' => self::mode(),
			'preflight_v1' => array( __CLASS__, 'preflight' ), 'requirements_v1' => __( 'Video ownership, accepted formats and native publishing permissions are checked before saving. Private preparation also needs hosting media tools.', 'video-share-vod' ),
			'allowed' => array( __CLASS__, 'allowed' ), 'create' => array( __CLASS__, 'create' ),
			'resolve' => array( __CLASS__, 'resolve' ), 'publish' => array( __CLASS__, 'publish' ),
			'settings_url' => admin_url( 'admin.php?page=video-share-creator' ),
			'upload_url' => ! empty( $o['p_videowhisper_plupload'] ) ? get_permalink( (int) $o['p_videowhisper_plupload'] ) : '',
		);
		return $providers;
	}

    public static function approval() {
        $o = self::options();
        \VideoWhisper\Media\Approval_V1::register( 'video-share-vod', $o['custom_post'] ?? 'video', static function( $post ) { $o = self::options(); return self::allowed() && \VWvideoShare::hasPriviledge( is_string( $o['publishList'] ?? null ) ? $o['publishList'] : '' ); }, array( __CLASS__, 'prepared' ), null, array( __CLASS__, 'mode' ) );
    }
    public static function prepared( $post ) {
        if ( ! metadata_exists( 'post', $post->ID, '_vwvs_private_origin_v1' ) ) { return true; }
        $r = get_post_meta( $post->ID, self::RECORD, true ); $owner = (int) $post->post_author;
        $path = \VideoWhisper\Media\Private_Origin_V1::file( get_post_meta( $post->ID, 'video-source-file', true ), $owner );
        return $path && is_array( $r ) && $owner === ( $r['owner_id'] ?? null ) && get_current_blog_id() === ( $r['blog_id'] ?? null ) && 'accepted' === ( $r['state'] ?? '' ) && true === ( $r['playable'] ?? false ) && filesize( $path ) === ( $r['size'] ?? null ) && is_string( $r['sha256'] ?? null ) && hash_equals( $r['sha256'], hash_file( 'sha256', $path ) ) && self::playable( self::media( $path ) ?: array() );
    }

	private static function options() { $options = \VWvideoShare::getOptions(); return is_array( $options ) ? $options : array(); }

	public static function mode() {
		return \VideoWhisper\Media\Approval_V1::mode( get_current_user_id(), 'direct' === ( self::options()['creatorPublishMode'] ?? 'review' ) ? 'direct' : 'review' );
	}

	/** The owned legacy CPT suppresses native Add New with create_posts=false. */
	public static function allowed() {
		$o = self::options(); $name = $o['custom_post'] ?? '';
		$type = is_string( $name ) && preg_match( '/\A[a-z0-9_-]{1,20}\z/', $name ) ? get_post_type_object( $name ) : false;
		if ( ! $type || ! get_current_user_id() || ! current_user_can( 'upload_files' ) || ! \VWvideoShare::hasPriviledge( is_string( $o['shareList'] ?? null ) ? $o['shareList'] : '' ) ) { return false; }
		$cap = $type->cap->create_posts ?? '';
		if ( false === $cap && ! empty( $type->_vwvs_managed ) ) { $cap = $type->cap->edit_posts ?? ''; }
		return is_string( $cap ) && '' !== $cap && current_user_can( $cap );
	}

	private static function error( $code = 'unavailable', $post = null ) {
		$data = $post instanceof \WP_Post && (int) $post->post_author === get_current_user_id() && current_user_can( 'edit_post', $post->ID ) ? array( 'review_needed' => true, 'result' => self::result( $post, false ) ) : null;
		return new \WP_Error( 'vwvs_creator_' . $code, __( 'The video needs review before this action can continue. Open its editor if a draft is available.', 'video-share-vod' ), $data );
	}

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function context( $attachment_id, $context ) {
		if ( ! is_array( $context ) || 1 !== ( $context['schema'] ?? null ) || get_current_user_id() !== ( $context['owner_id'] ?? null ) || get_current_blog_id() !== ( $context['blog_id'] ?? null ) || ! get_current_user_id() || self::id( $attachment_id ) !== ( $context['attachment_id'] ?? null ) || ! is_string( $context['token'] ?? null ) || ! preg_match( '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $context['token'] ) || ! in_array( $context['publish_mode'] ?? null, array( 'review', 'direct' ), true ) || 'video' !== ( $context['kind'] ?? null ) || ! in_array( $context['source'] ?? null, array( 'upload', 'recording' ), true ) ) { return false; }
		foreach ( array( 'title' => 200, 'description' => 4000 ) as $key => $limit ) {
			$value = $context[ $key ] ?? null;
			if ( ! is_string( $value ) || str_contains( $value, chr( 0 ) ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value ) ) > $limit || wp_strip_all_tags( $value ) !== $value ) { return false; }
		}
		return true;
	}

	private static function canonical( $path ) {
		if ( ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		$real = realpath( $path ); return $real && is_file( $real ) ? wp_normalize_path( $real ) : false;
	}

	private static function root( $create = false, $private = false ) {
		if ( $private ) { return \VideoWhisper\Media\Private_Origin_V1::scope( get_current_user_id(), $create ); }
		$o = self::options(); $path = $o['uploadsPath'] ?? '';
		if ( ! is_string( $path ) || '' === $path || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		if ( $create && ! is_dir( $path ) && ! wp_mkdir_p( $path ) ) { return false; }
		$real = realpath( $path ); return $real && is_dir( $real ) ? untrailingslashit( wp_normalize_path( $real ) ) : false;
	}

	/** WordPress parses real video streams; filename/browser kind alone is insufficient. */
	private static function media( $path ) {
		if ( ! function_exists( 'wp_read_video_metadata' ) ) { require_once ABSPATH . 'wp-admin/includes/media.php'; }
        $seconds = null;
        $observer = static function( $metadata, $file, $format, $raw ) use ( $path, &$seconds ) { if ( wp_normalize_path( $file ) === wp_normalize_path( $path ) && is_array( $raw ) ) { $seconds = $raw['playtime_seconds'] ?? null; } return $metadata; };
        add_filter( 'wp_read_video_metadata', $observer, PHP_INT_MAX, 4 );
        try { $data = wp_read_video_metadata( $path ); }
        finally { remove_filter( 'wp_read_video_metadata', $observer, PHP_INT_MAX ); }
        if ( is_array( $data ) && is_numeric( $seconds ) && is_finite( (float) $seconds ) && $seconds > 0 && $seconds <= 604800 ) { $data['length'] = (int) ceil( $seconds ); }

		if ( ! is_array( $data ) || ! in_array( $data['mime_type'] ?? '', array( 'video/mp4', 'video/webm', 'video/ogg', 'video/quicktime' ), true ) || ! is_numeric( $data['width'] ?? null ) || ! is_numeric( $data['height'] ?? null ) || min( (int) $data['width'], (int) $data['height'] ) < 1 || max( (int) $data['width'], (int) $data['height'] ) > 16384 ) { return false; }
		// WordPress 6.9 omits codec. Its bundled parser still identifies fourcc.
		if ( empty( $data['codec'] ) ) {
			require_once ABSPATH . WPINC . '/ID3/getid3.php';
			try {
				$parser = new \getID3(); $details = $parser->analyze( $path ); $parts = array();
				foreach ( array( 'codec', 'fourcc' ) as $key ) {
					$value = $details['video'][ $key ] ?? null;
					if ( is_string( $value ) && strlen( $value ) <= 128 ) { $parts[] = $value; }
				}
				$data['codec'] = implode( ' ', $parts );
			} catch ( \Throwable $error ) { $data['codec'] = ''; }
		}
		return $data;
	}

	private static function playable( $data ) {
		$mime = $data['mime_type'] ?? ''; $codec = strtolower( (string) ( $data['codec'] ?? '' ) ); $format = strtolower( (string) ( $data['dataformat'] ?? '' ) );
		return is_numeric( $data['length'] ?? null ) && (float) $data['length'] > 0 && ( 'video/mp4' === $mime && ( str_contains( $codec, 'h.264' ) || str_contains( $codec, 'h264' ) || str_contains( $codec, 'avc' ) ) || 'video/webm' === $mime && in_array( $format, array( 'vp8', 'vp9', 'v_vp8', 'v_vp9', 'webm' ), true ) || 'video/ogg' === $mime && ( 'theora' === $format || str_contains( $codec, 'theora' ) ) );
	}

	private static function source( $attachment_id ) {
		$private = \VideoWhisper\Media\Private_Origin_V1::attachment( $attachment_id );
		$post = get_post( $attachment_id ); $uploads = wp_get_upload_dir();
		$root = is_string( $uploads['basedir'] ?? null ) && ! str_contains( $uploads['basedir'], chr( 0 ) ) ? realpath( $uploads['basedir'] ) : false;
		$path = $post instanceof \WP_Post && 'attachment' === $post->post_type && (int) $post->post_author === get_current_user_id() && ! $post->post_parent && ( 'inherit' === $post->post_status || $private ) && current_user_can( 'edit_post', $attachment_id ) ? self::canonical( get_attached_file( $attachment_id, true ) ) : false;
		if ( ! $path || ( ! $private && ( ! $root || ! str_starts_with( $path, trailingslashit( wp_normalize_path( $root ) ) ) ) ) || ! is_readable( $path ) || filesize( $path ) < 1 || filesize( $path ) > wp_max_upload_size() ) { return false; }
		$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov' ), true ) ) { return false; }
		$data = self::media( $path );
		$mimes = array( 'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg', 'mov' => 'video/quicktime' );
		if ( ! $data || ( $data['mime_type'] ?? '' ) !== $mimes[ $ext ] || ! str_starts_with( (string) $post->post_mime_type, 'video/' ) ) { return false; }
		return array( 'private' => (bool) $private, 'path' => $path, 'ext' => $ext, 'data' => $data );
	}

	/** Additive read-only destination check before the shared first-dispatch receipt. */
	public static function preflight( $attachment, $context, $phase = 'dispatch' ) {
		if ( ! self::context( $attachment, $context ) || ! self::allowed() ) { return self::error(); }
		$post = get_post( $attachment ); $path = get_attached_file( $attachment, true );
		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type || (int) $post->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $post->ID ) || ! is_string( $path ) || ! in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), array( 'mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov' ), true ) ) { return self::error(); }
		return 'dispatch' !== $phase || self::source( $attachment ) ? true : self::error();
	}

	private static function result( $post, $ready ) {
		return array( 'post_id' => (int) $post->ID, 'post_type' => $post->post_type, 'status' => $post->post_status, 'edit_url' => get_edit_post_link( $post->ID, 'raw' ) ?: '', 'view_url' => 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ), 'ready' => (bool) $ready );
	}

	/** Resolve is read-only; incomplete/ambiguous work never starts another copy. */
	public static function resolve( $attachment_id, $context ) {
		if ( ! self::context( $attachment_id, $context ) || ! self::allowed() ) { return self::error(); }
		$o = self::options();
		global $wpdb;
		// Query the exact destination token across types/statuses so a changed owner
		// or unregistered post type cannot be mistaken for a fresh missing intake.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh bounded workflow identity read; metadata can change between save and resolve.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s AND m.meta_value=%s AND p.ID<>%d LIMIT 2", '_vw_creator_media_token', $context['token'], $attachment_id ) );
		if ( $wpdb->last_error ) { return self::error( 'lookup' ); }
		$posts = array_filter( array_map( 'get_post', $ids ) );
		if ( ! $posts ) { return null; }
		if ( 1 !== count( $posts ) ) { return self::error( 'ambiguous' ); }
		$post = reset( $posts ); $record = get_post_meta( $post->ID, self::RECORD, true );
		if ( (int) $post->post_author !== get_current_user_id() || $post->post_type !== ( $o['custom_post'] ?? 'video' ) ) { return self::error( 'changed' ); }
		if ( ! current_user_can( 'edit_post', $post->ID ) || ! in_array( $post->post_status, array( 'draft', 'pending', 'private', 'publish' ), true ) || ! is_array( $record ) || 1 !== ( $record['schema'] ?? null ) || get_current_user_id() !== ( $record['owner_id'] ?? null ) || get_current_blog_id() !== ( $record['blog_id'] ?? null ) || $attachment_id !== ( $record['attachment_id'] ?? null ) || $attachment_id !== (int) get_post_meta( $post->ID, '_vw_creator_media_attachment', true ) || $context['token'] !== ( $record['token'] ?? null ) || $context['source'] !== ( $record['source'] ?? null ) || 'video' !== ( $record['kind'] ?? null ) || $context['publish_mode'] !== ( $record['publish_mode'] ?? null ) || 'accepted' !== ( $record['state'] ?? null ) ) { return self::error( 'changed', $post ); }
		$original = get_post( $attachment_id );
		$original_path = $original instanceof \WP_Post && 'attachment' === $original->post_type && (int) $original->post_author === get_current_user_id() ? self::canonical( get_attached_file( $attachment_id, true ) ) : false;
		if ( ! $original_path || ! is_string( $record['source_path_sha256'] ?? null ) || ! hash_equals( $record['source_path_sha256'], hash( 'sha256', $original_path ) ) ) { return self::error( 'changed', $post ); }
		$root = self::root( false, 'private' === ( $record['storage'] ?? '' ) ); $path = self::canonical( get_post_meta( $post->ID, 'video-source-file', true ) );
		$relative = 'creator-media/site-' . get_current_blog_id() . '/owner-' . get_current_user_id() . '/' . $context['token'] . '/source.' . ( $record['ext'] ?? '' );
		if ( ! $root || ! $path || $path !== $root . '/' . $relative || ( $record['file'] ?? null ) !== $relative || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $root ), $record['root_id'] ) || ! is_int( $record['size'] ?? null ) || filesize( $path ) !== $record['size'] || ! is_string( $record['sha256'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $record['sha256'] ) || ! hash_equals( $record['sha256'], hash_file( 'sha256', $path ) ) ) { return self::error( 'missing', $post ); }
		$ready = ! empty( $record['playable'] );
		if ( ! $ready && 'private' !== ( $record['storage'] ?? '' ) ) {
			$adaptive = get_post_meta( $post->ID, 'video-adaptive', true );
			foreach ( is_array( $adaptive ) ? $adaptive : array() as $key => $format ) {
				if ( ! in_array( $key, array( 'high', 'mobile' ), true ) || ! is_array( $format ) ) { continue; }
				$converted = self::canonical( $format['file'] ?? '' );
				if ( $converted && str_starts_with( $converted, trailingslashit( dirname( $path ) ) ) ) {
					$metadata = self::media( $converted );
					if ( $metadata && self::playable( $metadata ) ) { $ready = true; break; }
				}
			}
		}
		return self::result( $post, $ready );
	}

	public static function create( $attachment_id, $context ) {
		$attachment_id = self::id( $attachment_id );
		if ( ! self::context( $attachment_id, $context ) || ! self::allowed() ) { return self::error(); }
		$existing = self::resolve( $attachment_id, $context );
		if ( null !== $existing ) { return $existing; }
		$o = self::options();
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh source-association check beneath the producer's durable attachment claim.
		$used = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key=%s AND meta_value=%s LIMIT 1", '_vw_creator_media_attachment', (string) $attachment_id ) );
		if ( $wpdb->last_error ) { return self::error( 'lookup' ); }
		$source = ! $used ? self::source( $attachment_id ) : false;
		if ( ! $source ) { return self::error( 'source' ); }
		$relative = 'creator-media/site-' . get_current_blog_id() . '/owner-' . get_current_user_id() . '/' . $context['token'] . '/source.' . $source['ext'];
		$record = array( 'storage' => ! empty( $source['private'] ) ? 'private' : 'standard', 'schema' => 1, 'owner_id' => get_current_user_id(), 'blog_id' => get_current_blog_id(), 'attachment_id' => $attachment_id, 'token' => $context['token'], 'kind' => 'video', 'source' => $context['source'], 'state' => 'creating', 'publish_mode' => $context['publish_mode'], 'source_path_sha256' => hash( 'sha256', $source['path'] ), 'ext' => $source['ext'], 'file' => $relative );
		$post_id = wp_insert_post( wp_slash( array( 'post_type' => $o['custom_post'] ?? 'video', 'post_status' => 'draft', 'post_author' => get_current_user_id(), 'post_title' => sanitize_text_field( $context['title'] ), 'post_content' => sanitize_textarea_field( $context['description'] ), 'meta_input' => array( '_vw_creator_media_token' => $context['token'], '_vw_creator_media_attachment' => $attachment_id, self::RECORD => $record ) ) ), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) { return self::error( 'draft' ); }
		$post = get_post( $post_id ); $root = self::root( true, ! empty( $source['private'] ) );
		if ( ! $root || ! self::allowed() || ! current_user_can( 'edit_post', $post_id ) || is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < filesize( $source['path'] ) ) { return self::error( 'storage', $post ); }
		$target = $root . '/' . $relative; $folder = dirname( $target );
		if ( file_exists( $folder ) || ! wp_mkdir_p( $folder ) || wp_normalize_path( realpath( $folder ) ) !== $folder || file_exists( $target ) || ! ( ! empty( $source['private'] ) ? \VideoWhisper\Media\Private_Origin_V1::copy( $source['path'], $target ) : copy( $source['path'], $target ) ) ) { return self::error( 'copy', $post ); }
		$hash = hash_file( 'sha256', $target );
		if ( ! is_string( $hash ) || ! hash_equals( hash_file( 'sha256', $source['path'] ), $hash ) || ! self::allowed() || ! current_user_can( 'edit_post', $post_id ) ) { return self::error( 'copy', $post ); }
		$record = array_merge( $record, array( 'state' => 'accepted', 'root_id' => hash( 'sha256', $root ), 'sha256' => $hash, 'size' => filesize( $target ), 'playable' => self::playable( $source['data'] ) ) );
		if ( ! empty( $source['private'] ) ) { update_post_meta( $post_id, '_vwvs_private_origin_v1', array( 'v' => 1, 'site_id' => get_current_blog_id(), 'owner_id' => get_current_user_id(), 'attachment_id' => $attachment_id ) ); }
		update_post_meta( $post_id, 'video-source-file', $target );
		if ( empty( $source['private'] ) ) {
			add_post_meta( $post_id, '_vwvs_managed_source_file', wp_slash( $target ), true );
		}
		update_post_meta( $post_id, 'video-adaptive', array() );
		foreach ( array( 'video-width' => 'width', 'video-height' => 'height', 'video-duration' => 'length', 'video-bitrate' => 'bitrate' ) as $key => $field ) { update_post_meta( $post_id, $key, (int) ( $source['data'][ $field ] ?? 0 ) ); }
		update_post_meta( $post_id, 'video-source-size', filesize( $target ) );
		update_post_meta( $post_id, 'video-views', 0 ); update_post_meta( $post_id, 'video-lastview', 0 );
		if ( false === update_post_meta( $post_id, self::RECORD, $record ) ) { return self::error( 'record', $post ); }
		$default_category = (int) get_option( 'default_category' );
		if ( $default_category ) { wp_set_post_categories( $post_id, array( $default_category ) ); }
		// Only this explicit intake runs processing; resolve/discovery never process media.
		if ( empty( $source['private'] ) && ! empty( $o['enable_exec'] ) ) { \VWvideoShare::updateVideo( $post_id, true ); \VWvideoShare::updatePostThumbnail( $post_id, true ); }
		if ( is_multisite() ) { clean_dirsize_cache( $target ); }
		return self::resolve( $attachment_id, $context );
	}

	public static function publish( $post_id, $context ) {
		$post = get_post( self::id( $post_id ) ); $attachment_id = is_array( $context ) ? self::id( $context['attachment_id'] ?? null ) : 0;
		if ( ! $post || (int) $post->post_author !== get_current_user_id() || ! self::context( $attachment_id, $context ) || ! self::allowed() || ! current_user_can( 'edit_post', $post->ID ) ) { return self::error(); }
		$resolved = self::resolve( $attachment_id, $context );
		$o = self::options(); $type = get_post_type_object( $post->post_type ); $record = get_post_meta( $post->ID, self::RECORD, true );
		if ( is_wp_error( $resolved ) || ! is_array( $resolved ) || $post->ID !== $resolved['post_id'] || ! $resolved['ready'] || ! is_array( $record ) || 'direct' !== $context['publish_mode'] || 'direct' !== ( $record['publish_mode'] ?? null ) || 'direct' !== self::mode() || ! $type || ! is_string( $type->cap->publish_posts ?? null ) || ! current_user_can( $type->cap->publish_posts ) || ! \VWvideoShare::hasPriviledge( is_string( $o['publishList'] ?? null ) ? $o['publishList'] : '' ) || ! in_array( $post->post_status, array( 'draft', 'publish' ), true ) ) { return self::error( 'review', $post ); }
		if ( 'publish' !== $post->post_status ) {
			$updated = wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ), true );
			if ( is_wp_error( $updated ) ) { return self::error( 'publication', $post ); }
		}
		return self::result( get_post( $post->ID ), true );
	}
}
Creator_Media::register();
