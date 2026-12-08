<x-layouts.guest title="Create an Account — Captain">
    <div class="w-full max-w-xl rounded-lg border border-purple-100 bg-white p-6 shadow-lg shadow-purple-950/5">
        <div class="mb-5 text-center">
            <h1 class="text-2xl font-extrabold text-[#3B1E77]">Create Researcher Account</h1>
            <p class="mt-1 text-xs text-[#5B21B6]">Multi-role workspace: create groups, collaborate as member, or advise research teams</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">First Name *</label>
                    <input type="text" name="first_name" value="{{ old('first_name') }}" required class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Middle Name</label>
                    <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Last Name *</label>
                    <input type="text" name="last_name" value="{{ old('last_name') }}" required class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Academic Email *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Academic Status *</label>
                    <select name="academic_status" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                        @foreach (['Undergraduate', 'Graduate', 'Faculty', 'Independent Researcher'] as $status)
                            <option value="{{ $status }}" @selected(old('academic_status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">School / University</label>
                    <input type="text" name="school" value="{{ old('school') }}" placeholder="e.g., Western Mindanao State University" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Major / Field of Study</label>
                    <input type="text" name="major_field" value="{{ old('major_field') }}" placeholder="e.g., Marine Biology / Computer Science" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Initial Workspace Mode</label>
                    <select name="onboarding_choice" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                        <option value="researcher" @selected(old('onboarding_choice') === 'researcher')>Create or Join Research Group (Researcher)</option>
                        <option value="adviser" @selected(old('onboarding_choice') === 'adviser')>Enter as Research Adviser</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Have an Invite Code? (Optional)</label>
                    <input type="text" name="invite_code" value="{{ old('invite_code', $inviteCode) }}" placeholder="e.g., CPT-AB12CD" class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm uppercase focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Password *</label>
                    <input type="password" name="password" required class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">Confirm Password *</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full cursor-pointer rounded-lg bg-[#43189E] py-2.5 text-xs font-bold tracking-wider text-white uppercase transition hover:bg-[#351280]">
                    CREATE ACCOUNT & ENTER WORKSPACE
                </button>
            </div>

            <div class="text-center text-xs text-gray-600">
                Already have an account?
                <a href="{{ route('login') }}" class="font-bold text-[#43189E] hover:underline">Back to Log In</a>
            </div>
        </form>
    </div>
</x-layouts.guest>

