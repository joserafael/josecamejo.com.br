import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './composables/theme';
import './assets/theme.css';
import './assets/admin.css';

createApp(App).use(router).mount('#app');
