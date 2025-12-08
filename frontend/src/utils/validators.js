import * as yup from 'yup'

// Custom validation messages
yup.setLocale({
  mixed: {
    required: 'This field is required',
    notType: 'Invalid format'
  },
  string: {
    min: 'Must be at least ${min} characters',
    max: 'Must be no more than ${max} characters',
    email: 'Must be a valid email address',
    url: 'Must be a valid URL'
  },
  number: {
    min: 'Must be at least ${min}',
    max: 'Must be no more than ${max}',
    positive: 'Must be a positive number',
    integer: 'Must be a whole number'
  }
})

// Authentication schemas
export const loginSchema = yup.object({
  email: yup
    .string()
    .required()
    .email(),
  password: yup
    .string()
    .required()
    .min(6)
})

export const registerSchema = yup.object({
  name: yup
    .string()
    .required()
    .min(2)
    .max(255),
  email: yup
    .string()
    .required()
    .email(),
  password: yup
    .string()
    .required()
    .min(8)
    .matches(
      /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/,
      'Password must contain at least one uppercase letter, one lowercase letter, and one number'
    ),
  password_confirmation: yup
    .string()
    .required('Please confirm your password')
    .oneOf([yup.ref('password')], 'Passwords must match'),
  org_name: yup
    .string()
    .required('Organization name is required')
    .min(2)
    .max(255),
  business_type: yup
    .string()
    .oneOf(['service', 'product', 'mixed'], 'Invalid business type')
    .required('Business type is required'),
  terms: yup
    .boolean()
    .oneOf([true], 'You must agree to the terms and conditions')
})

export const forgotPasswordSchema = yup.object({
  email: yup
    .string()
    .required()
    .email()
})

export const profileUpdateSchema = yup.object({
  name: yup
    .string()
    .required()
    .min(2)
    .max(255),
  email: yup
    .string()
    .required()
    .email()
})

export const passwordChangeSchema = yup.object({
  current_password: yup
    .string()
    .required('Current password is required'),
  password: yup
    .string()
    .required()
    .min(8)
    .matches(
      /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/,
      'Password must contain at least one uppercase letter, one lowercase letter, and one number'
    ),
  password_confirmation: yup
    .string()
    .required('Please confirm your password')
    .oneOf([yup.ref('password')], 'Passwords must match')
})

export const organizationUpdateSchema = yup.object({
  name: yup
    .string()
    .required()
    .min(2)
    .max(255),
  business_type: yup
    .string()
    .oneOf(['service', 'product', 'mixed'], 'Invalid business type')
    .required('Business type is required')
})

// Client schemas
export const clientSchema = yup.object({
  name: yup
    .string()
    .required()
    .min(2)
    .max(255),
  email: yup
    .string()
    .nullable()
    .email(),
  phone: yup
    .string()
    .nullable()
    .max(20)
    .matches(
      /^[\+]?[\d\s\-\(\)]*$/,
      'Please enter a valid phone number'
    ),
  notes: yup
    .string()
    .nullable()
    .max(1000)
})

// Inventory schemas
export const inventorySchema = yup.object({
  name: yup
    .string()
    .required()
    .min(2)
    .max(255),
  sku: yup
    .string()
    .nullable()
    .max(255),
  category: yup
    .string()
    .nullable()
    .max(255),
  unit: yup
    .string()
    .nullable()
    .max(255),
  catalog_price: yup
    .number()
    .required('Price is required')
    .min(0, 'Price cannot be negative'),
  cost_price: yup
    .number()
    .nullable()
    .min(0, 'Cost cannot be negative'),
  qty_on_hand: yup
    .number()
    .required('Quantity is required')
    .min(0, 'Quantity cannot be negative')
    .integer('Quantity must be a whole number'),
  reorder_level: yup
    .number()
    .required('Reorder level is required')
    .min(0, 'Reorder level cannot be negative')
    .integer('Reorder level must be a whole number'),
  low_stock_threshold: yup
    .number()
    .nullable()
    .min(0, 'Threshold cannot be negative')
    .integer('Threshold must be a whole number')
})

// Stock adjustment schema
export const stockAdjustmentSchema = yup.object({
  adjustment_type: yup
    .string()
    .required()
    .oneOf(['add', 'deduct', 'set'], 'Invalid adjustment type'),
  quantity: yup
    .number()
    .required('Quantity is required')
    .min(0, 'Quantity cannot be negative'),
  reason: yup
    .string()
    .required()
    .min(3)
    .max(255),
  notes: yup
    .string()
    .nullable()
    .max(1000)
})

// Usage log schema
export const usageLogSchema = yup.object({
  client_id: yup
    .number()
    .required('Client is required')
    .positive()
    .integer(),
  inventory_id: yup
    .number()
    .required('Item is required')
    .positive()
    .integer(),
  quantity_used: yup
    .number()
    .required('Quantity is required')
    .positive('Quantity must be greater than 0'),
  date: yup
    .date()
    .required('Date is required')
    .max(new Date(), 'Date cannot be in the future'),
  reason: yup
    .string()
    .required()
    .min(3)
    .max(255),
  notes: yup
    .string()
    .nullable()
    .max(1000)
})

// Invoice schemas
export const invoiceSchema = yup.object({
  client_id: yup
    .number()
    .required('Client is required')
    .positive()
    .integer(),
  due_date: yup
    .date()
    .nullable()
    .min(new Date(), 'Due date cannot be in the past'),
  notes: yup
    .string()
    .nullable()
    .max(1000),
  discount_total: yup
    .number()
    .nullable()
    .min(0, 'Discount cannot be negative'),
  tax_rate: yup
    .number()
    .nullable()
    .min(0, 'Tax rate cannot be negative')
    .max(100, 'Tax rate cannot exceed 100%')
})

export const invoiceLineSchema = yup.object({
  product_id: yup
    .number()
    .required('Product is required')
    .positive()
    .integer(),
  qty: yup
    .number()
    .required('Quantity is required')
    .positive('Quantity must be greater than 0'),
  unit_price: yup
    .number()
    .required('Unit price is required')
    .min(0, 'Price cannot be negative'),
  discount: yup
    .number()
    .nullable()
    .min(0, 'Discount cannot be negative')
})

// Settings schemas
export const organizationSettingsSchema = yup.object({
  business_type: yup
    .string()
    .nullable()
    .oneOf(['service', 'product', 'mixed'], 'Invalid business type'),
  invoices_enabled: yup
    .boolean(),
  customer_reports_enabled: yup
    .boolean(),
  invoice_customization_enabled: yup
    .boolean(),
  default_pricing_mode: yup
    .string()
    .nullable()
    .oneOf(['fixed', 'flex'], 'Invalid pricing mode'),
  tax_rate: yup
    .number()
    .nullable()
    .min(0, 'Tax rate cannot be negative')
    .max(100, 'Tax rate cannot exceed 100%'),
  currency: yup
    .string()
    .nullable()
    .length(3, 'Currency code must be 3 characters'),
  invoice_prefix: yup
    .string()
    .nullable()
    .max(10, 'Prefix cannot exceed 10 characters'),
  auto_finalize_invoices: yup
    .boolean()
})

export const inventoryModeSchema = yup.object({
  inventory_mode: yup
    .string()
    .required()
    .oneOf(['invoice_based', 'usage_based'], 'Invalid inventory mode'),
  business_type: yup
    .string()
    .nullable()
    .oneOf(['service', 'product', 'mixed'], 'Invalid business type')
})

// Search and filter schemas
export const searchSchema = yup.object({
  query: yup
    .string()
    .nullable()
    .max(255),
  start_date: yup
    .date()
    .nullable(),
  end_date: yup
    .date()
    .nullable()
    .min(yup.ref('start_date'), 'End date must be after start date')
})

// Utility functions for validation
export function validateField(schema, field, value) {
  try {
    schema.validateSyncAt(field, { [field]: value })
    return { valid: true, error: null }
  } catch (error) {
    return { valid: false, error: error.message }
  }
}

export function validateForm(schema, data) {
  try {
    schema.validateSync(data, { abortEarly: false })
    return { valid: true, errors: {} }
  } catch (error) {
    const errors = {}
    error.inner.forEach(err => {
      errors[err.path] = err.message
    })
    return { valid: false, errors }
  }
}

export async function validateFormAsync(schema, data) {
  try {
    await schema.validate(data, { abortEarly: false })
    return { valid: true, errors: {} }
  } catch (error) {
    const errors = {}
    error.inner.forEach(err => {
      errors[err.path] = err.message
    })
    return { valid: false, errors }
  }
}

// Custom validation rules
export const customRules = {
  strongPassword: yup
    .string()
    .min(8)
    .matches(/^(?=.*[a-z])/, 'Must contain at least one lowercase letter')
    .matches(/^(?=.*[A-Z])/, 'Must contain at least one uppercase letter')
    .matches(/^(?=.*\d)/, 'Must contain at least one number')
    .matches(/^(?=.*[@$!%*?&])/, 'Must contain at least one special character'),
    
  phoneNumber: yup
    .string()
    .matches(
      /^[\+]?[\d\s\-\(\)]*$/,
      'Please enter a valid phone number'
    ),
    
  positiveNumber: yup
    .number()
    .positive('Must be a positive number'),
    
  nonNegativeNumber: yup
    .number()
    .min(0, 'Cannot be negative'),
    
  percentage: yup
    .number()
    .min(0, 'Cannot be negative')
    .max(100, 'Cannot exceed 100%'),
    
  currencyAmount: yup
    .number()
    .min(0, 'Amount cannot be negative')
    .test('decimal', 'Amount can have at most 2 decimal places', (value) => {
      if (value == null) return true
      return Number.isInteger(value * 100)
    })
}