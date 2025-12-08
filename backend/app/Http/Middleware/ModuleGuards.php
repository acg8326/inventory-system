<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ModuleGuards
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
        $p = $request->path();
        
        if (str_starts_with($p, 'api/invoices') && !$s->invoices_enabled) {
            return response()->json(['error'=>'module_disabled','module'=>'invoices'], 403);
        }
        
        if (str_starts_with($p, 'api/reports/customers') && !$s->customer_reports_enabled) {
            return response()->json(['error'=>'module_disabled','module'=>'customer_reports'], 403);
        }
        
        return $next($request);
    }
}
