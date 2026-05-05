<x-app-layout title="Detail Order Percetakan">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">{{ $order->code ?? $order->order_number }}</h1>
            <p class="text-sm text-gray-500">
                {{ $order->customer?->name ?? 'Pelanggan Umum' }} • Order {{ optional($order->order_date)->format('d M Y') ?? '-' }} • Deadline {{ optional($order->deadline)->format('d M Y') ?? '-' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('printing.orders.invoice', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Invoice</a>
            <a href="{{ route('printing.orders.receipt', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Tanda Terima</a>
            <a href="{{ route('printing.orders.edit', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Edit Order</a>
            <a href="{{ route('printing.orders.index') }}" class="rounded-lg border px-3 py-2 text-sm">Kembali</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 grid gap-3 md:grid-cols-4">
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Status Produksi</p>
            <p class="mt-1 text-lg font-semibold text-blue-700">{{ $statusLabels[$order->production_status] ?? strtoupper($order->production_status) }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Status Pembayaran</p>
            <p class="mt-1 text-lg font-semibold text-amber-700">{{ $paymentStatusLabels[$order->payment_status] ?? strtoupper($order->payment_status) }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Status Penyerahan</p>
            <p class="mt-1 text-lg font-semibold text-emerald-700">{{ $deliveryStatusLabels[$order->delivery_status] ?? strtoupper($order->delivery_status ?? '-') }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-gray-500">Sisa Tagihan</p>
            <p class="mt-1 text-lg font-semibold text-gray-900">Rp {{ number_format((float) $order->remaining_amount,0,',','.') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold text-gray-900">Ringkasan Nilai Order</h3>
                <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div>Subtotal: <span class="font-semibold">Rp {{ number_format((float) $order->subtotal,0,',','.') }}</span></div>
                    <div>Diskon: <span class="font-semibold">Rp {{ number_format((float) $order->discount,0,',','.') }}</span></div>
                    <div>Biaya Kirim: <span class="font-semibold">Rp {{ number_format((float) $order->shipping_cost,0,',','.') }}</span></div>
                    <div>Total Tagihan: <span class="font-semibold">Rp {{ number_format((float) $order->total,0,',','.') }}</span></div>
                    <div>Total Dibayar: <span class="font-semibold">Rp {{ number_format((float) $order->paid_amount,0,',','.') }}</span></div>
                    <div>Sisa Tagihan: <span class="font-semibold">Rp {{ number_format((float) $order->remaining_amount,0,',','.') }}</span></div>
                </div>
                @if($order->notes)
                    <div class="mt-3 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                        <p class="font-semibold">Catatan Order</p>
                        <p class="mt-1">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold text-gray-900">Item Pesanan</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="pb-2">Layanan</th>
                                <th class="pb-2">Spesifikasi</th>
                                <th class="pb-2">Qty</th>
                                <th class="pb-2">Harga</th>
                                <th class="pb-2">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr class="border-t">
                                    <td class="py-2">{{ $item->product?->name ?? '-' }}</td>
                                    <td class="py-2 text-xs text-gray-600">
                                        {{ $item->material?->name ?? 'Tanpa bahan' }}
                                        @if($item->size)
                                            • {{ $item->size->name }}
                                        @endif
                                        @if($item->finishing)
                                            • {{ $item->finishing->name }}
                                        @endif
                                    </td>
                                    <td class="py-2">{{ $item->qty }}</td>
                                    <td class="py-2">Rp {{ number_format((float) $item->price,0,',','.') }}</td>
                                    <td class="py-2">Rp {{ number_format((float) $item->subtotal,0,',','.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold text-gray-900">Riwayat Keuangan</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse($financialTransactions as $trx)
                        <li class="rounded-lg border p-2">
                            <p class="font-medium">{{ $trx->recorded_at?->format('d/m/Y') }} • {{ $trx->category }}</p>
                            <p>Rp {{ number_format((float) $trx->nominal,0,',','.') }}</p>
                            @if($trx->note)
                                <p class="text-xs text-gray-500">{{ $trx->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-gray-500">Belum ada transaksi keuangan.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-5">
                <div class="mb-4 flex flex-col items-start justify-between gap-2 md:flex-row md:items-center">
                    <h3 class="text-lg font-bold text-gray-900">WhatsApp Notifikasi</h3>
                    @if ($whatsappNotifications['phone'])
                        <span class="rounded-full border border-gray-200 bg-gray-100 px-3 py-1 text-xs font-medium text-gray-500">
                            {{ $whatsappNotifications['phone'] }}
                        </span>
                    @endif
                </div>

                @if (! $whatsappNotifications['phone'])
                    <p class="text-xs italic text-gray-500">Nomor HP pelanggan belum terdaftar.</p>
                @else
                    <div class="divide-y divide-gray-100">
                        @foreach ($whatsappNotifications['items'] as $item)
                            <div class="py-3 first:pt-0 last:pb-0">
                                <div class="flex flex-col items-start justify-between gap-3 md:flex-row md:items-start">
                                    <div class="flex-1">
                                        <h4 class="mb-1 text-sm font-bold text-gray-800">{{ $item['label'] }}</h4>
                                        <p class="text-xs italic leading-relaxed text-gray-500">
                                            "{{ Str::limit($item['message'], 120) }}"
                                        </p>
                                    </div>
                                    @if ($item['link'])
                                        <a href="{{ $item['link'] }}"
                                            target="_blank"
                                            class="inline-flex items-center whitespace-nowrap rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-bold text-green-700 shadow-sm transition-colors hover:bg-green-100">
                                            Kirim WA
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if(! auth()->user()?->hasRole('customer-support'))
                <div class="rounded-xl border bg-white p-5">
                    <h3 class="font-semibold">Update Alur Order</h3>
                    <p class="mt-1 text-xs text-gray-500">Status produksi ditampilkan di halaman ini. Update status produksi hanya dari modul Produksi. Jika order selesai, Anda bisa tandai sudah diambil dari sini.</p>
                    @if($order->production_status === 'selesai' && $order->delivery_status !== 'diambil')
                        <form action="{{ route('printing.orders.status', $order) }}" method="POST" class="mt-3 space-y-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="source" value="order_show">
                            <input type="hidden" name="notes" value="Status penyerahan diperbarui dari detail order: Diambil">
                            <button class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Tandai Sudah Diambil</button>
                        </form>
                    @else
                        @if($order->delivery_status === 'diambil')
                            <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-center text-sm font-semibold text-emerald-700">
                                Pesanan sudah diambil.
                            </div>
                        @else
                            <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-center text-sm font-semibold text-slate-700">
                                Status order saat ini: {{ $statusLabels[$order->production_status] ?? strtoupper($order->production_status) }}
                            </div>
                        @endif
                    @endif
                </div>

                <div class="rounded-xl border bg-white p-5">
                    <h3 class="font-semibold">Catatan Pembayaran</h3>
                    <p class="mt-1 text-xs text-gray-500">Pelunasan, hutang/piutang, dan cetak invoice dilakukan melalui menu Catatan Pembayaran.</p>
                    <div class="mt-3 grid gap-2">
                        @if($order->delivery_status === 'diambil')
                            <a href="{{ route('printing.payments.index', ['order_id' => $order->id]) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-sm font-semibold text-emerald-700 hover:bg-emerald-100">Buka Catatan Pembayaran</a>
                            <a href="{{ route('printing.invoices.index', ['search' => $order->code ?? $order->order_number]) }}" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-100">Buka Menu Cetak Invoice</a>
                        @else
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-center text-xs font-semibold text-amber-700">
                                Tombol pembayaran & invoice akan aktif setelah status penyerahan menjadi Diambil.
                            </div>
                        @endif
                    </div>
                    <ul class="mt-3 space-y-1 text-xs text-gray-600">
                        @foreach($order->payments as $payment)
                            <li>{{ $payment->payment_date?->format('d/m/Y') }} - Rp {{ number_format((float) $payment->amount,0,',','.') }} ({{ $payment->payment_method }})</li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
