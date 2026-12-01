<?php
namespace VideoWhisper\VideoShareVOD;

use VideoWhisper\Media\Jobs_V1 as Jobs;
use VideoWhisper\Media\Private_Origin_V1 as Origin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Import_Inbox_Admin {
	const PAGE = 'vwvod-import-inbox';

	private static array|\WP_Error|null $review = null;
	private static array|\WP_Error|null $outcome = null;
	private static array|\WP_Error|null $series_review = null;
	private static array|\WP_Error|null $series_result = null;

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 35 );
	}

	public static function menu(): void {
		$hook = add_submenu_page(
			'video-share',
			__( 'Import Inbox', 'video-share-vod' ),
			__( 'Import Inbox', 'video-share-vod' ),
			'manage_options',
			self::PAGE,
			array( self::class, 'screen' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( self::class, 'handle' ) );
		}
	}

	private static function notice( string $message, bool $error = false, string $url = '', string $label = '' ): void {
		printf(
			'<div class="notice %1$s"><p><strong>Video Share VOD:</strong> %2$s %3$s</p></div>',
			$error ? 'notice-warning' : 'notice-info',
			esc_html( $message ),
			$url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' : ''
		);
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	private static function post( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read the action to select its nonce. Every payload field is read after that action's nonce check.
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function selected(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the nonce-verified review branch calls this helper. The review validates the selected values.
		$rows = isset( $_POST['imports'] ) && is_array( $_POST['imports'] ) ? wp_unslash( $_POST['imports'] ) : array();
		return array_filter( $rows, static fn( $row, $key ) => is_string( $key ) && 1 === preg_match( '/\A[a-f0-9]{64}\z/', $key ) && is_array( $row ) && '1' === ( $row['selected'] ?? null ), ARRAY_FILTER_USE_BOTH );
	}

	public static function handle(): void {
		if ( ! Import_Inbox::allowed() ) {
			wp_die( esc_html__( 'Video Share VOD: You need permission to manage and create videos.', 'video-share-vod' ), '', array( 'response' => 403 ) );
		}
		// Each action has a separate nonce. Review and queue are confined to the native admin screen.
		$action = self::post( 'vwvod_action' );
		if ( 'series_review' === $action ) {
			check_admin_referer( Series_Assignment_V1::nonce_action( 'review' ) );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate each chosen job ID and position in the series service.
			$selected = isset( $_POST['series_selected'] ) && is_array( $_POST['series_selected'] ) ? wp_unslash( $_POST['series_selected'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Positions are bounded positive integers in Series_Assignment_V1::review.
			$positions = isset( $_POST['series_position'] ) && is_array( $_POST['series_position'] ) ? wp_unslash( $_POST['series_position'] ) : array();
			$rows = array_intersect_key( $positions, $selected );
			if ( count( $rows ) !== count( $selected ) ) { $rows = array(); }
			self::$series_review = Series_Assignment_V1::review( self::post( 'series_target' ), self::post( 'series_title' ), $rows, self::post( '_wpnonce' ) );
		} elseif ( 'series_apply' === $action ) {
			check_admin_referer( Series_Assignment_V1::nonce_action( 'apply' ) );
			self::$series_result = Series_Assignment_V1::apply( self::post( 'series_token' ), self::post( '_wpnonce' ) );
		} elseif ( in_array( $action, array( 'review', 'manifest' ), true ) ) {
			check_admin_referer( 'vwvod_inbox_review' );
			$promotions = Origin::tools() && '1' === self::post( 'promotions' );
			if ( 'manifest' === $action ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The service decodes the bounded JSON and validates each field.
				$manifest = isset( $_POST['manifest'] ) && is_string( $_POST['manifest'] ) ? wp_unslash( $_POST['manifest'] ) : '';
				self::$review = Import_Inbox::review_manifest( $manifest, $promotions );
			} else {
				self::$review = Import_Inbox::review( self::selected(), $promotions );
			}
		} elseif ( 'queue' === $action ) {
			check_admin_referer( 'vwvod_inbox_queue' );
			self::$outcome = Import_Inbox::queue( self::post( 'review_token' ) );
		} elseif ( 'retry' === $action ) {
			$id = absint( self::post( 'job_id' ) );
			check_admin_referer( 'vwvod_inbox_retry_' . $id );
			$job = Jobs::get( $id );
			if ( $job && Import_Inbox::JOB === $job['kind'] && get_current_user_id() === $job['owner_id'] && ! is_wp_error( Jobs::retry( $id ) ) ) {
				self::$outcome = array();
			} else {
				self::$outcome = new \WP_Error( 'retry', __( 'This import cannot be retried from your account.', 'video-share-vod' ) );
			}
		}
	}

	public static function screen(): void {
		$review = self::$review;
		$outcome = self::$outcome;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import Inbox', 'video-share-vod' ); ?></h1>
			<p><?php esc_html_e( 'Create video drafts from completed MP4 uploads in a private server folder. Review the titles and descriptions before queuing the batch.', 'video-share-vod' ); ?></p>
			<details id="vwvs-private-inbox-setup"<?php echo Import_Inbox::configured() ? '' : ' open'; ?>>
				<summary><?php esc_html_e( 'Set up the private inbox', 'video-share-vod' ); ?></summary>
				<ol>
					<li><?php esc_html_e( 'Create two separate directories outside all public web paths. Give the WordPress PHP account read access to the inbox and read/write access to the private media directory.', 'video-share-vod' ); ?></li>
					<li><?php esc_html_e( 'Ask your host to add these constants to wp-config.php. Replace the example paths with your account’s absolute paths.', 'video-share-vod' ); ?>
						<pre><?php echo esc_html( "define( 'VW_VOD_IMPORT_INBOX', '/home/account/vod-inbox' );\ndefine( 'VIDEOWHISPER_PRIVATE_MEDIA_ROOT', '/home/account/vod-private' );" ); ?></pre></li>
					<li><?php esc_html_e( 'Transfer complete H.264 MP4 files to the inbox using your hosting file manager or SFTP. On multisite, use a site-ID subfolder in the inbox for each site.', 'video-share-vod' ); ?></li>
				</ol>
				<p><?php esc_html_e( 'Imports keep the source file and create a private video draft. Any publication, pricing or public preview is reviewed separately.', 'video-share-vod' ); ?></p>
			</details>
			<?php
			if ( is_array( self::$series_review ) ) {
				self::series_preview( self::$series_review );
				echo '</div>';
				return;
			}
			if ( Series_Assignment_V1::available() ) {
				echo '<p><a class="button" href="#vwvod-series-assignment">' . esc_html__( 'Assign drafts to a series', 'video-share-vod' ) . '</a></p>';
			}
			foreach ( array( $review, $outcome, self::$series_review, self::$series_result ) as $result ) {
				if ( is_wp_error( $result ) ) {
					self::notice( $result->get_error_message(), true );
				}
			}
			if ( is_array( self::$series_result ) ) {
				/* translators: %s: Number of assigned draft episodes. */
				$message = _n( '%s draft assigned to the series.', '%s drafts assigned to the series.', self::$series_result['count'], 'video-share-vod' );
				self::notice( sprintf( $message, number_format_i18n( self::$series_result['count'] ) ), false, add_query_arg( 'series', self::$series_result['series'], admin_url( 'admin.php?page=vwvs-short-drama' ) ), __( 'Open series editor', 'video-share-vod' ) );
			}
			if ( is_array( $outcome ) ) {
				self::notice( __( 'Import jobs submitted. Check Recent imports for results.', 'video-share-vod' ) );
				foreach ( $outcome as $row ) {
					if ( ! $row['id'] ) {
						/* translators: %s: file name. */
						self::notice( sprintf( __( 'Could not queue %s. Review its job history before retrying.', 'video-share-vod' ), $row['name'] ), true );
					} elseif ( $row['earlier'] ) {
						/* translators: 1: name of the selected file, 2: existing import job number. */
						self::notice( sprintf( __( '%1$s matches the video on job %2$d. Its earlier review and title are retained.', 'video-share-vod' ), $row['name'], $row['id'] ) );
					}
				}
			}
			if ( is_array( $review ) ) {
				self::review( $review );
			} else {
				self::files();
			}
			self::jobs();
			if ( Series_Assignment_V1::available() ) {
				self::series_form();
			}
			?>
			<h2><?php esc_html_e( 'Organize and publish', 'video-share-vod' ); ?></h2>
			<p><?php esc_html_e( 'Use the Short Drama series screen for further editing. Review playback, publication, and any pricing separately in the native editors.', 'video-share-vod' ); ?></p>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=vwvs-short-drama' ) ); ?>"><?php esc_html_e( 'Open Short Drama series', 'video-share-vod' ); ?></a></p>
		</div>
		<?php
	}

	private static function series_form(): void {
		$drafts = Series_Assignment_V1::drafts();
		?>
		<section id="vwvod-series-assignment">
			<h2><?php esc_html_e( 'Assign drafts to a series', 'video-share-vod' ); ?></h2>
			<p><?php esc_html_e( 'Review the order of up to eight imported drafts. New series start private. When adding to an existing series, your drafts follow its current last episode.', 'video-share-vod' ); ?></p>
			<?php if ( ! $drafts ) : ?>
				<p><?php esc_html_e( 'Completed imports that are still drafts will appear here.', 'video-share-vod' ); ?></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( self::url() ); ?>">
					<?php wp_nonce_field( Series_Assignment_V1::nonce_action( 'review' ) ); ?>
					<input type="hidden" name="vwvod_action" value="series_review">
					<p><label for="vwvod-series-target"><?php esc_html_e( 'Series', 'video-share-vod' ); ?></label>
					<select id="vwvod-series-target" name="series_target">
						<option value="0"><?php esc_html_e( 'Create a new private series', 'video-share-vod' ); ?></option>
						<?php foreach ( Series_Assignment_V1::targets() as $term ) : ?>
							<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select></p>
					<p><label for="vwvod-series-title"><?php esc_html_e( 'New series title', 'video-share-vod' ); ?></label>
					<input type="text" name="series_title" id="vwvod-series-title" class="regular-text" maxlength="160"></p>
					<table class="widefat striped">
						<thead><tr><th scope="col"><?php esc_html_e( 'Include draft', 'video-share-vod' ); ?></th><th scope="col"><?php esc_html_e( 'Position in batch', 'video-share-vod' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $drafts as $index => $draft ) : ?>
							<tr>
								<td><label><input type="checkbox" name="series_selected[<?php echo esc_attr( $draft['job'] ); ?>]" value="1"> <?php echo esc_html( $draft['title'] ); ?></label></td>
								<td><input type="number" min="1" max="9999" name="series_position[<?php echo esc_attr( $draft['job'] ); ?>]" value="<?php echo esc_attr( $index + 1 ); ?>" aria-label="<?php esc_attr_e( 'Position in batch', 'video-share-vod' ); ?>"></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php submit_button( __( 'Review series assignment', 'video-share-vod' ), 'secondary' ); ?>
				</form>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function series_preview( array $review ): void {
		?>
		<h2><?php esc_html_e( 'Review series assignment', 'video-share-vod' ); ?></h2>
		<h3><?php echo esc_html( $review['title'] ); ?></h3>
		<p><?php echo esc_html( $review['public'] ? __( 'The series stays public. The new episodes stay as drafts.', 'video-share-vod' ) : __( 'The series and new episodes stay private until you publish them separately.', 'video-share-vod' ) ); ?></p>
		<ol>
			<?php foreach ( $review['prior'] as $id ) : ?>
				<li><?php echo esc_html( current_user_can( 'read_post', $id ) ? get_the_title( $id ) : __( 'Existing episode', 'video-share-vod' ) ); ?></li>
			<?php endforeach; ?>
			<?php foreach ( $review['drafts'] as $draft ) : ?>
				<li><strong><?php echo esc_html( $draft['title'] ); ?></strong></li>
			<?php endforeach; ?>
		</ol>
		<form method="post" action="<?php echo esc_url( self::url() ); ?>">
			<?php wp_nonce_field( Series_Assignment_V1::nonce_action( 'apply' ) ); ?>
			<input type="hidden" name="vwvod_action" value="series_apply">
			<input type="hidden" name="series_token" value="<?php echo esc_attr( $review['token'] ); ?>">
			<?php submit_button( __( 'Confirm episode order', 'video-share-vod' ), 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( self::url() . '#vwvod-series-assignment' ); ?>"><?php esc_html_e( 'Return to draft selection', 'video-share-vod' ); ?></a>
		</form>
		<?php
	}

	private static function files(): void {
		$files = Import_Inbox::inventory();
		echo '<h2>' . esc_html__( '1. Choose uploads', 'video-share-vod' ) . '</h2>';
		if ( is_wp_error( $files ) ) {
			self::notice( $files->get_error_message(), true );
			return;
		}
		if ( ! $files ) {
			echo '<p>' . esc_html__( 'No eligible uploads found. Transfer H.264 MP4 files with AAC audio, wait 15 seconds after the transfer completes, then refresh.', 'video-share-vod' ) . '</p>';
			return;
		}
		?>
		<p><?php esc_html_e( 'Choose up to eight files per batch. This inbox shows the first 30 eligible uploads by file name. Use a unique episode number for each draft.', 'video-share-vod' ); ?></p>
		<form method="post" action="<?php echo esc_url( self::url() ); ?>">
			<?php wp_nonce_field( 'vwvod_inbox_review' ); ?>
			<input type="hidden" name="vwvod_action" value="review">
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Include file', 'video-share-vod' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Episode', 'video-share-vod' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Title', 'video-share-vod' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Description and credits', 'video-share-vod' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$number = 0;
				foreach ( $files as $id => $file ) :
					$prefix = 'imports[' . $id . ']';
					$number++;
					?>
					<tr>
						<td><label><input type="checkbox" value="1" name="<?php echo esc_attr( $prefix . '[selected]' ); ?>"> <?php echo esc_html( $file['name'] ); ?></label><br>
							<small><?php echo esc_html( size_format( $file['bytes'], 1 ) ); ?></small></td>
						<td><input type="number" min="1" max="9999" name="<?php echo esc_attr( $prefix . '[episode]' ); ?>" value="<?php echo esc_attr( $number ); ?>" aria-label="<?php esc_attr_e( 'Episode number', 'video-share-vod' ); ?>"></td>
						<td><input type="text" class="regular-text" maxlength="200" name="<?php echo esc_attr( $prefix . '[title]' ); ?>" value="<?php echo esc_attr( pathinfo( $file['name'], PATHINFO_FILENAME ) ); ?>" aria-label="<?php esc_attr_e( 'Episode title', 'video-share-vod' ); ?>"></td>
						<td><textarea class="large-text" maxlength="4000" rows="2" name="<?php echo esc_attr( $prefix . '[description]' ); ?>" aria-label="<?php esc_attr_e( 'Episode description and credits', 'video-share-vod' ); ?>"></textarea></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( Origin::tools() ) : ?>
				<p><label><input type="checkbox" name="promotions" value="1"> <?php esc_html_e( 'Prepare private poster and preview for review', 'video-share-vod' ); ?></label></p>
			<?php endif; ?>
			<?php submit_button( __( 'Review batch', 'video-share-vod' ) ); ?>
		</form>
		<details>
			<summary><?php esc_html_e( 'Review an episode manifest', 'video-share-vod' ); ?></summary>
			<form method="post" action="<?php echo esc_url( self::url() ); ?>">
				<?php wp_nonce_field( 'vwvod_inbox_review' ); ?>
				<input type="hidden" name="vwvod_action" value="manifest">
				<p><label for="vwvod-inbox-manifest"><?php esc_html_e( 'Paste a JSON list with the uploaded file name, episode number, title and optional description for each item.', 'video-share-vod' ); ?></label></p>
				<p><code>[{"file":"episode-01.mp4","episode":1,"title":"Episode 1","description":"Credits and synopsis"}]</code></p>
				<textarea id="vwvod-inbox-manifest" name="manifest" class="large-text code" rows="5" maxlength="163840" required></textarea>
				<?php if ( Origin::tools() ) : ?>
					<p><label><input type="checkbox" name="promotions" value="1"> <?php esc_html_e( 'Prepare private poster and preview for review', 'video-share-vod' ); ?></label></p>
				<?php endif; ?>
				<?php submit_button( __( 'Review manifest', 'video-share-vod' ), 'secondary' ); ?>
			</form>
		</details>
		<?php
	}

	private static function review( array $review ): void {
		?>
		<h2><?php esc_html_e( '2. Review and queue drafts', 'video-share-vod' ); ?></h2>
		<p><?php esc_html_e( 'This approval is valid for ten minutes in your current session. Video files are copied to private storage and the originals stay in the inbox.', 'video-share-vod' ); ?></p>
		<ol>
			<?php foreach ( $review['batch'] as $row ) : ?>
				<li value="<?php echo esc_attr( $row['episode'] ); ?>">
					<strong><?php echo esc_html( $row['title'] ); ?></strong> (<?php echo esc_html( $row['name'] ); ?>)
					<?php if ( $row['description'] ) : ?>
						<p><?php echo nl2br( esc_html( $row['description'] ) ); ?></p>
					<?php endif; ?>
					<?php if ( $row['promotions'] ) : ?>
						<p><?php esc_html_e( 'Prepare private poster and preview.', 'video-share-vod' ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<form method="post" action="<?php echo esc_url( self::url() ); ?>">
			<?php wp_nonce_field( 'vwvod_inbox_queue' ); ?>
			<input type="hidden" name="vwvod_action" value="queue">
			<input type="hidden" name="review_token" value="<?php echo esc_attr( $review['token'] ); ?>">
			<?php submit_button( __( 'Approve and queue drafts', 'video-share-vod' ), 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Return to inbox', 'video-share-vod' ); ?></a>
		</form>
		<?php
	}

	private static function jobs(): void {
		$status = array(
			'queued' => __( 'Queued', 'video-share-vod' ),
			'processing' => __( 'Processing', 'video-share-vod' ),
			'complete' => __( 'Imported', 'video-share-vod' ),
			'failed' => __( 'Needs review', 'video-share-vod' ),
		);
		$issues = array(
			'changed' => __( 'The uploaded bytes changed or private storage could not accept the copy.', 'video-share-vod' ),
			'invalid_mp4' => __( 'The file could not be read as an H.264 MP4 with supported audio.', 'video-share-vod' ),
			'already_imported' => __( 'Another import has already claimed this exact video on this site.', 'video-share-vod' ),
			'permission' => __( 'The importer could not verify the saved location or the original reviewer’s current permissions.', 'video-share-vod' ),
		);
		?>
		<h2><?php esc_html_e( 'Recent imports', 'video-share-vod' ); ?></h2>
		<?php $jobs = Import_Inbox::jobs(); ?>
		<?php if ( ! $jobs ) : ?>
			<p><?php esc_html_e( 'Your import jobs will appear here.', 'video-share-vod' ); ?></p>
			<?php return; ?>
		<?php endif; ?>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Episode', 'video-share-vod' ); ?></th>
				<th scope="col"><?php esc_html_e( 'File', 'video-share-vod' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'video-share-vod' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Review', 'video-share-vod' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $jobs as $job ) : ?>
				<tr>
					<td><?php echo esc_html( $job['payload']['episode'] ?? '' ); ?></td>
					<td><?php echo esc_html( $job['payload']['name'] ?? '' ); ?></td>
					<td>
						<?php echo esc_html( $status[ $job['state'] ] ?? $status['failed'] ); ?>
						<?php if ( 'failed' === $job['state'] ) : ?>
							<br><?php echo esc_html( $issues[ $job['error'] ] ?? __( 'Check the file and media settings before retrying.', 'video-share-vod' ) ); ?>
						<?php elseif ( 'unavailable' === ( $job['result']['promotions'] ?? '' ) ) : ?>
							<br><?php esc_html_e( 'Poster and preview need review in the video editor.', 'video-share-vod' ); ?>
						<?php elseif ( ! empty( $job['result']['promotions'] ) ) : ?>
							<br><?php esc_html_e( 'Poster and preview requested.', 'video-share-vod' ); ?>
						<?php endif; ?>
					</td>
					<td>
						<?php $edit = $job['post_id'] ? get_edit_post_link( $job['post_id'], 'raw' ) : ''; ?>
						<?php if ( $edit ) : ?>
							<a href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Open video editor', 'video-share-vod' ); ?></a>
						<?php endif; ?>
						<?php if ( 'failed' === $job['state'] && ! in_array( $job['error'], array( 'invalid_mp4', 'already_imported' ), true ) ) : ?>
							<form method="post" action="<?php echo esc_url( self::url() ); ?>">
								<?php wp_nonce_field( 'vwvod_inbox_retry_' . $job['id'] ); ?>
								<input type="hidden" name="vwvod_action" value="retry">
								<input type="hidden" name="job_id" value="<?php echo esc_attr( $job['id'] ); ?>">
								<?php submit_button( __( 'Retry import job', 'video-share-vod' ), 'small', 'submit', false ); ?>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
