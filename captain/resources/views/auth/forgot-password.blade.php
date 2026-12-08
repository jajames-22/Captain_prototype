<x-layouts.guest title="Forgot Password — Captain">
    <div class="w-full max-w-md rounded-lg border border-purple-100 bg-white p-6 shadow-lg shadow-purple-950/5">
        <div class="mb-4 text-center">
            <h1 class="text-xl font-extrabold text-[#3B1E77]">Reset Your Password</h1>
            <p class="mt-1 text-xs text-gray-600">Enter your registered academic email to receive recovery instructions.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
            @csrf
            <input type="email" name="email" required placeholder="Academic Email" class="w-full rounded-lg border border-gray-300 bg-gray-100 px-3.5 py-2.5 text-sm focus:border-[#6D28D9] focus:bg-white focus:outline-none">
            <button type="submit" class="w-full cursor-pointer rounded-lg bg-[#43189E] py-2.5 text-xs font-bold tracking-wider text-white uppercase hover:bg-[#351280]">
                SEND RECOVERY LINK
            </button>
            <div class="text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-[#43189E] hover:underline">Return to Log In</a>
            </div>
        </form>
    </div>
</x-layouts.guest>

