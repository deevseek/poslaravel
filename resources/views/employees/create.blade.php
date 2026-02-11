<x-app-layout title="Tambah Karyawan">
    <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">
        
        <div class="md:flex md:items-center md:justify-between mb-8">
            <div class="min-w-0 flex-1">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:truncate sm:text-3xl sm:tracking-tight">
                    Tambah Karyawan Baru
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Lengkapi formulir di bawah ini untuk mendaftarkan karyawan ke dalam sistem HRD.
                </p>
            </div>
            <div class="mt-4 flex md:ml-4 md:mt-0">
                <a href="{{ route('employees.index') }}" class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                    Kembali ke Daftar
                </a>
            </div>
        </div>

        <form action="{{ route('employees.store') }}" method="POST" class="space-y-8">
            @csrf

            <div class="grid grid-cols-1 gap-x-8 gap-y-8 lg:grid-cols-3">
                
                <div class="lg:col-span-2 space-y-8">
                    
                    <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6">
                        <div class="border-b border-gray-900/10 pb-4 mb-4">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Informasi Pribadi</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">Hubungkan akun user dan isi data diri dasar.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="user_id" class="block text-sm font-medium leading-6 text-gray-900">Akun User Sistem</label>
                                <div class="mt-2">
                                    <select id="user_id" name="user_id" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                        <option value="">-- Pilih User Karyawan --</option>
                                        @foreach ($karyawanUsers as $user)
                                            <option value="{{ $user->id }}" {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}>
                                                {{ $user->name }} ({{ $user->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('user_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="name" class="block text-sm font-medium leading-6 text-gray-900">Nama Lengkap</label>
                                <div class="mt-2">
                                    <input type="text" name="name" id="name" value="{{ old('name') }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="email" class="block text-sm font-medium leading-6 text-gray-900">Email</label>
                                <div class="mt-2">
                                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="phone" class="block text-sm font-medium leading-6 text-gray-900">No. Telepon</label>
                                <div class="mt-2">
                                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="block text-sm font-medium leading-6 text-gray-900">Alamat Lengkap</label>
                                <div class="mt-2">
                                    <textarea id="address" name="address" rows="3" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">{{ old('address') }}</textarea>
                                    @error('address') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6">
                        <div class="border-b border-gray-900/10 pb-4 mb-4">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Detail Pekerjaan</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">Atur posisi, gaji, dan status keaktifan.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                            <div class="sm:col-span-1">
                                <label for="position" class="block text-sm font-medium leading-6 text-gray-900">Posisi / Jabatan</label>
                                <div class="mt-2">
                                    <input type="text" name="position" id="position" value="{{ old('position') }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('position') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="join_date" class="block text-sm font-medium leading-6 text-gray-900">Tanggal Bergabung</label>
                                <div class="mt-2">
                                    <input type="date" name="join_date" id="join_date" value="{{ old('join_date') }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('join_date') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="base_salary" class="block text-sm font-medium leading-6 text-gray-900">Gaji Pokok</label>
                                <div class="relative mt-2 rounded-md shadow-sm">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                        <span class="text-gray-500 sm:text-sm">Rp</span>
                                    </div>
                                    <input type="number" name="base_salary" id="base_salary" min="0" step="0.01" value="{{ old('base_salary', 0) }}" class="block w-full rounded-md border-0 py-2 pl-10 text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                </div>
                                @error('base_salary') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-1 flex items-center pt-6">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', true) ? 'checked' : '' }}>
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                    <span class="ml-3 text-sm font-medium text-gray-900">Status Aktif</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6 sticky top-6">
                        <div class="border-b border-gray-900/10 pb-4 mb-4">
                            <h2 class="text-base font-semibold leading-7 text-blue-600 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Face Recognition
                            </h2>
                            <p class="mt-1 text-xs text-gray-500">{{ $faceRecognitionEnabled ? 'Foto akan dipakai untuk registrasi identifikasi wajah.' : 'Face recognition nonaktif: foto hanya disimpan ke server tanpa identifikasi.' }}</p>
                        </div>

                        <div class="space-y-4">
                            <div class="relative w-full aspect-square bg-gray-900 rounded-lg overflow-hidden border-2 border-dashed border-gray-300 flex items-center justify-center">
                                <video id="face-recognition-webcam" class="absolute inset-0 w-full h-full object-cover transform -scale-x-100" autoplay playsinline muted></video>

                                {{-- OVERLAY FRAME (MESIN FACE RECOGNITION) --}}
                                <canvas id="face-recognition-overlay" class="absolute inset-0 w-full h-full pointer-events-none z-10"></canvas>
                                
                                <div id="camera-placeholder" class="text-center p-4 z-10 flex flex-col items-center justify-center h-full w-full bg-gray-100">
                                    <svg class="h-10 w-10 text-gray-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    </svg>
                                    <span class="text-xs text-gray-500">Memuat kamera...</span>
                                </div>
                            </div>

                            <div class="text-center">
                                <p id="face-recognition-webcam-status" class="text-xs text-gray-500 mb-2">Menunggu akses...</p>
                                <button type="button" id="btn-retry-camera" class="hidden text-xs text-blue-600 underline hover:text-blue-800">
                                    Coba Muat Ulang Kamera
                                </button>
                            </div>

                            <button type="button" id="face-recognition-capture" disabled class="w-full rounded-md bg-gray-300 px-3 py-2 text-sm font-semibold text-white shadow-sm cursor-not-allowed transition-all">
                                {{ $faceRecognitionEnabled ? 'Ambil Foto Wajah' : 'Ambil Foto (Simpan Server)' }}
                            </button>

                            <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot" value="{{ old('face_recognition_snapshot') }}">
                            <canvas id="face-recognition-canvas" class="hidden"></canvas>

                            <div id="preview-container" class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }} mt-4 pt-4 border-t border-gray-100">
                                <p class="text-xs font-semibold text-gray-700 mb-2 text-center">Hasil Capture:</p>
                                <img id="face-recognition-preview" src="{{ old('face_recognition_snapshot') }}" alt="Preview" class="w-24 h-24 rounded-lg object-cover border border-gray-200 shadow-sm mx-auto">
                            </div>
                            
                            @error('face_recognition_snapshot')
                                <p class="mt-2 text-xs text-red-600 text-center">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-x-6 border-t border-gray-900/10 pt-4 mt-4">
                <a href="{{ route('employees.index') }}" class="text-sm font-semibold leading-6 text-gray-900 hover:text-gray-700">Batal</a>
                <button type="submit" class="rounded-md bg-blue-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                    Simpan Data
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const videoElement = document.getElementById('face-recognition-webcam');
            const statusElement = document.getElementById('face-recognition-webcam-status');
            const placeholderElement = document.getElementById('camera-placeholder');
            const captureButton = document.getElementById('face-recognition-capture');
            const snapshotInput = document.getElementById('face_recognition_snapshot');
            const previewImage = document.getElementById('face-recognition-preview');
            const previewContainer = document.getElementById('preview-container');
            const canvasElement = document.getElementById('face-recognition-canvas');
            const retryButton = document.getElementById('btn-retry-camera');

            // Overlay Canvas
            const overlayCanvas = document.getElementById('face-recognition-overlay');
            const overlayCtx = overlayCanvas.getContext('2d');

            let streamRef = null;
            let overlayAnimId = null;

            const stopCamera = () => {
                if (streamRef) {
                    streamRef.getTracks().forEach(t => t.stop());
                    streamRef = null;
                }
                if (overlayAnimId) {
                    cancelAnimationFrame(overlayAnimId);
                    overlayAnimId = null;
                }
            };

            // Draw "mesin absensi" frame overlay
            const drawFaceFrame = () => {
                if (!videoElement.videoWidth || !videoElement.videoHeight) {
                    overlayAnimId = requestAnimationFrame(drawFaceFrame);
                    return;
                }

                // sync canvas size with actual video pixels
                overlayCanvas.width = videoElement.videoWidth;
                overlayCanvas.height = videoElement.videoHeight;

                const w = overlayCanvas.width;
                const h = overlayCanvas.height;

                overlayCtx.clearRect(0, 0, w, h);

                // frame proportions
                const frameW = w * 0.60;
                const frameH = h * 0.70;
                const x = (w - frameW) / 2;
                const y = (h - frameH) / 2;

                // Dark overlay around frame
                overlayCtx.fillStyle = 'rgba(0,0,0,0.45)';
                overlayCtx.fillRect(0, 0, w, h);

                // Clear middle
                overlayCtx.clearRect(x, y, frameW, frameH);

                // Frame border
                overlayCtx.strokeStyle = '#00ff99';
                overlayCtx.lineWidth = 3;
                overlayCtx.strokeRect(x, y, frameW, frameH);

                // Optional: center guide line
                overlayCtx.strokeStyle = 'rgba(255,255,255,0.35)';
                overlayCtx.lineWidth = 1;
                overlayCtx.beginPath();
                overlayCtx.moveTo(w / 2, y);
                overlayCtx.lineTo(w / 2, y + frameH);
                overlayCtx.stroke();

                overlayAnimId = requestAnimationFrame(drawFaceFrame);
            };

            // 1. Fungsi Menyalakan Kamera (Robust)
            const startCamera = async () => {
                statusElement.textContent = 'Menghubungkan ke kamera...';
                statusElement.className = 'text-xs text-gray-500 mb-2';
                retryButton.classList.add('hidden');

                stopCamera(); // reset jika sebelumnya ada stream

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    streamRef = stream;

                    videoElement.srcObject = stream;

                    videoElement.onloadedmetadata = () => {
                        videoElement.play();
                        placeholderElement.classList.add('hidden');

                        statusElement.textContent = 'Arahkan wajah ke dalam kotak';
                        statusElement.className = 'text-xs text-green-600 font-bold mb-2';

                        captureButton.disabled = false;
                        captureButton.classList.remove('bg-gray-300', 'cursor-not-allowed');
                        captureButton.classList.add('bg-blue-600', 'hover:bg-blue-500');

                        // start overlay animation
                        drawFaceFrame();
                    };

                } catch (err) {
                    console.error("Camera Error:", err);

                    placeholderElement.classList.remove('hidden');
                    captureButton.disabled = true;
                    captureButton.classList.add('bg-gray-300', 'cursor-not-allowed');
                    captureButton.classList.remove('bg-blue-600', 'hover:bg-blue-500');
                    retryButton.classList.remove('hidden');

                    // clear overlay
                    overlayCtx.clearRect(0, 0, overlayCanvas.width || 0, overlayCanvas.height || 0);

                    let msg = 'Gagal akses kamera.';
                    if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                        msg = 'Kamera sedang digunakan aplikasi lain (Zoom/Meet/OBS). Tutup aplikasi tersebut lalu klik "Coba Muat Ulang".';
                    } else if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                        msg = 'Izin kamera ditolak. Mohon izinkan akses kamera di browser.';
                    } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                        msg = 'Perangkat kamera tidak ditemukan.';
                    }

                    statusElement.textContent = msg;
                    statusElement.className = 'text-xs text-red-600 font-bold mb-2 leading-tight';
                }
            };

            // 2. Fungsi Capture Foto
            const captureSnapshot = () => {
                if (!videoElement.srcObject || !videoElement.videoWidth || !videoElement.videoHeight) return;

                const width = videoElement.videoWidth;
                const height = videoElement.videoHeight;

                canvasElement.width = width;
                canvasElement.height = height;
                const context = canvasElement.getContext('2d');

                // Capture tanpa mirror (data asli)
                context.drawImage(videoElement, 0, 0, width, height);

                // WAJIB: dataURL dengan prefix agar lolos regex Laravel
                const dataUrl = canvasElement.toDataURL('image/jpeg', 0.85);

                // Debug prefix
                console.log('snapshot prefix:', dataUrl.substring(0, 30));

                snapshotInput.value = dataUrl;

                // Preview
                previewImage.src = dataUrl;
                previewContainer.classList.remove('hidden');

                // Feedback
                statusElement.textContent = 'Foto berhasil diambil!';
                statusElement.className = 'text-xs text-green-600 font-bold mb-2';

                setTimeout(() => {
                    statusElement.textContent = 'Arahkan wajah ke dalam kotak';
                    statusElement.className = 'text-xs text-green-600 font-bold mb-2';
                }, 2000);
            };

            // 3. Event Listeners
            captureButton.addEventListener('click', (e) => {
                e.preventDefault();
                captureSnapshot();
            });

            retryButton.addEventListener('click', (e) => {
                e.preventDefault();
                startCamera();
            });

            // 4. Init
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                startCamera();
            } else {
                statusElement.textContent = 'Browser Anda tidak mendukung fitur kamera.';
                statusElement.className = 'text-xs text-red-600 font-bold';
            }

            // Restore preview if old snapshot exists (validation failed)
            if (snapshotInput.value) {
                previewImage.src = snapshotInput.value;
                previewContainer.classList.remove('hidden');
            }

            // Stop camera when leaving page (cleanup)
            window.addEventListener('beforeunload', () => {
                stopCamera();
            });
        });
    </script>
</x-app-layout>
