<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // POST /api/v1/auth/register
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'role'     => 'in:admin,technician,auditor',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => $validated['role'] ?? 'technician',
        ]);

        $token = $user->createToken(
            name: 'auth_token',
            abilities: $this->abilitiesFor($user->role)
        )->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ], 201);
    }

    // POST /api/v1/auth/login
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Revoke previous tokens on login (single session per user)
        $user->tokens()->delete();

        $token = $user->createToken(
            name: 'auth_token',
            abilities: $this->abilitiesFor($user->role)
        )->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ]);
    }

    // POST /api/v1/auth/logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    // GET /api/v1/auth/me
    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    // POST /api/v1/auth/token/agent
    // Issues a long-lived token specifically for the C# Auditor agent
    public function issueAgentToken(Request $request): JsonResponse
    {
        $this->authorize('admin'); // Only admins can issue agent tokens

        $request->validate([
            'device_name' => 'required|string|max:255',
        ]);

        $token = $request->user()->createToken(
            name: $request->device_name,
            abilities: ['agent:heartbeat'],
        )->plainTextToken;

        return response()->json(['token' => $token]);
    }

    // Map roles to Sanctum abilities
    private function abilitiesFor(string $role): array
    {
        return match($role) {
            'admin'      => ['*'],                          // Full access
            'technician' => [
                'assets:read', 'assets:write',
                'parts:read',  'parts:write',
                'stock:read',  'stock:write',
                'pulse:read',
            ],
            'auditor'    => [
                'assets:read',
                'parts:read',
                'pulse:read',
            ],
            default => ['assets:read', 'parts:read'],
        };
    }
}