<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Mail\PasswordResetMail;
use Carbon\Carbon;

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
            'plan' => 'nullable|string|in:trial,basic,growth',
        ]);

        // Trial maps to growth features; default to trial if not specified
        $selectedPlan = $request->plan ?? 'trial';
        $effectivePlan = $selectedPlan === 'trial' ? 'growth' : $selectedPlan;
        $isTrial = $selectedPlan === 'trial';

        // Use database transaction to ensure data consistency
        DB::beginTransaction();
        
        try {
            // Step 1: Create the organization
            // Trial: 14-day free trial with growth features
            // Paid: pending status, awaiting payment checkout
            $trialEndsAt = $isTrial ? now()->addDays(14) : null;
            $orgId = DB::table('orgs')->insertGetId([
                'name' => $request->org_name,
                'plan' => $effectivePlan,
                'subscription_status' => $isTrial ? 'trial' : 'pending',
                'trial_ends_at' => $trialEndsAt,
                'paid_until' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Step 2: Create the user with org_id
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'org_id' => $orgId,
                'role' => 'admin', // First user is always admin
            ]);

            // Step 3: Create default organization settings with plan-specific features
            // Trial users get full growth features for 14 days
            $isGrowth = $effectivePlan === 'growth';
            DB::table('org_settings')->insert([
                'org_id' => $orgId,
                'business_type' => $request->business_type ?? 'mixed',
                'invoices_enabled' => true,
                'customer_reports_enabled' => true,
                'invoice_customization_enabled' => $isGrowth,
                'default_pricing_mode' => 'flex',
                // Plan-gated features (synced with config/plans.php)
                'editable_invoice_templates' => $isGrowth,
                'active_invoice_template' => 'default',
                'bulk_import_enabled' => $isGrowth,
                'csv_export_enabled' => $isGrowth,
                'low_stock_alerts_enabled' => true,
                'invoice_status_alerts_enabled' => true,
                'due_date_reminders_enabled' => $isGrowth,
                'enhanced_reports_enabled' => $isGrowth,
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
                    'plan' => $effectivePlan,
                ],
                'subscription' => [
                    'status' => $isTrial ? 'trial' : 'pending',
                    'trial_ends_at' => $trialEndsAt?->toDateString(),
                    'days_remaining' => $isTrial ? 14 : 0,
                    'is_trial' => $isTrial,
                    'selected_plan' => $selectedPlan,
                    'requires_payment' => !$isTrial,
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

    // Forgot password - sends reset email
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Check if user exists
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            // Return success even if user doesn't exist (security best practice)
            // This prevents email enumeration attacks
            return response()->json([
                'success' => true,
                'message' => 'If an account with that email exists, we have sent a password reset link.'
            ]);
        }

        // Delete any existing password reset tokens for this email
        DB::table('password_resets')->where('email', $request->email)->delete();

        // Generate a new token
        $token = Str::random(64);

        // Store the token in password_resets table
        DB::table('password_resets')->insert([
            'email' => $request->email,
            'token' => Hash::make($token),
            'created_at' => Carbon::now()
        ]);

        // Build the reset URL (frontend URL)
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $resetUrl = $frontendUrl . '/reset-password?token=' . $token . '&email=' . urlencode($request->email);

        // Send the reset email
        try {
            Mail::to($request->email)->send(new PasswordResetMail(
                $resetUrl,
                $user->name,
                60 // Token expires in 60 minutes
            ));

            \Log::info('Password reset email sent', ['email' => $request->email]);
        } catch (\Exception $e) {
            \Log::error('Failed to send password reset email', [
                'email' => $request->email,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send reset email. Please try again later.'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'If an account with that email exists, we have sent a password reset link.'
        ]);
    }

    // Reset password - validates token and updates password
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
            'token' => 'required|string',
        ]);

        // Find the password reset record
        $passwordReset = DB::table('password_resets')
            ->where('email', $request->email)
            ->first();

        if (!$passwordReset) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link.'
            ], 400);
        }

        // Check if token matches
        if (!Hash::check($request->token, $passwordReset->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link.'
            ], 400);
        }

        // Check if token is expired (60 minutes)
        $tokenCreatedAt = Carbon::parse($passwordReset->created_at);
        if ($tokenCreatedAt->addMinutes(60)->isPast()) {
            // Delete expired token
            DB::table('password_resets')->where('email', $request->email)->delete();
            
            return response()->json([
                'success' => false,
                'message' => 'Password reset link has expired. Please request a new one.'
            ], 400);
        }

        // Find the user
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }

        // Update the password
        $user->update([
            'password' => $request->password,
        ]);

        // Delete the used token
        DB::table('password_resets')->where('email', $request->email)->delete();

        // Revoke all existing tokens for security
        $user->tokens()->delete();

        \Log::info('Password reset successful', ['email' => $request->email]);

        return response()->json([
            'success' => true,
            'message' => 'Password has been reset successfully. You can now log in with your new password.'
        ]);
    }

    // Update user profile (name only - email changes require admin/support)
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = $request->user();
        $user->update([
            'name' => $request->name,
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
            'password' => $request->password,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }

    // Dashboard stats
    public function dashboardStats(Request $request)
    {
        $orgId = $request->attributes->get('org_id');
        
        // Calculate low stock count (items at or below reorder level, including out of stock)
        $lowStock = DB::table('inventory')
            ->where('org_id', $orgId)
            ->whereColumn('qty_on_hand', '<=', 'reorder_level')
            ->count();
        
        // Calculate overdue invoices (finalized invoices past due date)
        $overdueInvoices = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->count();
        
        // Calculate total clients
        $totalClients = DB::table('clients')
            ->where('org_id', $orgId)
            ->count();
        
        // Calculate monthly revenue (from finalized invoices this month)
        $monthlyRevenue = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('grand_total');
        
        return response()->json([
            'success' => true,
            'data' => [
                'totalClients' => $totalClients,
                'overdueInvoices' => $overdueInvoices,
                'monthlyRevenue' => round((float) $monthlyRevenue, 2),
                'lowStock' => $lowStock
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
