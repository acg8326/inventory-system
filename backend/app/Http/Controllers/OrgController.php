<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;

class OrgController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $orgId = $request->attributes->get('org_id');
        
        $org = DB::table('orgs')->where('id', $orgId)->first();
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'Organization not found'
            ], 404);
        }
        
        // Build a proper logo URL from logo_path
        $orgData = (array) $org;
        if (!empty($org->logo_path)) {
            $orgData['logo_url'] = url('storage/' . $org->logo_path);
        }
        
        return response()->json([
            'success' => true,
            'data' => $orgData
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $org = DB::table('orgs')->where('id', $id)->first();
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'Organization not found'
            ], 404);
        }
        
        $orgData = (array) $org;
        if (!empty($org->logo_path)) {
            $orgData['logo_url'] = url('storage/' . $org->logo_path);
        }
        
        return response()->json([
            'success' => true,
            'data' => $orgData
        ]);
    }

    /**
     * Update the current user's organization (with logo upload support)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateCurrent(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'tin' => 'nullable|string|max:50',
            'website' => 'nullable|url|max:255',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,gif,svg|max:2048',
        ]);
        
        $updateData = [
            'name' => $request->input('name'),
            'address' => $request->input('address'),
            'phone' => $request->input('phone'),
            'email' => $request->input('email'),
            'tin' => $request->input('tin'),
            'website' => $request->input('website'),
            'updated_at' => now(),
        ];
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            
            // Get current logo to delete
            $currentOrg = DB::table('orgs')->where('id', $orgId)->first();
            if ($currentOrg && $currentOrg->logo_path) {
                Storage::disk('public')->delete($currentOrg->logo_path);
            }
            
            // Store new logo
            $path = $logo->store('logos/' . $orgId, 'public');
            $updateData['logo_path'] = $path;
            $updateData['logo_url'] = null; // We generate URLs dynamically now
        } elseif ($request->input('remove_logo') === 'true') {
            // Remove existing logo
            $currentOrg = DB::table('orgs')->where('id', $orgId)->first();
            if ($currentOrg && $currentOrg->logo_path) {
                Storage::disk('public')->delete($currentOrg->logo_path);
            }
            $updateData['logo_path'] = null;
            $updateData['logo_url'] = null;
        }
        
        DB::table('orgs')->where('id', $orgId)->update($updateData);
        
        // Fetch updated org
        $updatedOrg = DB::table('orgs')->where('id', $orgId)->first();
        
        return response()->json([
            'success' => true,
            'message' => 'Organization updated successfully',
            'data' => [
                'name' => $updatedOrg->name,
                'address' => $updatedOrg->address,
                'phone' => $updatedOrg->phone,
                'email' => $updatedOrg->email,
                'tin' => $updatedOrg->tin,
                'website' => $updatedOrg->website,
                'logo_url' => $updatedOrg->logo_path ? url('storage/' . $updatedOrg->logo_path) : null,
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
