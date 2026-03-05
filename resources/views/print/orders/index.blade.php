<x-app-layout title="Pesanan Percetakan">
    <h1 class="mb-4 text-2xl font-semibold">Pesanan Percetakan</h1>
    <div class="mb-3 text-sm">Workflow: Order Masuk → Design → Production → Printing → Finishing → Completed</div>
    <form action="{{ route('print.orders.store') }}" method="POST" class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-4">
        @csrf
        <select name="customer_id" class="rounded border-gray-300"><option value="">Customer</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <select name="product_id" class="rounded border-gray-300" required><option value="">Produk</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
        <input name="width" type="number" step="0.01" placeholder="Lebar" class="rounded border-gray-300" required>
        <input name="height" type="number" step="0.01" placeholder="Tinggi" class="rounded border-gray-300" required>
        <select name="unit" class="rounded border-gray-300"><option>cm</option><option>mm</option><option>m</option></select>
        <input name="qty" type="number" min="1" value="1" class="rounded border-gray-300" required>
        <select name="material_id" class="rounded border-gray-300"><option value="">Material</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
        <select name="ink_profile_id" class="rounded border-gray-300"><option value="">Ink Profile</option>@foreach($inkProfiles as $i)<option value="{{ $i->id }}">{{ $i->printer_type }} - {{ $i->ink_type }}</option>@endforeach</select>
        <input name="finishing_cost" type="number" step="0.01" placeholder="Finishing cost" class="rounded border-gray-300">
        <input name="operator_cost" type="number" step="0.01" placeholder="Operator cost" class="rounded border-gray-300">
        <input name="selling_price" type="number" step="0.01" placeholder="Selling price" class="rounded border-gray-300">
        <button class="rounded bg-blue-600 px-4 py-2 text-white">Buat Order</button>
    </form>
    <div class="rounded-lg bg-white p-4 shadow">
        <table class="min-w-full text-sm">
            <tr><th>No Order</th><th>Status</th><th>Area</th><th>Material</th><th>Ink</th><th>Cost</th><th>Profit</th><th>Aksi</th></tr>
            @foreach($orders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td><td>{{ $order->status }}</td><td>{{ $order->total_area }}</td><td>{{ $order->total_material_usage }}</td><td>{{ $order->estimated_ink_usage }}</td><td>{{ $order->production_cost }}</td><td>{{ $order->profit }}</td>
                    <td>
                        <form method="POST" action="{{ route('print.orders.status', $order) }}">@csrf @method('PATCH')
                            <select name="status" class="rounded border-gray-300 text-xs">
                                @foreach(['draft','design','production','printing','finishing','completed','cancelled'] as $st)
                                    <option value="{{ $st }}" @selected($order->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <button class="rounded bg-gray-700 px-2 py-1 text-xs text-white">Update</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
</x-app-layout>
