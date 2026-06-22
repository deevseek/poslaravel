<x-app-layout title="Tambah Tenant">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Tambah Tenant</h1>
        <p class="text-gray-600">Lengkapi informasi tenant baru dan admin pertamanya.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        @if ($errors->has('general'))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('general') }}</div>
        @endif

        <form action="{{ route('tenants.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="name">Nama Tenant</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="subdomain">Subdomain</label>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="text" id="subdomain" name="subdomain" value="{{ old('subdomain') }}" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <span class="text-sm text-gray-500">.{{ config('app.domain', 'contoh.com') }}</span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Subdomain akan digunakan sebagai identitas database tenant.</p>
                    @error('subdomain')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="plan_id">Paket Langganan</label>
                    <select id="plan_id" name="plan_id"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Pilih paket (opsional)</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>
                                {{ $plan->name }} - {{ number_format($plan->price, 0, ',', '.') }}/{{ $plan->billing_cycle }}
                            </option>
                        @endforeach
                    </select>
                    @error('plan_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="admin_name">Nama Admin</label>
                    <input type="text" id="admin_name" name="admin_name" value="{{ old('admin_name') }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">Opsional, akan digunakan saat membuat akun admin awal.</p>
                    @error('admin_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>


            <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                <div class="mb-4">
                    <h2 class="text-sm font-semibold text-blue-900">Official Partner</h2>
                    <p class="mt-1 text-xs text-blue-700">Isi nama perusahaan partner dan unggah logo jika tenant ini ingin ditampilkan sebagai official partner di landing page.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="official_partner_name">Nama Perusahaan Partner</label>
                        <input type="text" id="official_partner_name" name="official_partner_name" value="{{ old('official_partner_name') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('official_partner_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="official_partner_logo">Logo Partner</label>
                        <input type="file" id="official_partner_logo" name="official_partner_logo" accept="image/*"
                            class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG, WEBP, atau SVG. Maksimal 2 MB.</p>
                        @error('official_partner_logo')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="email">Email Admin</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="flex items-end justify-end gap-3">
                    <a href="{{ route('tenants.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
