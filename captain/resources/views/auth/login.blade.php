<x-layouts.guest title="Log In — Captain">
    <div class="w-full max-w-md rounded-lg border border-purple-100 bg-white p-7 shadow-lg shadow-purple-950/5">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-extrabold text-[#3B1E77]">Log In</h1>
            <p class="mt-1 text-sm text-[#5B21B6]">Please enter your credentials</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-3.5">
            @csrf
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm" aria-hidden="true">📧</span>
                <input
                    id="login-email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="Email"
                    class="w-full rounded-lg border border-transparent bg-gray-200/80 py-3 pr-3.5 pl-10 text-sm font-medium text-gray-900 placeholder-gray-700 transition focus:border-[#6D28D9] focus:bg-white focus:outline-none"
                >
            </div>

            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm" aria-hidden="true">🔒</span>
                <input
                    id="login-password"
                    type="password"
                    name="password"
                    required
                    placeholder="Password"
                    class="w-full rounded-lg border border-transparent bg-gray-200/80 py-3 pr-3.5 pl-10 text-sm font-medium text-gray-900 placeholder-gray-700 transition focus:border-[#6D28D9] focus:bg-white focus:outline-none"
                >
            </div>

            <div class="pt-1 text-center">
                <a href="{{ route('password.request') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-800 hover:text-[#43189E]">
                    <span aria-hidden="true">🔒</span>
                    <span>Forgot Password?</span>
                </a>
            </div>

            <div class="space-y-2.5 pt-1">
                <button
                    type="submit"
                    class="w-full cursor-pointer rounded-lg bg-[#43189E] py-3 text-xs font-bold tracking-wider text-white uppercase shadow-xs transition hover:bg-[#351280]"
                >
                    LOG IN
                </button>

                <a
                    href="{{ route('register') }}"
                    class="block w-full rounded-lg bg-[#9F85DF] py-3 text-center text-xs font-bold tracking-wider text-white uppercase transition hover:bg-[#8B6FD2]"
                >
                    CREATE AN ACCOUNT
                </a>
            </div>
        </form>

        {{-- Quick Demo Credential Fillers --}}
        <div class="mt-6 border-t border-gray-100 pt-4">
            <p class="mb-2 text-center text-[11px] font-semibold tracking-wide text-gray-400 uppercase">Quick Demo Accounts (password: <code class="text-gray-600">password</code>)</p>
            <div class="grid grid-cols-3 gap-1.5 text-[11px]">
                <button type="button" onclick="document.getElementById('login-email').value='alexa@captain.edu';document.getElementById('login-password').value='password';" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-2 py-1.5 font-semibold text-[#43189E] hover:bg-purple-100">
                    Alexa (Leader)
                </button>
                <button type="button" onclick="document.getElementById('login-email').value='adviser@captain.edu';document.getElementById('login-password').value='password';" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-2 py-1.5 font-semibold text-[#43189E] hover:bg-purple-100">
                    Dr. Santos (Adviser)
                </button>
                <button type="button" onclick="document.getElementById('login-email').value='admin@captain.edu';document.getElementById('login-password').value='password';" class="cursor-pointer rounded-md border border-purple-200 bg-purple-50 px-2 py-1.5 font-semibold text-[#43189E] hover:bg-purple-100">
                    SysAdmin
                </button>
            </div>
        </div>
    </div>
</x-layouts.guest>

