<x-app-layout title="HRD - Ringkasan">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Ringkasan HRD</h1>
                <p class="text-sm text-gray-600">Pantau karyawan, absensi, dan integrasi face recognition dalam satu modul.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    <i class="fas fa-id-badge text-sm"></i>
                    Karyawan
                </a>
                <a href="{{ route('attendances.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    <i class="fas fa-eye text-sm"></i>
                    Absensi
                </a>
                <a href="{{ route('leave-requests.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    <i class="fas fa-file-signature text-sm"></i>
                    Pengajuan Ijin
                </a>
                <a href="{{ route('hrd-settings.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">
                    <i class="fas fa-user-clock text-sm"></i>
                    Pengaturan HRD
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase text-gray-500">Total Karyawan</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $totalEmployees }}</p>
                <p class="mt-1 text-xs text-gray-500">Aktif: {{ $activeEmployees }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase text-gray-500">{{ $faceRecognitionEnabled ? 'Face Recognition Terdaftar' : 'Foto Karyawan Tersimpan' }}</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $registeredFaces }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $faceRecognitionEnabled ? 'Belum terdaftar' : 'Belum ada foto' }}: {{ $pendingFaces }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase text-gray-500">Absensi Hari Ini</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $attendanceToday }}</p>
                <p class="mt-1 text-xs text-gray-500">Checkout: {{ $checkedOutToday }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase text-gray-500">Jam Kerja</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $workStart }} - {{ $workEnd }}</p>
                <p class="mt-1 text-xs text-gray-500">Jumlah shift aktif: {{ $shiftCount }}.</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase text-gray-500">Pengajuan Ijin</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $pendingLeaveRequests }}</p>
                <p class="mt-1 text-xs text-gray-500">Disetujui: {{ $approvedLeaveRequests }} • Ijin hari ini: {{ $leaveToday }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Laporan Absensi Karyawan (PDF/Print)</h2>
                    <p class="mt-1 text-sm text-gray-500">Cetak laporan absensi harian, mingguan, atau bulanan dari ringkasan HRD.</p>
                </div>
                <a href="{{ route('hrd.attendance-report.print', request()->query()) }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                    <i class="fas fa-print text-sm"></i>
                    <span>Print / PDF</span>
                </a>
            </div>

            <form method="GET" action="{{ route('hrd.index') }}" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-12">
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
                        @foreach ($reportEmployees as $employee)
                            <option value="{{ $employee->id }}" {{ (int) $report['employeeId'] === (int) $employee->id ? 'selected' : '' }}>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-1 flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
                </div>
            </form>
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $report['periodLabel'] }}</p>

            <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Estimasi Gaji dari Absensi</p>
                        <p class="mt-1 text-sm text-emerald-800">Perhitungan: total hari hadir dibayar × gaji harian karyawan (gaji pokok ÷ pembagi bulan: 28→24, 29→25, 30→26, 31→27; periode ini: {{ $salarySummary['periodDays'] }}).</p>
                    </div>
                    <p class="text-xl font-bold text-emerald-700">Rp {{ number_format($salarySummary['totalSalary'], 0, ',', '.') }}</p>
                </div>
                <p class="mt-2 text-xs text-emerald-700">Total hari hadir dibayar: {{ $salarySummary['totalAttendanceDays'] }} hari.</p>
            </div>

            <div class="mt-4 overflow-hidden rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left font-semibold text-gray-700">Karyawan</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-700">Gaji Harian</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-700">Hari Hadir Dibayar</th>
                            <th class="px-4 py-2 text-right font-semibold text-gray-700">Estimasi Gaji</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($salarySummary['details'] as $salaryDetail)
                            <tr>
                                <td class="px-4 py-2 text-gray-700">{{ $salaryDetail['employee_name'] }}</td>
                                <td class="px-4 py-2 text-right text-gray-700">Rp {{ number_format($salaryDetail['daily_salary'], 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-gray-700">{{ $salaryDetail['attendance_days'] }} hari</td>
                                <td class="px-4 py-2 text-right font-semibold text-gray-900">Rp {{ number_format($salaryDetail['salary_total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-center text-gray-500">Tidak ada data karyawan untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900">Status Face Recognition</h2>
                <p class="mt-1 text-sm text-gray-500">Ringkasan HRD hanya menampilkan status layanan online atau offline.</p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-gray-700">Status:</span>
                    @php
                        $isOnline = $faceRecognitionEnabled && $faceRecognitionStatus['healthy'];
                    @endphp
                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $isOnline ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        <span class="h-2 w-2 rounded-full {{ $isOnline ? 'bg-green-500' : 'bg-red-500' }}"></span>
                        {{ $isOnline ? 'ONLINE' : 'OFFLINE' }}
                    </span>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Aksi Cepat HRD</h2>
                <div class="mt-4 space-y-3 text-sm">
                    <a href="{{ route('employees.create') }}" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <span>Tambah karyawan baru</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="{{ route('attendances.create') }}" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <span>Input absensi hari ini</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="{{ route('employees.index') }}" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <span>{{ $faceRecognitionEnabled ? 'Kelola status face recognition' : 'Kelola foto karyawan' }}</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="{{ route('leave-requests.index') }}" class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <span>Proses pengajuan ijin</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-xs text-blue-700">
                        {{ $faceRecognitionEnabled ? 'Pastikan setiap karyawan mendaftarkan wajah untuk mempermudah absensi otomatis.' : 'Pastikan setiap karyawan memiliki foto terbaru agar dokumentasi absensi tetap optimal.' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
