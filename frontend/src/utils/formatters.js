// Formatting utilities for the GoSevia application

/**
 * Format currency values
 */
export function formatCurrency(amount, currency = 'PHP', locale = 'en-PH') {
  if (amount == null || amount === '') return '-'
  
  const numAmount = parseFloat(amount)
  if (isNaN(numAmount)) return '-'
  
  return new Intl.NumberFormat(locale, {
    style: 'currency',
    currency: currency,
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(numAmount)
}

/**
 * Format numbers with thousands separator
 */
export function formatNumber(number, decimals = 0) {
  if (number == null || number === '') return '-'
  
  const num = parseFloat(number)
  if (isNaN(num)) return '-'
  
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  }).format(num)
}

/**
 * Format dates in various formats
 */
export function formatDate(date, format = 'short') {
  if (!date) return '-'
  
  const dateObj = new Date(date)
  if (isNaN(dateObj.getTime())) return '-'
  
  const options = {
    'short': { 
      year: 'numeric', 
      month: 'short', 
      day: 'numeric' 
    },
    'long': { 
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    },
    'full': { 
      weekday: 'long',
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    },
    'time': { 
      hour: '2-digit', 
      minute: '2-digit' 
    },
    'datetime': { 
      year: 'numeric', 
      month: 'short', 
      day: 'numeric',
      hour: '2-digit', 
      minute: '2-digit' 
    }
  }
  
  return dateObj.toLocaleDateString('en-US', options[format] || options.short)
}

/**
 * Format relative time (e.g., "2 days ago")
 */
export function formatRelativeTime(date) {
  if (!date) return '-'
  
  const dateObj = new Date(date)
  if (isNaN(dateObj.getTime())) return '-'
  
  const now = new Date()
  const diffMs = now - dateObj
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24))
  const diffHours = Math.floor(diffMs / (1000 * 60 * 60))
  const diffMinutes = Math.floor(diffMs / (1000 * 60))
  
  if (diffMinutes < 1) return 'Just now'
  if (diffMinutes < 60) return `${diffMinutes} minutes ago`
  if (diffHours < 24) return `${diffHours} hours ago`
  if (diffDays < 30) return `${diffDays} days ago`
  
  return formatDate(date, 'short')
}

/**
 * Format file sizes
 */
export function formatFileSize(bytes) {
  if (bytes === 0) return '0 Bytes'
  if (!bytes) return '-'
  
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

/**
 * Format percentage values
 */
export function formatPercentage(value, decimals = 1) {
  if (value == null || value === '') return '-'
  
  const num = parseFloat(value)
  if (isNaN(num)) return '-'
  
  return `${num.toFixed(decimals)}%`
}

/**
 * Format phone numbers
 */
export function formatPhoneNumber(phone) {
  if (!phone) return '-'
  
  // Remove all non-numeric characters
  const cleaned = phone.replace(/\D/g, '')
  
  // Format based on length
  if (cleaned.length === 10) {
    return `(${cleaned.slice(0, 3)}) ${cleaned.slice(3, 6)}-${cleaned.slice(6)}`
  } else if (cleaned.length === 11 && cleaned.startsWith('1')) {
    return `+1 (${cleaned.slice(1, 4)}) ${cleaned.slice(4, 7)}-${cleaned.slice(7)}`
  }
  
  return phone // Return original if can't format
}

/**
 * Truncate text with ellipsis
 */
export function truncateText(text, maxLength = 50) {
  if (!text) return ''
  if (text.length <= maxLength) return text
  return text.slice(0, maxLength) + '...'
}

/**
 * Capitalize first letter of each word
 */
export function titleCase(str) {
  if (!str) return ''
  return str.replace(/\w\S*/g, (txt) => 
    txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase()
  )
}

/**
 * Convert snake_case to Title Case
 */
export function snakeToTitle(str) {
  if (!str) return ''
  return str
    .split('_')
    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}

/**
 * Format status badges with appropriate colors
 */
export function getStatusVariant(status) {
  const statusMap = {
    // Invoice statuses
    'draft': 'secondary',
    'sent': 'primary',
    'paid': 'success',
    'overdue': 'danger',
    'cancelled': 'warning',
    'unpaid': 'warning',
    
    // General statuses
    'active': 'success',
    'inactive': 'secondary',
    'pending': 'warning',
    'completed': 'success',
    'failed': 'danger',
    'processing': 'info',
    
    // Stock levels
    'low': 'warning',
    'out': 'danger',
    'adequate': 'success'
  }
  
  return statusMap[status?.toLowerCase()] || 'secondary'
}

/**
 * Format quantity with unit
 */
export function formatQuantity(quantity, unit = '') {
  if (quantity == null || quantity === '') return '-'
  
  const num = parseFloat(quantity)
  if (isNaN(num)) return '-'
  
  const formatted = formatNumber(num, num % 1 === 0 ? 0 : 2)
  return unit ? `${formatted} ${unit}` : formatted
}

/**
 * Format invoice number with prefix
 */
export function formatInvoiceNumber(id, prefix = 'INV') {
  if (!id) return '-'
  return `${prefix}-${String(id).padStart(4, '0')}`
}

/**
 * Get initials from a name
 */
export function getInitials(name) {
  if (!name) return ''
  return name
    .split(' ')
    .map(word => word.charAt(0).toUpperCase())
    .join('')
    .slice(0, 2)
}

/**
 * Generate random color for avatars
 */
export function getAvatarColor(name) {
  if (!name) return '#6c757d'
  
  const colors = [
    '#007bff', '#6610f2', '#6f42c1', '#e83e8c',
    '#dc3545', '#fd7e14', '#ffc107', '#28a745',
    '#20c997', '#17a2b8', '#6c757d', '#343a40'
  ]
  
  const hash = name.split('').reduce((a, b) => {
    a = ((a << 5) - a) + b.charCodeAt(0)
    return a & a
  }, 0)
  
  return colors[Math.abs(hash) % colors.length]
}