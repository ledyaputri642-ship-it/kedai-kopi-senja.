<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('no_hp', $credentials['no_hp'])->first();

        if (
            ! $user
            || $user->role !== 'pelanggan'
            || ! $user->is_active
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Nomor HP atau password salah.',
            ], 401);
        }

        $token = $user->createToken('customer-mobile', ['customer']);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'no_hp' => $user->no_hp,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
