<?php
/** Native blocks and document-authorized, read-only editor data. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama_Blocks {
	private static $instance = 0;
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ), 21 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}
	public static function names() { return array( 'videowhisper/short-drama-series', 'videowhisper/short-drama-discovery' ); }
	public static function schema( $kind ) {
		return 'series' === $kind ? array( 'series' => array( 'type' => 'string', 'default' => '' ) ) : array( 'genre' => array( 'type' => 'string', 'default' => '' ), 'search' => array( 'type' => 'string', 'default' => '' ), 'perPage' => array( 'type' => 'number', 'default' => 12 ), 'showFilters' => array( 'type' => 'boolean', 'default' => true ) );
	}
	public static function register() {
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_register_script( 'vwvs-drama-blocks', plugins_url( 'interface/short-drama-blocks.js', $file ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-api-fetch', 'wp-data' ), '3.13.0', true );
		wp_register_style( 'vwvs-drama-blocks', plugins_url( 'interface/short-drama-blocks.css', $file ), array( 'dashicons' ), '3.13.0' );
		wp_set_script_translations( 'vwvs-drama-blocks', 'video-share-vod', dirname( __DIR__ ) . '/languages' );
		wp_add_inline_script( 'vwvs-drama-blocks', 'window.vwvsDramaBlocks=' . wp_json_encode( array( 'series' => self::schema( 'series' ), 'discovery' => self::schema( 'discovery' ), 'genres' => Short_Drama_Catalog::genres() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
		foreach ( array( 'series', 'discovery' ) as $kind ) { register_block_type( dirname( __DIR__ ) . '/interface/short-drama-' . $kind . '-block', array( 'attributes' => self::schema( $kind ), 'render_callback' => array( __CLASS__, $kind ) ) ); }
	}
	private static function error( $denied = false ) { return new \WP_Error( 'vwvs_drama_editor', $denied ? __( 'Save this document and sign in with permission to edit it before loading Short Drama editor data.', 'video-share-vod' ) : __( 'Choose valid Short Drama block settings.', 'video-share-vod' ), array( 'status' => $denied ? 403 : 400 ) ); }
	public static function normalize( $kind, $attributes ) {
		if ( ! in_array( $kind, array( 'series', 'discovery' ), true ) || ! is_array( $attributes ) ) { return self::error(); }
		$out = array();
		foreach ( self::schema( $kind ) as $key => $spec ) { $out[ $key ] = $attributes[ $key ] ?? $spec['default']; }
		if ( 'series' === $kind ) { if ( ! is_string( $out['series'] ) || ( '' !== $out['series'] && ! Short_Drama::id( $out['series'] ) ) ) { return self::error(); } }
		elseif ( ! is_string( $out['genre'] ) || ( '' !== $out['genre'] && ! isset( Short_Drama_Catalog::genres()[ $out['genre'] ] ) ) || ! is_string( $out['search'] ) || strlen( $out['search'] ) > 100 || sanitize_text_field( $out['search'] ) !== $out['search'] || ! is_numeric( $out['perPage'] ) || ! is_int( $out['perPage'] + 0 ) || $out['perPage'] < 1 || $out['perPage'] > 20 || ! is_bool( $out['showFilters'] ) ) { return self::error(); }
		if ( 'discovery' === $kind ) { $out['perPage'] = (int) $out['perPage']; }
		return $out;
	}
	/** Core block-renderer requests never return editor-private series data or invoke a player. */
	private static function render( $kind, $attributes ) {
		$a = self::normalize( $kind, $attributes );
		if ( is_wp_error( $a ) ) { return '<p>' . esc_html__( 'Choose valid Short Drama block settings.', 'video-share-vod' ) . '</p>'; }
		if ( is_admin() || wp_is_rest_endpoint() || is_feed() ) { return '<p>' . esc_html__( 'Use the Short Drama editor preview, or open the page to test playback and viewer access.', 'video-share-vod' ) . '</p>'; }
		if ( ! Short_Drama::page() ) { return '<p>' . esc_html__( 'Place Short Drama blocks in a post or page to enable viewing with private cache headers.', 'video-share-vod' ) . '</p>'; }
		$instance = 'block-' . ++self::$instance;
		return '<div ' . get_block_wrapper_attributes() . '>' . Short_Drama::block_view( $kind, $a, $instance ) . '</div>';
	}
	public static function series( $attributes ) {
		if ( empty( $attributes['series'] ) ) { return '<p>' . esc_html__( 'Choose a Short Drama series in the block editor.', 'video-share-vod' ) . '</p>'; }
		return self::render( 'series', $attributes );
	}
	public static function discovery( $attributes ) { return self::render( 'discovery', $attributes ); }
	public static function document( $value ) {
		$id = Editor_Video_Picker::number( $value ); $post = $id ? get_post( $id ) : null;
		$type = $post ? get_post_type_object( $post->post_type ) : null;
		return $post && 'trash' !== $post->post_status && $type && $type->show_in_rest && post_type_supports( $type->name, 'editor' ) && \VideoWhisper\Media\Approval_V1::member( get_current_user_id() ) && current_user_can( 'edit_post', $id );
	}
	public static function permission( $request ) { return self::document( $request->get_param( 'document' ) ); }
	public static function routes() {
		foreach ( array( 'series' => 'lookup_rest', 'preview' => 'preview_rest' ) as $path => $method ) { register_rest_route( 'videowhisper-vod/v1', '/editor-drama-' . $path, array( 'methods' => 'GET', 'permission_callback' => array( __CLASS__, 'permission' ), 'callback' => array( __CLASS__, $method ) ) ); }
	}
	private static function item( $id, $private = false ) {
		$r = Short_Drama::record( $id ); $t = get_term( $id, Short_Drama::taxonomy() );
		if ( ! $r || ! $t instanceof \WP_Term || ( ! $r['public'] && ! ( $private && current_user_can( 'manage_options' ) && current_user_can( 'edit_term', $id ) ) ) ) { return null; }
		return array( 'id' => $id, 'title' => sanitize_text_field( wp_html_excerpt( $t->name, 160 ) ), 'description' => sanitize_text_field( wp_html_excerpt( wp_strip_all_tags( $t->description ), 500 ) ), 'public' => $r['public'], 'genres' => array_values( array_intersect_key( Short_Drama_Catalog::genres(), array_flip( $r['genres'] ?? array() ) ) ), 'episode_count' => count( $r['episodes'] ), 'edit_url' => current_user_can( 'manage_options' ) && current_user_can( 'edit_term', $id ) ? admin_url( 'admin.php?page=vwvs-short-drama&series=' . $id ) : '' );
	}
	public static function lookup( $input ) {
		if ( ! is_array( $input ) || ! self::document( $input['document'] ?? null ) ) { return self::error( true ); }
		$page = Editor_Video_Picker::number( $input['page'] ?? 1 ); $selected = Editor_Video_Picker::number( $input['selected'] ?? 0, true ); $search = $input['search'] ?? '';
		if ( ! $page || $page > 1000 || false === $selected || ! is_string( $search ) || strlen( $search ) > 100 || $search !== sanitize_text_field( $search ) ) { return self::error(); }
		$terms = Short_Drama::catalog_terms( '', $search, $page, 20 ); $items = array();
		if ( is_wp_error( $terms ) ) { return self::error(); }
		foreach ( array_slice( $terms, 0, 20 ) as $term ) { $item = self::item( (int) $term->term_id, true ); if ( $item ) { $items[] = $item; } }
		return array( 'schema' => 1, 'read_only' => true, 'page' => $page, 'has_more' => count( $terms ) > 20, 'items' => $items, 'selected' => $selected ? self::item( $selected, true ) : null );
	}
	public static function preview( $input ) {
		if ( ! is_array( $input ) || ! self::document( $input['document'] ?? null ) ) { return self::error( true ); }
		$kind = $input['kind'] ?? null; $a = self::normalize( $kind, $input['attributes'] ?? null );
		if ( is_wp_error( $a ) ) { return $a; }
		$data = array( 'schema' => 1, 'read_only' => true, 'kind' => $kind, 'items' => array() );
		if ( 'series' === $kind ) {
			$id = Short_Drama::id( $a['series'] ); $item = $id ? self::item( $id, true ) : null;
			if ( ! $item ) { return $data; } $r = Short_Drama::record( $id ); $groups = array(); $number = 0;
			foreach ( Short_Drama_Catalog::groups( $r ) as $group ) {
				$episodes = array();
				foreach ( $group['episodes'] as $episode ) {
					if ( $number >= 20 ) { break; } ++$number;
					$p = Short_Drama::allowed_episode( $id, $episode );
					/* translators: %1$d: Episode position in the saved series. */
					$episodes[] = array( 'label' => sprintf( __( 'Episode %1$d', 'video-share-vod' ), $number ), 'title' => $p ? sanitize_text_field( wp_html_excerpt( get_the_title( $p ), 160 ) ) : '', 'available' => (bool) $p );
				}
				if ( $episodes ) { $groups[] = array( 'title' => $group['title'], 'episodes' => $episodes ); }
			}
			$item['groups'] = $groups; $data['items'][] = $item; return $data;
		}
		$terms = Short_Drama::catalog_terms( $a['genre'], $a['search'], 1, $a['perPage'] );
		if ( is_wp_error( $terms ) ) { return self::error(); }
		foreach ( array_slice( $terms, 0, $a['perPage'] ) as $term ) { $item = self::item( (int) $term->term_id ); if ( $item && ( ! $a['genre'] || in_array( $a['genre'], Short_Drama::record( $item['id'] )['genres'] ?? array(), true ) ) ) { $data['items'][] = $item; } }
		return $data;
	}
	private static function response( $result ) {
		$response = is_wp_error( $result ) ? new \WP_REST_Response( array( 'code' => $result->get_error_code(), 'message' => $result->get_error_message() ), $result->get_error_data()['status'] ?? 400 ) : rest_ensure_response( $result );
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' ); return $response;
	}
	public static function lookup_rest( $request ) { return self::response( self::lookup( array( 'document' => $request->get_param( 'document' ), 'page' => $request->get_param( 'page' ) ?? 1, 'selected' => $request->get_param( 'selected' ) ?? 0, 'search' => $request->get_param( 'search' ) ?? '' ) ) ); }
	public static function preview_rest( $request ) {
		$kind = $request->get_param( 'kind' ); $attributes = array();
		if ( in_array( $kind, array( 'series', 'discovery' ), true ) ) {
			foreach ( self::schema( $kind ) as $key => $spec ) {
				$value = $request->get_param( $key );
				if ( null !== $value ) { $attributes[ $key ] = 'showFilters' === $key && in_array( $value, array( '0', '1' ), true ) ? '1' === $value : $value; }
			}
		}
		return self::response( self::preview( array( 'document' => $request->get_param( 'document' ), 'kind' => $kind, 'attributes' => $attributes ) ) );
	}
}
Short_Drama_Blocks::boot();
