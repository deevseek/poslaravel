<x-app-layout title="Catat Absensi">
<div class="relative min-h-[calc(100vh-4rem)] overflow-hidden bg-[#0b1437] px-4 py-8 text-white sm:px-6 lg:px-8">
    <div class="pointer-events-none absolute inset-0 opacity-80">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_15%_20%,rgba(34,211,238,0.22),transparent_24%),radial-gradient(circle_at_82%_18%,rgba(59,130,246,0.18),transparent_25%),linear-gradient(135deg,#111a3f_0%,#101840_45%,#070d28_100%)]"></div>
        <div class="absolute -left-24 top-16 h-72 w-72 rounded-full border-[28px] border-cyan-400/10"></div>
        <div class="absolute -right-20 -top-24 h-80 w-80 rounded-full border-[28px] border-cyan-300/10"></div>
        <div class="absolute bottom-10 right-8 h-96 w-96 rounded-full border-[24px] border-cyan-400/10"></div>
        <div class="absolute inset-0 bg-[linear-gradient(rgba(34,211,238,0.08)_1px,transparent_1px),linear-gradient(90deg,rgba(34,211,238,0.08)_1px,transparent_1px)] bg-[size:72px_72px]"></div>
    </div>

    <form id="attendance-form" action="{{ route('attendances.store') }}" method="POST" class="relative z-10 mx-auto max-w-7xl">
        @csrf

        <div class="mb-8 text-center">
            <p class="text-sm font-semibold uppercase tracking-[0.45em] text-cyan-300">FaceID Attendance</p>
            <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-5xl">
                {{ $faceRecognitionEnabled ? 'Presensi Biometrik' : 'Presensi Foto' }}
            </h1>
            <p class="mx-auto mt-3 max-w-2xl text-sm text-slate-300">Arahkan wajah ke frame pemindaian, pilih shift, lalu sistem akan memverifikasi identitas secara otomatis.</p>
        </div>

        <div class="grid grid-cols-1 items-stretch gap-6 xl:grid-cols-[0.85fr_1fr_0.9fr]">
            <section class="relative flex min-h-[520px] flex-col justify-between overflow-hidden rounded-[2rem] border-4 border-slate-400/60 bg-slate-900/55 p-8 shadow-2xl shadow-cyan-950/40 backdrop-blur">
                <div class="absolute inset-0 bg-gradient-to-b from-white/10 via-transparent to-cyan-500/5"></div>
                <div class="relative flex justify-center pt-12">
                    <div class="relative h-40 w-32 rounded-[50%] border-2 border-cyan-300">
                        <div class="absolute left-1/2 top-0 h-full border-l border-dashed border-cyan-300/80"></div>
                        <div class="absolute left-0 top-1/2 w-full border-t border-dashed border-cyan-300/80"></div>
                        <div class="absolute inset-4 rounded-[50%] border border-slate-300/35"></div>
                        <div class="absolute left-4 right-4 top-16 border-t border-slate-300/35"></div>
                        <div class="absolute bottom-9 left-8 right-8 border-t border-slate-300/35"></div>
                    </div>
                </div>
                <div class="relative text-center">
                    <h2 class="text-3xl font-black">Face<span class="text-cyan-300">ID</span></h2>
                    <p class="mx-auto mt-6 max-w-xs text-xs leading-6 text-slate-300">FaceID membantu mendeteksi wajah karyawan dan mencatat informasi presensi dengan cepat.</p>
                </div>
                <button type="button" id="face-recognition-capture" class="relative mt-8 w-full rounded-md border border-cyan-300 bg-gradient-to-r from-slate-900 via-cyan-500/50 to-cyan-300 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-cyan-500/20 transition hover:scale-[1.01] hover:from-cyan-500 hover:to-cyan-300">
                    {{ $faceRecognitionEnabled ? 'Scan Wajah' : 'Ambil Foto' }}
                </button>
            </section>

            <section class="relative min-h-[580px] overflow-hidden rounded-[2rem] border-4 border-slate-400/60 bg-slate-900/60 p-4 shadow-2xl shadow-cyan-950/50 backdrop-blur">
                <div class="relative h-full min-h-[540px] overflow-hidden rounded-[1.55rem] bg-[#111936]">
                    <video id="face-recognition-webcam" class="absolute inset-0 h-full w-full object-cover transform -scale-x-100" autoplay playsinline muted></video>
                    <canvas id="face-recognition-overlay" class="absolute inset-0 h-full w-full pointer-events-none"></canvas>
                    <div class="absolute inset-x-8 top-1/2 border-t border-cyan-200/25"></div>
                    <div class="absolute inset-y-10 left-1/2 border-l border-cyan-200/20"></div>
                    <div class="absolute bottom-14 left-8 right-8 text-center">
                        <p id="face-scan-percent" class="mb-3 text-xl font-bold text-cyan-300">0 %</p>
                        <div class="h-2 overflow-hidden rounded-full bg-cyan-950/80 ring-1 ring-cyan-300/30">
                            <div id="face-scan-progress" class="h-full w-0 rounded-full bg-gradient-to-r from-cyan-300 to-teal-300 transition-all duration-500"></div>
                        </div>
                        <p id="face-recognition-webcam-status" class="mt-6 rounded-lg bg-black/35 px-3 py-2 text-sm text-slate-100">Memuat kamera...</p>
                    </div>
                </div>
            </section>

            <section class="relative min-h-[560px] overflow-hidden rounded-[2rem] border-4 border-slate-400/60 bg-slate-900/60 p-7 shadow-2xl shadow-cyan-950/40 backdrop-blur">
                <div class="absolute inset-0 bg-gradient-to-b from-white/10 via-transparent to-cyan-500/5"></div>
                <div class="relative text-center">
                    <div id="verification-badge" class="mx-auto flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-cyan-300 to-teal-500 text-3xl shadow-lg shadow-cyan-400/30">👤</div>
                    <p id="detected-employee-status" class="mt-4 text-lg font-black text-cyan-300">Menunggu pemindaian...</p>
                    <p class="mt-2 text-xs font-semibold text-white">ID Confirmed. You may Enter.</p>
                    <img id="face-recognition-preview" class="mx-auto mt-9 hidden h-28 w-28 rounded-full border-4 border-white/80 object-cover shadow-xl" alt="Preview">
                    <div id="face-placeholder" class="mx-auto mt-9 flex h-28 w-28 items-center justify-center rounded-full border-4 border-white/70 bg-slate-800 text-4xl">🙂</div>
                    <p id="detected-employee-name" class="mt-4 text-2xl font-black text-cyan-300">Menunggu data</p>
                </div>

                <div class="relative mt-8 grid grid-cols-2 gap-x-6 gap-y-5 text-sm">
                    <div><p class="text-xs font-bold text-white">Employee ID:</p><p id="detected-employee-code" class="mt-2 text-lg font-bold text-cyan-300">--</p></div>
                    <div><p class="text-xs font-bold text-white">Enter:</p><p id="detected-enter-time" class="mt-2 text-lg font-bold text-cyan-300">{{ now()->format('H:i') }}</p></div>
                    <div><p class="text-xs font-bold text-white">Designation:</p><p class="mt-2 text-lg font-bold text-cyan-300">Karyawan</p></div>
                    <div><p class="text-xs font-bold text-white">Exit:</p><p id="detected-exit-time" class="mt-2 text-lg font-bold text-cyan-300">--:--</p></div>
                </div>

                <div class="relative mt-8 space-y-4 rounded-2xl border border-cyan-300/20 bg-black/20 p-4">
                    <div><label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Tipe Absensi</label><div class="mt-2 flex gap-4 text-sm"><label><input type="radio" name="attendance_type" value="checkin" checked> Masuk</label><label><input type="radio" name="attendance_type" value="checkout"> Pulang</label></div></div>
                    <div><label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Shift</label><select name="shift_number" required class="mt-2 w-full rounded-lg border-cyan-300/30 bg-slate-950/70 text-white"><option value="" selected>Pilih shift terlebih dahulu</option>@for ($i = 1; $i <= $shiftCount; $i++)<option value="{{ $i }}">Shift {{ $i }}</option>@endfor</select></div>
                    <div><label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Karyawan</label><select id="employee_id" name="employee_id" required class="mt-2 w-full rounded-lg border-cyan-300/30 bg-slate-950/70 text-white"><option value="">Pilih karyawan</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></div>
                    <div class="grid grid-cols-2 gap-3"><div><label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Tanggal</label><input type="date" name="attendance_date" value="{{ now()->toDateString() }}" class="mt-2 w-full rounded-lg border-cyan-300/30 bg-slate-950/70 text-white"></div><div><label class="block text-xs font-bold uppercase tracking-wider text-slate-300">Waktu</label><input type="time" name="check_in_time" value="{{ now()->format('H:i') }}" class="mt-2 w-full rounded-lg border-cyan-300/30 bg-slate-950/70 text-white"></div></div>
                    <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-cyan-500 to-teal-300 py-3 font-black text-slate-950 shadow-lg shadow-cyan-500/20">Simpan Absensi</button>
                </div>
            </section>
        </div>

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
    const facePlaceholder = document.getElementById('face-placeholder');
    const scanPercent = document.getElementById('face-scan-percent');
    const scanProgress = document.getElementById('face-scan-progress');
    const employeeCode = document.getElementById('detected-employee-code');
    const enterTime = document.getElementById('detected-enter-time');
    const exitTime = document.getElementById('detected-exit-time');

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
                    ? 'Scanning ready'
                    : 'Camera ready';
                updateScanProgress(25);
            }

            return;
        }

        captureBtn.disabled = true;
        captureBtn.classList.add('opacity-60', 'cursor-not-allowed');
        detStatus.textContent = 'Pilih shift terlebih dahulu';
        updateScanProgress(0);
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
                updateScanProgress(hasSelectedShift() ? 45 : 20);
                statusText.className = 'mt-6 rounded-lg bg-emerald-500/80 px-3 py-2 text-sm text-white';
                isWithinRadius = true;
            } else {
                statusText.textContent = `DI LUAR RADIUS ABSENSI (${MAX_RADIUS}m)`;
                statusText.className = 'mt-6 rounded-lg bg-red-500/80 px-3 py-2 text-sm text-white';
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
    function updateScanProgress(value) {
        const safeValue = Math.max(0, Math.min(100, Number(value) || 0));
        if (scanPercent) scanPercent.textContent = `${safeValue} %`;
        if (scanProgress) scanProgress.style.width = `${safeValue}%`;
    }

    function drawOverlay() {
        const rect = overlay.getBoundingClientRect();
        const pixelRatio = window.devicePixelRatio || 1;
        const w = Math.max(1, rect.width);
        const h = Math.max(1, rect.height);

        overlay.width = Math.round(w * pixelRatio);
        overlay.height = Math.round(h * pixelRatio);
        overlayCtx.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

        const faceWindowWidth = Math.min(w * 0.66, 340);
        const faceWindowHeight = Math.min(h * 0.58, faceWindowWidth * 1.28);
        const radiusX = faceWindowWidth / 2;
        const radiusY = faceWindowHeight / 2;
        const centerX = w / 2;
        const centerY = h / 2;

        overlayCtx.clearRect(0, 0, w, h);
        overlayCtx.fillStyle = 'rgba(0,0,0,0.42)';
        overlayCtx.fillRect(0, 0, w, h);
        overlayCtx.save();
        overlayCtx.beginPath();
        overlayCtx.ellipse(centerX, centerY, radiusX, radiusY, 0, 0, Math.PI * 2);
        overlayCtx.clip();
        overlayCtx.clearRect(centerX - radiusX - 2, centerY - radiusY - 2, faceWindowWidth + 4, faceWindowHeight + 4);
        overlayCtx.restore();
        overlayCtx.strokeStyle = '#22d3ee';
        overlayCtx.lineWidth = 4;
        overlayCtx.setLineDash([10, 8]);
        overlayCtx.beginPath();
        overlayCtx.ellipse(centerX, centerY, radiusX, radiusY, 0, 0, Math.PI * 2);
        overlayCtx.stroke();
        overlayCtx.setLineDash([]);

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
        facePlaceholder?.classList.add('hidden');
        updateScanProgress(60);
        return dataUrl;
    }

    /* ================= IDENTIFY ================= */
    async function identify(options = {}) {
        const { isAuto = false } = options;

        if (isScanning || isSubmitting) return;

        if (!hasSelectedShift()) {
            detStatus.textContent = 'Pilih shift terlebih dahulu';
            updateScanProgress(0);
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

            detStatus.textContent = 'Scanning...';
            updateScanProgress(75);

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
            employeeCode.textContent = data.employee.id;
            employeeSelect.value = data.employee.id;
            updateScanProgress(100);

            const shouldCheckout = Boolean(data.already_attended) && !Boolean(data.has_checked_out);
            setAttendanceType(shouldCheckout ? 'checkout' : 'checkin');

            if (attendanceDateInput && !attendanceDateInput.value) {
                attendanceDateInput.value = new Date().toISOString().slice(0, 10);
            }

            if (!shouldCheckout && checkInTimeInput) {
                checkInTimeInput.value = formatCurrentTime();
                enterTime.textContent = checkInTimeInput.value;
            }

            exitTime.textContent = shouldCheckout ? formatCurrentTime() : '--:--';
            detStatus.textContent = 'Successful!';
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
