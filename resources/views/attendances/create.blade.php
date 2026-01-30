<x-app-layout title="Catat Absensi">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Catat Absensi</h1>
            <p class="text-gray-600">Rekam kehadiran pegawai dengan menghadap kamera/webcam untuk proses face recognition.</p>
        </div>
        <a href="{{ route('attendances.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali ke daftar</a>
    </div>

    <form id="attendance-form" action="{{ route('attendances.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700">Jenis Absensi</label>
                <div class="mt-2 flex flex-wrap gap-4 text-sm text-gray-700">
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="attendance_type" value="checkin" class="text-blue-600"
                            {{ old('attendance_type', 'checkin') === 'checkin' ? 'checked' : '' }}>
                        Check-in
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="attendance_type" value="checkout" class="text-blue-600"
                            {{ old('attendance_type') === 'checkout' ? 'checked' : '' }}>
                        Check-out
                    </label>
                </div>
                <p class="mt-1 text-xs text-gray-500">Pilih check-out jika ingin mencatat jam pulang dari absensi yang sudah ada.</p>
                @error('attendance_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="employee_id">Karyawan</label>
                    <select id="employee_id" name="employee_id" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih karyawan</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }} {{ $employee->position ? ' - ' . $employee->position : '' }} {{ $employee->face_recognition_registered_at ? '' : '(Wajah belum terdaftar)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <div class="mt-3 rounded-lg border border-dashed border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-700">
                        <p class="font-semibold">Hasil scan wajah</p>
                        <p id="detected-employee-name" class="text-blue-900">Belum ada karyawan terdeteksi.</p>
                        <p id="detected-employee-status" class="text-xs text-blue-600">Sistem akan menampilkan nama karyawan dan menyimpan absensi otomatis setelah wajah dikenali.</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="attendance_date">Tanggal</label>
                    <input type="date" id="attendance_date" name="attendance_date" value="{{ old('attendance_date', now()->toDateString()) }}" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('attendance_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="check_in_time">Jam Check-in</label>
                    <input type="time" id="check_in_time" name="check_in_time" value="{{ old('check_in_time', $workStart ?? now()->format('H:i')) }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('check_in_time')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Jam masuk standar: {{ $workStart ?? '09:00' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="check_out_time">Jam Check-out (opsional)</label>
                    <input type="time" id="check_out_time" name="check_out_time" value="{{ old('check_out_time', $workEnd ?? '') }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('check_out_time')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Jam pulang standar: {{ $workEnd ?? '17:00' }}</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Lokasi Absensi</label>
                <p class="mt-1 text-xs text-gray-500">Aktifkan lokasi agar absensi hanya dilakukan di area toko (radius maksimal 20 meter).</p>
                <p id="attendance-location-status" class="mt-2 text-sm text-gray-600">Lokasi belum diambil.</p>
                <input type="hidden" id="location_latitude" name="location_latitude" value="{{ old('location_latitude') }}">
                <input type="hidden" id="location_longitude" name="location_longitude" value="{{ old('location_longitude') }}">
                @error('location_latitude')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('location_longitude')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700">Metode Absensi</label>
                <div class="mt-1 flex items-center gap-3 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    <span class="text-lg">🙂</span>
                    <div>
                        <p class="font-semibold">Face Recognition via Webcam</p>
                        <p class="text-xs text-blue-600">Pegawai menghadap kamera/webcam, lalu sistem memverifikasi identitas melalui pengenalan wajah.</p>
                        <p class="text-xs text-blue-600">Pastikan wajah karyawan sudah terdaftar pada profil karyawan sebelum melakukan absensi.</p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                    <!-- KIRI: KAMERA -->
                    <div class="flex justify-center">
                        <div class="relative overflow-hidden rounded-lg border border-gray-200 bg-black w-[260px] h-[180px]">
                            <video
                                id="face-recognition-webcam"
                                class="h-full w-full object-cover"
                                autoplay
                                playsinline
                                muted>
                            </video>
                        </div>
                    </div>

                    <!-- KANAN: STATUS & KONTROL -->
                    <div class="space-y-3">
                        <p id="face-recognition-webcam-status" class="text-xs text-gray-500">
                            Izinkan akses kamera agar pratinjau webcam tampil.
                        </p>

                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                id="face-recognition-capture"
                                class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                Scan Wajah
                            </button>
                            <span class="text-xs text-gray-500">Klik untuk mengambil foto terbaru</span>
                        </div>

                        <!-- WAJIB ADA: snapshot hidden input -->
                        <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot"
                            value="{{ old('face_recognition_snapshot') }}">

                        <!-- WAJIB ADA: canvas hidden -->
                        <canvas id="face-recognition-canvas" class="hidden"></canvas>

                        <div>
                            <img
                                id="face-recognition-preview"
                                src="{{ old('face_recognition_snapshot') }}"
                                alt="Pratinjau scan wajah"
                                class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }} h-24 w-24 rounded-lg border border-gray-200 object-cover">
                        </div>

                        @error('face_recognition_snapshot')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('attendances.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Absensi</button>
        </div>
    </form>

    <script>
/* ============================================================
   ELEMENT REFERENCES
============================================================ */
const videoElement = document.getElementById('face-recognition-webcam');
const statusElement = document.getElementById('face-recognition-webcam-status');
const employeeSelect = document.getElementById('employee_id');
const captureButton = document.getElementById('face-recognition-capture');
const snapshotInput = document.getElementById('face_recognition_snapshot');
const previewImage = document.getElementById('face-recognition-preview');
const canvasElement = document.getElementById('face-recognition-canvas');
const detectedNameElement = document.getElementById('detected-employee-name');
const detectedStatusElement = document.getElementById('detected-employee-status');
const attendanceForm = document.getElementById('attendance-form');
const csrfToken = attendanceForm.querySelector('input[name="_token"]').value;

/* ============================================================
   GLOBAL STATE
============================================================ */
let autoSubmitInProgress = false;
let autoScanTimer = null;
let autoScanLocked = false;
let lastScanTime = 0;

/* ============================================================
   HELPER
============================================================ */
const sleep = (ms) => new Promise(r => setTimeout(r, ms));

const lockEmployeeSelect = () => {
    employeeSelect.classList.add('pointer-events-none', 'bg-gray-100', 'text-gray-600');
};

const resetDetectedEmployee = () => {
    detectedNameElement.textContent = 'Belum ada karyawan terdeteksi.';
    detectedStatusElement.textContent = 'Arahkan wajah ke kamera.';
    employeeSelect.value = '';
};

/* ============================================================
   CAMERA INITIALIZATION (FIXED)
============================================================ */
const startCameraStream = async () => {
    if (!navigator.mediaDevices?.getUserMedia) {
        statusElement.textContent = 'Browser tidak mendukung kamera.';
        return;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user' }
        });

        videoElement.srcObject = stream;
        await videoElement.play();

        // WAJIB: tunggu video benar-benar siap
        const waitReady = setInterval(() => {
            if (videoElement.videoWidth > 0 && videoElement.videoHeight > 0) {
                clearInterval(waitReady);
                statusElement.textContent = 'Kamera siap. Scan wajah otomatis aktif.';
                startAutoScan();
            }
        }, 300);

    } catch (err) {
        statusElement.textContent = 'Akses kamera ditolak.';
    }
};

/* ============================================================
   SNAPSHOT
============================================================ */
const captureSnapshot = async () => {
    if (!videoElement.srcObject) return null;
    if (!videoElement.videoWidth) return null;

    canvasElement.width = videoElement.videoWidth;
    canvasElement.height = videoElement.videoHeight;

    const ctx = canvasElement.getContext('2d');
    ctx.drawImage(videoElement, 0, 0);

    const snapshot = canvasElement.toDataURL('image/jpeg', 0.9);
    snapshotInput.value = snapshot;

    previewImage.src = snapshot;
    previewImage.classList.remove('hidden');

    return snapshot;
};

/* ============================================================
   FACE IDENTIFICATION
============================================================ */
const handleIdentification = async (snapshot) => {
    if (!snapshot || autoSubmitInProgress || autoScanLocked) return;

    const now = Date.now();
    if (now - lastScanTime < 3500) return;
    lastScanTime = now;

    autoScanLocked = true;
    detectedStatusElement.textContent = 'Memverifikasi wajah...';

    try {
        const res = await fetch('{{ route('attendances.identify') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                face_recognition_snapshot: snapshot,
                attendance_date: document.getElementById('attendance_date').value,
            })
        });

        const data = await res.json().catch(() => ({}));

        if (!res.ok || !data.employee) {
            detectedStatusElement.textContent =
                data.message || 'Wajah belum dikenali.';
            autoScanLocked = false;
            return;
        }

        // MATCHED
        employeeSelect.value = data.employee.id;
        lockEmployeeSelect();

        detectedNameElement.textContent =
            `${data.employee.name}${data.employee.position ? ' - ' + data.employee.position : ''}`;

        detectedStatusElement.textContent =
            'Wajah dikenali. Menyimpan absensi...';

        autoSubmitInProgress = true;
        attendanceForm.requestSubmit();

    } catch (e) {
        detectedStatusElement.textContent = 'Gagal memverifikasi wajah.';
    } finally {
        autoScanLocked = false;
    }
};

/* ============================================================
   AUTO SCAN LOOP (FIX UTAMA)
============================================================ */
const startAutoScan = () => {
    if (autoScanTimer) return;

    const loop = async () => {
        if (autoSubmitInProgress || !videoElement.srcObject) {
            autoScanTimer = setTimeout(loop, 2000);
            return;
        }

        const snapshot = await captureSnapshot();
        if (snapshot) {
            await handleIdentification(snapshot);
        }

        autoScanTimer = setTimeout(loop, 4000);
    };

    loop();
};

/* ============================================================
   MANUAL BUTTON
============================================================ */
captureButton.addEventListener('click', async () => {
    resetDetectedEmployee();
    const snapshot = await captureSnapshot();
    await handleIdentification(snapshot);
});

/* ============================================================
   FORM GUARD
============================================================ */
attendanceForm.addEventListener('submit', (e) => {
    if (!snapshotInput.value) {
        e.preventDefault();
        detectedStatusElement.textContent =
            'Scan wajah wajib dilakukan.';
    }
});

/* ============================================================
   START
============================================================ */
startCameraStream();
</script>
</x-app-layout>
