[![Fluent Query Logger: find the slow query, see what runs it](https://ps.w.org/fluent-query-logger/assets/banner-1544x500.png)](https://wordpress.org/plugins/fluent-query-logger/)

# Fluent Query Logger

Saves the database queries of the WordPress plugins you select, so you can find the slow and the repeated ones. An add-on for [Query Monitor](https://wordpress.org/plugins/query-monitor/).

Query Monitor shows the queries of the page you are on. This plugin keeps them. Open a few screens of your site, then read what your plugin asked the database in one table, with the slowest query first.

[WordPress.org](https://wordpress.org/plugins/fluent-query-logger/) · [Download](https://github.com/WPManageNinja/fluent-query-logger/releases/latest) · [Report a bug](https://github.com/WPManageNinja/fluent-query-logger/issues)

![The query log, with the slowest queries first](https://ps.w.org/fluent-query-logger/assets/screenshot-1.png)

## What you see for each query

- The full SQL, and the time it took. A query of 50 ms or more gets a red label.
- The function that ran it, and the backtrace with files and line numbers
- The plugin it belongs to
- How many times it ran in its last request, and in total. A high number often means a query inside a loop.
- The number of rows, or a label when the query failed
- The last URL that ran it. AJAX and REST requests are logged too.

You can filter the log by plugin, and ignore the queries you have already checked.

## Install

You need WordPress 6.8, PHP 7.4 and Query Monitor 3.14, or later versions.

1. In your WordPress admin, go to **Plugins > Add Plugin**, search for "Fluent Query Logger", then install and activate it.
2. Go to **Tools > Fluent Query Logs**. If Query Monitor is missing, install it from there with one click.
3. Open **Settings**, select the plugins to log, and save.
4. Open the screens you want to check, then go back to **Query Logs**.

To install from GitHub, use `fluent-query-logger.zip` from the [latest release](https://github.com/WPManageNinja/fluent-query-logger/releases/latest). The "Source code" files have no built admin screen.

## Good to know

- **Only the requests of administrators are logged.** On multisite, only those of super admins. These are the people who may see Query Monitor. Other visitors, WP-Cron and WP-CLI are not logged.
- **The log can hold private data.** It keeps the full SQL, so an email address or an API key in a query is in the log too. Delete the logs when you are done.
- **Nothing is logged?** Query Monitor's `db.php` must be active in `wp-content`. A notice on the screen tells you when it is missing.
- **The log stays small.** It keeps the newest 10,000 queries, and saves all the queries of a request in one database write.

## Filters

| Filter | Default | Use |
|---|---|---|
| `fql_disable_logging` | `false` | Return `true` to skip the current request |
| `fql_max_logs` | `10000` | The number of queries to keep |
| `fluent_query_expensive` | `QM_DB_EXPENSIVE`, or `0.05` | The seconds after which a query is marked as slow |

For example, to skip AJAX requests:

```php
add_filter('fql_disable_logging', function ($skip) {
    return $skip || wp_doing_ajax();
});
```

## Development

You need Node 20.19, or 22.12 and later. Clone the repo into `wp-content/plugins`, then build the admin screen. `assets/` is not in git, so a fresh clone has no screen until you do.

```bash
git clone https://github.com/WPManageNinja/fluent-query-logger.git
cd fluent-query-logger
npm install
npm run dev      # builds again after each change
npm run build    # builds once, for production
```

The PHP code is in `app/`, and has no Composer packages. The admin screen is a Vue 3 and Element Plus app in `resources/admin/`.

### Test

```bash
tests/smoke.sh /path/to/site 3.20.4 4.2.0
```

This checks the logging on a real site, once for each Query Monitor version you name. Use a disposable site: the script replaces its Query Monitor, its logs and its settings. The site needs an administrator `admin` with the password `admin`.

### Contribute

Bug reports and pull requests are welcome. Before you change the code, read [CLAUDE.md](CLAUDE.md): it has the code map, the release steps, and the rules that are easy to break. Open decisions are in [ROADMAP.md](ROADMAP.md).

## License

[GPLv2](LICENSE) or later
