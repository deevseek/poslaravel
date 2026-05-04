<x-app-layout title="Pesanan Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Daftar Pesanan Percetakan</h1>
            <p class="text-sm text-gray-500">Tampilan tabel dibuat seperti referensi screenshot: fokus pada invoice, daftar pesanan, deadline, dan CS.</p>
        </div>
        <a href="{{ route('printing.orders.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Tambah Pesanan</a>
    </div>

    <form method="GET" class="mb-4 grid gap-2 rounded-xl border bg-white p-3 md:grid-cols-6">
        <select name="per_page" class="rounded-lg border-gray-300 text-sm">
            @foreach([10, 20, 50, 100] as $size)
                <option value="{{ $size }}" @selected($perPage === $size)>Show {{ $size }}</option>
            @endforeach
        </select>
        <input name="search" value="{{ $search }}" placeholder="Cari invoice / pelanggan" class="rounded-lg border-gray-300 text-sm">
        <select name="status" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status produksi</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" @selected($status===$st)>{{ $statusLabels[$st] ?? strtoupper($st) }}</option>
            @endforeach
        </select>
        <select name="payment_status" class="rounded-lg border-gray-300 text-sm">
            <option value="">Semua status pembayaran</option>
            @foreach($paymentStatuses as $st)
                <option value="{{ $st }}" @selected($paymentStatus===$st)>{{ $paymentStatusLabels[$st] ?? strtoupper($st) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-gray-900 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
        <a href="{{ route('printing.orders.index') }}" class="inline-flex items-center justify-center rounded-lg border py-2 text-sm font-semibold text-gray-700">Reset</a>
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
                        <th class="px-4 py-3">Status Produksi</th>
                        <th class="px-4 py-3">Status Pengambilan</th>
                        <th class="px-4 py-3">Daftar Pesanan</th>
                        <th class="px-4 py-3">Nama File Desain</th>
                        <th class="px-4 py-3">Deadline</th>
                        <th class="px-4 py-3">CS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t align-top">
                            <td class="px-4 py-3 text-center text-sm text-gray-700">
                                {{ ($orders->currentPage() - 1) * $orders->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a class="inline-flex items-center rounded border bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-200" href="{{ route('printing.show',$order) }}">
                                        <i class="fas fa-list-ul mr-1"></i> Detail
                                    </a>
                                    @if(auth()->user()?->hasRole(['admin', 'owner']))
                                        <form action="{{ route('printing.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus order ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center rounded border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                <i class="fas fa-trash-alt mr-1"></i> Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <a class="font-medium text-blue-600 hover:underline" href="{{ route('printing.show',$order) }}">
                                    {{ $order->code ?? $order->order_number ?? '-' }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $order->customer?->name ?? 'Umum' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                {{ optional($order->order_date)->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                @php
                                    $currentStatus = (string) ($order->production_status ?? 'pending');
                                    $statusMeta = match ($currentStatus) {
                                        'pending' => ['class' => 'bg-gray-100 text-gray-700 border-gray-200'],
                                        'queued' => ['class' => 'bg-indigo-100 text-indigo-700 border-indigo-200'],
                                        'in_progress' => ['class' => 'bg-blue-100 text-blue-700 border-blue-200'],
                                        'completed' => ['class' => 'bg-green-100 text-green-700 border-green-200'],
                                        'delivered' => ['class' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
                                        'canceled', 'cancelled' => ['class' => 'bg-red-100 text-red-700 border-red-200'],
                                        default => ['class' => 'bg-amber-100 text-amber-700 border-amber-200'],
                                    };
                                @endphp
                                <span class="inline-flex rounded-full border px-2 py-1 text-xs font-semibold {{ $statusMeta['class'] }}">
                                    {{ $statusLabels[$currentStatus] ?? strtoupper(str_replace('_', ' ', $currentStatus)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                @php
                                    $deliveryStatus = (string) ($order->delivery_status ?? 'menunggu_pengambilan');
                                    $deliveryMeta = $deliveryStatus === 'diambil'
                                        ? ['class' => 'bg-emerald-100 text-emerald-700 border-emerald-200']
                                        : ['class' => 'bg-gray-100 text-gray-700 border-gray-200'];
                                @endphp
                                <span class="inline-flex rounded-full border px-2 py-1 text-xs font-semibold {{ $deliveryMeta['class'] }}">
                                    {{ $deliveryStatusLabels[$deliveryStatus] ?? strtoupper(str_replace('_', ' ', $deliveryStatus)) }}
                                </span>
                            </td>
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
                            <td class="px-4 py-3 text-gray-800">
                                {{ $order->creator?->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-6 text-center text-gray-500">Belum ada order.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t px-4 py-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
