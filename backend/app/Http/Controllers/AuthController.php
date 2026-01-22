<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    // Login and get Sanctum token
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Create Sanctum token
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'org_id' => $user->org_id,
                'role' => $user->role ?? 'admin',
            ],
        ]);
    }

    // Register new user with organization
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'org_name' => 'required|string|max:255|unique:orgs,name',
            'plan' => 'nullable|string|in:basic,growth',
        ]);

        // Default to basic plan if not specified
        $selectedPlan = $request->plan ?? 'basic';

        // Use database transaction to ensure data consistency
        DB::beginTransaction();
        
        try {
            // Step 1: Create the organization
            $orgId = DB::table('orgs')->insertGetId([
                'name' => $request->org_name,
                'plan' => $selectedPlan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Step 2: Create the user with org_id
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'org_id' => $orgId,
                'role' => 'admin', // First user is always admin
            ]);

            // Step 3: Create default organization settings
            DB::table('org_settings')->insert([
                'org_id' => $orgId,
                'business_type' => $request->business_type ?? 'mixed',
                'invoices_enabled' => true,
                'customer_reports_enabled' => true,
                'invoice_customization_enabled' => $selectedPlan === 'growth',
                'default_pricing_mode' => 'flex',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Step 4: Create Sanctum token
            $token = $user->createToken('auth-token')->plainTextToken;

            // Commit the transaction
            DB::commit();

            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'org_id' => $user->org_id,
                    'role' => $user->role,
                ],
                'organization' => [
                    'id' => $orgId,
                    'name' => $request->org_name,
                    'plan' => $selectedPlan,
                ]
            ], 201);

        } catch (\Exception $e) {
            // Rollback the transaction if anything fails
            DB::rollback();
            
            return response()->json([
                'error' => 'Registration failed',
                'message' => 'Could not create user and organization',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    // Logout (revoke token)
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful'
        ]);
    }

    // Get authenticated user
    public function user(Request $request)
    {
        return response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'org_id' => $request->user()->org_id,
                'role' => $request->user()->role ?? 'admin',
            ]
        ]);
    }

    // Forgot password (for now, just return success - in production you'd send email)
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        // In production, you would:
        // 1. Generate a password reset token
        // 2. Store it in password_resets table
        // 3. Send email with reset link
        
        // For now, just return success
        return response()->json([
            'success' => true,
            'message' => 'Password reset email sent successfully'
        ]);
    }

    // Reset password (for now, just return success - in production you'd validate token)
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|string|min:8|confirmed',
            'token' => 'required|string',
        ]);

        // In production, you would:
        // 1. Validate the reset token
        // 2. Check if it's not expired
        // 3. Update the user's password
        // 4. Delete the reset token
        
        // For now, just return success
        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully'
        ]);
    }

    // Update user profile
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $request->user()->id,
        ]);

        $user = $request->user();
        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'org_id' => $user->org_id,
            ]
        ]);
    }

    // Change password
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect'
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }

    // Dashboard stats
    public function dashboardStats(Request $request)
    {
        // For now, return basic stats (will expand as we implement more features)
        return response()->json([
            'success' => true,
            'data' => [
                'totalClients' => 0, // Will be updated when clients are implemented
                'overdueInvoices' => 0, // Will be updated when invoices are implemented
                'monthlyRevenue' => 0.00, // Will be updated when invoices are implemented
                'lowStock' => 0 // Will be updated when inventory is implemented
            ]
        ]);
    }

    // Check organization name availability
    public function checkOrgName(Request $request)
    {
        $request->validate([
            'org_name' => 'required|string|max:255'
        ]);

        $exists = DB::table('orgs')
            ->where('name', $request->org_name)
            ->exists();

        return response()->json([
            'success' => true,
            'available' => !$exists,
            'message' => $exists 
                ? 'Organization name is already taken' 
                : 'Organization name is available'
        ]);
    }
}
