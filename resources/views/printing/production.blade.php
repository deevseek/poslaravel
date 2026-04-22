<x-app-layout title="Produksi Percetakan">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Produksi Percetakan</h1>
    </div>
    <form method="GET" class="mb-4 flex gap-2">
        <select name="status" class="rounded-lg border-gray-300 text-sm"><option value="">Semua status</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected($status===$st)>{{ strtoupper($st) }}</option>@endforeach</select>
        <button class="rounded-lg bg-gray-900 px-3 text-sm text-white">Filter</button>
    </form>
    <div class="rounded-xl border bg-white p-4 overflow-x-auto">
        <table class="min-w-full text-sm"><thead><tr><th class="text-left">Order</th><th>Pelanggan</th><th>Status</th><th>Update</th></tr></thead><tbody>
            @foreach($orders as $order)
                <tr class="border-t"><td class="py-2">{{ $order->code }}</td><td>{{ $order->customer?->name ?? 'Umum' }}</td><td>{{ $order->production_status }}</td><td><form method="POST" action="{{ route('printing.orders.status',$order) }}" class="flex gap-2">@csrf @method('PATCH')<select name="production_status" class="rounded border-gray-300 text-xs">@foreach($statuses as $st)<option value="{{ $st }}" @selected($order->production_status===$st)>{{ $st }}</option>@endforeach</select><button class="text-blue-600 text-xs">Simpan</button></form></td></tr>
            @endforeach
        </tbody></table>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
