<?php

namespace FluentQueryLogger\App;

final class Installer
{
    const VERSION_OPTION = '_fql_db_version';
    const DB_VERSION = '2';

    public static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'fql_logs';
    }

    /**
     * Plugin updates do not run the activation hook, so every user of the table calls this first.
     * It costs nothing when the table is current, because WordPress already loaded the option.
     */
    public static function maybeInstall()
    {
        if (get_option(self::VERSION_OPTION) !== self::DB_VERSION) {
            self::install();
        }
    }

    public static function install()
    {
        global $wpdb;

        $table = self::table();

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
            $ready = self::upgradeFrom1($table);
        } else {
            $ready = $wpdb->query("CREATE TABLE IF NOT EXISTS `$table` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `hash` CHAR(32) NOT NULL,
                `sql` LONGTEXT NULL,
                `trace` LONGTEXT NULL,
                `caller` TEXT NULL,
                `last_url` TEXT NULL,
                `ltime` DOUBLE NULL,
                `type` VARCHAR(192) NULL,
                `status` VARCHAR(100) DEFAULT 'new',
                `result` INT NULL,
                `counter` INT DEFAULT 1,
                `total_counter` INT DEFAULT 1,
                `context_type` VARCHAR(192) NULL,
                `context` VARCHAR(192) NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                UNIQUE KEY `hash` (`hash`),
                KEY `context` (`context`(100)),
                KEY `updated_at` (`updated_at`)
            ) {$wpdb->get_charset_collate()}");
        }

        // A missing option would cost one query on every request.
        add_option(Settings::OPTION, ['active' => 'yes', 'modules' => []]);

        // On a failure the next request tries again.
        if ($ready !== false) {
            update_option(self::VERSION_OPTION, self::DB_VERSION);
        }
    }

    /**
     * Version 1.0 had no unique hash, and kept the submitted form data of each request in last_data.
     */
    private static function upgradeFrom1(string $table)
    {
        global $wpdb;

        if (!$wpdb->get_var("SHOW COLUMNS FROM `$table` LIKE 'last_data'")) {
            return true;
        }

        $wpdb->query("DELETE older FROM `$table` older JOIN `$table` newer ON older.hash = newer.hash AND older.id < newer.id");

        $changes = [
            'DROP COLUMN `last_data`',
            'MODIFY `hash` CHAR(32) NOT NULL',
            'MODIFY `ltime` DOUBLE NULL',
            'MODIFY `result` INT NULL',
            'MODIFY `created_at` DATETIME NULL',
            'MODIFY `updated_at` DATETIME NULL',
            'ADD UNIQUE KEY `hash` (`hash`)',
            'ADD KEY `context` (`context`(100))',
            'ADD KEY `updated_at` (`updated_at`)'
        ];

        foreach (array_unique($wpdb->get_col("SHOW INDEX FROM `$table`", 2)) as $index) {
            if ($index !== 'PRIMARY') {
                $changes[] = "DROP KEY `$index`";
            }
        }

        return $wpdb->query("ALTER TABLE `$table` " . implode(', ', $changes));
    }

    public static function emptyTable()
    {
        global $wpdb;

        $table = self::table();
        $wpdb->query("TRUNCATE TABLE `$table`");
    }
}
