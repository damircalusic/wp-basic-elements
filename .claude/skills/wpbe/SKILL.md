---
name: wpbe
description: Triggers when working with the WP Basic Elements (WPBE) plugin — covers bootstrap, the Section pattern, the Settings page, option names, assets, translations and coding conventions.
disable-model-invocation: false
---

# WP Basic Elements Plugin Conventions

## Plugin architecture

One namespace with its own autoloader (no Composer autoload at runtime):

- `WPBE\` → `classes/`

Bootstrap flow: `wp-basic-elements.php` defines constants, registers the autoloader and the activation hook (`WPBE::activate`) → `WPBE::instance()` (singleton in `classes/WPBE.php`). Its constructor adds the few hooks that must exist before `init` (`AdminUserProfile::register_early_hooks()`, which uses no translations) → on `init` priority 0 it calls `load_plugin_textdomain()`, runs one-time upgrades (`WPBE::upgrade()`), then instantiates `Settings\Settings` and `Optimization\Optimization`. `Optimization` instantiates every section class.

`init` runs after every plugin, `plugins_loaded` and the theme (`after_setup_theme`), so this is later than the old `plugins_loaded` start. Keep priority 0: Comments hooks `widgets_init`, which core fires at `init` priority 1, and hooks added during `init` at a higher priority (the 999 callbacks) still run in the same pass. Do not split it into "plugin on `plugins_loaded`, translations on `init`": constructors call translated option lists, which triggers the WP 6.7 early-translation notice.

Everything loads on `init` (not `plugins_loaded`) because the static option methods call `esc_html__()`, and WP 6.7+ warns about translations loaded before `init`. Consequences: work that must cover all post types runs on `init` priority 999; admin-only core hooks (e.g. emoji in `wp-admin/includes/admin-filters.php`) are added after `init`, so remove them on `admin_init`; never call `remove_menu_page()` outside `admin_menu` (`$menu` is null on admin-ajax/admin-post).

Every PHP file starts with `defined( 'ABSPATH' ) || die();` (`uninstall.php` checks `WP_UNINSTALL_PLUGIN` instead).

## Constants

Defined in `wp-basic-elements.php`:

- `WPBE_VERSION` — plugin version (keep in sync with the plugin header, `readme.txt` Stable tag and `package.json`)
- `WPBE_URL` / `WPBE_PATH` — plugin directory URL/path (trailing slash)
- `WPBE_BASENAME` — `plugin_basename( __FILE__ )`
- `WPBE_RELATIVE_PATH` — relative path, used by `load_plugin_textdomain()`
- `WPBE_BUILD_URL` / `WPBE_BUILD_PATH` — `build/` URL/path

## The Section pattern

Each feature lives in `classes/Optimization/Section/`: `AdminBar`, `AdminDashboard`, `AdminFooter`, `AdminUserProfile`, `Comments`, `Gutenberg`, `MetaTags`, `REST`.

1. The constructor reads `(array) get_option( 'wpbe_{name}', [] )` and adds hooks **only** for options that are enabled. Everything is opt-in; nothing changes until the user saves a setting.
2. A `public static` method returns the available options — the single source of truth used by both the section and `Settings` to render the UI and sanitize. Names vary by section: `get_options()` (AdminFooter, Comments, MetaTags, REST), `get_removable_items()`, `get_removable_widgets()`, `get_removable_profile_fields()`, `get_removable_contact_methods()`, `get_disableable_features()` (Gutenberg, and AdminUserProfile for "Disable Application Passwords"), `get_option_keys()`. Comments and AdminUserProfile features return `label` + `description` (+ `skip_toggle_all`), and Settings links each description to its checkbox with `aria-describedby`. Options that can lock people out or hide settings get `data-wpbe-no-toggle-all` on their checkbox so "Toggle All" skips them. REST also has `get_default_whitelist()` and `parse_whitelist()`.
3. Instance methods perform the actual WordPress modifications.

Options arrays are keyed by option key with `label` (already escaped via `esc_html__()`) and, where needed, `type`:

```php
public static function get_options(): array {
    return [
        'hide_version' => [
            'label' => esc_html__( 'Hide WordPress Version', 'wp-basic-elements' ),
            'type'  => 'checkbox',
        ],
    ];
}
```

## Settings page

`classes/Settings/Settings.php` registers everything with the Settings API:

- Page: `add_options_page()` under Settings, slug `wpbe-settings` (`PAGE_SLUG`), capability `manage_options`
- Option group: `wpbe_settings_group` (`OPTION_GROUP`)
- `register_settings()` calls one private `register_{section}_settings()` per section, each doing `register_setting()` (type `array`, `sanitize_callback`, default `[]`), `add_settings_section( 'wpbe_{section}_section', … )` and `add_settings_field()`
- Per section: `sanitize_{section}( mixed $input ): array`, `render_{section}_section()` (description paragraph) and `render_{section}_field()` (inputs named `wpbe_{section}[key]`)
- Sanitizers return a fresh array built from known keys only; checkboxes become `1`/`0`
- `render_settings_page()` outputs a sidebar nav + tab panels from `$wp_settings_sections` (ARIA tabs: `{section}-tab` / `{section}-panel` ids, roving tabindex); `assets/js/admin.js` switches tabs (click + arrow/Home/End keys, persisted in localStorage inside try/catch) and handles "Toggle All". The footer and REST sections are excluded from Toggle All by section id in `render_settings_page()`
- The admin stylesheet is enqueued with `wp_style_add_data( 'wpbe-admin', 'rtl', 'replace' )` so the generated `admin-rtl.css` loads for RTL languages; colors use `var(--wp-admin-theme-color)`
- Plugin row links (Settings, Donate) via `plugin_action_links_{WPBE_BASENAME}`

## Option names

All in `wp_options`, all deleted by `uninstall.php`:

`wpbe_admin_bar`, `wpbe_admin_dashboard`, `wpbe_admin_footer`, `wpbe_admin_user_profile`, `wpbe_comments`, `wpbe_gutenberg`, `wpbe_meta_tags`, `wpbe_rest_api` (`restrict` toggle, since 6.1.0), `wpbe_rest_api_whitelist`. Uninstall also deletes `wpbe_settings` (all settings of 5.x, never read since 6.0) on every site and the network option `wpbe_network_activated` on every network.

REST API: the restriction is opt-in via `wpbe_rest_api['restrict']`. The option is created once: `WPBE::activate()` (runs on a new install or manual activation; core reactivates updated plugins silently, so not on updates) creates it with restrict 0, and on network activation for every site of the current network (restrict 1 for a site that already had the plugin activated on its own; `wp_initialize_site` covers sites added later). A network activation also sets the network option `wpbe_network_activated` (`WPBE::NETWORK_ACTIVATED_OPTION`); on a large network (`wp_is_large_network()`) the site loop is skipped and `upgrade()` uses that flag to treat each site like a new install on its first request. `WPBE::upgrade()` on `init` creates it with restrict 1 when it is still missing, which only happens on a site updated from before 6.1.0, where the restriction was always on. Exception: when loaded from the must-use plugins folder (never activated), a missing option means a new install, so restrict 0. Sites with any stored `wpbe_*` option always get 1. The whitelist is stored as a comma-separated list normalized by `REST::parse_whitelist()` (commas or line breaks, cut after the REST prefix so subdirectory installs and custom `rest_url_prefix` work, stored as `/wp-json/...`, empty and namespace-less entries dropped) and matched case-insensitively on whole path segments: the route must equal the entry or continue it with `/`. Never reintroduce substring or plain prefix matching: an empty or short pattern would open every route. `parse_whitelist()` must be idempotent (it runs on every save, twice on the first): it cuts at the first REST prefix found in the path. The restriction checks `rest_authentication_errors` (the requested route) and `rest_pre_dispatch` (every dispatched route, which covers `?_embed` and batch sub-requests); keep both.

Options are public contract: sites in the wild have them saved. Never rename or remove a key without asking the owner (see `docs/memory/owner/feedback_ask_before_uncertain_removals.md`).

## Assets and build

Webpack extends `@wordpress/scripts` (`webpack.config.js`):

- Entries auto-generated from `assets/scss/*.scss` and `assets/js/*.js`; output to `build/css/` and `build/js/`
- Files prefixed with `_` are partials (not compiled on their own)
- `build/` is gitignored
- Admin CSS/JS are enqueued only on the WPBE settings page (`settings_page_wpbe-settings`), versioned from the generated `.asset.php`
- The stylesheet entry also emits an empty `build/css/admin.js`; `.distignore` keeps it out of the release
- ESLint 9 reads only `eslint.config.js` (extends `@wordpress/scripts/config/eslint.config.cjs`); `fast-glob` is a declared devDependency because `webpack.config.js` requires it
- The settings page works without JavaScript (all panels stacked under `body.no-js`); the remembered tab is restored by an inline script printed right after the tabs (`Settings::get_tab_restore_script()`), not by `admin.js`, so it doesn't flash

## Translations

Text domain `wp-basic-elements` (must equal the wordpress.org slug, or translate.wordpress.org language packs don't load; it was `wpbe` before 6.1.0). Files in `languages/`: `wp-basic-elements.pot` plus `wp-basic-elements-{locale}.po/.mo/.l10n.php` for da_DK, de_DE, es_ES, fr_FR, hr, it_IT, nb_NO, pl_PL, sr_RS, sv_SE. WordPress checks `wp-content/languages/plugins/` first and falls back to the bundled files via `load_plugin_textdomain()`.

Display-only filters must never end up saved. Two traps found in 6.1.0 audits: (1) never filter another plugin's settings (e.g. `option_woocommerce_enable_reviews`) to hide output — WooCommerce registers widgets based on it, and REST/AJAX widget saves drop unregistered widgets permanently; hide the output itself instead (rating HTML, blocks, structured data). (2) The `sidebars_widgets` filter in Comments only applies while a public page renders (after `template_redirect`, not admin/AJAX/REST/cron/CLI), because core writes the widget list back during widget saves and after theme switches. (3) Never remove a form field to hide it: WordPress saves a missing field as a default (`edit_user()` resets profile options, `_wp_translate_postdata()` and Quick Edit write `comment_status`/`ping_status` as "closed"). Profile rows are hidden with an inline stylesheet (`wpbe-user-profile`), never removed. When Comments or MetaTags remove comment/trackback support, they register the post type with `Optimization\DiscussionStatus::keep()` (removing comment support keeps `ping_status` too, since the Discussion box holds both checkboxes), which puts the stored status back on edit-screen (`editpost`, skipped when `advanced_view` shows the Discussion box was on screen), Quick Edit (`inline-save`) and classic-editor autosave (`heartbeat` with `DOING_AUTOSAVE`) saves only, through `wp_insert_post_data` and, for attachments, `wp_insert_attachment_data` (other admin-ajax saves such as WooCommerce's importer must still be able to change it); WooCommerce writes products straight to the database during `save_post`, so Comments resets `reviews_allowed` on `woocommerce_admin_process_product_object`. (4) Gutenberg never calls `core/preferences` `set()` (that saves to user meta for good): it switches the disabled preferences off in the preloaded `{prefix}persisted_preferences` read (`get_user_metadata`, admin non-REST requests, current user only, `_modified` bumped so the server copy beats localStorage) and puts the user's stored values back on save (`update_user_metadata`). (5) Never filter WooCommerce rating getters (`woocommerce_product_get_average_rating`): the data store rebuilds the stored `rated-N` visibility terms from them. Hide ratings in output (rating HTML, blocks, Store API responses via `rest_post_dispatch`).

The `wpbe_` prefix stays for options, hooks, CSS classes and handles; only the text domain changed.

- `npm run i18n` — regenerates the POT, updates every `.po`, then compiles `.mo`, `.l10n.php` and `.json`
- After running it, fill empty `msgstr ""` entries in the `.po` files you were asked to translate, then run `npm run i18n` again to compile

## Coding conventions

- PHPCS: WordPress-Core (`phpcs.xml`) with short arrays, short ternary and non-Yoda conditions allowed; `testVersion` 8.4+
- PHP 8.4+, WordPress 6.9+
- Type declarations on parameters and return types
- All translatable output uses `esc_html__()` / `esc_attr__()` / `esc_html_e()` / `esc_attr_e()` — never bare `__()` or `_e()`
- All output escaped at the point of render
- Run `composer phpcs` (or `vendor/bin/phpcs --standard=phpcs.xml <files>`) on changed files; never run `phpcbf` over the whole tree unasked

## Common workflows

### Adding a new section

1. Create `classes/Optimization/Section/NewSection.php`: constructor reads `get_option( 'wpbe_new_section' )` and hooks conditionally; add a static options method
2. Instantiate it in `classes/Optimization/Optimization.php`
3. In `classes/Settings/Settings.php`: add `register_new_section_settings()` (and call it from `register_settings()`), `sanitize_new_section()`, `render_new_section_section()`, `render_new_section_field()`
4. Add `wpbe_new_section` to `uninstall.php`
5. Add the feature to `readme.txt`
6. Run `npm run i18n`

### Adding an option to an existing section

1. Add the key to the section's static options method
2. Hook it in the section constructor behind `! empty( $options['key'] )`
3. Make sure the sanitizer keeps the new key (all sanitizers build from the static method, so this is automatic; `sanitize_admin_footer()` uses each option's `type`)
4. Run `npm run i18n`

### Releasing a version

Every committed fix or change bumps the version (patch for bug fixes) in the plugin header, `WPBE_VERSION`, `readme.txt` (Stable tag + a new changelog entry), `package.json` and the `languages/wp-basic-elements.pot` header, in the same commit. See `docs/memory/owner/feedback_version_bump_and_changelog.md`.

What ships is everything except the paths in `.distignore` (`build/` and `assets/` do ship). Deployment to wordpress.org is `.github/workflows/deploy.yml` (10up WordPress Plugin Deploy): it builds the assets and runs only when the owner publishes a GitHub Release; the tag (`v6.1.0` → `6.1.0`) must match `Stable tag` and the plugin `Version`. Agents never publish releases or touch SVN.
