<x-app-layout title="Daftar Customer">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Customers</h1>
            <p class="text-sm text-gray-600 sm:text-base">Kelola data customer untuk transaksi dan layanan.</p>
        </div>
        @permission('customer.manage')
            <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">
                ➕
                <span>Tambah Customer</span>
            </a>
        @endpermission
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('csv_success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('csv_success') }}
        </div>
    @endif

    @if (session('csv_errors'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Beberapa baris gagal diimpor:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach (session('csv_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @permission('customer.manage')
        <div class="mb-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:mb-6">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Upload CSV/XLSX Customer</h2>
                    <p class="mt-1 text-xs text-gray-500">Format kolom: <span class="font-semibold">name</span>, <span class="font-semibold">category</span>, <span class="font-semibold">email</span>, <span class="font-semibold">phone</span>, <span class="font-semibold">address</span> (category/email/phone/address opsional).</p>
                </div>
                <div class="flex gap-2 self-start sm:self-auto">
                    <a href="{{ asset('Template_Customer.csv') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-[11px] font-semibold text-green-600 hover:bg-green-50 sm:text-xs">
                        📥 CSV
                    </a>
                    <a href="{{ asset('Template_Customer.xlsx') }}" download class="inline-flex items-center gap-1 rounded-lg border border-green-600 px-3 py-2 text-[11px] font-semibold text-green-600 hover:bg-green-50 sm:text-xs">
                        📥 XLSX
                    </a>
                </div>
            </div>
            <form action="{{ route('customers.import') }}" method="POST" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="csv" accept=".csv,.xlsx,.xls,text/csv" required class="w-full max-w-xs rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200" />
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Upload File</button>
            </form>
        </div>
    @endpermission

    <form action="{{ route('customers.index') }}" method="GET" class="mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:w-80">
                <label for="customer-search" class="sr-only">Cari customer</label>
                <input
                    id="customer-search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Cari nama, kategori, email, telepon, atau alamat"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    autocomplete="off"
                />
                <div
                    id="customer-suggestion-box"
                    class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                ></div>
            </div>
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-gray-800">
                Cari
            </button>
            @if ($search)
                <a href="{{ route('customers.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="space-y-3 sm:hidden">
        @forelse ($customers as $customer)
            <article class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ $customer->name }}</h3>
                        <p class="text-xs text-gray-500">{{ ucwords($customer->category ?? 'pelanggan biasa') }}</p>
                    </div>
                    @permission('customer.manage')
                        <a href="{{ route('customers.show', $customer) }}" class="rounded-md border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-600">
                            ⋮
                        </a>
                    @endpermission
                </div>

                <div class="mt-2 space-y-1 text-xs text-gray-600">
                    <p>{{ $customer->email ?? '-' }}</p>
                    <x-wa-link :phone="$customer->phone" class="text-gray-600" />
                    <p>{{ $customer->address ?? '-' }}</p>
                </div>

                @permission('customer.manage')
                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">Detail</a>
                        <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700">Edit</a>
                        <form action="{{ route('customers.destroy', $customer) }}" method="POST" data-confirm="Hapus customer ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700">Hapus</button>
                        </form>
                    </div>
                @endpermission
            </article>
        @empty
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-6 text-center text-sm text-gray-500 shadow-sm">
                Belum ada data customer.
            </div>
        @endforelse
    </div>

    <div class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm sm:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kategori</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Telepon</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Alamat</th>
                    @permission('customer.manage')
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                    @endpermission
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($customers as $customer)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $customer->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ ucwords($customer->category ?? 'pelanggan biasa') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $customer->email ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <x-wa-link :phone="$customer->phone" class="text-gray-600 hover:text-gray-800" />
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $customer->address ?? '-' }}</td>
                        @permission('customer.manage')
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                    <a href="{{ route('customers.print', $customer) }}" class="rounded-lg border border-amber-200 px-3 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-50">Cetak</a>
                                    <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg border border-blue-200 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                                    <form action="{{ route('customers.destroy', $customer) }}" method="POST" data-confirm="Hapus customer ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endpermission
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data customer.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $customers->links() }}
    </div>

    <script>
        (() => {
            const form = document.querySelector('form[action="{{ route('customers.index') }}"]');
            const searchInput = document.getElementById('customer-search');
            const suggestionBox = document.getElementById('customer-suggestion-box');
            const suggestionUrl = "{{ route('customers.suggestions') }}";

            if (!form || !searchInput || !suggestionBox) {
                return;
            }

            let debounceTimer = null;
            let activeFetchController = null;

            const hideSuggestionBox = () => {
                suggestionBox.classList.add('hidden');
                suggestionBox.innerHTML = '';
            };

            const submitSearch = (selectedValue) => {
                searchInput.value = selectedValue;
                hideSuggestionBox();
                form.submit();
            };

            const renderSuggestions = (customers) => {
                if (!Array.isArray(customers) || customers.length === 0) {
                    hideSuggestionBox();

                    return;
                }

                suggestionBox.innerHTML = customers.map((customer) => {
                    const phoneLabel = customer.phone ? ` • ${customer.phone}` : '';
                    const safeName = customer.name ?? '';

                    return `
                        <button
                            type="button"
                            class="block w-full border-b border-gray-100 px-4 py-2 text-left text-sm text-gray-700 last:border-0 hover:bg-gray-50"
                            data-customer-name="${safeName.replace(/"/g, '&quot;')}"
                        >
                            <span class="font-medium">${safeName}</span>
                            <span class="text-gray-500">${phoneLabel}</span>
                        </button>
                    `;
                }).join('');

                suggestionBox.classList.remove('hidden');
            };

            const fetchSuggestions = (query) => {
                if (activeFetchController) {
                    activeFetchController.abort();
                }

                activeFetchController = new AbortController();
                const params = new URLSearchParams({ query });

                fetch(`${suggestionUrl}?${params.toString()}`, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeFetchController.signal,
                })
                    .then((response) => response.ok ? response.json() : Promise.reject(response))
                    .then((payload) => {
                        renderSuggestions(payload.data ?? []);
                    })
                    .catch((error) => {
                        if (error.name === 'AbortError') {
                            return;
                        }
                        hideSuggestionBox();
                    });
            };

            searchInput.addEventListener('focus', () => {
                fetchSuggestions(searchInput.value.trim());
            });

            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    fetchSuggestions(searchInput.value.trim());
                }, 180);
            });

            suggestionBox.addEventListener('click', (event) => {
                const target = event.target.closest('[data-customer-name]');
                if (!target) {
                    return;
                }

                submitSearch(target.dataset.customerName || '');
            });

            document.addEventListener('click', (event) => {
                if (event.target === searchInput || suggestionBox.contains(event.target)) {
                    return;
                }

                hideSuggestionBox();
            });
        })();
    </script>
</x-app-layout>
