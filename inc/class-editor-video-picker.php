<?php
/** Bounded native editor lookup; no original media or publication side effects. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Editor_Video_Picker {
	public static function boot() { add_action( 'rest_api_init', array( __CLASS__, 'routes' ) ); }
	public static function routes() {
		register_rest_route( 'videowhisper-vod/v1', '/editor-videos', array( 'methods' => 'GET', 'permission_callback' => array( __CLASS__, 'permission' ), 'callback' => array( __CLASS__, 'rest' ) ) );
	}
	public static function number( $value, $zero = false ) {
		if ( is_int( $value ) ) { return $value >= ( $zero ? 0 : 1 ) && $value <= 2147483647 ? $value : false; }
		return is_string( $value ) && preg_match( $zero ? '/^(?:0|[1-9][0-9]{0,9})$/D' : '/^[1-9][0-9]{0,9}$/D', $value ) && (float) $value <= 2147483647 ? (int) $value : false;
	}
	public static function permission( $request ) {
		$id = self::number( $request->get_param( 'document' ) );
		return $id && \VideoWhisper\Media\Approval_V1::member( get_current_user_id() ) && current_user_can( 'edit_post', $id );
	}
	public static function allowed( $post ) {
		$options = \VWvideoShare::getOptions();
		return $post instanceof \WP_Post && $post->post_type === $options['custom_post'] && in_array( $post->post_status, array( 'draft', 'pending', 'future', 'private', 'publish' ), true ) && current_user_can( 'edit_post', $post->ID ) && current_user_can( 'read_post', $post->ID );
	}
	public static function item( $post ) {
		return array( 'id' => (int) $post->ID, 'title' => sanitize_text_field( wp_html_excerpt( $post->post_title, 160 ) ) ?: __( 'Untitled video', 'video-share-vod' ), 'status' => $post->post_status, 'status_label' => get_post_status_object( $post->post_status )->label, 'poster' => esc_url_raw( Video_Blocks::public_poster( $post->ID ), array( 'http', 'https' ) ), 'edit_url' => esc_url_raw( get_edit_post_link( $post->ID, 'raw' ), array( 'http', 'https' ) ) );
	}
	public static function lookup( $input ) {
		if ( ! is_array( $input ) || ! \VideoWhisper\Media\Approval_V1::member( get_current_user_id() ) ) { return new \WP_Error( 'vwvs_picker_denied', __( 'Sign in with permission to edit this content.', 'video-share-vod' ), array( 'status' => 403 ) ); }
		$document = self::number( $input['document'] ?? null ); $page = self::number( $input['page'] ?? 1 ); $selected = self::number( $input['selected'] ?? 0, true ); $search = $input['search'] ?? '';
		if ( ! $document || ! current_user_can( 'edit_post', $document ) ) { return new \WP_Error( 'vwvs_picker_denied', __( 'Sign in with permission to edit this content.', 'video-share-vod' ), array( 'status' => 403 ) ); }
		if ( ! $page || $page > 1000 || false === $selected || ! is_string( $search ) || strlen( $search ) > 100 ) { return new \WP_Error( 'vwvs_picker_input', __( 'Choose a valid video search and page.', 'video-share-vod' ), array( 'status' => 400 ) ); }
		$options = \VWvideoShare::getOptions(); $type = get_post_type_object( $options['custom_post'] );
		if ( ! $type || ! current_user_can( $type->cap->edit_posts ) ) { return new \WP_Error( 'vwvs_picker_denied', __( 'Sign in with permission to edit this content.', 'video-share-vod' ), array( 'status' => 403 ) ); }
		$args = array( 'post_type' => $type->name, 'post_status' => array( 'draft', 'pending', 'future', 'private', 'publish' ), 'posts_per_page' => 21, 'offset' => ( $page - 1 ) * 20, 'orderby' => array( 'modified' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true, 's' => sanitize_text_field( $search ) );
		if ( ! current_user_can( $type->cap->edit_others_posts ) ) { $args['author'] = get_current_user_id(); }
		$posts = get_posts( $args ); $items = array();
		foreach ( array_slice( $posts, 0, 20 ) as $post ) { if ( self::allowed( $post ) ) { $items[] = self::item( $post ); } }
		$post = $selected ? get_post( $selected ) : null;
		return array( 'schema' => 1, 'read_only' => true, 'page' => $page, 'has_more' => count( $posts ) > 20, 'items' => $items, 'selected' => self::allowed( $post ) ? self::item( $post ) : null );
	}
	public static function rest( $request ) {
		$result = self::lookup( array( 'document' => $request->get_param( 'document' ), 'page' => $request->get_param( 'page' ) ?? 1, 'selected' => $request->get_param( 'selected' ) ?? 0, 'search' => $request->get_param( 'search' ) ?? '' ) );
		if ( is_wp_error( $result ) ) { return $result; }
		$response = rest_ensure_response( $result ); $response->header( 'Cache-Control', 'private, no-store, max-age=0' ); return $response;
	}
}
Editor_Video_Picker::boot();
