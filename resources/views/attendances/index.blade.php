<x-app-layout title="HRD - Absensi">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Absensi Pegawai</h1>
            <p class="text-gray-600">Pantau kehadiran harian dengan metode face recognition melalui kamera/webcam.</p>
        </div>
        @permission('hrd.manage|attendance.manage')
               <a href="{{ route('attendances.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                ➕
                <span>Catat Absensi</span>
            </a>
        @endpermission
    </div>

    <div class="mb-5 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('attendances.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-12">
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Periode</label>
                <select name="period_type" onchange="this.form.submit()" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="harian" {{ $report['periodType'] === 'harian' ? 'selected' : '' }}>Harian</option>
                    <option value="mingguan" {{ $report['periodType'] === 'mingguan' ? 'selected' : '' }}>Mingguan</option>
                    <option value="bulanan" {{ $report['periodType'] === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                </select>
            </div>

            <div class="md:col-span-3 {{ $report['periodType'] !== 'harian' ? 'hidden' : '' }}">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Tanggal</label>
                <input type="date" name="date" value="{{ $report['selectedDate'] }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div class="md:col-span-3 {{ $report['periodType'] !== 'mingguan' ? 'hidden' : '' }}">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Minggu</label>
                <input type="week" name="week" value="{{ $report['selectedWeek'] }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div class="md:col-span-3 {{ $report['periodType'] !== 'bulanan' ? 'hidden' : '' }}">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Bulan</label>
                <input type="month" name="month" value="{{ $report['selectedMonth'] }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div class="md:col-span-3">
                <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Karyawan</label>
                <select name="employee_id" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Karyawan</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" {{ (int) $report['employeeId'] === (int) $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-1 flex items-end">
                <button type="submit" class="w-full rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
            </div>
        </form>
        <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $report['periodLabel'] }}</p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if (session('attendance_dialog'))
        <script>
            window.addEventListener('codex:dialogs-ready', () => {
                window.appDialogs?.alert(@json(session('attendance_dialog')), {
                    title: 'Informasi Absensi',
                    confirmText: 'Mengerti',
                });
            });
        </script>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Karyawan</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Shift</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Check-in</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Check-out</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Metode</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Terlambat</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($attendances as $attendance)
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->attendance_date->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">
                            <p>{{ $attendance->employee?->name ?? '-' }}</p>
                            <p class="text-xs text-gray-500">{{ $attendance->employee?->user?->name ?? '-' }}</p>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">Shift {{ $attendance->shift_number ?? 1 }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->check_in_time }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $attendance->check_out_time ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm">
                            @php
                                $methodLabel = match ($attendance->method) {
                                    'face_recognition' => 'Face Recognition',
                                    'izin' => 'Pengajuan Ijin',
                                    default => 'Scan Retina',
                                };
                            @endphp
                            <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-700">{{ $methodLabel }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            @if (in_array($attendance->status, ['Izin', 'Izin Sakit'], true))
                                <span class="rounded-full bg-indigo-100 px-2 py-1 text-xs font-semibold text-indigo-700">Izin</span>
                            @elseif ($attendance->status === 'Alpha')
                                <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">Alpha</span>
                            @elseif (in_array($attendance->status, ['Terlambat', 'Pulang cepat'], true))
                                <span class="rounded-full bg-orange-100 px-2 py-1 text-xs font-semibold text-orange-700">{{ $attendance->status }}</span>
                            @else
                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">{{ $attendance->status }}</span>
                            @endif
                            @if ($attendance->status === 'Terlambat' && $attendance->lateRemark)
                                <p class="mt-1 text-xs text-gray-500">Remark: {{ $attendance->lateRemark->decision_status }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if ($attendance->late_minutes > 0)
                                {{ $attendance->late_minutes }} menit
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right text-sm text-gray-600">
                            <a href="{{ route('attendances.show', $attendance) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data absensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $attendances->links() }}
    </div>
</x-app-layout>
