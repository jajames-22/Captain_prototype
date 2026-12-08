<?php

namespace App\Http\Controllers;

use App\Models\ResearchGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'The provided credentials do not match our academic records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(Request $request): View
    {
        return view('auth.register', [
            'inviteCode' => $request->query('code'),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'academic_status' => ['required', 'string', 'in:Undergraduate,Graduate,Faculty,Independent Researcher'],
            'major_field' => ['nullable', 'string', 'max:180'],
            'school' => ['nullable', 'string', 'max:255'],
            'onboarding_choice' => ['nullable', 'string', 'in:researcher,adviser,join_code'],
            'invite_code' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $activeContext = ($validated['onboarding_choice'] ?? 'researcher') === 'adviser' ? 'adviser' : 'researcher';

        $user = User::create([
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'academic_status' => $validated['academic_status'],
            'schools' => ! empty($validated['school']) ? [$validated['school']] : [],
            'major_field' => $validated['major_field'] ?? null,
            'credentials' => [
                'titles' => [],
                'orcid' => null,
                'google_scholar' => null,
                'researchgate' => null,
            ],
            'active_context' => $activeContext,
            'password' => Hash::make($validated['password']),
        ]);

        if (! empty($validated['invite_code'])) {
            $group = ResearchGroup::where('invite_code', mb_strtoupper(trim($validated['invite_code'])))->first();
            if ($group) {
                $group->memberships()->create([
                    'user_id' => $user->id,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
                $user->update(['active_group_id' => $group->id, 'active_context' => 'researcher']);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Welcome to Captain! Choose how you would like to navigate your research.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetNote(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        return back()->with('status', 'If that academic email is registered, password recovery instructions have been queued.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
