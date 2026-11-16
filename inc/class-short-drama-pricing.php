<?php
/** Explicit, reviewed MicroPayments wallet-price edits. Never writes grants or access policies. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Short_Drama_Pricing {
	const PRICE = 'micropayments_price';
	private static function error() { return new \WP_Error( 'vwvs_drama_pricing', __( 'Prices could not be applied. Reload the saved series, check permissions and MicroPayments, then review a fresh preview. Transactional database tables are required.', 'video-share-vod' ) ); }
	private static function actor( $id ) {
		$tax = get_taxonomy( Short_Drama::taxonomy() );
		return current_user_can( 'manage_options' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ) && $tax && current_user_can( $tax->cap->edit_terms ) && current_user_can( 'edit_term', $id ) && Short_Drama::record( $id );
	}
	private static function ready() { return is_callable( array( '\VWpaidMembership', 'can_read_protected_post' ) ) && is_callable( array( '\VWpaidMembership', 'getOptions' ) ) && is_callable( array( '\VWpaidMembership', 'isPremium' ) ); }
	private static function nonce( $id ) { return 'vwvs_drama_pricing_' . get_current_blog_id() . '_' . $id; }
	private static function sign( $value ) { return hash_hmac( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . wp_get_session_token() . '|' . $value, wp_salt( 'nonce' ) ); }
	/** Decimal text, bounded to native two-decimal wallet prices; zero uses the native absent-price form. */
	private static function amount( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/\A(?:0|[1-9][0-9]{0,5})(?:\.[0-9]{1,2})?\z/', $value ) ) { return false; }
		$parts = explode( '.', $value ); return $parts[0] . '.' . str_pad( $parts[1] ?? '', 2, '0' );
	}
	private static function context() { return hash( 'sha256', maybe_serialize( array( \VWvideoShare::getOptions(), \VWpaidMembership::getOptions() ) ) ); }
	private static function policies( $id ) {
		$keys = array( 'micropayments_duration', 'vw_subscription_tier', 'vw_micropay_productid', 'vw_micropay_price', 'vwpm_roles', 'myCRED_sell_content', '_vwpm_site_plans_v1', 'vw_premium', 'vw_paid', 'vw_free' );
		$values = array(); foreach ( $keys as $key ) { $values[ $key ] = get_post_meta( $id, $key ); } return $values;
	}
	private static function build( $id, $criteria ) {
		$r = Short_Drama::record( $id ); $scope = $criteria['scope'] ?? null; $n = $criteria['first'] ?? null; $rest = $criteria['rest'] ?? null;
		if ( ! $r || ! is_string( $scope ) || ! is_string( $n ) || ! preg_match( '/\A(?:0|[1-9][0-9]{0,2})\z/', $n ) || ! in_array( $rest, array( 'keep', 'set' ), true ) ) { return self::error(); }
		$groups = Short_Drama_Catalog::groups( $r );
		$ids = 'all' === $scope ? $r['episodes'] : ( $groups[ Short_Drama::id( $scope ) ]['episodes'] ?? null );
		$price = 'set' === $rest ? self::amount( $criteria['price'] ?? null ) : '';
		if ( ! $ids || (int) $n > count( $ids ) || false === $price || ( 'set' === $rest && '0.00' === $price ) ) { return self::error(); }
		$criteria = array( 'scope' => $scope, 'first' => $n, 'rest' => $rest, 'price' => $price ); $rows = array();
		$o = \VWvideoShare::getOptions();
		foreach ( $ids as $position => $episode ) {
			$p = get_post( $episode );
			if ( ! $p || $p->post_type !== ( $o['custom_post'] ?? 'video' ) || ! current_user_can( 'edit_post', $episode ) || ! current_user_can( 'read_post', $episode ) || ! has_term( $id, Short_Drama::taxonomy(), $episode ) || 'trash' === $p->post_status ) { return self::error(); }
			$raw = get_post_meta( $episode, self::PRICE ); $before = ! $raw ? '0.00' : ( 1 === count( $raw ) ? self::amount( $raw[0] ) : false );
			$policies = self::policies( $episode ); $restricted = false;
			$markers = array( 'vw_paid', 'vw_premium', 'vw_free' );
			foreach ( $markers as $marker ) {
				$values = $policies[ $marker ];
				if ( count( $values ) > 1 || ( $values && ! in_array( $values[0], array( '', '0', '1' ), true ) ) ) { $restricted = true; }
			}
			// Native MicroPayments derives boolean catalog labels from a positive wallet price.
			// Standalone legacy flags without that price remain unrecognized restrictions.
			$derived = false !== $before && (float) $before > 0 && is_callable( array( '\VWpaidMembership', 'isPremium' ) );
			foreach ( $policies as $key => $values ) { if ( 'micropayments_duration' !== $key && 'vw_free' !== $key && ! ( $derived && in_array( $key, array( 'vw_paid', 'vw_premium' ), true ) ) ) { foreach ( $values as $value ) { if ( $value ) { $restricted = true; } } } }
			$reason = false === $before ? 'invalid' : ( $restricted ? 'restricted' : 'keep' ); $after = $before;
			if ( 'keep' === $reason ) { $after = $position < (int) $n ? '0.00' : ( 'set' === $rest ? $price : $before ); if ( $after !== $before ) { $reason = 'change'; } }
			$terms = wp_get_object_terms( $episode, Short_Drama::taxonomy(), array( 'fields' => 'ids' ) );
			if ( is_wp_error( $terms ) ) { return self::error(); }
			$metadata = get_post_meta( $episode );
			// Viewing counters are not access policy. Every other stored field participates in stale/rollback checks.
			foreach ( array( self::PRICE, 'video-views', 'video-lastview', 'vw_paid', 'vw_premium', 'vw_free' ) as $key ) { unset( $metadata[ $key ] ); }
			$rules = array( $p->post_type, $p->post_status, $p->post_password, $p->post_author, $p->post_modified_gmt, $metadata, $terms );
			$catalog = array( 'vw_paid' => $policies['vw_paid'], 'vw_premium' => $policies['vw_premium'], 'vw_free' => $policies['vw_free'] );
			$rows[] = array( 'id' => $episode, 'title' => wp_strip_all_tags( wp_html_excerpt( $p->post_title, 160 ) ), 'before' => $before, 'after' => $after, 'reason' => $reason, 'state' => hash( 'sha256', maybe_serialize( array( $rules, $raw, $catalog ) ) ), 'rules' => hash( 'sha256', maybe_serialize( $rules ) ), 'catalog' => $catalog );
		}
		$before = hash( 'sha256', maybe_serialize( array( Short_Drama::revision( $id ), self::context(), $criteria, $rows ) ) );
		return array( 'v' => 1, 'series' => $id, 'criteria' => $criteria, 'rows' => $rows, 'before' => $before );
	}
	public static function request( $fields ) {
		$id = is_array( $fields ) ? Short_Drama::id( $fields['series'] ?? null ) : 0;
		if ( ! $id || ! self::actor( $id ) || ! self::ready() || ! is_string( $fields['_wpnonce'] ?? null ) || ! wp_verify_nonce( $fields['_wpnonce'], self::nonce( $id ) ) ) { return self::error(); }
		if ( 'preview' === ( $fields['pricing_action'] ?? null ) ) {
			$plan = self::build( $id, $fields ); if ( is_wp_error( $plan ) ) { return $plan; }
			$plan['expires'] = time() + 900; $value = base64_encode( wp_json_encode( $plan ) );
			return array( 'plan' => $plan, 'review' => $value, 'signature' => self::sign( $value ), 'saved' => false );
		}
		$value = $fields['review'] ?? null; $signature = $fields['signature'] ?? null;
		if ( 'apply' !== ( $fields['pricing_action'] ?? null ) || ! is_string( $value ) || strlen( $value ) > 512000 || ! is_string( $signature ) || ! hash_equals( self::sign( $value ), $signature ) ) { return self::error(); }
		$decoded = base64_decode( $value, true ); $plan = is_string( $decoded ) ? json_decode( $decoded, true, 10 ) : null;
		if ( ! is_array( $plan ) || 1 !== ( $plan['v'] ?? null ) || $id !== ( $plan['series'] ?? null ) || ! is_int( $plan['expires'] ?? null ) || $plan['expires'] < time() || ! is_array( $plan['criteria'] ?? null ) || ! is_string( $plan['before'] ?? null ) ) { return self::error(); }
		return self::apply( $id, $plan );
	}
	/** Fail closed on nontransactional tables. All prices commit together; rollback clears metadata caches. */
	private static function apply( $id, $plan ) {
		global $wpdb;
		foreach ( array( $wpdb->posts, $wpdb->postmeta, $wpdb->termmeta, $wpdb->term_relationships ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Engine capability check for this bounded native operation.
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table ) ), ARRAY_A );
			if ( ! is_array( $status ) || 'InnoDB' !== ( $status['Engine'] ?? null ) ) { return self::error(); }
		}
		$lock = 'vwvs_short_drama_lock_' . $id; $token = wp_generate_uuid4();
		if ( ! add_option( $lock, $token, '', false ) ) { return self::error(); }
		$ids = array(); $started = false; $committed = false;
		try {
			wp_cache_delete( $id, 'term_meta' ); $record = Short_Drama::record( $id );
			if ( ! $record ) { return self::error(); } $ids = $record['episodes']; sort( $ids, SORT_NUMERIC );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Short native metadata transaction, no external calls or financial ledger writes.
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) { return self::error(); } $started = true;
			// Lock parent posts and their metadata in stable order, including absent-price insertion ranges.
			foreach ( $ids as $episode ) {
				foreach ( array( array( $wpdb->posts, 'ID' ), array( $wpdb->postmeta, 'post_id' ), array( $wpdb->term_relationships, 'object_id' ) ) as $target ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Identifiers come only from the fixed native table/column map above.
					if ( false === $wpdb->query( $wpdb->prepare( 'SELECT * FROM %i WHERE %i = %d FOR UPDATE', $target[0], $target[1], $episode ) ) ) { return self::error(); }
				}
				clean_post_cache( $episode );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Serialize with the saved series record as well as its native lock.
			if ( false === $wpdb->query( $wpdb->prepare( 'SELECT * FROM %i WHERE term_id = %d FOR UPDATE', $wpdb->termmeta, $id ) ) ) { return self::error(); }
			wp_cache_delete( $id, 'term_meta' ); wp_cache_delete( 'VWvideoShareOptions', 'options' ); wp_cache_delete( 'VWpaidMembershipOptions', 'options' ); wp_cache_delete( 'alloptions', 'options' );
			$fresh = self::build( $id, $plan['criteria'] );
			if ( is_wp_error( $fresh ) || ! hash_equals( $plan['before'], $fresh['before'] ) ) { return self::error(); }
			$changed = 0;
			foreach ( $fresh['rows'] as $row ) {
				if ( 'change' !== $row['reason'] ) { continue; }
				$raw = get_post_meta( $row['id'], self::PRICE );
				$saved = '0.00' === $row['after'] ? delete_post_meta( $row['id'], self::PRICE, $raw[0] ) : ( $raw ? update_post_meta( $row['id'], self::PRICE, $row['after'], $raw[0] ) : add_post_meta( $row['id'], self::PRICE, $row['after'], true ) );
				$expected = '0.00' === $row['after'] ? array() : array( $row['after'] );
				if ( ! $saved || get_post_meta( $row['id'], self::PRICE ) !== $expected ) { return self::error(); }
				// Provider-owned catalog cache only; the exact refresh is included in the review.
				\VWpaidMembership::isPremium( $row['id'] ); ++$changed;
			}
			// Recheck after native metadata hooks. A hook must not partially change a policy or another reviewed price.
			foreach ( $ids as $episode ) { clean_post_cache( $episode ); }
			$after = self::build( $id, $plan['criteria'] );
			if ( is_wp_error( $after ) || count( $after['rows'] ) !== count( $fresh['rows'] ) ) { return self::error(); }
			foreach ( $fresh['rows'] as $index => $row ) {
				$now = $after['rows'][ $index ];
				if ( 'change' === $row['reason'] ) {
					$expected = '0.00' === $row['after'] ? array( 'vw_paid' => array(), 'vw_premium' => array(), 'vw_free' => array( '1' ) ) : array( 'vw_paid' => array( '1' ), 'vw_premium' => array( '1' ), 'vw_free' => array() );
					if ( $now['catalog'] !== $expected ) { return self::error(); }
				}
				if ( $now['id'] !== $row['id'] || $now['rules'] !== $row['rules'] || ( 'change' === $row['reason'] ? $now['before'] !== $row['after'] : $now['state'] !== $row['state'] ) ) { return self::error(); }
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Commit only the reviewed price metadata.
			if ( false === $wpdb->query( 'COMMIT' ) ) { return self::error(); } $committed = true;
			return array( 'saved' => true, 'changed' => $changed );
		} catch ( \Throwable $error ) { return self::error(); }
		finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A failed operation must not leave a partially applied price schedule.
			if ( $started && ! $committed ) { $wpdb->query( 'ROLLBACK' ); }
			foreach ( $ids as $episode ) { clean_post_cache( $episode ); }
			if ( get_option( $lock ) === $token ) { delete_option( $lock ); }
		}
	}
	private static function presets() {
		$html = '<fieldset class="vwvs-workflow-actions"><legend>' . esc_html__( 'Introductory episode presets', 'video-share-vod' ) . '</legend>';
		foreach ( array( 1, 3, 5 ) as $count ) {
			/* translators: %1$d: Number of introductory episodes without a MicroPayments wallet price. */
			$label = sprintf( _n( '%1$d episode without a wallet price', '%1$d episodes without a wallet price', $count, 'video-share-vod' ), $count );
			$html .= '<button type="button" class="button" data-vwvs-free-preset="' . esc_attr( $count ) . '" hidden title="' . esc_attr__( 'Fills the introductory episode count only. Review prices before applying any change.', 'video-share-vod' ) . '">' . esc_html( $label ) . '</button>';
		}
		return $html . '</fieldset>';
	}
	public static function screen( $id, $response = null ) {
		if ( ! self::actor( $id ) ) { return ''; }
		$html = '<section class="vwvs-drama-pricing" id="vwvs-drama-pricing"><h2>' . Workflow_UI::icon( 'price' ) . esc_html__( 'First-N-free pricing assistant', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Choose how many opening episodes have no MicroPayments wallet price, then review the exact changes before applying. Existing purchases and access rules are retained. Save episode and season changes in the first step before reviewing prices here.', 'video-share-vod' ) . '</p>';
		if ( ! self::ready() ) { return $html . '<p>' . esc_html__( 'Activate MicroPayments to review episode prices. Seasons, genres and playback work independently.', 'video-share-vod' ) . '</p></section>'; }
		if ( is_wp_error( $response ) ) { $html .= '<div class="notice notice-error"><p>' . esc_html( $response->get_error_message() ) . '</p></div>'; }
		elseif ( ! empty( $response['saved'] ) ) {
			/* translators: %1$d: Number of episode wallet prices changed. */
			$html .= '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( '%1$d episode price updated.', '%1$d episode prices updated.', $response['changed'], 'video-share-vod' ), $response['changed'] ) ) . '</p></div>';
		}
		elseif ( isset( $response['plan'] ) ) {
			$o = \VWpaidMembership::getOptions();
			$html .= '<h3>' . esc_html__( 'Review exact price changes', 'video-share-vod' ) . '</h3><p>' . esc_html__( 'Nothing changes until you apply this review. Any saved order, season, price or recognized access-setting change requires a new preview. Newly added episodes need their own review.', 'video-share-vod' ) . '</p><p>' . esc_html__( 'Wallet units:', 'video-share-vod' ) . ' ' . esc_html( is_string( $o['currency'] ?? null ) ? $o['currency'] : '' ) . '</p><div class="vwvs-drama-price-table"><table class="widefat striped"><thead><tr>';
			foreach ( array( __( 'Episode', 'video-share-vod' ), __( 'Current price', 'video-share-vod' ), __( 'Reviewed price', 'video-share-vod' ), __( 'Result', 'video-share-vod' ), __( 'Catalog labels', 'video-share-vod' ) ) as $label ) { $html .= '<th scope="col">' . esc_html( $label ) . '</th>'; } $html .= '</tr></thead><tbody>';
			$reasons = array( 'change' => __( 'Change wallet price', 'video-share-vod' ), 'keep' => __( 'Keep current price', 'video-share-vod' ), 'restricted' => __( 'Skip: other access rules; review in the native editor', 'video-share-vod' ), 'invalid' => __( 'Skip: price metadata needs native review', 'video-share-vod' ) );
			foreach ( $response['plan']['rows'] as $row ) { $html .= '<tr data-price-episode="' . esc_attr( $row['id'] ) . '"><th scope="row">' . esc_html( $row['title'] ) . ' <small>#' . esc_html( $row['id'] ) . '</small></th><td>' . esc_html( false === $row['before'] ? '—' : $row['before'] ) . '</td><td>' . esc_html( false === $row['after'] ? '—' : $row['after'] ) . '</td><td>' . esc_html( $reasons[ $row['reason'] ] ) . '</td><td>' . esc_html( 'change' === $row['reason'] ? ( '0.00' === $row['after'] ? __( 'Refresh as free', 'video-share-vod' ) : __( 'Refresh as paid and premium', 'video-share-vod' ) ) : __( 'Retain current labels', 'video-share-vod' ) ) . '</td></tr>'; }
			$html .= '</tbody></table></div><form method="post">' . wp_nonce_field( self::nonce( $id ), '_wpnonce', true, false ) . '<input type="hidden" name="series" value="' . esc_attr( $id ) . '"><input type="hidden" name="pricing_action" value="apply"><input type="hidden" name="review" value="' . esc_attr( $response['review'] ) . '"><input type="hidden" name="signature" value="' . esc_attr( $response['signature'] ) . '"><p><button class="button button-primary">' . esc_html__( 'Apply reviewed episode prices', 'video-share-vod' ) . '</button></p></form>';
		}
		$criteria = is_array( $response ) && isset( $response['plan'] ) ? $response['plan']['criteria'] : array( 'scope' => 'all', 'first' => '1', 'rest' => 'keep', 'price' => '' );
		$html .= '<form method="post" class="vwvs-drama-price-form">' . wp_nonce_field( self::nonce( $id ), '_wpnonce', true, false ) . '<input type="hidden" name="series" value="' . esc_attr( $id ) . '"><input type="hidden" name="pricing_action" value="preview">' . self::presets() . '<p><label>' . esc_html__( 'Apply within', 'video-share-vod' ) . ' <select name="scope"><option value="all"' . selected( $criteria['scope'], 'all', false ) . '>' . esc_html__( 'Entire series', 'video-share-vod' ) . '</option>';
		foreach ( Short_Drama_Catalog::groups( Short_Drama::record( $id ) ) as $start => $group ) { $html .= '<option value="' . esc_attr( $start ) . '"' . selected( $criteria['scope'], (string) $start, false ) . '>' . esc_html( $group['title'] ) . ' (#' . esc_html( $start ) . ')</option>'; }
		$html .= '</select></label></p><p><label>' . esc_html__( 'First episodes with no wallet price', 'video-share-vod' ) . ' <input type="number" name="first" min="0" max="200" value="' . esc_attr( $criteria['first'] ) . '" required></label></p><p><label>' . esc_html__( 'Remaining episodes', 'video-share-vod' ) . ' <select name="rest"><option value="keep"' . selected( $criteria['rest'], 'keep', false ) . '>' . esc_html__( 'Keep existing prices', 'video-share-vod' ) . '</option><option value="set"' . selected( $criteria['rest'], 'set', false ) . '>' . esc_html__( 'Set the reviewed wallet price', 'video-share-vod' ) . '</option></select></label></p><p><label>' . esc_html__( 'Wallet price for remaining episodes (only when selected)', 'video-share-vod' ) . ' <input type="text" inputmode="decimal" name="price" placeholder="2.00" maxlength="9" value="' . esc_attr( $criteria['price'] ) . '"></label></p><p><button class="button">' . esc_html__( 'Review episode prices', 'video-share-vod' ) . '</button></p></form><details><summary>' . esc_html__( 'What does free mean here?', 'video-share-vod' ) . '</summary><p>' . esc_html__( 'Free means no MicroPayments episode price. Publication, passwords, playlist permissions and other membership or payment rules still apply. Episodes with other rules are skipped for native review. Changed prices refresh eligible MicroPayments catalog labels. Purchases, expiry, balances and access durations are retained. Adding or reordering episodes never applies prices automatically.', 'video-share-vod' ) . '</p></details></section>';
		return $html;
	}
}
