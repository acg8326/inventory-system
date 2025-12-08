<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanGate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $orgId = $request->attributes->get('org_id');
        $org = DB::table('orgs')->where('id', $orgId)->first();
        
        if(($request->input('attempt_price_edit') ?? false) && ($org->plan !== 'business')) {
            return response()->json(['error'=>'pricing_locked'], 403);
        }
        
        return $next($request);
    }
}
