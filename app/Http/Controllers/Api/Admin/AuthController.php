<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('admin');
        $admin->update(['last_login_at' => now()]);

        return response()->json([
            'message' => 'Login successful.',
            'admin' => $admin->toPayload(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['admin' => $request->attributes->get('admin')->toPayload()]);
    }
}