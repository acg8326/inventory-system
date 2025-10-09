<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;

class ReportsController extends Controller {
  public function salesSummary(Request $r){
    $org=$r->attributes->get('org_id');
    $rows = DB::table('invoices')->selectRaw('DATE(created_at) d, SUM(grand_total) total')
      ->where('org_id',$org)->groupBy('d')->orderBy('d')->get();
    return response()->json($rows);
  }
  public function inventoryStatus(Request $r){
    $org=$r->attributes->get('org_id');
    $rows = DB::table('inventory')->select('id','name','qty_on_hand','reorder_level')
      ->where('org_id',$org)->orderBy('name')->get();
    return response()->json($rows);
  }
  public function productsTop(){ return response()->json([]); }
  public function customersInsights(){ return response()->json([]); }
}
