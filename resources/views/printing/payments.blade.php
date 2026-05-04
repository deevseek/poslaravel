<x-app-layout title="Pembayaran Percetakan">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Catatan Pembayaran Order Percetakan</h1>
            <p class="text-sm text-gray-600">Kelola pelunasan/hutang dan cetak invoice melalui modul ini.</p>
        </div>
    </div>

    <div class="mb-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr_auto] md:items-end">
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Filter Order</label>
                <select name="order_id" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Semua order</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->id }}" @selected((string)$selectedOrderId === (string)$order->id)>{{ $order->code }} - {{ $order->customer?->name ?? 'Umum' }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
        </form>
    </div>

    @if($selectedOrder)
        @php($remaining = (float) $selectedOrder->remaining_amount)
        <div class="mb-4 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-gray-900">Order {{ $selectedOrder->code }}</h2>
                <a href="{{ route('printing.orders.invoice', $selectedOrder) }}" target="_blank" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">Cetak Invoice</a>
            </div>
            <p class="mb-3 text-xs text-gray-600">Sisa tagihan: <span class="font-semibold text-gray-900">Rp {{ number_format($remaining,0,',','.') }}</span></p>

            <div class="grid gap-3 md:grid-cols-2">
                <form action="{{ route('printing.orders.payments.store', $selectedOrder) }}" method="POST" class="space-y-2 rounded-lg border p-3">
                    @csrf
                    <p class="text-sm font-semibold text-gray-900">Catat Pelunasan/Pembayaran</p>
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm" required>
                    <input type="number" step="0.01" min="0.01" max="{{ $remaining > 0 ? $remaining : 0.01 }}" name="amount" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Nominal" required @disabled($remaining <= 0)>
                    <input name="payment_method" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Metode bayar (cash/transfer/qris)" required @disabled($remaining <= 0)>
                    <textarea name="notes" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Catatan pembayaran" @disabled($remaining <= 0)></textarea>
                    <button class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:bg-emerald-300" @disabled($remaining <= 0)>Simpan Pembayaran</button>
                </form>

                <form action="{{ route('printing.orders.mark-debt', $selectedOrder) }}" method="POST" class="space-y-2 rounded-lg border p-3">
                    @csrf
                    <p class="text-sm font-semibold text-gray-900">Tandai Hutang / Piutang</p>
                    <p class="text-xs text-gray-600">Gunakan opsi ini jika order diserahkan namun belum lunas.</p>
                    <button class="w-full rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:bg-amber-300" @disabled($remaining <= 0)>Tandai sebagai Hutang/Piutang</button>
                    @if($remaining <= 0)
                        <img src="{{ asset('images/lunas-stamp.svg') }}" alt="LUNAS" class="mx-auto w-full max-w-md">
                    @endif
                </form>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Order</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Pelanggan</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Metode</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($payments as $payment)
                        <tr>
                            <td class="px-4 py-3 text-gray-700">{{ optional($payment->payment_date)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3"><a class="font-semibold text-blue-600 hover:underline" href="{{ route('printing.show', $payment->order) }}">{{ $payment->order?->code }}</a></td>
                            <td class="px-4 py-3 text-gray-700">{{ $payment->order?->customer?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $payment->payment_method }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">Rp {{ number_format($payment->amount,0,',','.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-100 px-5 py-3">{{ $payments->links() }}</div>
    </div>
</x-app-layout>
