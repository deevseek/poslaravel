<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Progress Pesanan {{ $order->code ?? $order->order_number }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-900">
    @php
        $orderDate = $order->order_date ?? $order->created_at;
        $deadline = $order->deadline;
        $totalQty = (float) $order->items->sum('qty');
        $mainItem = $order->items->first();
    @endphp

    <main class="min-h-screen bg-slate-50 px-4 py-10">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-blue-600">Progress Pesanan Percetakan</p>
                        <h1 class="text-2xl font-semibold text-gray-900">{{ $order->code ?? $order->order_number }}</h1>
                        <p class="text-sm text-gray-500">Tanggal order: {{ $orderDate?->format('d M Y H:i') ?? '-' }}</p>
                        <p class="text-sm text-gray-500">Deadline: {{ $deadline?->format('d M Y') ?? '-' }}</p>
                    </div>
                    <div class="space-y-2 text-right">
                        <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            {{ $statusLabels[$order->production_status] ?? ucfirst($order->production_status) }}
                        </span>
                        <p class="text-xs text-gray-500">Pembayaran: {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}</p>
                        <p class="text-xs text-gray-500">Pengiriman: {{ $deliveryStatusLabels[$order->delivery_status] ?? '-' }}</p>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm text-gray-700 sm:grid-cols-2">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pelanggan</p>
                        <p class="font-semibold text-gray-900">{{ $order->customer?->name ?? 'Umum' }}</p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Layanan</p>
                        <p class="font-semibold text-gray-900">{{ $mainItem?->product?->name ?? $order->product?->name ?? '-' }}</p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Qty</p>
                        <p class="font-semibold text-gray-900">{{ rtrim(rtrim(number_format($totalQty, 2, '.', ''), '0'), '.') }}</p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Sisa Pembayaran</p>
                        <p class="font-semibold text-gray-900">Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</p>
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Catatan</p>
                        <p class="font-medium text-gray-900">{{ $order->notes ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Riwayat Progress</h2>
                <div class="mt-4 space-y-4">
                    @forelse ($order->statusLogs as $log)
                        <div class="flex gap-3">
                            <div class="mt-1 h-2.5 w-2.5 rounded-full bg-blue-600"></div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900">{{ $deliveryStatusLabels[$log->status] ?? $statusLabels[$log->status] ?? ucfirst(str_replace('_', ' ', $log->status)) }}</p>
                                <p class="text-sm text-gray-600">{{ $log->notes ?? '-' }}</p>
                                <div class="text-xs text-gray-500">
                                    <span>{{ $log->created_at?->format('d M Y H:i') }}</span>
                                    @if ($log->creator)
                                        <span>• {{ $log->creator->name }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada catatan progress.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5 text-sm text-blue-900">
                <p class="font-semibold">Butuh bantuan?</p>
                <p class="text-blue-700">
                    Hubungi kami di
                    <x-wa-link :phone="$store['phone'] ?? null" class="text-blue-700 underline" fallback="kontak toko" />
                    dengan menyertakan nomor pesanan <strong>{{ $order->code ?? $order->order_number }}</strong>.
                </p>
            </div>
        </div>
    </main>
</body>
</html>
