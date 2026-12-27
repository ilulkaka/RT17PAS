<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $credentials['setatus'] = 'on';

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Authorization failed!',
                'success' => false,
            ], 401);
        }

        $user = Auth::user();
        $abilities = [];
        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $abilities[] = $permission->name;
            }
        }
        $abilities = array_values(array_unique($abilities));

        return response()->json([
            'token' => $user->createToken('API_TOKEN', $abilities)->plainTextToken,
            'user' => $user,
            'abilities' => $abilities,
            'message' => 'Authorization Successful!',
            'success' => true,
        ]);
    }
}
