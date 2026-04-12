<x-app-layout title="Daftar Service">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Service</h1>
            <p class="text-gray-600">Pantau progres service dan status terbaru.</p>
        </div>
        <a href="{{ route('services.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
            ➕
            <span>Service Baru</span>
        </a>
    </div>

    <form action="{{ route('services.index') }}" method="GET" class="mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-52">
                <label for="service-status" class="sr-only">Filter status</label>
                <select
                    id="service-status"
                    name="status"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="">Semua status</option>
                    @foreach ($statuses as $serviceStatus)
                        <option value="{{ $serviceStatus }}" @selected($status === $serviceStatus)>
                            {{ ucfirst($serviceStatus) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="relative w-full sm:w-80">
                <label for="service-search" class="sr-only">Cari service</label>
                <input
                    id="service-search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Cari no. service (SVC-20240127-0001), customer, perangkat, atau serial"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    autocomplete="off"
                />
                <div
                    id="service-suggestion-box"
                    class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                ></div>
            </div>
            <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-gray-800">
                Cari
            </button>
            @if ($search || $status)
                <a href="{{ route('services.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Perangkat</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Biaya</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Waktu Masuk</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Lama Service</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Waktu Diambil</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($services as $service)
                    @php
                        $serviceDays = $service->serviceDurationDays();
                        $sparepartTotal = (float) ($service->items_sum_total ?? 0);
                        $totalCost = (float) $service->service_fee + $sparepartTotal;
                    @endphp
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $service->customer->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $service->device }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">Rp {{ number_format($totalCost, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ ucfirst($service->status) }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $service->received_at?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $serviceDays !== null ? $serviceDays . ' hari' : '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $service->picked_up_at?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 text-right">
                            <a href="{{ route('services.show', $service) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data service.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $services->links() }}
    </div>

    <script>
        (() => {
            const form = document.querySelector('form[action="{{ route('services.index') }}"]');
            const searchInput = document.getElementById('service-search');
            const suggestionBox = document.getElementById('service-suggestion-box');
            const suggestionUrl = "{{ route('services.suggestions') }}";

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

            const renderSuggestions = (services) => {
                if (!Array.isArray(services) || services.length === 0) {
                    hideSuggestionBox();

                    return;
                }

                suggestionBox.innerHTML = services.map((service) => {
                    const serviceNumber = service.service_number ?? '';
                    const customerName = service.customer_name ? ` • ${service.customer_name}` : '';
                    const serialNumber = service.serial_number ? ` • SN: ${service.serial_number}` : '';
                    const safeDevice = service.device ?? '-';

                    return `
                        <button
                            type="button"
                            class="block w-full border-b border-gray-100 px-4 py-2 text-left text-sm text-gray-700 last:border-0 hover:bg-gray-50"
                            data-service-search="${serviceNumber.replace(/"/g, '&quot;')}"
                        >
                            <div class="font-medium">${serviceNumber}</div>
                            <div class="text-xs text-gray-500">${safeDevice}${customerName}${serialNumber}</div>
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
                const target = event.target.closest('[data-service-search]');
                if (!target) {
                    return;
                }

                submitSearch(target.dataset.serviceSearch || '');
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
