<x-app-layout :title="'Detail Garansi #' . $warranty->id">
    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Garansi #{{ $warranty->id }}</h1>
                <p class="text-gray-600">{{ ucfirst($warranty->type) }} • Ref ID: {{ $warranty->reference_id }}</p>
            </div>
            @can('warranty.approve')
                <a href="{{ route('warranties.edit', $warranty) }}" class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-black">Edit Garansi</a>
            @endcan
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Informasi Garansi</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Customer</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->customer?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Status</dt>
                            <dd>
                                <span
                                    @class([
                                        'rounded-full px-3 py-1 text-xs font-semibold',
                                        'bg-green-50 text-green-700' => $warranty->status === 'active',
                                        'bg-blue-50 text-blue-700' => $warranty->status === 'in_service',
                                        'bg-yellow-50 text-yellow-700' => $warranty->status === 'claimed',
                                        'bg-gray-100 text-gray-700' => $warranty->status === 'expired',
                                    ])
                                >
                                    {{ str_replace('_', ' ', ucfirst($warranty->status)) }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Mulai</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->start_date?->format('d M Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Berakhir</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->end_date?->format('d M Y') ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Deskripsi</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->description ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Maksimal Klaim</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->max_claims ?? 'Tidak terbatas' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Klaim Terpakai</dt>
                            <dd class="font-medium text-gray-900">{{ $warranty->claims_used }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Coverage</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $warranty->coverage_json ? json_encode($warranty->coverage_json) : '-' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Klaim Garansi</h2>
                            <p class="text-gray-600 text-sm">Catat proses klaim dan resolusinya.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @forelse ($warranty->claims as $claim)
                            <div class="rounded-lg border border-gray-100 bg-white p-4 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm text-gray-500">Tanggal Klaim</p>
                                        <p class="font-semibold text-gray-900">{{ $claim->claim_date?->format('d M Y') ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Status Klaim</p>
                                        <span
                                            @class([
                                                'rounded-full px-3 py-1 text-xs font-semibold',
                                                'bg-blue-50 text-blue-700' => $claim->status === 'diagnosis',
                                                'bg-purple-50 text-purple-700' => $claim->status === 'submitted',
                                                'bg-green-50 text-green-700' => $claim->status === 'approved',
                                                'bg-red-50 text-red-700' => $claim->status === 'rejected',
                                                'bg-yellow-50 text-yellow-700' => $claim->status === 'in_service',
                                                'bg-emerald-50 text-emerald-700' => $claim->status === 'resolved',
                                                'bg-gray-100 text-gray-700' => $claim->status === 'closed',
                                            ])
                                        >
                                            {{ str_replace('_', ' ', ucfirst($claim->status)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Service Job</p>
                                        <p class="text-sm font-medium text-gray-900">
                                            {{ $claim->serviceJob?->status ? str_replace('_', ' ', ucfirst($claim->serviceJob->status)) : '-' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-700">
                                    <div>
                                        <p class="text-gray-500">Catatan Teknisi</p>
                                        <p class="font-medium">{{ $claim->technician_notes }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Resolusi</p>
                                        <p class="font-medium">{{ $claim->resolution ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Alasan Penolakan</p>
                                        <p class="font-medium">{{ $claim->rejected_reason ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Disetujui Oleh</p>
                                        <p class="font-medium">{{ $claim->approved_by ? optional($claim->approvedBy)->name : '-' }}</p>
                                    </div>
                                </div>

                                @can('warranty.approve')
                                    <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
                                        @if ($claim->status === 'submitted')
                                            <form action="{{ route('warranty-claims.diagnose', $claim) }}" method="POST" class="space-y-2 rounded-lg border border-gray-200 p-3">
                                                @csrf
                                                @method('PUT')
                                                <p class="text-sm font-semibold text-gray-700">Diagnosis</p>
                                                <textarea name="technician_notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan tambahan">{{ $claim->technician_notes }}</textarea>
                                                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan proses"></textarea>
                                                <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700">Mulai Diagnosis</button>
                                            </form>
                                        @endif

                                        @if ($claim->status === 'diagnosis')
                                            <form action="{{ route('warranty-claims.approve', $claim) }}" method="POST" class="space-y-2 rounded-lg border border-gray-200 p-3">
                                                @csrf
                                                @method('PUT')
                                                <p class="text-sm font-semibold text-gray-700">Approve Klaim</p>
                                                <select name="technician_id" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                                                    <option value="">Pilih teknisi</option>
                                                    @foreach ($technicians as $technician)
                                                        <option value="{{ $technician->id }}">{{ $technician->name }}</option>
                                                    @endforeach
                                                </select>
                                                <textarea name="problem_description" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Deskripsi masalah"></textarea>
                                                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan approval"></textarea>
                                                <button type="submit" class="rounded-lg bg-green-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-green-700">Approve</button>
                                            </form>

                                            <form action="{{ route('warranty-claims.reject', $claim) }}" method="POST" class="space-y-2 rounded-lg border border-gray-200 p-3">
                                                @csrf
                                                @method('PUT')
                                                <p class="text-sm font-semibold text-gray-700">Reject Klaim</p>
                                                <textarea name="rejected_reason" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Alasan penolakan" required></textarea>
                                                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan tambahan"></textarea>
                                                <button type="submit" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-red-700">Reject</button>
                                            </form>
                                        @endif

                                        @if ($claim->status === 'in_service')
                                            <form action="{{ route('warranty-claims.resolve', $claim) }}" method="POST" class="space-y-2 rounded-lg border border-gray-200 p-3">
                                                @csrf
                                                @method('PUT')
                                                <p class="text-sm font-semibold text-gray-700">Resolve Klaim</p>
                                                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan penyelesaian"></textarea>
                                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-emerald-700">Resolve</button>
                                            </form>
                                        @endif

                                        @if ($claim->status === 'resolved')
                                            <form action="{{ route('warranty-claims.close', $claim) }}" method="POST" class="space-y-2 rounded-lg border border-gray-200 p-3">
                                                @csrf
                                                @method('PUT')
                                                <p class="text-sm font-semibold text-gray-700">Close Klaim</p>
                                                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Catatan penutupan"></textarea>
                                                <button type="submit" class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-black">Close</button>
                                            </form>
                                        @endif
                                    </div>
                                @endcan

                                @if ($claim->logs->isNotEmpty())
                                    <div class="mt-4 border-t border-gray-100 pt-3">
                                        <p class="text-sm font-semibold text-gray-700 mb-2">Log Status</p>
                                        <ul class="space-y-2 text-sm text-gray-600">
                                            @foreach ($claim->logs->sortByDesc('created_at') as $log)
                                                <li class="flex flex-wrap items-center gap-2">
                                                    <span class="font-medium text-gray-800">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                                    <span>{{ $log->old_status ? str_replace('_', ' ', ucfirst($log->old_status)) : '—' }}</span>
                                                    <span class="text-gray-400">→</span>
                                                    <span>{{ str_replace('_', ' ', ucfirst($log->new_status)) }}</span>
                                                    <span class="text-gray-400">•</span>
                                                    <span>{{ $log->changedBy?->name ?? 'System' }}</span>
                                                    @if ($log->notes)
                                                        <span class="text-gray-400">•</span>
                                                        <span>{{ $log->notes }}</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-gray-500">
                                Belum ada klaim garansi.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900">WhatsApp Notifikasi</h2>
                        @if ($whatsappNotifications['phone'])
                            <span class="rounded-full border border-gray-200 bg-gray-100 px-3 py-1 text-xs text-gray-600">{{ $whatsappNotifications['phone'] }}</span>
                        @endif
                    </div>

                    @if (! $whatsappNotifications['phone'])
                        <p class="text-sm text-gray-500">Nomor WhatsApp customer belum tersedia.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($whatsappNotifications['items'] as $item)
                                <div class="rounded-lg border border-gray-100 p-3">
                                    <p class="text-sm font-semibold text-gray-800">{{ $item['label'] }}</p>
                                    <p class="mt-1 text-xs italic text-gray-500">"{{ Str::limit($item['message'], 120) }}"</p>

                                    @if ($item['link'])
                                        <a href="{{ $item['link'] }}" target="_blank" class="mt-3 inline-flex rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 hover:bg-green-100">
                                            Kirim WA
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @can('warranty.claim')
                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Tambah Klaim</h2>
                        <form action="{{ route('warranty-claims.store', $warranty) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Klaim</label>
                                <input type="date" name="claim_date" value="{{ old('claim_date', now()->toDateString()) }}" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('claim_date')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan Teknisi</label>
                                <textarea name="technician_notes" rows="3" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Detail pengecekan">{{ old('technician_notes') }}</textarea>
                                @error('technician_notes')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Klaim</button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
