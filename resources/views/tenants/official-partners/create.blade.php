<x-app-layout title="Tambah Official Partner">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Tambah Official Partner</h1>
        <p class="text-gray-600">Pilih tenant, isi nama perusahaan partner, dan unggah logo untuk ditampilkan di landing page.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <form action="{{ route('tenants.official-partners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700" for="tenant_id">Tenant</label>
                <select id="tenant_id" name="tenant_id" required class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Pilih tenant</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>
                            {{ $tenant->name }} — {{ $tenant->subdomain }}.{{ config('app.domain', 'contoh.com') }}
                        </option>
                    @endforeach
                </select>
                @error('tenant_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="official_partner_name">Nama Perusahaan Partner</label>
                    <input type="text" id="official_partner_name" name="official_partner_name" value="{{ old('official_partner_name') }}" required class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('official_partner_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="official_partner_logo">Logo Partner</label>
                    <input type="file" id="official_partner_logo" name="official_partner_logo" accept="image/*" required class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG, WEBP, atau SVG. Maksimal 2 MB.</p>
                    @error('official_partner_logo')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('tenants.official-partners.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</x-app-layout>
