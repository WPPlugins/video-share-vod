<?php
/** Native administrator review for ordering completed imported drafts. */
namespace VideoWhisper\VideoShareVOD;

use VideoWhisper\Media\Jobs_V1 as Jobs;
use VideoWhisper\VideoShareVOD\Short_Drama as Drama;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Series_Assignment_V1 {
	public const VERSION = 1;
	private const PREFIX = 'vwvod_series_review_';

	public static function available(): bool {
		$tax = get_taxonomy( Drama::taxonomy() );
		return $tax && wp_get_session_token() && Import_Inbox::allowed() && current_user_can( $tax->cap->edit_terms ) && current_user_can( $tax->cap->assign_terms );
	}

	/** Native review entry for other WordPress plugins. */
	public static function admin_url(): string {
		return self::available() ? Import_Inbox_Admin::url() . '#vwvod-series-assignment' : '';
	}

	public static function nonce_action( string $operation ): string {
		return 'apply' === $operation ? 'vwvod_series_apply' : 'vwvod_series_review';
	}

	private static function error( string $code ): \WP_Error {
		$messages = array(
			'selection' => __( 'Select up to eight imported drafts and give each a different position. Choose an existing series or enter a name for a new one.', 'video-share-vod' ),
			'duplicate' => __( 'A selected draft is already in this series, or the new series name is already in use.', 'video-share-vod' ),
			'changed'   => __( 'The series, a draft, or your permissions changed. Open a new review.', 'video-share-vod' ),
			'expired'   => __( 'This review expired or belongs to a different administrator session.', 'video-share-vod' ),
			'access'    => __( 'Choose a playlist without an access rule. Manage access-controlled playlists in their native editor.', 'video-share-vod' ),
			'permission' => __( 'You need a current WordPress session and permission to manage the selected drafts and series.', 'video-share-vod' ),
			'save'      => __( 'The assignment could not be completed. Reopen the series and review the current order before trying again.', 'video-share-vod' ),
		);
		return new \WP_Error( $code, $messages[ $code ] );
	}

	private static function scope(): string {
		return hash( 'sha256', wp_json_encode( array( get_current_blog_id(), get_current_user_id(), wp_get_session_token() ) ) );
	}

	private static function draft( int $job_id ): ?array {
		$job = Jobs::get( $job_id );
		if ( ! $job || Import_Inbox::JOB !== $job['kind'] || 'complete' !== $job['state'] || $job['owner_id'] !== get_current_user_id() || ! Jobs::can_view( $job ) ) {
			return null;
		}
		$id = (int) $job['post_id'];
		$post = $id ? get_post( $id ) : null;
		$media = $post ? get_post_meta( $id, Creator_Media::RECORD, true ) : null;
		if ( ! $post || 'draft' !== $post->post_status || $post->post_type !== ( \VWvideoShare::getOptions()['custom_post'] ?? 'video' ) || (int) $post->post_author !== get_current_user_id()
			|| ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'read_post', $id )
			|| ! is_array( $media ) || 'accepted' !== ( $media['state'] ?? '' ) || 'private' !== ( $media['storage'] ?? '' )
			|| ( $media['token'] ?? '' ) !== $job['token'] || empty( $media['playable'] )
			|| ( $media['sha256'] ?? '' ) !== ( $job['payload']['sha256'] ?? null ) ) {
			return null;
		}
		return array(
			'job'   => $job_id,
			'id'    => $id,
			'title' => $post->post_title,
			'stamp' => hash( 'sha256', serialize( array( $job['revision'], $post->post_modified_gmt, $post->post_name, $media ) ) ),
		);
	}

	public static function drafts(): array {
		if ( ! self::available() ) {
			return array();
		}
		return array_values( array_filter( array_map( static fn( $job ) => self::draft( $job['id'] ), array_reverse( Import_Inbox::jobs() ) ) ) );
	}

	public static function targets(): array {
		if ( ! self::available() ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded native series selector.
		$terms = get_terms( array( 'taxonomy' => Drama::taxonomy(), 'hide_empty' => false, 'number' => 100, 'meta_key' => Drama::META ) );
		return is_array( $terms ) ? array_filter( $terms, static fn( $term ) => current_user_can( 'edit_term', $term->term_id ) && Drama::assignment_destination_allowed( $term->name, $term->slug ) && Drama::record( $term->term_id ) ) : array();
	}

	/** Review is private and does not change content. Positions are keyed by completed job ID. */
	public static function review( string $series, string $new_name, array $rows, string $nonce ): array|\WP_Error {
		if ( ! self::available() || ! wp_verify_nonce( $nonce, self::nonce_action( 'review' ) ) ) {
			return self::error( 'permission' );
		}
		if ( ! $rows || count( $rows ) > Import_Inbox::MAX_FILES || strlen( $new_name ) > 160 ) {
			return self::error( 'selection' );
		}
		$term_id = Drama::id( $series );
		$new_name = sanitize_text_field( $new_name );
		$slug = '' === $new_name ? '' : sanitize_title( $new_name );
		if ( ( ! $term_id && ( '0' !== $series || ! $slug ) ) || ( $term_id && '' !== $new_name ) ) {
			return self::error( 'selection' );
		}
		$term = $term_id ? get_term( $term_id, Drama::taxonomy() ) : null;
		$revision = $term_id ? Drama::revision( $term_id ) : '';
		$before = $term_id ? Drama::record( $term_id ) : null;
		if ( $term_id && ( ! $term instanceof \WP_Term || ! $before || ! current_user_can( 'edit_term', $term_id ) ) ) {
			return self::error( 'changed' );
		}
		if ( ! Drama::assignment_destination_allowed( $term ? $term->name : $new_name, $term ? $term->slug : $slug ) ) {
			return self::error( 'access' );
		}
		if ( ! $term_id && ( term_exists( $new_name, Drama::taxonomy() ) || get_term_by( 'slug', $slug, Drama::taxonomy() ) ) ) {
			return self::error( 'duplicate' );
		}

		$drafts = array();
		foreach ( $rows as $job_id => $position ) {
			$id = Drama::id( $job_id );
			$position = Drama::id( $position );
			$draft = $id ? self::draft( $id ) : null;
			if ( ! $draft || ! $position || $position > 9999 || isset( $drafts[ $position ] ) ) {
				return self::error( 'selection' );
			}
			$drafts[ $position ] = $draft;
		}
		ksort( $drafts, SORT_NUMERIC );
		$drafts = array_values( $drafts );
		$prior = $before['episodes'] ?? array();
		$order = array_merge( $prior, array_column( $drafts, 'id' ) );
		if ( count( array_unique( $order ) ) !== count( $order ) ) { return self::error( 'duplicate' ); }
		if ( count( $order ) > 200 ) { return self::error( 'selection' ); }

		$token = wp_generate_uuid4();
		$review = array(
			'version'  => self::VERSION,
			'token'    => $token,
			'scope'    => self::scope(),
			'expires'  => time() + 10 * MINUTE_IN_SECONDS,
			'series'   => $term_id,
			'title'    => $term ? $term->name : $new_name,
			'slug'     => $slug,
			'taxonomy' => Drama::taxonomy(),
			'revision' => $revision,
			'public'   => $before['public'] ?? false,
			'prior'    => $prior,
			'drafts'   => $drafts,
		);
		return set_transient( self::PREFIX . $token, $review, 10 * MINUTE_IN_SECONDS ) ? $review : self::error( 'save' );
	}

	/** Caller submits a separate WordPress confirmation nonce alongside the exact review token. */
	public static function apply( string $token, string $nonce ): array|\WP_Error {
		if ( ! self::available() || ! wp_verify_nonce( $nonce, self::nonce_action( 'apply' ) ) ) {
			return self::error( 'permission' );
		}
		if ( ! wp_is_uuid( $token, 4 ) ) {
			return self::error( 'expired' );
		}
		$key = self::PREFIX . $token;
		$review = get_transient( $key );
		if ( ! is_array( $review ) || self::VERSION !== ( $review['version'] ?? null ) || ! hash_equals( $review['scope'], self::scope() ) || $review['expires'] <= time() || $review['taxonomy'] !== Drama::taxonomy() ) {
			return self::error( 'expired' );
		}
		if ( ! empty( $review['result'] ) ) {
			return current_user_can( 'edit_term', $review['result']['series'] ) ? $review['result'] : self::error( 'changed' );
		}
		foreach ( $review['drafts'] as $draft ) {
			clean_post_cache( $draft['id'] );
			clean_post_cache( $draft['job'] );
			if ( self::draft( $draft['job'] ) !== $draft ) { return self::error( 'changed' ); }
		}

		$id = $review['series'];
		if ( ! $id ) {
			if ( ! Drama::assignment_destination_allowed( $review['title'], $review['slug'] ) ) { return self::error( 'access' ); }
			// A repeated confirmation either reuses this private term or never claims another term.
			$marker = '_vwvod_batch_term_v1';
			$term = get_term_by( 'slug', $review['slug'], Drama::taxonomy() );
			if ( ! $term ) {
				$new = wp_insert_term( $review['title'], Drama::taxonomy(), array( 'slug' => $review['slug'] ) );
				if ( is_wp_error( $new ) || ! add_term_meta( $new['term_id'], $marker, $token, true ) ) { return self::error( 'save' ); }
				$term = get_term( $new['term_id'], Drama::taxonomy() );
			}
			if ( ! $term instanceof \WP_Term || get_term_meta( $term->term_id, $marker, true ) !== $token || metadata_exists( 'term', $term->term_id, Drama::META ) ) {
				return self::error( 'duplicate' );
			}
			$id = (int) $term->term_id;
			$review['revision'] = Drama::revision( $id );
		}

		$drafts = array_column( $review['drafts'], 'id' );
		$saved = Drama::append_drafts( $id, $review['revision'], $drafts );
		if ( is_wp_error( $saved ) ) {
			return self::error( 'changed' );
		}
		$result = array( 'series' => $id, 'count' => count( $drafts ) );
		$review['result'] = $result;
		set_transient( $key, $review, max( 1, $review['expires'] - time() ) );
		return $result;
	}
}
