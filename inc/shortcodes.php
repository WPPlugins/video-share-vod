<?php
namespace VideoWhisper\VideoShareVOD;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

ini_set( 'display_errors', 1 ); // debug only

trait Shortcodes {

	function videowhisper_plupload( $atts ) {

		$options = get_option( 'VWvideoShareOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'Login is required to upload videos!', 'video-share-vod' ) . '<br/><br/> <a class="ui button qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'ppv-live-webcams' ) . '</a>  <a class="ui button qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'ppv-live-webcams' ) . '</a></div>';
		}

		$current_user = wp_get_current_user();
		$userName     = sanitize_text_field( $options['userName'] );
		if ( ! $userName ) {
			$userName = 'user_nicename';
		}
		$username = $current_user->$userName;

		if ( ! self::hasPriviledge( $options['shareList'] ) ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'You do not have permissions to share videos!', 'video-share-vod' ) . '</div>';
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

		self::enqueueUI();

		// plupload + jquery ui  widget
		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-button' );
		wp_enqueue_script( 'jquery-ui-progressbar' );
		wp_enqueue_script( 'jquery-ui-widget' );
		wp_enqueue_script( 'plupload' );

		wp_enqueue_style( 'jquery-ui-css', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui/jquery-ui.min.css' );
		wp_enqueue_style( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/css/jquery.ui.plupload.css' );
		wp_enqueue_script( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/jquery.ui.plupload.min.js', array( 'plupload' ) );

		if ( $atts['category'] ) {
			$categories = '<input type="hidden" name="category" id="category" value="' . $atts['category'] . '"/>';
		} else {
			$categories = '<div class="field"><label for="category">' . __( 'Category', 'video-share-vod' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
		}

		if ( $atts['playlist'] ) {
			$playlists = '<div class="field"><label for="playlist">' . __( 'Playlist', 'video-share-vod' ) . ' </label>' . $atts['playlist'] . '<input type="hidden" name="playlist" id="playlist" value="' . $atts['playlist'] . '"/></div>';
		} elseif ( current_user_can( 'edit_users' ) ) {
			$playlists = '<div class="field"><label for="playlist">' . __( 'Playlist(s)', 'video-share-vod' ) . ': </label> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . $username . '" class="text-input" placehoder="(comma separated)"/> ';
		} else {
			$playlists = '<div class="field"><label for="playlist">' . __( 'Playlist', 'video-share-vod' ) . ' </label> ' . $username . ' <input type="hidden" name="playlist" id="playlist" value="' . $username . '"/></div> ';
		}

		if ( $atts['owner'] ) {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . $atts['owner'] . '"/>';
		} else {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . $current_user->ID . '"/>';
		}

		if ( $atts['tag'] != '_none' ) {
			if ( $atts['tag'] ) {
				$tags = '<div class="field"><label for="playlist">' . __( 'Tags', 'video-share-vod' ) . ' </label>' . $atts['tag'] . '<input type="hidden" name="tag" id="tag" value="' . $atts['tag'] . '"/></div>';
			} else {
				$tags = '<div class="field"><label for="tag">' . __( 'Tag(s)', 'video-share-vod' ) . ' </label><input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input" placeholder="comma separated tags, for all videos that will be uploaded"/></div>';
			}
		}

		if ( $atts['description'] != '_none' ) {
			if ( $atts['description'] ) {
				$descriptions = '<div class="field"><label for="description">' . __( 'Description', 'video-share-vod' ) . ' </label>' . $atts['description'] . '<input type="hidden" name="description" id="description" value="' . $atts['description'] . '"/></div>';
			} else {
				$descriptions = '<div class="field"><label for="description">' . __( 'Description', 'video-share-vod' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" placeholder="description, for all videos that will be uploaded"/></textarea></div>';
			}
		}

			$htmlCode       = '';
			$interfaceClass = sanitize_text_field( $options['interfaceClass'] );

		if ( $_POST['upload'] == 'VideoWhisper' ) {

			$htmlCode .= '<div class ="ui message"> ' . __( 'Submission Results', 'video-share-vod' ) . ':';

			$category_id = intval( $_POST['category'] );
			$owner_id    = intval( $_POST['owner'] );
			$description = wp_encode_emoji( sanitize_text_field( $_POST['description'] ) );

			// if csv sanitize as array
			$playlist = sanitize_text_field( $_POST['playlist'] );
			if ( strpos( $playlist, ',' ) !== false ) {
				$playlists = explode( ',', $playlist );
				foreach ( $playlists as $key => $value ) {
					$playlists[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$playlist = $playlists;
			}

			$tag = sanitize_text_field( $tag );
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
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'Only admin can upload for other users!', 'video-share-vod' ) . '</div>';
			}
			if ( ! $owner_id ) {
				$owner = $current_user->ID;
			}

			if ( ! $playlist ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'Playlist is required!', 'video-share-vod' ) . '</div>';
			}

			$uploader_count = intval( $_POST['uploader_count'] );
			// $htmlCode .= '<br>Files: ' . $uploader_count;

			$targetDir = $options['uploadsPath'] . '/plupload/';
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				mkdir( $options['uploadsPath'] );
			}
			if ( ! file_exists( $targetDir ) ) {
				mkdir( $targetDir );
			}

			if ( $uploader_count > 0 ) {
				for ( $i = 0; $i < $uploader_count; $i++ ) {

					$name   = sanitize_file_name( $_POST[ 'uploader_' . $i . '_name' ] );
					$status = sanitize_text_field( $_POST[ 'uploader_' . $i . '_status' ] );

					$el    = array_shift( explode( '.', $name ) );
					$title = ucwords( str_replace( '-', ' ', $el ) );

					if ( file_exists( $targetDir . $name ) ) {
						$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . self::importFile( $targetDir . $name, $title, $owner_id, $playlist, $category_id, $tag, $description ) . '</div>';
					} else {
						$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Missing upload: ' . $targetDir . $name . ' Upload can fail due to restricted filename (like extra dots or special characters), unsupported extension, web hosting upload restriction or upload timeout.</div>';
					}
				}
			} else {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Form submitted with no uploads, uploader_count=0! You could try a different browser.' . '</div>';
			}

				$htmlCode .= '</div><h4 class="ui header">Add more:</H4>';
		}

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwvs_plupload';

		$extensions = implode( ',', self::extensions_video() );

		$thisPage = self::getCurrentURLfull();

		$t_files   = __( 'Add Files', 'video-share-vod' );
		$t_details = __( 'Add Details', 'video-share-vod' );
		$t_submit  = __( 'Submit', 'video-share-vod' );

		$htmlCode .= <<<HTMLCODE
<form class="ui $interfaceClass form" id="uploaderForm" method="post" action="$thisPage">
<h4 class="ui header"><i class="file video icon"></i> 1. $t_files</H4>

	<div id="uploader">
		<p>Your browser doesn't have Flash, Silverlight or HTML5 support.</p>
	</div>

<h4 class="ui header"><i class="list icon"></i> 2. $t_details</H4>

<fieldset>
$categories
$playlists
$tags
$descriptions
$owners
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
		runtimes : 'html5,flash,silverlight,html4',
		url : '$ajaxurl',

		// User can upload no more then 20 files in one go (sets multiple_queues to false)
		max_file_count: 20,

		chunk_size: '1mb',
		max_retries: 5,

		filters : {
			// Maximum file size
			max_file_size : '6000mb',

			// Specify what files to browse for
			mime_types: [
				{title : "Video files", extensions : "$extensions"}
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
			jQuery('#uploader').plupload('notify', 'error', args.error.message);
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
	function vwvs_plupload() {
		$options = get_option( 'VWvideoShareOptions' );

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

		// Settings
		$targetDir = $options['uploadsPath'] . '/plupload';
		// $targetDir = 'uploads';
		$cleanupTargetDir = true; // Remove old files
		$maxFileAge       = 6 * 3600; // Temp file age in seconds 6h

		// Create target dir
		if ( ! file_exists( $options['uploadsPath'] ) ) {
			mkdir( $options['uploadsPath'] );
		}
		if ( ! file_exists( $targetDir ) ) {
			mkdir( $targetDir );
		}

		// Get a file name
		if ( isset( $_REQUEST['name'] ) ) {
			$fileName = sanitize_file_name( $_REQUEST['name'] );
		} elseif ( ! empty( $_FILES ) ) {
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

		// Chunking might be enabled
		$chunk  = isset( $_REQUEST['chunk'] ) ? intval( $_REQUEST['chunk'] ) : 0;
		$chunks = isset( $_REQUEST['chunks'] ) ? intval( $_REQUEST['chunks'] ) : 0;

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
					@unlink( $tmpfilePath );
				}
			}
			closedir( $dir );
		}

		// Open temp file
		if ( ! $out = @fopen( "{$filePath}.part", $chunks ? 'ab' : 'wb' ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 102, "message": "Failed to open output stream."}, "id" : "id"}' );
		}

		if ( ! empty( $_FILES ) ) {
			if ( $_FILES['file']['error'] || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 103, "message": "Failed to move uploaded file."}, "id" : "id"}' );
			}

			// Read binary input stream and append it to temp file
			if ( ! $in = @fopen( $_FILES['file']['tmp_name'], 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		} else {
			if ( ! $in = @fopen( 'php://input', 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		}

		while ( $buff = fread( $in, 4096 ) ) {
			fwrite( $out, $buff );
		}

		@fclose( $out );
		@fclose( $in );

		// Check if file has been uploaded
		if ( ! $chunks || $chunk == $chunks - 1 ) {
			// Strip the temp .part suffix off
			rename( "{$filePath}.part", $filePath );
			// completed
		}

		// Return Success JSON-RPC response
		die( '{"jsonrpc" : "2.0", "result" : null, "id" : "id"}' );

	}



}
