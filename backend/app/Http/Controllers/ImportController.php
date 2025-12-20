<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CsvImportService;
use Exception;

class ImportController extends Controller
{
    protected CsvImportService $importService;
    
    public function __construct(CsvImportService $importService)
    {
        $this->importService = $importService;
    }
    
    /**
     * Import inventory from CSV
     * 
     * POST /api/import/inventory
     */
    public function importInventory(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:5120' // 5MB max
            ]);
            
            $orgId = Auth::user()->org_id;
            $file = $request->file('file');
            
            // Parse CSV
            $csvContent = file_get_contents($file->getRealPath());
            $records = $this->importService->parseCsv($csvContent);
            
            if (empty($records)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records found in CSV file'
                ], 400);
            }
            
            // Import records
            $result = $this->importService->importInventory($orgId, $records);
            
            return response()->json([
                'success' => true,
                'message' => "Import completed: {$result['imported']} items imported, {$result['skipped']} skipped",
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Import clients from CSV
     * 
     * POST /api/import/clients
     */
    public function importClients(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:5120' // 5MB max
            ]);
            
            $orgId = Auth::user()->org_id;
            $file = $request->file('file');
            
            // Parse CSV
            $csvContent = file_get_contents($file->getRealPath());
            $records = $this->importService->parseCsv($csvContent);
            
            if (empty($records)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records found in CSV file'
                ], 400);
            }
            
            // Import records
            $result = $this->importService->importClients($orgId, $records);
            
            return response()->json([
                'success' => true,
                'message' => "Import completed: {$result['imported']} clients imported, {$result['skipped']} skipped",
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get CSV template for inventory
     * 
     * GET /api/import/template/inventory
     */
    public function getInventoryTemplate()
    {
        $template = $this->importService->getInventoryTemplate();
        
        return response($template, 200)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="inventory_import_template.csv"');
    }
    
    /**
     * Get CSV template for clients
     * 
     * GET /api/import/template/clients
     */
    public function getClientsTemplate()
    {
        $template = $this->importService->getClientTemplate();
        
        return response($template, 200)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="clients_import_template.csv"');
    }
    
    /**
     * Preview CSV file contents before import
     * 
     * POST /api/import/preview
     */
    public function previewCsv(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:5120',
                'type' => 'required|in:inventory,clients'
            ]);
            
            $file = $request->file('file');
            $type = $request->input('type');
            
            // Parse CSV
            $csvContent = file_get_contents($file->getRealPath());
            $records = $this->importService->parseCsv($csvContent);
            
            if (empty($records)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records found in CSV file'
                ], 400);
            }
            
            // Get headers from first record
            $headers = array_keys($records[0]);
            
            // Limit preview to first 10 records
            $previewRecords = array_slice($records, 0, 10);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'headers' => $headers,
                    'records' => $previewRecords,
                    'total_count' => count($records),
                    'preview_count' => count($previewRecords)
                ]
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Preview failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get expected field mappings for import types
     * 
     * GET /api/import/fields/{type}
     */
    public function getFieldMappings(string $type)
    {
        $mappings = match ($type) {
            'inventory' => [
                'required' => [
                    'name' => [
                        'field' => 'name',
                        'label' => 'Product Name',
                        'description' => 'Name of the product/item',
                        'type' => 'string',
                        'aliases' => ['product_name', 'item_name', 'product', 'item', 'title']
                    ],
                ],
                'optional' => [
                    'sku' => [
                        'field' => 'sku',
                        'label' => 'SKU',
                        'description' => 'Stock Keeping Unit (unique identifier)',
                        'type' => 'string',
                        'aliases' => ['product_code', 'item_code', 'code', 'barcode']
                    ],
                    'category' => [
                        'field' => 'category',
                        'label' => 'Category',
                        'description' => 'Product category or group',
                        'type' => 'string',
                        'aliases' => ['product_category', 'group', 'type']
                    ],
                    'description' => [
                        'field' => 'description',
                        'label' => 'Description',
                        'description' => 'Product description',
                        'type' => 'text',
                        'aliases' => ['desc', 'details', 'notes']
                    ],
                    'unit_price' => [
                        'field' => 'unit_price',
                        'label' => 'Unit Price',
                        'description' => 'Selling price per unit',
                        'type' => 'number',
                        'aliases' => ['price', 'sell_price', 'selling_price', 'retail_price']
                    ],
                    'cost_price' => [
                        'field' => 'cost_price',
                        'label' => 'Cost Price',
                        'description' => 'Purchase/cost price per unit',
                        'type' => 'number',
                        'aliases' => ['cost', 'purchase_price', 'buying_price']
                    ],
                    'qty_on_hand' => [
                        'field' => 'qty_on_hand',
                        'label' => 'Quantity on Hand',
                        'description' => 'Current stock quantity',
                        'type' => 'integer',
                        'aliases' => ['quantity', 'stock', 'qty', 'stock_qty', 'in_stock']
                    ],
                    'reorder_point' => [
                        'field' => 'reorder_point',
                        'label' => 'Reorder Point',
                        'description' => 'Minimum stock level before reorder',
                        'type' => 'integer',
                        'aliases' => ['min_stock', 'reorder_level', 'min_qty', 'low_stock_threshold']
                    ],
                    'unit' => [
                        'field' => 'unit',
                        'label' => 'Unit of Measure',
                        'description' => 'Unit type (e.g., pcs, kg, box)',
                        'type' => 'string',
                        'aliases' => ['uom', 'unit_type', 'measurement']
                    ],
                ]
            ],
            'clients' => [
                'required' => [
                    'name' => [
                        'field' => 'name',
                        'label' => 'Client Name',
                        'description' => 'Full name of the client/company',
                        'type' => 'string',
                        'aliases' => ['client_name', 'company', 'company_name', 'customer', 'customer_name']
                    ],
                ],
                'optional' => [
                    'email' => [
                        'field' => 'email',
                        'label' => 'Email',
                        'description' => 'Contact email address',
                        'type' => 'email',
                        'aliases' => ['email_address', 'contact_email', 'e-mail']
                    ],
                    'phone' => [
                        'field' => 'phone',
                        'label' => 'Phone',
                        'description' => 'Contact phone number',
                        'type' => 'string',
                        'aliases' => ['phone_number', 'contact_phone', 'tel', 'telephone', 'mobile']
                    ],
                    'address' => [
                        'field' => 'address',
                        'label' => 'Address',
                        'description' => 'Street address',
                        'type' => 'text',
                        'aliases' => ['street', 'street_address', 'address_line_1']
                    ],
                    'city' => [
                        'field' => 'city',
                        'label' => 'City',
                        'description' => 'City or municipality',
                        'type' => 'string',
                        'aliases' => ['municipality', 'town']
                    ],
                    'state' => [
                        'field' => 'state',
                        'label' => 'State/Province',
                        'description' => 'State, province, or region',
                        'type' => 'string',
                        'aliases' => ['province', 'region']
                    ],
                    'country' => [
                        'field' => 'country',
                        'label' => 'Country',
                        'description' => 'Country name or code',
                        'type' => 'string',
                        'aliases' => ['nation']
                    ],
                    'zip' => [
                        'field' => 'zip',
                        'label' => 'ZIP/Postal Code',
                        'description' => 'Postal or ZIP code',
                        'type' => 'string',
                        'aliases' => ['postal_code', 'zipcode', 'postcode']
                    ],
                    'notes' => [
                        'field' => 'notes',
                        'label' => 'Notes',
                        'description' => 'Additional notes or comments',
                        'type' => 'text',
                        'aliases' => ['comments', 'remarks']
                    ],
                ]
            ],
            default => null
        };

        if (!$mappings) {
            return response()->json([
                'error' => 'Invalid import type'
            ], 400);
        }

        return response()->json([
            'type' => $type,
            'fields' => $mappings
        ]);
    }

    /**
     * Import with custom field mapping
     * 
     * POST /api/import/mapped/{type}
     */
    public function importWithMapping(Request $request, string $type)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:5120',
                'mapping' => 'required|array',
                'mapping.*' => 'nullable|string'
            ]);

            if (!in_array($type, ['inventory', 'clients'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid import type'
                ], 400);
            }

            $orgId = Auth::user()->org_id;
            $file = $request->file('file');
            $mapping = $request->input('mapping');

            // Parse CSV
            $csvContent = file_get_contents($file->getRealPath());
            $records = $this->importService->parseCsv($csvContent);

            if (empty($records)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records found in CSV file'
                ], 400);
            }

            // Apply custom field mapping
            $mappedRecords = array_map(function ($record) use ($mapping) {
                $mapped = [];
                foreach ($mapping as $targetField => $sourceColumn) {
                    if ($sourceColumn && isset($record[$sourceColumn])) {
                        $mapped[$targetField] = $record[$sourceColumn];
                    }
                }
                return $mapped;
            }, $records);

            // Filter out empty records
            $mappedRecords = array_filter($mappedRecords, fn($r) => !empty($r));

            if (empty($mappedRecords)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records after applying field mapping'
                ], 400);
            }

            // Import based on type
            $result = match ($type) {
                'inventory' => $this->importService->importInventory($orgId, $mappedRecords),
                'clients' => $this->importService->importClients($orgId, $mappedRecords),
            };

            return response()->json([
                'success' => true,
                'message' => "Import completed: {$result['imported']} items imported, {$result['skipped']} skipped",
                'data' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Auto-detect field mappings from CSV headers
     * 
     * POST /api/import/detect-mapping
     */
    public function detectMapping(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|mimes:csv,txt|max:5120',
                'type' => 'required|in:inventory,clients'
            ]);

            $file = $request->file('file');
            $type = $request->input('type');

            // Parse CSV to get headers
            $csvContent = file_get_contents($file->getRealPath());
            $records = $this->importService->parseCsv($csvContent);

            if (empty($records)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid records found in CSV file'
                ], 400);
            }

            $csvHeaders = array_keys($records[0]);

            // Get field definitions
            $fieldDefs = $this->getFieldDefinitions($type);
            
            // Auto-detect mappings
            $suggestedMapping = [];
            $unmappedHeaders = $csvHeaders;

            foreach ($fieldDefs as $field => $def) {
                $possibleNames = array_merge([$field], $def['aliases'] ?? []);
                
                foreach ($csvHeaders as $header) {
                    $normalizedHeader = strtolower(trim($header));
                    $normalizedHeader = str_replace([' ', '-', '_'], '_', $normalizedHeader);
                    
                    foreach ($possibleNames as $name) {
                        $normalizedName = strtolower(str_replace([' ', '-'], '_', $name));
                        if ($normalizedHeader === $normalizedName) {
                            $suggestedMapping[$field] = $header;
                            $unmappedHeaders = array_diff($unmappedHeaders, [$header]);
                            break 2;
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'csv_headers' => $csvHeaders,
                    'suggested_mapping' => $suggestedMapping,
                    'unmapped_headers' => array_values($unmappedHeaders),
                    'sample_data' => array_slice($records, 0, 3)
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Detection failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get field definitions for a type
     */
    private function getFieldDefinitions(string $type): array
    {
        $response = $this->getFieldMappings($type);
        $data = json_decode($response->getContent(), true);
        
        return array_merge(
            $data['fields']['required'] ?? [],
            $data['fields']['optional'] ?? []
        );
    }
}

