### Query Logger and Analysis Addon for Query Monitor Plugin

For Development or debugging WordPress Plugin's Database queries you can use this plugin along with Query Monitor Plugin.
This plugin will save all the selected database queries with useful information like backtrace, execution time, SQL statement etc.
Using this plugin you can optimize your SQL queries.

It needs WordPress 6.8, PHP 7.4 and Query Monitor 3.14 or later, with Query Monitor's `db.php` active in `wp-content`.
It logs the requests of people who may see Query Monitor. Other visitors are not logged.

### Development & Contribution

- Clone the repository in /path/to/wp/wp-content/plugins
- run `npm install`
- For Development: `npm run dev`
- For Build the production version: `npm run build`
- Test against one or more Query Monitor versions, on a disposable site: `tests/smoke.sh /path/to/site 3.20.4 4.2.0`

### Filters

| Filter | Default | Use |
|---|---|---|
| `fql_disable_logging` | `false` | Return `true` to skip the current request |
| `fql_max_logs` | `10000` | The number of queries to keep |
| `fluent_query_expensive` | `QM_DB_EXPENSIVE` or `0.05` | Seconds after which a query is marked as slow |
