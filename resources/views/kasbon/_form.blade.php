<div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="block text-sm font-semibold text-gray-700" for="employee_id">Karyawan</label>
            <select id="employee_id" name="employee_id" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Pilih karyawan</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" {{ (string) old('employee_id', $kasbon->employee_id ?? '') === (string) $employee->id ? 'selected' : '' }}>{{ $employee->name }}{{ $employee->position ? ' - '.$employee->position : '' }}</option>
                @endforeach
            </select>
            @error('employee_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700" for="request_date">Tanggal Pengajuan</label>
            <input type="date" id="request_date" name="request_date" value="{{ old('request_date', isset($kasbon) ? $kasbon->request_date?->toDateString() : now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            @error('request_date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label class="block text-sm font-semibold text-gray-700" for="amount">Jumlah Kasbon</label>
            <input type="number" id="amount" name="amount" min="1" step="0.01" value="{{ old('amount', $kasbon->amount ?? 0) }}" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            @error('amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700" for="installment_amount">Nominal Cicilan</label>
            <input type="number" id="installment_amount" name="installment_amount" min="0" step="0.01" value="{{ old('installment_amount', $kasbon->installment_amount ?? 0) }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
            @error('installment_amount')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700" for="installment_type">Tipe Cicilan</label>
            <select id="installment_type" name="installment_type" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                <option value="payroll_deduction" {{ old('installment_type', $kasbon->installment_type ?? 'payroll_deduction') === 'payroll_deduction' ? 'selected' : '' }}>Potong Payroll</option>
                <option value="manual" {{ old('installment_type', $kasbon->installment_type ?? '') === 'manual' ? 'selected' : '' }}>Manual</option>
            </select>
            @error('installment_type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-700" for="reason">Keperluan Kasbon</label>
        <textarea id="reason" name="reason" rows="3" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">{{ old('reason', $kasbon->reason ?? '') }}</textarea>
        @error('reason')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-sm font-semibold text-gray-700" for="note">Catatan</label>
        <textarea id="note" name="note" rows="2" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">{{ old('note', $kasbon->note ?? '') }}</textarea>
        @error('note')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
