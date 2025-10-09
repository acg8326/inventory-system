<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;

class InventoryController extends Controller {
  public function index(Request $r){
    $org = $r->attributes->get('org_id');
    $items = DB::table('inventory')->where('org_id',$org)->orderBy('name')->get();
    return response()->json($items);
  }
}
