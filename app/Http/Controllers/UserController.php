<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function authenticate(Request $request)
    {
        $request->validate([
            'nik' => ['required'],
            'password' => ['required'],
        ]);

        if (Auth::attempt(['nik' => $request->nik, 'password' => $request->password, 'setatus' => 'on'])) {
            $request->session()->regenerate();

            $user = Auth::user();
            $abilities = [];
            foreach ($user->roles as $role) {
                foreach ($role->permissions as $permit) {
                    $abilities[] = $permit->name;
                }
            }

            return [
                'token' => $user->createToken('API_TOKEN', array_values(array_unique($abilities)))->plainTextToken,
                'user' => $user,
                'message' => 'Authorization Successful!',
                'success' => true,
            ];
        }

        return [
            'message' => 'Authorization failed!',
            'success' => false,
        ];
    }

    public function logout(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $user->tokens()->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return [
                'message' => 'Logout Successful!',
                'success' => true,
            ];
        }

        return redirect()->route('login');
    }
}
