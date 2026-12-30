<template>
    <el-dropdown trigger="click" @command="select">
        <button type="button" class="fql_icon_button" :title="'Theme: ' + modes[mode].label" :aria-label="'Theme: ' + modes[mode].label">
            <svg viewBox="0 0 20 20" width="18" height="18" fill="currentColor"><path :d="modes[mode].icon"/></svg>
        </button>
        <template #dropdown>
            <el-dropdown-menu>
                <el-dropdown-item v-for="(item, key) in modes" :key="key" :command="key" :class="{fql_current: mode === key}">
                    <svg class="fql_theme_icon" viewBox="0 0 20 20" width="18" height="18" fill="currentColor"><path :d="item.icon"/></svg>
                    {{ item.label }}
                </el-dropdown-item>
            </el-dropdown-menu>
        </template>
    </el-dropdown>
</template>

<script>
/*
 * The storage key, the class and the channel are the ones of FluentCart, FluentAuth and FluentSMTP. So a theme
 * that you select in one plugin is the theme in all of them. Do not rename them.
 * "system" is stored as "system:dark" or "system:light", for the script that runs before the first paint
 * (Admin::printThemeClass).
 */
const KEY = 'fluent_theme_mode';
const LEGACY_KEY = 'fcart_admin_theme';

const modes = {
    light: {label: 'Light', icon: 'M10 14.5A4.5 4.5 0 1 1 14.5 10 4.5 4.5 0 0 1 10 14.5Zm0-1.5a3 3 0 1 0-3-3 3 3 0 0 0 3 3Zm-.75-11.25h1.5V4h-1.5V1.75ZM9.25 16h1.5v2.25h-1.5V16ZM3.64 4.7l1.06-1.06 1.59 1.59-1.06 1.06L3.64 4.7Zm10.07 10.07 1.06-1.06 1.59 1.59-1.06 1.06-1.59-1.59Zm1.59-11.13 1.06 1.06-1.59 1.59-1.06-1.06 1.59-1.59ZM5.23 13.71l1.06 1.06-1.59 1.59-1.06-1.06 1.59-1.59ZM18.25 9.25v1.5H16v-1.5h2.25ZM4 9.25v1.5H1.75v-1.5H4Z'},
    dark: {label: 'Dark', icon: 'M8.5 6.25a6.24 6.24 0 0 0 9 5.68V10a7.5 7.5 0 1 1-7.5-7.5h.08A6.23 6.23 0 0 0 8.5 6.25ZM4 10a6 6 0 0 0 11.3 2.82 7.5 7.5 0 0 1-8.12-8.12A6 6 0 0 0 4 10Z'},
    system: {label: 'System', icon: 'M6.875 4.375V6.25H4.375V7.5h2.5v1.875h1.25v-5h-1.25Zm2.5 3.125h6.25V6.25h-6.25V7.5Zm3.75 3.125V12.5h2.5v1.25h-2.5v1.875h-1.25v-5h1.25Zm-2.5 3.125H4.375V12.5h6.25v1.25Z'}
};

export default {
    name: 'ThemeSwitch',
    data() {
        return {
            modes,
            mode: 'system'
        }
    },
    methods: {
        read() {
            const mode = (localStorage.getItem(KEY) || localStorage.getItem(LEGACY_KEY) || '').split(':')[0];

            return modes[mode] ? mode : 'system';
        },
        apply(mode) {
            const isDark = mode === 'dark' || (mode === 'system' && this.media.matches);

            this.mode = mode;
            document.documentElement.setAttribute('data-fct-theme', mode);
            document.documentElement.classList.toggle('fluent_theme_dark', isDark);

            return mode === 'system' ? 'system:' + (isDark ? 'dark' : 'light') : mode;
        },
        select(mode) {
            localStorage.setItem(KEY, this.apply(mode));
            localStorage.removeItem(LEGACY_KEY);
            this.channel.postMessage({mode});
        }
    },
    created() {
        this.media = window.matchMedia('(prefers-color-scheme: dark)');
        this.media.addEventListener('change', () => this.apply(this.mode));

        // Another open tab of a Fluent plugin changed the theme.
        this.channel = new BroadcastChannel('fluent_theme_changed:' + window.location.origin);
        this.channel.onmessage = event => modes[event.data?.mode] && this.apply(event.data.mode);

        this.apply(this.read());
    }
}
</script>
