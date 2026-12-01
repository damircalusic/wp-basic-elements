=== WP Basic Elements ===
Contributors: WebKreativ
Tags: optimization, cleanup, performance, admin, disable
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=AJABLMWDF4RR8&source=url
Requires at least: 6.9
Tested up to: 7.1
Stable tag: 6.1.0
Requires PHP: 8.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Disable unnecessary WordPress features, clean up your markup, and simplify the admin. Everything is opt-in — nothing changes until you say so.

== Description ==
WP Basic Elements gives you full control over the features WordPress loads by default. Disable what you don't need, clean up the front-end markup, and streamline the admin interface — all from a single, modern settings page.

Every option is **off by default**. You choose exactly what to disable, nothing more.

= What you can do =

* **Admin Bar** — Remove individual items like the WP logo, New Content, Customize, Updates, Comments, Search, and more
* **Dashboard Widgets** — Hide Welcome Panel, At a Glance, Activity, Site Health, Quick Draft, WP Events & News, WooCommerce and Yoast widgets
* **Admin Footer** — Replace the left footer text, and replace or hide the right footer text
* **User Profile** — Hide profile fields (Rich Editing, Color Scheme, Application Passwords, etc.), remove individual contact methods (Facebook, Instagram, LinkedIn, Twitter/X, and more), or turn off Application Passwords completely
* **Comments** — Disable the entire comment system with a single toggle, and optionally hide Settings > Discussion
* **Gutenberg Editor** — Turn off Welcome Guide, Fullscreen Mode, Focus Mode, Distraction Free Mode, and Top Toolbar
* **Meta Tags & Head Cleanup** — Remove the generator tag, oEmbed links, shortlinks, REST API links, RSS feed links, emojis, and pingbacks/trackbacks
* **REST API** — Optionally restrict access for non-logged-in users, with a configurable whitelist

= Why WP Basic Elements? =

* Lightweight — no bloat, no frameworks, no external dependencies
* Opt-in only — safe to activate on any site without side effects
* Modern UI — clean settings page with sidebar navigation and toggle switches
* Translatable — ships with 10 languages out of the box
* Secure — all output escaped, all input sanitized

== Installation ==
1. Upload the `wp-basic-elements` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Settings > WPBE Elements**
4. Enable the options you need and save

== Translations ==
WP Basic Elements plugin can be translated to any language. Currently available translations are listed below.

* English
* Swedish (sv_SE)
* Norwegian Bokmål (nb_NO)
* Serbian (sr_RS)
* Danish (da_DK)
* Croatian (hr)
* German (de_DE)
* Polish (pl_PL)
* Italian (it_IT)
* Spanish (es_ES)
* French (fr_FR)

== Frequently Asked Questions ==
= Will this break my site? =
No. Every option is off by default. Nothing changes until you explicitly enable a feature.

= Where are the settings? =
Go to **Settings > WPBE Elements** in your WordPress admin.

= Can I use this with WooCommerce? =
Yes. WooCommerce REST API endpoints and dashboard widgets are handled separately so you can safely disable what you don't need without affecting your store.

= How do I report a bug or request a feature? =
Use the [support forum](https://wordpress.org/support/plugin/wp-basic-elements/) on wordpress.org.

== Changelog ==
= 6.1.0 =
* Security: a trailing or double comma in the REST API whitelist created an empty entry that opened every REST route to logged-out visitors. Empty and too-broad entries are now removed when saving and ignored when checking
* Security: whitelisted REST endpoints now have to match the start of the route (case-insensitive) instead of appearing anywhere in it
* Security: with the REST API restriction on, logged-out visitors could still reach routes that are not whitelisted through embedded responses (?_embed, for example user details through the Media endpoint) and batch requests. Every route that is dispatched is now checked
* Fixed REST API whitelist entries being changed or dropped on every save on sites with a custom REST prefix
* The default whitelist entry for /wp-json/wp/v2/media is now described as public read access to the media library (it never allowed uploads)
* REST API restriction is now an opt-in setting ("Restrict REST API to logged-in users"). Sites that already used WP Basic Elements keep it switched on after updating; new installs start with it off
* REST API whitelist entries can be separated by commas or line breaks, and are normalized to /wp-json/... paths
* Added the wpbe_rest_api_error filter; the old disable_wp_rest_api_error filter still works but is deprecated
* Fixed PHP warning "foreach() argument must be of type array|object, null given" logged on every admin-ajax.php and admin-post.php request when "Disable Comments Entirely" is on; the Comments menu item is now removed on admin_menu instead of admin_init
* Fixed "Disable Comments Entirely" not removing comment support from post types (WordPress re-added it on init); it now also closes pingbacks/trackbacks and redirects the single comment edit screen
* New option: "Also hide Settings > Discussion" in the Comments section (off by default). It removes and redirects the Discussion settings page when comments are disabled; note that the avatar settings live on that page
* New option: "Disable Application Passwords" in the User Profile section (off by default). It turns the feature off completely, not just the profile field
* "Toggle All" never switches the two options above, because they can lock out apps or hide settings
* Text domain changed from "wpbe" to "wp-basic-elements" so translations from translate.wordpress.org are loaded. Custom translation files named wpbe-{locale}.mo (for example made with Loco Translate) must be renamed to wp-basic-elements-{locale}.mo
* Fixed Focus Mode, Distraction Free Mode and Top Toolbar options in Gutenberg having no effect since WordPress 6.5
* The Gutenberg options no longer overwrite each user's own editor preferences: they apply while the option is on, without saving anything, so turning an option off brings back every user's own choice. They apply as the editor opens (no more flash of the Welcome Guide or fullscreen mode), and Welcome Guide and Top Toolbar now also cover the site editor, the widgets editor and the Customizer
* Fixed the bundled translations not being loaded
* Fixed emoji removal in the admin, and removed emojis from oEmbed embeds as well
* Fixed trackback support removal missing post types registered late on init
* Removed the Windows Live Writer Manifest option; WordPress no longer outputs this tag since 6.3
* Removed an unused emoji DNS-prefetch filter
* Settings page: tabs and Toggle All keep working when browser storage is blocked
* Settings page: keyboard navigation and screen reader support for the section tabs
* Settings page: follows the user's admin color scheme, works in Windows High Contrast mode, loads a right-to-left stylesheet for RTL languages, and stacks the navigation on small screens
* Fixed REST API whitelist entries matching longer routes: entries now match whole path segments ("/wp-json/wp/v2/media" no longer matches "/wp-json/wp/v2/mediafoo"), and pasted URLs from sites in a subdirectory or with a custom REST prefix are converted correctly
* Fixed "Disable Comments Entirely" still showing existing comments in block themes (also on pages loaded through admin-ajax), the Latest Comments block (including the "Recent Comments" heading of WordPress's default sidebar), the Recent Comments widget (hidden, but kept in its sidebar), comment feeds, the REST API, and WooCommerce product reviews (the All Reviews, Reviews by Product and Reviews by Category blocks, the Store API, review ratings in shop pages and rating blocks, the Recent Product Reviews and Filter Products by Rating widgets and blocks, "Sort by average rating" (shops that sort by rating by default use the default sorting instead), and the reviews in product structured data for search engines). Widget areas no longer keep an empty "Recent Comments" title or widget box behind. Only users who can edit posts can still read comments through the REST API. Comment counts in admin screens such as WooCommerce > Reviews are unaffected
* Fixed "Disable Comments Entirely" and "Pingbacks & Trackbacks" closing comments, pingbacks and WooCommerce product reviews on every post, media item or product saved on its edit screen or with Quick Edit while they were on. Each post now keeps its own setting, so turning the option off again restores it
* Fixed hidden User Profile fields being reset on every profile save (front-end toolbar, color scheme, rich editing, syntax highlighting, comment shortcuts, and Yoast SEO's author settings). The fields are now hidden with CSS instead of removed from the form, so they no longer flash on screen either
* "Yoast SEO Settings" in User Profile no longer also hides Yoast's admin notices on the profile screen
* Removed contact methods are now also left out of Yoast SEO's author schema (sameAs). The stored values are kept
* Removed the AIM, Yahoo IM and Jabber contact method options; WordPress no longer has these fields since 3.6
* Fixed a possible fatal error on user saves when another plugin passes an unexpected value to the contact methods filter
* "Disable Comments Entirely" now also keeps each post's settings when a draft is autosaved in the classic editor, keeps the pingback setting of pages and media, hides ratings in WooCommerce blocks that load products in the browser (such as All Products), no longer says "Sorted by average rating" to screen readers, removes the Comments item from the toolbar, and leaves rating sorting in the WooCommerce REST API alone
* "Pingbacks & Trackbacks" now also stops outgoing trackbacks, and the classic editor's "Allow trackbacks and pingbacks" checkbox is saved again when only this option is on
* Fixed the network activation on multisite: it now only prepares the sites of its own network, keeps the REST API restriction on sites that already used the plugin, and no longer loops over every site at once on large networks
* Fixed the bundled translations not loading when the plugin is installed as a must-use plugin
* Uninstalling now also removes the settings of 5.x versions (wpbe_settings)
* "Hide Right Footer Text Entirely" now also hides a custom right footer text
* Fixed the "Pingbacks & Trackbacks" option still accepting incoming trackbacks and sending outgoing pingbacks
* Fixed "Disable Application Passwords" not covering code that logs users in before WordPress finishes loading
* Fixed upgrades from 6.0.x: sites that never saved the WPBE settings now also keep the REST API restriction switched on. Only new installs start with it off
* Removed the Adjacent Posts option (WordPress no longer outputs these links since 5.6) and the WooCommerce Sales and Recent Orders widget options (WooCommerce no longer has these widgets)
* Removed the redundant /wp-json/wc/store/ and /wp-json/wc/v3/ default whitelist entries; /wp-json/wc/ already covers them
* Uninstalling on a multisite network now removes the settings from every site
* Settings page: unique ids for the Save buttons, labels and legends for screen readers, warnings linked to their toggle, a clearer active tab, and better Windows High Contrast support
* Settings page: option groups are announced by screen readers, toggle switches and text fields meet WCAG contrast, every section can be reached without JavaScript, the remembered tab no longer flashes in after loading, animations follow the "reduce motion" setting, fields don't make iOS zoom in, and the page has the standard admin margins and notice placement
* Settings page: arrow keys follow the reading direction in right-to-left languages, and browser shortcuts such as Alt+Left are no longer captured
* Release builds use locked dependency versions
* Code quality: stricter input handling in settings sanitizers, wp_parse_url(), type declarations, hooks only added when an option is enabled, and the plugin now loads on init

= 6.0.1 =
* Fixed settings page showing every section expanded on load; now only the first section is open
* Fixed REST API whitelist not matching proxied requests (e.g. PayPal's wc-ajax frontend request) by detecting the actually dispatched rest_route; also fixes plain-permalink (?rest_route=) requests
* Added PayPal endpoints (/wp-json/wc-ppcp/ and /wp-json/paypal/) to the default REST API whitelist
* Fixed incorrect PHPDoc return type on MetaTags::get_options() that triggered a static-analysis error in the settings page

= 6.0.0 =
* Complete rewrite of plugin
* New modern settings UI with sidebar navigation, toggle switches, and per-section cards
* "Toggle All" button in each section to quickly enable/disable all options
* Active tab persisted via localStorage across page loads and saves
* All translation strings escaped with esc_html__ or esc_attr__
* All output properly escaped (esc_html, esc_attr, wp_kses_post)
* $_SERVER['REQUEST_URI'] sanitized with sanitize_text_field(wp_unslash())
* JSON in inline scripts hardened with JSON_HEX_TAG | JSON_HEX_AMP flags
* wp_redirect changed to wp_safe_redirect for internal redirects
* Added option to hide Right Footer Text Entirely: removes the right side completely
* Improved whitelist field for custom REST API endpoints accessible to non-logged-in users
* Made a default whitelist displayed in collapsible details section
* Added, Danish, Croatian, German, Polish, Italian, Spanish, French languages
* Modified English, Swedish, Norwegian and Serbian languages

= 5.4.5 =
* Tested with WordPress 6.8.2
* Escaped all translatable text

= 5.4.4 =
* Tested with WordPress 6.7.0

= 5.4.3 =
* Tested with WordPress 6.4.0
* Small fix of comments in code

= 5.4.2 =
* Added GZIP compression option in Core section
* Fixed variable bug on wpbe_disable_wp_file_mods option
* Fixed a whitelist check for wpbe_disable_wp_rest_api namespaces
* Small design fixes for input fields
* Update of language files

= 5.4.1 =
* Fixed some styling of the settings in admin

= 5.4.0 =
* Major redesign and refactoring of code
* Improvements of Code documentation
* Added the ability to disable updates of Core, Plugins and Themes in the Wordpress Admin via DISALLOW_FILE_MODS
* Added the ability to disable Gutenberg Top toolbar mode
* Added the ability to disable Gutenberg Distraction free mode
* Added the ability to disable Gutenberg Spotlight mode
* Removed option to add a menu sidemenu option of the plugin
* Removed option for disabling WP notifications in Admin
* Modified and improved the Gutenberg JS to be non-dependent on jQuery
* Modified and improved the Profile JS to be non-dependent on jQuery
* Update of language files
* Tested with WordPress 6.2.0

= 5.3.0 =
* Tested with WordPress 6.1.1
* Fixed CSRF injection vulnerability
* Update of language files

= 5.2.15 =
* Added more options to remove from the user profile in admin
* Fixed bug with website url not removing from user profile
* Modified the functionality for removing elements from admin profile page
* Update of language files

= 5.2.14 =
* Fixed better check of WP Rest API namespaces that needs to be whitelisted when disabling Rest API for non-leogged in users

= 5.2.13 =
* Fixed bug with JS and CSS files

= 5.2.12 =
* Comp check with WordPress 5.7.2
* Added possibility to whitelist WP Rest API namespaces for specific reasons
* Update of language files

= 5.2.11 =
* Made sure that the unserialize function gets data to prevent Warnings

= 5.2.10 =
* Small redesign and better user experience
* Added possibility to disable auto updates of plugins and themes
* Fixed code comments to macth functions what they really do

= 5.2.9 =
* Made sure that comments stylesheet properly gets disabled

= 5.2.8 =
* Added Gutenberg options
* Added removal of generator tag for Product Filters plugins
* Fixed better translations
* Comp check with WP 5.5

= 5.2.7 =
* Added donation link for patreon
* Modified readme.txt
* Fixed translations

= 5.2.6 =
* Tested with WordPress 5.4.0
* Fixed so xmlrpc_rsd_apis is disabled in <head> with other Rest API links
* Fixed so WP Rest API is disabled for non loggedin users due to security
* Fixed better translations of some settings
* Changed minimum required WP version to 4.7 due to Rest API filter function

= 5.2.5 =
* Bug: Fixed a bug where wp_mail() would break if the plugin was active and no email was set in the options

= 5.2.4 =
* Added option to the Core section to disable WP Cron
* Added option to the Core section to disable automatic updating of WordPress and plugins
* Added option to the Core section to enable removal of image edits to save space on the server
* Fixed so Disable pings also inlcudes disabling of self pinging
* Updated translations

= 5.2.3 =
* Fixed Bug with WP languages not beeing removed on backend on profile page
* Fixed simple WP Editor's to the admin footer section

= 5.2.2.1 =
* Bumped a quote sign that may have caused some issues on some installs

= 5.2.2 =
* Redesigned the interface
* Fixed Emoji filter callback
* Fixed javascript improvements
* Fixed styling improvements
* Fixed better html in admin
* Cleaned the html output
* Improved naming and translations

= 5.2.1 =
* Fixed language bug where languages would not load correctly

= 5.2.0 =
* Made index file silenced
* Created a new main index file
* Major redesign of the code and improvements programatically
* Created new section Gutenberg (will be supported in the near future)
* Created new section Plugins (will list options for major plugins only)
* Removed ability for shortcode support in text widgets due to new WP HTML Widget support by default
* Removed WP Editor for textareas shortly (will be back in the near future)
* Improved shortcode support to excerpts
* Improved disabling of Emoji's
* Added more WordPress options
* Updated Swedish translation
* Added Norwegian translation

= 5.1.2 =
* Simplified the code and reduced calls against WordPress functions
* Added more options to WP Users section
* Fixed a styling bug with tables

= 5.1.1 =
* Wrapped <tr> within <tbody> due to unexpected behavior in some cases

= 5.1.0 =
* Removed unnecessary code
* Removed GZIP compression (it would break sites on some servers and it should not be neccessary if the server is configured properly)
* Removed plugin checkups, want to keep it simple to WordPress deafult and to major plugins only
* Removed Jabber, AIM checks from WP Users section (Non deafult wordpress)
* Added disabling of website url on users profile
* Improved registering of settings
* Major redesign of the layout
* Moved disabling of Emojis to WP Head section
* Updated text domain for langauges
* Updated Swedish, English language
* Tested on latest WordPress 5.1

= 5.0.4 =
* Enqueue of style
* Tested on latest WordPress 4.9.1

= 5.0.3 =
* Added option in WP Core to remove REST API links in header
* Added option in WP Core to remove WP Oembed discovery links in header
* Added option in WP Users section to disable Facebook url
* Added option in WP Users section to disable Twitter username

= 5.0.2 =
* Added ABSPATH to check if the files are called directly or not
* Small bug fixes

= 5.0.1 =
* Fixed a bug with translation files
* Fixed some misspelling in the code
* Fixed a properly preparation for localization of languages
* Added Swedish translation

= 5.0.0 =
* Added WP Editors for changing admin footer texts
* Restyled the interface
* Better optimisation of plugin code
* Refactored the uninstall process so all the options are deleted in the DB on uninstall
* Merged some options into one for better optimisation

= 4.0.3 =
* Added option in WP Users section to disable WordPress language chooser

= 4.0.2 =
* Improvement of Emoji disabling

= 4.0.1 =
* Bug fix of WP-Zoom dashboard removal

= 4.0.0 =
* Added option in WP Dashboard to remove WP-Zoom dasbhoard latest reviews
* Major refactoring of the code for better optimisation

= 3.0.8 =
* Added option in WP Dashboard to remove WooCommerce latest reviews
* Tested on latest WordPress 4.4
* Removed unused code snippets

= 3.0.7 =
* Added option in WP Core to remove q-Translate-X generator meta tag

= 3.0.6 =
* Small text changes
* Added option in WP Admin Toolbar section to remove WP Customize
* Added option in WP Admin Toolbar section to remove WP Edit

= 3.0.5 =
* Font color change
* Added option in WP Core to disable Emoji icons if not in use
* Added option in WP Dashboard to remove Yoast SEO Posts overview

= 3.0.4 =
* Small renaming of labels
* Added option in WP Core section to add shortcode capability for manual excerpts
* Added option in WP Core section remove Plugin, WordPress and Themes update notifications for non-admins
* Added option in WP Admin Toolbar section to remove WP Sitename
* Added option in WP Admin Toolbar section to remove WP New Content

= 3.0.3 =
* Added option in WP Dasboard section do remove BuddyPress Right Now meta-box
* Removed plugin image at plugins section

= 3.0.2 =
* Added new section WP Dashboard
* Update of POT file for translations

= 3.0.1 =
* Compatibility fix

= 3.0 =
* Major redesign of the interface
* Corrections of the comments in the code
* Corrections of the english language in interface
* Added the possibility to remove NextGen Gallery link in the admin toolbar
* Added serbian translation thanks to [Ognjend Djuraskovic](https://www.firstsiteguide.com/)
* Added icon on plugins section
* Update to Readme.txt

= 2.1.9 =
* Added new section WP Mail
* Added new tool in WP Admin Toolbar / Plugins section
* Removed unused code snippet
* Update on Readme.txt file

= 2.1.8 =
* Removed WPB Elements from admin sidebar and put it in the Settings region
* Added an option to display the WPB Elements in the main admin menu instead
* Update on Installation text
* Small optimisation of code

= 2.1.7 =
FIX: Plugin URI was wrong

= 2.1.6 =
* Added new section WP Users with new cool tools

= 2.1.5 =
* Added ability to remove Yoast SEO from admin toolbar

= 2.1.4 =
* New WP Optimisation tools added
* New WP Toolbar tools added
* Added Plugins sub category for WP Toolbar tools
* Readme.txt updated

= 2.1.3 =
* Updated tags
* Updated information
* FAQ section updated
* New WP Optimisation tools added
* Information button added

= 2.1.2 =
* Better version control in code
* Removed unused code snippets
* Interface improvement
* .POT file added to language folder

= 2.1.1 =
* Changelog improvement
* License URI added
* Version number incremented

= 2.1 =
* Small update to interface

= 2.0 =
* New interface
* Uninstall file added
* Description update
* Tags update
* Donation Link added

= 1.0 =
* Initial release

== Upgrade Notice ==
= 6.1.0 =
Security fixes for the REST API restriction. The restriction is now a setting; existing sites keep it on. Options that no longer did anything were removed. Text domain is now "wp-basic-elements": rename custom wpbe-{locale}.mo files.

= 6.0.0 =
Complete rewrite. All settings have been reset — please visit Settings > WPBE Elements to re-configure your preferences after updating.
