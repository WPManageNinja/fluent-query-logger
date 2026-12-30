=== Fluent Query Logger - Log Database Queries and Find the Slow Ones ===
Contributors: techjewel
Tags: query monitor, database, performance, debug, developer
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Save the database queries of the plugins you select, then find the slow and the repeated ones. An add-on for Query Monitor.

== Description ==

Query Monitor shows you the queries of the page you are on. Fluent Query Logger saves them. Open a few screens of your site, then read what your plugin asked the database in one table, with the slowest query first.

It is made for plugin developers, and for anyone who has to find out which plugin makes a site slow.

= Find the Slow Query and the Line That Runs It =

Sort the log by time. A query that takes 50 milliseconds or more gets a red label. Open it to read the full SQL and the backtrace, with the file and the line number of each call.

= Catch a Query That Runs Again and Again =

The Repeats column shows how many times a query ran in its last request. A high number often means that the query is inside a loop.

= Check One Plugin at a Time =

You select the plugins to log, and WordPress core if you need it. Filter the log by plugin, and ignore the queries you have already checked, so the next slow one is easy to see.

= See the Queries of AJAX and REST Requests =

Many admin screens load their data in the background. Those queries are in the same log, with the URL of the request that ran them.

= What the Log Shows for Each Query =

* The full SQL
* The time it took
* The function that ran it, and the backtrace
* The plugin it belongs to
* The number of rows, or a label when the query failed
* How many times it ran in the last request, and in total
* The last URL that ran it, and when

= Light on Your Site =

The plugin saves all the queries of a request together, in one database write. It keeps the newest 10,000 queries and deletes older ones, so the table stays small.

= For Developers =

* `fql_disable_logging`: return `true` to skip the current request.
* `fql_max_logs`: the number of queries to keep. The default is 10000.
* `fluent_query_expensive`: the seconds after which a query is slow. The default is `QM_DB_EXPENSIVE`, or 0.05.

The code is on [GitHub](https://github.com/WPManageNinja/fluent-query-logger). Bug reports and pull requests are welcome there.

= Other Plugins by the Same Team =

* [FluentCRM](https://wordpress.org/plugins/fluent-crm/): email marketing and automation inside WordPress
* [Fluent Forms](https://wordpress.org/plugins/fluentform/): contact forms, surveys and payment forms
* [FluentSMTP](https://wordpress.org/plugins/fluent-smtp/): sends the emails of your site through your email service
* [Ninja Tables](https://wordpress.org/plugins/ninja-tables/): data tables for posts and pages
* [Paymattic](https://wordpress.org/plugins/wp-payment-form/): payment and donation forms

== Installation ==

1. In your WordPress admin, go to Plugins > Add Plugin, search for "Fluent Query Logger", then install and activate it.
2. Go to Tools > Fluent Query Logs. If Query Monitor is not on your site yet, click "Install Query Monitor".
3. Open Settings, select the plugins to log, and click "Save Settings".
4. Open the screens you want to check, then go back to Query Logs.

== Frequently Asked Questions ==

= Do I need the Query Monitor plugin? =

Yes, version 3.14 or later. Query Monitor records the queries, and this plugin saves them. You can install Query Monitor with one click from the Fluent Query Logs screen.

= Whose requests are logged? =

The requests of people who may see Query Monitor. These are administrators, and only super admins on a multisite network. Other visitors, WP-Cron and WP-CLI are not logged.

To log a page as a visitor sees it, set the authentication cookie in the settings of Query Monitor, then open the page while you are logged out.

= No query is logged. What should I check? =

1. Open Tools > Fluent Query Logs. A notice at the top tells you if Query Monitor or its `db.php` file is missing, or if logging is off.
2. In Settings, check that at least one plugin is selected.
3. Check that you are logged in as an administrator when you open the page you want to log.

= Can I use it on a live site? =

Yes, while you look for a problem. The requests of your visitors are not logged. When you are done, deactivate the plugin, which also empties the log.

= Why do I see almost the same query in two rows? =

The log has one row for each different SQL text. `WHERE ID = 5` and `WHERE ID = 6` are two rows.

= Can the logs hold private data? =

Yes. The log keeps the full SQL of each query. If a selected plugin saves an API key or an email address, that value is in the log too. Select only the plugins you need, and delete the logs when you are done.

= Who can see the logs? =

Administrators. On a multisite network, only super admins.

= What happens to the logs when I remove the plugin? =

When you deactivate it, the log is emptied. When you delete it, its table and settings are deleted too, on every site of a network.

== Screenshots ==

1. The query log, with the slowest queries first
2. The details of a query: the full SQL and the backtrace
3. Settings: select the plugins to log
4. The dark theme

== Changelog ==

= 1.1.0 =
* New: the screen has the design of the other Fluent plugins, with a light and a dark theme.
* New: the Repeats column shows how many times a query ran in its last request.
* New: a notice explains when the db.php file of Query Monitor is missing.
* Fixed: no query was logged with Query Monitor 3.12 and later. Tested up to Query Monitor 4.2.
* Fixed: a query that ran many times in one request was counted as one or two.
* Fixed: saving the settings with no plugin selected failed with an error on PHP 8.
* Fixed: WP-CLI commands ended with a fatal error when logging was on.
* Fixed: many deprecation notices on PHP 8.
* Changed: submitted form data is no longer saved with a query. The data that is already saved is deleted on the first admin page view after the update.
* Changed: on multisite only super admins can see the logs, the same as in Query Monitor.
* Changed: only the newest 10,000 queries stay in the log.
* Changed: deleting the plugin also deletes its table and settings, on every site of a network.
* Faster: the logs of a request are saved with one database query, and the plugin loads one small file on normal page views.
* Requires WordPress 6.8 and PHP 7.4.

= 1.0.0 =
* July 16, 2022: first release.

== Upgrade Notice ==

= 1.1.0 =
Logs queries again with current Query Monitor versions, and has a new screen. The update deletes the form data that version 1.0 saved with each query. Requires WordPress 6.8 and PHP 7.4.
