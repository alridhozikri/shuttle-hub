<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function googleRedirect(Request $request)
    {
        $safeRedirect = $this->sanitizeRedirect($request->query('redirect'));

        // Pastikan host awal sama dengan host GOOGLE_REDIRECT_URI (mis. 127.0.0.1 -> localhost)
        // agar cookie session OAuth state tidak hilang saat Google mengembalikan ke callback.
        $redirectUrl = (string) config('services.google.redirect');
        $parsed = parse_url($redirectUrl);
        if (! empty($parsed['host']) && strcasecmp($request->getHost(), $parsed['host']) !== 0) {
            $scheme = $parsed['scheme'] ?? $request->getScheme();
            $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
            $qs = $safeRedirect ? '?redirect='.rawurlencode($safeRedirect) : '';

            return redirect()->away("{$scheme}://{$parsed['host']}{$port}/auth/google/redirect{$qs}");
        }

        if ($safeRedirect && $request->hasSession()) {
            $request->session()->put('oauth_redirect', $safeRedirect);
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request)
    {
        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth callback failed', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return redirect('/login?error=google');
        }

        $email = $g->getEmail();
        if (! $email) {
            return redirect('/login?error=google');
        }

        // Cegah account takeover akun admin lewat Google OAuth
        $user = User::where('google_id', $g->getId())->orWhere('email', $email)->first();
        if ($user && $user->isAdmin()) {
            Log::warning('Blocked Google OAuth attempt for admin email', ['email' => $email]);

            return redirect('/admin/login?error=use_password');
        }

        if ($user) {
            $user->update(['google_id' => $g->getId()]);
        } else {
            $user = User::create([
                'name' => $g->getName() ?: $email,
                'email' => $email,
                'google_id' => $g->getId(),
                'role' => 'customer',
            ]);
        }

        $intended = $request->hasSession() ? $this->sanitizeRedirect($request->session()->pull('oauth_redirect')) : null;

        Auth::login($user, true);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        if (! $user->isProfileComplete()) {
            $qs = $intended ? '&redirect='.rawurlencode($intended) : '';

            return redirect('/profile?welcome=1'.$qs);
        }

        return redirect($intended ?: '/courts');
    }

    public function adminLogin(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->where('role', 'admin')->first();
        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 422);
        }
        Auth::login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->userData($user);
    }

    public function me(Request $request)
    {
        return $this->userData($request->user());
    }

    public function update(Request $request)
    {
        // Normalisasi nomor HP (hapus spasi & tanda strip dari paste/autofill)
        if ($request->has('phone')) {
            $request->merge(['phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('phone'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1920-01-01'],
            'gender' => ['required', 'in:male,female'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Pilih jenis kelamin yang tersedia.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid (contoh 081234567890).',
        ]);

        $request->user()->update([
            'name' => trim($data['name']),
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'phone' => $data['phone'],
        ]);

        return $this->userData($request->user()->fresh());
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'ok']);
    }

    /** Validasi path redirect internal agar aman dari serangan Open Redirect. */
    private function sanitizeRedirect(mixed $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return null;
        }

        return $path;
    }

    private function userData(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'birth_date' => $u->birth_date?->format('Y-m-d'),
            'gender' => $u->gender,
            'role' => $u->role,
            'profile_complete' => $u->isProfileComplete(),
        ];
    }
}
