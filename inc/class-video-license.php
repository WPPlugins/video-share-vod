<?php
/** Editorial license and attribution for native videos and Short Drama episodes. */
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Video_License {
	const META = '_vwvs_video_license_v1';

	public static function boot() {
		add_action( 'add_meta_boxes', array( self::class, 'add_box' ), 10, 2 );
		add_action( 'save_post', array( self::class, 'save_editor' ), 10, 2 );
		add_action( 'admin_notices', array( self::class, 'editor_notice' ) );
	}

	public static function policies() {
		return array(
			'always'   => __( 'Always, when provided', 'video-share-vod' ),
			'required' => __( 'When required', 'video-share-vod' ),
			'never'    => __( 'Never', 'video-share-vod' ),
		);
	}

	public static function policy( $value ) {
		return in_array( $value, array( 'always', 'required', 'never' ), true ) ? $value : 'required';
	}

	private static function fields() {
		return array(
			'label'           => array( __( 'License label', 'video-share-vod' ), 120, 'text' ),
			'license_url'     => array( __( 'License URL', 'video-share-vod' ), 2048, 'url' ),
			'credit'          => array( __( 'Attribution text', 'video-share-vod' ), 240, 'text' ),
			'attribution_url' => array( __( 'Attribution or source URL', 'video-share-vod' ), 2048, 'url' ),
			'changes'         => array( __( 'Changes made', 'video-share-vod' ), 500, 'textarea' ),
		);
	}

	private static function video( $post ) {
		return $post instanceof \WP_Post && $post->post_type === ( \VWvideoShare::getOptions()['custom_post'] ?? 'video' );
	}

	private static function editable( $post ) {
		return self::video( $post ) && current_user_can( 'edit_post', $post->ID ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) );
	}

	private static function read( $id ) {
		$record = get_post_meta( $id, self::META, true );
		return is_array( $record ) ? array_filter( $record, 'is_string' ) : array();
	}

	private static function clean_url( $value ) {
		$url = sanitize_url( $value, array( 'http', 'https' ) );
		$parts = wp_parse_url( $url );
		return $parts && isset( $parts['scheme'], $parts['host'] ) && '' !== $parts['host'] && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ? $url : '';
	}

	private static function validate( $fields ) {
		$mode = $fields['mode'] ?? null;
		if ( ! in_array( $mode, array( 'none', 'optional', 'required' ), true ) ) {
			return new \WP_Error( 'vwvs_license_mode', __( 'Choose how attribution applies to this video.', 'video-share-vod' ) );
		}
		if ( 'none' === $mode ) {
			return array();
		}
		$record = array( 'mode' => $mode );
		foreach ( self::fields() as $key => list( , $max, $type ) ) {
			$value = $fields[ $key ] ?? '';
			if ( ! is_string( $value ) || strlen( $value ) > 4 * $max ) {
				return new \WP_Error( 'vwvs_license_field', __( 'A license field is invalid or too long. Review the license information and save again.', 'video-share-vod' ) );
			}
			$value = trim( $value );
			if ( 'url' === $type ) {
				$clean = self::clean_url( $value );
				if ( '' !== $value && '' === $clean ) {
					return new \WP_Error( 'vwvs_license_url', __( 'Enter a complete HTTP or HTTPS link for the license and attribution URLs you provide.', 'video-share-vod' ) );
				}
			} else {
				$clean = 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			}
			if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $clean ) : strlen( $clean ) ) > $max ) {
				return new \WP_Error( 'vwvs_license_field', __( 'A license field is invalid or too long. Review the license information and save again.', 'video-share-vod' ) );
			}
			$record[ $key ] = $clean;
		}
		if ( 'required' === $mode && ( '' === $record['label'] || '' === $record['attribution_url'] ) ) {
			return new \WP_Error( 'vwvs_license_required', __( 'A license label and attribution or source URL are required for this video.', 'video-share-vod' ) );
		}
		return $record;
	}

	/** Native editor and trusted local workflows use the same validated write. */
	public static function save( $post, array $fields ) {
		if ( ! self::editable( $post ) ) {
			return new \WP_Error( 'vwvs_license_permission', __( 'You cannot edit the license information for this video.', 'video-share-vod' ) );
		}
		$record = self::validate( $fields );
		if ( is_wp_error( $record ) ) {
			return $record;
		}
		if ( ! $record ) {
			delete_post_meta( $post->ID, self::META );
		} else {
			update_post_meta( $post->ID, self::META, wp_slash( $record ) );
		}
		return $record === self::read( $post->ID ) ? true : new \WP_Error( 'vwvs_license_save', __( 'The license information could not be saved.', 'video-share-vod' ) );
	}

	public static function add_box( $type, $post ) {
		if ( self::editable( $post ) ) {
			add_meta_box( 'vwvs-video-license', __( 'Video license and attribution', 'video-share-vod' ), array( self::class, 'box' ), $type );
		}
	}

	public static function box( $post ) {
		$record = self::read( $post->ID );
		wp_nonce_field( 'vwvs_video_license_' . $post->ID, 'vwvs_license_nonce' );
		?>
		<p><label for="vwvs-license-mode"><?php esc_html_e( 'Attribution requirement', 'video-share-vod' ); ?></label>
			<select id="vwvs-license-mode" name="vwvs_license[mode]">
				<option value="none" <?php selected( $record['mode'] ?? 'none', 'none' ); ?>><?php esc_html_e( 'No license information', 'video-share-vod' ); ?></option>
				<option value="optional" <?php selected( $record['mode'] ?? '', 'optional' ); ?>><?php esc_html_e( 'Attribution optional', 'video-share-vod' ); ?></option>
				<option value="required" <?php selected( $record['mode'] ?? '', 'required' ); ?>><?php esc_html_e( 'Attribution required', 'video-share-vod' ); ?></option>
			</select>
		</p>
		<p class="description"><?php esc_html_e( 'Required attribution needs a license label and an attribution or source URL. Add the license URL, credited name, and a description of changes whenever your license calls for them.', 'video-share-vod' ); ?></p>
		<?php foreach ( self::fields() as $key => list( $label, $max, $type ) ) : ?>
			<p><label for="<?php echo esc_attr( 'vwvs-license-' . $key ); ?>"><?php echo esc_html( $label ); ?></label><br>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea class="large-text" id="<?php echo esc_attr( 'vwvs-license-' . $key ); ?>" name="<?php echo esc_attr( 'vwvs_license[' . $key . ']' ); ?>" maxlength="<?php echo esc_attr( $max ); ?>" rows="2"><?php echo esc_textarea( $record[ $key ] ?? '' ); ?></textarea>
			<?php else : ?>
				<input class="large-text" type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( 'vwvs-license-' . $key ); ?>" name="<?php echo esc_attr( 'vwvs_license[' . $key . ']' ); ?>" maxlength="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( $record[ $key ] ?? '' ); ?>">
			<?php endif; ?>
			</p>
		<?php endforeach;
	}

	private static function notice_key( $id ) {
		return 'vwvs_license_notice_' . get_current_user_id() . '_' . $id;
	}

	public static function save_editor( $id, $post ) {
		if ( ! self::editable( $post ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$nonce = isset( $_POST['vwvs_license_nonce'] ) && is_string( $_POST['vwvs_license_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwvs_license_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'vwvs_video_license_' . $id ) || ! isset( $_POST['vwvs_license'] ) || ! is_array( $_POST['vwvs_license'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate each field before saving.
		$result = self::save( $post, wp_unslash( $_POST['vwvs_license'] ) );
		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key( $id ), $result->get_error_message(), MINUTE_IN_SECONDS );
		} else {
			delete_transient( self::notice_key( $id ) );
		}
	}

	public static function editor_notice() {
		global $post;
		if ( ! self::editable( $post ) ) {
			return;
		}
		$key = self::notice_key( $post->ID );
		$message = get_transient( $key );
		if ( is_string( $message ) && '' !== $message ) {
			delete_transient( $key );
			echo '<div class="notice notice-error"><p><strong>Video Share VOD:</strong> ' . esc_html( $message ) . ' <a href="#vwvs-video-license">' . esc_html__( 'Review video license fields', 'video-share-vod' ) . '</a></p></div>';
		}
	}

	/** Keep editorial text literal when a theme processes shortcodes after the content filter. */
	private static function literal( $escaped ) {
		return strtr( $escaped, array( '[' => '&#91;', ']' => '&#93;' ) );
	}

	private static function link( $text, $url ) {
		$text = self::literal( esc_html( $text ) );
		return $url ? '<a href="' . self::literal( esc_url( $url, array( 'http', 'https' ) ) ) . '">' . $text . '</a>' : $text;
	}

	public static function render( $post, $options ) {
		$policy = self::policy( $options['videoLicenseDisplay'] ?? '' );
		if ( 'never' === $policy || ! self::video( $post ) ) {
			return '';
		}
		$record = self::read( $post->ID );
		if ( ! $record || ( 'required' === $policy && 'required' !== ( $record['mode'] ?? '' ) )
			|| ( 'publish' !== $post->post_status && ! self::editable( $post ) )
			|| '' !== \VWvideoShare::video_access_error( $post, $options ) ) {
			return '';
		}

		$license_url = self::clean_url( $record['license_url'] ?? '' );
		$source_url  = self::clean_url( $record['attribution_url'] ?? '' );
		$label       = $record['label'] ?? '';
		$credit      = $record['credit'] ?? '';
		$changes     = $record['changes'] ?? '';
		$details     = '';

		if ( $label || $license_url ) {
			$details .= '<dt>' . esc_html__( 'License', 'video-share-vod' ) . '</dt><dd>' . self::link( $label ?: __( 'License terms', 'video-share-vod' ), $license_url ) . '</dd>';
		}
		if ( $credit || $source_url ) {
			$details .= '<dt>' . esc_html__( 'Attribution', 'video-share-vod' ) . '</dt><dd>' . self::link( $credit ?: __( 'View the source', 'video-share-vod' ), $source_url ) . '</dd>';
		}
		if ( $changes ) {
			$details .= '<dt>' . esc_html__( 'Changes made', 'video-share-vod' ) . '</dt><dd>' . self::literal( esc_html( $changes ) ) . '</dd>';
		}
		return $details ? '<aside class="vwvs-video-license" aria-label="' . esc_attr__( 'Video license and attribution', 'video-share-vod' ) . '"><dl>' . $details . '</dl></aside>' : '';
	}
}

Video_License::boot();
