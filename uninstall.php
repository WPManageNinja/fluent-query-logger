<?php defined('WP_UNINSTALL_PLUGIN') or die;

// WordPress does not load the main plugin file here, so the autoloader is missing.
require_once __DIR__ . '/app/Settings.php';
require_once __DIR__ . '/app/Installer.php';

\FluentQueryLogger\App\Installer::uninstall();
