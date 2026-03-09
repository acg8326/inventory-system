
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import App from './pages/App.vue'
import { installSessionCleanup } from './utils/storage.js'

// Migrate legacy sessionStorage tokens to localStorage (cross-tab fix)
installSessionCleanup()

// Styles
import 'bootstrap/dist/css/bootstrap.css'
import 'bootstrap-icons/font/bootstrap-icons.css'
import './assets/styles.css'
import './assets/dark-theme.css'
import './assets/toast.css'

// Bootstrap JavaScript
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

// Create Vue app
const app = createApp(App)

// Create Pinia store
const pinia = createPinia()

// Use plugins
app.use(pinia)
app.use(router)

// Mount app
app.mount('#app')
