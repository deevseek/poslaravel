<x-app-layout title="Detail Karyawan">
    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            .employee-id-card-print,
            .employee-id-card-print * {
                visibility: visible;
            }

            .employee-id-card-print {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .employee-id-card-page-break {
                break-before: page;
                page-break-before: always;
            }
        }
    </style>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detail Karyawan</h1>
            <p class="text-gray-600">Informasi lengkap dan riwayat payroll.</p>
        </div>
        <div class="flex items-center gap-3">
            @permission('hrd.manage')
                <a href="{{ route('employees.edit', $employee) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Edit Karyawan</a>
                <form action="{{ route('employees.destroy', $employee) }}" method="POST" data-confirm="Hapus data karyawan ini?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                </form>
            @endpermission
            @feature('payroll')
                <a href="{{ route('payrolls.create', ['employee_id' => $employee->id]) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Catat Payroll</a>
            @endfeature
            <button type="button" onclick="window.print()" class="rounded-lg border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Cetak ID Card</button>
            <a href="{{ route('employees.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali ke daftar</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-8 grid gap-6 xl:grid-cols-2 employee-id-card-print">
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-900 via-indigo-900 to-slate-950 p-6 text-white shadow-xl aspect-[3/4] max-w-sm mx-auto w-full">
            <div class="absolute -top-14 -right-14 h-44 w-44 rounded-full bg-cyan-400/20 blur-2xl"></div>
            <div class="absolute -bottom-12 -left-8 h-40 w-40 rounded-full bg-fuchsia-500/20 blur-2xl"></div>

            <div class="relative flex h-full flex-col">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if ($storeLogoUrl)
                            <img src="{{ $storeLogoUrl }}" alt="Logo {{ $storeName }}" class="h-10 w-10 rounded-lg bg-white/90 object-contain p-1">
                        @endif
                        <div>
                            <p class="text-xs uppercase tracking-[0.22em] text-slate-200/90">Nama Toko</p>
                            <h2 class="mt-1 text-lg font-semibold">{{ $storeName }}</h2>
                        </div>
                    </div>
                    <span class="rounded-full border border-white/30 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider {{ $employee->is_active ? 'bg-emerald-500/20 text-emerald-100' : 'bg-slate-500/20 text-slate-100' }}">
                        {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="mx-auto mt-1 h-40 w-32 overflow-hidden rounded-xl border-2 border-white/30 bg-white/10 shadow-lg">
                    <img src="{{ $employeePhotoUrl }}" alt="Foto {{ $employee->name }}" class="h-full w-full object-cover">
                </div>

                <div class="mt-4 space-y-2">
                    <p class="text-xl font-bold leading-tight">{{ $employee->name }}</p>
                    <p class="text-sm text-slate-100/90">{{ $employee->position ?? 'Karyawan' }}</p>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-lg border border-white/20 bg-white/10 p-2">
                        <p class="text-slate-200/80">ID Karyawan</p>
                        <p class="mt-1 font-semibold">EMP-{{ str_pad((string) $employee->id, 5, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="rounded-lg border border-white/20 bg-white/10 p-2">
                        <p class="text-slate-200/80">Alamat</p>
                        <p class="mt-1 font-semibold">{{ $employee->address ?? '-' }}</p>
                    </div>
                    <div class="col-span-2 rounded-lg border border-white/20 bg-white/10 p-2">
                        <p class="text-slate-200/80">Kontak</p>
                        <p class="mt-1 font-semibold break-all">{{ $employee->email ?? '-' }}</p>
                        <p class="font-medium">{{ $employee->phone ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-slate-800 shadow-xl aspect-[3/4] max-w-sm mx-auto w-full employee-id-card-page-break">
            <div class="absolute -top-10 right-0 h-32 w-32 rounded-full bg-indigo-100 blur-xl"></div>
            <div class="absolute -bottom-10 left-0 h-32 w-32 rounded-full bg-cyan-100 blur-xl"></div>

            <div class="relative flex h-full flex-col items-center text-center">
                <p class="text-xs uppercase tracking-[0.22em] text-slate-500">Scan QR untuk identitas karyawan</p>
                <h3 class="mt-2 text-lg font-semibold">Verifikasi Digital</h3>

                <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <img src="{{ $qrCodeUrl }}" alt="QR Code {{ $employee->name }}" class="h-56 w-56 object-contain">
                </div>

                <p class="mt-4 text-sm text-slate-600">Saat dipindai, QR membuka halaman identitas karyawan yang tervalidasi.</p>
                <p class="mt-2 break-all rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-500">{{ $identityUrl }}</p>

                <div class="mt-auto w-full rounded-xl bg-slate-900 p-3 text-left text-xs text-slate-100">
                    <p class="font-semibold">{{ $employee->name }}</p>
                    <p>{{ $employee->position ?? 'Karyawan' }}</p>
                    <p>EMP-{{ str_pad((string) $employee->id, 5, '0', STR_PAD_LEFT) }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-3">
            <div>
                <p class="text-sm text-gray-500">Nama</p>
                <p class="font-semibold text-gray-900">{{ $employee->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">User Karyawan</p>
                <p class="text-gray-700">{{ $employee->user?->name ?? '-' }}</p>
                <p class="text-xs text-gray-500">{{ $employee->user?->email ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Posisi</p>
                <p class="text-gray-700">{{ $employee->position ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Kontak</p>
                <p class="text-gray-700">{{ $employee->email ?? '-' }}</p>
                <x-wa-link :phone="$employee->phone" class="text-gray-700" />
            </div>
            <div>
                <p class="text-sm text-gray-500">Alamat</p>
                <p class="text-gray-700">{{ $employee->address ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Tanggal Bergabung</p>
                <p class="text-gray-700">{{ $employee->join_date?->format('d M Y') ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Gaji Pokok</p>
                <p class="text-gray-900 font-semibold">Rp {{ number_format($employee->base_salary ?? 0, 0, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Status</p>
                @if ($employee->is_active)
                    <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">Aktif</span>
                @else
                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-600">Nonaktif</span>
                @endif
            </div>
            <div>
                <p class="text-sm text-gray-500">Face Recognition</p>
                @if ($employee->face_recognition_registered_at)
                    <p class="text-sm font-semibold text-gray-900">Terdaftar</p>
                    <p class="text-xs text-gray-600">{{ $employee->face_recognition_registered_at->format('d M Y H:i') }}</p>
                @else
                    <p class="text-sm text-gray-600">Belum terdaftar</p>
                @endif
                @if ($employee->face_recognition_scan_path)
                    <div class="mt-2">
                        <p class="text-xs text-gray-500">Scan wajah tersimpan</p>
                        <img src="{{ Storage::url($employee->face_recognition_scan_path) }}" alt="Scan wajah {{ $employee->name }}" class="mt-1 h-24 w-24 rounded-lg border border-gray-200 object-cover">
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat Payroll</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Periode</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal Bayar</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($employee->payrolls->sortByDesc('pay_date') as $payroll)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-600">{{ $payroll->period_start->format('d M Y') }} - {{ $payroll->period_end->format('d M Y') }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-600">{{ $payroll->pay_date->format('d M Y') }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-900 font-semibold">Rp {{ number_format($payroll->total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-600 text-right">
                                        <a href="{{ route('payrolls.show', $payroll) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-4 text-center text-sm text-gray-500">Belum ada payroll untuk karyawan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
