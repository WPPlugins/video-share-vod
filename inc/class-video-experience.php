<?php
/** Additive viewing chrome and private, read-only creator processing feedback. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Video_Experience {
	public static function register() {
		// Run before MicroPayments' final content policy. Never replace its decision.
		add_filter( 'the_content', array( __CLASS__, 'detail' ), 999 );
		add_shortcode( 'videowhisper_video_status', array( __CLASS__, 'workspace' ) );
		add_action( 'wp_ajax_vwvs_video_status', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_assets' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'private_headers' ), 1 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_post_vwvs_detail_presentation', array( __CLASS__, 'save_presentation' ) );
	}
	private static function options() { $o = \VWvideoShare::getOptions(); return is_array( $o ) ? $o : array(); }
	private static function id( $value ) { return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $value ) ? (int) $value : 0; }
	private static function type() { $o = self::options(); return is_string( $o['custom_post'] ?? null ) ? $o['custom_post'] : 'video'; }
	private static function private_response() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard page-cache exclusion contract.
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
	private static function method() { return isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : ''; }
	private static function page_number() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current-owner navigation, validated before use.
		if ( ! isset( $_GET['vwvs_status_page'] ) || ! is_string( $_GET['vwvs_status_page'] ) ) { return 1; }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only current-owner pagination; id() applies an anchored numeric allowlist.
		return min( 1000, self::id( wp_unslash( $_GET['vwvs_status_page'] ) ) ?: 1 );
	}
	private static function can_review( $post ) {
		return $post instanceof \WP_Post && self::type() === $post->post_type && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ) && current_user_can( 'edit_post', $post->ID ) && ( (int) $post->post_author === get_current_user_id() || current_user_can( 'manage_options' ) );
	}
	public static function private_headers() {
		$post = get_queried_object();
		if ( is_singular() && $post instanceof \WP_Post && ( self::can_review( $post ) || has_shortcode( $post->post_content, 'videowhisper_video_status' ) ) ) { self::private_response(); }
	}
	public static function page_assets() {
		$post = get_queried_object();
		if ( is_singular( self::type() ) || ( is_singular() && $post instanceof \WP_Post && has_shortcode( $post->post_content, 'videowhisper_video_status' ) ) ) { self::assets(); }
	}
	public static function assets( $script = false ) {
		wp_enqueue_style( 'vwvs-video-experience', plugins_url( 'interface/video-experience.css', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '3.4.0' );
		if ( $script ) {
			wp_enqueue_script( 'vwvs-video-experience', plugins_url( 'interface/video-experience.js', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '3.4.0', true );
			wp_localize_script( 'vwvs-video-experience', 'vwvsVideoStatus', array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'vwvs_video_status_' . get_current_blog_id() ), 'checking' => __( 'Checking current files…', 'video-share-vod' ), 'failed' => __( 'Status could not be checked. Reload this page and try again.', 'video-share-vod' ), 'checked' => __( 'Status checked. No processing jobs were started.', 'video-share-vod' ) ) );
		}
	}
	/** A cheap existence observation, never a media URL, job execution or completion claim. */
	private static function local_file_present( $path ) {
		if ( ! is_string( $path ) || '' === $path || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) || wp_is_stream( $path ) ) { return false; }
		$o = self::options(); $uploads = wp_get_upload_dir();
		$roots = array( $o['uploadsPath'] ?? '', $uploads['basedir'] ?? '' ); $real = realpath( $path );
		if ( ! $real || ! is_file( $real ) || ! is_readable( $real ) || filesize( $real ) < 1 ) { return false; }
		$real = wp_normalize_path( $real );
		foreach ( $roots as $root ) {
			if ( ! is_string( $root ) || '' === $root || str_contains( $root, chr( 0 ) ) ) { continue; }
			$root = realpath( $root ); if ( $root && str_starts_with( $real, trailingslashit( wp_normalize_path( $root ) ) ) ) { return true; }
		}
		return false;
	}
	public static function status( $post_id ) {
		$post = get_post( self::id( $post_id ) );
		if ( ! self::can_review( $post ) ) { return new \WP_Error( 'vwvs_status_permission', __( 'You cannot review this video.', 'video-share-vod' ) ); }
		$source = get_post_meta( $post->ID, 'video-source-file', true );
		// Protected sources use their native delivery qualification, never the public uploads roots.
		$private = Private_Delivery::marked( $post->ID );
		$source_present = $private ? (bool) Private_Delivery::source( $post ) : self::local_file_present( $source );
		$adaptive = get_post_meta( $post->ID, 'video-adaptive', true ); $rendition = false;
		if ( ! $private && is_array( $adaptive ) ) {
			foreach ( array_slice( $adaptive, 0, 20 ) as $file ) {
				if ( is_array( $file ) && ! in_array( $file['id'] ?? '', array( 'preview', 'thumb' ), true ) && in_array( $file['extension'] ?? '', array( 'mp4', 'webm', 'ogv' ), true ) && self::local_file_present( $file['file'] ?? null ) ) { $rendition = true; break; }
			}
		}
		$record = get_post_meta( $post->ID, Creator_Media::RECORD, true );
		$accepted = $source_present && is_array( $record ) && 'accepted' === ( $record['state'] ?? '' ) && (int) ( $record['owner_id'] ?? 0 ) === (int) $post->post_author && (int) ( $record['blog_id'] ?? 0 ) === get_current_blog_id() && true === ( $record['playable'] ?? null );
		if ( $rendition || $accepted ) {
			$state = 'review_playback'; $label = __( 'Playback file detected', 'video-share-vod' );
			$message = __( 'Open the native preview to verify playback before publishing. A file being present does not prove that conversion has finished.', 'video-share-vod' );
		} elseif ( $source_present ) {
			$state = 'processing_review'; $label = __( 'Processing needs review', 'video-share-vod' );
			$message = __( 'The source is retained, but a playback rendition has not been confirmed. Check again later or ask an administrator to review the native conversion queue. Do not upload a duplicate while processing is being reviewed.', 'video-share-vod' );
		} else {
			$state = 'source_unavailable'; $label = __( 'Source needs attention', 'video-share-vod' );
			$message = __( 'A local source could not be confirmed. Open the native editor to review the source or remote-import configuration. Existing content and purchase records have been retained.', 'video-share-vod' );
		}
		$status = get_post_status_object( $post->post_status );
		return array( 'post_id' => $post->ID, 'state' => $state, 'label' => $label, 'message' => $message, 'post_status' => $post->post_status, 'publication' => $status ? $status->label : __( 'Review publication status', 'video-share-vod' ), 'edit_url' => get_edit_post_link( $post->ID, 'raw' ) ?: '' );
	}
	private static function status_card( $post ) {
		$status = self::status( $post->ID ); if ( is_wp_error( $status ) ) { return ''; }
		$html = '<section class="vwvs-status-card" data-vwvs-status="' . esc_attr( $post->ID ) . '"><h3>' . esc_html( get_the_title( $post ) ) . '</h3><p class="vwvs-status-label">' . esc_html( $status['label'] ) . '</p><p class="vwvs-status-message">' . esc_html( $status['message'] ) . '</p><p class="vwvs-status-publication">' . esc_html( $status['publication'] ) . '</p>';
		if ( $status['edit_url'] ) { $html .= '<a class="ui tiny button" href="' . esc_url( $status['edit_url'] ) . '">' . esc_html__( 'Review in native editor', 'video-share-vod' ) . '</a>'; }
		return $html . '</section>';
	}
	public static function ajax() {
		self::private_response();
		if ( 'POST' !== self::method() ) { wp_send_json_error( array( 'message' => __( 'Use the status controls to check a video.', 'video-share-vod' ) ), 405 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated below before any private reads.
		$fields = wp_unslash( $_POST );
		if ( ! is_string( $fields['nonce'] ?? null ) || ! wp_verify_nonce( $fields['nonce'], 'vwvs_video_status_' . get_current_blog_id() ) ) { wp_send_json_error( array( 'message' => __( 'Reload the page before checking status.', 'video-share-vod' ) ), 403 ); }
		$ids = $fields['ids'] ?? null;
		if ( ! is_array( $ids ) || ! $ids || count( $ids ) > 10 ) { wp_send_json_error( array( 'message' => __( 'Choose up to ten videos to check.', 'video-share-vod' ) ), 400 ); }
		$results = array();
		foreach ( $ids as $id ) {
			if ( ! self::id( $id ) ) { wp_send_json_error( array( 'message' => __( 'Choose valid video identifiers.', 'video-share-vod' ) ), 400 ); }
			$status = self::status( $id );
			if ( is_wp_error( $status ) ) { wp_send_json_error( array( 'message' => $status->get_error_message() ), 403 ); }
			$results[] = $status;
		}
		wp_send_json_success( array( 'items' => $results ) );
	}
	public static function workspace() {
		self::private_response(); $type = get_post_type_object( self::type() );
		if ( ! is_user_logged_in() || ! $type || ! current_user_can( $type->cap->edit_posts ) || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) ) { return '<p>' . esc_html__( 'Sign in with permission to edit your videos to review processing.', 'video-share-vod' ) . '</p>'; }
		self::assets( true );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Bounded, current-owner pagination only.
		$page = self::page_number();
		$q = new \WP_Query( array( 'post_type' => self::type(), 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'author' => get_current_user_id(), 'posts_per_page' => 10, 'paged' => $page, 'orderby' => 'ID', 'order' => 'DESC' ) );
		$html = '<section class="vwvs-status-workspace"><h2>' . esc_html__( 'Video processing and publication', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'These checks read current files and publication status. They do not start conversion, retry a job or publish a draft.', 'video-share-vod' ) . '</p><div class="vwvs-status-items">';
		foreach ( $q->posts as $post ) { $html .= self::status_card( $post ); }
		if ( ! $q->posts ) { $html .= '<p>' . esc_html__( 'No videos on this page. Your existing uploads remain in their native workspace.', 'video-share-vod' ) . '</p>'; }
		$html .= '</div><button class="ui small button vwvs-status-refresh" type="button">' . esc_html__( 'Check status again', 'video-share-vod' ) . '</button><p class="vwvs-status-feedback" role="status" aria-live="polite"></p><nav aria-label="' . esc_attr__( 'Video status pages', 'video-share-vod' ) . '">';
		$base = get_permalink();
		if ( $page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwvs_status_page', $page - 1, $base ) ) . '">' . esc_html__( 'Previous videos', 'video-share-vod' ) . '</a>'; }
		if ( $page < (int) $q->max_num_pages ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwvs_status_page', $page + 1, $base ) ) . '">' . esc_html__( 'More videos', 'video-share-vod' ) . '</a>'; }
		return $html . '</nav></section>';
	}
	public static function detail( $content ) {
		if ( is_embed() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_singular( self::type() ) || ! is_main_query() || ! in_the_loop() || ! is_string( $content ) || str_contains( $content, 'class="vwvs-video-detail"' ) || 'classic' === get_option( 'vwvs_detail_presentation', 'modern' ) ) { return $content; }
		$post = get_post(); $o = self::options();
		// Keep the native denied/player result untouched. The final commerce filter still runs next.
		if ( ! $post || \VWvideoShare::video_access_error( $post, $o ) ) { return $content; }
		self::assets(); $author = get_userdata( $post->post_author ); $creator_url = '';
		if ( is_callable( array( '\\VideoWhisper\\PaidContent\\Creator_Storefront', 'profile_url' ) ) ) { $creator_url = \VideoWhisper\PaidContent\Creator_Storefront::profile_url( (int) $post->post_author ); }
		$html = '<div class="vwvs-video-detail"><div class="vwvs-video-detail-body">' . $content . '</div><aside class="vwvs-video-context"><h2>' . esc_html__( 'About this video', 'video-share-vod' ) . '</h2>';
		if ( $author ) { $html .= '<p>' . ( $creator_url ? '<a href="' . esc_url( $creator_url ) . '">' . esc_html( $author->display_name ) . '</a>' : esc_html( $author->display_name ) ) . '</p>'; }
		$duration = get_post_meta( $post->ID, 'video-duration', true );
		if ( is_numeric( $duration ) && is_finite( (float) $duration ) && $duration > 0 && $duration < 31536000 ) {
			/* translators: %s: Video duration in minutes and seconds. */
			$html .= '<p>' . esc_html( sprintf( __( 'Duration: %s', 'video-share-vod' ), floor( $duration / 60 ) . ':' . sprintf( '%02d', (int) $duration % 60 ) ) ) . '</p>';
		}
		if ( self::can_review( $post ) ) { $html .= self::status_card( $post ); }
		$html .= '</aside></div>' . self::related( $post, $o );
		return $html;
	}
	private static function related( $post, $options ) {
		$items = get_posts( array( 'post_type' => self::type(), 'post_status' => 'publish', 'author' => (int) $post->post_author, 'post__not_in' => array( $post->ID ), 'has_password' => false, 'posts_per_page' => 8, 'orderby' => 'date', 'order' => 'DESC' ) );
		$html = ''; $count = 0;
		foreach ( $items as $item ) {
			if ( \VWvideoShare::video_access_error( $item, $options ) ) { continue; }
			$poster = is_callable( array( '\\VideoWhisper\\PaidContent\\Library_Poster', 'resolve' ) ) ? \VideoWhisper\PaidContent\Library_Poster::resolve( $item->ID ) : false;
			$html .= '<article class="vwvs-related-card"><a href="' . esc_url( get_permalink( $item ) ) . '">';
			if ( $poster ) { $html .= '<img src="' . esc_url( $poster['url'] ) . '" width="' . esc_attr( $poster['width'] ) . '" height="' . esc_attr( $poster['height'] ) . '" alt="" loading="lazy" decoding="async">'; }
			$html .= '<span>' . esc_html( get_the_title( $item ) ) . '</span></a></article>';
			if ( ++$count >= 4 ) { break; }
		}
		return $html ? '<section class="vwvs-related"><h2>' . esc_html__( 'More from this creator', 'video-share-vod' ) . '</h2><div class="vwvs-related-grid">' . $html . '</div></section>' : '';
	}
	public static function menu() { add_submenu_page( 'video-share', __( 'Viewing experience', 'video-share-vod' ), __( 'Viewing experience', 'video-share-vod' ), 'manage_options', 'vwvs-viewing-experience', array( __CLASS__, 'screen' ) ); }
	public static function save_presentation() {
		if ( 'POST' !== self::method() || ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot change the viewing presentation.', 'video-share-vod' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( 'vwvs_detail_presentation' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_referer() verifies the action above.
		$mode = isset( $_POST['presentation'] ) && is_string( $_POST['presentation'] ) ? sanitize_key( wp_unslash( $_POST['presentation'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact original value must match the normalized allowlisted key.
		if ( ! isset( $_POST['presentation'] ) || ! is_string( $_POST['presentation'] ) || $mode !== wp_unslash( $_POST['presentation'] ) ) { $mode = ''; }
		if ( ! in_array( $mode, array( 'modern', 'classic' ), true ) ) { wp_die( esc_html__( 'Choose a valid viewing presentation.', 'video-share-vod' ), '', array( 'response' => 400 ) ); }
		update_option( 'vwvs_detail_presentation', $mode, false );
		wp_safe_redirect( admin_url( 'admin.php?page=vwvs-viewing-experience' ) ); exit;
	}
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'Video viewing experience', 'video-share-vod' ) . '</h1><p>' . esc_html__( 'The contextual layout retains the native player, description, reviews and final access checks. Choose Classic to retain the existing presentation.', 'video-share-vod' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwvs_detail_presentation">';
		wp_nonce_field( 'vwvs_detail_presentation' );
		echo '<p><label for="vwvs-presentation">' . esc_html__( 'Video detail layout', 'video-share-vod' ) . '</label> <select name="presentation" id="vwvs-presentation">';
		foreach ( array( 'modern' => __( 'Contextual video page', 'video-share-vod' ), 'classic' => __( 'Classic', 'video-share-vod' ) ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '"' . selected( get_option( 'vwvs_detail_presentation', 'modern' ), $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		echo '</select></p>'; submit_button(); echo '</form><h2>' . esc_html__( 'Creator processing workspace', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Add this shortcode to a page for creators to review their own files and publication status. It never starts a conversion job or publishes a video.', 'video-share-vod' ) . '</p><code>[videowhisper_video_status]</code></div>';
	}
}
Video_Experience::register();
