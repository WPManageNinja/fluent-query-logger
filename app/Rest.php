<?php

namespace FluentQueryLogger\App;

final class Rest
{
    const ROUTE_NAMESPACE = 'fluent-query-logger/v2';
    const SORTABLE = ['updated_at', 'ltime', 'result', 'counter', 'context'];

    public static function registerRoutes()
    {
        self::route('/logs', 'GET', 'getLogs', [
            'page'         => ['type' => 'integer', 'default' => 1, 'minimum' => 1],
            'per_page'     => ['type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100],
            'context'      => ['type' => 'string', 'default' => ''],
            'show_ignores' => ['type' => 'string', 'default' => 'no', 'enum' => ['yes', 'no']],
            'sortBy'       => ['type' => 'string', 'default' => 'updated_at', 'enum' => self::SORTABLE],
            'sortType'     => ['type' => 'string', 'default' => 'DESC', 'enum' => ['ASC', 'DESC']]
        ]);

        self::route('/logs/(?P<id>\d+)', 'PUT', 'updateLog', [
            'status' => ['type' => 'string', 'required' => true, 'enum' => ['new', 'ignored']]
        ]);

        self::route('/logs/settings', 'GET', 'getSettings');

        // jQuery does not send an empty list, so "modules" is missing when nothing is ticked.
        self::route('/logs/settings', 'POST', 'saveSettings', [
            'active'  => ['type' => 'string', 'required' => true, 'enum' => ['yes', 'no']],
            'modules' => ['type' => 'array', 'default' => [], 'items' => ['type' => 'string']]
        ]);

        self::route('/logs/truncate', 'POST', 'truncateLogs');
        self::route('/logs/install-dependencies', 'POST', 'installQueryMonitor', [], 'install_plugins');
    }

    private static function route(string $path, string $method, string $callback, array $args = [], string $capability = 'manage_options')
    {
        register_rest_route(self::ROUTE_NAMESPACE, $path, [
            'methods'             => $method,
            'callback'            => [self::class, $callback],
            'args'                => $args,
            'permission_callback' => function () use ($capability) {
                return Admin::userCanManage() && current_user_can($capability);
            }
        ]);
    }

    public static function getLogs(\WP_REST_Request $request)
    {
        global $wpdb;

        Installer::maybeInstall();

        $table = Installer::table();
        $where = $request['show_ignores'] === 'yes' ? "`status` = 'ignored'" : "`status` != 'ignored'";

        if ($request['context'] !== '') {
            $where .= $wpdb->prepare(' AND `context` = %s', $request['context']);
        }

        // Both values come from the fixed lists in registerRoutes().
        $order = "`{$request['sortBy']}` {$request['sortType']}, `id` {$request['sortType']}";
        $limit = $wpdb->prepare('LIMIT %d OFFSET %d', $request['per_page'], ($request['page'] - 1) * $request['per_page']);

        // Sort the ids alone first. The rows hold long texts, which are slow to sort.
        $logs = $wpdb->get_results("SELECT logs.* FROM (SELECT `id` FROM `$table` WHERE $where ORDER BY $order $limit) page
            JOIN `$table` logs ON logs.id = page.id ORDER BY logs.`{$request['sortBy']}` {$request['sortType']}, logs.`id` {$request['sortType']}");

        foreach ($logs as $log) {
            $log->id = (int)$log->id;
            $log->ltime = (float)$log->ltime;
            $log->result = $log->result === null ? null : (int)$log->result;
            $log->counter = (int)$log->counter;
            $log->total_counter = (int)$log->total_counter;
        }

        return [
            'logs' => [
                'data'  => $logs,
                'total' => (int)$wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE $where")
            ]
        ];
    }

    public static function updateLog(\WP_REST_Request $request)
    {
        global $wpdb;

        $updated = $wpdb->update(Installer::table(), ['status' => $request['status']], ['id' => (int)$request['id']]);

        if ($updated === false) {
            return new \WP_Error('fql_update_failed', __('The log could not be updated', 'fluent-query-logger'), ['status' => 500]);
        }

        return ['id' => (int)$request['id'], 'status' => $request['status']];
    }

    public static function getSettings()
    {
        $plugins = Settings::plugins();
        $settings = Settings::get();
        $settings['modules'] = array_values(array_intersect($settings['modules'], array_merge(['core'], $plugins)));

        return [
            'settings' => $settings,
            'plugins'  => $plugins
        ];
    }

    public static function saveSettings(\WP_REST_Request $request)
    {
        return [
            'message'   => __('Settings has been updated successfully', 'fluent-query-logger'),
            'settings'  => Settings::save($request['active'], $request['modules']),
            'is_active' => Settings::isLogging()
        ];
    }

    public static function truncateLogs()
    {
        Installer::emptyTable();

        return ['message' => __('All Logs has been truncated', 'fluent-query-logger')];
    }

    public static function installQueryMonitor()
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $plugin = 'query-monitor/query-monitor.php';

        if (!file_exists(WP_PLUGIN_DIR . '/' . $plugin)) {
            $info = plugins_api('plugin_information', ['slug' => 'query-monitor', 'fields' => ['sections' => false]]);

            if (is_wp_error($info)) {
                return self::installError($info);
            }

            $skin = new \WP_Ajax_Upgrader_Skin();
            $installed = (new \Plugin_Upgrader($skin))->install($info->download_link);

            if ($installed !== true) {
                return self::installError(is_wp_error($installed) ? $installed : $skin->get_errors());
            }
        }

        $activated = activate_plugin($plugin);

        if (is_wp_error($activated)) {
            return self::installError($activated);
        }

        return ['message' => __('Query Monitor has been installed successfully', 'fluent-query-logger')];
    }

    private static function installError(\WP_Error $error): \WP_Error
    {
        $message = __('Sorry, We could not install Query Monitor. Please install manually', 'fluent-query-logger');

        return new \WP_Error('fql_install_failed', trim($message . '. ' . wp_strip_all_tags($error->get_error_message())), ['status' => 500]);
    }
}
