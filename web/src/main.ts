import { createApp } from 'vue'
import { router, pinia } from './router'
import App from './App.vue'
import './styles.css'

createApp(App).use(pinia).use(router).mount('#app')
