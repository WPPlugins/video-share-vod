=== Video Share VOD - Turnkey Video Site Builder Script ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: Video Share VOD - Turnkey Video Site Builder Script
Plugin URI: https://videosharevod.com
Tags: video on demand, video hosting, pay per view, video gallery, ffmpeg
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 3.15.11
Build your own video sharing site with uploads, playlists, responsive discovery, playback and optional membership integrations.

== Description ==

Build your own video sharing site with WordPress. Video Share VOD provides the foundation for a complete video destination: let contributors upload, organize videos into playlists, review submissions and give viewers a searchable, responsive place to discover and watch. Start with one creator's video site or welcome a community of contributors.

Designed for entrepreneurs, publishers and developers, the solution connects video contribution, preparation, publishing and viewing. Use it as an independent video-sharing platform; add optional recording, ratings or MicroPayments purchases, creator subscriptions and memberships when your business needs them.

Self-hosting keeps your videos, audience data, branding, contribution policies and monetization decisions under your control. Build on your own domain rather than rely on a hosted video platform's editorial or revenue-sharing model. There is no mandatory VideoWhisper revenue share for using this plugin; your hosting, delivery and optional payment-provider costs still apply.

= Key features and benefits =

* **Create an OTT streaming catalog:** bring movies, series, documentaries and concerts together with genre/type filters, publisher age guidance, private mixed watchlists, opt-in history, simple local suggestions and approximate recent-play trending. Enable shared discovery tools separately for other site recipes.
* **Build episodic Short Drama sites:** organize seasons and genres, add series/discovery blocks and portrait playback, retain native access, and review optional first-N-free MicroPayments prices before applying them.
* **Build a browsable video library:** organize videos with playlists, categories and tags; help viewers search, filter and sort the collection.
* **Choose how videos are discovered:** Styled tiles, Cards, List, Creator feed and Justified rows support different viewing styles, with optional compact layout controls.
* **Bring uploads and imports together:** accept frontend batch uploads or review and import private server files as drafts.
* **Prepare media on your own host:** configured FFmpeg processing can create playback renditions, snapshots, short previews and HLS segments. A conversion queue helps manage processing work.
* **Offer useful previews:** approved posters and short hover clips let visitors explore a video before opening it. Public promotions and full-video access remain separate.
* **Control contribution and viewing:** choose native upload, publication, role and playlist rules; review submissions before publication when required.
* **Connect your creator tools:** optional Media Capture adds browser recording, Rate Star Review adds stars/likes, and MicroPayments adds supported content purchases and memberships.
* **Support returning viewers:** a contextual video page can show creator/duration details and accessible related videos. Optional private playback memory is available through MicroPayments.

[Try the interactive video-library demo](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2Fvideowhisper%2Fwordpress-playground-demo-assets%2Fmain%2Fvideo-share-vod%2Fblueprint.json) | [Setup documentation](https://videosharevod.com/features/quick-start-tutorial/) | [WordPress.org support](https://wordpress.org/support/plugin/video-share-vod/)

= Popular ways to use Video Share VOD =

* **A streaming catalog:** organize a licensed mix of films, episodic stories, documentaries and concerts with reviewed OTT setup pages and optional personal discovery.
* **A creator's video home:** combine a searchable library with clear previews, playlists and optional individual or membership access.
* **A tutorial or resource collection:** organize recordings by topic so visitors can watch on demand and find related material.
* **A contributor video community:** let authorized members upload videos while staff manage review and publishing.
* **An archive of live broadcasts:** connect Broadcast Live Video to bring supported channel recordings into an on-demand collection.

= Publish your first collection =

1. Install the plugin and open **Video Share VOD > Site setup**. Choose a site type, review starter drafts, then review creator and publication permissions.
2. Upload or import a small video supported by your host and selected player. Configure FFmpeg when you need generated renditions, snapshots or previews.
3. Add a video listing and player using the provided pages/shortcodes. Choose a layout, playlists and the browsing controls to display.
4. Review the video and test playback as an intended viewer. Test any optional restricted-access route separately before opening it to users.

Presets retain existing roles, pages, prices, access rules and provider settings. Ordinary upload/import and standalone video tools remain available.

= Native video editor blocks =

Insert **Video sharing catalog** in the WordPress editor to choose a layout, playlist, creator and browsing controls without writing a shortcode. Initial video cards render on the server; frontend filters and hover previews use the same native listing contract. Insert **Video Share VOD player** with an existing native video post ID to use its configured player and current access rules. The player editor preview does not play media, prepare files or add views. Open the page to test actual playback with the intended viewer account. Existing listing/player shortcodes remain supported, and VOD works without MicroPayments.

= Video presentation and playback =

Use native HTML5, Video.js or the WordPress player as configured. MP4 and HLS playback depend on the selected player, source codecs and delivery setup; test the actual files on the browsers and devices your site supports.

Listing controls include category, tag and title filtering; date, view and rating-related sorting; optional AJAX updates; and hover previews. Rate Star Review can supply independent stars, likes or both. The optional FansPaysite theme supports live light/dark/system presentation.

Administrators can configure video formats, conversion settings, watermark options, upload limits and review choices. Embed and playlist tools remain available under their native access rules. See the Documentation menu for shortcode and player options.

= Upload, record, review and publish =

The optional [Media Capture plugin](https://wordpress.org/plugins/video-posts-webcam-recorder/) gives creators one upload/record/review entry. Check destination explains current native requirements before the first handoff. Creators can correct a blocked requirement and retry the retained source; uncertain earlier saves need recovery rather than another automatic creation.

New shared-workflow videos normally become review drafts. Direct publishing requires the administrator's explicit setting, current native permission and playable media. Background preparation retains originals and reports status or retry needs. Creators and authorized staff can review private drafts without granting anyone another creator's source ownership.

With configured private storage and local tools, generate private posters and bounded trailers, review them, then separately approve selected public copies. Approval of the full video does not automatically approve promotional assets. Previously shared public copies cannot be recalled. WordPress privacy export/erasure and optional finished-job retention cover workflow records while retaining native content, purchases and original media.

= Optional access, memberships and advertising =

MicroPayments can provide supported item purchases, creator subscriptions and explicitly assigned site memberships. Compatible new member content can use optional calendar or elapsed-day release rules. Native publication/password, watch/playlist and channel requirements still apply; an expired or refunded membership does not authorize playback. Unselected ordinary videos retain standalone behavior.

Configure VAST or Google IMA when advertising fits your site. Ad tags, provider eligibility and visitor privacy/consent need their own review. Other optional integrations include Broadcast Live Video for channel archives and the recorder plugins for captured posts or comments.

= Hosting and protected media =

Video management runs on your WordPress site. FFmpeg and appropriate codecs/resources are needed for conversion, generated snapshots, previews, watermarks and HLS segmentation. Upload size, PHP/process timeouts, storage, memory and proxy/CDN settings must suit the actual media workload.

Page or player restrictions do not protect an openly reachable original or HLS origin. Private progressive delivery needs configured storage outside public web roots and aliases, trusted local FFmpeg/FFprobe where required, and working cron for background preparation. Existing public originals are not moved or made private automatically. Private HLS/CDN delivery, migration of older sources and universal codec/device compatibility are not included. See the access and private-media FAQs before deployment.

= External Service Dependencies =
Video management and playback run on the site’s configured WordPress hosting. Processing features require compatible local FFmpeg configuration.

Advertising is disabled until an administrator supplies an ad tag. With Google IMA selected, the visitor's browser loads Google's IMA SDK from https://imasdk.googleapis.com/ and requests ads from the configured ad tag. These requests can send IP address, browser/device information, referring/page URLs, ad identifiers and playback/ad interaction events to Google and the configured advertising provider. Configure the site's consent/privacy choices before enabling ads. Google requires the SDK to be loaded from its own domain. [IMA service terms](https://developers.google.com/interactive-media-ads/docs/sdks/html5/client-side/terms), [Google privacy policy](https://policies.google.com/privacy).

The VAST option contacts the administrator-configured advertising endpoint from the visitor's browser instead of loading the IMA service. That provider's terms, privacy policy, tracking and eligibility depend on the selected endpoint. Optional HLS/streaming servers likewise receive playback requests, IP/browser details and requested media URLs. The site operator configures these services and their policies; no provider account is created automatically by this plugin. Optional payment plugins communicate with their own selected providers under their respective documentation.

Bundled UI/player scripts and fonts load locally. Fomantic's remote Twemoji image mappings use native Unicode glyphs instead, so selecting an emoji or flag does not request a third-party image. Native glyph appearance varies by platform. Source/build/license references are in interface/semantic/SOURCE.txt and video-js/SOURCE.txt.


= Optional VideoWhisper support connection =

Open **Video Share VOD → Connect** to connect an existing VideoWhisper contact or register a new one. Confirm using the emailed code. If VideoWhisper Updater already verified the website, you can choose its account instead. Setup runs directly in Video Share VOD. The optional connection prefills support requests and provides shortcuts to previous conversations after CRM sign-in.

VideoWhisper CRM is an optional external service for registration and account-linked support. The Connect screen opens without contacting the CRM before connection. Clicking **Load registration form** sends the product identifier to [VideoWhisper CRM](https://consult.videowhisper.com/) to retrieve the configured form. Submitting the form with consent sends the site URL, product identifier, contact name and email, and the answers you enter. Email code confirmation sends the code to the CRM. A connected administrator can enter a support message and choose whether to include VideoWhisper plugins or all installed plugins and the active theme. VideoWhisper CRM receives the message, this website and plugin identifier, and the selected names, versions and activation statuses. The private review shows the assigned department and its fields before the administrator submits a conversation. An administrator can disconnect in Connect to end future status checks. See the [privacy policy](https://www.videowhisper.com/view.php?p=Privacy+Policy) and [terms of use](https://www.videowhisper.com/view.php?p=Terms+of+Use).

VideoWhisper may offer eligible sites time-limited access to separate services or add-ons. The offer shows its availability, duration and what happens at expiry before you accept. The service offer creates no paid subscription and does not install any add-on. The features included in this directory product continue after the offer ends.

= Reviewed editorial suggestions =

Use Agent assistance to preview a clearer title and excerpt. With Site Manager 1.27.0 or later and the separately enabled content review/write tools, choose **Create private WordPress review**, open its before/after comparison and approve the exact fields there. The proposal expires after ten minutes and does not itself update content. Changed items and revoked permissions require a fresh review. Read-only agent advice never grants saving or publishing authority; each plugin remains usable without Site Manager. SEO uses the active provider and its separate Site Manager review workflow.

= Localization =
This release is English-first and includes a current translation template, with no bundled translated locale catalogs. The old generic English PO/MO from 2017 are not a complete locale and are retained outside the release as development history. Existing WordPress.org/community or site-supplied language packs may still translate some messages. Video.js supplies its own player-language resources; those do not establish full plugin translation coverage. Future bundled translations may be generated and reviewed by AI agents and should be reviewed for the site's use, especially access, billing and consent wording.


= Build and review with less guesswork =

Use native editor blocks with presentation presets and category search. Find an editable video by title, check its approved public artwork, then test playback and viewer access separately. Existing native video IDs remain supported. Optional Site Manager tools read permitted publication guidance or prepare plain-text editorial suggestions for review. They cannot save, publish, approve or change access. Each plugin remains independently usable.


= Optional OTT catalog =

Choose the OTT Streaming Service recipe to review draft catalog and private-library pages. In Catalog and discovery, separately enable the catalog, mixed movie/series watchlist, optional private history, local tag/genre suggestions and approximate seven-day trending. These tools also work with other recipes. Set content type, publisher age guidance/advice and genres in each native video editor. Series use existing ordered playlists and the highest episode guidance; any unrated episode makes the series unrated.

Publisher guidance is a browsing aid, not an official classification, parental lock or age verification. Numeric age filters exclude unrated items. Native access is rechecked for every rendered title. History is opt-in, site/account-scoped, bounded to 100 titles and clearable through its own controls and WordPress privacy tools. Trending counts approximate qualified remembered plays, not page loads or verified audience. A per-site derived index supports paginated discovery beyond the former initial catalog window. Existing catalogs prepare in bounded batches; initial results remain available while preparation completes. Every displayed title is checked against current native content and viewing permissions. Use Catalog and discovery to rebuild derived data after an importer bypasses native WordPress hooks. Existing MicroPayments bookmarks and Short Drama progress have separate controls. No recommendation service receives this data.

= Streaming catalog editor block and layouts =

Insert **Streaming catalog** in the page editor. Choose OTT showcase (Justified), Video library (Cards) or Compact collection, then save a layout, page size and optional visitor layout controls. Use one Streaming catalog per page; filters and pagination apply to that catalog. The preview explains the structure without loading private account data or media. Open the page as an intended viewer to check its actual catalog. Existing OTT shortcodes keep the Cards default; use `[videowhisper_ott layout="justified" perpage="24" select_layout="1"]` for an explicit alternative.

Mixed video/series discovery uses the five native layouts, optional accessible rating summaries and current watchlist controls. Filters, layout links and previous/continue navigation work without JavaScript. Paging links are bound to the current site, viewer and filters; changed content or a different account may require starting again. A bounded permission scan can show an empty portion with a continue link when many candidates are unavailable. Derived index data contains source title/filter metadata and approximate daily counts, never purchase receipts, media paths or private history/watchlists. Suggestions read only the current viewer's available saved/history tokens locally.

== Installation ==

1. Install and activate Video Share VOD, then open **Video Share VOD > Site setup**.
2. Review your listing, upload and publishing choices. Configure local FFmpeg and suitable storage when using conversion or generated media features.
3. Upload or import a small supported video. Use the generated pages or documented shortcodes to add listings and playback.
4. Test as an authorized viewer and contributor. Configure optional recording, ratings or membership integrations separately, following their requirements.

== Screenshots ==

Screenshots show authentic plugin interfaces with demo content. Short Drama viewing uses credited footage from Tears of Steel by the Blender Foundation (CC BY 3.0). Other screens use fictional samples. Optional integrations and the FansPaysite theme are shown where noted.

1. Video Cards with labelled Fomantic controls, native editing links and optional membership/rating integrations.
2. The video library and sidebar labels respond to FansPaysite dark mode.
3. Justified video presentation with compact layout choices, star ratings and likes.
4. Short Drama viewing with a wide player, episode thumbnails, a collapsible list and optional autoplay.
5. An unentitled visitor sees an access notice and an explicitly public promotional poster.
6. Find a Short Drama series in the native editor and preview its seasons without loading media or changing purchases.
7. Private poster and trailer review requires explicit, separate public-use approval.
8. Paginated OTT discovery in Justified layout with type, genre, publisher age-guidance filters, native ratings and watchlist controls. Fictional generated demo artwork; guidance is not official classification or parental control.
9. Guided site setup with twelve visual recipes including OTT, reviewed starter drafts, page editing and a launch checklist.
10. Private movie/series watchlists and explicitly enabled watch history, with clear controls to stop remembering or clear history. Fictional demo content.
11. Streaming catalog editor block with reusable presets, layout, page-size and visitor controls. Structural previews load no media or private viewer data.
12. The mobile Short Drama player fits the original aspect ratio and keeps the episode list available below.
13. Short Drama episode cards in Discover show linked series names and episode positions.
14. An individual episode page shows its position and links back to the public series above the player.

== Documentation ==
* [Video Site Plugin Homepage](https://videosharevod.com)
* [Installation tutorial](https://videosharevod.com/features/quick-start-tutorial/)
* [WordPress.org support](https://wordpress.org/support/plugin/video-share-vod/)

= Shortcodes =
* videowhisper_videos playlist="" perpage="" perrow="" - Video list.
* videowhisper_recent_series limit="4" - Shelf of recently added public series, with up to eight cards.
* videowhisper_upload playlist="" category="" owner="" - Upload form.
* videowhisper_player video="0" - Video player.
* videowhisper_preview video="0" - Preview only.
* videowhisper_player_html source="" source_type="" poster="" width="" height="" - HTML file player.
* videowhisper_embed_code source="" source_type="" poster="" width="" height="" - Embed code HTML player.

For more details see Video Share VOD - Documentation menu after installing plugin.

== Demo ==
[Live Video Site Demo](https://demo.videosharevod.com/) | [Short Drama series and episode listings](https://shortdrama.videosharevod.com/discover/)

Use **Site setup** to explore twelve included recipes: Generic Video Site, Short Drama, OTT Streaming Service, Creator Memberships, Education and Tutorials, Fitness and Wellness, Faith and Community, Gaming and Esports, Films and Documentaries, Video Podcasts and Interviews, Cooking and Practical Skills, and Music and Performances. Each recipe offers reviewed starter drafts and a launch checklist. Recipes are included in this plugin; optional recording, ratings and payment providers have their own setup and requirements.


== Frequently Asked Questions ==

= How do I import a private batch of episodes? =

Open **Video Share VOD > Import Inbox** and follow **Set up the private inbox**. Your host supplies two separate absolute paths outside all public web paths and aliases. Set `VW_VOD_IMPORT_INBOX` and `VIDEOWHISPER_PRIVATE_MEDIA_ROOT` in `wp-config.php`. On multisite, give each site its own `site-{id}` subfolder under the inbox. WordPress needs read access to the inbox and read/write access to the protected media directory.

Transfer complete H.264 MP4 files and wait for each transfer to finish. Review and queue up to eight files and 256 MB per batch, subject to your WordPress per-file limit. The job uses WordPress cron and retains your original. In **Assign drafts to a series**, select completed imports, set the episode positions, and confirm the preview. New series start private. Existing series keep their order and the added videos stay drafts. Use the native editors to review any future publication, pricing and public preview. Access-controlled playlists are managed separately in their native editors.

= Site setup and Short Drama =

Individual episode pages show the episode position and link to its public series when the current viewer can watch it. Normal publishing and purchase rules apply.

Open **Video Share VOD > Site setup** to choose any of the twelve included site recipes, including OTT Streaming Service. Review the recipe and optional starter pages before saving. An optional upload draft uses existing upload permissions. A recipe-specific launch checklist links the next setup steps. Missing pages are created as drafts; edit and publish them in WordPress when ready. Existing pages and their edits, menus, homepage, permissions, payment offers and provider settings are retained. Recipes choose page presentation; formal courses, live broadcasts and paid offers require their own optional integration setup.

For Short Drama, upload/import videos and assign them to a native playlist. Open **Video Share VOD > Short Drama**, choose the playlist, search its videos by title, add episodes and use Move up, Move down or Remove to arrange up to 200 videos. An episode-ID field remains available without JavaScript. Choose up to four genres and add a season heading to the starting episode of each season (up to 24 headings). Headings move with that episode; the flat episode order and individual access rules remain authoritative. Explicitly choose whether the series name, introduction, seasons and genres appear publicly. The directory supports title search and genre filters. Add `[videowhisper_short_drama]` to a page for the series directory, or `[videowhisper_short_drama series="123"]` for a specific playlist. The portrait viewing frame contains the native player with previous/next links and an episode list. Swipe left for the next episode or right for the previous episode on the player area or gesture strip. The gesture strip also accepts arrow keys; native player controls and vertical page scrolling remain available. It preserves the media's aspect ratio; it does not crop or transcode landscape files into portrait video.

Each episode retains its own publication, password, watch/playlist, membership and purchase checks. Hidden or locked episode titles and source URLs are not exposed in this viewer. Locked published episodes link to their native page for access and any existing MicroPayments purchase choices. No prices, free-episode grants or purchases are created by series setup. Episode changes reload the native page and recheck access. There is no automatic advance or cross-episode preload. For wallet prices, use the separate reviewed first-N-free pricing assistant described below. Use a cache configuration that respects WordPress private/no-cache responses and test guest/member access before launch.

= Short Drama editor blocks =

Insert **Short Drama series** to find an existing series by title, or **Short Drama discovery** to show a catalog with an initial genre/search, page size and optional visitor filters. Save a new draft before loading editor data. An existing series ID remains supported. Administrators can open the native series editor to review episode order, seasons, visibility and prices. Other document editors can choose public series; unlisted series remain limited to permitted administrators.

Previews show series details, season groups and up to 20 safe episode labels, or public discovery cards. They load no media and change no views, ratings, purchases or watch progress. Actual viewer access can differ from the editor's account; test the page as the intended viewer. Navigation/filter links are scoped to the block position on that page. Put viewing blocks in a post or page, including synced blocks referenced there; unsupported template/archive contexts stay inert. Personalized output requires private cache headers before output begins. Existing shortcode pages remain supported. Reordering blocks can change the target of an older block-navigation link.

With Rate Star Review enabled in VOD settings, an accessible episode can show its native rating summary and a link to rate or review it on the native episode page. Locked or unpublished episodes do not expose the summary or a rating form through the series viewer. Rating and review permissions remain owned by Rate Star Review; enabling a block does not change them.

= Reviewed Short Drama episode prices =

With MicroPayments active, save the series order and seasons, then use **First-N-free pricing assistant** on that series. Choose the entire series or one season, how many initial episodes have no wallet price, and whether to keep or explicitly set prices for the remaining episodes. **Review episode prices** makes no changes. Check each current/reviewed price and the native catalog-label refresh, then choose **Apply reviewed episode prices**. A review expires after 15 minutes and is bound to the site, administrator and session. Changed order, seasons, prices or stored access settings require a fresh review. New episodes need their own review.

Free refers only to the MicroPayments episode wallet price. Publication, passwords, watch/playlist permissions and other access rules continue to apply. Episodes using subscriptions, site memberships, role restrictions, product/myCRED pricing, ambiguous price metadata or unrecognized legacy flags are skipped. Native boolean paid/premium labels derived from a positive wallet price are refreshed as shown in the review. Existing purchases, their expiry dates, balances, transaction records and access durations are retained. Prices commit together on supported transactional database tables; a failed write rolls back. This assistant does not publish episodes or make purchases.

= Optional Short Drama watch progress =

Signed-in viewers can choose **Remember my watch progress**. Video Share VOD then stores the last episode, playback position, completion state and update time for up to 50 recent series on that account on this site. Guests are not tracked. Playback memory is separate from purchases and from the optional MicroPayments saved-content library; enabling it does not grant access or start a payment.

Open a series to continue its currently accessible remembered episode. Choose **Resume at** to seek to its remembered position, **Start this series over** to reset that series, or **Stop remembering and clear progress** to remove all remembered Short Drama positions and turn memory off. Expired access, passwords, changed media and unavailable episodes do not become playable through a saved position. Position updates require a qualified full-media identity and the native player; ads and unrecognized playback sources are excluded. Saves occur during playback and on pause/end/navigation; leaving the page uses a best-effort final update. Playback memory needs JavaScript, while the preference/clear forms also work without it.

WordPress Tools > Export Personal Data includes this account's Short Drama progress. Erase Personal Data removes watch positions and retains a disabled preference to prevent older open pages from restoring them. Purchases, membership grants, media and other users' progress are retained. Watch progress is not sent to an external service.



= Does Short Drama require a paid plugin or a particular theme? =

No. Basic series organization, the directory and episode viewing work in Video Share VOD alone. A compatible WordPress theme can display the shortcode pages. MicroPayments is optional for its existing paid content and membership workflows; configure and test those separately. Making a series public only publishes its series name/introduction in the catalog and never unlocks its videos. Disabling a payment provider does not make retained paid episodes free.

= How do searchable categories and editor presets work? =

Native category dropdowns include initial choices and the current selection. Type at least two characters to search the site's public WordPress category API, with up to 20 matches per request. Categories outside the initial 100 remain searchable. Searches do not create categories. Existing creator, playlist and access filters still apply. If remote search fails, the control returns to its loaded native category list and retains the selection. Editor presets change presentation and visitor controls; they retain creator, category and access selections.

= Can an agent publish or change access through the new assistance tools? =

No. Optional Site Manager integration offers permission-scoped readiness reports and plain-text title, excerpt or SEO review proposals. Proposals are not saved. Review accepted suggestions in the native editor or active SEO plugin. The tools do not publish, approve, modify prices or memberships, expose full originals or change permissions. Existing site, role, personal and exact connection approvals remain required. Private native PHP abilities do not add a direct public REST shortcut. Installing the content plugin does not automatically connect an AI service or transmit content to an AI provider.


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

* Q: What does video processing require from my host?
A: Processing needs available FFmpeg with the required input/output codecs, adequate CPU/memory, storage and execution time. HLS playback also needs correctly served playlists/segments and a compatible player. Test upload, proxy and caching limits with the actual media you intend to publish.

* Q: What exactly is VOD?
A: Video On Demand allow users to select and watch/listen to video or audio content when they choose to, rather than having to watch at a specific broadcast time. For more details see https://videosharevod.com/video-on-demand/ .

* Q: How does a VOD site generate income?
A: By selling access to individual videos, subscriptions / membership to access all or bundled content and advertising.

= Which additional membership and origin checks apply? =

Player, generated manifest, playlist and embed responses also check the current MicroPayments read-only entitlement helper and associated paid-channel access when enabled. Stored paid-content restrictions remain unavailable if a required entitlement provider is absent or cannot verify them. Public paid-video posters remain available as previews; unpublished videos, videos with unmet passwords and unauthorized private videos do not expose preview posters.

Application access checks do not make ordinary upload files or an external HLS origin private. Configure independent origin protection for private media, including HLS child playlists and segments. Previously delivered public URLs and bytes cannot be revoked by hiding a page or player.

MicroPayments must provide its read-only content entitlement helper for protected item purchases and creator tiers. Keep the supplying plugin active; deactivating it does not publish retained paid media. Direct myCred Sell Content restrictions stored on video posts are not supported by the media authorizer in this release and remain unavailable, including for a user with another role grant. Use MicroPayments item purchases or creator subscriptions instead; existing sale records are retained.

Paid Broadcast channel access supports the native myCred Sell Content add-on with one default point type, manual channel offers and a verified site-local log. Current timed and lifetime receipts are checked, while expired or removed receipts do not grant video access. Shared network logs, additional payment types, missing modules and unverified native contexts remain unavailable. Do not move or duplicate historical receipts between sites to bypass this requirement. These checks do not purchase, renew, issue refunds or settle payments.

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

= 3.15.11 =
* Add a private Import Inbox for server MP4 files, administrator-reviewed draft creation and batch-to-series assignment in a confirmed episode order.
* Show eligible viewers the linked series name and episode position on individual native video pages.
* Provide a versioned PHP contract for native draft assignment reviews and confirmation.

= 3.15.10 =
* Add a recently added series shelf for homepages and other pages with the `[videowhisper_recent_series]` shortcode.
* Show linked public series names and episode positions beside eligible video titles in standard listings and streaming discovery. Draft and password-protected videos are excluded from episode counts.
* Link discovery cards to the designated Short Drama catalog when one is configured, including sites using plain permalinks.

= 3.15.9 =
* Use readable playlist and episode URLs on a designated Short Drama catalog page with pretty permalinks. Existing viewing links remain supported.
* Fit the Short Drama player to the footage, add a collapsible episode list, and let viewers opt into playing the next available episode.
* Review server folder access and source retention in Import and Server settings. Editors can save per-video license and attribution details and choose their display policy in Players settings.

= 3.15.8 =
* Security: protect internal video paths and confine original, converted and HLS file cleanup to verified media. Older originals without a verified ownership record are retained when their posts are permanently deleted.

= 3.15.7 =
* Organize Connect into Account and Support tabs, add an existing-code sign-in form, and make registration choices easier to review.

= 3.15.6.1 =
* Update the reviewed WordPress 7.2 compatibility metadata.

= 3.15.6 =
* Write a support message in Connect and review the assigned department, its fields and selected plugin information in the VideoWhisper support app before sending.

= 3.15.5 =
* Load the selected VideoWhisper CRM registration form on request in Connect.

= 3.15.4 =
* Load the shared built-in Connect client for email sign-in, registration and support.
* Use text links in the Connect reminder.

= 3.15.3 =
* Connect, register and open contextual support directly from Video Share VOD.
* Use text links to open, snooze or dismiss the Connect reminder.

= 3.15.2 =
* Security: Require authorization for archived video management and restrict import and deletion to eligible files in configured directories.
* Site administrators can delete archive originals. Channel managers can copy their channel's VideoWhisper recordings into the video library. Use the administrator import screen for other archive filenames.

= 3.15.1 =
* Add optional Connect settings for contextual support and eligible account offers. The separately installed CRM Connection companion handles the consented connection.

= 3.15.0 =
* Free: indexed mixed video/series discovery with bounded preparation and permission rechecks, filter-aware pagination, and administrator repair after bulk imports.
* Free: Streaming catalog editor block with saved layout presets, native listing layouts, keyboard focus and compact metadata improvements.
* Document all twelve included setup recipes; retain existing pages, access rules, purchases, expiry and private-library choices.


= 3.14.0 =
* Add the reviewed OTT streaming recipe, reusable catalog features, publisher age guidance, content types and genre filters.
* Add a private mixed video/series watchlist, optional account history, local tag/genre suggestions and approximate seven-day remembered-play trending. Existing native access, purchases and progress remain authoritative.

= 3.13.0 =
* Add guided site-type cards and setup steps, focused episode/pricing/page tabs, explanatory labels and local pricing presets that still require exact administrator review.
* Add access-aware public thumbnails, clearer episode position and discovery return/reset controls with Fomantic icons.
* Add native Short Drama series and discovery blocks, searchable series selection and document-authorized read-only editor previews.
* Keep block navigation independent on pages with multiple blocks; preserve native media/purchase gates and optional watch progress.
* Show optional Rate Star Review summaries and a native review link only for accessible episodes.

* Add an administrator-reviewed first-N-free wallet-pricing assistant for a saved series or season, retaining purchases and other access rules, with stale-review checks and transactional rollback.
* Add up to 24 season headings, four genres per series, and catalog search/genre filters.
* Expand setup to eleven site recipes, an explicitly reviewed upload draft and a tailored launch checklist. Fix missing draft creation when WordPress has a current global page.

* Add a searchable, paginated episode picker with accessible add/remove/reorder controls and a retained manual ID fallback.
* Add touch swipe and keyboard episode navigation through the same native access checks.
* Add optional private account watch progress, resume/reset/clear controls, stale-request protection and WordPress privacy export/erasure.
* Add reviewed site-type recipes with optional draft starter pages and retained existing configuration.
* Add standalone Short Drama series on native playlists, explicit public series visibility, ordered episodes, portrait playback and native access/purchase navigation.
* Remove an unconditional conversion-hosting warning from already playable public players; administrators retain native hosting and processing settings.

= 3.12.0 =
* Add an optional handoff from editorial previews to Site Manager’s private native WordPress review. Review title and excerpt changes before applying; content body, publication, access, approvals and media stay native. Requires separately enabled Site Manager review/write tools; read-only tools do not gain write permission.


= 3.11.0 =
* Build pages with searchable native category controls and practical presentation presets. Public category search reaches beyond the initial choices and keeps a native fallback when search is unavailable.
* Choose VOD players by video title with permission-filtered lookup and approved public artwork; existing video IDs remain supported.
* Optional read-only Site Manager readiness and editorial-proposal tools, private native abilities and a guided administrator review screen. Existing role, personal and connection grants remain required.
* Preserve existing shortcodes, access, purchases, content approval and original media.


= 3.10.0 =
* Native Video sharing catalog and Video Share VOD player blocks, with layout/filter controls and safe read-only editor previews.
* Shared video listing renderer provides initial cards for the catalog block while retaining existing shortcode/AJAX behavior and native access.
* Site-first presentation and updated banners explain building a complete video-sharing site for one or many contributors.

= 3.9.2 =
* Added clearer Fomantic layout/filter icons, translated hover help and accessible names.
* Kept title/tag search independent when multiple video listings share a page. Native viewing, purchases, previews and originals are unchanged.
* Refreshed the workflow banner and current layout screenshots.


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

= 3.15.6 =
Connected administrators can write a support request and review its department and optional plugin details before sending it.

= 3.15.0 =
Paginated streaming discovery and saved catalog layouts. Preparation runs in bounded batches; existing content, purchases, expiry and viewing rules are retained.

= 3.13.0 =
Adds Short Drama setup, seasons/genres, editor blocks, optional watch progress and reviewed prices. Existing purchases and native access rules are retained. Test your intended viewers after upgrading.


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
