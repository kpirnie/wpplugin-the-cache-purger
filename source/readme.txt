=== The Cache Purger ===
Contributors: kevp75
Donate link: https://paypal.me/kevinpirnie
Tags: cache, cache purging, purge cache, caching, performance
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.3.67
License: MIT
License URI: https://opensource.org/license/mit

Automatically purge every server-side cache on your WordPress site — plugins, hosting environments, PHP, memory stores, and CDNs — all from one place.

== Description ==

**The Cache Purger** takes the headache out of cache management. Instead of juggling a dozen different cache-clearing buttons across your stack, this plugin hooks into WordPress actions and fires them all at once — automatically, on a schedule, or with a single click from the admin bar.

It covers the full spectrum: popular caching plugins, managed hosting environments, PHP-level caches (OPcache, APC, WinCache), server-level caches (Nginx, Varnish, PageSpeed), in-memory stores (Redis, Memcache, Memcached), and external CDN/WAF APIs (Cloudflare, Sucuri, Fastly).

**Every purge is configurable.** Choose which cache types to include, which WordPress events should trigger a purge, and which specific posts, pages, CPTs, or field groups to exclude. You can also run purges on a WP Cron schedule, or kick one off manually via WP-CLI.

= What Gets Purged =

**Caching Plugins**

Flying Press, SiteGround Optimizer, Nginx Helper, LiteSpeed Cache, Cachify, Autoptimize, Fast Velocity Minify, WP Rocket, Swift Performance, Comet Cache, Hummingbird, WP Fastest Cache, WP Super Cache, W3 Total Cache, Hyper Cache, WP-Optimize, Cache Enabler, NitroPack, Divi, Elementor, WP REST Cache, and more.

**Hosting Environments**

WP Engine, Kinsta, GoDaddy Managed WordPress, Pantheon, Bluehost, Cloudways (Breeze), SiteGround, RunCloud, SpinupWP.

Some of these rely on the host's companion plugin being installed. Check with your provider if you're unsure.

**Server & PHP Caches**

Zend OPcache, APC/APCu, WinCache, XCache, Nginx (fastcgi/proxy cache), PageSpeed Module, Varnish, static file caches.

**Memory Stores**

Redis, Memcache, Memcached — with support for remote servers, authentication, per-database flushing, and prefix/key-scoped clearing.

**CDN & WAF APIs**

Cloudflare (full cache purge via API token), Sucuri WAF, Fastly CDN.

**WordPress Built-In**

Object cache, options cache, transients, persistent object cache.

= Purge Triggers =

Configure purges to fire automatically on any combination of the following WordPress events:

* Post save / update / trash
* Page save / update / trash
* Custom Post Type save / update / trash
* Taxonomy / term save / delete
* Category save / delete
* Menu save / delete
* Widget save / delete
* Customizer save
* GravityForms form save / trash *(requires GravityForms)*
* Advanced Custom Fields field group save / trash *(requires ACF)*
* WooCommerce settings save *(requires WooCommerce)*
* Plugin activation / deactivation
* Core / plugin / theme updates and WordPress database upgrades
* Plugin settings save *(this plugin's own settings page)*

Exclusion lists are available for posts, pages, CPTs, GravityForms forms, and ACF field groups — so you can carve out anything that shouldn't trigger a purge.

= Additional Features =

* **Admin toolbar** — Select **Cache Purger > Purge the Cache** to clear the selected cache groups.
* **Purge log** — Optional logging of every purge action to a private log file outside the web root, viewable directly in the settings UI with a one-click clear.
* **Scheduled purges** — WP Cron / Action Scheduler integration with any built-in schedule.
* **Scheduled log clearing** — Keep your log file tidy on its own schedule.
* **Export / Import settings** — Move your configuration between sites in seconds.
* **Multisite aware** — Cannot be network-activated by design; activate per-subsite for granular control.

== Installation ==

1. Download the plugin, unzip it, and upload to your site's `/wp-content/plugins/` directory.
   * Alternatively, upload the zip directly via **Plugins > Add New > Upload Plugin**.
   * Or search for "The Cache Purger" in the WordPress Plugin Repository and install from there.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Cache Purger** in your admin menu to configure settings.

**Requirements:** PHP 8.2 or higher. WordPress 6.2 or higher.

== Frequently Asked Questions ==

= Why would I need this plugin? =

If you find yourself manually clearing caches in multiple places after every site update — or if you want to automate that process entirely — this plugin handles it all from one settings screen. It's especially useful on sites with complex stacks: a CDN in front, a caching plugin active, and a server-level cache underneath.

= Which cache types are purged by default? =

On a fresh install, Plugin Caches, WordPress Caches, Server Caches, and Memory Caches are all enabled. API/CDN caches (Cloudflare, Sucuri, Fastly) are opt-in, since they require API credentials.

= How do I set up Cloudflare, Sucuri, or Fastly purging? =

Go to **Cache Purger > API/Server Settings**, enter your credentials, and make sure "API Caches" is included in your **Caches To Purge** selection on the Settings tab.

= How do I configure remote Redis, Memcache, or Memcached servers? =

Also under **API/Server Settings**. Enable the relevant toggle, then add your server IP(s), port(s), and any authentication or database details. Multiple servers are supported.

= Can I exclude specific posts or pages from triggering a purge? =

Yes. When you enable purging for posts, pages, or CPTs, an exclusion selector appears below it. Any content selected there will be ignored when saved or updated.

= How do I run a manual purge? =

Choose **Cache Purger > Purge the Cache** in the admin toolbar. The plugin clears the groups selected under **Caches To Purge**.

= Why can't this plugin be network-activated on a multisite? =

By design. Activating per-subsite gives each site its own independent configuration, which is almost always what you want in a multisite environment.

= How do I purge PageSpeed or Varnish behind Cloudflare? =

Set `TCP_PURGE_ORIGIN_HOST` in `wp-config.php` to a DNS hostname that resolves directly to your origin and has a trusted HTTPS certificate. The server must accept requests for the public site Host header. Without this setting, the plugin skips these server purges when the site responds through Cloudflare.

= Where is the purge log stored? =

The plugin stores logs in a private site-specific directory under the system temporary directory by default. Set `TCP_PRIVATE_LOG_DIR` in `wp-config.php` to use an existing writable directory outside the web root for persistent logs. Enable **Log Purge Actions?** on the Settings tab, then open **Purge Log** to view or clear it. To clear it on a schedule, use **CRON Settings**.

== Screenshots ==

1. Settings — General purge configuration and trigger options
2. Settings — GravityForms and ACF options (shown when those plugins are active)
3. API/Server Settings — Remote Redis, Memcache, Memcached, and CDN/WAF API keys
4. CRON Action Settings — Scheduled purge and log clearing configuration
5. The Purge Log — Live log viewer with manual clear button

== Changelog ==

= 2.3.67 =
* Fix: Purge caches after WordPress database upgrades.
* Security: Display purge logs as escaped text to prevent PHP execution.
* Security: Move purge logs outside the web root and migrate existing logs to private storage.
* Security: Limit file purges to the WordPress cache directory and skip symbolic links to prevent deletion of WP Super Cache plugin files.
* Security: Verify TLS and disable redirects for PageSpeed and Varnish purge requests. Sites behind Cloudflare can configure a direct origin hostname.
* Update: Correct the Composer support and issue URLs.
* Update: Adopt the MIT license and add GitHub contribution, security, funding, issue, and pull request templates.
* Docs: Update both readmes and the in-plugin documentation. Remove instructions for the retired WP-CLI command.

= 2.3.59 =
* Fix: Stop the file purge from deleting the WP Super Cache plugin directory
* Fix: redis connect/auth/select and catch throwables in the redis purge
* Fix: the pagespeed header detection so the purge actually runs
* Fix: Send the varnish purge Host header using the correct HTTP API key
* Fix: Guard the nginx cache globs against a false return
* Fix: Keep the php cache slug list intact across multiple purges in one request
* Fix: Render the activation and notice markup and correct the PHP version checks
* Fix: Clean up all options, transients, scheduled actions, and logs on uninstall
* Fix: Prefix the purge flag transient and clear it once the long purge finishes
* Fix: Unschedule the recurring purges when their settings are turned off
* Fix: Respect the logging setting when writing the exceptions log
* Fix: Gate the admin bar log purge node to manage_options
* Fix: Correct the mangled exclude option names in the documentation
* Fix: Prepare the transient purge query
* Fix: Purge site transients alongside the standard ones
* Fix: Silence the nonce sniff on the read-only submenu highlighting
* Fix: Document why ssl verification is disabled on origin IP purges
* Fix: Tighten header guards, redis scan iterator, and opcache invalidation
* Fix: Guard the divi cache glob against a false return
* Fix: Catch throwables from the fastly purge
* Update: Fastly module

= 2.3.40 =
* Fix version tested bump back to 7.1
   * 7.2 is in too early stages to use

= 2.3.39 =
* Verify: WP Core 7.2
* Update: File cache purging now uses the WordPress Filesystem API
* Update: WP REST Cache table truncation now uses prepared identifiers
* Fix: Unslash and sanitize request method checks on manual and log purges
* Update: Required min. core version to 6.2 
* Update: Frameworks; fastly, guzzle, field framework, woocommerce action scheduler

= 2.3.21 =
* Fix: Permissions for Log purging in admin bar
* Update: Logging path and filenames
* Update: Guzzle, Symphony, and Action Scheduler packages
* Fix: Admin bar onclick events

= 2.3.03 =
* Fix: pre-unslashing purge querystrings
* Verify: WP Core 7.1

= 2.2.97 =
* Add: SQLite Object Cache support
* Upgrade: Fastly CDN library
* Upgrade: Action Scheduler library
* Upgrade: Field library
* Cleanup: Pre version 2

= 2.2.88 =
* Upgrade: Fastly CDN library
* Fix: Issue saving some fields in settings library

= 2.2.78 =
* Upgrade: Fastly CDN library
* Swap: Settings framework
* Update: Menu names
* Add: Log purge to top menu
* Fix: Manual purge's security

= 2.1.63 =
* Bump: Minimum PHP version to 8.2
* Bump: Minimum WordPress version to 6.0
* Upgrade: Fastly CDN library
* Fix: GoDaddy cache purge not logging on scheduled/repeat purges
* Fix: Nginx cache purge pre-action hook
* Fix: Typo in SiteGround cache purge log call
* Fix: Sucuri API purge guard
* Fix: Varnish purge

= 2.1.36 =
* Update: Vendor libraries
* Bump: Minimum PHP version to 8.1
* Remove: WP-CLI cache clearing
* Restructure: Common functionality for better organization and slightly improved purge performance
* Add: Redis prefix/key scoped flushing
* Fix: Redis database-scoped flush
* Fix: load_textdomain deprecation notice

= 2.1.01 =
* Verify: WordPress 6.9 compatibility
* Verify: PHP 8.4 compatibility
* Add: Redis database ID and authentication support
* Update: Fastly CDN library
* Update: Action Scheduler library
* Add: Admin notice for sites running PHP 8.0 or lower

= 2.0.11 =
* Add: SpinUpWP hosting support
* Update: Documentation
* Update: Fastly CDN library
* Update: Action Scheduler library
* Fix: Action Scheduler calls for background purge jobs
* Fix: Footer link
