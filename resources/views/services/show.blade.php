<x-app-layout :title="'Detail Service ' . $service->service_number">
    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $serviceReceivedAt = $service->received_at ?? $service->created_at;
            $serviceDays = $serviceReceivedAt
                ? $serviceReceivedAt->copy()->startOfDay()->diffInDays(now()->startOfDay())
                : null;
            
            // Hitung total sparepart
            $totalSpareparts = $service->items->sum('total');
            $grandTotal = $service->service_fee + $totalSpareparts;
        @endphp

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Informasi Service</h2>
                <p class="text-gray-500 text-sm">Detail keluhan dan pelanggan.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('services.receipt', $service) }}" class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-gray-700 border border-gray-300 shadow-sm hover:bg-gray-50">Cetak Tanda Terima</a>
                <span class="rounded-lg bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 border border-gray-300">{{ ucfirst($service->status) }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div>
                            <dt class="text-gray-400">Customer</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->customer->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Perangkat</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->device }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Model/Seri</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->model ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Serial Number</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->serial_number ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Kelengkapan</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->accessories ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Keluhan</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->complaint }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Uang Muka</dt>
                            <dd class="font-semibold text-gray-900 text-blue-600">Rp {{ number_format($service->deposit ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Biaya Jasa</dt>
                            <dd class="font-semibold text-gray-900">Rp {{ number_format($service->service_fee, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Masa Garansi</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->warranty_days }} hari</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Waktu Masuk</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->received_at?->format('d Feb Y H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Lama Service</dt>
                            <dd class="font-semibold text-gray-900">{{ $serviceDays !== null ? $serviceDays . ' hari' : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Waktu Diambil</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->picked_up_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                        <div class="md:col-span-2 pt-2 border-t border-gray-50">
                            <dt class="text-gray-400">Diagnosa Teknisi</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->diagnosis ?? '-' }}</dd>
                        </div>
                        <div class="md:col-span-2 pt-2">
                            <dt class="text-gray-400">Catatan Pengerjaan</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->notes ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-6">Tracking Log</h2>
                    <div class="relative space-y-6">
                        @forelse ($service->logs as $log)
                            <div class="flex gap-4">
                                <div class="flex-1 border-b border-gray-100 pb-4">
                                    <div class="flex items-center justify-between text-[11px] text-gray-400 mb-1">
                                        <span>{{ $log->created_at->format('d M Y H:i') }}</span>
                                        <span class="font-bold text-blue-500 uppercase">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700 font-medium">{{ $log->message }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Belum ada aktivitas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Update Diagnosa</h2>
                    
                    <form action="{{ route('services.update', $service) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Diagnosa Teknisi</label>
                            <textarea name="diagnosis" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500">{{ old('diagnosis', $service->diagnosis) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Catatan Pengerjaan</label>
                            <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $service->notes) }}</textarea>
                        </div>

                        <div class="pt-2">
                            <label class="block text-[10px] font-bold text-blue-600 uppercase mb-2">Sparepart Digunakan</label>
                            <div class="overflow-x-auto border border-gray-100 rounded-lg mb-4">
                                <table class="min-w-full text-[10px]">
                                    <thead class="bg-gray-50 border-b border-gray-100">
                                        <tr>
                                            <th class="px-2 py-2 text-left text-gray-500 font-bold uppercase">Produk</th>
                                            <th class="px-2 py-2 text-center text-gray-500 font-bold uppercase">Qty</th>
                                            <th class="px-2 py-2 text-right text-gray-500 font-bold uppercase">Harga</th>
                                            <th class="px-2 py-2 text-right text-gray-500 font-bold uppercase">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        @foreach ($service->items as $item)
                                            <tr>
                                                <td class="px-2 py-2 text-gray-900 font-medium">{{ $item->product->name }}</td>
                                                <td class="px-2 py-2 text-center">{{ $item->quantity }}</td>
                                                <td class="px-2 py-2 text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                                <td class="px-2 py-2 text-right font-bold text-blue-600">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Biaya Jasa</label>
                                <input type="number" name="service_fee" value="{{ old('service_fee', $service->service_fee) }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Masa Garansi (hari)</label>
                                <input type="number" name="warranty_days" value="{{ old('warranty_days', $service->warranty_days) }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                        </div>

                        <div class="py-4 border-t border-gray-100">
                            <p class="text-sm font-bold text-gray-900 uppercase italic">total biaya dan sparepart :</p>
                            <p class="text-2xl font-black text-gray-900">Rp {{ number_format($grandTotal, 0, ',', '.') }}</p>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow hover:bg-blue-700 transition">Simpan Diagnosa</button>
                    </form>

                    <div class="mt-4 pt-4 border-t border-dashed border-gray-200">
                         <form action="{{ route('services.items.store', $service) }}" method="POST" class="flex gap-2">
                            @csrf
                            <select name="product_id" class="flex-1 rounded-lg border-gray-300 text-[10px]">
                                <option value="">Tambah Sparepart...</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->stock }})</option>
                                @endforeach
                            </select>
                            <input type="number" name="quantity" value="1" min="1" class="w-12 rounded-lg border-gray-300 text-[10px]" />
                            <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded text-[10px] font-bold uppercase">Tambah</button>
                        </form>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Update Status</h2>
                    <form action="{{ route('services.status', $service) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Status</label>
                            <select name="status" class="w-full rounded-lg border-gray-300 text-sm font-bold">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($service->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-black px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-gray-800 transition">Perbarui Status</button>
                        
                        <div class="mt-4 text-center">
                            @if ($service->transaction)
                                <a href="{{ route('services.invoice', $service) }}" class="text-xs font-bold text-blue-600 hover:underline">Cetak Invoice #{{ $service->transaction->invoice_number }}</a>
                            @else
                                <p class="text-[10px] text-gray-400 italic">Invoice tersedia setelah transaksi</p>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Notifikasi WhatsApp</h2>
                    @if (! $whatsappNotifications['phone'])
                        <p class="text-xs text-gray-500 italic">Nomor WhatsApp tidak tersedia.</p>
                    @else
                        <div class="space-y-4 text-sm">
                            <div class="rounded-lg bg-gray-50 p-3 border border-gray-100">
                                <p class="text-[10px] font-bold text-gray-400 uppercase">Nomor Pelanggan</p>
                                <p class="font-bold text-gray-900">{{ $whatsappNotifications['phone'] }}</p>
                            </div>
                            
                            @foreach ($whatsappNotifications['items'] as $item)
                                <div class="border border-gray-100 rounded-lg overflow-hidden">
                                    <div class="flex items-center justify-between p-3 bg-white border-b border-gray-100">
                                        <p class="font-bold text-gray-900 text-xs">{{ $item['label'] }}</p>
                                        @if ($item['link'])
                                            <a href="{{ $item['link'] }}" target="_blank" class="text-[10px] bg-green-500 text-white px-2 py-1 rounded font-bold hover:bg-green-600">Kirim via WA</a>
                                        @endif
                                    </div>
                                    <div class="p-3 bg-blue-50/30">
                                        <p class="text-[11px] text-gray-600 whitespace-pre-line leading-relaxed">{{ $item['message'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
