<x-app-layout title="Catat Absensi">
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">{{ $faceRecognitionEnabled ? 'Presensi Biometrik' : 'Presensi Foto' }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $faceRecognitionEnabled ? 'Silakan menghadap kamera untuk verifikasi wajah otomatis.' : 'Face recognition sedang nonaktif. Foto hanya sebagai dokumentasi absensi akun login.' }}</p>
            </div>
            <a href="{{ route('attendances.index') }}" class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-500 transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Kembali ke daftar
            </a>
        </div>

        <form id="attendance-form" action="{{ route('attendances.store') }}" method="POST">
            @csrf
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                
                <div class="lg:col-span-5 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                        <div class="p-1 bg-slate-900 aspect-video relative group">
                            <video id="face-recognition-webcam" class="w-full h-full object-cover rounded-xl transform -scale-x-100" autoplay playsinline muted></video>
                            
                            <div class="absolute inset-0 border-2 border-indigo-500/30 rounded-xl pointer-events-none animate-pulse"></div>
                            
                            <div class="absolute bottom-4 left-4 right-4">
                                <div id="face-recognition-webcam-status" class="bg-black/60 backdrop-blur-md text-white text-[10px] py-2 px-3 rounded-lg text-center border border-white/10">
                                    Memulai kamera...
                                </div>
                            </div>
                        </div>

                        <div class="p-6">
                            <button type="button" id="face-recognition-capture" class="w-full flex justify-center items-center py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm shadow-lg shadow-indigo-100 transition-all active:scale-95">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                                {{ $faceRecognitionEnabled ? 'Scan Ulang Wajah' : 'Ambil Foto Absensi' }}
                            </button>

                            <div class="mt-6 space-y-4">
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Hasil Deteksi</p>
                                    <h4 id="detected-employee-name" class="text-base font-bold text-slate-900 italic">{{ $faceRecognitionEnabled ? 'Menunggu pindaian...' : 'Verifikasi wajah dinonaktifkan' }}</h4>
                                    <p id="detected-employee-status" class="mt-1 text-xs text-slate-500 leading-relaxed">{{ $faceRecognitionEnabled ? 'Posisikan wajah Anda tepat di tengah kotak kamera.' : 'Tekan tombol Ambil Foto lalu simpan absensi.' }}</p>
                                </div>

                                <div class="flex items-center justify-between p-3 rounded-lg border border-gray-100">
                                    <div class="flex items-center text-xs text-gray-500">
                                        <svg class="w-4 h-4 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                                        GPS:
                                    </div>
                                    <span id="attendance-location-status" class="text-[10px] font-bold text-gray-400 uppercase">Mencari...</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative inline-block">
                        <img id="face-recognition-preview" src="{{ old('face_recognition_snapshot') }}" class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }} h-20 w-20 rounded-xl border-2 border-white shadow-md object-cover">
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8 space-y-8">
                        
                        <div>
                            <label class="text-sm font-bold text-gray-900 uppercase tracking-wider">Metode Kehadiran</label>
                            <div class="mt-4 grid grid-cols-2 gap-4">
                                <label class="relative flex cursor-pointer rounded-xl border bg-white p-4 shadow-sm focus:outline-none transition hover:border-indigo-200">
                                    <input type="radio" name="attendance_type" value="checkin" class="sr-only peer" {{ old('attendance_type', 'checkin') === 'checkin' ? 'checked' : '' }}>
                                    <div class="flex w-full items-center justify-between gap-3 peer-checked:text-indigo-600">
                                        <div class="flex items-center gap-3">
                                            <div class="p-2 bg-indigo-50 rounded-lg text-indigo-600">🚀</div>
                                            <span class="text-sm font-bold">Masuk</span>
                                        </div>
                                    </div>
                                    <div class="absolute -inset-px rounded-xl border-2 pointer-events-none border-transparent peer-checked:border-indigo-600"></div>
                                </label>

                                <label class="relative flex cursor-pointer rounded-xl border bg-white p-4 shadow-sm focus:outline-none transition hover:border-rose-200">
                                    <input type="radio" name="attendance_type" value="checkout" class="sr-only peer" {{ old('attendance_type') === 'checkout' ? 'checked' : '' }}>
                                    <div class="flex w-full items-center justify-between gap-3 peer-checked:text-rose-600">
                                        <div class="flex items-center gap-3">
                                            <div class="p-2 bg-rose-50 rounded-lg text-rose-600">🏠</div>
                                            <span class="text-sm font-bold">Pulang</span>
                                        </div>
                                    </div>
                                    <div class="absolute -inset-px rounded-xl border-2 pointer-events-none border-transparent peer-checked:border-rose-600"></div>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 border-t border-gray-100">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Nama Karyawan</label>
                                <select id="employee_id" name="employee_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm font-medium focus:ring-indigo-500 focus:border-indigo-500 transition">
                                    <option value="">Pilih karyawan</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Tanggal</label>
                                <input type="date" id="attendance_date" name="attendance_date" value="{{ old('attendance_date', now()->toDateString()) }}" required class="w-full rounded-xl border-gray-200 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Shift</label>
                                <select id="shift_number" name="shift_number" required class="w-full rounded-xl border-gray-200 text-sm">
                                    @for ($shift = 1; $shift <= $shiftCount; $shift++)
                                        @php
                                            $schedule = $shiftSchedules[$shift] ?? ['start' => '-', 'end' => '-'];
                                        @endphp
                                        <option value="{{ $shift }}" {{ (int) old('shift_number', $currentShiftNumber ?? 1) === $shift ? 'selected' : '' }}>
                                            Shift {{ $shift }} ({{ $schedule['start'] }} - {{ $schedule['end'] }})
                                        </option>
                                    @endfor
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Waktu</label>
                                <input type="time" id="check_in_time" name="check_in_time" value="{{ old('check_in_time', now()->format('H:i')) }}" class="w-full rounded-xl border-gray-200 text-sm">
                                <input type="time" id="check_out_time" name="check_out_time" class="hidden w-full rounded-xl border-gray-200 text-sm">
                            </div>
                        </div>

                        <div class="pt-6">
                            <button type="submit" class="w-full py-4 bg-slate-900 hover:bg-black text-white rounded-2xl font-bold shadow-xl transition active:scale-95">
                                Simpan Secara Manual
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <input type="hidden" id="location_latitude" name="location_latitude" value="{{ old('location_latitude') }}">
            <input type="hidden" id="location_longitude" name="location_longitude" value="{{ old('location_longitude') }}">
            <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot" value="{{ old('face_recognition_snapshot') }}">
            <canvas id="face-recognition-canvas" class="hidden"></canvas>
        </form>
    </div>

    <script>
        const video = document.getElementById('face-recognition-webcam');
        const statusText = document.getElementById('face-recognition-webcam-status');
        const captureBtn = document.getElementById('face-recognition-capture');
        const snapshotInput = document.getElementById('face_recognition_snapshot');
        const previewImg = document.getElementById('face-recognition-preview');
        const canvas = document.getElementById('face-recognition-canvas');
        const form = document.getElementById('attendance-form');
        const employeeSelect = document.getElementById('employee_id');
        const detName = document.getElementById('detected-employee-name');
        const detStatus = document.getElementById('detected-employee-status');
        const locStatus = document.getElementById('attendance-location-status');
        const storeLatitude = {{ $storeLatitude !== null ? $storeLatitude : 'null' }};
        const storeLongitude = {{ $storeLongitude !== null ? $storeLongitude : 'null' }};
        const maxDistance = 20;
        const faceRecognitionEnabled = @json($faceRecognitionEnabled);

        let isScanning = false;
        let isWithinRadius = false;

        // 1. AKTIFKAN KAMERA
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })
                .then(stream => {
                    video.srcObject = stream;
                    statusText.textContent = faceRecognitionEnabled
                        ? "Kamera Aktif - Pindai Otomatis"
                        : "Kamera Aktif - Face Recognition Nonaktif";
                    if (faceRecognitionEnabled) {
                        startAutoScan(); // Mulai scan otomatis setiap 4 detik
                    }
                })
                .catch(err => {
                    console.error(err);
                    statusText.textContent = "Gagal akses kamera. Periksa izin browser.";
                });
        }

        // 2. FUNGSI AMBIL SNAPSHOT
        function takeSnapshot() {
            const context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg');
            snapshotInput.value = dataUrl;
            previewImg.src = dataUrl;
            previewImg.classList.remove('hidden');
            return dataUrl;
        }

        function updateLocationStatus(message, className, withinRadius = false) {
            locStatus.textContent = message;
            locStatus.className = className;
            isWithinRadius = withinRadius;
        }

        function haversineDistance(latFrom, lonFrom, latTo, lonTo) {
            const earthRadius = 6371000;
            const latFromRad = (latFrom * Math.PI) / 180;
            const latToRad = (latTo * Math.PI) / 180;
            const latDelta = ((latTo - latFrom) * Math.PI) / 180;
            const lonDelta = ((lonTo - lonFrom) * Math.PI) / 180;

            const angle =
                2 *
                Math.asin(
                    Math.sqrt(
                        Math.pow(Math.sin(latDelta / 2), 2) +
                            Math.cos(latFromRad) *
                                Math.cos(latToRad) *
                                Math.pow(Math.sin(lonDelta / 2), 2)
                    )
                );

            return angle * earthRadius;
        }

        // 3. FUNGSI IDENTIFIKASI (AJAX)
        async function identifyFace() {
            if (isScanning) return;

            const snapshot = takeSnapshot();

            if (!faceRecognitionEnabled) {
                detStatus.textContent = "Foto berhasil diambil. Silakan simpan absensi.";
                detName.textContent = employeeSelect.options[employeeSelect.selectedIndex]?.text || 'Akun login';
                return;
            }

            isScanning = true;
            detStatus.textContent = "Memverifikasi...";

            try {
                const response = await fetch('{{ route("attendances.identify") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        face_recognition_snapshot: snapshot,
                        attendance_date: document.getElementById('attendance_date').value
                    })
                });

                const data = await response.json();

                if (response.ok && data.employee) {
                    if (!isWithinRadius) {
                        detStatus.textContent = "Lokasi Anda di luar radius absensi.";
                        isScanning = false;
                        return;
                    }

                    if (employeeSelect.value && employeeSelect.value !== String(data.employee.id)) {
                        detStatus.textContent = "Wajah terdeteksi bukan pemilik akun yang dipilih.";
                        isScanning = false;
                        return;
                    }

                    detName.textContent = data.employee.name;
                    const attendanceType = document.querySelector('input[name="attendance_type"]:checked')?.value;

                    if (data.already_attended && attendanceType === 'checkin') {
                        detStatus.textContent = "Anda sudah melakukan absensi hari ini.";
                        isScanning = false;
                        return;
                    }

                    if (data.has_checked_out && attendanceType === 'checkout') {
                        detStatus.textContent = "Anda sudah melakukan checkout hari ini.";
                        isScanning = false;
                        return;
                    }

                    detStatus.textContent = "Wajah dikenali! Menyimpan...";
                    employeeSelect.value = data.employee.id;

                    // Submit otomatis jika berhasil
                    setTimeout(() => form.submit(), 1500);
                } else {
                    detStatus.textContent = data.message || "Wajah tidak dikenali.";
                    isScanning = false;
                }
            } catch (err) {
                detStatus.textContent = "Gangguan koneksi.";
                isScanning = false;
            }
        }

        function startAutoScan() {
            setInterval(() => {
                if (!isScanning) identifyFace();
            }, 4000);
        }

        // 4. LOKASI GPS
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
                document.getElementById('location_latitude').value = pos.coords.latitude;
                document.getElementById('location_longitude').value = pos.coords.longitude;
                if (storeLatitude === null || storeLongitude === null) {
                    updateLocationStatus("BELUM DIATUR", "text-[10px] font-bold text-orange-600", false);
                    return;
                }

                const distance = haversineDistance(
                    pos.coords.latitude,
                    pos.coords.longitude,
                    storeLatitude,
                    storeLongitude
                );

                if (distance > maxDistance) {
                    updateLocationStatus("DI LUAR RADIUS", "text-[10px] font-bold text-red-600", false);
                } else {
                    updateLocationStatus("DALAM RADIUS", "text-[10px] font-bold text-green-600", true);
                }
            }, () => {
                updateLocationStatus("NONAKTIF", "text-[10px] font-bold text-red-600", false);
            });
        } else {
            updateLocationStatus("NONAKTIF", "text-[10px] font-bold text-red-600", false);
        }

        captureBtn.addEventListener('click', identifyFace);

        if (!faceRecognitionEnabled) {
            detStatus.textContent = "Face recognition nonaktif. Absensi memakai akun login.";
        }
    </script>
</x-app-layout>
