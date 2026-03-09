<template>
  <div class="inventory-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">{{ labelMap.pageEyebrow }}</div>
        <div class="title-row">
          <h1 class="page-title">{{ labelMap.pageTitle }}</h1>
          <div v-if="topProduct" class="top-product-badge">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
              <path d="M7 1l1.8 3.6L13 5.3l-3 2.9.7 4.1L7 10.3 3.3 12.3l.7-4.1-3-2.9 4.2-.7z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
            </svg>
            <span class="top-label">Top Selling</span>
            <span class="top-name">{{ topProduct.name }}</span>
          </div>
        </div>
      </div>
      <div class="header-right">
        <button class="action-btn accent" @click="showAddItemModal = true">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
          {{ labelMap.addBtn }}
        </button>
        <button v-if="canBulkImport" class="action-btn" @click="showImportModal = true">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 2v8M4 7l3.5 3.5L11 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M2 12h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          Import CSV
        </button>
        <div v-else class="upgrade-hint" title="Upgrade to Growth plan for CSV import">
          <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
            <rect x="3" y="6" width="7" height="5" rx="1" stroke="currentColor" stroke-width="1.2"/>
            <path d="M4.5 6V4.5a2 2 0 014 0V6" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
          </svg>
          Import CSV
          <span class="plan-badge">Growth</span>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="loading-state">
      <div class="loading-spinner"></div>
      <span>Loading inventory...</span>
    </div>

    <template v-else>

      <!-- ── KPI Strip ── -->
      <div class="kpi-strip">
        <div class="kpi-card" @click="activeFilter = 'all'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(30,58,138,0.08)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="2" y="5" width="14" height="10" rx="2" stroke="#1e3a8a" stroke-width="1.5"/>
                <path d="M5 5V3.5A1.5 1.5 0 016.5 2h5A1.5 1.5 0 0113 3.5V5" stroke="#1e3a8a" stroke-width="1.5"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">total</div>
          </div>
          <div class="kpi-value">{{ inventory.length }}</div>
          <div class="kpi-label">Total Items</div>
        </div>

        <div class="kpi-card" @click="activeFilter = 'low_stock'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(245,158,11,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M9 2L2 14h14L9 2z" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                <path d="M9 8v3M9 13h.01" stroke="#f59e0b" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="lowStockCount > 0 ? 'trend-down' : 'trend-up'">
              {{ lowStockCount > 0 ? 'needs restock' : 'healthy' }}
            </div>
          </div>
          <div class="kpi-value">{{ lowStockCount }}</div>
          <div class="kpi-label">Low Stock</div>
        </div>

        <div class="kpi-card" @click="activeFilter = 'out_of_stock'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(239,68,68,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="2" y="5" width="14" height="10" rx="2" stroke="#ef4444" stroke-width="1.5"/>
                <line x1="4" y1="4" x2="14" y2="14" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="outOfStockCount > 0 ? 'trend-down' : 'trend-up'">
              {{ outOfStockCount > 0 ? 'needs restock' : 'all stocked' }}
            </div>
          </div>
          <div class="kpi-value">{{ outOfStockCount }}</div>
          <div class="kpi-label">Out of Stock</div>
        </div>

        <div v-if="!isStaff" class="kpi-card">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(16,185,129,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#10b981" stroke-width="1.5"/>
                <path d="M9 5v1.5M9 11.5V13M6.5 8C6.5 7 7.5 6.5 9 6.5s2.5.8 2.5 2-1 2-2.5 2-2.5.8-2.5 2 1 1.5 2.5 1.5 2.5-.5 2.5-1.5" stroke="#10b981" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">value</div>
          </div>
          <div class="kpi-value">₱{{ formatCurrency(totalInventoryValue) }}</div>
          <div class="kpi-label">Total Value</div>
        </div>
      </div>

      <!-- ── Low Stock Alert ── -->
      <div v-if="lowStockItems.length > 0" class="alert-banner">
        <div class="alert-banner-icon">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M8 1.5L1 13h14L8 1.5z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
            <path d="M8 7v3M8 12h.01" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
          </svg>
        </div>
        <span>{{ lowStockItems.length }} item{{ lowStockItems.length > 1 ? 's' : '' }} running low:</span>
        <strong>{{ lowStockItems.slice(0, 3).map(i => i.name).join(', ') }}</strong>
        <span v-if="lowStockItems.length > 3"> +{{ lowStockItems.length - 3 }} more</span>
        <button class="alert-action" @click="activeFilter = 'low_stock'">View all →</button>
      </div>

      <!-- ── Main Content Card ── -->
      <div class="content-card">
        <div class="card-toolbar">
          <!-- Filter Chips -->
          <div class="chips">
            <button class="chip" :class="{ active: activeFilter === 'all' }" @click="activeFilter = 'all'">
              All <span class="chip-count">{{ inventory.length }}</span>
            </button>
            <button class="chip" :class="{ active: activeFilter === 'new' }" @click="activeFilter = 'new'">
              New this month
            </button>
            <button class="chip" :class="{ active: activeFilter === 'low_stock' }" @click="activeFilter = 'low_stock'">
              Low stock <span v-if="lowStockCount > 0" class="chip-count warn">{{ lowStockCount }}</span>
            </button>
            <button class="chip" :class="{ active: activeFilter === 'out_of_stock' }" @click="activeFilter = 'out_of_stock'">
              Out of stock <span v-if="outOfStockCount > 0" class="chip-count danger">{{ outOfStockCount }}</span>
            </button>
            <button class="chip" :class="{ active: activeFilter === 'needs_attention' }" @click="activeFilter = 'needs_attention'">
              Needs attention <span v-if="needsAttentionCount > 0" class="chip-count warn">{{ needsAttentionCount }}</span>
            </button>
            <button v-if="businessType === 'mixed'" class="chip" :class="{ active: activeFilter === 'services' }" @click="activeFilter = 'services'">
              Services
            </button>
          </div>

          <!-- Search -->
          <div class="search-box">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <circle cx="6.5" cy="6.5" r="4.5" stroke="#9ca3af" stroke-width="1.4"/>
              <path d="M10 10l3 3" stroke="#9ca3af" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
            <input v-model="searchQuery" placeholder="Search items..." @input="debouncedSearch" />
          </div>
        </div>

        <!-- Error State -->
        <div v-if="error" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="18" cy="18" r="15" stroke="#ef4444" stroke-width="1.5" opacity="0.4"/>
            <path d="M18 12v8M18 24h.01" stroke="#ef4444" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <p>{{ error }}</p>
          <button class="action-btn" @click="loadInventory">Retry</button>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredInventory.length === 0 && !searchQuery && activeFilter === 'all'" class="empty-state">
          <svg width="44" height="44" viewBox="0 0 44 44" fill="none">
            <rect x="8" y="14" width="28" height="20" rx="3" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M14 14v-4a3 3 0 013-3h10a3 3 0 013 3v4" stroke="#d1d5db" stroke-width="1.5"/>
          </svg>
          <h3>{{ labelMap.emptyTitle }}</h3>
          <p>{{ labelMap.emptyDesc }}</p>
          <button class="action-btn accent" @click="showAddItemModal = true">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            {{ labelMap.addBtn }}
          </button>
        </div>

        <!-- Search/Filter Empty -->
        <div v-else-if="filteredInventory.length === 0" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="16" cy="16" r="10" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M24 24l6 6" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <h3>No items found</h3>
          <p>Try adjusting your search or filter</p>
        </div>

        <!-- ── Inventory Table ── -->
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Stock</th>
                <th v-if="!isStaff">Price</th>
                <th>Status</th>
                <th class="actions-th">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in filteredInventory" :key="item.id" class="clickable-row" @click="viewItem(item)">
                <td class="name-cell">
                  <div>{{ item.name }}</div>
                  <div v-if="item.sku" class="meta-sub">SKU: {{ item.sku }}</div>
                </td>
                <td class="meta-cell">{{ item.category || '—' }}</td>
                <td>
                  <span class="stock-value" :class="{ zero: item.qty_on_hand <= 0 }">{{ item.qty_on_hand }}</span>
                  <span v-if="item.unit" class="unit-text">{{ item.unit }}</span>
                </td>
                <td v-if="!isStaff" class="amount-cell">₱{{ formatPrice(item.catalog_price) }}</td>
                <td>
                  <span class="status-badge" :class="'badge-' + getStockStatusClass(item)">
                    {{ getStockStatus(item) }}
                  </span>
                </td>
                <td>
                  <div class="row-actions" @click.stop>
                    <button class="row-btn" @click="viewItem(item)" title="View Details">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M1 7s2.5-4.5 6-4.5S13 7 13 7s-2.5 4.5-6 4.5S1 7 1 7z" stroke="currentColor" stroke-width="1.2"/>
                        <circle cx="7" cy="7" r="2" stroke="currentColor" stroke-width="1.2"/>
                      </svg>
                    </button>
                    <button class="row-btn" @click="editItem(item)" title="Edit">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M10.5 1.5l2 2-8.5 8.5H2v-2l8.5-8.5z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <button class="row-btn" @click="adjustStock(item)" title="Adjust Stock">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <rect x="2" y="4" width="10" height="8" rx="1.5" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M5 4V2.5A2 2 0 017 .5v0a2 2 0 012 2V4" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M7 7v3M5.5 8.5h3" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
                      </svg>
                    </button>
                    <button class="row-btn danger" @click="confirmDelete(item)" title="Delete">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M3 4h8l-.75 8.25a1 1 0 01-1 .75H4.75a1 1 0 01-1-.75L3 4z" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M1.5 4h11M5.5 2h3" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- ── Recent Activity ── -->
    <div v-if="recentMovements.length > 0 && !isLoading" class="recent-activity-card">
      <div class="activity-header">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <h3>Recent Activity</h3>
      </div>
      <div class="activity-feed">
        <div v-for="m in recentMovements" :key="m.id" class="activity-row" @click="viewItemById(m.inventory_id)">
          <div class="activity-icon" :class="m.quantity_changed > 0 ? 'icon-positive' : 'icon-negative'">
            <svg v-if="m.quantity_changed > 0" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="5 12 12 5 19 12"/></svg>
            <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
          </div>
          <div class="activity-info">
            <strong>{{ m.item_name }}</strong>
            <div class="activity-meta">{{ m.reason || m.reference_type }} · {{ timeAgo(m.created_at) }}</div>
          </div>
          <span class="activity-badge" :class="m.quantity_changed > 0 ? 'positive' : 'negative'">
            {{ m.quantity_changed > 0 ? '+' : '' }}{{ m.quantity_changed }} {{ m.item_unit || 'units' }}
          </span>
        </div>
      </div>
    </div>

    <!-- ═══════════════════════════════════════ -->
    <!-- ──           MODALS                 ── -->
    <!-- ═══════════════════════════════════════ -->

    <!-- Add/Edit Item Modal -->
    <div v-if="showAddItemModal || showEditItemModal" class="modal-overlay">
      <div class="gs-modal" @click.stop>
        <div class="modal-header">
          <h2>{{ showEditItemModal ? 'Edit ' + (businessType === 'service' ? 'Service' : businessType === 'product' ? 'Product' : 'Item') : 'Add New ' + (businessType === 'service' ? 'Service' : businessType === 'product' ? 'Product' : 'Item') }}</h2>
          <button class="modal-close" @click="closeModals">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <form @submit.prevent="submitItemForm" class="modal-body">
          <div class="form-grid">
            <div class="field">
              <label for="itemName">{{ labelMap.itemName }}</label>
              <input id="itemName" v-model="itemForm.name" type="text" :placeholder="labelMap.itemNamePlaceholder" required :disabled="isSubmitting" />
              <div v-if="itemFormErrors.name" class="field-error">{{ itemFormErrors.name }}</div>
            </div>
            <div class="field">
              <label for="itemSku">SKU</label>
              <input id="itemSku" v-model="itemForm.sku" type="text" placeholder="Enter SKU" :disabled="isSubmitting" />
              <div v-if="itemFormErrors.sku" class="field-error">{{ itemFormErrors.sku }}</div>
            </div>
            <div class="field">
              <label for="itemCategory">Category</label>
              <input id="itemCategory" v-model="itemForm.category" type="text" :placeholder="labelMap.categoryPlaceholder" :disabled="isSubmitting" />
            </div>
            <div class="field">
              <label for="itemUnit">Unit</label>
              <select id="itemUnit" v-model="itemForm.unit" :disabled="isSubmitting">
                <option value="">Select unit</option>
                <option v-for="u in unitOptions" :key="u.value" :value="u.value">{{ u.label }}</option>
              </select>
            </div>
            <div class="field">
              <label for="itemPrice">{{ labelMap.priceName }}</label>
              <input id="itemPrice" v-model="itemForm.catalog_price" type="number" step="0.01" min="0" placeholder="0.00" required :disabled="isSubmitting" />
              <div v-if="itemFormErrors.catalog_price" class="field-error">{{ itemFormErrors.catalog_price }}</div>
            </div>
            <div class="field">
              <label for="itemStock">{{ labelMap.stockName }}</label>
              <input id="itemStock" v-model="itemForm.qty_on_hand" type="number" min="0" placeholder="0" required :disabled="isSubmitting" />
              <div v-if="itemFormErrors.qty_on_hand" class="field-error">{{ itemFormErrors.qty_on_hand }}</div>
            </div>
            <div class="field">
              <label for="itemReorder">{{ labelMap.reorderName }}</label>
              <input id="itemReorder" v-model="itemForm.reorder_level" type="number" min="0" placeholder="0" :disabled="isSubmitting" />
              <small class="field-help" style="color: #dc2626; font-style: italic;">If not set, the low stock alert threshold from Settings ({{ defaultLowStockThreshold }}) will apply.</small>
            </div>
          </div>
        </form>
        <div class="modal-footer">
          <button type="button" class="modal-btn secondary" @click="closeModals" :disabled="isSubmitting">Cancel</button>
          <button type="submit" class="modal-btn primary" @click="submitItemForm" :disabled="isSubmitting || !itemForm.name || !itemForm.catalog_price">
            <span v-if="isSubmitting" class="btn-spinner"></span>
            {{ showEditItemModal ? 'Update' : 'Add' }} {{ businessType === 'service' ? 'Service' : businessType === 'product' ? 'Product' : 'Item' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div v-if="showStockModal" class="modal-overlay">
      <div class="gs-modal" @click.stop>
        <div class="modal-header">
          <h2>Adjust Stock — {{ selectedItem?.name }}</h2>
          <button class="modal-close" @click="closeModals">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <form @submit.prevent="submitStockAdjustment" class="modal-body">
          <div class="stock-current">
            <label>Current Stock</label>
            <div class="stock-current-value">{{ selectedItem?.qty_on_hand || 0 }} {{ selectedItem?.unit || 'units' }}</div>
          </div>
          <div class="field">
            <label for="adjustmentType">Adjustment Type</label>
            <select id="adjustmentType" v-model="stockForm.adjustment_type" required :disabled="isSubmitting">
              <option value="">Select adjustment type</option>
              <option value="add">Add Stock</option>
              <option value="deduct">Deduct Stock</option>
              <option value="set">Set Stock Level</option>
            </select>
          </div>
          <div class="field">
            <label for="adjustmentQuantity">{{ stockForm.adjustment_type === 'set' ? 'New Stock Level' : 'Quantity' }} *</label>
            <input id="adjustmentQuantity" v-model="stockForm.quantity" type="number" min="0" step="1" placeholder="0" required :disabled="isSubmitting" />
          </div>
          <div class="field">
            <label for="adjustmentReason">Reason *</label>
            <select id="adjustmentReason" v-model="stockForm.reason" required :disabled="isSubmitting">
              <option value="">Select reason</option>
              <option value="Stock received">Stock received</option>
              <option value="Stock damaged">Stock damaged</option>
              <option value="Stock stolen">Stock stolen</option>
              <option value="Stock correction">Stock correction</option>
              <option value="Physical count">Physical count</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="field">
            <label for="adjustmentNotes">Notes</label>
            <textarea id="adjustmentNotes" v-model="stockForm.notes" placeholder="Additional notes (optional)" rows="3" :disabled="isSubmitting"></textarea>
          </div>
          <div v-if="stockForm.adjustment_type && stockForm.quantity" class="stock-preview">
            <div class="preview-label">Preview</div>
            <div class="preview-calc">
              <span class="old">{{ selectedItem?.qty_on_hand || 0 }}</span>
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path d="M3 8h10M10 5l3 3-3 3" stroke="#6b7280" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span class="new" :class="{ 'negative': stockForm.adjustment_type === 'deduct' && parseFloat(stockForm.quantity) > (selectedItem?.qty_on_hand || 0) }">{{ calculateNewStock() }}</span>
              <span class="unit-label">{{ selectedItem?.unit || 'units' }}</span>
            </div>
            <div v-if="stockForm.adjustment_type === 'deduct' && parseFloat(stockForm.quantity) > (selectedItem?.qty_on_hand || 0)" class="stock-warning">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M7 1L1 13h12L7 1z" stroke="#dc2626" stroke-width="1.2" stroke-linejoin="round"/><path d="M7 5.5V8.5M7 10v.5" stroke="#dc2626" stroke-width="1.2" stroke-linecap="round"/></svg>
              Cannot deduct more than current stock
            </div>
          </div>
        </form>
        <div class="modal-footer">
          <button type="button" class="modal-btn secondary" @click="closeModals" :disabled="isSubmitting">Cancel</button>
          <button type="submit" class="modal-btn primary" @click="submitStockAdjustment" :disabled="isSubmitting || !stockForm.adjustment_type || !stockForm.quantity || !stockForm.reason || (stockForm.adjustment_type === 'deduct' && parseFloat(stockForm.quantity) > (selectedItem?.qty_on_hand || 0))">
            <span v-if="isSubmitting" class="btn-spinner"></span>
            Adjust Stock
          </button>
        </div>
      </div>
    </div>

    <!-- Item Details Modal -->
    <div v-if="showItemDetailsModal" class="modal-overlay">
      <div class="gs-modal wide" @click.stop>
        <div class="modal-header">
          <h2>{{ selectedItem?.name }}</h2>
          <button class="modal-close" @click="closeModals">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <div class="modal-body">
          <div class="detail-sections">
            <div class="detail-section">
              <h3>Product Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>SKU</label>
                  <span>{{ selectedItem?.sku || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Category</label>
                  <span>{{ selectedItem?.category || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Unit</label>
                  <span>{{ selectedItem?.unit || '—' }}</span>
                </div>
                <div v-if="!isStaff" class="detail-item">
                  <label>Price</label>
                  <span>₱{{ formatPrice(selectedItem?.catalog_price) }}</span>
                </div>
              </div>
            </div>
            <div class="detail-section">
              <h3>Stock Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Current Stock</label>
                  <span>{{ selectedItem?.qty_on_hand || 0 }} {{ selectedItem?.unit || 'units' }}</span>
                </div>
                <div class="detail-item">
                  <label>Reorder Level</label>
                  <span>
                    {{ selectedItem?.reorder_level > 0 ? selectedItem.reorder_level : defaultLowStockThreshold }} {{ selectedItem?.unit || 'units' }}
                    <small v-if="!selectedItem?.reorder_level || selectedItem?.reorder_level <= 0" style="color: #6b7280; font-size: 11px;"> (default)</small>
                  </span>
                </div>
                <div class="detail-item">
                  <label>Status</label>
                  <span class="status-badge" :class="'badge-' + getStockStatusClass(selectedItem)">{{ getStockStatus(selectedItem) }}</span>
                </div>
                <div v-if="!isStaff" class="detail-item">
                  <label>Stock Value</label>
                  <span>₱{{ formatPrice((selectedItem?.qty_on_hand || 0) * (selectedItem?.catalog_price || 0)) }}</span>
                </div>
              </div>
            </div>
            <div class="detail-section">
              <h3>Recent Activity</h3>
              <div v-if="itemMovements.length === 0" class="empty-state small">
                <p>No recent stock movements</p>
              </div>
              <div v-else class="activity-list">
                <div v-for="movement in itemMovements.slice(0, 10)" :key="movement.id" class="activity-row">
                  <div class="activity-info">
                    <strong>{{ movement.type }}</strong>
                    <div class="activity-meta">{{ formatDate(movement.created_at) }} · {{ movement.quantity > 0 ? '+' : '' }}{{ movement.quantity }} {{ selectedItem?.unit || 'units' }}</div>
                    <div v-if="movement.reason" class="activity-reason">{{ movement.reason }}</div>
                  </div>
                  <span class="activity-badge" :class="movement.quantity > 0 ? 'positive' : 'negative'">
                    {{ movement.quantity > 0 ? '+' : '' }}{{ movement.quantity }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="modal-btn secondary" @click="adjustStock(selectedItem)">Adjust Stock</button>
          <button class="modal-btn secondary" @click="editItem(selectedItem)">Edit Item</button>
          <button class="modal-btn primary" @click="closeModals">Close</button>
        </div>
      </div>
    </div>

    <!-- CSV Import Modal -->
    <div v-if="showImportModal" class="modal-overlay">
      <div class="gs-modal import-modal" @click.stop>
        <div class="modal-header">
          <h2>Import Inventory from CSV</h2>
          <button class="modal-close" @click="closeImportModal">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <div class="modal-body">
          <!-- Step 1: Upload -->
          <div v-if="importStep === 'upload'" class="import-step">
            <div class="import-instructions">
              <h3>Upload your CSV file</h3>
              <p>Your CSV file should include columns for product information. Download our template to see the expected format.</p>
              <a :href="apiBaseUrl + '/import/template/inventory?business_type=' + businessType" class="modal-btn secondary" download>
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                  <path d="M7 2v8M4 7l3 3 3-3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M2 11h10" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
                Download Template
              </a>
            </div>
            <div class="file-drop-zone" :class="{ 'drag-over': isDragOver }" @dragover.prevent="isDragOver = true" @dragleave.prevent="isDragOver = false" @drop.prevent="handleFileDrop">
              <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
                <path d="M18 22V6M12 12l6-6 6 6" stroke="#9ca3af" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M6 26h24" stroke="#9ca3af" stroke-width="1.8" stroke-linecap="round"/>
              </svg>
              <p>Drag and drop your CSV file here, or</p>
              <label class="file-input-label">
                <input type="file" accept=".csv,.txt" @change="handleFileSelect" />
                <span class="modal-btn primary">Choose File</span>
              </label>
              <p v-if="importFile" class="selected-file">{{ importFile.name }}</p>
            </div>
            <div v-if="importFile" class="import-actions">
              <button class="modal-btn secondary" @click="importFile = null">Clear</button>
              <button class="modal-btn primary" @click="previewImport" :disabled="isImporting">
                <span v-if="isImporting" class="btn-spinner"></span>
                Preview Import
              </button>
            </div>
          </div>
          <!-- Step 2: Preview -->
          <div v-if="importStep === 'preview'" class="import-step">
            <div class="import-preview-header">
              <h3>Preview Import</h3>
              <p>{{ importPreviewData.total_count }} records found. Showing first {{ importPreviewData.preview_count }}.</p>
            </div>
            <div class="preview-table-wrapper">
              <table class="preview-table">
                <thead>
                  <tr>
                    <th v-for="header in importPreviewData.headers" :key="header">{{ header }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(record, index) in importPreviewData.records" :key="index">
                    <td v-for="header in importPreviewData.headers" :key="header">{{ record[header] || '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="import-actions">
              <button class="modal-btn secondary" @click="importStep = 'upload'">Back</button>
              <button class="modal-btn primary" @click="executeImport" :disabled="isImporting">
                <span v-if="isImporting" class="btn-spinner"></span>
                Import {{ importPreviewData.total_count }} Items
              </button>
            </div>
          </div>
          <!-- Step 3: Results -->
          <div v-if="importStep === 'results'" class="import-step">
            <div class="import-results">
              <div class="result-icon" :class="importResults.success ? 'success' : 'error'">
                <svg v-if="importResults.success" width="32" height="32" viewBox="0 0 32 32" fill="none">
                  <circle cx="16" cy="16" r="14" stroke="currentColor" stroke-width="2"/>
                  <path d="M10 16l4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <svg v-else width="32" height="32" viewBox="0 0 32 32" fill="none">
                  <circle cx="16" cy="16" r="14" stroke="currentColor" stroke-width="2"/>
                  <path d="M11 11l10 10M21 11l-10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <h3>{{ importResults.success ? 'Import Complete!' : 'Import Failed' }}</h3>
              <p>{{ importResults.message }}</p>
              <div v-if="importResults.data" class="result-stats">
                <div class="result-stat">
                  <span class="result-num success">{{ importResults.data.imported }}</span>
                  <span class="result-label">Imported</span>
                </div>
                <div class="result-stat">
                  <span class="result-num warning">{{ importResults.data.skipped }}</span>
                  <span class="result-label">Skipped</span>
                </div>
              </div>
              <div v-if="importResults.data?.errors?.length" class="import-errors">
                <h4>Errors:</h4>
                <ul>
                  <li v-for="(err, index) in importResults.data.errors.slice(0, 10)" :key="index">{{ err }}</li>
                </ul>
              </div>
            </div>
            <div class="import-actions">
              <button class="modal-btn primary" @click="finishImport">Done</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <Transition name="fade">
      <div v-if="showDeleteConfirm" class="modal-overlay">
        <div class="gs-modal confirm-modal" @click.stop>
          <div class="confirm-icon">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <path d="M6 8h16l-1.5 16.5a2 2 0 01-2 1.5H9.5a2 2 0 01-2-1.5L6 8z" stroke="#dc2626" stroke-width="1.6"/>
              <path d="M3 8h22M10 4h8" stroke="#dc2626" stroke-width="1.6" stroke-linecap="round"/>
              <path d="M11 12v8M14 12v8M17 12v8" stroke="#dc2626" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
          </div>
          <h2>Delete Item</h2>
          <p>Are you sure you want to delete <strong>"{{ itemToDelete?.name }}"</strong>? This action cannot be undone.</p>
          <div class="confirm-actions">
            <button class="modal-btn secondary" @click="showDeleteConfirm = false">Cancel</button>
            <button class="modal-btn danger" @click="executeDelete">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                <path d="M3 4h8l-.75 8.25a1 1 0 01-1 .75H4.75a1 1 0 01-1-.75L3 4z" stroke="currentColor" stroke-width="1.2"/>
                <path d="M1.5 4h11M5.5 2h3" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
              </svg>
              Delete
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- ── Toast Alerts (teleported to body to escape scroll container) ── -->
    <Teleport to="body">
      <Transition name="gs-toast">
        <div v-if="successMessage" class="gs-toast gs-toast-success">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
            <path d="M5.5 8l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          {{ successMessage }}
        </div>
      </Transition>
      <Transition name="gs-toast">
        <div v-if="errorMessage" class="gs-toast gs-toast-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
            <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
          </svg>
          {{ errorMessage }}
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'
import { useAuthStore } from '../stores/auth.js'
const route = useRoute()
const orgStore = useOrganizationStore()
const authStore = useAuthStore()
const isStaff = computed(() => authStore.userRole === 'staff')
const canBulkImport = computed(() => orgStore.canBulkImport)
const businessType = computed(() => orgStore.businessType || 'mixed')

// Business-type-aware unit options
const unitOptions = computed(() => {
  const serviceUnits = [
    { value: 'Hour', label: 'Hour' },
    { value: 'Service', label: 'Service' },
    { value: 'License', label: 'License' },
    { value: 'Package', label: 'Package' },
  ]
  const productUnits = [
    { value: 'Piece', label: 'Piece' },
    { value: 'kg', label: 'Kilogram' },
    { value: 'lbs', label: 'Pounds' },
    { value: 'Box', label: 'Box' },
    { value: 'Package', label: 'Package' },
  ]
  if (businessType.value === 'service') return serviceUnits
  if (businessType.value === 'product') return productUnits
  // mixed — show all
  return [
    { value: 'Piece', label: 'Piece' },
    { value: 'Hour', label: 'Hour' },
    { value: 'Service', label: 'Service' },
    { value: 'License', label: 'License' },
    { value: 'kg', label: 'Kilogram' },
    { value: 'lbs', label: 'Pounds' },
    { value: 'Box', label: 'Box' },
    { value: 'Package', label: 'Package' },
  ]
})

// Business-type-aware labels
const labelMap = computed(() => {
  if (businessType.value === 'service') {
    return {
      pageTitle: 'Services',
      pageEyebrow: 'Service Catalog',
      addBtn: 'Add Service',
      itemName: 'Service Name *',
      itemNamePlaceholder: 'e.g. Monthly Support Plan',
      categoryPlaceholder: 'e.g. Consulting, Development',
      priceName: 'Service Rate *',
      stockName: 'Available Capacity *',
      reorderName: 'Minimum Threshold',
      emptyTitle: 'No services yet',
      emptyDesc: 'Start by adding your first service offering',
    }
  }
  if (businessType.value === 'product') {
    return {
      pageTitle: 'Products',
      pageEyebrow: 'Inventory',
      addBtn: 'Add Product',
      itemName: 'Product Name *',
      itemNamePlaceholder: 'e.g. Wireless Mouse',
      categoryPlaceholder: 'e.g. Electronics, Packaging',
      priceName: 'Unit Price *',
      stockName: 'Stock Quantity *',
      reorderName: 'Reorder Level',
      emptyTitle: 'No products yet',
      emptyDesc: 'Start by adding your first product',
    }
  }
  return {
    pageTitle: 'Products & Services',
    pageEyebrow: 'Inventory',
    addBtn: 'Add Item',
    itemName: 'Item Name *',
    itemNamePlaceholder: 'Enter item name',
    categoryPlaceholder: 'Enter category',
    priceName: 'Catalog Price *',
    stockName: 'Stock Quantity *',
    reorderName: 'Reorder Level',
    emptyTitle: 'No inventory items yet',
    emptyDesc: 'Start by adding your first product or service',
  }
})

const inventory = ref([])
const defaultLowStockThreshold = ref(10)
const isLoading = ref(false)
const error = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const searchQuery = ref('')
const activeFilter = ref('all')

const showAddItemModal = ref(false)
const showEditItemModal = ref(false)
const showItemDetailsModal = ref(false)
const showStockModal = ref(false)
const showImportModal = ref(false)
const selectedItem = ref(null)
const isSubmitting = ref(false)

const importStep = ref('upload')
const importFile = ref(null)
const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
const importResults = ref({ success: false, message: '', data: null })
const isImporting = ref(false)
const isDragOver = ref(false)
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

const itemForm = ref({
  name: '', sku: '', category: '', unit: '',
  catalog_price: '', qty_on_hand: '', reorder_level: ''
})
const itemFormErrors = ref({})

const stockForm = ref({
  adjustment_type: '', quantity: '', reason: '', notes: ''
})

const topProduct = ref(null)
const itemMovements = ref([])
const recentMovements = ref([])
const showDeleteConfirm = ref(false)
const itemToDelete = ref(null)

// ── Computed ──
const filteredInventory = computed(() => {
  let filtered = inventory.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(item =>
      item.name.toLowerCase().includes(query) ||
      (item.sku && item.sku.toLowerCase().includes(query)) ||
      (item.category && item.category.toLowerCase().includes(query))
    )
  }

  if (activeFilter.value === 'new') {
    const oneMonthAgo = new Date()
    oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1)
    filtered = filtered.filter(item => new Date(item.created_at) > oneMonthAgo)
  } else if (activeFilter.value === 'low_stock') {
    filtered = filtered.filter(item => {
      const qty = parseInt(item.qty_on_hand) || 0
      const effectiveReorder = getEffectiveReorderLevel(item)
      return qty > 0 && qty <= effectiveReorder
    })
  } else if (activeFilter.value === 'out_of_stock') {
    filtered = filtered.filter(item => {
      const qty = parseInt(item.qty_on_hand) || 0
      return qty <= 0
    })
  } else if (activeFilter.value === 'needs_attention') {
    filtered = filtered.filter(item => {
      const qty = parseInt(item.qty_on_hand) || 0
      const effectiveReorder = getEffectiveReorderLevel(item)
      return qty <= 0 || (qty > 0 && qty <= effectiveReorder)
    })
  } else if (activeFilter.value === 'services') {
    filtered = filtered.filter(item =>
      item.unit === 'Service' || item.unit === 'Hour' ||
      item.category === 'Services' || item.category === 'Service'
    )
  }

  return filtered.sort((a, b) => a.name.localeCompare(b.name))
})

const lowStockItems = computed(() => {
  return inventory.value.filter(item => {
    const qty = parseInt(item.qty_on_hand) || 0
    const effectiveReorder = getEffectiveReorderLevel(item)
    return qty > 0 && qty <= effectiveReorder
  })
})

const lowStockCount = computed(() => lowStockItems.value.length)

const outOfStockCount = computed(() => {
  return inventory.value.filter(item => {
    const qty = parseInt(item.qty_on_hand) || 0
    return qty <= 0
  }).length
})

const needsAttentionCount = computed(() => lowStockCount.value + outOfStockCount.value)

const totalInventoryValue = computed(() => {
  return inventory.value.reduce((total, item) => {
    return total + (item.qty_on_hand * item.catalog_price)
  }, 0)
})

// ── Methods ──
const loadInventory = async () => {
  isLoading.value = true
  error.value = ''
  try {
    const response = await ApiService.getInventory()
    inventory.value = response.data || []
    if (response.default_low_stock_threshold !== undefined) {
      defaultLowStockThreshold.value = parseInt(response.default_low_stock_threshold) || 10
    }
    await Promise.all([loadTopProduct(), loadRecentMovements()])
  } catch (err) {
    console.error('Error loading inventory:', err)
    error.value = err.response?.data?.message || 'Failed to load inventory'
  } finally {
    isLoading.value = false
  }
}

const loadTopProduct = async () => {
  try {
    const response = await ApiService.getTopProducts({ limit: 1, days: 30 })
    if (response && response.length > 0) {
      topProduct.value = {
        name: response[0].product_name,
        total_sold: response[0].total_sold,
        total_revenue: response[0].total_revenue
      }
    } else {
      topProduct.value = null
    }
  } catch (err) {
    console.error('Error loading top product:', err)
    topProduct.value = null
  }
}

const loadRecentMovements = async () => {
  try {
    const response = await ApiService.get('/inventory/recent-movements?limit=8')
    recentMovements.value = response.movements || []
  } catch (err) {
    console.error('Error loading recent movements:', err)
    recentMovements.value = []
  }
}

const resetItemForm = () => {
  itemForm.value = { name: '', sku: '', category: '', unit: '', catalog_price: '', qty_on_hand: '', reorder_level: '' }
  itemFormErrors.value = {}
}

const resetStockForm = () => {
  stockForm.value = { adjustment_type: '', quantity: '', reason: '', notes: '' }
}

const validateItemForm = () => {
  const errors = {}
  if (!itemForm.value.name?.trim()) errors.name = 'Item name is required'
  if (!itemForm.value.catalog_price || itemForm.value.catalog_price < 0) errors.catalog_price = 'Catalog price is required and must be positive'
  if (itemForm.value.qty_on_hand === '' || itemForm.value.qty_on_hand < 0) errors.qty_on_hand = 'Stock quantity is required and must be non-negative'
  itemFormErrors.value = errors
  return Object.keys(errors).length === 0
}

const submitItemForm = async () => {
  if (!validateItemForm()) return
  isSubmitting.value = true
  errorMessage.value = ''
  try {
    const itemData = {
      name: itemForm.value.name.trim(),
      sku: itemForm.value.sku?.trim() || null,
      category: itemForm.value.category?.trim() || null,
      unit: itemForm.value.unit || null,
      catalog_price: parseFloat(itemForm.value.catalog_price),
      qty_on_hand: parseInt(itemForm.value.qty_on_hand),
      reorder_level: parseInt(itemForm.value.reorder_level) || 0
    }
    let response
    if (showEditItemModal.value) {
      response = await ApiService.updateInventoryItem(selectedItem.value.id, itemData)
      successMessage.value = 'Item updated successfully'
      const index = inventory.value.findIndex(i => i.id === selectedItem.value.id)
      if (index !== -1) inventory.value[index] = response.data
    } else {
      response = await ApiService.createInventoryItem(itemData)
      successMessage.value = 'Item added successfully'
      inventory.value.push(response.data)
    }
    closeModals()
    setTimeout(() => { successMessage.value = '' }, 3000)
    await loadTopProduct()
  } catch (err) {
    console.error('Error saving item:', err)
    // Handle backend validation errors (e.g. duplicate SKU/name)
    if (err.response?.data?.errors) {
      const backendErrors = err.response.data.errors
      if (backendErrors.sku) itemFormErrors.value.sku = backendErrors.sku[0]
      if (backendErrors.name) itemFormErrors.value.name = backendErrors.name[0]
      if (!backendErrors.sku && !backendErrors.name) {
        errorMessage.value = Object.values(backendErrors).flat()[0] || 'Validation failed'
        setTimeout(() => { errorMessage.value = '' }, 5000)
      }
    } else {
      errorMessage.value = err.response?.data?.message || 'Failed to save item'
      setTimeout(() => { errorMessage.value = '' }, 5000)
    }
  } finally {
    isSubmitting.value = false
  }
}

const submitStockAdjustment = async () => {
  if (!stockForm.value.adjustment_type || !stockForm.value.quantity || !stockForm.value.reason) return
  
  // Prevent deducting more than current stock
  const quantity = parseFloat(stockForm.value.quantity)
  const currentStock = selectedItem.value?.qty_on_hand || 0
  if (stockForm.value.adjustment_type === 'deduct' && quantity > currentStock) {
    errorMessage.value = `Cannot deduct ${quantity} — only ${currentStock} ${selectedItem.value?.unit || 'units'} in stock`
    setTimeout(() => { errorMessage.value = '' }, 5000)
    return
  }
  
  isSubmitting.value = true
  errorMessage.value = ''
  try {
    const adjustmentData = {
      adjustment_type: stockForm.value.adjustment_type,
      quantity: parseFloat(stockForm.value.quantity),
      reason: stockForm.value.reason,
      notes: stockForm.value.notes?.trim() || null
    }
    const response = await ApiService.adjustStock(selectedItem.value.id, adjustmentData)
    successMessage.value = 'Stock adjusted successfully'
    const index = inventory.value.findIndex(i => i.id === selectedItem.value.id)
    if (index !== -1) inventory.value[index] = response.inventory
    closeModals()
    setTimeout(() => { successMessage.value = '' }, 3000)
  } catch (err) {
    console.error('Error adjusting stock:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to adjust stock'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isSubmitting.value = false
  }
}

const editItem = (item) => {
  selectedItem.value = item
  itemForm.value = {
    name: item.name, sku: item.sku || '', category: item.category || '',
    unit: item.unit || '', catalog_price: item.catalog_price,
    qty_on_hand: item.qty_on_hand, reorder_level: item.reorder_level
  }
  showItemDetailsModal.value = false
  showEditItemModal.value = true
}

const viewItem = async (item) => {
  selectedItem.value = item
  showItemDetailsModal.value = true
  try {
    const response = await ApiService.getInventoryMovements(item.id)
    itemMovements.value = response.movements || []
  } catch (err) {
    console.error('Error loading item movements:', err)
    itemMovements.value = []
  }
}

const viewItemById = (id) => {
  const item = inventory.value.find(i => i.id === id)
  if (item) viewItem(item)
}

const adjustStock = (item) => {
  selectedItem.value = item
  showItemDetailsModal.value = false
  showStockModal.value = true
  resetStockForm()
}

const confirmDelete = (item) => {
  itemToDelete.value = item
  showDeleteConfirm.value = true
}

const executeDelete = async () => {
  const item = itemToDelete.value
  if (!item) return
  showDeleteConfirm.value = false
  try {
    await ApiService.deleteInventoryItem(item.id)
    inventory.value = inventory.value.filter(i => i.id !== item.id)
    successMessage.value = 'Item deleted successfully'
    setTimeout(() => { successMessage.value = '' }, 3000)
    await loadTopProduct()
  } catch (err) {
    console.error('Error deleting item:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to delete item'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    itemToDelete.value = null
  }
}

const closeModals = () => {
  showAddItemModal.value = false
  showEditItemModal.value = false
  showItemDetailsModal.value = false
  showStockModal.value = false
  selectedItem.value = null
  itemMovements.value = []
  resetItemForm()
  resetStockForm()
}

const closeImportModal = () => {
  showImportModal.value = false
  importStep.value = 'upload'
  importFile.value = null
  importPreviewData.value = { headers: [], records: [], total_count: 0, preview_count: 0 }
  importResults.value = { success: false, message: '', data: null }
  isDragOver.value = false
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) importFile.value = file
}

const handleFileDrop = (event) => {
  isDragOver.value = false
  const file = event.dataTransfer.files[0]
  if (file && (file.type === 'text/csv' || file.name.endsWith('.csv') || file.name.endsWith('.txt'))) {
    importFile.value = file
  } else {
    errorMessage.value = 'Please upload a CSV file'
    setTimeout(() => errorMessage.value = '', 3000)
  }
}

const previewImport = async () => {
  if (!importFile.value) return
  isImporting.value = true
  try {
    const formData = new FormData()
    formData.append('file', importFile.value)
    formData.append('type', 'inventory')
    const response = await ApiService.previewCsvImport(formData)
    if (response.success) {
      importPreviewData.value = response.data
      importStep.value = 'preview'
    } else {
      errorMessage.value = response.message || 'Failed to preview CSV'
      setTimeout(() => errorMessage.value = '', 5000)
    }
  } catch (err) {
    console.error('Preview error:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to preview CSV file'
    setTimeout(() => errorMessage.value = '', 5000)
  } finally {
    isImporting.value = false
  }
}

const executeImport = async () => {
  if (!importFile.value) return
  isImporting.value = true
  try {
    const formData = new FormData()
    formData.append('file', importFile.value)
    const response = await ApiService.importInventory(formData)
    importResults.value = { success: response.success, message: response.message, data: response.data }
    importStep.value = 'results'
    if (response.success) await loadInventory()
  } catch (err) {
    console.error('Import error:', err)
    importResults.value = { success: false, message: err.response?.data?.message || 'Import failed', data: null }
    importStep.value = 'results'
  } finally {
    isImporting.value = false
  }
}

const finishImport = () => { closeImportModal() }

const getStockStatus = (item) => {
  const effectiveReorder = getEffectiveReorderLevel(item)
  if (item.qty_on_hand <= 0) return 'Out of Stock'
  if (item.qty_on_hand <= effectiveReorder) return 'Low Stock'
  return 'In Stock'
}

const getStockStatusClass = (item) => {
  const effectiveReorder = getEffectiveReorderLevel(item)
  if (item.qty_on_hand <= 0) return 'danger'
  if (item.qty_on_hand <= effectiveReorder) return 'warning'
  return 'success'
}

const getEffectiveReorderLevel = (item) => {
  const reorderLevel = parseInt(item.reorder_level) || 0
  return reorderLevel > 0 ? reorderLevel : defaultLowStockThreshold.value
}

const calculateNewStock = () => {
  if (!stockForm.value.adjustment_type || !stockForm.value.quantity || !selectedItem.value) {
    return selectedItem.value?.qty_on_hand || 0
  }
  const currentStock = selectedItem.value.qty_on_hand
  const quantity = parseFloat(stockForm.value.quantity)
  switch (stockForm.value.adjustment_type) {
    case 'add': return currentStock + quantity
    case 'deduct': return Math.max(0, currentStock - quantity)
    case 'set': return quantity
    default: return currentStock
  }
}

const formatPrice = (price) => parseFloat(price || 0).toFixed(2)

const formatCurrency = (value) => {
  const num = parseFloat(value) || 0
  return num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

const formatDate = (dateString) => {
  if (!dateString) return '—'
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric',
    hour: '2-digit', minute: '2-digit'
  })
}

const timeAgo = (dateString) => {
  if (!dateString) return ''
  const now = new Date()
  const date = new Date(dateString)
  const seconds = Math.floor((now - date) / 1000)
  if (seconds < 60) return 'just now'
  const minutes = Math.floor(seconds / 60)
  if (minutes < 60) return `${minutes}m ago`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours}h ago`
  const days = Math.floor(hours / 24)
  if (days < 7) return `${days}d ago`
  return formatDate(dateString)
}

let searchTimeout = null
const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {}, 300)
}

onMounted(() => {
  // Apply filter from query param (e.g. from Dashboard links)
  const status = route.query.status
  if (status === 'low_stock') activeFilter.value = 'low_stock'
  else if (status === 'out_of_stock') activeFilter.value = 'out_of_stock'
  else if (status === 'needs_attention') activeFilter.value = 'needs_attention'
  loadInventory()
})

</script>

<style scoped>
/* ─── Base ─── */
.inventory-page {
  padding: 28px 32px 48px;
  background: #f4f6fa;
  min-height: 100vh;
  font-family: 'DM Sans', -apple-system, sans-serif;
}

/* ─── Page Header ─── */
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-bottom: 24px;
}
.header-left { flex: 1; }
.page-eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #e8674a;
  margin-bottom: 4px;
}
.page-title {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.5px;
  margin: 0;
}

/* ─── Title Row with Top Product Badge ─── */
.title-row {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}
.top-product-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 16px 6px 12px;
  background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
  border: 1.5px solid #fed7aa;
  border-radius: 100px;
  color: #c2410c;
  animation: badgePulse 2s ease-in-out infinite;
}
@keyframes badgePulse {
  0%, 100% { box-shadow: 0 0 0 0 rgba(232,103,74,0.15); }
  50% { box-shadow: 0 0 0 6px rgba(232,103,74,0); }
}
.top-product-badge svg {
  color: #ea580c;
  flex-shrink: 0;
}
.top-label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #ea580c;
}
.top-name {
  font-size: 13.5px;
  font-weight: 800;
  color: #9a3412;
  max-width: 200px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 8px;
}
.action-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 16px;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s;
  text-decoration: none;
  white-space: nowrap;
  font-family: inherit;
}
.action-btn:hover { border-color: #9ca3af; background: #f9fafb; }
.action-btn.accent { background: #0f172a; border-color: #0f172a; color: #fff; }
.action-btn.accent:hover { background: #1e293b; }

.upgrade-hint {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 16px;
  background: #f9fafb;
  border: 1.5px dashed #d1d5db;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 500;
  color: #9ca3af;
  cursor: not-allowed;
  white-space: nowrap;
}
.plan-badge {
  background: #dbeafe;
  color: #1e40af;
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
}

/* ─── Loading ─── */
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  height: 300px;
  color: #6b7280;
  font-size: 15px;
}
.loading-spinner {
  width: 22px;
  height: 22px;
  border: 2.5px solid #e5e7eb;
  border-top-color: #1e3a8a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ─── KPI Strip ─── */
.kpi-strip {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 14px;
}
.kpi-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 18px;
  transition: box-shadow 0.2s, transform 0.2s;
}
.kpi-card:hover {
  box-shadow: 0 6px 24px rgba(15,23,42,0.08);
  transform: translateY(-2px);
}
.kpi-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 10px;
}
.kpi-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.kpi-trend {
  font-size: 11.5px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 20px;
}
.kpi-trend.trend-up { background: #dcfce7; color: #166534; }
.kpi-trend.trend-down { background: #fee2e2; color: #991b1b; }
.kpi-trend.trend-neutral { background: #f1f5f9; color: #64748b; }
.kpi-value {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.8px;
  line-height: 1;
  margin-bottom: 4px;
}
.kpi-label {
  font-size: 13px;
  color: #6b7280;
  font-weight: 500;
}

/* ─── Quick Stats / Top Product ─── */
.quick-stats {
  display: flex;
  align-items: center;
  gap: 24px;
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 14px 24px;
  margin-bottom: 14px;
}
.quick-stat { display: flex; align-items: center; gap: 8px; }
.quick-label { font-size: 13px; color: #9ca3af; font-weight: 500; }
.quick-value { font-size: 14px; font-weight: 700; color: #0f172a; }
.quick-divider { width: 1px; height: 20px; background: #e9edf4; }

/* ─── Alert Banner ─── */
.alert-banner {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fffbeb;
  border: 1px solid #fcd34d;
  border-left: 3px solid #f59e0b;
  border-radius: 10px;
  padding: 12px 16px;
  margin-bottom: 14px;
  font-size: 13.5px;
  color: #92400e;
  flex-wrap: wrap;
}
.alert-banner-icon { color: #f59e0b; flex-shrink: 0; }
.alert-banner strong { font-weight: 700; }
.alert-action {
  margin-left: auto;
  background: none;
  border: none;
  color: #92400e;
  font-weight: 700;
  font-size: 13px;
  cursor: pointer;
  text-decoration: underline;
  font-family: inherit;
}
.alert-action:hover { color: #78350f; }

/* ─── Content Card ─── */
.content-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  overflow: hidden;
}
.card-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 18px;
  gap: 16px;
  border-bottom: 1px solid #f1f5f9;
  flex-wrap: wrap;
}

/* ─── Chips ─── */
.chips {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}
.chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 7px 16px;
  background: #f8fafc;
  border: 1px solid #e9edf4;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
}
.chip:hover { border-color: #cbd5e1; color: #374151; }
.chip.active {
  background: #0f172a;
  color: #fff;
  border-color: #0f172a;
}
.chip-count {
  background: rgba(100,116,139,0.15);
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 700;
}
.chip.active .chip-count { background: rgba(255,255,255,0.2); }
.chip-count.warn { background: #fef3c7; color: #92400e; }
.chip-count.danger { background: #fee2e2; color: #991b1b; }
.chip.active .chip-count.warn,
.chip.active .chip-count.danger { background: rgba(255,255,255,0.2); color: #fff; }

/* ─── Search ─── */
.search-box {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  background: #f8fafc;
  border: 1px solid #e9edf4;
  border-radius: 10px;
  min-width: 220px;
}
.search-box input {
  border: none;
  outline: none;
  background: transparent;
  font-size: 14px;
  color: #0f172a;
  width: 100%;
  font-family: inherit;
}
.search-box input::placeholder { color: #9ca3af; }

/* ─── Table ─── */
.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table thead th {
  background: #f8fafc;
  padding: 13px 18px;
  font-size: 13px;
  font-weight: 700;
  color: #374151;
  text-align: left;
  border-bottom: 1px solid #e9edf4;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.data-table tbody td {
  padding: 14px 18px;
  font-size: 14px;
  color: #374151;
  border-bottom: 1px solid #f4f6fa;
  transition: background 0.1s;
}
.data-table tbody tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover td { background: #f8fafc; }
.clickable-row { cursor: pointer; }
.clickable-row:active td { background: #f1f5f9; }
.name-cell { font-weight: 600; color: #0f172a; }
.meta-sub { font-size: 12.5px; color: #9ca3af; margin-top: 2px; font-weight: 400; }
.meta-cell { color: #6b7280; }
.amount-cell { font-weight: 700; color: #0f172a; }
.stock-value { font-weight: 700; color: #0f172a; }
.stock-value.zero { color: #dc2626; }
.unit-text { font-size: 12.5px; color: #9ca3af; margin-left: 3px; }

/* ─── Status Badges ─── */
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 700;
}
.badge-success { background: #dcfce7; color: #166534; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-danger { background: #fee2e2; color: #991b1b; }

/* ─── Row Actions ─── */
.row-actions {
  display: flex;
  gap: 4px;
  align-items: center;
  justify-content: center;
}
.actions-th {
  text-align: center;
  width: 1%;
  white-space: nowrap;
}
.row-btn {
  width: 34px;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 8px;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.15s;
}
.row-btn:hover {
  background: #f1f5f9;
  border-color: #e9edf4;
  color: #0f172a;
}
.row-btn.danger:hover {
  background: #fef2f2;
  border-color: #fecaca;
  color: #dc2626;
}

/* ─── Empty State ─── */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 48px 24px;
  text-align: center;
}
.empty-state.small { padding: 24px 16px; }
.empty-state h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}
.empty-state p {
  font-size: 13.5px;
  color: #9ca3af;
  margin: 0;
}

/* ─── Modals ─── */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15,23,42,0.4);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.gs-modal {
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 20px 40px rgba(15,23,42,0.15);
  max-width: 600px;
  width: 100%;
  max-height: 90vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.gs-modal.wide { max-width: 900px; }
.gs-modal.import-modal { max-width: 700px; }
.modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}
.modal-header h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}
.modal-close {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  border-radius: 10px;
  background: #f8fafc;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.15s;
}
.modal-close:hover { background: #f1f5f9; color: #0f172a; }
.modal-body {
  padding: 24px;
  overflow-y: auto;
  flex: 1;
}
.modal-footer {
  padding: 16px 24px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  flex-shrink: 0;
}

/* ─── Form ─── */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.field { display: flex; flex-direction: column; gap: 6px; }
.field label {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
}
.field input,
.field textarea,
.field select {
  width: 100%;
  border: 1px solid #e5e7eb;
  background: #fff;
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 14px;
  color: #0f172a;
  transition: all 0.15s;
  font-family: inherit;
}
.field input:focus,
.field textarea:focus,
.field select:focus {
  outline: none;
  border-color: #1e3a8a;
  box-shadow: 0 0 0 3px rgba(30,58,138,0.08);
}
.field input::placeholder,
.field textarea::placeholder { color: #9ca3af; }
.field-error { color: #dc2626; font-size: 12.5px; }
.field-help { color: #9ca3af; font-size: 12px; }

/* ─── Modal Buttons ─── */
.modal-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 10px 18px;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
  text-decoration: none;
  font-family: inherit;
}
.modal-btn.secondary {
  background: #fff;
  color: #374151;
}
.modal-btn.secondary:hover { background: #f8fafc; border-color: #9ca3af; }
.modal-btn.primary {
  background: #0f172a;
  border-color: #0f172a;
  color: #fff;
}
.modal-btn.primary:hover { background: #1e293b; }
.modal-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  display: inline-block;
}

/* ─── Stock Adjustment ─── */
.stock-current {
  padding: 14px 16px;
  background: #f8fafc;
  border-radius: 10px;
  border: 1px solid #e9edf4;
  margin-bottom: 16px;
}
.stock-current label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #6b7280;
  margin-bottom: 4px;
  display: block;
}
.stock-current-value {
  font-size: 18px;
  font-weight: 800;
  color: #0f172a;
}
.stock-preview {
  padding: 14px 16px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 10px;
  margin-top: 16px;
}
.preview-label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #1e40af;
  margin-bottom: 8px;
}
.preview-calc {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 15px;
  font-weight: 700;
}
.preview-calc .old { color: #6b7280; }
.preview-calc .new { color: #0f172a; }
.preview-calc .new.negative { color: #dc2626; }
.preview-calc .unit-label { color: #6b7280; font-size: 13px; font-weight: 500; }
.stock-warning {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 8px;
  color: #dc2626;
  font-size: 12.5px;
  font-weight: 600;
}

/* ─── Detail Sections ─── */
.detail-sections { display: flex; flex-direction: column; gap: 24px; }
.detail-section h3 {
  margin: 0 0 12px;
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
}
.detail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 16px;
}
.detail-item { display: flex; flex-direction: column; gap: 4px; }
.detail-item label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #6b7280;
}
.detail-item span { font-size: 14px; font-weight: 500; color: #0f172a; }

/* ─── Activity List ─── */
.activity-list { display: flex; flex-direction: column; gap: 8px; }
.activity-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 10px 14px;
  background: #f8fafc;
  border-radius: 10px;
}
.activity-info strong { display: block; font-size: 13.5px; color: #0f172a; }
.activity-meta { font-size: 12px; color: #6b7280; margin-top: 2px; }
.activity-reason { font-size: 12px; color: #6b7280; font-style: italic; margin-top: 2px; }
.activity-badge {
  font-weight: 700;
  font-size: 13px;
  padding: 3px 8px;
  border-radius: 6px;
  flex-shrink: 0;
}
.activity-badge.positive { background: #dcfce7; color: #166534; }
.activity-badge.negative { background: #fef3c7; color: #92400e; }

/* ─── Recent Activity Feed ─── */
.recent-activity-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 20px 24px;
  margin-top: 20px;
}
.activity-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
  color: #374151;
}
.activity-header h3 {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
}
.activity-feed { display: flex; flex-direction: column; gap: 6px; }
.activity-feed .activity-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  background: #f8fafc;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.15s;
}
.activity-feed .activity-row:hover { background: #f1f5f9; }
.activity-feed .activity-icon {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  flex-shrink: 0;
}
.icon-positive { background: #dcfce7; color: #16a34a; }
.icon-negative { background: #fef3c7; color: #d97706; }
.activity-feed .activity-info { flex: 1; min-width: 0; }
.activity-feed .activity-info strong { display: block; font-size: 13.5px; color: #0f172a; }
.activity-feed .activity-meta { font-size: 12px; color: #6b7280; margin-top: 2px; }

/* ─── Import Modal ─── */
.import-step { min-height: 280px; }
.import-instructions { text-align: center; margin-bottom: 24px; }
.import-instructions h3 { margin: 0 0 6px; font-size: 16px; font-weight: 700; color: #0f172a; }
.import-instructions p { color: #6b7280; font-size: 13.5px; margin-bottom: 12px; }
.file-drop-zone {
  border: 2px dashed #d1d5db;
  border-radius: 14px;
  padding: 40px 24px;
  text-align: center;
  transition: all 0.2s;
  background: #fafbfd;
}
.file-drop-zone.drag-over { border-color: #1e3a8a; background: #eff6ff; }
.file-drop-zone p { color: #6b7280; margin: 8px 0; font-size: 13.5px; }
.file-input-label { cursor: pointer; }
.file-input-label input { display: none; }
.selected-file {
  margin-top: 12px;
  padding: 8px 14px;
  background: #dcfce7;
  border-radius: 8px;
  color: #166534;
  font-weight: 600;
  font-size: 13px;
  display: inline-block;
}
.import-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid #f1f5f9;
}
.import-preview-header { margin-bottom: 16px; }
.import-preview-header h3 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #0f172a; }
.import-preview-header p { margin: 0; color: #6b7280; font-size: 13px; }
.preview-table-wrapper {
  overflow-x: auto;
  border: 1px solid #e9edf4;
  border-radius: 10px;
  max-height: 300px;
  overflow-y: auto;
}
.preview-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.preview-table th {
  background: #f8fafc;
  padding: 10px 12px;
  text-align: left;
  font-weight: 700;
  color: #374151;
  border-bottom: 1px solid #e9edf4;
  position: sticky;
  top: 0;
  white-space: nowrap;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.preview-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #f4f6fa;
  color: #374151;
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.preview-table tr:last-child td { border-bottom: none; }
.import-results { text-align: center; padding: 24px; }
.result-icon {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
}
.result-icon.success { background: #dcfce7; color: #059669; }
.result-icon.error { background: #fee2e2; color: #dc2626; }
.import-results h3 { margin: 0 0 6px; font-size: 18px; font-weight: 700; color: #0f172a; }
.import-results > p { color: #6b7280; font-size: 13.5px; margin-bottom: 16px; }
.result-stats { display: flex; justify-content: center; gap: 40px; margin-bottom: 16px; }
.result-stat { text-align: center; }
.result-num { display: block; font-size: 28px; font-weight: 800; }
.result-num.success { color: #059669; }
.result-num.warning { color: #d97706; }
.result-label { color: #6b7280; font-size: 13px; }
.import-errors {
  text-align: left;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
  padding: 14px;
  max-height: 150px;
  overflow-y: auto;
}
.import-errors h4 { margin: 0 0 6px; color: #991b1b; font-size: 13px; }
.import-errors ul { margin: 0; padding-left: 18px; }
.import-errors li { color: #b91c1c; font-size: 12.5px; margin-bottom: 3px; }

/* ─── Delete Confirmation Modal ─── */
.confirm-modal {
  max-width: 400px;
  text-align: center;
  padding: 32px 28px 24px;
  display: block;
  margin: 0 auto;
}
.confirm-icon {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: #fee2e2;
  color: #dc2626;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
}
.confirm-modal h2 {
  margin: 0 0 8px;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
}
.confirm-modal p {
  margin: 0 0 24px;
  font-size: 14px;
  color: #6b7280;
  line-height: 1.5;
}
.confirm-modal strong {
  color: #0f172a;
}
.confirm-actions {
  display: flex;
  gap: 10px;
  justify-content: center;
}
.modal-btn.danger {
  background: #dc2626;
  border-color: #dc2626;
  color: #fff;
}
.modal-btn.danger:hover {
  background: #b91c1c;
  border-color: #b91c1c;
}

/* ─── Fade Transition ─── */
.fade-enter-active { transition: opacity 0.2s ease; }
.fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }



/* ─── Responsive ─── */
@media (max-width: 1100px) {
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
  .inventory-page { padding: 20px 16px 40px; }
  .page-header { flex-direction: column; align-items: flex-start; gap: 14px; }
  .header-right { flex-wrap: wrap; }
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .quick-stats { flex-wrap: wrap; gap: 14px; }
  .quick-divider { display: none; }
  .card-toolbar { flex-direction: column; align-items: stretch; }
  .search-box { min-width: auto; }
  .chips { overflow-x: auto; flex-wrap: nowrap; padding-bottom: 4px; }
  .chip { flex-shrink: 0; }
  .form-grid { grid-template-columns: 1fr; }
  .modal { max-width: calc(100vw - 2rem); }
  .detail-grid { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
  .kpi-strip { grid-template-columns: 1fr; }
  .row-actions { gap: 2px; }
  .row-btn { width: 28px; height: 28px; }
  .data-table thead th,
  .data-table tbody td { padding: 10px 10px; font-size: 12.5px; }
}
</style>
