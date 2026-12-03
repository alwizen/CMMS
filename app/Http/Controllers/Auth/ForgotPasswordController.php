<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    /**
     * Tampilkan form permintaan tautan reset password.
     */
    public function show(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim tautan reset password ke email user aktif.
     *
     * Pesan respons selalu generik agar tidak membocorkan email mana yang
     * terdaftar pada sistem.
     */
    public function send(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = (string) $request->input('email');

        // Hanya akun aktif yang boleh meminta reset. Akun nonaktif/undangan
        // yang belum diaktivasi tidak perlu dikirimi tautan.
        $isActive = User::query()
            ->where('email', $email)
            ->where('status', true)
            ->exists();

        if ($isActive) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with(
            'status',
            'Jika email terdaftar, kami telah mengirim tautan untuk mengatur ulang password Anda.',
        );
    }
}
