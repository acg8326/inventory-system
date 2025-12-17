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
        return [
            'name' => $record['name'] ?? $record['item_name'] ?? $record['product_name'] ?? null,
            'sku' => $record['sku'] ?? $record['item_code'] ?? $record['code'] ?? null,
            'category' => $record['category'] ?? $record['type'] ?? null,
            'unit' => $record['unit'] ?? $record['uom'] ?? null,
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
    
    /**
     * Get sample CSV template for inventory
     */
    public function getInventoryTemplate(): string
    {
        return "name,sku,category,unit,catalog_price,qty_on_hand,reorder_level\n" .
               "Sample Product,SKU001,General,pcs,100.00,50,10\n" .
               "Another Item,SKU002,Electronics,unit,250.00,25,5";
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
}
