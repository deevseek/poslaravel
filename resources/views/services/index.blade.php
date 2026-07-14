<x-app-layout title="Daftar Service">
    @inject('whatsApp', 'App\Services\WhatsAppService')
    <style>
        @media (max-width: 1024px) {
            .service-mobile-shell {
                margin: -0.5rem -0.75rem 0;
            }

            .service-mobile-shell .service-title {
                font-size: 1.5rem;
                line-height: 1.9rem;
            }
        }
    </style>

    <div class="service-mobile-shell">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <div>
            <h1 class="service-title text-2xl font-semibold text-gray-900">Service</h1>
            <p class="text-gray-600">Pantau progres service dan status terbaru.</p>
        </div>
        <a href="{{ route('services.create') }}" class="hidden lg:inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
            ➕
            <span>Service Baru</span>
        </a>
    </div>

    <div class="mb-4 flex flex-wrap gap-2 border-b border-gray-200">
        <a href="{{ route('services.index', array_filter(['search' => $search, 'status' => $status])) }}" class="border-b-2 px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'services' ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
            Daftar Service
        </a>
        @permission('service.spareparts_report')
            <a href="{{ route('services.index', array_filter(['tab' => 'spareparts', 'search' => $search, 'status' => $status, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}" class="border-b-2 px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'spareparts' ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Laporan Sparepart Digunakan
            </a>
        @endpermission
    </div>

    <form action="{{ route('services.index') }}" method="GET" class="mb-4 rounded-xl border border-gray-200 bg-white p-3 shadow-sm lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
        <input type="hidden" name="tab" value="{{ $activeTab }}" />
        <div class="flex flex-wrap items-center gap-2 lg:gap-3">
            <div class="w-full lg:order-2 lg:w-52">
                <label for="service-status" class="sr-only">Filter status</label>
                <select
                    id="service-status"
                    name="status"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="">Semua status</option>
                    @foreach ($statuses as $serviceStatus)
                        <option value="{{ $serviceStatus }}" @selected($status === $serviceStatus)>
                            {{ ucfirst($serviceStatus) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="relative w-full lg:order-1 lg:w-[26rem]">
                <label for="service-search" class="sr-only">Cari service</label>
                <input
                    id="service-search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Cari no. service (SVC-20240127-0001), customer, perangkat, atau serial"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    autocomplete="off"
                />
                <div
                    id="service-suggestion-box"
                    class="absolute z-20 mt-1 hidden max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                ></div>
            </div>
            @if ($activeTab === 'spareparts')
                <div class="w-full sm:w-auto lg:order-3">
                    <label for="date-from" class="sr-only">Tanggal awal</label>
                    <input id="date-from" type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>
                <div class="w-full sm:w-auto lg:order-4">
                    <label for="date-to" class="sr-only">Tanggal akhir</label>
                    <input id="date-to" type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>
            @endif
            <button type="submit" class="order-4 w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto lg:order-5 lg:w-auto">
                Cari
            </button>
            @if ($search || $status || $dateFrom || $dateTo)
                <a href="{{ route('services.index', $activeTab === 'spareparts' ? ['tab' => 'spareparts'] : []) }}" class="order-5 w-full rounded-lg border border-gray-200 px-4 py-2 text-center text-sm font-semibold text-gray-600 hover:bg-gray-50 sm:w-auto lg:order-6 lg:w-auto">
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

    @if ($activeTab === 'services')
    <div class="hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Perangkat</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Model/Seri</th>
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
                        $invoiceWhatsAppLink = null;
                        if ($service->transaction && filled($service->customer?->phone)) {
                            $invoicePdfUrl = \Illuminate\Support\Facades\URL::to(\Illuminate\Support\Facades\URL::signedRoute('services.invoice.pdf.public', $service, null, false));
                            $invoiceMessage = "Halo " . $service->customer->name . ",

Berikut invoice PDF untuk service " . $service->service_number . " (" . $service->transaction->invoice_number . "):
" . $invoicePdfUrl . "

Terima kasih.";
                            $invoiceWhatsAppLink = $whatsApp->buildLink($service->customer?->phone, $invoiceMessage);
                        }
                    @endphp
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $service->customer->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $service->device }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div>{{ $service->model ?: '-' }}</div>
                            <div class="text-xs text-gray-400">Seri: {{ $service->serial_number ?: '-' }}</div>
                        </td>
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
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('services.show', $service) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                @if ($service->transaction)
                                    <a href="{{ route('services.invoice', $service) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Invoice</a>
                                @endif
                                @if ($invoiceWhatsAppLink)
                                    <a href="{{ $invoiceWhatsAppLink }}" target="_blank" rel="noopener" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Kirim Invoice</a>
                                @endif
                                @if ($service->isServiceWarrantyClaimable())
                                    <a href="{{ route('warranties.show', $service->serviceWarranty) }}" class="rounded-lg bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700">Klaim Garansi</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data service.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="space-y-3 lg:hidden">
        @forelse ($services as $service)
            @php
                $sparepartTotal = (float) ($service->items_sum_total ?? 0);
                $totalCost = (float) $service->service_fee + $sparepartTotal;
                $invoiceWhatsAppLink = null;
                if ($service->transaction && filled($service->customer?->phone)) {
                    $invoicePdfUrl = \Illuminate\Support\Facades\URL::to(\Illuminate\Support\Facades\URL::signedRoute('services.invoice.pdf.public', $service, null, false));
                    $invoiceMessage = "Halo " . $service->customer->name . ",

Berikut invoice PDF untuk service " . $service->service_number . " (" . $service->transaction->invoice_number . "):
" . $invoicePdfUrl . "

Terima kasih.";
                    $invoiceWhatsAppLink = $whatsApp->buildLink($service->customer?->phone, $invoiceMessage);
                }
            @endphp
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="mb-2 flex items-start justify-between gap-3">
                    <div>
                        <p class="text-lg font-bold text-blue-700">{{ $service->service_number }}</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $service->customer->name }}</p>
                        <p class="text-xs text-gray-500">Diterima {{ $service->received_at?->format('d M Y') ?? '-' }}</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                        {{ ucfirst($service->status) }}
                    </span>
                </div>
                <div class="flex items-end justify-between gap-4 border-t border-gray-100 pt-3">
                    <div>
                        <p class="text-xs uppercase text-gray-400">Perangkat</p>
                        <p class="text-sm font-medium text-gray-700">{{ $service->device }}</p>
                        <p class="text-xs text-gray-500">Model: {{ $service->model ?: '-' }} • Seri: {{ $service->serial_number ?: '-' }}</p>
                    </div>
                    <p class="text-lg font-bold text-gray-900">Rp {{ number_format($totalCost, 0, ',', '.') }}</p>
                </div>
                <div class="mt-3 grid gap-2">
                    <a href="{{ route('services.show', $service) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-center text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                    @if ($service->transaction)
                        <a href="{{ route('services.invoice', $service) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-center text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Invoice</a>
                    @endif
                    @if ($invoiceWhatsAppLink)
                        <a href="{{ $invoiceWhatsAppLink }}" target="_blank" rel="noopener" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Kirim Invoice</a>
                    @endif
                    @if ($service->isServiceWarrantyClaimable())
                        <a href="{{ route('warranties.show', $service->serviceWarranty) }}" class="rounded-lg bg-blue-600 px-3 py-2 text-center text-xs font-semibold text-white hover:bg-blue-700">Klaim Garansi</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500">
                Belum ada data service.
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $services->links() }}
    </div>
    <a href="{{ route('services.create') }}" class="fixed bottom-20 right-4 z-30 inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xl hover:bg-blue-700 lg:hidden">
        ➕ Service Baru
    </a>
    @elseif (auth()->user()?->can('service.spareparts_report'))
        @php
            $exportParams = array_filter([
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]);
        @endphp
        <div class="mb-4 grid gap-3 md:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase text-gray-500">Total Qty</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($sparepartSummary['quantity'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase text-gray-500">Total Penjualan</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($sparepartSummary['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase text-gray-500">Total HPP</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($sparepartSummary['hpp'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase text-gray-500">Estimasi Laba</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($sparepartSummary['profit'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="mb-4 flex flex-wrap justify-end gap-2">
            <a href="{{ route('services.spareparts-report.pdf', $exportParams) }}" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-red-700">Download PDF</a>
            <a href="{{ route('services.spareparts-report.xlsx', $exportParams) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700">Download XLSX</a>
        </div>

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Service</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Sparepart</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Qty</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Subtotal</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Estimasi Laba</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($sparepartItems as $item)
                        @php
                            $hppTotal = (float) ($item->hpp ?? 0) * (int) $item->quantity;
                            $profit = (float) $item->total - $hppTotal;
                        @endphp
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $item->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                @if ($item->service)
                                    <a href="{{ route('services.show', $item->service) }}" class="font-semibold text-blue-700 hover:underline">{{ $item->service->service_number }}</a>
                                @else
                                    <span class="font-semibold text-gray-700">-</span>
                                @endif
                                <div class="text-xs text-gray-500">{{ $item->service?->device ?? '-' }} • {{ ucfirst($item->service?->status ?? '-') }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $item->service?->customer?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <div class="font-semibold text-gray-900">{{ $item->product?->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">SKU: {{ $item->product?->sku ?? '-' }} • Rp {{ number_format((float) $item->price, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-4 py-3 text-center text-sm text-gray-600">{{ number_format((int) $item->quantity, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Rp {{ number_format($profit, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada sparepart service yang digunakan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $sparepartItems->links() }}
        </div>
    @endif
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
