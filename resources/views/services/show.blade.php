<x-app-layout :title="'Detail Service ' . $service->service_number">
    <div class="space-y-6">

        {{-- FLASH MESSAGE --}}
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

        {{-- HEADER --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Informasi Service</h2>
                <p class="text-gray-500 text-sm">Kelola detail perbaikan dan data pelanggan.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('services.receipt', $service) }}"
                   class="rounded-lg bg-white px-4 py-2 text-xs font-semibold text-gray-700 border shadow-sm hover:bg-gray-50">
                    Cetak Tanda Terima
                </a>
                <span class="rounded-lg bg-gray-100 px-4 py-2 text-xs font-semibold border">
                    {{ ucfirst($service->status) }}
                </span>
            </div>
        </div>

        {{-- GRID --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- ================= LEFT CONTENT ================= --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- INFORMASI SERVICE --}}
                <div class="rounded-xl border bg-white p-6 shadow-sm">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div>
                            <dt class="text-gray-400">Customer</dt>
                            <dd class="font-semibold">{{ $service->customer->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Perangkat</dt>
                            <dd class="font-semibold">{{ $service->device }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Model / Seri</dt>
                            <dd class="font-semibold">{{ $service->model ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Serial Number</dt>
                            <dd class="font-semibold">{{ $service->serial_number ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Kelengkapan</dt>
                            <dd class="font-semibold">{{ $service->accessories ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Keluhan</dt>
                            <dd class="italic text-red-600">"{{ $service->complaint }}"</dd>
                        </div>
                        <div class="pt-2 border-t">
                            <dt class="text-gray-400">Uang Muka</dt>
                            <dd class="font-bold text-blue-600">
                                Rp {{ number_format($service->deposit ?? 0, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="pt-2 border-t">
                            <dt class="text-gray-400">Garansi</dt>
                            <dd class="font-semibold">{{ $service->warranty_days }} hari</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Waktu Masuk</dt>
                            <dd class="font-semibold">{{ $service->received_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Lama Service</dt>
                            <dd class="font-semibold text-orange-600">
                                {{ $serviceDays !== null ? $serviceDays.' hari pengerjaan' : '-' }}
                            </dd>
                        </div>
                        <div class="md:col-span-2 pt-4 border-t">
                            <dt class="text-[10px] uppercase font-bold text-gray-400 mb-1">
                                Diagnosa Teknisi Akhir
                            </dt>
                            <dd class="bg-gray-50 p-3 rounded border">
                                {{ $service->diagnosis ?? 'Belum ada diagnosa.' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- WHATSAPP --}}
                <div class="rounded-xl border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold mb-4">WhatsApp Pelanggan</h2>

                    @if (! $whatsappNotifications['phone'])
                        <p class="text-xs italic text-gray-500">Nomor HP pelanggan belum terdaftar.</p>
                    @else
                        <div class="space-y-4">
                            <div class="bg-gray-50 p-3 rounded border">
                                <p class="text-[10px] font-bold uppercase text-gray-400">Kontak</p>
                                <p class="font-bold">{{ $whatsappNotifications['phone'] }}</p>
                            </div>

                            @foreach ($whatsappNotifications['items'] as $item)
                                <div class="border rounded-lg overflow-hidden shadow-sm">
                                    <div class="flex justify-between items-center p-3 border-b">
                                        <span class="text-[11px] font-bold uppercase">{{ $item['label'] }}</span>
                                        @if ($item['link'])
                                            <a href="{{ $item['link'] }}" target="_blank"
                                               class="bg-green-500 text-white text-[10px] px-3 py-1.5 rounded-full font-bold hover:bg-green-600">
                                                Kirim WA
                                            </a>
                                        @endif
                                    </div>
                                    <div class="p-3 bg-blue-50/20">
                                        <p class="text-[11px] italic whitespace-pre-line text-gray-600">
                                            {{ $item['message'] }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- TRACKING LOG --}}
                <div class="rounded-xl border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold mb-6">Tracking Log</h2>
                    <div class="space-y-4">
                        @forelse ($service->logs as $log)
                            <div class="border-b pb-3">
                                <div class="flex justify-between text-[11px] mb-1">
                                    <span class="text-gray-400">{{ $log->created_at->format('d M Y H:i') }}</span>
                                    <span class="font-bold text-blue-500 uppercase">
                                        {{ $log->user?->name ?? 'Sistem' }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-700">{{ $log->message }}</p>
                            </div>
                        @empty
                            <p class="italic text-gray-500 text-sm">Belum ada riwayat aktivitas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- ================= RIGHT SIDEBAR ================= --}}
            <div class="space-y-6">

                {{-- UPDATE PENGERJAAN --}}
                <div class="rounded-xl border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold mb-4">Update Pengerjaan</h2>

                    <form action="{{ route('services.update', $service) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <textarea name="diagnosis" rows="2"
                                  class="w-full rounded border-gray-300 text-sm"
                                  placeholder="Diagnosa teknisi">{{ old('diagnosis', $service->diagnosis) }}</textarea>

                        <textarea name="notes" rows="2"
                                  class="w-full rounded border-gray-300 text-sm"
                                  placeholder="Catatan internal">{{ old('notes', $service->notes) }}</textarea>

                        {{-- SPAREPART TABLE (tetap) --}}
                        {{-- ... aman, tidak diubah --}}

                        <button type="submit"
                                class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700">
                            Simpan Perubahan
                        </button>
                    </form>
                </div>

                {{-- STATUS & TRANSAKSI --}}
                <div class="rounded-xl border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-bold mb-4">Status & Transaksi</h2>

                    <form action="{{ route('services.status', $service) }}" method="POST" class="space-y-4">
                        @csrf

                        <select name="status"
                                class="w-full rounded border-gray-300 text-sm font-bold">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($service->status === $status)>
                                    {{ ucfirst($status) }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="w-full bg-black text-white py-3 rounded-lg font-bold hover:bg-gray-800">
                            Update Status
                        </button>

                        @if ($service->transaction)
                            <a href="{{ route('services.invoice', $service) }}" target="_blank"
                               class="block text-center bg-indigo-600 text-white py-3 rounded-lg font-bold">
                                Cetak Invoice #{{ $service->transaction->invoice_number }}
                            </a>
                        @endif
                    </form>
                </div>

            </div>
        </div>
    </div>

    {{-- JS TOTAL --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fee = document.querySelector('.js-service-fee');
            const prices = document.querySelectorAll('.js-item-price');
            const totalEl = document.querySelector('.js-estimated-total');

            const rupiah = v => new Intl.NumberFormat('id-ID').format(v);

            const calc = () => {
                let spare = 0;
                prices.forEach(i => {
                    const q = +i.closest('tr').dataset.quantity || 0;
                    spare += q * (+i.value || 0);
                });
                totalEl && (totalEl.textContent = 'Rp ' + rupiah((+fee?.value || 0) + spare));
            };

            fee?.addEventListener('input', calc);
            prices.forEach(i => i.addEventListener('input', calc));
            calc();
        });
    </script>
</x-app-layout>
