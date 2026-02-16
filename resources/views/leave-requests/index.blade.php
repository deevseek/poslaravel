<x-app-layout title="Pengajuan Ijin">
    <div class="mb-6 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pengajuan Ijin Karyawan</h1>
            <p class="text-sm text-gray-600">Karyawan bisa mengajukan ijin, HRD melakukan persetujuan atau penolakan.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @if (! $isHrd)
        <div class="mb-6 rounded-xl border border-blue-100 bg-white p-4 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-900">Ajukan Ijin</h2>
            <form method="POST" action="{{ route('leave-requests.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-8">
                @csrf
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Tanggal Ijin</label>
                    <input type="date" name="leave_date" value="{{ old('leave_date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('leave_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-5">
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Alasan</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Contoh: Ijin sakit / urusan keluarga" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('reason')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-1 flex items-end">
                    <button class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Kirim</button>
                </div>
            </form>
        </div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Karyawan</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Alasan</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Diproses Oleh</th>
                    @if ($isHrd)
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($requests as $item)
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $item->leave_date?->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $item->employee?->name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $item->reason }}</td>
                        <td class="px-6 py-4 text-sm">
                            @if($item->status === 'approved')
                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">Disetujui</span>
                            @elseif($item->status === 'rejected')
                                <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">Ditolak</span>
                            @else
                                <span class="rounded-full bg-yellow-100 px-2 py-1 text-xs font-semibold text-yellow-700">Menunggu</span>
                            @endif
                            @if($item->status === 'rejected' && $item->rejection_note)
                                <p class="mt-1 text-xs text-red-600">{{ $item->rejection_note }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $item->approver?->name ?? '-' }}</td>
                        @if ($isHrd)
                            <td class="px-6 py-4 text-right text-sm">
                                @if($item->status === 'pending')
                                    <div class="flex justify-end gap-2">
                                        <form method="POST" action="{{ route('leave-requests.approve', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="rounded-lg bg-green-600 px-3 py-1 text-xs font-semibold text-white hover:bg-green-700">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('leave-requests.reject', $item) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="rejection_note" required placeholder="Alasan tolak" class="rounded-lg border-gray-300 px-2 py-1 text-xs">
                                            <button class="rounded-lg bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-500">Selesai diproses</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isHrd ? 6 : 5 }}" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada pengajuan ijin.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
</x-app-layout>
