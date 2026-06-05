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
                            <option value="{{ $employee->id }}" data-base-salary="{{ $employee->base_salary ?? 0 }}" {{ (string) old('employee_id', $payroll->employee_id) === (string) $employee->id ? 'selected' : '' }}>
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

    <script>
        (() => {
            const autoPartLoanDeduction = @json($usePartLoanDeduction);
            const employeeSelect = document.getElementById('employee_id');
            const payDateInput = document.getElementById('pay_date');
            const deductionInput = document.getElementById('part_loan_deduction');
            const rows = document.getElementById('part_loan_rows');
            const warning = document.getElementById('part_loan_warning');
            const debug = document.getElementById('part_loan_debug');
            const endpoint = '{{ route('payrolls.part-loans') }}';
            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0}).format(Number(value || 0));
            const emptyRow = (message) => `<tr><td colspan="5" class="px-3 py-3 text-center text-gray-500">${message}</td></tr>`;
            const updateDebug = (payload, count = 0) => { if (!debug) return; debug.querySelector('[data-debug="employee_id"]').textContent = payload?.employee_id || employeeSelect.value || '-'; debug.querySelector('[data-debug="pay_date"]').textContent = payload?.pay_date || payDateInput.value || '-'; debug.querySelector('[data-debug="count"]').textContent = payload?.jumlah_bon_aktif_ditemukan ?? count; };
            const renderLoans = (loans) => { if (!loans.length) { rows.innerHTML = emptyRow('Tidak ada bon sparepart aktif untuk karyawan ini.'); return; } rows.innerHTML = loans.map((loan) => `<tr><td class="px-3 py-2 text-gray-700">${loan.loan_number}</td><td class="px-3 py-2 text-gray-700">${loan.issued_date || '-'}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.remaining_amount)}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.installment_amount)}</td><td class="px-3 py-2 text-right font-semibold text-gray-900">${formatRupiah(loan.deduction_amount)}</td></tr>${loan.warning ? `<tr><td colspan="5" class="px-3 pb-2 text-xs font-medium text-red-600">${loan.loan_number}: ${loan.warning}</td></tr>` : ''}`).join(''); };
            const refreshPartLoans = async () => {
                warning.classList.add('hidden'); warning.textContent = '';
                if (!autoPartLoanDeduction) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Potongan bon sparepart otomatis sedang nonaktif.'); updateDebug(null, 0); return; }
                if (!employeeSelect.value || !payDateInput.value) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Pilih karyawan dan tanggal bayar untuk melihat bon sparepart aktif.'); updateDebug(null, 0); return; }
                const params = new URLSearchParams({employee_id: employeeSelect.value, pay_date: payDateInput.value});
                try { const response = await fetch(`${endpoint}?${params.toString()}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}); if (!response.ok) throw new Error('Failed'); const payload = await response.json(); const loans = payload.loans || []; renderLoans(loans); deductionInput.value = Number(payload.total_part_loan_deduction || 0).toFixed(2); const warnings = loans.map((loan) => loan.warning).filter(Boolean); if (warnings.length) { warning.textContent = [...new Set(warnings)].join(', '); warning.classList.remove('hidden'); } updateDebug(payload.debug, loans.length); } catch (_error) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Gagal memuat data bon sparepart aktif.'); warning.textContent = 'Gagal memuat data bon sparepart aktif.'; warning.classList.remove('hidden'); updateDebug(null, 0); }
            };
            employeeSelect.addEventListener('change', refreshPartLoans); payDateInput.addEventListener('change', refreshPartLoans); refreshPartLoans();
        })();
    </script>
    @if ($useAttendancePayroll)
                        <p class="mt-1 text-xs text-gray-500">Dihitung otomatis dari absensi × gaji harian.</p>
                    @endif
                    @error('base_salary')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

    <script>
        (() => {
            const autoPartLoanDeduction = @json($usePartLoanDeduction);
            const employeeSelect = document.getElementById('employee_id');
            const payDateInput = document.getElementById('pay_date');
            const deductionInput = document.getElementById('part_loan_deduction');
            const rows = document.getElementById('part_loan_rows');
            const warning = document.getElementById('part_loan_warning');
            const debug = document.getElementById('part_loan_debug');
            const endpoint = '{{ route('payrolls.part-loans') }}';
            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0}).format(Number(value || 0));
            const emptyRow = (message) => `<tr><td colspan="5" class="px-3 py-3 text-center text-gray-500">${message}</td></tr>`;
            const updateDebug = (payload, count = 0) => { if (!debug) return; debug.querySelector('[data-debug="employee_id"]').textContent = payload?.employee_id || employeeSelect.value || '-'; debug.querySelector('[data-debug="pay_date"]').textContent = payload?.pay_date || payDateInput.value || '-'; debug.querySelector('[data-debug="count"]').textContent = payload?.jumlah_bon_aktif_ditemukan ?? count; };
            const renderLoans = (loans) => { if (!loans.length) { rows.innerHTML = emptyRow('Tidak ada bon sparepart aktif untuk karyawan ini.'); return; } rows.innerHTML = loans.map((loan) => `<tr><td class="px-3 py-2 text-gray-700">${loan.loan_number}</td><td class="px-3 py-2 text-gray-700">${loan.issued_date || '-'}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.remaining_amount)}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.installment_amount)}</td><td class="px-3 py-2 text-right font-semibold text-gray-900">${formatRupiah(loan.deduction_amount)}</td></tr>${loan.warning ? `<tr><td colspan="5" class="px-3 pb-2 text-xs font-medium text-red-600">${loan.loan_number}: ${loan.warning}</td></tr>` : ''}`).join(''); };
            const refreshPartLoans = async () => {
                warning.classList.add('hidden'); warning.textContent = '';
                if (!autoPartLoanDeduction) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Potongan bon sparepart otomatis sedang nonaktif.'); updateDebug(null, 0); return; }
                if (!employeeSelect.value || !payDateInput.value) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Pilih karyawan dan tanggal bayar untuk melihat bon sparepart aktif.'); updateDebug(null, 0); return; }
                const params = new URLSearchParams({employee_id: employeeSelect.value, pay_date: payDateInput.value});
                try { const response = await fetch(`${endpoint}?${params.toString()}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}); if (!response.ok) throw new Error('Failed'); const payload = await response.json(); const loans = payload.loans || []; renderLoans(loans); deductionInput.value = Number(payload.total_part_loan_deduction || 0).toFixed(2); const warnings = loans.map((loan) => loan.warning).filter(Boolean); if (warnings.length) { warning.textContent = [...new Set(warnings)].join(', '); warning.classList.remove('hidden'); } updateDebug(payload.debug, loans.length); } catch (_error) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Gagal memuat data bon sparepart aktif.'); warning.textContent = 'Gagal memuat data bon sparepart aktif.'; warning.classList.remove('hidden'); updateDebug(null, 0); }
            };
            employeeSelect.addEventListener('change', refreshPartLoans); payDateInput.addEventListener('change', refreshPartLoans); refreshPartLoans();
        })();
    </script>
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


            <div class="payroll-deduction-card payroll-deduction-card--kasbon rounded-lg border p-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-amber-900">Potongan Kasbon</p>
                        <p class="mt-1 text-xs text-amber-700">{{ $useCashAdvanceDeduction ? 'Aktif: sistem otomatis memotong kasbon aktif sesuai installment_amount.' : 'Nonaktif dari Pengaturan HRD: payroll tidak memotong kasbon.' }}</p>
                    </div>
                    <div class="text-right">
                        <label class="block text-xs font-semibold text-amber-800" for="cash_advance_deduction">Total Potongan Kasbon</label>
                        <input type="number" id="cash_advance_deduction" name="cash_advance_deduction" min="0" step="0.01" value="{{ old('cash_advance_deduction', $payroll->cash_advance_deduction) }}" {{ $useCashAdvanceDeduction ? 'readonly' : 'readonly' }}
                            class="payroll-deduction-card__input mt-1 w-44 rounded-lg border px-3 py-2 text-right text-sm font-semibold">
                    </div>
                </div>
                <div class="payroll-deduction-card__table mt-3 overflow-hidden rounded-lg border">
                    <table class="min-w-full divide-y divide-amber-100 text-sm">
                        <thead class="bg-amber-50 text-xs uppercase text-amber-700">
                            <tr><th class="px-3 py-2 text-left">Nomor</th><th class="px-3 py-2 text-right">Sisa</th><th class="px-3 py-2 text-right">Cicilan</th><th class="px-3 py-2 text-right">Potongan</th></tr>
                        </thead>
                        <tbody id="cash_advance_rows" class="divide-y divide-amber-50">
                            @forelse ($activeCashAdvances as $advance)
                                <tr>
                                    <td class="px-3 py-2 text-gray-700">{{ $advance->kasbon_number }}</td>
                                    <td class="px-3 py-2 text-right text-gray-700">Rp {{ number_format($advance->remaining_amount, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-gray-700">Rp {{ number_format($advance->installment_amount ?? 0, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold text-gray-900">Rp {{ number_format(min($advance->installment_amount ?? 0, $advance->remaining_amount), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-3 text-center text-gray-500">Tidak ada kasbon aktif untuk karyawan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p id="cash_advance_warning" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                @if (config('app.debug'))
                    <div id="cash_advance_debug" class="payroll-deduction-card__debug mt-2 rounded border px-3 py-2 text-xs">
                        Debug kasbon: employee_id=<span data-debug="employee_id">{{ $cashAdvanceDebug['employee_id'] ?? '-' }}</span>,
                        pay_date=<span data-debug="pay_date">{{ $cashAdvanceDebug['pay_date'] ?? '-' }}</span>,
                        jumlah=<span data-debug="count">{{ $cashAdvanceDebug['jumlah_kasbon_ditemukan'] ?? 0 }}</span>
                    </div>
                @endif
                @error('cash_advance_deduction')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>



            <div class="payroll-deduction-card payroll-deduction-card--part-loan rounded-lg border p-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-blue-900">Potongan Bon Sparepart</p>
                        <p class="mt-1 text-xs text-blue-700">{{ $usePartLoanDeduction ? 'Aktif: sistem otomatis memotong Bon Sparepart Karyawan aktif sesuai nominal cicilan.' : 'Nonaktif dari Pengaturan HRD: payroll tidak memotong bon sparepart.' }}</p>
                    </div>
                    <div class="text-right">
                        <label class="block text-xs font-semibold text-blue-800" for="part_loan_deduction">Total Potongan Bon Sparepart</label>
                        <input type="number" id="part_loan_deduction" name="part_loan_deduction" min="0" step="0.01" value="{{ old('part_loan_deduction', $defaultPartLoanDeduction) }}" readonly
                            class="payroll-deduction-card__input mt-1 w-44 rounded-lg border px-3 py-2 text-right text-sm font-semibold">
                    </div>
                </div>
                <div class="payroll-deduction-card__table mt-3 overflow-hidden rounded-lg border">
                    <table class="min-w-full divide-y divide-blue-100 text-sm">
                        <thead class="bg-blue-50 text-xs uppercase text-blue-700"><tr><th class="px-3 py-2 text-left">Nomor Bon</th><th class="px-3 py-2 text-left">Issued</th><th class="px-3 py-2 text-right">Sisa</th><th class="px-3 py-2 text-right">Cicilan</th><th class="px-3 py-2 text-right">Dipotong</th></tr></thead>
                        <tbody id="part_loan_rows" class="divide-y divide-blue-50">
                            @forelse ($activePartLoans as $loan)
                                <tr><td class="px-3 py-2 text-gray-700">{{ $loan->loan_number }}</td><td class="px-3 py-2 text-gray-700">{{ $loan->issued_date?->format('d M Y') }}</td><td class="px-3 py-2 text-right text-gray-700">Rp {{ number_format($loan->remaining_amount, 0, ',', '.') }}</td><td class="px-3 py-2 text-right text-gray-700">Rp {{ number_format($loan->installment_amount ?? 0, 0, ',', '.') }}</td><td class="px-3 py-2 text-right font-semibold text-gray-900">Rp {{ number_format(min($loan->installment_amount ?? 0, $loan->remaining_amount), 0, ',', '.') }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-3 text-center text-gray-500">Tidak ada bon sparepart aktif untuk karyawan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p id="part_loan_warning" class="mt-2 hidden text-sm font-medium text-red-600"></p>
                @if (config('app.debug'))
                    <div id="part_loan_debug" class="payroll-deduction-card__debug mt-2 rounded border px-3 py-2 text-xs">
                        Debug bon sparepart: employee_id=<span data-debug="employee_id">{{ $partLoanDebug['employee_id'] ?? '-' }}</span>, pay_date=<span data-debug="pay_date">{{ $partLoanDebug['pay_date'] ?? '-' }}</span>, jumlah=<span data-debug="count">{{ $partLoanDebug['jumlah_bon_aktif_ditemukan'] ?? 0 }}</span>
                    </div>
                @endif
                @error('part_loan_deduction')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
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
    <script>
        (() => {
            const autoCashAdvanceDeduction = @json($useCashAdvanceDeduction);
            const employeeSelect = document.getElementById('employee_id');
            const payDateInput = document.getElementById('pay_date');
            const deductionInput = document.getElementById('cash_advance_deduction');
            const rows = document.getElementById('cash_advance_rows');
            const warning = document.getElementById('cash_advance_warning');
            const debug = document.getElementById('cash_advance_debug');
            const endpoint = '{{ route('payrolls.cash-advances') }}';

            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(Number(value || 0));

            const emptyRow = (message) => `<tr><td colspan="4" class="px-3 py-3 text-center text-gray-500">${message}</td></tr>`;

            const updateDebug = (payload, count = 0) => {
                if (!debug) {
                    return;
                }

                debug.querySelector('[data-debug="employee_id"]').textContent = payload?.employee_id || employeeSelect.value || '-';
                debug.querySelector('[data-debug="pay_date"]').textContent = payload?.pay_date || payDateInput.value || '-';
                debug.querySelector('[data-debug="count"]').textContent = payload?.jumlah_kasbon_ditemukan ?? count;
            };

            const renderAdvances = (advances) => {
                if (!advances.length) {
                    rows.innerHTML = emptyRow('Tidak ada kasbon aktif untuk karyawan ini.');
                    return;
                }

                rows.innerHTML = advances.map((advance) => `
                    <tr>
                        <td class="px-3 py-2 text-gray-700">${advance.kasbon_number}</td>
                        <td class="px-3 py-2 text-right text-gray-700">${formatRupiah(advance.remaining_amount)}</td>
                        <td class="px-3 py-2 text-right text-gray-700">${formatRupiah(advance.installment_amount)}</td>
                        <td class="px-3 py-2 text-right font-semibold text-gray-900">${formatRupiah(advance.deduction_amount)}</td>
                    </tr>
                    ${advance.warning ? `<tr><td colspan="4" class="px-3 pb-2 text-xs font-medium text-red-600">${advance.kasbon_number}: ${advance.warning}</td></tr>` : ''}
                `).join('');
            };

            const refreshCashAdvances = async () => {
                warning.classList.add('hidden');
                warning.textContent = '';

                if (!autoCashAdvanceDeduction) {
                    deductionInput.value = Number(0).toFixed(2);
                    rows.innerHTML = emptyRow('Potongan kasbon otomatis nonaktif dari Pengaturan HRD.');
                    updateDebug(null, 0);
                    return;
                }

                if (!employeeSelect.value || !payDateInput.value) {
                    deductionInput.value = Number(0).toFixed(2);
                    rows.innerHTML = emptyRow('Pilih karyawan dan tanggal bayar untuk melihat kasbon aktif.');
                    updateDebug(null, 0);
                    return;
                }

                const params = new URLSearchParams({
                    employee_id: employeeSelect.value,
                    pay_date: payDateInput.value,
                });

                try {
                    const response = await fetch(`${endpoint}?${params.toString()}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!response.ok) {
                        throw new Error('Failed to load cash advances');
                    }

                    const payload = await response.json();
                    const advances = payload.advances || [];
                    renderAdvances(advances);
                    deductionInput.value = Number(payload.total_cash_advance_deduction || 0).toFixed(2);

                    const warnings = advances.map((advance) => advance.warning).filter(Boolean);
                    if (warnings.length) {
                        warning.textContent = [...new Set(warnings)].join(', ');
                        warning.classList.remove('hidden');
                    }

                    updateDebug(payload.debug, advances.length);
                } catch (_error) {
                    deductionInput.value = Number(0).toFixed(2);
                    rows.innerHTML = emptyRow('Gagal memuat data kasbon aktif.');
                    warning.textContent = 'Gagal memuat data kasbon aktif.';
                    warning.classList.remove('hidden');
                    updateDebug(null, 0);
                }
            };

            employeeSelect.addEventListener('change', refreshCashAdvances);
            payDateInput.addEventListener('change', refreshCashAdvances);
            refreshCashAdvances();
        })();
    </script>

    <script>
        (() => {
            const autoPartLoanDeduction = @json($usePartLoanDeduction);
            const employeeSelect = document.getElementById('employee_id');
            const payDateInput = document.getElementById('pay_date');
            const deductionInput = document.getElementById('part_loan_deduction');
            const rows = document.getElementById('part_loan_rows');
            const warning = document.getElementById('part_loan_warning');
            const debug = document.getElementById('part_loan_debug');
            const endpoint = '{{ route('payrolls.part-loans') }}';
            const formatRupiah = (value) => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0}).format(Number(value || 0));
            const emptyRow = (message) => `<tr><td colspan="5" class="px-3 py-3 text-center text-gray-500">${message}</td></tr>`;
            const updateDebug = (payload, count = 0) => { if (!debug) return; debug.querySelector('[data-debug="employee_id"]').textContent = payload?.employee_id || employeeSelect.value || '-'; debug.querySelector('[data-debug="pay_date"]').textContent = payload?.pay_date || payDateInput.value || '-'; debug.querySelector('[data-debug="count"]').textContent = payload?.jumlah_bon_aktif_ditemukan ?? count; };
            const renderLoans = (loans) => { if (!loans.length) { rows.innerHTML = emptyRow('Tidak ada bon sparepart aktif untuk karyawan ini.'); return; } rows.innerHTML = loans.map((loan) => `<tr><td class="px-3 py-2 text-gray-700">${loan.loan_number}</td><td class="px-3 py-2 text-gray-700">${loan.issued_date || '-'}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.remaining_amount)}</td><td class="px-3 py-2 text-right text-gray-700">${formatRupiah(loan.installment_amount)}</td><td class="px-3 py-2 text-right font-semibold text-gray-900">${formatRupiah(loan.deduction_amount)}</td></tr>${loan.warning ? `<tr><td colspan="5" class="px-3 pb-2 text-xs font-medium text-red-600">${loan.loan_number}: ${loan.warning}</td></tr>` : ''}`).join(''); };
            const refreshPartLoans = async () => {
                warning.classList.add('hidden'); warning.textContent = '';
                if (!autoPartLoanDeduction) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Potongan bon sparepart otomatis sedang nonaktif.'); updateDebug(null, 0); return; }
                if (!employeeSelect.value || !payDateInput.value) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Pilih karyawan dan tanggal bayar untuk melihat bon sparepart aktif.'); updateDebug(null, 0); return; }
                const params = new URLSearchParams({employee_id: employeeSelect.value, pay_date: payDateInput.value});
                try { const response = await fetch(`${endpoint}?${params.toString()}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}); if (!response.ok) throw new Error('Failed'); const payload = await response.json(); const loans = payload.loans || []; renderLoans(loans); deductionInput.value = Number(payload.total_part_loan_deduction || 0).toFixed(2); const warnings = loans.map((loan) => loan.warning).filter(Boolean); if (warnings.length) { warning.textContent = [...new Set(warnings)].join(', '); warning.classList.remove('hidden'); } updateDebug(payload.debug, loans.length); } catch (_error) { deductionInput.value = Number(0).toFixed(2); rows.innerHTML = emptyRow('Gagal memuat data bon sparepart aktif.'); warning.textContent = 'Gagal memuat data bon sparepart aktif.'; warning.classList.remove('hidden'); updateDebug(null, 0); }
            };
            employeeSelect.addEventListener('change', refreshPartLoans); payDateInput.addEventListener('change', refreshPartLoans); refreshPartLoans();
        })();
    </script>
    @if (! $useAttendancePayroll)
        <script>
            (() => {
                const employeeInput = document.getElementById('employee_id');
                const baseSalaryInput = document.getElementById('base_salary');

                if (!employeeInput || !baseSalaryInput) {
                    return;
                }

                const updateBaseSalaryFromEmployee = () => {
                    const selectedOption = employeeInput.options[employeeInput.selectedIndex];
                    const baseSalary = selectedOption?.dataset.baseSalary ?? 0;
                    baseSalaryInput.value = Number(baseSalary || 0).toFixed(2);
                };

                employeeInput.addEventListener('change', updateBaseSalaryFromEmployee);
            })();
        </script>
    @endif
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
