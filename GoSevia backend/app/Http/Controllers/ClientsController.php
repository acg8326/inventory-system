<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;

class ClientsController extends Controller {
  public function index(Request $r){
    $org=$r->attributes->get('org_id');
    $rows = DB::table('clients')->where('org_id',$org)->orderBy('name')->get();
    return response()->json($rows);
  }
}
