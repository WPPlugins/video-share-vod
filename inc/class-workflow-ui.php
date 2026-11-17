<?php
/** Small presentation helpers. Navigation and presets never grant permissions. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Workflow_UI {
	public static function icons() {
		wp_enqueue_style( 'vwvs-workflow-icons', plugins_url( 'interface/semantic/components/icon.min.css', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '2.9.4' );
	}
	public static function assets( $hook ) {
		if ( ! str_contains( $hook, 'video-share' ) && ! str_contains( $hook, 'video-manage' ) && ! str_contains( $hook, 'vwvs-' ) ) { return; }
		self::icons();
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_enqueue_style( 'vwvs-workflow', plugins_url( 'interface/workflow.css', $file ), array(), '3.13.0' );
		wp_enqueue_script( 'vwvs-workflow', plugins_url( 'interface/workflow.js', $file ), array(), '3.13.0', true );
	}
	public static function icon( $key ) {
		$icons = array( 'setup' => 'magic', 'pages' => 'file alternate outline', 'launch' => 'check circle', 'content' => 'video', 'series' => 'film', 'settings' => 'sliders horizontal', 'search' => 'search', 'play' => 'play', 'locked' => 'lock', 'previous' => 'arrow left', 'next' => 'arrow right', 'price' => 'coins', 'help' => 'info circle', 'upload' => 'upload', 'genres' => 'tags', 'education' => 'graduation cap', 'creators' => 'users', 'fitness' => 'heartbeat', 'faith' => 'hands helping', 'films' => 'film', 'podcasts' => 'microphone', 'cooking' => 'utensils', 'music' => 'music', 'gaming' => 'gamepad', 'ott' => 'tv', 'generic' => 'th large', 'short_drama' => 'film' );
		return '<i class="' . esc_attr( $icons[ $key ] ?? 'info circle' ) . ' icon" aria-hidden="true"></i>';
	}
	public static function navigation( $current ) {
		$links = array(
			'setup' => array( 'admin.php?page=vwvs-site-setup', __( 'Site setup', 'video-share-vod' ) ),
			'content' => array( 'admin.php?page=video-manage', __( 'Manage videos', 'video-share-vod' ) ),
			'series' => array( 'admin.php?page=vwvs-short-drama', __( 'Short Drama series', 'video-share-vod' ) ),
			'settings' => array( 'admin.php?page=video-share', __( 'Video settings', 'video-share-vod' ) ),
		);
		$html = '<nav class="vwvs-workflow-nav" aria-label="' . esc_attr__( 'Video site workflow', 'video-share-vod' ) . '">';
		foreach ( $links as $key => $item ) { $html .= '<a' . ( $key === $current ? ' aria-current="page"' : '' ) . ' href="' . esc_url( admin_url( $item[0] ) ) . '">' . self::icon( $key ) . esc_html( $item[1] ) . '</a>'; }
		return $html . '</nav>';
	}
	public static function tabs( $items ) {
		$html = '<nav class="vwvs-workflow-tabs" aria-label="' . esc_attr__( 'Workflow sections', 'video-share-vod' ) . '">';
		foreach ( $items as $key => $label ) { $html .= '<a href="#vwvs-panel-' . esc_attr( $key ) . '" data-vwvs-tab="' . esc_attr( $key ) . '">' . self::icon( $key ) . esc_html( $label ) . '</a>'; }
		return $html . '</nav>';
	}
	/** Public, purpose-made posters only. Caller establishes video access before invoking. */
	public static function thumbnail( $id ) {
		$url = $id ? Video_Blocks::public_poster( $id ) : '';
		return '<span class="vwvs-drama-thumb">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" width="160" height="90">' : self::icon( 'series' ) ) . '</span>';
	}
}
add_action( 'admin_enqueue_scripts', array( __NAMESPACE__ . '\Workflow_UI', 'assets' ) );
