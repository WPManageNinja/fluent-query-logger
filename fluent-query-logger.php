<?php defined('ABSPATH') or die;

/*
Plugin Name: Fluent Query Logger
Description: Save the database queries of the plugins you select, then find the slow and the repeated ones. An add-on for Query Monitor.
Version: 1.1.0
Requires at least: 6.8
Requires PHP: 7.4
Author: techjewel
Author URI: https://jewel.im
Plugin URI: https://github.com/WPManageNinja/fluent-query-logger
License: GPLv2 or later
Text Domain: fluent-query-logger
Domain Path: /language
*/

define('FLUENT_QUERY_LOGGER_VERSION', '1.1.0');
define('FLUENT_QUERY_LOGGER_FILE', __FILE__);

// This file runs on every request, so it only adds hooks. A class file loads when its hook fires.
spl_autoload_register(function ($class) {
    $prefix = 'FluentQueryLogger\\App\\';
    if (strpos($class, $prefix) === 0) {
        $file = __DIR__ . '/app/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

register_activation_hook(__FILE__, function () {
    \FluentQueryLogger\App\Installer::install();
});

register_deactivation_hook(__FILE__, function ($networkWide) {
    \FluentQueryLogger\App\Installer::deactivate((bool)$networkWide);
});

// Upgrades the table after a plugin update, which also deletes the form data that version 1.0 saved.
add_action('admin_init', function () {
    if (!wp_doing_ajax()) {
        \FluentQueryLogger\App\Installer::maybeInstall();
    }
});

add_action('admin_menu', function () {
    \FluentQueryLogger\App\Admin::addMenu();
});

add_action('rest_api_init', function () {
    \FluentQueryLogger\App\Rest::registerRoutes();
});

// After Query Monitor, which sends its own output on this hook at priority 9 and earlier.
add_action('shutdown', function () {
    // Set only by Query Monitor's db.php. Without it no query has a backtrace, so there is nothing to log.
    if (class_exists('QM_DB', false)) {
        \FluentQueryLogger\App\Logger::logRequest();
    }
}, 100);

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($actions) {
    if (!\FluentQueryLogger\App\Admin::userCanManage()) {
        return $actions;
    }

    return array_merge([
        'settings' => '<a href="' . esc_url(\FluentQueryLogger\App\Admin::url()) . '">' . esc_html__('View DB Logs', 'fluent-query-logger') . '</a>'
    ], $actions);
});
