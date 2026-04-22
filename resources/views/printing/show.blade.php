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
            <a href="{{ route('printing.orders.receipt', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Nota</a>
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
            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Update Alur Order</h3>
                <p class="mt-1 text-xs text-gray-500">Urutan produksi: Menunggu → Dikerjakan → Selesai.</p>
                <form action="{{ route('printing.orders.status', $order) }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    @method('PATCH')
                    <select name="production_status" class="w-full rounded-lg border-gray-300 text-sm">
                        @foreach($nextProductionStatuses as $st)
                            <option value="{{ $st }}" @selected($order->production_status===$st)>{{ $statusLabels[$st] ?? strtoupper($st) }}</option>
                        @endforeach
                    </select>
                    <select name="delivery_status" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="menunggu_pengambilan" @selected($order->delivery_status==='menunggu_pengambilan')>Menunggu Pengambilan</option>
                        <option value="diambil" @selected($order->delivery_status==='diambil')>Sudah Diambil (Cetak Invoice)</option>
                        <option value="dikirim" @selected($order->delivery_status==='dikirim')>Sudah Dikirim</option>
                    </select>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan perubahan status"></textarea>
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan Status</button>
                </form>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Catat Pembayaran</h3>
                @php($remainingAmount = (float) $order->remaining_amount)
                <form action="{{ route('printing.orders.payments.store', $order) }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <input type="number" step="0.01" min="0.01" max="{{ $remainingAmount > 0 ? $remainingAmount : 0.01 }}" name="amount" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Nominal" required @disabled($remainingAmount <= 0)>
                    <input name="payment_method" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Metode bayar (cash/transfer/qris)" required @disabled($remainingAmount <= 0)>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Keterangan" @disabled($remainingAmount <= 0)></textarea>
                    <button class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:bg-emerald-300" @disabled($remainingAmount <= 0)>Simpan Pembayaran</button>
                </form>
                @if($remainingAmount <= 0)
                    <p class="mt-2 text-xs text-emerald-700">Order sudah lunas. Form pembayaran dinonaktifkan.</p>
                @endif
                <ul class="mt-3 space-y-1 text-xs text-gray-600">
                    @foreach($order->payments as $payment)
                        <li>{{ $payment->payment_date?->format('d/m/Y') }} - Rp {{ number_format((float) $payment->amount,0,',','.') }} ({{ $payment->payment_method }})</li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">File Desain</h3>
                <form action="{{ route('printing.orders.files.store', $order) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-2">
                    @csrf
                    <input type="file" name="design_file" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="file_diterima">File diterima</option>
                        <option value="revisi">Revisi</option>
                        <option value="acc">ACC</option>
                    </select>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan"></textarea>
                    <button class="w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Upload File</button>
                </form>
                <ul class="mt-3 space-y-1 text-xs text-gray-600">
                    @foreach($order->files as $file)
                        <li>v{{ $file->version }} - {{ $file->file_name }} ({{ strtoupper($file->status) }})</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
