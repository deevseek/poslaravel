<x-app-layout title="Edit Payroll">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Edit Payroll</h1>
            <p class="text-gray-600">Perbarui data gaji dan sinkronkan ke keuangan.</p>
        </div>
        <a href="{{ route('payrolls.show', $payroll) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali ke detail</a>
    </div>

    @php
        $selectedEmployee = $employees->firstWhere('id', old('employee_id', $payroll->employee_id));
        $defaultSalary = old('base_salary', $payroll->base_salary ?? ($selectedEmployee?->base_salary ?? 0));
        $defaultDailySalary = $defaultDailySalary ?? 0;
    @endphp

    <form action="{{ route('payrolls.update', $payroll) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="employee_id">Karyawan</label>
                    <select id="employee_id" name="employee_id" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih karyawan</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ (string) old('employee_id', $payroll->employee_id) === (string) $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }}{{ $employee->position ? ' - ' . $employee->position : '' }}{{ $employee->user ? ' (' . $employee->user->name . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="pay_date">Tanggal Bayar</label>
                    <input type="date" id="pay_date" name="pay_date" value="{{ old('pay_date', $payroll->pay_date->toDateString()) }}" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('pay_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="period_start">Periode Mulai</label>
                    <input type="date" id="period_start" name="period_start" value="{{ old('period_start', $payroll->period_start->toDateString()) }}" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('period_start')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="period_end">Periode Selesai</label>
                    <input type="date" id="period_end" name="period_end" value="{{ old('period_end', $payroll->period_end->toDateString()) }}" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('period_end')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="base_salary">Gaji Pokok</label>
                    <input type="number" id="base_salary" name="base_salary" min="0" step="0.01" value="{{ $defaultSalary }}" required {{ $useAttendancePayroll ? 'readonly' : '' }}
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @if ($useAttendancePayroll)
                        <p class="mt-1 text-xs text-gray-500">Dihitung otomatis dari absensi × gaji harian.</p>
                    @endif
                    @error('base_salary')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @if ($useAttendancePayroll)
                    <div>
                        <label class="block text-sm font-semibold text-gray-700" for="daily_salary">Gaji Harian</label>
                        <input type="number" id="daily_salary" min="0" step="0.01" value="{{ $defaultDailySalary }}" readonly
                            class="mt-1 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                        <p class="mt-1 text-xs text-gray-500">Otomatis dihitung dari gaji karyawan pada modul Karyawan berdasarkan periode payroll.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700" for="attendance_days_preview">Jumlah Kehadiran</label>
                        <input type="number" id="attendance_days_preview" value="0" readonly
                            class="mt-1 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                        <p class="mt-1 text-xs text-gray-500">Diambil otomatis dari absensi sesuai periode payroll.</p>
                    </div>
                @endif
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="allowance">Tunjangan</label>
                    <input type="number" id="allowance" name="allowance" min="0" step="0.01" value="{{ old('allowance', $payroll->allowance ?? 0) }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('allowance')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="deduction">Potongan</label>
                    <input type="number" id="deduction" name="deduction" min="0" step="0.01" value="{{ old('deduction', $payroll->deduction ?? 0) }}" {{ $useAttendancePayroll && $useAutoDeduction ? 'readonly' : '' }}
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none {{ $useAttendancePayroll && $useAutoDeduction ? 'bg-gray-50 text-gray-700' : '' }}">
                    @if ($useAttendancePayroll && $useAutoDeduction)
                        <p class="mt-1 text-xs text-gray-500">Otomatis dari total menit telat (gaji harian ÷ jam shift).</p>
                    @elseif ($useAttendancePayroll)
                        <p class="mt-1 text-xs text-gray-500">Isi manual. Potongan otomatis bisa diaktifkan dari Pengaturan HRD.</p>
                    @endif
                    @error('deduction')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>


            <div class="rounded-lg border border-amber-100 bg-amber-50 p-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-amber-900">Potongan Kasbon</p>
                        <p class="mt-1 text-xs text-amber-700">{{ $useCashAdvanceDeduction ? 'Aktif: sistem otomatis memotong kasbon aktif sesuai installment_amount.' : 'Nonaktif dari Pengaturan HRD: payroll tidak memotong kasbon.' }}</p>
                    </div>
                    <div class="text-right">
                        <label class="block text-xs font-semibold text-amber-800" for="cash_advance_deduction">Total Potongan Kasbon</label>
                        <input type="number" id="cash_advance_deduction" name="cash_advance_deduction" min="0" step="0.01" value="{{ old('cash_advance_deduction', $payroll->cash_advance_deduction) }}" {{ $useCashAdvanceDeduction ? 'readonly' : 'readonly' }}
                            class="mt-1 w-44 rounded-lg border border-amber-200 bg-white px-3 py-2 text-right text-sm font-semibold text-amber-900">
                    </div>
                </div>
                <div class="mt-3 overflow-hidden rounded-lg border border-amber-100 bg-white">
                    <table class="min-w-full divide-y divide-amber-100 text-sm">
                        <thead class="bg-amber-50 text-xs uppercase text-amber-700">
                            <tr><th class="px-3 py-2 text-left">Nomor</th><th class="px-3 py-2 text-right">Sisa</th><th class="px-3 py-2 text-right">Cicilan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-amber-50">
                            @forelse ($activeCashAdvances as $advance)
                                <tr>
                                    <td class="px-3 py-2 text-gray-700">{{ $advance->kasbon_number }}</td>
                                    <td class="px-3 py-2 text-right text-gray-700">Rp {{ number_format($advance->remaining_amount, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold text-gray-900">Rp {{ number_format(min($advance->installment_amount ?: $advance->remaining_amount, $advance->remaining_amount), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-3 py-3 text-center text-gray-500">Tidak ada kasbon aktif untuk karyawan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @error('cash_advance_deduction')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700" for="note">Catatan</label>
                <textarea id="note" name="note" rows="2"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">{{ old('note', $payroll->note) }}</textarea>
                @error('note')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('payrolls.show', $payroll) }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Perubahan</button>
        </div>
    </form>
    @if ($useAttendancePayroll)
        <script>
            const employeeInput = document.getElementById('employee_id');
            const periodStartInput = document.getElementById('period_start');
            const periodEndInput = document.getElementById('period_end');
            const dailySalaryInput = document.getElementById('daily_salary');
            const baseSalaryInput = document.getElementById('base_salary');
            const attendancePreviewInput = document.getElementById('attendance_days_preview');
            const deductionInput = document.getElementById('deduction');
            const summaryUrl = '{{ route('payrolls.attendance-summary') }}';

            const updateBaseSalary = () => {
                const attendanceDays = Number(attendancePreviewInput.value || 0);
                const dailySalary = Number(dailySalaryInput.value || 0);
                baseSalaryInput.value = (attendanceDays * dailySalary).toFixed(2);
            };

            const refreshAttendanceSummary = async () => {
                if (!employeeInput.value || !periodStartInput.value || !periodEndInput.value) {
                    attendancePreviewInput.value = 0;
                    deductionInput.value = 0;
                    updateBaseSalary();
                    return;
                }

                const params = new URLSearchParams({
                    employee_id: employeeInput.value,
                    period_start: periodStartInput.value,
                    period_end: periodEndInput.value,
                });

                try {
                    const response = await fetch(`${summaryUrl}?${params.toString()}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Failed to load attendance summary');
                    }

                    const payload = await response.json();
                    attendancePreviewInput.value = Number(payload.attendance_days || 0);
                    dailySalaryInput.value = Number(payload.daily_salary || 0).toFixed(2);
                    if (payload.auto_deduction_enabled) {
                        deductionInput.value = Number(payload.late_deduction || 0).toFixed(2);
                    }
                    updateBaseSalary();
                } catch (_error) {
                    attendancePreviewInput.value = 0;
                    dailySalaryInput.value = 0;
                    if ({{ $useAutoDeduction ? 'true' : 'false' }}) {
                        deductionInput.value = 0;
                    }
                    updateBaseSalary();
                }
            };

            [employeeInput, periodStartInput, periodEndInput].forEach((input) => {
                input.addEventListener('change', refreshAttendanceSummary);
            });
            refreshAttendanceSummary();
        </script>
    @endif
</x-app-layout>
