<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerRegistrationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:20', Rule::unique('users', 'no_hp')],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
            'role' => 'pelanggan',
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Akun pelanggan berhasil didaftarkan.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'no_hp' => $user->no_hp,
                'role' => $user->role,
            ],
        ], 201);
    }
}
