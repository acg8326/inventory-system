<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Exception;

/**
 * CSV Import Service
 * 
 * Handles CSV file parsing and data import for inventory and clients.
 */
class CsvImportService
{
    /**
     * Parse CSV content string and return array of records
     * 
     * @param string $csvContent CSV content as string
     * @param bool $hasHeader Whether first row is header
     * @return array
     */
    public function parseCsv(string $csvContent, bool $hasHeader = true): array
    {
        $records = [];
        $headers = [];
        
        // Split content into lines
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent));
        
        if (empty($lines)) {
            return [];
        }
        
        $rowNumber = 0;
        foreach ($lines as $line) {
            if (empty(trim($line))) {
                continue;
            }
            
            $rowNumber++;
            $data = str_getcsv($line, ",");
            
            if ($hasHeader && $rowNumber === 1) {
                // Normalize headers (lowercase, trim, replace spaces with underscores)
                $headers = array_map(function($h) {
                    return strtolower(trim(str_replace(' ', '_', $h)));
                }, $data);
                continue;
            }
            
            if ($hasHeader) {
                $record = [];
                foreach ($headers as $index => $header) {
                    $record[$header] = isset($data[$index]) ? trim($data[$index]) : null;
                }
                $records[] = $record;
            } else {
                $records[] = $data;
            }
        }
        
        return $records;
    }
    
    /**
     * Import inventory items from CSV
     * 
     * @param int $orgId Organization ID
     * @param array $records Parsed CSV records
     * @return array Import results
     */
    public function importInventory(int $orgId, array $records): array
    {
        $imported = 0;
        $errors = [];
        $skipped = 0;
        
        foreach ($records as $index => $record) {
            $rowNumber = $index + 2; // Account for header row
            
            try {
                // Map CSV columns to database fields
                $data = $this->mapInventoryRecord($record);
                
                // Validate
                $validator = Validator::make($data, [
                    'name' => 'required|string|max:255',
                    'sku' => 'nullable|string|max:255',
                    'category' => 'nullable|string|max:255',
                    'unit' => 'nullable|string|max:255',
                    'catalog_price' => 'required|numeric|min:0',
                    'qty_on_hand' => 'required|integer|min:0',
                    'reorder_level' => 'nullable|integer|min:0',
                ]);
                
                if ($validator->fails()) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'data' => $record,
                        'errors' => $validator->errors()->toArray()
                    ];
                    continue;
                }
                
                // Check for duplicate SKU within organization
                if (!empty($data['sku'])) {
                    $existing = DB::table('inventory')
                        ->where('org_id', $orgId)
                        ->where('sku', $data['sku'])
                        ->first();
                    
                    if ($existing) {
                        // Update existing record
                        DB::table('inventory')
                            ->where('id', $existing->id)
                            ->update(array_merge($data, ['updated_at' => now()]));
                        $skipped++;
                        continue;
                    }
                }
                
                // Insert new record
                DB::table('inventory')->insert([
                    'org_id' => $orgId,
                    'name' => $data['name'],
                    'sku' => $data['sku'] ?? null,
                    'category' => $data['category'] ?? null,
                    'unit' => $data['unit'] ?? null,
                    'catalog_price' => $data['catalog_price'],
                    'qty_on_hand' => $data['qty_on_hand'],
                    'reorder_level' => $data['reorder_level'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                $imported++;
                
            } catch (Exception $e) {
                $errors[] = [
                    'row' => $rowNumber,
                    'data' => $record,
                    'errors' => ['exception' => $e->getMessage()]
                ];
            }
        }
        
        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
            'total' => count($records)
        ];
    }
    
    /**
     * Import clients from CSV
     * 
     * @param int $orgId Organization ID
     * @param array $records Parsed CSV records
     * @return array Import results
     */
    public function importClients(int $orgId, array $records): array
    {
        $imported = 0;
        $errors = [];
        $skipped = 0;
        
        foreach ($records as $index => $record) {
            $rowNumber = $index + 2; // Account for header row
            
            try {
                // Map CSV columns to database fields
                $data = $this->mapClientRecord($record);
                
                // Validate
                $validator = Validator::make($data, [
                    'name' => 'required|string|max:255',
                    'email' => 'nullable|email|max:255',
                    'phone' => 'nullable|string|max:50',
                    'notes' => 'nullable|string|max:1000',
                ]);
                
                if ($validator->fails()) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'data' => $record,
                        'errors' => $validator->errors()->toArray()
                    ];
                    continue;
                }
                
                // Check for duplicate email within organization
                if (!empty($data['email'])) {
                    $existing = DB::table('clients')
                        ->where('org_id', $orgId)
                        ->where('email', $data['email'])
                        ->first();
                    
                    if ($existing) {
                        // Update existing record
                        DB::table('clients')
                            ->where('id', $existing->id)
                            ->update(array_merge($data, ['updated_at' => now()]));
                        $skipped++;
                        continue;
                    }
                }
                
                // Insert new record
                DB::table('clients')->insert([
                    'org_id' => $orgId,
                    'name' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                $imported++;
                
            } catch (Exception $e) {
                $errors[] = [
                    'row' => $rowNumber,
                    'data' => $record,
                    'errors' => ['exception' => $e->getMessage()]
                ];
            }
        }
        
        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
            'total' => count($records)
        ];
    }
    
    /**
     * Map inventory CSV record to database fields
     */
    private function mapInventoryRecord(array $record): array
    {
        $rawUnit = $record['unit'] ?? $record['uom'] ?? null;

        return [
            'name' => $record['name'] ?? $record['item_name'] ?? $record['product_name'] ?? null,
            'sku' => $record['sku'] ?? $record['item_code'] ?? $record['code'] ?? null,
            'category' => $record['category'] ?? $record['type'] ?? null,
            'unit' => $this->normalizeUnit($rawUnit),
            'catalog_price' => $this->parseNumber($record['catalog_price'] ?? $record['price'] ?? $record['unit_price'] ?? 0),
            'qty_on_hand' => (int)($record['qty_on_hand'] ?? $record['quantity'] ?? $record['stock'] ?? $record['qty'] ?? 0),
            'reorder_level' => (int)($record['reorder_level'] ?? $record['reorder'] ?? $record['min_stock'] ?? 0),
        ];
    }
    
    /**
     * Map client CSV record to database fields
     */
    private function mapClientRecord(array $record): array
    {
        return [
            'name' => $record['name'] ?? $record['client_name'] ?? $record['customer_name'] ?? null,
            'email' => $record['email'] ?? $record['email_address'] ?? null,
            'phone' => $record['phone'] ?? $record['phone_number'] ?? $record['contact'] ?? null,
            'notes' => $record['notes'] ?? $record['remarks'] ?? $record['description'] ?? null,
        ];
    }
    
    /**
     * Parse number from string (handle currency formatting)
     */
    private function parseNumber($value): float
    {
        if (is_numeric($value)) {
            return (float)$value;
        }
        
        // Remove currency symbols and formatting
        $cleaned = preg_replace('/[^0-9.-]/', '', $value);
        return (float)$cleaned;
    }
    
    public function getInventoryTemplate(string $businessType = 'mixed'): string
    {
        $header = "name,sku,category,unit,catalog_price,qty_on_hand,reorder_level";

        $samples = match ($businessType) {
            'service' => [
                "Web Development,SVC001,Development,Hour,75.00,100,10",
                "Monthly Support Plan,SVC002,Support,Service,250.00,50,5",
                "Software License,SVC003,Software,License,499.00,20,3",
            ],
            'product' => [
                "Wireless Mouse,PRD001,Electronics,Piece,29.99,150,20",
                "Organic Coffee Beans,PRD002,Food & Beverage,kg,18.50,80,15",
                "Shipping Boxes (Medium),PRD003,Packaging,Box,3.50,500,50",
            ],
            default => [
                "Consulting Session,MIX001,Services,Hour,100.00,40,5",
                "Branded T-Shirt,MIX002,Merchandise,Piece,24.99,200,25",
                "Maintenance Package,MIX003,Support,Package,150.00,30,5",
            ],
        };

        return $header . "\n" . implode("\n", $samples);
    }

    public function normalizeUnit(?string $unit): ?string
    {
        if (empty($unit)) {
            return null;
        }

        $map = [
            // Piece
            'pcs' => 'Piece', 'pc' => 'Piece', 'ea' => 'Piece', 'each' => 'Piece',
            'piece' => 'Piece', 'pieces' => 'Piece', 'unit' => 'Piece', 'units' => 'Piece',
            'item' => 'Piece', 'items' => 'Piece',
            // Hour
            'hr' => 'Hour', 'hrs' => 'Hour', 'hour' => 'Hour', 'hours' => 'Hour',
            // Service
            'svc' => 'Service', 'service' => 'Service', 'services' => 'Service',
            // License
            'lic' => 'License', 'license' => 'License', 'licenses' => 'License',
            'licence' => 'License', 'licences' => 'License',
            // kg
            'kg' => 'kg', 'kgs' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg', 'kilo' => 'kg',
            // lbs
            'lb' => 'lbs', 'lbs' => 'lbs', 'pound' => 'lbs', 'pounds' => 'lbs',
            // Box
            'box' => 'Box', 'boxes' => 'Box', 'bx' => 'Box',
            // Package
            'pkg' => 'Package', 'pack' => 'Package', 'package' => 'Package',
            'packages' => 'Package', 'packs' => 'Package',
        ];

        $normalized = $map[strtolower(trim($unit))] ?? null;

        return $normalized ?? $unit;
    }
    
    /**
     * Get sample CSV template for clients
     */
    public function getClientTemplate(): string
    {
        return "name,email,phone,notes\n" .
               "John Doe,john@example.com,+1234567890,Regular customer\n" .
               "Jane Smith,jane@example.com,+0987654321,VIP client";
    }

    /**
     * Import invoices from CSV (flat format: one row per line item)
     * 
     * @param int $orgId Organization ID
     * @param array $records Parsed CSV records
     * @return array Import results
     */
    public function importInvoices(int $orgId, array $records): array
    {
        $imported = 0;
        $skipped = 0;
        $linesImported = 0;
        $linesSkipped = 0;
        $clientsCreated = 0;
        $errors = [];
        
        // Group records by invoice_number
        $groupedInvoices = [];
        foreach ($records as $index => $record) {
            $mapped = $this->mapInvoiceRecord($record);
            $invoiceKey = $mapped['invoice_number'] ?? 'auto_' . ($index + 1);
            
            if (!isset($groupedInvoices[$invoiceKey])) {
                $groupedInvoices[$invoiceKey] = [
                    'header' => $mapped,
                    'lines' => [],
                    'row_numbers' => []
                ];
            }
            
            $groupedInvoices[$invoiceKey]['lines'][] = $mapped;
            $groupedInvoices[$invoiceKey]['row_numbers'][] = $index + 2; // Account for header row
        }
        
        // Process each invoice group
        foreach ($groupedInvoices as $invoiceKey => $invoiceData) {
            $headerData = $invoiceData['header'];
            $lineItems = $invoiceData['lines'];
            $rowNumbers = $invoiceData['row_numbers'];
            
            try {
                DB::beginTransaction();
                
                // 1. Resolve or create client
                $clientId = $this->resolveOrCreateClient($orgId, $headerData, $clientsCreated);
                
                if (!$clientId) {
                    $errors[] = [
                        'rows' => $rowNumbers,
                        'invoice' => $invoiceKey,
                        'errors' => ['client' => 'Could not resolve or create client. Provide client_name or client_email.']
                    ];
                    DB::rollBack();
                    $skipped++;
                    continue;
                }
                
                // 2. Check for duplicate invoice_number within org
                if (!str_starts_with($invoiceKey, 'auto_')) {
                    $existingInvoice = DB::table('invoices')
                        ->where('org_id', $orgId)
                        ->where('invoice_number', $invoiceKey)
                        ->first();
                    
                    if ($existingInvoice) {
                        $errors[] = [
                            'rows' => $rowNumbers,
                            'invoice' => $invoiceKey,
                            'errors' => ['invoice_number' => "Invoice number '{$invoiceKey}' already exists."]
                        ];
                        DB::rollBack();
                        $skipped++;
                        continue;
                    }
                }
                
                // 3. Generate invoice number if not provided
                $invoiceNumber = str_starts_with($invoiceKey, 'auto_') 
                    ? $this->generateInvoiceNumber($orgId) 
                    : $invoiceKey;
                
                // 4. Parse dates
                $invoiceDate = $this->parseDate($headerData['invoice_date']) ?? now()->toDateString();
                $dueDate = $this->parseDate($headerData['due_date']);
                $terms = $this->validateTerms($headerData['terms']);
                
                // Calculate due date from terms if not provided
                if (!$dueDate && $terms) {
                    $dueDate = $this->calculateDueDateFromTerms($invoiceDate, $terms);
                }
                
                // 5. Create the invoice (as draft)
                $invoiceId = DB::table('invoices')->insertGetId([
                    'org_id' => $orgId,
                    'client_id' => $clientId,
                    'invoice_number' => $invoiceNumber,
                    'status' => 'draft',
                    'invoice_date' => $invoiceDate,
                    'due_date' => $dueDate,
                    'terms' => $terms ?? 'due_on_receipt',
                    'notes' => $headerData['notes'] ?? null,
                    'subtotal' => 0,
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'grand_total' => 0,
                    'has_manual_pricing' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // 6. Process line items
                $subtotal = 0;
                $taxTotal = 0;
                $discountTotal = 0;
                $hasManualPricing = false;
                
                foreach ($lineItems as $lineIndex => $lineData) {
                    $rowNum = $rowNumbers[$lineIndex];
                    
                    // Resolve product
                    $product = $this->resolveProduct($orgId, $lineData);
                    
                    if (!$product) {
                        $errors[] = [
                            'row' => $rowNum,
                            'invoice' => $invoiceKey,
                            'errors' => ['product' => "Product not found: " . ($lineData['product_sku'] ?? $lineData['product_name'] ?? 'unknown')]
                        ];
                        $linesSkipped++;
                        continue;
                    }
                    
                    // Get prices
                    $qty = max(1, (int)($lineData['qty'] ?? 1));
                    $catalogPrice = (float)$product->catalog_price;
                    
                    // unit_price from CSV is the selling price (before line discounts)
                    // This may be different from catalog_price if manual pricing is used
                    $unitPrice = $lineData['unit_price'] ?? $catalogPrice;
                    $finalPrice = (float)$unitPrice;
                    
                    // Check for manual pricing (if final_price differs from catalog)
                    if (abs($finalPrice - $catalogPrice) > 0.01) {
                        $hasManualPricing = true;
                    }
                    
                    // Get discount percentage (stored in line_discount_value)
                    // The discount will be applied during calculation, NOT to final_price
                    $discountPercent = (float)($lineData['discount_percent'] ?? 0);
                    $discountType = $discountPercent > 0 ? 'percent' : 'amount';
                    $discountValue = $discountPercent > 0 ? $discountPercent : 0;
                    
                    // Calculate tax rate
                    $taxRate = (float)($lineData['tax_rate'] ?? 0);
                    
                    // Calculate line totals for invoice summary
                    // Line subtotal is qty * final_price (before discount)
                    $lineSubtotalBeforeDiscount = $qty * $finalPrice;
                    
                    // Apply line discount to get discounted subtotal
                    $lineDiscountAmount = 0;
                    if ($discountPercent > 0) {
                        $lineDiscountAmount = $lineSubtotalBeforeDiscount * ($discountPercent / 100);
                    }
                    $lineSubtotalAfterDiscount = $lineSubtotalBeforeDiscount - $lineDiscountAmount;
                    
                    // Calculate tax on the discounted amount
                    $lineTax = $lineSubtotalAfterDiscount * ($taxRate / 100);
                    
                    // Insert line item
                    // IMPORTANT: Store final_price as the unit price BEFORE line discount
                    // The line_discount_value is stored separately and will be applied during display/calculation
                    DB::table('invoice_lines')->insert([
                        'invoice_id' => $invoiceId,
                        'product_id' => $product->id,
                        'qty' => $qty,
                        'catalog_price' => $catalogPrice,
                        'final_price' => $finalPrice, // Unit price before line discount
                        'line_discount_type' => $discountType,
                        'line_discount_value' => $discountValue,
                        'tax_rate' => $taxRate,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    
                    // Accumulate totals
                    $subtotal += $lineSubtotalBeforeDiscount;
                    $taxTotal += $lineTax;
                    $discountTotal += $lineDiscountAmount;
                    $linesImported++;
                }
                
                // 7. Update invoice totals
                // grand_total = subtotal - discount_total + tax_total
                $grandTotal = $subtotal - $discountTotal + $taxTotal;
                
                DB::table('invoices')
                    ->where('id', $invoiceId)
                    ->update([
                        'subtotal' => round($subtotal, 2),
                        'discount_total' => round($discountTotal, 2),
                        'tax_total' => round($taxTotal, 2),
                        'grand_total' => round($grandTotal, 2),
                        'has_manual_pricing' => $hasManualPricing,
                        'updated_at' => now(),
                    ]);
                
                DB::commit();
                $imported++;
                
            } catch (Exception $e) {
                DB::rollBack();
                $errors[] = [
                    'rows' => $rowNumbers,
                    'invoice' => $invoiceKey,
                    'errors' => ['exception' => $e->getMessage()]
                ];
                $skipped++;
            }
        }
        
        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'lines_imported' => $linesImported,
            'lines_skipped' => $linesSkipped,
            'clients_created' => $clientsCreated,
            'errors' => $errors,
            'total' => count($groupedInvoices)
        ];
    }
    
    /**
     * Map invoice CSV record to database fields
     */
    private function mapInvoiceRecord(array $record): array
    {
        return [
            // Invoice header fields
            'invoice_number' => $record['invoice_number'] ?? $record['inv_number'] ?? $record['number'] ?? $record['inv_no'] ?? null,
            'client_name' => $record['client_name'] ?? $record['customer_name'] ?? $record['client'] ?? $record['customer'] ?? null,
            'client_email' => $record['client_email'] ?? $record['customer_email'] ?? $record['email'] ?? null,
            'invoice_date' => $record['invoice_date'] ?? $record['date'] ?? $record['inv_date'] ?? null,
            'due_date' => $record['due_date'] ?? $record['payment_due'] ?? $record['due'] ?? null,
            'terms' => $record['terms'] ?? $record['payment_terms'] ?? null,
            'notes' => $record['notes'] ?? $record['remarks'] ?? $record['memo'] ?? $record['description'] ?? null,
            
            // Line item fields
            'product_sku' => $record['product_sku'] ?? $record['sku'] ?? $record['item_code'] ?? $record['code'] ?? null,
            'product_name' => $record['product_name'] ?? $record['item_name'] ?? $record['product'] ?? $record['item'] ?? null,
            'qty' => (int)($record['qty'] ?? $record['quantity'] ?? $record['units'] ?? 1),
            'unit_price' => $this->parseNumber($record['unit_price'] ?? $record['price'] ?? $record['rate'] ?? $record['amount'] ?? 0),
            'discount_percent' => $this->parseNumber($record['discount_percent'] ?? $record['discount'] ?? $record['disc'] ?? 0),
            'tax_rate' => $this->parseNumber($record['tax_rate'] ?? $record['tax'] ?? $record['vat'] ?? 0),
        ];
    }
    
    /**
     * Resolve existing client or create a new one
     */
    private function resolveOrCreateClient(int $orgId, array $data, int &$clientsCreated): ?int
    {
        $clientEmail = $data['client_email'] ?? null;
        $clientName = $data['client_name'] ?? null;
        
        if (!$clientEmail && !$clientName) {
            return null;
        }
        
        // Try to find by email first
        if ($clientEmail) {
            $existing = DB::table('clients')
                ->where('org_id', $orgId)
                ->where('email', $clientEmail)
                ->first();
            
            if ($existing) {
                return $existing->id;
            }
        }
        
        // Try to find by name
        if ($clientName) {
            $existing = DB::table('clients')
                ->where('org_id', $orgId)
                ->where('name', $clientName)
                ->first();
            
            if ($existing) {
                return $existing->id;
            }
        }
        
        // Create new client
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $orgId,
            'name' => $clientName ?? explode('@', $clientEmail)[0],
            'email' => $clientEmail,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        $clientsCreated++;
        return $clientId;
    }
    
    /**
     * Resolve product by SKU or name
     */
    private function resolveProduct(int $orgId, array $data): ?object
    {
        $sku = $data['product_sku'] ?? null;
        $name = $data['product_name'] ?? null;
        
        // Try by SKU first
        if ($sku) {
            $product = DB::table('inventory')
                ->where('org_id', $orgId)
                ->where('sku', $sku)
                ->first();
            
            if ($product) {
                return $product;
            }
        }
        
        // Try by name
        if ($name) {
            $product = DB::table('inventory')
                ->where('org_id', $orgId)
                ->where('name', $name)
                ->first();
            
            if ($product) {
                return $product;
            }
        }
        
        return null;
    }
    
    /**
     * Parse date from various formats
     */
    private function parseDate(?string $dateString): ?string
    {
        if (!$dateString || empty(trim($dateString))) {
            return null;
        }
        
        try {
            // Try common formats
            $formats = ['Y-m-d', 'm/d/Y', 'd/m/Y', 'Y/m/d', 'M d, Y', 'd-m-Y', 'm-d-Y'];
            
            foreach ($formats as $format) {
                $date = \DateTime::createFromFormat($format, trim($dateString));
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            }
            
            // Try strtotime as fallback
            $timestamp = strtotime($dateString);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        } catch (Exception $e) {
            // Ignore parse errors
        }
        
        return null;
    }
    
    /**
     * Validate payment terms
     */
    private function validateTerms(?string $terms): ?string
    {
        $validTerms = ['due_on_receipt', 'net_7', 'net_15', 'net_30', 'net_60', 'custom'];
        
        if (!$terms) {
            return null;
        }
        
        $normalized = strtolower(str_replace([' ', '-'], '_', trim($terms)));
        
        // Handle common aliases
        $aliases = [
            'due_on_receipt' => 'due_on_receipt',
            'immediate' => 'due_on_receipt',
            'net7' => 'net_7',
            'net_7' => 'net_7',
            'net15' => 'net_15',
            'net_15' => 'net_15',
            'net30' => 'net_30',
            'net_30' => 'net_30',
            'net60' => 'net_60',
            'net_60' => 'net_60',
        ];
        
        return $aliases[$normalized] ?? (in_array($normalized, $validTerms) ? $normalized : null);
    }
    
    /**
     * Calculate due date from payment terms
     */
    private function calculateDueDateFromTerms(string $invoiceDate, string $terms): ?string
    {
        $daysMap = [
            'due_on_receipt' => 0,
            'net_7' => 7,
            'net_15' => 15,
            'net_30' => 30,
            'net_60' => 60,
        ];
        
        if (!isset($daysMap[$terms])) {
            return null;
        }
        
        $date = new \DateTime($invoiceDate);
        $date->modify('+' . $daysMap[$terms] . ' days');
        return $date->format('Y-m-d');
    }
    
    /**
     * Generate a unique invoice number for the organization
     */
    private function generateInvoiceNumber(int $orgId): string
    {
        $prefix = 'INV';
        $year = date('Y');
        
        // Get the last invoice number for this org
        $lastInvoice = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('invoice_number', 'like', "{$prefix}-{$year}-%")
            ->orderBy('invoice_number', 'desc')
            ->first();
        
        if ($lastInvoice) {
            // Extract number and increment
            preg_match('/-(\d+)$/', $lastInvoice->invoice_number, $matches);
            $nextNum = isset($matches[1]) ? ((int)$matches[1] + 1) : 1;
        } else {
            // Count existing invoices to start after them
            $count = DB::table('invoices')
                ->where('org_id', $orgId)
                ->count();
            $nextNum = $count + 1;
        }
        
        return "{$prefix}-{$year}-" . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
    
    /**
     * Get sample CSV template for invoices
     */
    public function getInvoiceTemplate(): string
    {
        return "invoice_number,client_name,client_email,invoice_date,due_date,terms,product_sku,product_name,qty,unit_price,discount_percent,tax_rate,notes\n" .
               "INV-2026-0001,Acme Corp,acme@example.com,2026-01-15,2026-02-14,net_30,SKU-001,Product A,2,500.00,10,12,First invoice\n" .
               "INV-2026-0001,Acme Corp,acme@example.com,2026-01-15,2026-02-14,net_30,SKU-002,Product B,1,300.00,0,12,First invoice\n" .
               "INV-2026-0002,Beta Inc,beta@example.com,2026-01-16,2026-01-16,due_on_receipt,SKU-001,Product A,5,500.00,5,12,Second invoice";
    }
}
