<?php
/** Small administrator setup with explicit preview/save and native integration links. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Onboarding {
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_submenu_page( 'video-share', __( 'Creator setup', 'video-share-vod' ), __( 'Creator setup', 'video-share-vod' ), 'manage_options', 'video-share-creator', array( __CLASS__, 'render' ) );
	}

	public static function assets( $hook ) {
		if ( 'video-share-vod_page_video-share-creator' === $hook || 'video-share_page_video-share-creator' === $hook ) {
			wp_enqueue_script( 'vwvs-creator-setup', plugins_url( 'interface/creator-setup.js', dirname( __DIR__ ) . '/video-share-vod.php' ), array(), '3.3.0', true );
		}
	}

	private static function choices( $input ) {
		if ( ! is_array( $input ) || array_diff( array_keys( $input ), array( 'creatorPublishMode', 'catalogLayout', 'showLayoutSelector' ) ) || 3 !== count( $input ) || ! is_string( $input['creatorPublishMode'] ?? null ) || ! in_array( $input['creatorPublishMode'], array( 'review', 'direct' ), true ) || ! is_string( $input['catalogLayout'] ?? null ) || ! isset( \VWvideoShare::listing_layouts()[ $input['catalogLayout'] ] ) || ! in_array( $input['showLayoutSelector'] ?? null, array( '0', '1', 0, 1 ), true ) ) { return false; }
		return array( 'creatorPublishMode' => $input['creatorPublishMode'], 'catalogLayout' => $input['catalogLayout'], 'showLayoutSelector' => (int) $input['showLayoutSelector'] );
	}

	private static function selected( $options = null ) {
		$o = is_array( $options ) ? $options : \VWvideoShare::getOptions();
		return array( 'creatorPublishMode' => 'direct' === ( $o['creatorPublishMode'] ?? 'review' ) ? 'direct' : 'review', 'catalogLayout' => isset( \VWvideoShare::listing_layouts()[ $o['catalogLayout'] ?? '' ] ) ? $o['catalogLayout'] : 'legacy', 'showLayoutSelector' => (int) ! empty( $o['showLayoutSelector'] ?? 1 ) );
	}

	private static function signature( $value ) {
		return hash_hmac( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . $value, wp_salt( 'nonce' ) );
	}

	/** Pure preview or guarded allowlist-only save. No page/role/media provisioning. */
	public static function request( $fields ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $fields ) || ! is_string( $fields['_wpnonce'] ?? null ) || ! wp_verify_nonce( $fields['_wpnonce'], 'vwvs_creator_setup' ) || ! in_array( $fields['vwvs_creator_action'] ?? null, array( 'preview', 'save' ), true ) ) { return new \WP_Error( 'vwvs_setup', __( 'Reload Creator setup and preview your choices before saving.', 'video-share-vod' ) ); }
		if ( 'preview' === $fields['vwvs_creator_action'] ) {
			$after = self::choices( $fields['vwvs_creator'] ?? null );
			if ( ! $after ) { return new \WP_Error( 'vwvs_setup', __( 'Choose valid setup options.', 'video-share-vod' ) ); }
			$plan = array( 'before' => self::selected(), 'after' => $after );
			$value = base64_encode( wp_json_encode( $plan ) );
			return array( 'plan' => $plan, 'review' => $value, 'signature' => self::signature( $value ), 'saved' => false );
		}
		$value = $fields['vwvs_creator_review'] ?? null; $signature = $fields['vwvs_creator_signature'] ?? null;
		if ( ! is_string( $value ) || strlen( $value ) > 8192 || ! is_string( $signature ) || ! hash_equals( self::signature( $value ), $signature ) ) { return new \WP_Error( 'vwvs_setup', __( 'Reload Creator setup and preview your choices before saving.', 'video-share-vod' ) ); }
		$decoded = base64_decode( $value, true ); $plan = is_string( $decoded ) ? json_decode( $decoded, true ) : null;
		$before = is_array( $plan ) ? self::choices( $plan['before'] ?? null ) : false;
		$after = is_array( $plan ) ? self::choices( $plan['after'] ?? null ) : false;
		if ( ! $before || ! $after || self::selected() !== $before ) { return new \WP_Error( 'vwvs_setup', __( 'The selected settings changed. Preview the current choices again.', 'video-share-vod' ) ); }
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact native bytes witness an atomic option merge.
		$bytes = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s LIMIT 1", 'VWvideoShareOptions' ) );
		self::clear_cache(); $latest = get_option( 'VWvideoShareOptions', null );
		$absent = null === $bytes;
		if ( $wpdb->last_error || ( $absent ? null !== $latest : ! is_array( $latest ) || maybe_serialize( $latest ) !== $bytes ) ) { return self::conflict(); }
		$options = $absent ? \VWvideoShare::adminOptionsDefault() : $latest;
		if ( self::selected( $options ) !== $before ) { return self::conflict(); }
		$updated = array_replace( $options, $after );
		if ( $absent ) {
			if ( ! add_option( 'VWvideoShareOptions', $updated, '', false ) ) { return self::conflict(); }
		} elseif ( $latest !== $updated ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare-and-swap retains a simultaneous unrelated save.
			$written = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $updated ), 'VWvideoShareOptions', $bytes ) );
			self::clear_cache(); if ( 1 !== $written ) { return self::conflict(); }
		}
		return array( 'plan' => $plan, 'saved' => true );
	}

	private static function clear_cache() {
		wp_cache_delete( 'VWvideoShareOptions', 'options' ); wp_cache_delete( 'alloptions', 'options' ); wp_cache_delete( 'notoptions', 'options' );
	}
	private static function conflict() { return new \WP_Error( 'vwvs_setup', __( 'The selected settings changed. Preview the current choices again.', 'video-share-vod' ) ); }

	private static function summary( $values ) {
		$layouts = \VWvideoShare::listing_layouts();
		$mode = 'direct' === $values['creatorPublishMode'] ? __( 'Direct when permitted and ready', 'video-share-vod' ) : __( 'Review draft first', 'video-share-vod' );
		return '<ul><li>' . esc_html( $mode ) . '</li><li>' . esc_html( $layouts[ $values['catalogLayout'] ] ) . '</li><li>' . esc_html( $values['showLayoutSelector'] ? __( 'Frontend layout selector enabled', 'video-share-vod' ) : __( 'Fixed frontend layout', 'video-share-vod' ) ) . '</li></ul>';
	}

	private static function integrations() {
		$items = array(
			array( 'video-posts-webcam-recorder', 'video-posts-webcam-recorder/videoposts.php', 'Media Capture', 'recorder-setup', __( 'Upload or record video before reviewing it in Video Share VOD.', 'video-share-vod' ) ),
			array( 'paid-membership', 'paid-membership/paid-membership.php', 'MicroPayments', 'paid-membership', __( 'Optional paid offers and mixed-content creator workspaces.', 'video-share-vod' ) ),
			array( 'picture-gallery', 'picture-gallery/picture-gallery.php', 'Picture Gallery', 'picture-gallery', __( 'Optional picture uploads, galleries and frontend editing.', 'video-share-vod' ) ),
		);
		echo '<h2>' . esc_html__( 'Optional integrations', 'video-share-vod' ) . '</h2><ul>';
		foreach ( $items as $item ) {
			$active = is_plugin_active( $item[1] );
			$url = $active ? admin_url( 'admin.php?page=' . $item[3] ) : ( current_user_can( 'install_plugins' ) ? admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $item[0] ) : 'https://wordpress.org/plugins/' . $item[0] . '/' );
			$label = $active ? __( 'Settings', 'video-share-vod' ) : ( current_user_can( 'install_plugins' ) ? __( 'Plugin details', 'video-share-vod' ) : __( 'View plugin', 'video-share-vod' ) );
			echo '<li><strong>' . esc_html( $item[2] ) . '</strong> — ' . esc_html( $active ? __( 'Active', 'video-share-vod' ) : __( 'Not active', 'video-share-vod' ) ) . ': ' . esc_html( $item[4] ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul><p>' . esc_html__( 'Video Share VOD keeps its own upload, import, listings, editor and player when these integrations are absent. Nothing is installed or activated automatically.', 'video-share-vod' ) . '</p>';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot manage Video Share VOD setup.', 'video-share-vod' ), '', array( 'response' => 403 ) ); }
		$response = null;
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Request validates capability, nonce, signed preview and exact allowlisted values.
			$response = self::request( wp_unslash( $_POST ) );
		}
		$values = self::selected();
		echo '<div class="wrap"><h1>' . esc_html__( 'Creator video setup', 'video-share-vod' ) . '</h1>';
		if ( is_wp_error( $response ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $response->get_error_message() ) . '</p></div>'; }
		elseif ( is_array( $response ) && ! empty( $response['saved'] ) ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Reviewed video setup choices saved.', 'video-share-vod' ) . '</p></div>'; }
		elseif ( is_array( $response ) ) {
			$values = $response['plan']['after'];
			echo '<section class="card"><h2>' . esc_html__( 'Review these changes', 'video-share-vod' ) . '</h2><h3>' . esc_html__( 'Current', 'video-share-vod' ) . '</h3>' . self::summary( $response['plan']['before'] ) . '<h3>' . esc_html__( 'After saving', 'video-share-vod' ) . '</h3>' . self::summary( $values ) . '<p>' . esc_html__( 'Only the three choices shown here will change. Sharing roles, native permissions, access rules, prices, accounts, pages and existing content stay as configured.', 'video-share-vod' ) . '</p><form method="post">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- summary() escapes its allowlisted labels.
			wp_nonce_field( 'vwvs_creator_setup' );
			echo '<input type="hidden" name="vwvs_creator_action" value="save"><input type="hidden" name="vwvs_creator_review" value="' . esc_attr( $response['review'] ) . '"><input type="hidden" name="vwvs_creator_signature" value="' . esc_attr( $response['signature'] ) . '">';
			submit_button( __( 'Save reviewed choices', 'video-share-vod' ) ); echo '</form></section>';
		}
		echo '<p>' . esc_html__( 'Uploads and recordings from the creator workflow begin as Video Share VOD drafts. Choose a presentation preset, preview the changes, then save.', 'video-share-vod' ) . '</p><form method="post" id="vwvsCreatorSetup">';
		wp_nonce_field( 'vwvs_creator_setup' );
		echo '<p>';
		foreach ( array( 'review' => array( __( 'Review first', 'video-share-vod' ), 'legacy', '1' ), 'feed' => array( __( 'Creator feed', 'video-share-vod' ), 'feed', '1' ), 'fixed' => array( __( 'Fixed video library', 'video-share-vod' ), 'grid', '0' ) ) as $key => $preset ) {
			echo '<button class="button" type="button" data-vwvs-preset="' . esc_attr( $key ) . '" data-layout="' . esc_attr( $preset[1] ) . '" data-selector="' . esc_attr( $preset[2] ) . '">' . esc_html( $preset[0] ) . '</button> ';
		}
		echo '</p><table class="form-table"><tr><th><label for="vwvsCreatorMode">' . esc_html__( 'New creator workflow videos', 'video-share-vod' ) . '</label></th><td><select name="vwvs_creator[creatorPublishMode]" id="vwvsCreatorMode">';
		foreach ( array( 'review' => __( 'Review draft first (recommended)', 'video-share-vod' ), 'direct' => __( 'Publish directly when permitted and ready', 'video-share-vod' ) ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '"' . selected( $values['creatorPublishMode'], $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		echo '</select><p class="description">' . esc_html__( 'Direct mode still requires the creator’s native publishing permission and configured sharing/publishing policy. Processing or permission failures retain a draft. Changing this setting does not publish earlier review drafts.', 'video-share-vod' ) . '</p></td></tr><tr><th><label for="vwvsCreatorLayout">' . esc_html__( 'Default listing layout', 'video-share-vod' ) . '</label></th><td><select name="vwvs_creator[catalogLayout]" id="vwvsCreatorLayout">';
		foreach ( \VWvideoShare::listing_layouts() as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '"' . selected( $values['catalogLayout'], $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		echo '</select></td></tr><tr><th><label for="vwvsCreatorSelector">' . esc_html__( 'Frontend layout selector', 'video-share-vod' ) . '</label></th><td><select name="vwvs_creator[showLayoutSelector]" id="vwvsCreatorSelector"><option value="1"' . selected( $values['showLayoutSelector'], 1, false ) . '>' . esc_html__( 'Enabled', 'video-share-vod' ) . '</option><option value="0"' . selected( $values['showLayoutSelector'], 0, false ) . '>' . esc_html__( 'Disabled', 'video-share-vod' ) . '</option></select></td></tr></table>';
		echo '<input type="hidden" name="vwvs_creator_action" value="preview">'; submit_button( __( 'Preview setup choices', 'video-share-vod' ) ); echo '</form>';
		echo '<h2>' . esc_html__( 'Advanced native settings', 'video-share-vod' ) . '</h2><p>';
		foreach ( array( 'share' => __( 'Sharing and publishing permissions', 'video-share-vod' ), 'listings' => __( 'Listings', 'video-share-vod' ), 'players' => __( 'Players', 'video-share-vod' ), 'server' => __( 'Server and FFmpeg', 'video-share-vod' ), 'convert' => __( 'Conversion settings', 'video-share-vod' ), 'vod' => __( 'Content access', 'video-share-vod' ), 'pages' => __( 'Frontend pages', 'video-share-vod' ) ) as $tab => $label ) { echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=video-share&tab=' . $tab ) ) . '">' . esc_html( $label ) . '</a> '; }
		echo '</p><p>' . esc_html__( 'A creator needs native upload/edit permission as well as the configured sharing policy. Existing standalone upload/import publication choices remain unchanged.', 'video-share-vod' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwvs-viewing-experience' ) ) . '">' . esc_html__( 'Viewing layout and processing workspace', 'video-share-vod' ) . '</a></p>';
        echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Private media readiness', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'New audio and video can use private originals outside the web root. Existing files keep their current storage and access settings.', 'video-share-vod' ) . '</p><ul>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::root() ? __( 'Private storage is configured.', 'video-share-vod' ) : __( 'Private storage needs hosting setup before it can be selected.', 'video-share-vod' ) ) . '</li>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::tools() ? __( 'WebM preparation tools are available. Each recording is checked before it is marked ready.', 'video-share-vod' ) : __( 'Recorder WebM needs host-configured FFmpeg and FFprobe before playback preparation can complete.', 'video-share-vod' ) ) . '</li></ul><p>' . esc_html__( 'Use Add media, Review and Save in the creator workspace. Set the price and audience in the destination editor. Samples and posters must be separate files approved for public use.', 'video-share-vod' ) . '</p><details><summary>' . esc_html__( 'Hosting requirements', 'video-share-vod' ) . '</summary><p>' . esc_html__( 'Configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside every public web root, with access for the site’s PHP service. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as local executable paths. Confirm that no hosting alias serves the private folder. Failed preparation retains the original privately for review and retry.', 'video-share-vod' ) . '</p><p>' . esc_html__( 'Private delivery currently supports native progressive audio and video. Private HLS, remote storage and automatic migration of older public files need separate qualification.', 'video-share-vod' ) . '</p></details></section>';
		self::integrations(); echo '</div>';
	}
}
Creator_Onboarding::register();
