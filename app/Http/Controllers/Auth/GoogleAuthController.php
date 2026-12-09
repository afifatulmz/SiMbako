<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isActive()
                ? redirect()->route('dashboard')
                : redirect()->route('pending-approval');
        }

        $demoUsers = collect();
        if (app()->environment('local')) {
            $usersByRole = User::withoutGlobalScopes()
                ->where('status', 'aktif')
                ->whereIn('role', ['admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani'])
                ->get(['id', 'name', 'email', 'role'])
                ->keyBy('role');

            $demoUsers = collect(['admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani'])
                ->map(fn (string $role) => $usersByRole->get($role))
                ->filter()
                ->values();
        }

        $hasGoogleOAuth = $this->hasGoogleOAuthCredentials();

        return view('auth.login', compact('demoUsers', 'hasGoogleOAuth'));
    }

    public function redirect(): RedirectResponse
    {
        if (! $this->hasGoogleOAuthCredentials()) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'Kredensial Google OAuth (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) di file .env belum diisi atau formatnya belum valid. Pastikan Client ID diawali nomor proyek (contoh: 123456-xxx.apps.googleusercontent.com) atau gunakan Login Pengujian Lokal.',
            ]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->enablePKCE()
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->hasGoogleOAuthCredentials()) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'Kredensial Google OAuth (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) di file .env belum diisi atau formatnya belum valid.',
            ]);
        }

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'oauth' => 'Autentikasi Google dibatalkan atau ditolak oleh Google ('.$request->string('error')->toString().'). Silakan coba lagi.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')
                ->enablePKCE()
                ->user();
        } catch (InvalidStateException $e) {
            report($e);

            $message = 'Sesi login Google tidak valid atau sudah kedaluwarsa (parameter state tidak cocok).';
            if (app()->environment('local')) {
                $redirectHost = parse_url((string) config('services.google.redirect'), PHP_URL_HOST);
                $message .= " Pastikan Anda membuka aplikasi dari host yang sama dengan GOOGLE_REDIRECT_URI ({$redirectHost}), bukan mencampur localhost dan 127.0.0.1.";
            }

            return redirect()->route('login')
                ->withErrors(['oauth' => $message]);
        } catch (Throwable $e) {
            report($e);

            $message = 'Autentikasi Google gagal diproses. Silakan coba lagi.';
            if (app()->environment('local')) {
                $message .= ' Detail: '.$e->getMessage();
            }

            return redirect()->route('login')
                ->withErrors(['oauth' => $message]);
        }

        $email = strtolower((string) $googleUser->getEmail());
        $googleId = (string) $googleUser->getId();
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : ($googleUser->user ?? []);

        if ($email === '' || $googleId === '' || ($raw['email_verified'] ?? true) === false) {
            return redirect()->route('login')
                ->withErrors(['oauth' => 'Email akun Google tidak valid atau belum terverifikasi.']);
        }

        $user = DB::transaction(function () use ($email, $googleId, $googleUser): User|string {
            $existing = User::withTrashed()
                ->where('google_id', $googleId)
                ->orWhere('email', $email)
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    return 'Akun Anda telah dinonaktifkan. Hubungi Admin Gudang atau Admin Operator.';
                }

                if ($existing->google_id !== null && $existing->google_id !== $googleId) {
                    return 'Email ini sudah terhubung dengan akun Google lain.';
                }

                $existing->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $existing->email_verified_at ?? now(),
                    'last_login_at' => now(),
                ])->save();

                if ($existing->role === 'petani') {
                    $this->linkUnclaimedFarmerProfile($existing, $email);
                }

                return $existing;
            }

            $farmer = Farmer::withoutGlobalScopes()
                ->where('email', $email)
                ->whereNull('user_id')
                ->first();

            if ($farmer) {
                $isBlockedFarmer = in_array($farmer->status, ['ditolak', 'nonaktif'], true);
                $userStatus = $isBlockedFarmer ? $farmer->status : 'aktif';

                $createdUser = User::create([
                    'warehouse_id' => $farmer->warehouse_id,
                    'name' => $googleUser->getName() ?: $farmer->full_name,
                    'email' => $email,
                    'google_id' => $googleId,
                    'phone' => $farmer->phone,
                    'address' => $farmer->address,
                    'role' => 'petani',
                    'status' => $userStatus,
                    'last_login_at' => now(),
                ]);

                $createdUser->forceFill(['email_verified_at' => now()])->save();

                $farmer->update([
                    'user_id' => $createdUser->id,
                    'status' => $userStatus === 'aktif' ? 'aktif' : $farmer->status,
                ]);

                return $createdUser;
            }

            $newUser = User::create([
                'name' => $googleUser->getName() ?: $email,
                'email' => $email,
                'google_id' => $googleId,
                'role' => 'petani',
                'status' => 'menunggu_persetujuan',
                'last_login_at' => now(),
            ]);

            $newUser->forceFill(['email_verified_at' => now()])->save();

            return $newUser;
        });

        if (is_string($user)) {
            return redirect()->route('login')->withErrors(['oauth' => $user]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if (! $user->isActive() || ($user->role !== 'admin_operator' && ! $user->warehouse_id)) {
            return redirect()->route('pending-approval');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function loginWithPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();
        Auth::user()?->update(['last_login_at' => now()]);

        if (! Auth::user()?->isActive() || (Auth::user()?->role !== 'admin_operator' && ! Auth::user()?->warehouse_id)) {
            return redirect()->route('pending-approval');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function quickDemoLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::findOrFail($validated['user_id']);
        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->route('dashboard');
    }

    public function pendingApproval(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->isActive() && ($user->role === 'admin_operator' || $user->warehouse_id)) {
            return redirect()->route('dashboard');
        }

        return view('auth.pending-approval', compact('user'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function hasGoogleOAuthCredentials(): bool
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return false;
        }

        $placeholders = ['your-', 'isi-', 'placeholder', 'example', 'changeme', 'client_id', 'client_secret'];
        foreach ($placeholders as $placeholder) {
            if (str_contains(strtolower($clientId), $placeholder) || str_contains(strtolower($clientSecret), $placeholder)) {
                return false;
            }
        }

        return (bool) preg_match('/^\d+-[a-zA-Z0-9_-]+\.apps\.googleusercontent\.com$/', $clientId);
    }

    private function linkUnclaimedFarmerProfile(User $user, string $email): void
    {
        $farmer = Farmer::withoutGlobalScopes()
            ->where('email', $email)
            ->whereNull('user_id')
            ->first();

        if (! $farmer) {
            return;
        }

        $isBlockedFarmer = in_array($farmer->status, ['ditolak', 'nonaktif'], true);
        $updates = [];

        if (! $user->warehouse_id) {
            $updates['warehouse_id'] = $farmer->warehouse_id;
        }

        if (! $user->isActive() && $farmer->status === 'aktif') {
            $updates['status'] = 'aktif';
        } elseif ($isBlockedFarmer && $user->status === 'menunggu_persetujuan') {
            $updates['status'] = $farmer->status;
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        $farmer->update([
            'user_id' => $user->id,
            'status' => $user->isActive() ? 'aktif' : $farmer->status,
        ]);
    }
}
