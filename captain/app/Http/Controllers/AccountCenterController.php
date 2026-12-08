<?php

namespace App\Http\Controllers;

use App\Models\PublicPublication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountCenterController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['researchGroups.publication']);

        $publishedWorks = PublicPublication::query()
            ->whereHas('group.memberships', fn ($q) => $q->where('user_id', $user->id)->whereIn('role', ['leader', 'member']))
            ->orderByDesc('adviser_confirmed_at')
            ->get();

        $activeSessions = [];
        if (config('session.driver') === 'database') {
            $activeSessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->limit(5)
                ->get();
        }

        return view('account.edit', [
            'user' => $user,
            'publishedWorks' => $publishedWorks,
            'activeSessions' => $activeSessions,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'academic_status' => ['required', 'string', 'in:Undergraduate,Graduate,Faculty,Independent Researcher'],
            'schools_text' => ['nullable', 'string', 'max:1000'],
            'major_field' => ['nullable', 'string', 'max:180'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'academic_titles' => ['nullable', 'string', 'max:500'],
            'certifications' => ['nullable', 'string', 'max:500'],
            'orcid' => ['nullable', 'url', 'max:255'],
            'google_scholar' => ['nullable', 'url', 'max:255'],
            'researchgate' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $schools = array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,]+/', (string) ($validated['schools_text'] ?? '')) ?: []
        )));

        $titles = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($validated['academic_titles'] ?? ''))
        )));

        $certifications = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($validated['certifications'] ?? ''))
        )));

        $avatarUrl = $user->avatar_url;
        if ($request->hasFile('avatar')) {
            $storedPath = $request->file('avatar')->store('avatars', 'public');
            $avatarUrl = '/storage/'.$storedPath;
        }

        $user->update([
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'academic_status' => $validated['academic_status'],
            'schools' => $schools,
            'major_field' => $validated['major_field'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'avatar_url' => $avatarUrl,
            'credentials' => [
                'titles' => $titles,
                'certifications' => $certifications,
                'orcid' => $validated['orcid'] ?? null,
                'google_scholar' => $validated['google_scholar'] ?? null,
                'researchgate' => $validated['researchgate'] ?? null,
            ],
        ]);

        return back()->with('status', 'Account Center researcher profile updated.');
    }

    public function updateSecurity(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'confirmed', Password::min(8)],
            'notify_tasks' => ['nullable', 'boolean'],
            'notify_versions' => ['nullable', 'boolean'],
            'notify_adviser' => ['nullable', 'boolean'],
            'notify_inclusion' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'notification_preferences' => [
                'tasks' => $request->boolean('notify_tasks'),
                'versions' => $request->boolean('notify_versions'),
                'adviser' => $request->boolean('notify_adviser'),
                'inclusion' => $request->boolean('notify_inclusion'),
            ],
        ];

        if (! empty($validated['new_password'])) {
            $updates['password'] = Hash::make($validated['new_password']);
        }

        $user->update($updates);

        return back()->with('status', 'Security and notification preferences saved.');
    }
}
