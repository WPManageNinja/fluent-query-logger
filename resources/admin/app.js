import {createApp, reactive} from 'vue';
import {createRouter, createWebHashHistory} from 'vue-router';
import {
    ElButton, ElCheckbox, ElCheckboxGroup, ElDropdown, ElDropdownItem, ElDropdownMenu, ElLoading, ElNotification, ElOption,
    ElPagination, ElPopconfirm, ElRadioButton, ElRadioGroup, ElSelect, ElSwitch, ElTable, ElTableColumn, provideGlobalConfig
} from 'element-plus';
import 'element-plus/es/components/button/style/css';
import 'element-plus/es/components/checkbox/style/css';
import 'element-plus/es/components/checkbox-group/style/css';
import 'element-plus/es/components/dropdown/style/css';
import 'element-plus/es/components/dropdown-item/style/css';
import 'element-plus/es/components/dropdown-menu/style/css';
import 'element-plus/es/components/loading/style/css';
import 'element-plus/es/components/notification/style/css';
import 'element-plus/es/components/option/style/css';
import 'element-plus/es/components/pagination/style/css';
import 'element-plus/es/components/popconfirm/style/css';
import 'element-plus/es/components/radio-button/style/css';
import 'element-plus/es/components/radio-group/style/css';
import 'element-plus/es/components/select/style/css';
import 'element-plus/es/components/switch/style/css';
import 'element-plus/es/components/table/style/css';
import 'element-plus/es/components/table-column/style/css';
import './styles/theme.css';
import './styles/layout.css';
import App from './App.vue';
import Logs from './Components/Logs.vue';
import Settings from './Components/Settings.vue';
import rest from './rest';

const app = createApp(App);

// Register each Element Plus component here, with its CSS above. Importing all of it makes the app much larger.
[
    ElButton, ElCheckbox, ElCheckboxGroup, ElDropdown, ElDropdownItem, ElDropdownMenu, ElOption, ElPagination,
    ElPopconfirm, ElRadioButton, ElRadioGroup, ElSelect, ElSwitch, ElTable, ElTableColumn
].forEach(component => app.component(component.name, component));

app.use(ElLoading);

// The menu and the toolbar of wp-admin are at 9990 and 99999, so the popups must start above them.
provideGlobalConfig({zIndex: 100000}, app, true);

function notify(type, message) {
    ElNotification({type, message, position: 'bottom-right'});
}

app.config.globalProperties.appVars = reactive(window.fluentFrameworkAdmin);

app.mixin({
    methods: {
        $get: rest.get,
        $post: rest.post,
        $put: rest.put,
        $success: message => notify('success', message),
        $handleError: error => notify('error', (error && error.message) || 'Something went wrong. Please try again.')
    }
});

app.use(createRouter({
    history: createWebHashHistory(),
    routes: [
        {path: '/', name: 'logs', component: Logs},
        {path: '/settings', name: 'settings', component: Settings}
    ]
}));

app.mount('#fluent-query-logger-app');
