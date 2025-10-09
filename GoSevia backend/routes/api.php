<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
  AuthController,InventoryController,ClientsController,
  InvoicesController,ReportsController,SettingsController
};

Route::get('/health', fn()=>response()->json(['ok'=>true]));

Route::middleware(['auth:sanctum','load.org.settings','module.guards','pricing.guards','plan.gate'])->group(function () {
  Route::get('/auth/me',[AuthController::class,'me']);

  Route::get('/inventory',[InventoryController::class,'index']);
  Route::get('/clients',[ClientsController::class,'index']);

  Route::get('/invoices',[InvoicesController::class,'index']);
  Route::post('/invoices',[InvoicesController::class,'store']);
  Route::post('/invoices/{id}/finalize',[InvoicesController::class,'finalize']);

  Route::get('/reports/sales/summary',[ReportsController::class,'salesSummary']);
  Route::get('/reports/inventory/status',[ReportsController::class,'inventoryStatus']);
  Route::get('/reports/products/top',[ReportsController::class,'productsTop']);
  Route::get('/reports/customers/insights',[ReportsController::class,'customersInsights']);

  Route::get('/org/settings',[SettingsController::class,'get']);
  Route::put('/org/settings',[SettingsController::class,'put']);
});
