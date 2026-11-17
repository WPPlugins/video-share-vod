<?php
/** Saved catalog presentation; editor previews never read viewer preferences or prepare indexes. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class OTT_Block {
	/** Resolve bounded synced blocks when locating a public catalog document. */
	public static function contains( $content ) {
		$queue = array( $content ); $seen = array(); $count = 0;
		while ( $queue ) {
			$content = array_shift( $queue );
			if ( has_shortcode( $content, 'videowhisper_ott' ) ) { return true; }
			$blocks = parse_blocks( $content );
			while ( $blocks ) {
				$b = array_pop( $blocks ); if ( ++$count > 200 ) { return false; }
				if ( 'videowhisper/ott-catalog' === $b['blockName'] ) { return true; }
				foreach ( $b['innerBlocks'] as $inner ) { $blocks[] = $inner; }
				if ( 'core/block' === $b['blockName'] ) { $id = Short_Drama::id( $b['attrs']['ref'] ?? null ); if ( $id && ! isset( $seen[ $id ] ) ) { $seen[ $id ] = true; $p = get_post( $id ); if ( $p && 'wp_block' === $p->post_type ) { $queue[] = $p->post_content; } } }
			}
		}
		return false;
	}
	public static function register() {
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_register_script( 'vwvs-ott-block', plugins_url( 'interface/ott-block.js', $file ), array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), '3.15.0', true );
		wp_set_script_translations( 'vwvs-ott-block', 'video-share-vod', dirname( __DIR__ ) . '/languages' );
		register_block_type( 'videowhisper/ott-catalog', array(
			'api_version' => 3,
			'title' => __( 'Streaming catalog', 'video-share-vod' ),
			'description' => __( 'Browse movies, series, documentaries and concerts with current viewer permissions and saved listing controls.', 'video-share-vod' ),
			'category' => 'widgets',
			'icon' => 'video-alt3',
			'editor_script' => 'vwvs-ott-block',
			'attributes' => array( 'layout' => array( 'type' => 'string', 'default' => 'grid' ), 'perpage' => array( 'type' => 'number', 'default' => 24 ), 'select_layout' => array( 'type' => 'boolean', 'default' => true ) ),
			'supports' => array( 'html' => false, 'multiple' => false ),
			'render_callback' => array( __CLASS__, 'render' ),
		) );
	}
	public static function render( $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();
		$layout = is_string( $attrs['layout'] ?? null ) && isset( \VWvideoShare::listing_layouts()[ $attrs['layout'] ] ) ? $attrs['layout'] : 'grid';
		$perpage = is_numeric( $attrs['perpage'] ?? null ) ? max( 1, min( 48, (int) $attrs['perpage'] ) ) : 24;
		$selector = ! isset( $attrs['select_layout'] ) || true === $attrs['select_layout'];
		if ( is_admin() || wp_is_rest_endpoint() ) {
			/* translators: %1$s: Listing layout name; %2$d: Maximum number of available titles per page. */
			$html = '<div class="vwvs-ott-editor-preview"><strong>' . esc_html__( 'Streaming catalog', 'video-share-vod' ) . '</strong><p>' . esc_html( sprintf( __( '%1$s layout, up to %2$d available titles per page.', 'video-share-vod' ), \VWvideoShare::listing_layouts()[ $layout ], $perpage ) ) . '</p><p>' . esc_html__( 'The published page provides title, content type, genre and publisher-guidance filters. Viewer permissions apply to every result.', 'video-share-vod' ) . '</p><p>' . esc_html__( 'This preview does not load media, viewer history, watchlists or purchase data. Enable Catalog and discovery in the plugin settings and test the page as a viewer.', 'video-share-vod' ) . '</p></div>';
		} else { $html = OTT_Catalog::catalog( array( 'layout' => $layout, 'perpage' => $perpage, 'select_layout' => $selector ? 1 : 0 ) ); }
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
add_action( 'init', array( __NAMESPACE__ . '\\OTT_Block', 'register' ), 21 );
