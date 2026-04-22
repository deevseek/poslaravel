<x-app-layout title="Detail Order Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">{{ $order->code ?? $order->order_number }}</h1>
            <p class="text-sm text-gray-500">{{ $order->customer?->name ?? 'Pelanggan Umum' }} • Deadline: {{ optional($order->deadline)->format('d M Y') ?? '-' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('printing.orders.invoice', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Invoice</a>
            <a href="{{ route('printing.orders.receipt', $order) }}" class="rounded-lg border px-3 py-2 text-sm">Nota</a>
            <a href="{{ route('printing.orders.index') }}" class="rounded-lg border px-3 py-2 text-sm">Kembali</a>
        </div>
    </div>

    @if (session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Ringkasan Keuangan</h3>
                <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                    <div>Total Tagihan: <span class="font-semibold">Rp {{ number_format($order->total,0,',','.') }}</span></div>
                    <div>Total Dibayar: <span class="font-semibold">Rp {{ number_format($order->paid_amount,0,',','.') }}</span></div>
                    <div>Sisa Tagihan: <span class="font-semibold">Rp {{ number_format($order->remaining_amount,0,',','.') }}</span></div>
                    <div>Status Bayar: <span class="font-semibold uppercase">{{ $order->payment_status }}</span></div>
                    <div>Status Produksi: <span class="font-semibold uppercase">{{ $order->production_status }}</span></div>
                    <div>Status Pengiriman: <span class="font-semibold uppercase">{{ $order->delivery_status }}</span></div>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Item Pesanan</h3>
                <table class="mt-3 min-w-full text-sm"><thead><tr class="text-left text-gray-500"><th>Layanan</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>
                    @foreach($order->items as $item)
                        <tr class="border-t"><td class="py-2">{{ $item->product?->name ?? '-' }}</td><td>{{ $item->qty }}</td><td>Rp {{ number_format($item->price,0,',','.') }}</td><td>Rp {{ number_format($item->subtotal,0,',','.') }}</td></tr>
                    @endforeach
                </tbody></table>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Riwayat Transaksi Keuangan</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse($financialTransactions as $trx)
                        <li class="border rounded-lg p-2">{{ $trx->recorded_at?->format('d/m/Y') }} - {{ $trx->category }} - Rp {{ number_format($trx->nominal,0,',','.') }} <span class="text-gray-500">({{ $trx->note }})</span></li>
                    @empty
                        <li class="text-gray-500">Belum ada transaksi keuangan.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Update Status Produksi</h3>
                <form action="{{ route('printing.orders.status', $order) }}" method="POST" class="mt-3 space-y-2">@csrf @method('PATCH')
                    <select name="production_status" class="w-full rounded-lg border-gray-300 text-sm">@foreach($statuses as $st)<option value="{{ $st }}" @selected($order->production_status===$st)>{{ strtoupper($st) }}</option>@endforeach</select>
                    <select name="delivery_status" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="menunggu_pengambilan" @selected($order->delivery_status==='menunggu_pengambilan')>MENUNGGU PENGAMBILAN</option>
                        <option value="diambil" @selected($order->delivery_status==='diambil')>DIAMBIL (CETAK INVOICE)</option>
                    </select>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan status"></textarea>
                    <button class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Update</button>
                </form>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">Pembayaran</h3>
                <form action="{{ route('printing.orders.payments.store', $order) }}" method="POST" class="mt-3 space-y-2">@csrf
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <input type="number" step="0.01" min="0.01" name="amount" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Nominal" required>
                    <input name="payment_method" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Metode bayar" required>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Keterangan"></textarea>
                    <button class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Simpan Pembayaran</button>
                </form>
                <ul class="mt-3 space-y-1 text-xs text-gray-600">@foreach($order->payments as $payment)<li>{{ $payment->payment_date?->format('d/m/Y') }} - Rp {{ number_format($payment->amount,0,',','.') }} ({{ $payment->payment_method }})</li>@endforeach</ul>
            </div>

            <div class="rounded-xl border bg-white p-5">
                <h3 class="font-semibold">File Desain</h3>
                <form action="{{ route('printing.orders.files.store', $order) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-2">@csrf
                    <input type="file" name="design_file" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <select name="status" class="w-full rounded-lg border-gray-300 text-sm"><option value="file_diterima">File diterima</option><option value="revisi">Revisi</option><option value="acc">ACC</option></select>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan"></textarea>
                    <button class="w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Upload File</button>
                </form>
                <ul class="mt-3 space-y-1 text-xs text-gray-600">@foreach($order->files as $file)<li>v{{ $file->version }} - {{ $file->file_name }} ({{ $file->status }})</li>@endforeach</ul>
            </div>
        </div>
    </div>
</x-app-layout>
