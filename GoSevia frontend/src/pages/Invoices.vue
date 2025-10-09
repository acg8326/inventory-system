<script setup>
import axios from 'axios'; import { ref, onMounted } from 'vue'
const invoices = ref([])
onMounted(async ()=>{
  const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL, withCredentials:true })
  const { data } = await api.get('/invoices').catch(()=>({data:[]}))
  invoices.value = data
})
</script>
<template>
  <div><h3>Invoices</h3><pre>{{ invoices }}</pre></div>
</template>
