<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PricingGuards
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
        $s = $request->attributes->get('org_settings');
        
        if(!$s) return $next($request);
        
        if(($s->invoice_customization_enabled ?? true) === false) {
            if(($request->input('attempt_price_edit') ?? false)) {
                return response()->json(['error'=>'pricing_locked'], 403);
            }
        }
        
        return $next($request);
    }
}
