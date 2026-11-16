<?php
/** Read-only, playlist-scoped episode selection. Native series save remains authoritative. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama_Picker {
	public static function boot() {
		add_action( 'wp_ajax_vwvs_drama_picker', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}
	public static function assets( $hook ) {
		if ( ! str_contains( $hook, 'vwvs-short-drama' ) ) { return; }
		$file = dirname( __DIR__ ) . '/video-share-vod.php';
		wp_enqueue_style( 'vwvs-drama-editor', plugins_url( 'interface/short-drama-editor.css', $file ), array(), '3.13.0' );
		wp_enqueue_script( 'vwvs-drama-editor', plugins_url( 'interface/short-drama-editor.js', $file ), array(), '3.13.0', true );
	}
	private static function actor( $series ) {
		$tax = get_taxonomy( Short_Drama::taxonomy() );
		return current_user_can( 'manage_options' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ) && $tax && current_user_can( $tax->cap->edit_terms ) && current_user_can( 'edit_term', $series ) && get_term( $series, $tax->name ) instanceof \WP_Term;
	}
	private static function nonce( $series ) { return 'vwvs_drama_picker_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $series; }
	private static function input_error() { return new \WP_Error( 'vwvs_drama_picker_input', __( 'Choose a valid episode search and page.', 'video-share-vod' ) ); }
	public static function lookup( $fields ) {
		$series = is_array( $fields ) ? Short_Drama::id( $fields['series'] ?? null ) : 0;
		if ( ! $series || ! self::actor( $series ) || ! is_string( $fields['nonce'] ?? null ) || ! wp_verify_nonce( $fields['nonce'], self::nonce( $series ) ) ) { return new \WP_Error( 'vwvs_drama_picker_permission', __( 'Reload the series editor with permission to manage this playlist.', 'video-share-vod' ) ); }
		$page = Short_Drama::id( $fields['page'] ?? '1' ); $search = $fields['search'] ?? '';
		if ( ! $page || $page > 1000 || ! is_string( $search ) || strlen( $search ) > 100 || $search !== sanitize_text_field( $search ) ) { return self::input_error(); }
		return self::find( $series, $search, $page );
	}
	private static function find( $series, $search, $page ) {
		$o = \VWvideoShare::getOptions();
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Read-only lookup, one fixed playlist and at most 21 native posts.
		$q = new \WP_Query( array( 'post_type' => $o['custom_post'] ?? 'video', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 21, 'offset' => ( $page - 1 ) * 20, 's' => $search, 'orderby' => array( 'ID' => 'ASC' ), 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => Short_Drama::taxonomy(), 'terms' => $series, 'include_children' => false ) ) ) );
		$items = array();
		foreach ( array_slice( $q->posts, 0, 20 ) as $p ) {
			if ( ! current_user_can( 'edit_post', $p->ID ) || ! current_user_can( 'read_post', $p->ID ) ) { continue; }
			$items[] = array( 'id' => (int) $p->ID, 'title' => wp_strip_all_tags( wp_html_excerpt( $p->post_title, 160 ) ) ?: __( 'Untitled video', 'video-share-vod' ), 'status' => get_post_status_object( $p->post_status )->label ?? '', 'poster' => esc_url_raw( Video_Blocks::public_poster( $p->ID ), array( 'http', 'https' ) ) );
		}
		return array( 'page' => $page, 'has_more' => count( $q->posts ) > 20, 'items' => $items );
	}
	public static function ajax() {
		nocache_headers();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fixed HTTP method comparison; no request value is rendered or stored.
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_send_json_error( array( 'message' => __( 'Use the episode search form.', 'video-share-vod' ) ), 405 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- lookup() checks the native actor and site/user/playlist nonce before private reads.
		$result = self::lookup( wp_unslash( $_POST ) );
		if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ), 'vwvs_drama_picker_permission' === $result->get_error_code() ? 403 : 400 ); }
		wp_send_json_success( $result );
	}
	private static function query( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only bounded admin picker navigation; all values are validated below.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default;
	}
	public static function editor( $term, $record ) {
		$id = (int) $term->term_id;
		if ( ! self::actor( $id ) ) { return ''; }
		$labels = array( 'add' => __( 'Add episode', 'video-share-vod' ), 'added' => __( 'Selected', 'video-share-vod' ), 'up' => __( 'Move up', 'video-share-vod' ), 'down' => __( 'Move down', 'video-share-vod' ), 'remove' => __( 'Remove episode', 'video-share-vod' ), 'empty' => __( 'No matching editable videos on this page.', 'video-share-vod' ), 'limit' => __( 'Choose up to 200 episodes.', 'video-share-vod' ), 'failed' => __( 'Search could not be loaded. Your selected episode order is retained. Try again or reload after saving.', 'video-share-vod' ) );
		$labels['season'] = __( 'Start a season here (optional title)', 'video-share-vod' );
		$labels['previous'] = __( 'Previous results', 'video-share-vod' );
		$labels['more'] = __( 'More results', 'video-share-vod' );
		$labels['required'] = __( 'Choose at least one episode before saving.', 'video-share-vod' );
		$config = array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( self::nonce( $id ) ), 'series' => $id, 'labels' => $labels );
		$headings = array_column( $record['seasons'] ?? array(), 'title', 'start' );
		$ids = $record ? $record['episodes'] : array(); $search = substr( self::query( 'episode_search' ), 0, 100 ); $page = min( 1000, Short_Drama::id( self::query( 'episode_page', '1' ) ) ?: 1 ); $found = self::find( $id, $search, $page );
		$html = '<section class="vwvs-drama-editor" data-vwvs-picker="' . esc_attr( wp_json_encode( $config ) ) . '"><h2>' . esc_html( $term->name ) . '</h2><p>' . esc_html__( 'Find videos already assigned to this playlist, add them to the selection and arrange their order. Add a season title only where a new season starts.', 'video-share-vod' ) . '</p><form method="post" class="vwvs-drama-save">' . wp_nonce_field( 'vwvs_short_drama_' . $id, '_wpnonce', true, false ) . '<input type="hidden" name="series" value="' . esc_attr( $id ) . '"><input type="hidden" name="revision" value="' . esc_attr( Short_Drama::revision( $id ) ) . '">' . Short_Drama_Catalog::choices( $record ?: array() ) . '<h3>' . esc_html__( 'Selected episodes, in order', 'video-share-vod' ) . '</h3><ol class="vwvs-drama-selection">';
		foreach ( $ids as $episode ) {
			$p = get_post( $episode );
			$label = $p && current_user_can( 'edit_post', $episode ) && current_user_can( 'read_post', $episode ) && has_term( $id, Short_Drama::taxonomy(), $episode ) ? get_the_title( $p ) : __( 'Unavailable video', 'video-share-vod' );
			$html .= '<li data-episode-id="' . esc_attr( $episode ) . '">' . Workflow_UI::thumbnail( $p && current_user_can( 'edit_post', $episode ) && current_user_can( 'read_post', $episode ) && has_term( $id, Short_Drama::taxonomy(), $episode ) ? $episode : 0 ) . '<span class="vwvs-drama-episode-title">' . esc_html( $label ) . '</span><div class="vwvs-drama-order-buttons" hidden>';
			foreach ( array( 'up', 'down', 'remove' ) as $action ) { $html .= '<button type="button" class="button" data-order="' . esc_attr( $action ) . '">' . esc_html( $labels[ $action ] ) . '</button> '; }
			$html .= '</div>' . Short_Drama_Catalog::heading_input( $episode, $headings[ $episode ] ?? '' ) . '</li>';
		}
		$html .= '</ol><details class="vwvs-drama-id-fallback"><summary>' . esc_html__( 'Edit episode IDs without the picker', 'video-share-vod' ) . '</summary><p><label for="vwvs-episode-ids">' . esc_html__( 'Video IDs in episode order, separated by commas', 'video-share-vod' ) . '</label></p><textarea id="vwvs-episode-ids" name="episodes" rows="3" class="large-text" maxlength="2400" required>' . esc_textarea( implode( ',', $ids ) ) . '</textarea></details><p><label><input type="checkbox" name="public" value="1"' . checked( $record && $record['public'], true, false ) . '> ' . esc_html__( 'Show this series name, introduction, seasons and genres in the public Short Drama catalog', 'video-share-vod' ) . '</label></p><button class="button button-primary" type="submit">' . esc_html__( 'Save episode order and series visibility', 'video-share-vod' ) . '</button></form>';
		$html .= '<h3>' . esc_html__( 'Find episodes in this playlist', 'video-share-vod' ) . '</h3><p>' . esc_html__( 'Search by title, add videos and use Move up or Move down to arrange them. Save the episode order when ready. Assign other videos in their native playlist editor first.', 'video-share-vod' ) . '</p><form method="get" class="vwvs-drama-search"><input type="hidden" name="page" value="vwvs-short-drama"><input type="hidden" name="series" value="' . esc_attr( $id ) . '"><label for="vwvs-episode-search">' . esc_html__( 'Search episode titles', 'video-share-vod' ) . '</label> <input id="vwvs-episode-search" name="episode_search" maxlength="100" value="' . esc_attr( $search ) . '"> <button class="button" type="submit">' . esc_html__( 'Search episodes', 'video-share-vod' ) . '</button></form><p class="description">' . esc_html__( 'Without JavaScript, save your edited order before searching or changing result pages, then use the episode IDs below.', 'video-share-vod' ) . '</p><ul class="vwvs-drama-results">';
		foreach ( $found['items'] as $item ) { $html .= self::result( $item, $ids, $labels ); }
		if ( ! $found['items'] ) { $html .= '<li>' . esc_html( $labels['empty'] ) . '</li>'; }
		$html .= '</ul><nav class="vwvs-drama-result-pages" data-page="' . esc_attr( $page ) . '">';
		foreach ( array( -1, 1 ) as $direction ) {
			if ( $page + $direction > 0 && ( -1 === $direction || $found['has_more'] ) ) { $html .= '<a class="button" data-result-page="' . esc_attr( $page + $direction ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'vwvs-short-drama', 'series' => $id, 'episode_search' => $search, 'episode_page' => $page + $direction ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( -1 === $direction ? __( 'Previous results', 'video-share-vod' ) : __( 'More results', 'video-share-vod' ) ) . '</a> '; }
		}
		$html .= '</nav><p class="vwvs-drama-editor-feedback" role="status" aria-live="polite"></p><p class="description">' . esc_html__( 'Use the third step to add this story to a page. Saving this form changes series order and catalog visibility; it does not publish videos or change their prices.', 'video-share-vod' ) . '</p></section>';
		return $html;
	}
	private static function result( $item, $ids, $labels ) {
		return '<li>' . ( $item['poster'] ? '<span class="vwvs-drama-thumb"><img src="' . esc_url( $item['poster'] ) . '" alt="" loading="lazy" width="160" height="90"></span>' : Workflow_UI::thumbnail( 0 ) ) . '<span>' . esc_html( $item['title'] ) . ' <small>' . esc_html( $item['id'] . ' · ' . $item['status'] ) . '</small></span> <button type="button" class="button vwvs-drama-add" data-add-id="' . esc_attr( $item['id'] ) . '" data-add-title="' . esc_attr( $item['title'] ) . '" hidden' . disabled( in_array( $item['id'], $ids, true ), true, false ) . '>' . esc_html( in_array( $item['id'], $ids, true ) ? $labels['added'] : $labels['add'] ) . '</button></li>';
	}
}
Short_Drama_Picker::boot();
