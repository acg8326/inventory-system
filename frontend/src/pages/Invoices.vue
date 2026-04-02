<template>
  <div class="invoices-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">Invoices</div>
        <h1 class="page-title">Invoice Management</h1>
      </div>
      <div class="header-right">
        <button class="action-btn accent" @click="createNewInvoice" :disabled="invoiceLimitReached" :title="invoiceLimitReached ? 'Monthly invoice limit reached — upgrade to Growth' : ''">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
          Create Invoice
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
      <span>Loading invoices...</span>
    </div>

    <template v-else>

      <!-- ── KPI Strip ── -->
      <div class="kpi-strip">
        <div class="kpi-card" @click="activeTab = 'all'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(30,58,138,0.08)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="3" y="2" width="12" height="14" rx="2" stroke="#1e3a8a" stroke-width="1.5"/>
                <path d="M6 6h6M6 9h6M6 12h4" stroke="#1e3a8a" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">total</div>
          </div>
          <div class="kpi-value">{{ invoices.length }}</div>
          <div class="kpi-label">Total Invoices</div>
        </div>

        <div v-if="!isStaff" class="kpi-card" @click="activeTab = 'paid'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(16,185,129,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#10b981" stroke-width="1.5"/>
                <path d="M6 9l2 2 4-4" stroke="#10b981" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-up">collected</div>
          </div>
          <div class="kpi-value">₱{{ formatCurrency(paidRevenue) }}</div>
          <div class="kpi-label">Paid Revenue</div>
        </div>

        <div v-if="!isStaff" class="kpi-card" @click="activeTab = 'unpaid'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(245,158,11,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#f59e0b" stroke-width="1.5"/>
                <path d="M9 5v4M9 12h.01" stroke="#f59e0b" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="outstandingAmount > 0 ? 'trend-down' : 'trend-up'">
              {{ outstandingAmount > 0 ? 'pending' : 'clear' }}
            </div>
          </div>
          <div class="kpi-value">₱{{ formatCurrency(outstandingAmount) }}</div>
          <div class="kpi-label">Outstanding</div>
        </div>

        <div class="kpi-card" @click="activeTab = 'overdue'" style="cursor:pointer">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(239,68,68,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#ef4444" stroke-width="1.5"/>
                <path d="M9 5.5v4M9 12h.01" stroke="#ef4444" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="overdueCount > 0 ? 'trend-down' : 'trend-up'">
              {{ overdueCount > 0 ? 'action needed' : 'none' }}
            </div>
          </div>
          <div class="kpi-value">{{ overdueCount }}</div>
          <div class="kpi-label">Overdue</div>
        </div>
      </div>

      <!-- ── Invoice Limit Banner (Basic plan) ── -->
      <div v-if="hasInvoiceLimit" class="invoice-limit-banner" :class="{ 'limit-warning': invoiceLimitNearby, 'limit-reached': invoiceLimitReached }">
        <div class="limit-info">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <rect x="2" y="1.5" width="12" height="13" rx="2" stroke="currentColor" stroke-width="1.3"/>
            <path d="M5 5h6M5 8h6M5 11h3" stroke="currentColor" stroke-width="1.1" stroke-linecap="round"/>
          </svg>
          <span v-if="invoiceLimitReached">
            Monthly invoice limit reached ({{ invoiceUsage.current }}/{{ invoiceUsage.limit }}).
            <strong>Upgrade to Growth</strong> for unlimited invoices.
          </span>
          <span v-else-if="invoiceLimitNearby">
            {{ invoiceUsage.remaining }} invoice{{ invoiceUsage.remaining === 1 ? '' : 's' }} remaining this month ({{ invoiceUsage.current }}/{{ invoiceUsage.limit }})
          </span>
          <span v-else>
            {{ invoiceUsage.current }}/{{ invoiceUsage.limit }} invoices used this month
          </span>
        </div>
        <div class="limit-bar-wrap">
          <div class="limit-bar" :style="{ width: `${Math.min(100, (invoiceUsage.current / invoiceUsage.limit) * 100)}%` }"></div>
        </div>
      </div>

      <!-- ── Main Content Card ── -->
      <div class="content-card">
        <div class="card-toolbar">
          <!-- Filter Chips -->
          <div class="chips">
            <button class="chip" :class="{ active: activeTab === 'all' }" @click="activeTab = 'all'">
              All <span class="chip-count">{{ invoices.length }}</span>
            </button>
            <button class="chip" :class="{ active: activeTab === 'draft' }" @click="activeTab = 'draft'">
              Draft <span v-if="draftCount > 0" class="chip-count">{{ draftCount }}</span>
            </button>
            <button class="chip" :class="{ active: activeTab === 'unpaid' }" @click="activeTab = 'unpaid'">
              Unpaid <span v-if="finalCount > 0" class="chip-count warn">{{ finalCount }}</span>
            </button>
            <button class="chip" :class="{ active: activeTab === 'paid' }" @click="activeTab = 'paid'">
              Paid <span v-if="paidCount > 0" class="chip-count">{{ paidCount }}</span>
            </button>
            <button class="chip" :class="{ active: activeTab === 'overdue' }" @click="activeTab = 'overdue'">
              Overdue <span v-if="overdueCount > 0" class="chip-count danger">{{ overdueCount }}</span>
            </button>
          </div>

          <!-- Right side: filters + search -->
          <div class="toolbar-right">
            <div class="filter-group">
              <input
                v-model="filters.startDate"
                type="date"
                class="filter-input"
                placeholder="From date"
              />
              <select v-model="filters.clientId" class="filter-input">
                <option value="">All Clients</option>
                <option v-for="client in clients" :key="client.id" :value="client.id">
                  {{ client.name }}
                </option>
              </select>
            </div>
            <div class="search-box">
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
                <circle cx="6.5" cy="6.5" r="4.5" stroke="#9ca3af" stroke-width="1.4"/>
                <path d="M10 10l3 3" stroke="#9ca3af" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
              <input v-model="searchQuery" placeholder="Search invoices..." />
            </div>
          </div>
        </div>

        <!-- Error State -->
        <div v-if="error" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="18" cy="18" r="15" stroke="#ef4444" stroke-width="1.5" opacity="0.4"/>
            <path d="M18 12v8M18 24h.01" stroke="#ef4444" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <p>{{ error }}</p>
          <button class="action-btn" @click="loadInvoices">Retry</button>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredInvoices.length === 0 && !searchQuery && activeTab === 'all'" class="empty-state">
          <svg width="44" height="44" viewBox="0 0 44 44" fill="none">
            <rect x="10" y="6" width="24" height="32" rx="3" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M16 16h12M16 22h12M16 28h8" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <h3>No invoices yet</h3>
          <p>Create your first invoice to get started</p>
          <button class="action-btn accent" @click="createNewInvoice">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            Create Invoice
          </button>
        </div>

        <!-- Search/Filter Empty -->
        <div v-else-if="filteredInvoices.length === 0" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="16" cy="16" r="10" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M24 24l6 6" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <h3>No results found</h3>
          <p>Try adjusting your search or filter</p>
        </div>

        <!-- ── Invoice Table ── -->
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Invoice #</th>
                <th>Client</th>
                <th>Status</th>
                <th v-if="!isStaff">Amount</th>
                <th>Invoice Date</th>
                <th>Due Date</th>
                <th>Assigned</th>
                <th class="actions-th">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="invoice in paginatedInvoices" :key="invoice.id" class="clickable-row" @click="viewInvoice(invoice)">
                <td class="name-cell">
                  <div>INV-{{ String(invoice.id).padStart(4, '0') }}</div>
                </td>
                <td class="meta-cell">{{ getClientName(invoice.client_id) }}</td>
                <td>
                  <span
                    class="status-badge"
                    :class="'badge-' + getStatusClass(invoice.effective_status || invoice.status)"
                  >
                    {{ formatStatus(invoice.effective_status || invoice.status) }}
                  </span>
                </td>
                <td v-if="!isStaff" class="amount-cell">₱{{ formatCurrency(invoice.grand_total) }}</td>
                <td class="meta-cell">{{ formatDate(invoice.invoice_date || invoice.created_at) }}</td>
                <td class="meta-cell" @click.stop>
                  <template v-if="editingDueDateId === invoice.id">
                    <div class="due-date-edit">
                      <input type="date" v-model="editDueDateValue" class="due-date-input" @keyup.enter="saveDueDate(invoice)" @keyup.escape="editingDueDateId = null" />
                      <button class="due-date-save" @click="saveDueDate(invoice)" title="Save">✓</button>
                      <button class="due-date-cancel" @click="editingDueDateId = null" title="Cancel">✕</button>
                    </div>
                  </template>
                  <template v-else>
                    <span>{{ formatDate(invoice.due_date) || '—' }}</span>
                    <button
                      v-if="invoice.status === 'unpaid' || (invoice.effective_status || invoice.status) === 'overdue'"
                      class="due-date-edit-btn"
                      @click="startEditDueDate(invoice)"
                      title="Edit due date"
                    >
                      <svg width="12" height="12" viewBox="0 0 14 14" fill="none"><path d="M10.5 1.5l2 2-8.5 8.5H2v-2l8.5-8.5z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                    </button>
                  </template>
                </td>
                <td class="meta-cell assign-cell" @click.stop>
                  <template v-if="editingAssignId === invoice.id">
                    <div class="assign-popover" @click.stop>
                      <div class="assign-popover-header">
                        <span class="assign-popover-title">Assign &amp; Note</span>
                        <button class="assign-popover-close" @click="editingAssignId = null">&times;</button>
                      </div>
                      <textarea
                        v-model="assignNoteText"
                        class="assign-note-input"
                        placeholder="Add a note... type @ to tag users"
                        rows="2"
                        @input="handleAssignInput"
                        @keydown.enter.ctrl="saveAssignment(invoice)"
                        ref="assignInputRef"
                      ></textarea>
                      <div v-if="showAssignDropdown && filteredAssignUsers.length" class="assign-user-dropdown">
                        <div
                          v-for="user in filteredAssignUsers"
                          :key="user.id"
                          class="assign-user-option"
                          @click="pickAssignUser(user)"
                        >
                          <span class="assign-user-avatar">{{ user.name.charAt(0).toUpperCase() }}</span>
                          <span class="assign-user-name">{{ user.name }}</span>
                        </div>
                      </div>
                      <div v-if="pickedAssignUsers.length" class="assign-picked-list">
                        <div v-for="user in pickedAssignUsers" :key="user.id" class="assign-picked">
                          <span class="assigned-avatar">{{ user.name.charAt(0).toUpperCase() }}</span>
                          {{ user.name }}
                          <button class="assign-picked-remove" @click="removeAssignUser(user.id)">&times;</button>
                        </div>
                      </div>
                      <div class="assign-popover-footer">
                        <span class="assign-hint">Ctrl+Enter to save</span>
                        <button class="assign-save-btn" @click="saveAssignment(invoice)" :disabled="isSavingAssign">
                          {{ isSavingAssign ? 'Saving...' : 'Save' }}
                        </button>
                      </div>
                    </div>
                  </template>
                  <template v-else>
                    <div
                      class="assign-display"
                      :class="{ 'assign-readonly': !canEditAssign(invoice) }"
                      @click="canEditAssign(invoice) && startEditAssign(invoice)"
                      :title="invoice.internal_note ? (invoice.internal_note + (!canEditAssign(invoice) ? ' (Only the assigner can edit)' : '')) : (!canEditAssign(invoice) ? 'Only the assigner can edit' : 'Click to assign')"
                    >
                      <template v-if="invoice.tagged_users && invoice.tagged_users.length">
                        <div class="assigned-badges">
                          <span v-for="user in invoice.tagged_users" :key="user.id" class="assigned-badge">
                            <span class="assigned-avatar">{{ user.name.charAt(0).toUpperCase() }}</span>
                            {{ user.name }}
                          </span>
                          <svg v-if="invoice.internal_note" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" class="note-indicator"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </div>
                      </template>
                      <span v-else class="assign-placeholder">+ Assign</span>
                    </div>
                  </template>
                </td>
                <td>
                  <div class="row-actions" @click.stop>
                    <!-- View -->
                    <button class="row-btn" @click="viewInvoice(invoice)" title="View Details">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M1 7s2.5-4.5 6-4.5S13 7 13 7s-2.5 4.5-6 4.5S1 7 1 7z" stroke="currentColor" stroke-width="1.2"/>
                        <circle cx="7" cy="7" r="2" stroke="currentColor" stroke-width="1.2"/>
                      </svg>
                    </button>
                    <!-- Edit (not on paid) -->
                    <button v-if="invoice.status !== 'paid'" class="row-btn" @click="editInvoice(invoice)" title="Edit">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M10.5 1.5l2 2-8.5 8.5H2v-2l8.5-8.5z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <!-- Finalize (draft only) -->
                    <button v-if="invoice.status === 'draft'" class="row-btn finalize" @click="finalizeInvoice(invoice)" title="Finalize">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <circle cx="7" cy="7" r="5.5" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M4.5 7l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <!-- Mark Paid (final / overdue) -->
                    <button v-if="invoice.status === 'unpaid' || (invoice.effective_status || invoice.status) === 'overdue'" class="row-btn paid" @click="confirmMarkPaid(invoice)" title="Mark as Paid">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <circle cx="7" cy="7" r="5.5" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M7 4v1M7 9v1M5.5 6.5c0-.8.7-1.5 1.5-1.5s1.5.5 1.5 1.2c0 .8-.6 1.1-1.5 1.3-1 .2-1.5.6-1.5 1.3 0 .7.7 1.2 1.5 1.2s1.5-.7 1.5-1.5" stroke="currentColor" stroke-width="1" stroke-linecap="round"/>
                      </svg>
                    </button>
                    <!-- Print -->
                    <button class="row-btn" @click="printInvoice(invoice)" title="Download PDF">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M3.5 5V1.5h7V5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="1.5" y="5" width="11" height="5" rx="1" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M3.5 10v2.5h7V10" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <!-- Email -->
                    <button class="row-btn" @click="emailInvoice(invoice)" title="Email Invoice">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <rect x="1.5" y="3" width="11" height="8" rx="1.5" stroke="currentColor" stroke-width="1.2"/>
                        <path d="M1.5 4.5L7 8l5.5-3.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <!-- Delete (draft only) -->
                    <button v-if="invoice.status === 'draft'" class="row-btn danger" @click="confirmDelete(invoice)" title="Delete">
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

        <!-- Table Footer with Pagination -->
        <div v-if="filteredInvoices.length > 0" class="table-footer">
          <div class="footer-stats">
            <div class="footer-stat">
              <span class="footer-stat-label">Showing</span>
              <span class="footer-stat-value">{{ paginationStart }}–{{ paginationEnd }} of {{ filteredInvoices.length }}</span>
            </div>
            <div class="footer-divider"></div>
            <div v-if="!isStaff" class="footer-stat">
              <span class="footer-stat-label">Total Amount</span>
              <span class="footer-stat-value">₱{{ formatCurrency(totalAmount) }}</span>
            </div>
          </div>
          <div v-if="totalPages > 1" class="pagination">
            <button class="page-btn" :disabled="currentPage === 1" @click="currentPage = 1" title="First page">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M8.5 10.5L5 7l3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><line x1="3.5" y1="3.5" x2="3.5" y2="10.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
            </button>
            <button class="page-btn" :disabled="currentPage === 1" @click="currentPage--" title="Previous page">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M8.5 10.5L5 7l3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <template v-for="page in totalPages" :key="page">
              <button
                v-if="page === 1 || page === totalPages || (page >= currentPage - 1 && page <= currentPage + 1)"
                class="page-btn" :class="{ active: page === currentPage }"
                @click="currentPage = page"
              >{{ page }}</button>
              <span v-else-if="page === currentPage - 2 || page === currentPage + 2" class="page-ellipsis">…</span>
            </template>
            <button class="page-btn" :disabled="currentPage === totalPages" @click="currentPage++" title="Next page">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M5.5 3.5L9 7l-3.5 3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <button class="page-btn" :disabled="currentPage === totalPages" @click="currentPage = totalPages" title="Last page">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M5.5 3.5L9 7l-3.5 3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><line x1="10.5" y1="3.5" x2="10.5" y2="10.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
            </button>
          </div>
        </div>
      </div>

    </template>

    <!-- ═══════════════════════════════════════ -->
    <!-- ──           MODALS                 ── -->
    <!-- ═══════════════════════════════════════ -->

    <!-- Finalize Confirmation Modal -->
    <Transition name="fade">
      <div v-if="showFinalizeModal" class="modal-overlay">
        <div class="gs-modal" @click.stop>
          <div class="modal-header">
            <h2>Finalize Invoice</h2>
            <button class="modal-close" @click="closeFinalizeModal">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
          <div class="modal-body">
            <p class="modal-lead">Are you sure you want to finalize this invoice? This action cannot be undone.</p>
            <div class="amounts-card">
              <div class="amounts-row">
                <span>Subtotal</span>
                <span>₱{{ formatCurrency(invoiceToFinalize?.subtotal) }}</span>
              </div>
              <div class="amounts-row">
                <span>Discount</span>
                <span>−₱{{ formatCurrency(invoiceToFinalize?.discount_total) }}</span>
              </div>
              <div class="amounts-row">
                <span>Tax</span>
                <span>₱{{ formatCurrency(invoiceToFinalize?.tax_total) }}</span>
              </div>
              <div class="amounts-row grand">
                <span>Total</span>
                <span>₱{{ formatCurrency(invoiceToFinalize?.grand_total) }}</span>
              </div>
            </div>
            <div class="finalize-note">Finalizing on {{ formatDateTime(new Date()) }}</div>
          </div>
          <div class="modal-footer">
            <button class="modal-btn secondary" @click="closeFinalizeModal" :disabled="isProcessing">Cancel</button>
            <button class="modal-btn primary" @click="confirmFinalize" :disabled="isProcessing">
              <span v-if="isProcessing" class="btn-spinner"></span>
              Finalize Invoice
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Email Invoice Modal -->
    <Transition name="fade">
      <div v-if="showEmailModal" class="modal-overlay">
        <div class="gs-modal" @click.stop>
          <div class="modal-header">
            <h2>Email Invoice</h2>
            <button class="modal-close" @click="closeEmailModal">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
          <div class="modal-body">
            <p class="modal-lead">Send invoice #INV-{{ String(selectedInvoiceForEmail?.id).padStart(4, '0') }} to client</p>
            <form @submit.prevent="sendInvoiceEmail" class="form-grid email-form">
              <div class="field full">
                <label for="emailTo">To *</label>
                <input id="emailTo" v-model="emailForm.to" type="email" placeholder="client@example.com" required :disabled="isSendingEmail" />
              </div>
              <div class="field">
                <label for="emailCc">CC</label>
                <input id="emailCc" v-model="emailForm.cc" type="email" placeholder="cc@example.com" :disabled="isSendingEmail" />
              </div>
              <div class="field">
                <label for="emailBcc">BCC</label>
                <input id="emailBcc" v-model="emailForm.bcc" type="email" placeholder="bcc@example.com" :disabled="isSendingEmail" />
              </div>
              <div class="field full">
                <label for="emailSubject">Subject</label>
                <input id="emailSubject" v-model="emailForm.subject" type="text" placeholder="Invoice from your company" :disabled="isSendingEmail" />
                <div class="field-help">Leave blank to use default subject</div>
              </div>
              <div class="field full">
                <label for="emailMessage">Custom Message (Optional)</label>
                <textarea id="emailMessage" v-model="emailForm.message" rows="4" placeholder="Add a personal message to the email..." :disabled="isSendingEmail"></textarea>
                <div class="field-help">Leave blank to use default professional email template</div>
              </div>
              <div class="field full">
                <div class="email-info">
                  <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                    <path d="M7 1v8M4 5.5L7 9l3-3.5" stroke="#166534" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M2 10.5h10" stroke="#166534" stroke-width="1.2" stroke-linecap="round"/>
                  </svg>
                  <span>The invoice PDF will be automatically attached.</span>
                </div>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button class="modal-btn secondary" @click="closeEmailModal" :disabled="isSendingEmail">Cancel</button>
            <button class="modal-btn primary" @click="sendInvoiceEmail" :disabled="isSendingEmail || !emailForm.to">
              <span v-if="isSendingEmail" class="btn-spinner"></span>
              <svg v-else width="14" height="14" viewBox="0 0 14 14" fill="none">
                <path d="M1.5 7L12.5 1.5 9 12.5 7 8.5 1.5 7z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
              </svg>
              Send Email
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- CSV Import Modal -->
    <Transition name="fade">
      <div v-if="showImportModal" class="modal-overlay">
        <div class="gs-modal import-modal" @click.stop>
          <div class="modal-header">
            <h2>Import Invoices from CSV</h2>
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
                <p>Your CSV should include invoice details with one row per line item. Invoices with the same invoice_number will be grouped together.</p>
                <a :href="apiBaseUrl + '/import/template/invoices'" class="modal-btn secondary" download>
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
                  Import {{ importPreviewData.total_count }} Records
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
                    <span class="result-label">Invoices</span>
                  </div>
                  <div class="result-stat">
                    <span class="result-num" style="color:#2563eb">{{ importResults.data.lines_imported }}</span>
                    <span class="result-label">Line Items</span>
                  </div>
                  <div class="result-stat">
                    <span class="result-num warning">{{ importResults.data.skipped }}</span>
                    <span class="result-label">Skipped</span>
                  </div>
                  <div v-if="importResults.data.clients_created > 0" class="result-stat">
                    <span class="result-num" style="color:#2563eb">{{ importResults.data.clients_created }}</span>
                    <span class="result-label">Clients Created</span>
                  </div>
                </div>
                <div v-if="importResults.data?.errors?.length" class="import-errors">
                  <h4>Errors:</h4>
                  <ul>
                    <li v-for="(err, index) in importResults.data.errors.slice(0, 10)" :key="index">
                      <strong>Invoice {{ err.invoice || 'Unknown' }}:</strong>
                      {{ formatImportError(err) }}
                    </li>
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
    </Transition>

    <!-- Mark as Paid Confirmation Modal -->
    <Transition name="fade">
      <div v-if="showPaidConfirm" class="modal-overlay" @click="showPaidConfirm = false">
        <div class="gs-modal confirm-modal" @click.stop>
          <div class="confirm-icon success-icon">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <circle cx="14" cy="14" r="11" stroke="#059669" stroke-width="1.8"/>
              <path d="M9 14l3.5 3.5 6.5-6.5" stroke="#059669" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
          <h2>Mark as Paid</h2>
          <p>Mark invoice <strong>#INV-{{ String(invoiceToMarkPaid?.id).padStart(4, '0') }}</strong> as paid for <strong>₱{{ formatCurrency(invoiceToMarkPaid?.grand_total) }}</strong>?</p>
          <div class="confirm-actions">
            <button class="modal-btn secondary" @click="showPaidConfirm = false">Cancel</button>
            <button class="modal-btn success" @click="executeMarkPaid">
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                <circle cx="7" cy="7" r="5.5" stroke="currentColor" stroke-width="1.2"/>
                <path d="M4.5 7l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              Mark Paid
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Delete Confirmation Modal -->
    <Transition name="fade">
      <div v-if="showDeleteConfirm" class="modal-overlay" @click="showDeleteConfirm = false">
        <div class="gs-modal confirm-modal" @click.stop>
          <div class="confirm-icon">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <path d="M6 8h16l-1.5 16.5a2 2 0 01-2 1.5H9.5a2 2 0 01-2-1.5L6 8z" stroke="#dc2626" stroke-width="1.6"/>
              <path d="M3 8h22M10 4h8" stroke="#dc2626" stroke-width="1.6" stroke-linecap="round"/>
              <path d="M11 12v8M14 12v8M17 12v8" stroke="#dc2626" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
          </div>
          <h2>Delete Invoice</h2>
          <p>Are you sure you want to delete <strong>#INV-{{ String(invoiceToDelete?.id).padStart(4, '0') }}</strong>? This action cannot be undone.</p>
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
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'
import { useAuthStore } from '../stores/auth.js'

const router = useRouter()
const route = useRoute()

// Organization store for plan gating
const orgStore = useOrganizationStore()
const authStore = useAuthStore()
const isStaff = computed(() => authStore.userRole === 'staff')
const canBulkImport = computed(() => orgStore.canBulkImport)

// Invoice usage tracking (plan limits)
const invoiceUsage = ref({ current: 0, limit: null, remaining: null })
const hasInvoiceLimit = computed(() => invoiceUsage.value.limit !== null)
const invoiceLimitNearby = computed(() => invoiceUsage.value.remaining !== null && invoiceUsage.value.remaining <= 5)
const invoiceLimitReached = computed(() => invoiceUsage.value.remaining !== null && invoiceUsage.value.remaining <= 0)

// State Management
const activeTab = ref('all')
const invoices = ref([])
const clients = ref([])
const products = ref([])
const invoiceLines = ref([])
const isLoading = ref(false)
const isProcessing = ref(false)
const error = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const searchQuery = ref('')

// Modals
const showFinalizeModal = ref(false)
const showEmailModal = ref(false)
const showImportModal = ref(false)
const showDeleteConfirm = ref(false)
const showPaidConfirm = ref(false)
const selectedInvoice = ref(null)
const invoiceToFinalize = ref(null)
const invoiceToDelete = ref(null)
const invoiceToMarkPaid = ref(null)
const selectedInvoiceForEmail = ref(null)

// Due date editing (for final/overdue invoices)
const editingDueDateId = ref(null)
const editDueDateValue = ref('')

// Inline assignment editing
const orgUsers = ref([])
const editingAssignId = ref(null)
const assignNoteText = ref('')
const pickedAssignUsers = ref([])
const showAssignDropdown = ref(false)
const assignSearchQuery = ref('')
const isSavingAssign = ref(false)
const assignInputRef = ref(null)

const canEditAssign = (invoice) => {
  // Anyone can assign if no one has assigned yet
  if (!invoice.assigned_by) return true
  // Only the original assigner can edit
  return invoice.assigned_by === authStore.user?.id
}

const filteredAssignUsers = computed(() => {
  const q = assignSearchQuery.value.toLowerCase()
  const pickedIds = pickedAssignUsers.value.map(u => u.id)
  return orgUsers.value.filter(u =>
    !pickedIds.includes(u.id) && (!q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q))
  )
})

// Import state
const importStep = ref('upload')
const importFile = ref(null)
const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
const importResults = ref({ success: false, message: '', data: null })
const isImporting = ref(false)
const isDragOver = ref(false)
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

// Email form
const emailForm = ref({ to: '', cc: '', bcc: '', subject: '', message: '' })
const isSendingEmail = ref(false)

// Filters
const filters = ref({ startDate: '', clientId: '' })

// Pagination
const currentPage = ref(1)
const pageSize = ref(20)

// ── Computed ──
const filteredInvoices = computed(() => {
  let filtered = invoices.value.filter(invoice => {
    const effectiveStatus = invoice.effective_status || invoice.status
    // Unpaid tab shows both 'unpaid' and 'overdue' (overdue = unpaid + past due)
    const statusMatch = activeTab.value === 'all'
      || effectiveStatus === activeTab.value
      || (activeTab.value === 'unpaid' && effectiveStatus === 'overdue')
    const invoiceDate = invoice.invoice_date || invoice.created_at
    const dateMatch = !filters.value.startDate || new Date(invoiceDate) >= new Date(filters.value.startDate)
    const clientMatch = !filters.value.clientId || invoice.client_id === parseInt(filters.value.clientId)

    // Search filter
    let searchMatch = true
    if (searchQuery.value) {
      const q = searchQuery.value.toLowerCase()
      const invNum = 'INV-' + String(invoice.id).padStart(4, '0')
      const clientName = getClientName(invoice.client_id)
      searchMatch =
        invNum.toLowerCase().includes(q) ||
        clientName.toLowerCase().includes(q) ||
        String(invoice.grand_total).includes(q)
    }

    return statusMatch && dateMatch && clientMatch && searchMatch
  })
  return filtered.sort((a, b) => {
    const dateA = new Date(a.created_at)
    const dateB = new Date(b.created_at)
    return dateB - dateA
  })
})

const totalAmount = computed(() => {
  return filteredInvoices.value.reduce((sum, inv) => sum + parseFloat(inv.grand_total || 0), 0)
})

const paidRevenue = computed(() => {
  return invoices.value
    .filter(inv => (inv.effective_status || inv.status) === 'paid')
    .reduce((sum, inv) => sum + parseFloat(inv.grand_total || 0), 0)
})

const outstandingAmount = computed(() => {
  return invoices.value
    .filter(inv => ['draft', 'unpaid', 'overdue'].includes(inv.effective_status || inv.status))
    .reduce((sum, inv) => sum + parseFloat(inv.grand_total || 0), 0)
})

const draftCount = computed(() => invoices.value.filter(inv => (inv.effective_status || inv.status) === 'draft').length)
const finalCount = computed(() => invoices.value.filter(inv => ['unpaid', 'overdue'].includes(inv.effective_status || inv.status)).length)
const paidCount = computed(() => invoices.value.filter(inv => (inv.effective_status || inv.status) === 'paid').length)
const overdueCount = computed(() => invoices.value.filter(inv => (inv.effective_status || inv.status) === 'overdue').length)

const totalPages = computed(() => Math.ceil(filteredInvoices.value.length / pageSize.value))
const paginatedInvoices = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  return filteredInvoices.value.slice(start, start + pageSize.value)
})
const paginationStart = computed(() => (currentPage.value - 1) * pageSize.value + 1)
const paginationEnd = computed(() => Math.min(currentPage.value * pageSize.value, filteredInvoices.value.length))

// Reset to page 1 when filters change
watch([activeTab, searchQuery, () => filters.value.startDate, () => filters.value.clientId], () => {
  currentPage.value = 1
})

// ── Lifecycle ──
onMounted(async () => {
  // Apply filter from query param (e.g. from Dashboard links)
  const status = route.query.status
  if (['draft', 'unpaid', 'paid', 'overdue'].includes(status)) {
    activeTab.value = status
  }
  await Promise.all([loadInvoices(), loadClients(), loadProducts(), loadOrgUsers()])

  document.addEventListener('click', handleAssignOutsideClick)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleAssignOutsideClick)
})

function handleAssignOutsideClick(e) {
  if (editingAssignId.value && !e.target.closest('.assign-popover') && !e.target.closest('.assign-display')) {
    editingAssignId.value = null
  }
}

// ── Methods ──
const loadInvoices = async () => {
  try {
    isLoading.value = true
    error.value = ''
    const response = await ApiService.getInvoices()
    // Support both new { data, meta } shape and legacy flat array
    if (response?.data && response?.meta) {
      invoices.value = response.data || []
      if (response.meta.invoice_usage) {
        invoiceUsage.value = response.meta.invoice_usage
      }
    } else {
      invoices.value = response || []
    }
  } catch (err) {
    console.error('Error loading invoices:', err)
    if (err.response?.status === 401) {
      error.value = 'Please log in to load invoices'
    } else {
      error.value = err.response?.data?.message || err.message || 'Failed to load invoices'
    }
    invoices.value = []
  } finally {
    isLoading.value = false
  }
}

const loadClients = async () => {
  try {
    const response = await ApiService.getClients()
    clients.value = response || []
  } catch (err) {
    console.error('Error loading clients:', err)
  }
}

const loadProducts = async () => {
  try {
    const response = await ApiService.getInventory()
    products.value = response.data || []
  } catch (err) {
    console.error('Error loading products:', err)
  }
}

const createNewInvoice = () => { router.push('/invoices/new') }
const viewInvoice = (invoice) => { router.push(`/invoices/${invoice.id}`) }
const editInvoice = (invoice) => { router.push(`/invoices/${invoice.id}`) }

// Due date editing for final/overdue invoices
const startEditDueDate = (invoice) => {
  editingDueDateId.value = invoice.id
  editDueDateValue.value = invoice.due_date ? invoice.due_date.split('T')[0] : ''
}

const saveDueDate = async (invoice) => {
  if (!editDueDateValue.value) return
  try {
    isProcessing.value = true
    const response = await ApiService.put(`/invoices/${invoice.id}/due-date`, {
      due_date: editDueDateValue.value
    })
    if (response) {
      const index = invoices.value.findIndex(inv => inv.id === invoice.id)
      if (index !== -1) {
        invoices.value[index] = {
          ...invoices.value[index],
          due_date: response.due_date,
          effective_status: response.effective_status
        }
      }
      successMessage.value = 'Due date updated!'
      setTimeout(() => { successMessage.value = '' }, 3000)
    }
  } catch (err) {
    console.error('Error updating due date:', err)
    errorMessage.value = err.response?.data?.error || err.message || 'Failed to update due date'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isProcessing.value = false
    editingDueDateId.value = null
  }
}

// Inline assignment
const loadOrgUsers = async () => {
  try {
    const r = await ApiService.getUsers()
    orgUsers.value = r?.users || r?.data || []
  } catch (_) {}
}

const startEditAssign = (invoice) => {
  editingAssignId.value = invoice.id
  assignNoteText.value = invoice.internal_note || ''
  pickedAssignUsers.value = invoice.tagged_users ? [...invoice.tagged_users] : []
  showAssignDropdown.value = false
  assignSearchQuery.value = ''
}

const handleAssignInput = (e) => {
  const val = e.target.value
  const lastAt = val.lastIndexOf('@')
  if (lastAt !== -1) {
    const afterAt = val.substring(lastAt + 1)
    if (!afterAt.includes(' ') && afterAt.length <= 30) {
      assignSearchQuery.value = afterAt
      showAssignDropdown.value = true
      return
    }
  }
  showAssignDropdown.value = false
}

const pickAssignUser = (user) => {
  if (!pickedAssignUsers.value.find(u => u.id === user.id)) {
    pickedAssignUsers.value.push(user)
  }
  const lastAt = assignNoteText.value.lastIndexOf('@')
  if (lastAt !== -1) {
    assignNoteText.value = assignNoteText.value.substring(0, lastAt)
  }
  showAssignDropdown.value = false
  assignSearchQuery.value = ''
}

const removeAssignUser = (userId) => {
  pickedAssignUsers.value = pickedAssignUsers.value.filter(u => u.id !== userId)
}

const saveAssignment = async (invoice) => {
  try {
    isSavingAssign.value = true
    const response = await ApiService.updateInvoice(invoice.id, {
      tagged_user_ids: pickedAssignUsers.value.map(u => u.id),
      internal_note: assignNoteText.value.trim() || null
    })
    if (response) {
      const index = invoices.value.findIndex(inv => inv.id === invoice.id)
      if (index !== -1) {
        invoices.value[index] = {
          ...invoices.value[index],
          tagged_user_ids: pickedAssignUsers.value.map(u => u.id),
          tagged_users: pickedAssignUsers.value.map(u => ({ id: u.id, name: u.name, email: u.email })),
          internal_note: assignNoteText.value.trim() || null
        }
      }
      successMessage.value = 'Assignment saved!'
      setTimeout(() => { successMessage.value = '' }, 3000)
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to save assignment'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isSavingAssign.value = false
    editingAssignId.value = null
  }
}

const finalizeInvoice = (invoice) => {
  invoiceToFinalize.value = invoice
  showFinalizeModal.value = true
}

const confirmMarkPaid = (invoice) => {
  invoiceToMarkPaid.value = invoice
  showPaidConfirm.value = true
}

const executeMarkPaid = async () => {
  const invoice = invoiceToMarkPaid.value
  if (!invoice) return
  showPaidConfirm.value = false
  invoiceToMarkPaid.value = null

  try {
    isProcessing.value = true
    errorMessage.value = ''
    const response = await ApiService.post(`/invoices/${invoice.id}/mark-paid`, {
      payment_date: new Date().toISOString().split('T')[0]
    })
    if (response) {
      successMessage.value = 'Invoice marked as paid!'
      const index = invoices.value.findIndex(inv => inv.id === invoice.id)
      if (index !== -1) {
        invoices.value[index] = { ...invoices.value[index], status: 'paid', effective_status: 'paid', paid_at: response.paid_at }
      }
      setTimeout(() => { successMessage.value = '' }, 3000)
    }
  } catch (err) {
    console.error('Error marking invoice as paid:', err)
    errorMessage.value = err.response?.data?.error || err.message || 'Failed to mark invoice as paid'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isProcessing.value = false
  }
}

const confirmFinalize = async () => {
  if (!invoiceToFinalize.value) return
  try {
    isProcessing.value = true
    errorMessage.value = ''
    const response = await ApiService.finalizeInvoice(invoiceToFinalize.value.id)
    if (response) {
      successMessage.value = 'Invoice finalized successfully!'
      const index = invoices.value.findIndex(inv => inv.id === invoiceToFinalize.value.id)
      if (index !== -1) {
        const newStatus = response.status || 'unpaid'
        invoices.value[index] = { ...invoices.value[index], status: newStatus, effective_status: newStatus, finalized_at: response.finalized_at || new Date().toISOString() }
      }
      closeFinalizeModal()
      setTimeout(() => { successMessage.value = '' }, 3000)
    } else {
      throw new Error('Failed to finalize invoice')
    }
  } catch (err) {
    console.error('Error finalizing invoice:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to finalize invoice'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isProcessing.value = false
  }
}

const confirmDelete = (invoice) => {
  invoiceToDelete.value = invoice
  showDeleteConfirm.value = true
}

const executeDelete = async () => {
  const invoice = invoiceToDelete.value
  if (!invoice) return
  showDeleteConfirm.value = false
  invoiceToDelete.value = null

  try {
    const response = await ApiService.delete(`/invoices/${invoice.id}`)
    if (response.success || response.deleted) {
      successMessage.value = 'Invoice deleted successfully!'
      invoices.value = invoices.value.filter(inv => inv.id !== invoice.id)
      setTimeout(() => { successMessage.value = '' }, 3000)
    } else {
      throw new Error(response.message || response.error || 'Failed to delete invoice')
    }
  } catch (err) {
    console.error('Error deleting invoice:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to delete invoice'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  }
}

const printInvoice = async (invoice) => {
  try {
    successMessage.value = 'Generating PDF...'
    const response = await ApiService.downloadInvoicePdf(invoice.id)
    const blob = new Blob([response.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `Invoice-${invoice.id}-${new Date().toISOString().split('T')[0]}.pdf`)
    document.body.appendChild(link)
    link.click()
    window.URL.revokeObjectURL(url)
    document.body.removeChild(link)
    successMessage.value = 'PDF downloaded successfully!'
    setTimeout(() => { successMessage.value = '' }, 3000)
  } catch (err) {
    console.error('Error generating PDF:', err)
    errorMessage.value = err.response?.data?.error || 'Failed to generate PDF'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  }
}

const emailInvoice = (invoice) => {
  selectedInvoiceForEmail.value = invoice
  showEmailModal.value = true
  loadEmailPreview(invoice.id)
}

const loadEmailPreview = async (invoiceId) => {
  try {
    const response = await ApiService.previewInvoiceEmail(invoiceId)
    emailForm.value = { to: response.to || '', cc: '', bcc: '', subject: response.subject || '', message: '' }
  } catch (err) {
    console.error('Error loading email preview:', err)
  }
}

const sendInvoiceEmail = async () => {
  if (!selectedInvoiceForEmail.value) return
  isSendingEmail.value = true
  try {
    const options = {}
    if (emailForm.value.to) options.to = emailForm.value.to
    if (emailForm.value.cc) options.cc = emailForm.value.cc
    if (emailForm.value.bcc) options.bcc = emailForm.value.bcc
    if (emailForm.value.subject) options.subject = emailForm.value.subject
    if (emailForm.value.message) options.message = emailForm.value.message
    const response = await ApiService.sendInvoiceEmail(selectedInvoiceForEmail.value.id, options)
    if (response.success) {
      successMessage.value = response.message || 'Invoice sent successfully!'
      closeEmailModal()
      await loadInvoices()
    } else {
      errorMessage.value = response.message || 'Failed to send email'
    }
    setTimeout(() => { successMessage.value = ''; errorMessage.value = '' }, 5000)
  } catch (err) {
    console.error('Error sending email:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to send email'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isSendingEmail.value = false
  }
}

const closeFinalizeModal = () => { showFinalizeModal.value = false; invoiceToFinalize.value = null }
const closeEmailModal = () => { showEmailModal.value = false; selectedInvoiceForEmail.value = null; emailForm.value = { to: '', cc: '', bcc: '', subject: '', message: '' } }

// Import methods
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
    formData.append('type', 'invoices')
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
    const response = await ApiService.importInvoices(formData)
    importResults.value = { success: response.success, message: response.message, data: response.data }
    importStep.value = 'results'
    if (response.success) await loadInvoices()
  } catch (err) {
    console.error('Import error:', err)
    importResults.value = { success: false, message: err.response?.data?.message || 'Import failed', data: null }
    importStep.value = 'results'
  } finally {
    isImporting.value = false
  }
}

const finishImport = () => { closeImportModal() }

const formatImportError = (err) => {
  if (err.errors) return Object.values(err.errors).flat().join(', ')
  return 'Unknown error'
}

// ── Helper Functions ──
const getClientName = (clientId) => {
  const client = clients.value.find(c => c.id === clientId)
  return client ? client.name : 'Unknown Client'
}

const getStatusClass = (status) => {
  const m = { draft: 'neutral', unpaid: 'warning', paid: 'success', overdue: 'danger' }
  return m[status] || 'neutral'
}

const formatStatus = (status) => {
  const m = { draft: 'Draft', unpaid: 'Unpaid', paid: 'Paid', overdue: 'Overdue' }
  return m[status] || status
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  return new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

const formatDateTime = (date) => {
  return date.toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

const formatCurrency = (value) => {
  const num = parseFloat(value) || 0
  return num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

</script>

<style scoped>
/* ─── Base ─── */
.invoices-page {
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

/* ── Invoice Limit Banner ── */
.invoice-limit-banner {
  display: flex;
  align-items: center;
  gap: 14px;
  background: #f0f4ff;
  border: 1px solid #dbe4ff;
  border-radius: 10px;
  padding: 10px 16px;
  margin-bottom: 14px;
  font-size: 13px;
  color: #3b5998;
}
.invoice-limit-banner.limit-warning {
  background: #fffbeb;
  border-color: #fde68a;
  color: #92400e;
}
.invoice-limit-banner.limit-reached {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}
.invoice-limit-banner .limit-info {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
}
.invoice-limit-banner .limit-info strong {
  font-weight: 600;
}
.invoice-limit-banner .limit-bar-wrap {
  width: 100px;
  height: 6px;
  background: rgba(0,0,0,0.08);
  border-radius: 3px;
  overflow: hidden;
  flex-shrink: 0;
}
.invoice-limit-banner .limit-bar {
  height: 100%;
  border-radius: 3px;
  background: #3b82f6;
  transition: width 0.3s ease;
}
.invoice-limit-banner.limit-warning .limit-bar { background: #f59e0b; }
.invoice-limit-banner.limit-reached .limit-bar { background: #ef4444; }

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

/* ─── Toolbar Right (Filters + Search) ─── */
.toolbar-right {
  display: flex;
  align-items: center;
  gap: 10px;
}
.filter-group {
  display: flex;
  gap: 8px;
}
.filter-input {
  padding: 7px 12px;
  background: #f8fafc;
  border: 1px solid #e9edf4;
  border-radius: 10px;
  font-size: 13px;
  color: #0f172a;
  font-family: inherit;
  min-width: 130px;
  transition: all 0.15s;
}
.filter-input:focus {
  outline: none;
  border-color: #1e3a8a;
  box-shadow: 0 0 0 3px rgba(30,58,138,0.08);
}

/* ─── Search ─── */
.search-box {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  background: #f8fafc;
  border: 1px solid #e9edf4;
  border-radius: 10px;
  min-width: 200px;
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
.meta-cell { color: #6b7280; }
.amount-cell { font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; }
.actions-th { text-align: center; width: 1%; white-space: nowrap; }

/* ─── Assigned Badge ─── */
.assigned-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 500;
  color: #1e40af;
}
.assigned-avatar {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: #e8674a;
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  font-weight: 700;
  flex-shrink: 0;
}
.text-muted { color: #cbd5e1; }

/* ─── Inline Assignment Popover ─── */
.assign-cell { position: relative; }
.assign-display { cursor: pointer; min-width: 80px; }
.assign-display:hover { opacity: 0.8; }
.assign-display.assign-readonly { cursor: default; }
.assign-display.assign-readonly:hover { opacity: 1; }
.assign-placeholder {
  color: #94a3b8;
  font-size: 13px;
  cursor: pointer;
  border: 1px dashed #cbd5e1;
  border-radius: 6px;
  padding: 3px 10px;
  display: inline-block;
  transition: border-color 0.15s, color 0.15s;
}
.assign-placeholder:hover {
  border-color: #e8674a;
  color: #e8674a;
}
.assign-popover {
  position: absolute;
  top: -4px;
  left: 0;
  z-index: 100;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.14);
  width: 300px;
  padding: 12px;
}
.assign-popover-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}
.assign-popover-title {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}
.assign-popover-close {
  background: none;
  border: none;
  font-size: 18px;
  color: #94a3b8;
  cursor: pointer;
  line-height: 1;
  padding: 0 2px;
}
.assign-popover-close:hover { color: #ef4444; }
.assign-note-input {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  padding: 8px 10px;
  font-family: 'DM Sans', sans-serif;
  font-size: 13px;
  resize: vertical;
  min-height: 48px;
  color: #0f172a;
  background: #fff;
  box-sizing: border-box;
  transition: border-color 0.15s;
}
.assign-note-input:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}
.assign-note-input::placeholder { color: #94a3b8; }
.assign-user-dropdown {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  max-height: 150px;
  overflow-y: auto;
  margin-top: 4px;
}
.assign-user-option {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  cursor: pointer;
  font-size: 13px;
  transition: background 0.1s;
}
.assign-user-option:hover { background: #f1f5f9; }
.assign-user-avatar {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: #e8674a;
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  font-weight: 700;
  flex-shrink: 0;
}
.assign-user-name { color: #0f172a; font-weight: 500; }
.assign-picked {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 8px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  color: #1e40af;
  padding: 4px 10px 4px 4px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 500;
}
.assign-picked-remove {
  background: none;
  border: none;
  color: #3b82f6;
  cursor: pointer;
  font-size: 16px;
  line-height: 1;
  padding: 0 2px;
  margin-left: 4px;
}
.assign-picked-remove:hover { color: #dc2626; }
.assign-popover-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 10px;
  padding-top: 8px;
  border-top: 1px solid #f1f5f9;
}
.assign-hint { font-size: 11px; color: #94a3b8; }
.assign-save-btn {
  background: #e8674a;
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 5px 16px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
  transition: background 0.15s;
}
.assign-save-btn:hover { background: #d4593e; }
.assign-save-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.assign-picked-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}
.assigned-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  align-items: center;
}
.note-indicator { margin-left: 2px; flex-shrink: 0; }

/* ─── Status Badges ─── */
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 700;
  text-transform: capitalize;
}
.badge-success { background: #dcfce7; color: #166534; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-danger { background: #fee2e2; color: #991b1b; }
.badge-neutral { background: #f1f5f9; color: #64748b; }

/* ─── Due Date Inline Edit ─── */
.due-date-edit {
  display: flex;
  align-items: center;
  gap: 4px;
}
.due-date-input {
  padding: 3px 6px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 0.8rem;
  width: 130px;
  color: #1e293b;
  background: #fff;
}
.due-date-input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}
.due-date-save, .due-date-cancel {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 600;
  transition: all 0.15s;
}
.due-date-save {
  background: #10b981;
  color: #fff;
}
.due-date-save:hover { background: #059669; }
.due-date-cancel {
  background: #f3f4f6;
  color: #6b7280;
}
.due-date-cancel:hover { background: #e5e7eb; color: #ef4444; }
.due-date-edit-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  margin-left: 4px;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 4px;
  color: #9ca3af;
  cursor: pointer;
  opacity: 0;
  transition: all 0.15s;
  vertical-align: middle;
}
tr:hover .due-date-edit-btn { opacity: 1; }
.due-date-edit-btn:hover {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.08);
  border-color: rgba(37, 99, 235, 0.15);
}

/* ─── Row Actions ─── */
.row-actions {
  display: flex;
  gap: 4px;
  align-items: center;
  justify-content: center;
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
.row-btn.finalize:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1e40af;
}
.row-btn.paid:hover {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #059669;
}

/* ─── Table Footer ─── */
.table-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 18px;
  border-top: 1px solid #f1f5f9;
}
.footer-stats {
  display: flex;
  align-items: center;
  gap: 16px;
}
.footer-stat {
  display: flex;
  align-items: center;
  gap: 6px;
}
.footer-stat-label {
  font-size: 12.5px;
  color: #9ca3af;
  font-weight: 500;
}
.footer-stat-value {
  font-size: 13.5px;
  font-weight: 700;
  color: #0f172a;
}
.footer-divider {
  width: 1px;
  height: 18px;
  background: #e9edf4;
}

/* ─── Pagination ─── */
.pagination {
  display: flex;
  align-items: center;
  gap: 4px;
}
.page-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 32px;
  height: 32px;
  padding: 0 8px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
  color: #374151;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}
.page-btn:hover:not(:disabled):not(.active) {
  background: #f3f4f6;
  border-color: #d1d5db;
}
.page-btn.active {
  background: #1e293b;
  border-color: #1e293b;
  color: #fff;
}
.page-btn:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}
.page-ellipsis {
  width: 24px;
  text-align: center;
  color: #9ca3af;
  font-size: 13px;
  user-select: none;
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
.modal-lead {
  font-size: 14px;
  color: #374151;
  margin: 0 0 20px;
  line-height: 1.5;
}

/* ─── Amounts Card (Finalize) ─── */
.amounts-card {
  background: #f8fafc;
  border: 1px solid #e9edf4;
  border-radius: 12px;
  padding: 16px 20px;
  margin-bottom: 16px;
}
.amounts-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  font-size: 14px;
  color: #374151;
}
.amounts-row.grand {
  border-top: 2px solid #e5e7eb;
  margin-top: 8px;
  padding-top: 12px;
  font-weight: 700;
  font-size: 16px;
  color: #0f172a;
}
.finalize-note {
  text-align: center;
  color: #9ca3af;
  font-size: 12.5px;
  font-style: italic;
}

/* ─── Form ─── */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.form-grid .field.full { grid-column: 1 / -1; }
.email-form { gap: 14px; }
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
  box-sizing: border-box;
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
.field-help { color: #9ca3af; font-size: 12px; }

.email-info {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  background: #ecfdf5;
  border-radius: 10px;
  color: #166534;
  font-size: 13px;
  font-weight: 500;
}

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

/* ─── Confirm Modals (Delete / Mark Paid) ─── */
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
.confirm-icon.success-icon {
  background: #dcfce7;
  color: #059669;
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
.confirm-modal strong { color: #0f172a; }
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
.modal-btn.success {
  background: #059669;
  border-color: #059669;
  color: #fff;
}
.modal-btn.success:hover {
  background: #047857;
  border-color: #047857;
}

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

/* ─── Fade Transition ─── */
.fade-enter-active { transition: opacity 0.2s ease; }
.fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }



/* ─── Responsive ─── */
@media (max-width: 1100px) {
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .toolbar-right { flex-direction: column; align-items: stretch; }
  .filter-group { flex-wrap: wrap; }
}
@media (max-width: 768px) {
  .invoices-page { padding: 20px 16px 40px; }
  .page-header { flex-direction: column; align-items: flex-start; gap: 14px; }
  .header-right { flex-wrap: wrap; }
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .card-toolbar { flex-direction: column; align-items: stretch; }
  .search-box { min-width: auto; }
  .chips { overflow-x: auto; flex-wrap: nowrap; padding-bottom: 4px; }
  .chip { flex-shrink: 0; }
  .form-grid { grid-template-columns: 1fr; }
  .modal { max-width: calc(100vw - 2rem); }
  .assign-popover {
    position: fixed;
    top: auto;
    left: 16px;
    right: 16px;
    bottom: 16px;
    width: auto;
    max-height: 70vh;
    overflow-y: auto;
    z-index: 1000;
    border-radius: 14px;
    box-shadow: 0 -4px 24px rgba(0,0,0,0.18);
  }
  .assign-cell { position: static; }
  .assigned-badges { gap: 3px; }
  .assigned-badge { font-size: 12px; }
  .assigned-avatar { width: 20px; height: 20px; font-size: 10px; }
}
@media (max-width: 480px) {
  .kpi-strip { grid-template-columns: 1fr; }
  .row-actions { gap: 1px; }
  .row-btn { width: 26px; height: 26px; }
  .data-table thead th,
  .data-table tbody td { padding: 10px 8px; font-size: 12px; }
  .filter-group { flex-direction: column; }
  .filter-input { min-width: auto; }
  .assign-popover { left: 8px; right: 8px; bottom: 8px; padding: 10px; }
  .assign-note-input { font-size: 14px; min-height: 44px; }
  .assign-picked { font-size: 12px; padding: 3px 8px 3px 3px; }
  .assign-user-avatar { width: 20px; height: 20px; font-size: 10px; }
  .assign-user-option { padding: 6px 8px; font-size: 12px; }
}

</style>
