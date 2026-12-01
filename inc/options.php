<?php
// Backend Options & Features
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}


trait Options {



		// ! Feature Pages and Menus

static function setupPagesList( $options = null ) {

	if ( ! $options ) {
		$options = get_option( 'VWvideoShareOptions' );
	}

	// shortcode pages
	$pages = array(
		'videowhisper_videos'    => 'Videos',
		'videowhisper_plupload'  => 'Upload Video',
		'videowhisper_my_videos' => 'My Videos',
	);

	if ( shortcode_exists( 'videowhisper_recorder' ) || shortcode_exists( 'videowhisper_html5recorder' ) ) {
		$pages['videowhisper_html5recorder'] = 'Record Webcam';
	}

		return $pages;
}

static function setupPagesContent( $options = null ) {

	if ( ! $options ) {
		$options = get_option( 'VWvideoShareOptions' );
	}

	$content = array(
		'videowhisper_my_videos' => '[videowhisper_videos user_id="-1"]',
	);

	// Keep the historical page key so existing page/menu settings are retained,
	// while rendering the selected recorder app whenever it is available.
	if ( shortcode_exists( 'videowhisper_recorder' ) ) {
		$content['videowhisper_html5recorder'] = '[videowhisper_recorder]';
	}

	return $content;
}


static function setupPages() {
	$options = get_option( 'VWvideoShareOptions' );
	if ( $options['disableSetupPages'] ) {
		return;
	}

	$pages  = self::setupPagesList( $options );
	$noMenu = array( 'videowhisper_recorder' );

	$parents = array(
		'videowhisper_plupload'      => array( 'Performer', 'Performer Dashboard', 'Channels', 'Videos', 'Content' ),
		'videowhisper_recorder'      => array( 'Performer', 'Performer Dashboard', 'Channels', 'Videos', 'Content' ),
		'videowhisper_videos'        => array( 'Videos', 'Webcams', 'Channels', 'Content' ),
		'videowhisper_my_videos'     => array( 'Performer', 'Performer Dashboard', 'Channels', 'Videos', 'Content' ),
		'videowhisper_html5recorder' => array( 'Performer', 'Performer Dashboard', 'Channels', 'Videos', 'Content' ),
	);

		// custom content (not shortcode)
		$content = self::setupPagesContent();

	$duplicate = array( 'videowhisper_videos' );

	// create a menu and add pages
	$menu_name   = 'VideoWhisper';
	$menu_exists = wp_get_nav_menu_object( $menu_name );

	if ( ! $menu_exists ) {
		$menu_id = wp_create_nav_menu( $menu_name );
	} else {
		$menu_id = $menu_exists->term_id;
	}
	$menuItems = array();

	// create pages if not created or existant
	foreach ( $pages as $key => $value ) {
			$pid  = $options[ 'p_' . $key ] ?? 0; 
			
			if ($pid) $page = get_post( $pid );
			else $page = null;
			
		if ( ! $page ) {
			$pid = 0;
		}

		// Update only an untouched, plugin-generated legacy recorder page. A
		// customised page continues to be owned by the site administrator.
		if ( $pid && $page instanceof \WP_Post && 'videowhisper_html5recorder' === $key && shortcode_exists( 'videowhisper_recorder' ) && trim( $page->post_content ) === '[videowhisper_html5recorder]' ) {
			wp_update_post(
				array(
					'ID'           => $pid,
					'post_content' => '[videowhisper_recorder]',
				)
			);
		}

		if ( ! $pid ) {
			global $user_ID;
			$page                   = array();
			$page['post_type']      = 'page';
			$page['post_parent']    = 0;
			$page['post_status']    = 'publish';
			$page['post_title']     = $value;
			$page['comment_status'] = 'closed';

			if ( array_key_exists( $key, $content ) ) {
				$page['post_content'] = $content[ $key ]; // custom content
			} else {
				$page['post_content'] = '[' . $key . ']';
			}

			$pid = wp_insert_post( $page );

			$options[ 'p_' . $key ] = $pid;
			$link                   = get_permalink( $pid );

			// get updated menu
			if ( $menu_id ) {
				$menuItems = wp_get_nav_menu_items( $menu_id, array( 'output' => ARRAY_A ) );
			}

			// find if menu exists, to update
			$foundID = 0;
			foreach ( $menuItems as $menuitem ) {
				if ( $menuitem->title == $value ) {
					$foundID = $menuitem->ID;
					break;
				}
			}

			if ( ! in_array( $key, $noMenu ) ) {
				if ( $menu_id ) {
					// select menu parent
					$parentID = 0;
					if ( array_key_exists( $key, $parents ) ) {
						foreach ( $parents[ $key ] as $parent ) {
							foreach ( $menuItems as $menuitem ) {
								if ( $menuitem->title == $parent ) {
													$parentID = $menuitem->ID;
													break 2;
								}
							}
						}
					}

							// update menu for page
							$updateID = wp_update_nav_menu_item(
								$menu_id,
								$foundID,
								array(
									'menu-item-title'     => $value,
									'menu-item-url'       => $link,
									'menu-item-status'    => 'publish',
									'menu-item-object-id' => $pid,
									'menu-item-object'    => 'page',
									'menu-item-type'      => 'post_type',
									'menu-item-parent-id' => $parentID,
								)
							);

							// duplicate menu, only first time for main menu
					if ( ! $foundID ) {
						if ( ! $parentID ) {
							if ( intval( $updateID ) ) {
								if ( in_array( $key, $duplicate ) ) {
									wp_update_nav_menu_item(
										$menu_id,
										0,
										array(
											'menu-item-title'  => $value,
											'menu-item-url'    => $link,
											'menu-item-status' => 'publish',
											'menu-item-object-id' => $pid,
											'menu-item-object' => 'page',
											'menu-item-type'   => 'post_type',
											'menu-item-parent-id' => $updateID,
										)
									);
								}
							}
						}
					}
				}
			}
		}
	}

			update_option( 'VWvideoShareOptions', $options );
}


	/**
	 * Creates a predictable, static-only preview for WordPress Playground.
	 *
	 * This helper is deliberately opt-in. It does not create a video source,
	 * queue a conversion, invoke FFmpeg, or alter a production homepage unless
	 * an administrator explicitly enables the Playground setting.
	 */
	static function setupPlaygroundDemo() {
		$options = self::getOptions();
		if ( empty( $options['playgroundDemo'] ) ) {
			return;
		}

		self::video_post();
		if ( ! post_type_exists( $options['custom_post'] ) || ! taxonomy_exists( $options['custom_taxonomy'] ) ) {
			return;
		}

		$playlist_slug = 'playground-showcase';
		$playlist      = term_exists( $playlist_slug, $options['custom_taxonomy'] );
		if ( ! $playlist ) {
			$playlist = wp_insert_term(
				__( 'Playground Showcase', 'video-share-vod' ),
				$options['custom_taxonomy'],
				array( 'slug' => $playlist_slug )
			);
		}
		if ( is_wp_error( $playlist ) ) {
			return;
		}

		$fixtures = array(
			'alpine-cabin'        => array( __( 'Alpine Cabin Stories', 'video-share-vod' ), __( 'A quiet mountain film collection, represented by a static Playground poster.', 'video-share-vod' ), 86, 142 ),
			'pottery-workshop'    => array( __( 'Pottery Workshop', 'video-share-vod' ), __( 'A maker documentary sample, represented by a static Playground poster.', 'video-share-vod' ), 58, 318 ),
			'snowboard-descent'   => array( __( 'Snowboard Descent', 'video-share-vod' ), __( 'An action-sports sample, represented by a static Playground poster.', 'video-share-vod' ), 74, 95 ),
			'mountain-bike-trail' => array( __( 'Mountain Bike Trail', 'video-share-vod' ), __( 'A trail-riding sample, represented by a static Playground poster.', 'video-share-vod' ), 67, 127 ),
			'kiteboarding-sunset' => array( __( 'Kiteboarding at Sunset', 'video-share-vod' ), __( 'A watersports sample, represented by a static Playground poster.', 'video-share-vod' ), 63, 109 ),
			'dance-studio'        => array( __( 'Dance Studio Session', 'video-share-vod' ), __( 'A performance sample, represented by a static Playground poster.', 'video-share-vod' ), 49, 164 ),
			'cats-at-play'        => array( __( 'Cats at Play', 'video-share-vod' ), __( 'A light-hearted home video sample, represented by a static Playground poster.', 'video-share-vod' ), 42, 251 ),
			'standup-show'        => array( __( 'Stand-up Spotlight', 'video-share-vod' ), __( 'A live comedy sample, represented by a static Playground poster.', 'video-share-vod' ), 71, 196 ),
		);

		$thumbnail_path = trailingslashit( $options['uploadsPath'] ) . '_thumbs/';
		$preview_path   = trailingslashit( $options['uploadsPath'] ) . '_previews/';
		foreach ( $fixtures as $key => $fixture ) {
			$demo_slug = 'vwvs-playground-' . sanitize_key( $key );
			$post      = get_page_by_path( $demo_slug, OBJECT, $options['custom_post'] );
			if ( $post ) {
				$post_id = (int) $post->ID;
			} else {
				$post_id = wp_insert_post(
					array(
						'post_type'    => $options['custom_post'],
						'post_status'  => 'publish',
						'post_title'   => $fixture[0],
						'post_name'    => $demo_slug,
						'post_content' => $fixture[1],
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					continue;
				}
				$post_id = (int) $post_id;
			}

			update_post_meta( $post_id, 'vwvs_playground_demo_key', $key );
			update_post_meta( $post_id, 'vwvs_playground_demo', '1' );
			update_post_meta( $post_id, 'video-thumbnail', $thumbnail_path . $key . '.jpg' );
			update_post_meta( $post_id, 'vwvs_playground_demo_preview', $preview_path . $key . '.jpg' );
			update_post_meta( $post_id, 'video-duration', $fixture[2] );
			update_post_meta( $post_id, 'video-width', 1920 );
			update_post_meta( $post_id, 'video-height', 1080 );
			update_post_meta( $post_id, 'video-views', $fixture[3] );
			wp_set_object_terms( $post_id, $playlist_slug, $options['custom_taxonomy'], false );
		}

		$videos_page_id = absint( $options['p_videowhisper_videos'] ?? 0 );
		$upload_page_id = absint( $options['p_videowhisper_plupload'] ?? 0 );
		$links          = array(
			__( 'Browse Videos', 'video-share-vod' ) => $videos_page_id ? get_permalink( $videos_page_id ) : home_url( '/videos/' ),
			__( 'Upload Videos', 'video-share-vod' ) => $upload_page_id ? get_permalink( $upload_page_id ) : home_url( '/upload-video/' ),
			__( 'Manage Videos', 'video-share-vod' ) => admin_url( 'edit.php?post_type=' . $options['custom_post'] ),
			__( 'Backend Setup', 'video-share-vod' ) => admin_url( 'admin.php?page=video-share&tab=pages' ),
		);
		$content = '<p>' . esc_html__( 'Explore the video directory, upload workspace, management screen, and setup controls in this disposable preview. The supplied showcase cards are static posters only: no video files, player, conversion job, or external video service is started.', 'video-share-vod' ) . '</p><p>';
		foreach ( $links as $label => $link ) {
			$content .= '<a class="wp-block-button__link wp-element-button" style="display:inline-block;margin:0 0.5rem 0.5rem 0;" href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>';
		}
		$content .= '</p><h2>' . esc_html__( 'Demo Video Listings', 'video-share-vod' ) . '</h2>';
		$content .= '[videowhisper_videos playlist="playground-showcase" perpage="8" perrow="3" menu="0" select_category="0" select_order="0" select_page="0" select_tags="0" select_name="0"]';

		$page = get_page_by_path( 'video-share-vod-playground', OBJECT, 'page' );
		$page_data = array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => __( 'Video Share VOD Playground', 'video-share-vod' ),
			'post_name'      => 'video-share-vod-playground',
			'post_content'   => $content,
			'comment_status' => 'closed',
		);
		if ( $page ) {
			$page_data['ID'] = (int) $page->ID;
		}
		$page_id = wp_insert_post( $page_data, true );
		if ( is_wp_error( $page_id ) ) {
			return;
		}

		update_post_meta( (int) $page_id, 'vwvs_playground_demo_home', '1' );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $page_id );
	}

// menus

static function admin_bar_menu( $wp_admin_bar ) {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$options = get_option( 'VWvideoShareOptions' );

	if ( current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) {

		// find VideoWhisper menu
			$nodes = $wp_admin_bar->get_nodes();
			if ( ! $nodes )
			{
				$nodes = array();
			}
			$found = 0;
			foreach ( $nodes as $node )
			{
				if ( $node->title == 'VideoWhisper' )
				{
					$found = 1;
				}
			}
			if ( ! $found )
			{
				$wp_admin_bar->add_node(
					array(
						'id'    => 'videowhisper',
						'title' => '👁 VideoWhisper',
						'href'  => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);

				// more VideoWhisper menus

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-add',
						'title'  => esc_html__( 'Add Plugins', 'video-share-vod' ),
						'href'   => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);
				
				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-contact',
						'title'  => esc_html__( 'Contact', 'video-share-vod' ),
						'href'   => 'https://consult.videowhisper.com/'),
					);
			}

		$menu_id = 'video-share-vod';

		$wp_admin_bar->add_node(
			array(
				'parent' => 'videowhisper',
				'id'     => $menu_id,
				'title'  => '🎞 VideoShareVOD',
				'href'   => admin_url( 'admin.php?page=video-share' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-upload',
				'title'  => esc_html__( 'Upload Videos', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share-upload' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-import',
				'title'  => esc_html__( 'Import Videos', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share-import' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-manage',
				'title'  => esc_html__( 'Manage Videos', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-manage' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-posts',
				'title'  => esc_html__( 'Video Posts', 'video-share-vod' ),
				'href'   => admin_url( 'edit.php?post_type=' . $options['custom_post'] ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-conversions',
				'title'  => esc_html__( 'Conversions', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share-conversion' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-export',
				'title'  => esc_html__( 'Export Videos', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share-export' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-space',
				'title'  => esc_html__( 'Statistics & Space', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-stats' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-pages',
				'title'  => esc_html__( 'Frontend Pages', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share&tab=pages' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-settings',
				'title'  => esc_html__( 'Settings', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => $menu_id,
				'id'     => $menu_id . '-docs',
				'title'  => esc_html__( 'Documentation', 'video-share-vod' ),
				'href'   => admin_url( 'admin.php?page=video-share-docs' ),
			)
		);
		
				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id,
						'id'     => $menu_id . '-wpdiscuss',
						'title'  => esc_html__( 'Discuss WP Plugin', 'video-share-vod' ),
						'href'   => 'https://wordpress.org/support/plugin/video-share-vod/',
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id,
						'id'     => $menu_id . '-wpreview',
						'title'  => esc_html__( 'Review WP Plugin', 'video-share-vod' ),
						'href'   => 'https://wordpress.org/support/plugin/video-share-vod/reviews/#new-post',
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id,
						'id'     => $menu_id . '-vsv',
						'title'  => esc_html__( 'Video Hosting', 'video-share-vod' ),
						'href'   => 'https://videosharevod.com/hosting/',
					)
				);
				
	}

	$user_id = get_current_user_id();
	$my_account_menu_id    = 'vwvs_my_account';
	$my_account_menu_added = false;
	$howdy_menu_label      = trim( $options['howdyMenuLabel'] ?? 'Video' );
	if ( ! $howdy_menu_label ) {
		$howdy_menu_label = 'Video';
	}
	$add_my_account_menu = function () use ( $wp_admin_bar, $my_account_menu_id, $howdy_menu_label, &$my_account_menu_added ) {
		if ( $my_account_menu_added ) {
			return;
		}
		$wp_admin_bar->add_node(
			array(
				'parent' => 'my-account',
				'id'     => $my_account_menu_id,
				'title'  => sanitize_text_field( $howdy_menu_label ),
				'href'   => false,
			)
		);
		$my_account_menu_added = true;
	};

	if ( ! $options['disableSetupPages'] ) {
		if ( $options['p_videowhisper_videos'] ?? false ) {
			if ( self::hasPriviledge( $options['watchList'] || current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) ) {
				$add_my_account_menu();
				$wp_admin_bar->add_node(
					array(
						'parent' => $my_account_menu_id,
						'id'     => 'videowhisper_videos',
						'title'  => '🍿 ' . esc_html__( 'Browse Videos', 'video-share-vod' ),
						'href'   => get_permalink( $options['p_videowhisper_videos'] ),
					)
				);
			}
		}

		if ( $options['p_videowhisper_plupload'] ?? false ) {
			if ( self::hasPriviledge( $options['publishList'] || current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) ) {
				$add_my_account_menu();
				$wp_admin_bar->add_node(
					array(
						'parent' => $my_account_menu_id,
						'id'     => 'videowhisper_plupload',
						'title'  => '📥 ' . esc_html__( 'Upload Videos', 'video-share-vod' ),
						'href'   => get_permalink( $options['p_videowhisper_plupload'] ),
					)
				);
			} 
		}
	}

}



static function admin_menu() {
	$options = get_option( 'VWvideoShareOptions' );

	add_menu_page( 'Video Share VOD', 'Video Share VOD', 'manage_options', 'video-share', array( 'VWvideoShare', 'adminOptions' ), 'dashicons-video-alt3', 81 );
	add_submenu_page( 'video-share', 'Video Share VOD', 'Options', 'manage_options', 'video-share', array( 'VWvideoShare', 'adminOptions' ) );
	add_submenu_page( 'video-share', 'Conversions', 'Conversions', 'manage_options', 'video-share-conversion', array( 'VWvideoShare', 'adminConversion' ) );

	add_submenu_page( 'video-share', 'Upload', 'Upload', 'manage_options', 'video-share-upload', array( 'VWvideoShare', 'adminUpload' ) );
	$import_page = add_submenu_page( 'video-share', __( 'Server import', 'video-share-vod' ), __( 'Import', 'video-share-vod' ), 'manage_options', 'video-share-import', array( 'VWvideoShare', 'adminImport' ) );
	if ( $import_page ) {
		add_action( 'load-' . $import_page, array( 'VWvideoShare', 'save_server_import_settings' ) );
	}
	add_submenu_page( 'video-share', 'Export', 'Export', 'manage_options', 'video-share-export', array( 'VWvideoShare', 'adminExport' ) );

	if ( class_exists( 'VWliveStreaming' ) ) {
		add_submenu_page( 'video-share', 'Live Streaming', 'Live Streaming', 'manage_options', 'video-share-ls', array( 'VWvideoShare', 'adminLiveStreaming' ) );
	}
	add_submenu_page( 'video-share', 'Manage Videos', 'Manage Videos', 'manage_options', 'video-manage', array( 'VWvideoShare', 'adminManage' ) );
	add_submenu_page( 'video-share', 'Statistics & Space', 'Statistics & Space', 'manage_options', 'video-stats', array( 'VWvideoShare', 'adminStats' ) );
	add_submenu_page( 'video-share', 'Documentation', 'Documentation', 'manage_options', 'video-share-docs', array( 'VWvideoShare', 'adminDocs' ) );

}


		// ! Admin Videos
static function columns_head_video( $defaults ) {
	$defaults['featured_image'] = 'Thumbnail';
	$defaults['duration']       = 'Duration &amp; Info';

	return $defaults;
}


static function columns_register_sortable( $columns ) {
	$columns['duration'] = 'duration';

	return $columns;
}


static function admin_head() {

	echo '<!-- admin_head --><style type="text/css">
        .column-featured_image 
        {
        text-align: left; 
        width:240px !important; 
        overflow:hidden;
        }
        
        .column-featured_image IMG
        {
        max-width:240px !important; 
        }
        
        
        .column-duration 
        {
         text-align: left; width:200px !important; overflow:hidden 
        }
        
        	.column-title
			{
				width: 150px !important;
			}
			
			.column-edate
			{
				width: 75px !important;
			}
			

    </style>';
}


static function columns_content_video( $column_name, $post_id ) {

	if ( $column_name == 'featured_image' ) {

		$post_thumbnail_id = get_post_thumbnail_id( $post_id );

		if ( $post_thumbnail_id ) {

			$post_featured_image = wp_get_attachment_image_src( $post_thumbnail_id, 'thumbnail' );

			if ( $post_featured_image ) {
				// correct url

				$upload_dir  = wp_upload_dir();
				$uploads_url = self::path2url( $upload_dir['basedir'] );

				$iurl    = $post_featured_image[0];
				$relPath = substr( $iurl, strlen( $uploads_url ) );

				if ( file_exists( $relPath ) ) {
					$rurl = self::path2url( $relPath );
				} else {
					$rurl = $iurl;
				}

				echo '<img src="' . esc_url( $rurl ) . '" width="' . esc_attr( $post_featured_image[1] ) . '" height="' . esc_attr( $post_featured_image[2] ) . '"/>';

				echo '<br>Size (thumbnail): ' . esc_html( $post_featured_image[1] ) . 'x' . esc_html( $post_featured_image[2] );
			} else {
				echo 'No image  for ' . esc_html( $post_thumbnail_id );
			}

			$url = add_query_arg( array( 'updateThumb' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
			echo '<br><a href="' . esc_url( $url ) . '">' . esc_html__( 'Update Thumbnail', 'video-share-vod' ) . '</a>';

			// set views
			$videoViews    = intval( get_post_meta( $post_id, 'video-views', true ) );
			$videoLastView = intval( get_post_meta( $post_id, 'video-lastview', true ) );
			if ( ! $videoViews ) {
				update_post_meta( $post_id, 'video-views', 0 );
			}
			if ( ! $videoLastView ) {
				update_post_meta( $post_id, 'video-lastview', 0 );
			}

			echo '<br>' . esc_html__( 'Views', 'video-share-vod' ) . ': ' . esc_html( $videoViews );

		} else {
			echo 'Generating ... ';
			self::updatePostThumbnail( $post_id );

		}
	}

	if ( $column_name == 'duration' ) {
			$videoPath = get_post_meta( $post_id, 'video-source-file', true );
		if ( ! $videoPath ) {
			echo '<BR>Error: This entry has no video-source-file!';
		} elseif ( ! file_exists( $videoPath ) ) {
			echo '<BR>Error: Video file missing: ' . esc_html( $videoPath );
		} elseif ( ! filesize( $videoPath ) ) {
			echo '<BR>Error: Video file is empty (filesize 0): ' . esc_html( $videoPath );
		} else {
			$videoPath = get_post_meta( $post_id, 'video-source-file', true );
		}
		if ( file_exists( $videoPath ) ) {
			echo '<a href="' . esc_url( self::path2url( $videoPath ) ) . '">source file</a> ';
			echo '<br>Source Size: ' . esc_html( self::humanFilesize( filesize( $videoPath ) ) );
		}

				$videoDuration = get_post_meta( $post_id, 'video-duration', true );
		if ( $videoDuration ) {
			echo '<br>Duration: ' . esc_html( self::humanDuration( $videoDuration ) );
			echo '<br>Resolution: ' . esc_html( get_post_meta( $post_id, 'video-width', true ) ) . 'x' . esc_html( get_post_meta( $post_id, 'video-height', true ) );
			echo '<br>Rotate: ' . esc_html( get_post_meta( $post_id, 'video-rotate', true ) ) . '';
			echo '<br>Total Space: ' . esc_html( self::humanFilesize( self::spaceVideo( $post_id ) ) );
			echo '<br>Bitrate: ' . esc_html( get_post_meta( $post_id, 'video-bitrate', true ) ) . ' kbps';

			echo '<br>Codecs: ' . esc_html( ( $codec = get_post_meta( $post_id, 'video-codec-video', true ) ) ) . ', ' . esc_html( get_post_meta( $post_id, 'video-codec-audio', true ) );

			if ( ! $codec ) {
				self::updateVideo( $post_id, true );
			}
			echo '<br>Files: ';

			$videoAdaptive = get_post_meta( $post_id, 'video-adaptive', true );
			if ( $videoAdaptive ) {
				$videoAlts = $videoAdaptive;
			} else {
				$videoAlts = array();
			}

			foreach ( $videoAlts as $alt ) {
				if ( file_exists( $alt['file'] ) ) {
					echo '<br>-<a href="' . esc_url( self::path2url( $alt['file'] ) ) . '">' . esc_html( $alt['id'] ) . '</a> ' . esc_html( $alt['bitrate'] ) . 'kbps ' . esc_html( self::humanFilesize( filesize( $alt['file'] ) ) ) . ' <a href="' . esc_url( add_query_arg(
						array(
							'convert' => $post_id,
							'format'  => $alt['id'],
						),
						admin_url( 'admin.php?page=video-manage' )
					) ) . '">Convert</a>';
				} else {
					echo '<br>-' . esc_html( $alt['id'] ) . ' missing ' . ' <a href="' . esc_url( add_query_arg(
						array(
							'convert' => $post_id,
							'format'  => $alt['id'],
						),
						admin_url( 'admin.php?page=video-manage' )
					) ) . '">Convert</a>';
				}
			}

						$url = add_query_arg( array( 'updateInfo' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
					$url2    = add_query_arg( array( 'convert' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
					$url3    = add_query_arg( array( 'troubleshoot' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );

					echo '<br>+ <a href="' . esc_url( $url ) . '">' . esc_html__( 'Update Info', 'video-share-vod' ) . '</a> ';
					echo '<br>+ <a href="' . esc_url( $url2 ) . '">' . esc_html__( 'Reconvert All', 'video-share-vod' ) . '</a> ';
					echo '<br>+ <a href="' . esc_url( $url3 ) . '">' . esc_html__( 'Troubleshoot', 'video-share-vod' ) . '</a>';

		} else {
			echo '<br>Retrieving Info...';

			self::updateVideo( $post_id, true );
			$url = add_query_arg( array( 'updateInfo' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
			echo '<br>+ <a href="' . esc_url( $url ) . '">' . esc_html__( 'Update Info', 'video-share-vod' ) . '</a> ';
		}
	}

}


public static function parse_query( $query ) {
	/*
	global $pagenow;

	if (is_admin() && $pagenow=='edit.php' && isset($_GET['post_type']) && $_GET['post_type']=='video')
	{
	}
	*/
}


static function duration_column_orderby( $vars ) {
	if ( isset( $vars['orderby'] ) && 'duration' == $vars['orderby'] ) {
		$vars = array_merge(
			$vars,
			array(
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required to order the dedicated numeric duration column.
					'meta_key' => 'video-duration',
			'orderby'  => 'meta_value_num',
			)
		);
	}

	return $vars;
}


static function adminConversion() {

	$options = get_option( 'VWvideoShareOptions' );

	if ( isset( $_GET['cancelConversions'] ) ) {
		check_admin_referer( 'vwvs_cancel_conversions' );
		$options['convertQueue'] = '';
		update_option( 'VWvideoShareOptions', $options );
	}
	?>
				<div class="wrap">
		<h2>Conversion Queue</h2>

<h4><?php esc_html_e( 'Conversion Queue', 'video-share-vod' ); ?></h4>
Conversions are queued and processed one at a time to avoid overloading server resources and to prevent failures on shared hosting. Configure conversion settings from <a href="<?php echo esc_url( admin_url( 'admin.php?page=video-share&tab=convert' ) ); ?>">Convert Settings</a>.

<br><textarea name="convertQueue_" id="convertQueue" readonly="readonly" cols="120" rows="12"><?php echo esc_textarea( $options['convertQueue'] ); ?></textarea>
<BR>
	<?php

	if ( $options['convertQueue'] ) {
			$cmds = explode( "\r\n", $options['convertQueue'] );
		if ( count( $cmds ) ) {
			echo 'Conversions in queue: ' . ( count( $cmds ) );
		}
			echo ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=video-share-conversion&cancelConversions=1' ), 'vwvs_cancel_conversions' ) ) . '">Cancel Conversions</a>';
	} else {
		echo 'No conversions in queue.';
	}

	self::convertProcessQueue( 1 );
		echo '<BR>Next automated check (WP Cron, 4 min or more depending on site activity): in ' . esc_html( max( 0, wp_next_scheduled( 'cron_4min_event' ) - time() ) ) . 's';

	$lastCheck = self::timeToGet( 'processQueue', $options );
	if ( $lastCheck ) {
		echo '<BR>Last Check: ' . esc_html( max( 0, time() - $lastCheck ) ) . 's ago';
	}

	?>
<h3><?php esc_html_e( 'Troubleshooting', 'video-share-vod' ); ?></h3>
<h4><?php esc_html_e( 'Last Conversion', 'video-share-vod' ); ?></h4>

	<?php
	$uploadsPath = $options['uploadsPath'];
	if ( ! file_exists( $uploadsPath ) ) {
		wp_mkdir_p( $uploadsPath );
	}
	$lastConversionPath = $uploadsPath . '/lastConversion.txt';

	$lastConversion = self::varLoad( $lastConversionPath );

	if ( $lastConversion ) {
			echo '<strong>Command:</strong> ' . esc_html( $lastConversion['command'] ) . '<br><strong>Time:</strong> ' . esc_html( gmdate( DATE_RFC2822, $lastConversion['time'] ) );
	}

	?>
<h4><?php esc_html_e( 'Hosting', 'video-share-vod' ); ?></h4>

<br>For a quick, hassle-free setup, see <a href="https://videosharevod.com/hosting/" target="_vsvhost">VideoShareVOD managed hosting plans</a> which include FFmpeg-capable servers, plugin installation, and configuration from $20/mo.

Use the information below to diagnose FFmpeg and conversion issues.
	<?php

	if ( $options['enable_exec'] ) {
			$fexec = 0;

			echo '<BR>exec: ';
		if ( function_exists( 'exec' ) ) {
			echo 'function is enabled';

			if ( exec( 'echo EXEC' ) == 'EXEC' ) {
				echo ' and works';
				$fexec = 1;
			} else {
				echo ' <b>but does not work</b>';
			}
		} else {
			echo '<b>function is not enabled</b><BR>PHP function "exec" is required to run FFMPEG. Current hosting settings are not compatible with this functionality.';
		}

		if ( $fexec ) {

			echo '<BR>FFMPEG: ';
			$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -version';
			exec( escapeshellcmd( $cmd ), $output, $returnvalue );
			if ( $returnvalue == 127 ) {
				echo '<b>Warning: not detected:' . esc_html( $cmd ) . '</b>'; } else {
				echo 'detected';
				echo '<BR>' . esc_html( $output[0] );
				echo '<BR>' . esc_html( $output[1] );
				}

				$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -codecs';
				exec( escapeshellcmd( $cmd ), $output, $returnvalue );

				// detect codecs
				if ( $output ) {
					if ( count( $output ) ) {
									echo '<br>Codec libraries:';
						foreach ( array( 'h264', 'vp6', 'vp8', 'vp9', 'speex', 'nellymoser', 'opus', 'h263', 'mpeg', 'mp3', 'fdk_aac', 'faac' ) as $cod ) {
							$det  = 0;
							$outd = '';
							echo '<BR>' . esc_html( "$cod : " );
							foreach ( $output as $outp ) {
								if ( strstr( $outp, $cod ) ) {
														$det  = 1;
														$outd = $outp;
								}
							};
							if ( $det ) {
								echo 'detected (' . esc_html( $outd ) . ' )';
							} else {
								echo '<b>missing: configure and install FFMPEG with lib' . esc_html( $cod ) . " if you don't have another library for that codec and need it for input or output</b>";
							}
						}
					}
				}
				?>
<BR>You need only 1 AAC codec. Depending on <a href="https://trac.ffmpeg.org/wiki/Encode/AAC#libfaac">AAC library available on your system</a> you may need to update transcoding parameters. Latest FFMPEG also includes a native encoder (aac).

			<?php
		}
	} else echo '<H5>Running FFmpeg requires enabling Server Command Execution setting.</H5>';
	?>
<h4><?php esc_html_e( 'CloudLinux Shared Hosting Requirements', 'video-share-vod' ); ?></h4>
CPU Speed: FFMPEG will be called with "-threads 1" to use just 1 thread (meaning 100% of 1 cpu core). That means on cloud limited environments account will need at least 100% CPU speed (to use at least 1 full core) to run conversions.
<BR>Memory: Depending on settings, conversions can fail with "x264 [error]: malloc" error if memory limit does not permit doing conversion. While "mobile" conversion can usually be done with 512Mb memory limit, for "high" quality settings (HD) 768Mb or more would be needed.

<h4><?php esc_html__( 'System Process Limitations', 'video-share-vod' ); ?></h4>
User limits can prevent conversions. Setting cpu limit to 7200 to prevent early termination:<br>
	<?php

	if ( $options['enable_exec'] ) {
		if ( $fexec ) {
			$cmd    = 'ulimit -t 7200; ulimit -a';
			$output = '';
			exec( escapeshellcmd( $cmd ), $output, $returnvalue );
			foreach ( $output as $outp ) {
				echo esc_html( $outp ) . '<br>';
			}
		} else {
			echo 'Not functional without exec.';
		}
	} else echo '<H5>Running FFmpeg requires enabling Server Command Execution setting.</H5>';
	
}


static function adminUpload() {
	?>
		<div class="wrap">
		<h1><?php esc_html_e( 'Upload videos', 'video-share-vod' ); ?></h1>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The fixed helper escapes its labels and native URLs.
	echo \VideoWhisper\VideoShareVOD\Workflow_UI::navigation( 'content' ); ?>
	<p><?php esc_html_e( 'Upload your recordings, assign playlists and check processing before publication. For a Short Drama story, use one playlist per series and arrange its episodes in Short Drama series.', 'video-share-vod' ); ?></p>
	<?php
			echo do_shortcode( '[videowhisper_plupload]' );
	?>
<p><?php esc_html_e( 'Use the playlist field to group uploads by story or topic. Multiple playlist names are separated by commas. Check the resulting posts in Manage videos before arranging a series.', 'video-share-vod' ); ?></p>
<details><summary><?php esc_html_e( 'Upload troubleshooting and hosting limits', 'video-share-vod' ); ?></summary>
<p>PHP limits for a single request:</p>
<BR>post_max_size: <?php echo esc_html( ini_get( 'post_max_size' ) ); ?>
<BR>upload_max_filesize: <?php echo esc_html( ini_get( 'upload_max_filesize' ) ); ?> — Maximum size of an uploaded file. Web uploads are also limited by hosting memory limits.
<BR>memory_limit: <?php echo esc_html( ini_get( 'memory_limit' ) ); ?> — Maximum memory a script may allocate. This limit does not override per-account hosting limits.
<BR>max_execution_time: <?php echo esc_html( ini_get( 'max_execution_time' ) ); ?> — Maximum script run time in seconds before the parser terminates it.
<BR>max_input_time: <?php echo esc_html( ini_get( 'max_input_time' ) ); ?> — Maximum time in seconds to parse input data (POST, GET, file uploads).

<p>mod_security: Uploads may be blocked by rule 920420 (Request content type not allowed by policy). A hosting admin can whitelist this rule if needed.</p>
<p><strong>Tip:</strong> For large videos (512 MB or more), upload via FTP and use the <a href="admin.php?page=video-share-import">Import</a> feature. HTTP uploads of large files can fail due to request size limits, hosting resource caps, or connection timeouts.</p>

</details>
		</div>
	<?php
}


static function adminStats() {
	$options = get_option( 'VWvideoShareOptions' );

	?>
		<div class="wrap">
		<h2>Statistics &amp; Space</h2>
	<?php

			$post_count = wp_count_posts( $options['custom_post'] );

			echo '<h3>Video Count</h3>';
	foreach ( $post_count as $key => $value ) {
		echo '<BR>' . esc_html( $key ) . ' : <a href="edit.php?post_type=' . esc_attr( $options['custom_post'] ) . '&post_status=' . esc_attr( $key ) . '">' . esc_html( $value ) . '</a>';
	}

			echo '<h3>Video Space Usage</h3>';

	function get_meta_values( $key = '', $type = 'video' ) {
		global $wpdb;
		if ( empty( $key ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared aggregate used only by the on-demand admin statistics page.
		$r = $wpdb->get_col(
			$wpdb->prepare(
				"
        SELECT pm.meta_value FROM {$wpdb->postmeta} pm
        LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
        WHERE pm.meta_key = %s
        AND p.post_type = %s
    ",
				$key,
				$type
			)
		);
		return $r;
	}

			$metas = get_meta_values( 'space-statistics', $options['custom_post'] );

			echo 'Stats available for: ' . count( $metas ) . ' videos';
			$totalStats = array();

	foreach ( $metas as $meta ) {
		$spaceStats = unserialize( $meta, array( 'allowed_classes' => false ) );
		foreach ( $spaceStats as $key => $value ) {
			$totalStats['total'] += $value;
			$totalStats[ $key ]  += $value;
		}
	}

			echo '<BR>Space used by videos: ';
	foreach ( $totalStats as $key => $value ) {
		echo '<BR>' . esc_html( $key ) . ': ' . esc_html( self::humanFilesize( $value ) );
	}

			echo '<h3>Content Folder Space Usage</h3>';

	if ( file_exists( $options['uploadsPath'] ) ) {
		echo 'VideoShareVOD (' . esc_html( $options['uploadsPath'] ) . '): ' . esc_html( self::humanFilesize( self::sizeTree( $options['uploadsPath'] ) ) );
	}

	?>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=video-share-import' ) ); ?>"><?php esc_html_e( 'Open the import screen to check the folder and view file sizes.', 'video-share-vod' ); ?></a></p>
	<?php

	if ( file_exists( $options['streamsPath'] ) ) {
		echo '<BR>Streams (' . esc_html( $options['streamsPath'] ) . '): ' . esc_html( self::humanFilesize( self::sizeTree( $options['streamsPath'] ) ) );
	}

	if ( file_exists( $options['exportPath'] ) ) {
		echo '<BR>Exports (' . esc_html( $options['exportPath'] ) . '): ' . esc_html( self::humanFilesize( self::sizeTree( $options['exportPath'] ) ) );
	}

	if ( file_exists( $options['uploadsPath'] . '/plupload' ) ) {
		echo '<BR>Web Uploads from PLupload (' . esc_html( $options['uploadsPath'] ) . '/plupload' . '): ' . esc_html( self::humanFilesize( self::sizeTree( $options['uploadsPath'] . '/plupload' ) ) );
	}

	if ( file_exists( $options['uploadsPath'] . '/uploads' ) ) {
		echo '<BR>Web Uploads from old uploader (' . esc_html( $options['uploadsPath'] ) . '/uploads' . '): ' . esc_html( self::humanFilesize( self::sizeTree( $options['uploadsPath'] . '/uploads' ) ) );
	}

	?>
			<h3>Video Space Tools</h3>
			+ <a href="admin.php?page=video-manage&updateSpace=1">Calculate Current Space Usage for All Videos</a>

		<BR>+ <a href="admin.php?page=video-manage&clean=source">Delete Sources</a> (not recommended — source files are needed to regenerate conversions and snapshots)
		<BR> + <a href="admin.php?page=video-manage&clean=logs">Delete Logs</a> (conversion logs — keep while troubleshooting, delete to free disk space)
		<BR> + <a href="admin.php?page=video-manage&clean=hls">Delete HLS Segments</a> (needed for HLS playback — can be regenerated from source when needed)

		<?php
}


static function sizeTree( $dir ) {

	if ( ! file_exists( $dir ) ) {
		return 0;
	}

	$files = array_diff( scandir( $dir ), array( '.', '..' ) );

	$space = 0;
	foreach ( $files as $file ) {
		$space += ( is_dir( "$dir/$file" ) ) ? self::sizeTree( "$dir/$file" ) : filesize( "$dir/$file" );
	}
	return $space;
}


static function spaceVideo( $post_id ) {
	if ( ! $post_id ) {
		return;
	}

	$options = get_option( 'VWvideoShareOptions' );
	$root    = $options['uploadsPath'] ?? '';
	$source  = get_post_meta( $post_id, 'video-source-file', true );
	$bytes   = self::clean_managed_file( $source, $root, false );
	if ( ! $bytes && Private_Delivery::marked( $post_id ) ) {
		$path = \VideoWhisper\Media\Private_Origin_V1::file( $source, (int) get_post_field( 'post_author', $post_id ) );
		$bytes = $path ? (int) filesize( $path ) : 0;
	}
	$spaceStatistics = array( 'source' => $bytes );

	$variants = get_post_meta( $post_id, 'video-adaptive', true );
	foreach ( is_array( $variants ) ? $variants : array() as $format => $variant ) {
		if ( ! is_array( $variant ) ) {
			continue;
		}
		$file = $variant['file'] ?? '';
		if ( self::managed_video_output( $post_id, $format, $file ) ) {
			$spaceStatistics[ $format ] = self::clean_managed_file( $file, $root, false );
			$logpath = dirname( $file ) . '/' . absint( $post_id ) . '-' . $format;
			$spaceStatistics[ $format . '_logs' ] = self::clean_managed_file( $logpath . '.txt', $root, false ) + self::clean_managed_file( $logpath . '-cmd.txt', $root, false );
		}
		$hls = self::clean_managed_hls( $post_id, $format, $variant['hls'] ?? '', $root, false );
		if ( $hls ) {
			$spaceStatistics[ $format . '_hls' ] = $hls;
		}
	}

	update_post_meta( $post_id, 'space-statistics', $spaceStatistics );

	$spaceTotal = 0;
	foreach ( $spaceStatistics as $value ) {
		$spaceTotal += $value;
	}

	update_post_meta( $post_id, 'space-total', $spaceTotal );

	// var_dump($spaceStatistics);

	return $spaceTotal;
}


static function troubleshootVideo( $post_id ) {
	$post = get_post( $post_id );
	echo '<H4>Troubleshooting: ' . esc_html( $post->post_title ) . '</H4>';

	$videoAdaptive = get_post_meta( $post_id, 'video-adaptive', true );
	if ( $videoAdaptive ) {
		$videoAlts = $videoAdaptive;
	} else {
		$videoAlts = array();
	}
	foreach ( $videoAlts as $id => $alt ) {
		echo '<BR><B>' . esc_html( $id ) . '</B>';
		echo '<BR>+ Conversion file ';
		if ( file_exists( $alt['file'] ) ) {
			echo 'exists';
		} else {
			echo 'does NOT exist';
		}
		echo '<br> ' . esc_html( $alt['file'] );
		if ( file_exists( $alt['file'] ) ) {
			echo ' Size: ' . esc_html( filesize( $alt['file'] ) );
			// echo ' Time C: ' . gmdate(DATE_RFC2822, $tc = filectime($alt['file']));
			echo '<br> File Time: ' . esc_html( gmdate( DATE_RFC2822, $tf = filemtime( $alt['file'] ) ) );

		}

		echo '<BR>+ Conversion log ';
		if ( file_exists( $alt['log'] ) ) {
			echo 'exists <br><textarea cols=100 rows=5>' . esc_textarea( file_get_contents( $alt['log'] ) ) . '</textarea>';
		} else {
			echo 'does NOT exist';
		}

		if ( file_exists( $alt['log'] ) ) {
			echo '<br>Log Time: ' . esc_html( gmdate( DATE_RFC2822, $tl = filemtime( $alt['log'] ) ) );
		}

		echo '<BR>+ Conversion command:' . esc_html( $alt['cmd'] );

			echo '<BR>+ Conversion data:<br><textarea cols=100 rows=5>' . esc_textarea( wp_json_encode( $alt, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</textarea>';
	}
}


static function adminManage() {

	$options = get_option( 'VWvideoShareOptions' );

	?>
		<div class="wrap">
		<h1><?php esc_html_e( 'Manage videos', 'video-share-vod' ); ?></h1>
	<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The fixed helper escapes its labels and native URLs.
	echo \VideoWhisper\VideoShareVOD\Workflow_UI::navigation( 'content' ); ?>
	<p><?php esc_html_e( 'Find your video posts, edit titles and playlists, review processing and control publication in the native editor. Arrange episodic stories and review their prices in Short Drama series.', 'video-share-vod' ); ?></p>
	<?php

	if ( $clean = sanitize_text_field( wp_unslash( $_GET['clean'] ?? '' ) ) ) {

		echo 'Cleaning video files. Finding posts older than 3 days (skipping recent posts that may still be converting)...';

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared bounded maintenance query executed only from the admin action.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_date < NOW() - INTERVAL 3 DAY", sanitize_key( $options['custom_post'] ) ) );

		echo '<BR>Videos to clean for: ' . count( $ids );

		$confirm = sanitize_text_field( wp_unslash( $_GET['confirm'] ?? '' ) );
		if ( '1' === $confirm ) {
			check_admin_referer( 'vwvs_clean_videos' );
		}

		echo '<BR>' . esc_html( $confirm );
		foreach ( $ids as $post_id ) {
			$value += self::cleanVideo( $post_id, $clean, $confirm, $options );
			echo ' .';
		}

		echo '<BR>Total clean space: ' . esc_html( self::humanFilesize( $value ) );

		if ( $confirm == '1' ) {
			echo '<BR>Successfully cleaned!';
		} else {
			$confirm_url = wp_nonce_url( admin_url( 'admin.php?page=video-manage&clean=' . rawurlencode( $clean ) . '&confirm=1' ), 'vwvs_clean_videos' );
			echo '<BR>Are you sure you want to delete these files?<BR>This is not reversible: <a class="button" href="' . esc_url( $confirm_url ) . '">Confirm Deletion</a>';
		}
	}

	$update_space = isset( $_GET['updateSpace'] ) ? sanitize_text_field( wp_unslash( $_GET['updateSpace'] ) ) : '';
	if ( $update_space ) {
		echo '<BR>Calculating space usage for all videos...';
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared admin-only recalculation query.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", sanitize_key( $options['custom_post'] ) ) );

		echo '<BR>Videos to calculate for: ' . count( $ids );

		foreach ( $ids as $post_id ) {
			$value += self::spaceVideo( $post_id );
		}

		echo '<BR>Total space usage calculated: ' . esc_html( self::humanFilesize( $value ) );
		echo '<BR>See current <a href="admin.php?page=video-stats">Full Space Usage Statistics</a>';
	}

	if ( $update_id = absint( wp_unslash( $_GET['updateInfo'] ?? 0 ) ) ) {
		echo '<BR>Updating Video #' . intval( $update_id ) . '... <br>';
		self::updateVideo( $update_id, true, true );
		unset( $_GET['updateInfo'] );
		self::postProcess( $update_id );

	}

	if ( $update_id = absint( wp_unslash( $_GET['updateThumb'] ?? 0 ) ) ) {
		echo '<BR>Updating Thumbnail for Video #' . intval( $update_id ) . '... <br>';
		self::updatePostThumbnail( $update_id, true, true );
		unset( $_GET['updateThumb'] );
	}

	if ( $update_id = absint( wp_unslash( $_GET['convert'] ?? 0 ) ) ) {
		$format = sanitize_file_name( wp_unslash( $_GET['format'] ?? '' ) );
		echo '<BR>Converting Video #' . intval( $update_id ) . ' - overwriting previous conversions. Also update info. Queued conversions takes some time to start and process. <br>';
		self::updateVideo( $update_id, true, true );
		self::convertVideo( $update_id, true, true, $format );
		$url3 = add_query_arg( array( 'troubleshoot' => $update_id ), admin_url( 'admin.php?page=video-manage' ) );
		echo '<BR> - <a href="' . esc_url( $url3 ) . '">' . esc_html__( 'Troubleshoot Video Conversions', 'video-share-vod' ) . '</a>';

		unset( $_GET['convert'] );
	}

	if ( $troubleshoot_id = absint( wp_unslash( $_GET['troubleshoot'] ?? 0 ) ) ) {
		echo '<h3>Troubleshooting Video #' . intval( $troubleshoot_id ) . ' </h3>';

		$post_id       = $troubleshoot_id;
		$videoDuration = get_post_meta( $post_id, 'video-duration', true );
		if ( $videoDuration ) {
			echo 'Duration: ' . esc_html( self::humanDuration( $videoDuration ) );
			echo '<br>Resolution: ' . esc_html( get_post_meta( $post_id, 'video-width', true ) ) . 'x' . esc_html( get_post_meta( $post_id, 'video-height', true ) );
			echo '<br>Rotate: ' . esc_html( get_post_meta( $post_id, 'video-rotate', true ) ) . '';
			echo '<br>Source Size: ' . esc_html( self::humanFilesize( get_post_meta( $post_id, 'video-source-size', true ) ) );
			echo '<br>Source Bitrate: ' . esc_html( get_post_meta( $post_id, 'video-bitrate', true ) ) . ' kbps';
			echo '<br>Total Space: ' . esc_html( self::humanFilesize( self::spaceVideo( $post_id ) ) );
			echo '<br>Codecs: ' . esc_html( ( $codec = get_post_meta( $post_id, 'video-codec-video', true ) ) ) . ', ' . esc_html( get_post_meta( $post_id, 'video-codec-audio', true ) );
		}

			echo '<br>Video Files: ';

			$videoPath = get_post_meta( $post_id, 'video-source-file', true );
		if ( file_exists( $videoPath ) ) {
			echo ' <a href="' . esc_url( self::path2url( $videoPath ) ) . '">source</a> ';
		}

			$videoAdaptive = get_post_meta( $post_id, 'video-adaptive', true );
		if ( $videoAdaptive ) {
			$videoAlts = $videoAdaptive;
		} else {
			$videoAlts = array();
		}

		foreach ( $videoAlts as $alt ) {
			if ( file_exists( $alt['file'] ) ) {
				echo '<br>-<a href="' . esc_url( self::path2url( $alt['file'] ) ) . '">' . esc_html( $alt['id'] ) . '</a> ' . esc_html( $alt['bitrate'] ) . 'kbps ' . esc_html( self::humanFilesize( filesize( $alt['file'] ) ) ) . ' <a href="' . esc_url( add_query_arg(
					array(
						'convert' => $post_id,
						'format'  => $alt['id'],
					),
					admin_url( 'admin.php?page=video-manage' )
				) ) . '">Convert</a>';
			} else {
				echo '<br>-' . esc_html( $alt['id'] ) . ' missing ' . ' <a href="' . esc_url( add_query_arg(
					array(
						'convert' => $post_id,
						'format'  => $alt['id'],
					),
					admin_url( 'admin.php?page=video-manage' )
				) ) . '">Convert</a>';
			}
		}

						$url  = add_query_arg( array( 'updateInfo' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
						$url2 = add_query_arg( array( 'convert' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );
						$url3 = add_query_arg( array( 'troubleshoot' => $post_id ), admin_url( 'admin.php?page=video-manage' ) );

						echo '<br>+ <a href="' . esc_url( $url ) . '">' . esc_html__( 'Update Info', 'video-share-vod' ) . '</a> ';
						echo '<br>+ <a href="' . esc_url( $url2 ) . '">' . esc_html__( 'Reconvert All', 'video-share-vod' ) . '</a> ';
						echo '<br>+ <a href="' . esc_url( $url3 ) . '">' . esc_html__( 'Troubleshoot', 'video-share-vod' ) . '</a>';

						self::troubleshootVideo( $troubleshoot_id );
						unset( $_GET['troubleshoot'] );

		?>
				<h4>Understanding Conversion Timing (Real/User/Sys)</h4>
				Real is wall clock time - time from start to finish of the call. This is all elapsed time including time slices used by other processes and time the process spends blocked (for example if it is waiting for I/O to complete).

				<br><br>User is the amount of CPU time spent in user-mode code (outside the kernel) within the process. This is only actual CPU time used in executing the process. Other processes and time the process spends blocked do not count towards this figure.

				<br><br>Sys is the amount of CPU time spent in the kernel within the process. This means executing CPU time spent in system calls within the kernel, as opposed to library code, which is still running in user-space. Like 'user', this is only CPU time used by the process. See below for a brief description of kernel mode (also known as 'supervisor' mode) and the system call mechanism.
				<br><br>User+Sys will tell you how much actual CPU time your process used. Note that this is across all CPUs, so if the process has multiple threads (and this process is running on a computer with more than one processor) it could potentially exceed the wall clock time reported by Real (which usually occurs).
				<?php
	}
	?>
		<h3>Video Management</h3>

		<BR>+ Review conversion progress in the <a href="admin.php?page=video-share-conversion">Conversions Queue</a>.

		<BR>+ Individual videos can be managed from <a href="edit.php?post_type=<?php echo esc_attr( $options['custom_post'] ); ?>">Videos</a> (per-video options to reconvert or troubleshoot are available there). Browsing the list updates space usage calculations.
		<BR>+ Current space usage statistics is available in <a href="admin.php?page=video-stats">Statistics</a> section.

		<h3>Clean Videos</h3>
		+ <a href="admin.php?page=video-manage&clean=source">Delete Sources</a> (not recommended — source files are needed to regenerate conversions and snapshots)
		<BR> + <a href="admin.php?page=video-manage&clean=logs">Delete Logs</a> (conversion logs — keep while troubleshooting, delete to free disk space)
		<BR> + <a href="admin.php?page=video-manage&clean=hls">Delete HLS Segments</a> (needed for HLS playback — can be regenerated from source when needed)

	<?php
}


		// ! Documentation
static function adminDocs() {

	$options = get_option( 'VWvideoShareOptions' );

	?>
		<div class="wrap">
		<h2>Documentation</h2>
		<h3>External Documentation</h3>
			   + <a href="https://videosharevod.com/features/quick-start-tutorial/">Setup Tutorial</a>
		 <BR> + <a href="https://videosharevod.com/hosting/">Hosting Requirements and Options</a>
		 <BR> + <a href="https://www.videowhisper.com/?p=VideoWhisper+Script+Installation">Paid Installation</a> (on compatible hosting)
		 <BR> + <a href="https://consult.videowhisper.com/">Contact</a> (for clarifications, custom development)


<h3>Quick Setup Tutorial</h3>
<ol>
<li>If you have <a href="https://videosharevod.com/hosting/">FFmpeg web hosting</a>, you should be able to configure and use this plugin, depending on web host. </li>
<li>From <a href="admin.php?page=video-share&tab=server">VideoShareVOD > Settings: Server</a> Save settings with FFmpeg parameters and video uploads location.</li>
<li>From <a href="options-permalink.php">Settings > Permalinks</a> enable a SEO friendly structure (ex. Post name)</li>
<li>From <a href="nav-menus.php">Appearance > Menus</a> add Videos and Upload Video pages to main site menu, as needed.
</li>
<li>Optional: Install and enable the <a href="https://ppvscript.com/micropayments/">MicroPayments</a> plugin to enable authors to manage their videos and optionally monetization options from frontend.</li>
<li>Setup <a href="edit-tags.php?taxonomy=category&post_type=video">video categories</a>, common to site content.</li>
</ol>


<h3>VideoShareVOD Installation Overview</h3>

<PRE>
- Site visitors can browse videos at:
	<?php echo esc_url( get_permalink( $options['p_videowhisper_videos'] ) ); ?>


- Site users can upload videos from:
	<?php echo esc_url( get_permalink( $options['p_videowhisper_plupload'] ) ); ?>


- Setup site categories from:
	<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=category&post_type=video' ) ); ?>

- Configure listings from:
	<?php echo esc_url( admin_url( 'admin.php?page=video-share&tab=listings' ) ); ?>

- Customize further as described at:
https://videosharevod.com/features/quick-start-tutorial/#customize

- Upgrade to more advanced features (software and hosting capabilities) with higher plans from:
https://videosharevod.com/turnkey-site/
</PRE>

		<h3>Shortcodes</h3>

		<h4>[videowhisper_videos playlist="" category_id="" order_by="" perpage="" perrow="" select_category="1" select_order="1" select_page="1" include_css="1" user_id="0" id=""]</h4>
		Displays video list. Loads and updates by AJAX. Optional parameters: video playlist name, maximum videos per page, maximum videos per row.
		<br>order_by: post_date / video-views / video-lastview
		<br>select attributes enable controls to select category, order, page
		<br>include_css: includes the styles (disable if already loaded once on same page)
		<br>user_id: if different than 0 only show videos of specified user, -1 will show from current logged in user [videowhisper_videos user_id="-1"]
		<br>id is used to allow multiple instances on same page (leave blank to generate)

		<h4>[videowhisper_plupload playlist="" category="" owner=""]</h4>
		Displays interface to upload videos with  PLupload .
		<br>playlist: If not defined owner name is used as playlist for regular users. Admins with edit_users capability can write any playlist name. Multiple playlists can be provided as comma separated values.
		<br>category: If not define a dropdown is listed.
		<br>owner: User is default owner. Only admins with edit_users capability can use different.

		<h4>[videowhisper_upload playlist="" category="" owner=""]</h4>
		Displays interface to upload videos with old HTML5 uploader.
		<br>playlist: If not defined owner name is used as playlist for regular users. Admins with edit_users capability can write any playlist name. Multiple playlists can be provided as comma separated values.
		<br>category: If not define a dropdown is listed.
		<br>owner: User is default owner. Only admins with edit_users capability can use different.

	   <h4>[videowhisper_import path="" playlist="" category="" owner=""]</h4>
		<?php esc_html_e( 'Displays the server import form for site administrators.', 'video-share-vod' ); ?>
		<br><?php esc_html_e( 'The path must be a configured import or archive directory, or a subdirectory of one. WordPress can read folders outside the document root when your host grants access.', 'video-share-vod' ); ?>
		<br><a href="<?php echo esc_url( admin_url( 'admin.php?page=video-share-import#vwvs-import-settings' ) ); ?>"><?php esc_html_e( 'Open import folder setup', 'video-share-vod' ); ?></a>
		<br><?php esc_html_e( 'Enter one playlist name or a comma-separated list of playlists.', 'video-share-vod' ); ?>
		<br>category: If not define a dropdown is listed.
		<br>owner: User is default owner. Only admins with edit_users capability can use different.

		<h4>[videowhisper_player video="0" player="" width=""]</h4>
		Displays video player. Video post ID is required.
		<br>Player: html5/html5-mobile/html5-hls/ blank to use settings & detection
		<br>Width: Force a fixed width in pixels (ex: 640) and height will be adjusted to maintain aspect ratio. Leave blank to use video size.

		<h4>[videowhisper_preview video="0"]</h4>
		Displays video preview (snapshot) with link to video post. Video post ID is required.
		Used to display VOD inaccessible items.


		<h4>[videowhisper_playlist name="playlist-name"]</h4>
		Displays playlist player.


		<h4>[videowhisper_player_html source="" source_type="" source_alt="" source_alt_type="" poster="" width="" height="" player=""]</h4>
		Displays configured HTML5 player for a specified video source.
		<br>Player: native/wordpress/video-js leave blank to use settings & detection
		<br>source_alt, source_alt_type for multi bitrate source & type like m3u8 supported by videojs
		<br>Ex. [videowhisper_player_html source="http://test.com/test.mp4" type="video/mp4" poster="http://test.com/test.jpg"]

		<h4>[videowhisper_embed_code source="" source_type="" poster="" width="" height=""]</h4>
		Displays html5 embed code.

	<h4>[videowhisper_postvideos post="post id"]</h4>
		Manage post associated videos. Required: post

	<h4>[videowhisper_postvideos_process post="" post_type=""]</h4>
		<?php esc_html_e( 'Process videos for a post the signed-in user can manage. Archive files come from the configured live archive directory.', 'video-share-vod' ); ?>

	<h4>[videowhisper_postvideo_assign post_id="" meta="video_teaser" content="id" show="1" showWidth="320"]</h4>
	Displays a form to select a video for a post and also shows current setting (including video player if "show" enabled).
	<br>meta: meta name that will contain the video info
	<br>content: id / video_path / preview_path
	<br>show: 1 / 0
	<br>showWidth: width of player in pixels

		<h3>Troubleshooting</h3>
		+ Check FFMPEG installation and codecs in <a href="admin.php?page=video-share&tab=server">server tab</a>.
		<br>+ Troubleshoot conversions in <a href="admin.php?page=video-share-conversion">conversions tab</a>.
		<br>+ Configure conversions in <a href="admin.php?page=video-share&tab=convert">conversions settings tab</a>.

		<br>+ If playlists don't show up right on your theme, copy taxonomy-playlist.php from this plugin folder to your theme folder.
		<h3>More...</h3>
		Read more details about <a href="https://videosharevod.com/features/">available features</a> on <a href="https://videosharevod.com/">official plugin site</a> and <a href="https://consult.videowhisper.com/">contact us</a> anytime for questions, clarifications.
		</div>
	<?php
}

/** Display the same import setup in the dedicated screen and Server settings. */
private static function server_import_folder_setup( $options, $folder ) {
	?>
	<h3 id="vwvs-import-folder"><?php esc_html_e( 'Server import folder', 'video-share-vod' ); ?></h3>
	<p><a href="<?php echo esc_url( Import_Inbox_Admin::url() . '#vwvs-private-inbox-setup' ); ?>"><?php esc_html_e( 'Set up a private Import Inbox for reviewed drafts', 'video-share-vod' ); ?></a></p>
	<?php if ( ! $folder ) : ?>
		<div class="notice notice-warning inline">
			<p><strong>Video Share VOD:</strong> <?php esc_html_e( 'WordPress cannot open the configured import folder. Check the path, directory permissions and any PHP open_basedir restrictions with your host.', 'video-share-vod' ); ?>
				<a href="#vwvs-import-folder-steps"><?php esc_html_e( 'See folder setup steps', 'video-share-vod' ); ?></a>
			</p>
		</div>
	<?php elseif ( self::import_directory_web_mapped( $folder ) ) : ?>
		<p class="description"><?php esc_html_e( 'WordPress can read this folder. It is under a configured web location. Use a folder outside the document root for originals that should stay private.', 'video-share-vod' ); ?></p>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'WordPress can read this folder outside its known web locations. Files can be imported from here. Direct browser previews of the source files are unavailable.', 'video-share-vod' ); ?></p>
	<?php endif; ?>
	<?php // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- This tests the PHP worker's access, independent of any WordPress FTP configuration.
	if ( $folder && ! is_writable( $folder ) ) : ?>
		<p class="description"><?php esc_html_e( 'The folder is read-only for WordPress. Copy files from it with source removal and cleanup disabled.', 'video-share-vod' ); ?></p>
	<?php endif; ?>
	<p><label for="importPath"><strong><?php esc_html_e( 'Absolute server path', 'video-share-vod' ); ?></strong></label><br>
		<input name="importPath" type="text" id="importPath" class="large-text code" maxlength="256" value="<?php echo esc_attr( $options['importPath'] ); ?>" aria-describedby="vwvs-import-path-help">
		<span id="vwvs-import-path-help" class="description"><?php esc_html_e( 'For example, /home/account/vod-inbox. Use a filesystem path from your hosting control panel.', 'video-share-vod' ); ?></span>
	</p>
	<details id="vwvs-import-folder-steps"<?php echo $folder ? '' : ' open'; ?>>
		<summary><?php esc_html_e( 'Create and populate an import folder', 'video-share-vod' ); ?></summary>
		<ol>
			<li><?php esc_html_e( 'In your hosting file manager or SSH session, create a dedicated folder such as vod-inbox in your hosting account home, alongside public_html.', 'video-share-vod' ); ?></li>
			<li><?php esc_html_e( 'Use the hosting account that runs PHP as the folder owner. If PHP runs as that account, start with directory permissions 0700 and file permissions 0600. If PHP uses a separate identity, ask your host to grant only that worker the required access.', 'video-share-vod' ); ?></li>
			<li><?php esc_html_e( 'Transfer completed videos using File Manager, SFTP or FTPS. Place files directly in the folder. Review source removal and cleanup below before saving the path.', 'video-share-vod' ); ?></li>
		</ol>
		<p><?php esc_html_e( 'The import folder is an intake location. The standard importer places files in the configured video storage and applies the site’s publishing rules. Use a reviewed private media workflow if video bytes must stay private until approval.', 'video-share-vod' ); ?></p>
	</details>
	<?php
}

private static function server_import_retention_fields( $options ) {
	?>
	<p><label for="deleteOnImport"><strong><?php esc_html_e( 'Original files after import', 'video-share-vod' ); ?></strong></label><br>
		<select name="deleteOnImport" id="deleteOnImport">
			<option value="0" <?php selected( empty( $options['deleteOnImport'] ) ); ?>><?php esc_html_e( 'Keep originals and copy files', 'video-share-vod' ); ?></option>
			<option value="1" <?php selected( ! empty( $options['deleteOnImport'] ) ); ?>><?php esc_html_e( 'Move files out of the import folder', 'video-share-vod' ); ?></option>
		</select>
	</p>
	<p><label for="importClean"><strong><?php esc_html_e( 'Automatic cleanup age in days', 'video-share-vod' ); ?></strong></label><br>
		<input name="importClean" type="text" id="importClean" size="5" maxlength="8" value="<?php echo esc_attr( $options['importClean'] ); ?>" aria-describedby="vwvs-import-clean-help">
		<span id="vwvs-import-clean-help" class="description"><?php esc_html_e( 'Enter 0 to keep all inbox files. A positive age can remove older videos during an administrator import or delete action, including files that have never been imported.', 'video-share-vod' ); ?></span>
	</p>
	<?php
}

static function save_server_import_settings() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- This field selects the settings form; its nonce is checked before any write.
	if ( ! isset( $_POST['vwvs_save_import_settings'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	check_admin_referer( 'vwvs_save_import_settings' );
	$options = self::setupOptions();
	foreach ( array( 'importPath', 'deleteOnImport', 'importClean', 'originalLibrary', 'bpActivityPost', 'bpActivityInsert', 'bpActivityRepairSchedule' ) as $key ) {
		if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
			$options[ $key ] = trim( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
	update_option( 'VWvideoShareOptions', $options );
	self::setup_schedule();
	wp_safe_redirect( admin_url( 'admin.php?page=video-share-import#vwvs-import-settings' ) );
	exit;
}

static function adminImport() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options = self::setupOptions();
	$folder = self::readable_import_directory( $options['importPath'] );
	?>
<div class="wrap">
<h1><?php esc_html_e( 'Import videos from a server folder', 'video-share-vod' ); ?></h1>
<p><?php esc_html_e( 'Use the standard importer to create video posts from completed files already on this server. Your publishing permissions determine whether imports go live immediately or are submitted for approval.', 'video-share-vod' ); ?></p>
<?php if ( $folder && ( ! empty( $options['deleteOnImport'] ) || (float) $options['importClean'] > 0 ) ) : ?>
	<div class="notice notice-warning inline">
		<p><strong>Video Share VOD:</strong> <?php esc_html_e( 'The current import settings can remove source files. To retain your inbox, choose Keep originals and copy files and enter 0 for automatic cleanup.', 'video-share-vod' ); ?>
			<a href="#vwvs-import-settings"><?php esc_html_e( 'Review import settings', 'video-share-vod' ); ?></a>
		</p>
	</div>
<?php endif; ?>
<h2 id="vwvs-import-files"><?php esc_html_e( 'Available files', 'video-share-vod' ); ?></h2>
<p class="description"><?php esc_html_e( 'Only videos directly inside the folder are listed. For best compatibility, start with a completed H.264 MP4 with AAC audio.', 'video-share-vod' ); ?></p>
<?php
if ( $folder ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The native import form renders its own HTML and escapes file names.
	echo self::videowhisper_import( array( 'path' => $options['importPath'] ) );
} else {
	?>
	<p><a href="#vwvs-import-settings"><?php esc_html_e( 'Set up the import folder below.', 'video-share-vod' ); ?></a></p>
	<?php
}
?>
<h2 id="vwvs-import-settings"><?php esc_html_e( 'Import settings', 'video-share-vod' ); ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=video-share-import' ) ); ?>">
	<?php wp_nonce_field( 'vwvs_save_import_settings' ); ?>
	<input type="hidden" name="vwvs_save_import_settings" value="1">
	<?php
	self::server_import_folder_setup( $options, $folder );
	self::server_import_retention_fields( $options );
	?>

<h4>Add Original to Media Library</h4>
<select name="originalLibrary" id="originalLibrary">
  <option value="1" <?php echo $options['originalLibrary'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['originalLibrary'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Requires keeping originals (do not remove or clean).

<h4>BuddyPress/BuddyBoss Activity Post</h4>
<select name="bpActivityPost" id="bpActivityPost">
  <option value="1" <?php echo $options['bpActivityPost'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['bpActivityPost'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Integrate post with BP/BB activity.

<h4>BuddyPress/BuddyBoss Activity Insert</h4>
<select name="bpActivityInsert" id="bpActivityInsert">
  <option value="1" <?php echo $options['bpActivityInsert'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['bpActivityInsert'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Insert BP/BB activity after creating video snapshot (so it includes thumbnail).

<?php if ( function_exists( 'bp_is_active' ) && bp_is_active( 'activity' ) ) : ?>
<h4>BuddyPress/BuddyBoss Activity Repair Scan</h4>
<select name="bpActivityRepairSchedule" id="bpActivityRepairSchedule">
  <option value="off" <?php echo ( $options['bpActivityRepairSchedule'] ?? 'off' ) === 'off' ? 'selected' : ''; ?>>Off (default)</option>
  <option value="hourly" <?php echo ( $options['bpActivityRepairSchedule'] ?? 'off' ) === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
</select>
<br>Optional low-frequency check of the 20 newest published videos. It adds or repairs activities only for videos whose thumbnail was missed during processing.
<?php endif; ?>

	<?php submit_button(); ?>
</form>
</div>
	<?php

}




		// ! Settings

static function adminOptionsDefault() {
	$root_url   = get_bloginfo( 'url' ) . '/';
	$upload_dir = wp_upload_dir();

	return array(
		
		'bpActivityPost' => 1,
		'bpActivityInsert' => 1,
		'bpActivityRepairSchedule' => 'off',
	
		'creatorPublishMode' => 'review',
		'catalogLayout' => 'legacy',
		'showLayoutSelector' => 1,
		'listingStars' => 1,
		'listingLikes' => 1,
		'listingsMenu'                    => 1, //show menu section for listings
		'fomantic_cdn'                    => '0', // 1 = load Fomantic UI from jsDelivr CDN (opt-in)

		'enable_exec'              => 0, // disabled by default for security confirmation

		'attachHigh'               => 1,
		'attachPreview'            => 0,

		'themeMode' => '',
		'interfaceClass'           => '',

		'userName'                 => 'user_nicename',
		'howdyMenuLabel'           => 'Video',

		'rateStarReview'           => '1',
		'order_by'                 => 'post_date',

		'editURL'                  => $root_url . 'edit-content?editID=',
		'editContent'              => 'all',
		'allowDebug'               => '1',

		'disableSetupPages'        => '0',
		'playgroundDemo'           => '0', // Explicit opt-in for a static WordPress Playground preview.
		'vwls_playlist'            => '1',

		'vwls_archive_path'        => '/home/youraccount/public_html/streams/',
		'importPath'               => $upload_dir['basedir'] . '/vw_videoshare/uploads/',

		'exportPath'               => '/home/youraccount/public_html/download/',
		'exportCount'              => '500',
		'exportOffset'             => '0',

		'importClean'              => '45',
		'deleteOnImport'           => '1',
		'originalLibrary'          => 0,

		'vwls_channel'             => '1',
		'ffmpegPath'               => '/usr/local/bin/ffmpeg',
		'ffmpegConfiguration'      => '1',
		'ffmpegControl'            => 'nice',

		'convertPreviewInput'      => '-ss 5',
		'convertPreviewOutput'     => '-t 10',

		'codecVideoPreview'        => '-c:v libx264 -movflags +faststart -profile:v main -level 3.1',
		'codecVideoMobile'         => '-c:v libx264 -profile:v main -level 3.1',
		'codecVideoHigh'           => '-c:v libx264 -profile:v main -level 3.1',

		'codecAudioPreview'        => '-c:a libfaac -ac 2 -ab 64k',
		'codecAudioMobile'         => '-c:a libfaac -ac 2 -ab 64k',
		'codecAudioHigh'           => '-c:a libfaac -ac 2 -ab 128k',

		'bitrateHD'                => '8192',
		'convertSingleProcess'     => '0',
		'convertQueue'             => '',
		'convertInstant'           => '0',
		'convertMobile'            => '0', // 0 off, 1 auto, 2 always
		'convertHigh'              => '2',
		'convertHLS'               => '0',
		'convertPreview'           => '1',
		'convertWatermark'         => '',
		'convertWatermarkPosition' => '5:5',
		'originalBackup'           => '1',

		'custom_post'              => 'video',
		'custom_taxonomy'          => 'playlist',

		'postTemplate'             => '+plugin',
		'playlistTemplate'         => '+plugin',

		'videoWidth'               => '',

		'player_default'           => 'html5',
		'videoLicenseDisplay'      => 'required',
		'shortDramaPage'           => 0,
		'html5_player'             => 'video-js',
		'player_ios'               => 'html5',
		'player_safari'            => 'html5',
		'player_android'           => 'html5',
		'player_firefox_mac'       => 'html5',
		'playlist_player'          => 'video-js',

		'thumbWidth'               => '240',
		'thumbHeight'              => '180',
		'perPage'                  => '6',
		'perRow'                   => '0',

		'playlistVideoWidth'       => '960',
		'playlistListWidth'        => '350',

		'shareList'                => 'Super Admin, Administrator, Editor, Author, Contributor, Performer, Broadcaster',
		'publishList'              => 'Super Admin, Administrator, Editor, Author, Performer, Broadcaster',
		'embedList'                => 'None',

		'watchList'                => 'Super Admin, Administrator, Editor, Author, Contributor, Subscriber, Performer, Broadcaster, Client, Guest',
		'accessDenied'             => '<h3>Access Denied</h3>
<p>#info#</p>',
		'vod_role_playlist'        => '1',
		'vastLib'                  => 'iab',
		'vast'                     => '',
		'adsGlobal'                => '0',
		'premiumList'              => '',
		'tvshows'                  => '1',
		'tvshows_slug'             => 'tvshow',
		'uploadsPath'              => $upload_dir['basedir'] . '/vw_videoshare',
		'rtmpServer'               => 'rtmp://your-site.com/videowhisper-x2',
		'streamsPath'              => '/home/youraccount/public_html/streams/',
		'hlsServer'                => 'http://your-site.com:1935/videowhisper-x2/',
		'containerCSS'             => '

.videowhisperPlayerContainer
{
-webkit-align-content: center;
align-content: center;
text-align: center;
margin-left: auto;
margin-right: auto;
display: block;
padding: 1px;
}
',

		// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Default CSS is an interpolated multiline template.
		'customCSS'                => <<<HTMLCODE
.videowhisperVideoEdit
{
position: absolute;
top:34px;
right:0px;
margin:8px;
font-size: 11px;
color: #FFF;
text-shadow:1px 1px 1px #333;
background: rgba(0, 100, 255, 0.7);
padding: 3px;
border-radius: 3px;
z-index: 10;
}

.videowhisperVideo
{
position: relative;
display:inline-block;

border:1px solid #aaa;
background-color:#777;
padding: 0px;
margin: 2px;

width: 240px;
height: 180px;
overflow: hidden;
z-index: 0;
}

.videowhisperVideo:hover {
	border:1px solid #fff;
}

.videowhisperVideo IMG
{
position: absolute;
left:0px;
top:0px;
padding: 0px;
margin: 0px;
border: 0px;
z-index: 1;
}

.videowhisperVideo VIDEO
{
position: absolute;
left:0px;
top:0px;
padding: 0px;
margin: 0px;
border: 0px;
z-index: 1;
}


.videowhisperVideoTitle
{
position: absolute;
top:0px;
left:0px;
right:40px;
margin:5px;
font-size: 12px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;
}

.videowhisperVideoRating
{
position: absolute;
bottom: 25px;
left:5px;
font-size: 15px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;
}

.videowhisperVideoDuration
{
position: absolute;
bottom:0px;
left:0px;
margin:5px;
font-size: 12px;
color: #FFF;
text-shadow:1px 1px 1px #333;
background: rgba(30, 30, 30, 0.5);
padding: 2px;
border-radius: 4px;
z-index: 10;
}


.videowhisperVideoResolution
{
position: absolute;
top:0px;
right:0px;
margin:5px;
font-size: 12px;
color: #FFF;
text-shadow:1px 1px 1px #333;
background: rgba(255, 50, 0, 0.5);
padding: 2px;
border-radius: 4px;
z-index: 10;

}

.videowhisperVideoDate
{
position: absolute;
bottom:0px;
right:0px;
margin: 5px;
padding: 2px;
font-size: 10px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;

}

.videowhisperVideoViews
{
position: absolute;
bottom:10px;
right:0px;
margin: 5px;
padding: 2px;
font-size: 10px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;
}

HTMLCODE
				,
		'disableXOrigin'           => '0',
		'disableXOriginRef'        => '',
		'crossdomain_xml'          => '<cross-domain-policy>
<allow-access-from domain="*"/>
<site-control permitted-cross-domain-policies="master-only"/>
</cross-domain-policy>',

		'videowhisper'             => '0',
	);

}

static function getOptions() {
	$options = get_option( 'VWvideoShareOptions' );
	if ( ! empty( $options ) ) {
		return $options;
	} else {
		return self::adminOptionsDefault();
	}
}	

static function setupOptions() {

	$adminOptions = self::adminOptionsDefault();

	$options = get_option( 'VWvideoShareOptions' );
	if ( ! empty( $options ) ) {
		foreach ( $options as $key => $option ) {
			$adminOptions[ $key ] = $option;
		}
	}
	update_option( 'VWvideoShareOptions', $adminOptions );

	return $adminOptions;
}



static function adminOptions() {
			$options = self::setupOptions();

			// if ($options['convertQueue']) $options['convertQueue'] = trim($options['convertQueue']);

	if ( isset( $_POST ) ) {
		if ( ! empty( $_POST ) ) {

					$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'vwsec' ) ) {
				echo 'Invalid nonce!';
				exit;
			}

			foreach ( $options as $key => $value ) {
				if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
					if ( 'creatorPublishMode' === $key ) {
						$options[ $key ] = 'direct' === wp_unslash( $_POST[ $key ] ) ? 'direct' : 'review';
					} elseif ( 'videoLicenseDisplay' === $key ) {
						$options[ $key ] = Video_License::policy( wp_unslash( $_POST[ $key ] ) );
					} elseif ( 'shortDramaPage' === $key ) {
						$options[ $key ] = Short_Drama::id( wp_unslash( $_POST[ $key ] ) );
					} elseif ( 'catalogLayout' === $key ) {
						$options[ $key ] = self::listing_layout( sanitize_key( wp_unslash( $_POST[ $key ] ) ), $options );
					} elseif ( in_array( $key, array( 'showLayoutSelector', 'listingStars', 'listingLikes' ), true ) ) {
						$options[ $key ] = '1' === wp_unslash( $_POST[ $key ] ) ? 1 : 0;
					} else {
						$options[ $key ] = trim( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
					}
				}
			}
			
				// sanitize html options	
				foreach (['listingTemplate' ] as $optionName) if ( isset( $_POST[$optionName] ) )
				$options[$optionName] = wp_kses_post( wp_unslash( $_POST[$optionName] ) );

				
				// Sanitize the XML policy separately so static analysis can verify the request key.
				if ( isset( $_POST['crossdomain_xml'] ) ) {
					$xml_value                  = sanitize_textarea_field( wp_unslash( $_POST['crossdomain_xml'] ) );
					$options['crossdomain_xml'] = htmlspecialchars_decode( $xml_value, ENT_QUOTES );
				}



						update_option( 'VWvideoShareOptions', $options );
						self::setup_schedule();
		}
	}

			// self::setupPages();
			if ( ! empty( $options['playgroundDemo'] ) ) {
				self::setupPages();
				self::setupPlaygroundDemo();
			}

			$optionsDefault = self::adminOptionsDefault();

			$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'support';
	?>


<div class="wrap">
<h1><?php esc_html_e( 'Video Share VOD settings', 'video-share-vod' ); ?></h1>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The fixed helper escapes its labels and native URLs.
echo \VideoWhisper\VideoShareVOD\Workflow_UI::navigation( 'settings' ); ?>
<p><?php esc_html_e( 'Start with Site setup for reviewed page recipes. Use these settings to configure uploads, playback, listings and viewer access. Creator setup guides contribution permissions; Short Drama series organizes episodic stories.', 'video-share-vod' ); ?></p>
<h2 class="nav-tab-wrapper">
	<a href="admin.php?page=video-share-creator" class="nav-tab"><?php esc_html_e( 'Creator setup', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=server" class="nav-tab <?php echo $active_tab == 'server' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Server', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=pages" class="nav-tab <?php echo $active_tab == 'pages' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Pages', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=convert" class="nav-tab <?php echo $active_tab == 'convert' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Convert', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=listings" class="nav-tab <?php echo $active_tab == 'listings' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Listings', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=players" class="nav-tab <?php echo $active_tab == 'players' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Players', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=share" class="nav-tab <?php echo $active_tab == 'share' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Publish: Video Share', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=vod" class="nav-tab <?php echo $active_tab == 'vod' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Access: Membership / VOD', 'video-share-vod' ); ?></a>	
	<a href="admin.php?page=video-share&tab=ls" class="nav-tab <?php echo $active_tab == 'ls' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Live Streams', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=tvshows" class="nav-tab <?php echo $active_tab == 'tvshows' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'TV Shows', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=vast" class="nav-tab <?php echo $active_tab == 'vast' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'VAST/IAB', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=reset" class="nav-tab <?php echo $active_tab == 'reset' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Reset', 'video-share-vod' ); ?></a>
	<a href="admin.php?page=video-share&tab=support" class="nav-tab <?php echo $active_tab == 'support' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Support', 'video-share-vod' ); ?></a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=video-share&tab=connect' ) ); ?>" class="nav-tab <?php echo 'connect' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Connect', 'video-share-vod' ); ?></a>
</h2>
<?php
if ( 'connect' === $active_tab ) {
	\VideoWhisper\Connect\VideoShareVOD\CRM_Connection::render_native();
	echo '</div>';
	return;
}
?>


<form method="post" action="<?php echo esc_url( wp_nonce_url( self::getCurrentURLfull(), 'vwsec' ) ); ?>">

	<?php
	switch ( $active_tab ) {

		case 'pages':
			?>
<h3>Setup Frontend Pages</h3>

			<?php
				if ( ! empty( $_POST['submit'] ) ) {
				echo '<p>Saving pages setup.</p>';
				self::setupPages();
			}

			submit_button( esc_html__( 'Update Pages', 'video-share-vod' ) );
			?>
Use this to setup pages on your site. Pages with main feature shortcodes are required to access main functionality. After setting up these pages you should add the feature pages to site menus for users to access.
A sample VideoWhisper menu will also be added when adding pages: can be configured to show in a menu section depending on theme.
<br>You can manage these anytime from backend: <a href="edit.php?post_type=page">pages</a> and <a href="nav-menus.php">menus</a>.

<h4>Setup Pages</h4>
<select name="disableSetupPages" id="disableSetupPages">
  <option value="0" <?php echo $options['disableSetupPages'] ? '' : 'selected'; ?>>Enabled (auto-create)</option>
  <option value="1" <?php echo $options['disableSetupPages'] ? 'selected' : ''; ?>>Disabled (manual setup)</option>
</select>
<br>When enabled, automatically creates pages for main plugin functionality and a VideoWhisper navigation menu that can be assigned to theme menus.
<br>After login performers are redirected to the dashboard page and clients to the videos page.

<h4><?php esc_html_e( 'WordPress Playground Demo', 'video-share-vod' ); ?></h4>
<select name="playgroundDemo" id="playgroundDemo">
  <option value="0" <?php echo empty( $options['playgroundDemo'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'No', 'video-share-vod' ); ?></option>
  <option value="1" <?php echo ! empty( $options['playgroundDemo'] ) ? 'selected' : ''; ?>><?php esc_html_e( 'Yes', 'video-share-vod' ); ?></option>
</select>
<br><?php esc_html_e( 'Opt-in only. Adds a static demo homepage and sample poster listings for Playground testing. It does not add video files, start a player, run FFmpeg, or contact an external video service.', 'video-share-vod' ); ?>

<h4>Howdy Menu Label</h4>
<input name="howdyMenuLabel" type="text" id="howdyMenuLabel" size="40" maxlength="80" value="<?php echo esc_attr( $options['howdyMenuLabel'] ?? $optionsDefault['howdyMenuLabel'] ); ?>"/>
<br>Label for the compact Video section in the top right user menu. Default: <?php echo esc_html( $optionsDefault['howdyMenuLabel'] ); ?>

<h3>Feature Pages</h3>
These pages are required for specific turnkey site solution functionality. If you edit pages with shortcodes to add extra content, make sure shortcodes remain present.
			<?php

			$pages   = self::setupPagesList();
			$content = self::setupPagesContent();

			// get all pages
			$args   = array(
				'sort_order'   => 'asc',
				'sort_column'  => 'post_title',
				'hierarchical' => 1,
				'post_type'    => 'page',
				'numberposts' => 100,
			);
			$sPages = get_posts( $args );

			foreach ( $pages as $shortcode => $title ) {
				$pid = intval( $options[ 'p_' . $shortcode ] ?? 0 );
				if ( $pid != '' ) {

					echo '<h4>' . esc_html( $title ) . '</h4>';
					echo '<select name="p_' . esc_attr( $shortcode ) . '" id="p_' . esc_attr( $shortcode ) . '">';
					echo '<option value="0">Undefined: Reset</option>';
					foreach ( $sPages as $sPage ) {
						echo '<option value="' . esc_attr( $sPage->ID ) . '" ' . ( ( $pid == $sPage->ID ) ? 'selected' : '' ) . '>' . esc_html( $sPage->ID ) . '. ' . esc_html( $sPage->post_title ) . ' - ' . esc_html( $sPage->post_status ) . '</option>' . "\r\n";
					}
					echo '</select><br>';
					if ( $pid ) {
						echo '<a href="' . esc_url( get_permalink( $pid ) ) . '">view</a> | ';
					}
					if ( $pid ) {
						echo '<a href="post.php?post=' . esc_attr( $pid ) . '&action=edit">edit</a> | ';
					}
					echo 'Default content: ' . ( array_key_exists( $shortcode, $content ) ? esc_html( $content[ $shortcode ] ) : esc_html( "[$shortcode]" ) ) . '';

				}
			}

			echo '<h3>VideoShareVOD Frontend Feature Pages</h3>';

			$noMenu = array( 'videowhisper_recorder' );

			foreach ( $pages as $shortcode => $title ) {
				if ( ! in_array( $shortcode, $noMenu ) ) {
								$pid = intval( $options[ 'p_' . $shortcode ] ?? 0 );
					if ( $pid ) {
						$url = get_permalink( $pid );
						echo '<p> - ' . esc_html( $title ) . ':<br>';
						echo '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></p>';

					}
				}
			}

			break;

		case 'support':
				// ! Support
			?>

<h3>Hosting Requirements</h3>
<UL>
<LI><a href="https://videosharevod.com/hosting/">Hosting Features Required</a> Video hosting specific feature required.
<LI><a href="http://videowhisper.com/?p=Video-Hosting-Business">Business Video Hosting</a> High volume hosting options.</LI>
</UL>

<h3>Solution Documentation</h3>
<UL>
<LI><a href="https://videosharevod.com/features/quick-start-tutorial/">VideoShareVOD Setup Tutorial</a> Tutorial to setup the Video Share VOD plugin.</LI>
<LI><a href="admin.php?page=video-share-docs">Backend Documentation</a> Includes documents shortcodes, external documentation links.</LI>
<LI><a href="https://videosharevod.com">VideoShareVOD Homepage</a> Solution site: features listing, snapshots, demos, downloads, suggestions.</LI>
<LI><a href="https://wordpress.org/plugins/video-share-vod/">WordPress Plugin</a> Plugin page on WordPress repository.</LI>
</UL>

<h3>Recommended Plugins</h3>
Here are some plugins that work in combination with VideoShareVOD:
<UL>
<LI><a href="https://wordpress.org/plugins/video-posts-webcam-recorder/">Webcam Video Recorder</a> Site users can record videos from webcam. Can also be used to setup reaction recording: record webcam while playing an Youtube video.</LI>
<LI><a href="https://broadcastlivevideo.com">Broadcast Live Video</a> Broadcast live video channels from webcam, IP cameras, desktop/mobile encoder apps. Archive these videos, import and publish on site.</LI>
<LI><a href="https://paidvideochat.com">Paid Videochat</a> Run a turnkey pay per minute videochat site where performers can archive live shows or upload videos for their fans.</LI>
<LI><a href="https://wordpress.org/plugins/paid-membership/">Paid Membership and Content</a> Sell videos (per item) from frontend, sell membership subscriptions. Based on MyCred & TeraWallet/WooWallet (WooCommerce) tokens that can be purchased with real money gateways or earned on site.</LI>
</UL>


<h3>Premium Plugins / Addons</h3>
<ul>
	<LI><a href="http://themeforest.net/popular_item/by_category?category=wordpress&ref=videowhisper">Premium Themes</a> Professional WordPress themes.</LI>
	<LI><a href="https://woocommerce.com/?aff=18336&cid=1980980">WooCommerce</a> Free shopping cart plugin, supports multiple free and premium gateways with TeraWallet/WooWallet plugin and various premium eCommerce plugins.</LI>

	<LI><a href="https://woocommerce.com/products/woocommerce-memberships/?aff=18336&cid=1980980">WooCommerce Memberships</a> Setup paid membership as products. Leveraged with Subscriptions plugin allows membership subscriptions.</LI>

	<LI><a href="https://woocommerce.com/products/woocommerce-subscriptions/?aff=18336&cid=1980980">WooCommerce Subscriptions</a> Setup subscription products, content. Leverages Membership plugin to setup membership subscriptions.</LI>

	<LI><a href="https://woocommerce.com/products/woocommerce-bookings/?aff=18336&cid=1980980">WooCommerce Bookings</a> Let your customers book reservations, appointments on their own.</LI>

	<LI><a href="https://woocommerce.com/products/follow-up-emails/?aff=18336&cid=1980980">WooCommerce Follow Up</a> Follow Up by emails and twitter automatically, drip campaigns.</LI>

	<LI><a href="https://updraftplus.com/?afref=924">Updraft Plus</a> Automated WordPress backup plugin. Free for local storage. For production sites external backups are recommended (premium).</LI>
</ul>

<h3>Contact and Feedback</h3>
<a href="https://consult.videowhisper.com/">Contact</a> with your questions, inquiries and VideoWhisper support staff will try to address these as soon as possible.
<br>Although the free solution does not include any services (as installation and troubleshooting), VideoWhisper staff can clarify requirements, features, installation steps or suggest paid services like installations, customisations, hosting you may need for your project.

<h3>Review and Discuss</h3>
You can publicly <a href="https://wordpress.org/support/plugin/video-share-vod/reviews/#new-post">review this WP plugin</a> on the official WordPress site (after <a href="https://wordpress.org/support/register.php">registering</a>). You can describe how you use it and mention your site for visibility. You can also post on the <a href="https://wordpress.org/support/plugin/video-share-vod">WP support forums</a> - these are not monitored by support so <a href="https://consult.videowhisper.com/">Open a Conversation</a> if you want to contact VideoWhisper.

				<?php
			break;

		case 'reset':
			?>
<h3><?php esc_html_e( 'Reset Options', 'video-share-vod' ); ?></h3>
This resets some options to defaults. Useful when upgrading plugin and new defaults are available for new features and for fixing broken installations.
			<?php

			$confirm = sanitize_text_field( wp_unslash( $_GET['confirm'] ?? '' ) );

			if ( $confirm == '1' ) {
				// Verify nonce for CSRF protection
				$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
				if ( ! wp_verify_nonce( $nonce, 'vw_reset_options' ) ) {
					echo '<div class="notice notice-error"><p>' . esc_html__('Security check failed! Invalid nonce.', 'video-share-vod') . '</p></div>';
					break;
				}
				echo '<h4>Resetting...</h4>';
			} else {
				echo '<p><A class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=video-share&tab=reset&confirm=1' ), 'vw_reset_options' ) ) . '">Yes, Reset These Settings!</A></p>';
			}

			$resetOptions = array( 'customCSS', 'thumbWidth', 'thumbHeight', 'containerCSS', 'convertSingleProcess', 'convertInstant', 'custom_post', 'custom_taxonomy' );

			foreach ( $resetOptions as $opt ) {
				echo '<BR> - ' . esc_html( $opt );
				if ( $confirm ) {
					$options[ $opt ] = $optionsDefault[ $opt ] ;
				}
			}

			if ( $confirm ) {
				update_option( 'VWvideoShareOptions', $options );
			}

			break;

		case 'convert':
			// ! convert options
			?>
<h3><?php esc_html_e( 'Video Conversions', 'video-share-vod' ); ?></h3>
Uploaded videos are converted to formats and bitrates that can play on most devices, including a small preview to show in listings. Video conversion also optimizes bitrate usage and may include a custom watermark logo. See current progress queue on <a href="admin.php?page=video-share-conversion">Conversions Page</a>. Conversions require <a href="https://videosharevod.com/hosting/">web hosting with FFmpeg</a> and high resources (CPU & memory). 

<h4>Server Command Execution</h4>
<select name="enable_exec" id="enable_exec">
  <option value="0" <?php echo $options['enable_exec'] ? '' : 'selected'; ?>>Disabled</option>
  <option value="1" <?php echo $options['enable_exec'] ? 'selected' : ''; ?>>Enabled</option>
</select>
<BR>By default, all features that require executing server commands are disabled, for security reasons. Enable only after making sure your server is configured to safely execute server commands like FFmpeg. If you have own server, isolation is recommended with <a href="https://docs.cloudlinux.com/cloudlinux_os_components/#cagefs">CageFS</a> or similar tools.

	<?php
		
		if ( $options['enable_exec'] )
		{
			$fexec = 0;

			echo '<BR>exec: ';
			if ( function_exists( 'exec' ) ) {
				echo 'function is enabled';

				if ( exec( 'echo EXEC' ) == 'EXEC' ) {
					echo ' and works';
					$fexec = 1;
				} else {
					echo ' <b>but does not work</b>';
				}
			} else {
				echo '<b>function is not enabled</b><BR>PHP function "exec" is required to run FFmpeg. Current hosting settings are not compatible with this functionality.';
			}

			if ( $fexec ) {

				echo '<BR>FFMPEG: ';
				$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -version';
				exec( escapeshellcmd( $cmd ), $output, $returnvalue );
				if ( $returnvalue == 127 ) {
					echo '<b>Warning: not detected: ' . esc_html( $cmd ) . '</b>'; } else {
							echo 'detected';
							echo '<BR>' . esc_html( $output[0] );
							echo '<BR>' . esc_html( $output[1] );
					}
			}
		} else echo '<H5>Running FFmpeg requires enabling Server Command Execution setting.</H5>';		
?>

<h4>Conversion Watermark</h4>
<input name="convertWatermark" type="text" id="convertWatermark" size="100" maxlength="256" value="<?php echo esc_attr( $options['convertWatermark'] ); ?>"/>
<BR>Add a floating watermark image over video (encoded in video when converting). Involves extra processing resources (CPU & memory) for conversions. Specify absolute path to image file on server (transparent PNG recommended), not web URL. Leave blank to disable.
<br> If you can apply watermark before uploading, that is a better option better as advanced quality/options can be achieved with desktop tools. Also less resources are taken away from web hosting account for processing.
<br> Warning: Leave blank to disable and reduce processing resource requirements. Conversions may fail when high processing (cpu threads & memory) is required, as for applying watermark and/or high bitrate. 
<br>
			<?php
				echo 'Ex:' . esc_html( plugin_dir_path( __FILE__ ) . 'logo.png' );

			if ( $options['convertWatermark'] ) {
				if ( file_exists( $options['convertWatermark'] ) ) {
					echo '<br>File found: ' . esc_html( $options['convertWatermark'] );
				} else {
					echo '<br>NOT Found: ' . esc_html( $options['convertWatermark'] );
				}
			}
			?>
<h4>Conversion Watermark Position</h4>
<input name="convertWatermarkPosition" type="text" id="convertWatermarkPosition" size="100" maxlength="256" value="<?php echo esc_attr( $options['convertWatermarkPosition'] ); ?>"/>
<BR>Position for <a href="https://ffmpeg.org/ffmpeg-filters.html#overlay-1">overlay filter</a>. In example, 4px from top right corner: main_w-overlay_w-4:4


<h4><?php esc_html_e( 'Allow Original Video Playback', 'video-share-vod' ); ?></h4>
<select name="originalBackup" id="originalBackup">
  <option value="2" <?php echo ( $options['originalBackup'] == '2' ) ? 'selected' : ''; ?>>Preferred</option>
  <option value="1" <?php echo ( $options['originalBackup'] == '1' ) ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo ( $options['originalBackup'] == '0' || ! $options['originalBackup'] ) ? 'selected' : ''; ?>>No</option>
</select>
<BR>Allow using the original video file for playback if it's in an HTML5-compatible format (mp4, m4v, webm, ogv).
<BR>WebM plays in current Chrome, Firefox, and Edge. Safari supports WebM on macOS from Safari 14.1 and fully on iPhone/iPad from iOS/iPadOS 17.4; compatibility still depends on the codecs in the file. Keep an H.264/AAC MP4 conversion for the broadest fallback.
<BR><b>Yes</b>: Uses original as fallback when no suitable conversion is available. High conversion is preferred when present.
<BR><b>Preferred</b>: Always uses original video for playback, even when a high conversion is available.
<BR><b>No</b>: Only converted versions are used for playback.
<BR>Viewer will see original video (without watermark). Particularly useful when Convert to High HTML5 Format is set to No.

<h4><?php esc_html_e( 'Convert to High HTML5 Format', 'video-share-vod' ); ?></h4>
<select name="convertHigh" id="convertHigh">
  <option value="3" <?php echo ( $options['convertHigh'] == '3' ) ? 'selected' : ''; ?>>Always</option>
  <option value="2" <?php echo ( $options['convertHigh'] == '2' ) ? 'selected' : ''; ?>>Auto & Bitrate</option>
  <option value="1" <?php echo ( $options['convertHigh'] == '1' ) ? 'selected' : ''; ?>>Auto</option>
  <option value="0" <?php echo $options['convertHigh'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Convert video to high quality mp4 (h264,aac). This is required on most setups.
<BR><b>Auto</b> converts only if source is not mp4 and copies h264/aac tracks if available.
<BR><b>Auto & Bitrate</b>  converts if source is not mp4 and/or bitrate is higher that <a href="http://www.videochat-scripts.com/recommended-h264-video-bitrate-based-on-resolution/">recommended</a> (which could cause interruptions, buffering for users and high server bandwidth usage without major quality benefits).
<BR><b>Always</b> will convert anyway (and apply watermark if configured).
<BR><b>No</b>: Disables high conversion. If Allow Original Video Playback is enabled, original video will be used directly for playback when already in HTML5-compatible format (mp4, m4v, webm, ogv).

<h4>High HD Bitrate</h4>
<input name="bitrateHD" type="text" id="bitrateHD" size="12" maxlength="20" value="<?php echo esc_attr( $options['bitrateHD'] ); ?>"/>
<BR>Bitrate for 1920x1080 resolution. For other resolutions bitrate is adjusted proportional to number of pixels. Default: <?php echo esc_attr( $optionsDefault['bitrateHD'] ); ?>


<h4>High Video Codec</h4>
<input name="codecVideoHigh" type="text" id="codecVideoHigh" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecVideoHigh'] ); ?>"/>
<BR>Bitrate is calculated depending on resolution (do not include in encoding parameters).
<BR>Ex: -c:v libx264 -profile:v main -level 3.1


<h4>High Audio Codec</h4>
<input name="codecAudioHigh" type="text" id="codecAudioHigh" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioHigh'] ); ?>"/>
<BR>Ex.(latest FFMPEG with libfdk_aac): -c:a libfdk_aac -b:a 128k
<BR>Ex.(latest FFMPEG with native aac): -c:a aac -b:a 128k
<BR>Ex.(older FFMPEG with libfaac): -c:a libfaac -ac 2 -ar 44100 -ab 128k

<h4>Attach to Media Library (High)</h4>
<select name="attachHigh" id="attachHigh">
  <option value="1" <?php echo ( $options['attachHigh'] == '1' ) ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['attachHigh'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Adds the high quality converted video file to WordPress Media Library, making it available in posts and the media manager.

<h4><?php esc_html_e( 'Convert to Mobile HTML5 Format', 'video-share-vod' ); ?></h4>
<select name="convertMobile" id="convertMobile">
  <option value="2" <?php echo ( $options['convertMobile'] == '2' ) ? 'selected' : ''; ?>>Always</option>
  <option value="1" <?php echo ( $options['convertMobile'] == '1' ) ? 'selected' : ''; ?>>Auto</option>
  <option value="0" <?php echo $options['convertMobile'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Convert video to mobile quality mp4 (h264,aac) at 600kbps. This is optional, for supporting older devices and low connection users.
<BR>Auto converts only if source is not mp4.
<BR>When targetting latest devices "high" format can be used for all players and "mobile" format disabled. When using multi bitrate (MBR) sources, mobile variant can be used on slow connections (like mobile connection with poor signal) to permit adaptive bitrate (ABR) playback.

<h4>Mobile Video Codec</h4>
<input name="codecVideoMobile" type="text" id="codecVideoMobile" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecVideoMobile'] ); ?>"/>
<BR>Bitrate is fixed (do not include in encoding parameters). Recent mobiles support high profiles.
<BR>-c:v libx264 -profile:v main -level 3.1
<BR>-c:v libx264 -movflags +faststart -profile:v baseline -level 3.1

<h4>Mobile Audio Codec</h4>
<input name="codecAudioMobile" type="text" id="codecAudioMobile" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioMobile'] ); ?>"/>
<BR>Ex.(latest FFMPEG with libfdk_aac): -c:a libfdk_aac -b:a 64k
<BR>Ex.(latest FFMPEG with native aac): -c:a aac -b:a 64k
<BR>Ex.(older FFMPEG with libfaac): -c:a libfaac -ac 2 -ar 22050 -ab 64k



<h4><?php esc_html_e( 'Convert to Preview Format', 'video-share-vod' ); ?></h4>
<select name="convertPreview" id="convertPreview">
  <option value="1" <?php echo ( $options['convertPreview'] == '1' ) ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['convertPreview'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Generates a thumbnail resolution sized, short preview. Preview is cropped to match thumbnail aspect ratio.

<h4>Preview Input Parameters</h4>
<input name="convertPreviewInput" type="text" id="convertPreviewInput" size="100" maxlength="256" value="<?php echo esc_attr( $options['convertPreviewInput'] ); ?>"/>
<BR>Start from 5s: -ss 5

<h4>Preview Output Parameters</h4>
<input name="convertPreviewOutput" type="text" id="convertPreviewOutput" size="100" maxlength="256" value="<?php echo esc_attr( $options['convertPreviewOutput'] ); ?>"/>
<BR>Duration 10s: -t 10

<h4>Preview Video Codec</h4>
<input name="codecVideoPreview" type="text" id="codecVideoPreview" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecVideoPreview'] ); ?>"/>
<BR>Bitrate is calculated depending on resolution (do not include in encoding parameters).
<BR>Ex: -c:v libx264 -movflags +faststart -profile:v baseline -level 3.1

<h4>Preview Audio Codec</h4>
<input name="codecAudioPreview" type="text" id="codecAudioPreview" size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioPreview'] ); ?>"/>
<BR>Ex.(latest FFMPEG with libfdk_aac): -c:a libfdk_aac -b:a 64k
<BR>Ex.(older FFMPEG with libfaac): -c:a libfaac -ac 2 -ar 22050 -ab 64k


<h4>Attach to Media Library (Preview)</h4>
<select name="attachPreview" id="attachPreview">
  <option value="1" <?php echo ( $options['attachPreview'] == '1' ) ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['attachPreview'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Adds the short preview clip to WordPress Media Library.


<h4><?php esc_html_e( 'Generate HLS Segments', 'video-share-vod' ); ?></h4>
<select name="convertHLS" id="convertHLS">
  <option value="1" <?php echo ( $options['convertHLS'] == '1' ) ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['convertHLS'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Generates static .ts segments and .m3u8 playlist for HLS playback of conversions. Accessible at /mbr/hls/[video-id].m3u8
<BR>Segmentation is triggered with conversion (no conversions results in no segmentation).
<BR>Space Warning: This more than doubles necessary storage space for videos. It's a faster alternative to using a HLS server that generates segments live. Uses space but considerably improves latency and server load.
Best performance for VOD is to deliver existing videos directly through web server or pre-segmented as HLS.
Playtime segmentation through a streaming server involves higher latency and high server load (reduced viewer capacity) as video needs to be processed per viewer access (different viewers start watching at different times and need different position packets).
It's best to stream live sources through streaming server (stream is packetized once during broadcast) and videos through regular web server (that passes existing content without processing).

<!-- Advanced Options, for development
<h4><?php esc_html_e( 'Multiple Formats in Single Process', 'video-share-vod' ); ?></h4>
<select name="convertSingleProcess" id="convertSingleProcess">
  <option value="1" <?php echo $options['convertSingleProcess'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['convertSingleProcess'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Creates all required video formats (high, mobile) in a single conversion process. This can increase overall performance (source is only read once) but involves higher memory requirements. If disabled each format is created in a different process (recommended).
<br>Warning: Enabling this on shared hosting often results in conversion failure due to resource limitations.

<h4><?php esc_html_e( 'Instant Conversion', 'video-share-vod' ); ?></h4>
<select name="convertInstant" id="convertInstant">
  <option value="1" <?php echo $options['convertInstant'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['convertInstant'] ? '' : 'selected'; ?>>No</option>
</select>
<BR>Starts conversion instantly, without using a conversion queue. Not recommended as multiple conversion processes at same time could temporary freeze server and/or fail.
<br>Warning: Enabling this on shared hosting often results in conversion failure due to resource limitations.
-->

<h3><?php esc_html_e( 'Troubleshooting Conversions', 'video-share-vod' ); ?></h3>
<p>For a quick, hassle-free setup, see <a href="https://videosharevod.com/hosting/" target="_vsvhost">VideoShareVOD managed hosting plans</a> which include FFmpeg-capable servers, plugin installation, and configuration from $20/mo.


Use the information below to diagnose FFmpeg and conversion issues.
			<?php
				
			if ( $options['enable_exec'] )
			{
				
			$fexec = 0;

			echo '<BR>exec: ';
			if ( function_exists( 'exec' ) ) {
				echo 'function is enabled';

				if ( exec( 'echo EXEC' ) == 'EXEC' ) {
					echo ' and works';
					$fexec = 1;
				} else {
					echo ' <b>but does not work</b>';
				}
			} else {
				echo '<b>function is not enabled</b><BR>PHP function "exec" is required to run FFMPEG. Current hosting settings are not compatible with this functionality.';
			}

			if ( $fexec ) {

				echo '<BR>FFMPEG: ';
				$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -version';
				exec( escapeshellcmd( $cmd ), $output, $returnvalue );
				if ( $returnvalue == 127 ) {
					echo '<b>Warning: not detected: ' . esc_html( $cmd ) . '</b>'; } else {
							echo 'detected';
							echo '<BR>' . esc_html( $output[0] );
							echo '<BR>' . esc_html( $output[1] );
					}

					$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -codecs';
					exec( escapeshellcmd( $cmd ), $output, $returnvalue );

					// detect codecs
					if ( $output ) {
						if ( count( $output ) ) {
							echo '<br>Codec libraries:';
							foreach ( array( 'h264', 'vp6', 'vp8', 'vp9', 'speex', 'nellymoser', 'opus', 'h263', 'mpeg', 'mp3', 'fdk_aac', 'faac' ) as $cod ) {
								$det  = 0;
								$outd = '';
								echo '<BR>' . esc_html( "$cod : " );
								foreach ( $output as $outp ) {
									if ( strstr( $outp, $cod ) ) {
										$det  = 1;
										$outd = $outp;
									}
								};
								if ( $det ) {
									echo esc_html( "detected ($outd)" );
								} else {
									echo esc_html( "missing: configure and install FFMPEG with lib$cod if you don't have another library for that codec and need it for input or output" );
								}
							}
						}
					}
					?>
<BR>You need only 1 AAC codec. Depending on <a href="https://trac.ffmpeg.org/wiki/Encode/AAC#libfaac">AAC library available on your system</a> you may need to update transcoding parameters. Latest FFMPEG also includes a native encoder (aac).

				<?php
			}
		} else echo '<H5>Running FFmpeg requires enabling Server Command Execution setting.</H5>';
			?>
<h4>CloudLinux Shared Hosting Requirements</h4>
CPU Speed: FFMPEG will be called with "-threads 1" to use just 1 thread (meaning 100% of 1 cpu core). That means on cloud limited environments account will need at least 100% CPU speed (to use at least 1 full core) to run conversions.
<BR>Memory: Depending on settings, conversions can fail with "x264 [error]: malloc" error if memory limit does not permit doing conversion. While "mobile" conversion can usually be done with 512Mb memory limit, for "high" quality settings (HD) 768Mb or more would be needed.

<h4>System Process Limitations</h4>
User limits can prevent conversions. Setting cpu limit to 7200 to prevent early termination:<br>
			<?php
			if ( $fexec ) {
				$cmd    = 'ulimit -t 7200; ulimit -a';
				$output = '';
				exec( escapeshellcmd( $cmd ), $output, $returnvalue );
				foreach ( $output as $outp ) {
					echo esc_html( $outp ) . '<br>';
				}
			} else {
				echo 'Not functional without exec.';
			}

			break;

		case 'tvshows':
			// ! tvshows options
			?>
<h3><?php esc_html_e( 'TV Shows', 'video-share-vod' ); ?></h3>

<h4><?php esc_html_e( 'Enable TV Shows Post Type', 'video-share-vod' ); ?></h4>
Allows setting up TV Shows as custom post types. Plugin will automatically generate playlists for all TV shows so videos can be assigned to TV shows.
<br><select name="tvshows" id="tvshows">
  <option value="1" <?php echo $options['tvshows'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['tvshows'] ? '' : 'selected'; ?>>No</option>
</select>

<h4><?php esc_html_e( 'TV Shows Slug', 'video-share-vod' ); ?></h4>
<input name="tvshows_slug" type="text" id="tvshows_slug" size="16" maxlength="32" value="<?php echo esc_attr( $options['tvshows_slug'] ); ?>"/>
			<?php
			break;
				// ! server options
		case 'server':
			?>
<h3><?php esc_html_e( 'Server Configuration', 'video-share-vod' ); ?></h3>
For best experience with implementing all plugin features and site performance, take a look at these <a href="https://videosharevod.com/hosting/">premium video streaming hosting plans and servers</a> we recommend. Installation and configuration is included with these plans.


<h4><?php esc_html_e( 'Uploads Path', 'video-share-vod' ); ?></h4>
			<?php
			if ( $options['uploadsPath'] == $optionsDefault['uploadsPath'] ) {
				if ( file_exists( ABSPATH . 'streams' ) ) {
						$options['uploadsPath'] = ABSPATH . 'streams/_video-share-vod';
						echo 'Save to apply! Suggested: ' . esc_html( $options['uploadsPath'] ) . '<br>';
				}
			}
			?>
<p><?php esc_html_e( 'Path where video files will be stored. Make sure you use a location outside plugin folder to avoid losing files on updates and plugin uninstallation.', 'video-share-vod' ); ?></p>
<input name="uploadsPath" type="text" id="uploadsPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['uploadsPath'] ); ?>"/>
<br>Ex: /home/-your-account-/public_html/wp-content/uploads/vw_videoshare
<br>Ex: /home/-your-account-/public_html/streams/_vsv - with RTMP VOD in streams folder
<br>Ex: C:/Inetpub/vhosts/-your-account-/httpdocs/streams/_vsv - on Windows
<br>If you need to setup RTMP delivery, this needs to be inside the streams folder configured for VOD delivery with RTMP server/application.
<br>If you ever decide to change this, previous files must remain in old location.

			<?php
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				echo '<br><b>Warning: Folder does not exist. If this warning persists after first access check path permissions:</b> ' . esc_html( $options['uploadsPath'] );
			}
			if ( ! strstr( $options['uploadsPath'], get_home_path() ) ) {
				echo '<br><b>Warning: Uploaded files may not be accessible by web (path is not within WP installation path).</b>';
			}

				echo '<br>WordPress Path: ' . esc_html( get_home_path() );
				echo '<br>WordPress URL: ' . esc_url( get_site_url() );
			?>
<br>wp_upload_dir()['basedir'] : 
			<?php
			$wud = wp_upload_dir();
			echo esc_html( $wud['basedir'] );
			?>
<?php $document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : ''; ?>
<br>$_SERVER['DOCUMENT_ROOT'] : <?php echo esc_html( $document_root ); ?>


<h4>Server Command Execution</h4>
<select name="enable_exec" id="enable_exec">
  <option value="0" <?php echo $options['enable_exec'] ? '' : 'selected'; ?>>Disabled</option>
  <option value="1" <?php echo $options['enable_exec'] ? 'selected' : ''; ?>>Enabled</option>
</select>
<BR>By default, all features that require executing server commands are disabled, for security reasons. Enable only after making sure your server is configured to safely execute server commands like FFmpeg. If you have own server, isolation is recommended with <a href="https://docs.cloudlinux.com/cloudlinux_os_components/#cagefs">CageFS</a> or similar tools.

					<?php

					if ( $options['enable_exec'] ) {
						?>

<h4><?php esc_html_e( 'FFMPEG Path', 'video-share-vod' ); ?></h4>
						<?php
							$cmd    = 'which ffmpeg';
							$output = '';
						if ( function_exists( 'exec' ) ) {
							exec( escapeshellcmd( $cmd ), $output, $returnvalue );
						} else {
							$ffmpegPath = '';
						}

							$ffmpegPath = implode( $output );

						if ( $options['ffmpegConfiguration'] ) {
							if ( $ffmpegPath ) {
								if ( $ffmpegPath[0] == '/' ) {
																$options['ffmpegPath'] = $ffmpegPath;
								}
							}
						}

						?>
<p><?php esc_html_e( 'Absolute server path to the FFmpeg binary. FFmpeg is required for snapshot extraction, video metadata detection, and format conversion.', 'video-share-vod' ); ?>
<br>For a quick, hassle-free setup, see <a href="https://videosharevod.com/hosting/" target="_vsvhost">VideoShareVOD managed hosting plans</a> which include FFmpeg-capable servers, plugin installation, and configuration from $20/mo.
<input name="ffmpegPath" type="text" id="ffmpegPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['ffmpegPath'] ); ?>"/>
						<?php

							$fexec = 0;

							echo '<BR>exec: ';
						if ( function_exists( 'exec' ) ) {
							echo 'function is enabled';

							if ( exec( 'echo EXEC' ) == 'EXEC' ) {
								echo ' and works';
								$fexec = 1;
							} else {
								echo ' <b>but does not work</b>';
							}
						} else {
							echo '<b>function is not enabled</b><BR>PHP function "exec" is required to run FFMPEG. Current hosting settings are not compatible with this functionality.';
						}

						if ( $fexec ) {

							echo '<BR>FFMPEG: ';

							echo '<br>exec("which ffmpeg"): ';
							echo esc_html( $ffmpegPath );

							if ( file_exists( $options['ffmpegPath'] ) ) {
								echo '<br>File exists: ' . esc_html( $options['ffmpegPath'] );
							} else {
								echo '<br>File does not exist: ' . esc_html( $options['ffmpegPath'] );
							}

							$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -version';
							exec( escapeshellcmd( $cmd ), $output, $returnvalue );
							if ( $returnvalue == 127 ) {
								echo '<b>Warning: not detected: ' . esc_html( $cmd ) . '</b>'; } else {
								echo '<br>exec ffmpeg returned: ' . esc_html( $returnvalue );
								echo '<BR>' . esc_html( $output[0] );
								echo '<BR>' . esc_html( $output[1] );
								}

								$cmd = sanitize_text_field( $options['ffmpegPath'] ) . ' -codecs';
								exec( escapeshellcmd( $cmd ), $output, $returnvalue );

								// detect codecs
								$hlsAudioCodec = 'aac'; // hlsAudioCodec

								if ( $output ) {
									if ( count( $output ) ) {
											echo '<br>Codec libraries:';
										foreach ( array( 'h264', 'vp6', 'vp8', 'vp9', 'speex', 'nellymoser', 'opus', 'h263', 'mpeg', 'mp3', 'aacplus', 'vo_aacenc', 'faac', 'fdk_aac' ) as $cod ) {
											$det  = 0;
											$outd = '';
											echo '<BR>' . esc_html( "$cod : " );
											foreach ( $output as $outp ) {
												if ( strstr( $outp, $cod ) ) {
																$det  = 1;
																$outd = $outp;
												}
											};

											if ( $det ) {
												echo 'detected (' . esc_html( $outd ) . ')';
											} elseif ( in_array( $cod, array( 'aacplus', 'vo_aacenc', 'faac', 'fdk_aac' ) ) ) {
												echo 'lib' . esc_html( $cod ) . ' is missing but other aac codec may be available';
											} else {
												echo '<b>missing: configure and install FFMPEG with lib' . esc_html( $cod ) . " if you don't have another library for that codec</b>";
											}

											if ( $det && in_array( $cod, array( 'aacplus', 'vo_aacenc', 'faac', 'fdk_aac' ) ) ) {
												$hlsAudioCodec = 'lib' . $cod;
											}
										}
									}
								}
								?>
					<BR>You need at least 1 AAC codec. Depending on <a href="https://trac.ffmpeg.org/wiki/Encode/AAC#libfaac">AAC library available on your system</a> you may need to update transcoding parameters. Latest FFMPEG also includes a native encoder (aac).
					<BR>Detected AAC: <?php echo esc_html( $hlsAudioCodec ); ?>.
							<?php
						}
						?>

<h4>FFMPEG Codec Configuration</h4>
<select name="ffmpegConfiguration" id="ffmpegConfiguration">
  <option value="0" <?php echo $options['ffmpegConfiguration'] ? '' : 'selected'; ?>>Manual</option>
  <option value="1" <?php echo $options['ffmpegConfiguration'] == 1 ? 'selected' : ''; ?>>Auto</option>
</select>
<BR>Auto will configure based on detected AAC codec libraries (recommended). Requires saving settings to apply.

						<?php
							$hlsAudioCodecReadOnly = '';

						if ( $options['ffmpegConfiguration'] ) {
							if ( ! $hlsAudioCodec ) {
								$hlsAudioCodec = 'aac';
							}

							$options['codecAudioHigh']    = " -c:a $hlsAudioCodec -b:a 128k ";
							$options['codecAudioMobile']  = " -c:a $hlsAudioCodec -b:a 64k ";
							$options['codecAudioPreview'] = " -c:a $hlsAudioCodec -b:a 64k ";

							$hlsAudioCodecReadOnly = 'readonly';
						}
						?>

<h4>High Audio Codec</h4>
<input name="codecAudioHigh" type="text" id="codecAudioHigh" <?php echo esc_attr( $hlsAudioCodecReadOnly ); ?> size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioHigh'] ); ?>"/>


<h4>Mobile Audio Codec</h4>
<input name="codecAudioMobile" type="text" id="codecAudioMobile" <?php echo esc_attr( $hlsAudioCodecReadOnly ); ?> size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioMobile'] ); ?>"/>


<h4>Preview Audio Codec</h4>
<input name="codecAudioPreview" type="text" id="codecAudioPreview" <?php echo esc_attr( $hlsAudioCodecReadOnly ); ?> size="100" maxlength="256" value="<?php echo esc_attr( $options['codecAudioPreview'] ); ?>"/>


<h4><?php esc_html_e( 'FFMPEG Process Control', 'video-share-vod' ); ?></h4>
						<?php
							echo 'Detection: exec("which cpulimit"): ';
							$cmd    = 'which cpulimit';
							$output = '';
							exec( escapeshellcmd( $cmd ), $output, $returnvalue );
							$cpulimitPath = implode( $output );
							echo esc_html( $cpulimitPath );

						if ( $options['ffmpegConfiguration'] ) {
							$options['ffmpegControl'] = 'nice';
							if ( $cpulimitPath ) {
								if ( $cpulimitPath[0] == '/' ) {
									$options['ffmpegControl'] = $cpulimitPath . ' -z --limit 75';
								}
							}
						}
						?>
<p><?php esc_html_e( 'Process control command, to make sure ffmpeg does not slow down site or cause failures due to hosting limits', 'video-share-vod' ); ?>
<br><input name="ffmpegControl" type="text" id="ffmpegControl" <?php echo esc_attr( $hlsAudioCodecReadOnly ); ?> size="100" maxlength="256" value="<?php echo esc_attr( $options['ffmpegControl'] ); ?>"/>
<br>When using cpulimit, configure processing power as percent of available cores. If plan resources allow 100% cpu (1 core), a 75 limit will leave only 25% for web requests during conversions.
<br>Ex:
<br>nice
<br>/usr/bin/nice
<br>/usr/bin/cpulimit -z --limit 75

<?php
} else echo '<H5>Running FFmpeg requires enabling Server Command Execution setting.</H5>'; // if  ($options['enable_exec'])

	?>

<?php self::server_import_folder_setup( $options, self::readable_import_directory( $options['importPath'] ) ); ?>
<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=video-share-import' ) ); ?>"><?php esc_html_e( 'Open the server import screen', 'video-share-vod' ); ?></a></p>

<?php self::server_import_retention_fields( $options ); ?>

<h4>Add Original to Media Library</h4>
<select name="originalLibrary" id="originalLibrary">
  <option value="1" <?php echo $options['originalLibrary'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['originalLibrary'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Requires keeping originals (do not remove or clean) to prevent orphaned entries. Conversions can also be added to Media Library if enabled from Conversion settings.


<h4>RTMP Address</h4>
<p>Optional: Only needed for RTMP playback via native mobile/desktop apps (browsers no longer support RTMP). Recommended hosting: <a href="https://webrtchost.com/hosting-plans/" target="_blank">Wowza RTMP Hosting</a>.
<br>RTMP application address for playback.</p>
<input name="rtmpServer" type="text" id="rtmpServer" size="100" maxlength="256" value="<?php echo esc_attr( $options['rtmpServer'] ); ?>"/>
<br>Ex: rtmp://your-site.com/videowhisper-x2
<br>Do not use a rtmp address that requires some form of authentication or verification done by another web script as player will not be able to connect.
<br>Avoid using a shared rtmp address. Setup a special rtmp application for playback of videos. For Wowza configure &lt;StreamType&gt;file&lt;/StreamType&gt;.

<h4>RTMP Streams Path</h4>
						<?php
						if ( $options['streamsPath'] == $optionsDefault['streamsPath'] ) {
							if ( file_exists( ABSPATH . 'streams' ) ) {
								$options['streamsPath'] = ABSPATH . 'streams/';
								echo 'Save to apply! Detected: ' . esc_html( $options['streamsPath'] ) . '<br>';
							}
						}
						?>

<p>Optional: Required only for RTMP playback.
<br>Path where rtmp server is configured to stream videos from. Uploads path must be a subfolder of this path to allow rtmp access to videos. </p>
<input name="streamsPath" type="text" id="streamsPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['streamsPath'] ); ?>"/>
<br>This must be a substring of, or same as Uploads Path.
<br>Ex: /home/your-account/public_html/streams
						<?php
						if ( ! strstr( $options['uploadsPath'], $options['streamsPath'] ) ) {
							echo '<br><b class="error">Current value seems wrong!</b>';
						} else {
							echo '<br>Current value seems fine.';
						}
						?>

<h4>Path to Video Archive</h4>
						<?php
						if ( $options['vwls_archive_path'] == $optionsDefault['vwls_archive_path'] ) {
							if ( file_exists( ABSPATH . 'streams' ) ) {
								$options['vwls_archive_path'] = ABSPATH . 'streams/';
								echo 'Save to apply! Detected: ' . esc_html( $options['vwls_archive_path'] ) . '<br>';
							}
						}
						?>

<input name="vwls_archive_path" type="text" id="vwls_archive_path" size="100" maxlength="256" value="<?php echo esc_attr( $options['vwls_archive_path'] ); ?>"/>
<br>Ex: /home/your-account/public_html/streams/


<h4>HLS URL</h4>
<p>Optional: Only needed for live-segmented HLS via a streaming server. For VOD, pre-segmenting during conversion (see Convert tab) is recommended for better performance.
<br>HTTPS address for HTTP Live Streaming (HLS) delivery.</p>
<input name="hlsServer" type="text" id="hlsServer" size="100" maxlength="256" value="<?php echo esc_attr( $options['hlsServer'] ); ?>"/>
<br>Ex: https://your-site.com:1935/videowhisper-x2/
<br>Streaming server needs to be configured with a SSL certificate for HTTPS delivery.
<br>For Wowza disable live packetizers: &lt;LiveStreamPacketizers&gt;&lt;/LiveStreamPacketizers&gt;.
<br>Performance Warning: Best performance for VOD is to deliver existing videos directly through web server or pre-segmented as HLS.
Playtime segmentation through a streaming server involves higher latency and high server load (reduced viewer capacity) as video needs to be processed per viewer access (different viewers start watching at different times and need different position packets).
It's best to stream live sources through streaming server (stream is packetized once during broadcast) and videos through regular web server (that passes existing content without processing).
						<?php
							break;
							
						case 'ls':
							// ! ls options
							?>
<h3>Live Streams</h3>
Video Share VOD can import and manage videos generated by archiving live streams (from broadcasts and videochats). Multiple VideoWhisper video communication plugins can use this functionality for managing stream archives.

<h4>Path to Video Archive</h4>
							<?php
							if ( $options['vwls_archive_path'] == $optionsDefault['vwls_archive_path'] ) {
								if ( file_exists( ABSPATH . 'streams' ) ) {
									$options['vwls_archive_path'] = ABSPATH . 'streams/';
									echo 'Save to apply! Detected: ' . esc_html( $options['vwls_archive_path'] ) . '<br>';
								}
							}
							?>

<input name="vwls_archive_path" type="text" id="vwls_archive_path" size="100" maxlength="256" value="<?php echo esc_attr( $options['vwls_archive_path'] ); ?>"/>
<br>Ex: /home/your-account/public_html/streams/


<h3>Broadcast Live Video - Live Streaming</h3>
<p>
Find more about <a target="_blank" href="https://videosharevod.com/features/live-streaming/">VideoShareVOD Live Streaming functionality</a> and <a href="http://broadcastlivevideo.com/">Broadcast Live Video turnkey live streaming site solution</a>. <br>
VideoWhisper Live Streaming is a plugin that allows users to broadcast live video channels.
<br>Detection:
							<?php
							if ( class_exists( 'VWliveStreaming' ) ) {
								echo 'Installed.';
							} else {
								echo 'Not detected. Please install and activate <a href="https://wordpress.org/plugins/videowhisper-live-streaming-integration/">WordPress Broadcast Live Video - Live Streaming plugin</a> to use this functionality.';
							}
							?>
</p>

<h4>Import Live Streaming Playlists</h4>
Enables Live Streaming channel owners to import archived streams. Videos must be archived locally.
<br><select name="vwls_playlist" id="vwls_playlist">
  <option value="1" <?php echo $options['vwls_playlist'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['vwls_playlist'] ? '' : 'selected'; ?>>No</option>
</select>

<h4>List Channel Videos</h4>
List videos on channel page.
<br><select name="vwls_channel" id="vwls_channel">
  <option value="1" <?php echo $options['vwls_channel'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['vwls_channel'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Videos are associated to channel using a playlist with same name as channel. If channel requires payment (setup with <a href="https://wordpress.org/plugins/paid-membership/">Paid Membership & Content</a>), channel videos are only accessible if user paid for the channel.


							<?php
							break;
						case 'players':
							$options['crossdomain_xml'] = stripslashes( $options['crossdomain_xml'] );
							$options['containerCSS']    = stripslashes( $options['containerCSS'] );

							$crossdomain_url = site_url() . '/crossdomain.xml';

							?>
<h3><?php esc_html_e( 'Players', 'video-share-vod' ); ?></h3>
<?php esc_html_e( 'HTML5 playback is supported on all modern browsers and devices. Configure the player and video source per platform for best compatibility.', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'HTML5 Player', 'video-share-vod' ); ?></h4>
<select name="html5_player" id="html5_player">
  <option value="native" <?php echo $options['html5_player'] == 'native' ? 'selected' : ''; ?>><?php esc_html_e( 'Native HTML5 Tag', 'video-share-vod' ); ?></option>
  <option value="wordpress" <?php echo $options['html5_player'] == 'WordPress' ? 'selected' : ''; ?>><?php esc_html_e( 'WordPress Player (MediaElement.js)', 'video-share-vod' ); ?></option>
  <option value="video-js" <?php echo $options['html5_player'] == 'video-js' ? 'selected' : ''; ?>><?php esc_html_e( 'Video.js', 'video-share-vod' ); ?></option>
 </select>

<h3><?php esc_html_e( 'Video credits', 'video-share-vod' ); ?></h3>
<p><label for="videoLicenseDisplay"><?php esc_html_e( 'Display license and attribution', 'video-share-vod' ); ?></label>
<select name="videoLicenseDisplay" id="videoLicenseDisplay" aria-describedby="vwvs-license-display-help">
	<?php foreach ( Video_License::policies() as $policy => $label ) : ?>
		<option value="<?php echo esc_attr( $policy ); ?>" <?php selected( Video_License::policy( $options['videoLicenseDisplay'] ), $policy ); ?>><?php echo esc_html( $label ); ?></option>
	<?php endforeach; ?>
</select></p>
<p id="vwvs-license-display-help" class="description"><?php esc_html_e( 'When required shows credits only for videos marked Attribution required in the video editor. If you choose Never, provide any legally required credits elsewhere.', 'video-share-vod' ); ?></p>
<h3><?php esc_html_e( 'Short Drama series page', 'video-share-vod' ); ?></h3>
<p><label for="shortDramaPage"><?php esc_html_e( 'Catalog for readable series URLs', 'video-share-vod' ); ?></label>
<?php
echo wp_kses(
	wp_dropdown_pages( array( 'name' => 'shortDramaPage', 'selected' => (int) $options['shortDramaPage'], 'show_option_none' => __( 'Use the recipe catalog or the /series/ page', 'video-share-vod' ), 'option_none_value' => '0', 'echo' => false ) ),
	array( 'select' => array( 'name' => true, 'id' => true ), 'option' => array( 'value' => true, 'selected' => true ) )
);
?>
</p><p class="description"><?php esc_html_e( 'Use a published page with the [videowhisper_short_drama] shortcode and enable pretty permalinks. Series links use playlist slugs below this page.', 'video-share-vod' ); ?></p>
<h3><?php esc_html_e( 'Player Compatibility', 'video-share-vod' ); ?></h3>
							<?php esc_html_e( 'Setup appropriate player type and video source depending on OS and browser.', 'video-share-vod' ); ?>
<h4><?php esc_html_e( 'Default Player Type', 'video-share-vod' ); ?></h4>
<select name="player_default" id="player_default">
  <option value="html5" <?php echo $options['player_default'] == 'html5' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5', 'video-share-vod' ); ?></option>
  <option value="html5-mobile" <?php echo $options['player_default'] == 'html5-mobile' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 Mobile', 'video-share-vod' ); ?></option>
	<option value="html5-hls" <?php echo $options['player_default'] == 'html5-hls' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 HLS', 'video-share-vod' ); ?></option>
</select>
<BR><?php esc_html_e( 'HTML5 Mobile plays lower profile converted video, for mobile support, even if source video is MP4.', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Player on iOS', 'video-share-vod' ); ?></h4>
<select name="player_ios" id="player_ios">
  <option value="html5" <?php echo $options['player_ios'] == 'html5' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5', 'video-share-vod' ); ?></option>
  <option value="html5-mobile" <?php echo $options['player_ios'] == 'html5-mobile' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 Mobile', 'video-share-vod' ); ?></option>
   <option value="html5-hls" <?php echo $options['player_ios'] == 'html5-hls' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 HLS', 'video-share-vod' ); ?></option>
</select>
<br><?php esc_html_e( 'If enabled, use HTML5 mobile for lower bitrate conversion that loads faster in mobile networks.', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Player on Safari', 'video-share-vod' ); ?></h4>
<select name="player_safari" id="player_safari">
  <option value="html5" <?php echo $options['player_safari'] == 'html5' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5', 'video-share-vod' ); ?></option>
  <option value="html5-mobile" <?php echo $options['player_safari'] == 'html5-mobile' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 Mobile', 'video-share-vod' ); ?></option>
   <option value="html5-hls" <?php echo $options['player_safari'] == 'html5-hls' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 HLS', 'video-share-vod' ); ?></option>
</select>

<h4><?php esc_html_e( 'Player on Firefox for MacOS', 'video-share-vod' ); ?></h4>
<select name="player_firefox_mac" id="player_firefox_mac">
  <option value="html5" <?php echo $options['player_firefox_mac'] == 'html5' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5', 'video-share-vod' ); ?></option>
  <option value="html5-mobile" <?php echo $options['player_firefox_mac'] == 'html5-mobile' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 Mobile', 'video-share-vod' ); ?></option>
   <option value="html5-hls" <?php echo $options['player_firefox_mac'] == 'html5-hls' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 HLS', 'video-share-vod' ); ?></option>
</select>
<BR><?php esc_html_e( 'All modern versions of Firefox for macOS fully support MP4 HTML5 playback.', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Player on Android', 'video-share-vod' ); ?></h4>
<select name="player_android" id="player_android">
  <option value="html5" <?php echo $options['player_android'] == 'html5' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5', 'video-share-vod' ); ?></option>
  <option value="html5-mobile" <?php echo $options['player_android'] == 'html5-mobile' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 Mobile', 'video-share-vod' ); ?></option>

  <option value="html5-hls" <?php echo $options['player_android'] == 'html5-hls' ? 'selected' : ''; ?>><?php esc_html_e( 'HTML5 HLS', 'video-share-vod' ); ?></option>
</select>

<h4>Video Post Template Filename</h4>
<input name="postTemplate" type="text" id="postTemplate" size="20" maxlength="64" value="<?php echo esc_attr( $options['postTemplate'] ); ?>"/>
<br>Template file located in current theme folder, that should be used to render webcam post page. Ex: page.php, single.php
							<?php
							if ( $options['postTemplate'] != '+plugin' ) {
								$single_template = get_template_directory() . '/' . $options['postTemplate'];
								echo '<br>' . esc_html( $single_template ) . ' : ';
								if ( file_exists( $single_template ) ) {
									echo 'Found.';
								} else {
									echo 'Not Found! Use another theme file!';
								}
							}
							?>
<br>Set "+plugin" to use a template provided by this plugin, instead of theme templates.


<h4><?php esc_html_e( 'Video Width', 'video-share-vod' ); ?></h4>
<input name="videoWidth" type="text" id="videoWidth" size="4" maxlength="4" value="<?php echo esc_attr( $options['videoWidth'] ); ?>"/>
<br><?php esc_html_e( 'Leave blank to use video width dynamically for player (for HD videos may be bigger than screen resolution and require scrolling). Does not apply for VideoJS as that uses adaptive fluid fill.', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Player Container CSS', 'video-share-vod' ); ?></h4>
<textarea name="containerCSS" id="containerCSS" cols="64" rows="3"><?php echo esc_textarea( $options['containerCSS'] ); ?></textarea>
<br>Defaults:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['containerCSS'] ); ?></textarea>

<h4><?php esc_html_e( 'Playlist Video Width', 'video-share-vod' ); ?></h4>
<input name="playlistVideoWidth" type="text" id="playlistVideoWidth" size="4" maxlength="4" value="<?php echo esc_attr( $options['playlistVideoWidth'] ); ?>"/>

<h4><?php esc_html_e( 'Playlist List Width', 'video-share-vod' ); ?></h4>
<input name="playlistListWidth" type="text" id="playlistListWidth" size="4" maxlength="4" value="<?php echo esc_attr( $options['playlistListWidth'] ); ?>"/>

<h4>Playlist Template Filename</h4>
<input name="playlistTemplate" type="text" id="playlistTemplate" size="20" maxlength="64" value="<?php echo esc_attr( $options['playlistTemplate'] ); ?>"/>
<br>Template file located in current theme folder, that should be used to render playlist post page. Ex: page.php, single.php
							<?php
							if ( $options['postTemplate'] != '+plugin' ) {
								$single_template = get_template_directory() . '/' . $options['playlistTemplate'];
								echo '<br>' . esc_html( $single_template ) . ' : ';
								if ( file_exists( $single_template ) ) {
									echo 'Found.';
								} else {
									echo 'Not Found! Use another theme file!';
								}
							}
							?>
<br>Set "+plugin" to use a template provided by this plugin, instead of theme templates.

<h4><?php esc_html_e( 'Allow Debugging', 'video-share-vod' ); ?></h4>
<select name="allowDebug" id="allowDebug">
  <option value="1" <?php echo $options['allowDebug'] == '1' ? 'selected' : ''; ?>><?php esc_html_e( 'Yes', 'video-share-vod' ); ?></option>
  <option value="0" <?php echo $options['allowDebug'] == '0' ? 'selected' : ''; ?>><?php esc_html_e( 'No', 'video-share-vod' ); ?></option>
</select>
<br><?php esc_html_e( 'Allows forcing players at runtime using url parameters like ?player=html5-hls&player_html=video-js', 'video-share-vod' ); ?>


<h4><?php esc_html_e( 'Cross Domain Policy', 'video-share-vod' ); ?></h4>
<textarea name="crossdomain_xml" id="crossdomain_xml" cols="100" rows="4"><?php echo esc_textarea( $options['crossdomain_xml'] ); ?></textarea>
<br>This is required for Air based players and other cross-domain clients to access videos and scripts from site.
<br>After updating permalinks (<a href="options-permalink.php">Save Changes on Permalinks page</a>) this should become available as <a href="<?php echo esc_url( $crossdomain_url ); ?>"><?php echo esc_url( $crossdomain_url ); ?></a>.
<br>This works if file doesn't already exist. You can also create the file for faster serving.
<br>Defaults:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['crossdomain_xml'] ); ?></textarea>

<h4><?php esc_html_e( 'Allow Embedding in External IFRAMEs', 'video-share-vod' ); ?> (X-Frame-Options)</h4>
<select name="disableXOrigin" id="disableXOrigin">
  <option value="1" <?php echo $options['disableXOrigin'] == '1' ? 'selected' : ''; ?>><?php esc_html_e( 'Yes', 'video-share-vod' ); ?></option>
  <option value="0" <?php echo $options['disableXOrigin'] == '0' ? 'selected' : ''; ?>><?php esc_html_e( 'No', 'video-share-vod' ); ?></option>
</select>
<br>Disable X-Frame-Options: SAMEORIGIN security feature from /wp_admin (send_frame_options_header), to allow embeds from external IFRAMEs.

<h4><?php esc_html_e( 'Restrict X-Frame Disable to Referral', 'video-share-vod' ); ?></h4>
<input name="disableXOriginRef" type="text" id="disableXOriginRef" size="100" maxlength="256" value="<?php echo esc_attr( $options['disableXOriginRef'] ); ?>"/>
<br>Disable 'send_frame_options_header' only for referrals that start with this string. Highly recommended when you just need to embed on one site you know. Ex: https://subdomain.embeddingsite.com

							<?php
							break;

						case 'listings':
							// ! display options

							$options['customCSS']       = htmlentities( stripslashes( $options['customCSS'] ) );
							$options['custom_post']     = preg_replace( '/[^\da-z]/i', '', strtolower( $options['custom_post'] ) );
							$options['custom_taxonomy'] = preg_replace( '/[^\da-z]/i', '', strtolower( $options['custom_taxonomy'] ) );

							?>
<h3><?php esc_html_e( 'Listings', 'video-share-vod' ); ?></h3>
<h4><?php esc_html_e( 'Default listing layout', 'video-share-vod' ); ?></h4>
<select name="catalogLayout"><?php foreach ( self::listing_layouts() as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $options['catalogLayout'] ?? 'legacy', $key, false ) . '>' . esc_html( $label ) . '</option>'; } ?></select>
<?php foreach ( array( 'showLayoutSelector' => __( 'Frontend layout selector', 'video-share-vod' ), 'listingStars' => __( 'Star ratings in listings', 'video-share-vod' ), 'listingLikes' => __( 'Likes in listings', 'video-share-vod' ) ) as $key => $label ) : ?>
<p><label><?php echo esc_html( $label ); ?> <select name="<?php echo esc_attr( $key ); ?>"><option value="1" <?php selected( $options[ $key ] ?? 1, 1 ); ?>><?php esc_html_e( 'Enabled', 'video-share-vod' ); ?></option><option value="0" <?php selected( $options[ $key ] ?? 1, 0 ); ?>><?php esc_html_e( 'Disabled', 'video-share-vod' ); ?></option></select></label></p>
<?php endforeach; ?>
<p><?php esc_html_e( 'Disable the selector for a fixed presentation. Justified rows preserve portrait and landscape aspect ratios. Star ratings and likes require Rate Star Review integration; its voting rules still apply.', 'video-share-vod' ); ?></p>


<h4>Theme Mode (Dark/Light/Auto)</h4> 
<select name="themeMode" id="themeMode">
  <option value="" <?php echo $options['themeMode'] ? '' : 'selected'; ?>>None</option>
  <option value="light" <?php echo $options['themeMode'] == 'light' ? 'selected' : ''; ?>>Light Mode</option>
  <option value="dark" <?php echo $options['themeMode'] == 'dark' ? 'selected' : ''; ?>>Dark Mode</option>
  <option value="auto" <?php echo $options['themeMode'] == 'auto' ? 'selected' : ''; ?>>Auto Mode</option>
</select>
<br>This will use JS to apply ".inverted" class to Fomantic ".ui" elements mainly on AJAX listings. When using the <a href="https://fanspaysite.com/theme">FansPaysSite theme</a> this will be discarded and the dynamic theme mode will be used.

<h4>Interface Class(es)</h4>
<input name="interfaceClass" type="text" id="interfaceClass" size="30" maxlength="128" value="<?php echo esc_attr( $options['interfaceClass'] ); ?>"/>
<br>Extra class to apply to interface (using Semantic UI). Use inverted when theme uses a static dark mode (a dark background with white text) or for contrast. Ex: inverted
<br>Some common Semantic UI classes: inverted = dark mode or contrast, basic = no formatting, secondary/tertiary = greys, red/orange/yellow/olive/green/teal/blue/violet/purple/pink/brown/grey/black = colors . Multiple classes can be combined, divided by space. Ex: inverted, basic pink, secondary green, secondary

<h4>Listings Menu</h4>
<select name="listingsMenu" id="listingsMenu">
  <option value="1" <?php echo $options['listingsMenu'] == '1' ? 'selected' : ''; ?>>Sidebar Menu</option>
  <option value="0" <?php echo $options['listingsMenu'] == '0' ? 'selected' : ''; ?>>Inline Dropdowns</option>
</select>
<br>Display video filter options (categories, sort order) as a sidebar menu alongside the listings, instead of inline dropdowns.

<h4><?php esc_html_e( 'Fomantic UI CSS/JS from CDN (jsDelivr)', 'video-share-vod' ); ?></h4>
<select name="fomantic_cdn" id="fomantic_cdn">
  <option value="0" <?php echo $options['fomantic_cdn'] ? '' : 'selected'; ?>><?php esc_html_e( 'Local (default)', 'video-share-vod' ); ?></option>
  <option value="1" <?php echo $options['fomantic_cdn'] ? 'selected' : ''; ?>><?php esc_html_e( 'CDN - jsDelivr (opt-in)', 'video-share-vod' ); ?></option>
</select>
<br><?php esc_html_e( 'Opt-in: load Fomantic UI 2.9.4 CSS/JS from jsDelivr CDN instead of locally bundled files. Faster initial load when CDN assets are already cached in visitor browsers from other sites. When enqueueUI() is called with a component list, only those components are fetched from CDN for further optimization. If another active plugin or theme has already enqueued the full Fomantic UI bundle, that takes precedence. Enable only if external CDN dependency is acceptable for your setup.', 'video-share-vod' ); ?>


<h4><a target="_plugin" href="https://wordpress.org/plugins/rate-star-review/">Rate Star Review</a> - Enable Star Reviews</h4>
							<?php
							if ( is_plugin_active( 'rate-star-review/rate-star-review.php' ) ) {
								echo 'Detected:  <a href="admin.php?page=rate-star-review">Configure</a>';
							} else {
								echo 'Not detected. Please install and activate Rate Star Review by VideoWhisper.com from <a href="plugin-install.php?s=videowhisper+rate+star+review&tab=search&type=term">Plugins > Add New</a>!';
							}
							?>
<BR><select name="rateStarReview" id="rateStarReview">
  <option value="0" <?php echo $options['rateStarReview'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['rateStarReview'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>Enables Rate Star Review integration. Shows star ratings on listings and review form, reviews on item pages.


<h4>Setup Pages</h4>
<select name="disableSetupPages" id="disableSetupPages">
  <option value="0" <?php echo $options['disableSetupPages'] ? '' : 'selected'; ?>>Enabled (auto-create)</option>
  <option value="1" <?php echo $options['disableSetupPages'] ? 'selected' : ''; ?>>Disabled (manual setup)</option>
</select>
<br>When enabled, automatically creates pages with plugin shortcodes and a VideoWhisper navigation menu for themes. Recreates deleted pages on next save. Also shows quick-access links in the top bar user menu.

<h4>Video Post Name</h4>
<input name="custom_post" type="text" id="custom_post" size="16" maxlength="32" value="<?php echo esc_attr( $options['custom_post'] ); ?>"/>
<br>Custom post name for videos (only alphanumeric, lower case). Will be used for video urls. Ex: video, clip, videosharevod
<br><a href="options-permalink.php">Save permalinks</a> to activate new url scheme.
<br>Warning: Changing post type name at runtime will hide previously added items. Previous posts will only show when their post type name is restored.

<h4>Video Post Taxonomy Name</h4>
<input name="custom_taxonomy" type="text" id="custom_taxonomy" size="12" maxlength="32" value="<?php echo esc_attr( $options['custom_taxonomy'] ); ?>"/>
<br>Special taxonomy for organising videos. Ex: playlist

<h4><?php esc_html_e( 'Default Order By', 'video-share-vod' ); ?></h4>
<select name="order_by" id="order_by">
  <option value="post_date" <?php echo $options['order_by'] == 'post_date' ? 'selected' : ''; ?>>Date</option>
  <option value="video-views" <?php echo $options['order_by'] == 'video-views' ? 'selected' : ''; ?>>Views</option>
  <option value="video-lastview" <?php echo $options['order_by'] == 'video-lastview' ? 'selected' : ''; ?>>Recently Viewed</option>
							<?php
							if ( $options['rateStarReview'] ) {
								echo '<option value="rateStarReview_rating"' . ( $options['order_by'] == 'rateStarReview_rating' ? ' selected' : '' ) . '>' . esc_html__( 'Rating', 'video-share-vod' ) . '</option>';
								echo '<option value="rateStarReview_ratingNumber"' . ( $options['order_by'] == 'rateStarReview_ratingNumber' ? ' selected' : '' ) . '>' . esc_html__( 'Most Rated', 'video-share-vod' ) . '</option>';
								echo '<option value="rateStarReview_ratingPoints"' . ( $options['order_by'] == 'rateStarReview_ratingPoints' ? ' selected' : '' ) . '>' . esc_html__( 'Rate Popularity', 'video-share-vod' ) . '</option>';
							}
							?>
  <option value="rand" <?php echo $options['order_by'] == 'rand' ? 'selected' : ''; ?>>Random</option>
</select>

<h4><?php esc_html_e( 'Default Videos Per Page', 'video-share-vod' ); ?></h4>
<input name="perPage" type="text" id="perPage" size="3" maxlength="3" value="<?php echo esc_attr( $options['perPage'] ); ?>"/>

<h4><?php esc_html_e( 'Default Videos Per Row', 'video-share-vod' ); ?></h4>
<input name="perRow" type="text" id="perRow" size="3" maxlength="3" value="<?php echo esc_attr( $options['perRow'] ); ?>"/>
<br>Leave 0 to show as many as container space permits.

<h4><?php esc_html_e( 'Thumbnail Width', 'video-share-vod' ); ?></h4>
<input name="thumbWidth" type="text" id="thumbWidth" size="4" maxlength="4" value="<?php echo esc_attr( $options['thumbWidth'] ); ?>"/>px
<BR>Thumbnail width in pixels.

<h4><?php esc_html_e( 'Thumbnail Height', 'video-share-vod' ); ?></h4>
<input name="thumbHeight" type="text" id="thumbHeight" size="4" maxlength="4" value="<?php echo esc_attr( $options['thumbHeight'] ); ?>"/>px
<BR>Thumbnail height in pixels.

<h4><?php esc_html_e( 'Custom CSS', 'video-share-vod' ); ?></h4>
<textarea name="customCSS" id="customCSS" cols="64" rows="5"><?php echo esc_textarea( $options['customCSS'] ); ?></textarea>
<BR><?php esc_html_e( 'Styling used in elements added by this plugin. Must include CSS container &lt;style type=&quot;text/css&quot;&gt; &lt;/style&gt; .', 'video-share-vod' ); ?>
If a plugin update alters listings, just reset CSS to current defaults:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['customCSS'] ); ?></textarea>

<h4><?php esc_html_e( 'Show "Powered by VideoWhisper" Credit', 'video-share-vod' ); ?></h4>
<select name="videowhisper" id="videowhisper">
  <option value="0" <?php echo $options['videowhisper'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['videowhisper'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>
							<?php
							esc_html_e(
								'Show a mention that videos were posted with VideoWhisper plugin.
',
								'video-share-vod'
							);
							?>
							<?php
							break;

						case 'share':
							// ! share options
							$current_user = wp_get_current_user();

							?>
<h3><?php esc_html_e( 'Video Sharing', 'video-share-vod' ); ?></h3>

<h4>Username</h4>
<select name="userName" id="userName">
  <option value="display_name" <?php echo $options['userName'] == 'display_name' ? 'selected' : ''; ?>>Display Name (<?php echo esc_html( $current_user->display_name ); ?>)</option>
  <option value="user_login" <?php echo $options['userName'] == 'user_login' ? 'selected' : ''; ?>>Login (<?php echo esc_html( $current_user->user_login ); ?>)</option>
  <option value="user_nicename" <?php echo $options['userName'] == 'user_nicename' ? 'selected' : ''; ?>>Nicename (<?php echo esc_html( $current_user->user_nicename ); ?>)</option>
  <option value="ID" <?php echo $options['userName'] == 'ID' ? 'selected' : ''; ?>>ID (<?php echo intval( $current_user->ID ); ?>)</option>
</select>
<br>Used for default user playlists. Your username with current settings:
							<?php
							$userName = $options['userName'];
							if ( ! $userName ) {
								$userName = 'user_nicename';
							}
							echo esc_html( $username = $current_user->$userName );
							?>

<h4><?php esc_html_e( 'Users allowed to share videos', 'video-share-vod' ); ?></h4>
<textarea name="shareList" cols="64" rows="2" id="shareList"><?php echo esc_textarea( $options['shareList'] ); ?></textarea>
<BR><?php esc_html_e( 'Who can share videos: comma separated Roles, user Emails, user ID numbers.', 'video-share-vod' ); ?>
<BR><?php esc_html_e( '"Guest" will allow everybody including guests (unregistered users).', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Users allowed to directly publish videos', 'video-share-vod' ); ?></h4>
<textarea name="publishList" cols="64" rows="2" id="publishList"><?php echo esc_textarea( $options['publishList'] ); ?></textarea>
<BR><?php esc_html_e( 'Users not in this list will add videos as "pending".', 'video-share-vod' ); ?>
<BR><?php esc_html_e( 'Who can publish videos: comma separated Roles, user Emails, user ID numbers.', 'video-share-vod' ); ?>
<BR><?php esc_html_e( '"Guest" will allow everybody including guests (unregistered users).', 'video-share-vod' ); ?>

<h4><?php esc_html_e( 'Users allowed to get embed codes', 'video-share-vod' ); ?></h4>
<textarea name="embedList" cols="64" rows="2" id="embedList"><?php echo esc_textarea( $options['embedList'] ); ?></textarea>
<BR><?php esc_html_e( 'Who can see embed code for videos: comma separated Roles, user Emails, user ID numbers.', 'video-share-vod' ); ?>
<BR><?php esc_html_e( '"Guest" will allow everybody including guests (unregistered users).', 'video-share-vod' ); ?>
<BR><?php esc_html_e( 'Add code below to your .htaccess file for successful resource embeds:', 'video-share-vod' ); ?>
<BR># Apache config: allow embeds on other sites
<BR>Header set Access-Control-Allow-Origin "*"


<h4>BuddyPress/BuddyBoss Activity Post</h4>
<select name="bpActivityPost" id="bpActivityPost">
  <option value="1" <?php echo $options['bpActivityPost'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['bpActivityPost'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Integrate post with BP/BB activity.

<h4>BuddyPress/BuddyBoss Activity Insert</h4>
<select name="bpActivityInsert" id="bpActivityInsert">
  <option value="1" <?php echo $options['bpActivityInsert'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['bpActivityInsert'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Insert BP/BB activity after creating video snapshot (so it includes thumbnail).

<?php if ( function_exists( 'bp_is_active' ) && bp_is_active( 'activity' ) ) : ?>
<h4>BuddyPress/BuddyBoss Activity Repair Scan</h4>
<select name="bpActivityRepairSchedule" id="bpActivityRepairSchedule">
  <option value="off" <?php echo ( $options['bpActivityRepairSchedule'] ?? 'off' ) === 'off' ? 'selected' : ''; ?>>Off (default)</option>
  <option value="hourly" <?php echo ( $options['bpActivityRepairSchedule'] ?? 'off' ) === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
</select>
<br>Optional low-frequency check of the 20 newest published videos. It adds or repairs activities only for videos whose thumbnail was missed during processing.
<?php endif; ?>


<h3>Troubleshoot Uploads</h3>
PHP Limitations (for a request, script call):
<BR>post_max_size: <?php echo esc_html( ini_get( 'post_max_size' ) ); ?>
<BR>upload_max_filesize: <?php echo esc_html( ini_get( 'upload_max_filesize' ) ); ?> - The maximum size of an uploaded file. Web uploads are also limited by hosting / request memory limitations.
<BR>memory_limit: <?php echo esc_html( ini_get( 'memory_limit' ) ); ?> - This sets the maximum amount of memory in bytes that a script is allowed to allocate. This helps prevent poorly written scripts for eating up all available memory on a server.
<BR>max_execution_time: <?php echo esc_html( ini_get( 'max_execution_time' ) ); ?> - This sets the maximum time in seconds a script is allowed to run before it is terminated by the parser. This helps prevent poorly written scripts from tying up the server. The default setting is 90.
<BR>max_input_time: <?php echo esc_html( ini_get( 'max_input_time' ) ); ?>  - This sets the maximum time in seconds a script is allowed to parse input data, like POST, GET and file uploads.

<p>Important: For adding big videos (512Mb or higher), best way is to upload by FTP and use <a href="admin.php?page=video-share-import">Import</a> feature. Trying to upload big files by HTTP (from web page) may result in failure due to request limitations, hosting plan resources, timeouts depending on client upload connection speed.</p>
							<?php
							break;

						case 'vod':
							// ! vod options
							$options['accessDenied'] = htmlentities( stripslashes( $options['accessDenied'] ) );

							?>
<h3>Membership Video On Demand</h3>
<a target="_blank" href="https://videosharevod.com/features/video-on-demand/">About Video On Demand...</a>

<h4>Members allowed to watch video</h4>
<textarea name="watchList" cols="64" rows="3" id="watchList"><?php echo esc_textarea( $options['watchList'] ); ?></textarea>
<BR>Global video access list: comma separated Roles, user Emails, user ID numbers. Ex: <i>Subscriber, Author, submit.ticket@videowhisper.com, 1</i>
<BR>"Guest" will allow everybody including guests (unregistered users) to watch videos.

<h4>Role Playlists</h4>
Enables access by role playlists: Assign video to a playlist that is a role name.
<br><select name="vod_role_playlist" id="vod_role_playlist">
  <option value="1" <?php echo $options['vod_role_playlist'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['vod_role_playlist'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Multiple roles can be assigned to same video. User can have any of the assigned roles, to watch. If user has required role, access is granted even if not in global access list.
<br>Videos without role playlists are accessible as per global video access.

<h4>Exceptions</h4>
Assign videos to these Playlists:
<br><b>free</b> : Anybody can watch, including guests.
<br><b>registered</b> : All members can watch.
<br><b>unpublished</b> : Video is not accessible.

<h4>Access denied message</h4>
<textarea name="accessDenied" cols="64" rows="3" id="accessDenied"><?php echo esc_textarea( $options['accessDenied'] ); ?>
</textarea>
<BR>HTML info, shows with preview if user does not have access to watch video.
<br>Including #info# will mention rule that was applied.

<h4>Paid Membership and Content</h4>
Solution was tested and developed in combination with <a href="https://wordpress.org/plugins/paid-membership/">Paid Membership and Content</a>: Sell membership and content based on virtual wallet credits/tokens. Credits/tokens can be purchased with real money.
<br> - Pay per Video: This plugin also allows users to sell individual videos (will get an edit button to set price and duration).
<br> - Pay per Channel: When using Broadcast Live Video - Live Streaming plugin, videos are associated to channel using a playlist with same name as channel. If channel requires payment, channel videos are only accessible if user paid for the channel.

<p><?php esc_html_e( 'Video media access supports current MicroPayments item purchases and creator subscriptions. Direct myCred Sell Content restrictions on video posts are unavailable in this version; configure MicroPayments item purchases or creator subscriptions instead. Existing sale records are retained.', 'video-share-vod' ); ?></p>
<p><?php esc_html_e( 'Paid Broadcast channel access requires the myCred Sell Content add-on, manual channel offers, the default point type only and a site-local native log. Current timed and lifetime receipts are checked without purchasing or renewing. Missing modules, shared logs, other point types and unverified configurations remain unavailable.', 'video-share-vod' ); ?></p>
<p><?php esc_html_e( 'These checks protect application output, not ordinary public upload or HLS URLs. Configure a private media origin separately before promising private delivery.', 'video-share-vod' ); ?></p>

<BR>Paid Membership and Content:
							<?php

							if ( is_plugin_active( 'paid-membership/paid-membership.php' ) ) {
								echo '<a href="admin.php?page=paid-membership">Detected</a>';

								$optionsPM = get_option( 'VWpaidMembershipOptions' );
								if ( $optionsPM['p_videowhisper_content_edit'] ) {
									$editURL = add_query_arg( 'editID', '', get_permalink( $optionsPM['p_videowhisper_content_edit'] ) ) . '=';
								}
							} else {
								echo 'Not detected. Please install and activate <a target="_mycred" href="https://wordpress.org/plugins/paid-membership/">Paid Membership and Content with Credits</a> from <a href="plugin-install.php">Plugins > Add New</a>!';
							}

							?>


<h4>Frontend Content Edit</h4>
<select name="editContent" id="editContent">
  <option value="0" <?php echo $options['editContent'] ? '' : 'selected'; ?>>No</option>
  <option value="all" <?php echo $options['editContent'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>Allow owner and admin to edit content options like price for videos, from frontend. This will show an edit button on listings that can be edited by current user.

<h4>Edit Content URL</h4>
<input name="editURL" type="text" id="editURL" size="100" maxlength="256" value="<?php echo esc_attr( $options['editURL'] ); ?>"/>
<BR>Detected: <?php echo esc_url( $editURL ); ?>

							<?php

							break;

						case 'vast':
							// ! vast options
							$options['vast'] = trim( $options['vast'] );

							?>
<h3>Video Ad Serving Template (VAST) / Interactive Media Ads (IMA)</h3>
VAST/IMA is currently supported with Video.js HTML5 player.
<br>VAST data structure configures: (1) The ad media that should be played (2) How should the ad media be played (3) What should be tracked as the media is played. In example pre-roll video ads can be implemented with VAST.
<br>IMA enables ad requests to DoubleClick for Publishers (DFP), the Google AdSense network for Video (AFV) or Games (AFG) or any VAST-compliant ad server.

<h4>Video Ads</h4>
Enable ads for all videos.
<br><select name="adsGlobal" id="adsGlobal">
  <option value="1" <?php echo $options['adsGlobal'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['adsGlobal'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Exception Playlists:
<br><b>sponsored</b>: Show ads.
<br><b>adfree</b>: Do not show ads.

<h4>VAST Mode</h4>
<select name="vastLib" id="vastLib">
  <option value="iab" <?php echo $options['vastLib'] != 'vast' ? 'selected' : ''; ?>>Google Interactive Media Ads (IMA)</option>
  <option value="vast" <?php echo $options['vastLib'] == 'vast' ? 'selected' : ''; ?>>Video Ad Serving Template (VAST) </option>
</select>
<br>The Google Interactive Media Ads (IMA) enables publishers to display linear, non-linear, and companion ads in videos and games. Supports VAST 2, VAST 3, VMAP. Recommended: IMA

<h4>VAST compliant / IMA adTagUrl Address</h4>
<textarea name="vast" cols="64" rows="2" id="vast"><?php echo esc_textarea( $options['vast'] ); ?>
</textarea>
<br>Ex: https://pubads.g.doubleclick.net/gampad/ads?sz=640x480&iu=/124319096/external/single_ad_samples&ciu_szs=300x250&impl=s&gdfp_req=1&env=vp&output=vast&unviewed_position_start=1&cust_params=deployment%3Ddevsite%26sample_ct%3Dskippablelinear&correlator=
<br>Try more <a href="https://developers.google.com/interactive-media-ads/docs/sdks/html5/tags">IMA samples</a>. Leave blank to disable video ads.

<h4>Premium Users List</h4>
<p>Premium uses watch videos without advertisements (exception for VAST).</p>
<textarea name="premiumList" cols="64" rows="3" id="premiumList"><?php echo esc_textarea( $options['premiumList'] ); ?>
</textarea>
<BR>Ads excepted users: comma separated Roles, user Emails, user ID numbers. Ex: <i>Author, Editor, submit.ticket@videowhisper.com, 1</i>

							<?php
							break;
					}

					if ( ! in_array( $active_tab, array( 'shortcodes', 'reset', 'support' ) ) ) {
						submit_button();
					}
					?>

</form>
</div>
			<?php
	}

}
