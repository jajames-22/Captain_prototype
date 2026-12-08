<x-layouts.app title="Account Center — Captain">
    <div class="mx-auto max-w-5xl space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#3B1E77]">Account Center (Researcher & Adviser Profile)</h1>
            <p class="text-xs text-gray-600">Manage your academic identity, schools, scholarly credentials, published works, and security settings.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- Identity & Academic Credentials Form --}}
            <div class="rounded-lg border border-gray-200 bg-white p-5 lg:col-span-2">
                <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Academic Identity & Credentials</h2>
                <form method="POST" action="{{ route('account.update_profile') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">First Name *</label>
                            <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" required class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Middle Name</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Last Name *</label>
                            <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" required class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Email *</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Current Academic Status *</label>
                            <select name="academic_status" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                                @foreach (['Undergraduate', 'Graduate', 'Faculty', 'Independent Researcher'] as $status)
                                    <option value="{{ $status }}" @selected($user->academic_status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Major / Field of Study</label>
                            <input type="text" name="major_field" value="{{ old('major_field', $user->major_field) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Profile Photo</label>
                            <input type="file" name="avatar" class="w-full rounded-md border border-gray-300 bg-gray-50 px-2 py-1 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">School(s) Enrolled / Graduated (comma or newline separated)</label>
                        <input type="text" name="schools_text" value="{{ implode(', ', $user->schools ?? []) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Researcher Bio</label>
                        <textarea name="bio" rows="2" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">{{ old('bio', $user->bio) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Academic Titles (e.g., PhD, MSc, LPT)</label>
                            <input type="text" name="academic_titles" value="{{ implode(', ', $user->credentials['titles'] ?? []) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Certifications</label>
                            <input type="text" name="certifications" value="{{ implode(', ', $user->credentials['certifications'] ?? []) }}" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">ORCID URL</label>
                            <input type="url" name="orcid" value="{{ $user->credentials['orcid'] ?? '' }}" placeholder="https://orcid.org/..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Google Scholar URL</label>
                            <input type="url" name="google_scholar" value="{{ $user->credentials['google_scholar'] ?? '' }}" placeholder="https://scholar.google.com/..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">ResearchGate URL</label>
                            <input type="url" name="researchgate" value="{{ $user->credentials['researchgate'] ?? '' }}" placeholder="https://researchgate.net/..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-2 text-xs font-bold text-white hover:bg-[#351280]">
                        Save Researcher Profile
                    </button>
                </form>
            </div>

            {{-- Right Column: Security, Notifications & Published Works --}}
            <div class="space-y-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2.5 text-sm font-extrabold text-[#3B1E77]">Security & Preferences</h2>
                    <form method="POST" action="{{ route('account.update_security') }}" class="space-y-2.5 text-xs">
                        @csrf
                        @method('PUT')
                        <input type="password" name="current_password" placeholder="Current Password" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5">
                        <input type="password" name="new_password" placeholder="New Password (min 8 chars)" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5">
                        <input type="password" name="new_password_confirmation" placeholder="Confirm New Password" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5">

                        @php
                            $prefs = $user->notification_preferences ?? ['tasks' => true, 'versions' => true, 'adviser' => true, 'inclusion' => true];
                        @endphp
                        <div class="space-y-1.5 pt-1 text-gray-700">
                            <label class="flex items-center gap-2"><input type="checkbox" name="notify_tasks" value="1" @checked($prefs['tasks'] ?? true)> Task assignment alerts</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="notify_versions" value="1" @checked($prefs['versions'] ?? true)> Version checkpoint requests</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="notify_adviser" value="1" @checked($prefs['adviser'] ?? true)> Adviser review & defense updates</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="notify_inclusion" value="1" @checked($prefs['inclusion'] ?? true)> Group inclusion requests</label>
                        </div>

                        <button type="submit" class="w-full cursor-pointer rounded-md bg-[#6D28D9] py-2 font-bold text-white hover:bg-[#5B21B6]">
                            Update Security & Alerts
                        </button>
                    </form>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-4">
                    <h2 class="mb-2 text-sm font-extrabold text-[#3B1E77]">Published Works on Captain ({{ $publishedWorks->count() }})</h2>
                    <div class="space-y-2 text-xs">
                        @forelse ($publishedWorks as $work)
                            <a href="{{ route('explore.show', $work) }}" class="block rounded-md border border-purple-100 bg-[#F5F3FF] p-2.5 hover:border-[#6D28D9]">
                                <div class="font-bold text-gray-900">{{ $work->published_title }}</div>
                                <div class="mt-0.5 text-[11px] text-[#43189E]">{{ $work->is_verified ? '✓ System Admin Verified' : 'Adviser Confirmed' }}</div>
                            </a>
                        @empty
                            <p class="text-gray-500">Confirmed thesis publications will appear here automatically.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

