# Roadmap

## Open decisions

- **Log other visitors, REST and cron too?** Now only requests of people who may see Query Monitor are logged. Slow queries of normal visitors stay hidden, but logging them costs time on each page view.
- **Group queries that differ only in their values?** `ID = 5` and `ID = 6` are two rows now. One row for both would show N+1 problems and keep the table small.
