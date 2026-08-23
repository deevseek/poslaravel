@extends('layouts.app')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Riwayat Pembelian</h1>
            <p class="text-gray-600">Pantau pembelian dari supplier dan status pembayarannya.</p>
        </div>

        @permission('purchase.create')
            <a href="{{ route('purchases.create') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:px-4">
                <span class="text-base leading-none">+</span>
                <span class="hidden sm:inline">Tambah Pembelian</span>
                <span class="sm:hidden">Tambah</span>
            </a>
        @endpermission
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 mb-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat Pembelian</h2>
            </div>
            <form method="GET" action="{{ route('purchases.index') }}" class="grid gap-3 md:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600">Cari</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Invoice, supplier, produk, atau serial number"
                        class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Supplier</label>
                    <select name="supplier_id"
                        class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <option value="">Semua Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Status</label>
                    <select name="payment_status"
                        class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <option value="">Semua Status</option>
                        <option value="{{ \App\Models\Purchase::STATUS_PAID }}" @selected(request('payment_status') === \App\Models\Purchase::STATUS_PAID)>
                            Lunas
                        </option>
                        <option value="{{ \App\Models\Purchase::STATUS_DEBT }}" @selected(request('payment_status') === \App\Models\Purchase::STATUS_DEBT)>
                            Hutang
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Dari</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                            class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600">Sampai</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                            class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 md:col-span-5 md:flex md:items-end">
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                        Terapkan
                    </button>
                    <a href="{{ route('purchases.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="space-y-3 md:hidden">
            @forelse ($purchases as $purchase)
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">{{ $purchase->invoice_number }}</p>
                            <p class="text-xs text-gray-500">{{ $purchase->purchase_date->format('d M Y') }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $purchase->supplier->name }}</p>
                        </div>
                        <div class="text-right">
                            <span class="rounded-full px-2 py-1 text-[11px] font-semibold {{ $purchase->payment_status === \App\Models\Purchase::STATUS_PAID ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                {{ $purchase->payment_status === \App\Models\Purchase::STATUS_PAID ? 'Lunas' : 'Hutang' }}
                            </span>
                            <p class="mt-2 text-sm font-semibold text-gray-900">Rp {{ number_format($purchase->total_amount, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <ul class="mt-3 space-y-1 text-xs text-gray-600">
                        @foreach ($purchase->items as $item)
                            <li>• {{ $item->product->name }} ({{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }})</li>
                        @endforeach
                    </ul>

                    <div class="mt-3 space-y-2">
                        @if ($purchase->payment_status === \App\Models\Purchase::STATUS_DEBT)
                            @permission('purchase.approve')
                                <form action="{{ route('purchases.settle-debt', $purchase) }}" method="POST"
                                    data-confirm="Yakin ingin melunasi hutang pembelian ini?">
                                    @csrf
                                    <input type="hidden" name="recorded_at" value="{{ now()->toDateString() }}">
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-lg border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 shadow-sm transition hover:bg-green-100">
                                        Lunasi Hutang
                                    </button>
                                </form>
                            @endpermission
                        @endif

                        @permission('purchase.delete')
                            <form action="{{ route('purchases.destroy', $purchase) }}" method="POST"
                                data-confirm="Yakin ingin menghapus pembelian ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-100">
                                    Hapus
                                </button>
                            </form>
                        @endpermission
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-500">
                    Belum ada data.
                </div>
            @endforelse
        </div>

        <div class="hidden overflow-hidden rounded-lg border border-gray-100 md:block">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Item</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ $purchase->invoice_number }}</td>
                            <td class="px-6 py-4 text-sm text-gray-700">{{ $purchase->purchase_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-gray-700">{{ $purchase->supplier->name }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $purchase->payment_status === \App\Models\Purchase::STATUS_PAID ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                    {{ $purchase->payment_status === \App\Models\Purchase::STATUS_PAID ? 'Lunas' : 'Hutang' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900">Rp {{ number_format($purchase->total_amount, 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <ul class="list-disc space-y-1 pl-4">
                                    @foreach ($purchase->items as $item)
                                        <li>{{ $item->product->name }} ({{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }})</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <div class="flex flex-col gap-2">
                                    @if ($purchase->payment_status === \App\Models\Purchase::STATUS_DEBT)
                                        @permission('purchase.approve')
                                            <form action="{{ route('purchases.settle-debt', $purchase) }}" method="POST"
                                                data-confirm="Yakin ingin melunasi hutang pembelian ini?">
                                                @csrf
                                                <input type="hidden" name="recorded_at" value="{{ now()->toDateString() }}">
                                                <button type="submit"
                                                    class="inline-flex w-full items-center justify-center rounded-lg border border-green-200 bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 shadow-sm transition hover:bg-green-100">
                                                    Lunasi Hutang
                                                </button>
                                            </form>
                                        @endpermission
                                    @endif

                                    @permission('purchase.delete')
                                        <form action="{{ route('purchases.destroy', $purchase) }}" method="POST"
                                            data-confirm="Yakin ingin menghapus pembelian ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    @endpermission
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $purchases->links() }}
        </div>
    </div>
@endsection
