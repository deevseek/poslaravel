<x-app-layout title="Pengaturan HRD">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pengaturan HRD</h1>
            <p class="text-gray-600">Atur jumlah shift (1-3) dan jam kerja untuk perhitungan absensi karyawan.</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
            <form action="{{ route('hrd-settings.update') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::HRD_SHIFT_COUNT }}">Jumlah Shift</label>
                    <select id="{{ App\Models\Setting::HRD_SHIFT_COUNT }}" name="{{ App\Models\Setting::HRD_SHIFT_COUNT }}" class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @for ($i = 1; $i <= 3; $i++)
                            <option value="{{ $i }}" {{ (int) old(App\Models\Setting::HRD_SHIFT_COUNT, $shiftCount) === $i ? 'selected' : '' }}>{{ $i }} Shift</option>
                        @endfor
                    </select>
                    @error(App\Models\Setting::HRD_SHIFT_COUNT)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @for ($shift = 1; $shift <= 3; $shift++)
                        @php
                            $startKey = constant(App\Models\Setting::class.'::HRD_SHIFT_'.$shift.'_START');
                            $endKey = constant(App\Models\Setting::class.'::HRD_SHIFT_'.$shift.'_END');
                            $isVisible = (int) old(App\Models\Setting::HRD_SHIFT_COUNT, $shiftCount) >= $shift;
                            $defaultStart = $shiftSchedules[$shift]['start'] ?? '09:00';
                            $defaultEnd = $shiftSchedules[$shift]['end'] ?? '17:00';
                        @endphp
                        <div class="space-y-4 rounded-lg border border-gray-200 p-4 shift-group" data-shift="{{ $shift }}" style="{{ $isVisible ? '' : 'display: none;' }}">
                            <p class="text-sm font-semibold text-gray-800">Shift {{ $shift }}</p>
                            <div>
                                <label class="block text-xs font-medium text-gray-600" for="{{ $startKey }}">Jam Masuk</label>
                                <input type="time" id="{{ $startKey }}" name="{{ $startKey }}" value="{{ old($startKey, $settings[$startKey] ?? $defaultStart) }}" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @error($startKey)
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600" for="{{ $endKey }}">Jam Pulang</label>
                                <input type="time" id="{{ $endKey }}" name="{{ $endKey }}" value="{{ old($endKey, $settings[$endKey] ?? $defaultEnd) }}" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @error($endKey)
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endfor
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS }}">Maksimal Keterlambatan Check-in (jam)</label>
                    <input
                        type="number"
                        min="0"
                        max="12"
                        step="1"
                        id="{{ App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS }}"
                        name="{{ App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS }}"
                        value="{{ old(App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS, (int) ($settings[App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS] ?? 2)) }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        required
                    >
                    <p class="mt-1 text-xs text-gray-500">Contoh: isi 2 agar check-in lebih dari 2 jam setelah jam masuk shift otomatis ditolak.</p>
                    @error(App\Models\Setting::HRD_MAX_LATE_CHECKIN_HOURS)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>


                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Face Recognition untuk Absensi</p>
                            <p class="mt-1 text-xs text-gray-600">Matikan jika absensi ingin langsung berdasarkan akun login tanpa identifikasi wajah.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center">
                            <input
                                type="checkbox"
                                name="{{ App\Models\Setting::HRD_FACE_RECOGNITION_ENABLED }}"
                                value="1"
                                class="peer sr-only"
                                {{ old(App\Models\Setting::HRD_FACE_RECOGNITION_ENABLED, $settings[App\Models\Setting::HRD_FACE_RECOGNITION_ENABLED] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <div class="peer relative h-6 w-11 rounded-full bg-gray-200 transition-colors peer-checked:bg-blue-600 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 peer-focus:ring-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                        </label>
                    </div>
                    @error(App\Models\Setting::HRD_FACE_RECOGNITION_ENABLED)
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Payroll otomatis dari absensi</p>
                            <p class="mt-1 text-xs text-gray-600">Jika aktif, gaji pokok payroll dihitung otomatis dari gaji karyawan di modul Karyawan lalu diprorata berdasarkan jumlah absensi pada periode payroll.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center">
                            <input
                                type="checkbox"
                                name="{{ App\Models\Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED }}"
                                value="1"
                                class="peer sr-only"
                                {{ old(App\Models\Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED, $settings[App\Models\Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED] ?? '0') == '1' ? 'checked' : '' }}
                            >
                            <div class="peer relative h-6 w-11 rounded-full bg-gray-200 transition-colors peer-checked:bg-blue-600 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 peer-focus:ring-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                        </label>
                    </div>
                    @error(App\Models\Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED)
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Potongan payroll otomatis</p>
                            <p class="mt-1 text-xs text-gray-600">Jika aktif, potongan payroll dihitung otomatis dari total keterlambatan absensi. Jika nonaktif, nilai potongan diinput manual saat membuat/edit payroll.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center">
                            <input
                                type="checkbox"
                                name="{{ App\Models\Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED }}"
                                value="1"
                                class="peer sr-only"
                                {{ old(App\Models\Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED, $settings[App\Models\Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <div class="peer relative h-6 w-11 rounded-full bg-gray-200 transition-colors peer-checked:bg-blue-600 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 peer-focus:ring-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                        </label>
                    </div>
                    @error(App\Models\Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED)
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>


                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Potong kasbon otomatis dari payroll</p>
                            <p class="mt-1 text-xs text-gray-600">Jika aktif, payroll otomatis mengambil kasbon aktif karyawan dan memotong sesuai nominal cicilan. Jika nonaktif, payroll tidak memotong kasbon.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center">
                            <input
                                type="checkbox"
                                name="{{ App\Models\Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED }}"
                                value="1"
                                class="peer sr-only"
                                {{ old(App\Models\Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED, $settings[App\Models\Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <div class="peer relative h-6 w-11 rounded-full bg-gray-200 transition-colors peer-checked:bg-blue-600 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 peer-focus:ring-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                        </label>
                    </div>
                    @error(App\Models\Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED)
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>



                <div class="rounded-lg border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Potong bon sparepart otomatis dari payroll</p>
                            <p class="mt-1 text-xs text-gray-600">Jika aktif, payroll otomatis mengambil Bon Sparepart Karyawan aktif dan memotong sesuai nominal cicilan. Pengaturan ini terpisah dari kasbon uang.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center">
                            <input type="checkbox" name="{{ App\Models\Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED }}" value="1" class="peer sr-only" {{ old(App\Models\Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED, $settings[App\Models\Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED] ?? '1') == '1' ? 'checked' : '' }}>
                            <div class="peer relative h-6 w-11 rounded-full bg-gray-200 transition-colors peer-checked:bg-blue-600 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 peer-focus:ring-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                        </label>
                    </div>
                    @error(App\Models\Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    <p class="font-semibold">Integrasi Absensi</p>
                    <p class="text-xs text-blue-600">Absensi akan menggunakan jadwal shift yang dipilih saat check-in/check-out, termasuk shift malam lintas hari.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan HRD</button>
                </div>
            </form>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Status Face Recognition</h2>

            <div class="mt-4 flex items-center gap-2 text-sm">
                <span class="font-semibold text-gray-700">Status:</span>
                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $faceRecognitionStatus['healthy'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                    <span class="h-2 w-2 rounded-full {{ $faceRecognitionStatus['healthy'] ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    {{ $faceRecognitionStatus['healthy'] ? 'ONLINE' : 'OFFLINE' }}
                </span>
            </div>
        </div>
    </div>

    <script>
        const shiftCountSelect = document.getElementById('{{ App\Models\Setting::HRD_SHIFT_COUNT }}');
        const shiftGroups = document.querySelectorAll('.shift-group');

        function syncShiftFields() {
            const count = Number(shiftCountSelect.value || 1);

            shiftGroups.forEach(group => {
                const shift = Number(group.dataset.shift);
                group.style.display = shift <= count ? '' : 'none';
            });
        }

        shiftCountSelect.addEventListener('change', syncShiftFields);
        syncShiftFields();
    </script>
</x-app-layout>
