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
}
