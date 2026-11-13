<?php
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// Remove debug line from production code - this should only be used during development
// ini_set( 'display_errors', 1 ); // debug only

trait Shortcodes {
	/** Paid-gate integration version; does not bypass native object/watch/channel checks. */
	static function site_membership_adapter_v1() { return 1; }


	/** Native object visibility is also required before exposing a preview poster. */
	private static function video_visibility_error( $video, $options ) {
		if ( ! $video instanceof \WP_Post || $video->post_type !== ( $options['custom_post'] ?? 'video' )
			|| ( 'publish' !== $video->post_status && ! current_user_can( 'read_post', $video->ID ) )
			|| post_password_required( $video ) ) {
			return __( 'This video is not available.', 'video-share-vod' );
		}
		return '';
	}

	/** Apply the same source and membership checks to players and manifests. */
	static function video_access_error( $video, $options ) {
		$visibility = self::video_visibility_error( $video, $options );
		if ( $visibility ) {
			return $visibility;
		}
			// VOD
			$deny = '';

			// global
			if ( ! self::hasPriviledge( $options['watchList'] ) ) {
				$deny = 'Your current membership does not allow watching videos.';
			}

			// by playlists
			$lists = wp_get_post_terms( $video->ID, $options['custom_taxonomy'], array( 'fields' => 'names' ) );

			if ( ! is_array( $lists ) ) {
				return 'Unable to verify video access.';
			}

			// playlist role required?
			if ( $options['vod_role_playlist'] ) {
				foreach ( $lists as $key => $playlist ) {
					$lists[ $key ] = $playlist = strtolower( trim( $playlist ) );

					// is role
					if ( get_role( $playlist ) ) {
						$deny = 'This video requires special membership. Your current membership: ' . self::getRoles() . '.';
						if ( self::hasRole( $playlist ) ) {
							$deny = '';
							break;
						}
					}
				}
			}

			// exceptions
			if ( in_array( 'free', $lists ) ) {
				$deny = '';
			}

			if ( in_array( 'registered', $lists ) ) {
				if ( is_user_logged_in() ) {
					$deny = '';
				} else {
					$deny = 'Only registered users can watch this videos. Please login first.';
				}
			}

			if ( in_array( 'unpublished', $lists ) ) {
				$deny = 'This video has been unpublished.';
			}

		return $deny ? $deny : self::video_paid_access_error( $video, $options );
	}

	/** Read-only native channel receipts, scoped to a verified site-local default account. */
	private static function channel_mycred_entitlement( $channel_id, $sale ) {
		global $wpdb, $mycred_log_table;
		foreach ( array( 'mycred', 'mycred_centralize_log', 'mycred_get_meta_key', 'mycred_sell_content_settings', 'mycred_user_paid_for_content' ) as $function ) {
			if ( ! function_exists( $function ) ) { return null; }
		}
		$type = defined( 'MYCRED_DEFAULT_TYPE_KEY' ) ? MYCRED_DEFAULT_TYPE_KEY : '';
		if ( ! is_string( $type ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $type ) || ! is_array( $GLOBALS['mycred_types'] ?? null ) || ! array_key_exists( $type, $GLOBALS['mycred_types'] ) || 'enabled' !== ( $sale['status'] ?? '' ) ) { return null; }
		$expire = $sale['expire'] ?? 0;
		if ( ! is_numeric( $expire ) || ! is_finite( (float) $expire ) || (float) $expire < 0 || (float) $expire * HOUR_IN_SECONDS > PHP_INT_MAX ) { return null; }
		try {
			// Shared native logs do not distinguish colliding content IDs across sites.
			if ( is_multisite() && mycred_centralize_log() ) { return null; }
			$account = mycred( $type );
			$expected_meta = $type . ( is_multisite() && get_current_blog_id() > 1 ? '_' . get_current_blog_id() : '' );
			$tables = array( $wpdb->prefix . 'myCRED_log', $wpdb->prefix . 'mycred_log' );
			if ( ! is_object( $account ) || mycred_get_meta_key( $type ) !== $expected_meta || ! is_string( $account->log_table ?? null ) || ! in_array( $account->log_table, $tables, true ) || $mycred_log_table !== $account->log_table ) { return null; }
			$settings = mycred_sell_content_settings();
			$channel_type = get_post_type( $channel_id );
			if ( ! is_array( $settings ) || ! is_array( $settings['type'] ?? null ) || array_values( $settings['type'] ) !== array( $type ) || ! is_array( $settings['filters'][ $channel_type ] ?? null ) || 'manual' !== ( $settings['filters'][ $channel_type ]['by'] ?? '' ) ) { return null; }
			$user_id = get_current_user_id();
			if ( ! $user_id ) { return false; }
			// Native expiry/history reads alone can retain cached or other-point-type receipts.
			// Require a negative purchase in this exact site's/default type's log as well.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Current entitlement must not reuse a stale cached receipt.
			$receipt = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE user_id=%d AND ref='buy_content' AND ref_id=%d AND creds<0 AND ctype=%s ORDER BY time DESC,id DESC LIMIT 1", $account->log_table, $user_id, $channel_id, $type ) );
			if ( $wpdb->last_error ) { return null; }
			return $receipt && true === mycred_user_paid_for_content( $user_id, $channel_id, $type );
		} catch ( \Throwable $error ) { return null; }
	}

	/** Read entitlements only; never render content, purchase, renew or alter grants. */
	private static function video_paid_access_error( $video, $options ) {
		$price         = get_post_meta( $video->ID, 'micropayments_price', true );
		$tier          = get_post_meta( $video->ID, 'vw_subscription_tier', true );
		$product       = get_post_meta( $video->ID, 'vw_micropay_productid', true );
		$product_price = get_post_meta( $video->ID, 'vw_micropay_price', true );
		$roles         = get_post_meta( $video->ID, 'vwpm_roles', true );
		$mycred        = get_post_meta( $video->ID, 'myCRED_sell_content', true );
		// Only an explicitly disabled, zero-price configuration establishes that this record is inactive.
		$mycred_paid   = $mycred && ! ( is_array( $mycred ) && 'disabled' === ( $mycred['status'] ?? null ) && is_numeric( $mycred['price'] ?? null ) && 0.0 === (float) $mycred['price'] );
		$recognized    = $price || $tier || ( $product && $product_price ) || ( is_array( $roles ) && $roles );
		$site_rules = get_post_meta( $video->ID, '_vwpm_site_plans_v1', true );
		$site_restricted = '' !== $site_rules && array() !== $site_rules;
		$restricted    = $site_restricted || $recognized || $roles || $product_price || $mycred_paid || get_post_meta( $video->ID, 'vw_premium', true ) || get_post_meta( $video->ID, 'vw_paid', true );
		$unverified    = __( 'Access to this video could not be verified.', 'video-share-vod' );

		if ( $roles && ( ! is_array( $roles ) || count( $roles ) > 100 || count( array_filter( $roles, 'is_string' ) ) !== count( $roles ) ) ) {
			return $unverified;
		}
		// No vetted read-only myCRED entitlement adapter is available, including mixed local/external restrictions.
		if ( $mycred_paid ) {
			return $unverified;
		}
		if ( $site_restricted && ( ! is_callable( array( '\\VideoWhisper\\PaidContent\\Site_Memberships', 'media_access_v1' ) ) || true !== \VideoWhisper\PaidContent\Site_Memberships::media_access_v1( $video->ID ) ) ) { return $unverified; }
		if ( is_callable( array( '\\VWpaidMembership', 'can_read_protected_post' ) ) ) {
			try {
				if ( true !== \VWpaidMembership::can_read_protected_post( $video->ID ) ) {
					return __( 'This video requires a current content entitlement.', 'video-share-vod' );
				}
			} catch ( \Throwable $error ) {
				return $unverified;
			}
			// The provider helper does not recognize standalone legacy paid flags or myCRED records.
			if ( $restricted && ! $recognized && ( ! $site_restricted || $product_price || get_post_meta( $video->ID, 'vw_premium', true ) || get_post_meta( $video->ID, 'vw_paid', true ) ) ) {
				return $unverified;
			}
		} elseif ( $restricted ) {
			// Deactivating or downgrading the provider must not publish previously paid media.
			return $unverified;
		}

		// Resolve retained associations even while Broadcast is inactive; absence of its helper is not a grant.
		if ( ! empty( $options['vwls_channel'] ) ) {
			$terms = get_the_terms( $video->ID, $options['custom_taxonomy'] );
			$terms = false === $terms ? array() : $terms;
			if ( ! is_array( $terms ) || count( $terms ) > 100 ) {
				return $unverified;
			}
			global $wpdb;
			foreach ( $terms as $term ) {
				if ( ! $term instanceof \WP_Term || ! is_string( $term->slug ) || '' === trim( $term->slug ) || strlen( $term->slug ) > 200 || str_contains( $term->slug, chr( 0 ) ) || $term->taxonomy !== $options['custom_taxonomy'] ) {
					return $unverified;
				}
				// Preserve the existing playlist-slug to channel association from the video page.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only channel lookup for an already authorized video's playlist.
				$channel_id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name = %s AND post_type = 'channel' LIMIT 0,1", $term->slug ) );
				if ( $wpdb->last_error ) {
					return $unverified;
				}
				if ( $channel_id ) {
					if ( ! is_callable( array( '\\VWliveStreaming', 'userPaidAccess' ) ) ) {
						return $unverified;
					}
					$sale = get_post_meta( (int) $channel_id, 'myCRED_sell_content', true );
					if ( $sale ) {
						if ( ! is_array( $sale ) || ! is_numeric( $sale['price'] ?? null ) || ! is_finite( (float) $sale['price'] ) || (float) $sale['price'] < 0 ) {
							return $unverified;
						}
						// Broadcast's helper returns true when this module is missing, even for retained paid channels.
						if ( $sale['price'] && ! class_exists( '\\myCRED_Sell_Content_Module' ) ) {
							return $unverified;
						}
						if ( $sale['price'] ) {
							$entitlement = self::channel_mycred_entitlement( (int) $channel_id, $sale );
							if ( null === $entitlement ) { return $unverified; }
							if ( true !== $entitlement ) { return __( 'This video requires paid channel access.', 'video-share-vod' ); }
						}
					}
					try {
						if ( true !== \VWliveStreaming::userPaidAccess( get_current_user_id(), (int) $channel_id ) ) {
							return __( 'This video requires paid channel access.', 'video-share-vod' );
						}
					} catch ( \Throwable $error ) {
						return $unverified;
					}
				}
			}
		}
		return '';
	}

	/** Staging is scoped to the authenticated uploader, including publication. */
	static function plupload_directory( $options ) {
		$user_id = get_current_user_id();
		if ( ! $user_id || empty( $options['uploadsPath'] ) ) {
			return '';
		}
		$base = rtrim( $options['uploadsPath'], '/\\' ) . '/plupload';
		$owner = hash_hmac( 'sha256', 'video-share-vod|' . $user_id, wp_salt( 'auth' ) );
		$directory = $base . '/' . $owner;
		if ( is_link( $base ) || is_link( $directory ) || ( ! is_dir( $directory ) && ! wp_mkdir_p( $directory ) ) ) {
			return '';
		}
		return $directory;
	}

		// ! Videos AJAX handler

	/** Encode each new query value before add_query_arg preserves the existing URL. */
	private static function listing_url( $args, $base ) {
		return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), $base );
	}

	/** Fixed internal JavaScript suffixes only; request values always use JSON/URL data. */
	private static function listing_event( $id, $url, $message, $suffix = '' ) {
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		$loader = '<div class="ui active inline text large loader">' . esc_html( $message ) . '</div>';
		return 'aurl' . $id . '=' . wp_json_encode( $url, $flags ) . $suffix . '; loadVideos' . $id . '(' . wp_json_encode( $loader, $flags ) . ');';
	}

	/** Presentation keys shared by settings and the optional frontend controls. */
	public static function listing_layouts() {
		return array( 'legacy' => __( 'Styled tiles', 'video-share-vod' ), 'grid' => __( 'Cards', 'video-share-vod' ), 'list' => __( 'List', 'video-share-vod' ), 'feed' => __( 'Creator feed', 'video-share-vod' ), 'justified' => __( 'Justified', 'video-share-vod' ) );
	}

	private static function listing_layout( $value, $options ) {
		$default = is_string( $options['catalogLayout'] ?? null ) && isset( self::listing_layouts()[ $options['catalogLayout'] ] ) ? $options['catalogLayout'] : 'legacy';
		return is_string( $value ) && isset( self::listing_layouts()[ $value ] ) ? $value : $default;
	}

		/** Existing authenticated read transport; rendering is also used by native blocks. */
		static function vwvs_videos() {
			$nonce = '';
			foreach ( array( 'nonce', '_wpnonce', '_ajax_nonce', 'security' ) as $key ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Explicit verification immediately below; retain legacy nonce aliases.
				if ( isset( $_REQUEST[ $key ] ) ) { $nonce = is_string( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : ''; break; }
			}
			if ( ! wp_verify_nonce( $nonce, 'vwvs_videos_nonce' ) ) { wp_send_json_error( array( 'message' => __( 'Refresh this page before loading videos again.', 'video-share-vod' ), 'code' => 'invalid_nonce' ), 403 ); }
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified above; read-only listing parameters.
			$input = wp_unslash( $_GET );
			if ( ob_get_level() > 0 ) { ob_clean(); }
			echo self::render_video_listing( $input ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared context-escaped native listing renderer.
			wp_die();
		}

		/** Bounded published listing; no global request mutation or response termination. */
		static function render_video_listing( $input ) {
			$options = self::getOptions();
			$playlist_taxonomy = sanitize_key( $options['custom_taxonomy'] ?? 'playlist' );
			$get = static function ( $key ) use ( $input ) {
				return is_array( $input ) && isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? substr( (string) $input[ $key ], 0, 4096 ) : '';
			};
			ob_start();

			$perPage = min( 100, absint( $get( 'pp' ) ) );
			if ( ! $perPage ) {
				$perPage = max( 1, min( 100, (int) $options['perPage'] ) );
			}

			$playlist = sanitize_file_name( $get( 'playlist' ) );

			$id = preg_replace( '/[^A-Za-z0-9_]/', '', $get( 'id' ) );

			$category = absint( $get( 'cat' ) );

			$page   = min( 10000, absint( $get( 'p' ) ) );
			$offset = $page * $perPage;

			$perRow = absint( $get( 'pr' ) );
			if ( ! $perRow ) {
				$perRow = $options['perRow'];
			}

			$menu = (bool) absint( $get( 'menu' ) );
			$layout = self::listing_layout( $get( 'layout' ), $options );
			$selectLayout = '' !== $get( 'sl' ) ? (bool) absint( $get( 'sl' ) ) : ! empty( $options['showLayoutSelector'] ?? 1 );

			// order
			$order_by = sanitize_file_name( $get( 'ob' ) );
			if ( ! $order_by ) {
				$order_by = isset($options['order_by']) ? $options['order_by'] : '';
			}
			if ( ! $order_by ) {
				$order_by = 'post_date';
			}

			// options
			$selectCategory = absint( $get( 'sc' ) );
			$selectOrder    = absint( $get( 'so' ) );
			$selectPage     = absint( $get( 'sp' ) );

			$selectName = absint( $get( 'sn' ) );
			$selectTags = absint( $get( 'sg' ) );

			// tags,name search
			$tags = sanitize_text_field( $get( 'tags' ) );
			$name = sanitize_text_field( $get( 'name' ) );
			if ( $name == 'undefined' ) {
				$name = '';
			}
			if ( $tags == 'undefined' ) {
				$tags = '';
			}

			// user_id
			$user_id = absint( $get( 'user_id' ) );

			// query
			$args = array(
				'post_type'      => $options['custom_post'],
				'post_status'    => 'publish',
				'posts_per_page' => $perPage,
				'offset'         => $offset,
				'order'          => 'DESC',
			);

			$tax_query = array();

			switch ( $order_by ) {
				case 'post_date':
					$args['orderby'] = 'post_date';
					break;

				case 'rand':
					$args['orderby'] = 'rand';
					break;

				default:
					$args['orderby']  = 'meta_value_num';
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- The selected sortable video metric is stored as post meta.
				$args['meta_key'] = $order_by;
					break;
			}

			if ( $playlist ) {
				$tax_query[] = array(
					'taxonomy' => $playlist_taxonomy,
					'field'    => 'slug',
					'terms'    => $playlist,
				);
			}
			if ( $category ) {
				$tax_query[] = array(
					'taxonomy' => 'category',
					'field'    => 'term_id',
					'terms'    => array( $category ),
				);
			}

			if ( $tags ) {
				$tagList = explode( ',', $tags );
				foreach ( $tagList as $key => $value ) {
					$tagList[ $key ] = trim( $tagList[ $key ] );
				}

				$tax_query[] = array(
					'taxonomy' => 'post_tag',
					'field'    => 'slug',
					'operator' => 'AND',
					'terms'    => $tagList,
				);
			}

			if ( ! empty( $tax_query ) ) {
				if ( count( $tax_query ) > 1 ) {
					$tax_query['relation'] = 'AND';
				}

				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Playlist/category/tag filtering is the requested public listing behavior.
				$args['tax_query'] = $tax_query;
			}

			if ( $name ) {
				$args['s'] = $name;
			}

			if ( $user_id ) {
				$args['author'] = $user_id;
			}

			$isAdministrator = 0;
			$isID = 0;

			// user permissions
			$pmEnabled = 0;
			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				if ( in_array( 'administrator', $current_user->roles ) ) {
					$isAdministrator = 1;
				}
				$isID = $current_user->ID;

				if ( is_plugin_active( 'paid-membership/paid-membership.php' ) ) {
					$pmEnabled = 1;
				}

				if ( $user_id == -1 ) {
					$args['author'] = $isID;
				}
			}

			$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			$isMobile   = (bool) preg_match( '#\b(ip(hone|od|ad)|android|opera m(ob|in)i|windows (phone|ce)|blackberry|tablet|s(ymbian|eries60|amsung)|p(laybook|alm|rofile/midp|laystation portable)|nokia|fennec|htc[\-_]|mobile|up\.browser|[1-4][0-9]{2}x[1-4][0-9]{2})\b#i', $user_agent );

			$isSafari = (bool) ( strpos( $user_agent, 'AppleWebKit' ) && strpos( $user_agent, 'Safari' ) );
			if ( $isSafari ) {
				$previewMuted = 'muted';
			} else {
				$previewMuted = '';
			}

			$postslist = get_posts( $args );

			// output

			$ajaxurl = self::listing_url(
				array(
					'action'   => 'vwvs_videos',
					'menu'     => $menu,
					'layout'   => $layout,
					'sl'       => (int) $selectLayout,
					'pp'       => $perPage,
					'pr'       => $perRow,
					'playlist' => $playlist,
					'sc'       => $selectCategory,
					'sn'       => $selectName,
					'sg'       => $selectTags,
					'so'       => $selectOrder,
					'sp'       => $selectPage,
					'id'       => $id,
					'user_id'  => $user_id,
					'nonce'    => wp_create_nonce( 'vwvs_videos_nonce' ),
				),
				admin_url( 'admin-ajax.php' )
			);

			// reset on change, selections persist

			$ajaxurlC  = self::listing_url(
				array(
					'cat'  => $category,
					'tags' => $tags,
					'name' => $name,
				),
				$ajaxurl
			);
			$ajaxurlO  = self::listing_url(
				array(
					'ob'   => $order_by,
					'tags' => $tags,
					'name' => $name,
				),
				$ajaxurl
			);
			$ajaxurlCO = self::listing_url(
				array(
					'cat' => $category,
					'ob'  => $order_by,
				),
				$ajaxurl
			);

			$ajaxurlA = self::listing_url(
				array(
					'cat'  => $category,
					'ob'   => $order_by,
					'tags' => $tags,
					'name' => $name,
				),
				$ajaxurl
			);

			$categories = get_categories( array( 'taxonomy' => 'category', 'number' => 100 ) );
			if ( $category && ! in_array( $category, wp_list_pluck( $categories, 'term_id' ), true ) ) { $selected_category = get_term( $category, 'category' ); if ( $selected_category instanceof \WP_Term ) { $categories[] = $selected_category; } }
			$playlist_term_counts = array();
			if ( $playlist ) {
				$playlist_post_ids = get_posts(
					array(
						'post_type'      => $options['custom_post'],
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Counts are limited to the selected playlist's published videos.
						'tax_query'      => array(
							array(
								'taxonomy' => $playlist_taxonomy,
								'field'    => 'slug',
								'terms'    => $playlist,
							),
						),
					)
				);

				$playlist_post_ids = array_map( 'intval', $playlist_post_ids );
				if ( ! empty( $playlist_post_ids ) ) {
					$categories = get_terms(
						array(
							'taxonomy'   => 'category',
							'hide_empty' => false,
							'object_ids' => $playlist_post_ids,
							'orderby'    => 'name',
							'order'      => 'ASC',
						)
					);

					// Build per-category count scoped to playlist videos only.
					$term_assignments = wp_get_object_terms( $playlist_post_ids, 'category', array( 'fields' => 'all_with_object_id' ) );
					if ( ! is_wp_error( $term_assignments ) ) {
						foreach ( $term_assignments as $ta ) {
							$tid = intval( $ta->term_id );
							$playlist_term_counts[ $tid ] = ( $playlist_term_counts[ $tid ] ?? 0 ) + 1;
						}
					}
				} else {
					$categories = array();
				}

				if ( is_wp_error( $categories ) ) {
					$categories = array();
				}
			}


//start menu 
if ( $menu ) {
			echo '
<style>
	.vwItemsSidebar {
    grid-area: sidebar;
  }

  .vwItemsContent {
    grid-area: content;
  }

.vwItemsWrapper {
    display: grid;
    grid-gap: 4px;
    grid-template-columns: 160px  auto;
    grid-template-areas: "sidebar content";
    color: #444;
  }

  .ui .title { height: auto !important; background-color: inherit !important}
  .ui .content {margin: 0 !important; }
  .vwItemsSidebar .menu { max-width: 160px !important;}

 </style>
 <div class="vwItemsWrapper">
 <div class="vwItemsSidebar">';

			if ( $selectCategory ) {
				echo '<div class="field"><label for="category' . esc_attr( $id ) . '"><i class="folder open icon" aria-hidden="true"></i>' . esc_html__( 'Category', 'video-share-vod' ) . '</label><select data-vwvs-category-search data-vwvs-error="' . esc_attr__( 'Category search is unavailable. Choose a loaded category or reload to try again.', 'video-share-vod' ) . '" data-vwvs-label="' . esc_attr__( 'Category', 'video-share-vod' ) . '" data-vwvs-endpoint="' . esc_url( rest_url( 'wp/v2/categories' ) ) . '" data-vwvs-all="' . esc_attr__( 'All Categories', 'video-share-vod' ) . '" class="ui fluid search selection dropdown vwvs-category-control" id="category' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Category', 'video-share-vod' ) . '" onchange="' . esc_attr( self::listing_event( $id, $ajaxurlO, __( 'Loading category', 'video-share-vod' ), '+ "&cat=" + encodeURIComponent(String(this.value))' ) ) . '">';
				echo '<option value="0">' . esc_html__( 'All Categories', 'video-share-vod' ) . '</option>';
				foreach ( $categories as $cat ) { echo '<option value="' . esc_attr( $cat->term_id ) . '"' . selected( $category, $cat->term_id, false ) . '>' . esc_html( $cat->name ) . '</option>'; }
				echo '</select><small>' . esc_html__( 'Type at least two characters to search public categories.', 'video-share-vod' ) . '</small></div>';
			}

			if ( $selectOrder ) {

				$optionsOrders = array(
					'post_date'  => esc_html__( 'Added Recently', 'video-share-vod' ),
					'video-views' => esc_html__( 'Views', 'video-share-vod' ),
					'video-lastview' => esc_html__( 'Watched Recently', 'video-share-vod' ),
					'rand'       => esc_html__( 'Random', 'video-share-vod' ),									
				);

				if ( $options['rateStarReview'] ) {
					$optionsOrders['rateStarReview_rating']       = esc_html__( 'Rating', 'video-share-vod' );
					$optionsOrders['rateStarReview_ratingNumber'] = esc_html__( 'Ratings Number', 'video-share-vod' );
					$optionsOrders['rateStarReview_ratingPoints'] = esc_html__( 'Rate Popularity', 'video-share-vod' );

					if ( $category ) {
						$optionsOrders[ 'rateStarReview_rating_category' . $category ]       = esc_html__( 'Rating', 'video-share-vod' ) . ' ' . esc_html__( 'in Category', 'video-share-vod' );
						$optionsOrders[ 'rateStarReview_ratingNumber_category' . $category ] = esc_html__( 'Ratings Number', 'video-share-vod' ) . ' ' . esc_html__( 'in Category', 'video-share-vod' );
						$optionsOrders[ 'rateStarReview_ratingPoints_category' . $category ] = esc_html__( 'Rate Popularity', 'video-share-vod' ) . ' ' . esc_html__( 'in Category', 'video-share-vod' );
					}
				}

				echo '
<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' accordion small">

  <div class="title">
    <i class="dropdown icon"></i>
    <i class="sort icon" aria-hidden="true"></i>' . esc_html__( 'Order By', 'video-share-vod' ) . ' ' . ( $order_by != 'default' ? '<i class="check icon small"></i>' : '' ) . '
  </div>
  <div class="' . ( $order_by != 'default' ? 'active' : '' ) . ' content">
  <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' vertical menu small">
  ';

				foreach ( $optionsOrders as $key => $value ) {
					echo '  <a class="' . ( $order_by == $key ? 'active' : '' ) . ' item" onclick="' . esc_attr( self::listing_event( $id, self::listing_url( array( 'ob' => $key ), $ajaxurlC ), __( 'Ordering Videos', 'video-share-vod' ) ) ) . '">' . esc_html( $value ) . '</a> ';
				}

				echo '</div>

  </div>
</div>';

			}

			echo '
<PRE style="display: none"><SCRIPT language="JavaScript">
jQuery(document).ready(function()
{
jQuery(".ui.accordion").accordion({exclusive:false});
});
</SCRIPT></PRE>
';
			echo '</div><div class="vwItemsContent">';
		}
		
		//end menu
		
			// options

			// echo '<div class="videowhisperListOptions">';
			// echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) .' form"><div class="inline fields">';
			echo '<style>.ui.dropdown.v-select{min-width:180px}</style>';
			echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' form tiny vwvs-listing-filters" style="z-index: 20;"><div class="inline fields">';

			if ( $selectCategory && ! $menu ) {
				echo '<div class="field"><i class="folder open icon" aria-hidden="true" title="' . esc_attr__( 'All Categories', 'video-share-vod' ) . '"></i><select aria-label="' . esc_attr__( 'All Categories', 'video-share-vod' ) . '" name="category' . esc_attr( $id ) . '" id="category' . esc_attr( $id ) . '" data-vwvs-category-search data-vwvs-error="' . esc_attr__( 'Category search is unavailable. Choose a loaded category or reload to try again.', 'video-share-vod' ) . '" data-vwvs-label="' . esc_attr__( 'Category', 'video-share-vod' ) . '" data-vwvs-endpoint="' . esc_url( rest_url( 'wp/v2/categories' ) ) . '" data-vwvs-all="' . esc_attr__( 'All Categories', 'video-share-vod' ) . '" class="ui search dropdown v-select vwvs-category-control" style="min-width:180px" onchange="' . esc_attr( self::listing_event( $id, $ajaxurlO, __( 'Loading category', 'video-share-vod' ), '+ "&cat=" + encodeURIComponent(String(this.value))' ) ) . '">';
				echo '<option value="0"' . selected( $category, 0, false ) . '>' . esc_html__( 'All', 'video-share-vod' ) . '</option>';
				foreach ( $categories as $cat ) {
					$cat_count = isset( $playlist_term_counts[ $cat->term_id ] ) ? $playlist_term_counts[ $cat->term_id ] : intval( $cat->count );
					echo '<option value="' . intval( $cat->term_id ) . '"' . selected( $category, $cat->term_id, false ) . '>' . esc_html( $cat->name ) . ' (' . intval( $cat_count ) . ')</option>';
				}
				echo '</select></div>';
			}

			if ( $selectOrder && ! $menu ) {
				echo '<div class="field"><i class="sort icon" aria-hidden="true" title="' . esc_attr__( 'Order By', 'video-share-vod' ) . '"></i><select aria-label="' . esc_attr__( 'Order By', 'video-share-vod' ) . '" class="ui dropdown v-select" id="order_by' . esc_attr( $id ) . '" name="order_by' . esc_attr( $id ) . '" onchange="' . esc_attr( self::listing_event( $id, $ajaxurlC, __( 'Ordering Videos', 'video-share-vod' ), '+ "&ob=" + encodeURIComponent(String(this.value))' ) ) . '">';
				echo '<option value="">' . esc_html__( 'Order By', 'video-share-vod' ) . ':</option>';
				echo '<option value="post_date"' . ( $order_by == 'post_date' ? ' selected' : '' ) . '>' . esc_html__( 'Added Recently', 'video-share-vod' ) . '</option>';
				echo '<option value="video-views"' . ( $order_by == 'video-views' ? ' selected' : '' ) . '>' . esc_html__( 'Views', 'video-share-vod' ) . '</option>';
				echo '<option value="video-lastview"' . ( $order_by == 'video-lastview' ? ' selected' : '' ) . '>' . esc_html__( 'Watched Recently', 'video-share-vod' ) . '</option>';

				if ( $options['rateStarReview'] ) {
					echo '<option value="rateStarReview_rating"' . ( $order_by == 'rateStarReview_rating' ? ' selected' : '' ) . '>' . esc_html__( 'Rating', 'video-share-vod' ) . '</option>';
					echo '<option value="rateStarReview_ratingNumber"' . ( $order_by == 'rateStarReview_ratingNumber' ? ' selected' : '' ) . '>' . esc_html__( 'Most Rated', 'video-share-vod' ) . '</option>';
					echo '<option value="rateStarReview_ratingPoints"' . ( $order_by == 'rateStarReview_ratingPoints' ? ' selected' : '' ) . '>' . esc_html__( 'Rate Popularity', 'video-share-vod' ) . '</option>';
				}

				echo '<option value="rand"' . ( $order_by == 'rand' ? ' selected' : '' ) . '>' . esc_html__( 'Random', 'video-share-vod' ) . '</option>';
				echo '</select></div>';
			}

			if ( $selectTags || $selectName ) {

				echo '<div class="field"></div>'; // separator

				if ( $selectTags ) {
					echo '<div class="field" data-tooltip="' . esc_attr__( 'Tags', 'video-share-vod' ) . '"><div class="ui left icon input"><i class="tags icon"></i><INPUT class="videowhisperInput" type="text" size="12" name="tags" aria-label="' . esc_attr__( 'Tags', 'video-share-vod' ) . '" id="tags' . esc_attr( $id ) . '" placeholder="' . esc_html__( 'Tags', 'video-share-vod' ) . '" value="' . esc_attr( htmlspecialchars( $tags ) ) . '">
					</div></div>';
				}

				if ( $selectName ) {
					echo '<div class="field"><div class="ui left icon input"><i class="search icon" aria-hidden="true"></i><INPUT class="videowhisperInput" type="text" size="12" name="name" aria-label="' . esc_attr__( 'Name', 'video-share-vod' ) . '" id="name' . esc_attr( $id ) . '" placeholder="' . esc_html__( 'Name', 'video-share-vod' ) . '" value="' . esc_attr( htmlspecialchars( $name ) ) . '">

					</div></div>';
				}

				// search button
				echo '<div class="field" data-tooltip="' . esc_attr__( 'Search', 'video-share-vod' ) . '"><button class="ui icon button" type="submit" name="submit" aria-label="' . esc_attr__( 'Search', 'video-share-vod' ) . '" id="submit' . esc_attr( $id ) . '" value="' . esc_attr__( 'Search', 'video-share-vod' ) . '" onclick="' . esc_attr( self::listing_event( $id, $ajaxurlCO, __( 'Search', 'video-share-vod' ), '+ "&tags=" + encodeURIComponent((document.getElementById("tags' . $id . '") || {value:""}).value) + "&name=" + encodeURIComponent((document.getElementById("name' . $id . '") || {value:""}).value)' ) ) . '"><i class="search icon"></i></button></div>';

			}

			// reload button
			if ( $selectCategory || $selectOrder || $selectTags || $selectName ) {
				echo '<div class="field"></div> <div class="field" data-tooltip="' . esc_attr__( 'Reload', 'video-share-vod' ) . '"><button class="ui icon button" type="submit" name="reload" aria-label="' . esc_attr__( 'Reload', 'video-share-vod' ) . '" id="reload' . esc_attr( $id ) . '" value="' . esc_attr__( 'Reload', 'video-share-vod' ) . '" onclick="' . esc_attr( self::listing_event( $id, $ajaxurlA, __( 'Reload', 'video-share-vod' ) ) ) . '"><i class="sync icon"></i></button></div>';
			}

			// echo '</div>';
			echo '</div></div>';

			if ( $selectLayout ) {
				echo '<nav class="ui tiny buttons vwvs-layout-selector" aria-label="' . esc_attr__( 'Layout', 'video-share-vod' ) . '">';
				foreach ( self::listing_layouts() as $key => $label ) {
					$layout_icons = array( 'legacy' => 'images', 'grid' => 'th large', 'list' => 'list', 'feed' => 'stream', 'justified' => 'align justify' );
					echo '<button type="button" aria-label="' . esc_attr( $label ) . '" data-tooltip="' . esc_attr( $label ) . '" data-position="top center" class="ui button' . ( $layout === $key ? ' active' : '' ) . '" aria-pressed="' . ( $layout === $key ? 'true' : 'false' ) . '" onclick="' . esc_attr( self::listing_event( $id, self::listing_url( array( 'layout' => $key, 'p' => 0 ), $ajaxurlA ), __( 'Loading videos', 'video-share-vod' ) ) ) . '"><i class="' . esc_attr( $layout_icons[ $key ] ) . ' icon" aria-hidden="true"></i>' . esc_html( $label ) . '</button>';
				}
				echo '</nav>';
			}

			// Only report missing preparation when a listed item actually needs snapshots.
			$needs_snapshots = false;
			// list
			if ( count( $postslist ) > 0 ) {
				echo '<div class="videowhisperVideos vwvs-layout-' . esc_attr( $layout ) . '" data-vwvs-listing>';
				$k = 0;

				foreach ( $postslist as $item ) {
					if ( $perRow ) {
						if ( $k ) {
							if ( $k % $perRow == 0 ) {
														echo '<br>';
							}
						}
					}

					$videoDuration = get_post_meta( $item->ID, 'video-duration', true );
					$imagePath         = get_post_meta( $item->ID, 'video-thumbnail', true );
					// Explicitly approved promotional media is usable before a membership release.
					$approved_poster = Media_Promotions::poster( $item->ID );
					if ( ! $approved_poster && is_callable( array( '\\VideoWhisper\\PaidContent\\Library_Poster', 'resolve' ) ) ) {
						$library_poster = \VideoWhisper\PaidContent\Library_Poster::resolve( $item->ID );
						$approved_poster = is_array( $library_poster ) && is_string( $library_poster['url'] ?? null ) ? $library_poster['url'] : '';
					}
					$is_playground_demo = ! empty( $options['playgroundDemo'] ) && get_post_meta( $item->ID, 'vwvs_playground_demo_key', true );

					$views = get_post_meta( $item->ID, 'video-views', true );
					if ( ! $views ) {
						$views = 0;
					}

					// get preview video
					$previewVideo  = '';
					$videoAdaptive = get_post_meta( $item->ID, 'video-adaptive', true );

					if ( is_array( $videoAdaptive ) ) {
						if ( array_key_exists( 'preview', $videoAdaptive ) ) {
							if ( $videoAdaptive['preview'] ) {
								if ( $videoAdaptive['preview']['file'] ) {
									if ( file_exists( $videoAdaptive['preview']['file'] ) ) {
										$previewVideo = $videoAdaptive['preview']['file'];
									} else {
									}
								} else {
								}
							} elseif ( $options['convertPreview'] ) {
								self::convertVideo( $item->ID ); // add preview if enabled and missing (older)
							}
						}
					}

										$duration = self::humanDuration( $videoDuration );
									$age          = self::humanAge( time() - strtotime( $item->post_date ) );

								$height = get_post_meta( $item->ID, 'video-height', true );

							$canEdit = 0;
					if ( $options['editContent'] ) {
						if ( $isAdministrator || $item->post_author == $isID ) {
							$canEdit = 1;
						}
					}

							$info = '' . esc_html__( 'Title', 'video-share-vod' ) . ': ' . esc_html( $item->post_title ) . "\r\n" . esc_html__( 'Duration', 'video-share-vod' ) . ': ' . esc_html( $duration ) . "\r\n" . esc_html__( 'Added', 'video-share-vod' ) . ': ' . esc_html( $age ) . "\r\n" . esc_html__( 'Views', 'video-share-vod' ) . ': ' . esc_html( $views );
						$views   .= ' ' . esc_html__( 'views', 'video-share-vod' );

					$width = (int) get_post_meta( $item->ID, 'video-width', true );
					$ratio = $width > 0 && (int) $height > 0 ? min( 4, max( .25, $width / (int) $height ) ) : 16 / 9;
					$overlay = in_array( $layout, array( 'legacy', 'justified' ), true );
					echo '<article class="videowhisperVideo" style="--vwvs-ratio:' . esc_attr( (string) $ratio ) . '" data-vwvs-ratio="' . esc_attr( (string) $ratio ) . '">';
					if ( ! $overlay ) {
						echo '<div class="vwvs-card-body"><a class="vwvs-creator" href="' . esc_url( get_author_posts_url( (int) $item->post_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', (int) $item->post_author ) ) . '</a>';
					}

						echo '<a href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '"><div class="videowhisperVideoTitle">' . esc_html( $item->post_title ) . '</div></a>';
						echo '<div class="videowhisperVideoDuration">' . esc_html( $duration ) . '</div>';
						echo '<div class="videowhisperVideoDate">' . esc_html( $age ) . '</div>';
						echo '<div class="videowhisperVideoViews">' . esc_html( $views ) . '</div>';
						echo '<div class="videowhisperVideoResolution">' . esc_html( $height ) . 'p</div>';
					if ( ! $overlay && is_callable( array( '\\VideoWhisper\\PaidContent\\Membership_Availability', 'notice' ) ) ) { echo wp_kses_post( \VideoWhisper\PaidContent\Membership_Availability::notice( $item->ID ) ); }

					if ( ! empty( $options['rateStarReview'] ) ) {
						$stars = ! empty( $options['listingStars'] ?? 1 );
						$likes = ! empty( $options['listingLikes'] ?? 1 );
						if ( is_callable( array( '\\VWrateStarReview', 'listing_summary' ) ) ) {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Provider escapes its own fixed listing markup and checks visibility.
							echo '<div class="videowhisperVideoRating">' . \VWrateStarReview::listing_summary( $item->ID, array( 'stars' => $stars, 'likes' => $likes ) ) . '</div>';
						} elseif ( $stars ) {
							$rating = max( 0, min( 1, (float) get_post_meta( $item->ID, 'rateStarReview_rating', true ) ) );
							if ( $rating > 0 ) {
								echo '<div class="videowhisperVideoRating"><div class="ui yellow star rating readonly" data-rating="' . esc_attr( round( $rating * 5 ) ) . '" data-max-rating="5"></div></div>';
							}
						}
					}

					if ( $pmEnabled && $canEdit ) {
						echo '<a class="ui tiny compact button videowhisperVideoEdit" href="' . esc_url( $options['editURL'] . $item->ID ) . '">' . '<i class="pencil alternate icon" aria-hidden="true"></i>' . esc_html__( 'Edit', 'video-share-vod' ) . '</a>';
					}

					if ( ! $overlay ) {
						$excerpt = wp_trim_words( wp_strip_all_tags( $item->post_excerpt ), 28, '…' );
						if ( $excerpt ) { echo '<p class="vwvs-excerpt">' . esc_html( $excerpt ) . '</p>'; }
						echo '</div>';
					}

					if ( ! $approved_poster && ( ! $imagePath || ! file_exists( $imagePath ) ) ) {
						$needs_snapshots = true;
						$imagePath = dirname( __DIR__ ) . '/no_video.png';
						if ( ! $is_playground_demo ) {
							self::updatePostThumbnail( $item->ID );
						}
					} else // what about featured image?
						{
						$post_featured_image = $is_playground_demo;
						$post_thumbnail_id = get_post_thumbnail_id( $item->ID );
						if ( $post_thumbnail_id ) {
							$post_featured_image = wp_get_attachment_image_src( $post_thumbnail_id, 'featured_preview' );
						}

						if ( ! $approved_poster && ! $post_featured_image && ! $is_playground_demo ) {
							self::updatePostThumbnail( $item->ID );
						}
					}

						$thumbURL       = $approved_poster ?: self::path2url( $imagePath );
						$thumbnail_size = ' width="' . intval( $options['thumbWidth'] ) . 'px" height="' . intval( $options['thumbHeight'] ) . 'px"';
						$previewCode = '<IMG src="' . esc_url( $thumbURL ) . '"' . $thumbnail_size . ' ALT="' . esc_attr( $info ) . '">';

					$public_preview = Public_Preview::resolve( $item->ID );
					$preview_url = $public_preview ? $public_preview['url'] : ( $previewVideo ? self::path2url( $previewVideo ) : '' );
					if ( $preview_url && ! $isMobile ) {
						$previewCode = '<video class="videowhisperPreviewVideo" muted playsinline loop poster="' . esc_url( $thumbURL ) . '" preload="none" width="' . intval( $options['thumbWidth'] ) . '" height="' . intval( $options['thumbHeight'] ) . '"><source src="' . esc_url( $preview_url ) . '" type="video/mp4">' . $previewCode . '</video>'; //$previewCode image escaped above

					}

						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built exclusively from escaped plugin URLs, attributes, and allowed media markup above.
						echo '<a class="vwvs-preview" href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '">' . $previewCode . '</a>'; //$previewCode escaped above

						// <div class="videowhisperPreview" style="background-image: url(\'' . $thumbURL . '\'); width: ' . $options['thumbWidth'] . 'px; height: ' . $options['thumbHeight'] . 'px; padding: 0px; margin: 0px; overflow: hidden; display: block;"> </div>

						echo '</article>';

						$k++;
				}

				echo '</div>';

			} else {
				echo esc_html__( 'No videos.', 'video-share-vod' );					
			}

			if ( $needs_snapshots && ! $options['enable_exec'] && empty( $options['playgroundDemo'] ) ) {
				echo '<div class="ui segment">Warning: Server Command Execution is disabled from plugin settings and FFmpeg can NOT run to generate snapshots (required to list videos). Generating snapshots and converting videos requires <a href="https://videosharevod.com/hosting/">web hosting with FFmpeg support</a>.</div>';
			}

			echo '<script>document.dispatchEvent(new CustomEvent("vwvs:listings"));</script>';

			// pagination
			if ( $selectPage ) {
				echo '<BR>';
				echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' form"><div class="inline fields">';

				if ( $page > 0 ) {
					echo ' <a class="ui labeled icon button black" href="javascript:void(0)" onclick="' . esc_attr( self::listing_event( $id, self::listing_url( array( 'p' => intval( $page - 1 ) ), $ajaxurlA ), __( 'Loading previous page...', 'video-share-vod' ) ) ) . '"><i class="left arrow icon"></i> ' . esc_html__( 'Previous', 'video-share-vod' ) . '</a> ';
				}

				echo '<a class="ui button black" href="#"> ' . esc_html__( 'Page', 'video-share-vod' ) . ' ' . intval( $page + 1 ) . ' </a>';

				if ( count( $postslist ) >= $perPage ) {
					echo ' <a class="ui right labeled icon button black" href="javascript:void(0)" onclick="' . esc_attr( self::listing_event( $id, self::listing_url( array( 'p' => intval( $page + 1 ) ), $ajaxurlA ), __( 'Loading next page...', 'video-share-vod' ) ) ) . '">' . esc_html__( 'Next', 'video-share-vod' ) . ' <i class="right arrow icon"></i></a> ';
				}

				echo '</div></div>';

			}

			//close layout with menu
			if ( $menu ) echo '</div></div>';

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Returns the plugin fixed inline theme-mode script.
			echo self::scriptThemeMode($options);

			// output end
			return ob_get_clean();

		}
		static function scriptThemeMode($options)
		{
			$theme_mode = '';
			
			$fanspaysite_active = function_exists('fanspaysite_get_current_theme_mode');

			//check if using the FansPaysite theme and apply the dynamic theme mode
			if ($fanspaysite_active) $theme_mode = fanspaysite_get_current_theme_mode();
			else $theme_mode = '';
		
			if (!$theme_mode) $theme_mode = $options['themeMode'] ?? '';
		
			if (!$theme_mode) return '<!-- No theme mode -->';
		
			// JavaScript function to apply the theme mode
			return '<script>
			(function () {
			var videoShareVodFansPaysiteActive = ' . ( $fanspaysite_active ? 'true' : 'false' ) . ';
			function videoShareVodSetConfiguredTheme(theme) {
				if (theme === "auto") {
					if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
						document.body.dataset.theme = "dark";
					} else {
						document.body.dataset.theme = "";
					}
				} else {
					document.body.dataset.theme = theme;
				}
		
				if (document.body.dataset.theme == "dark")
				{
					if (!videoShareVodFansPaysiteActive) {
						jQuery("body").find(".ui").addClass("inverted");
					}
					jQuery("body").addClass("inverted");
				}else
				{
					if (!videoShareVodFansPaysiteActive) {
						jQuery("body").find(".ui").removeClass("inverted");
					}
					jQuery("body").removeClass("inverted");
				}
		
				if (!videoShareVodFansPaysiteActive && window.console) {
					console.log("VideoShareVOD/setConfiguredTheme:", theme);
				}
			}
		
			videoShareVodSetConfiguredTheme("' . esc_js($theme_mode) . '");
			})();
		
			</script>';
		}

		
		/**
		 * Enqueue Fomantic UI assets.
		 *
		 * @param array $components Optional list of component slugs to load individually
		 *                          (e.g. ['dropdown','button','transition']).
		 *                          When non-empty, only those components are loaded (plus the
		 *                          'site' base CSS and 'transition' JS dependency auto-injected
		 *                          as needed) — works for both local and CDN modes.
		 *                          When empty (default), the full bundle is loaded for full
		 *                          backward compatibility.
		 */
		static function enqueueUI( $components = [] ) {
			if ( $components ) { $components = array_unique( array_merge( $components, array( 'popup', 'accordion' ) ) ); }
			wp_enqueue_script( 'jquery' );

			$options     = get_option( 'VWvideoShareOptions' );
			// Fomantic is bundled with the plugin. Loading it locally keeps the
			// frontend available on privacy-restricted/offline sites and complies
			// with WordPress.org's no-offloading rule.
			$use_cdn     = false;
			$fui_version = '2.9.4-vw1';

			// ---------------------------------------------------------------
			// Verified component manifest for Fomantic UI 2.9.4
			// (derived from actual CDN availability + local file inspection)
			// ---------------------------------------------------------------

			// Components that ship a .min.js on CDN (interactive modules).
			// CSS-only components are NOT in this list; JS-only (no .min.css)
			// are marked with a comment.
			$cdn_has_js = [
				'accordion', 'api' /* js-only */, 'calendar', 'checkbox', 'dimmer',
				'dropdown', 'embed', 'flyout', 'form', 'modal', 'nag', 'popup',
				'progress', 'rating', 'search', 'shape', 'sidebar', 'site',
				'slider', 'state' /* js-only */, 'sticky', 'tab', 'toast',
				'transition', 'visibility' /* js-only */,
			];

			// Components that have NO .min.css on CDN (JS-only modules).
			// Trying to load their CSS from CDN returns HTTP 404.
			$cdn_no_css = [ 'api', 'state', 'visibility' ];

			// Paths for local individual component files.
			$local_dir = dirname( plugin_dir_path( __FILE__ ) ) . '/interface/semantic/components/';
			$local_url = dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/components/';

			// If the full FUI bundle is already loaded (e.g. by another plugin or theme), skip.
			if ( wp_style_is( 'semantic', 'enqueued' ) || wp_style_is( 'semantic', 'done' ) ) {
				return;
			}

			if ( ! empty( $components ) ) {
				// Per-component loading — works for both local and CDN modes.

				// 'site' is always required as the Fomantic UI base/reset CSS.
				$css_list = array_unique( array_merge( [ 'site' ], $components ) );

				// Auto-inject 'transition' JS when any other interactive component is requested.
				$needs_transition = ! empty( array_intersect( $components, array_diff( $cdn_has_js, [ 'transition' ] ) ) );
				if ( $needs_transition && ! in_array( 'transition', $components, true ) ) {
					$components[] = 'transition';
				}
				// WordPress validates dependencies at registration time. Register transition first.
				if ( in_array( 'transition', $components, true ) ) {
					$components = array_merge( array( 'transition' ), array_diff( $components, array( 'transition' ) ) );
				}

				// Enqueue CSS for each requested component.
				foreach ( $css_list as $component ) {
					$component = sanitize_key( $component );
					$handle    = 'semantic-' . $component;
					if ( wp_style_is( $handle, 'enqueued' ) || wp_style_is( $handle, 'done' ) ) {
						continue;
					}
					if ( file_exists( $local_dir . $component . '.min.css' ) ) {
						// Local: file_exists() guards against missing files automatically.
						wp_enqueue_style( $handle, $local_url . $component . '.min.css', [], $fui_version );
					}
				}

				// Enqueue JS for interactive components.
				foreach ( $components as $component ) {
					$component = sanitize_key( $component );
					$handle    = 'semantic-' . $component;
					if ( wp_script_is( $handle, 'enqueued' ) || wp_script_is( $handle, 'done' ) ) {
						continue;
					}
					$deps = ( 'transition' !== $component ) ? [ 'jquery', 'semantic-transition' ] : [ 'jquery' ];
					if ( file_exists( $local_dir . $component . '.min.js' ) ) {
						wp_enqueue_script( $handle, $local_url . $component . '.min.js', $deps, $fui_version, true );
					}
				}
			} else {
				// Full bundled Fomantic UI.
				wp_enqueue_style( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.css', array(), $fui_version );
				wp_enqueue_script( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.js', array( 'jquery' ), $fui_version, true );
			}
		}

		static function videowhisper_player( $atts ) {
			$htmlCode = '';

			$atts = shortcode_atts(
				array(
					'video'            => '0',
					'embed'            => '1',
					'player'           => '',
					'width'            => '',
					'height'           => '',
					'fallback_enabled' => '1',
				),
				$atts,
				'videowhisper_player'
			);
			$atts = array_map( 'esc_attr', $atts );

			$video_id = intval( $atts['video'] );
			if ( ! $video_id ) {
				return 'videowhisper_player: Missing video id = ' . $atts['video'];
			}

			$video = get_post( $video_id );
			if ( ! $video ) {
				return 'videowhisper_player: Video #' . $video_id . ' not found!';
			}

			$vWidth = $atts['width']; // string
			$pWidth = intval( $atts['width'] ); // force width if numeric

			$options = get_option( 'VWvideoShareOptions' );

			$deny = self::video_access_error( $video, $options );

			if ( $deny ) {
				$htmlCode .= str_replace( '#info#', esc_html( $deny ), html_entity_decode( stripslashes( $options['accessDenied'] ) ) );
				$htmlCode .= '<br>';
				$htmlCode .= do_shortcode( '[videowhisper_preview video="' . $video_id . '"]' ) . self::poweredBy();
				return $htmlCode;
			}

			if ( Private_Delivery::marked( $video_id ) ) { return Private_Delivery::player( $video, $options ); }

			// update stats
			$views = get_post_meta( $video_id, 'video-views', true );
			if ( ! $views ) {
				$views = 0;
			}
			$views++;
			update_post_meta( $video_id, 'video-views', $views );
			update_post_meta( $video_id, 'video-lastview', time() );

			// postProcess

			self::postProcess( $video_id );

			// snap
			$imageURL  = '';
			$imagePath = get_post_meta( $video_id, 'video-snapshot', true );
			if ( $imagePath ) {
				if ( file_exists( $imagePath ) ) {
					$imageURL   = self::path2url( $imagePath );
					$posterVar  = '&poster=' . urlencode( $imageURL );
					$posterProp = ' poster="' . $imageURL . '"';
				} else {
					self::updatePostThumbnail( $video_id );
				}
			}

			// embed code?
			if ( $atts['embed'] ) {
				if ( self::hasPriviledge( $options['embedList'] ) ) {
					$showEmbed = 1;
				} else {
					$showEmbed = 0;
				}
			} else {
				$showEmbed = 0;
			}

				$player = $options['player_default'];

					// Detect special conditions browsers & devices.
					$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
					$iPod       = stripos( $user_agent, 'iPod' );
					$iPhone     = stripos( $user_agent, 'iPhone' );
					$iPad       = stripos( $user_agent, 'iPad' );
					$Android    = stripos( $user_agent, 'Android' );

					$Safari = ( stripos( $user_agent, 'Safari' ) && ! stripos( $user_agent, 'Chrome' ) );

					$Mac     = stripos( $user_agent, 'Mac OS' );
					$Firefox = stripos( $user_agent, 'Firefox' );

			if ( $Mac && $Firefox ) {
				$player = $options['player_firefox_mac'];
			}

			if ( $Safari ) {
				$player = $options['player_safari'];
			}

			if ( $Android ) {
				$player = $options['player_android'];
			}

			if ( $iPod || $iPhone || $iPad ) {
				$player = $options['player_ios'];
			}

				// force a player from shortcode
			if ( $atts['player'] ) {
				$player = $atts['player'];
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This optional debug selector only changes the rendered player for the current request.
			if ( ! empty( $_GET['player'] ) && $options['allowDebug'] ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This read-only debug value is sanitized before rendering.
				$player = sanitize_file_name( wp_unslash( $_GET['player'] ) );
			}

			if ( ! $player ) {
				$player = $options['player_default'];
			}

				// res
			if ( ! $vWidth ?? 0 ) {
				$vWidth = esc_attr( get_post_meta( $video_id, 'video-width', true ) );
			}
			if ( ! ($vHeight ?? 0) ) {
				$vHeight = esc_attr( get_post_meta( $video_id, 'video-height', true ) );
			}

			if ( ! $vWidth ?? 0 ) {
				$vWidth = $options['thumbWidth'];
			}
			if ( ! $vHeight ?? 0 ) {
				$vHeight = $options['thumbHeight'];
			}

			if ( strstr( $vWidth, '%' ) ) {
				$vHeight = '62%';
			} elseif ( $pWidth ) {
				$pHeight = $pWidth * $vHeight / $vWidth;
				$vWidth  = $pWidth;
				$vHeight = $pHeight;
			}

				$htmlCode = "<!--videoPlayer:$player|Mac$Mac|Ff$Firefox|iPh$iPhone|iPa$iPad|An$Android|Sa$Safari|vw$vWidth|vh$vHeight|pw$pWidth-->";

			switch ( $player ) {
	
				case 'html5':
					$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
					if ( $videoAdaptive ) {
						$videoAlts = $videoAdaptive;
					} else {
						$videoAlts = array();
					}

					$videoPath     = get_post_meta( $video_id, 'video-source-file', true );
					$originalFormat = self::originalVideoFormat( $videoPath );

					// "Preferred" uses the original HTML5-compatible source before a conversion.
					if ( '2' === (string) ( $options['originalBackup'] ?? '0' ) && $originalFormat ) {
						$videoURL  = self::path2url( $videoPath );
						$videoType = $originalFormat['type'];
						$width     = $vWidth;
						$height    = $vHeight;

						$htmlCode .= '<!-- VideoShareVOD: HTML5 - Using preferred original ' . esc_html( strtoupper( $originalFormat['extension'] ) ) . ' video -->';
					}

					foreach ( array( 'high', 'mobile' ) as $frm ) {
						if ( $videoURL ?? '' ) {
							break;
						}
						if ( is_array( $videoAlts ) ) {
							if ( array_key_exists( $frm, $videoAlts ) ) {
								if ( $alt = $videoAlts[ $frm ] ) {
									if ( file_exists( $alt['file'] ) ) { // conversion must exist
										if ( filesize( $alt['file'] ) > 0 ) {
											$videoURL  = self::path2url( $alt['file'] );
											$videoType = $alt['type'];
											$width     = $alt['width'];
											$height    = $alt['height'];
											break;
										}
									}
								}
							}
						}
					};

					// "Yes" uses an HTML5-compatible original only when no conversion is ready.
					if ( ! ( $videoURL ?? '' ) ) {
						if ( ! empty( $options['originalBackup'] ) && $originalFormat ) {
							$videoURL  = self::path2url( $videoPath );
							$videoType = $originalFormat['type'];

							$width  = $vWidth;
							$height = $vHeight;

							$htmlCode .= '<!-- VideoShareVOD: HTML5 - Using original ' . esc_html( strtoupper( $originalFormat['extension'] ) ) . ' as no valid conversion is available, yet -->';
						} else {
							$htmlCode .= '<!-- VideoShareVOD: HTML5 - Original playback is disabled or the original format is not HTML5-compatible, and no valid conversion is available, yet -->';
						}
					} else {
						$htmlCode .= "<!-- VideoShareVOD: HTML5 - $videoType / $videoURL / $width x $height -->";
					}

					if ( ! isset( $videoURL ) ) {
						$htmlCode .= esc_html__( 'No HTML5-compatible video is currently available for this video. Conversion processing takes some time. If the issue persists, contact the site administrator because the required FFmpeg version/configuration, file permissions, or process limits may not be available on the current web host.', 'video-share-vod' );
						self::convertProcessQueue();
					}

					if ( isset( $videoURL ) ) {
						
						$imagePath = get_post_meta( $video_id, 'video-snapshot', true );
						if ( $imagePath )  if ( file_exists( $imagePath ) ) $imageURL   = self::path2url( $imagePath );
					
						$originalPlayback = $originalFormat && $videoURL === self::path2url( $videoPath );
						$playerHTML       = do_shortcode( '[videowhisper_player_html source="' . $videoURL . '" source_type="' . $videoType . '" poster="' . $imageURL . '" width="' . $vWidth . '" height="' . $vHeight . '" id="' . $video_id . '" fallback_enabled ="' . $atts['fallback_enabled'] . '"]' );

						if ( $originalPlayback && 'webm' === $originalFormat['extension'] ) {
							$htmlCode .= self::originalWebmPlayer( $playerHTML );
						} else {
							$htmlCode .= $playerHTML;
						}

						if ( $showEmbed ) {
							$htmlCode .= do_shortcode( '[videowhisper_embed_code source="' . $videoURL . '" source_type="' . $videoType . '" poster="' . $imageURL . '" width="' . $vWidth . '" height="' . $vHeight . '" id="' . $video_id . '"]' );
						}
					}

					break;

				case 'html5-mobile':
					// Prefer the original only when explicitly configured to do so.

					$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
					if ( $videoAdaptive ) {
						$videoAlts = $videoAdaptive;
					} else {
						$videoAlts = array();
					}
					$videoPath     = get_post_meta( $video_id, 'video-source-file', true );
					$originalFormat = self::originalVideoFormat( $videoPath );
					$mobileError    = '';

					if ( '2' === (string) ( $options['originalBackup'] ?? '0' ) && $originalFormat ) {
						$videoURL  = self::path2url( $videoPath );
						$videoType = $originalFormat['type'];
						$width     = $vWidth;
						$height    = $vHeight;
					}

					if ( ! ( $videoURL ?? '' ) && is_array( $videoAlts ) ) {
						if ( array_key_exists( 'mobile', $videoAlts ) ) {
							if ( $alt = $videoAlts['mobile'] ) {
								if ( file_exists( $alt['file'] ) ) {
									if ( filesize( $alt['file'] ) > 0 ) {
										$videoURL  = self::path2url( $alt['file'] );
										$videoType = $alt['type'];
										$width     = $alt['width'];
										$height    = $alt['height'];

									} else {
										$mobileError = 'Mobile adaptive format file is empty for this video: ' . $alt['file'];
									}
								} else {
									$mobileError = 'Mobile adaptive format file missing for this video: ' . $alt['file'];
								}
							} else {
								$mobileError = 'Mobile adaptive format missing for this video!';
							}
						} else {
							$mobileError = 'Mobile adaptive format key missing for this video and configured for playback.';
						}
					}

					// "Yes" uses an HTML5-compatible original when the mobile conversion is unavailable.
					if ( ! ( $videoURL ?? '' ) && ! empty( $options['originalBackup'] ) && $originalFormat ) {
						$videoURL  = self::path2url( $videoPath );
						$videoType = $originalFormat['type'];
						$width     = $vWidth;
						$height    = $vHeight;
					}

					if ( $videoURL ?? '' ) {
						$originalPlayback = $originalFormat && $videoURL === self::path2url( $videoPath );
						$playerHTML       = do_shortcode( '[videowhisper_player_html source="' . $videoURL . '" source_type="' . $videoType . '" poster="' . $imageURL . '" width="' . $vWidth . '" height="' . $vHeight . '" id="' . $video_id . '"]' );

						if ( $originalPlayback && 'webm' === $originalFormat['extension'] ) {
							$htmlCode .= self::originalWebmPlayer( $playerHTML );
						} else {
							$htmlCode .= $playerHTML;
						}
					} else {
						$htmlCode .= esc_html__( 'No HTML5-compatible video is currently available for this video. Conversion processing takes some time.', 'video-share-vod' );
						if ( $mobileError ) {
							$htmlCode .= ' ' . esc_html( $mobileError );
						}
						self::convertProcessQueue();
					}

					break;

				case 'html5-hls':
					// use conversion

					$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
					if ( $videoAdaptive ) {
						$videoAlts = $videoAdaptive;
					} else {
						$videoAlts = array();
					}

					foreach ( array( 'high', 'mobile' ) as $frm ) {
						if ( is_array( $videoAlts ) ) {
							if ( array_key_exists( $frm, $videoAlts ) ) {
								if ( $alt = $videoAlts[ $frm ] ) {
									if ( file_exists( $alt['file'] ) ) {
										$stream    = self::path2stream( $alt['file'] );
										$videoType = $alt['type'];
										$width     = $alt['width'];
										$height    = $alt['height'];
										break;

									}
								}
							}
						}
					}

					if ( ! $stream ) {
						$htmlCode .= 'HLS: Mobile adaptive format missing for this video!';
					}

					if ( $stream ) {
						$stream = 'mp4:' . $stream;

						if ( $options['hlsServer'] ) {
							// hls
							$streamURL2   = $options['hlsServer'] . '_definst_/' . $stream . '/playlist.m3u8';
							$source_type2 = 'application/x-mpegURL';

							// mpeg
							$streamURL3   = $options['hlsServer'] . '_definst_/' . $stream . '/manifest.mpd';
							$source_type3 = 'application/dash+xml';
						} $htmlCode .= 'HLS: No HLS server configured!';

						// use static .ts segments if available
						if ( $options['convertHLS'] ) {
							$source      = $videoURLmbr = site_url() . '/mbr/hls/' . $video_id . '.m3u8';
							$source_type = $source_alt_type = 'application/x-mpegURL';
						} else {
							$source      = $streamURL2;
							$source_type = $source_type2;
						}

						$htmlCode .= do_shortcode( '[videowhisper_player_html source_alt="' . $videoURLmbr . '" source_alt_type="' . $source_alt_type . '" source="' . $source . '" source_type="' . $source_type . '" source2="' . $streamURL2 . '" source_type2="' . $source_type2 . '" source3="' . $streamURL3 . '" source_type3="' . $source_type3 . '"  poster="' . $imageURL . '" width="' . $vWidth . '" height="' . $vHeight . '" id="' . $video_id . '"]' );

					} else {
						$htmlCode .= 'HLS: Stream not found!';
					}

					break;

				default:
					$htmlCode .= 'Player not found:' . $player;

			}

				return apply_filters( 'videowhisper_vod_player_markup_v1', $htmlCode . self::poweredBy(), $video_id, $player, $options );
		}


		/**
		 * Get the HTML5 MIME type for an original video format allowed as playback backup.
		 *
		 * Browser support ultimately depends on the codecs in the file, not only its extension.
		 * Keeping this list here makes the player agree with the Convert settings description.
		 *
		 * @param string $videoPath Original video server path.
		 * @return array|false Extension and MIME type, or false for unsupported formats.
		 */
		static function originalVideoFormat( $videoPath ) {
			$extension = strtolower( pathinfo( (string) $videoPath, PATHINFO_EXTENSION ) );
			$mimeTypes = array(
				'mp4'  => 'video/mp4',
				'm4v'  => 'video/mp4',
				'webm' => 'video/webm',
				'ogv'  => 'video/ogg',
				'ogg'  => 'video/ogg',
			);

			if ( ! isset( $mimeTypes[ $extension ] ) ) {
				return false;
			}

			return array(
				'extension' => $extension,
				'type'      => $mimeTypes[ $extension ],
			);
		}

		/**
		 * Add a browser-specific WebM notice without guessing support from the request user agent.
		 *
		 * @param string $playerHTML Rendered player markup.
		 * @return string Player markup and a hidden notice shown only when the current browser rejects WebM.
		 */
		static function originalWebmPlayer( $playerHTML ) {
			static $instance = 0;
			$instance++;

			$playerID = 'vwvs-original-webm-player-' . $instance;
			$noticeID = 'vwvs-original-webm-notice-' . $instance;

			$unsupportedMessage = esc_html__( 'This browser does not report support for the original WebM video. Try a current Chrome, Firefox, or Edge browser. Full WebM support on iPhone and iPad requires iOS/iPadOS 17.4 or later. An H.264/AAC MP4 conversion provides the broadest playback compatibility.', 'video-share-vod' );
			$errorMessage       = esc_html__( 'This browser could not play the original WebM video. Its audio/video codecs or browser version may be unsupported. Try a current browser or use the MP4 conversion when it is ready.', 'video-share-vod' );

			$html  = '<div id="' . esc_attr( $playerID ) . '">' . $playerHTML . '</div>';
			$html .= '<p id="' . esc_attr( $noticeID ) . '" class="vwvs-original-webm-notice" role="status" hidden data-unsupported-message="' . esc_attr( $unsupportedMessage ) . '" data-error-message="' . esc_attr( $errorMessage ) . '"></p>';
			$html .= '<script>(function(){var container=document.getElementById(' . wp_json_encode( $playerID ) . '),notice=document.getElementById(' . wp_json_encode( $noticeID ) . ');if(!container||!notice){return;}var video=container.querySelector("video");if(!video){return;}var show=function(attribute){notice.textContent=notice.getAttribute(attribute);notice.hidden=false;};if(!video.canPlayType||!video.canPlayType("video/webm")){show("data-unsupported-message");return;}if(video.error){show("data-error-message");return;}video.addEventListener("error",function(){show("data-error-message");});}());</script>';

			return $html;
		}


		static function shortcode_embed_code( $atts ) {
			$options = get_option( 'VWvideoShareOptions' );

			$atts = shortcode_atts(
				array(
					'poster'      => '',
					'width'       => $options['thumbWidth'],
					'height'      => $options['thumbHeight'],
					'poster'      => $options['thumbHeight'],
					'source'      => '',
					'source_type' => '',
					'id'          => '0',
					'fallback'    => 'You must have a HTML5 capable browser to watch this video. Read more about video sharing solutions and players on <a href="https://videosharevod.com/">Video Share VOD</a> website.',
				),
				$atts,
				'videowhisper_embed_code'
			);

			$atts = array_map( 'esc_attr', $atts );
			$atts['fallback'] = wp_kses_post( $atts['fallback'] );

			$player = $options['embed_player'];
			if ( ! $player ) {
				$player = 'native';
			}

			switch ( $player ) {
				case 'native':
					if ( $atts['poster'] ) {
						$posterProp = ' poster="' . esc_attr( $atts['poster'] ) . '"';
					} else {
						$posterProp = '';
					}

					$embedCode .= "\r\n" . '<video width="' . esc_attr( $atts['width'] ) . '" height="' . esc_attr( $atts['height'] ) . '"  preload="metadata" autobuffer controls="controls"' . $posterProp . '>';
					$embedCode .= "\r\n" . ' <source src="' . esc_attr( $atts['source'] ) . '" type="' . esc_attr( $atts['source_type'] ) . '">';
					$embedCode .= "\r\n" . '</video>';
					$embedCode .= "\r\n" . "\r\n" . '<br><a href="' . esc_url( $atts['source'] ) . '">' . esc_html__( 'Download Video File', 'video-share-vod' ) . '</a> (' . esc_html__( 'right click and Save As..', 'video-share-vod' ) . ')';
					break;
			}

			return self::embedCode( $embedCode, esc_html__( 'Embed Video HTML Code', 'video-share-vod' ), esc_html__( 'Copy and Paste to your Page', 'video-share-vod' ) );
		}


		static function videowhisper_player_html( $atts ) {
			// html5 video player
			$options = get_option( 'VWvideoShareOptions' );

			$atts = shortcode_atts(
				array(
					'poster'           => '',
					'width'            => $options['thumbWidth'],
					'height'           => $options['thumbHeight'],
					'source_alt'       => '',
					'source'           => '',
					'source_type'      => '',
					'source2'          => '',
					'source_type2'     => '',
					'source3'          => '',
					'source_type3'     => '',
					'source_alt_type'  => '',
					'player'           => '',
					'id'               => '0',
					'fallback_enabled' => '1',
					'fallback'         => 'You must have a HTML5 capable browser to watch this video. Read more about video sharing solutions and players on <a href="https://videosharevod.com/">Video Share VOD Script</a> website.',
				),
				$atts,
				'videowhisper_player_html'
			);

			// Keep data unescaped until its final HTML or JavaScript context.
			$atts = array_map( static function ( $value ) { return is_scalar( $value ) ? (string) $value : ''; }, $atts );
			$atts['fallback'] = wp_kses_post( $atts['fallback'] );

			// vertical video: height > width → constrain by height, not width
			$isVertical = intval( $atts['height'] ) > intval( $atts['width'] ) && intval( $atts['width'] ) > 0;

			if ( ! $atts['player'] ) {
				$player = $options['html5_player'];
			} else {
				$player = $atts['player'];
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This optional debug selector only changes the rendered player for the current request.
			if ( ! empty( $_GET['player_html'] ) && is_string( $_GET['player_html'] ) && $options['allowDebug'] ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This read-only debug value is sanitized before rendering.
				$player = sanitize_file_name( wp_unslash( $_GET['player_html'] ) );
			}

			if ( ! $player ) {
				$player = 'video-js';
			}

			$htmlCode = '<!-- videowhisper_player_html: ' . esc_html( $player ) . ' -->';

			switch ( $player ) {
				case 'native':
					if ( $atts['poster'] ) {
						$posterProp = ' poster="' . esc_url( $atts['poster'] ) . '"';
					} else {
						$posterProp = '';
					}

					$videoStyle = $isVertical ? ' style="width:100%;height:auto;"' : '';
					$htmlCode .= '<video' . $videoStyle . ' width="' . esc_attr( $atts['width'] ) . '" height="' .esc_attr(  $atts['height'] ) . '"  preload="metadata" autobuffer controls="controls"' . $posterProp . '>';

					$htmlCode .= ' <source src="' . esc_url( $atts['source'] ) . '" type="' . esc_attr( $atts['source_type'] ) . '">';

					if ( $atts['source2'] ) {
						$htmlCode .= ' <source src="' . esc_url( $atts['source2'] ) . '" type="' . esc_attr( $atts['source_type2'] ) . '">';
					}
					if ( $atts['source3'] ) {
						$htmlCode .= ' <source src="' . esc_url( $atts['source3'] ). '" type="' . esc_attr( $atts['source_type3'] ) . '">';
					}

					if ( $atts['fallback_enabled'] ) {
						$htmlCode .= ' <div class="fallback"> <p>' . $atts['fallback'] . '</p></div> </video>';
					}

					break;

				case 'WordPress':
					$htmlCode .= do_shortcode( '[video src="' . esc_url( $atts['source'] ) . '" poster="' . esc_url( $atts['poster'] ) . '" width="' . esc_attr( $atts['width'] ) . '" height="' . esc_attr( $atts['height'] ) . '"]' );
					break;

				case 'video-js':
						wp_enqueue_script( 'video-js', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video.min.js', array(), '8.23.7', true );
						wp_enqueue_style( 'video-js', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video-js.min.css', array(), '8.23.7' );

					// wp_enqueue_script('video-js-quality', plugin_dir_url(__FILE__) .'video-js/quality/videojs-contrib-quality-levels.min.js', array( 'video-js') );

					$vast = self::adVAST( absint( $atts['id'] ) );

					$id = 'vwVid' . preg_replace( '/[^A-Za-z0-9_]/', '', $atts['id'] );
					$id_json = wp_json_encode( $id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
					$vast_json = wp_json_encode( is_string( $vast ) ? esc_url_raw( $vast, array( 'http', 'https' ) ) : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

					$videojsCalls  = '';

					$videojsCSS = 1;

					// source alternatives (mbr)
					if ( $atts['source_alt'] ) {
						$videojsCSS = 0;

						$videojsCalls .= 'player.controlBar.show();';

						$atts['source']      = $atts['source_alt'];
						$atts['source_type'] = $atts['source_alt_type'];
					}

					$htmlCode .= '<script>					
					jQuery(document).ready(function(){
					var player = videojs(' . $id_json . ', {"fluid": true});
					
					player.on("play", function() { this.bigPlayButton.hide(); } );
					
					player.on("pause", function() {
					this.bigPlayButton.show();
					player.on("play", function() { this.bigPlayButton.hide(); } );
					});

					';


					if ( $vast ) {

							wp_enqueue_script( 'video-js-ads', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/ads/videojs-contrib-ads.min.js', array( 'video-js' ), '7.5.2', true );
							wp_enqueue_style( 'video-js-ads', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/ads/videojs-contrib-ads.css', array(), '7.5.2' );

						if ( $options['vastLib'] == 'vast' ) {
								wp_enqueue_script( 'video-js-vastclient', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/ads/vast-client.min.js', array( 'video-js' ), '2.2.3', true );

								wp_enqueue_script( 'video-js3', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/3/videojs.vast.js', array( 'video-js', 'video-js-vastclient', 'video-js-ads' ), '0.4.0', true );
								wp_enqueue_style( 'video-js3', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/3/videojs.vast.css', array(), '0.4.0' );

							$videojsCalls .= 'player.ads();';
							$videojsCalls .= 'player.vast({ url: ' . $vast_json . ' });';
						} else {

								wp_enqueue_script( 'ima3', 'https://imasdk.googleapis.com/js/sdkloader/ima3.js', array(), '3.1.6', true ); // Google requires its SDK to load from a Google domain.
								wp_enqueue_script( 'video-js-ima', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/ads/videojs.ima.min.js', array( 'video-js', 'ima3' ), '1.11.0', true );
								wp_enqueue_style( 'video-js-ima', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/ads/videojs.ima.css', array(), '1.11.0' );

							$videojsCalls .= 'player.ima({ id: ' . $id_json . ', adTagUrl: ' . $vast_json . ' });';
							$videojsCalls .= 'player.ima.requestAds();';
						}
					}

					$htmlCode .= $videojsCalls;

					$htmlCode .= '});</script>';

					if ( $atts['poster'] ) {
						$posterProp = ' poster="' . esc_url( $atts['poster'] ) . '"';
					} else {
						$posterProp = '';
					}

					$htmlCode .= ' <video id="' . esc_attr( $id ) . '" class="video-js vjs-big-play-centered" controls preload="metadata" width="' . esc_attr( $atts['width'] ) . '" height="' . esc_attr( $atts['height'] ) . '"' . $posterProp . '>';

					$htmlCode .= "\r\n" . ' <source src="' . esc_url( $atts['source'] ) . '" type="' . esc_attr( $atts['source_type'] ) . '">';

					if ( $atts['source2'] ) {
						$htmlCode .= "\r\n" . ' <source src="' . esc_url( $atts['source2'] ) . '" type="' . esc_attr( $atts['source_type2'] ) . '">';
					}
					if ( $atts['source3'] ) {
						$htmlCode .= "\r\n" . ' <source src="' . esc_url( $atts['source3'] ) . '" type="' . esc_attr( $atts['source_type3'] ) . '">';
					}

					if ( $atts['fallback_enabled'] ) {
						$htmlCode .= ' <div class="fallback"> <p>' . $atts['fallback'] . '</p></div>';
					}
					$htmlCode .= ' </video>';

					break;

				default:
					$htmlCode .= 'videowhisper_player_html: Player not found:' . esc_html( $player );
			}

				if ( !$options['enable_exec'] ) $htmlCode .= '<div class="ui segment inverted">Warning: Server Command Execution is disabled from plugin settings and FFmpeg can NOT run for conversions. Converting videos requires <a href="https://videosharevod.com/hosting/">web hosting with FFmpeg support</a>.</div>';

				// Wrap vertical videos in a height-constrained container
				if ( $isVertical && intval( $atts['width'] ) > 0 ) {
					$vRatio = number_format( intval( $atts['width'] ) / intval( $atts['height'] ), 4 );
					$htmlCode = '<div class="vw-vertical-player" style="width:min(100%,calc(85vh*' . $vRatio . '));max-height:85vh;margin:0 auto;">' . $htmlCode . '</div>';
				}

			return $htmlCode;
		}

				// get video path
				static function videoPath( $video_id, $type = 'auto' ) {

					$options = get_option( 'VWvideoShareOptions' );
		
					if ( $type == 'auto' ) {
							$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
							$isMobile = (bool) preg_match( '#\b(ip(hone|od|ad)|android|opera m(ob|in)i|windows (phone|ce)|blackberry|tablet|s(ymbian|eries60|amsung)|p(laybook|alm|rofile/midp|laystation portable)|nokia|fennec|htc[\-_]|mobile|up\.browser|[1-4][0-9]{2}x[1-4][0-9]{2})\b#i', $user_agent );
		
						if ( $isMobile ) {
							$type = 'html5-mobile';
						} else {
							$type = 'html5';
						}
					}
		
					$videoPath = get_post_meta( $video_id, 'video-source-file', true );
					$ext       = pathinfo( $videoPath, PATHINFO_EXTENSION );
		
					switch ( $type ) {
						case 'html5':
							// use conversion - high first
							$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
							if ( $videoAdaptive ) {
								$videoAlts = $videoAdaptive;
							} else {
								$videoAlts = array();
							}

							$html5Exts = array( 'mp4', 'm4v', 'webm', 'ogv' );

							// if original is preferred, use it first (before any conversion)
							if ( $options['originalBackup'] == 2 ) {
								if ( in_array( strtolower( $ext ), $html5Exts ) ) {
									return $videoPath;
								}
							}

							foreach ( array( 'high', 'mobile' ) as $frm ) {
								if ( is_array( $videoAlts ) ) {
									if ( array_key_exists( $frm, $videoAlts ) ) {
										if ( $alt = $videoAlts[ $frm ] ) {
											if ( file_exists( $alt['file'] ) ) {
												return $alt['file'];

											}
										}
									}
								}
							}

							// fallback to original if in HTML5 format and original playback is allowed
							if ( $options['originalBackup'] ) {
								if ( in_array( strtolower( $ext ), $html5Exts ) ) {
									return $videoPath;
								}
							}

							break;

						case 'html5-mobile':
							// use conversion - mobile first
							$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
							if ( $videoAdaptive ) {
								$videoAlts = $videoAdaptive;
							} else {
								$videoAlts = array();
							}

							$html5Exts = array( 'mp4', 'm4v', 'webm', 'ogv' );

							// if original is preferred, use it first (before any conversion)
							if ( $options['originalBackup'] == 2 ) {
								if ( in_array( strtolower( $ext ), $html5Exts ) ) {
									return $videoPath;
								}
							}

							foreach ( array( 'mobile', 'high' ) as $frm ) {
								if ( is_array( $videoAlts ) ) {
									if ( array_key_exists( $frm, $videoAlts ) ) {
										if ( $alt = $videoAlts[ $frm ] ) {
											if ( file_exists( $alt['file'] ) ) {
												return $alt['file'];

											}
										}
									}
								}
							}

							// fallback to original if in HTML5 format and original playback is allowed
							if ( $options['originalBackup'] ) {
								if ( in_array( strtolower( $ext ), $html5Exts ) ) {
									return $videoPath;
								}
							}

							break;
					}
		
					return 'Missing-videoPath-' . $video_id;
				}
		
		
				// embed a video from another site
				static function videowhisper_embed( $atts ) {
					$atts = shortcode_atts(
						array(
							'provider' => 'youtube',
							'width'    => '640',
							'height '  => '390',
							'videoId'  => 'oifAEZJYKvI',
						),
						$atts,
						'videowhisper_embed'
					);
					$atts = array_map( 'esc_attr', $atts );
		
					$width   = intval( $atts['width'] );
					$height  = intval( $atts['height'] );
					$videoId = sanitize_text_field( $atts['videoId'] );
		
					$htmlCode = '';
		
					switch ( $atts['provider'] ) {
						case 'youtube':
							// $htmlCode .= '<iframe id="player" type="text/html" width="'.$width.'" height="'.$height.'" src="https://www.youtube.com/embed/'.$videoId.'?enablejsapi=1&origin='. site_url() .'" frameborder="0"></iframe>';
		
							$htmlCode .= '<div id="player"></div>';
		
							// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
							$jsCode .= <<<EOT
			  var tag = document.createElement('script');
		
			  tag.src = "https://www.youtube.com/iframe_api";
			  var firstScriptTag = document.getElementsByTagName('script')[0];
			  firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
		
			  var player;
			  function onYouTubeIframeAPIReady() {
				player = new YT.Player('player', {
				  width: '$width',
				  height: '$height',
				  videoId: '$videoId',
				  events: {
					'onReady': onPlayerReady,
					'onStateChange': onPlayerStateChange
				  }
				});
			  }
		
			  function onPlayerReady(event) {
				//event.target.playVideo();
			  }
		
			  var done = false;
			  function onPlayerStateChange(event) {
				if (event.data == YT.PlayerState.PLAYING ) {
		
				}
			  }
		
		EOT;
		
							wp_add_inline_script( 'ytp-embed-js', $jsCode );
		
							break;
					}
		
					return $htmlCode;
				}


		static function videowhisper_postvideo_assign( $atts ) {
			$atts = shortcode_atts(
				array(
					'post_id'   => '',
					'meta'      => 'video_teaser',
					'content'   => 'id', // id / video_path / preview_path
					'show'      => '1',
					'showWidth' => '320',
					'user_id' => '', //include videos of this user
				),
				$atts,
				'videowhisper_postvideo_assign'
			);
			$atts = array_map( 'esc_attr', $atts );

			$postID = (int) $atts['post_id'];
			$meta   = sanitize_file_name( $atts['meta'] );
			$show   = (int) $atts['show'];

			if ( ! $postID ) {
				return 'No postID was specified, to assign post associated videos.';
			}
			if ( ! is_user_logged_in() ) {
				return 'Login required to assign post associated video.';
			}

			$htmlCode = '';
			$current_user = wp_get_current_user();

			$options = get_option( 'VWvideoShareOptions' );

			if ( isset( $_GET['assignVideo'], $_POST['select'], $_POST['_wpnonce'] ) && $meta === sanitize_key( wp_unslash( $_GET['assignVideo'] ) ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'vwvs_assign_video_' . $postID . '_' . $meta ) ) {
				$value = isset( $_POST[ $meta ] ) ? sanitize_text_field( wp_unslash( $_POST[ $meta ] ) ) : '';
				update_post_meta( $postID, $meta, $value );
				$htmlCode .= '<p>Updated...</p>';
			}

			$currentValue = get_post_meta( $postID, $meta, true );

			// query
			$args = array(
				'post_type' => $options['custom_post'],
				'author'    => $current_user->ID,
				'orderby'   => 'post_date',
				'numberposts' => -1,
				'order'     => 'DESC',
			);
			
			if ($atts['user_id']) 
			{
				$args['author__in'] = [ $current_user->ID, intval($atts['user_id']) ];
				unset($args['author']);
			}
			
			$quickCode = '';

			$postslist = get_posts( $args );
			if ( count( $postslist ) > 0 ) {
				$quickCode .= '<SELECT class="ui dropdown v-select" id="' . esc_attr( $meta ) . '" name="' . esc_attr( $meta ) . '">';
				$quickCode .= '<option value="" ' . ( ! $currentValue ? 'selected' : '' ) . '> - </option>';

				foreach ( $postslist as $item ) {
					$video_id = $item->ID;
					$value    = '';

					switch ( $atts['content'] ) {
						case 'id':
							$value = $video_id;
							break;

						case 'video_path':
							// retrieve video stream
							$streamPath = '';
							$videoPath  = get_post_meta( $video_id, 'video-source-file', true );
							$ext        = pathinfo( $videoPath, PATHINFO_EXTENSION );

							// use conversion if available
							$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
							if ( $videoAdaptive ) {
								$videoAlts = $videoAdaptive;
							} else {
								$videoAlts = array();
							}

							foreach ( array( 'high', 'mobile' ) as $frm ) {
								if ( is_array( $videoAlts ) ) {
									if ( array_key_exists( $frm, $videoAlts ) ) {
										if ( $alt = $videoAlts[ $frm ] ) {
											if ( file_exists( $alt['file'] ) ) {
												$ext        = pathinfo( $alt['file'], PATHINFO_EXTENSION );
												$streamPath = VWliveWebcams::path2stream( $alt['file'] );
												break;
											}
										}
									}
								}
							};

								// user original
							if ( ! $streamPath ) {
								if ( in_array( $ext, array( 'flv', 'mp4', 'm4v' ) ) ) {
									// use source if compatible
									$streamPath = VWliveWebcams::path2stream( $videoPath );
								}
							}

								$value = $streamPath;
							break;

						case 'preview_path':
							$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
							if ( $videoAdaptive ) {
								$videoAlts = $videoAdaptive;
							} else {
								$videoAlts = array();
							}

							if ( is_array( $videoAlts ) ) {
								if ( array_key_exists( 'preview', $videoAlts ) ) {
									$alt = $videoAlts['preview'];
								}
							}

							if ( $alt ) {
								if ( $alt['file'] ) {
									if ( file_exists( $alt['file'] ) ) {
										$streamPath = VWliveWebcams::path2stream( $alt['file'] );
									}
								}
							}
									$value = $streamPath;

							break;
					}

					if ( $value ) {
						$quickCode .= '<option value="' . esc_attr( $value ) . '" ' . ( $currentValue == $value ? 'selected' : '' ) . '>' . ( $atts['user_id'] && $item->post_author == $current_user->ID ? '* ' : '') . esc_html( $item->post_title ) . '</option>';
					}

					if ( $currentValue == $value ) {
						$showID = $video_id;
					}
				}
				$quickCode .= '</SELECT>';
			} else {
				$quickCode = 'No videos found! Please add some videos first.';
			}

			$action = add_query_arg(
				array(
					'assignVideo' => $meta,
					'postID'      => $postID,
				),
				self::getCurrentURLfull()
			);

			$htmlCode = '';

			$htmlCode .= '<form method="post" action="' . esc_url( $action ) . '" name="adminForm" class="w-actionbox">';
			$htmlCode .= '<div class="field"><label>Select Video</label> ' . $quickCode . ' <input type="hidden" name="_wpnonce" value="';
			$htmlCode .= esc_attr( wp_create_nonce( 'vwvs_assign_video_' . $postID . '_' . $meta ) );
			$htmlCode .= '" /> <input class="ui button" type="submit" name="select" id="select" value="Select" /></div></form>';

			if ( $show ) {
				if ( $showID ?? false ) {
					$htmlCode .= '<br style="clear:both"><div style="max-width:320px">' . do_shortcode( '[videowhisper_player video="' . $showID . '" player="" width="' . $atts['showWidth'] . '"]' ) . '</div>';
				}
			}

			$htmlCode .= '<!--videowhisper_postvideo_assign:end-->';

			return $htmlCode;

		}


		static function videowhisper_postvideos( $atts ) {

			$options = get_option( 'VWvideoShareOptions' );

			$atts = shortcode_atts(
				array(
					'post'   => '',
					'path'   => '',
					'prefix' => '_channel_',
				),
				$atts,
				'videowhisper_postvideos'
			);
			$atts = array_map( 'esc_attr', $atts );

			if ( ! $atts['post'] ) {
				return 'No post id was specified, to manage post associated videos.';
			}

			$htmlCode = '';

			$path = $atts['path'];
			if ( ! $path ) {
				$path = $options['vwls_archive_path'];
			}

			$channel = get_post( intval( $atts['post'] ) );
			$playlist_slug = sanitize_title( $channel->post_name );
			$playlist_taxonomy = sanitize_key( $options['custom_taxonomy'] ?? 'playlist' );
			$manage_url = remove_query_arg( array( 'playlist_upload', 'playlist_import', 'playlist_assign', 'assign_name' ), self::getCurrentURLfull() );
			$upload_link = add_query_arg( array( 'playlist_upload' => $playlist_slug ), $manage_url );
			$import_link = add_query_arg( array( 'playlist_import' => $playlist_slug ), $manage_url );
			$assign_link = add_query_arg( array( 'playlist_assign' => $playlist_slug ), $manage_url );
			$playlist_term = get_term_by( 'slug', $playlist_slug, $playlist_taxonomy );
			$playlist_count = ( $playlist_term && ! is_wp_error( $playlist_term ) ) ? intval( $playlist_term->count ) : 0;
			$archive_count = self::importFilesCount( sanitize_file_name( $channel->post_title ), self::extensions_import(), $path );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- These read-only flags select which management form to render; each mutation verifies its own nonce.
			$is_upload_mode = ! empty( $_REQUEST['playlist_upload'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- These read-only flags select which management form to render; each mutation verifies its own nonce.
			$is_import_mode = ! empty( $_REQUEST['playlist_import'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- These read-only flags select which management form to render; each mutation verifies its own nonce.
			$is_assign_mode = ! empty( $_REQUEST['playlist_assign'] );
			$mode_content = '';
			if ( $is_upload_mode || $is_import_mode || $is_assign_mode ) {
				$mode_content = do_shortcode( '[videowhisper_postvideos_process post="' . intval( $channel->ID ) . '" post_type="' . esc_attr( get_post_type( $channel ) ) . '" prefix="' . esc_attr( $atts['prefix'] ) . '"]' );
			}

			$htmlCode .= '<style>
			.vwvs-manage-videos .vwvs-summary-label {
				display: inline-flex;
				align-items: center;
				gap: 0.35rem;
				margin: 0 0.5rem 0.5rem 0;
			}
			.vwvs-manage-videos .vwvs-action-cards .card {
				box-shadow: none;
				border: 1px solid rgba(34, 36, 38, 0.12);
			}
			.vwvs-manage-videos .vwvs-action-cards .description {
				min-height: 4.5em;
			}
			.vwvs-assign-results .item {
				padding-top: 1rem;
				padding-bottom: 1rem;
			}
			.vwvs-assign-results .header {
				margin-bottom: 0.35rem;
			}
			.vwvs-assign-results .meta span {
				margin-right: 0.75rem;
			}
			</style>';

			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment vwvs-manage-videos">';
			$close_url = remove_query_arg( array( 'manageVideos', 'playlist_upload', 'playlist_import', 'playlist_assign', 'assign_name' ), self::getCurrentURLfull() );
			$htmlCode .= '<a class="ui small basic right floated button" href="' . esc_url( $close_url ) . '" title="' . esc_attr__( 'Close', 'video-share-vod' ) . '"><i class="times icon"></i>' . esc_html__( 'Close', 'video-share-vod' ) . '</a>';
			$htmlCode .= '<div class="ui stackable middle aligned grid">';
			$htmlCode .= '<div class="ten wide column"><h3 class="ui header">' . esc_html__( 'Manage Channel Videos', 'video-share-vod' ) . '<div class="sub header">' . esc_html( $channel->post_title ) . '</div></h3></div>';
			$htmlCode .= '<div class="six wide right aligned column">';
				/* translators: %d: number of videos in the channel. */
				$htmlCode .= '<span class="ui small label vwvs-summary-label"><i class="video icon"></i>' . sprintf( esc_html__( '%d in this channel', 'video-share-vod' ), $playlist_count ) . '</span>';
				/* translators: %d: number of archived video files. */
				$htmlCode .= '<span class="ui small label vwvs-summary-label"><i class="folder open icon"></i>' . sprintf( esc_html__( '%d archived files', 'video-share-vod' ), $archive_count ) . '</span>';
			$htmlCode .= '</div></div>';

			if ( $is_upload_mode || $is_import_mode || $is_assign_mode ) {
				$done_label = esc_html__( 'Back to Channel Videos', 'video-share-vod' );
				$htmlCode .= '<div class="ui info message"><div class="header">' . esc_html__( 'Choose how to add videos', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Upload creates new video posts from files on your computer. Import creates new video posts from archived server files. Assign reuses existing site videos and can move them from another channel into this one.', 'video-share-vod' ) . '</p></div>';
				$htmlCode .= '<div class="ui small basic buttons">';
				$htmlCode .= '<a class="ui ' . ( $is_upload_mode ? 'primary ' : '' ) . 'button" href="' . esc_url( $upload_link ) . '"><i class="upload icon"></i>' . esc_html__( 'Upload', 'video-share-vod' ) . '</a>';
				$htmlCode .= '<a class="ui ' . ( $is_import_mode ? 'primary ' : '' ) . 'button" href="' . esc_url( $import_link ) . '"><i class="download icon"></i>' . esc_html__( 'Import', 'video-share-vod' ) . '</a>';
				$htmlCode .= '<a class="ui ' . ( $is_assign_mode ? 'primary ' : '' ) . 'button" href="' . esc_url( $assign_link ) . '"><i class="linkify icon"></i>' . esc_html__( 'Assign', 'video-share-vod' ) . '</a>';
				$htmlCode .= '<a class="ui button" href="' . esc_url( $manage_url ) . '"><i class="arrow left icon"></i>' . esc_html( $done_label ) . '</a>';
				$htmlCode .= '</div>';
			} else {
				$htmlCode .= '<div class="ui three stackable cards vwvs-action-cards">';
				$htmlCode .= '<div class="card"><div class="content"><div class="header"><i class="upload icon"></i>' . esc_html__( 'Upload New Videos', 'video-share-vod' ) . '</div><div class="description">' . esc_html__( 'Add one or more files from your computer. Playlist, tags and description are applied to every uploaded file in this batch.', 'video-share-vod' ) . '</div></div><div class="extra content"><a class="ui primary button" href="' . esc_url( $upload_link ) . '">' . esc_html__( 'Upload', 'video-share-vod' ) . '</a></div></div>';
				$htmlCode .= '<div class="card"><div class="content"><div class="header"><i class="download icon"></i>' . esc_html__( 'Import Archived Files', 'video-share-vod' ) . '</div><div class="description">' . esc_html__( 'Create channel videos from files that already exist on the server archive path for this channel.', 'video-share-vod' ) . '</div></div><div class="extra content"><a class="ui button" href="' . esc_url( $import_link ) . '">' . esc_html__( 'Import', 'video-share-vod' ) . '</a></div></div>';
				$htmlCode .= '<div class="card"><div class="content"><div class="header"><i class="linkify icon"></i>' . esc_html__( 'Assign Existing Videos', 'video-share-vod' ) . '</div><div class="description">' . esc_html__( 'Reuse videos that already exist on the site. You can either add this channel playlist or move a video here from another channel.', 'video-share-vod' ) . '</div></div><div class="extra content"><a class="ui button" href="' . esc_url( $assign_link ) . '">' . esc_html__( 'Assign', 'video-share-vod' ) . '</a></div></div>';
				$htmlCode .= '</div>';
			}

			if ( $mode_content ) {
				$htmlCode .= '<div class="ui segment" style="margin-top:1rem">' . $mode_content . '</div>';
			}

			$htmlCode .= '</div>';

			if ( ! $is_upload_mode && ! $is_import_mode && ! $is_assign_mode ) {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment"><h4 class="ui header">' . esc_html( $channel->post_name ) . ' - ' . esc_html__( 'Videos', 'video-share-vod' ) . '</h4>';

				$htmlCode .= do_shortcode( '[videowhisper_videos menu="0" perpage="4" playlist="' . esc_attr( $channel->post_name ) . '"]' );
				$htmlCode .= '</div>';
			}

			return $htmlCode;
		}


		static function videowhisper_postvideos_process( $atts ) {

			$atts = shortcode_atts(
				array(
					'post'      => '',
					'post_type' => '',
					'path'      => '',
					'prefix'    => '_channel_',
				),
				$atts,
				'videowhisper_postvideos_process'
			);
			$atts = array_map( 'esc_attr', $atts );

			$options = get_option( 'VWvideoShareOptions' );

			$path = $atts['path'];
			if ( ! $path ) {
				$path = $options['vwls_archive_path'];
			}

			self::importFilesClean();

			$htmlCode = '';
			$playlist_taxonomy = sanitize_key( $options['custom_taxonomy'] ?? 'playlist' );
			$manage_url = remove_query_arg( array( 'playlist_upload', 'playlist_import', 'playlist_assign', 'assign_name' ), self::getCurrentURLfull() );
			$current_page_url = self::getCurrentURL();
			$manage_videos_id = 0;
			if ( isset( $_REQUEST['manageVideos'] ) ) {
				$manage_videos_id = absint( wp_unslash( $_REQUEST['manageVideos'] ) );
			}

			if ( $channel_upload = esc_attr( sanitize_file_name( wp_unslash( $_REQUEST['playlist_upload'] ?? '' ) ) ) ) {
				$htmlCode .= do_shortcode( '[videowhisper_upload playlist="' . esc_attr( $channel_upload ) . '"]' );
			}

			if ( $channel_name = esc_attr( sanitize_file_name( wp_unslash( $_REQUEST['playlist_import'] ?? '' ) ) ) ) {

				$url = add_query_arg( array( 'playlist_import' => $channel_name ), $manage_url );

				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' form segment"><form id="videowhisperImport" name="videowhisperImport" action="' . esc_url( $url ) . '" method="post">';

				$htmlCode .= '<h3>Import ' . esc_html ( $channel_name  ). ' Videos to Playlist</h3>';
				$htmlCode .= '<div class="ui info message"><div class="header">' . esc_html__( 'Import archived videos into this channel', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Select files already stored on the server. Each selected file becomes a new video post assigned to this channel playlist.', 'video-share-vod' ) . '</p></div>';

				$prefix = $atts['prefix'];
				if ( $prefix == '_channel_' ) {
					$prefix = $channel_name;
				}

				$htmlCode .= self::importFilesSelect( $prefix, self::extensions_import(), $path );

				$htmlCode .= '<input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $channel_name ) . '">';

				// same category as post
				$category = 0;
				if ( $atts['post'] ) {
					$postID = $atts['post'];
				} else { // search by name
					global $wpdb;
					if ( $atts['post_type'] ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared lookup preserves support for arbitrary post types selected by the shortcode.
						$postID = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s LIMIT 1", $channel_name, sanitize_key( $atts['post_type'] ) ) );
					} else {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared lookup preserves legacy cross-post-type channel resolution.
						$postID = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s LIMIT 1", $channel_name ) );
					}
				}

				if ( $postID ) {
					$cats = wp_get_post_categories( $postID );
					if ( count( $cats ) ) {
						$category = array_pop( $cats );
					}
					if ( $category ) {
						$htmlCode .= '<input type="hidden" name="category" id="category" value="' . esc_attr( $category ) . '">';
					}
				}

				$htmlCode .= '<INPUT class="ui primary button" TYPE="submit" name="import" id="import" value="Import">';

				$htmlCode .= ' <INPUT class="ui button" TYPE="submit" name="delete" id="delete" value="Delete">';

				$htmlCode .= '</form></div>';
			}

			if ( $channel_assign = esc_attr( sanitize_file_name( wp_unslash( $_REQUEST['playlist_assign'] ?? '' ) ) ) ) {
				$current_user = wp_get_current_user();
				$assign_search = sanitize_text_field( wp_unslash( $_REQUEST['assign_name'] ?? '' ) );
				$assign_mode = sanitize_key( wp_unslash( $_POST['assign_mode'] ?? 'add' ) );
				if ( ! in_array( $assign_mode, array( 'move', 'add' ), true ) ) {
					$assign_mode = 'add';
				}

				$assign_url = $current_page_url;
				$post_assign_url = add_query_arg(
					array_filter( array(
						'manageVideos'    => $manage_videos_id ?: null,
						'playlist_assign' => $channel_assign,
					) ),
					$current_page_url
				);

				$postID = 0;
				$assign_post_type = $atts['post_type'];
				if ( $atts['post'] ) {
					$postID = intval( $atts['post'] );
					$assign_post_type = get_post_type( $postID );
				} else {
					global $wpdb;
					if ( $assign_post_type ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared lookup preserves support for arbitrary post types selected by the shortcode.
						$postID = intval( $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s LIMIT 1", $channel_assign, sanitize_key( $assign_post_type ) ) ) );
					} else {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared lookup preserves legacy cross-post-type channel resolution.
						$postID = intval( $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s LIMIT 1", $channel_assign ) ) );
					}
				}

				$channel_post = $postID ? get_post( $postID ) : null;
				if ( ! $assign_post_type && $channel_post ) {
					$assign_post_type = $channel_post->post_type;
				}

				$target_term = get_term_by( 'slug', $channel_assign, $playlist_taxonomy );
				if ( ! $target_term && $channel_post ) {
					$created_term = wp_insert_term(
						$channel_post->post_title,
						$playlist_taxonomy,
						array(
							'slug' => $channel_assign,
						)
					);
					if ( ! is_wp_error( $created_term ) ) {
						$target_term = get_term( $created_term['term_id'], $playlist_taxonomy );
					}
				}

				if ( isset( $_POST['assign_existing_videos'] ) && check_admin_referer( 'vwvs_assign_channel_' . $channel_assign ) ) {
					$selected_ids = array_map( 'intval', (array) ( $_POST['video_ids'] ?? array() ) );
					$updated = 0;
					$skipped = 0;
					$errors = array();

					if ( ! $target_term || is_wp_error( $target_term ) ) {
						$errors[] = esc_html__( 'The target playlist term could not be resolved for this channel.', 'video-share-vod' );
					} elseif ( empty( $selected_ids ) ) {
						$errors[] = esc_html__( 'Select at least one existing video to assign.', 'video-share-vod' );
					} else {
						foreach ( $selected_ids as $video_id ) {
							if ( ! current_user_can( 'edit_post', $video_id ) ) {
								$skipped++;
								continue;
							}

							$current_terms = wp_get_post_terms( $video_id, $playlist_taxonomy );
							if ( is_wp_error( $current_terms ) ) {
								/* translators: %d: video post ID. */
								$errors[] = sprintf( esc_html__( 'Could not read playlists for video #%d.', 'video-share-vod' ), $video_id );
								continue;
							}

							if ( 'move' === $assign_mode ) {
								$term_ids = array( intval( $target_term->term_id ) );
							} else {
								$term_ids = array();
								foreach ( $current_terms as $term ) {
									$term_ids[] = intval( $term->term_id );
								}

								$term_ids[] = intval( $target_term->term_id );
								$term_ids = array_values( array_unique( array_filter( $term_ids ) ) );
							}

							$result = wp_set_object_terms( $video_id, $term_ids, $playlist_taxonomy, false );
							if ( is_wp_error( $result ) ) {
								/* translators: %d: video post ID. */
								$errors[] = sprintf( esc_html__( 'Could not update playlists for video #%d.', 'video-share-vod' ), $video_id );
								continue;
							}

							$updated++;
						}
					}

					if ( $updated ) {
						/* translators: 1: number of assigned videos, 2: number skipped for permissions. */
						$htmlCode .= '<div class="ui positive message"><div class="header">' . esc_html__( 'Existing videos updated', 'video-share-vod' ) . '</div><p>' . sprintf( esc_html__( '%d video(s) were assigned to this channel.', 'video-share-vod' ), $updated ) . ( $skipped ? ' ' . sprintf( esc_html__( '%d skipped because of permissions.', 'video-share-vod' ), $skipped ) : '' ) . '</p></div>';
					}

					if ( ! empty( $errors ) ) {
						$htmlCode .= '<div class="ui negative message"><div class="header">' . esc_html__( 'Assignment issues', 'video-share-vod' ) . '</div><p>' . esc_html( implode( ' ', $errors ) ) . '</p></div>';
					}
				}

				// Handle GET remove-from-playlist action (nonce-protected link from the Playlists column X button).
				if (
					isset( $_GET['remove_video_id'], $_GET['remove_playlist_slug'], $_GET['_remove_nonce'] ) &&
					wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_remove_nonce'] ) ), 'vwvs_remove_playlist_' . absint( wp_unslash( $_GET['remove_video_id'] ) ) . '_' . sanitize_key( wp_unslash( $_GET['remove_playlist_slug'] ) ) )
				) {
				$rv_id   = absint( wp_unslash( $_GET['remove_video_id'] ) );
					$rv_slug = sanitize_key( wp_unslash( $_GET['remove_playlist_slug'] ) );
					if ( current_user_can( 'edit_post', $rv_id ) ) {
						$rv_terms = wp_get_post_terms( $rv_id, $playlist_taxonomy );
						if ( ! is_wp_error( $rv_terms ) ) {
							$new_ids = array();
							foreach ( $rv_terms as $t ) {
								if ( $t->slug !== $rv_slug ) {
									$new_ids[] = intval( $t->term_id );
								}
							}
							wp_set_object_terms( $rv_id, $new_ids, $playlist_taxonomy, false );
								/* translators: 1: video post ID, 2: playlist slug. */
								$htmlCode .= '<div class="ui positive message"><p>' . sprintf( esc_html__( 'Removed video #%1$d from playlist "%2$s".', 'video-share-vod' ), $rv_id, $rv_slug ) . '</p></div>';
						}
					} else {
						$htmlCode .= '<div class="ui negative message"><p>' . esc_html__( 'Permission denied.', 'video-share-vod' ) . '</p></div>';
					}
				}

				$query_args = array(
					'post_type'      => $options['custom_post'],
					'post_status'    => array( 'publish', 'pending', 'draft', 'future', 'private' ),
					'posts_per_page' => 24,
					'orderby'        => 'post_date',
					'order'          => 'DESC',
				);
				if ( $assign_search ) {
					$query_args['s'] = $assign_search;
				}
				// Always restrict to current user's own videos — users can only assign their own videos to channels.
				if ( ! current_user_can( 'edit_others_posts' ) ) {
					$query_args['author'] = intval( $current_user->ID );
				}

				$postslist = get_posts( $query_args );

				// Resolve default category name for display on videos with no category.
				$_default_cat_id   = intval( get_option( 'default_category' ) );
				$_default_cat_term = $_default_cat_id ? get_term( $_default_cat_id, 'category' ) : null;
				$_default_cat_name = ( $_default_cat_term && ! is_wp_error( $_default_cat_term ) ) ? $_default_cat_term->name : esc_html__( 'Uncategorized', 'video-share-vod' );

				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';
				$htmlCode .= '<h3 class="ui header">' . esc_html__( 'Assign Existing Videos', 'video-share-vod' ) . '</h3>';
				$htmlCode .= '<div class="ui info message"><div class="header">' . esc_html__( 'Reuse videos already on the site', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Search existing videos, select the ones you want, then either add this channel playlist or move those videos here from another channel.', 'video-share-vod' ) . '</p></div>';

				$htmlCode .= '<form class="ui form" method="get" action="' . esc_url( $assign_url ) . '">';
				if ( $manage_videos_id ) {
					$htmlCode .= '<input type="hidden" name="manageVideos" value="' . intval( $manage_videos_id ) . '">';
				}
				$htmlCode .= '<input type="hidden" name="playlist_assign" value="' . esc_attr( $channel_assign ) . '">';
				$htmlCode .= '<div class="fields"><div class="twelve wide field"><label for="assign_name">' . esc_html__( 'Search Existing Videos', 'video-share-vod' ) . '</label><input type="text" name="assign_name" id="assign_name" value="' . esc_attr( $assign_search ) . '" placeholder="' . esc_attr__( 'Search by video title', 'video-share-vod' ) . '"></div>';
				$htmlCode .= '<div class="four wide field"><label>&nbsp;</label><button class="ui button" type="submit"><i class="search icon"></i>' . esc_html__( 'Search', 'video-share-vod' ) . '</button></div></div>';
				$htmlCode .= '</form>';

				$htmlCode .= '<form class="ui form" method="post" action="' . esc_url( $post_assign_url ) . '">';
				$htmlCode .= wp_nonce_field( 'vwvs_assign_channel_' . $channel_assign, '_wpnonce', true, false );
				if ( $manage_videos_id ) {
					$htmlCode .= '<input type="hidden" name="manageVideos" value="' . intval( $manage_videos_id ) . '">';
				}
				$htmlCode .= '<input type="hidden" name="playlist_assign" value="' . esc_attr( $channel_assign ) . '">';
				$htmlCode .= '<input type="hidden" name="assign_name" value="' . esc_attr( $assign_search ) . '">';
				$htmlCode .= '<div class="fields"><div class="eight wide field"><label for="assign_mode">' . esc_html__( 'Assign Mode', 'video-share-vod' ) . '</label><select class="ui dropdown" name="assign_mode" id="assign_mode"><option value="move"' . selected( $assign_mode, 'move', false ) . '>' . esc_html__( 'Move from another channel to this one', 'video-share-vod' ) . '</option><option value="add"' . selected( $assign_mode, 'add', false ) . '>' . esc_html__( 'Add this channel and keep other playlists', 'video-share-vod' ) . '</option></select></div>';
				$htmlCode .= '<div class="eight wide field"><label>&nbsp;</label><div class="ui tiny message">' . esc_html__( 'Showing the latest matching videos you can edit. Use search to narrow the list before assigning.', 'video-share-vod' ) . '</div></div></div>';

				if ( count( $postslist ) ) {
					$htmlCode .= '<button class="ui primary small button" type="submit" name="assign_existing_videos" value="1" style="margin-bottom:0.75rem"><i class="linkify icon"></i>' . esc_html__( 'Assign Selected Videos', 'video-share-vod' ) . '</button>';
					$htmlCode .= '<div style="max-height:420px;overflow-y:auto;border:1px solid rgba(34,36,38,.15);border-radius:4px">';
					$htmlCode .= '<table class="ui compact small selectable table" style="margin:0">';
					$htmlCode .= '<thead><tr><th style="width:2rem"></th><th>' . esc_html__( 'Title', 'video-share-vod' ) . '</th><th>' . esc_html__( 'Date', 'video-share-vod' ) . '</th><th>' . esc_html__( 'Category', 'video-share-vod' ) . '</th><th>' . esc_html__( 'Playlists', 'video-share-vod' ) . '</th></tr></thead><tbody>';
					foreach ( $postslist as $item ) {
						$video_terms = wp_get_post_terms( $item->ID, $playlist_taxonomy );
						$video_term_names = array();
						$video_term_slugs = array();
						if ( ! is_wp_error( $video_terms ) ) {
							$video_term_names = wp_list_pluck( $video_terms, 'name' );
							$video_term_slugs = wp_list_pluck( $video_terms, 'slug' );
						}
						$already_assigned = in_array( $channel_assign, $video_term_slugs, true );
						$video_cats = get_the_terms( $item->ID, 'category' );
						$video_cat_names = ( $video_cats && ! is_wp_error( $video_cats ) ) ? wp_list_pluck( $video_cats, 'name' ) : array();
						$row_style = $already_assigned ? ' style="background:rgba(33,186,69,.08)"' : '';
						$htmlCode .= '<tr' . $row_style . '>';
						$htmlCode .= '<td style="text-align:center"><input type="checkbox" name="video_ids[]" value="' . intval( $item->ID ) . '" id="video_' . intval( $item->ID ) . '" style="width:16px;height:16px;cursor:pointer"></td>';
						$htmlCode .= '<td><label for="video_' . intval( $item->ID ) . '" style="cursor:pointer;font-weight:600">' . esc_html( $item->post_title ) . '</label>';
						if ( $already_assigned ) {
							$htmlCode .= ' <span class="ui mini green label">' . esc_html__( 'In channel', 'video-share-vod' ) . '</span>';
						}
						$htmlCode .= '</td>';
						$htmlCode .= '<td style="white-space:nowrap;font-size:.85em">' . esc_html( get_the_date( 'Y-m-d', $item ) ) . '</td>';
						$htmlCode .= '<td style="font-size:.85em">' . esc_html( $video_cat_names ? implode( ', ', $video_cat_names ) : '—' ) . '</td>';
						$playlist_cell = '';
						if ( $video_terms && ! is_wp_error( $video_terms ) ) {
							foreach ( $video_terms as $vt ) {
								$remove_url = wp_nonce_url(
									add_query_arg(
										array_filter( array(
											'manageVideos'         => $manage_videos_id ?: null,
											'playlist_assign'      => $channel_assign,
											'remove_video_id'      => $item->ID,
											'remove_playlist_slug' => $vt->slug,
										) ),
										$current_page_url
									),
									'vwvs_remove_playlist_' . $item->ID . '_' . $vt->slug,
									'_remove_nonce'
								);
								$playlist_cell .= '<a href="' . esc_url( $remove_url ) . '" class="ui mini label" style="margin:1px 2px;text-decoration:none" title="' . esc_attr__( 'Remove from playlist', 'video-share-vod' ) . '">' . esc_html( $vt->name ) . ' <i class="times icon" style="margin:0"></i></a> ';
							}
						}
						$htmlCode .= '<td style="font-size:.85em">' . ( $playlist_cell ?: '—' ) . '</td>';
						$htmlCode .= '</tr>';
					}
					$htmlCode .= '</tbody></table></div>';
				} else {
					$htmlCode .= '<div class="ui warning message"><div class="header">' . esc_html__( 'No existing videos found', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Try a different search term or upload/import new files for this channel.', 'video-share-vod' ) . '</p></div>';
				}

				$htmlCode .= '</form></div>';
			}

			return $htmlCode;
		}

		static function videowhisper_videos( $atts, $initial = false ) {

			$options = self::getOptions();

			$atts = shortcode_atts(
				array(
					'menu'            => sanitize_text_field( $options['listingsMenu'] ),				
					'perpage'         => $options['perPage'],
					'perrow'          => '',
					'playlist'        => '',
					'order_by'        => '',
					'category_id'     => '',
					'select_category' => '1',
					'select_tags'     => '1',
					'select_name'     => '1',
					'select_order'    => '1',
					'select_page'     => '1',
					'include_css'     => '1',
					'layout'          => $options['catalogLayout'] ?? 'legacy',
					'select_layout'   => $options['showLayoutSelector'] ?? 1,
					'tags'            => '',
					'name'            => '',
					'user_id'         => '0',
					'id'              => '',
				),
				$atts,
				'videowhisper_videos'
			);

			$atts = array_map( static function ( $value ) { return is_scalar( $value ) ? (string) $value : ''; }, $atts );
			$atts['perrow'] = intval( $atts['perrow'] );
			
			$id = preg_replace( '/[^A-Za-z0-9_]/', '', $atts['id'] );
			if ( ! $id ) {
				$id = uniqid();
			}

			// button, dropdown, loader: listing controls; card/header/label/segment: listing items;
			// rating: star reviews; menu/form/grid: sidebar filter menu; transition: dropdown/rating animations.
			self::enqueueUI( [ 'button', 'dropdown', 'api', 'loader', 'icon', 'message', 'segment', 'card', 'header', 'rating', 'label', 'menu', 'form', 'input', 'grid', 'transition' ] );

			wp_enqueue_style( 'vwvs-listings', plugins_url( 'interface/listings.css', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '3.9.2' );
			$category_deps = array( 'jquery' );
			foreach ( array( 'semantic', 'semantic-dropdown', 'semantic-api' ) as $handle ) { if ( wp_script_is( $handle, 'registered' ) ) { $category_deps[] = $handle; } }
			wp_enqueue_script( 'vwvs-category-search', plugins_url( 'interface/category-search.js', dirname( __DIR__ ) . '/video-share-vod.php' ), $category_deps, '3.11.0', true );
			wp_enqueue_script( 'vwvs-listings', plugins_url( 'interface/listings.js', dirname( __DIR__ ) . '/video-share-vod.php' ), array( 'vwvs-category-search' ), '3.11.0', true );
			if ( ! empty( $options['rateStarReview'] ) && is_callable( array( '\\VWrateStarReview', 'enqueue_listing_assets' ) ) ) { \VWrateStarReview::enqueue_listing_assets(); }

			// Generate fresh nonce for this request
			$ajax_nonce = wp_create_nonce( 'vwvs_videos_nonce' );

			// Build the AJAX URL with wp_nonce parameter
			// Important: We're not using esc_url() here since it converts & to HTML entities
			$ajax_base_url = admin_url('admin-ajax.php');
			$ajax_params = http_build_query([
				'action' => 'vwvs_videos',
				'menu' => $atts['menu'],
				'layout' => self::listing_layout( $atts['layout'], $options ),
				'sl' => ! empty( $atts['select_layout'] ) ? 1 : 0,
				'pp' => $atts['perpage'],
				'pr' => $atts['perrow'],
				'playlist' => $atts['playlist'],
				'ob' => $atts['order_by'],
				'cat' => $atts['category_id'],
				'sc' => $atts['select_category'],
				'sn' => $atts['select_name'],
				'sg' => $atts['select_tags'],
				'so' => $atts['select_order'],
				'sp' => $atts['select_page'],
				'id' => $id,
				'tags' => $atts['tags'],
				'name' => $atts['name'],
				'user_id' => intval($atts['user_id']),
				'nonce' => $ajax_nonce
			]);
			$ajaxurl = $ajax_base_url . '?' . $ajax_params;
			$ajaxurl_json = wp_json_encode( $ajaxurl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
			$htmlCode  = <<<HTMLCODE
<!-- VideoShareVOD: videowhisper_videos -->
<script type="text/javascript">
var aurl$id = $ajaxurl_json;
var loader$id;

	function loadVideos$id(message){

	if (message)
	if (message.length > 0)
	{
	  jQuery("#videowhisperVideos$id").html(message);
	}

		if (loader$id) loader$id.abort();

		loader$id = jQuery.ajax({
			url: aurl$id,
			success: function(data) {
				jQuery("#videowhisperVideos$id").html(data);
				try{
				if(window.vwvsCategorySearchV1)window.vwvsCategorySearchV1.mount(document);
                jQuery(".ui.dropdown:not(.multi,.fpsDropdown,.vwvs-category-control,.vwpm-category-control)").dropdown();
				jQuery(".ui.rating.readonly").rating("disable");
				} catch (error)
				{
					console.log("interface error loadVideos", error);
					}
			},
			error: function(jqXHR, textStatus, errorThrown) {
				console.error("AJAX error:", textStatus, errorThrown);
				jQuery("#videowhisperVideos$id").html("<div class='ui negative message'>Error loading videos: " + textStatus + "<br>Please refresh the page and try again.</div>");
			}
		});
	}


	jQuery(document).ready(function(){
			loadVideos$id();
			setInterval(function() { loadVideos$id(''); }, 60000);
	});

</script>

<div id="videowhisperVideos$id">
	<div class="ui active inline text large loader">Loading videos...</div>
</div>

HTMLCODE;
			if ( $initial ) {
				parse_str( $ajax_params, $input );
				$htmlCode = str_replace( '<div class="ui active inline text large loader">Loading videos...</div>', self::render_video_listing( $input ), $htmlCode );
			}
			$htmlCode .= self::poweredBy();

			if ( $atts['include_css'] ) {
				$htmlCode .= '<STYLE>' . wp_kses_post(html_entity_decode( stripslashes( $options['customCSS'] ) )) . '</STYLE>';
			}

			return $htmlCode;
		}

		//

		static function videowhisper_import( $atts ) {

			if ( ! is_user_logged_in() ) {
				return esc_html__( 'Login is required to import videos!', 'video-share-vod' );

			}

			$options = get_option( 'VWvideoShareOptions' );

			$current_user = wp_get_current_user();
			$userName     = $options['userName'];
			if ( ! $userName ) {
				$userName = 'user_nicename';
			}
			$username = $current_user->$userName;

			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return esc_html__( 'You do not have permissions to share videos!', 'video-share-vod' );
			}

			$atts = shortcode_atts(
				array(
					'category'    => '',
					'playlist'    => '',
					'owner'       => '',
					'path'        => '',
					'prefix'      => '',
					'tag'         => '',
					'description' => '',
				),
				$atts,
				'videowhisper_import'
			);
			$atts = array_map( 'esc_attr', $atts );
			$categories = '';
			$playlists = '';
			$owners = '';
			$tags = '';
			$descriptions = '';

			// message: info/result messages; button/icon: submit/delete; header: section titles; segment: result wrapper; form: import form.
			self::enqueueUI( [ 'message', 'button', 'icon', 'header', 'segment', 'form' ] );

			if ( ! $atts['path'] ) {
				return 'videowhisper_import: Path required!';
			}

			if ( ! file_exists( $atts['path'] ) ) {
				return 'videowhisper_import: Path not found!';
			}

			if ( $atts['category'] ) {
				$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
			} else {
				$categories = '<label for="category">' . esc_html__( 'Category', 'video-share-vod' ) . ': </label><div class="videowhisperDropdown">' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=videowhisperSelect' ) . '</div>';
			}

			if ( $atts['playlist'] ) {
				$playlists = '<br><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ': </label>' . esc_html( $atts['playlist'] ) . '<input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $atts['playlist'] ) . '"/>';
			} elseif ( current_user_can( 'edit_posts' ) ) {
				$playlists = '<br><label for="playlist">Playlist(s): </label> <br> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . esc_attr( $username ) . '"/> ' . esc_html__( '(comma separated)', 'video-share-vod' );
			} else {
				$playlists = '<br><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ': </label> ' . $username . ' <input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $username ) . '"/> ';
			}

			if ( $atts['owner'] ) {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ). '"/>';
			} else {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $current_user->ID ) . '"/>';
			}

			if ( $atts['tag'] != '_none' ) {
				if ( $atts['tag'] ) {
					$tags = '<br><label for="playlist">' . esc_html__( 'Tags', 'video-share-vod' ) . ': </label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/>';
				} else {
					$tags = '<br><label for="tag">' . esc_html__( 'Tag(s)', 'video-share-vod' ) . ': </label> <br> <input size="48" maxlength="64" type="text" name="tag" id="tag" value=""/> (comma separated)';
				}
			}

			if ( $atts['description'] != '_none' ) {
				if ( $atts['description'] ) {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ': </label>' . esc_html( $atts['description'] ) . '<input type="hidden" name="description" id="description" value="' . esc_attr( $atts['description'] ) . '"/>';
				} else {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ': </label> <br> <input size="48" maxlength="256" type="text" name="description" id="description" value=""/>';
				}
			}

			$htmlCode = '';

			$htmlCode .= '<div class="ui info message"><div class="header">' . esc_html__( 'Import Videos', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Create new video posts from files that already exist on the server. Playlist, tags and description apply to each selected file.', 'video-share-vod' ) . '</p></div>' . esc_html( $atts['path'] . $atts['prefix'] );

			$htmlCode .= '<form action="' . wp_nonce_url( self::getCurrentURLfull(), 'vwsec' ) . '" method="post">';

			$htmlCode .= $categories;
			$htmlCode .= $playlists;
			$htmlCode .= $tags;
			$htmlCode .= $descriptions;
			$htmlCode .= $owners;

			$htmlCode .= '<br>' . self::importFilesSelect( $atts['prefix'], self::extensions_video(), $atts['path'] ? $atts['path'] : $options['vwls_archive_path'] );

			$htmlCode .= '<INPUT class="button button-primary" TYPE="submit" name="import" id="import" value="Import">';

			$htmlCode .= ' <INPUT class="button button-primary" TYPE="submit" name="delete" id="delete" value="Delete">';

			$htmlCode .= '</form>';

			$htmlCode .= '<STYLE>' . html_entity_decode( stripslashes( $options['customCSS'] ) ) . '</STYLE>';

			return $htmlCode;
		}



		static function videowhisper_upload( $atts ) {

			$options = get_option( 'VWvideoShareOptions' );

			if ( ! is_user_logged_in() ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Login is required to upload videos!', 'video-share-vod' ) . '</div>';
			}

			$current_user = wp_get_current_user();
			$userName     = $options['userName'];
			if ( ! $userName ) {
				$userName = 'user_nicename';
			}
			$username = $current_user->$userName;

			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return esc_html__( 'You do not have permissions to share videos!', 'video-share-vod' );
			}

			$atts = shortcode_atts(
				array(
					'category'    => '',
					'playlist'    => '',
					'owner'       => '',
					'tag'         => '',
					'description' => '',
				),
				$atts,
				'videowhisper_upload'
			);
			$atts = array_map( 'esc_attr', $atts );
			$htmlCode = '';
			$categories = '';
			$playlists = '';
			$owners = '';
			$tags = '';
			$descriptions = '';

			// form: upload form; button/icon: submit; dropdown: category select; message/loader: status;
			// segment: wrapper; header: section title; transition: dropdown animation.
			self::enqueueUI( [ 'form', 'button', 'dropdown', 'message', 'icon', 'segment', 'loader', 'header', 'transition' ] );

			$ajaxurl = admin_url() . 'admin-ajax.php?action=vwvs_upload';
			$upload_nonce_field = wp_nonce_field( 'vwvs_upload_nonce', 'vwvs_upload_nonce', true, false );
			if ( $atts['category'] ) {
				$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
			} else {
				$categories = '<div class="field"><label for="category">' . esc_html__( 'Category', 'video-share-vod' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
			}

			if ( $atts['playlist'] ) {
				$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ' </label>' . esc_html( $atts['playlist'] ) . '<input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $atts['playlist'] ) . '"/></div>';
			} elseif ( current_user_can( 'edit_users' ) ) {
				$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist(s)', 'video-share-vod' ) . ': </label> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . esc_attr( $username ) . '" class="text-input" placehoder="(comma separated)"/> ';
			} else {
				$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ' </label> ' . esc_attr( $username ) . ' <input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $username ) . '"/></div> ';
			}

			if ( $atts['owner'] ) {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ) . '"/>';
			} else {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $current_user->ID ) . '"/>';
			}

			if ( $atts['tag'] != '_none' ) {
				if ( $atts['tag'] ) {
					$tags = '<div class="field"><label for="playlist">' . esc_html__( 'Tags', 'video-share-vod' ) . ' </label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/></div>';
				} else {
					$tags = '<div class="field"><label for="tag">' . esc_html__( 'Tag(s)', 'video-share-vod' ) . ' </label><input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input" placeholder="comma separated tags, for all videos that will be uploaded"/></div>';
				}
			}

			if ( $atts['description'] != '_none' ) {
				if ( $atts['description'] ) {
					$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ' </label>' . esc_html( $atts['description'] ) . '<input type="hidden" name="description" id="description" value="' . esc_attr( $atts['description'] ) . '"/></div>';
				} else {
					$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" placeholder="description, for all videos that will be uploaded"/></textarea></div>';
				}
			}

				$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
				$iPod       = stripos( $user_agent, 'iPod' );
				$iPhone     = stripos( $user_agent, 'iPhone' );
				$iPad       = stripos( $user_agent, 'iPad' );
				$Android    = stripos( $user_agent, 'Android' );

			if ( $iPhone || $iPad || $iPod || $Android ) {
				$mobile = true;
			} else {
				$mobile = false;
			}

			if ( $mobile ) {
				// $mobiles = 'capture="camcorder"'; //preference, forces only capture on iOS
				$accepts   = 'accept="video/*;capture=camcorder"';
				$multiples = '';
				$filedrags = '';
			} else {
				$mobiles   = '';
				$accepts   = 'accept="video/mp4,video/x-m4v,video/*,capture=camcorder"';
				$multiples = 'multiple="multiple"';
				$filedrags = '<div id="filedrag">' . esc_html__( 'or Drag & Drop files to this upload area<br>(fill rest of form options first to apply for all uploads)', 'video-share-vod' ) . '</div>';
			}

			wp_enqueue_script( 'vwvs-upload', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/upload.js', array(), '3.1.6', true );

			$submits = '<div id="submitbutton">
	<button class="ui primary button" type="submit" name="upload" id="upload">' . esc_html__( 'Upload Files', 'video-share-vod' ) . '</button>';

			$interfaceClass = $options['interfaceClass'];

			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
			$htmlCode .= <<<EOHTML
<div class="ui $interfaceClass form">
<form id="upload" action="$ajaxurl" method="POST" enctype="multipart/form-data">

<fieldset>
$categories
$playlists
$tags
	$descriptions
	$owners
	$upload_nonce_field
	<input type="hidden" id="MAX_FILE_SIZE" name="MAX_FILE_SIZE" value="9000000000" />
EOHTML;
			$htmlCode .= '<div class="ui info message"><div class="header">' . esc_html__( 'Upload new videos', 'video-share-vod' ) . '</div><p>' . esc_html__( 'Choose one or more files from your device. Playlist, tags and description are applied to every file in this upload batch.', 'video-share-vod' ) . '</p></div>';

			$htmlCode .= '<legend><h3>' . esc_html__( 'Video Upload', 'video-share-vod' ) . '</h3></legend><div> <label for="fileselect">' . esc_html__( 'Videos to Upload', 'video-share-vod' ) . ' </label>';

			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
			$htmlCode .= <<<EOHTML
	<br><input class="ui button" type="file" id="fileselect" name="fileselect[]" $mobiles $multiples $accepts />
$filedrags
$submits
</div>
EOHTML;

			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
			$htmlCode .= <<<EOHTML
<div id="progress"></div>

</fieldset>
</form>
</div>

<script>
jQuery(document).ready(function(){
if(window.vwvsCategorySearchV1)window.vwvsCategorySearchV1.mount(document);
                jQuery(".ui.dropdown:not(.multi,.fpsDropdown,.vwvs-category-control,.vwpm-category-control)").dropdown();
});
</script>

<style>
#filedrag {
	min-height: 80px;
	border: 2px dashed #aaa;
	border-radius: 8px;
	color: #555;
	background: #f8f8f8;
	padding: 10px;
	margin-top: 8px;
	text-align: center;
	display: flex;
	align-items: center;
	justify-content: center;
	cursor: pointer;
	transition: background 0.2s, border-color 0.2s;
}
#filedrag.dragover { background: #e8f4fe; border-color: #4285f4; color: #1a73e8; }
#progress { padding: 4px; margin: 4px; }
#progress div {
	position: relative;
	background: #555;
	border-radius: 9px;
	padding: 4px;
	margin: 4px;
	color: #DDD;
}
#progress div > span {
	display: block;
	height: 20px;
	border-radius: 4px;
	background-color: rgb(43,194,83);
	background-image: linear-gradient(-45deg, rgba(255,255,255,.2) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.2) 50%, rgba(255,255,255,.2) 75%, transparent 75%, transparent);
	background-size: 30px 30px;
	position: relative;
	overflow: hidden;
}
#progress div.success { color: #DDD; background: #3C6243; }
#progress div.failed { color: #DDD; background: #682C38; }
</style>
EOHTML;

			$htmlCode .= '<STYLE>' . html_entity_decode( stripslashes( $options['customCSS'] ) ) . '</STYLE>';

			return $htmlCode;

		}


		static function shortcode_preview( $atts ) {
			$atts = shortcode_atts(
				array(
					'video' => '0',
					'type'  => 'auto',
				),
				$atts,
				'shortcode_preview'
			);

			$atts = array_map( 'esc_attr', $atts );

			$video_id = intval( $atts['video'] );
			if ( ! $video_id ) {
				return 'shortcode_preview: Missing video id!';
			}

			$video   = get_post( $video_id );
			$options = get_option( 'VWvideoShareOptions' );
			$denied  = self::video_visibility_error( $video, $options );
			$terms   = $denied ? array() : wp_get_post_terms( $video_id, $options['custom_taxonomy'], array( 'fields' => 'names', 'number' => 101 ) );
			if ( $denied || is_wp_error( $terms ) || count( $terms ) > 100 || in_array( 'unpublished', array_map( 'strtolower', array_map( 'trim', $terms ) ), true ) ) {
				return esc_html__( 'This video is not available.', 'video-share-vod' );
			}
			// Published paid videos deliberately retain a poster; this never grants playback access.

			// res
			$vWidth  = esc_attr( get_post_meta( $video_id, 'video-width', true ) );
			$vHeight = esc_attr( get_post_meta( $video_id, 'video-height', true ) );
			if ( ! $vWidth ) {
				$vWidth = esc_attr( $options['thumbWidth'] );
			}
			if ( ! $vHeight ) {
				$vHeight = esc_attr( $options['thumbHeight'] );
			}

			// snap
			$imagePath = get_post_meta( $video_id, 'video-snapshot', true );
			$imageURL  = is_string( $imagePath ) && $imagePath && strlen( $imagePath ) <= 4096 && ! str_contains( $imagePath, chr( 0 ) ) && is_file( $imagePath )
				? self::path2url( $imagePath )
				: plugins_url( 'no_video.png', dirname( __DIR__ ) . '/video-share-vod.php' );
			$video_url = get_permalink( $video_id );
			$htmlCode  = '<a href="' . esc_url( $video_url ) . '"><img src="' . esc_url( $imageURL ) . '" width="' . esc_attr( $vWidth ) . '" height="' . esc_attr( $vHeight ) . '" alt="' . esc_attr( wp_strip_all_tags( $video->post_title ) ) . '"></a>';

			return $htmlCode;
		}


		static function shortcode_playlist( $atts ) {
			$atts = shortcode_atts(
				array(
					'name'   => '',
					'videos' => '',
					'embed'  => '1',
				),
				$atts,
				'videowhisper_playlist'
			);

			$atts = array_map( static function ( $value ) { return is_scalar( $value ) ? (string) $value : ''; }, $atts );

			if ( ! $atts['name'] && ! $atts['videos'] ) {
				return 'No playlist or video list specified!';
			}

			$htmlCode = '';
			$embedCode = '';
			$options = get_option( 'VWvideoShareOptions' );

			if ( $atts['embed'] ) {
				if ( self::hasPriviledge( $options['embedList'] ) ) {
					$showEmbed = 1;
				} else {
					$showEmbed = 0;
				}
			} else {
				$showEmbed = 0;
			}

			$player = $options['playlist_player'];
			if ( ! $player ) {
				$player = 'video-js';
			}

			switch ( $player ) {
				case 'video-js':
					$id = preg_replace( '/[^A-Za-z0-9_]/', '', $atts['name'] );
					$items = array();
					if ( $atts['name'] && ! $atts['videos'] ) {
						if ( ! taxonomy_exists( $options['custom_taxonomy'] ) ) {
							$htmlCode .= 'Error: Taxonomy does not exist: ' . esc_html( $options['custom_taxonomy'] );
						}

						$args = array(
							'post_type'      => $options['custom_post'],
							'post_status'    => 'publish',
							'posts_per_page' => 100,
							'order'          => 'DESC',
							'orderby'        => 'post_date',
							// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- This public playlist view necessarily filters video posts by playlist taxonomy.
							'tax_query'      => array(
								array(
									'taxonomy' => $options['custom_taxonomy'],
									'field'    => 'slug',
									'terms'    => $atts['name'],
								),
							),
						);
						// var_dump($args);
							$postslist = get_posts( $args );
							// var_dump($postslist);

						if ( count( $postslist ) > 0 ) {
							foreach ( $postslist as $item ) {
								if ( self::video_access_error( $item, $options ) ) {
									continue;
								}

								$source    = self::path2url( self::videoPath( $item->ID ) );
								$poster_path = get_post_meta( $item->ID, 'video-thumbnail', true );
								$poster = is_string( $poster_path ) ? esc_url_raw( self::path2url( $poster_path ), array( 'http', 'https' ) ) : '';
								$items[] = array(
									'sources' => array( array( 'src' => esc_url_raw( $source, array( 'http', 'https' ) ), 'type' => 'video/mp4' ) ),
									'name' => $item->post_title,
									'description' => wp_strip_all_tags( $item->post_content ),
									'thumbnail' => array( array( 'srcset' => $poster, 'type' => 'image/jpeg', 'media' => '(min-width: 400px)' ), array( 'src' => $poster ) ),
								);
							}
						} else {
							$htmlCode .= 'No published videos found for playlist "' . esc_html( $atts['name'] ) . '", taxonomy "' . esc_html( $options['custom_taxonomy'] ) . '"';
						}
					}

						// video-js
					wp_enqueue_style( 'video-js', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video-js.min.css', array(), '8.23.7' );
					wp_enqueue_script( 'video-js', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video.min.js', array(), '8.23.7', true );

					// video-js playlist
					wp_enqueue_script( 'video-js-playlist', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/playlist/videojs-playlist.min.js', array( 'video-js' ), '5.0.0', true );
					wp_enqueue_script( 'video-js-playlist-ui', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/playlist/videojs-playlist-ui.min.js', array( 'video-js', 'video-js-playlist' ), '4.0.0', true );

					wp_enqueue_style( 'video-js-playlist-ui', dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/playlist/videojs-playlist-ui.css', array(), '4.0.0' );
						$VideoWidth = esc_attr( is_scalar( $options['playlistVideoWidth'] ) ? $options['playlistVideoWidth'] : '' );
						$listCode = wp_json_encode( $items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
						$player_id_json = wp_json_encode( 'video_' . $id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

						// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
						$htmlCode .= <<<EOCODE
 <div class="player-container">

        <div class="vjs-playlist"></div>

        <video id="video_$id" class="video-js" controls width="$VideoWidth" height="540" poster=""></video>
</div>

<script>
jQuery(document).ready(function()
{

var player = videojs($player_id_json, {"fluid": true});

player.ready(function() {

player.playlist($listCode);

player.playlistUi({horizontal: true});

player.playlist.autoadvance(0);

});

});
</script>
EOCODE;

					if ( $showEmbed ) {
						// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Escaped copy-only embed snippet, not page markup.
						$embedCode .= '<link rel="stylesheet" type="text/css" href="' . dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video-js.min.css' . '">';
						// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Escaped copy-only embed snippet, not page markup.
						$embedCode .= "\r\n" . '<script src="' . dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/video.min.js' . '" type="text/javascript"></script>';
						// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Escaped copy-only embed snippet, not page markup.
						$embedCode .= "\r\n" . '<script src="' . dirname( plugin_dir_url( __FILE__ ) ) . '/video-js/4/videojs-playlists.min.js' . '" type="text/javascript"></script>';

						// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Escaped copy-only embed snippet, not page markup.
						$embedCode .= "\r\n\r\n" . '<script src="' . admin_url() . 'admin-ajax.php?action=vwvs_embed&playlist=' . urlencode( $atts['name'] ) . '" type="text/javascript"></script>';

						$embedCode .= "\r\n\r\n" . '<BR><a href="' . admin_url() . 'admin-ajax.php?action=vwvs_playlist_m3u&playlist=' . urlencode( $atts['name'] ) . '">Playlist (M3U)</a>'; // displayed with embedCode() esc_textarea, not loaded

						$htmlCode .= "\r\n\r\n" . self::embedCode( $embedCode, 'Embed Playlist HTML Code', 'Copy and Paste to your Page' );
					}

					break;
			}

				return $htmlCode;

		}


		//plupload uploadeer

	static function videowhisper_plupload( $atts ) {

		$options = get_option( 'VWvideoShareOptions' );

		// form/button/segment/message/icon: login prompt and upload form; dropdown: category select;
		// loader/header/transition: plupload widget and dropdown animations.
		self::enqueueUI( [ 'form', 'button', 'dropdown', 'segment', 'message', 'icon', 'loader', 'header', 'transition' ] );

		if ( ! is_user_logged_in() ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Login is required to upload videos!', 'video-share-vod' ) . '<br/><br/> <a class="ui button qbutton" href="' . esc_url(wp_login_url()) . '">' . esc_html__( 'Login', 'video-share-vod' ) . '</a>  <a class="ui button qbutton" href="' . esc_url(wp_registration_url()) . '">' . esc_html__( 'Register', 'video-share-vod' ) . '</a></div>';
		}

		$current_user = wp_get_current_user();
		$userName     = sanitize_text_field( $options['userName'] );
		if ( ! $userName ) {
			$userName = 'user_nicename';
		}
		$username = $current_user->$userName;

		if ( ! self::hasPriviledge( $options['shareList'] ) ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'You do not have permissions to share videos!', 'video-share-vod' ) . '</div>';
		}

		$atts = shortcode_atts(
			array(
				'category'    => '',
				'playlist'    => '',
				'owner'       => '',
				'tag'         => '',
				'description' => '',
			),
			$atts,
			'videowhisper_plupload'
		);

		$atts = array_map( 'esc_attr', $atts );

		self::enqueueUI( [ 'form', 'button', 'dropdown', 'segment', 'message', 'icon', 'loader', 'header', 'transition' ] );

		// plupload + jquery ui  widget
		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-button' );
		wp_enqueue_script( 'jquery-ui-progressbar' );
		wp_enqueue_script( 'jquery-ui-widget' );
		wp_enqueue_script( 'plupload' );

		wp_enqueue_style( 'jquery-ui-css', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui/jquery-ui.min.css', array(), '1.12.1' );
		wp_enqueue_style( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/css/jquery.ui.plupload.css', array(), '2.1.9' );
		wp_enqueue_script( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/jquery.ui.plupload.min.js', array( 'plupload' ), '3.1.13', true );

		if ( $atts['category'] ) {
			$categories = '<input type="hidden" name="category" id="category" value="' . $atts['category'] . '"/>';
		} else {
			$categories = '<div class="field"><label for="category">' . esc_html__( 'Category', 'video-share-vod' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
		}

		if ( $atts['playlist'] ) {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ' </label>' . $atts['playlist'] . '<input type="hidden" name="playlist" id="playlist" value="' . $atts['playlist'] . '"/></div>';
		} elseif ( current_user_can( 'edit_users' ) ) {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist(s)', 'video-share-vod' ) . ': </label> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . $username . '" class="text-input" placehoder="(comma separated)"/> ';
		} else {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'Playlist', 'video-share-vod' ) . ' </label> ' . $username . ' <input type="hidden" name="playlist" id="playlist" value="' . $username . '"/></div> ';
		}

		if ( $atts['owner'] ) {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . $atts['owner'] . '"/>';
		} else {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . $current_user->ID . '"/>';
		}

		if ( $atts['tag'] != '_none' ) {
			if ( $atts['tag'] ) {
				$tags = '<div class="field"><label for="playlist">' . esc_html__( 'Tags', 'video-share-vod' ) . ' </label>' . $atts['tag'] . '<input type="hidden" name="tag" id="tag" value="' . $atts['tag'] . '"/></div>';
			} else {
				$tags = '<div class="field"><label for="tag">' . esc_html__( 'Tag(s)', 'video-share-vod' ) . ' </label><input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input" placeholder="comma separated tags, for all videos that will be uploaded"/></div>';
			}
		}

		if ( $atts['description'] != '_none' ) {
			if ( $atts['description'] ) {
				$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ' </label>' . $atts['description'] . '<input type="hidden" name="description" id="description" value="' . $atts['description'] . '"/></div>';
			} else {
				$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'video-share-vod' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" placeholder="description, for all videos that will be uploaded"/></textarea></div>';
			}
		}

			$htmlCode       = '';
			$interfaceClass = sanitize_text_field( $options['interfaceClass'] );

		if ( isset( $_POST['upload'] ) && 'VideoWhisper' === sanitize_text_field( wp_unslash( $_POST['upload'] ) ) ) {

			// check plupload_nonce 
			if ( ! isset( $_POST['plupload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plupload_nonce'] ) ), 'videowhisper_plupload_nonce' ) ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Invalid nonce!', 'video-share-vod' ) . '</div>';
			}

			$htmlCode .= '<div class ="ui message"> ' . esc_html__( 'Submission Results', 'video-share-vod' ) . ':';

			$category_id = absint( wp_unslash( $_POST['category'] ?? 0 ) );
			$owner_id    = absint( wp_unslash( $_POST['owner'] ?? 0 ) );
			$description = wp_encode_emoji( sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ) );

			// if csv sanitize as array
			$playlist = sanitize_text_field( wp_unslash( $_POST['playlist'] ?? '' ) );
			if ( strpos( $playlist, ',' ) !== false ) {
				$playlists = explode( ',', $playlist );
				foreach ( $playlists as $key => $value ) {
					$playlists[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$playlist = $playlists;
			}

			$tag = isset( $_POST['tag'] ) ? sanitize_text_field( wp_unslash( $_POST['tag'] ) ) : '';
			if ( strpos( $tag, ',' ) !== false ) {
				$tags = explode( ',', $tag );
				foreach ( $tags as $key => $value ) {
					$tags[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$tag = $tags;
			} else {
				$tag = sanitize_file_name( trim( $tag ) );
			}

			// checks

			if ( $owner_id && ! current_user_can( 'edit_users' ) && $owner_id != $current_user->ID ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Only admin can upload for other users!', 'video-share-vod' ) . '</div>';
			}
			if ( ! $owner_id ) {
				$owner_id = $current_user->ID;
			}

			if ( ! $playlist ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Playlist is required!', 'video-share-vod' ) . '</div>';
			}

			$uploader_count = isset( $_POST['uploader_count'] ) ? absint( wp_unslash( $_POST['uploader_count'] ) ) : 0;
			// $htmlCode .= '<br>Files: ' . $uploader_count;

			$targetDir = self::plupload_directory( $options );
			if ( ! $targetDir ) {
				return '<p>' . esc_html__( 'Unable to prepare the upload directory.', 'video-share-vod' ) . '</p>';
			}
			$targetDir .= '/';
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				wp_mkdir_p( $options['uploadsPath'] );
			}
			if ( ! file_exists( $targetDir ) ) {
				wp_mkdir_p( $targetDir );
			}

			if ( $uploader_count > 0 ) {
				for ( $i = 0; $i < $uploader_count; $i++ ) {

						$name_key = 'uploader_' . $i . '_name';
						$name     = isset( $_POST[ $name_key ] ) ? sanitize_file_name( wp_unslash( $_POST[ $name_key ] ) ) : '';
						if ( ! $name ) {
							continue;
						}

					$nameParts = explode( '.', $name );
				$el        = array_shift( $nameParts );
					$title = ucwords( str_replace( '-', ' ', $el ) );

					if ( is_file( $targetDir . $name ) && ! is_link( $targetDir . $name ) ) {
						$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . self::importFile( $targetDir . $name, $title, $owner_id, $playlist, $category_id, $tag, $description ) . '</div>';
					} else {
						$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Missing upload: ' . $targetDir . $name . '</br>Upload can fail due to restricted filename (like extra dots or special characters), unsupported extension, web hosting upload restriction or upload timeout.</div>';
					}
				}
			} else {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Form submitted with no uploads, uploader_count=0! You could try a different browser.' . '</div>';
			}

				$htmlCode .= '</div><h4 class="ui header">Add more:</H4>';
		}

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwvs_plupload';

		$extensions = implode( ',', self::extensions_video() );

		$thisPage = esc_url( self::getCurrentURLfull() );

		$t_files   = esc_html__( 'Add Files', 'video-share-vod' );
		$t_details = esc_html__( 'Add Details', 'video-share-vod' );
		$t_submit  = esc_html__( 'Submit', 'video-share-vod' );

		// Add nonce to the form submission
		$nonce = wp_create_nonce('videowhisper_plupload_nonce');
		$ajaxurl_json = wp_json_encode( $ajaxurl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$nonce_json = wp_json_encode( $nonce, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$extensions_json = wp_json_encode( $extensions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$nonce = esc_attr( $nonce );

		// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Interpolated shortcode template.
		$htmlCode .= <<<HTMLCODE
<form class="ui $interfaceClass form" id="uploaderForm" method="post" action="$thisPage">
<h4 class="ui header"><i class="file video icon"></i> 1. $t_files</H4>

	<div id="uploader">
		<p>Your browser doesn't have JavaScript & HTML5 upload support or there's some error preventing JS uploader (check developer console).</p>
	</div>

<h4 class="ui header"><i class="list icon"></i> 2. $t_details</H4>

<fieldset>
$categories
$playlists
$tags
$descriptions
$owners
<input type="hidden" name="plupload_nonce" value="$nonce">
</fieldset>

<h4 class="ui header"><i class="save icon"></i> 3. $t_submit</H4>
<input type="hidden" id="upload" name="upload" value="VideoWhisper" />

<button class="ui button">
<i class="save icon"></i>
  Submit
</button>

</form>

<script type="text/javascript">
// Initialize the widget when the DOM is ready
jQuery(function() {
	jQuery("#uploader").plupload({

		// General settings
		runtimes : 'html5,html4',
		url : $ajaxurl_json,

		// User can upload no more then 20 files in one go (sets multiple_queues to false)
		max_file_count: 20,

			chunk_size: '1mb',
			max_retries: 5,
			multipart_params: {
				plupload_nonce: $nonce_json
			},

		filters : {
			// Maximum file size
			max_file_size : '6000mb',

			// Specify what files to browse for
			mime_types: [
				{title : "Video files", extensions : $extensions_json}
			],
			prevent_duplicates: true
		},

		// Rename files by clicking on their titles
		rename: true,

		// Sort files
		sortable: true,

		// Enable ability to drag'n'drop files onto the widget (currently only HTML5 supports that)
		dragdrop: true,

		// Views to activate
		views: {
			list: true,
			thumbs: true, // Show thumbs
			active: 'thumbs'
		},

	});


//	$('#uploader').plupload('notify', 'info', "This might be obvious, but you need to click 'Add Files' to add some files.");


jQuery('#uploader').on('error', function(event, args) {
			var message = args && args.error && typeof args.error.message === 'string' ? args.error.message : '';
			jQuery('#uploader').plupload('notify', 'error', plupload.xmlEncode(message));
			//console.log(args, event);
							});


//	$('#uploader').plupload.ua = navigator.userAgent;

	// Handle the case when form was submitted before uploading has finished
	jQuery('#uploaderForm').submit(function(e) {
		// Files in queue upload them first
		if (jQuery('#uploader').plupload('getFiles').length > 0) {

			// When all files are uploaded submit form
			jQuery('#uploader').on('complete', function() {
				jQuery('#uploaderForm')[0].submit();
			});

			jQuery('#uploader').plupload('start');
		} else {
			alert("You must have at least one file in the queue.");
		}
		return false; // Keep the form from submitting
	});
});
</script>

HTMLCODE;
		return $htmlCode;
	}


	// ajax handler for plupload
		static function vwvs_plupload() {
		//This function is called by plupload and should handle the upload process and return a response per its documentation: https://github.com/moxiecode/plupload/ 
		$options = self::getOptions();

		// Make sure file is not cached (as it happens for example on iOS devices)
		header( 'Expires: Mon, 26 Jul 1997 05:00:00 GMT' );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s' ) . ' GMT' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate' );
		header( 'Cache-Control: post-check=0, pre-check=0', false );
		header( 'Pragma: no-cache' );

		/*
		 s
		// Support CORS
		header("Access-Control-Allow-Origin: *");
		// other CORS headers if any...
		if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
		exit; // finish preflight CORS requests here
		}
		*/

			if ( ! is_user_logged_in() ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 201, "message": "User login required for upload."}, "id" : "id"}' );
				exit;
			}

			$nonce = isset( $_REQUEST['plupload_nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plupload_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'videowhisper_plupload_nonce' ) ) {
				status_header( 403 );
				die( '{"jsonrpc" : "2.0", "error" : {"code": 403, "message": "Invalid upload request."}, "id" : "id"}' );
			}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! self::hasPriviledge( $options['shareList'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => 'Upload access denied.' ), 403 );
		}

		// Settings
		$targetDir = self::plupload_directory( $options );
		if ( ! $targetDir ) {
			wp_send_json_error( array( 'message' => 'Unable to prepare the upload directory.' ), 500 );
		}
		// $targetDir = 'uploads';
		$cleanupTargetDir = true; // Remove old files
		$maxFileAge       = 6 * 3600; // Temp file age in seconds 6h

		// Create target dir
		if ( ! file_exists( $options['uploadsPath'] ) ) {
			wp_mkdir_p( $options['uploadsPath'] );
		}
		if ( ! file_exists( $targetDir ) ) {
			wp_mkdir_p( $targetDir );
		}

		// Get a file name
			if ( isset( $_REQUEST['name'] ) ) {
				$fileName = sanitize_file_name( wp_unslash( $_REQUEST['name'] ) );
			} elseif ( isset( $_FILES['file']['name'] ) ) {
				$fileName = sanitize_file_name( $_FILES['file']['name'] );
		} else {
			$fileName = uniqid( 'file_' );
		}

		// double check extension server side
		$ext = strtolower( pathinfo( $fileName, PATHINFO_EXTENSION ) );

		if ( ! in_array( $ext, self::extensions_video() ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 203, "message": "File extension is not supported."}, "id" : "id"}' );
			exit;
		}

		$filePath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
		if ( is_link( $filePath ) || is_link( $filePath . '.part' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid upload path.' ), 400 );
		}

		// Chunking might be enabled
			$chunk  = isset( $_REQUEST['chunk'] ) ? absint( wp_unslash( $_REQUEST['chunk'] ) ) : 0;
			$chunks = isset( $_REQUEST['chunks'] ) ? absint( wp_unslash( $_REQUEST['chunks'] ) ) : 0;

		// Remove old temp files
		if ( $cleanupTargetDir ) {
			if ( ! is_dir( $targetDir ) || ! $dir = opendir( $targetDir ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 100, "message": "Failed to open temp directory."}, "id" : "id"}' );
			}

			while ( ( $file = readdir( $dir ) ) !== false ) {
				$tmpfilePath = $targetDir . DIRECTORY_SEPARATOR . $file;

				// If temp file is current file proceed to the next
				if ( $tmpfilePath == "{$filePath}.part" ) {
					continue;
				}

				// Remove temp file if it is older than the max age and is not the current file
				if ( preg_match( '/\.part$/', $file ) && ( filemtime( $tmpfilePath ) < time() - $maxFileAge ) ) {
					@wp_delete_file( $tmpfilePath );
				}
			}
			closedir( $dir );
		}

		// Open temp file
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
		if ( ! $out = @fopen( "{$filePath}.part", $chunks ? 'ab' : 'wb' ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 102, "message": "Failed to open output stream."}, "id" : "id"}' );
		}

			if ( ! empty( $_FILES ) ) {
				$upload_tmp_name = isset( $_FILES['file']['tmp_name'] ) ? sanitize_text_field( $_FILES['file']['tmp_name'] ) : '';
				if ( ! isset( $_FILES['file']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['file']['error'] || ! $upload_tmp_name || ! is_uploaded_file( $upload_tmp_name ) ) {
					die( '{"jsonrpc" : "2.0", "error" : {"code": 103, "message": "Failed to move uploaded file."}, "id" : "id"}' );
				}

			// Read binary input stream and append it to temp file
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
				if ( ! $in = @fopen( $upload_tmp_name, 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		} else {
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
			if ( ! $in = @fopen( 'php://input', 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
		while ( $buff = fread( $in, 4096 ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
			fwrite( $out, $buff );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
		@fclose( $out );
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Chunk uploads must stream php://input and cannot use WP_Filesystem.
		@fclose( $in );

		// Check if file has been uploaded
		if ( ! $chunks || $chunk == $chunks - 1 ) {
			// Strip the temp .part suffix off
			if ( ! self::moveFile( "{$filePath}.part", $filePath ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 104, "message": "Failed to finalize uploaded file."}, "id" : "id"}' );
			}
			// completed
		}

		// Return Success JSON-RPC response
		die( '{"jsonrpc" : "2.0", "result" : null, "id" : "id"}' );

	}



}
