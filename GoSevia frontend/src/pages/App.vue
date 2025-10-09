<template>
  <div class='container py-3'>
    <h2 class='mb-3'>GoSevia</h2>
    <div class='mb-3'>
      <router-link class='btn btn-dark btn-sm me-2' to='/'>Dashboard</router-link>
      <router-link class='btn btn-outline-dark btn-sm me-2' to='/inventory'>Inventory</router-link>
      <router-link class='btn btn-outline-dark btn-sm me-2' to='/clients'>Clients</router-link>
      <router-link class='btn btn-outline-dark btn-sm me-2' to='/invoices'>Invoices</router-link>
      <router-link class='btn btn-outline-dark btn-sm me-2' to='/reports'>Reports</router-link>
      <router-link class='btn btn-outline-dark btn-sm' to='/settings'>Settings</router-link>
    </div>
    <router-view />
  </div>
</template>
