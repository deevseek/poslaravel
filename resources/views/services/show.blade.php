<x-app-layout :title="'Detail Service ' . $service->service_number">
    <style>
        @media (max-width: 1024px) {
            .service-show-shell {
                margin: -0.5rem -0.75rem 0;
            }
        }
    </style>
    <div class="service-show-shell space-y-4 md:space-y-6">
        {{-- Alert Notifikasi --}}
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700 border border-green-200">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 border border-red-200">
                {{ session('error') }}
            </div>
        @endif
        @if (session('wa_notification_link'))
            <script>
                window.addEventListener('load', () => {
                    const waLink = @json(session('wa_notification_link'));
                    window.open(waLink, '_blank', 'noopener,noreferrer');
                });
            </script>
        @endif
        @if (session('settle_debt_alert_ok'))
            <script>
                window.addEventListener('load', async () => {
                    if (window.appDialogs?.alert) {
                        await window.appDialogs.alert('pelunasan pembayaran service', { title: 'Informasi' });
                    } else {
                        window.alert('OK');
                    }
                });
            </script>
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
            $serviceDays = $service->serviceDurationDays();
            
            $totalSpareparts = $service->items->sum('total');
            $grandTotal = $service->grandTotal();
            $taxAmount = $service->tax_amount ?? $service->calculatedTaxAmount();
        @endphp

        {{-- Header Page --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Informasi Service</h2>
                <p class="text-gray-500 text-sm">Kelola detail perbaikan dan data pelanggan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white p-2 shadow-sm md:border-0 md:bg-transparent md:p-0 md:shadow-none">
                <a href="{{ route('services.receipt', $service) }}" class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-gray-700 border border-gray-300 shadow-sm hover:bg-gray-50">Cetak Tanda Terima</a>
                @can('service.delete')
                    <form action="{{ route('services.destroy', $service) }}" method="POST" data-confirm="Hapus service ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg bg-red-50 px-4 py-2 text-xs font-semibold text-red-600 border border-red-200 shadow-sm hover:bg-red-100">Hapus Service</button>
                    </form>
                @endcan
                <span id="service-status-badge" class="rounded-lg bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 border border-gray-300">{{ ucfirst($service->status) }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:gap-6">
            
            {{-- KOLOM KIRI (UTAMA) --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Card Detail Informasi --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
                    <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm md:grid-cols-2 md:gap-y-4">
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
                        <div class="pt-2 border-t border-gray-50">
                            <dt class="text-gray-400">PPN</dt>
                            <dd class="font-semibold text-gray-900">{{ number_format((float) $service->tax_rate, 2, ',', '.') }}% · Rp {{ number_format($taxAmount, 0, ',', '.') }}</dd>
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

                @php
                    $canManageServicePhotos = $service->canManagePhotos();
                    $remainingPhotoSlots = max(10 - $service->photos->count(), 0);
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Dokumentasi Service</h2>
                            <p class="mt-1 text-xs text-gray-500">Dokumentasi opsional. Maksimal 10 foto, otomatis dikompres server ke ukuran ringan.</p>
                        </div>
                        <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            {{ $service->photos->count() }}/10 foto
                        </span>
                    </div>

                    @if ($canManageServicePhotos)
                        @if ($remainingPhotoSlots > 0)
                            <form id="service-photo-form" action="{{ route('services.photos.store', $service) }}" method="POST" enctype="multipart/form-data" class="mt-4 rounded-lg border border-dashed border-blue-200 bg-blue-50 p-4">
                                @csrf
                                <div class="rounded-xl border border-blue-100 bg-white p-3 shadow-sm">
                                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                        <div>
                                            <label class="block text-xs font-bold uppercase tracking-wide text-blue-700">Kamera Dokumentasi</label>
                                            <p class="mt-1 text-xs text-blue-700">Gunakan webcam laptop atau kamera HP. Kamera bisa diganti ke depan/belakang sebelum mengambil foto.</p>
                                        </div>
                                        <select id="service-photo-camera-select" class="hidden rounded-lg border-blue-200 text-xs font-semibold text-blue-700 md:min-w-56">
                                            <option value="">Pilih kamera...</option>
                                        </select>
                                    </div>
                                    <div class="mt-3 overflow-hidden rounded-lg bg-slate-900">
                                        <video id="service-photo-video" class="hidden aspect-video w-full object-cover" autoplay playsinline muted></video>
                                        <div id="service-photo-placeholder" class="flex aspect-video w-full items-center justify-center px-4 text-center text-xs font-semibold text-slate-300">
                                            Klik “Nyalakan Kamera” untuk membuka kamera.
                                        </div>
                                    </div>
                                    <canvas id="service-photo-canvas" class="hidden"></canvas>
                                    <input id="service-photo-camera-input" type="file" name="photos[]" accept="image/jpeg" class="hidden" />
                                    <div class="mt-3 grid grid-cols-2 gap-2 md:flex md:flex-wrap">
                                        <button type="button" id="service-photo-start-camera" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">Nyalakan Kamera</button>
                                        <button type="button" id="service-photo-switch-camera" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50" disabled>Ganti Depan/Belakang</button>
                                        <button type="button" id="service-photo-capture" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50" disabled>Ambil Foto</button>
                                        <button type="button" id="service-photo-stop-camera" class="rounded-lg bg-slate-600 px-3 py-2 text-xs font-bold text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50" disabled>Matikan</button>
                                    </div>
                                    <p id="service-photo-camera-status" class="mt-2 text-xs font-semibold text-blue-700">Kamera belum aktif.</p>
                                </div>

                                <label class="mt-4 block text-xs font-bold uppercase tracking-wide text-blue-700">Upload dari Kamera/Galeri Perangkat</label>
                                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" capture class="mt-2 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-700" />

                                <label class="mt-4 block text-xs font-bold uppercase tracking-wide text-blue-700">Atau Upload dari Galeri</label>
                                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="mt-2 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-blue-700" />
                                <p class="mt-2 text-xs text-blue-700">Sisa slot: {{ $remainingPhotoSlots }} foto. Format: jpg, jpeg, png, webp. Jika file sangat besar dan gagal diproses, sistem akan menampilkan pesan error.</p>
                                <button type="submit" class="mt-3 rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blue-700">
                                    Upload & Kompres Foto
                                </button>
                            </form>
                        @else
                            <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs font-semibold text-amber-700 border border-amber-100">Batas maksimal 10 foto untuk service ini sudah tercapai.</p>
                        @endif
                    @else
                        <p class="mt-4 rounded-lg bg-gray-50 p-3 text-xs font-semibold text-gray-500 border border-gray-100">Upload dan hapus foto dinonaktifkan karena status service sudah {{ ucfirst($service->status) }}.</p>
                    @endif

                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        @forelse ($service->photos as $photo)
                            <div class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                                <a href="{{ $photo->url }}" target="_blank" class="block">
                                    <img src="{{ $photo->url }}" alt="Foto {{ $photo->original_name }}" class="h-32 w-full object-cover transition group-hover:scale-105" loading="lazy">
                                </a>
                                <div class="space-y-2 p-2">
                                    <p class="truncate text-[11px] font-semibold text-gray-700" title="{{ $photo->original_name }}">{{ $photo->original_name }}</p>
                                    <p class="text-[10px] text-gray-400">{{ number_format($photo->file_size / 1024, 1, ',', '.') }} KB</p>
                                    @if ($canManageServicePhotos)
                                        <form action="{{ route('services.photos.destroy', [$service, $photo]) }}" method="POST" data-confirm="Hapus foto service ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg bg-red-50 px-2 py-1.5 text-[11px] font-bold text-red-600 hover:bg-red-100">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="col-span-full rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-500">Belum ada foto barang service.</p>
                        @endforelse
                    </div>
                </div>


                {{-- Card WhatsApp Notifikasi (POSISI BARU & UI SIMPEL) --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
                    <div class="mb-4 flex flex-col items-start justify-between gap-2 md:mb-6 md:flex-row md:items-center">
                        <h2 class="text-lg font-bold text-gray-900">WhatsApp Notifikasi</h2>
                        @if ($whatsappNotifications['phone'])
                            <span class="text-xs font-medium text-gray-500 bg-gray-100 px-3 py-1 rounded-full border border-gray-200">
                                {{ $whatsappNotifications['phone'] }}
                            </span>
                        @endif
                    </div>

                    @if (! $whatsappNotifications['phone'])
                        <p class="text-xs text-gray-500 italic">Nomor HP pelanggan belum terdaftar.</p>
                    @else
                        <div class="divide-y divide-gray-100">
                            @foreach ($whatsappNotifications['items'] as $item)
                                <div class="py-4 first:pt-0 last:pb-0">
                                    <div class="flex flex-col items-start justify-between gap-3 md:flex-row md:items-start md:gap-4">
                                        <div class="flex-1">
                                            <h3 class="text-sm font-bold text-gray-800 mb-1">{{ $item['label'] }}</h3>
                                            <p class="text-xs text-gray-500 leading-relaxed italic">
                                                "{{ Str::limit($item['message'], 120) }}"
                                            </p>
                                        </div>
                                        @if ($item['link'])
                                            <a href="{{ $item['link'] }}" 
                                               target="_blank" 
                                               class="inline-flex items-center gap-1.5 rounded-lg bg-green-50 px-3 py-2 text-xs font-bold text-green-700 hover:bg-green-100 transition-colors border border-green-200 shadow-sm whitespace-nowrap">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                                                </svg>
                                                Kirim WA
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- KOLOM KANAN (SIDEBAR) --}}
            <div class="space-y-6">
                
                {{-- Form Update Pengerjaan --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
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

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Teknisi (Opsional)</label>
                            <input type="text" name="technician_name" value="{{ old('technician_name', $service->technician_name) }}" placeholder="Nama teknisi yang mengerjakan" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500" />
                        </div>

                        <div class="pt-2">
                            <label class="block text-[10px] font-bold text-blue-600 uppercase mb-2">Sparepart Terpasang</label>
                            <div class="overflow-x-auto rounded-lg border border-gray-100">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-gray-50 border-b border-gray-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-gray-500 font-bold">Item</th>
                                            <th class="px-3 py-2 text-center text-gray-500 font-bold">Qty</th>
                                            <th class="px-3 py-2 text-right text-gray-500 font-bold">Harga</th>
                                            <th class="px-3 py-2 text-right text-gray-500 font-bold">Total</th>
                                            <th class="px-3 py-2 text-center text-gray-500 font-bold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50 text-gray-700">
                                        @forelse ($service->items as $item)
                                            <tr data-quantity="{{ $item->quantity }}">
                                                <td class="px-3 py-2 font-medium">{{ $item->product->name }}</td>
                                                <td class="px-3 py-2 text-center">{{ $item->quantity }}</td>
                                                <td class="px-3 py-2 text-right">
                                                    <input type="number" name="items[{{ $item->id }}][price]" value="{{ old('items.' . $item->id . '.price', $item->price) }}" min="0" class="js-item-price w-full rounded border-gray-200 text-right text-xs font-semibold" />
                                                </td>
                                                <td class="js-item-total px-3 py-2 text-right font-bold">Rp{{ number_format($item->total, 0, ',', '.') }}</td>
                                                <td class="px-3 py-2 text-center">
                                                    @if ($service->status !== \App\Models\Service::STATUS_BATAL)
                                                        <button type="submit"
                                                            form="delete-item-{{ $item->id }}"
                                                            data-confirm="Hapus sparepart ini dari service?"
                                                            class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-[10px] font-bold uppercase text-red-600 hover:bg-red-100">
                                                            Hapus
                                                        </button>
                                                    @else
                                                        <span class="text-[10px] text-gray-400 italic">Tidak tersedia</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-3 py-4 text-center text-gray-400 italic">Belum ada sparepart.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Biaya (Rp)</label>
                                <input type="number" name="service_fee" value="{{ old('service_fee', $service->service_fee) }}" class="js-service-fee w-full rounded-lg border-gray-300 text-sm font-bold" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">PPN (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', $service->tax_rate) }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Garansi (Hr)</label>
                                <input type="number" name="warranty_days" value="{{ old('warranty_days', $service->warranty_days) }}" class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>
                        </div>

                        <div class="rounded-xl bg-gray-900 p-4 text-white shadow-lg">
                            <p class="text-[10px] font-bold uppercase text-gray-400 italic mb-1">Estimasi Total :</p>
                            <p class="js-estimated-total text-2xl font-black text-blue-400">Rp {{ number_format($grandTotal, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-300">Termasuk PPN: Rp {{ number_format($taxAmount, 0, ',', '.') }}</p>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-blue-700 transition-all active:scale-95">Simpan Perubahan</button>
                    </form>

                    @if ($service->status !== \App\Models\Service::STATUS_BATAL)
                        @foreach ($service->items as $item)
                            <form id="delete-item-{{ $item->id }}" action="{{ route('services.items.destroy', [$service, $item]) }}" method="POST" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endforeach
                    @endif

                    {{-- Form Tambah Sparepart --}}
                    <div class="mt-6 pt-6 border-t border-dashed border-gray-300">
                        <form action="{{ route('services.items.store', $service) }}" method="POST" class="space-y-3 p-4 bg-blue-50 rounded-xl border border-blue-100">
                            @csrf
                            <div>
                                <label class="block text-[10px] font-bold text-blue-700 uppercase mb-1">Tambah Sparepart Baru</label>
                                <input
                                    type="text"
                                    id="sparepart_search"
                                    placeholder="Cari sparepart..."
                                    class="mb-2 w-full rounded-lg border-blue-200 text-sm focus:ring-blue-500 focus:border-blue-500"
                                />
                                <select name="product_id" id="sparepart_select" class="w-full rounded-lg border-blue-200 text-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">-- Pilih Sparepart --</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            data-search="{{ strtolower($product->name.' '.($product->sku ?? '')) }}"
                                            data-price-regular="{{ (float) $product->price }}"
                                            data-price-wholesale="{{ (float) ($product->wholesale_price ?? $product->price) }}"
                                            data-price-retail="{{ (float) ($product->retail_price ?? $product->price) }}"
                                        >
                                            {{ $product->name }} (Stok: {{ $product->stock }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @php
                                $defaultPriceTier = match (strtolower(trim((string) ($service->customer?->category ?? ''))) ) {
                                    'pelanggan pedagang besar' => 'wholesale',
                                    'pelanggan pedagang kecil' => 'retail',
                                    default => 'regular',
                                };
                            @endphp
                            <div>
                                <label class="block text-[10px] font-bold text-blue-700 uppercase mb-1">Tipe Harga</label>
                                <select name="price_tier" id="sparepart_price_tier" class="w-full rounded-lg border-blue-200 text-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="regular" @selected($defaultPriceTier === 'regular')>Konsumen Biasa</option>
                                    <option value="wholesale" @selected($defaultPriceTier === 'wholesale')>Pedagang Besar</option>
                                    <option value="retail" @selected($defaultPriceTier === 'retail')>Pedagang Kecil</option>
                                </select>
                                <p id="sparepart_price_preview" class="mt-1 text-xs text-blue-700 font-semibold">Harga terpilih: -</p>
                            </div>
                            <div class="flex gap-2">
                                <input type="number" name="quantity" value="1" min="1" class="w-20 rounded-lg border-blue-200 text-sm" />
                                <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg text-xs font-bold uppercase hover:bg-blue-700 transition">Tambah</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Status & Transaksi --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm md:p-6">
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
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Metode Pembayaran (saat status Diambil)</label>
                            <select name="payment_method" class="w-full rounded-lg border-gray-300 text-sm font-semibold text-gray-700 bg-gray-50">
                                <option value="cash" @selected(old('payment_method', $service->transaction?->payment_method) === 'cash')>Tunai</option>
                                <option value="transfer" @selected(old('payment_method', $service->transaction?->payment_method) === 'transfer')>Transfer</option>
                                <option value="e-wallet" @selected(old('payment_method', $service->transaction?->payment_method) === 'e-wallet')>E-Wallet</option>
                                <option value="debt" @selected(old('payment_method', $service->transaction?->payment_method) === 'debt')>Hutang</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-black px-4 py-3 text-sm font-bold text-white shadow hover:bg-gray-800 transition">Update Status</button>
                        
                    </form>

                    <div class="pt-2 space-y-2">
                        @if ($service->transaction)
                            <a href="{{ route('services.invoice', $service) }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-indigo-700 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Invoice #{{ $service->transaction->invoice_number }}
                            </a>
                            <a href="{{ route('services.invoice.pdf', $service) }}" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-red-700 transition">Download PDF Invoice</a>
                            @if ($service->customer?->phone)
                                <a href="{{ route('services.invoice.whatsapp', $service) }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-green-700 transition">Kirim WA Invoice</a>
                            @endif
                            @php($serviceRemainingDebt = max((float) $service->transaction->total - (float) $service->transaction->paid_amount, 0))
                            @if ($service->transaction->payment_method === 'debt')
                                <p class="text-xs font-semibold {{ $serviceRemainingDebt > 0 ? 'text-amber-600' : 'text-emerald-600' }} text-center">
                                    {{ $serviceRemainingDebt > 0 ? 'Sisa Hutang: Rp ' . number_format($serviceRemainingDebt, 0, ',', '.') : 'Hutang service lunas' }}
                                </p>
                                @if ($serviceRemainingDebt >= 0.01)
                                    <form action="{{ route('services.settle-debt', $service) }}" method="POST" data-confirm="Apakah Anda yakin ingin melunasi pembayaran service ini?" data-confirm-ok="1">
                                        @csrf
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-amber-50 px-4 py-3 text-sm font-bold text-amber-700 shadow-sm hover:bg-amber-100 transition"
                                            onclick="this.disabled = true; this.textContent = 'Memproses...'; this.form.submit();">
                                            Bayar Hutang Service
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @else
                            <div class="text-center p-3 border-2 border-dashed border-gray-100 rounded-lg">
                                <p class="text-[10px] text-gray-400 font-bold uppercase italic text-center">Invoice Belum Tersedia</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Card Tracking Log (POSISI BARU) --}}
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-gray-900 mb-6">Tracking Log</h2>
                    <div id="service-progress-timeline" class="space-y-4">
                        @forelse ($service->logs as $log)
                            <div class="flex gap-4">
                                <div class="flex-1 border-b border-gray-50 pb-3">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="text-gray-400">{{ $log->created_at->format('d M Y H:i') }}</span>
                                        <span class="font-bold text-blue-500 uppercase">{{ $log->user?->name ?? 'Sistem' }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700 leading-snug">{{ $log->message }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 italic">Belum ada riwayat aktivitas.</p>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Script Kalkulasi --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const serviceFeeInput = document.querySelector('.js-service-fee');
            const itemPriceInputs = Array.from(document.querySelectorAll('.js-item-price'));
            const estimatedTotalEl = document.querySelector('.js-estimated-total');
            const sparepartSearchInput = document.getElementById('sparepart_search');
            const sparepartSelect = document.getElementById('sparepart_select');
            const sparepartPriceTierSelect = document.getElementById('sparepart_price_tier');
            const sparepartPricePreview = document.getElementById('sparepart_price_preview');
            const servicePhotoVideo = document.getElementById('service-photo-video');
            const servicePhotoCanvas = document.getElementById('service-photo-canvas');
            const servicePhotoCameraInput = document.getElementById('service-photo-camera-input');
            const servicePhotoCameraSelect = document.getElementById('service-photo-camera-select');
            const servicePhotoPlaceholder = document.getElementById('service-photo-placeholder');
            const servicePhotoStartCamera = document.getElementById('service-photo-start-camera');
            const servicePhotoSwitchCamera = document.getElementById('service-photo-switch-camera');
            const servicePhotoCapture = document.getElementById('service-photo-capture');
            const servicePhotoStopCamera = document.getElementById('service-photo-stop-camera');
            const servicePhotoCameraStatus = document.getElementById('service-photo-camera-status');
            let servicePhotoStream = null;
            let servicePhotoFacingMode = 'environment';
            let servicePhotoDeviceId = '';

            const formatRupiah = (value) => new Intl.NumberFormat('id-ID').format(value);

            const calculateTotals = () => {
                if (!serviceFeeInput || !estimatedTotalEl) {
                    return;
                }
                const serviceFee = Number(serviceFeeInput.value) || 0;
                let sparepartTotal = 0;

                itemPriceInputs.forEach((input) => {
                    const row = input.closest('tr');
                    const quantity = Number(row?.dataset.quantity) || 0;
                    const price = Number(input.value) || 0;
                    const total = quantity * price;
                    sparepartTotal += total;

                    const totalCell = row?.querySelector('.js-item-total');
                    if (totalCell) totalCell.textContent = `Rp${formatRupiah(total)}`;
                });

                const grandTotal = serviceFee + sparepartTotal;
                estimatedTotalEl.textContent = `Rp ${formatRupiah(grandTotal)}`;
            };

            if (serviceFeeInput && estimatedTotalEl) {
                serviceFeeInput.addEventListener('input', calculateTotals);
                itemPriceInputs.forEach((input) => input.addEventListener('input', calculateTotals));
                calculateTotals();
            }

            const setServicePhotoCameraStatus = (message, isError = false) => {
                if (!servicePhotoCameraStatus) return;
                servicePhotoCameraStatus.textContent = message;
                servicePhotoCameraStatus.classList.toggle('text-red-600', isError);
                servicePhotoCameraStatus.classList.toggle('text-blue-700', !isError);
            };

            const stopServicePhotoCamera = () => {
                if (servicePhotoStream) {
                    servicePhotoStream.getTracks().forEach((track) => track.stop());
                    servicePhotoStream = null;
                }
                if (servicePhotoVideo) {
                    servicePhotoVideo.srcObject = null;
                    servicePhotoVideo.classList.add('hidden');
                }
                servicePhotoPlaceholder?.classList.remove('hidden');
                if (servicePhotoCapture) servicePhotoCapture.disabled = true;
                if (servicePhotoStopCamera) servicePhotoStopCamera.disabled = true;
            };

            const refreshServicePhotoCameraList = async () => {
                if (!servicePhotoCameraSelect || !navigator.mediaDevices?.enumerateDevices) return;
                const devices = await navigator.mediaDevices.enumerateDevices();
                const cameras = devices.filter((device) => device.kind === 'videoinput');
                servicePhotoCameraSelect.innerHTML = '<option value="">Otomatis depan/belakang</option>';
                cameras.forEach((camera, index) => {
                    const option = document.createElement('option');
                    option.value = camera.deviceId;
                    option.textContent = camera.label || `Kamera ${index + 1}`;
                    option.selected = camera.deviceId === servicePhotoDeviceId;
                    servicePhotoCameraSelect.appendChild(option);
                });
                servicePhotoCameraSelect.classList.toggle('hidden', cameras.length < 2);
                if (servicePhotoSwitchCamera) servicePhotoSwitchCamera.disabled = cameras.length < 2 && !servicePhotoStream;
            };

            const startServicePhotoCamera = async (deviceId = '') => {
                if (!servicePhotoVideo || !navigator.mediaDevices?.getUserMedia) {
                    setServicePhotoCameraStatus('Browser tidak mendukung akses kamera. Gunakan upload file biasa.', true);
                    return;
                }

                stopServicePhotoCamera();
                servicePhotoDeviceId = deviceId;
                const videoConstraint = deviceId ? { deviceId: { exact: deviceId } } : { facingMode: { ideal: servicePhotoFacingMode } };

                try {
                    servicePhotoStream = await navigator.mediaDevices.getUserMedia({ video: videoConstraint, audio: false });
                    servicePhotoVideo.srcObject = servicePhotoStream;
                    await servicePhotoVideo.play();
                    servicePhotoVideo.classList.remove('hidden');
                    servicePhotoPlaceholder?.classList.add('hidden');
                    if (servicePhotoCapture) servicePhotoCapture.disabled = false;
                    if (servicePhotoStopCamera) servicePhotoStopCamera.disabled = false;
                    if (servicePhotoSwitchCamera) servicePhotoSwitchCamera.disabled = false;
                    setServicePhotoCameraStatus('Kamera aktif. Ambil foto, atau ganti kamera depan/belakang jika tersedia.');
                    await refreshServicePhotoCameraList();
                } catch (error) {
                    setServicePhotoCameraStatus('Kamera gagal dibuka. Pastikan izin kamera diberikan dan halaman memakai HTTPS.', true);
                }
            };

            servicePhotoStartCamera?.addEventListener('click', () => startServicePhotoCamera(servicePhotoCameraSelect?.value || ''));
            servicePhotoStopCamera?.addEventListener('click', () => {
                stopServicePhotoCamera();
                setServicePhotoCameraStatus('Kamera dimatikan.');
            });
            servicePhotoSwitchCamera?.addEventListener('click', () => {
                servicePhotoFacingMode = servicePhotoFacingMode === 'environment' ? 'user' : 'environment';
                if (servicePhotoCameraSelect) servicePhotoCameraSelect.value = '';
                startServicePhotoCamera('');
            });
            servicePhotoCameraSelect?.addEventListener('change', (event) => startServicePhotoCamera(event.target.value));
            servicePhotoCapture?.addEventListener('click', () => {
                if (!servicePhotoVideo?.videoWidth || !servicePhotoCanvas || !servicePhotoCameraInput) return;
                servicePhotoCanvas.width = servicePhotoVideo.videoWidth;
                servicePhotoCanvas.height = servicePhotoVideo.videoHeight;
                servicePhotoCanvas.getContext('2d').drawImage(servicePhotoVideo, 0, 0, servicePhotoCanvas.width, servicePhotoCanvas.height);
                servicePhotoCanvas.toBlob((blob) => {
                    if (!blob) return;
                    const file = new File([blob], `dokumentasi-service-${Date.now()}.jpg`, { type: 'image/jpeg' });
                    const files = new DataTransfer();
                    files.items.add(file);
                    servicePhotoCameraInput.files = files.files;
                    setServicePhotoCameraStatus('Foto berhasil diambil. Klik “Upload & Kompres Foto” untuk menyimpan.');
                }, 'image/jpeg', 0.9);
            });
            window.addEventListener('beforeunload', stopServicePhotoCamera);

            refreshServicePhotoCameraList().catch(() => {});

            const serviceId = @json($service->id);
            const serviceStatusBadge = document.getElementById('service-status-badge');
            const serviceProgressTimeline = document.getElementById('service-progress-timeline');

            const renderRealtimeNotification = (message) => {
                const wrapper = document.createElement('div');
                wrapper.className = 'rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700';
                wrapper.textContent = message;
                const root = document.querySelector('.space-y-6');
                if (root) {
                    root.prepend(wrapper);
                    setTimeout(() => wrapper.remove(), 4000);
                }
            };

            const updateServiceStatusUI = (eventPayload) => {
                if (serviceStatusBadge && eventPayload?.status) {
                    serviceStatusBadge.textContent = eventPayload.status.charAt(0).toUpperCase() + eventPayload.status.slice(1);
                }

                if (serviceProgressTimeline) {
                    const row = document.createElement('div');
                    row.className = 'flex gap-4';
                    row.innerHTML = `
                        <div class="flex-1 border-b border-gray-50 pb-3">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="text-gray-400">${new Date(eventPayload.updated_at ?? Date.now()).toLocaleString('id-ID')}</span>
                                <span class="font-bold text-blue-500 uppercase">${eventPayload.updated_by ?? 'Sistem'}</span>
                            </div>
                            <p class="text-sm text-gray-700 leading-snug">Status diubah menjadi ${eventPayload.status}</p>
                        </div>
                    `;
                    serviceProgressTimeline.prepend(row);
                }

                renderRealtimeNotification(`Status service ${eventPayload.service_number} berubah menjadi ${eventPayload.status}`);
            };

            if (window.Echo && serviceId) {
                window.Echo.private(`service.${serviceId}`)
                    .listen('.ServiceStatusUpdated', (eventPayload) => {
                        updateServiceStatusUI(eventPayload);
                    });
            }

            if (sparepartSearchInput && sparepartSelect) {
                const options = Array.from(sparepartSelect.options);
                sparepartSearchInput.addEventListener('input', (event) => {
                    const keyword = event.target.value.toLowerCase().trim();
                    options.forEach((option, index) => {
                        if (index === 0) {
                            option.hidden = false;
                            return;
                        }
                        const searchable = option.dataset.search ?? option.textContent ?? '';
                        option.hidden = keyword !== '' && !searchable.toLowerCase().includes(keyword);
                    });
                });
            }

            const updateSparepartPricePreview = () => {
                if (!sparepartSelect || !sparepartPriceTierSelect || !sparepartPricePreview) {
                    return;
                }

                const selectedOption = sparepartSelect.options[sparepartSelect.selectedIndex];
                if (!selectedOption || !selectedOption.value) {
                    sparepartPricePreview.textContent = 'Harga terpilih: -';
                    return;
                }

                const selectedTier = sparepartPriceTierSelect.value || 'regular';
                const priceValue = Number(selectedOption.dataset[`price${selectedTier.charAt(0).toUpperCase()}${selectedTier.slice(1)}`] ?? 0);
                sparepartPricePreview.textContent = `Harga terpilih: Rp ${formatRupiah(priceValue)}`;
            };

            if (sparepartSelect && sparepartPriceTierSelect && sparepartPricePreview) {
                sparepartSelect.addEventListener('change', updateSparepartPricePreview);
                sparepartPriceTierSelect.addEventListener('change', updateSparepartPricePreview);
                updateSparepartPricePreview();
            }
        });
    </script>
</x-app-layout>
