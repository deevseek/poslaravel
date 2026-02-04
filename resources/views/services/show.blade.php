<x-app-layout :title="'Detail Service ' . $service->service_number">
    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 border border-red-200">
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
            
            $totalSpareparts = $service->items->sum('total');
            $grandTotal = $service->service_fee + $totalSpareparts;
        @endphp

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Informasi Service</h2>
                <p class="text-gray-500 text-sm">Kelola detail perbaikan dan data pelanggan.</p>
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
                            <dd class="font-semibold text-gray-900 italic text-red-600">"{{ $service->complaint }}"</dd>
                        </div>
                        <div class="pt-2 border-t border-gray-50">
                            <dt class="text-gray-400">Uang Muka</dt>
                            <dd class="font-bold text-blue-600">Rp {{ number_format($service->deposit ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div class="pt-2 border-t border-gray-50">
                            <dt class="text-gray-400">Masa Garansi</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->warranty_days }} hari</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Waktu Masuk</dt>
                            <dd class="font-semibold text-gray-900">{{ $service->received_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Lama Service</dt>
                            <dd class="font-semibold text-gray-900 text-orange-600">{{ $serviceDays !== null ? $serviceDays . ' hari pengerjaan' : '-' }}</dd>
                        </div>
                        <div class="md:col-span-2 pt-4 border-t border-gray-100">
                            <dt class="text-gray-400 uppercase text-[10px] font-bold mb-1">Diagnosa Teknisi Akhir</dt>
                            <dd class="text-gray-900 font-medium bg-gray-50 p-3 rounded-lg border border-gray-100">{{ $service->diagnosis ?? 'Belum ada diagnosa.' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-6">Tracking Log</h2>
                    <div class="space-y-4">
                        @forelse ($service->logs as $log)
                            <div class="flex gap-4">
                                <div class="flex-1 border-b border-gray-50 pb-3">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="text-gray-400">{{ $log->created_at->format('d M Y H:i') }}</span>
                                        <span class="font-bold text-blue-500 uppercase">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700">{{ $log->message }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 italic">Belum ada riwayat aktivitas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm overflow-hidden">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Update Pengerjaan</h2>
                    
                    <form action="{{ route('services.update', $service) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Diagnosa Teknisi</label>
                            <textarea name="diagnosis" rows="2" placeholder="Input hasil diagnosa..." class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500">{{ old('diagnosis', $service->diagnosis) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Catatan Internal</label>
                            <textarea name="notes" rows="2" placeholder="Catatan untuk kasir/admin..." class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $service->notes) }}</textarea>
                        </div>

                        <div class="pt-2">
                            <label class="block text-[10px] font-bold text-blue-600 uppercase mb-2">Sparepart Terpasang</label>
                            <div class="overflow-x-auto border border-gray-100 rounded-lg">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-gray-50 border-b border-gray-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-gray-500 font-bold">Item</th>
                                            <th class="px-3 py-2 text-center text-gray-500 font-bold">Qty</th>
                                            <th class="px-3 py-2 text-right text-gray-500 font-bold">Harga</th>
                                            <th class="px-3 py-2 text-right text-gray-500 font-bold">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 text-gray-700">
                                        @forelse ($service->items as $item)
                                            <tr data-item-row>
                                                <td class="px-3 py-2 font-medium">{{ $item->product->name }}</td>
                                                <td class="px-3 py-2 text-center" data-item-quantity>{{ $item->quantity }}</td>
                                                <td class="px-3 py-2 text-right">
                                                    <input type="number" name="items[{{ $item->id }}][price]" value="{{ old('items.' . $item->id . '.price', $item->price) }}" min="0" class="w-full rounded border-gray-200 text-right text-xs font-semibold" data-item-price />
                                                </td>
                                                <td class="px-3 py-2 text-right font-bold" data-item-total>Rp{{ number_format($item->total, 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-3 py-4 text-center text-gray-400 italic">Belum ada sparepart.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Biaya Jasa (Rp)</label>
                            <input type="number" name="service_fee" value="{{ old('service_fee', $service->service_fee) }}" class="w-full rounded-lg border-gray-300 text-sm font-bold" data-service-fee />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Garansi (Hari)</label>
                                <input type="number" name="warranty_days" value="{{ old('warranty_days', $service->warranty_days) }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                        </div>

                        <div class="p-4 bg-gray-900 rounded-xl text-white shadow-lg">
                            <p class="text-[10px] font-bold uppercase text-gray-400 italic mb-1">Estimasi Total Biaya Akhir :</p>
                            <p class="text-2xl font-black text-blue-400" data-grand-total>Rp {{ number_format($grandTotal, 0, ',', '.') }}</p>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-blue-700 transition-all active:scale-95">Simpan Semua Perubahan</button>
                    </form>

                    <div class="mt-6 pt-6 border-t border-dashed border-gray-300">
                        <h3 class="text-xs font-bold text-gray-700 uppercase mb-3">Tambah Sparepart Baru</h3>
                        <form action="{{ route('services.items.store', $service) }}" method="POST" class="space-y-3 p-4 bg-blue-50 rounded-xl border border-blue-100">
                            @csrf
                            <div>
                                <label class="block text-[10px] font-bold text-blue-700 uppercase mb-1">Pilih Produk Sparepart</label>
                                <select name="product_id" class="w-full rounded-lg border-blue-200 text-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">-- Pilih Sparepart --</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }} (Stok: {{ $product->stock }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex gap-3">
                                <div class="w-1/3">
                                    <label class="block text-[10px] font-bold text-blue-700 uppercase mb-1">Jumlah</label>
                                    <input type="number" name="quantity" value="1" min="1" class="w-full rounded-lg border-blue-200 text-sm" />
                                </div>
                                <div class="flex-1 flex items-end">
                                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold uppercase hover:bg-blue-700 transition">Tambah Item</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const formatter = new Intl.NumberFormat('id-ID');
                        const serviceFeeInput = document.querySelector('[data-service-fee]');
                        const grandTotalEl = document.querySelector('[data-grand-total]');
                        const rowEls = Array.from(document.querySelectorAll('[data-item-row]'));

                        const parseNumber = (value) => {
                            const numeric = Number.parseFloat(value);
                            return Number.isNaN(numeric) ? 0 : numeric;
                        };

                        const updateTotals = () => {
                            let itemsTotal = 0;

                            rowEls.forEach((row) => {
                                const quantityEl = row.querySelector('[data-item-quantity]');
                                const priceInput = row.querySelector('[data-item-price]');
                                const totalEl = row.querySelector('[data-item-total]');
                                if (!quantityEl || !priceInput || !totalEl) {
                                    return;
                                }

                                const quantity = parseNumber(quantityEl.textContent.trim());
                                const price = parseNumber(priceInput.value);
                                const lineTotal = quantity * price;
                                itemsTotal += lineTotal;
                                totalEl.textContent = `Rp${formatter.format(Math.round(lineTotal))}`;
                            });

                            const serviceFee = serviceFeeInput ? parseNumber(serviceFeeInput.value) : 0;
                            const grandTotal = itemsTotal + serviceFee;
                            if (grandTotalEl) {
                                grandTotalEl.textContent = `Rp ${formatter.format(Math.round(grandTotal))}`;
                            }
                        };

                        if (serviceFeeInput) {
                            serviceFeeInput.addEventListener('input', updateTotals);
                        }

                        rowEls.forEach((row) => {
                            const priceInput = row.querySelector('[data-item-price]');
                            if (priceInput) {
                                priceInput.addEventListener('input', updateTotals);
                            }
                        });

                        updateTotals();
                    });
                </script>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Status & Transaksi</h2>
                    <form action="{{ route('services.status', $service) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Ubah Status Service</label>
                            <select name="status" class="w-full rounded-lg border-gray-300 text-sm font-bold text-blue-700 bg-gray-50">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($service->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-black px-4 py-3 text-sm font-bold text-white shadow hover:bg-gray-800 transition">Update Status</button>
                        
                        <div class="pt-2">
                            @if ($service->transaction)
                                <a href="{{ route('services.invoice', $service) }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-indigo-700 transition active:scale-95">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" view6Box="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    Cetak Invoice #{{ $service->transaction->invoice_number }}
                                </a>
                            @else
                                <div class="text-center p-3 border-2 border-dashed border-gray-100 rounded-lg">
                                    <p class="text-[10px] text-gray-400 font-bold uppercase italic">Invoice tersedia setelah dilakukan pembayaran/transaksi</p>
                                </div>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">WhatsApp Pelanggan</h2>
                    @if (! $whatsappNotifications['phone'])
                        <p class="text-xs text-gray-500 italic">Nomor HP pelanggan belum terdaftar.</p>
                    @else
                        <div class="space-y-4">
                            <div class="rounded-lg bg-gray-50 p-3 border border-gray-100">
                                <p class="text-[10px] font-bold text-gray-400 uppercase">Kontak Tujuan</p>
                                <p class="font-bold text-gray-900">{{ $whatsappNotifications['phone'] }}</p>
                            </div>
                            
                            @foreach ($whatsappNotifications['items'] as $item)
                                <div class="border border-gray-100 rounded-lg overflow-hidden bg-white shadow-sm">
                                    <div class="flex items-center justify-between p-3 bg-white border-b border-gray-100">
                                        <span class="font-bold text-gray-900 text-[11px] uppercase">{{ $item['label'] }}</span>
                                        @if ($item['link'])
                                            <a href="{{ $item['link'] }}" target="_blank" class="text-[10px] bg-green-500 text-white px-3 py-1.5 rounded-full font-bold hover:bg-green-600 transition shadow-sm">Kirim WA</a>
                                        @endif
                                    </div>
                                    <div class="p-3 bg-blue-50/20">
                                        <p class="text-[11px] text-gray-600 italic whitespace-pre-line leading-relaxed">{{ $item['message'] }}</p>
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
