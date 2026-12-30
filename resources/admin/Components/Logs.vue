<template>
    <div>
        <div class="fql_page_head">
            <h1>Query Logs</h1>
        </div>

        <div class="fql_card">
            <div class="fql_toolbar">
                <el-radio-group v-model="showIgnores" @change="fetchFirstPage()">
                    <el-radio-button value="no">Watching</el-radio-button>
                    <el-radio-button value="yes">Ignored</el-radio-button>
                </el-radio-group>
                <div class="fql_toolbar_tools">
                    <el-select v-model="context" placeholder="All components" clearable filterable @change="fetchFirstPage()">
                        <el-option v-for="item in appVars.components" :key="item" :value="item" :label="item"/>
                    </el-select>
                    <el-button class="fql_refresh" title="Refresh" aria-label="Refresh" @click="fetchLogs()">
                        <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6L16.5 7.3M16.5 3.5v3.8h-3.8"/></svg>
                    </el-button>
                </div>
            </div>

            <el-table ref="table" v-loading="loading" class="fql_table" :data="logs" row-key="id"
                      :default-sort="{prop: sortBy, order: sortType}" @sort-change="changeSort">
                <el-table-column type="expand" width="44">
                    <template #default="{row}">
                        <div class="fql_detail">
                            <h3>SQL</h3>
                            <pre>{{ row.sql }}</pre>
                            <h3>Backtrace</h3>
                            <pre>{{ row.trace }}</pre>
                            <dl>
                                <dt>Total calls</dt>
                                <dd>{{ row.total_counter }} since {{ formatDate(row.created_at) }}</dd>
                                <dt>Last URL</dt>
                                <dd>{{ row.last_url }}</dd>
                            </dl>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="SQL" min-width="280">
                    <template #default="{row}">
                        <code class="fql_sql" @click="$refs.table.toggleRowExpansion(row)">{{ row.sql }}</code>
                    </template>
                </el-table-column>
                <el-table-column label="Caller" width="180">
                    <template #default="{row}">
                        <span class="fql_caller" :title="row.caller">
                            <template v-for="(part, index) in callerParts(row.caller)" :key="index"><wbr v-if="index">{{ part.name }}<span class="fql_nowrap">{{ part.arrow }}</span></template>
                        </span>
                    </template>
                </el-table-column>
                <el-table-column label="Component" prop="context" width="135" sortable="custom" :sort-orders="sortOrders"/>
                <el-table-column label="Time" prop="ltime" width="105" sortable="custom" :sort-orders="sortOrders">
                    <template #default="{row}">
                        <span :class="{fql_tag: isSlow(row), is_danger: isSlow(row)}" :title="isSlow(row) ? 'Slow query' : null">{{ formatTime(row.ltime) }}</span>
                    </template>
                </el-table-column>
                <el-table-column label="Repeats" prop="counter" width="105" sortable="custom" :sort-orders="sortOrders"/>
                <el-table-column label="Rows" prop="result" width="85" sortable="custom" :sort-orders="sortOrders">
                    <template #default="{row}">
                        <span v-if="row.result === null" class="fql_tag is_danger">Error</span>
                        <template v-else>{{ row.result }}</template>
                    </template>
                </el-table-column>
                <el-table-column label="Last seen" prop="updated_at" width="180" sortable="custom" :sort-orders="sortOrders">
                    <template #default="{row}">{{ formatDate(row.updated_at) }}</template>
                </el-table-column>
                <el-table-column label="Action" width="95" align="right" fixed="right">
                    <template #default="{row}">
                        <el-button v-if="row.status === 'ignored'" size="small" @click="changeStatus(row, 'new')">Watch</el-button>
                        <el-button v-else size="small" @click="changeStatus(row, 'ignored')">Ignore</el-button>
                    </template>
                </el-table-column>
                <template #empty>{{ emptyText }}</template>
            </el-table>

            <div class="fql_pager">
                <el-popconfirm title="Delete all logs? This cannot be undone." width="240" confirm-button-text="Delete"
                               confirm-button-type="danger" cancel-button-text="Cancel" @confirm="deleteAllLogs()">
                    <template #reference>
                        <el-button size="small" :loading="deleting">Delete All Logs</el-button>
                    </template>
                </el-popconfirm>
                <el-pagination v-model:current-page="page" v-model:page-size="perPage" :total="total" :page-sizes="[20, 50, 100]"
                               layout="total, sizes, prev, pager, next" @change="fetchLogs()"/>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'Logs',
    data() {
        return {
            logs: [],
            page: 1,
            perPage: 20,
            total: 0,
            context: '',
            showIgnores: 'no',
            sortBy: 'updated_at',
            sortType: 'descending',
            sortOrders: ['descending', 'ascending'],
            loading: false,
            deleting: false,
            lastRequest: 0
        }
    },
    computed: {
        emptyText() {
            if (this.loading) {
                return ' ';
            }

            return this.showIgnores === 'yes' ? 'You have not ignored any query' : 'No query is logged yet';
        }
    },
    methods: {
        fetchFirstPage() {
            this.page = 1;
            this.fetchLogs();
        },
        fetchLogs() {
            // Only the newest request may fill the table. An older one can be slower and arrive last.
            const current = ++this.lastRequest;

            this.loading = true;
            this.$get('logs', {
                page: this.page,
                per_page: this.perPage,
                context: this.context || '',
                show_ignores: this.showIgnores,
                sortBy: this.sortBy,
                sortType: this.sortType === 'ascending' ? 'ASC' : 'DESC'
            })
                .then(response => {
                    if (current === this.lastRequest) {
                        this.logs = response.logs.data;
                        this.total = response.logs.total;
                    }
                })
                .catch(this.$handleError)
                .finally(() => {
                    if (current === this.lastRequest) {
                        this.loading = false;
                    }
                });
        },
        changeSort({prop, order}) {
            this.sortBy = prop;
            this.sortType = order;
            this.fetchFirstPage();
        },
        changeStatus(row, status) {
            this.$put('logs/' + row.id, {status})
                .catch(this.$handleError)
                .finally(() => this.fetchLogs());
        },
        deleteAllLogs() {
            this.deleting = true;
            this.$post('logs/truncate')
                .then(response => {
                    this.$success(response.message);
                    this.fetchFirstPage();
                })
                .catch(this.$handleError)
                .finally(() => {
                    this.deleting = false;
                });
        },
        isSlow(row) {
            return row.ltime >= this.appVars.db_expensive;
        },
        // Without the namespaces, or a framework caller fills seven lines. The full name is in the title and the backtrace.
        // In parts, so a line breaks after "->" and not in the middle of it.
        callerParts(caller) {
            return (caller || '').replace(/\w+\\/g, '').split(/(?<=->|::)/).map(part => {
                const [, name, arrow] = part.match(/^(.*?)(->|::)?$/);
                return {name, arrow};
            });
        },
        formatTime(seconds) {
            return seconds >= 1 ? seconds.toFixed(2) + ' s' : (seconds * 1000).toFixed(2) + ' ms';
        },
        // The server sends the time of the site. It is read and printed without a time zone, so it does not shift.
        formatDate(value) {
            return value ? new Date(value.replace(' ', 'T')).toLocaleString([], {dateStyle: 'medium', timeStyle: 'short'}) : '';
        }
    },
    mounted() {
        this.fetchLogs();
    }
}
</script>
