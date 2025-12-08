<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoadOrgSettings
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
        $user = $request->user();
        if(!$user){ 
            return response()->json(['error'=>'unauthenticated'], 401); 
        }
        
        // Load organization data and settings
        $org = DB::table('orgs')->where('id', $user->org_id)->first();
        $orgSettings = DB::table('org_settings')->where('org_id', $user->org_id)->first();
        
        // Set attributes for downstream middleware and controllers
        $request->attributes->set('org_id', $user->org_id);
        $request->attributes->set('org', $org);
        $request->attributes->set('org_settings', $orgSettings);
        
        return $next($request);
    }
}
