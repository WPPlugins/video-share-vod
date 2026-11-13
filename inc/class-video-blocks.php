<?php
/** Native video discovery and playback blocks; existing native gates remain authoritative. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Video_Blocks {
	/** Resolve nested/synced blocks before headers; complexity fallback only disables caching. */
	private static function contains( $content ) {
		$queue = array( $content ); $seen = array(); $count = 0;
		while ( $queue ) {
			$blocks = parse_blocks( array_shift( $queue ) );
			while ( $blocks ) {
				$block = array_pop( $blocks );
				if ( ++$count > 200 || in_array( $block['blockName'], array( 'videowhisper/video-listing', 'videowhisper/video-player' ), true ) ) { return true; }
				foreach ( $block['innerBlocks'] as $inner ) { $blocks[] = $inner; }
				if ( 'core/block' === $block['blockName'] ) {
					$id = (int) ( $block['attrs']['ref'] ?? 0 );
					if ( $id && ! isset( $seen[ $id ] ) ) { $seen[ $id ] = true; $post = get_post( $id ); if ( $post && 'wp_block' === $post->post_type ) { $queue[] = $post->post_content; } }
				}
			}
		}
		return false;
	}
	public static function frontend() {
		$post = get_queried_object();
		if ( ! is_singular() || ! $post instanceof \WP_Post || ! self::contains( $post->post_content ) ) { return; }
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Recognized cache-plugin integration constant.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		nocache_headers();
		\VWvideoShare::enqueueUI( array( 'button', 'dropdown', 'api', 'loader', 'icon', 'message', 'segment', 'card', 'header', 'rating', 'label', 'menu', 'form', 'input', 'grid', 'transition' ) );
		wp_enqueue_style( 'vwvs-listings', plugins_url( 'interface/listings.css', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '3.11.0' );
	}
	public static function attributes( $player = false ) {
		if ( $player ) { return array( 'video' => array( 'type' => 'string', 'default' => '' ) ); }
		$a = array();
		foreach ( array( 'layout', 'playlist', 'user_id', 'category_id', 'tags', 'name', 'order_by' ) as $key ) { $a[ $key ] = array( 'type' => 'string', 'default' => '' ); }
		foreach ( array( 'perpage' => 8, 'perrow' => 0, 'menu' => 1, 'select_layout' => 1, 'select_category' => 1, 'select_order' => 1, 'select_name' => 1, 'select_tags' => 1 ) as $key => $value ) { $a[ $key ] = array( 'type' => 'number', 'default' => $value ); }
		return $a;
	}
	public static function register() {
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_register_script( 'vwvs-editor-search', plugins_url( 'interface/editor-search.js', $file ), array( 'wp-element', 'wp-components', 'wp-i18n', 'wp-api-fetch' ), '3.11.0', true );
		wp_set_script_translations( 'vwvs-editor-search', 'video-share-vod', dirname( __DIR__ ) . '/languages' );
		wp_register_script( 'vwvs-video-blocks', plugins_url( 'interface/video-blocks.js', $file ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'wp-api-fetch', 'wp-data', 'vwvs-editor-search' ), '3.11.0', true );
		wp_register_style( 'vwvs-block-ui', plugins_url( 'interface/semantic/semantic.min.css', $file ), array(), '2.8.8' );
		wp_register_style( 'vwvs-block-listings', plugins_url( 'interface/listings.css', $file ), array(), '3.11.0' );
		wp_register_style( 'vwvs-video-blocks', plugins_url( 'interface/video-blocks.css', $file ), array(), '3.11.0' );
		wp_add_inline_script( 'vwvs-video-blocks', 'window.vwvsVideoBlocks=' . wp_json_encode( array( 'listing' => self::attributes(), 'player' => self::attributes( true ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
		wp_set_script_translations( 'vwvs-video-blocks', 'video-share-vod', dirname( __DIR__ ) . '/languages' );
		foreach ( array( 'listing', 'player' ) as $name ) { register_block_type( dirname( __DIR__ ) . '/interface/video-' . $name . '-block', array( 'attributes' => self::attributes( 'player' === $name ), 'render_callback' => array( __CLASS__, 'player' === $name ? 'player' : 'listing' ) ) ); }
	}
	public static function normalize( $input ) {
		$input = is_array( $input ) ? $input : array(); $out = array();
		foreach ( self::attributes() as $key => $spec ) {
			$v = $input[ $key ] ?? $spec['default'];
			if ( 'string' === $spec['type'] ) { if ( is_string( $v ) && '' !== $v ) { $out[ $key ] = sanitize_text_field( substr( $v, 0, 200 ) ); } }
			else { $out[ $key ] = is_numeric( $v ) ? (int) $v : $spec['default']; }
		}
		$out['perpage'] = max( 1, min( 100, $out['perpage'] ) ); $out['perrow'] = max( 0, min( 12, $out['perrow'] ) );
		return $out;
	}
	public static function listing( $attributes ) {
		$a = self::normalize( $attributes );
		$preview = is_admin() || wp_is_rest_endpoint();
		if ( $preview ) { $a['menu'] = 0; foreach ( array( 'select_layout', 'select_category', 'select_order', 'select_name', 'select_tags', 'select_page' ) as $key ) { $a[ $key ] = 0; } nocache_headers(); }
		$html = \VWvideoShare::videowhisper_videos( $a, true );
		if ( $preview ) { $html = wp_kses_post( preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $html ) ); }
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
	/** Only independently approved public promotion; never a native original thumbnail. */
	public static function public_poster( $id ) {
		$poster = Media_Promotions::poster( $id );
		if ( ! $poster && is_callable( array( '\\VideoWhisper\\PaidContent\\Library_Poster', 'resolve' ) ) ) {
			$public = \VideoWhisper\PaidContent\Library_Poster::resolve( $id );
			$poster = is_array( $public ) && is_string( $public['url'] ?? null ) ? $public['url'] : '';
		}
		return $poster;
	}

	/** No source URL, processing or view-stat mutation in any REST/editor rendering. */
	public static function player( $attributes ) {
		$id = $attributes['video'] ?? '';
		$id = is_string( $id ) && preg_match( '/^[1-9][0-9]{0,9}$/D', $id ) ? (int) $id : 0;
		$post = $id ? get_post( $id ) : null; $options = \VWvideoShare::getOptions();
		if ( ! $post || $post->post_type !== ( $options['custom_post'] ?? 'video' ) || ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $id ) ) || post_password_required( $post ) ) { return '<p>' . esc_html__( 'Choose an available video post ID to display its native player.', 'video-share-vod' ) . '</p>'; }
		if ( is_admin() || wp_is_rest_endpoint() ) {
			nocache_headers();
			$poster = self::public_poster( $id );
			$image = $poster ? '<img src="' . esc_url( $poster ) . '" alt="" width="240" height="135">' : '<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>';
			$html = '<div class="vwvs-player-preview">' . $image . '<strong>' . esc_html( get_the_title( $post ) ) . '</strong><p>' . esc_html__( 'Native video player. Open the page to test playback and viewer access; this preview does not play media or add views.', 'video-share-vod' ) . '</p></div>';
		} else { $html = \VWvideoShare::videowhisper_player( array( 'video' => (string) $id ) ); }
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
add_action( 'init', array( __NAMESPACE__ . '\\Video_Blocks', 'register' ), 20 );

add_action( 'template_redirect', array( __NAMESPACE__ . '\\Video_Blocks', 'frontend' ), 1 );
