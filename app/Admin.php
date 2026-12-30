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
        $hook = add_submenu_page('tools.php', $title, $title, 'manage_options', self::SLUG, [self::class, 'render'], 99);

        add_action('load-' . $hook, function () {
            add_action('admin_enqueue_scripts', [self::class, 'enqueueAssets']);
            add_action('admin_head', [self::class, 'printThemeClass']);
        });
    }

    public static function render()
    {
        echo '<div id="' . esc_attr(self::SLUG) . '-app"></div>';
    }

    /**
     * Sets the theme before the first paint, or a dark screen would flash white.
     * The other Fluent plugins use the same key and class. See ThemeSwitch.vue.
     */
    public static function printThemeClass()
    {
        ?>
        <script>
            (function () {
                var stored = localStorage.getItem('fluent_theme_mode') || localStorage.getItem('fcart_admin_theme') || 'system';
                if (stored === 'dark' || stored === 'system:dark' || (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('fluent_theme_dark');
                }
            })();
        </script>
        <?php
    }

    public static function enqueueAssets()
    {
        global $wpdb;

        do_action(self::SLUG . '_loading_app');

        $handle = self::SLUG . '_global_admin';
        $table = Installer::table();

        wp_enqueue_style($handle, plugins_url('assets/app.css', FLUENT_QUERY_LOGGER_FILE), [], FLUENT_QUERY_LOGGER_VERSION);
        wp_enqueue_script($handle, plugins_url('assets/app.js', FLUENT_QUERY_LOGGER_FILE), [], FLUENT_QUERY_LOGGER_VERSION, true);

        wp_localize_script($handle, 'fluentFrameworkAdmin', [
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
