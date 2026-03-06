<?php

namespace App\Http\Controllers;

use App\Mail\TrialFunnelMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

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

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'org_name' => 'required|string|max:255|unique:orgs,name',
            'plan' => 'nullable|string|in:trial,basic,growth',
        ]);

        $selectedPlan = match ($request->plan) {
            'trial' => 'growth',
            null => 'basic',
            default => $request->plan,
        };

        DB::beginTransaction();

        try {
            $isTrial = $request->plan === 'trial' || $request->plan === null;
            $trialEndsAt = $isTrial ? now()->addDays(14) : null;
            $subscriptionStatus = $isTrial ? 'trial' : 'pending';

            // Create organization
            $orgId = DB::table('orgs')->insertGetId([
                'name' => $request->org_name,
                'plan' => $selectedPlan,
                'subscription_status' => $subscriptionStatus,
                'trial_ends_at' => $trialEndsAt,
                'paid_until' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'org_id' => $orgId,
                'role' => 'admin', // First user is always admin
            ]);

            // Create default org settings
            $isGrowth = $selectedPlan === 'growth';
            DB::table('org_settings')->insert([
                'org_id' => $orgId,
                'business_type' => $request->business_type ?? 'mixed',
                'invoices_enabled' => true,
                'customer_reports_enabled' => true,
                'invoice_customization_enabled' => $isGrowth,
                'default_pricing_mode' => 'flex',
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

            $token = $user->createToken('auth-token')->plainTextToken;

            DB::commit();

            if ($isTrial) {
                try {
                    $orgData = [
                        'id' => $orgId,
                        'name' => $request->org_name,
                        'admin_name' => $user->name,
                        'admin_email' => $user->email,
                        'plan' => $selectedPlan,
                        'subscription_status' => $subscriptionStatus,
                        'trial_ends_at' => $trialEndsAt?->toDateString(),
                    ];

                    Mail::to($user->email)->send(new TrialFunnelMail($orgData, 'welcome'));

                    DB::table('trial_funnel_emails')->insert([
                        'org_id' => $orgId,
                        'email_key' => 'welcome',
                        'sent_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('Failed to send trial welcome email', [
                        'org_id' => $orgId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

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
                ],
                'subscription' => [
                    'status' => $subscriptionStatus,
                    'trial_ends_at' => $trialEndsAt?->toDateString(),
                    'days_remaining' => $isTrial ? 14 : 0,
                    'is_trial' => $isTrial,
                    'is_pending' => ! $isTrial,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('Registration failed', ['error' => $e->getMessage()]);

            return response()->json([
                'error' => 'Registration failed',
                'message' => 'Could not create your account. Please try again.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ]);
    }

    public function user(Request $request)
    {
        return response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'org_id' => $request->user()->org_id,
                'role' => $request->user()->role ?? 'admin',
            ],
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with that email address.',
            ], 404);
        }

        DB::table('password_resets')->where('email', $request->email)->delete();

        $token = Str::random(64);

        $expiresAt = Carbon::now()->addMinutes(60);
        DB::table('password_resets')->insert([
            'email' => $request->email,
            'token' => Hash::make($token),
            'created_at' => Carbon::now(),
            'expires_at' => $expiresAt,
        ]);

        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $resetUrl = $frontendUrl.'/reset-password?token='.$token.'&email='.urlencode($request->email);

        \App\Events\PasswordResetRequested::dispatch(
            $request->email,
            $resetUrl,
            $user->name,
            60
        );

        return response()->json([
            'success' => true,
            'message' => 'We have sent a password reset link to your email.',
        ]);
    }

    public function validateResetToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
        ]);

        $passwordReset = DB::table('password_resets')
            ->where('email', $request->email)
            ->first();

        if (! $passwordReset) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link. Please request a new one.',
            ], 400);
        }

        if (! Hash::check($request->token, $passwordReset->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link. Please request a new one.',
            ], 400);
        }

        $expired = false;
        if (! empty($passwordReset->expires_at)) {
            $expired = Carbon::parse($passwordReset->expires_at)->isPast();
        } else {
            $expired = Carbon::parse($passwordReset->created_at)->addMinutes(60)->isPast();
        }

        if ($expired) {
            DB::table('password_resets')->where('email', $request->email)->delete();

            return response()->json([
                'success' => false,
                'message' => 'Password reset link has expired. Please request a new one.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token is valid.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
            'token' => 'required|string',
        ]);

        $passwordReset = DB::table('password_resets')
            ->where('email', $request->email)
            ->first();

        if (! $passwordReset) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link.',
            ], 400);
        }

        if (! Hash::check($request->token, $passwordReset->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset link.',
            ], 400);
        }

        $expired = false;
        if (! empty($passwordReset->expires_at)) {
            $expired = Carbon::parse($passwordReset->expires_at)->isPast();
        } else {
            $expired = Carbon::parse($passwordReset->created_at)->addMinutes(60)->isPast();
        }

        if ($expired) {
            DB::table('password_resets')->where('email', $request->email)->delete();

            return response()->json([
                'success' => false,
                'message' => 'Password reset link has expired. Please request a new one.',
            ], 400);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        $user->update([
            'password' => $request->password,
        ]);

        DB::table('password_resets')->where('email', $request->email)->delete();

        $user->tokens()->delete();

        \Log::info('Password reset successful', ['email' => $request->email]);

        return response()->json([
            'success' => true,
            'message' => 'Password has been reset successfully. You can now log in with your new password.',
        ]);
    }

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
            ],
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect',
            ], 400);
        }

        $user->update([
            'password' => $request->password,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully',
        ]);
    }

    public function dashboardStats(Request $request)
    {
        $orgId = $request->attributes->get('org_id');

        // Calculate out of stock count (items with zero quantity)
        $outOfStock = DB::table('inventory')
            ->where('org_id', $orgId)
            ->where('qty_on_hand', '<=', 0)
            ->count();

        // Calculate low stock count (items at or below reorder level, excluding out of stock)
        $lowStock = DB::table('inventory')
            ->where('org_id', $orgId)
            ->where('qty_on_hand', '>', 0)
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
        // Use date range instead of whereMonth/whereYear for index friendliness
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->copy()->endOfMonth()->toDateString();

        $monthlyRevenue = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('grand_total');

        return response()->json([
            'success' => true,
            'data' => [
                'totalClients' => $totalClients,
                'overdueInvoices' => $overdueInvoices,
                'monthlyRevenue' => round((float) $monthlyRevenue, 2),
                'lowStock' => $lowStock,
                'outOfStock' => $outOfStock,
            ],
        ]);
    }

    /**
     * Dashboard summary – single endpoint replaces 5 separate calls.
     *
     * Returns stats (counts), inventory items needing attention (OOS + low stock),
     * invoices needing action (overdue → unpaid finals → recent drafts), and top client.
     */
    public function dashboardSummary(Request $request)
    {
        $orgId = $request->attributes->get('org_id');
        $today = now()->toDateString();

        // ── Inventory: single query → counts + attention list ────
        // Fetches ALL OOS + low-stock rows (typically < 50 for any SMB).
        // We derive both counts and the top-10 list from this one result set.
        $allAttentionItems = DB::table('inventory')
            ->where('org_id', $orgId)
            ->where(function ($q) {
                $q->where('qty_on_hand', '<=', 0)
                    ->orWhere(function ($q2) {
                        $q2->where('qty_on_hand', '>', 0)
                            ->whereColumn('qty_on_hand', '<=', 'reorder_level');
                    });
            })
            ->orderBy('qty_on_hand', 'asc')
            ->orderBy('name', 'asc')
            ->select('id', 'name', 'category', 'qty_on_hand', 'reorder_level', 'unit', 'catalog_price')
            ->get();

        $outOfStock = $allAttentionItems->where('qty_on_hand', '<=', 0)->count();
        $lowStock = $allAttentionItems->count() - $outOfStock;

        $attentionInventory = $allAttentionItems->take(10)->map(function ($item) {
            $item->status = $item->qty_on_hand <= 0 ? 'out_of_stock' : 'low_stock';

            return $item;
        })->values();

        // ── Invoice stats ────────────────────────────────────────
        $overdueInvoices = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->whereNotNull('due_date')
            ->where('due_date', '<', $today)
            ->count();

        // Monthly revenue — use date range instead of whereMonth/whereYear
        // so the (org_id, status, paid_at) index can be used.
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->copy()->endOfMonth()->toDateString();

        $monthlyRevenue = (float) DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('grand_total');

        // ── Counts that use simple index lookups ─────────────────
        $totalClients = DB::table('clients')
            ->where('org_id', $orgId)
            ->count();

        // ── Top client (by revenue, last 365 days) ──────────────
        $topClient = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->where('invoices.org_id', $orgId)
            ->where('invoices.status', 'paid')
            ->where('invoices.paid_at', '>=', now()->subYear()->toDateString())
            ->groupBy('clients.id', 'clients.name')
            ->orderByRaw('SUM(invoices.grand_total) DESC')
            ->select('clients.name', DB::raw('SUM(invoices.grand_total) as total_revenue'))
            ->first();

        // ── Invoices needing action (single UNION query) ─────────
        // Priority: overdue (sort_key=0) → unpaid finals (1) → drafts (2)
        $actionInvoices = DB::query()
            ->fromSub(function ($query) use ($orgId, $today) {
                // Overdue finals
                $query->from('invoices')
                    ->leftJoin('clients', 'invoices.client_id', '=', 'clients.id')
                    ->where('invoices.org_id', $orgId)
                    ->where('invoices.status', 'final')
                    ->whereNotNull('invoices.due_date')
                    ->where('invoices.due_date', '<', $today)
                    ->select(
                        'invoices.id', 'invoices.client_id', 'clients.name as client_name',
                        'invoices.status', 'invoices.grand_total',
                        'invoices.invoice_date', 'invoices.due_date', 'invoices.created_at',
                        DB::raw("'overdue' as effective_status"),
                        DB::raw('0 as sort_key'),
                        DB::raw('invoices.due_date as sort_date')
                    )
                    // Unpaid finals (not overdue)
                    ->unionAll(
                        DB::table('invoices')
                            ->leftJoin('clients', 'invoices.client_id', '=', 'clients.id')
                            ->where('invoices.org_id', $orgId)
                            ->where('invoices.status', 'final')
                            ->where(function ($q) use ($today) {
                                $q->whereNull('invoices.due_date')
                                    ->orWhere('invoices.due_date', '>=', $today);
                            })
                            ->select(
                                'invoices.id', 'invoices.client_id', 'clients.name as client_name',
                                'invoices.status', 'invoices.grand_total',
                                'invoices.invoice_date', 'invoices.due_date', 'invoices.created_at',
                                DB::raw("'final' as effective_status"),
                                DB::raw('1 as sort_key'),
                                DB::raw('COALESCE(invoices.due_date, invoices.created_at) as sort_date')
                            )
                    )
                    // Recent drafts
                    ->unionAll(
                        DB::table('invoices')
                            ->leftJoin('clients', 'invoices.client_id', '=', 'clients.id')
                            ->where('invoices.org_id', $orgId)
                            ->where('invoices.status', 'draft')
                            ->select(
                                'invoices.id', 'invoices.client_id', 'clients.name as client_name',
                                'invoices.status', 'invoices.grand_total',
                                'invoices.invoice_date', 'invoices.due_date', 'invoices.created_at',
                                DB::raw("'draft' as effective_status"),
                                DB::raw('2 as sort_key'),
                                DB::raw('invoices.created_at as sort_date')
                            )
                    );
            }, 'action_invoices')
            ->orderBy('sort_key', 'asc')
            ->orderBy('sort_date', 'asc')
            ->limit(10)
            ->select('id', 'client_id', 'client_name', 'status', 'grand_total',
                'invoice_date', 'due_date', 'created_at', 'effective_status')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'lowStock' => $lowStock,
                    'outOfStock' => $outOfStock,
                    'overdueInvoices' => $overdueInvoices,
                    'totalClients' => $totalClients,
                    'monthlyRevenue' => round($monthlyRevenue, 2),
                    'topClient' => $topClient ? $topClient->name : null,
                ],
                'attentionInventory' => $attentionInventory,
                'actionInvoices' => $actionInvoices,
            ],
        ]);
    }

    public function checkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email|max:255',
        ]);

        $exists = DB::table('users')
            ->where('email', $request->email)
            ->exists();

        return response()->json([
            'success' => true,
            'available' => ! $exists,
            'message' => $exists
                ? 'This email address is already registered'
                : 'Email address is available',
        ]);
    }

    public function checkOrgName(Request $request)
    {
        $request->validate([
            'org_name' => 'required|string|max:255',
        ]);

        $exists = DB::table('orgs')
            ->where('name', $request->org_name)
            ->exists();

        return response()->json([
            'success' => true,
            'available' => ! $exists,
            'message' => $exists
                ? 'Organization name is already taken'
                : 'Organization name is available',
        ]);
    }
}
