import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './composables/theme';
import './assets/theme.css';

createApp(App).use(router).mount('#app');
