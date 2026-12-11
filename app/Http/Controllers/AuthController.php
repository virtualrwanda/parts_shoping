<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        $credentials['email'] = Str::lower(trim($credentials['email']));
        $key = 'login:'.hash('sha256', $credentials['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        $provider = Auth::guard()->getProvider();
        $user = $provider->retrieveByCredentials($credentials);
        if (!$user || !$provider->validateCredentials($user, $credentials)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        if ($user->isAdmin()) {
            $mailer = config('mail.default');
            $localCode = app()->environment('local') && config("mail.mailers.$mailer.transport") === 'log';
            if (!$localCode && !in_array(config("mail.mailers.$mailer.transport"), ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'sendmail'], true)) {
                throw ValidationException::withMessages(['email' => 'Administrator sign-in requires email delivery. Please contact the site administrator.']);
            }
            $code = (string) random_int(100000, 999999);
            $key = 'admin-otp:'.Str::uuid();
            if (!$localCode) {
                try {
                    \Illuminate\Support\Facades\Mail::raw("Your PSS AUTO AND CONSTRUCTION GROUP LTD sign-in code is $code. It expires in five minutes.", fn ($message) => $message->to($user->email)->subject('PSS AUTO AND CONSTRUCTION GROUP LTD admin sign-in'));
                } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
                    report($exception);
                    throw ValidationException::withMessages(['email' => 'We could not deliver your sign-in code. Please try again later.']);
                }
            }
            if ($oldKey = $request->session()->pull('otp_key')) {
                \Illuminate\Support\Facades\Cache::forget($oldKey);
            }
            $request->session()->forget('local_admin_code');
            \Illuminate\Support\Facades\Cache::put($key, [password_hash($code, PASSWORD_DEFAULT), $user->id, $user->getAuthPassword()], 300);
            $request->session()->put('otp_key', $key);
            $request->session()->put('otp_remember', $request->boolean('remember'));
            if ($localCode) {
                $request->session()->put('local_admin_code', $code);
            }
            return redirect()->route('admin-code');
        }
        Auth::login($user, $request->boolean('remember'));
        return redirect()->intended(route('shop.home'));
    }

    public function verifyCode(Request $request)
    {
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        $key = $request->session()->get('otp_key');
        abort_unless($key, 403);
        $cache = \Illuminate\Support\Facades\Cache::store();
        $user = $cache->lock($key.':lock', 10)->block(3, function () use ($cache, $key, $code) {
            $challenge = $cache->get($key);
            if (!$challenge || !password_verify($code, $challenge[0])) {
                if (RateLimiter::hit($key.':tries', 300) >= 5) { $cache->forget($key); }
                throw ValidationException::withMessages(['code' => 'Invalid or expired code. Sign in again to request a new one.']);
            }
            $cache->forget($key);
            $user = User::find($challenge[1]);
            abort_unless($user && $user->isAdmin() && hash_equals($challenge[2], $user->getAuthPassword()), 403);
            return $user;
        });
        $request->session()->forget(['otp_key', 'local_admin_code']);
        Auth::login($user, $request->session()->pull('otp_remember', false));
        $request->session()->regenerate();
        $request->session()->put('admin_verified_id', $user->id);
        return redirect()->intended(route('admin.dashboard'));
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', 'max:255', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        $user = User::create([...$data, 'role' => 'customer']);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('shop.home');
    }

    public function logout(Request $request)
    {
        if ($key = $request->session()->get('otp_key')) {
            \Illuminate\Support\Facades\Cache::forget($key);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('shop.home');
    }
}
