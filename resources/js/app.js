import '../css/app.css';
import './bootstrap';

import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from './src/App.vue';
import router from './src/router';
import { useThemeStore } from './src/stores/theme';

const app = createApp(App);
app.use(createPinia());
app.use(router);
app.mount('#app');

useThemeStore().init();