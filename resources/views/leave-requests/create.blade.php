<x-app-layout title="Create Ijin">
    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Create Ijin</h1>
                <p class="text-sm text-gray-600">Isi form berikut untuk mengajukan ijin kepada HRD.</p>
            </div>
            <a href="{{ route('leave-requests.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Kembali
            </a>
        </div>

        @if (session('error'))
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="rounded-xl border border-blue-100 bg-white p-6 shadow-sm">
            <form method="POST" action="{{ route('leave-requests.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4">
                @csrf

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Tanggal Ijin</label>
                    <input type="date" name="leave_date" value="{{ old('leave_date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('leave_date')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Jenis Ijin</label>
                    <select name="leave_type" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="sick" {{ old('leave_type') === 'sick' ? 'selected' : '' }}>Sakit (tetap dihitung gaji, wajib surat dokter)</option>
                        <option value="family" {{ old('leave_type') === 'family' ? 'selected' : '' }}>Acara Keluarga (tidak dihitung gaji/alpha)</option>
                        <option value="other" {{ old('leave_type') === 'other' ? 'selected' : '' }}>Lainnya (tidak dihitung gaji/alpha)</option>
                    </select>
                    @error('leave_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Alasan</label>
                    <textarea name="reason" rows="4" placeholder="Contoh: Ijin sakit / urusan keluarga" class="w-full rounded-lg border-gray-300 text-sm">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-500">Lampiran Surat Dokter (wajib jika sakit)</label>
                    <input type="file" name="doctor_note" accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('doctor_note')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
