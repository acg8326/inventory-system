<script setup>
import axios from 'axios'; import { ref, onMounted } from 'vue'
const items = ref([])
onMounted(async ()=>{
  const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL, withCredentials:true })
  const { data } = await api.get('/inventory').catch(()=>({data:[]}))
  items.value = data
})
</script>
<template>
  <div><h3>Inventory</h3><pre>{{ items }}</pre></div>
</template>
