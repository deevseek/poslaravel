<x-app-layout :title="'Detail Service ' . $service->service_number">
    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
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

            $sparepartTotal = (int) ($service->items?->sum('total') ?? 0);
            $serviceFee     = (int) ($service->service_fee ?? 0);
            $grandTotal     = $serviceFee + $sparepartTotal;
        @endphp

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- LEFT --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Informasi Service --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-900">Informasi Service</h2>
                            <p class="text-sm text-gray-600">Detail keluhan dan pelanggan.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('services.receipt', $service) }}"
                               class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                                Cetak Tanda Terima
                            </a>
                            <span class="rounded-lg bg-gray-100 px-3 py-2 text-xs font-semibold text-gray-700">
                                {{ ucfirst($service->status) }}
                            </span>
                        </div>
                    </div>

                    {{-- dibuat 2 kolom rapih (mirip SS) --}}
                    <dl class="grid grid-cols-1 gap-x-10 gap-y-3 text-sm md:grid-cols-2">
                        <div>
                            <dt class="text-gray-500">Customer</dt>
                            <dd class="font-medium text-gray-900">{{ $service->customer->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Perangkat</dt>
                            <dd class="font-medium text-gray-900">{{ $service->device }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Model/Seri</dt>
                            <dd class="font-medium text-gray-900">{{ $service->model ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Serial Number</dt>
                            <dd class="font-medium text-gray-900">{{ $service->serial_number ?? '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Kelengkapan</dt>
                            <dd class="font-medium text-gray-900">{{ $service->accessories ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Keluhan</dt>
                            <dd class="font-medium text-gray-900">{{ $service->complaint }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Uang Muka</dt>
                            <dd class="font-medium text-gray-900">Rp {{ number_format($service->deposit ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Biaya Jasa</dt>
                            <dd class="font-medium text-gray-900">Rp {{ number_format($serviceFee, 0, ',', '.') }}</dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Masa Garansi</dt>
                            <dd class="font-medium text-gray-900">{{ (int) ($service->warranty_days ?? 0) }} hari</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Waktu Masuk</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $service->received_at?->format('d M Y H:i') ?? '-' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-gray-500">Lama Service</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $serviceDays !== null ? $serviceDays . ' hari' : '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Waktu Diambil</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $service->picked_up_at?->format('d M Y H:i') ?? '-' }}
                            </dd>
                        </div>

                        <div class="md:col-span-2">
                            <dt class="text-gray-500">Diagnosa Teknisi</dt>
                            <dd class="font-medium text-gray-900">{{ $service->diagnosis ?? '-' }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-gray-500">Catatan Pengerjaan</dt>
                            <dd class="font-medium text-gray-900">{{ $service->notes ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Tracking Log --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Tracking Log</h2>

                    <div class="space-y-2">
                        @forelse ($service->logs as $log)
                            <div class="rounded-md border border-gray-100 bg-gray-50 px-4 py-3">
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>{{ $log->created_at->format('d M Y H:i') }}</span>
                                    <span>{{ $log->user?->name ?? 'Sistem' }}</span>
                                </div>
                                <p class="mt-1 text-sm text-gray-800">{{ $log->message }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Belum ada aktivitas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- RIGHT --}}
            <div class="space-y-6">
                {{-- Update Diagnosa + Sparepart (gabung seperti SS) --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Update Diagnosa</h2>

                    <form action="{{ route('services.update', $service) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Diagnosa Teknisi</label>
                            <textarea name="diagnosis" rows="3"
                                      class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                      placeholder="Contoh: IC power short / kabel putus / dll">{{ old('diagnosis', $service->diagnosis) }}</textarea>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Catatan Pengerjaan</label>
                            <textarea name="notes" rows="3"
                                      class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                      placeholder="Contoh: ganti kabel fleksibel power, cleaning, testing">{{ old('notes', $service->notes) }}</textarea>
                        </div>

                        {{-- Sparepart Digunakan (compact) --}}
                        <div class="rounded-lg border border-gray-200">
                            <div class="border-b border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">Sparepart Digunakan</p>
                                        <p class="text-xs text-gray-500">Harga bisa diedit untuk penawaran/nego.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Produk</th>
                                            <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Qty</th>
                                            <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Harga</th>
                                            <th class="px-3 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total</th>
                                            <th class="px-3 py-2 text-right text-[11px] font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @forelse ($service->items as $item)
                                            <tr class="align-top">
                                                <td class="px-3 py-2 text-sm font-medium text-gray-900">
                                                    {{ $item->product->name }}
                                                </td>

                                                {{-- inline edit qty+harga --}}
                                                <td class="px-3 py-2">
                                                    <form action="{{ route('services.items.update', [$service, $item]) }}" method="POST" class="flex items-center gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="number" name="quantity" min="1" value="{{ (int) $item->quantity }}"
                                                               class="w-16 rounded-md border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
                                                </td>

                                                <td class="px-3 py-2">
                                                        <input type="number" name="price" min="0" step="1" value="{{ (int) $item->price }}"
                                                               class="w-28 rounded-md border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
                                                </td>

                                                <td class="px-3 py-2 text-sm text-gray-700">
                                                    Rp {{ number_format((int) $item->total, 0, ',', '.') }}
                                                </td>

                                                <td class="px-3 py-2 text-right">
                                                        <div class="flex justify-end gap-2">
                                                            <button type="submit"
                                                                    class="rounded-md bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                                                Simpan
                                                            </button>
                                                            </form>

                                                            <form action="{{ route('services.items.destroy', [$service, $item]) }}" method="POST"
                                                                  onsubmit="return confirm('Hapus sparepart ini?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        class="rounded-md bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                                                    Hapus
                                                                </button>
                                                            </form>
                                                        </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-3 py-3 text-center text-sm text-gray-500">
                                                    Belum ada sparepart digunakan.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- tambah sparepart + harga (nego) --}}
                            <div class="border-t border-gray-200 bg-white p-4">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                                    <div class="md:col-span-3">
                                        <form action="{{ route('services.items.store', $service) }}" method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-4">
                                            @csrf

                                            <div class="md:col-span-2">
                                                <label class="mb-1 block text-xs font-semibold text-gray-600">Sparepart</label>
                                                <select name="product_id" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                                    <option value="">Pilih produk</option>
                                                    @foreach ($products as $product)
                                                        <option value="{{ $product->id }}">
                                                            {{ $product->name }} (Stok: {{ $product->stock }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-gray-600">Qty</label>
                                                <input type="number" name="quantity" min="1" value="1"
                                                       class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-gray-600">Harga (nego)</label>
                                                <input type="number" name="price" min="0" step="1" placeholder="contoh: 70000"
                                                       class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" />
                                            </div>

                                            <div class="md:col-span-4">
                                                <button type="submit"
                                                        class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                                                    Tambah Sparepart
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Biaya jasa + garansi (seperti SS ada di bawah sparepart) --}}
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Biaya Jasa</label>
                                <input type="number" step="1" min="0" name="service_fee"
                                       value="{{ old('service_fee', (int) ($service->service_fee ?? 0)) }}"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Masa Garansi (hari)</label>
                                <input type="number" min="0" name="warranty_days"
                                       value="{{ old('warranty_days', (int) ($service->warranty_days ?? 0)) }}"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                            </div>
                        </div>

                        {{-- Total ringkas --}}
                        <div class="rounded-lg bg-gray-50 px-4 py-3">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Total sparepart</span>
                                <span class="font-semibold text-gray-900">Rp {{ number_format($sparepartTotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-sm">
                                <span class="text-gray-600">Total biaya jasa + sparepart</span>
                                <span class="font-semibold text-gray-900">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                            Simpan Diagnosa
                        </button>
                    </form>
                </div>

                {{-- Update Status --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Update Status</h2>
                    <form action="{{ route('services.status', $service) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($service->status === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full rounded-lg bg-gray-800 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-gray-900">
                            Perbarui Status
                        </button>

                        @if ($service->transaction)
                            <p class="text-xs text-gray-500">Transaksi: {{ $service->transaction->invoice_number }}</p>
                            <a href="{{ route('services.invoice', $service) }}"
                               class="inline-flex w-full items-center justify-center rounded-lg bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 shadow-sm hover:bg-blue-100">
                                Cetak Invoice
                            </a>
                        @else
                            <button type="button" disabled
                                    class="inline-flex w-full items-center justify-center rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-500">
                                Invoice tersedia setelah transaksi
                            </button>
                        @endif
                    </form>
                </div>

                {{-- Notifikasi WA --}}
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Notifikasi WhatsApp</h2>

                    @if (! $whatsappNotifications['phone'])
                        <p class="text-sm text-gray-500">Nomor WhatsApp pelanggan belum tersedia.</p>
                    @else
                        <div class="space-y-3 text-sm">
                            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                <p class="text-xs text-gray-500">Nomor Pelanggan</p>
                                <p class="font-semibold text-gray-900">{{ $whatsappNotifications['phone'] }}</p>
                            </div>

                            <div class="space-y-2">
                                @foreach ($whatsappNotifications['items'] as $item)
                                    <div class="rounded-lg border border-gray-100 px-4 py-3">
                                        <div class="flex items-center justify-between">
                                            <p class="font-semibold text-gray-900">{{ $item['label'] }}</p>
                                            @if ($item['link'])
                                                <a href="{{ $item['link'] }}" target="_blank" rel="noopener"
                                                   class="inline-flex items-center gap-2 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 hover:bg-green-100">
                                                    Kirim via WA
                                                </a>
                                            @else
                                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                                    Nomor tidak valid
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $item['message'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
