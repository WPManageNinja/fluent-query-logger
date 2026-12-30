<?php

namespace FluentQueryLogger\App;

/**
 * Saves the queries of one request.
 *
 * It reads $wpdb->queries, where Query Monitor's db.php adds a backtrace and a result to each query.
 * That format is the same in Query Monitor 3.12 to 4.2. The data of its collectors is not.
 */
final class Logger
{
    const MAX_LOGS = 10000;
    const MAX_BATCH_BYTES = 1000000;

    public static function logRequest()
    {
        global $wpdb;

        if (empty($wpdb->queries) || !Settings::isLogging() || apply_filters('fql_disable_logging', false)) {
            return;
        }

        // Query Monitor collects data only for people who may see it. Do the same.
        if (!class_exists('QM_Dispatcher') || !\QM_Dispatcher::user_can_view()) {
            return;
        }

        $rows = self::collect($wpdb->queries, Settings::get()['modules']);

        if (!$rows) {
            return;
        }

        Installer::maybeInstall();
        self::save($rows);

        // Counting the rows on each request would be wasteful.
        if (wp_rand(1, 50) === 1) {
            self::prune((int)apply_filters('fql_max_logs', self::MAX_LOGS));
        }
    }

    /**
     * One row for each different query. A query that repeats gets a higher counter and keeps its slowest time.
     */
    private static function collect(array $queries, array $modules): array
    {
        $modules = array_flip($modules);
        $rows = [];

        foreach ($queries as $query) {
            $trace = $query['trace'] ?? null;

            // Query Monitor also skips the queries of the admin bar.
            if (!$trace instanceof \QM_Backtrace || strpos($query[2], 'wp_admin_bar') !== false) {
                continue;
            }

            $component = $trace->get_component();

            if (!$component || !isset($modules[$component->context])) {
                continue;
            }

            $sql = trim($query[0]);
            $hash = md5($component->context . '-' . $sql);

            if (isset($rows[$hash])) {
                $rows[$hash]['counter']++;
                if ($query[1] <= $rows[$hash]['ltime']) {
                    continue;
                }
            }

            $caller = $trace->get_caller();
            $result = $query['result'] ?? null;

            $rows[$hash] = [
                'hash'         => $hash,
                'sql'          => $sql,
                'trace'        => self::formatTrace($trace),
                'caller'       => $caller ? self::frameName((array)$caller) : '',
                'ltime'        => (float)$query[1],
                'type'         => \QM_Util::get_query_type($sql),
                'result'       => is_wp_error($result) ? null : (int)$result,
                'counter'      => $rows[$hash]['counter'] ?? 1,
                'context_type' => $component->type,
                'context'      => $component->context
            ];
        }

        return $rows;
    }

    private static function formatTrace(\QM_Backtrace $trace): string
    {
        $lines = [];

        foreach ($trace->get_filtered_trace() as $frame) {
            $frame = (array)$frame;
            $file = $frame['calling_file'] ?? $frame['file'] ?? '';
            $line = $frame['calling_line'] ?? $frame['line'] ?? 0;

            if ($file && $line) {
                $lines[] = str_replace(ABSPATH, '', $file) . ' #' . $line . ' => ' . self::frameName($frame);
            }
        }

        return implode(PHP_EOL, $lines);
    }

    /**
     * Query Monitor 3 has a ready name in "display". Version 4 keeps the function and its arguments apart.
     */
    private static function frameName(array $frame): string
    {
        return $frame['display'] ?? $frame['id'] . '(' . ($frame['args'] ?? '') . ')';
    }

    private static function save(array $rows)
    {
        $url = esc_url_raw(set_url_scheme('http://' . ($_SERVER['HTTP_HOST'] ?? '') . wp_unslash($_SERVER['REQUEST_URI'] ?? '')));
        $now = current_time('mysql');
        $batch = [];
        $bytes = 0;

        foreach ($rows as $row) {
            $row += ['total_counter' => $row['counter'], 'last_url' => $url, 'created_at' => $now, 'updated_at' => $now];
            $batch[] = $values = self::prepareRow($row);
            $bytes += strlen($values);

            // Stay well below the max_allowed_packet of MySQL.
            if ($bytes > self::MAX_BATCH_BYTES) {
                self::upsert($batch);
                $batch = [];
                $bytes = 0;
            }
        }

        self::upsert($batch);
    }

    private static function prepareRow(array $row): string
    {
        global $wpdb;

        $values = [];

        foreach (self::COLUMNS as $column => $format) {
            $value = $row[$column];

            // One invalid character would make $wpdb refuse the whole batch.
            if ($format === '%s' && preg_match('/[^\x00-\x7F]/', $value)) {
                $value = $wpdb->strip_invalid_text_for_column(Installer::table(), $column, $value);
                $value = is_string($value) ? $value : '';
            }

            $values[] = $value === null ? 'NULL' : $wpdb->prepare($format, $value);
        }

        return '(' . implode(',', $values) . ')';
    }

    const COLUMNS = [
        'hash'          => '%s',
        'sql'           => '%s',
        'trace'         => '%s',
        'caller'        => '%s',
        'last_url'      => '%s',
        'ltime'         => '%.8f',
        'type'          => '%s',
        'result'        => '%d',
        'counter'       => '%d',
        'total_counter' => '%d',
        'context_type'  => '%s',
        'context'       => '%s',
        'created_at'    => '%s',
        'updated_at'    => '%s'
    ];

    /**
     * A query that is new gets a row. A known query gets its latest numbers, and keeps its status.
     */
    private static function upsert(array $batch)
    {
        global $wpdb;

        if (!$batch) {
            return;
        }

        $table = Installer::table();
        $columns = '`' . implode('`,`', array_keys(self::COLUMNS)) . '`';

        $wpdb->query("INSERT INTO `$table` ($columns) VALUES " . implode(',', $batch) . "
            ON DUPLICATE KEY UPDATE
                `trace` = VALUES(`trace`), `caller` = VALUES(`caller`), `last_url` = VALUES(`last_url`),
                `ltime` = VALUES(`ltime`), `result` = VALUES(`result`), `counter` = VALUES(`counter`),
                `total_counter` = `total_counter` + VALUES(`counter`), `updated_at` = VALUES(`updated_at`)");
    }

    /**
     * Deletes the oldest logs above the limit. Ignored queries stay, or they would come back as new.
     */
    public static function prune(int $max)
    {
        global $wpdb;

        $table = Installer::table();
        $oldest = $wpdb->get_var($wpdb->prepare("SELECT `updated_at` FROM `$table` ORDER BY `updated_at` DESC LIMIT 1 OFFSET %d", max(1, $max) - 1));

        if ($oldest) {
            $wpdb->query($wpdb->prepare("DELETE FROM `$table` WHERE `updated_at` < %s AND `status` != 'ignored'", $oldest));
        }
    }
}
