<template>
  <div class="data-table-container">
    <!-- Header with search and actions -->
    <div v-if="showHeader" class="d-flex justify-content-between align-items-center mb-3">
      <div class="d-flex align-items-center">
        <h5 v-if="title" class="mb-0 me-3">{{ title }}</h5>
        <div v-if="showSearch" class="input-group" style="width: 300px;">
          <span class="input-group-text">
            <i class="bi bi-search"></i>
          </span>
          <input 
            v-model="searchQuery"
            type="text" 
            class="form-control" 
            :placeholder="searchPlaceholder"
            @input="handleSearch"
          >
        </div>
      </div>
      <div class="d-flex gap-2">
        <slot name="actions"></slot>
      </div>
    </div>

    <!-- Loading state -->
    <div v-if="loading" class="text-center py-4">
      <LoadingSpinner :show-message="true" message="Loading data..." />
    </div>

    <!-- Error state -->
    <AlertMessage 
      v-if="error" 
      type="danger" 
      :message="error" 
      @dismiss="$emit('clearError')"
    />

    <!-- Empty state -->
    <div v-else-if="!loading && filteredData.length === 0" class="text-center py-5">
      <i :class="emptyIcon" class="display-1 text-muted mb-3"></i>
      <h5 class="text-muted">{{ emptyMessage }}</h5>
      <p class="text-muted">{{ emptyDescription }}</p>
      <slot name="empty-actions"></slot>
    </div>

    <!-- Data table -->
    <div v-else class="table-responsive">
      <table class="table table-hover">
        <thead class="table-dark">
          <tr>
            <th 
              v-for="column in columns" 
              :key="column.key"
              :class="getHeaderClass(column)"
              @click="handleSort(column)"
            >
              <div class="d-flex align-items-center">
                <span>{{ column.label }}</span>
                <i 
                  v-if="column.sortable" 
                  :class="getSortIcon(column.key)"
                  class="ms-1"
                ></i>
              </div>
            </th>
            <th v-if="hasActions" class="text-center" style="width: 120px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr 
            v-for="(item, index) in paginatedData" 
            :key="getRowKey(item, index)"
            :class="getRowClass(item, index)"
          >
            <td 
              v-for="column in columns" 
              :key="column.key"
              :class="getCellClass(column, item)"
            >
              <slot 
                :name="`cell-${column.key}`" 
                :item="item" 
                :value="getCellValue(item, column.key)"
                :index="index"
              >
                {{ formatCellValue(item, column) }}
              </slot>
            </td>
            <td v-if="hasActions" class="text-center">
              <div class="btn-group btn-group-sm">
                <slot name="actions" :item="item" :index="index"></slot>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="showPagination && totalPages > 1" class="d-flex justify-content-between align-items-center mt-3">
      <div class="text-muted">
        Showing {{ startItem }} to {{ endItem }} of {{ totalItems }} entries
        <span v-if="isFiltered">(filtered from {{ data.length }} total entries)</span>
      </div>
      
      <nav>
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item" :class="{ disabled: currentPage === 1 }">
            <button class="page-link" @click="goToPage(currentPage - 1)" :disabled="currentPage === 1">
              Previous
            </button>
          </li>
          
          <li 
            v-for="page in visiblePages" 
            :key="page"
            class="page-item" 
            :class="{ active: page === currentPage }"
          >
            <button class="page-link" @click="goToPage(page)">{{ page }}</button>
          </li>
          
          <li class="page-item" :class="{ disabled: currentPage === totalPages }">
            <button class="page-link" @click="goToPage(currentPage + 1)" :disabled="currentPage === totalPages">
              Next
            </button>
          </li>
        </ul>
      </nav>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, useSlots } from 'vue'
import LoadingSpinner from './LoadingSpinner.vue'
import AlertMessage from './AlertMessage.vue'

const props = defineProps({
  data: { type: Array, default: () => [] },
  columns: { type: Array, required: true },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  title: { type: String, default: '' },
  showHeader: { type: Boolean, default: true },
  showSearch: { type: Boolean, default: true },
  searchPlaceholder: { type: String, default: 'Search...' },
  showPagination: { type: Boolean, default: true },
  pageSize: { type: Number, default: 10 },
  emptyMessage: { type: String, default: 'No data available' },
  emptyDescription: { type: String, default: 'There are no items to display at the moment.' },
  emptyIcon: { type: String, default: 'bi bi-inbox' },
  rowKey: { type: String, default: 'id' }
})

const emit = defineEmits(['search', 'sort', 'page-change', 'clearError'])

const slots = useSlots()

const searchQuery = ref('')
const sortField = ref('')
const sortDirection = ref('asc')
const currentPage = ref(1)

function getCellValue(item, key) {
  return key.split('.').reduce((obj, prop) => obj?.[prop], item) ?? ''
}

function formatCellValue(item, column) {
  const value = getCellValue(item, column.key)
  if (column.format) return column.format(value, item)
  return value
}

function getRowKey(item, index) {
  return getCellValue(item, props.rowKey) || index
}

function getHeaderClass(column) {
  const classes = []
  if (column.sortable) classes.push('sortable-header', 'user-select-none')
  if (column.align) classes.push(`text-${column.align}`)
  return classes
}

function getCellClass(column, item) {
  const classes = []
  if (column.align) classes.push(`text-${column.align}`)
  if (column.cellClass) {
    if (typeof column.cellClass === 'function') classes.push(column.cellClass(item))
    else classes.push(column.cellClass)
  }
  return classes
}

function getRowClass(item, index) {
  return []
}

function getSortIcon(field) {
  if (sortField.value !== field) return 'bi bi-arrow-down-up opacity-50'
  return sortDirection.value === 'asc' ? 'bi bi-arrow-up' : 'bi bi-arrow-down'
}

function handleSearch() {
  currentPage.value = 1
  emit('search', searchQuery.value)
}

function handleSort(column) {
  if (!column.sortable) return
  if (sortField.value === column.key) {
    sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortField.value = column.key
    sortDirection.value = 'asc'
  }
  emit('sort', { field: sortField.value, direction: sortDirection.value })
}

function goToPage(page) {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
  emit('page-change', page)
}

const hasActions = computed(() => !!slots.actions)

const filteredData = computed(() => {
  let filtered = [...props.data]
  if (searchQuery.value.trim()) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(item =>
      props.columns.some(column => {
        const value = getCellValue(item, column.key)
        return String(value).toLowerCase().includes(query)
      })
    )
  }
  if (sortField.value) {
    filtered.sort((a, b) => {
      const aVal = getCellValue(a, sortField.value)
      const bVal = getCellValue(b, sortField.value)
      let comparison = 0
      if (aVal > bVal) comparison = 1
      if (aVal < bVal) comparison = -1
      return sortDirection.value === 'desc' ? -comparison : comparison
    })
  }
  return filtered
})

const totalItems = computed(() => filteredData.value.length)
const totalPages = computed(() => Math.ceil(totalItems.value / props.pageSize))

const paginatedData = computed(() => {
  const start = (currentPage.value - 1) * props.pageSize
  const end = start + props.pageSize
  return filteredData.value.slice(start, end)
})

const startItem = computed(() => totalItems.value === 0 ? 0 : (currentPage.value - 1) * props.pageSize + 1)
const endItem = computed(() => Math.min(currentPage.value * props.pageSize, totalItems.value))
const isFiltered = computed(() => searchQuery.value.trim() !== '')

const visiblePages = computed(() => {
  const pages = []
  const total = totalPages.value
  const current = currentPage.value
  if (total <= 7) {
    for (let i = 1; i <= total; i++) pages.push(i)
  } else {
    if (current <= 4) {
      for (let i = 1; i <= 5; i++) pages.push(i)
      pages.push('...')
      pages.push(total)
    } else if (current >= total - 3) {
      pages.push(1)
      pages.push('...')
      for (let i = total - 4; i <= total; i++) pages.push(i)
    } else {
      pages.push(1)
      pages.push('...')
      for (let i = current - 1; i <= current + 1; i++) pages.push(i)
      pages.push('...')
      pages.push(total)
    }
  }
  return pages.filter(p => p !== '...' || pages.indexOf(p) === pages.lastIndexOf(p))
})

watch(() => props.data, () => { currentPage.value = 1 })
</script>

<style scoped>
.sortable-header {
  cursor: pointer;
}

.sortable-header:hover {
  background-color: rgba(255, 255, 255, 0.1);
}

.table-responsive {
  border-radius: 0.375rem;
  overflow: hidden;
}

.table {
  margin-bottom: 0;
}

.page-link {
  border: none;
  color: var(--bs-primary);
}

.page-link:hover {
  background-color: var(--bs-primary);
  color: white;
}

.page-item.active .page-link {
  background-color: var(--bs-primary);
  border-color: var(--bs-primary);
}
</style>