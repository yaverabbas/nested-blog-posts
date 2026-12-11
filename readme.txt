=== Nested Blog Posts ===
Contributors: wwhry
Donate link: https://github.com/yaverabbas
Tags: nested posts, hierarchical posts, parent child posts, SEO friendly URLs, nested permalinks
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enable parent/child hierarchy for standard Posts and generate nested permalinks like /parent/child/ (unlimited depth).

== Description ==

Nested Blog Posts makes the built-in **Posts** post type behave more like **Pages**:

* Adds a **Parent** dropdown to Posts.
* Generates hierarchical permalinks like `/parent/child/` (supports unlimited depth).
* Routes nested URLs correctly so you don’t get 404s or forced redirects to `/child/`.
* Keeps the admin Posts list in normal WordPress order: newest first, paged. A tree view is one click away in settings.
* Adds a **Parent** column and a **Top-level / Child posts** filter to the admin Posts list.
* `[nested_breadcrumbs]` shortcode: Home, parent posts and the current post as links.
* **Child Posts** block and `[nested_child_posts]` shortcode: list the child posts of a post, up to 5 levels deep.
* Optional BreadcrumbList structured data for child posts (leave off if your SEO plugin already adds it).
* Optional 301 redirect from old short URLs (`/child/`) to the nested URL (`/parent/child/`).
* Bulk action to remove the parent from many posts at once. Use Bulk Edit to set a parent on many posts.
* **Post tree** screen (Posts > Post tree): drag and drop posts to reorder or nest them.
* `[nested_siblings]`, `[nested_prev_next]` and `[nested_tree]` shortcodes for sibling links, previous/next links and a full tree menu.
* **Hierarchy tools** (Posts > Hierarchy tools): hierarchy check, permalink rebuild, export and import of the hierarchy as JSON.

This plugin does not contact external servers and does not collect user data.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/nested-blog-posts/` directory, or install the plugin through the WordPress plugins screen.
2. Activate **Nested Blog Posts** through the 'Plugins' screen in WordPress.
3. Go to **Settings → Nested Blog Posts** and ensure it’s **Enabled**.

== How to use ==

1. **Enable the plugin** (Settings → Nested Blog Posts → Enabled).
2. **Create a Parent blog post** (a normal Post).
3. **Create a Child blog post** and set its **Parent** in the editor sidebar (Post → Parent).
4. To create a deeper tree, set the new post’s **Parent** to the previous child.
   Example: `/parent/child/grandchild/`
5. If you disable the feature later, the plugin automatically refreshes rewrite rules and WordPress will fall back to normal post behavior.

== Frequently Asked Questions ==

= Will my old /child/ URLs still work? =
Yes. WordPress will typically redirect old single-level URLs to the new hierarchical permalink.

= Can this conflict with Pages or taxonomies? =
It can if you use the exact same path for a Page or taxonomy route. The plugin will not override a published Page at the same full path, but you should avoid slug collisions.

= My newest posts are not at the top of the admin Posts list =
Fixed in 1.1.0. The list now uses normal WordPress order (newest first). If you prefer the tree view, turn it on in Settings → Nested Blog Posts.

= How do I list a post's children on the page? =
Add `[nested_child_posts]` to the parent post. Options: `order="date|title|menu_order"`, `depth="1-5"`, `title="In this series"`, `id="123"`.

= How do I show breadcrumbs? =
Add `[nested_breadcrumbs]` to a post or to your theme template with `do_shortcode()`.

= How do I debug? =
As an admin, add `?wwhry_nbp_debug=1` to a nested URL and check the response headers in DevTools → Network.

== Changelog ==

= 1.1.0 =
* Fix: admin Posts list shows newest posts first again, with normal paging. Tree view is optional.
* New: Parent column and Top-level / Child posts filter in the admin Posts list.
* New: Child Posts block, plus `[nested_breadcrumbs]` and `[nested_child_posts]` shortcodes.
* New: optional BreadcrumbList structured data for child posts.
* New: optional 301 redirect from old short URLs to the nested URL.
* New: bulk action to make posts top-level.
* New: Post tree screen with drag and drop.
* New: sibling, previous/next and tree shortcodes.
* New: hierarchy check, permalink rebuild, JSON export and import.
* Tested with WordPress 7.2.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.0 =
Admin Posts list is back to newest first. Adds breadcrumbs, child post lists and a Parent column.

= 1.0.0 =
First public release.
