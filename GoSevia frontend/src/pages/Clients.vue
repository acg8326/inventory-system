<script setup>
import axios from 'axios'; import { ref, onMounted } from 'vue'
const clients = ref([])
onMounted(async ()=>{
  const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL, withCredentials:true })
  const { data } = await api.get('/clients').catch(()=>({data:[]}))
  clients.value = data
})
</script>
<template>
  <div><h3>Clients</h3><pre>{{ clients }}</pre></div>
</template>
