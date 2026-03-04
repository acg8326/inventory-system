<template>
  <div class="clients-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">Clients</div>
        <h1 class="page-title">Client Management</h1>
      </div>
      <div class="header-right">
        <button class="action-btn" @click="showAddClientModal = true">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
          Add Client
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
      <span>Loading clients...</span>
    </div>

    <template v-else>

      <!-- ── KPI Strip ── -->
      <div class="kpi-strip">
        <div class="kpi-card">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(30,58,138,0.08)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="7" cy="6" r="3" stroke="#1e3a8a" stroke-width="1.5"/>
                <path d="M1 16c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="#1e3a8a" stroke-width="1.5" stroke-linecap="round"/>
                <circle cx="13" cy="5" r="2" stroke="#1e3a8a" stroke-width="1.2"/>
                <path d="M17 14c0-2.2-1.8-4-4-4" stroke="#1e3a8a" stroke-width="1.2" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">total</div>
          </div>
          <div class="kpi-value">{{ clients.length }}</div>
          <div class="kpi-label">Total Clients</div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(16,185,129,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#10b981" stroke-width="1.5"/>
                <path d="M6 9l2 2 4-4" stroke="#10b981" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-up">active</div>
          </div>
          <div class="kpi-value">{{ activeClientsThisMonth }}</div>
          <div class="kpi-label">Active This Month</div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(245,158,11,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M9 2l2.5 5 5.5.8-4 3.9.9 5.3-4.9-2.6L4.1 17l.9-5.3-4-3.9L6.5 7z" stroke="#f59e0b" stroke-width="1.4" stroke-linejoin="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">top</div>
          </div>
          <div class="kpi-value">{{ topClients.length > 0 ? topClients[0].client_name : '—' }}</div>
          <div class="kpi-label">Top Client</div>
        </div>

        <div class="kpi-card" v-if="topClients.length > 0">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(139,92,246,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#8b5cf6" stroke-width="1.5"/>
                <path d="M9 5v1.5M9 11.5V13M6.5 8C6.5 7 7.5 6.5 9 6.5s2.5.8 2.5 2-1 2-2.5 2-2.5.8-2.5 2 1 1.5 2.5 1.5 2.5-.5 2.5-1.5" stroke="#8b5cf6" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-up">revenue</div>
          </div>
          <div class="kpi-value">₱{{ formatCurrency(topClients[0].total_revenue) }}</div>
          <div class="kpi-label">Top Client Revenue</div>
        </div>
      </div>

      <!-- ── Top Clients Podium ── -->
      <div v-if="topClients.length > 0" class="top-clients-strip">
        <div
          v-for="(client, index) in topClients"
          :key="client.client_id"
          class="top-client-card"
          :class="'rank-' + (index + 1)"
        >
          <div class="rank-number">#{{ index + 1 }}</div>
          <div class="top-client-info">
            <div class="top-client-name">{{ client.client_name }}</div>
            <div class="top-client-revenue">₱{{ formatCurrency(client.total_revenue) }}</div>
          </div>
        </div>
      </div>

      <!-- ── Main Content Card ── -->
      <div class="content-card">
        <div class="card-toolbar">
          <!-- Filter Chips -->
          <div class="chips">
            <button class="chip" :class="{ active: activeTab === 'all' }" @click="activeTab = 'all'">
              All Clients <span class="chip-count">{{ clients.length }}</span>
            </button>
            <button class="chip" :class="{ active: activeTab === 'prospective' }" @click="activeTab = 'prospective'">
              Prospective
            </button>
            <button class="chip" :class="{ active: activeTab === 'current' }" @click="activeTab = 'current'">
              Current
            </button>
          </div>

          <!-- Search -->
          <div class="search-box">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <circle cx="6.5" cy="6.5" r="4.5" stroke="#9ca3af" stroke-width="1.4"/>
              <path d="M10 10l3 3" stroke="#9ca3af" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
            <input v-model="searchQuery" placeholder="Search clients..." @input="debouncedSearch" />
          </div>
        </div>

        <!-- Error State -->
        <div v-if="error" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="18" cy="18" r="15" stroke="#ef4444" stroke-width="1.5" opacity="0.4"/>
            <path d="M18 12v8M18 24h.01" stroke="#ef4444" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <p>{{ error }}</p>
          <button class="action-btn" @click="loadClients">Retry</button>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredClients.length === 0 && !searchQuery && activeTab === 'all'" class="empty-state">
          <svg width="44" height="44" viewBox="0 0 44 44" fill="none">
            <circle cx="22" cy="16" r="7" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M8 38c0-7.7 6.3-14 14-14s14 6.3 14 14" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <h3>No clients yet</h3>
          <p>Start by adding your first client</p>
          <button class="action-btn accent" @click="showAddClientModal = true">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            Add Client
          </button>
        </div>

        <!-- Search/Filter Empty -->
        <div v-else-if="filteredClients.length === 0" class="empty-state">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
            <circle cx="16" cy="16" r="10" stroke="#d1d5db" stroke-width="1.5"/>
            <path d="M24 24l6 6" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <h3>No results found</h3>
          <p>Try adjusting your search or filter</p>
        </div>

        <!-- ── Clients Table ── -->
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Client</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th class="actions-th">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="client in filteredClients" :key="client.id">
                <td class="name-cell">
                  <div>{{ client.name }}</div>
                  <div v-if="client.notes" class="meta-sub">{{ client.notes }}</div>
                </td>
                <td class="meta-cell">{{ client.email || '—' }}</td>
                <td class="meta-cell">{{ client.phone || '—' }}</td>
                <td>
                  <span class="status-badge" :class="client.has_invoices ? 'badge-success' : 'badge-neutral'">
                    {{ client.has_invoices ? 'Current' : 'Prospective' }}
                  </span>
                </td>
                <td>
                  <div class="row-actions">
                    <button class="row-btn" @click="viewClient(client)" title="View Details">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M1 7s2.5-4.5 6-4.5S13 7 13 7s-2.5 4.5-6 4.5S1 7 1 7z" stroke="currentColor" stroke-width="1.2"/>
                        <circle cx="7" cy="7" r="2" stroke="currentColor" stroke-width="1.2"/>
                      </svg>
                    </button>
                    <button class="row-btn" @click="editClient(client)" title="Edit">
                      <svg width="16" height="16" viewBox="0 0 14 14" fill="none">
                        <path d="M10.5 1.5l2 2-8.5 8.5H2v-2l8.5-8.5z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
                      </svg>
                    </button>
                    <button class="row-btn danger" @click="confirmDelete(client)" title="Delete">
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

    <!-- ═══════════════════════════════════════ -->
    <!-- ──           MODALS                 ── -->
    <!-- ═══════════════════════════════════════ -->

    <!-- Add/Edit Client Modal -->
    <div v-if="showAddClientModal || showEditClientModal" class="modal-overlay" @click="closeModals">
      <div class="gs-modal" @click.stop>
        <div class="modal-header">
          <h2>{{ showEditClientModal ? 'Edit Client' : 'Add New Client' }}</h2>
          <button class="modal-close" @click="closeModals">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <form @submit.prevent="submitClientForm" class="modal-body">
          <div class="form-grid">
            <div class="field full">
              <label for="clientName">Client Name *</label>
              <input id="clientName" v-model="clientForm.name" type="text" placeholder="Enter client name" required :disabled="isSubmitting" />
              <div v-if="clientFormErrors.name" class="field-error">{{ clientFormErrors.name }}</div>
            </div>
            <div class="field">
              <label for="clientEmail">Email Address</label>
              <input id="clientEmail" v-model="clientForm.email" type="email" placeholder="Enter email address" :disabled="isSubmitting" />
              <div v-if="clientFormErrors.email" class="field-error">{{ clientFormErrors.email }}</div>
            </div>
            <div class="field">
              <label for="clientPhone">Phone Number</label>
              <input id="clientPhone" v-model="clientForm.phone" type="tel" placeholder="Enter phone number" :disabled="isSubmitting" />
              <div v-if="clientFormErrors.phone" class="field-error">{{ clientFormErrors.phone }}</div>
            </div>
            <div class="field full">
              <label for="clientNotes">Notes</label>
              <textarea id="clientNotes" v-model="clientForm.notes" placeholder="Additional notes about this client" rows="3" :disabled="isSubmitting"></textarea>
              <div v-if="clientFormErrors.notes" class="field-error">{{ clientFormErrors.notes }}</div>
            </div>
          </div>
        </form>
        <div class="modal-footer">
          <button type="button" class="modal-btn secondary" @click="closeModals" :disabled="isSubmitting">Cancel</button>
          <button type="submit" class="modal-btn primary" @click="submitClientForm" :disabled="isSubmitting || !clientForm.name">
            <span v-if="isSubmitting" class="btn-spinner"></span>
            {{ showEditClientModal ? 'Update Client' : 'Add Client' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Client Details Modal -->
    <div v-if="showClientDetailsModal" class="modal-overlay" @click="closeModals">
      <div class="gs-modal wide" @click.stop>
        <div class="modal-header">
          <h2>{{ selectedClient?.name }}</h2>
          <button class="modal-close" @click="closeModals">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <path d="M5 5l8 8M13 5l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
        <div class="modal-body">
          <div class="detail-sections">
            <div class="detail-section">
              <h3>Contact Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Email</label>
                  <span>{{ selectedClient?.email || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Phone</label>
                  <span>{{ selectedClient?.phone || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Added</label>
                  <span>{{ formatDate(selectedClient?.created_at) }}</span>
                </div>
                <div class="detail-item">
                  <label>Status</label>
                  <span class="status-badge" :class="selectedClient?.has_invoices ? 'badge-success' : 'badge-neutral'">
                    {{ selectedClient?.has_invoices ? 'Current' : 'Prospective' }}
                  </span>
                </div>
              </div>
            </div>

            <div v-if="selectedClient?.notes" class="detail-section">
              <h3>Notes</h3>
              <p class="notes-text">{{ selectedClient.notes }}</p>
            </div>

            <div class="detail-section">
              <h3>Recent Invoices</h3>
              <div v-if="clientInvoices.length === 0" class="empty-state small">
                <p>No invoices yet</p>
              </div>
              <div v-else class="activity-list">
                <div v-for="invoice in clientInvoices.slice(0, 5)" :key="invoice.id" class="activity-row">
                  <div class="activity-info">
                    <strong>Invoice #{{ invoice.id }}</strong>
                    <div class="activity-meta">{{ formatDate(invoice.created_at) }}</div>
                  </div>
                  <div class="activity-right">
                    <span class="activity-amount">₱{{ formatCurrency(invoice.grand_total) }}</span>
                    <span class="status-badge" :class="'badge-' + getInvoiceStatusClass(invoice.status)">
                      {{ invoice.status }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="modal-btn secondary" @click="editClient(selectedClient)">Edit Client</button>
          <button class="modal-btn primary" @click="closeModals">Close</button>
        </div>
      </div>
    </div>

    <!-- CSV Import Modal -->
    <div v-if="showImportModal" class="modal-overlay" @click="closeImportModal">
      <div class="gs-modal import-modal" @click.stop>
        <div class="modal-header">
          <h2>Import Clients from CSV</h2>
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
              <p>Your CSV should include columns for client info. Download our template to see the expected format.</p>
              <a :href="apiBaseUrl + '/import/template/clients'" class="modal-btn secondary" download>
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
                Import {{ importPreviewData.total_count }} Clients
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
      <div v-if="showDeleteConfirm" class="modal-overlay" @click="showDeleteConfirm = false">
        <div class="gs-modal confirm-modal" @click.stop>
          <div class="confirm-icon">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <path d="M6 8h16l-1.5 16.5a2 2 0 01-2 1.5H9.5a2 2 0 01-2-1.5L6 8z" stroke="#dc2626" stroke-width="1.6"/>
              <path d="M3 8h22M10 4h8" stroke="#dc2626" stroke-width="1.6" stroke-linecap="round"/>
              <path d="M11 12v8M14 12v8M17 12v8" stroke="#dc2626" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
          </div>
          <h2>Delete Client</h2>
          <p>Are you sure you want to delete <strong>"{{ clientToDelete?.name }}"</strong>? This action cannot be undone.</p>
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

    <!-- ── Toast Alerts ── -->
    <Transition name="toast">
      <div v-if="successMessage" class="toast success">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
          <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
          <path d="M5.5 8l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        {{ successMessage }}
      </div>
    </Transition>
    <Transition name="toast">
      <div v-if="errorMessage" class="toast error">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
          <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
          <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
        {{ errorMessage }}
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'
const orgStore = useOrganizationStore()
const canBulkImport = computed(() => orgStore.canBulkImport)

const clients = ref([])
const isLoading = ref(false)
const error = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const searchQuery = ref('')
const activeTab = ref('all')

const showAddClientModal = ref(false)
const showEditClientModal = ref(false)
const showClientDetailsModal = ref(false)
const showImportModal = ref(false)
const showDeleteConfirm = ref(false)
const selectedClient = ref(null)
const clientToDelete = ref(null)
const isSubmitting = ref(false)

const importStep = ref('upload')
const importFile = ref(null)
const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
const importResults = ref({ success: false, message: '', data: null })
const isImporting = ref(false)
const isDragOver = ref(false)
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

const clientForm = ref({ name: '', email: '', phone: '', notes: '' })
const clientFormErrors = ref({})
const clientInvoices = ref([])
const topClients = ref([])

// ── Computed ──
const filteredClients = computed(() => {
  let filtered = clients.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(client =>
      client.name.toLowerCase().includes(query) ||
      (client.email && client.email.toLowerCase().includes(query)) ||
      (client.phone && client.phone.includes(query))
    )
  }

  if (activeTab.value === 'prospective') {
    filtered = filtered.filter(client => !client.has_invoices)
  } else if (activeTab.value === 'current') {
    filtered = filtered.filter(client => client.has_invoices)
  }

  return filtered.sort((a, b) => a.name.localeCompare(b.name))
})

const activeClientsThisMonth = computed(() => {
  return clients.value.length
})

// ── Methods ──
const loadClients = async () => {
  isLoading.value = true
  error.value = ''
  try {
    const response = await ApiService.getClients()
    clients.value = response || []
    await loadTopClients()
  } catch (err) {
    console.error('Error loading clients:', err)
    error.value = err.response?.data?.message || 'Failed to load clients'
  } finally {
    isLoading.value = false
  }
}

const loadTopClients = async () => {
  try {
    const response = await ApiService.getTopClients({ limit: 3, days: 365 })
    topClients.value = Array.isArray(response) ? response : []
  } catch (err) {
    console.error('Error loading top clients:', err)
    topClients.value = []
  }
}

const resetClientForm = () => {
  clientForm.value = { name: '', email: '', phone: '', notes: '' }
  clientFormErrors.value = {}
}

const isValidEmail = (email) => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return emailRegex.test(email)
}

const validateClientForm = () => {
  const errors = {}
  if (!clientForm.value.name?.trim()) errors.name = 'Client name is required'
  if (clientForm.value.email && !isValidEmail(clientForm.value.email)) errors.email = 'Please enter a valid email address'
  clientFormErrors.value = errors
  return Object.keys(errors).length === 0
}

const submitClientForm = async () => {
  if (!validateClientForm()) return
  isSubmitting.value = true
  errorMessage.value = ''
  try {
    const clientData = {
      name: clientForm.value.name.trim(),
      email: clientForm.value.email?.trim() || null,
      phone: clientForm.value.phone?.trim() || null,
      notes: clientForm.value.notes?.trim() || null
    }
    let response
    if (showEditClientModal.value) {
      response = await ApiService.updateClient(selectedClient.value.id, clientData)
      successMessage.value = 'Client updated successfully'
      const index = clients.value.findIndex(c => c.id === selectedClient.value.id)
      if (index !== -1) clients.value[index] = response
    } else {
      response = await ApiService.createClient(clientData)
      successMessage.value = 'Client added successfully'
      clients.value.push(response)
    }
    closeModals()
    setTimeout(() => { successMessage.value = '' }, 3000)
    await loadTopClients()
  } catch (err) {
    console.error('Error saving client:', err)
    errorMessage.value = err.response?.data?.error || 'Failed to save client'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isSubmitting.value = false
  }
}

const editClient = (client) => {
  selectedClient.value = client
  clientForm.value = {
    name: client.name,
    email: client.email || '',
    phone: client.phone || '',
    notes: client.notes || ''
  }
  showClientDetailsModal.value = false
  showEditClientModal.value = true
}

const viewClient = async (client) => {
  selectedClient.value = client
  showClientDetailsModal.value = true
  try {
    const response = await ApiService.getClientInvoices(client.id)
    clientInvoices.value = response.invoices || []
  } catch (err) {
    console.error('Error loading client invoices:', err)
    clientInvoices.value = []
  }
}

const confirmDelete = (client) => {
  clientToDelete.value = client
  showDeleteConfirm.value = true
}

const executeDelete = async () => {
  const client = clientToDelete.value
  if (!client) return
  showDeleteConfirm.value = false
  clientToDelete.value = null
  try {
    await ApiService.deleteClient(client.id)
    clients.value = clients.value.filter(c => c.id !== client.id)
    successMessage.value = 'Client deleted successfully'
    setTimeout(() => { successMessage.value = '' }, 3000)
    await loadTopClients()
  } catch (err) {
    console.error('Error deleting client:', err)
    errorMessage.value = err.response?.data?.error || 'Failed to delete client'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  }
}

const closeModals = () => {
  showAddClientModal.value = false
  showEditClientModal.value = false
  showClientDetailsModal.value = false
  selectedClient.value = null
  clientInvoices.value = []
  resetClientForm()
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
    formData.append('type', 'clients')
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
    const response = await ApiService.importClients(formData)
    importResults.value = { success: response.success, message: response.message, data: response.data }
    importStep.value = 'results'
    if (response.success) await loadClients()
  } catch (err) {
    console.error('Import error:', err)
    importResults.value = { success: false, message: err.response?.data?.message || 'Import failed', data: null }
    importStep.value = 'results'
  } finally {
    isImporting.value = false
  }
}

const finishImport = () => { closeImportModal() }

const getInvoiceStatusClass = (status) => {
  switch (status?.toLowerCase()) {
    case 'paid': return 'success'
    case 'sent': case 'pending': return 'warning'
    case 'overdue': return 'danger'
    case 'draft': return 'neutral'
    default: return 'neutral'
  }
}

const formatDate = (dateString) => {
  if (!dateString) return '—'
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
  })
}

const formatCurrency = (value) => {
  const num = parseFloat(value) || 0
  return num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

let searchTimeout = null
const debouncedSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {}, 300)
}

watch(() => errorMessage.value, (newValue) => {
  if (newValue) {
    setTimeout(() => { errorMessage.value = '' }, 5000)
  }
})

onMounted(() => { loadClients() })

</script>

<style scoped>
/* ─── Base ─── */
.clients-page {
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
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.kpi-label {
  font-size: 13px;
  color: #6b7280;
  font-weight: 500;
}

/* ─── Top Clients Podium ─── */
.top-clients-strip {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  margin-bottom: 14px;
}
.top-client-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 20px;
  border-radius: 14px;
  border: 1px solid #e9edf4;
  background: #fff;
  position: relative;
  overflow: hidden;
  transition: box-shadow 0.2s, transform 0.2s;
}
.top-client-card:hover {
  box-shadow: 0 6px 24px rgba(15,23,42,0.08);
  transform: translateY(-2px);
}
.top-client-card.rank-1 { border-left: 4px solid #f59e0b; }
.top-client-card.rank-2 { border-left: 4px solid #94a3b8; }
.top-client-card.rank-3 { border-left: 4px solid #ea580c; }
.rank-number {
  font-size: 22px;
  font-weight: 900;
  letter-spacing: -0.5px;
  line-height: 1;
  flex-shrink: 0;
  min-width: 36px;
}
.rank-1 .rank-number { color: #d97706; }
.rank-2 .rank-number { color: #64748b; }
.rank-3 .rank-number { color: #ea580c; }
.top-client-info { flex: 1; min-width: 0; }
.top-client-name {
  font-size: 14px;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 2px;
}
.top-client-revenue {
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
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
.name-cell { font-weight: 600; color: #0f172a; }
.meta-sub { font-size: 12.5px; color: #9ca3af; margin-top: 2px; font-weight: 400; max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.meta-cell { color: #6b7280; }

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
.gs-modal.wide { max-width: 800px; }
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
.form-grid .field.full { grid-column: 1 / -1; }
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
.notes-text { font-size: 14px; color: #374151; line-height: 1.6; margin: 0; }

/* ─── Activity List ─── */
.activity-list { display: flex; flex-direction: column; gap: 8px; }
.activity-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 14px;
  background: #f8fafc;
  border-radius: 10px;
}
.activity-info strong { display: block; font-size: 13.5px; color: #0f172a; }
.activity-meta { font-size: 12px; color: #6b7280; margin-top: 2px; }
.activity-right {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}
.activity-amount {
  font-weight: 700;
  font-size: 13.5px;
  color: #0f172a;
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

/* ─── Toasts ─── */
.toast {
  position: fixed;
  top: 24px;
  right: 24px;
  padding: 12px 18px;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(15,23,42,0.12);
  z-index: 1001;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13.5px;
  font-weight: 600;
  max-width: 400px;
}
.toast.success { background: #dcfce7; color: #166534; border: 1px solid #a7f3d0; }
.toast.error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.toast-enter-active { transition: all 0.3s ease; }
.toast-leave-active { transition: all 0.2s ease; }
.toast-enter-from { opacity: 0; transform: translateY(-12px) scale(0.95); }
.toast-leave-to { opacity: 0; transform: translateY(-8px); }

/* ─── Responsive ─── */
@media (max-width: 1100px) {
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .top-clients-strip { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
  .clients-page { padding: 20px 16px 40px; }
  .page-header { flex-direction: column; align-items: flex-start; gap: 14px; }
  .header-right { flex-wrap: wrap; }
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .top-clients-strip { grid-template-columns: 1fr; }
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
