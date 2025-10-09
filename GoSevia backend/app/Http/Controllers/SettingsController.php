<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;

class SettingsController extends Controller {
  public function get(Request $r){
    $org=$r->attributes->get('org_id');
    $s=DB::table('org_settings')->where('org_id',$org)->first();
    return response()->json($s);
  }
  public function put(Request $r){
    $org=$r->attributes->get('org_id');
    $data=$r->validate([
      'business_type'=>'in:service,product,mixed',
      'invoices_enabled'=>'boolean',
      'customer_reports_enabled'=>'boolean',
      'invoice_customization_enabled'=>'boolean',
      'default_pricing_mode'=>'in:fixed,flex'
    ]);
    DB::table('org_settings')->updateOrInsert(['org_id'=>$org], array_merge($data,[
      'updated_at'=>now(),'created_at'=>now()
    ]));
    return response()->json(['ok'=>true]);
  }
}
