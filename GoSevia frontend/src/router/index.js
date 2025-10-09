
import { createRouter, createWebHistory } from 'vue-router'
import Login from '../pages/Login.vue'
import Dashboard from '../pages/Dashboard.vue'
import Inventory from '../pages/Inventory.vue'
import Clients from '../pages/Clients.vue'
import Invoices from '../pages/Invoices.vue'
import Reports from '../pages/Reports.vue'
import Settings from '../pages/Settings.vue'

const routes = [
  { path:'/login', component: Login },
  { path:'/', component: Dashboard },
  { path:'/inventory', component: Inventory },
  { path:'/clients', component: Clients },
  { path:'/invoices', component: Invoices },
  { path:'/reports', component: Reports },
  { path:'/settings', component: Settings },
]
export default createRouter({ history:createWebHistory(), routes })
