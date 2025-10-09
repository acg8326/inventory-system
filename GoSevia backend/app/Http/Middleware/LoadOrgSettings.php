<?php
namespace App\Http\Middleware;
use Closure; use Illuminate\Http\Request; use Illuminate\Support\Facades\DB;

class LoadOrgSettings {
  public function handle(Request $request, Closure $next){
    $user = $request->user();
    if(!$user){ return response()->json(['error'=>'unauthenticated'], 401); }
    $request->attributes->set('org_id', $user->org_id);
    $s = DB::table('org_settings')->where('org_id',$user->org_id)->first();
    $request->attributes->set('org_settings',$s);
    return $next($request);
  }
}
