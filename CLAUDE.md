# Fluent Query Logger

An add-on for Query Monitor (QM). It saves the database queries of the plugins you select, with timing, caller and backtrace.
Published on WordPress.org as `fluent-query-logger`. This repo is public.
Open work and decisions: [ROADMAP.md](ROADMAP.md). `AGENTS.md` is a symlink to this file, for Codex and other agents.

## Local setup

- Lab site: `~/Sites/fqllab`, served by Valet at http://fqllab.lab (admin / admin). Database `fqllab`, root, no password. It is disposable.
- The site's `wp-content/plugins/fluent-query-logger` is a symlink to this repo. Never delete or update the plugin from that site.
- Screen: Tools > Fluent Query Logs. Errors: `~/Sites/fqllab/wp-content/debug.log`.

## Build and test

- `npm install`, then `npm run build` (or `npm run dev`, which builds after each change). Vite builds `resources/admin/` to `assets/app.js` and `assets/app.css`.
- `assets/` is ignored by git, so a fresh clone has no admin screen until you build.
- `tests/smoke.sh ~/sites/fqllab 3.20.4 4.2.0` checks the logging against real Query Monitor versions, about 10 seconds each. Run it after each change in `Logger.php`, and when a new QM version is out. It leaves the last version installed.

## Release

1. Set the same version in the plugin header, `FLUENT_QUERY_LOGGER_VERSION`, `package.json` and `Stable tag` in `readme.txt`, and add a changelog entry there.
2. Refresh the strings: `wp i18n make-pot . language/fluent-query-logger.pot --exclude=node_modules,assets,tests,builds`.
3. Run `tests/smoke.sh` for the newest QM and for 3.20.4.
4. Run `./build.sh`. It checks the versions and makes `builds/fluent-query-logger.zip`.

The WordPress.org copy is in SVN and is updated by hand.

## Code map

- `fluent-query-logger.php`: hooks and a small autoloader. It runs on every request of every visitor, so keep it free of work.
- `app/Logger.php`: runs on `shutdown`, turns the queries of the request into rows, and saves them. The core of the plugin.
- `app/Installer.php`: the one table `{prefix}fql_logs`, its upgrade and its removal (`uninstall.php`). Raise `DB_VERSION` when the table changes.
- `app/Rest.php`: routes under `fluent-query-logger/v2/logs`, all behind `Admin::userCanManage()`.
- `app/Settings.php`: the option `_fql_settings`. `app/Admin.php`: the menu, and the data for the Vue app.
- `resources/admin/`: the Vue 3 and Element Plus app. Register each Element Plus component, and its CSS, in `app.js`.

## Admin design

The screen follows the shared design of the Fluent plugins. FluentSMTP is the model: its Email Logs screen is almost the same as ours, and `_docs/REDESIGN-PLAN.md` in that repo explains the design.

- Colours come from the `--fql-*` names in `resources/admin/styles/theme.css`. Never write a colour in a component, or it is wrong in one of the two themes.
- `fluent_theme_mode` and `fluent_theme_dark` are shared with the other plugins, so one switch changes all of them. Do not rename them.

## Rules that are easy to break

- **Read `$wpdb->queries`, not the QM collectors.** QM's `db.php` adds `trace` (`QM_Backtrace`) and `result` to each entry, the same way from 3.12 to 4.2. The collector data changed in 3.12, 3.14 and 4.0, and each change stopped this plugin without an error.
- **A trace frame is an array in QM 3 and an object in QM 4**, with different names. `Logger::formatTrace()` and `frameName()` handle both.
- **One write for each request.** The upsert needs the unique key on `hash`. A query for each row took 52 queries and 12 ms on a small page; now it is 1 query and 3 ms (local, 2026-12-30).
- **Never save request data** such as `$_POST`. It can hold passwords.
- **On multisite only super admins may see the logs.** `manage_options` is not enough there: a site admin could read the queries of a super admin. Use `Admin::userCanManage()`.
- **Only requests of people who may see QM are logged**, as QM itself does. QM does not run in WP-CLI.
- **QM 3.14 runs out of memory on PHP 8.4** by itself. Use 3.20.4 to test the 3.x format.
