<x-app-layout title="Edit Official Partner">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Edit Official Partner</h1>
        <p class="text-gray-600">Perbarui nama perusahaan partner dan logo untuk tenant {{ $partner->name }}.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <form action="{{ route('tenants.official-partners.update', $partner) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700">Tenant</label>
                <div class="mt-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                    {{ $partner->name }} — {{ $partner->subdomain }}.{{ config('app.domain', 'contoh.com') }}
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="official_partner_name">Nama Perusahaan Partner</label>
                    <input type="text" id="official_partner_name" name="official_partner_name" value="{{ old('official_partner_name', $partner->official_partner_name) }}" required class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('official_partner_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700" for="official_partner_logo">Logo Partner</label>
                    <input type="file" id="official_partner_logo" name="official_partner_logo" accept="image/*" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengganti logo.</p>
                    @if ($partner->official_partner_logo_path)
                        <div class="mt-3 flex items-center gap-3 rounded-lg border border-gray-200 bg-white p-3">
                            <img src="{{ Storage::disk('public')->url($partner->official_partner_logo_path) }}" alt="Logo {{ $partner->official_partner_name ?: $partner->name }}" class="h-12 w-20 rounded object-contain">
                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="remove_official_partner_logo" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Hapus logo saat ini
                            </label>
                        </div>
                    @endif
                    @error('official_partner_logo')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('tenants.official-partners.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</x-app-layout>
