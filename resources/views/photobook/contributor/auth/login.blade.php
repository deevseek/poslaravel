<x-guest-layout>
    <div class="w-full max-w-md bg-white p-6 rounded-xl shadow">
        <h1 class="text-xl font-bold mb-4">Login Desainer</h1>
        <form method="POST" action="{{ route('desainer.login.post') }}" class="space-y-3">
            @csrf
            <input name="email" type="email" class="w-full border rounded p-2" placeholder="Email" required>
            <input name="password" type="password" class="w-full border rounded p-2" placeholder="Password" required>
            @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <button class="px-4 py-2 bg-blue-600 text-white rounded w-full">Login</button>
        </form>
    </div>
</x-guest-layout>
