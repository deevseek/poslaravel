<x-guest-layout>
    <div class="text-center">
        <p class="text-xl font-semibold text-slate-900">Masuk ke akun Anda</p>
        <p class="mt-1 text-sm text-slate-500">Kelola transaksi dan stok dengan cepat di satu tempat.</p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <x-auth-session-status class="mb-3" :status="session('status')" />

        <div>
            <label for="email" class="text-sm font-medium text-slate-700">Email</label>
            <div class="relative mt-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                    <span class="fas fa-envelope"></span>
                </span>
                <x-text-input id="email" class="pl-11" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            </div>
        </div>
        <x-input-error :messages="$errors->get('email')" class="mb-2" />

        <div>
            <label for="password" class="text-sm font-medium text-slate-700">Password</label>
            <div class="relative mt-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                    <span class="fas fa-lock"></span>
                </span>
                <x-text-input id="password" class="pl-11" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password" />
            </div>
        </div>
        <x-input-error :messages="$errors->get('password')" class="mb-2" />

        <div class="flex items-center justify-between text-sm text-slate-600">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Ingat saya</span>
            </label>
            <a class="font-medium text-blue-600 transition hover:text-blue-700" href="{{ route('password.request') }}">Lupa password?</a>
        </div>

        <x-primary-button>Masuk</x-primary-button>

        <p class="text-center text-sm text-slate-600">
            Belum punya akun?
            <a class="font-semibold text-blue-600 transition hover:text-blue-700" href="{{ route('register') }}">Daftar sekarang</a>
        </p>
    </form>
</x-guest-layout>
