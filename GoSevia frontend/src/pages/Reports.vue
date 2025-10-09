<script setup>
import axios from 'axios'; import { ref, onMounted } from 'vue'
const sales = ref([]); const inventory = ref([])
onMounted(async ()=>{
  const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL, withCredentials:true })
  const s = await api.get('/reports/sales/summary').catch(()=>({data:[]}))
  const i = await api.get('/reports/inventory/status').catch(()=>({data:[]}))
  sales.value = s.data; inventory.value = i.data
})
</script>
<template>
  <div>
    <h3>Reports</h3>
    <h6 class="mt-3">Sales Summary</h6>
    <pre>{{ sales }}</pre>
    <h6 class="mt-3">Inventory Status</h6>
    <pre>{{ inventory }}</pre>
  </div>
</template>
