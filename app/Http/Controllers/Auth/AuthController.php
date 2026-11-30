<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            if (Auth::user()->is_admin) {
                return redirect()->intended(route('admin.gateways'));
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'البيانات المدخلة غير متطابقة مع سجلاتنا.',
        ])->onlyInput('email');
    }

    public function showRegister(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $niches = \App\Models\Project::NICHES;
        $selectedNiche = $request->query('niche', 'general');

        return view('auth.register', [
            'niches' => $niches,
            'selectedNiche' => $selectedNiche,
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'niche' => ['nullable', 'string', 'in:medical,ecommerce,realestate,legal,tech,local_services,tourism,education,general'],
            'domain' => ['nullable', 'string', 'max:150'],
        ]);

        $initialCredits = (int) Setting::get('initial_free_credits', 10);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'ai_credits_balance' => $initialCredits,
            'locale' => 'ar',
        ]);

        $niche = $request->input('niche', 'general');
        $rawDomain = $request->input('domain');
        $domain = $rawDomain ? strtolower(trim(preg_replace('#^https?://#', '', rtrim($rawDomain, '/')))) : null;

        $nicheConfig = \App\Models\Project::NICHES[$niche] ?? \App\Models\Project::NICHES['general'];
        $projectName = $domain ?: ('مشروعي في مجال '.$nicheConfig['name']);

        \App\Models\Project::create([
            'user_id' => $user->id,
            'name' => $projectName,
            'domain' => $domain ?: 'mywebsite.com',
            'niche' => $niche,
            'default_location_code' => 2818,
            'dialect' => 'fusha',
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('status', 'أهلاً بك في Eyes! تم تجهيز مشروعك الأول في مجال '.$nicheConfig['name'].' بنجاح مع 10 نقاط AI مجانية.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
