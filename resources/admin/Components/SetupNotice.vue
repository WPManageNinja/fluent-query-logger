<template>
    <div v-if="!appVars.qm_installed" class="fql_notice">
        <p>Fluent Query Logger needs the Query Monitor plugin to record queries.</p>
        <el-button type="primary" :loading="installing" @click="installQueryMonitor()">Install Query Monitor</el-button>
    </div>
    <div v-else-if="!appVars.has_db_class" class="fql_notice">
        <p>
            No query can be logged, because the db.php file of Query Monitor is not active in your wp-content folder.
            Another plugin may use its own db.php.
            <a href="https://querymonitor.com/help/db-php-symlink/" target="_blank" rel="noopener">How to fix this</a>
        </p>
    </div>
    <div v-else-if="!appVars.is_active && $route.name === 'logs'" class="fql_notice">
        <p>Logging is off. Turn it on and select the plugins to log in the settings.</p>
        <el-button @click="$router.push('/settings')">Open Settings</el-button>
    </div>
</template>

<script>
export default {
    name: 'SetupNotice',
    data() {
        return {
            installing: false
        }
    },
    methods: {
        installQueryMonitor() {
            this.installing = true;
            this.$post('logs/install-dependencies')
                // Query Monitor starts to record queries with the next page load.
                .then(() => window.location.reload())
                .catch(error => {
                    this.installing = false;
                    this.$handleError(error);
                });
        }
    }
}
</script>
