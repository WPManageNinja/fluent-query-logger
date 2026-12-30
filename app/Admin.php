<?php

namespace FluentQueryLogger\App;

final class Admin
{
    const SLUG = 'fluent-query-logger';

    public static function url(): string
    {
        return apply_filters('fluent_query_logger_base_url', admin_url('tools.php?page=' . self::SLUG . '#/'));
    }

    /**
     * On multisite, Query Monitor shows queries only to super admins, so only they may see the logs.
     */
    public static function userCanManage(): bool
    {
        return current_user_can('manage_options') && (!is_multisite() || current_user_can('view_query_monitor'));
    }

    public static function addMenu()
    {
        if (!self::userCanManage()) {
            return;
        }

        $title = __('Fluent Query Logs', 'fluent-query-logger');

        add_submenu_page('tools.php', $title, $title, 'manage_options', self::SLUG, [self::class, 'render'], 99);
    }

    public static function render()
    {
        Installer::maybeInstall();
        self::enqueueAssets();

        $slug = self::SLUG;
        $baseUrl = self::url();
        $logo = plugins_url('assets/images/logo.svg', FLUENT_QUERY_LOGGER_FILE);
        $menuItems = [
            [
                'key'       => 'logs',
                'label'     => __('DB Query Logs', 'fluent-query-logger'),
                'permalink' => $baseUrl
            ],
            [
                'key'       => 'settings',
                'label'     => __('Settings', 'fluent-query-logger'),
                'permalink' => $baseUrl . 'settings'
            ]
        ];

        include __DIR__ . '/Views/admin/menu.php';
    }

    private static function enqueueAssets()
    {
        global $wpdb;

        do_action(self::SLUG . '_loading_app');

        $handle = self::SLUG . '_global_admin';
        $table = Installer::table();

        wp_enqueue_script(
            $handle,
            plugins_url('assets/admin/js/app.js', FLUENT_QUERY_LOGGER_FILE),
            ['jquery'],
            FLUENT_QUERY_LOGGER_VERSION,
            true
        );

        wp_localize_script($handle, 'fluentFrameworkAdmin', [
            'slug'         => self::SLUG,
            'rest'         => [
                'url'   => rest_url(Rest::ROUTE_NAMESPACE),
                'nonce' => wp_create_nonce('wp_rest')
            ],
            'components'   => $wpdb->get_col("SELECT DISTINCT `context` FROM `$table` ORDER BY `context`"),
            'qm_installed' => defined('QM_VERSION'),
            'has_db_class' => class_exists('QM_DB', false),
            'is_active'    => Settings::isLogging(),
            'db_expensive' => apply_filters('fluent_query_expensive', defined('QM_DB_EXPENSIVE') ? QM_DB_EXPENSIVE : 0.05)
        ]);
    }
}
