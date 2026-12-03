<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        if (! $user->status) {
            throw ValidationException::withMessages([
                'email' => ['Akun Anda tidak aktif.'],
            ]);
        }

        $token = $user->createToken('android-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'employee_number' => $user->employee_number,
                    'phone' => $user->phone,
                    'fungsi' => $user->fungsi,
                    'roles' => $user->getRoleNames(),
                ],
                'token' => $token,
            ],
        ]);
    }

    /**
     * Kirim tautan reset password ke email user aktif.
     *
     * Respons selalu generik agar tidak membocorkan email yang terdaftar.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = (string) $request->input('email');

        $isActive = User::query()
            ->where('email', $email)
            ->where('status', true)
            ->exists();

        if ($isActive) {
            Password::sendResetLink(['email' => $email]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jika email terdaftar, kami telah mengirim tautan untuk mengatur ulang password Anda.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'employee_number' => $user->employee_number,
                'phone' => $user->phone,
                'fungsi' => $user->fungsi,
                'status' => $user->status,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }
}
