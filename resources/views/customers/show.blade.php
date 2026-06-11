<x-app-layout title="Detail Customer">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detail Customer</h1>
            <p class="text-gray-600">Informasi lengkap customer.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('customers.print', $customer) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Cetak Alamat</a>
            <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Edit</a>
        </div>
    </div>

    @php
        $formatCurrency = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    @endphp

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
        <div>
            <p class="text-xs uppercase text-gray-500">Nama</p>
            <p class="text-lg font-semibold text-gray-900">{{ $customer->name }}</p>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <p class="text-xs uppercase text-gray-500">Kategori Pelanggan</p>
                <p class="text-sm text-gray-800">{{ ucwords($customer->category ?? 'pelanggan biasa') }}</p>
            </div>
            <div>
                <p class="text-xs uppercase text-gray-500">Email</p>
                <p class="text-sm text-gray-800">{{ $customer->email ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase text-gray-500">Telepon</p>
                <x-wa-link :phone="$customer->phone" class="text-sm text-gray-800" />
            </div>
        </div>
        <div>
            <p class="text-xs uppercase text-gray-500">Alamat</p>
            <p class="text-sm text-gray-800 whitespace-pre-line">{{ $customer->address ?? '-' }}</p>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <a href="{{ route('customers.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Kembali</a>
            <form action="{{ route('customers.destroy', $customer) }}" method="POST" data-confirm="Hapus customer ini?">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus</button>
            </form>
        </div>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat Service</h2>
                <p class="text-sm text-gray-500">Daftar service yang pernah dilakukan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">No. Service</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Perangkat</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($services as $service)
                            @php
                                $serviceItemsTotal = (float) ($service->items_sum_total ?? 0);
                                $serviceTotal = (float) $service->service_fee + $serviceItemsTotal;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">
                                    <a href="{{ route('services.show', $service) }}" class="text-blue-600 hover:text-blue-700">
                                        {{ $service->service_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    <div class="font-medium">{{ $service->device }}</div>
                                    <div class="text-xs text-gray-400">{{ $service->model ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">{{ ucfirst($service->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $formatCurrency($serviceTotal) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-4 text-center text-gray-500">Belum ada service untuk customer ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat Pembelian</h2>
                <p class="text-sm text-gray-500">Ringkasan transaksi pembelian produk.</p>
            </div>
            <div class="space-y-4">
                @forelse ($transactions as $transaction)
                    <div class="rounded-lg border border-gray-100 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-gray-900">
                                    {{ $transaction->invoice_number ?? 'Invoice #' . $transaction->id }}
                                </p>
                                <p class="text-xs text-gray-500">{{ $transaction->created_at?->format('d M Y H:i') ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-gray-900">{{ $formatCurrency($transaction->total) }}</p>
                                <p class="text-xs text-gray-500">{{ ucfirst($transaction->payment_method ?? 'tunai') }}</p>
                            </div>
                        </div>
                        <div class="mt-3">
                            <p class="text-xs font-semibold uppercase text-gray-400">Produk</p>
                            <ul class="mt-2 space-y-1 text-sm text-gray-700">
                                @forelse ($transaction->items as $item)
                                    <li class="flex justify-between gap-2">
                                        <span>
                                            {{ $item->productDisplayName('Produk tidak dikenal') }}
                                            <span class="text-xs text-gray-400">x{{ $item->quantity }}</span>
                                        </span>
                                        <span>{{ $formatCurrency($item->total) }}</span>
                                    </li>
                                @empty
                                    <li class="text-sm text-gray-500">Tidak ada item transaksi.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-gray-500">
                        Belum ada transaksi pembelian untuk customer ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
