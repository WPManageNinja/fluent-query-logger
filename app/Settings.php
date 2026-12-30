<?php

namespace FluentQueryLogger\App;

final class Settings
{
    const OPTION = '_fql_settings';

    /**
     * @return array{active: string, modules: string[]}
     */
    public static function get(): array
    {
        $saved = get_option(self::OPTION);
        $saved = is_array($saved) ? $saved : [];

        return [
            'active'  => ($saved['active'] ?? 'yes') === 'yes' ? 'yes' : 'no',
            'modules' => array_values(array_filter((array)($saved['modules'] ?? []), 'is_string'))
        ];
    }

    public static function save(string $active, array $modules): array
    {
        update_option(self::OPTION, [
            'active'  => $active === 'yes' ? 'yes' : 'no',
            'modules' => array_values(array_intersect($modules, array_merge(['core'], self::plugins())))
        ]);

        return self::get();
    }

    public static function isLogging(): bool
    {
        $settings = self::get();

        return $settings['active'] === 'yes' && $settings['modules'];
    }

    /**
     * Folder names of the active plugins. Query Monitor uses the same names for its components.
     *
     * @return string[]
     */
    public static function plugins(): array
    {
        $plugins = (array)get_option('active_plugins', []);

        if (is_multisite()) {
            $plugins = array_merge($plugins, array_keys((array)get_site_option('active_sitewide_plugins', [])));
        }

        return array_values(array_unique(array_map(function ($plugin) {
            return explode('/', $plugin)[0];
        }, $plugins)));
    }
}
