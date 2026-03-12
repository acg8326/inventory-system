<?php

namespace App\Http\Controllers;

use App\Mail\StaffInvitationMail;
use App\Models\User;
use App\Models\Org;
use App\Services\PlanService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * User Management Controller
 * 
 * Handles CRUD operations for organization users.
 * User management features are available on Growth tier.
 * 
 * @package App\Http\Controllers
 */
class UserController extends Controller
{
    protected PlanService $planService;

    public function __construct(PlanService $planService)
    {
        $this->planService = $planService;
    }

    /**
     * List all users in the organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $users = User::where('org_id', $orgId)
            ->select('id', 'name', 'email', 'role', 'status', 'invitation_sent_at', 'invitation_accepted_at', 'created_at', 'updated_at')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'role_label' => $this->getRoleLabel($user->role),
                    'status' => $user->status ?? 'active',
                    'invitation_sent_at' => $user->invitation_sent_at,
                    'invitation_accepted_at' => $user->invitation_accepted_at,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ];
            });

        $org = Org::find($orgId);
        $userLimit = $this->planService->getUserLimit($org->plan ?? 'basic');
        $currentCount = $users->count();

        return response()->json([
            'users' => $users,
            'meta' => [
                'total' => $currentCount,
                'limit' => $userLimit,
                'remaining' => max(0, $userLimit - $currentCount),
                'can_add_more' => $currentCount < $userLimit,
            ]
        ]);
    }

    /**
     * Create a new user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $org = Org::find($orgId);

        // Check user limit
        $userLimit = $this->planService->getUserLimit($org->plan ?? 'basic');
        $currentCount = User::where('org_id', $orgId)->count();

        if ($currentCount >= $userLimit) {
            return response()->json([
                'error' => 'User limit reached',
                'message' => "Your plan allows a maximum of {$userLimit} user(s). Please upgrade to add more users.",
                'upgrade_required' => true,
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->where(function ($query) use ($orgId) {
                    return $query->where('org_id', $orgId);
                }),
            ],
            'role' => 'required|in:admin,staff',
        ]);

        // Generate invitation token
        $invitationToken = Str::random(64);

        $user = User::create([
            'org_id' => $orgId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make(Str::random(32)),
            'role' => $validated['role'],
            'invitation_token' => Hash::make($invitationToken),
            'invitation_sent_at' => now(),
            'invited_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        // Send invitation email
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $activationLink = $frontendUrl . '/setup-password?token=' . $invitationToken . '&email=' . urlencode($user->email);

        try {
            Mail::to($user->email)->send(new StaffInvitationMail(
                $user->name,
                $org->name,
                $activationLink
            ));
        } catch (\Exception $e) {
            Log::error('Failed to send staff invitation email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'User created and invitation email sent',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $this->getRoleLabel($user->role),
                'status' => $user->status,
                'invitation_sent_at' => $user->invitation_sent_at,
                'created_at' => $user->created_at,
            ],
        ], 201);
    }

    /**
     * Get a specific user
     *
     * @param Request $request
     * @param int $id User ID
     * @return JsonResponse
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $user = User::where('org_id', $orgId)
            ->where('id', $id)
            ->first();

        if (!$user) {
            return response()->json([
                'error' => 'User not found',
            ], 404);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $this->getRoleLabel($user->role),
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ]);
    }

    /**
     * Update a user
     *
     * @param Request $request
     * @param int $id User ID
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $currentUser = $request->user();
        
        $user = User::where('org_id', $orgId)
            ->where('id', $id)
            ->first();

        if (!$user) {
            return response()->json([
                'error' => 'User not found',
            ], 404);
        }

        // Prevent users from demoting themselves if they're the only admin/owner
        if ($user->id === $currentUser->id && $request->has('role')) {
            $adminCount = User::where('org_id', $orgId)
                ->whereIn('role', ['owner', 'admin'])
                ->count();
            
            if ($adminCount <= 1 && !in_array($request->role, ['owner', 'admin'])) {
                return response()->json([
                    'error' => 'Cannot demote yourself',
                    'message' => 'You are the only admin/owner. Please promote another user first.',
                ], 403);
            }
        }

        // Prevent changing owner role (only one owner per org)
        if ($user->role === 'owner' && $request->role !== 'owner') {
            return response()->json([
                'error' => 'Cannot change owner role',
                'message' => 'The organization owner role cannot be changed.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('users')->where(function ($query) use ($orgId) {
                    return $query->where('org_id', $orgId);
                })->ignore($id),
            ],
            'password' => 'sometimes|nullable|string|min:8',
            'role' => 'sometimes|in:admin,staff',
        ]);

        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }

        if (isset($validated['email'])) {
            $user->email = $validated['email'];
        }

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        if (isset($validated['role']) && $user->role !== 'owner') {
            $user->role = $validated['role'];
        }

        $user->save();

        return response()->json([
            'message' => 'User updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => $this->getRoleLabel($user->role),
                'updated_at' => $user->updated_at,
            ],
        ]);
    }

    /**
     * Delete a user
     *
     * @param Request $request
     * @param int $id User ID
     * @return JsonResponse
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $currentUser = $request->user();
        
        $user = User::where('org_id', $orgId)
            ->where('id', $id)
            ->first();

        if (!$user) {
            return response()->json([
                'error' => 'User not found',
            ], 404);
        }

        // Cannot delete yourself
        if ($user->id === $currentUser->id) {
            return response()->json([
                'error' => 'Cannot delete yourself',
                'message' => 'You cannot delete your own account.',
            ], 403);
        }

        // Cannot delete the owner
        if ($user->role === 'owner') {
            return response()->json([
                'error' => 'Cannot delete owner',
                'message' => 'The organization owner cannot be deleted.',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ]);
    }

    /**
     * Get available roles
     *
     * @return JsonResponse
     */
    public function roles(): JsonResponse
    {
        return response()->json([
            'roles' => [
                [
                    'value' => 'admin',
                    'label' => 'Administrator',
                    'description' => 'Full access to all features including settings and user management',
                ],
                [
                    'value' => 'staff',
                    'label' => 'Staff',
                    'description' => 'Access to invoices, inventory, and clients',
                ],
            ],
        ]);
    }

    /**
     * Resend invitation/credentials to a user
     *
     * @param Request $request
     * @param int $id User ID
     * @return JsonResponse
     */
    public function resendInvite(Request $request, int $id): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $user = User::where('org_id', $orgId)
            ->where('id', $id)
            ->first();

        if (!$user) {
            return response()->json([
                'error' => 'User not found',
            ], 404);
        }

        // Only allow resend for pending users
        if ($user->status === 'active' && $user->invitation_accepted_at) {
            return response()->json([
                'error' => 'User already activated',
                'message' => 'This user has already activated their account.',
            ], 400);
        }

        // Generate a new invitation token
        $invitationToken = Str::random(64);
        $user->update([
            'invitation_token' => Hash::make($invitationToken),
            'invitation_sent_at' => now(),
            'status' => 'pending',
        ]);

        // Send invitation email
        $org = Org::find($orgId);
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $activationLink = $frontendUrl . '/setup-password?token=' . $invitationToken . '&email=' . urlencode($user->email);

        try {
            Mail::to($user->email)->send(new StaffInvitationMail(
                $user->name,
                $org->name,
                $activationLink
            ));
        } catch (\Exception $e) {
            Log::error('Failed to resend staff invitation email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to send email',
                'message' => 'The invitation was updated but the email could not be sent. Please try again.',
            ], 500);
        }

        return response()->json([
            'message' => 'Invitation email resent successfully',
            'invitation_sent_at' => $user->invitation_sent_at,
        ]);
    }

    /**
     * Get human-readable role label
     */
    protected function getRoleLabel(string $role): string
    {
        return match ($role) {
            'owner' => 'Owner',
            'admin' => 'Administrator',
            'staff' => 'Staff',
            default => ucfirst($role),
        };
    }
}
