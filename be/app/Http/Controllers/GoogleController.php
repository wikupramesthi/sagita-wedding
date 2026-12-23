<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request)
    {
        $callbackUrl = (string) config('services.google.redirect');
        $callback = parse_url($callbackUrl);
        $callbackHost = $callback['host'] ?? null;
        $localHosts = ['localhost', '127.0.0.1'];

        if (app()->environment('local')
            && in_array($request->getHost(), $localHosts, true)
            && in_array($callbackHost, $localHosts, true)
            && $request->getHost() !== $callbackHost) {
            $callbackOrigin = ($callback['scheme'] ?? 'http').'://'.$callbackHost;
            if (isset($callback['port'])) {
                $callbackOrigin .= ':'.$callback['port'];
            }

            $query = $request->query();
            $queryString = $query ? '?'.http_build_query($query) : '';

            return redirect()->to($callbackOrigin.'/auth/google'.$queryString);
        }

        // Ingat tujuan setelah login (mis. FE booking page) agar callback bisa
        // mengembalikannya. Hanya simpan URL yang aman (relative atau FRONTEND_URL).
        $redirect = $request->input('redirect', $request->query('redirect'));
        if ($redirect && $this->isSafeRedirect($redirect, $request)) {
            $request->session()->put('google_redirect', $redirect);
        }

        if ($request->boolean('popup')) {
            $request->session()->put('google_popup', true);
        } else {
            $request->session()->forget('google_popup');
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            if (! $googleUser->getEmail()) {
                return $this->googleCallbackFailure(
                    $request,
                    'Login Google gagal. Google tidak memberikan alamat email. Silakan coba lagi.'
                );
            }

            $googleProfile = $googleUser->getRaw();
            $emailVerified = $googleProfile['email_verified'] ?? $googleProfile['verified_email'] ?? false;
            if (! filter_var($emailVerified, FILTER_VALIDATE_BOOLEAN)) {
                return $this->googleCallbackFailure(
                    $request,
                    'Login Google gagal. Gunakan akun dengan alamat email yang sudah terverifikasi.'
                );
            }

            // Cek user berdasarkan email
            $user = User::where('email', $googleUser->getEmail())->first();

            if (! $user) {
                // Buat user baru
                $user = User::create([
                    'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: $googleUser->getEmail(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => bcrypt(uniqid()),
                    'email_verified_at' => now(),
                ]);

                // Jangan fatal jika role 'user' belum di-seed.
                if (Role::where('name', 'user')->exists()) {
                    $user->assignRole('user');
                } else {
                    Log::warning('Google login: role [user] missing, skipping assignRole.', [
                        'email' => $user->email,
                    ]);
                }
            } else {
                // Tautkan google_id / avatar yang belum tersimpan (kolom google_id
                // sebelumnya tidak fillable sehingga tidak pernah tersimpan).
                $dirty = false;
                if (empty($user->google_id) && $googleUser->getId()) {
                    $user->google_id = $googleUser->getId();
                    $dirty = true;
                }
                if (empty($user->avatar) && $googleUser->getAvatar()) {
                    $user->avatar = $googleUser->getAvatar();
                    $dirty = true;
                }
                if (empty($user->email_verified_at)) {
                    $user->email_verified_at = now();
                    $dirty = true;
                }
                if ($dirty) {
                    $user->save();
                }
            }

            Auth::login($user);
            $request->session()->regenerate();

            if ($request->session()->pull('google_popup')) {
                return view('auth.google-popup-complete', [
                    'success' => true,
                    'message' => '',
                    'redirect' => route('dashboard.index'),
                ]);
            }

            // Kembali ke FE jika login dimulai dari sana (?redirect=...).
            $redirect = $request->session()->pull('google_redirect');
            if ($redirect && $this->isSafeRedirect($redirect, $request)) {
                return redirect($redirect);
            }

            return redirect()->route('dashboard.index');
        } catch (\Exception $e) {
            // Catat pesan asli (mis. invalid_state, redirect_uri_mismatch di sisi
            // token exchange) agar bisa didiagnosis via storage/logs/laravel.log.
            Log::warning('Google login failed: '.$e->getMessage(), [
                'exception' => get_class($e),
            ]);

            return $this->googleCallbackFailure(
                $request,
                'Login Google gagal. Pastikan alamat pengalihan sudah terdaftar di Google Console, lalu coba lagi.'
            );
        }
    }

    private function googleCallbackFailure(Request $request, string $message): RedirectResponse|View
    {
        if ($request->session()->pull('google_popup')) {
            return view('auth.google-popup-complete', [
                'success' => false,
                'message' => $message,
                'redirect' => '',
            ]);
        }

        return redirect()->route('login')->with('error', $message);
    }

    /**
     * Hanya izinkan redirect relative ("/...") atau di bawah FRONTEND_URL
     * untuk mencegah open-redirect.
     *
     * Ditambahkan pengecehan host request sebagai fallback: jika target host
     * tidak sesuai dengan frontend.url, namun cocok dengan host request
     (yaitu FE), tetap dianggap aman agar login dari FE bisa kembali ke FE.
     */
    private function isSafeRedirect(string $url, ?Request $request = null): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $base = parse_url((string) config('frontend.url', ''));
        $target = parse_url($url);

        if (! is_array($base) || empty($base['host']) || ! is_array($target)) {
            return false;
        }

        $baseScheme = strtolower((string) ($base['scheme'] ?? ''));
        $scheme = strtolower((string) ($target['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $scheme !== $baseScheme) {
            return false;
        }

        $baseHost = strtolower(rtrim((string) $base['host'], '.'));
        $targetHost = strtolower(rtrim((string) ($target['host'] ?? ''), '.'));

        // Cek apakah target host sesuai dengan frontend.url host.
        // Jika tidak, cek fallback: apakah target host cocok dengan host request
        // (FE domain), agar login dari FE bisa kembali ke FE tanpa perlu
        // setting frontend.url persis sama dengan host FE.
        if ($targetHost === '' || $targetHost !== $baseHost) {
            if ($request) {
                $requestHost = strtolower($request->getHost());
                $requestHostBase = strtolower(rtrim($requestHost, '.'));
                if ($targetHost !== $requestHostBase) {
                    return false;
                }
            } else {
                return false;
            }
        }

        $basePort = (int) ($base['port'] ?? ($baseScheme === 'https' ? 443 : 80));
        $targetPort = (int) ($target['port'] ?? ($scheme === 'https' ? 443 : 80));

        return $basePort === $targetPort;
    }
}
