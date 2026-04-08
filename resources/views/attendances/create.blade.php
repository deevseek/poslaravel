<x-app-layout title="Catat Absensi">
<div class="max-w-5xl mx-auto py-8 px-4">

    <h1 class="text-3xl font-bold mb-6">
        {{ $faceRecognitionEnabled ? 'Presensi Biometrik' : 'Presensi Foto' }}
    </h1>

    <form id="attendance-form" action="{{ route('attendances.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            {{-- ================= LEFT : CAMERA ================= --}}
            <div class="space-y-4">

                <div class="relative aspect-square rounded-xl overflow-hidden bg-black">

                    <video id="face-recognition-webcam"
                           class="absolute inset-0 w-full h-full object-cover transform -scale-x-100"
                           autoplay playsinline muted></video>

                    <canvas id="face-recognition-overlay"
                            class="absolute inset-0 w-full h-full pointer-events-none"></canvas>

                    <div class="absolute bottom-3 left-3 right-3">
                        <div id="face-recognition-webcam-status"
                             class="bg-black/60 text-white text-xs px-3 py-2 rounded-lg text-center">
                            Memuat kamera...
                        </div>
                    </div>
                </div>

                <button type="button"
                        id="face-recognition-capture"
                        class="w-full py-3 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700">
                    {{ $faceRecognitionEnabled ? 'Scan Wajah' : 'Ambil Foto' }}
                </button>

                <div class="text-center">
                    <p id="detected-employee-name"
                       class="font-bold text-lg italic">
                        Menunggu pemindaian...
                    </p>
                    <p id="detected-employee-status"
                       class="text-sm text-gray-500">
                        Arahkan wajah ke dalam kotak
                    </p>
                </div>

                <img id="face-recognition-preview"
                     class="hidden w-24 h-24 rounded-lg mx-auto border shadow"
                     alt="Preview">

            </div>

            {{-- ================= RIGHT : FORM ================= --}}
            <div class="bg-white p-6 rounded-xl shadow space-y-6">

                <div>
                    <label class="block text-sm font-bold mb-1">Tipe Absensi</label>
                    <div class="flex gap-4">
                        <label>
                            <input type="radio" name="attendance_type" value="checkin" checked>
                            Masuk
                        </label>
                        <label>
                            <input type="radio" name="attendance_type" value="checkout">
                            Pulang
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-1">Shift</label>
                    <select name="shift_number" required class="w-full rounded-lg border-gray-300">
                        <option value="" selected>Pilih shift terlebih dahulu</option>
                        @for ($i = 1; $i <= $shiftCount; $i++)
                            <option value="{{ $i }}">Shift {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-1">Karyawan</label>
                    <select id="employee_id" name="employee_id" required
                            class="w-full rounded-lg border-gray-300">
                        <option value="">Pilih karyawan</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-1">Tanggal</label>
                    <input type="date" name="attendance_date"
                           value="{{ now()->toDateString() }}"
                           class="w-full rounded-lg border-gray-300">
                </div>


                <div>
                    <label class="block text-sm font-bold mb-1">Waktu</label>
                    <input type="time" name="check_in_time"
                           value="{{ now()->format('H:i') }}"
                           class="w-full rounded-lg border-gray-300">
                </div>

                <button type="submit"
                        class="w-full py-4 bg-slate-900 text-white rounded-xl font-bold">
                    Simpan Absensi
                </button>
            </div>
        </div>

        {{-- HIDDEN --}}
        <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot">
        <input type="hidden" id="location_latitude" name="location_latitude">
        <input type="hidden" id="location_longitude" name="location_longitude">

        <canvas id="face-recognition-canvas" class="hidden"></canvas>
    </form>
</div>

{{-- ================= SCRIPT ================= --}}
<script>
document.addEventListener('DOMContentLoaded', () => {

    const video = document.getElementById('face-recognition-webcam');
    const overlay = document.getElementById('face-recognition-overlay');
    const overlayCtx = overlay.getContext('2d');
    const canvas = document.getElementById('face-recognition-canvas');
    const statusText = document.getElementById('face-recognition-webcam-status');
    const captureBtn = document.getElementById('face-recognition-capture');
    const snapshotInput = document.getElementById('face_recognition_snapshot');
    const preview = document.getElementById('face-recognition-preview');

    const detName = document.getElementById('detected-employee-name');
    const detStatus = document.getElementById('detected-employee-status');
    const employeeSelect = document.getElementById('employee_id');
    const form = document.getElementById('attendance-form');
    const attendanceTypeInputs = form.querySelectorAll('input[name="attendance_type"]');
    const attendanceDateInput = form.querySelector('input[name="attendance_date"]');
    const checkInTimeInput = form.querySelector('input[name="check_in_time"]');
    const shiftInput = form.querySelector('select[name="shift_number"]');

    const latInput = document.getElementById('location_latitude');
    const lngInput = document.getElementById('location_longitude');

    const faceRecognitionEnabled = @json($faceRecognitionEnabled);
    const attendanceIndexUrl = '{{ route("attendances.index") }}';
    const storeLat = {{ $storeLatitude !== null ? $storeLatitude : 'null' }};
    const storeLng = {{ $storeLongitude !== null ? $storeLongitude : 'null' }};
    const MAX_RADIUS = 20; // meter, harus sama dengan validasi backend

    let isScanning = false;
    let isSubmitting = false;
    let isWithinRadius = false;
    let gpsReady = false;
    let isCameraReady = false;
    let autoScanTimer = null;
    const AUTO_SCAN_INTERVAL_MS = 2500;

    function redirectToIndex() {
        window.location.href = attendanceIndexUrl;
    }

    function setAttendanceType(type) {
        attendanceTypeInputs.forEach(input => {
            input.checked = input.value === type;
        });
    }

    function hasSelectedShift() {
        return Boolean(shiftInput?.value);
    }

    function syncShiftRequirementStatus() {
        if (hasSelectedShift()) {
            captureBtn.disabled = false;
            captureBtn.classList.remove('opacity-60', 'cursor-not-allowed');
            if (!isSubmitting) {
                detStatus.textContent = faceRecognitionEnabled
                    ? 'Arahkan wajah ke dalam kotak, verifikasi berjalan otomatis'
                    : 'Arahkan wajah ke dalam kotak';
            }

            return;
        }

        captureBtn.disabled = true;
        captureBtn.classList.add('opacity-60', 'cursor-not-allowed');
        detStatus.textContent = 'Pilih shift terlebih dahulu untuk memulai face recognition';
    }

    function stopAutoScan() {
        if (autoScanTimer) {
            clearInterval(autoScanTimer);
            autoScanTimer = null;
        }
    }

    function startAutoScan() {
        stopAutoScan();

        if (!faceRecognitionEnabled) return;
        if (!isCameraReady || !hasSelectedShift()) return;

        autoScanTimer = setInterval(() => {
            if (!hasSelectedShift() || isSubmitting || isScanning) return;
            identify({ isAuto: true });
        }, AUTO_SCAN_INTERVAL_MS);
    }

    function formatCurrentTime() {
        const now = new Date();
        return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    }

    /* ================= GEO LOCATION ================= */
    function haversine(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const toRad = v => v * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);

        const a = Math.sin(dLat / 2) ** 2 +
                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                  Math.sin(dLon / 2) ** 2;

        return 2 * R * Math.asin(Math.sqrt(a));
    }

    function initGPS() {
        if (!navigator.geolocation) {
            statusText.textContent = 'GPS tidak didukung browser';
            return;
        }

        navigator.geolocation.getCurrentPosition(pos => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;

            latInput.value = lat;
            lngInput.value = lng;
            gpsReady = true;

            if (storeLat === null || storeLng === null) {
                statusText.textContent = 'Lokasi toko belum dikonfigurasi';
                isWithinRadius = false;
                return;
            }

            const distance = haversine(lat, lng, storeLat, storeLng);

            if (distance <= MAX_RADIUS) {
                statusText.textContent = `DALAM RADIUS ABSENSI (${MAX_RADIUS}m)`;
                statusText.className = 'bg-green-600 text-white text-xs px-3 py-2 rounded-lg text-center';
                isWithinRadius = true;
            } else {
                statusText.textContent = `DI LUAR RADIUS ABSENSI (${MAX_RADIUS}m)`;
                statusText.className = 'bg-red-600 text-white text-xs px-3 py-2 rounded-lg text-center';
                isWithinRadius = false;
            }

        }, () => {
            statusText.textContent = 'GPS tidak aktif';
            isWithinRadius = false;
        });
    }

    /* ================= CAMERA ================= */
    navigator.mediaDevices.getUserMedia({ video: true })
        .then(s => {
            video.srcObject = s;
            video.onloadedmetadata = () => {
                video.play();
                isCameraReady = true;
                drawOverlay();
                initGPS();
                syncShiftRequirementStatus();
                startAutoScan();
            };
        })
        .catch(() => {
            statusText.textContent = 'Gagal akses kamera';
        });

    /* ================= OVERLAY ================= */
    function drawOverlay() {
        overlay.width = video.videoWidth;
        overlay.height = video.videoHeight;

        const w = overlay.width;
        const h = overlay.height;
        const fw = w * 0.6;
        const fh = h * 0.7;
        const x = (w - fw) / 2;
        const y = (h - fh) / 2;

        overlayCtx.clearRect(0, 0, w, h);
        overlayCtx.fillStyle = 'rgba(0,0,0,0.5)';
        overlayCtx.fillRect(0, 0, w, h);
        overlayCtx.clearRect(x, y, fw, fh);
        overlayCtx.strokeStyle = '#00ff99';
        overlayCtx.lineWidth = 3;
        overlayCtx.strokeRect(x, y, fw, fh);

        requestAnimationFrame(drawOverlay);
    }

    /* ================= SNAPSHOT ================= */
    function takeSnapshot() {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
        if (!dataUrl.startsWith('data:image/jpeg;base64,')) {
            throw new Error('Format foto tidak valid');
        }

        snapshotInput.value = dataUrl;
        preview.src = dataUrl;
        preview.classList.remove('hidden');
        return dataUrl;
    }

    /* ================= IDENTIFY ================= */
    async function identify(options = {}) {
        const { isAuto = false } = options;

        if (isScanning || isSubmitting) return;

        if (!hasSelectedShift()) {
            detStatus.textContent = 'Pilih shift terlebih dahulu untuk memulai face recognition';
            return;
        }

        if (!gpsReady || !isWithinRadius) {
            detStatus.textContent = 'Lokasi belum valid';
            if (!isAuto) {
                setTimeout(redirectToIndex, 1200);
            }
            return;
        }

        isScanning = true;

        try {
            const snap = takeSnapshot();

            detStatus.textContent = 'Memverifikasi wajah...';

            const res = await fetch('{{ route("attendances.identify") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    face_recognition_snapshot: snap,
                    attendance_date: attendanceDateInput?.value || null,
                    shift_number: shiftInput?.value || null,
                })
            });

            const data = await res.json();

            if (!res.ok || !data.employee) {
                detStatus.textContent = data?.message || 'Verifikasi gagal, kembali ke daftar absensi...';
                setTimeout(redirectToIndex, 1200);
                isScanning = false;
                return;
            }

            if (data.already_attended && data.has_checked_out) {
                detStatus.textContent = 'Absensi hari ini sudah lengkap, kembali ke daftar absensi...';
                setTimeout(redirectToIndex, 1200);
                isScanning = false;
                return;
            }

            detName.textContent = data.employee.name;
            employeeSelect.value = data.employee.id;

            const shouldCheckout = Boolean(data.already_attended) && !Boolean(data.has_checked_out);
            setAttendanceType(shouldCheckout ? 'checkout' : 'checkin');

            if (attendanceDateInput && !attendanceDateInput.value) {
                attendanceDateInput.value = new Date().toISOString().slice(0, 10);
            }

            if (!shouldCheckout && checkInTimeInput) {
                checkInTimeInput.value = formatCurrentTime();
            }

            detStatus.textContent = 'Absensi diproses...';
            isSubmitting = true;
            isScanning = false;

            setTimeout(() => form.submit(), 800);
            return;

        } catch (e) {
            detStatus.textContent = 'Terjadi gangguan, kembali ke daftar absensi...';
            setTimeout(redirectToIndex, 1200);
        }

        isScanning = false;
    }

    captureBtn.addEventListener('click', e => {
        e.preventDefault();
        identify({ isAuto: false });
    });

    shiftInput?.addEventListener('change', () => {
        syncShiftRequirementStatus();
        startAutoScan();
    });
    syncShiftRequirementStatus();

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopAutoScan();
            return;
        }

        startAutoScan();
    });
});
</script>
</x-app-layout>
