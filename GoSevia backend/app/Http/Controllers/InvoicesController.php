<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;
use App\Services\InvoiceCalcService;

class InvoicesController extends Controller {

  public function index(Request $r){
    $org=$r->attributes->get('org_id');
    $list = DB::table('invoices')->where('org_id',$org)->orderByDesc('id')->limit(25)->get();
    return response()->json($list);
  }

  public function store(Request $r, InvoiceCalcService $calc){
    $data = $r->validate([
      'client_id'=>'required|integer',
      'lines'=>'required|array|min:1',
      'lines.*.product_id'=>'required|integer',
      'lines.*.qty'=>'required|integer|min:1',
      'lines.*.catalog_price'=>'required|numeric|min:0',
      'lines.*.final_price'=>'required|numeric|min:0',
      'lines.*.line_discount_type'=>'in:amount,percent',
      'lines.*.line_discount_value'=>'numeric|min:0',
      'lines.*.tax_rate'=>'numeric|min:0',
      'invoice_discount.type'=>'in:amount,percent',
      'invoice_discount.value'=>'numeric|min:0',
    ]);

    $s = $r->attributes->get('org_settings');
    $totals = $calc->compute($data['lines'],[
      'mode'=>$s->default_pricing_mode ?? 'flex',
      'invoice_discount'=>$data['invoice_discount'] ?? ['type'=>'amount','value'=>0],
    ]);

    $org=$r->attributes->get('org_id');
    $id = DB::table('invoices')->insertGetId([
      'org_id'=>$org,'client_id'=>$data['client_id'],'status'=>'draft',
      'subtotal'=>$totals['subtotal'],'discount_total'=>$totals['discount_total'],
      'tax_total'=>$totals['tax_total'],'grand_total'=>$totals['grand_total'],
      'has_manual_pricing'=>$totals['has_manual_pricing'],
      'created_at'=>now(),'updated_at'=>now()
    ]);
    return response()->json(['id'=>$id,'totals'=>$totals],201);
  }

  public function finalize($id){
    DB::table('invoices')->where('id',$id)->update(['status'=>'final','updated_at'=>now()]);
    return response()->json(['id'=>$id,'status'=>'final']);
  }
}
