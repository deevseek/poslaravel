<x-app-layout title="Management Voucher">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Management Voucher</h1>
            <p class="text-sm text-gray-600 sm:text-base">Kelola voucher langganan dan pantau penggunaannya.</p>
        </div>
        <a href="{{ route('vouchers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">
            ➕
            <span>Tambah Voucher</span>
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    <form action="{{ route('vouchers.index') }}" method="GET" class="mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-96">
                <label for="voucher-search" class="sr-only">Cari voucher</label>
                <input id="voucher-search" name="search" type="text" value="{{ $search }}" placeholder="Cari kode, nama voucher, atau nama paket"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500" autocomplete="off" />
                <div id="voucher-suggestion-box" class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"></div>
            </div>
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-gray-800">Cari</button>
            @if ($search)
                <a href="{{ route('vouchers.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
            @endif
        </div>
    </form>

    <div class="space-y-3 sm:hidden">
        @forelse ($vouchers as $voucher)
            <article class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ $voucher->nama_voucher }}</h3>
                        <p class="text-xs text-gray-500">{{ $voucher->kode_voucher }}</p>
                    </div>
                    <span class="rounded-full px-2 py-1 text-[11px] font-semibold {{ $voucher->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600">
                    <p><span class="font-semibold">Paket:</span> {{ $voucher->paket?->name ?? 'Semua Paket' }}</p>
                    <p><span class="font-semibold">Kuota:</span> {{ $voucher->kuota_penggunaan }}</p>
                    <p><span class="font-semibold">Terpakai:</span> {{ $voucher->jumlah_terpakai }}</p>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <a href="{{ route('vouchers.edit', $voucher) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700">Edit</a>
                    <form method="POST" action="{{ route('vouchers.destroy', $voucher) }}" data-confirm="Hapus voucher ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700">Hapus</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500 shadow-sm">Belum ada data voucher.</div>
        @endforelse
    </div>

    <div class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Paket</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kuota</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Terpakai</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($vouchers as $voucher)
                    <tr>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ $voucher->kode_voucher }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $voucher->nama_voucher }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $voucher->paket?->name ?? 'Semua Paket' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $voucher->kuota_penggunaan }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $voucher->jumlah_terpakai }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $voucher->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm text-gray-600">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('vouchers.edit', $voucher) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                                <form method="POST" action="{{ route('vouchers.destroy', $voucher) }}" data-confirm="Hapus voucher ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data voucher.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $vouchers->links() }}</div>

    <script>
        (() => {
            const form = document.querySelector('form[action="{{ route('vouchers.index') }}"]');
            const searchInput = document.getElementById('voucher-search');
            const suggestionBox = document.getElementById('voucher-suggestion-box');
            const suggestionUrl = "{{ route('vouchers.suggestions') }}";
            if (!form || !searchInput || !suggestionBox) return;
            let debounceTimer = null;
            let activeFetchController = null;
            const hideSuggestionBox = () => { suggestionBox.classList.add('hidden'); suggestionBox.innerHTML = ''; };
            const submitSearch = (selectedValue) => { searchInput.value = selectedValue; hideSuggestionBox(); form.submit(); };
            const renderSuggestions = (vouchers) => {
                if (!Array.isArray(vouchers) || vouchers.length === 0) return hideSuggestionBox();
                suggestionBox.innerHTML = vouchers.map((voucher) => {
                    const safeCode = voucher.kode_voucher ?? '';
                    const safeName = voucher.nama_voucher ?? '';
                    const packageName = voucher.paket_name ? ` • ${voucher.paket_name}` : '';
                    return `<button type="button" class="block w-full border-b border-gray-100 px-4 py-2 text-left text-sm text-gray-700 last:border-0 hover:bg-gray-50" data-voucher-code="${safeCode.replace(/"/g, '&quot;')}"><span class="font-medium">${safeCode}</span><span class="text-gray-500"> • ${safeName}${packageName}</span></button>`;
                }).join('');
                suggestionBox.classList.remove('hidden');
            };
            const fetchSuggestions = (query) => {
                if (activeFetchController) activeFetchController.abort();
                activeFetchController = new AbortController();
                fetch(`${suggestionUrl}?${new URLSearchParams({ query }).toString()}`, { method: 'GET', headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: activeFetchController.signal })
                    .then((response) => response.ok ? response.json() : Promise.reject(response))
                    .then((payload) => renderSuggestions(payload.data ?? []))
                    .catch((error) => { if (error.name !== 'AbortError') hideSuggestionBox(); });
            };
            searchInput.addEventListener('focus', () => fetchSuggestions(searchInput.value.trim()));
            searchInput.addEventListener('input', () => { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => fetchSuggestions(searchInput.value.trim()), 180); });
            suggestionBox.addEventListener('click', (event) => {
                const target = event.target.closest('[data-voucher-code]');
                if (target) submitSearch(target.dataset.voucherCode || '');
            });
            document.addEventListener('click', (event) => {
                if (event.target === searchInput || suggestionBox.contains(event.target)) return;
                hideSuggestionBox();
            });
        })();
    </script>
</x-app-layout>
