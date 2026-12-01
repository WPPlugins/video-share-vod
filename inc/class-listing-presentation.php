<?php
/** Shared listing assets and layout vocabulary. This class never grants video access. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Listing_Presentation {
	public static function icons() { return array( 'legacy' => 'images', 'grid' => 'th large', 'list' => 'list', 'feed' => 'stream', 'justified' => 'align justify' ); }
	public static function assets() {
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		\VWvideoShare::enqueueUI( array( 'button', 'icon', 'rating', 'form', 'input' ) );
		wp_enqueue_style( 'vwvs-listings', plugins_url( 'interface/listings.css', $file ), array(), \VWvideoShare::VERSION );
		wp_enqueue_script( 'vwvs-listings', plugins_url( 'interface/listings.js', $file ), array(), '3.15.0', true );
	}
	/** An already authorized catalog projection; all values are escaped here. */
	public static function catalog_card( $item, $controls, $note ) {
		$meta = $item['meta']; $type = 'series' === $item['kind'] ? __( 'Series', 'video-share-vod' ) : OTT_Catalog::types()[ $meta['type'] ];
		$ratio = max( .25, min( 4, (float) ( $item['ratio'] ?? 16 / 9 ) ) );
		$html = '<article class="videowhisperVideo vwvs-catalog-card" data-vwvs-caption="below" data-vwvs-ratio="' . esc_attr( (string) $ratio ) . '" style="--vwvs-ratio:' . esc_attr( (string) $ratio ) . '"><div class="vwvs-card-body">';
		$html .= '<p class="vwvs-ott-label">' . esc_html( $type ) . ' · ' . esc_html( OTT_Catalog::ages()[ $meta['age'] ] ) . '</p><h3><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3>';
		if ( 'video' === $item['kind'] ) {
			$post = get_post( $item['id'] );
			if ( $post ) { $html .= Short_Drama::listing_labels( $post, OTT_Catalog::options() ); }
		}
		if ( $meta['advice'] ) { $html .= '<p class="vwvs-excerpt">' . esc_html( $meta['advice'] ) . '</p>'; }
		if ( $note ) { $html .= '<p class="description">' . esc_html( $note ) . '</p>'; }
		if ( ! empty( OTT_Catalog::options()['rateStarReview'] ) && is_callable( array( '\\VWrateStarReview', 'listing_summary' ) ) ) {
			$summary = \VWrateStarReview::listing_summary( 'series' === $item['kind'] ? ( $item['poster_video'] ?? 0 ) : $item['id'], array( 'stars' => true, 'likes' => true ) ); // Provider escapes fixed native markup and enforces its own visibility.
			if ( $summary ) { $html .= '<div class="vwvs-catalog-rating">' . ( 'series' === $item['kind'] ? '<p class="description">' . esc_html__( 'Rating for the first available episode', 'video-share-vod' ) . '</p>' : '' ) . $summary . '</div>'; }
		}
		if ( $controls ) { $html .= OTT_Library::button( $item['key'] ); }
		$html .= '</div><a class="vwvs-preview" href="' . esc_url( $item['url'] ) . '" aria-label="' . esc_attr( $item['title'] ) . '">';
		$html .= $item['poster'] ? '<img loading="lazy" src="' . esc_url( $item['poster'] ) . '" alt="">' : '<span class="vwvs-catalog-placeholder"><i class="play circle outline icon" aria-hidden="true"></i></span>';
		return $html . '</a></article>';
	}
}
