<x-app-layout title="Detail Absensi">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detail Absensi</h1>
            <p class="text-gray-600">Rekap absensi pegawai berbasis face recognition melalui kamera/webcam.</p>
        </div>
        <a href="{{ route('attendances.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali ke daftar</a>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Karyawan</p>
                <p class="text-lg font-semibold text-gray-900">{{ $attendance->employee?->name ?? '-' }}</p>
                <p class="text-sm text-gray-600">{{ $attendance->employee?->position ?? 'Posisi belum diisi' }}</p>
                <p class="text-xs text-gray-500">{{ $attendance->employee?->user?->name ?? '-' }}</p>
            </div>
            @php
                $methodLabel = match ($attendance->method) {
                    'face_recognition' => 'Face Recognition',
                    'izin' => 'Pengajuan Ijin',
                    default => 'Scan Retina',
                };
            @endphp
            <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">{{ $methodLabel }}</span>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Tanggal</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ $attendance->attendance_date->format('d M Y') }}</p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Shift</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">Shift {{ $attendance->shift_number ?? 1 }}</p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Check-in</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ $attendance->check_in_time ?? '-' }}</p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Check-out</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">{{ $attendance->check_out_time ?? '-' }}</p>
            </div>
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Terlambat</p>
                <p class="mt-1 text-sm font-semibold text-gray-900">
                    @if ($attendance->late_minutes > 0)
                        {{ $attendance->late_minutes }} menit
                    @else
                        -
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="text-sm font-semibold text-gray-600">Status:</span>
            @if ($attendance->status === 'Izin')
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">Izin</span>
            @elseif (in_array($attendance->status, ['Terlambat', 'Pulang cepat'], true))
                <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">{{ $attendance->status }}</span>
            @else
                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">{{ $attendance->status }}</span>
            @endif
        </div>

        @if ($attendance->late_minutes > 0)
            <div class="rounded-lg border border-amber-100 bg-amber-50 p-4 space-y-3">
                <p class="text-sm font-semibold text-amber-800">Remark Keterlambatan</p>
                @if (! $attendance->lateRemark)
                    @if ((int) ($attendance->employee_id) === (int) (auth()->user()?->employee?->id ?? 0))
                        <form action="{{ route('attendances.late-remark.submit', $attendance) }}" method="POST" class="space-y-2">
                            @csrf
                            <textarea name="remark" rows="3" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Jelaskan alasan keterlambatan..." required>{{ old('remark') }}</textarea>
                            <button class="rounded-lg bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700">Ajukan Remark</button>
                        </form>
                    @else
                        <p class="text-xs text-amber-700">Karyawan belum mengajukan remark keterlambatan.</p>
                    @endif
                @else
                    <p class="text-sm text-gray-700">{{ $attendance->lateRemark->remark }}</p>
                    <p class="text-xs text-gray-600">
                        Status:
                        <span class="font-semibold">{{ strtoupper($attendance->lateRemark->decision_status) }}</span>
                        @if ($attendance->lateRemark->reviewer)
                            • Diproses oleh {{ $attendance->lateRemark->reviewer->name }}
                        @endif
                    </p>
                    @if ($attendance->lateRemark->decision_status === 'deducted')
                        <p class="text-xs text-red-700">
                            Potongan keterlambatan:
                            <span class="font-semibold">Rp {{ number_format($lateDeductionAmount, 0, ',', '.') }}</span>
                            ({{ $attendance->late_minutes }} menit terlambat)
                        </p>
                    @endif
                    @if ($attendance->lateRemark->decision_note)
                        <p class="text-xs text-gray-600">Catatan HRD: {{ $attendance->lateRemark->decision_note }}</p>
                    @endif

                    @if (auth()->user()?->can('leave.approve') && $attendance->lateRemark->decision_status === 'pending')
                        <form action="{{ route('attendances.late-remark.decision', $attendance) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="decision_status" class="rounded-lg border-gray-300 text-xs">
                                <option value="approved">Setuju</option>
                                <option value="deducted">Potong Gaji</option>
                                <option value="rejected">Tolak (Alpha)</option>
                            </select>
                            <input type="text" name="decision_note" placeholder="Catatan HRD (opsional)" class="rounded-lg border-gray-300 px-2 py-1 text-xs">
                            <button class="rounded-lg bg-slate-800 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-700">Proses</button>
                        </form>
                    @endif
                @endif
            </div>
        @endif

        @if ($attendance->note)
            <div class="rounded-lg border border-gray-100 bg-gray-50 p-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Catatan</p>
                <p class="mt-1 text-sm text-gray-700">{{ $attendance->note }}</p>
            </div>
        @endif
    </div>
</x-app-layout>
