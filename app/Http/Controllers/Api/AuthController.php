<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Register a new user.
     * - church_admin accounts will be created inactive (awaiting approval) and will NOT receive a token.
     * - other roles (superadmin/viewer) get created active and receive a token immediately.
     */
    public function register(Request $request)
{
    $data = $request->validate([
        'name' => 'nullable|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:6',
        'role' => 'nullable|in:superadmin,church_admin,viewer',
        'church_id' => 'nullable|exists:churches,id',
    ]);

    $role = $data['role'] ?? 'church_admin';

    // Public registrations for privileged roles require approval.
    // - viewer -> active immediately
    // - church_admin -> inactive (awaiting approval)
    // - superadmin -> inactive (awaiting approval by existing superadmin)
    $isActive = $role === 'viewer' ? 1 : 0;

    $user = User::create([
        'name' => $data['name'] ?? null,
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'role' => $role,
        'is_active' => $isActive,
        'church_id' => $data['church_id'] ?? null,
    ]);

    // If the created user is active (viewer), issue token immediately
    if ($user->is_active) {
        $token = $user->createToken('api-token')->plainTextToken;
        return response()->json(['user' => $user, 'token' => $token], Response::HTTP_CREATED);
    }

    // For inactive roles (church_admin, superadmin), return message; do not issue token
    // TODO: notify existing superadmins via email / admin notification system
    return response()->json([
        'user' => $user,
        'message' => 'Registered — awaiting admin approval. You will be notified when your account is approved.'
    ], Response::HTTP_CREATED);
}


    /**
     * Login; only active users can obtain tokens.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.']
            ]);
        }

        if (!$user->is_active) {
            // 403 Forbidden - account not yet approved
            return response()->json(['message' => 'Account awaiting approval. Contact an administrator.'], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    /**
     * Current authenticated user.
     */
    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at,
            ]
        ]);
    }

    /**
     * Logout / revoke current token.
     */
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token) $token->delete();

        return response()->json(['message' => 'logged out']);
    }
}
