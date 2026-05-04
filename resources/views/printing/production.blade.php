<x-app-layout title="Produksi Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Produksi Percetakan</h1>
            <p class="text-sm text-gray-600">Tampilan produksi menampilkan data pesanan percetakan yang masih proses (menunggu / dikerjakan).</p>
        </div>
    </div>

    <form method="GET" class="mb-4 grid gap-2 rounded-xl border bg-white p-3 md:grid-cols-5">
        <select name="per_page" class="rounded-lg border-gray-300 text-sm">
            @foreach([10, 20, 50, 100] as $size)
                <option value="{{ $size }}" @selected($perPage === $size)>Show {{ $size }}</option>
            @endforeach
        </select>
        <input name="search" value="{{ $search }}" placeholder="Cari invoice / pelanggan" class="rounded-lg border-gray-300 text-sm">
        <select name="status" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status produksi</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" @selected($status === $st)>{{ $statusLabels[$st] ?? strtoupper($st) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
        <a href="{{ route('printing.production.index') }}" class="inline-flex items-center justify-center rounded-lg border py-2 text-sm font-semibold text-gray-700">Reset</a>
    </form>

    <div class="overflow-hidden rounded-xl border bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-bold uppercase text-gray-700">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Tanggal Order</th>
                        <th class="px-4 py-3">Daftar Pesanan</th>
                        <th class="px-4 py-3">Nama File Desain</th>
                        <th class="px-4 py-3">Deadline</th>
                        <th class="px-4 py-3">CS</th>
                        <th class="px-4 py-3">Status Produksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t align-top">
                            <td class="px-4 py-3 text-center text-sm text-gray-700">
                                {{ ($orders->currentPage() - 1) * $orders->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col items-start gap-2">
                                    <a class="inline-flex items-center rounded border bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-200" href="{{ route('printing.show', $order) }}">
                                        <i class="fas fa-list-ul mr-1"></i> Detail
                                    </a>
                                    <form method="POST" action="{{ route('printing.orders.status', $order) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="source" value="production_module">
                                        <select name="production_status" class="rounded-lg border-gray-300 text-xs">
                                            @foreach($statuses as $st)
                                                <option value="{{ $st }}" @selected($order->production_status === $st)>{{ $statusLabels[$st] ?? strtoupper($st) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Simpan</button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <a class="font-medium text-blue-600 hover:underline" href="{{ route('printing.show', $order) }}">
                                    {{ $order->code ?? $order->order_number ?? '-' }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-gray-800">{{ $order->customer?->name ?? 'Umum' }}</td>
                            <td class="px-4 py-3 text-gray-800">{{ optional($order->order_date)->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-800">
                                @forelse($order->items as $item)
                                    @php
                                        $priority = strtolower((string) ($item->priority ?? 'normal'));
                                        $priorityMeta = match ($priority) {
                                            'vip' => ['icon' => '👑', 'label' => 'VIP', 'class' => 'bg-purple-100 text-purple-700 border-purple-200'],
                                            'urgent' => ['icon' => '⚡', 'label' => 'Urgent', 'class' => 'bg-red-100 text-red-700 border-red-200'],
                                            'cepat' => ['icon' => '🚀', 'label' => 'Cepat', 'class' => 'bg-amber-100 text-amber-700 border-amber-200'],
                                            default => ['icon' => '🕒', 'label' => 'Normal', 'class' => 'bg-gray-100 text-gray-700 border-gray-200'],
                                        };
                                    @endphp
                                    <div class="mb-1">
                                        - {{ $item->product?->name ?? 'Item Pesanan' }}
                                        <span class="ml-2 inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-medium {{ $priorityMeta['class'] }}">
                                            <span aria-hidden="true">{{ $priorityMeta['icon'] }}</span>
                                            <span>{{ $priorityMeta['label'] }}</span>
                                        </span>
                                    </div>
                                @empty
                                    <div>- {{ $order->product?->name ?? 'Pesanan Percetakan' }}</div>
                                @endforelse
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                @php
                                    $designFileFromItems = $order->items
                                        ->pluck('order_name')
                                        ->filter(fn ($name) => filled($name))
                                        ->values();
                                    $designFileFallback = $order->files->firstWhere('notes', 'Upload saat create order')?->file_name
                                        ?? $order->files->first()?->file_name;
                                @endphp

                                @if($designFileFromItems->isNotEmpty())
                                    @foreach($designFileFromItems as $designFileName)
                                        <div class="mb-1">- {{ $designFileName }}</div>
                                    @endforeach
                                @else
                                    {{ $designFileFallback ?: '-' }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php($deadline = $order->deadline)
                                @if($deadline && $deadline->isToday())
                                    <div class="font-medium text-amber-600">{{ $deadline->format('d/m/Y') }}</div>
                                @elseif($deadline && $deadline->isPast())
                                    <div class="font-medium text-red-600">{{ $deadline->format('d/m/Y') }}</div>
                                    <div class="text-xs text-red-600">~ {{ $deadline->diffForHumans() }}</div>
                                @elseif($deadline)
                                    <div class="font-medium text-gray-800">{{ $deadline->format('d/m/Y') }}</div>
                                    <div class="text-xs text-gray-500">{{ $deadline->diffForHumans() }}</div>
                                @else
                                    <div class="text-gray-500">-</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-800">{{ $order->creator?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    {{ $statusLabels[$order->production_status] ?? strtoupper($order->production_status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-6 text-center text-gray-500">Belum ada order produksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t px-4 py-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
