<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# SMCstylus DB Utils

**A WordPress plugin for database maintenance: clean revisions, trash, spam, transients and orphaned data, optimize and repair tables, schedule the cleanup, download a SQL backup, review cron jobs and run read-only SQL.**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%20–%207.1%20tested-21759B?logo=wordpress&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-7.3%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-2ea44f)](LICENSE)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Uninstall](#uninstall)

</div>

---

## What it does

- **Cleanup:** deletes post revisions, trashed posts, drafts and spam comments through the WordPress API, in batches.
- **Transients:** lists expired and active transients and removes selected ones, all expired ones or all of them.
- **Optimize / Repair:** shows every table of the site with engine, rows, size and overhead, and optimizes or repairs them over AJAX.
- **Orphaned data:** finds postmeta and usermeta rows whose post or user no longer exists and removes them, with safety rules.
- **Scheduled maintenance:** runs the chosen cleanup tasks daily, weekly or monthly at the hour you pick.
- **Backup:** downloads a SQL dump of the site's tables, streamed to the browser, optionally gzipped.
- **Cron jobs** and a read-only **SQL Console**.

## Requirements

- WordPress 6.0 or later (tested up to 7.1)
- PHP 7.3 or later
- A MySQL or MariaDB database (MyISAM and InnoDB tables)
- For the gzip backup: PHP with the zlib extension (the checkbox is hidden without it)
- An administrator account: every screen needs the `manage_options` capability

## Install

Prerequisites: a working WordPress site and shell access to it (or the Plugins screen in the admin).

With WP-CLI, from the WordPress root:

```bash
git clone https://github.com/smcstylus/wp-plugin-db-utils.git wp-content/plugins/smcstylus-db-utils \
  && wp plugin activate smcstylus-db-utils
```

<details>
<summary>Manual install from a zip</summary>

1. Download the repository as a zip from the GitHub page.
2. In the admin, open **Plugins > Add New > Upload Plugin**, choose the zip and install it.
3. Activate **SMCstylus DB Utils**.

If you unzip by hand, put the folder in `wp-content/plugins/` and name it `smcstylus-db-utils`.

</details>

**First run:** open **SMC DB Utils** in the admin menu. The dashboard shows the number of tables and the database size.

**Update:** replace the plugin folder with the new version (`git pull` if you cloned it).

## Features

Every cleanup tool deletes data for good. Download a backup before you use them on a real site.

| Screen | What it does |
|---|---|
| Dashboard | Count and total size of this site's tables, and shortcuts to the tools. |
| Cleanup | Tick revisions, trashed posts, drafts and spam comments, then run the cleanup; the counts are shown next to each item. Posts and comments are removed with the WordPress functions, so their meta and term relationships go too. Each run handles about 20 seconds of work; if items are left it says how many and you run it again. Trashed posts and drafts ask for a confirmation first. |
| Optimize/Repair DB | The site's tables (names that start with the table prefix) with engine, rows, size and overhead; optimize or repair the selected tables. Repair only applies to MyISAM; InnoDB tables are optimized. |
| Orphaned Data | Counts and previews orphaned postmeta and usermeta, and deletes them after a confirmation that shows the exact counts. |
| Transients | Expired and active transients with a "Load More" button; remove selected, expired (value and timeout rows) or all. |
| Backup | See "Backup" below. |
| Scheduled Cron Jobs | The cron hooks registered on the site, with their next run; remove selected hooks. |
| SQL Console | One `SELECT`, `SHOW`, `DESCRIBE` or `EXPLAIN` statement at a time, at most 500 rows shown; each query is stored in the plugin's log table. |
| Settings | Scheduled maintenance: on/off, daily / weekly / monthly (every 30 days), time of day in the site time zone, and the tasks to run. |

<a href="media/readme/dashboard.png"><img src="media/readme/dashboard.png" alt="The dashboard: the count and size of the site's tables and shortcuts to the tools" width="640"></a>

<sub>The dashboard: the site's tables and the shortcuts.</sub>

<a href="media/readme/cleanup.png"><img src="media/readme/cleanup.png" alt="The Cleanup screen: revisions, trashed posts, drafts and spam comments with their counts" width="640"></a>

<sub>Cleanup: what can go, with the counts.</sub>

<a href="media/readme/tables.png"><img src="media/readme/tables.png" alt="The Tables screen: every table of the site with engine, rows, size and overhead, and a bulk action" width="640"></a>

<sub>Optimize / Repair: the site's tables with engine, rows, size and overhead.</sub>

<a href="media/readme/orphaned.png"><img src="media/readme/orphaned.png" alt="The Orphaned Data screen: counts of orphaned postmeta and usermeta and the Clean Orphaned Data button" width="640"></a>

<sub>Orphaned data: counts first, then the cleanup.</sub>

<a href="media/readme/transients.png"><img src="media/readme/transients.png" alt="The Transients screen: the expired transients with Load More and Remove Expired" width="640"></a>

<sub>Transients: expired, active, or all.</sub>

### What "orphaned" means

A postmeta row is orphaned when its `post_id` has no row in the posts table; a usermeta row is orphaned when its `user_id` has no row in the users table. The cleaner never removes these meta keys, even when they look orphaned: `_wc_*`, `_wpml_*`, `_wp_page_template`, `_edit_lock`, `_edit_last`, `_thumbnail_id`, `_menu_item_*`, `_yoast_*`, `_elementor_*`, `_wp_old_slug`, `*capabilities`, `*user_level`, `session_tokens`, `*_user_settings` and `*user-settings`. The server finds the rows again when you confirm, deletes them in batches of 1000 and never uses IDs sent by the browser. Orphaned data is never part of the scheduled run.

### Scheduled maintenance

In **Settings** tick the tasks (expired transients, revisions, trashed posts, optimize tables), pick the frequency and the time, and save. The first run is the next occurrence of that time in the site time zone; later runs repeat at the chosen interval. Each run writes one summary row (`Scheduled`) to the log table. Nothing is scheduled until you enable it. WP-Cron needs site traffic or a real cron job calling `wp-cron.php`.

### Backup

**Backup** shows the tables that will be exported with their row counts and sizes. **Download backup** streams one `.sql` (or `.sql.gz`) file named `<host>-db-backup-<date>.sql`: `DROP TABLE` / `CREATE TABLE` and multi-row `INSERT`s for every base table that starts with the table prefix. Nothing is written to the server. The file contains user accounts and password hashes, so keep it private. Each export is logged.

There is no restore button. Restore with the command line or phpMyAdmin:

```bash
mysql -u USER -p DATABASE < backup.sql
gunzip -c backup.sql.gz | mysql -u USER -p DATABASE
```

<a href="media/readme/backup.png"><img src="media/readme/backup.png" alt="The Backup screen: the gzip option, the Download backup button and the table list" width="640"></a>

<sub>Backup: the tables that will be exported, then one download.</sub>

<a href="media/readme/sqlconsole.png"><img src="media/readme/sqlconsole.png" alt="The SQL Console with a SELECT that lists the biggest autoloaded options and its result table" width="640"></a>

<sub>SQL Console: one read-only statement at a time.</sub>

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The Settings screen: scheduled maintenance on, monthly at 05:45, with the tasks to run" width="640"></a>

<sub>Settings: the scheduled maintenance.</sub>

### Translations

Source strings are English with the text domain `smcstylus-db-utils`; the template is `languages/smcstylus-db-utils.pot` and a Romanian translation ships in `languages/`.

## Configuration

The tools need no configuration. The Settings screen stores the schedule (enabled, frequency, time, tasks) in the `smcstylus_db_utils_settings` option; the schedule is off by default. When it is on, the plugin keeps one WordPress cron event named `smcstylus_db_utils_cron_event`.

## Uninstall

Deactivating the plugin clears its scheduled event (saving the Settings screen again schedules it). Deleting it from the Plugins screen, from WP-CLI (`wp plugin uninstall`) or from the network admin drops its log table (`{prefix}smcstylus_db_utils_logs`; the unused `{prefix}smcstylus_db_utils_schedules` table of older installs too), removes the `smcstylus_db_utils_settings` and `smcstylus_db_utils_db_version` options and clears the cron event, on every site of a network. Data you deleted with the tools is not restored.

## Links

- Repository: <https://github.com/smcstylus/wp-plugin-db-utils>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/wp-plugin-db-utils/issues>

## License

GPL-2.0-or-later. See [LICENSE](LICENSE), and [NOTICE](NOTICE) for the parts that come from others.

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
