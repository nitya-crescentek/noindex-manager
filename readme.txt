=== NoIndex Manager ===
Contributors:      nityasaha
Tags:              noindex, seo, robots, search engines, meta
Requires at least: 5.9
Tested up to:      7.0
Requires PHP:      7.4
Stable tag:        1.0.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Easily hide any page, post, product, or custom post type from search engines with a single checkbox — no coding required.

== Description ==

**NoIndex Manager** gives you fine-grained control over which content search engines can index, all from within the familiar WordPress interface.

= Key Features =

* **Per-post checkbox** — A "Hide from search engines" checkbox appears directly in the editor sidebar (works with both the Classic Editor and the Block Editor).
* **Quick-toggle in post lists** — Flip the noindex state right from the Posts, Pages, or Products list table without opening the post. One click and it's done.
* **Bulk edit support** — Select multiple posts and set their noindex state in one go using WordPress's built-in Bulk Edit panel.
* **Taxonomy-level control** — Mark entire categories, tags, or any custom taxonomy terms as noindexed. Every post assigned to that term automatically inherits the noindex meta tag.
* **Admin bar badge** — A red "Noindexed" badge appears in the admin bar on the front end when you're viewing a noindexed page, so you always know a page is hidden without checking the source code.
* **Configurable robots directive** — Choose between `noindex` (hide but still follow links) or `noindex, nofollow` (hide and don't follow links) as your site-wide default.
* **Post type control** — Enable the noindex checkbox on any combination of public post types: pages, posts, WooCommerce products, or any custom post type registered on your site.
* **Auto-noindex password-protected posts** — Optionally instruct search engines to ignore password-protected content automatically.
* **Lightweight** — No external dependencies, no tracking, no bloat. A clean robots `<meta>` tag is all that gets added to your pages.

= How It Works =

When a post is marked as noindexed, NoIndex Manager outputs a standard robots meta tag in your page's `<head>`:

`<meta name="robots" content="noindex">`

This instructs well-behaved search engine crawlers (Google, Bing, and others) not to include the page in their search results.

= Use Cases =

* Hide thank-you pages and landing pages from search results
* Keep draft or staging content invisible while it's being prepared
* Noindex WooCommerce products that are out of stock or discontinued
* Exclude internal documentation or member-only content from Google
* Remove seasonal or temporary pages from search results without deleting them

= Compatibility =

NoIndex Manager works alongside major SEO plugins. If you already use Yoast SEO, Rank Math, or All in One SEO, you may want to manage robots tags in one place only to avoid duplicate meta tags.

== Installation ==

1. Upload the `noindex-manager` folder to the `/wp-content/plugins/` directory, or install it directly from the WordPress Plugin Directory under **Plugins → Add New**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Settings → NoIndex Manager** to choose which post types and taxonomies to enable.
4. Open any page or post and look for the **Search Engine Visibility** box in the editor sidebar.

== Frequently Asked Questions ==

= Does this plugin guarantee my page won't appear in Google? =

The plugin outputs the correct robots meta tag as specified by Google and other search engines. However, search engines are not required to honour this tag and may have already indexed a page before the tag was added. For new pages it works immediately; for previously indexed pages, Google will typically de-index them within days to a few weeks.

= Will this conflict with Yoast SEO / Rank Math / AIOSEO? =

NoIndex Manager outputs its own `<meta name="robots">` tag. If another SEO plugin also outputs a robots tag for the same page, both tags will be present in the HTML. Most crawlers will apply the most restrictive directive, so having both `noindex` tags should not cause issues, but it is cleaner to manage robots directives in one plugin only.

= Does it work with the Block Editor (Gutenberg)? =

Yes. The checkbox appears in the editor sidebar panel under **Search Engine Visibility** for all enabled post types.

= Does it work with WooCommerce products? =

Yes. Go to **Settings → NoIndex Manager**, enable the `product` post type, and the checkbox will appear on every product edit screen.

= Can I noindex an entire category? =

Yes — enable **Taxonomy NoIndex** in the settings, select the taxonomies you want to control (e.g. Categories), then edit any category and check **Hide posts in this term from search engines**.

= What happens to my data if I uninstall the plugin? =

The uninstall routine removes all plugin settings and all per-post and per-term meta data stored by NoIndex Manager. Your posts and pages are not affected.

== Screenshots ==

1. The "Search Engine Visibility" meta box in the Block Editor sidebar.
2. Quick-toggle button in the Pages list table.
3. Bulk Edit panel with the noindex dropdown.
4. Admin bar badge on a noindexed page.
5. NoIndex Manager settings page.
6. "Noindex this term" checkbox on a category edit screen.

== Changelog ==

= 1.0.0 =
* Initial release.
* Per-post noindex checkbox (Classic & Block Editor).
* Quick-toggle in post list tables.
* Bulk edit support.
* Taxonomy-level noindex control.
* Admin bar badge with reason breakdown.
* Configurable robots directive (noindex / noindex, nofollow).
* Post type selection in settings.
* Auto-noindex password-protected posts option.
* Clean uninstall routine.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
