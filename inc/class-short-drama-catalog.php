<?php
/** Free series discovery and season headings; these fields never authorize playback. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama_Catalog {
	const INDEX = '_vwvs_drama_genre_v1_';
	public static function genres() {
		return array( 'romance' => __( 'Romance', 'video-share-vod' ), 'drama' => __( 'Drama', 'video-share-vod' ), 'comedy' => __( 'Comedy', 'video-share-vod' ), 'thriller' => __( 'Thriller and Mystery', 'video-share-vod' ), 'fantasy' => __( 'Fantasy', 'video-share-vod' ), 'action' => __( 'Action', 'video-share-vod' ), 'family' => __( 'Family', 'video-share-vod' ), 'documentary' => __( 'Documentary', 'video-share-vod' ), 'music' => __( 'Music', 'video-share-vod' ), 'nature' => __( 'Nature', 'video-share-vod' ), 'history' => __( 'History', 'video-share-vod' ), 'science' => __( 'Science', 'video-share-vod' ), 'sports' => __( 'Sports', 'video-share-vod' ), 'learning' => __( 'Learning', 'video-share-vod' ), 'fitness' => __( 'Fitness', 'video-share-vod' ), 'faith' => __( 'Faith', 'video-share-vod' ), 'food' => __( 'Food', 'video-share-vod' ), 'gaming' => __( 'Gaming', 'video-share-vod' ) );
	}
	public static function valid( $record ) {
		$genres = $record['genres'] ?? array(); $seasons = $record['seasons'] ?? array();
		if ( ! is_array( $genres ) || array_values( $genres ) !== $genres || count( $genres ) > 4 || count( array_unique( $genres, SORT_REGULAR ) ) !== count( $genres ) || ! is_array( $seasons ) || array_values( $seasons ) !== $seasons || count( $seasons ) > 24 ) { return false; }
		foreach ( $genres as $genre ) { if ( ! is_string( $genre ) || ! isset( self::genres()[ $genre ] ) ) { return false; } }
		$last = -1;
		foreach ( $seasons as $season ) {
			if ( ! is_array( $season ) || ! is_int( $season['start'] ?? null ) || ! is_string( $season['title'] ?? null ) || '' === trim( $season['title'] ) || strlen( $season['title'] ) > 320 || $season['title'] !== sanitize_text_field( $season['title'] ) ) { return false; }
			$position = array_search( $season['start'], $record['episodes'], true );
			if ( false === $position || $position <= $last ) { return false; } $last = $position;
		}
		return true;
	}
	/** Older callers retain saved catalog fields. Native forms explicitly opt into replacing them. */
	public static function fields( $fields, $episodes, $before ) {
		$result = array( 'genres' => $before['genres'] ?? array(), 'seasons' => $before['seasons'] ?? array() );
		if ( ! array_key_exists( 'catalog_fields', $fields ) ) {
			// A removed episode cannot remain a season boundary; retained headings follow episode order.
			$headings = array_column( $result['seasons'], 'title', 'start' ); $result['seasons'] = array();
			foreach ( $episodes as $id ) { if ( isset( $headings[ $id ] ) ) { $result['seasons'][] = array( 'start' => $id, 'title' => $headings[ $id ] ); } }
			return $result;
		}
		if ( '1' !== $fields['catalog_fields'] || ! is_array( $fields['genres'] ?? array() ) || ! is_array( $fields['season_titles'] ?? array() ) || count( $fields['season_titles'] ?? array() ) > 200 ) { return false; }
		$result['genres'] = $fields['genres'] ?? array(); $result['seasons'] = array(); $headings = $fields['season_titles'] ?? array();
		foreach ( $headings as $id => $title ) { if ( ! Short_Drama::id( $id ) || ! in_array( (int) $id, $episodes, true ) || ! is_string( $title ) ) { return false; } }
		foreach ( $episodes as $id ) { if ( isset( $headings[ $id ] ) && '' !== trim( $headings[ $id ] ) ) { $result['seasons'][] = array( 'start' => $id, 'title' => trim( $headings[ $id ] ) ); } }
		return self::valid( $result + array( 'episodes' => $episodes ) ) ? $result : false;
	}
	/** Discovery index only. Public rendering rechecks the authoritative record even after an interrupted save. */
	public static function index( $id, $genres ) {
		foreach ( array_keys( self::genres() ) as $genre ) {
			$key = self::INDEX . $genre;
			if ( in_array( $genre, $genres, true ) ) { update_term_meta( $id, $key, '1' ); if ( array( '1' ) !== get_term_meta( $id, $key ) ) { return false; } }
			else { delete_term_meta( $id, $key ); if ( get_term_meta( $id, $key ) ) { return false; } }
		}
		return true;
	}
	public static function choices( $record ) {
		$html = '<input type="hidden" name="catalog_fields" value="1"><fieldset class="vwvs-drama-genres"><legend>' . esc_html__( 'Genres (up to four)', 'video-share-vod' ) . '</legend>';
		foreach ( self::genres() as $key => $label ) { $html .= '<label><input type="checkbox" name="genres[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $record['genres'] ?? array(), true ), true, false ) . '> ' . esc_html( $label ) . '</label> '; }
		return $html . '</fieldset><p>' . esc_html__( 'Add an optional season heading to the first episode of each season. Headings move with their starting episode. Save the series before reviewing prices.', 'video-share-vod' ) . '</p>';
	}
	public static function heading_input( $id, $title = '' ) {
		return '<label class="vwvs-drama-season-label">' . esc_html__( 'Start a season here (optional title)', 'video-share-vod' ) . ' <input type="text" name="season_titles[' . esc_attr( $id ) . ']" value="' . esc_attr( $title ) . '" maxlength="80"></label>';
	}
	public static function groups( $record ) {
		$headings = array_column( $record['seasons'] ?? array(), 'title', 'start' ); $groups = array(); $group = null;
		foreach ( $record['episodes'] as $id ) {
			if ( null === $group || isset( $headings[ $id ] ) ) { $group = $id; $groups[ $group ] = array( 'title' => $headings[ $id ] ?? __( 'Episodes', 'video-share-vod' ), 'episodes' => array() ); }
			$groups[ $group ]['episodes'][] = $id;
		}
		return $groups;
	}
	public static function labels( $record ) {
		$labels = array(); foreach ( $record['genres'] ?? array() as $key ) { $labels[] = self::genres()[ $key ]; }
		return $labels ? '<p class="vwvs-drama-genre-labels">' . esc_html( implode( ' · ', $labels ) ) . '</p>' : '';
	}
}
