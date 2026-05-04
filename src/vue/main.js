import { createApp } from 'vue';
import App from './App.vue';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('app');
    if (root) {
        createApp(App).mount(root);
    }
});
