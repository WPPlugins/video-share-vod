<?php
/** Reviewed, additive site recipes. Existing pages and access settings are never replaced. */
namespace VideoWhisper\VideoShareVOD;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Site_Setup {
	const OPTION = 'vwvs_site_setup_v1';
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 19 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}
	public static function menu() { add_submenu_page( 'video-share', __( 'Video site setup', 'video-share-vod' ), __( 'Site setup', 'video-share-vod' ), 'manage_options', 'vwvs-site-setup', array( __CLASS__, 'screen' ) ); }
	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! current_user_can( 'manage_options' ) || get_option( self::OPTION ) || ! str_contains( (string) $screen->id, 'video-share' ) ) { return; }
		echo '<div class="notice notice-info"><p><a href="' . esc_url( admin_url( 'admin.php?page=vwvs-site-setup' ) ) . '">' . esc_html__( 'Choose a video site type and review its starter pages.', 'video-share-vod' ) . '</a></p></div>';
	}
	/** Stable keys are saved; translated labels are only generated for the screen/preview. */
	public static function recipes() {
		return array(
			'ott' => array( 'label' => __( 'OTT Streaming Service', 'video-share-vod' ), 'description' => __( 'Movies, series, documentaries and concerts with optional catalog filters, watchlists and discovery.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Streaming catalog', 'video-share-vod' ) ),
			'generic' => array( 'label' => __( 'Generic Video Site', 'video-share-vod' ), 'description' => __( 'A searchable video library for a publisher or community.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Video library', 'video-share-vod' ) ),
			'short_drama' => array( 'label' => __( 'Short Drama', 'video-share-vod' ), 'description' => __( 'Ordered episodic stories with a portrait player and episode navigation.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Short drama series', 'video-share-vod' ) ),
			'creators' => array( 'label' => __( 'Creator Memberships', 'video-share-vod' ), 'description' => __( 'Creator videos with optional MicroPayments offers configured separately.', 'video-share-vod' ), 'layout' => 'feed', 'title' => __( 'Creator videos', 'video-share-vod' ) ),
			'education' => array( 'label' => __( 'Education and Tutorials', 'video-share-vod' ), 'description' => __( 'A lesson library organized with playlists; formal courses need an LMS.', 'video-share-vod' ), 'layout' => 'list', 'title' => __( 'Video lessons', 'video-share-vod' ) ),
			'fitness' => array( 'label' => __( 'Fitness and Wellness', 'video-share-vod' ), 'description' => __( 'On-demand sessions grouped into programs using playlists.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'On-demand sessions', 'video-share-vod' ) ),
			'faith' => array( 'label' => __( 'Faith and Community', 'video-share-vod' ), 'description' => __( 'Sermons, community talks and recorded events.', 'video-share-vod' ), 'layout' => 'list', 'title' => __( 'Community video library', 'video-share-vod' ) ),
			'films' => array( 'label' => __( 'Films and Documentaries', 'video-share-vod' ), 'description' => __( 'A curated film catalog with collections for genres, festivals or directors.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Films and documentaries', 'video-share-vod' ) ),
			'podcasts' => array( 'label' => __( 'Video Podcasts and Interviews', 'video-share-vod' ), 'description' => __( 'A feed of recorded conversations grouped into show playlists.', 'video-share-vod' ), 'layout' => 'feed', 'title' => __( 'Video podcasts and interviews', 'video-share-vod' ) ),
			'cooking' => array( 'label' => __( 'Cooking and Practical Skills', 'video-share-vod' ), 'description' => __( 'Demonstrations and step-by-step videos grouped by topic or skill.', 'video-share-vod' ), 'layout' => 'list', 'title' => __( 'Cooking and practical skills', 'video-share-vod' ) ),
			'music' => array( 'label' => __( 'Music and Performances', 'video-share-vod' ), 'description' => __( 'Performances, sessions and music lessons organized into playlists.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Music and performances', 'video-share-vod' ) ),
			'gaming' => array( 'label' => __( 'Gaming and Esports', 'video-share-vod' ), 'description' => __( 'Gameplay, highlights and replay playlists; live broadcasts need a streaming plugin.', 'video-share-vod' ), 'layout' => 'grid', 'title' => __( 'Replays and highlights', 'video-share-vod' ) ),
		);
	}
	private static function state() { $v = get_option( self::OPTION, array() ); return is_array( $v ) ? $v : array(); }
	private static function revision() { return hash( 'sha256', maybe_serialize( get_option( self::OPTION, array() ) ) ); }
	private static function can_setup() { return current_user_can( 'manage_options' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
	private static function sign( $value ) { return hash_hmac( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . $value, wp_salt( 'nonce' ) ); }
	private static function error() { return new \WP_Error( 'vwvs_site_setup', __( 'Setup could not be saved. Reload this screen and review the current choices and page permissions.', 'video-share-vod' ) ); }
	public static function pages( $mode, $upload = false ) {
		$r = self::recipes()[ $mode ] ?? null;
		if ( ! $r ) { return array(); }
		$pages = array(
			$mode . '_catalog' => array( 'title' => $r['title'], 'content' => 'short_drama' === $mode ? '[videowhisper_short_drama]' : '[videowhisper_videos layout="' . $r['layout'] . '"]' ),
			'processing' => array( 'title' => __( 'My video processing', 'video-share-vod' ), 'content' => '[videowhisper_video_status]' ),
		);
		if ( $upload ) { $pages['contribute'] = array( 'title' => __( 'Upload a video', 'video-share-vod' ), 'content' => '[videowhisper_upload]' ); }
		if ( 'ott' === $mode ) {
			$pages[ $mode . '_catalog' ]['content'] = '[videowhisper_ott]';
			$pages['ott_library'] = array( 'title' => __( 'My watchlist and history', 'video-share-vod' ), 'content' => '[videowhisper_watchlist]' );
		}
		return $pages;
	}
	/** Preview is read-only. Save accepts only a signed, site/user-bound, short-lived preview. */
	public static function request( $fields ) {
		if ( ! self::can_setup() || ! is_array( $fields ) || ! is_string( $fields['_wpnonce'] ?? null ) || ! wp_verify_nonce( $fields['_wpnonce'], 'vwvs_site_setup' ) ) { return self::error(); }
		if ( 'preview' === ( $fields['setup_action'] ?? null ) ) {
			$mode = $fields['mode'] ?? null; $create = $fields['create_pages'] ?? '0'; $upload = $fields['include_upload'] ?? '0';
			if ( ! is_string( $mode ) || ! isset( self::recipes()[ $mode ] ) || ! in_array( $create, array( '0', '1' ), true ) || ! in_array( $upload, array( '0', '1' ), true ) ) { return self::error(); }
			$plan = array( 'v' => 1, 'before' => self::revision(), 'mode' => $mode, 'create_pages' => $create, 'include_upload' => $upload, 'pages' => self::pages( $mode, '1' === $upload ), 'expires' => time() + 900 );
			$value = base64_encode( wp_json_encode( $plan ) );
			return array( 'plan' => $plan, 'review' => $value, 'signature' => self::sign( $value ), 'saved' => false );
		}
		$value = $fields['review'] ?? null; $signature = $fields['signature'] ?? null;
		if ( 'save' !== ( $fields['setup_action'] ?? null ) || ! is_string( $value ) || strlen( $value ) > 16000 || ! is_string( $signature ) || ! hash_equals( self::sign( $value ), $signature ) ) { return self::error(); }
		$decoded = base64_decode( $value, true ); $plan = is_string( $decoded ) ? json_decode( $decoded, true, 8 ) : null;
		if ( ! is_array( $plan ) || 1 !== ( $plan['v'] ?? null ) || ! is_string( $plan['mode'] ?? null ) || ! isset( self::recipes()[ $plan['mode'] ] ) || ! in_array( $plan['create_pages'] ?? null, array( '0', '1' ), true ) || ! is_int( $plan['expires'] ?? null ) || $plan['expires'] < time() || ! is_array( $plan['pages'] ?? null ) || ! in_array( $plan['include_upload'] ?? '0', array( '0', '1' ), true ) ) { return self::error(); }
		$type = get_post_type_object( 'page' );
		if ( '1' === $plan['create_pages'] && ( ! $type || ! current_user_can( $type->cap->create_posts ) ) ) { return self::error(); }
		$token = wp_generate_uuid4(); $lock = self::OPTION . '_lock';
		// No automatic lock stealing: an interrupted save needs native administrator review.
		if ( ! add_option( $lock, $token, '', false ) ) { return self::error(); }
		try {
			wp_cache_delete( self::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' );
			if ( self::revision() !== ( $plan['before'] ?? null ) ) { return self::error(); }
			$state = self::state(); $state['mode'] = $plan['mode']; $state['v'] = 1; $state['include_upload'] = $plan['include_upload'] ?? '0';
			$state['pages'] = is_array( $state['pages'] ?? null ) ? $state['pages'] : array();
			foreach ( '1' === $plan['create_pages'] ? $plan['pages'] : array() as $key => $spec ) {
				// Recipes are fixed in source. Signed text preserves the exact reviewed page wording.
				if ( ! isset( self::pages( $plan['mode'], '1' === ( $plan['include_upload'] ?? '0' ) )[ $key ] ) || ! is_array( $spec ) || ! is_string( $spec['title'] ?? null ) || ! is_string( $spec['content'] ?? null ) ) { return self::error(); }
				$id = $state['pages'][ $key ] ?? 0; $post = is_int( $id ) && $id > 0 ? get_post( $id ) : null;
				if ( $post instanceof \WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $id ) ) { continue; }
				// A retained page reference is never silently replaced, even if trashed or inaccessible.
				if ( $id ) { return self::error(); }
				$id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $spec['title'], 'post_content' => $spec['content'], 'post_author' => get_current_user_id() ) ), true );
				if ( is_wp_error( $id ) || ! $id ) { return self::error(); }
				$state['pages'][ $key ] = $id;
				// Persist each retained draft. A storage failure after insertion requires native page review before retry.
				update_option( self::OPTION, $state, false );
				if ( get_option( self::OPTION ) !== $state ) { return self::error(); }
			}
			update_option( self::OPTION, $state, false );
			return get_option( self::OPTION ) === $state ? array( 'saved' => true, 'state' => $state ) : self::error();
		} finally { if ( get_option( $lock ) === $token ) { delete_option( $lock ); } }
	}
	private static function page_links() {
		$count = 0;
		foreach ( self::state()['pages'] ?? array() as $id ) {
			$post = is_int( $id ) && $id > 0 ? get_post( $id ) : null;
			if ( ! $post || 'page' !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) { continue; }
			++$count;
			echo '<li><strong>' . esc_html( get_the_title( $post ) ) . '</strong><span>' . esc_html( get_post_status_object( $post->post_status )->label ?? '' ) . '</span><a class="button" href="' . esc_url( get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html__( 'Edit page', 'video-share-vod' ) . '</a> <a class="button" href="' . esc_url( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) ) . '">' . esc_html__( 'Preview page', 'video-share-vod' ) . '</a></li>';
		}
		if ( ! $count ) { echo '<li>' . esc_html__( 'No retained starter pages yet. Choose a site type and review its drafts in the first step.', 'video-share-vod' ) . '</li>'; }
	}
	/** Recipe-specific next steps are guidance only, never silent role or commerce presets. */
	private static function guidance( $mode ) {
		$steps = array(
			'ott' => __( 'Enable reviewed catalog features in Catalog and discovery. Add movies, documentaries and concerts in the native video editor, set age guidance and genres, arrange episodic playlists in Short Drama, then test the catalog and private library as a viewer.', 'video-share-vod' ),
			'generic' => __( 'Create topic playlists, upload a sample video and check the catalog search as a visitor.', 'video-share-vod' ),
			'short_drama' => __( 'Create a playlist for each series, arrange episodes and season headings, choose genres, then review optional first-N-free prices and test a paid viewer.', 'video-share-vod' ),
			'creators' => __( 'Review creator upload permissions, organize creator playlists and configure optional MicroPayments content offers separately.', 'video-share-vod' ),
			'education' => __( 'Create a playlist for each subject or lesson sequence. Add a separate LMS when you need enrollment, quizzes or certificates.', 'video-share-vod' ),
			'fitness' => __( 'Create playlists for programs or session types and label intensity and equipment in each video description.', 'video-share-vod' ),
			'faith' => __( 'Group recordings by community, speaker or event and review publication and audience permissions.', 'video-share-vod' ),
			'gaming' => __( 'Group replays by game or tournament. Configure a separate live-video integration for future broadcasts.', 'video-share-vod' ),
			'films' => __( 'Group films by genre, festival or director. Check distribution rights and review any native content price before publication.', 'video-share-vod' ),
			'podcasts' => __( 'Create a playlist for each show and include guests and topics in episode descriptions. This recipe provides video listings; it does not create an audio RSS feed.', 'video-share-vod' ),
			'cooking' => __( 'Group demonstrations by cuisine, skill or project and include ingredients, equipment and steps in each description.', 'video-share-vod' ),
			'music' => __( 'Group performances or lessons by artist, instrument or event and check the rights for every recording.', 'video-share-vod' ),
		);
		$html = '<section><h2>' . esc_html__( 'Launch checklist', 'video-share-vod' ) . '</h2><p>' . esc_html( $steps[ $mode ] ?? $steps['generic'] ) . '</p><ol><li>' . esc_html__( 'Review upload permissions and create native playlists before adding content.', 'video-share-vod' ) . '</li><li>' . esc_html__( 'Play a published sample as a visitor and as the intended member. Check any purchase options on the native video page.', 'video-share-vod' ) . '</li><li>' . esc_html__( 'Review starter drafts, publish when ready and add their links to your menus.', 'video-share-vod' ) . '</li></ol><p><a class="button" href="' . esc_url( admin_url( class_exists( '\VWpaidMembership' ) ? 'admin.php?page=paid-membership' : 'plugins.php' ) ) . '">' . esc_html__( 'Review MicroPayments setup', 'video-share-vod' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'themes.php' ) ) . '">' . esc_html__( 'Review active theme', 'video-share-vod' ) . '</a></p><p>' . esc_html__( 'MicroPayments status:', 'video-share-vod' ) . ' ' . esc_html( class_exists( '\VWpaidMembership' ) ? __( 'Active', 'video-share-vod' ) : __( 'Inactive', 'video-share-vod' ) ) . '</p></section>';
		$html .= '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwvs-ott' ) ) . '">' . esc_html__( 'Review optional catalog and library features', 'video-share-vod' ) . '</a></p>';
		return $html;
	}

	public static function screen() {
		if ( ! self::can_setup() ) { wp_die( esc_html__( 'You cannot manage Video Share VOD setup.', 'video-share-vod' ), '', array( 'response' => 403 ) ); }
		$response = null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fixed HTTP method comparison; no request value is rendered or stored.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- request() checks capability, nonce and signed revision before saving.
			$response = self::request( wp_unslash( $_POST ) );
		}
		$initial = is_array( $response ) && ! empty( $response['saved'] ) ? 'pages' : 'setup';
		echo '<div class="wrap vwvs-workflow" data-vwvs-tabs data-vwvs-initial="' . esc_attr( $initial ) . '"><h1>' . esc_html__( 'Build your video site', 'video-share-vod' ) . '</h1><p>' . esc_html__( 'Choose a starting point, review the pages it creates, then add your content and launch. You can return to these steps at any time.', 'video-share-vod' ) . '</p>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed navigation helpers escape labels and native URLs.
		echo Workflow_UI::navigation( 'setup' ) . Workflow_UI::tabs( array( 'setup' => __( '1. Choose a site type', 'video-share-vod' ), 'pages' => __( '2. Review pages', 'video-share-vod' ), 'launch' => __( '3. Launch checklist', 'video-share-vod' ) ) );
		if ( is_wp_error( $response ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $response->get_error_message() ) . '</p></div>'; }
		elseif ( ! empty( $response['saved'] ) ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Site type saved. Starter pages are retained for native editing and publication.', 'video-share-vod' ) . '</p></div>'; }
		echo '<section class="vwvs-workflow-section" id="vwvs-panel-setup"><h2>' . esc_html__( 'Choose your starting point', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Each recipe suggests a listing style and creates only the starter drafts you review. Choose the closest fit; you can customize every page later.', 'video-share-vod' ) . '</p>';
		if ( is_array( $response ) && isset( $response['plan'] ) ) {
			$plan = $response['plan']; $current = self::recipes()[ self::state()['mode'] ?? '' ]['label'] ?? __( 'No site type selected', 'video-share-vod' );
			echo '<div class="notice notice-info inline"><h3>' . esc_html__( 'Review setup', 'video-share-vod' ) . '</h3><p>' . esc_html( $current ) . ' → <strong>' . esc_html( self::recipes()[ $plan['mode'] ]['label'] ) . '</strong></p><ul>';
			foreach ( '1' === $plan['create_pages'] ? $plan['pages'] : array() as $key => $spec ) {
				$id = self::state()['pages'][ $key ] ?? 0;
				echo '<li><strong>' . esc_html( $id ? __( 'Retain existing page', 'video-share-vod' ) : __( 'Create draft page', 'video-share-vod' ) ) . ':</strong> ' . esc_html( $id && get_post( $id ) ? get_the_title( $id ) : $spec['title'] ) . ' <code>' . esc_html( $spec['content'] ) . '</code></li>';
			}
			echo '</ul><p>' . esc_html__( 'Missing starter pages will be created as drafts. Existing pages, menus, homepage, roles, prices, access rules and provider settings are retained.', 'video-share-vod' ) . '</p><form method="post">';
			wp_nonce_field( 'vwvs_site_setup' );
			echo '<input type="hidden" name="setup_action" value="save"><input type="hidden" name="review" value="' . esc_attr( $response['review'] ) . '"><input type="hidden" name="signature" value="' . esc_attr( $response['signature'] ) . '">';
			submit_button( __( 'Save reviewed site setup', 'video-share-vod' ) ); echo '</form></div>';
		}
		echo '<form method="post">'; wp_nonce_field( 'vwvs_site_setup' );
		$selection = is_array( $response ) && isset( $response['plan'] ) ? $response['plan']['mode'] : ( self::state()['mode'] ?? 'generic' );
		$create = is_array( $response ) && isset( $response['plan'] ) ? '1' === $response['plan']['create_pages'] : true;
		$upload = is_array( $response ) && isset( $response['plan'] ) ? '1' === ( $response['plan']['include_upload'] ?? '0' ) : '1' === ( self::state()['include_upload'] ?? '0' );
		echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Site type', 'video-share-vod' ) . '</legend><div class="vwvs-recipe-grid">';
		foreach ( self::recipes() as $key => $r ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() returns allowlisted decorative markup; values and text are escaped below.
			echo '<label class="vwvs-recipe-choice' . ( $selection === $key ? ' is-selected' : '' ) . '"><input type="radio" name="mode" value="' . esc_attr( $key ) . '"' . checked( $selection, $key, false ) . '> ' . Workflow_UI::icon( $key ) . '<span><strong>' . esc_html( $r['label'] ) . '</strong><small>' . esc_html( $r['description'] ) . '</small></span></label>';
		}
		echo '</div></fieldset><h3>' . esc_html__( 'Starter pages', 'video-share-vod' ) . '</h3><p><label><input type="checkbox" name="create_pages" value="1"' . checked( $create, true, false ) . '> ' . esc_html__( 'Create missing starter pages as drafts', 'video-share-vod' ) . '</label></p><p><label><input type="checkbox" name="include_upload" value="1"' . checked( $upload, true, false ) . '> ' . esc_html__( 'Include an upload page draft', 'video-share-vod' ) . '</label></p><p class="description">' . esc_html__( 'The upload page uses your existing upload permissions. This choice does not enable contributions for new roles.', 'video-share-vod' ) . '</p><input type="hidden" name="setup_action" value="preview">';
		submit_button( __( 'Review starter pages', 'video-share-vod' ) ); echo '</form></section>';
		echo '<section class="vwvs-workflow-section" id="vwvs-panel-pages"><h2>' . esc_html__( 'Edit, preview and publish your pages', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Open each retained draft, check its text and blocks, then publish it in the WordPress editor. A draft preview does not test access for signed-out visitors.', 'video-share-vod' ) . '</p><ul class="vwvs-page-list">'; self::page_links();
		echo '</ul><div class="vwvs-workflow-actions"><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'All pages', 'video-share-vod' ) . '</a><a class="button" href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Add pages to navigation', 'video-share-vod' ) . '</a></div><p class="description">' . esc_html__( 'Block themes manage navigation in Appearance → Editor. Set a homepage in Settings → Reading when ready. Setup never changes either automatically.', 'video-share-vod' ) . '</p></section>';
		echo '<section class="vwvs-workflow-section" id="vwvs-panel-launch">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- guidance() escapes its fixed markup, translated labels and native URLs.
		echo self::guidance( self::state()['mode'] ?? 'generic' );
		echo '<div class="vwvs-workflow-actions"><a class="button" href="' . esc_url( admin_url( 'admin.php?page=video-share-upload' ) ) . '">' . esc_html__( 'Upload sample videos', 'video-share-vod' ) . '</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwvs-short-drama' ) ) . '">' . esc_html__( 'Arrange Short Drama series', 'video-share-vod' ) . '</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=video-share&tab=share' ) ) . '">' . esc_html__( 'Review upload permissions', 'video-share-vod' ) . '</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=video-share&tab=vod' ) ) . '">' . esc_html__( 'Review viewer access', 'video-share-vod' ) . '</a></div><details><summary>' . esc_html__( 'How recipes and optional plugins work', 'video-share-vod' ) . '</summary><p>' . esc_html__( 'Recipes provide page layouts, not courses, live streaming or an automatic payment setup. Video Share VOD works independently; configure optional MicroPayments offers and Rate Star reviews in their own settings. FansPaysite can style the same pages in light or dark mode.', 'video-share-vod' ) . '</p></details></section></div>';
	}
}
Site_Setup::register();
