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
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="text-lg font-semibold text-gray-900">{{ $faceRecognitionEnabled ? 'Integrasi Face Recognition' : 'Mode Absensi Foto' }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $faceRecognitionEnabled ? 'Status layanan dan endpoint API yang digunakan untuk registrasi serta verifikasi absensi.' : 'Face recognition nonaktif. Ringkasan ini menampilkan mode absensi berbasis foto akun login.' }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-gray-700">Status:</span>
                    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $faceRecognitionStatus['status'] === 'disabled' ? 'bg-gray-100 text-gray-700' : ($faceRecognitionStatus['healthy'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') }}">
                        <span class="h-2 w-2 rounded-full {{ $faceRecognitionStatus['status'] === 'disabled' ? 'bg-gray-500' : ($faceRecognitionStatus['healthy'] ? 'bg-green-500' : 'bg-red-500') }}"></span>
                        {{ strtoupper($faceRecognitionStatus['status']) }}
                    </span>
                    <span class="text-xs text-gray-500">{{ $faceRecognitionStatus['message'] }}</span>
                </div>

                @if ($faceRecognitionEnabled)
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Base URL</p>
                            <p class="mt-1 break-all font-semibold">{{ $faceRecognitionStatus['base_url'] }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Health Check</p>
                            <p class="mt-1 break-all font-semibold">{{ $faceRecognitionStatus['health_url'] }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Endpoint Register</p>
                            <p class="mt-1 break-all font-semibold">{{ $faceRecognitionStatus['register_path'] }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Endpoint Verify</p>
                            <p class="mt-1 break-all font-semibold">{{ $faceRecognitionStatus['verify_path'] }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Endpoint Identify</p>
                            <p class="mt-1 break-all font-semibold">{{ $faceRecognitionStatus['identify_path'] }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                            <p class="text-xs uppercase text-gray-500">Timeout & Confidence</p>
                            <p class="mt-1 font-semibold">{{ $faceRecognitionStatus['timeout'] }}s • {{ number_format($faceRecognitionStatus['confidence_threshold'], 2) }}</p>
                        </div>
                    </div>
                @else
                    <div class="mt-4 rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm text-gray-700">
                        <p class="font-semibold text-gray-800">Face recognition tenant sedang nonaktif.</p>
                        <p class="mt-1 text-xs text-gray-600">Absensi tetap aktif dengan foto akun login. Anda dapat mengaktifkan kembali dari menu Pengaturan HRD kapan saja.</p>
                    </div>
                @endif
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
