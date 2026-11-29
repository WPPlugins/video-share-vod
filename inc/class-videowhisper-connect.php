<?php
/**
 * Built-in VideoWhisper CRM contact and Bonus Pro workflow.
 * Generated from wordpress/tools/connect, revision 35a1d35bc7e5.
 * Source tooling and update instructions are in tools/crm-connect.
 *
 * @package VideoWhisper
 */
namespace VideoWhisper\Connect\VideoShareVOD;

use RuntimeException;
use Throwable;
use VW_Updater_Entitlements;
use VW_Updater_Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/** Shared CRM transport and native WordPress Connect controls. */
trait ConnectCore {
    private static function provider(): string {
        return 'https://consult.videowhisper.com';
    }

    /** The adapter supplies only its fixed CRM routes. Credentials stay server-side. */
    private static function provider_json( string $route, ?array $payload, int $timeout, array $headers = array() ): array {
        $url = self::provider() . '/wp-json/video-live-support/v1/' . $route;
        $arguments = array(
            'timeout' => $timeout,
            'redirection' => 0,
            'limit_response_size' => 262144,
            'headers' => array( 'Content-Type' => 'application/json' ) + $headers,
        );
        if ( null === $payload ) {
            $response = wp_safe_remote_get( $url, $arguments );
        } else {
            $arguments['body'] = wp_json_encode( $payload );
            if ( ! is_string( $arguments['body'] ) ) throw new \RuntimeException( 'provider' );
            $response = wp_safe_remote_post( $url, $arguments );
        }
        if ( is_wp_error( $response ) ) throw new \RuntimeException( 'network' );

        return array( wp_remote_retrieve_response_code( $response ), json_decode( wp_remote_retrieve_body( $response ), true ) );
    }

    private static function connect_post( string $nonce ): array {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'You cannot manage this connection.', 'video-share-vod' ), '', array( 'response' => 403 ) );
        $method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
        if ( 'post' !== $method ) wp_die( esc_html__( 'POST is required.', 'video-share-vod' ), '', array( 'response' => 405 ) );
        check_admin_referer( $nonce );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Workflow handlers validate their fields before use.
        return wp_unslash( $_POST );
    }

    /** Native admin-post form. The contact adapter has a shared legacy action selector. */
    private static function form_start( string $action, string $operation, string $nonce, string $product = '' ): string {
        $plugin = $product ? '<input type="hidden" name="plugin" value="' . esc_attr( $product ) . '">' : '';
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">' . $plugin . '<input type="hidden" name="operation" value="' . esc_attr( $operation ) . '">' . wp_nonce_field( $nonce, '_wpnonce', true, false );
    }

    private static function connect_query( string $key ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Selection of a read-only admin view.
        return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
    }

    private static function connect_styles( string $slug, string $page, string $file ): void {
        add_action( 'admin_enqueue_scripts', static function () use ( $slug, $page, $file ) {
            $query = array();
            wp_parse_str( wp_parse_url( $page, PHP_URL_QUERY ) ?? '', $query );
            if ( current_user_can( 'manage_options' ) && self::connect_query( 'page' ) === ( $query['page'] ?? '' ) ) {
                wp_enqueue_style( $slug . '-connect', plugins_url( $file, __FILE__ ), array(), '35a1d35bc7e5' );
            }
        } );
    }

    private static function navigation( string $base, string $key, string $selected, string $title, array $tabs ): void {
        echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr( $title ) . '">';
        foreach ( $tabs as $value => $label ) {
            $active = $value === $selected;
            $url = $value ? add_query_arg( $key, $value, $base ) : $base;
            echo '<a class="nav-tab ' . esc_attr( $active ? 'nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '"';
            if ( $active ) echo ' aria-current="page"';
            echo '>' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
    }

    private static function workflow_tabs( string $base, bool $support ): void {
        self::navigation( $base, 'connect_view', $support ? 'support' : '', __( 'VideoWhisper connection', 'video-share-vod' ), array(
            '' => __( 'Account', 'video-share-vod' ), 'support' => __( 'Support', 'video-share-vod' ),
        ) );
    }

    private static function contact_navigation( string $base, string $selected ): void {
        self::navigation( $base, 'contact', $selected, __( 'Contact options', 'video-share-vod' ), array(
            'existing' => __( 'Existing contact', 'video-share-vod' ), 'new' => __( 'New contact', 'video-share-vod' ),
        ) );
    }

    private static function contact_inputs( string $slug, bool $name = false, bool $code = false ): void {
        $prefix = $slug . ( $code ? '-code-' : '-contact-' );
        echo '<table class="form-table" role="presentation"><tbody>';
        if ( $name ) echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'name' ) . '">' . esc_html__( 'Name', 'video-share-vod' ) . '</label></th><td><input class="regular-text" id="' . esc_attr( $prefix . 'name' ) . '" name="name" minlength="3" maxlength="100" autocomplete="name" required></td></tr>';
        echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'email' ) . '">' . esc_html__( 'Email', 'video-share-vod' ) . '</label></th><td><input class="regular-text" id="' . esc_attr( $prefix . 'email' ) . '" type="email" name="email" autocomplete="email" maxlength="200" required></td></tr>';
        if ( $code ) echo '<tr><th scope="row"><label for="' . esc_attr( $prefix . 'pin' ) . '">' . esc_html__( 'PIN or login code', 'video-share-vod' ) . '</label></th><td><input id="' . esc_attr( $prefix . 'pin' ) . '" name="pin" type="password" autocomplete="one-time-code" maxlength="128" required></td></tr>';
        echo '</tbody></table>';
    }

    private static function policy_links( string $slug ): void {
        $support = add_query_arg( array( 'Website' => home_url( '/' ), 'Plugin' => $slug ), self::provider() . '/' );
        echo '<footer class="vws-connect-footer"><a href="https://www.videowhisper.com/view.php?p=Terms+of+Use" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Provider terms', 'video-share-vod' ) . '</a><a href="https://www.videowhisper.com/view.php?p=Privacy+Policy" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Provider privacy policy', 'video-share-vod' ) . '</a><a href="' . esc_url( $support ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact support', 'video-share-vod' ) . '</a></footer>';
    }

    private static function support_fields( string $slug, bool $theme ): void {
        $id = $slug . '-support-message';
        echo '<p>' . esc_html__( 'Review the assigned department, its fields and the details you selected before sending the request in VideoWhisper.', 'video-share-vod' ) . '</p>';
        echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Message', 'video-share-vod' ) . '</label></th><td><textarea class="large-text" id="' . esc_attr( $id ) . '" name="message" rows="6" maxlength="10000"></textarea></td></tr>';
        echo '<tr><th scope="row">' . esc_html__( 'Optional site details', 'video-share-vod' ) . '</th><td><fieldset class="vws-connect-choices"><legend class="screen-reader-text">' . esc_html__( 'Optional site details', 'video-share-vod' ) . '</legend>';
        echo '<label><input type="checkbox" name="videowhisper_plugins" value="1"> ' . esc_html__( 'VideoWhisper plugins, versions and activation status', 'video-share-vod' ) . '</label>';
        $all = $theme ? __( 'All installed WordPress plugins and the active theme, including versions and activation status', 'video-share-vod' ) : __( 'All installed plugins, versions and activation status', 'video-share-vod' );
        echo '<label><input type="checkbox" name="all_plugins" value="1"> ' . esc_html( $all ) . '</label></fieldset></td></tr></tbody></table>';
        echo '<button type="submit" class="button button-primary">' . esc_html__( 'Review support request on VideoWhisper', 'video-share-vod' ) . '</button></form>';
    }

    private static function support_payload( array $input, string $slug, bool $include_theme ): array {
        $message = $input['message'] ?? '';
        if ( ! is_string( $message ) || strlen( $message ) > 10000 ) throw new \RuntimeException( 'support_message' );
        $body = array( 'message' => sanitize_textarea_field( $message ) );
        $all = '1' === ( $input['all_plugins'] ?? '' );
        if ( ! $all && '1' !== ( $input['videowhisper_plugins'] ?? '' ) ) return $body;

        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $inventory = array();
        foreach ( get_plugins() as $file => $plugin ) {
            $directory = dirname( $file );
            $vendor = $directory === $slug || str_starts_with( $directory, 'videowhisper-' ) ||
                false !== stripos( wp_strip_all_tags( $plugin['Author'] ?? '' ) . ' ' . ( $plugin['AuthorURI'] ?? '' ), 'videowhisper' );
            if ( ! $all && ! $vendor ) continue;
            $status = is_plugin_active_for_network( $file ) ? 'network-active' : ( is_plugin_active( $file ) ? 'active' : 'inactive' );
            $inventory[] = self::inventory_row( $plugin['Name'], $plugin['Version'], $status );
        }
        if ( count( $inventory ) > 300 ) throw new \RuntimeException( 'support_inventory_limit' );
        if ( $inventory ) $body[ $all ? 'all_plugins' : 'videowhisper_plugins' ] = $inventory;
        if ( $all && $include_theme ) {
            $theme = wp_get_theme();
            $body['theme'] = array( self::inventory_row( $theme->get( 'Name' ), $theme->get( 'Version' ), 'active' ) );
        }
        if ( strlen( wp_json_encode( $body ) ) > 60000 ) throw new \RuntimeException( 'support_inventory_limit' );
        return $body;
    }

    private static function inventory_row( string $name, string $version, string $status ): array {
        return array(
            'name' => wp_check_invalid_utf8( substr( sanitize_text_field( $name ), 0, 180 ), true ),
            'version' => wp_check_invalid_utf8( substr( sanitize_text_field( $version ), 0, 60 ), true ),
            'status' => $status,
        );
    }

    /** A modern draft is restricted to one fixed origin, path, query and fragment. */
    private static function modern_review_url( $url ): string {
        $prefix = self::provider() . '/?vws_support_review=1#vws-draft=';
        if ( ! is_string( $url ) || ! str_starts_with( $url, $prefix ) ||
            ! preg_match( '/\A[a-f0-9]{64}\z/', substr( $url, strlen( $prefix ) ) ) ) {
            throw new \RuntimeException( 'support_link' );
        }
        return $url;
    }

    /** Call only with a destination already validated by the adapter. */
    private static function redirect_review( string $url ): void {
        nocache_headers();
        header( 'Referrer-Policy: no-referrer' );
        $allow = static fn( $hosts ) => array_merge( $hosts, array( wp_parse_url( self::provider(), PHP_URL_HOST ) ) );
        add_filter( 'allowed_redirect_hosts', $allow );
        try {
            wp_safe_redirect( $url, 303 );
        } finally {
            remove_filter( 'allowed_redirect_hosts', $allow );
        }
        exit;
    }
}


final class CRM_Connection {
	use ConnectCore;

	private const PRODUCT = 'video-share-vod';
	private const PRODUCT_NAME = 'Video Share VOD';
	private const CONNECT_PAGE = 'admin.php?page=video-share&tab=connect';
	private const SCREEN = 'video-share';
	private const ACTION = 'vwvs_crm_client';
	private const REFRESH = 'vwvs_crm_client_refresh';
	private const LEGACY_PARENTS = array( 'options-general.php' );
	private const OPTION = 'vws_crm_client_video_share_vod';
	private const FIRST_USED = 'videowhisper_connect_first_video_share_vod';
	private const REMINDER = 'videowhisper_connect_reminder_video-share-vod';
	public static function boot( ?string $plugin_file = null ): void {
		self::connect_styles( self::PRODUCT, self::CONNECT_PAGE, 'class-videowhisper-connect.css' );
		if ( null === $plugin_file ) {
			add_action( 'after_switch_theme', array( __CLASS__, 'record_first_use' ) );
		} else {
			register_activation_hook( $plugin_file, array( __CLASS__, 'record_first_use' ) );
		}
		add_action( 'admin_init', array( __CLASS__, 'record_first_use' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_schedule_refresh' ) );
		add_action( 'admin_init', array( __CLASS__, 'redirect_legacy_page' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_legacy_routes' ), 30 );
		add_action( 'admin_notices', array( __CLASS__, 'reminder' ) );
		add_action( 'admin_post_' . self::REMINDER, array( __CLASS__, 'save_reminder' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'post' ) );
		add_action( 'admin_post_vws_crm_client', array( __CLASS__, 'legacy_post' ), 0 );
		add_action( self::REFRESH, array( __CLASS__, 'refresh' ) );

		// Preserve connections from the companion while giving this product one refresh worker.
		add_filter( 'pre_option_' . self::OPTION, static fn( $value ) => doing_action( 'vws_crm_client_refresh_v1' ) ? array() : $value );
		add_filter( 'videowhisper_connect_url_v1', static fn( $url, $product ) => self::PRODUCT === $product ? admin_url( self::CONNECT_PAGE ) : $url, 10, 2 );

		// The public proof endpoint is shared with legacy streaming clients and other native products.
		add_action( 'rest_api_init', array( __CLASS__, 'register_proof' ), 20 );
		add_filter( 'rest_dispatch_request', array( __CLASS__, 'dispatch_proof' ), 10, 3 );
	}

	public static function render_native(): void {
		if ( current_user_can( 'manage_options' ) ) {
			self::render( array( 'slug' => self::PRODUCT, 'labels' => self::labels() ) );
		}
	}

	public static function register_legacy_routes(): void {
		$legacy = 'vws-crm-' . self::PRODUCT;
		foreach ( self::LEGACY_PARENTS as $parent ) {
			remove_submenu_page( $parent, $legacy );
		}

		// WordPress checks route permissions before admin_init. Register the
		// old URLs as hidden routes so bookmarks reach the native Connect tab.
		$routes = array_merge( array( 'admin.php' ), array_filter( self::LEGACY_PARENTS, static fn( $parent ) => str_ends_with( $parent, '.php' ) ) );
		foreach ( $routes as $route ) {
			add_submenu_page( $route, self::PRODUCT_NAME, self::PRODUCT_NAME, 'manage_options', $legacy, array( __CLASS__, 'redirect_to_connect' ) );
			remove_submenu_page( $route, $legacy );
		}
	}

	public static function redirect_legacy_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only local redirect, with an exact slug and capability check.
		if ( current_user_can( 'manage_options' ) && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && 'vws-crm-' . self::PRODUCT === ( $_GET['page'] ?? '' ) ) {
			self::redirect_to_connect();
		}
	}

	public static function record_first_use(): void {
		if ( current_user_can( 'manage_options' ) && ! get_option( self::FIRST_USED ) ) {
			add_option( self::FIRST_USED, time(), '', false );
		}
	}

	private static function reminder_key(): string {
		return 'videowhisper_connect_notice_' . self::PRODUCT . '_' . get_current_blog_id();
	}

	public static function reminder(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
		if ( ! current_user_can( 'manage_options' ) || self::SCREEN !== ( $_GET['page'] ?? '' ) || 'connect' === ( $_GET['tab'] ?? '' ) ) {
			return;
		}
		$since = (int) get_option( self::FIRST_USED );
		$hidden_until = (int) get_user_meta( get_current_user_id(), self::reminder_key(), true );
		$data = self::data();
		if ( ! $since || $since > time() - DAY_IN_SECONDS || -1 === $hidden_until || $hidden_until > time() ||
			! empty( $data['connected_before'] ) || ! empty( $data['connection_token'] ) ) {
			return;
		}
		$choices = array(
			'day' => __( 'Remind me tomorrow', 'video-share-vod' ),
			'week' => __( 'Remind me in a week', 'video-share-vod' ),
			'forever' => __( 'Dismiss permanently', 'video-share-vod' ),
		);
		echo '<div class="notice notice-info"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::REMINDER ) . '">';
		wp_nonce_field( self::REMINDER );
		/* translators: %1$s: product name. */
		echo '<p>' . esc_html( sprintf( __( '%1$s: Connect to prefill support requests.', 'video-share-vod' ), self::PRODUCT_NAME ) ) .
			' <a href="' . esc_url( admin_url( self::CONNECT_PAGE ) ) . '">' . esc_html__( 'Open Connect', 'video-share-vod' ) . '</a>';
		foreach ( $choices as $choice => $label ) {
			echo ' <span aria-hidden="true">·</span> <button type="submit" class="button-link" name="period" value="' . esc_attr( $choice ) . '">' . esc_html( $label ) . '</button>';
		}
		echo '</p></form></div>';
	}

	public static function save_reminder(): void {
		if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::REMINDER );
		$choice = isset( $_POST['period'] ) && is_string( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : '';
		$periods = array( 'day' => time() + DAY_IN_SECONDS, 'week' => time() + WEEK_IN_SECONDS, 'forever' => -1 );
		if ( isset( $periods[ $choice ] ) ) {
			update_user_meta( get_current_user_id(), self::reminder_key(), $periods[ $choice ] );
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( self::CONNECT_PAGE ), 303 );
		exit;
	}

	public static function maybe_schedule_refresh(): void {
		$data = self::data();
		if ( current_user_can( 'manage_options' ) && ! empty( $data['consent'] ) && ! empty( $data['connection_token'] ) && ! wp_next_scheduled( self::REFRESH ) ) {
			wp_schedule_single_event( time() + 30, self::REFRESH );
		}
	}

	public static function legacy_post(): void {
		// The delegated handler verifies the method, capability and product nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( self::PRODUCT === ( $_POST['plugin'] ?? '' ) ) {
			self::post();
		}
	}

	public static function redirect_to_connect( array $query = array() ): void {
		wp_safe_redirect( add_query_arg( $query, admin_url( self::CONNECT_PAGE ) ), 303 );
		exit;
	}

	public static function register_proof(): void {
		$routes = rest_get_server()->get_routes( 'videowhisper-connection/v1' );
		if ( ! isset( $routes['/videowhisper-connection/v1/proof'] ) ) {
			register_rest_route(
				'videowhisper-connection/v1',
				'/proof',
				array(
					'methods'             => 'POST',
					'permission_callback' => '__return_true',
					'callback'            => array( __CLASS__, 'proof' ),
				)
			);
		}
	}

	public static function dispatch_proof( $result, WP_REST_Request $request, string $route ) {
		if ( null === $result && '/videowhisper-connection/v1/proof' === $route && 'POST' === $request->get_method()
			&& self::PRODUCT === ( $request->get_json_params()['plugin'] ?? '' ) ) {
			return self::proof( $request );
		}
		return $result;
	}
	private static function data(): array {
		return self::validate_saved( get_option( self::OPTION, array() ) );
	}

	private static function validate_saved( $v ): array {
		if ( is_array( $v ) && isset( $v['status'] ) && ! self::valid_status( $v['status'] ) ) {
			unset( $v['status'] ); }
		return is_array( $v ) ? $v : array(); }
	/** Provider responses and stored options are untrusted at the rendering boundary. */
	private static function valid_status( $v ) {
		if ( ! is_array( $v ) || ! is_string( $v['state'] ?? null ) || ! in_array( $v['state'], array( 'legacy', 'plan_changed', 'active', 'warning', 'paused', 'verification_required', 'trial_ended', 'unavailable' ), true ) ) {
			return false; }
		foreach ( array( 'due_at', 'remaining_seconds' ) as $key ) {
			if ( isset( $v[ $key ] ) && ( ! is_int( $v[ $key ] ) || $v[ $key ] < 0 || $v[ $key ] > 253402300799 ) ) {
				return false; }
		}
		foreach ( array( 'account_url', 'upgrade_url', 'renew_url', 'support_url' ) as $key ) {
			if ( isset( $v[ $key ] ) && ( ! is_string( $v[ $key ] ) || strlen( $v[ $key ] ) > 2048 ) ) {
				return false; }
		}
		return true;
	}
	private static function form( array $adapter, string $operation ): string {
		return self::form_start( self::ACTION, $operation, 'vws_crm_client_' . $adapter['slug'], $adapter['slug'] );
	}
	private static function labels(): array {
		return array(
		'disconnect_info'       => __( 'Disconnected locally. The provider could not confirm revocation; its limited site session will expire automatically. Contact support if you need it revoked sooner.', 'video-share-vod' ),
		'intro'                 => __( 'Connect to prefill support requests with this site and plugin and find your previous conversations.', 'video-share-vod' ),
		'active'                => __( 'Active trial', 'video-share-vod' ),
		'warning'               => __( 'Trial deadline approaching', 'video-share-vod' ),
		'trial_ended'           => __( 'Organization trial ended; base plan applies', 'video-share-vod' ),
		'paused'                => __( 'Account paused', 'video-share-vod' ),
		'verification_required' => __( 'Verify this website domain', 'video-share-vod' ),
		'plan_changed'          => __( 'Your plan changed; the previous trial no longer applies', 'video-share-vod' ),
		'legacy'                => __( 'Existing account; no trial restriction', 'video-share-vod' ),
		'unavailable'           => __( 'Status needs review', 'video-share-vod' ),
		/* translators: %s: a localized date or time. */
		'deadline'              => __( 'Next deadline: %s', 'video-share-vod' ),
		/* translators: %s: a localized date or time. */
		'checked'               => __( 'Status checked: %s', 'video-share-vod' ),
		'manage'                => __( 'My Accounts', 'video-share-vod' ),
		'upgrade'               => __( 'Upgrade', 'video-share-vod' ),
		'renew'                 => __( 'Renew / account details', 'video-share-vod' ),
		'support'               => __( 'Contact support', 'video-share-vod' ),
		'name'                  => __( 'Name', 'video-share-vod' ),
		'email'                 => __( 'Contact email', 'video-share-vod' ),
		'pin'                   => __( 'Confirmation or login code', 'video-share-vod' ),
		'register'              => __( 'Register with VideoWhisper', 'video-share-vod' ),
		'code_login'            => __( 'Connect with this code', 'video-share-vod' ),
		'login'                 => __( 'Email me a login code', 'video-share-vod' ),
		'confirm'               => __( 'Confirm connection', 'video-share-vod' ),
		'consent'               => __( 'I agree to connect to VideoWhisper CRM and send this site URL, plugin identity and my submitted contact details to consult.videowhisper.com. Connecting is optional and does not grant paid services automatically.', 'video-share-vod' ),
		'refresh'               => __( 'Save consent and refresh status', 'video-share-vod' ),
		'verify'                => __( 'Verify domain', 'video-share-vod' ),
		'disconnect'            => __( 'Disconnect this plugin', 'video-share-vod' ),
		'failure'               => __( 'The connection action could not be completed. Check the connection details, code or provider configuration, then retry. Existing credentials were retained.', 'video-share-vod' ),
		'benefit'               => __( 'Connection can provide support with site and plugin details already filled in. Eligible website accounts can review a temporary Pro offer when VideoWhisper has configured one for this product. No paid plugin is installed automatically, and this plugin remains usable without connecting.', 'video-share-vod' ),
		'privacy'               => __( 'Privacy policy', 'video-share-vod' ),
		'terms'                 => __( 'Terms', 'video-share-vod' ),
		);
	}

	private static function request( string $route, array $body ) {
		list( $status, $data ) = self::provider_json( $route, $body, 15 );
		if ( 'connection/registration-form' === $route && 404 === $status ) {
			throw new RuntimeException( 'registration_unavailable' );
		}
		if ( 'remote/register' === $route && 'vws_registration_changed' === ( $data['code'] ?? '' ) ) {
			throw new RuntimeException( 'registration_changed' );
		}
		if ( 200 !== $status || ! is_array( $data ) || isset( $data['error'] ) || isset( $data['code'] ) ) {
			throw new RuntimeException( 'provider' ); }
		if ( ( str_ends_with( $route, '/status' ) || str_ends_with( $route, '/verify' ) || 'connection/bonus' === $route ) && ! self::valid_status( $data ) ) {
			throw new RuntimeException( 'provider_shape' ); }
		return $data;
	}
	/** Public endpoint returns only a purpose-bound MAC; it grants neither service nor CRM access. */
	/** @return WP_Error|WP_REST_Response */
	public static function proof( WP_REST_Request $request ) {
		$error = new WP_Error( 'vws_proof', __( 'Connection proof rejected.', 'video-share-vod' ), array( 'status' => 403 ) );
		$challenge = $request->get_json_params();
		if ( strlen( $request->get_body() ) > 8192 || ! is_array( $challenge ) || self::PRODUCT !== ( $challenge['plugin'] ?? '' ) ||
			1 !== ( $challenge['version'] ?? 0 ) || 0 !== ( $challenge['account_id'] ?? null ) ||
			! is_string( $challenge['nonce'] ?? null ) || ! preg_match( '/\A[a-f0-9]{48}\z/', $challenge['nonce'] ) ||
			! is_int( $challenge['expires'] ?? null ) || $challenge['expires'] < time() || $challenge['expires'] > time() + 120 ||
			self::provider() !== ( $challenge['provider'] ?? '' ) || trailingslashit( home_url() ) !== ( $challenge['site'] ?? '' ) ) {
			return $error;
		}
		$data = self::data();
		$token = $data['connection_token'] ?? '';
		$key = $data['proof_key'] ?? '';
		$binding = $data['proof_binding'] ?? '';
		if ( empty( $data['consent'] ) || ! self::valid_token( $token ) || ! is_string( $key ) ||
			! preg_match( '/\A[a-f0-9]{64}\z/', $key ) || ! is_string( $binding ) || ! hash_equals( $binding, hash( 'sha256', $token ) ) ) {
			return $error;
		}
		$text = implode( "\n", array( 'vws-site-proof-v1', $challenge['nonce'], $challenge['expires'], $challenge['site'], $challenge['provider'], self::PRODUCT, 0 ) );
		return new WP_REST_Response( array( 'proof' => hash_hmac( 'sha256', $text, $key ) ), 200, array( 'Cache-Control' => 'private, no-store' ) );
	}

	private static function valid_token( $token ): bool {
		return is_string( $token ) && 1 === preg_match( '/\Avwc_[a-f0-9]{64}\z/', $token );
	}

	private static function status_html( array $a, array $v ) {
		$labels = $a['labels'];
		$key    = $v['state'] ?? 'unavailable';
		$html   = '<p><strong>' . esc_html( $labels[ $key ] ?? $labels['unavailable'] ) . '</strong></p>';
		if ( ! empty( $v['due_at'] ) ) {
			$html .= '<p>' . esc_html( sprintf( $labels['deadline'], wp_date( get_option( 'date_format' ), (int) $v['due_at'] ) ) ) . '</p>'; }
		if ( isset( $v['remaining_seconds'] ) ) {
			$html .= '<p>' . esc_html( self::days_label( max( 0, (int) ceil( $v['remaining_seconds'] / DAY_IN_SECONDS ) ) ) ) . '</p>'; }
		foreach ( array(
			'account_url' => 'manage',
			'upgrade_url' => 'upgrade',
			'renew_url'   => 'renew',
			'support_url' => 'support',
		) as $key => $label ) {
			// Links are fixed provider destinations; a response cannot inject an arbitrary URL.
			$url = $v[ $key ] ?? '';
			if ( 'support_url' === $key && is_string( $url ) && $url && empty( $v['support_login_url'] ) ) {
				$url = add_query_arg(
					array(
						'Website' => home_url( '/' ),
						'Plugin'  => $a['slug'],
					),
					$url
				); }
			$p = is_string( $url ) ? wp_parse_url( $url ) : array();
			if ( ( $p['scheme'] ?? '' ) === 'https' && in_array( $p['host'] ?? '', array( 'consult.videowhisper.com', 'webrtchost.com' ), true ) && ! isset( $p['user'] ) && ! isset( $p['pass'] ) && ! isset( $p['port'] ) ) {
				$html .= '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( $labels[ $label ] ) . '</a> '; }
		}
		return $html;
	}
	private static function days_label( int $days ): string {
		/* translators: %1$d: days until the next deadline. */
		return sprintf( _n( '%1$d day remains until the next deadline.', '%1$d days remain until the next deadline.', $days, 'video-share-vod' ), $days );
	}

	/** Read the verified Updater identity without exposing it in HTML or browser requests. */
	private static function updater(): array {
		if ( ! class_exists( 'VW_Updater_Entitlements' ) || ! class_exists( 'VW_Updater_Settings' ) || untrailingslashit( VW_Updater_Settings::get_remote_url() ) !== self::provider() ) {
			return array();
		}
		return VW_Updater_Entitlements::download_credentials();
	}

	private static function updater_binding( array $identity ): string {
		return $identity ? hash( 'sha256', wp_json_encode( $identity ) ) : '';
	}

	private static function inquiry_url( $url ): string {
		$p = is_string( $url ) && strlen( $url ) <= 4096 ? wp_parse_url( $url ) : false;
		$provider = wp_parse_url( self::provider() );
		$path = rtrim( $provider['path'] ?? '', '/' ) . '/wp-admin/admin-post.php';
		if ( ! is_array( $p ) || 'https' !== ( $p['scheme'] ?? '' ) || $provider['host'] !== ( $p['host'] ?? '' ) || $path !== ( $p['path'] ?? '' ) || isset( $p['port'] ) || isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['fragment'] ) ) {
			throw new RuntimeException( 'support_link' );
		}
		parse_str( $p['query'] ?? '', $query );
		if ( 'vws_connect_support' !== ( $query['action'] ?? '' ) || ! is_string( $query['context'] ?? null ) || 1 !== preg_match( '/\A[A-Za-z0-9_-]+\.[a-f0-9]{64}\z/', $query['context'] ) ) {
			throw new RuntimeException( 'support_link' );
		}
		return add_query_arg( array( 'action' => 'vws_connect_support', 'context' => $query['context'] ), self::provider() . '/wp-admin/admin-post.php' );
	}

	private static function render( array $a ): void {
		$d             = self::data();
		$current_token = $d['connection_token'] ?? '';
		$changed = self::updater_changed( $d, self::updater_binding( self::updater() ) );
		if ( $changed ) {
			unset( $d['status'], $d['connection_token'], $d['pending_email'] );
		}
		if ( isset( $d['fingerprint'] ) && ( ! self::valid_token( $current_token ) || hash( 'sha256', $current_token ) !== $d['fingerprint'] ) ) {
			unset( $d['status'] ); }
		$labels = $a['labels'];
		echo '<section class="vws-connect vws-connect-shell"><h2>' . esc_html__( 'Connect to VideoWhisper', 'video-share-vod' ) . '</h2>';
		echo '<p>' . esc_html( $labels['intro'] ) . '</p>';
		$connected = ! empty( $d['connection_token'] );
		$support = 'support' === self::connect_query( 'connect_view' );
		if ( $connected ) self::workflow_tabs( admin_url( self::CONNECT_PAGE ), $support );
		if ( $changed ) {
			/* translators: %1$s: product name. */
			echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( '%1$s: The Updater account changed. Confirm the current account to reconnect this plugin.', 'video-share-vod' ), self::PRODUCT_NAME ) ) . '</p></div>';
		}
		if ( ! empty( $d['revocation_pending'] ) ) {
			echo '<p>' . esc_html( $labels['disconnect_info'] ) . '</p>'; }
		if ( ! empty( $d['error'] ) ) {
			$messages = array(
				'provider_version' => __( 'This CRM has not enabled connections for this product. You can still use the support portal.', 'video-share-vod' ),
				'registration_unavailable' => __( 'The registration form is unavailable. Try again or open VideoWhisper support.', 'video-share-vod' ),
				'registration_changed' => __( 'The registration form changed. Load the latest version before continuing.', 'video-share-vod' ),
			);
			$message = $messages[ $d['error_reason'] ?? '' ] ?? $labels['failure'];
			echo '<div class="notice notice-warning"><p>' . esc_html( self::PRODUCT_NAME . ': ' . $message );
			if ( in_array( $d['error_reason'] ?? '', array( 'provider_version', 'registration_unavailable' ), true ) ) {
				echo ' <a href="https://consult.videowhisper.com/contact-login/">' . esc_html__( 'Sign in to support', 'video-share-vod' ) . '</a>';
			}
			echo '</p></div>';
		}
		if ( $connected && $support ) {
			self::render_support_panel( $a, $d['status'] ?? array() );
			self::policy_links( self::PRODUCT );
			echo '</section>';
			return;
		}
		if ( ! empty( $d['status'] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local markup builder escapes every dynamic field; identifiers/statuses are typed integers.
			echo self::status_html( $a, $d['status'] );
			echo '<p>' . esc_html( sprintf( $labels['checked'], wp_date( 'Y-m-d H:i', (int) ( $d['checked'] ?? 0 ) ) ) ) . '</p>'; }
		if ( ! empty( $d['connection_token'] ) ) {
			self::connected_actions( $a, $d );
		}
		if ( empty( $d['connection_token'] ) ) {
			$updater = self::updater();
			if ( $updater && empty( $d['pending_email'] ) ) {
				echo '<h2>' . esc_html__( 'Use the connected Updater account', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'VideoWhisper Updater has verified this website. You can use that account without requesting another email code.', 'video-share-vod' ) . '</p>';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native nonce and escaped HTML from form().
				echo self::form( $a, 'use_updater' );
				echo '<p><label><input type="checkbox" name="report_plugin" value="1" required> ' . esc_html__( 'I use this plugin and want to share its identity and this website’s URL with VideoWhisper CRM for support.', 'video-share-vod' ) . '</label></p><button type="submit" class="button button-primary">' . esc_html__( 'Connect with Updater', 'video-share-vod' ) . '</button></form>';
				echo '<details' . ( self::connect_query( 'contact' ) || self::saved_registration() ? ' open' : '' ) . '><summary>' . esc_html__( 'Connect by email instead', 'video-share-vod' ) . '</summary>';
			}
			self::connection_forms( $a, $d );
			if ( $updater && empty( $d['pending_email'] ) ) {
				echo '</details>';
			}
		} else {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local markup builder escapes every dynamic field; identifiers/statuses are typed integers.
			echo self::form( $a, 'refresh' ) . '<p><label><input type="checkbox" name="consent" value="1" ' . checked( ! empty( $d['consent'] ), true, false ) . '> ' . esc_html( $labels['consent'] ) . '</label></p><button class="button button-primary">' . esc_html( $labels['refresh'] ) . '</button></form>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local markup builder escapes every dynamic field; identifiers/statuses are typed integers.
			if ( empty( $d['updater_binding'] ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native nonce and escaped HTML from form().
				echo self::form( $a, 'verify' ) . '<p><button class="button">' . esc_html( $labels['verify'] ) . '</button></p></form>';
			}
		}
		if ( ! empty( $d['connection_token'] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local markup builder escapes every dynamic field; identifiers/statuses are typed integers.
			echo self::form( $a, 'disconnect' ) . '<p><button class="button">' . esc_html( $labels['disconnect'] ) . '</button></p></form>'; }
		echo '<p>' . esc_html( $labels['benefit'] ) . '</p>';
		self::policy_links( self::PRODUCT );
		echo '</section>';
	}

	/** Show the next step, retaining separate paths for returning and new contacts. */
	private static function connection_forms( array $adapter, array $data ): void {
		$labels = $adapter['labels'];
		if ( ! empty( $data['pending_email'] ) ) {
			echo '<h2>' . esc_html__( 'Check your email', 'video-share-vod' ) . '</h2><p>' . esc_html__( 'Enter the most recent code from VideoWhisper. Check your spam folder if it has not arrived. To request another code or use a different address, start again.', 'video-share-vod' ) . '</p>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form() escapes dynamic values and creates a native nonce field.
			echo self::form( $adapter, 'confirm' ) . '<p><label>' . esc_html( $labels['pin'] ) . ' <input name="pin" required autocomplete="one-time-code" maxlength="128"></label></p><button class="button button-primary">' . esc_html( $labels['confirm'] ) . '</button></form>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form() escapes dynamic values and creates a native nonce field.
			echo self::form( $adapter, 'restart' ) . '<p><button class="button-link">' . esc_html__( 'Start again', 'video-share-vod' ) . '</button></p></form>';
			return;
		}

		$selected = 'new' === self::connect_query( 'contact' ) ? 'new' : 'existing';
		self::contact_navigation( admin_url( self::CONNECT_PAGE ), $selected );
		echo '<div class="vws-connect-card">';
		if ( 'existing' === $selected ) {
			echo '<h3>' . esc_html__( 'Existing VideoWhisper contact', 'video-share-vod' ) . '</h3>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local shared form renderer escapes its dynamic attributes.
			echo self::form( $adapter, 'login' );
			self::contact_inputs( self::PRODUCT );
			self::email_consent_button( $labels, 'login' );
			echo '<h3>' . esc_html__( 'Already have a code?', 'video-share-vod' ) . '</h3>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local shared form renderer escapes its dynamic attributes.
			echo self::form( $adapter, 'code_login' );
			self::contact_inputs( self::PRODUCT, false, true );
			self::email_consent_button( $labels, 'code_login' );
		} else {
			$registration = self::saved_registration();
			if ( $registration ) self::render_registration( $adapter, $registration );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local shared form renderer escapes its dynamic attributes.
			echo self::form( $adapter, 'load_registration' );
			echo '<p>' . esc_html__( 'Load the registration form from VideoWhisper CRM. This step sends only the product identifier.', 'video-share-vod' ) . '</p><button type="submit" class="button">' . esc_html( $registration ? __( 'Reload registration form', 'video-share-vod' ) : __( 'Load registration form', 'video-share-vod' ) ) . '</button></form>';
		}
		echo '</div>';
	}

	private static function email_and_consent( array $labels, string $operation ): void {
		echo '<p><label>' . esc_html( $labels['email'] ) . ' <input name="email" type="email" autocomplete="email" required maxlength="200"></label></p>';
		self::email_consent_button( $labels, $operation );
	}

	private static function email_consent_button( array $labels, string $operation ): void {
		echo '<p><label><input type="checkbox" required name="consent" value="1"> ' . esc_html( $labels['consent'] ) . '</label></p><p><button class="button button-primary">' . esc_html( $labels[ $operation ] ) . '</button></p></form>';
	}

	private static function registration_key(): string {
		return 'vw_connect_form_video_share_vod_' . get_current_user_id();
	}

	private static function saved_registration(): array {
		$form = get_transient( self::registration_key() );
		return self::valid_registration( $form ) ? $form : array();
	}

	private static function valid_registration( $form ): bool {
		if ( ! is_array( $form ) || ! is_array( $form['fields'] ?? null ) || count( $form['fields'] ) > 60 ||
			! is_string( $form['revision'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $form['revision'] ) ) {
			return false;
		}
		foreach ( array( 'name', 'instructions', 'terms', 'terms_url' ) as $key ) {
			if ( ! is_string( $form[ $key ] ?? null ) || strlen( $form[ $key ] ) > 2048 ) {
				return false;
			}
		}
		foreach ( $form['fields'] as $field ) {
			if ( ! is_array( $field ) || ! in_array( $field['type'] ?? '', array( 'text', 'textarea', 'select', 'multiselect', 'toggle' ), true ) ||
				! is_bool( $field['required'] ?? null ) || ! is_array( $field['options'] ?? null ) || count( $field['options'] ) > 100 ) {
				return false;
			}
			foreach ( array_merge( array( $field['name'] ?? null, $field['instructions'] ?? null, $field['placeholder'] ?? null ), $field['options'] ) as $value ) {
				if ( ! is_string( $value ) || strlen( $value ) > 500 ) {
					return false;
				}
			}
		}
		return array_values( $form['fields'] ) === $form['fields'];
	}

	private static function render_registration( array $adapter, array $form ): void {
		$labels = $adapter['labels'];
		echo '<h2>' . esc_html( $form['name'] ) . '</h2><p>' . esc_html( $form['instructions'] ) . '</p>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native nonce and escaped HTML from form().
		echo self::form( $adapter, 'register' );
		echo '<input type="hidden" name="registration_revision" value="' . esc_attr( $form['revision'] ) . '">';
		echo '<p><label>' . esc_html( $labels['name'] ) . ' <input name="name" autocomplete="name" required minlength="3" maxlength="100"></label></p>';
		foreach ( $form['fields'] as $index => $field ) {
			self::registration_field( $index, $field );
		}
		if ( $form['terms'] || $form['terms_url'] ) {
			echo '<p>' . esc_html( $form['terms'] ) . '</p>';
			if ( $form['terms_url'] ) {
				echo '<p><a href="' . esc_url( $form['terms_url'], array( 'https' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Read the registration terms', 'video-share-vod' ) . '</a></p>';
			}
			echo '<p><label><input type="checkbox" name="registration_terms" value="1" required> ' . esc_html__( 'I accept the registration terms.', 'video-share-vod' ) . '</label></p>';
		}
		self::email_and_consent( $labels, 'register' );
	}

	private static function registration_field( int $index, array $field ): void {
		$name = 'registration_fields[' . $index . ']';
		$required = $field['required'];
		$type = $field['type'];
		if ( 'multiselect' === $type ) {
			echo '<fieldset class="vws-connect-choices"><legend>' . esc_html( $field['name'] ) . '</legend>';
			foreach ( $field['options'] as $choice ) {
				echo '<label><input type="checkbox" name="' . esc_attr( $name . '[]' ) . '" value="' . esc_attr( $choice ) . '"> ' . esc_html( $choice ) . '</label>';
			}
			if ( $required ) echo '<p class="description">' . esc_html__( 'Select at least one option.', 'video-share-vod' ) . '</p>';
			if ( $field['instructions'] ) echo '<p class="description">' . esc_html( $field['instructions'] ) . '</p>';
			echo '</fieldset>';
			return;
		}
		echo '<p><label>' . esc_html( $field['name'] ) . ' ';
		if ( 'select' === $type ) {
			echo '<select name="' . esc_attr( $name ) . '"' . ( $required ? ' required' : '' ) . '>';
			echo '<option value="">' . esc_html__( 'Select an option', 'video-share-vod' ) . '</option>';
			foreach ( $field['options'] as $choice ) {
				echo '<option value="' . esc_attr( $choice ) . '">' . esc_html( $choice ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea name="' . esc_attr( $name ) . '" maxlength="2000" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . ( $required ? ' required' : '' ) . '></textarea>';
		} elseif ( 'toggle' === $type ) {
			echo '<input type="checkbox" value="1" name="' . esc_attr( $name ) . '"' . ( $required ? ' required' : '' ) . '>';
		} else {
			echo '<input type="text" name="' . esc_attr( $name ) . '" maxlength="2000" placeholder="' . esc_attr( $field['placeholder'] ) . '"' . ( $required ? ' required' : '' ) . '>';
		}
		echo '</label>' . ( $field['instructions'] ? '<br><span class="description">' . esc_html( $field['instructions'] ) . '</span>' : '' ) . '</p>';
	}
	/** Verify that registration cannot fall through to a legacy account-creating endpoint. */
	private static function require_contact_only_support( string $product ): void {
		$compatibility = self::request( 'connection/capabilities', array() );
		if ( 'contact_only' !== ( $compatibility['kind'] ?? '' ) || ! is_array( $compatibility['products'] ?? null ) || ! in_array( $product, $compatibility['products'], true ) ) {
			throw new RuntimeException( 'provider_version' );
		}
	}

	private static function connection_body( array $data ): array {
		return array( 'site' => home_url( '/' ), 'plugin' => self::PRODUCT, 'connection_token' => $data['connection_token'] ?? '' );
	}

	private static function bonus_key( $offer ): string {
		if ( ! is_array( $offer ) || ! is_string( $offer['key'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $offer['key'] ) || ! is_int( $offer['days'] ?? null ) || $offer['days'] < 1 || $offer['days'] > 3650 || ! is_string( $offer['name'] ?? null ) || ! is_string( $offer['base_name'] ?? null ) || ! is_int( $offer['account'] ?? null ) ) {
			return '';
		}
		return $offer['key'];
	}

	private static function render_support_panel( array $adapter, array $status ): void {
		echo '<div class="vws-connect-card"><h3>' . esc_html__( 'Support and conversations', 'video-share-vod' ) . '</h3>';
		$links = array( 'conversations_url' => __( 'View previous conversations', 'video-share-vod' ) );
		if ( true === ( $status['support_intake'] ?? false ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The local shared form renderer escapes its dynamic attributes.
			echo self::form( $adapter, 'support' );
			self::support_fields( self::PRODUCT, true );
		} else {
			$links = array( 'support_login_url' => __( 'Sign in and contact support', 'video-share-vod' ) ) + $links;
		}
		foreach ( $links as $key => $label ) {
			$url = $status[ $key ] ?? '';
			$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
			if ( is_array( $parts ) && 'https' === ( $parts['scheme'] ?? '' ) && 'consult.videowhisper.com' === ( $parts['host'] ?? '' ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['port'] ) ) {
				echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
			}
		}
		echo '</div>';
	}

	private static function connected_actions( array $adapter, array $data ): void {
		$status = $data['status'] ?? array();
		$account = $status['site_account'] ?? null;
		if ( is_array( $account ) && is_string( $account['name'] ?? null ) ) {
			/* translators: %1$s: current website account plan. */
			echo '<p>' . esc_html( sprintf( __( 'Website account plan: %1$s', 'video-share-vod' ), $account['name'] ) ) . '</p>';
			if ( is_int( $account['due_at'] ?? null ) && $account['due_at'] > 0 && $account['due_at'] <= 253402300799 ) {
				/* translators: %1$s: localized date of the account deadline. */
				echo '<p>' . esc_html( sprintf( __( 'Account deadline: %1$s', 'video-share-vod' ), wp_date( get_option( 'date_format' ), $account['due_at'] ) ) ) . '</p>';
			}
		}
		$downloads = $status['downloads_login_url'] ?? '';
		$target    = is_string( $downloads ) && strlen( $downloads ) <= 2048 ? wp_parse_url( $downloads ) : false;
		if ( ! is_array( $target ) || 'https' !== ( $target['scheme'] ?? '' ) || 'consult.videowhisper.com' !== ( $target['host'] ?? '' ) || isset( $target['user'] ) || isset( $target['pass'] ) || isset( $target['port'] ) ) {
			$downloads = self::provider() . '/downloads/';
		}
		echo '<h2>' . esc_html__( 'Downloads', 'video-share-vod' ) . '</h2>';
		echo '<p>' . esc_html__( 'Sign in to VideoWhisper Downloads to review and download VideoWhisper Updater. Install and connect the Updater on this website to access Pro plugins included with your plan or trial.', 'video-share-vod' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( $downloads ) . '">' . esc_html__( 'Open VideoWhisper Downloads', 'video-share-vod' ) . '</a></p>';
		$offer = $status['bonus_offer'] ?? null;
		$key = self::bonus_key( $offer );
		echo '<h2>' . esc_html__( 'Bonus Pro trial', 'video-share-vod' ) . '</h2>';
		if ( ! $key ) {
			echo '<p>' . esc_html__( 'An offer appears here when this product and website account qualify. Verify your website to check eligibility.', 'video-share-vod' ) . '</p>';
			return;
		}
		/* translators: 1: bonus plan, 2: trial duration in days, 3: current or free registration plan. */
		$review = sprintf( __( '%1$s offers %2$d days of Pro access for this website. The base account plan is %3$s.', 'video-share-vod' ), $offer['name'], $offer['days'], $offer['base_name'] );
		echo '<p>' . esc_html( $review ) . '</p>';
		echo '<p>' . esc_html__( 'The bonus is free and does not convert to a paid subscription.', 'video-share-vod' ) . '</p>';
		if ( is_array( $offer['included_downloads'] ?? null ) ) {
			$names = array_slice( array_filter( $offer['included_downloads'], 'is_string' ), 0, 20 );
			if ( $names ) {
				/* translators: %1$s: list of plugin names. */
				echo '<p>' . esc_html( sprintf( __( 'Included downloads: %1$s', 'video-share-vod' ), implode( ', ', $names ) ) ) . '</p>';
			}
		}
		if ( ! $offer['account'] ) {
			echo '<p>' . esc_html__( 'Accepting this offer will create a new free account for this website.', 'video-share-vod' ) . '</p>';
		}
		echo '<p>' . esc_html( ! empty( $offer['returns_to_free'] ) ? __( 'At the end of the bonus, the account returns to its base plan and any remaining base trial time resumes.', 'video-share-vod' ) : __( 'At the end of the bonus, the account pauses.', 'video-share-vod' ) ) . '</p>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The form builder escapes all attributes and generates a native nonce.
		echo self::form( $adapter, 'bonus' );
		echo '<input type="hidden" name="offer" value="' . esc_attr( $key ) . '"><p><label><input type="checkbox" name="approve_bonus" value="1" required> ' . esc_html__( 'I approve applying this bonus plan to the website account.', 'video-share-vod' ) . '</label></p><button type="submit" class="button button-primary">' . esc_html__( 'Activate bonus trial', 'video-share-vod' ) . '</button></form>';
	}

	public static function post(): void {
		$input = self::connect_post( 'vws_crm_client_' . self::PRODUCT );
		if ( self::PRODUCT !== ( $input['plugin'] ?? '' ) ) wp_die( '', '', array( 'response' => 400 ) );

		$data = self::data();
		$updater = self::updater();
		$binding = self::updater_binding( $updater );
		if ( self::updater_changed( $data, $binding ) ) {
			unset( $data['connection_token'], $data['status'], $data['pending_email'], $data['updater_binding'], $data['proof_key'], $data['proof_binding'] );
		}
		try {
			self::handle_action( $input, $data, $updater, $binding );
			unset( $data['error'], $data['error_reason'] );
		} catch ( Throwable $e ) {
			$data['error'] = time();
			$reason = $e->getMessage();
			$data['error_reason'] = in_array( $reason, array( 'provider_version', 'registration_unavailable', 'registration_changed' ), true ) ? $reason : '';
		}
		update_option( self::OPTION, $data, false );
		$operation = $input['operation'] ?? '';
		$query = array();
		if ( in_array( $operation, array( 'load_registration', 'register' ), true ) ) $query['contact'] = 'new';
		if ( 'support' === $operation && self::valid_token( $data['connection_token'] ?? '' ) ) $query['connect_view'] = 'support';
		self::redirect_to_connect( $query );
	}

	private static function handle_action( array $input, array &$data, array $updater, string $binding ): void {
		$operation = $input['operation'] ?? '';
		$token = $data['connection_token'] ?? '';
		$connected = self::valid_token( $token );

		if ( 'restart' === $operation && ! $connected ) {
			unset( $data['pending_email'], $data['consent'], $data['status'] );
			return;
		}
		if ( 'load_registration' === $operation && ! $connected && empty( $data['pending_email'] ) ) {
			delete_transient( self::registration_key() );
			$form = self::request( 'connection/registration-form', array( 'client_plugin' => self::PRODUCT ) );
			if ( ! self::valid_registration( $form ) || ! set_transient( self::registration_key(), $form, 15 * MINUTE_IN_SECONDS ) ) {
				throw new RuntimeException( 'registration_unavailable' );
			}
			return;
		}

		if ( in_array( $operation, array( 'snooze', 'hide', 'restore' ), true ) ) {
			// Retain the existing per-user preferences used by older companion screens.
			$key = self::OPTION . '_notice_' . hash( 'sha256', '|' . $token );
			update_user_meta( get_current_user_id(), $key, 'hide' === $operation ? -1 : ( 'snooze' === $operation ? time() + DAY_IN_SECONDS : 0 ) );
			return;
		}

		if ( ! $connected ) {
			self::start_connection( $operation, $input, $data, $updater, $binding );
			return;
		}

		$body = self::connection_body( $data );
		switch ( $operation ) {
			case 'disconnect':
				$disconnected = array( 'revocation_pending' => false, 'connected_before' => true );
				// Stop local requests even if the provider cannot confirm revocation.
				update_option( self::OPTION, $disconnected, false );
				try {
					self::request( 'connection/disconnect', $body );
				} catch ( Throwable $e ) {
					$disconnected['revocation_pending'] = true;
				}
				$data = $disconnected;
				return;

			case 'support':
				if ( empty( $data['consent'] ) || true !== ( $data['status']['support_intake'] ?? false ) ) {
					throw new RuntimeException( 'support_connection' );
				}
				self::redirect_to_support( $body + array( 'main_app' => 1 ) + self::support_payload( $input, self::PRODUCT, true ) );
				return;

			case 'bonus':
				$key = self::bonus_key( $data['status']['bonus_offer'] ?? null );
				if ( ! $key || empty( $data['consent'] ) || '1' !== ( $input['approve_bonus'] ?? '' ) ||
					! is_string( $input['offer'] ?? null ) || ! hash_equals( $key, $input['offer'] ) ) {
					throw new RuntimeException( 'approval' );
				}
				$data['status'] = self::request( 'connection/bonus', $body + array( 'offer' => $key ) );
				break;

			case 'verify':
				if ( empty( $data['consent'] ) || ! empty( $data['updater_binding'] ) ) {
					throw new RuntimeException( 'consent' );
				}
				$fingerprint = hash( 'sha256', $token );
				if ( empty( $data['proof_key'] ) || $fingerprint !== ( $data['proof_binding'] ?? '' ) ) {
					$data['proof_key'] = bin2hex( random_bytes( 32 ) );
					$data['proof_binding'] = $fingerprint;
				}
				update_option( self::OPTION, $data, false );
				$data['status'] = self::request( 'connection/verify', $body + array( 'proof_key' => $data['proof_key'] ) );
				break;

			case 'refresh':
				if ( '1' !== ( $input['consent'] ?? '' ) ) {
					throw new RuntimeException( 'consent' );
				}
				$data['consent'] = time();
				$data['status'] = self::request( 'connection/status', $body );
				break;

			default:
				throw new RuntimeException( 'operation' );
		}
		$data['fingerprint'] = hash( 'sha256', $token );
		$data['checked'] = time();
	}

	private static function start_connection( $operation, array $input, array &$data, array $updater, string $binding ): void {
		if ( in_array( $operation, array( 'login', 'register' ), true ) ) {
			if ( '1' !== ( $input['consent'] ?? '' ) || ! is_string( $input['email'] ?? null ) ||
				strlen( $input['email'] ) > 200 || ! is_email( $input['email'] ) ) {
				throw new RuntimeException( 'consent' );
			}
			$email = sanitize_email( $input['email'] );
			$body = array(
				'email'            => $email,
				'name'             => is_string( $input['name'] ?? null ) ? sanitize_text_field( substr( $input['name'], 0, 400 ) ) : '',
				'client_plugin'    => self::PRODUCT,
				'client_site_url'  => home_url( '/' ),
				'connection_only' => 1,
			);
			if ( 'register' === $operation ) {
				$body += self::registration_submission( $input );
			}
			self::require_contact_only_support( self::PRODUCT );
			self::request( 'remote/' . $operation, $body );
			delete_transient( self::registration_key() );
			$data['pending_email'] = $email;
			$data['consent'] = time();
			unset( $data['revocation_pending'] );
			return;
		}

		if ( in_array( $operation, array( 'confirm', 'code_login' ), true ) ) {
			$email = 'confirm' === $operation ? ( $data['pending_email'] ?? '' ) : ( $input['email'] ?? '' );
			$consent = 'confirm' === $operation ? ! empty( $data['consent'] ) : '1' === ( $input['consent'] ?? '' );
			if ( ! $consent || ! is_string( $email ) || strlen( $email ) > 200 || ! is_email( $email ) ||
				! is_string( $input['pin'] ?? null ) || '' === $input['pin'] || strlen( $input['pin'] ) > 128 ) {
				throw new RuntimeException( 'confirmation' );
			}
			self::require_contact_only_support( self::PRODUCT );
			$result = self::request(
				'remote/confirm',
				array(
					'email'            => sanitize_email( $email ),
					'pin'              => $input['pin'],
					'client_plugin'    => self::PRODUCT,
					'client_site_url'  => home_url( '/' ),
					'connection_only' => 1,
				)
			);
		} elseif ( 'use_updater' === $operation ) {
			if ( '1' !== ( $input['report_plugin'] ?? '' ) || ! $updater ||
				true !== ( self::request( 'connection/capabilities', array() )['updater_connection'] ?? false ) ) {
				throw new RuntimeException( 'updater_consent' );
			}
			$result = self::request(
				'connection/updater',
				array(
					'site'          => home_url( '/' ),
					'plugin'        => self::PRODUCT,
					'account_id'    => $updater['pro_account_id'],
					'credential'    => $updater['pro_credential'],
					'report_plugin' => true,
				)
			);
			if ( ! hash_equals( $binding, self::updater_binding( self::updater() ) ) ) {
				throw new RuntimeException( 'updater_identity' );
			}
		} else {
			throw new RuntimeException( 'operation' );
		}

		$token = $result['connection_token'] ?? null;
		if ( ! self::valid_token( $token ) ) {
			throw new RuntimeException( 'scope' );
		}

		unset( $data['pending_email'], $data['status'], $data['proof_key'], $data['proof_binding'], $data['revocation_pending'], $data['attempted'] );
		if ( 'use_updater' === $operation ) {
			$data['updater_binding'] = $binding;
		}
		$data['consent'] = time();
		$data['connection_token'] = $token;
		$data['connected_before'] = true;
		$data['fingerprint'] = hash( 'sha256', $token );
		$data['status'] = self::request( 'connection/status', self::connection_body( $data ) );
		$data['checked'] = time();
	}

	private static function registration_submission( array $input ): array {
		$form = self::saved_registration();
		if ( ! $form || ( $input['registration_revision'] ?? '' ) !== $form['revision'] ) {
			throw new RuntimeException( 'registration_changed' );
		}
		$terms = $input['registration_terms'] ?? '';
		if ( ( $form['terms'] || $form['terms_url'] ) && '1' !== $terms ) {
			throw new RuntimeException( 'registration_terms' );
		}
		$values = $input['registration_fields'] ?? array();
		if ( ! is_array( $values ) || array_diff_key( $values, $form['fields'] ) ) {
			throw new RuntimeException( 'registration_fields' );
		}
		$fields = array();
		foreach ( $values as $index => $value ) {
			$field = $form['fields'][ $index ];
			if ( 'multiselect' === $field['type'] && is_array( $value ) && count( $value ) <= count( $field['options'] ) ) {
				foreach ( $value as $choice ) {
					if ( ! in_array( $choice, $field['options'], true ) ) {
						throw new RuntimeException( 'registration_fields' );
					}
				}
				$fields[ $field['name'] ] = array_values( $value );
			} elseif ( 'multiselect' !== $field['type'] && is_string( $value ) && strlen( $value ) <= 2000 ) {
				$fields[ $field['name'] ] = sanitize_textarea_field( $value );
			} else {
				throw new RuntimeException( 'registration_fields' );
			}
		}
		return array(
			'registration_revision' => $form['revision'],
			'registration_terms'    => '1' === $terms ? '1' : '',
			'fields'                => $fields,
		);
	}

	private static function redirect_to_support( array $body ): void {
		$result = self::request( 'connection/support', $body );
		$url = isset( $result['review_url'] )
			? self::modern_review_url( $result['review_url'] )
			: self::inquiry_url( $result['inquiry_url'] ?? null );
		self::redirect_review( $url );
	}

	private static function updater_changed( array $data, string $binding ): bool {
		return ! empty( $data['updater_binding'] ) && $binding !== $data['updater_binding'];
	}

	/** Refresh only with the site's existing consent and current product session. */
	public static function refresh(): void {
		$original = get_option( self::OPTION, array() );
		$data = self::validate_saved( $original );
		$token = $data['connection_token'] ?? '';
		if ( empty( $data['consent'] ) || ! self::valid_token( $token ) ||
			(int) ( $data['attempted'] ?? 0 ) > time() - HOUR_IN_SECONDS ||
			self::updater_changed( $data, self::updater_binding( self::updater() ) ) ) {
			return;
		}
		$fingerprint = hash( 'sha256', $token );
		if ( $fingerprint !== ( $data['fingerprint'] ?? '' ) ) {
			unset( $data['status'], $data['checked'] );
		}
		$data['attempted'] = time();
		$data['fingerprint'] = $fingerprint;
		try {
			$data['status'] = self::request( 'connection/status', self::connection_body( $data ) );
			$data['checked'] = time();
			unset( $data['error'] );
		} catch ( Throwable $e ) {
			$data['error'] = time();
		}
		// A completed request must not restore a session changed or disconnected while it ran.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare and update in one statement, then invalidate the option cache.
		$updated = $wpdb->update(
			$wpdb->options,
			array( 'option_value' => maybe_serialize( $data ) ),
			array( 'option_name' => self::OPTION, 'option_value' => maybe_serialize( $original ) ),
			array( '%s' ),
			array( '%s', '%s' )
		);
		if ( 1 === $updated ) {
			wp_cache_delete( self::OPTION, 'options' );
			if ( isset( wp_load_alloptions()[ self::OPTION ] ) ) {
				wp_cache_delete( 'alloptions', 'options' );
			}
		}
	}
}
