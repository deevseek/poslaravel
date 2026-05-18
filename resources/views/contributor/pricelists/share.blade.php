<x-app-layout title="Share Pricelist" header="Share Pricelist">
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Pilih Perusahaan</h2>
            <p class="mt-1 text-sm text-slate-500">Klik nama perusahaan untuk melihat semua upload pricelist perusahaan tersebut, lalu filter datanya seperti di Pricelist Gateway.</p>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('contributor.pricelists.share', ['search' => $search, 'price_change' => $priceChange]) }}"
                    class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $selectedUserId === '' ? 'border-blue-300 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                    Semua Perusahaan
                </a>
                @foreach($users as $user)
                    <a href="{{ route('contributor.pricelists.share', ['user_id' => $user->id, 'search' => $search, 'price_change' => $priceChange]) }}"
                        class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $selectedUserId === (string) $user->id ? 'border-blue-300 bg-blue-50 text-blue-700' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                        {{ $user->name }}
                        <span class="ml-1 text-xs text-slate-500">({{ $user->uploaded_pricelists_count }})</span>
                    </a>
                @endforeach
            </div>
        </div>

        @if($selectedUser)
            <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
                <h3 class="text-sm font-semibold text-blue-900">Informasi Perusahaan</h3>
                <div class="mt-3 grid gap-3 text-sm text-blue-900 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-blue-700">Nama Perusahaan</p>
                        <p class="font-semibold">{{ $selectedUser->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-blue-700">Email</p>
                        <p class="font-semibold">{{ $selectedUser->email ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-blue-700">No. Telepon</p>
                        <p class="font-semibold">{{ $selectedUser->employee?->phone ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-blue-700">Total Upload Pricelist</p>
                        <p class="font-semibold">{{ number_format((int) $selectedUser->uploaded_pricelists_count, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('contributor.pricelists.share') }}" method="GET" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
            @if($selectedUserId !== '')
                <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
            @endif

            <input type="text" name="search" value="{{ $search }}" placeholder="Cari merk/type/sku/detail"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 sm:max-w-sm">

            <select name="price_change" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 sm:w-48">
                <option value="">Semua Perubahan Harga</option>
                <option value="UP" @selected($priceChange === 'UP')>UP</option>
                <option value="DOWN" @selected($priceChange === 'DOWN')>DOWN</option>
            </select>

            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Filter</button>
                <a href="{{ route('contributor.pricelists.share', $selectedUserId !== '' ? ['user_id' => $selectedUserId] : []) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal Upload</th>
                        <th class="px-4 py-3 text-left">Uploader</th>
                        <th class="px-4 py-3 text-left">Merk</th>
                        <th class="px-4 py-3 text-left">Type</th>
                        <th class="px-4 py-3 text-left">Detail</th>
                        <th class="px-4 py-3 text-right">Harga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pricelists as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ optional($item->created_at)->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->uploader?->name ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->importer_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->notes ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">
                                <div class="flex items-center justify-end gap-2">
                                    <span>{{ number_format((float) $item->price, 0, ',', '.') }}</span>
                                    @php
                                        // Debug: Check data
                                        $uploaderId = $item->uploaded_by_user_id;
                                        $uploaderName = $item->uploader?->name;
                                        $uploaderPhone = $item->uploader?->employee?->phone
                                            ?? data_get($fallbackPhonesByUploaderId ?? [], $uploaderId)
                                            ?? data_get($phonesByName ?? [], $uploaderName);
                                        $waPhone = $uploaderPhone ? preg_replace('/\D+/', '', $uploaderPhone) : null;
                                        if ($waPhone && str_starts_with($waPhone, '0')) {
                                            $waPhone = '62' . substr($waPhone, 1);
                                        }
                                        $waMessage = rawurlencode("Yth. Bapak/Ibu,\n\nDengan hormat,\n\nPerkenalkan kami dari " . ($storeName ?? config('app.name')) . (($storePhone ?? '') ? " (WA: " . $storePhone . ")" : '') . ".\n\nKami ingin menanyakan ketersediaan stok untuk produk berikut:\n\nNama Produk : " . ($item->product_name ?? '-') . "\nBrand/Supplier : " . ($item->importer_name ?? '-') . "\nDetail Barang : " . ($item->notes ?? '-') . "\nHarga Referensi : Rp " . number_format((float) ($item->price ?? 0), 0, ',', '.') . "\nTanggal Upload : " . (optional($item->created_at)->format('d M Y H:i') ?? '-') . "\n\nMohon informasi terkait:\n1. Stok tersedia saat ini\n2. Harga terbaru\n3. Estimasi pengiriman (jika ada)\n\nTerima kasih atas perhatian Bapak/Ibu.\n\nHormat kami,\n" . ($storeName ?? config('app.name')));
                                    @endphp
                                    @if($waPhone)
                                        <a href="https://wa.me/{{ $waPhone }}?text={{ $waMessage }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Tanya Stok
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-600">Belum ada data untuk filter saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $pricelists->links() }}
        </div>
    </div>
</x-app-layout>
