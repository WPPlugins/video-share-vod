<?php
/*
Plugin Name: Video Share VOD - Turnkey Video Site Builder Script
Plugin URI: https://videosharevod.com
Description: Build a complete video sharing site for one creator or many contributors, with uploads, playlists, review, discovery and native playback.
Version: 3.15.11
Requires at least: 6.9
Author: VideoWhisper.com
Author URI: https://videowhisper.com/
Contributors: videowhisper, VideoWhisper.com
Text Domain: video-share-vod
Domain Path: /languages/
Requires PHP: 8.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once __DIR__ . '/inc/class-videowhisper-connect.php';
require_once __DIR__ . '/inc/class-managed-media-cleanup.php';
\VideoWhisper\Connect\VideoShareVOD\CRM_Connection::boot( __FILE__ );


require_once __DIR__ . '/inc/class-site-plans-v1.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-private-origin-v1.php';
require_once __DIR__ . '/inc/class-suite-admin-navigation-v1.php';
require_once __DIR__ . '/inc/class-media-approval-v1.php';
require_once __DIR__ . '/inc/class-media-jobs-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-admin.php';
require_once __DIR__ . '/inc/class-media-workflow-admin.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/shortcodes.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-public-preview.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/options.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-media.php';
require_once __DIR__ . '/inc/class-promotional-origin-v1.php';
require_once __DIR__ . '/inc/class-media-promotions.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-onboarding.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-video-experience.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-reader-media.php';
require_once __DIR__ . '/inc/class-video-blocks.php';
require_once __DIR__ . '/inc/class-editor-video-picker.php';
require_once __DIR__ . '/inc/class-agent-assistance-v1.php';
require_once __DIR__ . '/inc/class-editorial-review-v1.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-private-delivery.php';
require_once __DIR__ . '/inc/class-workflow-ui.php';
require_once __DIR__ . '/inc/class-video-license.php';
require_once __DIR__ . '/inc/class-site-setup.php';
require_once __DIR__ . '/inc/class-short-drama-catalog.php';
require_once __DIR__ . '/inc/class-short-drama.php';
require_once __DIR__ . '/inc/class-import-inbox.php';
require_once __DIR__ . '/inc/class-series-assignment-v1.php';
require_once __DIR__ . '/inc/class-import-inbox-admin.php';
require_once __DIR__ . '/inc/class-short-drama-routes.php';
require_once __DIR__ . '/inc/class-short-drama-picker.php';
require_once __DIR__ . '/inc/class-short-drama-progress.php';
require_once __DIR__ . '/inc/class-short-drama-pricing.php';
require_once __DIR__ . '/inc/class-short-drama-blocks.php';
require_once __DIR__ . '/inc/class-ott-catalog.php';
require_once __DIR__ . '/inc/class-ott-library.php';
require_once __DIR__ . '/inc/class-listing-presentation.php';
require_once __DIR__ . '/inc/class-catalog-index.php';
require_once __DIR__ . '/inc/class-ott-block.php';

use VideoWhisper\VideoShareVOD;

if ( ! class_exists( 'VWvideoShare' ) ) {
	class VWvideoShare {
		public const VERSION = '3.15.11';


		use VideoWhisper\VideoShareVOD\Shortcodes;
		use VideoWhisper\VideoShareVOD\Options;


		public function __construct() {         }


		public function VWvideoShare() {
			// constructor
			self::__construct();

		}


		static function install() {
			// do not generate any output here
			self::setupOptions();
			self::video_post();
			flush_rewrite_rules();
		}


		static function init() {
			self::video_post();
			self::register_widgets();

		}

		// ! Supported extensions
		static function extensions_video() {
			return array( '3gp', '3g2', 'avi', 'f4v', 'flv', 'm2v', 'm4p', 'm4v', 'mp2', 'mkv', 'mov', 'mp4', 'mpg', 'mpe', 'mpeg', 'mpv', 'mwv', 'ogv', 'ogg', 'rm', 'rmvb', 'svi', 'ts', 'qt', 'vob', 'webm', 'wmv' );
		}


		static function extensions_import() {
			return array( 'flv', 'mp4', 'f4v', 'm4v', 'webm', 'ogg' );
		}


		// Register Custom Post Type
		static function video_post() {

			$options = get_option( 'VWvideoShareOptions' );

			// only if missing
			if ( post_type_exists( $options['custom_post'] ) ) {
				return;
			}

			$labels = array(
				'name'                     => _x( 'Videos', 'Post Type General Name', 'video-share-vod' ),
				'singular_name'            => _x( 'Video', 'Post Type Singular Name', 'video-share-vod' ),
				'menu_name'                => esc_html__( 'Videos', 'video-share-vod' ),
				'parent_item_colon'        => esc_html__( 'Parent Video:', 'video-share-vod' ),
				'all_items'                => esc_html__( 'All Videos', 'video-share-vod' ),
				'view_item'                => esc_html__( 'View Video', 'video-share-vod' ),
				'add_new_item'             => esc_html__( 'Add New Video', 'video-share-vod' ),
				'add_new'                  => esc_html__( 'New Video', 'video-share-vod' ),
				'edit_item'                => esc_html__( 'Edit Video', 'video-share-vod' ),
				'update_item'              => esc_html__( 'Update Video', 'video-share-vod' ),
				'search_items'             => esc_html__( 'Search Videos', 'video-share-vod' ),
				'not_found'                => esc_html__( 'No Videos found', 'video-share-vod' ),
				'not_found_in_trash'       => esc_html__( 'No Videos found in Trash', 'video-share-vod' ),

				// BuddyPress Activity
				'bp_activity_admin_filter' => esc_html__( 'New video published', 'video-share-vod' ),
				'bp_activity_front_filter' => esc_html__( 'Videos', 'video-share-vod' ),
				/* translators: 1: user display name, 2: video URL. */
				'bp_activity_new_post'     => __( '%1$s posted a new <a href="%2$s">video</a>', 'video-share-vod' ),
				/* translators: 1: user display name, 2: video URL, 3: site name. */
				'bp_activity_new_post_ms'  => __( '%1$s posted a new <a href="%2$s">video</a>, on the site %3$s', 'video-share-vod' ),

			);

			$args = array(
				'label'               => esc_html__( 'video', 'video-share-vod' ),
				'description'         => esc_html__( 'Video Videos', 'video-share-vod' ),
				'labels'              => $labels,
				'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'custom-fields', 'page-attributes' ), //, 'buddypress-activity'
				'taxonomies'          => array( 'category', 'post_tag' ),
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => true,
				'show_in_admin_bar'   => true,
				'menu_position'       => 5,
				'can_export'          => true,
				'has_archive'         => true,
				'exclude_from_search' => false,
				'publicly_queryable'  => true,
				'map_meta_cap'        => true,
				'menu_icon'           => 'dashicons-video-alt3',
				'capability_type'     => 'post',
				'_vwvs_managed'       => true,
				'capabilities'        => array(
					'create_posts' => false,
				),

			);

			// BuddyPress Activity
			if ( function_exists( 'bp_is_active' ) && ( $options['bpActivityPost'] ?? false ) && empty( $options['bpActivityInsert'] ) ) {
				if ( bp_is_active( 'activity' ) ) {
					$args['bp_activity'] = array(
						'component_id' => buddypress()->activity->id,
						'action_id'    => 'new_video',
						'contexts'     => array( 'activity', 'member' ),
						'position'     => 40,
					);
				}
			}

			register_post_type( $options['custom_post'], $args );

			// Add new taxonomy, make it hierarchical (like categories)
			$labels = array(
					'name'              => _x( 'Playlists', 'taxonomy general name', 'video-share-vod' ),
					'singular_name'     => _x( 'Playlist', 'taxonomy singular name', 'video-share-vod' ),
				'search_items'      => esc_html__( 'Search Playlists', 'video-share-vod' ),
				'all_items'         => esc_html__( 'All Playlists', 'video-share-vod' ),
				'parent_item'       => esc_html__( 'Parent Playlist', 'video-share-vod' ),
				'parent_item_colon' => esc_html__( 'Parent Playlist:', 'video-share-vod' ),
				'edit_item'         => esc_html__( 'Edit Playlist', 'video-share-vod' ),
				'update_item'       => esc_html__( 'Update Playlist', 'video-share-vod' ),
				'add_new_item'      => esc_html__( 'Add New Playlist', 'video-share-vod' ),
				'new_item_name'     => esc_html__( 'New Playlist Name', 'video-share-vod' ),
				'menu_name'         => esc_html__( 'Playlists', 'video-share-vod' ),
			);

			$args = array(
				'hierarchical'          => true,
				'labels'                => $labels,
				'show_ui'               => true,
				'show_admin_column'     => true,
				'update_count_callback' => '_update_post_term_count',
				'query_var'             => true,
				'rewrite'               => array( 'slug' => $options['custom_taxonomy'] ),
			);
			register_taxonomy( $options['custom_taxonomy'], array( $options['custom_post'] ), $args );

			if ( $options['tvshows'] ) {
				$labels = array(
					'name'               => _x( 'TV Shows', 'Post Type General Name', 'video-share-vod' ),
					'singular_name'      => _x( 'TV Show', 'Post Type Singular Name', 'video-share-vod' ),
					'menu_name'          => esc_html__( 'TV Shows', 'video-share-vod' ),
					'parent_item_colon'  => esc_html__( 'Parent TV Show:', 'video-share-vod' ),
					'all_items'          => esc_html__( 'All TV Shows', 'video-share-vod' ),
					'view_item'          => esc_html__( 'View TV Show', 'video-share-vod' ),
					'add_new_item'       => esc_html__( 'Add New TV Show', 'video-share-vod' ),
					'add_new'            => esc_html__( 'New TV Show', 'video-share-vod' ),
					'edit_item'          => esc_html__( 'Edit TV Show', 'video-share-vod' ),
					'update_item'        => esc_html__( 'Update TV Show', 'video-share-vod' ),
					'search_items'       => esc_html__( 'Search TV Show', 'video-share-vod' ),
					'not_found'          => esc_html__( 'No TV Shows found', 'video-share-vod' ),
					'not_found_in_trash' => esc_html__( 'No TV Shows found in Trash', 'video-share-vod' ),
				);

				$args = array(
					'label'               => esc_html__( 'TV show', 'video-share-vod' ),
					'description'         => esc_html__( 'TV Shows', 'video-share-vod' ),
					'labels'              => $labels,
					'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'custom-fields', 'page-attributes' ),
					'taxonomies'          => array( 'category', 'post_tag' ),
					'hierarchical'        => false,
					'public'              => true,
					'show_ui'             => true,
					'show_in_menu'        => true,
					'show_in_nav_menus'   => true,
					'show_in_admin_bar'   => true,
					'menu_position'       => 5,
					'can_export'          => true,
					'has_archive'         => true,
					'exclude_from_search' => false,
					'publicly_queryable'  => true,
					'menu_icon'           => 'dashicons-format-video',
					'capability_type'     => 'post',
				);
				register_post_type( $options['tvshows_slug'], $args );

			}

			// extra rules
			add_rewrite_rule( 'crossdomain.xml$', 'index.php?vsv_crossdomain=1', 'top' );

			// without index.php use $1 instead of $matches[1]
			add_rewrite_rule( '^mbr\/([a-z\-]+)\/([0-9]+)\.([0-9a-z]+)$', 'wp-admin/admin-ajax.php?action=vwvs_mbr&protocol=$1&type=$3&id=$2', 'top' );

		}


		static function query_vars( $query_vars ) {

			// array of recognized query vars
			$query_vars[] = 'vsv_crossdomain';
			/*
			$query_vars[] = 'protocol';
			$query_vars[] = 'id';
			$query_vars[] = 'type';
			$query_vars[] = 'action';
			*/
			return $query_vars;
		}


		static function parse_request( &$wp ) {
			if ( array_key_exists( 'vsv_crossdomain', $wp->query_vars ) ) {
				$options = get_option( 'VWvideoShareOptions' );
				echo esc_xml( html_entity_decode( stripslashes( $options['crossdomain_xml'] ) ) );
				exit();
			}
		}


		/** Preview or delete the verified media selected by native maintenance. */
		static function cleanVideo( $post_id, $clean = 'source', $confirm = 0, $options = null ) {
			$options = $options ?: get_option( 'VWvideoShareOptions' );
			$root    = $options['uploadsPath'] ?? '';
			if ( get_post_type( $post_id ) !== ( $options['custom_post'] ?? '' ) || '' === $root ) {
				return 0;
			}

			$bytes = 0;
			if ( 'source' === $clean ) {
				$file = self::managed_video_source( $post_id );
				$bytes = self::clean_managed_file( $file, $root, $confirm );
			} elseif ( in_array( $clean, array( 'hls', 'logs' ), true ) ) {
				$variants = get_post_meta( $post_id, 'video-adaptive', true );
				foreach ( is_array( $variants ) ? $variants : array() as $format => $variant ) {
					if ( ! is_array( $variant ) ) {
						continue;
					}
					if ( 'hls' === $clean ) {
						$bytes += self::clean_managed_hls( $post_id, $format, $variant['hls'] ?? '', $root, $confirm );
						continue;
					}
					$file = $variant['file'] ?? '';
					if ( self::managed_video_output( $post_id, $format, $file ) &&
						VideoShareVOD\Managed_Media_Cleanup::resolve( dirname( $file ), $root, true ) ) {
						foreach ( array( '.txt', '-cmd.txt' ) as $suffix ) {
							$log = dirname( $file ) . '/' . absint( $post_id ) . '-' . $format . $suffix;
							$bytes += self::clean_managed_file( $log, $root, $confirm );
						}
					}
				}
			}

			self::spaceVideo( $post_id );
			return $bytes;
		}


		/**
		 * Get the WordPress filesystem abstraction for plugin-managed files.
		 *
		 * @return WP_Filesystem_Base|false
		 */
		static function filesystem() {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			global $wp_filesystem;

			if ( ! WP_Filesystem() ) {
				return false;
			}

			return $wp_filesystem;
		}


		/**
		 * Move a plugin-managed file through the WordPress filesystem API.
		 *
		 * @param string $source Source path.
		 * @param string $destination Destination path.
		 * @return bool
		 */
		static function moveFile( $source, $destination ) {
			$filesystem = self::filesystem();
			return $filesystem ? $filesystem->move( $source, $destination, true ) : false;
		}


		/** Keep the internal paths out of generic editor and API meta writes. */
		static function protect_managed_video_meta( $protected, $key, $type ) {
			return $protected || ( 'post' === $type && is_string( $key ) && in_array( strtolower( $key ), array( 'video-source-file', 'video-adaptive', 'video-thumbnail', 'video-snapshot', '_vwvs_managed_source_file' ), true ) );
		}

		/** Legacy editable source metadata is insufficient evidence of ownership. */
		private static function managed_video_source( $post_id ) {
			$source  = get_post_meta( $post_id, 'video-source-file', true );
			$managed = get_post_meta( $post_id, '_vwvs_managed_source_file', true );
			return is_string( $managed ) && $source === $managed ? $managed : '';
		}

		/** The converter names each derived file and HLS directory for one post. */
		private static function managed_video_output( $post_id, $format, $path, $directory = false ) {
			if ( ! in_array( $format, array( 'high', 'mobile', 'preview' ), true ) || ! is_string( $path ) ) {
				return false;
			}
			$name   = basename( wp_normalize_path( $path ) );
			$suffix = $directory ? '' : '\\.mp4';
			return 1 === preg_match( '/\\A' . absint( $post_id ) . '_' . $format . '_[a-f0-9]{32}' . $suffix . '\\z/', $name );
		}

		private static function clean_managed_file( $path, $root, $confirm ) {
			$file = VideoShareVOD\Managed_Media_Cleanup::resolve( $path, $root );
			if ( '' === $file ) {
				return 0;
			}
			$size = (int) filesize( $file );
			return ! $confirm || VideoShareVOD\Managed_Media_Cleanup::delete( $path, $root ) ? $size : 0;
		}

		/** Clean only the converter's own flat HLS output directory. */
		private static function clean_managed_hls( $post_id, $format, $path, $root, $confirm ) {
			if ( ! self::managed_video_output( $post_id, $format, $path, true ) ) {
				return 0;
			}

			$dir = VideoShareVOD\Managed_Media_Cleanup::resolve( $path, $root, true );
			if ( '' === $dir || ! is_readable( $dir ) ) {
				return 0;
			}

			$bytes = 0;
			foreach ( scandir( $dir ) ?: array() as $name ) {
				if ( preg_match( '/\\A(?:index\\.m3u8|segment[0-9]+\\.ts)\\z/', $name ) ) {
					$bytes += self::clean_managed_file( untrailingslashit( $path ) . '/' . $name, $root, $confirm );
				}
			}

			// Leave unexpected files and links in place. Never recursively remove a directory.
			$remaining = $confirm && $dir === VideoShareVOD\Managed_Media_Cleanup::resolve( $path, $root, true ) ? scandir( $dir ) : false;
			if ( array( '.', '..' ) === $remaining ) {
				$filesystem = self::filesystem();
				if ( $filesystem ) {
					$filesystem->rmdir( $dir, false );
				}
			}
			return $bytes;
		}

		static function video_delete( $video_id ) {
			$options = get_option( 'VWvideoShareOptions' );
			$root    = $options['uploadsPath'] ?? '';
			if ( get_post_type( $video_id ) !== ( $options['custom_post'] ?? '' ) || '' === $root ) {
				return;
			}

			VideoShareVOD\Managed_Media_Cleanup::delete( self::managed_video_source( $video_id ), $root );
			$variants = get_post_meta( $video_id, 'video-adaptive', true );
			foreach ( is_array( $variants ) ? $variants : array() as $format => $variant ) {
				if ( ! is_array( $variant ) ) {
					continue;
				}
				$file = $variant['file'] ?? '';
				if ( self::managed_video_output( $video_id, $format, $file ) ) {
					VideoShareVOD\Managed_Media_Cleanup::delete( $file, $root );
				}
				self::clean_managed_hls( $video_id, $format, $variant['hls'] ?? '', $root, true );
			}
		}


		// ! cron

		static function cron_schedules( $schedules ) {
			$schedules['min4'] = array(
				'interval' => 240,
				'display'  => esc_html__( 'Once every four minutes', 'video-share-vod' ),
			);
			return $schedules;
		}


		static function setup_schedule() {
			if ( ! wp_next_scheduled( 'cron_4min_event' ) ) {
				wp_schedule_event( time(), 'min4', 'cron_4min_event' );
			}

			$options = get_option( 'VWvideoShareOptions' );
			$repair_enabled = function_exists( 'bp_is_active' ) && bp_is_active( 'activity' ) && isset( $options['bpActivityRepairSchedule'] ) && 'hourly' === $options['bpActivityRepairSchedule'];
			if ( $repair_enabled ) {
				if ( ! wp_next_scheduled( 'vwvs_buddypress_activity_repair' ) ) wp_schedule_event( time(), 'hourly', 'vwvs_buddypress_activity_repair' );
			} else {
				wp_clear_scheduled_hook( 'vwvs_buddypress_activity_repair' );
			}

		}




		static function wp_get_attachment_url( $url ) {
					// fixes url for attachments in video uploads folder

			$upload_dir  = wp_upload_dir();
			$uploads_url = self::path2url( $upload_dir['basedir'] );

			$relPath = substr( $url, strlen( $uploads_url ) );

			if ( @file_exists( $relPath ) ) {
				return self::path2url( $relPath );
			}

			return $url;
		}

		static function wp_get_attachment_image_src( $image ) {
			// fixes url for images in video uploads folder

			if (!$image) return $image;
			
			$upload_dir  = wp_upload_dir();
			$uploads_url = self::path2url( $upload_dir['basedir'] );

			$iurl    = $image[0] ?? '' ;
			$relPath = substr( $iurl, strlen( $uploads_url ) );

			if ( @file_exists( $relPath ) ) {
				$rurl     = self::path2url( $relPath );
				$image[0] = $rurl;
			}

			return $image;
		}


		static function plugins_loaded() {
			 $options = get_option( 'VWvideoShareOptions' );
			// Network activation does not run the activation hook on a new subsite.
			if ( ! is_array( $options ) || ! $options ) {
				$options = self::setupOptions();
			}

			add_filter( 'wp_get_attachment_image_src', array( 'VWvideoShare', 'wp_get_attachment_image_src' ) );
			add_filter( 'wp_get_attachment_url', array( 'VWvideoShare', 'wp_get_attachment_url' ) );

			add_action( 'wp_enqueue_scripts', array( 'VWvideoShare', 'scripts' ) );

			// prevent wp from adding <p> that breaks JS
			remove_filter( 'the_content', 'wpautop' );

			// move wpautop filter to BEFORE shortcode is processed
			add_filter( 'the_content', 'wpautop', 1 );

			// then clean AFTER shortcode
			add_filter( 'the_content', 'shortcode_unautop', 100 );

			/* Fire our meta box setup function on the post editor screen. */
			add_action( 'load-post.php', array( 'VWvideoShare', 'post_meta_boxes_setup' ) );
			add_action( 'load-post-new.php', array( 'VWvideoShare', 'post_meta_boxes_setup' ) );

			// admin listings
			add_filter( 'pre_get_posts', array( 'VWvideoShare', 'pre_get_posts' ) );

			add_filter( 'manage_' . $options['custom_post'] . '_posts_columns', array( 'VWvideoShare', 'columns_head_video' ), 10 );
			add_filter( 'manage_edit-' . $options['custom_post'] . '_sortable_columns', array( 'VWvideoShare', 'columns_register_sortable' ) );
			add_filter( 'request', array( 'VWvideoShare', 'duration_column_orderby' ) );
			add_action( 'manage_' . $options['custom_post'] . '_posts_custom_column', array( 'VWvideoShare', 'columns_content_video' ), 10, 2 );

			add_action( 'admin_head', array( 'VWvideoShare', 'admin_head' ) );

			add_filter( 'parse_query', array( 'VWvideoShare', 'parse_query' ) );

			add_action( 'before_delete_post', array( 'VWvideoShare', 'video_delete' ) );
			add_filter( 'is_protected_meta', array( 'VWvideoShare', 'protect_managed_video_meta' ), 10, 3 );

			// add_filter( 'category_description', 'category_description' );

			// video post page
			add_filter( 'the_content', array( 'VWvideoShare', 'the_content' ) );
			// add_filter( "the_content", array('VWvideoShare','playlist_page'));

			if ( class_exists( 'VWliveStreaming' ) ) {
				if ( $options['vwls_channel'] ) {
					add_filter( 'the_content', array( 'VWvideoShare', 'channel_page' ) );
				}
			}

				add_filter( 'the_content', array( 'VWvideoShare', 'tvshow_page' ) );

			// ! shortcodes

			add_shortcode( 'videowhisper_plupload', array( 'VWvideoShare', 'videowhisper_plupload' ) );

			add_shortcode( 'videowhisper_player', array( 'VWvideoShare', 'videowhisper_player' ) );
			add_shortcode( 'videowhisper_videos', array( 'VWvideoShare', 'videowhisper_videos' ) );
			add_shortcode( 'videowhisper_upload', array( 'VWvideoShare', 'videowhisper_upload' ) );
			add_shortcode( 'videowhisper_preview', array( 'VWvideoShare', 'shortcode_preview' ) );
			add_shortcode( 'videowhisper_player_html', array( 'VWvideoShare', 'videowhisper_player_html' ) );
			add_shortcode( 'videowhisper_import', array( 'VWvideoShare', 'videowhisper_import' ) );
			add_shortcode( 'videowhisper_playlist', array( 'VWvideoShare', 'shortcode_playlist' ) );

			add_shortcode( 'videowhisper_embed_code', array( 'VWvideoShare', 'shortcode_embed_code' ) );

			add_shortcode( 'videowhisper_postvideos', array( 'VWvideoShare', 'videowhisper_postvideos' ) );
			add_shortcode( 'videowhisper_postvideos_process', array( 'VWvideoShare', 'videowhisper_postvideos_process' ) );

			add_shortcode( 'videowhisper_postvideo_assign', array( 'VWvideoShare', 'videowhisper_postvideo_assign' ) );

			add_shortcode( 'videowhisper_embed', array( 'VWvideoShare', 'videowhisper_embed' ) );

			// ! ajax
			// ajax videos
			add_action( 'wp_ajax_vwvs_videos', array( 'VWvideoShare', 'vwvs_videos' ) );
			add_action( 'wp_ajax_nopriv_vwvs_videos', array( 'VWvideoShare', 'vwvs_videos' ) );

			// ajax tools
			add_action( 'wp_ajax_vwvs_playlist_m3u', array( 'VWvideoShare', 'vwvs_playlist_m3u' ) );
			add_action( 'wp_ajax_nopriv_vwvs_playlist_m3u', array( 'VWvideoShare', 'vwvs_playlist_m3u' ) );

			add_action( 'wp_ajax_vwvs_embed', array( 'VWvideoShare', 'vwvs_embed' ) );
			add_action( 'wp_ajax_nopriv_vwvs_embed', array( 'VWvideoShare', 'vwvs_embed' ) );

			add_action( 'wp_ajax_vwvs_mbr', array( 'VWvideoShare', 'vwvs_mbr' ) );
			add_action( 'wp_ajax_nopriv_vwvs_mbr', array( 'VWvideoShare', 'vwvs_mbr' ) );

			add_filter( 'query_vars', array( 'VWvideoShare', 'query_vars' ) );

			// upload videos
			add_action( 'wp_ajax_vwvs_upload', array( 'VWvideoShare', 'vwvs_upload' ) );
			add_action( 'wp_ajax_vwvs_plupload', array( 'VWvideoShare', 'vwvs_plupload' ) );

			// disable X-Frame-Options: SAMEORIGIN
			if ( $options['disableXOrigin'] ) {
				$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
				if ( ! $options['disableXOriginRef'] || substr( $referer, 0, strlen( $options['disableXOriginRef'] ) ) === $options['disableXOriginRef'] ) {
					remove_action( 'admin_init', 'send_frame_options_header' );
				}
			}

			// Live Streaming support
			if ( class_exists( 'VWliveStreaming' ) ) {
				if ( $options['vwls_playlist'] ) {
					add_filter( 'vw_ls_manage_channel', array( 'VWvideoShare', 'vw_ls_manage_channel' ), 10, 2 );
					add_filter( 'vw_ls_manage_channels_head', array( 'VWvideoShare', 'vw_ls_manage_channels_head' ) );
				}
			}

			// check db and update if necessary
			/*
			$vw_db_version = "0.0";

			$installed_ver = get_option( "vwvs_db_version" );
			if( $installed_ver != $vw_db_version )
			{
				$tab_formats = $wpdb->prefix . "vwvs_formats";
				$tab_process = $wpdb->prefix . "vwvs_process";

				global $wpdb;
				$wpdb->flush();
				$sql = "";

				require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
				dbDelta($sql);
				if (!$installed_ver) add_option("vwvs_db_version", $vw_db_version);
				else update_option( "vwvs_db_version", $vw_db_version );
			}
			*/

		}


		static function archive_template( $archive_template ) {
			global $post;

			$options = get_option( 'VWvideoShareOptions' );

			if ( get_query_var( 'taxonomy' ) != $options['custom_taxonomy'] ) {
				return $archive_template;
			}

			if ( $options['playlistTemplate'] == '+plugin' ) {
				$archive_template_new = dirname( __FILE__ ) . '/taxonomy-playlist.php';
				if ( file_exists( $archive_template_new ) ) {
					return $archive_template_new;
				}
			}

			$archive_template_new = get_template_directory() . '/' . $options['playlistTemplate'];
			if ( file_exists( $archive_template_new ) ) {
				return $archive_template_new;
			} else {
				return $archive_template;
			}
		}


		/*
		static function category_description( $desc, $cat_id )
		{
			  $desc = 'Description: ' . $desc;
			  return $desc;
		}
		*/

		/*
		static function playlist_page($content)
		{
			if (!is_post_type_archive('playlist')) return $content;

			$addCode = 'Playlist [videowhisper_playlist videos=""]' . post_type_archive_title();

			return $addCode . $content;
		}
		*/

		// ! Widgets

		static function register_widgets() {
			$prefix = 'videowhisper-videos'; // $id prefix
			$name   = esc_html__( 'VideoShareVOD Videos', 'video-share-vod' );

			$widget_ops  = array(
				'classname'   => 'widget_videowhisper_videos',
				'description' => esc_html__( 'List videos and updates using AJAX.', 'video-share-vod' ),
			);
			$control_ops = array(
				'width'   => 200,
				'height'  => 200,
				'id_base' => $prefix,
			);

			$options = get_option( 'widget_videowhisper_videos' );
			if ( isset( $options[0] ) ) {
				unset( $options[0] );
			}

			if ( ! empty( $options ) ) {
				foreach ( array_keys( $options ) as $widget_number ) {
					wp_register_sidebar_widget( $prefix . '-' . $widget_number, $name, array( 'VWvideoShare', 'widget_videowhisper_videos' ), $widget_ops, array( 'number' => $widget_number ) );
					wp_register_widget_control( $prefix . '-' . $widget_number, $name, array( 'VWvideoShare', 'widget_videowhisper_videos_control' ), $control_ops, array( 'number' => $widget_number ) );
				}
			} else {
				$options       = array();
				$widget_number = 1;
				wp_register_sidebar_widget( $prefix . '-' . $widget_number, $name, array( 'VWvideoShare', 'widget_videowhisper_videos' ), $widget_ops, array( 'number' => $widget_number ) );
				wp_register_widget_control( $prefix . '-' . $widget_number, $name, array( 'VWvideoShare', 'widget_videowhisper_videos_control' ), $control_ops, array( 'number' => $widget_number ) );
			}

			// ! widgets
			// wp_register_sidebar_widget( 'videowhisper_videos', 'Videos',  array( 'VWvideoShare', 'widget_videos'), array('description' => 'List videos and updates using AJAX.') );
			// wp_register_widget_control( 'videowhisper_videos', 'videowhisper_videos', array( 'VWvideoShare', 'widget_videos_options') );
		}


		static function widgetDefaultOptions() {
			return array(
				'title'           => 'Videos',
				'perpage'         => '6',
				'perrow'          => '6',
				'playlist'        => '',
				'order_by'        => '',
				'category_id'     => '',
				'select_category' => '1',
				'select_order'    => '1',
				'select_tags'     => '1',
				'select_name'     => '1',
				'select_page'     => '1',
				'list_id'         => '',
				'include_css'     => '0',
			);

		}


		static function widget_videowhisper_videos_control( $args = array(), $params = array() ) {

			$optionsPlugin = get_option( 'VWvideoShareOptions' );

			$prefix = 'videowhisper-videos'; // $id prefix

			$optionsAll = get_option( 'widget_videowhisper_videos' );
			if ( empty( $optionsAll ) ) {
				$optionsAll = array();
			}
			if ( isset( $optionsAll[0] ) ) {
				unset( $optionsAll[0] );
			}

			// WordPress validates the widget-form nonce before invoking this legacy control callback.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core performs nonce validation for widget form submissions.
			$posted_widget_options = isset( $_POST[ $prefix ] ) && is_array( $_POST[ $prefix ] ) ? map_deep( wp_unslash( $_POST[ $prefix ] ), 'sanitize_text_field' ) : array();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core performs nonce validation for widget form submissions.
			$posted_sidebar        = isset( $_POST['sidebar'] ) ? sanitize_text_field( wp_unslash( $_POST['sidebar'] ) ) : '';

			// update options array
			if ( ! empty( $posted_widget_options ) ) {
				foreach ( $posted_widget_options as $widget_number => $values ) {
					if ( empty( $values ) && isset( $optionsAll[ $widget_number ] ) ) { // user clicked cancel
						continue;
					}

					if ( ! isset( $optionsAll[ $widget_number ] ) && $args['number'] == -1 ) {
						$args['number']            = $widget_number;
						$optionsAll['last_number'] = $widget_number;
					}
					$optionsAll[ $widget_number ] = $values;
				}

				// update number
				if ( $args['number'] == -1 && ! empty( $optionsAll['last_number'] ) ) {
					$args['number'] = $optionsAll['last_number'];
				}

				if ( ! array_key_exists( $args['number'], $optionsAll ) ) {
					$optionsAll[ $args['number'] ] = self::widgetDefaultOptions();
				}

				// clear unused options and update options in DB. return actual options array
				$optionsAll = self::multiwidget_update( $prefix, $optionsAll, $posted_widget_options, $posted_sidebar, 'widget_videowhisper_videos' );
			}

			// $number - is dynamic number for multi widget, gived by WP
			// by default $number = -1 (if no widgets activated). In this case we should use %i% for inputs
			// to allow WP generate number automatically
			$number = ( $args['number'] == -1 ) ? '%i%' : $args['number'];

			// use if exists or defaults
			if ( array_key_exists( $number, $optionsAll ) ) {
				$options = $optionsAll[ $number ];
			} else {
				$options = self::widgetDefaultOptions();
			}

			// list_id used for JS
			$options['list_id'] = intval( $options['list_id'] );
			if ( ! $options['list_id'] ) {
				$options['list_id'] = $number;
			}
			if ( ! $options['list_id'] ) {
				$options['list_id'] = random_int( 100, 999 );
			}

			/*
			$options = VWvideoShare::widgetSetupOptions();

			$options['list_id'] = intval($options['list_id']);
			if (!$options['list_id']) $options['list_id'] = random_int( 100, 999);

			if (isset($_POST))
			{
				foreach ($options as $key => $value)
					if (isset($_POST[$key])) $options[$key] = trim($_POST[$key]);
					update_option('VWvideoShareWidgetOptions', $options);
			}
			*/

			?>

			<?php esc_html_e( 'Title', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][title]" value="<?php echo esc_attr( stripslashes( $options['title'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Playlist', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][playlist]" value="<?php echo esc_attr( stripslashes( $options['playlist'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Category ID', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][category_id]" value="<?php echo esc_attr( stripslashes( $options['category_id'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Order By', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][order_by]" id="order_by">
  <option value="post_date" <?php echo $options['order_by'] == 'post_date' ? 'selected' : ''; ?>><?php esc_html_e( 'Video Date', 'video-share-vod' ); ?></option>
	<option value="video-views" <?php echo $options['order_by'] == 'video-views' ? 'selected' : ''; ?>><?php esc_html_e( 'Views', 'video-share-vod' ); ?></option>
	<option value="video-lastview" <?php echo $options['order_by'] == 'video-lastview' ? 'selected' : ''; ?>><?php esc_html_e( 'Recently Watched', 'video-share-vod' ); ?></option>
			<?php
			if ( $optionsPlugin['rateStarReview'] ) {
				echo '<option value="rateStarReview_rating"' . ( $options['order_by'] == 'rateStarReview_rating' ? ' selected' : '' ) . '>' . esc_html__( 'Rating', 'video-share-vod' ) . '</option>';
				echo '<option value="rateStarReview_ratingNumber"' . ( $options['order_by'] == 'rateStarReview_ratingNumber' ? ' selected' : '' ) . '>' . esc_html__( 'Most Rated', 'video-share-vod' ) . '</option>';
				echo '<option value="rateStarReview_ratingPoints"' . ( $options['order_by'] == 'rateStarReview_ratingPoints' ? ' selected' : '' ) . '>' . esc_html__( 'Rate Popularity', 'video-share-vod' ) . '</option>';
			}
			?>
	<option value="rand" <?php echo $options['order_by'] == 'rand' ? 'selected' : ''; ?>><?php esc_html_e( 'Random', 'video-share-vod' ); ?></option>
</select><br /><br />

			<?php esc_html_e( 'Videos per Page', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][perpage]" value="<?php echo esc_attr( stripslashes( $options['perpage'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Videos per Row', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][perrow]" value="<?php echo esc_attr( stripslashes( $options['perrow'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Category Selector', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][select_category]" id="select_category">
  <option value="1" <?php echo $options['select_category'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_category'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Tags Selector', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][select_tags]" id="select_order">
  <option value="1" <?php echo $options['select_tags'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_tags'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Name Selector', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][select_name]" id="select_name">
  <option value="1" <?php echo $options['select_name'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_name'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Order Selector', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][select_order]" id="select_order">
  <option value="1" <?php echo $options['select_order'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_order'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Page Selector', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][select_page]" id="select_page">
  <option value="1" <?php echo $options['select_page'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_page'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Unique List ID', 'video-share-vod' ); ?>:<br />
	<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][list_id]" id="list_id" value="<?php echo esc_attr( stripslashes( $options['list_id'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Include CSS', 'video-share-vod' ); ?>:<br />
	<select name="<?php echo esc_attr( $prefix ); ?>[<?php echo esc_attr( $number ); ?>][include_css]" id="include_css">
  <option value="1" <?php echo $options['include_css'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['include_css'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />
			<?php
		}


		static function widget_videowhisper_videos( $args = array(), $params = array() ) {

			extract( $args );

			// get widget saved options
			$widget_number = (int) str_replace( 'videowhisper-videos-', '', @$widget_id );

			$optionsAll = get_option( 'widget_videowhisper_videos' );
			if ( ! empty( $optionsAll[ $widget_number ] ) ) {
				$options = $optionsAll[ $widget_number ];
			}

			// $options = get_option('VWvideoShareWidgetOptions');
			echo wp_kses_post( stripslashes( $args['before_widget'] ) );
			echo wp_kses_post( stripslashes( $args['before_title'] ) );
			echo esc_html( stripslashes( $options['title'] ) );
			echo wp_kses_post( stripslashes( $args['after_title'] ) );

			echo do_shortcode( '[videowhisper_videos menu="0" playlist="' . esc_attr( $options['playlist'] ) . '" category_id="' . esc_attr( $options['category_id'] ) . '" order_by="' . esc_attr( $options['order_by'] ) . '" perpage="' . esc_attr( $options['perpage'] ) . '" perrow="' . esc_attr( $options['perrow'] ) . '" select_category="' . esc_attr( $options['select_category'] ) . '" select_tags="' . esc_attr( $options['select_tags'] ) . '" select_name="' . esc_attr( $options['select_name'] ) . '" select_order="' . esc_attr( $options['select_order'] ) . '" select_page="' . esc_attr( $options['select_page'] ) . '" include_css="' . esc_attr( $options['include_css'] ) . '" id="' . esc_attr( $options['list_id'] ) . ']' );

				echo wp_kses_post( stripslashes( $args['after_widget'] ) );
		}


		static function multiwidget_update( $id_prefix, $options, $post, $sidebar, $option_name = '' ) {
			global $wp_registered_widgets;
			static $updated = false;

			// get active sidebar
				$sidebars_widgets = get_option( 'sidebars_widgets', array() );
			if ( isset( $sidebars_widgets[ $sidebar ] ) ) {
				$this_sidebar =& $sidebars_widgets[ $sidebar ];
			} else {
				$this_sidebar = array();
			}

			// search unused options
			foreach ( $this_sidebar as $_widget_id ) {
				if ( preg_match( '/' . $id_prefix . '-([0-9]+)/i', $_widget_id, $match ) ) {
					$widget_number = $match[1];

					// $_POST['widget-id'] contain current widgets set for current sidebar
					// $this_sidebar is not updated yet, so we can determine which was deleted
						// Core validates the enclosing widget form nonce before this callback runs.
						// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core widget form nonce was verified upstream.
						$posted_widget_ids = isset( $_POST['widget-id'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['widget-id'] ) ) : array();
						if ( ! in_array( $match[0], $posted_widget_ids, true ) ) {
						unset( $options[ $widget_number ] );
					}
				}
			}

			// update database
			if ( ! empty( $option_name ) ) {
				update_option( $option_name, $options );
				$updated = true;
			}

			// return updated array
			return $options;
		}


		// ! Post Listings
		public static function pre_get_posts( $query ) {
			/*
			//add channels to post listings
			if(is_category() || is_tag() || is_archive())
			{

				if (is_admin()) return $query;

				$query_type = get_query_var('post_type');

				if ($query_type)
				{
					if (!is_array($query_type)) $query_type = array($query_type);

					if (is_array($query_type))
						if (in_array('post', $query_type) && !in_array( $options['custom_post'], $query_type))
							$query_type[] =  $options['custom_post'];

				}
				else  //default
					{
					$query_type = array('post',  $options['custom_post']);
				}

				$query->set('post_type', $query_type);
			}
			*/
			return $query;
		}


		// ! AJAX implementation

		static function scripts() {
			wp_enqueue_script( 'jquery' );
		}


		static function vwvs_mbr() {
			// mbr/$protocol/$id.$type
			nocache_headers();

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This public, read-only media URL must work for unauthenticated player requests.
			$video_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This public, read-only media URL must work for unauthenticated player requests.
			$type     = isset( $_GET['type'] ) ? sanitize_file_name( wp_unslash( $_GET['type'] ) ) : '';

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This public, read-only media URL must work for unauthenticated player requests.
			$protocol = isset( $_GET['protocol'] ) ? sanitize_file_name( wp_unslash( $_GET['protocol'] ) ) : '';
			if ( ! $protocol ) {
				$protocol = 'http';
			}

			if ( ! $video_id ) {
				echo 'Missing video id!';
				// var_dump($_GET);
				exit;
			}

			$video = get_post( $video_id );
			if ( ! $video ) {
				echo 'Missing video!';
				exit;
			}

			$options = get_option( 'VWvideoShareOptions' );
			if ( self::video_access_error( $video, $options ) ) {
				status_header( 403 );
				exit;
			}
			header( 'Content-Type: application/vnd.apple.mpegurl' );
			if ( ob_get_level() > 0 ) {
				ob_clean();
			}

			$mbr = array();

			// retrieve mp4 variants (conversions)
			$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );

			$hasHigh = 0;
			if ( $videoAdaptive ) {
				if ( is_array( $videoAdaptive ) ) {
					foreach ( $videoAdaptive as $alt ) {
						if ( $alt['extension'] == 'mp4' ) {
							$mbr[] = $alt;
						}
						if ( $alt['id'] == 'high' ) {
							$hasHigh = 1;
						}
					}
				}
			}

				// add original if mp4 and high format is not available
			if ( ! count( $mbr ) && $options['originalBackup'] ) {
				$videoPath = get_post_meta( $video_id, 'video-source-file', true );
				$ext       = strtolower( pathinfo( $videoPath, PATHINFO_EXTENSION ) );
				if ( in_array( $ext, array( 'mp4' ) ) ) {
					$src['file']      = $videoPath;
					$src['bitrate']   = get_post_meta( $video_id, 'video-bitrate', true );
					$src['width']     = intval( get_post_meta( $video_id, 'video-width', true ) );
					$src['height']    = intval( get_post_meta( $video_id, 'video-height', true ) );
					$src['extension'] = $ext;
					$src['type']      = 'video/mp4';
					$mbr[]            = $src;
				}
			}

			// high bitrate first
			usort(
				$mbr,
				static function( $a, $b ) {
					return (int) $b['bitrate'] <=> (int) $a['bitrate'];
				}
			);

			// var_dump($mbr);

			// var_dump($mbr);

			$videoDuration = get_post_meta( $video_id, 'video-duration', true );

			$nl = "\r\n";

			switch ( $type ) {
				case 'm3u8':
					switch ( $protocol ) {
						case 'hls':
							echo '#EXTM3U
';
							foreach ( $mbr as $alt ) {
								$codecsCode = '';
								// $codecsCode = ',CODECS="avc1.42e00a,mp4a.40.2"';

								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- M3U output is a plain-text media manifest, not HTML.
								echo '#EXT-X-STREAM-INF:PROGRAM-ID=1,BANDWIDTH=' . esc_html( $alt['bitrate'] ) . '000,RESOLUTION=' . esc_html( $alt['width'] ) . 'x' . esc_html( $alt['height'] ) . esc_html( $codecsCode ) . $nl;

								$indexULR = '';
								if ( $alt['hls'] ) {
									// static HLS conversion available
									$indexULR = self::path2url( $alt['hls'] ) . '/index.m3u8';
								} elseif ( $options['hlsServer'] ) {
									// use HLS server
									$stream   = self::path2stream( $alt['file'] );
									$stream   = 'mp4:' . $stream;
									$indexULR = $options['hlsServer'] . '_definst_/' . $stream . '/playlist.m3u8';
								}

								if ( $indexULR ) {
										// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- M3U output is a plain-text media manifest, not HTML.
										echo esc_html( $indexULR ) . $nl;
								}
							}
							break;
					}
					break;

			}

			die;
		}



		static function vwvs_embed() {
			nocache_headers();
			header( 'Content-Type: application/javascript' );
			$htmlCode = '';

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Public embed scripts are read-only and must work without a logged-in session.
			$playlist = isset( $_GET['playlist'] ) ? sanitize_file_name( wp_unslash( $_GET['playlist'] ) ) : '';

			if ( $playlist ) {
				$htmlCode = self::shortcode_playlist(
					array(
						'name'  => $playlist,
						'embed' => 0,
					)
				);
				$htmlCode = preg_replace( "/\r?\n/", "\\n", addslashes( $htmlCode ) );
			}

			if ( ob_get_level() > 0 ) {
				ob_clean();
			}
			if ( $htmlCode ) {
				echo 'document.write("' . esc_html( $htmlCode ) . '");';
			}
			die;

		}


		static function vwvs_playlist_m3u() {
			nocache_headers();
			$options = get_option( 'VWvideoShareOptions' );

			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Public M3U playlists are read-only and consumed by media players.
			$playlist = isset( $_GET['playlist'] ) ? sanitize_file_name( wp_unslash( $_GET['playlist'] ) ) : '';

			$listCode = '#EXTM3U';

			if ( $playlist ) {
				$args = array(
					'post_type'                 => $options['custom_post'],
					'post_status'               => 'publish',
					'posts_per_page'            => 100,
					'order'                     => 'DESC',
					'orderby'                   => 'post_date',
					$options['custom_taxonomy'] => $playlist,
				);

				$postslist = get_posts( $args );

				if ( count( $postslist ) > 0 ) {
					foreach ( $postslist as $item ) {
						if ( self::video_access_error( $item, $options ) ) {
							continue;
						}
						$listCode .= "\r\n" . self::path2url( self::videoPath( $item->ID ) );
					}
				}
			}

			if ( ob_get_level() > 0 ) {
				ob_clean();
			}
			echo esc_html( $listCode );
			die;

		}

//shortcodes

		static	function generateName( $fn ) {
				$fn = sanitize_file_name( $fn );
				$ext = strtolower( pathinfo( $fn, PATHINFO_EXTENSION ) );

				if ( ! in_array( $ext, self::extensions_video() ) ) {
					echo 'Extension not allowed!';
					exit;
				}

				// unpredictable name
				return md5( uniqid( $fn, true ) ) . '.' . $ext;
			}
			
		static function vwvs_upload() {

			if ( ! is_user_logged_in() ) {
				echo 'Login required!';
				exit;
			}
			$current_user = wp_get_current_user();
			$request_value = static function( $header, $field ) {
				if ( isset( $_SERVER[ $header ] ) && is_scalar( $_SERVER[ $header ] ) ) {
					// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each caller applies the type-appropriate sanitizer after URL decoding.
					return rawurldecode( wp_unslash( $_SERVER[ $header ] ) );
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload nonce is verified below; each caller sanitizes by field type.
				return ( isset( $_POST[ $field ] ) && is_scalar( $_POST[ $field ] ) ) ? wp_unslash( $_POST[ $field ] ) : '';
			};

			$nonce = sanitize_text_field( $request_value( 'HTTP_X_WVVS_NONCE', 'vwvs_upload_nonce' ) );
			if ( ! wp_verify_nonce( $nonce, 'vwvs_upload_nonce' ) ) {
				status_header( 403 );
				echo esc_html__( 'Invalid upload request.', 'video-share-vod' );
				exit;
			}

			$owner = absint( $request_value( 'HTTP_X_OWNER', 'owner' ) );

			if ( $owner && ! current_user_can( 'edit_users' ) && $owner != $current_user->ID ) {
				echo 'Only admin can upload for others!';
				exit;
			}
			if ( ! $owner ) {
				$owner = $current_user->ID;
			}

			$playlist = sanitize_text_field( $request_value( 'HTTP_X_PLAYLIST', 'playlist' ) );

			// if csv sanitize as array
			if ( strpos( $playlist, ',' ) !== false ) {
				$playlists = explode( ',', $playlist );
				foreach ( $playlists as $key => $value ) {
					$playlists[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$playlist = $playlists;
			}

			if ( ! $playlist ) {
				echo 'Playlist required!';
				exit;
			}

			$category = absint( $request_value( 'HTTP_X_CATEGORY', 'category' ) );

			$tag = sanitize_text_field( $request_value( 'HTTP_X_TAG', 'tag' ) );

			// if csv sanitize as array
			if ( strpos( $tag, ',' ) !== false ) {
				$tags = explode( ',', $tag );
				foreach ( $tags as $key => $value ) {
					$tags[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$tag = $tags;
			} else {
				$tag = sanitize_file_name( trim( $tag ) );
			}

			$description = wp_encode_emoji( sanitize_textarea_field( $request_value( 'HTTP_X_DESCRIPTION', 'description' ) ) );

			// echo "<br>$category<br>$playlist<br>$description";

			$options = get_option( 'VWvideoShareOptions' );
			if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! self::hasPriviledge( $options['shareList'] ?? '' ) ) {
				status_header( 403 );
				exit;
			}

			$dir = sanitize_text_field( $options['uploadsPath'] );
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/uploads';
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/';

			ob_clean();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Filename is URL-decoded then sanitized for filesystem use.
			$fn = isset( $_SERVER['HTTP_X_FILENAME'] ) ? sanitize_file_name( rawurldecode( wp_unslash( $_SERVER['HTTP_X_FILENAME'] ) ) ) : false;

			$path = '';

			if ( $fn ) {
				// AJAX call
				$path       = $dir . self::generateName( $fn );
				$filesystem = self::filesystem();
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- XMLHttpRequest sends the video as the raw request body.
				$upload_body = file_get_contents( 'php://input' );
				if ( ! $filesystem || false === $upload_body || ! $filesystem->put_contents( $path, $upload_body, FS_CHMOD_FILE ) ) {
					status_header( 500 );
					echo esc_html__( 'Unable to store the uploaded video.', 'video-share-vod' );
					exit;
				}
				$el    = array_shift( explode( '.', $fn ) );
				$title = ucwords( str_replace( '-', ' ', sanitize_file_name( $el ) ) );

				echo wp_kses_post( self::importFile( $path, $title, $owner, $playlist, $category, $tag, $description ) );

				// echo "Video was uploaded.";
			} else {
				// form submit
					// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Uploaded files are validated with is_uploaded_file() and filenames are sanitized below.
					$files = isset( $_FILES['fileselect'] ) ? $_FILES['fileselect'] : array();

					if ( ! empty( $files['error'] ) ) {
						if ( is_array( $files['error'] ) ) {
							foreach ( $files['error'] as $id => $err ) {
								if ( $err == UPLOAD_ERR_OK ) {
									$fn = sanitize_file_name( $files['name'][ $id ] );
									$path = $dir . self::generateName( $fn );
									if ( empty( $files['tmp_name'][ $id ] ) || ! is_uploaded_file( $files['tmp_name'][ $id ] ) || ! self::moveFile( $files['tmp_name'][ $id ], $path ) ) {
										continue;
									}
								$title = ucwords( str_replace( '-', ' ', sanitize_file_name( array_shift( explode( '.', $fn ) ) ) ) );

								echo wp_kses_post( self::importFile( $path, $title, $owner, $playlist, $category, $tag, $description ) ) . '<br>';

								echo 'Video was uploaded using fallback method as HTML5 drag & drop uploader JavaScript did not load/work.';
							}
						}
					}
				}
			}

			die;
		}

		static function embedCode( $embedCode, $title, $instructions ) {
			$htmlCode .= '<br><h5>' . esc_html( $title ) . '</h5>';
			$htmlCode .= '<textarea style="width:95%; height: 160px">';
				// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- This is copy-only code within an escaped textarea, not a page script.
				$htmlCode .= esc_textarea( '<script src="' . includes_url() . 'js/jquery/jquery.js" type="text/javascript"></script>' . "\r\n\r\n" );
			$htmlCode .= esc_textarea( $embedCode );
			$htmlCode .= '</textarea>';
			$htmlCode .= '<br>' . esc_html( $instructions );
			return $htmlCode;
		}


		static function adVAST( $id ) {

			$options = get_option( 'VWvideoShareOptions' );

			// Ads enabled?
			$showAds = $options['adsGlobal'];

			// video exception playlists
			if ( $id ) {
				$lists = wp_get_post_terms( $id, $options['custom_taxonomy'], array( 'fields' => 'names' ) );
				if ( is_array( $lists ) ) {
					foreach ( $lists as $playlist ) {
						if ( strtolower( $playlist ) == 'sponsored' ) {
							$showAds = true;
						}
						if ( strtolower( $playlist ) == 'adfree' ) {
							$showAds = false;
						}
					}
				}
			}

			// no ads for premium users
			if ( $showAds ) {
				if ( self::hasPriviledge( $options['premiumList'] ) ) {
					$showAds = false;
				}
			}

			if ( ! $showAds ) {
				return '';
			} else {
				return $options['vast'];
			}

		}


		// !permission functions

		// if any key matches any listing
		public static function inList( $keys, $data ) {
			if ( ! $keys ) {
				return 0;
			}

			$list = explode( ',', strtolower( trim( $data ) ) );

			foreach ( $keys as $key ) {
				foreach ( $list as $listing ) {
					if ( strtolower( trim( $key ) ) == trim( $listing ) ) {
						return 1;
					}
				}
			}

					return 0;
		}


		public static function hasPriviledge( $csv ) {
			// determines if user is in csv list (role, id, email)

			if ( strpos( $csv, 'Guest' ) !== false ) {
				return 1;
			}

			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();

				// access keys : roles, #id, email
				if ( $current_user ) {
					$userkeys   = $current_user->roles;
					$userkeys[] = $current_user->ID;
					$userkeys[] = $current_user->user_email;
				}

				if ( self::inList( $userkeys, $csv ) ) {
					return 1;
				}
			}

			return 0;
		}


		static function hasRole( $role ) {
			if ( ! is_user_logged_in() ) {
				return false;
			}

			$current_user = wp_get_current_user();

			$role = strtolower( $role );

			if ( in_array( $role, $current_user->roles ) ) {
				return true;
			} else {
				return false;
			}
		}


		static function getRoles() {
			if ( ! is_user_logged_in() ) {
				return 'None';
			}

			$current_user = wp_get_current_user();

			return implode( ', ', $current_user->roles );
		}


		static function arrayRand( $arrX ) {
			$randIndex = array_rand( $arrX );
			return $arrX[ $randIndex ];
		}


		static function poweredBy() {
			$options = self::getOptions();

			$state = 'block';
			if ( ! $options['videowhisper'] ) {
				$state = 'none';
			}

			return '<div id="VideoWhisper" style="text-align: center; display: ' . $state . ';"><p>' . self::arrayRand( array( 'Developed with', 'Published with', 'Powered by', 'Added with', 'Managed by' ) ) . ' VideoWhisper <a href="https://videosharevod.com/">Video Share VOD ' . self::arrayRand( array( 'Turnkey Site Solution', 'Site Software', 'WordPress Plugin', 'Site Script', 'for WordPress', 'Turnkey Site Builder' ) ) . '</a>.</p></div>';
		}

		// ! Custom Post Pages

		static function single_template( $single_template ) {

			if ( ! is_single() ) {
				return $single_template;
			}

			$options = get_option( 'VWvideoShareOptions' );

			$postID = get_the_ID();
			if ( get_post_type( $postID ) != $options['custom_post'] ) {
				return $single_template;
			}

			if ( $options['postTemplate'] == '+plugin' ) {
				$single_template_new = dirname( __FILE__ ) . '/template-video.php';
				if ( file_exists( $single_template_new ) ) {
					return $single_template_new;
				}
			}

			$single_template_new = get_template_directory() . '/' . $options['postTemplate'];

			if ( file_exists( $single_template_new ) ) {
				return $single_template_new;
			} else {
				return $single_template;
			}
		}


		static function the_content( $content ) {
			if ( ! is_single() ) {
				return $content;
			}
			$postID = get_the_ID();

			$options = get_option( 'VWvideoShareOptions' );

			if ( get_post_type( $postID ) != $options['custom_post'] ) {
				return $content;
			}

			// Playground fixtures deliberately have no source video. Show their
			// full static poster rather than enqueueing a player or a conversion.
			if ( ! empty( $options['playgroundDemo'] ) && get_post_meta( $postID, 'vwvs_playground_demo_key', true ) ) {
				$preview_path = get_post_meta( $postID, 'vwvs_playground_demo_preview', true );
				$preview      = '';
				if ( $preview_path && file_exists( $preview_path ) ) {
					$preview = '<p><img class="vwvs-playground-static-preview" src="' . esc_url( self::path2url( $preview_path ) ) . '" alt="' . esc_attr( get_the_title( $postID ) ) . '"></p>';
				}

				$videos_page_id = absint( $options['p_videowhisper_videos'] ?? 0 );
				$videos_url     = $videos_page_id ? get_permalink( $videos_page_id ) : home_url( '/videos/' );
				return '<div class="vwvs-playground-static ui segment">'
					. '<p><strong>' . esc_html__( 'Static Playground video sample', 'video-share-vod' ) . '</strong></p>'
					. $preview
					. '<p>' . esc_html__( 'This card demonstrates the VOD directory with a supplied poster only. It intentionally does not contain a video file, start playback, run FFmpeg, or contact an external video service.', 'video-share-vod' ) . '</p>'
					. '<p><a class="button" href="' . esc_url( $videos_url ) . '">' . esc_html__( 'Back to videos', 'video-share-vod' ) . '</a></p>'
					. '</div>';
			}

			if ( $options['videoWidth'] ) {
				$wCode = ' width="' . trim( $options['videoWidth'] ) . '"';
			} else {
				$wCode = '';
			}

			$addCode = VideoShareVOD\Short_Drama::video_page_labels( get_post( $postID ), $options );
			$addCode .= '<div class="videowhisperPlayerContainer"><!--video_page:' . $postID . $wCode . '-->[videowhisper_player video="' . $postID . '" embed="1" ' . $wCode . ']</div>';
			$addCode .= VideoShareVOD\Video_License::render( get_post( $postID ), $options );

			// playlist
			global $wpdb;

			$terms = get_the_terms( $postID, $options['custom_taxonomy'] );

			if ( $terms && ! is_wp_error( $terms ) ) {

				$paymentRequired = '';
				$addCode        .= '<span class="w-actionbo">';
				foreach ( $terms as $term ) {

					if ( class_exists( 'VWliveStreaming' ) ) {
						if ( $options['vwls_channel'] ) {

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared channel lookup is scoped to a rendered playlist term.
				$channelID = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name = %s and post_type='channel' LIMIT 0,1", $term->slug ) );

							if ( $channelID ) {
								$addCode .= ' <a title="' . esc_attr__( 'Channel', 'video-share-vod' ) . ': ' . esc_attr( $term->name ) . '" class="videowhisper_playlist_channel button g-btn type_red size_small mk-button dark-color  mk-shortcode two-dimension small ui tag label" href="' . esc_url( get_post_permalink( $channelID ) ) . '">' . esc_html( $term->name ) . ' ' . esc_html__( 'Channel', 'video-share-vod' ) . '</a> ';
								$current_user = wp_get_current_user();
								if ( ! VWliveStreaming::userPaidAccess( $current_user->ID, $channelID ) ) {
									return '<h4>' . esc_html__( 'Paid Channel Video', 'video-share-vod' ) . '</h4><p>' . esc_html__( 'This video is only accessible after paying for channel:', 'video-share-vod' ) . ' <a class="button" href="' . esc_url( get_permalink( $channelID ) ) . '">' . esc_html( $term->slug ) . '</a></p> <h5>' . esc_html__( 'Paid Video Preview', 'video-share-vod' ) . '</h5>' . do_shortcode( '[videowhisper_preview video="' . intval( $postID ) . '"]' );
								}
							}
						}
					}
					$addCode .= ' <a title="' . esc_attr__( 'Playlist', 'video-share-vod' ) . ': ' . esc_attr( $term->name ) . '" class="videowhisper_playlist button g-btn type_secondary size_small mk-button dark-color  mk-shortcode two-dimension small ui tag label" href="' . esc_url( get_term_link( $term->slug, $options['custom_taxonomy'] ) ) . '">' . esc_html( $term->name ) . '</a> ';

				}
				$addCode .= '</span>';

			}

			$views = get_post_meta( $postID, 'video-views', true );
			if ( ! $views ) {
				$views = 0;
			}

			$addCode .= '<span class="videowhisper_views ui label pointing up">' . esc_html__( 'Video Views', 'video-share-vod' ) . ': ' . esc_html( $views ) . '</span>';

			// ! show reviews
			if ( $options['rateStarReview'] ) {
				// tab : reviews
				if ( shortcode_exists( 'videowhisper_review' ) ) {
					$addCode .= '<h3>' . esc_html__( 'My Review', 'video-share-vod' ) . '</h3>' . do_shortcode( '[videowhisper_review content_type="video" post_id="' . $postID . '" content_id="' . $postID . '"]' );
				} else {
					$addCode .= 'Warning: shortcodes missing. Plugin <a target="_plugin" href="https://wordpress.org/plugins/rate-star-review/">Rate Star Review</a> should be installed and enabled or feature disabled.';
				}

				if ( shortcode_exists( 'videowhisper_reviews' ) ) {
					$addCode .= '<h3>' . esc_html__( 'Reviews', 'video-share-vod' ) . '</h3>' . do_shortcode( '[videowhisper_reviews post_id="' . $postID . '"]' );
				}
			}

			$addCode .= '<STYLE>' . html_entity_decode( stripslashes( $options['containerCSS'] ) ) . '</STYLE>';

			return $addCode . $content;
		}


		static function channel_page( $content ) {
			if ( ! is_single() ) {
				return $content;
			}
			$postID = get_the_ID();

			if ( get_post_type( $postID ) != 'channel' ) {
				return $content;
			}

			$channel = get_post( $postID );

			$addCode = '<div class="w-actionbox color_alternate"><h3>' . esc_html__( 'Channel Playlist', 'video-share-vod' ) . '</h3> ' . '[videowhisper_videos menu="0" playlist="' . esc_attr( $channel->post_name ) . '"] </div>';

			return $addCode . $content;

		}


		static function tvshow_page( $content ) {
			if ( ! is_single() ) {
				return $content;
			}

			$options = get_option( 'VWvideoShareOptions' );
			$postID  = get_the_ID();
			if ( get_post_type( $postID ) != $options['tvshows_slug'] ) {
				return $content;
			}

			$tvshow = get_post( $postID );

			$imageCode         = '';
			$post_featured_image = '';
			$post_thumbnail_id = get_post_thumbnail_id( $postID );
			if ( $post_thumbnail_id ) {
				$post_featured_image = wp_get_attachment_image_src( $post_thumbnail_id, 'featured_preview' );
			}

			if ( $post_featured_image ) {
				$imageCode = '<IMG style="padding-bottom: 20px; padding-right:20px" SRC ="' . esc_url( esc_attr( $post_featured_image )[0]) . '" WIDTH="' . esc_attr( $post_featured_image[1] ) . '" HEIGHT="' . esc_attr( $post_featured_image[2] ) . '" ALIGN="LEFT">';
			}

			$addCode = '<br style="clear:both"><div class="w-actionbox color_alternate"><h3>' . esc_html__( 'Episodes', 'video-share-vod' ) . '</h3> ' . '[videowhisper_videos menu="0" playlist="' . esc_attr( $tvshow->post_name ) . '" select_category="0"] </div>';

			return $imageCode . $content . $addCode;

		}


		// ! Conversions


		// if $action was already done in last $expire, return false
		static function timeTo( $action, $expire = 60, $options = '' ) {
			if ( ! $options ) {
				$options = get_option( 'VWvideoShareOptions' );
			}

			$cleanNow = false;

			$ztime = time();

			$lastClean     = 0;
			$lastCleanFile = $options['uploadsPath'] . '/' . $action . '.txt';

			if ( ! file_exists( $dir = dirname( $lastCleanFile ) ) ) {
				wp_mkdir_p( $dir );
			} elseif ( file_exists( $lastCleanFile ) ) {
				$lastClean = file_get_contents( $lastCleanFile );
			}

			if ( ! $lastClean ) {
				$cleanNow = true;
			} elseif ( $ztime - $lastClean > $expire ) {
				$cleanNow = true;
			}

			if ( $cleanNow ) {
				file_put_contents( $lastCleanFile, $ztime );
			}

				return $cleanNow;
		}


		static function timeToGet( $action, $options = '' ) {
			if ( ! $options ) {
				$options = get_option( 'VWvideoShareOptions' );
			}

			$lastCleanFile = $options['uploadsPath'] . '/' . $action . '.txt';

			if ( file_exists( $lastCleanFile ) ) {
				$lastClean = file_get_contents( $lastCleanFile );
			}

			return $lastClean;
		}


		static function optimumBitrate( $width, $height, $options ) {
			if ( ! $width ) {
				return 500;
			}
			if ( ! $height ) {
				return 500;
			}

			if ( ! $options ) {
				$options = get_option( 'VWvideoShareOptions' );
			}

			$bitrateHD = $options['bitrateHD'];
			if ( ! $bitrateHD ) {
				$bitrateHD = 8192;
			}

			$pixels = $width * $height;

			/*
			$bitrate = 500;
			if ($pixels >= 640*360) $bitrate = 1000;
			if ($pixels >= 854*480) $bitrate = 2500;
			if ($pixels >= 1280*720) $bitrate = 5000;
			if ($pixels >= 1920*1080) $bitrate = 8000;
			*/

			$bitrate = floor( $pixels * $bitrateHD / 2073600 );

			if ( $bitrate < 500 ) {
				return 500;
			}

			return $bitrate;
		}


		static function postProcess( $post_id ) {
			// retrieve current alternate videos
				$videoAdaptive = get_post_meta( $post_id, 'video-adaptive', true );
			if ( $videoAdaptive ) {
				$videoAlts = $videoAdaptive;
			} else {
				$videoAlts = array();
			}

				$needUpdate = 0;

			foreach ( $videoAlts as $key => $alt ) {
				if ( ! array_key_exists( 'postprocessed', $alt ) ) {
					if ( array_key_exists( 'attach', $alt ) ) {
						if ( $alt['attach'] ) {
							if ( file_exists( $alt['file'] ) ) {
								if ( filemtime( $alt['file'] ) ) {
									if ( time() - filemtime( $alt['file'] ) > 10 ) {
										// attach to media library
										if ( array_key_exists( 'attach', $alt ) ) {
											if ( $alt['attach'] ) {
														// filter wp_get_attachment_url for file outside uploads folder

														$filetype = wp_check_filetype( $alt['filename'] );

														$attachment_args = array(
															'guid'           => self::path2url( $alt['file'] ),
															'post_parent'    => $post_id,
															'post_mime_type' => $filetype['type'],
															'post_title'     => $alt['filename'],
															'post_content'   => '',
															'post_status'    => 'inherit',
														);

														// delete previous, if already present
														$attachments = get_posts( $attachment_args );
														if ( $attachments ) {
															foreach ( $attachments as $attachment ) {
																						wp_delete_attachment( $attachment->ID, true );
															}
														}

														$attach_id = wp_insert_attachment( $attachment_args, $alt['file'] );

														// Make sure that this file is included, as wp_generate_attachment_metadata() depends on it.
														require_once ABSPATH . 'wp-admin/includes/media.php';
														require_once ABSPATH . 'wp-admin/includes/image.php';

														// Generate the metadata for the attachment, and update the database record.
														$attach_data = wp_generate_attachment_metadata( $attach_id, $alt['file'] );
														if ( ! empty( $attach_data ) ) {
															wp_update_attachment_metadata( $attach_id, $attach_data );
														}
											}
										}

										$videoAlts[ $key ]['postprocessed'] = 1;
										$needUpdate                         = 1;

									}
								}
							}
						}
					}
				}
			}

			if ( $needUpdate ) {
				update_post_meta( $post_id, 'video-adaptive', $videoAlts );
			}

		}


		static function convertVideo( $post_id, $overwrite = false, $verbose = false, $singleFormat = '' ) {

			if ( $verbose ) {
				echo '<BR>' . esc_html( "convertVideo($post_id, $overwrite , $verbose, $singleFormat)" );
			}

			if ( ! $post_id ) {
				return;
			}

			$options = get_option( 'VWvideoShareOptions' );

			if ( ! $options['convertMobile'] && ! $options['convertHigh'] && ! $overwrite ) {
				return;
			}

			$videoPath = get_post_meta( $post_id, 'video-source-file', true );
			$videoSize = intval( @filesize( $videoPath ) );

			if ( $verbose ) {
				echo '<BR>' . esc_html( "<BR>path: $videoPath size: $videoSize" );
			}

			if ( ! $videoPath ) {
				return;
			}

			$sourceExt = pathinfo( $videoPath, PATHINFO_EXTENSION );

			$videoWidthM  = $videoWidth = intval( get_post_meta( $post_id, 'video-width', true ) );
			$videoHeightM = $videoHeight = intval( get_post_meta( $post_id, 'video-height', true ) );
			if ( $verbose ) {
				echo "<BR>" . esc_html( "width, height: $videoWidth, $videoHeight" );
			}
			if ( $verbose ) {
				if ( ! $videoWidth ) {
					echo ' - Update Info';
				}
			}

			if ( ! $videoWidth ) {
				return; // no size detected yet
			}

				$videoCodec = get_post_meta( $post_id, 'video-codec-video', true );
			$audioCodec     = get_post_meta( $post_id, 'video-codec-audio', true );

			if ( $verbose ) {
				echo '<BR>' . esc_html( "codecs: $videoCodec, $audioCodec" );
			}

			if ( ! $videoCodec ) {
				return; // no codec detected yet
			}

			$videoBitrate = get_post_meta( $post_id, 'video-bitrate', true );

			$rotate = intval( get_post_meta( $post_id, 'video-rotate', true ) );

			// valid mp4 for html5 playback?
			if ( ( $sourceExt == 'mp4' ) && ( $videoCodec == 'h264' ) && ( $audioCodec = 'aac' ) ) {
				$isMP4 = 1;
			} else {
				$isMP4 = 0;
			}

			// convertWatermark
			$cmdW = '';
			if ( $options['convertWatermark'] ) {
				if ( file_exists( $options['convertWatermark'] ) ) {
					$cmdW = ' -i "' . $options['convertWatermark'] . '" -filter_complex "[0:v][1:v] overlay=' . $options['convertWatermarkPosition'] . '[outv]" -map "[outv]" -map 0:a ';
				}
			}

			// retrieve current alternate videos
			$videoAdaptive = get_post_meta( $post_id, 'video-adaptive', true );

			if ( $videoAdaptive ) {
				if ( is_array( $videoAdaptive ) ) {
					$videoAlts = $videoAdaptive;
				} else {
					$videoAlts = unserialize( $videoAdaptive, array( 'allowed_classes' => false ) );
				}
			} else {
				$videoAlts = array();
			}

				// conversion formats
				$formats = array();

			if ( ! $singleFormat || $singleFormat == 'preview' ) {
				// preview format

				if ( $options['convertPreview'] ) {

					$switchResolution = ( abs( $rotate ) / 90 ) % 2;
					if ( $switchResolution ) {
						$oW          = $videoWidth;
						$videoWidth  = $videoHeight;
						$videoHeight = $oW;
					}
					// preview : thumbnail size

					// crop input to fit thumb ratio
					$Aspect = $videoWidth / $videoHeight;
					if ( floatval( $options['thumbHeight'] ) ) {
						$newAspect = floatval( $options['thumbWidth'] ) / floatval( $options['thumbHeight'] );
					} else {
						$newAspect = 1.33;
					}

					$newX = 0;
					$newY = 0;

					if ( $newAspect > $Aspect ) {
						$newWidth  = $videoWidth;
						$newHeight = floor( $videoWidth / $newAspect );
						$newY      = floor( ( $videoHeight - $newHeight ) / 2 );

					} else // cut width
					{
						$newWidth  = floor( $videoHeight * $newAspect );
						$newX      = floor( ( $videoWidth - $newWidth ) / 2 );
						$newHeight = $videoHeight;
					}

					$cmdCrop = '';
					if ( $Aspect != $newAspect ) {
						$cmdCrop = 'crop=' . $newWidth . ':' . $newHeight . ':' . $newX . ':' . $newY . ', '; // crop only if different aspect
					}

					$videoWidthM  = $options['thumbWidth'];
					$videoHeightM = $options['thumbHeight'];
					$cmdFilters   = ' -vf "' . $cmdCrop . 'scale=' . $videoWidthM . ':' . $videoHeightM . '"'; // crop if needed, then scale remaining

					$newBitrate = self::optimumBitrate( $videoWidthM, $videoHeightM, $options );
					// no need to use more than before
					if ( $videoBitrate ) {
						if ( $newBitrate > $videoBitrate - 50 ) {
													$newBitrate = $videoBitrate - 50;
						}
					}

					$formats[] = array(
						// Mobile: MP4/H.264, Baseline profile, max 1024, for wide compatibility
						// -noautorotate
						'id'          => 'preview',
						'cmd'         => ' ' . $options['convertPreviewInput'] . $cmdFilters . ' -b:v ' . $newBitrate . 'k -maxrate ' . $newBitrate . 'k -bufsize ' . $newBitrate . 'k ' . $options['codecVideoPreview'] . ' ' . $options['codecAudioPreview'] . ' ' . $options['convertPreviewOutput'],
						'width'       => $videoWidthM,
						'height'      => $videoHeightM,
						'bitrate'     => $newBitrate + 64,
						'type'        => 'video/mp4',
						'extension'   => 'mp4',
						'noWatermark' => 1,
						'noHLS'       => 1,
						'attach'      => $options['attachPreview'],
					);
				} else {
					// delete old file if present
					$oldFile = $videoAlts['preview']['file'] ?? '';
					if ( self::managed_video_output( $post_id, 'preview', $oldFile ) ) {
						VideoShareVOD\Managed_Media_Cleanup::delete( $oldFile, $options['uploadsPath'] ?? '' );
					}

					unset( $videoAlts['preview'] );
				}
			}

			if ( ! $singleFormat || $singleFormat == 'mobile' ) {
				// mobile format
				if ( $options['convertMobile'] == 2 || ( ! $isMP4 && $options['convertMobile'] == 1 ) ) {

					$videoWidthM  = $videoWidth;
					$videoHeightM = $videoHeight;

					if ( $videoWidthM * $videoHeightM > 1024 * 768 ) {
						$videoWidthM  = 1024;
						$videoHeightM = ceil( $videoHeight * 1024 / $videoWidth );
					}

					$newBitrate = 600;

					// no need to use more than before
					if ( $videoBitrate ) {
						if ( $newBitrate > $videoBitrate - 50 ) {
													$newBitrate = $videoBitrate - 50;
						}
					}

					$formats[] = array(
						// Mobile: MP4/H.264, Baseline profile, max 1024, for wide compatibility
						// -pix_fmt yuv420p -force_key_frames "expr:gte(t,n_forced*5)"
						'id'        => 'mobile',
						'cmd'       => $options['codecVideoMobile'] . ' -b:v ' . $newBitrate . 'k -maxrate ' . $newBitrate . 'k -bufsize ' . $newBitrate . 'k ' . ' -pix_fmt yuv420p ' . $options['codecAudioMobile'], // ' -s '.$videoWidthM.'x'.$videoHeightM. ' '
						'width'     => $videoWidthM,
						'height'    => $videoHeightM,
						'bitrate'   => $newBitrate + 64,
						'type'      => 'video/mp4',
						'extension' => 'mp4',
						'attach'    => 0,
					);
				} else {
					// delete old file if present
					$oldFile = $videoAlts['mobile']['file'] ?? '';
					if ( self::managed_video_output( $post_id, 'mobile', $oldFile ) ) {
						VideoShareVOD\Managed_Media_Cleanup::delete( $oldFile, $options['uploadsPath'] ?? '' );
					}

					unset( $videoAlts['mobile'] );
				}
			}

				// !high format

				// convertHigh
				// 0 = No
				// 1 = Auto
				// 2 = Auto + Bitrate
				// 3 = Always

			if ( ! $singleFormat || $singleFormat == 'high' ) {

				$newBitrate = self::optimumBitrate( $videoWidth, $videoHeight, $options );
				if ( $videoBitrate ) {
					if ( $newBitrate > $videoBitrate - 96 ) {
											$newBitrate = $videoBitrate - 96; // don't increase (also includes 96 sound)
					}
				}

				if ( $options['convertHigh'] == 3 || ( ! $isMP4 && $options['convertHigh'] >= 1 ) || ( ( $videoBitrate > $newBitrate ) && $options['convertHigh'] >= 2 ) ) {
					// high quality mp4
					// video
					// -force_key_frames "expr:gte(t,n_forced*5)"

					$cmdV = $options['codecVideoHigh'] . ' -b:v ' . $newBitrate . 'k -maxrate ' . $newBitrate . 'k -bufsize ' . $newBitrate . 'k -pix_fmt yuv420p ';

					// if h264 copy for auto or autobitrate if lower
					if ( $videoCodec == 'h264' && $options['convertHigh'] == 1 || ( $videoCodec == 'h264' && ( $videoBitrate <= $newBitrate ) && $options['convertHigh'] == 2 ) ) {
						$cmdV       = '-c:v copy';
						$newBitrate = $videoBitrate;
					}

					// audio
					$cmdA = $options['codecAudioHigh'];
					if ( $audioCodec == 'aac' && $options['convertHigh'] == 1 ) {
						$cmdA = '-c:a copy';
					}

					$formats[] = array(
						'id'        => 'high',
						'cmd'       => $cmdV . ' ' . $cmdA,
						'width'     => $videoWidth,
						'height'    => $videoHeight,
						'bitrate'   => intval( $newBitrate ) + 96,
						'type'      => 'video/mp4',
						'extension' => 'mp4',
						'attach'    => $options['attachHigh'],
					);

				} else {
					// delete old file if present
					$oldFile = $videoAlts['high']['file'] ?? '';
					if ( self::managed_video_output( $post_id, 'high', $oldFile ) ) {
						VideoShareVOD\Managed_Media_Cleanup::delete( $oldFile, $options['uploadsPath'] ?? '' );
					}

					unset( $videoAlts['high'] );
				}
			}

			if ( $verbose ) {
				echo '<h4>Conversion Formats</h4><pre>' . esc_html( wp_json_encode( $formats, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
			}

				// hook formats
				$formats = apply_filters( 'videosharevod_formats', $formats );

				$path = dirname( $videoPath );

				$cmdS  = ''; //single process (string)
				$cmdHS = array();

				// generate missing formats (or overwrite all)
			foreach ( $formats as $format ) {
				if ( ! isset( $videoAlts[ $format['id'] ] ) || $overwrite ) {
					if ( ! $singleFormat || $singleFormat == $format['id'] ) {
						$alt = $format;

						$newFile         = $post_id . '_' . $alt['id'] . '_' . md5( uniqid( $post_id . $alt['id'], true ) ) . '.' . $alt['extension'];
						$alt['filename'] = $newFile;
						$alt['file']     = $path . '/' . $newFile;

						// delete old file
						$oldFile = $videoAlts[ $format['id'] ]['file'] ?? '';
						if ( $oldFile !== $alt['file'] && self::managed_video_output( $post_id, $format['id'], $oldFile ) ) {
							VideoShareVOD\Managed_Media_Cleanup::delete( $oldFile, $options['uploadsPath'] ?? '' );
						}

						$cmdS .= ' ' . $format['cmd'] . ' "' . ( $alt['file'] ?? '_none_' ) . '"';

						unset( $alt['cmd'] );

						// a process for each output file
						if ( ! $options['convertSingleProcess'] ) {
							$logPath = $path . '/' . $post_id . '-' . $alt['id'] . '.txt';
							$cmdPath = $path . '/' . $post_id . '-' . $alt['id'] . '-cmd.txt';

							$cmd = 'ulimit -t 7200;  time (' . sanitize_text_field( $options['ffmpegControl'] ) . ' ' . sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -i "' . $videoPath . '"' . ( isset($alt['noWatermark']) ? '' : $cmdW ) . ' ' . $format['cmd'] . ' "' . $alt['file'] . '") &>' . $logPath . ' &';

							self::convertAdd( $cmd );

							if ( $options['enable_exec'] ) {
								exec( escapeshellcmd( "echo '$cmd' >> $cmdPath" ), $output, $returnvalue );
							}

							$alt['log'] = $logPath;
							$alt['cmd'] = $cmd;

							if ( $verbose ) {
								echo '<BR>' . esc_html( " + Queue Conversion: $cmd" );
							}
						}

						// segment output for HLS
						if ( $options['convertHLS'] ) {

							if ( !isset($alt['noHLS']) || !$alt['noHLS'] ) {
								$newF = $path . '/' . $post_id . '_' . $alt['id'] . '_' . md5( uniqid( $post_id . $alt['id'], true ) );
								if ( ! file_exists( $newF ) ) {
									wp_mkdir_p( $newF );
								}

								$alt['hls'] = $newF;

								$logPath = $path . '/' . $post_id . '-' . $alt['id'] . '-hls.txt';
								$cmdPath = $path . '/' . $post_id . '-' . $alt['id'] . '-hls-cmd.txt';

								$cmdH = 'ulimit -t 7200; ' . sanitize_text_field( $options['ffmpegControl'] ) . ' ' . sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -i "' . $alt['file'] . '" -flags -global_header -map 0 -f segment -segment_list "' . $alt['hls'] . '/index.m3u8" -segment_time 2 -segment_list_type m3u8 ' . $alt['hls'] . '/segment%05d.ts' . ' &>' . $logPath . ' &';

								// if input exists start now, otherwise start later
								if ( ! $options['convertSingleProcess'] && file_exists( $alt['file'] ) ) {
									self::convertAdd( $cmdH );
									if ( $verbose ) {
										echo '<BR>' . esc_html( " + Queue HLS 1: $cmdH" );
									}
								} else {
														$cmdHS[] = $cmdH;
								}

								if ( $options['enable_exec'] ) {
									exec( escapeshellcmd( "echo '$cmdH' >> $cmdPath" ), $output, $returnvalue );
								}

								$alt['logHLS'] = $logPath;
								$alt['cmdHLS'] = $cmdH;

							}
						}

						// update alternatives info
						$videoAlts[ $alt['id'] ] = $alt;

					}
				}
			}

				// run all conversions in a single process (one input, multiple outputs)
			if ( $options['convertSingleProcess'] && $cmdS ) {
				$logPath = $path . '/' . $post_id . '-convert.txt';
				$cmdPath = $path . '/' . $post_id . '-convert-cmd.txt';

				$cmd = 'ulimit -t 7200; ' . sanitize_text_field( $options['ffmpegControl'] ) . ' ' . sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -i ' . $videoPath . $cmdW . ' ' . $cmdS . ' &>' . $logPath . ' &';

				self::convertAdd( $cmd );
				if ( $options['enable_exec'] ) {
					exec( escapeshellcmd( "echo '$cmd' >> $cmdPath" ), $output, $returnvalue );
				}

				if ( $verbose ) {
					echo '<BR>' . esc_html( " + Queue Conversion SingleProcess: $cmdS" );
				}
			}

				// after conversions, do segmentations
			if ( $options['convertHLS'] ) {
				if ( $cmdHS ) {
					if ( count( $cmdHS ) ) {
						foreach ( $cmdHS as $cmdH ) {
							self::convertAdd( $cmdH );
							if ( $verbose ) {
									echo '<BR>' . esc_html( " + Queue HLS 2: $cmdH" );
							}
						}
					}
				}
			}

						// save adaptive formats records
					update_post_meta( $post_id, 'video-adaptive', $videoAlts );

					update_post_meta( $post_id, 'convert-queued', time() );

			if ( $verbose ) {
				echo '<h4>All Video Formats</h4><pre>' . esc_html( wp_json_encode( $videoAlts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
			}

		}


		static function convertAdd( $cmd ) {
			$options = get_option( 'VWvideoShareOptions' );
			if ( ! $options['enable_exec'] ) {
				return;
			}

			if ( $options['enable_exec'] ) {
				if ( $options['convertInstant'] ) {
					exec( $cmd, $output, $returnvalue );
				} elseif ( ! strstr( $options['convertQueue'], $cmd ) ) {
					$options['convertQueue'] .= ( $options['convertQueue'] ? "\r\n" : '' ) . $cmd;
					update_option( 'VWvideoShareOptions', $options );
					self::convertProcessQueue();
				}
			}

		}


		static function varSave( $path, $var ) {
			file_put_contents( $path, serialize( $var ) );
		}


		static function varLoad( $path ) {
			if ( ! file_exists( $path ) ) {
				return false;
			}

			return unserialize( file_get_contents( $path ), array( 'allowed_classes' => false ) );
		}


		static function convertProcessQueue( $verbose = 0 ) {
			$options = get_option( 'VWvideoShareOptions' );

			if ( ! $options['enable_exec'] ) {
				if ( $verbose ) { echo esc_html__( 'Video preparation is disabled in the plugin settings.', 'video-share-vod' ); }
				return;
			}

			$minTime = 12;
			// not more often than $minTime s
			if ( ! self::timeTo( 'processQueue', $minTime, $options ) ) {
				if ( $verbose ) {
					echo 'Too fast to check again right now! Wait between checks at least (seconds): ' . esc_html( $minTime );
				}
				return;
			}

			if ( ! $options['convertQueue'] ) {
				if ( $verbose ) {
					echo 'Conversion queue is empty: No conversions need to be started!';
				}
				return;

			}
			// detect if ffmpeg is running
			$cmd = "ps aux | grep '" . sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -i' . "'";
			if ( $options['enable_exec'] ) {
				exec( $cmd, $output, $returnvalue );
			}

			$transcoding = 0;
			foreach ( $output as $line ) {
				if ( ! strstr( $line, 'grep' ) ) {
					$columns = preg_split( '/\s+/', $line );
					if ( $verbose ) {
						echo ( $transcoding ? '' : '<br>FFMPEG Active:' ) . '<br>' . esc_html( $line ) . '';
					}
					$transcoding = 1;
				}
			}

			if ( ! $transcoding ) {
				if ( $verbose ) {
					echo '<BR>No conversion process detected. System is available to start new conversions.';
				}

				// extract first command
				$cmds = explode( "\r\n", trim( $options['convertQueue'] ) );
				$cmd  = array_shift( $cmds );

				// save new queue
				$options['convertQueue'] = implode( "\r\n", $cmds );
				update_option( 'VWvideoShareOptions', $options );

				if ( $cmd ) {
					$output = '';
					if ( $options['enable_exec'] ) {
						exec( $cmd, $output, $returnvalue );
					}
					if ( $verbose ) {
						echo '<BR>Starting: ' . esc_html( $cmd );
						if ( is_array( $output ) ) {
							foreach ( $output as $line ) {
								echo '<br>' . esc_html( $line );
							}
						}
					}

					$lastConversion = array(
						'command'    => $cmd,
						'time'       => time(),
						'queueCount' => count( $cmds ),
					);

					$uploadsPath = $options['uploadsPath'];
					if ( ! file_exists( $uploadsPath ) ) {
						wp_mkdir_p( $uploadsPath );
					}
					$lastConversionPath = $uploadsPath . '/lastConversion.txt';

					self::varSave( $lastConversionPath, $lastConversion );
				}
			}

		}


		// ! Snapshots
		static function generateSnapshots( $post_id, $verbose = false ) {
			
			if ( ! $post_id ) {
				return;
			}

			if ($verbose) echo '<br>generateSnapshots: ';


			$videoPath = sanitize_text_field( get_post_meta( $post_id, 'video-source-file', true ) );
			if ( ! $videoPath ) {
				return;
			}

			$options = get_option( 'VWvideoShareOptions' );
			if ( ! $options['enable_exec'] ) {
				return;
			}

			$path      = dirname( $videoPath );
			$imagePath = $path . '/' . $post_id . '.jpg';
			$thumbPath = $path . '/' . $post_id . '_thumb.jpg';
			$logPath   = $path . '/' . $post_id . '-snap.txt';
			$cmdPath   = $path . '/' . $post_id . '-snap-cmd.txt';

			$snapTime      = 9;
			$videoDuration = get_post_meta( $post_id, 'video-duration', true );
			if ( $videoDuration ) {
				if ( $videoDuration < $snapTime ) {
					$snapTime = floor( $videoDuration / 2 );
				}
			}
			
			if (!$videoDuration) $snapTime = 1;

			$cmd = sanitize_text_field( $options['ffmpegControl'] ) . ' ' . sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -i "' . $videoPath . '" -ss 00:00:0' . $snapTime . '.000 -f image2 -vframes 1 "' . $imagePath . '" >& ' . $logPath . ' &';

			if ( $options['enable_exec'] ) {
				exec( $cmd, $output, $returnvalue );
			}
			if ( $options['enable_exec'] ) {
				exec( escapeshellcmd( "echo '$cmd' >> $cmdPath" ), $output, $returnvalue );
			}
			
			if ($verbose) echo ' CMD: ' . esc_html($cmd) . ' RESULT:'; 
			
			update_post_meta( $post_id, 'video-snapshot', $imagePath );

			// probably source snap not ready, yet
			update_post_meta( $post_id, 'video-thumbnail', $thumbPath );

			sleep( 2 );// sleept 2 seconds to allow FFmpeg to finish
			
			if ($verbose) echo '<pre>' . esc_html(file_get_contents($logPath)) . '</pre>';
			
			list($width, $height) = self::generateThumbnail( $imagePath, $thumbPath );
			if ( $width ) {
				update_post_meta( $post_id, 'video-width', $width );
			}
			if ( $height ) {
				update_post_meta( $post_id, 'video-height', $height );
			}
		}


		static function generateThumbnail( $src, $dest ) {
			if ( ! file_exists( $src ) ) {
				return;
			}

			$options = get_option( 'VWvideoShareOptions' );

			// generate thumb
			$thumbWidth  = intval( $options['thumbWidth'] );
			$thumbHeight = intval( $options['thumbHeight'] );

			$srcImage = @imagecreatefromjpeg( $src );
			if ( ! $srcImage ) {
				return;
			}

			list($width, $height) = getimagesize( $src );
			
			if ( !$height ) return; //error getting source size

			$destImage = imagecreatetruecolor( $thumbWidth, $thumbHeight );
			
			// cut to fit thumb aspect
			
					$Aspect = $width / $height; //source aspect 
					if ( floatval( $options['thumbHeight'] ) ) {
						$newAspect = floatval( $options['thumbWidth'] ) / floatval( $options['thumbHeight'] );
					} else {
						$newAspect = 1.33;
					}

					$newX = 0;
					$newY = 0;

					if ( $newAspect > $Aspect ) { //cut height
						$newWidth  = $width;
						$newHeight = floor( $width / $newAspect );
						$newY      = floor( ( $height - $newHeight ) / 2 );

					} else // cut width
					{
						$newWidth  = floor( $height * $newAspect );
						$newX      = floor( ( $width - $newWidth ) / 2 );
						$newHeight = $height;
					}

			imagecopyresampled( $destImage, $srcImage, 0, 0, $newX, $newY, $thumbWidth, $thumbHeight, $newWidth, $newHeight );
			
			imagejpeg( $destImage, $dest, 95 );

			// return source dimensions
			return array( $width, $height );
		}


		static function updatePostThumbnail( $post_id, $overwrite = false, $verbose = false ) {
			$imagePath = get_post_meta( $post_id, 'video-snapshot', true );
			$thumbPath = get_post_meta( $post_id, 'video-thumbnail', true );

			if ( $verbose ) {
				echo '<BR>' . esc_html( "<br>Updating thumbnail ($post_id, $imagePath,  $thumbPath)" );
							}

			if ( ! $imagePath ) {
				self::generateSnapshots( $post_id, $verbose );
			} elseif ( ! file_exists( $imagePath ) ) {
				self::generateSnapshots( $post_id, $verbose );
			} elseif ( $overwrite ) {
				self::generateSnapshots( $post_id, $verbose );
			}

			if ( ! $thumbPath ) {
				self::generateSnapshots( $post_id, $verbose );
			} elseif ( $overwrite || ! file_exists( $thumbPath ) ) {
				list($width, $height) = self::generateThumbnail( $imagePath, $thumbPath );
			}

			// Snapshot generation updates post metadata. Reload it before attaching media or posting activity.
			$imagePath = get_post_meta( $post_id, 'video-snapshot', true );
			$thumbPath = get_post_meta( $post_id, 'video-thumbnail', true );

			if ( $verbose ) {
				if (!file_exists($imagePath)) echo '<BR>Image file does not exist: ' . esc_html($imagePath);
				if (!file_exists($thumbPath)) echo '<BR>Thumb file does not exist: ' . esc_html($thumbPath);

				echo '<BR>' . esc_html( "Video $post_id Thumbnail: $width x $height / $thumbPath" );
			}

			if ( $imagePath ) {

				// wp thumb from original image
				$attach_id = get_post_thumbnail_id( $post_id );

				if ( ! $attach_id ) {
					$wp_filetype = wp_check_filetype( basename( $imagePath ), null );

					$attachment = array(
						'guid'           => self::path2url( $imagePath ),
						'post_mime_type' => $wp_filetype['type'],
						'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $imagePath, '.jpg' ) ),
						'post_content'   => '',
						'post_status'    => 'inherit',
					);

					// Insert the attachment.
					$attach_id = wp_insert_attachment( $attachment, $imagePath, $post_id );
					set_post_thumbnail( $post_id, $attach_id );

				} else // just update
					{
					$attach_id = get_post_thumbnail_id( $post_id );
					// $thumbPath = get_attached_file($attach_id);
				}

				// Make sure that this file is included, as wp_generate_attachment_metadata() depends on it.
				require_once ABSPATH . 'wp-admin/includes/image.php';

				// Generate the metadata for the attachment, and update the database record.
				$attach_data = wp_generate_attachment_metadata( $attach_id, $imagePath );
				wp_update_attachment_metadata( $attach_id, $attach_data );

				if ( $verbose ) {
					echo '<pre>' . esc_html( wp_json_encode( $attach_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
				}

				if ( $verbose ) {
					echo '<BR>' . esc_html( "Post $post_id Thumbnail: $attach_id - $imagePath" );
				}
				
			self::sync_buddypress_activity( $post_id );

			}

			/*
			if ($width) update_post_meta( $post_id, 'video-width', $width );
			if ($height) update_post_meta( $post_id, 'video-height', $height );
			*/
			// do any conversions after detection
			self::convertVideo( $post_id );
		}

		static function sync_buddypress_activity( $post_id ) {
			$options = get_option( 'VWvideoShareOptions' );
			if ( ! function_exists( 'bp_activity_add' ) || empty( $options['bpActivityPost'] ) || empty( $options['bpActivityInsert'] ) ) return;
			$post = get_post( $post_id );
			if ( ! $post || $post->post_type !== $options['custom_post'] || 'publish' !== $post->post_status || ! $post->post_author ) return;
			$thumbnail_path = get_post_meta( $post_id, 'video-thumbnail', true );
			$thumbnail_url = $thumbnail_path && file_exists( $thumbnail_path ) ? self::path2url( $thumbnail_path ) : get_the_post_thumbnail_url( $post_id, 'thumbnail' );
			if ( ! $thumbnail_url ) return;
			$thumbnail_hash = md5( $thumbnail_url );
			$activity_id = absint( get_post_meta( $post_id, 'bp_activity_id', true ) );
			if ( $activity_id && hash_equals( (string) get_post_meta( $post_id, '_vwvs_bp_activity_thumbnail', true ), $thumbnail_hash ) ) return;
			$user = get_userdata( $post->post_author );
			if ( ! $user ) return;
			$permalink = get_permalink( $post_id );
			$thumbnail = '<a href="' . esc_url( $permalink ) . '"><img src="' . esc_url( $thumbnail_url ) . '" width="150" height="150" class="ui small rounded spaced image" alt="' . esc_attr( $post->post_title ) . '"></a>';
			if ( ! ( $activity_id && function_exists( 'bp_activity_update' ) && bp_activity_update( array( 'id' => $activity_id, 'content' => $thumbnail ) ) ) ) {
				$args = array(
					'action'       => '<a href="' . esc_url( bp_members_get_user_url( $post->post_author ) ) . '">' . esc_html( $user->display_name ) . '</a> ' . esc_html__( 'posted a new video', 'video-share-vod' ) . ': <a href="' . esc_url( $permalink ) . '">' . esc_html( $post->post_title ) . '</a>',
					'component'    => 'videos-share-vod',
					'type'         => 'video_new',
					'primary_link' => $permalink,
					'user_id'      => $post->post_author,
					'item_id'      => $post_id,
					'content'      => $thumbnail,
				);
				$activity_id = bp_activity_add( $args );
				if ( $activity_id ) update_post_meta( $post_id, 'bp_activity_id', $activity_id );
			}
			if ( $activity_id ) update_post_meta( $post_id, '_vwvs_bp_activity_thumbnail', $thumbnail_hash );
		}

		static function sync_buddypress_activities() {
			$options = get_option( 'VWvideoShareOptions' );
			if ( empty( $options['bpActivityPost'] ) || empty( $options['bpActivityInsert'] ) || empty( $options['bpActivityRepairSchedule'] ) || 'hourly' !== $options['bpActivityRepairSchedule'] ) return;
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Scheduled repair intentionally selects only recent posts with thumbnails.
			$videos = get_posts( array( 'post_type' => $options['custom_post'], 'post_status' => 'publish', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC', 'meta_key' => 'video-thumbnail', 'meta_compare' => 'EXISTS', 'fields' => 'ids' ) );
			foreach ( $videos as $video_id ) self::sync_buddypress_activity( $video_id );
		}


		static function updateVideo( $post_id, $overwrite = false, $verbose = false ) {

			// if ($verbose) ini_set('display_errors', 1);

			if ( $verbose ) {
				echo '<BR>' . esc_html( "<BR>updateVideo($post_id, $overwrite, $verbose)" );
			}

			if ( ! $post_id ) {
				return;
			}

			$videoPath = sanitize_text_field( get_post_meta( $post_id, 'video-source-file', true ) );
			if ( ! $videoPath ) {
				return; // source missing
			}

			$videoDuration = get_post_meta( $post_id, 'video-duration', true );
			if ( $videoDuration && ! $overwrite ) {
				return;
			}

			$options = get_option( 'VWvideoShareOptions' );
			if ( ! $options['enable_exec'] ) {
				return;
			}

			$path    = dirname( $videoPath );
			$logPath = $path . '/' . $post_id . '-dur.txt';
			$cmdPath = $path . '/' . $post_id . '-dur-cmd.txt';

			$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -y -threads 1 -analyzeduration 4000000 -probesize 4000000 -i "' . $videoPath . '" 2>&1';

			if ( $options['enable_exec'] ) {
				exec( $cmd, $output, $returnvalue );
			}
			$info = implode( "\n", $output );
			if ( $options['enable_exec'] ) {
				exec( escapeshellcmd( "echo '$info' >> $logPath" ), $output, $returnvalue );
			}
			if ( $options['enable_exec'] ) {
				exec( escapeshellcmd( "echo '$cmd' >> $cmdPath" ), $output, $returnvalue );
			}

			if ( $verbose ) {
				echo '<BR>' . esc_html($cmd) . "<br><textarea rows='5' cols='100'>" . esc_textarea( $info ) . '</textarea>';
			}

			$matches = array();

			// duration
			preg_match( '/Duration: (.*?),/', $info, $matches );
			$duration = explode( ':', $matches[1] );

			if ( is_array($duration) && count($duration) )
			{
				$videoDuration = intval( $duration[0] ) * 3600 + intval( $duration[1] ) * 60 + intval( $duration[2] );
				if ( $videoDuration ) {
					update_post_meta( $post_id, 'video-duration', $videoDuration );
				}
				if ( $verbose ) {
					echo '<BR>' . esc_html( "videoDuration:$videoDuration" );
					}
			}

			// bitrate
			preg_match( '/bitrate:\s(?<bitrate>\d+)\skb\/s/', $info, $matches );
			$videoBitrate = $matches['bitrate'] ?? 0;


			if ( $videoBitrate ) {
				update_post_meta( $post_id, 'video-bitrate', $videoBitrate );
			}
			if ( $verbose ) {
				echo '<BR>' . esc_html( "videoBitrate:$videoBitrate" );
			}

			$videoSize = filesize( $videoPath );
			
			if ( $videoSize ) {
				update_post_meta( $post_id, 'video-source-size', $videoSize );
			}
			if ( $verbose ) {
				echo '<BR>' . esc_html( "videoSize:$videoSize" );
			}

			// get resolution

			if ( ! preg_match( '/Stream #(?:[0-9\.]+)(?:.*)\: Video: (?P<videocodec>.*) (?P<width>[0-9]*)x(?P<height>[0-9]*)/', $info, $matches ) ) {
				preg_match( '/Could not find codec parameters \(Video: (?P<videocodec>.*) (?P<width>[0-9]*)x(?P<height>[0-9]*)\)/', $info, $matches );
			}

			if ( ! empty( $matches['width'] ) && ! empty( $matches['height'] ) ) {
				$width  = $matches['width'];
				$height = $matches['height'];

				if ( $width ) {
					update_post_meta( $post_id, 'video-width', $width );
				}
				if ( $height ) {
					update_post_meta( $post_id, 'video-height', $height );
				}
			}

			// https://regex101.com

			$rotate = 0;
			preg_match( '/rotate\s+:\s*(?<rotate>\d+)\n/', $info, $matches );
			if ( array_key_exists( 'rotate', $matches ) ) {
				$rotate = $matches['rotate'];
			}
			if ( $verbose ) {
				echo '<br>Rotate: ' . esc_html( $rotate );
			}
			update_post_meta( $post_id, 'video-rotate', $rotate );

			/*
			if(strpos($info, 'Video:') !== false)
			{
				preg_match('/\s(?<width>\d+)[x](?<height>\d+)\s\[/', $info, $matches);
				$width = $matches['width'];
				$height = $matches['height'];

				if ($width) update_post_meta( $post_id, 'video-width', $width );
				if ($height) update_post_meta( $post_id, 'video-height', $height );
			}
			else if ($verbose) echo '<br>Missing "Video:" stream!';
			*/
			if ( $verbose ) {
				if ( $width && $height ) {
					echo '<BR>Resolution:' . esc_html( $width ) . ' x ' . esc_html( $height );
				} else {
					echo '<br>ERROR: Could not retrieve "Video:" stream parameters!';
				}
			}

				// codecs

				// video
			if ( ! preg_match( '/Stream #(?:[0-9\.]+)(?:.*)\: Video: (?P<videocodec>.*)/', $info, $matches ) ) {
				preg_match( '/Could not find codec parameters \(Video: (?P<videocodec>.*)/', $info, $matches );
			}
				list($videoCodec) = explode( ' ', $matches[1] );
			if ( $videoCodec ) {
				update_post_meta( $post_id, 'video-codec-video', strtolower( $videoCodec ) );
			}
			if ( $verbose ) {
				echo '<BR>' . esc_html( "videoCodec:$videoCodec" );
			}

			// audio
			$matches = array();
			if ( ! preg_match( '/Stream #(?:[0-9\.]+)(?:.*)\: Audio: (?P<audiocodec>.*)/', $info, $matches ) ) {
				preg_match( '/Could not find codec parameters \(Audio: (?P<audiocodec>.*)/', $info, $matches );
			}

		// var_dump($matches);
		if (isset($matches[1]))
		{
			list($videoCodecAudio) = explode( ' ', $matches[1] );
			if ( $videoCodecAudio ) {
				update_post_meta( $post_id, 'video-codec-audio', strtolower( $videoCodecAudio ) );
			}
		}

			// do any conversions after detection
			self::convertVideo( $post_id );

			return $videoDuration;
		}


		// ! VideoWhisper Live Streaming integration filters
		static function vw_ls_manage_channel( $val, $cid ) {
			return do_shortcode( "[videowhisper_postvideos post=\"$cid\"]" );
		}


		static function vw_ls_manage_channels_head( $val ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only selects a read-only frontend management view.
			if ( ! empty( $_REQUEST['manageVideos'] ) ) {
				return '';
			}
			return do_shortcode( '[videowhisper_postvideos_process post_type="channel"]' );
		}


		// ! Utility Functions
		static function humanDuration( $t, $f = ':' ) {
			// t = seconds, f = separator

			$t = intval( $t );
			return sprintf( '%02d%s%02d%s%02d', floor( $t / 3600 ), $f, floor( $t / 60 ) % 60, $f, $t % 60 );
		}


		static function humanAge( $t ) {
			$t = intval( $t );
			if ( $t < 30 ) {
				return 'NOW';
			}
			return sprintf( '%d%s%d%s%d%s', floor( $t / 86400 ), 'd ', floor( $t / 3600 ) % 24, 'h ', floor( $t / 60 ) % 60, 'm' ) . ' ago';
		}


		/**
		 * Format an elapsed timestamp for the live-stream activity table.
		 *
		 * @param int $seconds Elapsed seconds.
		 * @return string
		 */
		static function formatLiveStreamAge( $seconds ) {
			$seconds = absint( $seconds );
			if ( $seconds < 30 ) {
				return 'LIVE';
			}

			return sprintf( '%d%s%d%s%d%s', floor( $seconds / 86400 ), 'd ', floor( $seconds / 3600 ) % 24, 'h ', floor( $seconds / 60 ) % 60, 'm' );
		}


		static function humanFilesize( $bytes, $decimals = 2 ) {
			$sz     = 'BKMGTP';
			$factor = floor( ( strlen( $bytes ) - 1 ) / 3 );
			return sprintf( "%.{$decimals}f", $bytes / pow( 1024, $factor ) ) . @$sz[ $factor ];
		}


		static function path2url( $file, $Protocol = 'http://' ) {

			if ( is_ssl() && $Protocol == 'http://' ) {
				$Protocol = 'https://';
			}

			$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
			if ( ! $host && isset( $_SERVER['SERVER_NAME'] ) ) {
				$host = sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) );
			}
			if ( ! $host ) {
				$host = wp_parse_url( get_site_url(), PHP_URL_HOST );
			}
			$url = $Protocol . $host . '/';

			// on godaddy hosting uploads is in different folder like /var/www/clients/ ..
			$upload_dir = wp_upload_dir();
			if ( strstr( $file, $upload_dir['basedir'] ) ) {
				return $upload_dir['baseurl'] . str_replace( $upload_dir['basedir'], '', $file );
			}

			// folder under WP path
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( strstr( $file, get_home_path() ) ) {
				return site_url() . '/' . str_replace( get_home_path(), '', $file );
			}

			// under document root
			$document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';
			$document_root = untrailingslashit( $document_root );
			if ( $document_root && strstr( $file, $document_root ) ) {
				return $url . str_replace( $document_root, '', $file );
			}

			return $url . $file;
		}


		static function path2stream( $path, $withExtension = true ) {
			$options = get_option( 'VWvideoShareOptions' );

			$stream = substr( $path, strlen( $options['streamsPath'] ) );
			if ( $stream[0] == '/' ) {
				$stream = substr( $stream, 1 );
			}

			if ( ! file_exists( $options['streamsPath'] . '/' . $stream ) ) {
				return '';
			} elseif ( $withExtension ) {
				return $stream;
			} else {
				return pathinfo( $stream, PATHINFO_FILENAME );
			}
		}


		// ! import
		private static function is_video_archive_channel( $channel ) {
			$streaming_options = get_option( 'VWliveStreamingOptions', array() );
			$channel_type = $streaming_options['custom_post'] ?? 'channel';
			return class_exists( 'VWliveStreaming', false ) && $channel_type === $channel->post_type && 'publish' === $channel->post_status;
		}

		private static function can_manage_video_channel( $channel ) {
			if ( ! is_user_logged_in() || ! $channel instanceof WP_Post || in_array( $channel->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
				return false;
			}

			return current_user_can( 'edit_post', $channel->ID ) || (
				self::is_video_archive_channel( $channel ) &&
				get_current_user_id() === (int) $channel->post_author
			);
		}

		private static function import_directory( $path ) {
			if ( ! is_string( $path ) || '' === $path || str_contains( $path, "\0" ) || wp_is_stream( $path ) ) {
				return false;
			}

			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- The host may block a configured path with open_basedir.
			$directory = @realpath( $path );
			return $directory && is_dir( $directory ) ? trailingslashit( wp_normalize_path( $directory ) ) : false;
		}

		private static function readable_import_directory( $path ) {
			$folder = self::import_directory( $path );
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_opendir -- Test the current PHP worker's access to this local folder, which can disappear or deny access.
			$handle = $folder ? @opendir( $folder ) : false;
			if ( ! $handle ) {
				return false;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_closedir -- Close the probe without reading directory entries.
			closedir( $handle );
			return $folder;
		}

		private static function import_directory_web_mapped( $folder ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$uploads = wp_get_upload_dir();
			$document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';
			foreach ( array( $uploads['basedir'] ?? '', get_home_path(), $document_root ) as $web_path ) {
				$web_root = self::import_directory( $web_path );
				if ( $web_root && str_starts_with( $folder, $web_root ) ) {
					return true;
				}
			}
			return false;
		}

		static function importFilesClean() {
			$options = self::getOptions();
			$retention_days = $options['importClean'] ?? 0;
			if ( ! is_numeric( $retention_days ) || $retention_days <= 0 ) {
				return;
			}
			$folder = self::import_directory( $options['importPath'] ?? '' );
			if ( ! $folder || ! current_user_can( 'manage_options' ) ) {
				return;
			}
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				return;
			}

			// last cleanup
			$lastClean = 0;
			$lastFile = $options['uploadsPath'] . '/importCleanLast.txt';
			if ( file_exists( $lastFile ) ) {
				$lastClean = file_get_contents( $lastFile );
			}

			// cleaned recently (throttle to 10h minimum interval)
			if ( $lastClean > time() - 36000 ) {
				return;
			}

			// start clean

			// save time
			$filesystem = self::filesystem();
			if ( ! $filesystem || ! $filesystem->put_contents( $lastFile, (string) time(), FS_CHMOD_FILE ) ) {
				return;
			}

			$extensions = self::extensions_video();
			$expiration_time = time() - (float) $retention_days * DAY_IN_SECONDS;
			foreach ( scandir( $folder ) ?: array() as $file_name ) {
				$file = $folder . $file_name;
				if ( ! in_array( strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ), $extensions, true ) || is_link( $file ) || ! is_file( $file ) ) {
					continue;
				}
				$modified = filemtime( $file );
				if ( $modified && $modified < $expiration_time ) {
					wp_delete_file_from_directory( $file, $folder );
				}
			}
		}


		static function importFilesSelect( $prefix, $extensions, $folder, ?WP_Post $channel = null ) {
			$options = self::getOptions();
			$can_delete = current_user_can( 'manage_options' );
			if ( ! is_user_logged_in() || ! self::hasPriviledge( $options['shareList'] ?? '' ) ||
				( $channel ? ! self::can_manage_video_channel( $channel ) : ! $can_delete ) ||
				( ! $can_delete && ! self::is_video_archive_channel( $channel ) ) ) {
				return '';
			}

			$folder = self::readable_import_directory( $folder );
			$archive_root = self::import_directory( $options['vwls_archive_path'] ?? '' );
			$import_root = self::import_directory( $options['importPath'] ?? '' );
			if ( ! $folder || ( $channel ? $folder !== $archive_root : (
				( ! $archive_root || ! str_starts_with( $folder, $archive_root ) ) &&
				( ! $import_root || ! str_starts_with( $folder, $import_root ) )
			) ) ) {
				return '<div class="ui warning message">' . esc_html__( 'The video import directory is unavailable.', 'video-share-vod' ) . '</div>';
			}

			// Bind the form to the folder, listing and, where applicable, the channel post.
			$nonce_action = 'vwvs_import_files_' . hash( 'sha256', serialize( array( $folder, $prefix, $extensions, $channel->ID ?? 0 ) ) );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Selects the action whose nonce is verified below.
			$import_requested = isset( $_POST['import'] ) && 'Import' === $_POST['import'];
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Selects the action whose nonce is verified below.
			$delete_requested = isset( $_POST['delete'] ) && 'Delete' === $_POST['delete'];
			$invalid_request = '<div class="ui negative message">' . esc_html__( 'Invalid import request.', 'video-share-vod' ) . '</div>';
			if ( $import_requested || $delete_requested ) {
				$nonce = isset( $_POST['vwvs_import_nonce'] ) && is_string( $_POST['vwvs_import_nonce'] ) ? sanitize_key( wp_unslash( $_POST['vwvs_import_nonce'] ) ) : '';
				$request_method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
				if ( 'POST' !== $request_method || ( $delete_requested && ( ! $can_delete || $import_requested ) ) || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
					return $invalid_request;
				}
			}

			// A plain prefix is ambiguous in a shared archive. Match the whole stream
			// identifier and timestamp for delegated access to VideoWhisper recordings.
			$recording_pattern = $can_delete ? '' : '/^' . preg_quote( $channel->post_name, '/' ) . '_[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}-[0-9]{2}-[0-9]{2}$/D';
			$files = array();
			foreach ( scandir( $folder ) ?: array() as $file_name ) {
				$file = $folder . $file_name;
				if ( ! in_array( strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ), $extensions, true ) ||
					( $can_delete ? ! str_starts_with( $file_name, $prefix ) : ! preg_match( $recording_pattern, pathinfo( $file_name, PATHINFO_FILENAME ) ) ) ||
					is_link( $file ) || ! is_file( $file ) ) {
					continue;
				}
				$files[ $file_name ] = filemtime( $file );
			}
			arsort( $files );

			$htmlCode = '';
			if ( $import_requested || $delete_requested ) {
				static $handled = array();
				if ( isset( $handled[ $nonce_action ] ) ) {
					return '';
				}
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each submitted name must exactly match an eligible directory entry below.
				$selected = isset( $_POST['importFiles'] ) && is_array( $_POST['importFiles'] ) ? wp_unslash( $_POST['importFiles'] ) : array();
				if ( ! $selected ) {
					return $invalid_request;
				}
				foreach ( $selected as $file_name ) {
					if ( ! is_string( $file_name ) || ! isset( $files[ $file_name ] ) ) {
						return $invalid_request;
					}
				}
				$selected = array_unique( $selected );
				$handled[ $nonce_action ] = true;
				if ( $delete_requested ) {
					foreach ( $selected as $file_name ) {
						$file = $folder . $file_name;
						clearstatcache( true, $file );
						if ( is_link( $file ) || ! is_file( $file ) || ! wp_delete_file_from_directory( $file, $folder ) ) {
							$htmlCode .= '<p>' . esc_html( $file_name ) . ': ' . esc_html__( 'Removing file failed!', 'video-share-vod' ) . '</p>';
						} else {
							unset( $files[ $file_name ] );
							$htmlCode .= '<p>' . esc_html( $file_name ) . ': ' . esc_html__( 'Deleted.', 'video-share-vod' ) . '</p>';
						}
					}
				} else {
					$owner = ! $channel && isset( $_POST['owner'] ) && is_string( $_POST['owner'] ) ? absint( wp_unslash( $_POST['owner'] ) ) : 0;
					if ( $owner && $owner !== get_current_user_id() && ( ! current_user_can( 'edit_users' ) || ! get_userdata( $owner ) ) ) {
						return $invalid_request;
					}
					$owner = $owner ?: get_current_user_id();

					$playlist = $channel ? $channel->post_name : ( isset( $_POST['playlist'] ) && is_string( $_POST['playlist'] ) ? sanitize_text_field( wp_unslash( $_POST['playlist'] ) ) : '' );
					if ( ! $playlist ) {
						return $invalid_request;
					}
					if ( str_contains( $playlist, ',' ) ) {
						$playlist = array_map( 'trim', explode( ',', $playlist ) );
					}

					$tag = isset( $_POST['tag'] ) && is_string( $_POST['tag'] ) ? sanitize_text_field( wp_unslash( $_POST['tag'] ) ) : '';
					if ( str_contains( $tag, ',' ) ) {
						$tag = array_map( 'trim', explode( ',', $tag ) );
					}
					$description = isset( $_POST['description'] ) && is_string( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
					$category = isset( $_POST['category'] ) && is_string( $_POST['category'] ) ? absint( wp_unslash( $_POST['category'] ) ) : 0;

					foreach ( $selected as $file_name ) {
						$file = $folder . $file_name;
						clearstatcache( true, $file );
						if ( is_link( $file ) || ! is_file( $file ) || wp_normalize_path( (string) realpath( $file ) ) !== $file ) {
							$htmlCode .= $invalid_request;
							continue;
						}
						$video_name = sanitize_text_field( pathinfo( $file_name, PATHINFO_FILENAME ) ) . ' ' . gmdate( 'M j', $files[ $file_name ] ?: time() );
						$imported_id = null;
						$htmlCode .= wp_kses_post( self::importFile( $file, $video_name, $owner, $playlist, $category, $tag, $description, $imported_id, false, $can_delete ) );
					}
				}
				if ( $can_delete ) {
					self::importFilesClean();
				}
				foreach ( array_keys( $files ) as $file_name ) {
					if ( ! is_file( $folder . $file_name ) ) {
						unset( $files[ $file_name ] );
					}
				}
			}

			// Preview only entries from the same allowlisted file set.
			$folderAccessible = self::import_directory_web_mapped( $folder );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only preview requires an exact eligible filename below.
			$preview_name = isset( $_GET['import_preview'] ) && is_string( $_GET['import_preview'] ) ? wp_unslash( $_GET['import_preview'] ) : '';
			if ( isset( $files[ $preview_name ] ) ) {
				$htmlCode .= '<h4>' . esc_html( $preview_name ) . '</h4>';
				$ext = strtolower( pathinfo( $preview_name, PATHINFO_EXTENSION ) );
				if ( ! $folderAccessible || ! in_array( $ext, array( 'mp4', 'webm', 'ogg' ), true ) ) {
					$htmlCode .= '<p>' . esc_html__( 'Direct preview is unavailable for this source file.', 'video-share-vod' ) . '</p>';
				} else {
					$preview_url = self::path2url( $folder . rawurlencode( $preview_name ) );
					$htmlCode .= '<video src="' . esc_url( $preview_url ) . '" controls></video>';
				}
			}

			$fileList = array_keys( $files );

			if ( ! $fileList ) {
				$htmlCode .= '<div class="ui warning message">' . esc_html__( 'No matching videos found.', 'video-share-vod' ) . '</div>';
			} else {
				$htmlCode .=
					'<script language="JavaScript">
function toggleImportBoxes(source, checkboxes_name) {
  var checkboxes = new Array();
  checkboxes = document.getElementsByName(checkboxes_name);
  for(var i=0, n=checkboxes.length; i<n; i++)
    checkboxes[i].checked = source.checked;
}
function vwImportDuplicateCheck(cb) {
  if (!cb.checked) return true;
  var titles = cb.getAttribute("data-imported");
  return confirm("This file was already imported as: " + titles + "\n\nImporting again will create a duplicate. Continue?");
}
</script>';

				// build lookup: filename -> post info for already-imported detection
				global $wpdb;
				$importedMap = array();
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared duplicate-detection query is scoped to the current import list.
					$importMeta  = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT pm.post_id, pm.meta_value AS import_file, p.post_title
						 FROM {$wpdb->postmeta} pm
						 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
						 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status != 'trash'",
						'video-import-file',
						$options['custom_post']
					)
				);
				foreach ( $importMeta as $row ) {
					$importedMap[ $row->import_file ][] = array( 'post_id' => $row->post_id, 'post_title' => $row->post_title );
				}

				$htmlCode .= "<table class='widefat videowhisperTable'>";
				$htmlCode .= '<thead class=""><tr><th><input type="checkbox" onClick="toggleImportBoxes(this,\'importFiles[]\')" /></th><th>File Name</th><th>Preview</th><th>Size</th><th>Date</th><th>Imported</th></tr></thead>';

				$tN = 0;
				$tS = 0;

				foreach ( $fileList as $fileName ) {
					$fsize = wp_filesize( $folder . $fileName );
					$tN++;
					$tS += $fsize;

					$htmlCode .= '<tr>';
					$importedPosts = $importedMap[ $fileName ] ?? array();
					$importedAttr  = '';
					if ( $importedPosts ) {
						$importedTitles = implode( ', ', array_column( $importedPosts, 'post_title' ) );
						$importedAttr   = ' data-imported="' . esc_attr( $importedTitles ) . '" onclick="return vwImportDuplicateCheck(this)"';
					}
					$htmlCode .= '<td><input type="checkbox" name="importFiles[]" value="' . esc_attr( $fileName ) . '"' . checked( $fileName, $preview_name, false ) . $importedAttr . '></td>';
					$htmlCode .= '<td>' . esc_html( $fileName ) . '</td>';
					$htmlCode .= '<td>';
					$link      = add_query_arg(
						array(
							'import_preview' => rawurlencode( $fileName ),
						),
						self::getCurrentURLfull()
					);

					if ( $folderAccessible ) {
						$htmlCode .= " <a class='ui small button' href='" . esc_url( $link ) . "'>" . esc_html__( 'Preview', 'video-share-vod' ) . '</a> ';
					} else {
						$htmlCode .= '<span class="description">' . esc_html__( 'No direct preview', 'video-share-vod' ) . '</span>';
					}
					$htmlCode .= '</td>';
					$htmlCode .= '<td>' . esc_html( self::humanFilesize( $fsize ) ) . '</td>';
					$htmlCode .= '<td>' . esc_html( gmdate( 'jS F Y H:i:s', $files[ $fileName ] ) ) . '</td>';
					// Imported column
					if ( $importedPosts ) {
						$importLinks = array();
						foreach ( $importedPosts as $imp ) {
							$importLinks[] = '<a href="' . esc_url( get_edit_post_link( $imp['post_id'] ) ) . '">' . esc_html( $imp['post_title'] ) . '</a>';
						}
						$htmlCode .= '<td>' . implode( ', ', $importLinks ) . '</td>';
					} else {
						$htmlCode .= '<td>No</td>';
					}
					$htmlCode .= '</tr>';
				}
				$htmlCode .= '<tr><td></td><td>' . esc_html( $tN ) . ' files</td><td></td><td>' . self::humanFilesize( $tS ) . '</td><td></td><td></td></tr>';
				$htmlCode .= '</table>';

			}
			$htmlCode .= wp_nonce_field( $nonce_action, 'vwvs_import_nonce', true, false );
			return $htmlCode;

		}


		static function importFilesCount( $prefix, $extensions, $folder ) {
			if ( ! file_exists( $folder ) ) {
				return '';
			}

			$folder = rtrim( $folder, '/' ) . '/';

			$kS = $k = 0;

			$fileList = scandir( $folder );

			$ignored = array( '.', '..', '.svn', '.htaccess' );

			$prefixL = strlen( $prefix );

			foreach ( $fileList as $fileName ) {

				if ( in_array( $fileName, $ignored ) ) {
					continue;
				}
				if ( ! in_array( strtolower( pathinfo( $fileName, PATHINFO_EXTENSION ) ), $extensions ) ) {
					continue;
				}
				if ( $prefixL ) {
					if ( substr( $fileName, 0, $prefixL ) != $prefix ) {
						continue;
					}
				}

					$k++;
				$kS += filesize( $folder . $fileName );
			}

			return $k . ' (' . self::humanFilesize( $kS ) . ')';
		}


		public static function importFile( $path, $name, $owner, $playlists, $category = '', $tags = '', $description = '', &$post_id = null, $guest = false, $allow_source_removal = true ) {
			
			if (!$guest)
			{
				if ( $owner == '' ) {
					return '<br>Missing owner! Specify owner id or use guest mode.';
				}
				if ( ! $playlists ) {
					return '<br>Missing playlists!';
				}
			}

			if (!$owner) $owner = 0;
			if (!$playlists) $playlists = 'Guest';

			$options = get_option( 'VWvideoShareOptions' );
			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return '<br>' . esc_html__( 'You do not have permissions to share videos!', 'video-share-vod' );
			}

			if ( ! file_exists( $path ) ) {
				return "<br>$name: File missing: $path";
			}

			// handle one or many playlists
			if ( is_array( $playlists ) ) {
				$playlist = sanitize_file_name( current( $playlists ) );
			} else {
				$playlist = sanitize_file_name( $playlists );
			}

			if ( ! $playlist ) {
				return '<br>Missing playlist!';
			}

			$htmlCode = '';

			// uploads/owner/playlist/src/file
			$dir = $options['uploadsPath'];
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/' . $owner;
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/' . $playlist;
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			// $dir .= '/src';
			// if (!file_exists($dir)) wp_mkdir_p($dir);

			if ( ! $ztime = filemtime( $path ) ) {
				$ztime = time();
			}

			$ext     = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$newFile = md5( uniqid( $owner, true ) ) . '.' . $ext;
			$newPath = $dir . '/' . $newFile;

			// $htmlCode .= "<br>Importing $name as $newFile ... ";

			if ( $allow_source_removal && $options['deleteOnImport'] ) {
				if ( ! self::moveFile( $path, $newPath ) ) {
					$htmlCode .= 'Rename failed. Trying copy ...';
					if ( ! copy( $path, $newPath ) ) {
						$htmlCode .= 'Copy also failed. Import failed!';
						return $htmlCode;
					}
					// else $htmlCode .= 'Copy success ...';

					if ( ! wp_delete_file( $path ) ) {
						$htmlCode .= 'Removing original file failed!';
					}
				}
			} else {
				// just copy
				if ( ! copy( $path, $newPath ) ) {
					$htmlCode .= 'Copy failed. Import failed!';
					return $htmlCode;
				}
			}

			// $htmlCode .= 'Moved source file ...';
			$timeZone = get_option( 'gmt_offset' ) * 3600;
			$postdate = gmdate( 'Y-m-d H:i:s', $ztime + $timeZone );

			$post = array(
				'post_name'    => $name,
				'post_title'   => $name,
				'post_author'  => $owner,
				'post_type'    => $options['custom_post'],
				'post_status'  => 'publish',
				'post_date'    => $postdate,
				'post_content' => $description,
			);

			if ( ! self::hasPriviledge( $options['publishList'] ) ) {
				$post['post_status'] = 'pending';
			}

			$post_id = wp_insert_post( $post );
			if ( $post_id ) {
				update_post_meta( $post_id, 'video-source-file', $newPath );
				add_post_meta( $post_id, '_vwvs_managed_source_file', wp_slash( $newPath ), true );
				update_post_meta( $post_id, 'video-views', 0 );
				update_post_meta( $post_id, 'video-lastview', 0 );

				// import tracking: original file identity for duplicate detection
				update_post_meta( $post_id, 'video-import-file', basename( $path ) );
				update_post_meta( $post_id, 'video-import-date', $ztime );
				update_post_meta( $post_id, 'video-import-size', filesize( $newPath ) );

				wp_set_object_terms( $post_id, $playlists, $options['custom_taxonomy'] );

				if ( $tags ) {
					wp_set_object_terms( $post_id, $tags, 'post_tag' );
				}

				if ( $category ) {
					wp_set_post_categories( $post_id, array( $category ) );
				} else {
					// WordPress does not auto-assign the default category to custom post types;
					// assign it explicitly so every video always has a category.
					$default_cat = intval( get_option( 'default_category' ) );
					if ( $default_cat ) {
						wp_set_post_categories( $post_id, array( $default_cat ) );
					}
				}

				self::updateVideo( $post_id, true );
				self::updatePostThumbnail( $post_id, true );
				// VWvideoShare::convertVideo($post_id, true);

					// output
				if ( $post['post_status'] == 'pending' ) {
					$htmlCode .= esc_html__( 'Video was submitted and is pending approval.', 'video-share-vod' );
				} else {
					
					$htmlCode .= '<br>' . esc_html__( 'Video was published', 'video-share-vod' ) . ': <a href=' . get_post_permalink( $post_id ) . '> #' . $post_id . ' ' . $name . '</a> <br><small>' . esc_html__( 'Snapshot, video info and thumbnail will be processed shortly.', 'video-share-vod' ) . '</small><br><b>' . $name . '</b><br><i>' . $description . '</i>';
					
				}

				// import original to media library
				if ( $options['originalLibrary'] && ! $options['deleteOnImport'] ) {
						$filetype = wp_check_filetype( $newPath );

						$attachment_args = array(
							'guid'           => self::path2url( $newPath ),
							'post_parent'    => $post_id,
							'post_mime_type' => $filetype['type'],
							'post_title'     => $name,
							'post_content'   => '',
							'post_status'    => 'inherit',
						);

						$attach_id = wp_insert_attachment( $attachment_args, $newPath );

						// Make sure that this file is included, as wp_generate_attachment_metadata() depends on it.
						require_once(ABSPATH . 'wp-admin/includes/image.php');
						require_once( ABSPATH . 'wp-admin/includes/media.php' );

						// Generate the metadata for the attachment, and update the database record.
						$attach_data = wp_generate_attachment_metadata( $attach_id, $newPath );
						if ( ! empty( $attach_data ) ) {
							wp_update_attachment_metadata( $attach_id, $attach_data );
						}
				}
			} else {
				$htmlCode .= '<br>Video post creation failed!';
			}

			return $htmlCode;
		}


		// ! Admin Area
		/* Meta box setup function. */
		static function post_meta_boxes_setup() {
			/* Add meta boxes on the 'add_meta_boxes' hook. */
			add_action( 'add_meta_boxes', array( 'VWvideoShare', 'add_post_meta_boxes' ) );

			/* Update post meta on the 'save_post' hook. */
			add_action( 'save_post', array( 'VWvideoShare', 'save_post_meta' ), 10, 2 );

		}


		/* Create one or more meta boxes to be displayed on the post editor screen. */
		static function add_post_meta_boxes() {

			add_meta_box(
				'video-post',      // Unique ID
				esc_html__( 'Video Post', 'video-share-vod' ),    // Title
				array( 'VWvideoShare', 'post_meta_box' ),   // Callback function
				'video',         // Admin page (or post type)
				'normal',         // Context
				'high'         // Priority
			);

		}


		/* Display the post meta box. */
		static function post_meta_box( $object, $box ) {
			?>
 <p>This is a special post type: In backend, videos can be uploaded from Video Share VOD > Upload menu or imported from Video Share VOD > Import menu, if files are already on server.
	 <br>Videos can also be added (uploaded or imported) from frontend if sections are setup (see <a href="https://videosharevod.com/features/quick-start-tutorial/">Setup Tutorial</a> and <a href="admin.php?page=video-share-docs">Plugin Documentation</a>).
	 <br>Custom fields are automatically generated and updated by the plugin. Do not alter custom fields manually as this can result in unexpected behaviour.
  </p>
			<?php

		}


		static function save_post_meta( $post_id, $post ) {
			$options = get_option( 'VWvideoShareOptions' );

			// tv show : setup seasons
			if ( $post->post_type == $options['tvshows_slug'] ) {
				$meta_value = get_post_meta( $post_id, 'tvshow-seasons', true );
				if ( ! $meta_value ) {
					update_post_meta( $post_id, 'tvshow-seasons', '1' );
					$meta_value = 1;
				}

				if ( $post->post_title ) {
					if ( ! term_exists( sanitize_text_field( $post->post_title ), sanitize_text_field( $options['custom_taxonomy'] ) ) ) {
						$args = array( 'description' => 'TV Show: ' . sanitize_text_field( $post->post_title ) );
						wp_insert_term( sanitize_text_field( $post->post_title ), sanitize_text_field( $options['custom_taxonomy'] ) );
					}

					$term = get_term_by( 'name', sanitize_text_field( $post->post_title ), sanitize_text_field( $options['custom_taxonomy'] ) );

					if ( $meta_value > 1 ) {
						for ( $i = 1; $i <= $meta_value; $i++ ) {
							if ( ! term_exists( sanitize_text_field( $post->post_title ) . ' ' . $i, sanitize_text_field( $options['custom_taxonomy'] ) ) ) {
								$args = array(
									'parent'      => $term->term_id,
									'description' => 'TV Show: ' . sanitize_text_field( $post->post_title ),
								);

								wp_insert_term( sanitize_text_field( $post->post_title ) . ' ' . $i, sanitize_text_field( $options['custom_taxonomy'] ), $args );

							}
						}
					}
				}
			}

		}


		static function getCurrentURL() {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$request_path = wp_parse_url( $request_uri, PHP_URL_PATH );

			return home_url( $request_path ? $request_path : '/' );
		}

		static function getCurrentURLfull() {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

			return home_url( $request_uri );
		}


		static function videoFilePath( $video_id, $format ) {
			$videoAdaptive = get_post_meta( $video_id, 'video-adaptive', true );
			if ( $videoAdaptive ) {
				$videoAlts = $videoAdaptive;
			} else {
				$videoAlts = array();
			}

			if ( $alt = $videoAlts[ $format ] ) {
				if ( file_exists( $alt['file'] ) ) {
					return $alt['file'];
				}
			}
			return '';
		}


		static function adminExport() {
			$options = self::setupOptions();

				if ( ! empty( $_POST ) ) {
					// Verify nonce for security
					if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'vw_export_settings' ) ) {
					wp_die( 'Security check failed. Invalid nonce.' );
				}

				foreach ( $options as $key => $value ) {
					if ( isset( $_POST[ $key ] ) ) {
							$options[ $key ] = trim( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
					}
				}
					update_option( 'VWvideoShareOptions', $options );
			}

			$this_page = add_query_arg( array( 'page' => 'video-share-export' ), self::getCurrentURL() );

						?>
<h2>Export Videos to Folder</h2>
	Use this tool to mass export and download videos.

<BR><a class="button" href="<?php echo esc_url( add_query_arg( array( 'export' => 'current' ), $this_page ) ); ?>">Export Current</A> Export list of videos from their current location.
<BR><a class="button" href="<?php echo esc_url( add_query_arg( array( 'export' => 'download' ), $this_page ) ); ?>">Export to Download Folder</A> Export after creating links to all videos in a download folder (also uses video name).
<BR><a class="button" href="<?php echo esc_url( add_query_arg( array( 'export' => 'download-category' ), $this_page ) ); ?>">Export to Download Folder by Category</A> Export after creating links to all videos in a download folder organised by category (sub folders).

			<?php

				$export = isset( $_GET['export'] ) ? sanitize_file_name( wp_unslash( $_GET['export'] ) ) : '';

			if ( $export ) {
				echo '<h3>Exporting Current File List</h3>';

				if ( $export == 'download' ) {
					if ( ! file_exists( $options['exportPath'] ) ) {
						wp_mkdir_p( $options['exportPath'] );
					}
				}

				$args = array(
					'post_type'      => sanitize_text_field( $options['custom_post'] ),
					'posts_per_page' => sanitize_text_field( $options['exportCount'] ),
					'order'          => 'DESC',
					'orderby'        => 'post_date',
					'post_status'    => 'any',
				);

				$postslist = get_posts( $args );

				$codePaths = '';
				$codeUrls  = '';
				foreach ( $postslist as $video ) {
					$noVideos ++;
					$path = self::videoFilePath( $video->ID, 'high' );

					if ( $path ) {
						$noPaths ++;
						if ( file_exists( $path ) ) {
							if ( filesize( $path ) > 0 ) {
								$noFiles ++;
								switch ( $export ) {
									case 'current':
										$codePaths .= "\r\n" . $path;
										$codeUrls  .= "\r\n" . self::path2url( $path );
										break;

									case 'download':
										$newName = sanitize_file_name( $video->post_title );
										if ( ! $newName ) {
											$newName = $video->ID;
										}

										if ( $newName ) {
											$noLinks++;
											$newName .= '.mp4';
											$newPath  = $options['exportPath'] . $newName;

											// remove previous link if exists
											if ( file_exists( $newPath ) ) {
												if ( is_link( $newPath ) ) {
													wp_delete_file( $newPath );
												}
											}

											if ( ! file_exists( $newPath ) ) {
												link( $path, $newPath );
											}

											$codePaths .= "\r\n" . $newPath;
											$codeUrls  .= "\r\n" . self::path2url( $newPath );
										}
										break;

									case 'download-category':
										$newName = sanitize_file_name( $video->post_title );
										if ( ! $newName ) {
											$newName = $video->ID;
										}

										$categories = wp_get_post_categories( $video->ID, array( 'fields' => 'names' ) );

										if ( ! $categories ) {
											$categories = array( '_NA' );
										}

										foreach ( $categories as $category ) {
											if ( $category ) {
												$noLinks ++;
												$catLinks[ $category ]++;

												$newName .= '.mp4';
												$newPath  = $options['exportPath'] . $category . '/' . $newName;

												if ( ! file_exists( $options['exportPath'] . $category ) ) {
													wp_mkdir_p( $options['exportPath'] . $category );
												}

												// remove previous link if exists
												if ( file_exists( $newPath ) ) {
													if ( is_link( $newPath ) ) {
														wp_delete_file( $newPath );
													}
												}
												if ( ! file_exists( $newPath ) ) {
													link( $path, $newPath );
												}

												$codePaths .= "\r\n" . $newPath;
												$codeUrls  .= "\r\n" . self::path2url( $newPath );
											}
										}

										break;
								}
							}
						}
					}
				}

				echo 'Video Paths (download by FTP, scripts, terminal):<br><textarea cols="150" rows="5">' . esc_textarea( $codePaths ) . '</textarea>';
				echo '<br>Video URLs (use with a download manager):<br><textarea cols="150" rows="5">' . esc_textarea( $codeUrls ) . '</textarea>';
				echo '<br>Videos: ' . esc_html( $noVideos ) . '<br>Paths (conversion queued): ' . esc_html( $noPaths ) . '<br>Files (conversion at least started, size>0):' . esc_html( $noFiles ) . '<br>*Only existing files (generated by conversion) are listed.';

				if ( $catLinks ) {
					echo '<br>By category:';
					foreach ( $catLinks as $cat => $no ) {
						echo '<br>' . esc_html( $cat ) . ': ' . esc_html( $no );
					}
				}
			}

			?>
<h3>Export Settings</h3>
<form method="post" action="<?php echo esc_url( $this_page ); ?>">
<?php wp_nonce_field( 'vw_export_settings' ); ?>

<h4>Maximum Videos</h4>
Maximum video number to export
<br><input name="exportCount" type="text" id="exportCount" size="20" maxlength="32" value="<?php echo esc_attr( $options['exportCount'] ); ?>"/>
<br>Ex: 500


<h4>Videos Offset</h4>
Where to start listing from (if exporting in parts)
<br><input name="exportOffset" type="text" id="exportOffset" size="20" maxlength="32" value="<?php echo esc_attr( $options['exportOffset'] ); ?>"/>
<br>Ex: 0

<h4>Download Path</h4>
Server path where to create video file links for easy download
<br><input name="exportPath" type="text" id="exportPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['exportPath'] ); ?>"/>
<br>Ex: /home/[your-account]/public_html/download/


			<?php submit_button(); ?>
</form>


			<?php

		}



		static function adminLiveStreaming() {
			 if ( ! current_user_can( 'manage_options' ) ) {
				 return;
			 }
			 $options = get_option( 'VWvideoShareOptions' );

						?>

<h3>Import Archived Channel Videos</h3>
This allows importing stream archives to playlist of their video channel. <a target="_blank" href="https://videosharevod.com/features/live-streaming/">About Live Streaming...</a><br>
			<?php

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This GET parameter only selects the import form; mutations require its form nonce.
				if ( $channel_name = isset( $_GET['playlist_import'] ) && is_string( $_GET['playlist_import'] ) ? sanitize_file_name( wp_unslash( $_GET['playlist_import'] ) ) : '' ) {

				$url = add_query_arg( array( 'playlist_import' => $channel_name ), admin_url( 'admin.php?page=video-share-ls' ) );

				echo '<form action="' . esc_url( $url ) . '" method="post">';
				echo '<h4>Import Archived Videos to Playlist <b>' . esc_html( $channel_name ) . '</b></h4>';
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Returns the plugin's internally escaped import form markup.
					echo self::importFilesSelect( $channel_name, self::extensions_import(), $options['vwls_archive_path'] );
				echo '<INPUT class="button button-primary" TYPE="submit" name="import" id="import" value="Import">';
				global $wpdb;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared lookup for the selected live-stream channel.
				$postID = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name = %s and post_type='channel' LIMIT 0,1", sanitize_file_name( $channel_name ) ) );

				$category = 0;
				if ( $postID ) {
					$channel = get_post( $postID );
					$owner   = $channel->post_author;

					$cats = wp_get_post_categories( $postID );
					if ( count( $cats ) ) {
						$category = array_pop( $cats );
					}
				} else {
					$current_user = wp_get_current_user();
					$userName     = sanitize_text_field( $options['userName'] );
					if ( ! $userName ) {
						$userName = 'user_nicename';
					}
					$username = $current_user->$userName;

					$owner = $current_user->ID;
					echo ' as ' . esc_html( $username );
				}

				echo '<input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $channel_name ) . '">';
				echo '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $owner ) . '">';
				echo '<input type="hidden" name="category" id="category" value="' . esc_attr( $category ) . '">';

				echo ' <INPUT class="button button-primary" TYPE="submit" name="delete" id="delete" value="Delete">';

				echo '</form>';
			}

			echo '<h4>Recent Activity</h4>';

			global $wpdb;
				$table_name3 = preg_replace( '/[^A-Za-z0-9_$]/', '', $wpdb->prefix . 'vw_lsrooms' );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The identifier is strictly normalized from the configured WordPress table prefix; %i is unavailable on the plugin's supported WordPress 5.7 baseline.
				$items       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$table_name3` ORDER BY edate DESC LIMIT 0, %d", 100 ) );
			echo "<table class='wp-list-table widefat'><thead><tr><th>Channel</th><th>Videos</th><th>Actions</th><th>Last Access</th><th>Type</th></tr></thead>";
			if ( $items ) {
				foreach ( $items as $item ) {
					if ( ( $fcount = self::importFilesCount( $item->name, self::extensions_import(), $options['vwls_archive_path'] ) ) != '0 (0.00B)' ) {
						echo '<tr><th>' . esc_html( $item->name ) . '</th>';

						echo '<td>' . esc_html( $fcount ) . '</td>';

						$link = add_query_arg( array( 'playlist_import' => $item->name ), admin_url( 'admin.php?page=video-share-ls' ) );

						echo '<td><a class="button button-primary" href="' . esc_url( $link ) . '">Import</a></td>';
							echo '<td>' . esc_html( self::formatLiveStreamAge( time() - $item->edate ) ) . '</td>';
						echo '<td>' . ( $item->type == 2 ? 'Premium' : 'Standard' ) . '</td>';
						echo '</tr>';
					}
				}
			}
					echo '<tr><th>Total</th><th colspan="4">' . esc_html( self::importFilesCount( '', self::extensions_import(), $options['vwls_archive_path'] ) ) . '</th></tr>';
			echo '</table>';
		}


		// fc above
	}


}

// instantiate
if ( class_exists( 'VWvideoShare' ) ) {
	$videoShare = new VWvideoShare();
}

// Actions and Filters
if ( isset( $videoShare ) ) {

	register_activation_hook( __FILE__, array( &$videoShare, 'install' ) );
	register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );


	add_action( 'init', array( &$videoShare, 'init' ), 0 );
	add_action( 'admin_menu', array( &$videoShare, 'admin_menu' ) );
	add_action( 'admin_bar_menu', array( &$videoShare, 'admin_bar_menu' ), 100 );

	add_action( 'plugins_loaded', array( &$videoShare, 'plugins_loaded' ) );

	add_action( 'parse_request', array( &$videoShare, 'parse_request' ) );

	// archive
	add_filter( 'archive_template', array( 'VWvideoShare', 'archive_template' ) );


	// cron
	add_filter( 'cron_schedules', array( &$videoShare, 'cron_schedules' ) );
	add_action( 'cron_4min_event', array( &$videoShare, 'convertProcessQueue' ) );
	add_action( 'vwvs_buddypress_activity_repair', array( &$videoShare, 'sync_buddypress_activities' ) );

	add_action( 'init', array( &$videoShare, 'setup_schedule' ) );

	// page template
	add_filter( 'single_template', array( &$videoShare, 'single_template' ) );

	// add_action( 'bp_init', array(&$videoShare,'buddypress_activity') );
}

// dev only: instead of Save Permalinks
// flush_rewrite_rules();

add_action( 'init', static function() { $o = VWvideoShare::getOptions(); if ( is_array( $o ) ) { \VideoWhisper\Media\Site_Plans_V1::register( $o['custom_post'] ?? '', static function( $post ) { return '' === VWvideoShare::video_access_error( $post, VWvideoShare::getOptions() ); } ); } }, 100 );
