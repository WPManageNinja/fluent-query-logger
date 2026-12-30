# Roadmap

## Before the 1.1.0 release

- Update the npm packages. On 2026-12-30, 9 production packages had security advisories. The fix needs a newer Element Plus, so check both screens after it.
- Run the plugin on PHP 7.4, the declared minimum. Until now only the syntax was checked there; the real tests ran on 8.4.
- Merge, publish to WordPress.org, then close issues #3 and #4 and PRs #2 and #6.

## Open decisions

- **Log other visitors, REST and cron too?** Now only requests of people who may see Query Monitor are logged. Slow queries of normal visitors stay hidden, but logging them costs time on each page view.
- **Group queries that differ only in their values?** `ID = 5` and `ID = 6` are two rows now. One row for both would show N+1 problems and keep the table small.
