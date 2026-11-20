<?php
/**
 * Optional native Connect entry and local reminder.
 *
 * @package VideoWhisper
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'VideoWhisper_Connect_Entry_V1', false ) ) {
	final class VideoWhisper_Connect_Entry_V1 {

		public static function register( string $slug, string $url, string $file, callable $labels, bool $theme = false ): void {
			$installed = 'videowhisper_connect_first_' . str_replace( '-', '_', $slug );
			$record    = static function () use ( $installed ) {
				if ( ! get_option( $installed ) ) {
					add_option( $installed, time(), '', false );
				}
			};
			if ( $theme ) {
				add_action( 'after_switch_theme', $record );
			} else {
				register_activation_hook( $file, $record );
			}
			add_filter(
				'videowhisper_connect_url_v1',
				static function ( $previous, $product ) use ( $slug, $url ) {
					return $slug === $product ? admin_url( $url ) : $previous;
				},
				10,
				2
			);
			add_action( 'admin_init', $record );
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $screen );
			$page_slug  = $screen['page'] ?? '';
			$action     = 'videowhisper_connect_reminder_' . $slug;
			$preference = 'videowhisper_connect_notice_' . $slug . '_' . get_current_blog_id();
			add_action(
				'admin_post_' . $action,
				static function () use ( $action, $preference, $url ) {
					if ( ! current_user_can( 'manage_options' ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
						wp_die( '', '', array( 'response' => 403 ) );
					}
					check_admin_referer( $action );
					$choice  = isset( $_POST['period'] ) && is_string( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : '';
					$periods = array(
						'day'     => time() + DAY_IN_SECONDS,
						'week'    => time() + WEEK_IN_SECONDS,
						'forever' => -1,
					);
					if ( isset( $periods[ $choice ] ) ) {
						update_user_meta( get_current_user_id(), $preference, $periods[ $choice ] );
					}
					wp_safe_redirect( wp_get_referer() ?: admin_url( $url ), 303 );
					exit;
				}
			);
			add_action(
				'admin_notices',
				static function () use ( $slug, $url, $labels, $installed, $preference, $action, $page_slug ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
					$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only settings page selection.
					$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
					if ( ! current_user_can( 'manage_options' ) || 'connect' === $tab || ! $page_slug || $page_slug !== $page ) {
						return;
					}
					$since           = (int) get_option( $installed );
					$dismissed_until = (int) get_user_meta( get_current_user_id(), $preference, true );
					$connection      = get_option( 'vws_crm_client_' . str_replace( '-', '_', $slug ), array() );
					if ( ! $since || time() - $since < DAY_IN_SECONDS || -1 === $dismissed_until || $dismissed_until > time() || ! empty( $connection['connected_before'] ) || ! empty( $connection['connection_token'] ) ) {
						return;
					}
					$l = $labels();
					echo '<div class="notice notice-info"><p>' . esc_html( $l['notice'] ) . ' <a href="' . esc_url( admin_url( $url ) ) . '">' . esc_html( $l['connect'] ) . '</a></p>';
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
					wp_nonce_field( $action );
					echo '<p>';
					foreach ( array( 'day', 'week', 'forever' ) as $choice ) {
						echo '<button type="submit" class="button" name="period" value="' . esc_attr( $choice ) . '">' . esc_html( $l[ $choice ] ) . '</button> ';
					}
					echo '</p></form></div>';
				}
			);
		}

		public static function render( string $slug, string $benefit, string $setup, string $setup_label ): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			echo '<p>' . esc_html( $benefit ) . '</p>';
			if ( apply_filters( 'videowhisper_connect_available_v1', false, $slug ) ) {
				do_action( 'videowhisper_connect_render_v1', $slug );
				return;
			}
			echo '<p>' . esc_html( $setup ) . '</p><p><a class="button" href="https://consult.videowhisper.com/crm-connection/">' . esc_html( $setup_label ) . '</a></p>';
		}
	}
}
