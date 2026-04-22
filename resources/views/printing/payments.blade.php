<x-app-layout title="Pembayaran Percetakan">
    <h1 class="mb-4 text-2xl font-semibold">Pembayaran Order Percetakan</h1>
    <div class="rounded-xl border bg-white p-4 mb-4">
        <form method="GET" class="flex gap-2 items-end">
            <div>
                <label class="text-xs text-gray-500">Filter Order</label>
                <select name="order_id" class="rounded border-gray-300 text-sm"><option value="">Semua order</option>@foreach($orders as $order)<option value="{{ $order->id }}" @selected((string)$selectedOrderId === (string)$order->id)>{{ $order->code }} - {{ $order->customer?->name ?? 'Umum' }}</option>@endforeach</select>
            </div>
            <button class="rounded bg-gray-900 px-3 py-2 text-sm text-white">Filter</button>
        </form>
    </div>
    <div class="rounded-xl border bg-white p-4 overflow-x-auto">
        <table class="min-w-full text-sm"><thead><tr><th class="text-left">Tanggal</th><th>Order</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Nominal</th></tr></thead><tbody>
            @foreach($payments as $payment)
                <tr class="border-t"><td class="py-2">{{ optional($payment->payment_date)->format('d/m/Y') }}</td><td><a class="text-blue-600" href="{{ route('printing.show', $payment->order) }}">{{ $payment->order?->code }}</a></td><td>{{ $payment->order?->customer?->name ?? '-' }}</td><td>{{ $payment->payment_method }}</td><td class="text-right">Rp {{ number_format($payment->amount,0,',','.') }}</td></tr>
            @endforeach
        </tbody></table>
        <div class="mt-3">{{ $payments->links() }}</div>
    </div>
</x-app-layout>
