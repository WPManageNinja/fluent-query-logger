<template>
    <div class="fql_narrow">
        <div class="fql_page_head">
            <h1>Settings</h1>
        </div>

        <div class="fql_card" v-loading="loading">
            <template v-if="settings">
                <div class="fql_card_row">
                    <div>
                        <h2>Log database queries</h2>
                        <p>Saves the queries of the plugins you select, with their time, caller and backtrace.</p>
                    </div>
                    <el-switch v-model="settings.active" active-value="yes" inactive-value="no" aria-label="Log database queries"/>
                </div>

                <div v-if="settings.active === 'yes'" class="fql_card_section">
                    <h2>Plugins to log</h2>
                    <p>Select only what you need. Each selected plugin adds rows to the log.</p>
                    <el-checkbox-group v-model="settings.modules" class="fql_choices">
                        <el-checkbox value="core">WordPress core</el-checkbox>
                        <el-checkbox v-for="plugin in plugins" :key="plugin" :value="plugin">{{ plugin }}</el-checkbox>
                    </el-checkbox-group>
                    <p class="fql_hint">
                        The log keeps the full SQL of each query. This can include private data, such as API keys and
                        email addresses. Delete the logs when you no longer need them.
                    </p>
                </div>

                <div class="fql_card_foot">
                    <el-button type="primary" :loading="saving" @click="saveSettings()">Save Settings</el-button>
                    <span v-if="settings.active !== 'yes' || !settings.modules.length" class="fql_tag is_warning">
                        With these settings, no query is logged
                    </span>
                </div>
            </template>
        </div>
    </div>
</template>

<script>
export default {
    name: 'Settings',
    data() {
        return {
            settings: null,
            plugins: [],
            loading: false,
            saving: false
        }
    },
    methods: {
        fetchSettings() {
            this.loading = true;
            this.$get('logs/settings')
                .then(response => {
                    this.settings = response.settings;
                    this.plugins = response.plugins;
                })
                .catch(this.$handleError)
                .finally(() => {
                    this.loading = false;
                });
        },
        saveSettings() {
            this.saving = true;
            this.$post('logs/settings', this.settings)
                .then(response => {
                    this.settings = response.settings;
                    this.appVars.is_active = response.is_active;
                    this.$success(response.message);
                })
                .catch(this.$handleError)
                .finally(() => {
                    this.saving = false;
                });
        }
    },
    mounted() {
        this.fetchSettings();
    }
}
</script>
