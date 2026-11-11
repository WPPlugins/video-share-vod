=== Video Share VOD - Turnkey Video Site Builder Script ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: Video Share VOD - Turnkey Video Site Builder Script
Plugin URI: https://videosharevod.com
Donate link: https://videowhisper.com/hosting/
Tags: video on demand, video hosting, pay per view, video gallery, ffmpeg
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.1
Stable tag: trunk

Build your own VOD platform with Video Share VOD, featuring extensive video management, monetization, and HTML5 support.

== Description ==

= Optional member release-date hints =

With a compatible MicroPayments release, new video drafts can select site plans and an optional calendar release date in the native Site membership access box. Video cards display the configured site-plan date; native watch/channel policy, approval, private delivery and independent purchases remain authoritative. Membership scheduling is optional and does not move or replace original video files.


= Destination checks before saving =

With the current Media Capture plugin, Before saving explains native video requirements and offers Check destination. Private preparation also checks configured storage and local media tools before the first native handoff. Correct a blocked requirement and retry the retained source; earlier uncertain attempts still resolve without another automatic create or publication. Native video permissions and access remain authoritative.

= Creator publishing and returning fans =

* Create video posts from uploads or the optional shared recorder workspace, with private-origin progressive delivery when hosting is configured.
* Durable background preparation retains originals and shows status/retry. Review private generated posters and short trailers before selecting separate public copies for listings.
* Connect optional creator storefronts, curated series, fan bookmarks and opt-in full-video resume without replacing native video or purchase access.


Build an on-demand video library with uploads, server imports, playlists and configurable access. FFmpeg processing can create HTML5 renditions, HLS segments, snapshots and short previews on compatible hosting. Optional MicroPayments integration adds item purchases and creator subscriptions and explicit one-time site plans; Broadcast Live Video integration associates archived videos with channels.

[Live Video Site Demo](https://demo.videosharevod.com/)

= Benefits = 
* Draft-first creator intake: optionally send accepted uploads or recordings from Media Capture to a native Video Share VOD draft, retaining the original Media Library attachment.
* Creator setup: preview and save presentation/publication choices without resetting roles, access policies, prices, pages or provider credentials.
*  Comprehensive Video Management: Upload, import, and manage videos with powerful tools and user-friendly interfaces.
*  HTML5 and HLS Support: Ensures compatibility across all devices and browsers, including mobile platforms.
* Ad Integration: Monetize your videos through HTML5 VAST support for ads, including Google DoubleClick and AdSense.
* Custom Playlists and Taxonomies: Organize videos into playlists and categories, enhancing discoverability and user engagement.
* Interactive Video Features: Allow viewers to rate and review videos, integrating with the Rate Star Review plugin for community feedback.
* Monetization Options: Set up creator subscription models, pay-per-view, and ad-supported structures to generate revenue from your video content.
* Advanced Video Processing: Utilize FFmpeg for video conversions, thumbnail generation, and video previews, ensuring high performance outputs.
* Seamless Integration: Works with BuddyPress for social media capabilities, and other plugins like MicroPayments/FansPaysite for advanced monetization.
* Customizable Access Control: Define who can view or upload content based on user roles or subscription levels, with detailed access lists.

Special Requirements: This plugin requires FFmpeg access on the web host. Main features including generating video snapshots, preview clips, video watermarks, custom HTML5 video conversions, HLS segmentation are not possible without FFmpeg.

= Key Features =
* adds video post type to WordPress site
* shortcodes, pages with video site features: browse videos, upload, import
* extracts thumbnail, generates feature image
* generates thumbnail sized short video preview (play on mouse hover)
* extracts info: duration, resolution, bitrate, file size
* multiple playback methods
* playlist taxonomy, listing of videos with rest of posts in categories, tags, searches
* shortcodes for listing videos, displaying player, upload form, import form
* HTML5 VAST (video ad serving template) support for video ads
* HTML5 Google IMA support: DoubleClick & AdSense support
* premium users that don't see ads
* mass video upload
* mass video import (from server)
* setup user types that can share videos
* pending video / approval for user types that can't publish directly
* conversion queue for server load control
* configure codecs and encoding options, formats, bitrate
* BuddyPress activity for adding video
* see more [Video Share VOD Features](https://videosharevod.com/features/
 "Video Share VOD Features") ...
 
= Listings = 
* Styled tiles, Cards, List, Creator feed and aspect-preserving Justified layouts.
* Optional small Fomantic frontend layout selector and configured default layout.
* Independent listing stars and likes controls with the optional Rate Star Review plugin.
* AJAX display and update of video list (does not reload site for filter, sort, next page)
* video preview in list (play on hover)
* Filter by category, tags, name search
* Sort by date, views, recently viewed, random, rating, rating number, rate popularity
* integrates [Rate Star Review - AJAX Reviews for Content, with Star Ratings](https://wordpress.org/plugins/rate-star-review/ "Rate Star Review - AJAX Reviews for Content, with Star Ratings")


= VOD Access Control : Membership, Sales =
* define global video access list (roles, user emails & ids)
* role playlists: assign videos as accessible by certain roles
* exception playlists: free, registered, unpublished
* show preview and custom message when inaccessible
* read more about [Video On Demand](https://videosharevod.com/features/video-on-demand/ "Video On Demand") ...
* integrates [MicroPayments - Content, Membership, Downloads](https://wordpress.org/plugins/paid-membership/ "Paid Membership and Content") plugin to allow selling items

Player, generated manifest, playlist and embed responses also check the current MicroPayments read-only entitlement helper and associated paid-channel access when enabled. Stored paid-content restrictions remain unavailable if a required entitlement provider is absent or cannot verify them. Public paid-video posters remain available as previews; unpublished videos, videos with unmet passwords and unauthorized private videos do not expose preview posters.

Application access checks do not make ordinary upload files or an external HLS origin private. Configure independent origin protection for private media, including HLS child playlists and segments. Previously delivered public URLs and bytes cannot be revoked by hiding a page or player.

MicroPayments must provide its read-only content entitlement helper for protected item purchases and creator tiers. Keep the supplying plugin active; deactivating it does not publish retained paid media. Direct myCred Sell Content restrictions stored on video posts are not supported by the media authorizer in this release and remain unavailable, including for a user with another role grant. Use MicroPayments item purchases or creator subscriptions instead; existing sale records are retained.

Paid Broadcast channel access supports the native myCred Sell Content add-on with one default point type, manual channel offers and a verified site-local log. Current timed and lifetime receipts are checked, while expired or removed receipts do not grant video access. Shared network logs, additional payment types, missing modules and unverified native contexts remain unavailable. Do not move or duplicate historical receipts between sites to bypass this requirement. These checks do not purchase, renew, issue refunds or settle payments.

= Players =
* HTML5 video conversion and playback support
* HLS playback support
* HD video support (player adapts to video size)
* HTML5 native tag player
* Video.js player (8.x) with VAST support
* MediaElement.js (WordPress default video player)

= PLupload / HTML5 Video Uploader =
* Drag & Drop
* AJAX (no Submit, page reload required to upload more videos)
* multi video support
* status / progress bar for each upload
* fallback to standard upload for older browsers
* mobile video upload (iOS6+, Android 3+)
* backend multi upload menu
* read more about [Video Uploader](https://videosharevod.com/features/video-uploader/ "Video Uploader") ...

= Plugin Integrations =
* [Paid Videochat](https://paidvideochat.com/ "Paid Videochat Site Builder") turnkey pay per minute cam site builder: publish streaming recordings, videos on room profile, teaser loop video
* [Broadcast Live Video](https://broadcastlivevideo.com/ "Broadcast Live Video Site Builder") turnkey live streaming site builder: publish channel streaming archives
* [MicroPayments Content and Membership](https://wordpress.org/plugins/paid-membership/ "MicroPayments Content and Membership"): sell videos as WooCommerce products or with MyCred Sell Content
* [Rate Star Review - AJAX Reviews for Content, with Star Ratings](https://wordpress.org/plugins/rate-star-review/ "Rate Star Review - AJAX Reviews for Content, with Star Ratings"): allow users to rate videos and leave reviews

= Broadcast Live Video - HTML5 Live Streaming Plugin =
* integrates with [Broadcast Live Video - HTML5 Live Streaming](https://wordpress.org/plugins/videowhisper-live-streaming-integration/ "Broadcast Live Video - HTML5 Live Streaming") channels plugin
* import archived video streams (previous broadcasts)
* upload additional videos for each channel
* list videos on channel page
* channel button on video page (if channel exists)
* read more about [Live Streaming](https://videosharevod.com/features/live-streaming/ "Live Streaming") ...
* see [Broadcast Live Video](https://broadcastlivevideo.com/ "Broadcast Live Video Camera Script") turnkey solution ...

= Webcam Recording Plugin =
* integrates with [VideoWhisper Video Posts Webcam Recorder](https://wordpress.org/plugins/video-posts-webcam-recorder/ "VideoWhisper Video Posts Webcam Recorder") for video recording
* integrates with [VideoWhisper Video Comments Webcam Recorder](https://wordpress.org/plugins/video-comments-webcam-recorder/ "Video Comments Webcam Recorder
") for video recording comments (including in BuddyPress activity)
* recorder access shortcode "videowhisper_recorder" integrates VideoShareVOD sharing permissions
* read more about [Video Posts Webcam Recorder](https://www.videowhisper.com/?p=WordPress+Video+Recorder+Posts+Comments "Video Posts Webcam Recorder") ...

= External Service Dependencies =
Video management and playback do not require a VideoWhisper hosting account. Media processing requires compatible hosting with FFmpeg; separately purchased hosting or installation is optional.

Advertising is disabled until an administrator supplies an ad tag. With Google IMA selected, the visitor's browser loads Google's IMA SDK from https://imasdk.googleapis.com/ and requests ads from the configured ad tag. These requests can send IP address, browser/device information, referring/page URLs, ad identifiers and playback/ad interaction events to Google and the configured advertising provider. Configure the site's consent/privacy choices before enabling ads. Google requires the SDK to be loaded from its own domain. [IMA service terms](https://developers.google.com/interactive-media-ads/docs/sdks/html5/client-side/terms), [Google privacy policy](https://policies.google.com/privacy).

The VAST option contacts the administrator-configured advertising endpoint from the visitor's browser instead of loading the IMA service. That provider's terms, privacy policy, tracking and eligibility depend on the selected endpoint. Optional HLS/streaming servers likewise receive playback requests, IP/browser details and requested media URLs. The site operator configures these services and their policies; no provider account is created automatically by this plugin. Optional payment plugins communicate with their own selected providers under their respective documentation.

Bundled UI/player scripts and fonts load locally. Fomantic's remote Twemoji image mappings use native Unicode glyphs instead, so selecting an emoji or flag does not request a third-party image. Native glyph appearance varies by platform. Source/build/license references are in interface/semantic/SOURCE.txt and video-js/SOURCE.txt.

= Localization =
This release is English-first and includes a current translation template, with no bundled translated locale catalogs. The old generic English PO/MO from 2017 are not a complete locale and are retained outside the release as development history. Existing WordPress.org/community or site-supplied language packs may still translate some messages. Video.js supplies its own player-language resources; those do not establish full plugin translation coverage. Future bundled translations may be generated and reviewed by AI agents and should be reviewed for the site's use, especially access, billing and consent wording.

= Special Hosting Requirements =
* FFmpeg and HTML5 codecs are required to generate snapshots, preview clips and convert videos to HTML5 formats. Latest FFmpeg is recommended with video & audio codecs for HTML5 & video types you plan to upload.
* Conversions require important resources like CPU time, memory, long process time (not available on budget shared hosting). These must be available and enabled for the account processes.
* High upload size and script timeout limits on web host to allow uploading bigger files. Importing videos (uploaded with FTP or other tools) is recommended for very big files.
* CloudFlare or similar services are not recommend due to upload limitations. Will usually break bigger uploads.
* Optionally, to deliver videos as live streaming a server like Wowza SE is required that will provide access at a HLS address from video path.
* Optionally, plugin can also generate static HLS segments, using extra disk space and initial processing resources. 
* read more about [Video Share VOD Hosting](https://videosharevod.com/hosting/ "Video Share VOD Hosting") ...
Security Warning: Hosts that include FFmpeg access should also have specific security configuration in place. That can include CageFS and other restriction/isolation tools. 


= Private audio and video workflow =

Use Add media, Review and Save in the optional shared creator workspace. Video and audio can use private originals when hosting is configured; photos and screenshots retain the native image workflow with an explicit standard-storage choice. Choose a title and content type, preview your accepted audio/video, save for native review, then set the price and audience in the destination editor. Review mode remains the default. Direct publishing still requires existing native permissions and a playback-ready source.

Private storage requires VIDEOWHISPER_PRIVATE_MEDIA_ROOT to name a readable, writable folder outside every public web root. The plugin rejects known public roots and keeps separate site/creator folders. Hosting must also ensure that no web-server alias exposes that folder. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as trusted local executables. A stream-copy remux supplies duration/seek metadata without transcoding. Missing preparation tools retain the original privately and block handoff until it can be prepared and reviewed.

Creators and authorized staff can preview private drafts using native read/edit permissions; this does not allow staff to claim another creator’s original. Draft review is excluded from playback history. Private delivery supports qualified local progressive media using current native item access on each GET/HEAD or byte-range request. Public samples and posters require their own separate, approved files. Existing public originals are not moved, removed or made private by enabling this feature. Private HLS, CDN/remote delivery, older-source migration and universal browser/codec support are not included. Files already received cannot be recalled.

== Screenshots ==
1. Video library with neutral generated demo posters, shown in a configured WordPress block theme.
2. Native HTML5 playback of a five-second generated-art sample with silent audio.
3. Paid video access denied to an unentitled visitor, with a deliberately public poster.
4. Justified video listings with compact Fomantic layout controls, stars and likes.
5. Video cards in dark mode with an optional frontend layout selector.
6. Creator video setup with reviewed publication choices, listing defaults and links to advanced native settings.
7. Private poster and trailer review requires a separate, explicit public-preview approval.
8. Shared video creation checks destination requirements before saving while native review and access remain authoritative.
9. Native video Cards show calendar-release information from the optional MicroPayments membership integration.
10. The same native video library in dark mode with layout controls, stars and likes.

== Documentation ==
* [Video Site Plugin Homepage](https://videosharevod.com)
* [Turnkey Video Site Installation Tutorial](https://videosharevod.com/features/quick-start-tutorial/)
* [Developer Contact](https://consult.videowhisper.com)
* [Recommended Hosting](https://videosharevod.com/hosting/)

= Shortcodes =
* videowhisper_videos playlist="" perpage="" perrow="" - Video list.
* videowhisper_upload playlist="" category="" owner="" - Upload form.
* videowhisper_player video="0" - Video player.
* videowhisper_preview video="0" - Preview only.
* videowhisper_player_html source="" source_type="" poster="" width="" height="" - HTML file player.
* videowhisper_embed_code source="" source_type="" poster="" width="" height="" - Embed code HTML player.

For more details see Video Share VOD - Documentation menu after installing plugin.

== Demo ==
[Live Video Site Demo](https://demo.videosharevod.com/)


== Frequently Asked Questions ==

= Can a one-time site plan include a video? =

With MicroPayments 4.15.0+, an administrator can explicitly select plans in the video editor's **Site membership access** box. A current source-owned plan is an alternative at the supported paid-entitlement gate. Native publication/password, watch/playlist and paid-channel checks still apply. A cancelled, refunded or expired source cannot authorize playback; independent native purchases or creator tiers remain valid under their own rules.

Keep compatible plugins active for selected rules. Retained plan rules fail closed when their membership provider cannot verify them, including public body/excerpt/REST projection. Ordinary videos with no selected plan retain standalone behavior. Review/clear new rules before downgrading both supplying plugins. Existing public originals do not become private through a plan; configured private-origin delivery retains its range and current-access checks. Approved promotional clips stay separate and originals are retained.



= What happens to media workflow data in a privacy request? =

Use WordPress Tools > Export Personal Data or Erase Personal Data. Exports include your site-local job and approval details without server paths, credentials, source tokens or other people’s content. Erasure minimizes redundant workflow titles/descriptions and actor references, revokes individual future-publishing approval and stops pending work. Minimal ownership/source references and necessary public-approval evidence remain. Physical originals, prepared media, native posts, prices, purchases and access grants are retained for separate native ownership and retention review.

Settings > Media workflow links to these tools and the privacy policy guide. Workflow details are kept by default. Administrators can review and enable minimization of finished-job details after 30, 90 or 365 days. Active jobs are excluded. A retained job cannot retry or recreate a publication; use its native item or retained original for further review.

= What does private media hosting require? =

The host must configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside all public web roots and aliases. WebM preparation and video promotional generation require host-configured local FFmpeg and FFprobe executables. Durable jobs need WordPress cron or a hosting scheduler; the settings show an action notice when automatic WordPress cron is disabled. Server quotas, current creator permissions and native content access still apply. Existing public originals are not migrated by enabling private storage. Browser codec support varies; a native download remains available where appropriate.


= How do media approval and background preparation work? =

Open Settings > Media workflow to review approval modes. Existing plugin review settings remain effective until an administrator explicitly saves a shared mode. Recommended selected roles are administrators and editors. An administrator with user-management permission can approve a creator's future publishing and revoke that approval from the user's profile. Existing drafts are not automatically published. Native capabilities, seller/upload lists and content access rules still apply.

Private video/audio intake through the optional shared creator workspace is saved as a durable job. WordPress cron runs preparation; configure a hosting cron when automatic WordPress cron is disabled. Results and errors survive navigation. Check Preparation in the workspace, the native editor or Settings > Media workflow before retrying. Originals are retained. Interrupted native creation or public-copy approval may require manual review rather than repeated creation.

Private creator videos can prepare a JPEG poster and an optional MP4 trailer in the native video editor, or in `[videowhisper_video_promotions post_id="123"]`. Review the private outputs, select individual assets, and explicitly approve public use. Automatic creator publishing never automatically approves promotional assets. Anyone with an approved copy's link can view it; previously shared or cached copies may remain available. Generated trailers are capped at 15 seconds, 8 MB, 1280 pixels and one quarter of the source duration. Zero trailer length prepares a poster only. Full-video access and retained originals remain separate.


= How do I choose a fixed listing layout? =
Under Listings, select the default layout and disable Frontend layout selector. Shortcodes can override layout and select_layout.

= Can hover previews be used in MicroPayments catalogs? =
Edit a video and use Public hover preview to approve an independent promotional MP4 attachment. The plugin publishes a separate copy of a clip up to 30 seconds, 8 MB and 1280 pixels on its longest side. Public preview copies can be viewed by anyone with their link. Disabling approval stops new catalog use; previously shared or cached bytes may remain available. Full videos and adaptive playback files cannot be selected as the independent clip. Existing VOD-generated preview clips remain supported in VOD listings.

* Q: How much does this video plugin cost?
A: This plugin is FREE. 

* Q: Does this video plugin work on mobiles?
A: HTML5-compatible renditions can play in supported mobile browsers. Available codecs, upload limits and playback behavior depend on the host and device. Test the site's actual MP4/HLS renditions and chosen player on the devices it supports.

* Q: Can I run this video site plugin on my shared hosting plan?
A: Only if plan includes FFMPEG with support for codecs you use in your videos and H264, AAC for html5 conversion. Also resource limits should permit running FFMPEG and good bitrate for delivering your videos - may not work on low cost budget hosting.
Special functionality like RTMP and HLS playback demands hosting that support it.

* Q: What exactly is VOD?
A: Video On Demand allow users to select and watch/listen to video or audio content when they choose to, rather than having to watch at a specific broadcast time. For more details see https://videosharevod.com/video-on-demand/ .

* Q: How does a VOD site generate income?
A: By selling access to individual videos, subscriptions / membership to access all or bundled content and advertising.

= Where do I report security bugs found in this plugin? =
Please report security bugs found in the source code of the Video Share VOD plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/9e5fc598-4934-4094-b6af-0e119f47c7fc). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

= Creator upload and recording workflow =

Video Share VOD remains usable on its own with existing upload, import, listings, editor and player tools. Optional Media Capture integration can send an accepted video attachment into a native VOD draft. The adapter validates current ownership, sharing/native upload/edit permission and actual video metadata, then keeps a separate provider-owned copy while retaining the original.

Open **Video Share VOD > Creator setup** for short review-first presentation presets, a concrete preview before saving and links to advanced native settings/integrations. Presets fill fields only. Only the displayed layout, selector and new-workflow publication choice are saved; they do not configure offers or grant capabilities.

New workflow videos default to **Review draft first**. Administrators may explicitly choose direct publication, but it still requires native publishing permission, the configured sharing/publishing policy and playable media. The first draft snapshots the publication choice, so selecting Direct later cannot promote old review drafts on a retry. Unsupported/processing-required media and publication refusals remain drafts with an editor link. A native editor can explicitly review/publish a review draft using normal WordPress permissions.

This integration adds no automatic price, subscription tier, purchase, balance or access grant. It does not change existing standalone upload/import publication behavior. Publicly reachable upload files still require separate origin protection if private storage is needed.

= Viewing context and processing feedback =

Open **Video Share VOD > Viewing experience** to choose the contextual video page or Classic presentation. The contextual page retains the native player, description, reviews and final access checks, adds creator and duration context, and suggests up to four currently accessible videos from the same creator. Related images use approved MicroPayments public library posters when available; original media are not used as promotional covers.

Add `[videowhisper_video_status]` to a page for creators to inspect their own videos. A manual **Check status again** reads current file presence and publication status; it does not start conversion, retry jobs or publish drafts. Files being present do not prove conversion completed. The native editor and administrator conversion review remain the recovery tools. Remote sources may require native import review. The private status response contains no paths, commands, media URLs or other creators' records.

This is processing feedback, not a resumable upload transport or a replacement conversion worker. Captions and protected-origin delivery remain separate integration work.

= Optional private playback memory =

With MicroPayments' matching reader-state integration, ordinary full HTML5 players can offer private, explicitly enabled playback memory. The current user must still pass VOD's complete native access check. Resume requires a click, seeks without autoplay and is suppressed when source identity, duration, current access or the owning provider cannot be confirmed.

This adapter marks only the current video's full HTML5 player. Public samples, hover clips, embeds, arbitrary embedded media and ads/Video.js timelines are not registered for automatic position tracking. A server-generated marker binds the player to the matching private controls; it is not an access grant. Position data contains an opaque identity and seconds, not a media URL or path. Native playback/access and conversion jobs are unchanged; no recording or processing starts from this integration. VOD remains standalone when MicroPayments is absent or older.

== Changelog ==

= 3.9.1 =
* Use explicitly approved native or MicroPayments public posters in video cards, without substituting private originals.
* Improve responsive card width, dark-mode search contrast and compact Edit actions; show snapshot-preparation guidance only when a listed item needs it.
* Show optional MicroPayments calendar release hints on video cards, using the membership provider's read-only presentation.
* Preserve native video viewing, purchase, approval and original-file handling.


= 3.9.0 =
* Add a versioned native paid-gate contract for optional MicroPayments one-time site plans, preserving watch/playlists/channels, native purchases and private-origin delivery.
* Retain selected plan restrictions when the provider is unavailable; guard body/excerpt/REST projections and exclude plan pages from shared caching.
* Keep standalone unselected videos, retained originals and separately approved promotional previews unchanged.


= 3.8.0 =
* Check destination requirements before the first save attempt, retain originals when setup needs attention, and retry after correcting settings without re-creating uncertain earlier attempts.

= 3.7.0 =
* Qualified private videos now use the native private-delivery source check in creator status, avoiding a misleading missing-source warning.
* Added native WordPress privacy export/erasure, reviewed retention settings and stopped-job safeguards. Originals, native content and existing purchase/access records are retained.
* Added durable private video preparation and revocable creator approval, with native publishing and access checks retained.
* Added private poster/trailer generation, authenticated review and explicit approval of selected separate public copies. Generated trailers are limited to 15 seconds and one quarter of the source duration.
* Added hosting cron status, retry controls and native editor/front-end review. Originals and prior public copies are retained; cached public copies cannot be recalled.

= 3.6.0 =
* Add private progressive video delivery that rechecks native publication, purchase and membership access for each request.
* Support private recorder handoffs with retained originals and owner previews; keep unknown-duration or unsupported media in review.
* Recognize recorder VP9 metadata and preserve fractional-duration rounding for playback readiness.
* Show private storage and WebM preparation requirements in creator setup.


= 3.5.0 =
* Add versioned full-player markup and private reader-media descriptor hooks.
* Support explicitly enabled MicroPayments resume for ordinary full HTML5 playback, retaining native access and source ownership.
* Keep previews, embedded media and unsupported player timelines outside automatic tracking; preserve standalone playback.


= 3.4.0 =
* Add an optional contextual video page with creator, duration and authorized related-video links.
* Add an owner-scoped processing/publication workspace with manual private status refresh and native editor recovery links.
* Retain player/access decisions and conversion jobs; file observations never claim verified completion.

= 3.3.0 =
* Add an optional draft-first creator-media provider for accepted video uploads/recordings, with owned copies and retained source attachments.
* Resolve existing handoffs without repeating media intake; direct publication requires the reviewed first-draft choice, current native permissions/policy and media readiness.
* Add concise Creator setup presets with explicit preview/save, advanced settings and active/inactive optional integration links.
* Preserve standalone upload/import handlers and existing content, purchases and access rules.

= 3.2.0 =
* Choose Styled tiles, Cards, List, Creator feed or Justified rows, with compact Fomantic layout buttons and an optional frontend selector.
* Display independent star ratings and likes in listings with Rate Star Review, retaining its voting rules.
* Explicitly approve a separate short MP4 promotional clip for public hover previews in VOD and MicroPayments catalogs.
* Keep existing video purchases, memberships, uploads and playback access behavior.

= 3.1.13 =
* Render uploader filenames, renamed files and error details as text while preserving notification formatting.
* Include readable widget source and reproducible build instructions for the updated local asset.

= 3.1.12 =
* Harden Video.js player identifiers and encode player, advertising, playlist and uploader settings as JavaScript data.
* Keep playlist titles and descriptions intact and handle malformed player attributes safely.

= 3.1.11 =
* Restrict listing instance identifiers and safely encode inline listing URLs and controls.
* Preserve category, order, search and pagination values as data, including quotes and ampersands.


= 3.1.10 =
* Apply read-only MicroPayments and associated paid-channel access checks before player, generated manifest, playlist and embed media output; retain the existing role and playlist rules.
* Keep stored paid restrictions closed when their entitlement provider cannot verify access, and prevent unavailable videos from exposing preview posters.
* Disable shared caching of generated manifest, playlist and embed responses. Public media origins still need independent protection.
* Check native paid-channel receipt expiry and site/default-point-type context before accepting an associated channel grant; keep direct video Sell Content restrictions unavailable until a separate adapter is qualified.
* Replace remote Fomantic emoji/flag image mappings with native glyphs, preserve local fonts and document optional advertising data/services.
* Distribute an English-first template instead of stale generic English catalogs; preserve original development drafts separately.
* Require WordPress 6.9 and PHP 8.2 or newer.

= 3.1.9 =
* Security: bind staged uploads to their uploader and apply video access checks to media playlists and manifests; restrict legacy data readers.

= 3.1.6 =
* The generated Record Webcam page now uses the selected VideoWhisper recorder
  app when available, while retaining legacy recorder compatibility.
* Moved screenshots to SVN assets and updated WordPress.org support metadata.

= 3.1 =
* Updated Video.js from 7.5.0 to 8.23.7 - latest stable release with improved HLS, performance, and accessibility
* Updated Fomantic UI (Semantic UI fork) from 2.8.8 to 2.9.4 - improved components, dark mode, and compatibility
* Updated videojs-contrib-ads to 7.5.2
* Updated videojs-playlist to 5.2.0
* Updated videojs-playlist-ui to 5.0.0
* Updated videojs-contrib-quality-levels to 4.1.0
* Improved video listing layout: responsive flexbox grid replaces legacy row-break approach
* Smooth hover card effects (lift and shadow) on video thumbnails in listing
* Removed redundant data-setup attribute from Video.js player elements to prevent double-initialization
* Playlist shortcode: player config moved from data-setup HTML attribute to JavaScript initialization options
* Modernized upload progress bar CSS: replaced 5 vendor-prefixed gradient blocks with standard linear-gradient
* Removed obsolete -webkit-border-radius and -moz-border-radius vendor prefixes from upload form styles
* Improved drag & drop upload zone: dashed border, flexbox centering, hover transition for better usability

= 2.7 =
* Increased security and compatibility with PHP 8.2

= 2.6 =
* PHP 8 compatibility

= 2.5 =
* Plupload integration for more reliable uploads
* Uploaded videos and conversions can be imported to Media Library to quickly include as content in posts, pages
* Menu in listings with categories, order 

= 2.4 =
* BuddyPress activity support: add new videos as activities

= 2.3 = 
* Upgraded Video JS to 7.4+
* Upgraded playlists, ads scripts
* Filter videos by user_id, enable listing own videos with [videowhisper_videos user_id="-1"]

= 2.2 = 
* Admin bar menus for quick turnkey site feature access
* Automated configuration of AAC codec based on detection

= 2.1 =
* Integrated Rate Star Review AJAX ratings
* Filter by tags, search by name
* Multi instance widgets (show multiple lists on same page)
* Default sorting setting (including ratings)

= 1.9 =
* Integrated Semantic UI interface
* Updates and adjustments for latest browsers, PHP 7

= 1.8 =
* Video preview in listings (on hover)
* Integration Support: Assign video to post (ex. video teaser for PPV Live Webcams plugin)
* Troubleshoot conversions from video list

= 1.7 =
* Space usage statistics (by conversion type)
* Cleanup tool to delete source files and HLS segments
* Improved listings
* Export video links

= 1.6 =
* Conversion watermark hard coded in video
* Auto convert high format when original exceeds recommend bitrate level
* Cloudlinux requirements
* Custom video page template and fixed video width support
* Custom vide post type name (and slug)
* Support for integration: Post videos (ex. PPV Live Webcams plugin webcam videos)

= 1.5 =
* Adaptive bitrate for Strobe RTMP using sources from /mbr/rtmp/#videoid.f4m
* Adaptive bitrate for VideoJS HLS using sources from /mbr/hls/#videoid.m3u8
* Static conversion segmentation for HLS playback as .ts files with .m3u8 index (alternate solution to using a HLS server)

= 1.4.12=
* Clean old videos from import path after a number of days (useful on live streaming sites where archiving is enabled)

= 1.4.1 =
* Conversion queue, cron and settings for load control

= 1.3.1 =
* Embed code with download links and permissions

= 1.2.4 =
* TV Shows custom post type allows managing TV shows. Videos can be assigned as episode to TV Show playlists.

= 1.2.3 =
* VideoJS Google IMA Support: ad requests to  DoubleClick for Publishers (DFP), the Google AdSense network for Video (AFV) or Games (AFG) or any VAST-compliant ad server

= 1.2.2 =
* Easy translation support with POT file for most important texts
* Setup user types that can share videos / publish directly
* Pending videos and approval on admin side

= 1.2.1 =
* custom playlist template with videojs html5 player

= 1.1.8 =
* widget to list videos with various options
* ajax controls to select category, order

= 1.1.7 =
* Mass import videos
* Premium users (no video ads)

= 1.1.5 =
* Video.js HTML5 player with VAST support

= 1.1.5 =
* VOD global access list
* VOD role playlists
* VOD free, registered, unpublished playlist exceptions
* multi video upload from backend
* WP default player (MediaElement.js)

= 1.1.4 =
* ** HTML5 Video Uploader *
* Drag & Drop
* AJAX (no Submit, page reload required to upload more videos)
* multi video support
* status / progress bar for each upload
* upredictable secure upload file names
* fallback to standard upload for older browsers
* mobile video upload (iOS6+, Android 3+)

= 1.1.1 =
* First public release.


== Upgrade Notice ==

= 3.9.1 =
Optional calendar release presentation preserves native access and retained originals. Review new-content scheduling before use.

= 3.7.0 =
Background preparation and reviewed public video promotions. Review hosting cron and media approval settings before enabling the new workflows.

= 3.5.0 =
Optional reader integration retains native playback and access. No tracking is enabled without the reader’s explicit choice in the matching companion.


= 3.4.0 =
Review the new presentation options. Existing content, permissions and commerce records are retained.

= 3.3.0 =
Adds optional reviewed creator intake and Creator setup. Existing upload/import publication choices, media, access and financial records are retained. New workflow publication defaults to review.

= 3.2.0 =
Adds configurable video layouts, compact controls, ratings/likes and explicitly approved independent public hover clips. Existing purchases and video access are retained.

= 3.1.13 =
Uploader maintenance: filename and error text are escaped in the upload queue. Existing upload ownership, file validation and video access rules are retained.

= 3.1.12 =
Security maintenance for player initialization and playlist data. Custom player IDs retain ASCII letters, numbers and underscores; review custom selectors that used other characters.

= 3.1.11 =
Security maintenance for video listing script identifiers and filter controls. Custom instance IDs retain ASCII letters, numbers and underscores; verify custom selectors that used other characters.


= 3.1.10 =
Requires WordPress 6.9/PHP 8.2. Paid videos need the current entitlement provider; direct video Sell Content and shared channel logs remain unavailable. Protect private media at its origin.

= 3.1.9 =
Security update for upload ownership and protected video access. Upload any unfinished legacy staged files again.
