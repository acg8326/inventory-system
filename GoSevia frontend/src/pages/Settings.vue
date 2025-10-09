<script setup>
import axios from 'axios'; import { ref, onMounted } from 'vue'
const settings = ref(null)
onMounted(async ()=>{
  const api = axios.create({ baseURL: import.meta.env.VITE_API_BASE_URL, withCredentials:true })
  const { data } = await api.get('/org/settings').catch(()=>({data:null}))
  settings.value = data
})
</script>
<template>
  <div>
    <h3>Settings</h3>
    <pre>{{ settings }}</pre>
  </div>
</template>
