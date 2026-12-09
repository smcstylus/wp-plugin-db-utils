=== SMCstylus DB Utils ===
Contributors: smcstylus
Tags: database, cleanup, optimize, backup, transients
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.3
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Database maintenance for WordPress: clean revisions, trash, spam, transients and orphaned data, optimize and repair tables, schedule the cleanup, download a SQL backup, review cron jobs and run read-only SQL.

== Description ==

SMCstylus DB Utils adds a **SMC DB Utils** menu to the WordPress admin with a modern Bootstrap interface. Only users with the `manage_options` capability can use it, and every action is protected by a nonce.

* Dashboard: table count and total database size, shortcuts to the tools.
* Cleanup: delete post revisions, trashed posts, drafts and spam comments through the WordPress API, in batches. Trashed posts and drafts ask for confirmation.
* Transients: list expired and active transients, load more, delete selected ones or all of them. Expired removal deletes the timeout row and the value row.
* Optimize / Repair: see every table with its engine, rows, size and overhead; optimize or repair them with AJAX (repair applies to MyISAM).
* Orphaned data: find and remove postmeta and usermeta whose post or user no longer exists. Protected keys (WooCommerce, WPML, Yoast, Elementor, user capabilities and sessions) are never removed.
* Scheduled maintenance: remove expired transients, revisions and trashed posts and optimize tables on a daily, weekly or monthly schedule at the hour you choose.
* Backup: download a SQL dump of the site's tables, streamed to the browser (optionally gzip). Nothing is stored on the server. There is no restore button; use `mysql` or phpMyAdmin.
* Cron jobs: list the scheduled WordPress cron events and remove the ones you select.
* SQL Console: run one read-only statement at a time (SELECT, SHOW, DESCRIBE, EXPLAIN), at most 500 rows are shown; each query is logged.

Back up the database before you delete data.

== Installation ==

1. Upload the `smcstylus-db-utils` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin through the Plugins screen.
3. Open **SMC DB Utils** in the admin menu.

== Frequently Asked Questions ==

= What is left behind when I delete the plugin? =

Nothing. Deleting it drops its log table (and the unused schedules table of old installs), removes its settings and clears its cron event.

== Changelog ==

= 1.2.2 =
* Changed: author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author. No change in behaviour.

= 1.2.1 =
* Licence changed from MIT to GPLv2 or later, the licence of WordPress. No change in behaviour.

= 1.2.0 =
* Fixed: the SQL Console, the Settings form, the bulk action on the Tables screen and the removal of cron jobs did nothing in a browser (the submit button sent an empty value that the page treated as "not submitted").
* Fixed: uninstalling from WP-CLI or a cron job did nothing (the uninstall checked for a logged-in user); it now cleans every site of a network.
* Fixed: the dashboard counted every table of the database, not only the site's tables like the Tables and Backup pages.
* Fixed: removed transients no longer stay in the object cache (get_option() kept returning them).
* Fixed: the confirmation questions of the Transients screen and the version label are translatable.
* Changed: the text domain is now smcstylus-db-utils (it was the generic "smcstylus"); a complete Romanian translation is included.
* Dev: PHPUnit tests (66), WordPress coding standards, a round-trip test of the SQL dump.

= 1.1.1 =
* Security: on a multisite network the plugin is limited to super admins (the backup and table tools work on the whole database).
* Security: the SQL Console runs every query inside a READ ONLY transaction and refuses ANALYZE.

= 1.1.0 =
* Security: orphaned-data cleanup no longer treats every row as orphaned; all AJAX actions check the capability; table names are validated against the site's tables; transient removal is limited to transients; output in the admin scripts is escaped; the SQL console accepts a single read-only statement.
* Fixed: scheduled maintenance now runs and uses the chosen frequency and hour; the log table is created correctly.
* Added: a working Backup page with a streamed SQL download.

= 1.0.0 =
* First public release, under the MIT licence.
