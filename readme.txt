=== Fluent Query Logger - Log Database Queries and analyze plugin database performance ===
Contributors: techjewel
Tags: Database Query Logger, Query Monitor Addon
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

DB Query Logger and Analysis Addon for Query Monitor Plugin

== Description ==
For Development or debugging WordPress Plugin's Database queries, you can use this plugin along with Query Monitor Plugin.
This plugin will save all the selected database queries with useful information like backtrace, execution time, SQL statement, etc.
Using this plugin, you can optimize your SQL queries.

## Here’s an overview of Fluent Query Logger:

**Log Queries From Plugin-X/Y/Z:** You can select which plugin's Database queries will be logged, and then you can filter by that plugin and see all the queries made by the plugin.
**Trace Slow Queries:** You can sort by execution time of the database queries and, based on that, find which Database queries are actually making your site slow. You can also trace back from which file and function are doing the query.
**Find Duplicate Queries:** You can also find duplicate queries and the page's source.


== Other Plugins By The Same Team ==
<ul>
	<li><a href="https://wordpress.org/plugins/fluent-crm/" target="_blank">FluentCRM – Email marketing Automation for WordPress</a></li>
	<li><a href="https://wordpress.org/plugins/fluentform/" target="_blank">Fluent Forms – Fastest WordPress Form Builder Plugin</a></li>
	<li><a href="https://wordpress.org/plugins/ninja-tables/" target="_blank">Ninja Tables – Best WP DataTables Plugin for WordPress</a></li>
	<li><a href="https://wordpress.org/plugins/wp-payment-form/" target="_blank">PayMattic - Simple Payments Plugin for WordPress</a></li>
	<li><a href="https://wordpress.org/plugins/fluent-smtp/" target="_blank">FluentSMTP - WordPress Mail SMTP, SES, SendGrid, MailGun Plugin</a></li>
</ul>

👉 [Check the project on Github & Contribute](https://github.com/WPManageNinja/fluent-query-logger)

== CONTRIBUTE ==
You are more than welcome if you want to contribute to this project or report a bug. Please check repository from <a href="https://github.com/WPManageNinja/fluent-query-logger/">Github</a>.

== Installation ==
This section describes how to install the plugin and get it working.

0. Just search for Fluent Query Logger in WordPress Plugins and click install and activate.

OR

1. Upload the plugin files to the `/wp-content/plugins/fluent-query-logger` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the \'Plugins\' screen in WordPress
3. Use the `Tools` -> `Fluent Query Logs` screen to configure the plugin

== Frequently Asked Questions ==
= Where should I use this plugin? =
This plugin is built for WordPress site optimization. You can install it with the Query monitor Plugin and catch and log all the Database queries from a specific plugin. You can use this for analyzing Database Queries.

= Do I need Query Monitor Plugin? =
Yes.

= Can the logs hold private data? =
Yes. The log keeps the full SQL of each query. If a selected plugin saves an API key or an email address, that value is in the log too. Select only the plugins you need, and delete the logs when you are done. Logs are also deleted when you deactivate the plugin.

= Who can see the logs? =
Administrators. On a multisite network only super admins, the same as in Query Monitor.



== Screenshots ==
1. Database Logs
2. Log Settings
3. Log Trace View

== Changelog ==

= 1.1.0 =
* Fixed: no query was logged with Query Monitor 3.12 and later. Tested up to Query Monitor 4.2.
* Fixed: saving the settings with no plugin selected failed with an error on PHP 8.
* Fixed: WP-CLI commands ended with a fatal error when logging was on.
* Fixed: a query that ran many times in one request was counted as one or two.
* Fixed: many deprecation notices on PHP 8.
* New: the Repeats column shows how many times a query ran in its last request.
* New: a notice explains when the db.php file of Query Monitor is missing.
* Changed: submitted form data is no longer saved with a query. The data that is already saved is deleted on the first admin page view after the update.
* Changed: on multisite only super admins can see the logs, the same as in Query Monitor.
* Changed: deleting the plugin also deletes its table and settings, on every site of a network.
* Changed: only the newest 10,000 queries stay in the log. Use the `fql_max_logs` filter to change this.
* New: the screen has the design of the other Fluent plugins, with a light and a dark theme.
* Faster: the logs of a request are saved with one database query, and the plugin loads one small file on normal page views.
* Requires PHP 7.4.

= 1.0.0 (Date: July 16, 2022 ) =
* Initial Release
