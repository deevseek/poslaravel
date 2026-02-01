<x-app-layout title="Pengaturan HRD">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pengaturan HRD</h1>
            <p class="text-gray-600">Atur jam kerja standar untuk perhitungan absensi karyawan.</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
            <form action="{{ route('hrd-settings.update') }}" method="POST" class="space-y-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::HRD_WORK_START }}">Jam Masuk Kerja</label>
                        <input type="time" id="{{ App\Models\Setting::HRD_WORK_START }}"
                            name="{{ App\Models\Setting::HRD_WORK_START }}"
                            value="{{ old(App\Models\Setting::HRD_WORK_START, $settings[App\Models\Setting::HRD_WORK_START] ?? '09:00') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::HRD_WORK_START)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::HRD_WORK_END }}">Jam Pulang Kerja</label>
                        <input type="time" id="{{ App\Models\Setting::HRD_WORK_END }}"
                            name="{{ App\Models\Setting::HRD_WORK_END }}"
                            value="{{ old(App\Models\Setting::HRD_WORK_END, $settings[App\Models\Setting::HRD_WORK_END] ?? '17:00') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::HRD_WORK_END)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    <p class="font-semibold">Integrasi Absensi</p>
                    <p class="text-xs text-blue-600">Jam masuk menentukan status terlambat, sedangkan jam pulang dipakai untuk mendeteksi pulang cepat.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan HRD</button>
                </div>
            </form>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Face Recognition</h2>
            <p class="mt-1 text-sm text-gray-500">Status layanan dan parameter integrasi absensi.</p>

            <div class="mt-4 flex items-center gap-2 text-sm">
                <span class="font-semibold text-gray-700">Status:</span>
                <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold {{ $faceRecognitionStatus['healthy'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                    <span class="h-2 w-2 rounded-full {{ $faceRecognitionStatus['healthy'] ? 'bg-green-500' : 'bg-red-500' }}"></span>
                    {{ strtoupper($faceRecognitionStatus['status']) }}
                </span>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ $faceRecognitionStatus['message'] }}</p>

            <div class="mt-4 space-y-3 text-sm text-gray-700">
                <div>
                    <p class="text-xs uppercase text-gray-500">Base URL</p>
                    <p class="break-all font-semibold">{{ $faceRecognitionStatus['base_url'] }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-500">Health Check</p>
                    <p class="break-all font-semibold">{{ $faceRecognitionStatus['health_url'] }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-500">Timeout</p>
                    <p class="font-semibold">{{ $faceRecognitionStatus['timeout'] }}s</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-500">Confidence Threshold</p>
                    <p class="font-semibold">{{ number_format($faceRecognitionStatus['confidence_threshold'], 2) }}</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
