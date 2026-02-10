<x-app-layout title="Edit Karyawan">
    <div class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8">

        <div class="md:flex md:items-center md:justify-between mb-8">
            <div class="min-w-0 flex-1">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:truncate sm:text-3xl sm:tracking-tight">
                    Edit Data Karyawan
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Perbarui informasi pribadi, pekerjaan, atau data biometrik wajah.
                </p>
            </div>
            <div class="mt-4 flex md:ml-4 md:mt-0">
                <a href="{{ route('employees.index') }}" class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                    Kembali ke Daftar
                </a>
            </div>
        </div>

        <form action="{{ route('employees.update', $employee) }}" method="POST" class="space-y-8">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-x-8 gap-y-8 lg:grid-cols-3">

                <div class="lg:col-span-2 space-y-8">

                    <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6">
                        <div class="border-b border-gray-900/10 pb-4 mb-4">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Informasi Pribadi</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">Edit data diri dasar karyawan.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="user_id" class="block text-sm font-medium leading-6 text-gray-900">Akun User Sistem</label>
                                <div class="mt-2">
                                    <select id="user_id" name="user_id" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                        <option value="">-- Pilih User Karyawan --</option>
                                        @foreach ($karyawanUsers as $user)
                                            <option value="{{ $user->id }}" {{ (string) old('user_id', $employee->user_id) === (string) $user->id ? 'selected' : '' }}>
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
                                    <input type="text" name="name" id="name" value="{{ old('name', $employee->name) }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="email" class="block text-sm font-medium leading-6 text-gray-900">Email</label>
                                <div class="mt-2">
                                    <input type="email" name="email" id="email" value="{{ old('email', $employee->email) }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="phone" class="block text-sm font-medium leading-6 text-gray-900">No. Telepon</label>
                                <div class="mt-2">
                                    <input type="text" name="phone" id="phone" value="{{ old('phone', $employee->phone) }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="block text-sm font-medium leading-6 text-gray-900">Alamat Lengkap</label>
                                <div class="mt-2">
                                    <textarea id="address" name="address" rows="3" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">{{ old('address', $employee->address) }}</textarea>
                                    @error('address') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-900/5 p-6">
                        <div class="border-b border-gray-900/10 pb-4 mb-4">
                            <h2 class="text-base font-semibold leading-7 text-gray-900">Detail Pekerjaan</h2>
                            <p class="mt-1 text-sm leading-6 text-gray-600">Edit posisi, gaji, dan status.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                            <div class="sm:col-span-1">
                                <label for="position" class="block text-sm font-medium leading-6 text-gray-900">Posisi / Jabatan</label>
                                <div class="mt-2">
                                    <input type="text" name="position" id="position" value="{{ old('position', $employee->position) }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('position') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="join_date" class="block text-sm font-medium leading-6 text-gray-900">Tanggal Bergabung</label>
                                <div class="mt-2">
                                    <input type="date" name="join_date" id="join_date" value="{{ old('join_date', optional($employee->join_date)->format('Y-m-d')) }}" class="block w-full rounded-md border-0 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                    @error('join_date') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="sm:col-span-1">
                                <label for="base_salary" class="block text-sm font-medium leading-6 text-gray-900">Gaji Pokok</label>
                                <div class="relative mt-2 rounded-md shadow-sm">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                        <span class="text-gray-500 sm:text-sm">Rp</span>
                                    </div>
                                    <input type="number" name="base_salary" id="base_salary" min="0" step="0.01" value="{{ old('base_salary', $employee->base_salary) }}" class="block w-full rounded-md border-0 py-2 pl-10 text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-blue-600 sm:text-sm sm:leading-6">
                                </div>
                                @error('base_salary') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-1 flex items-center pt-6">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', $employee->is_active) ? 'checked' : '' }}>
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
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Face Recognition
                            </h2>
                            <p class="mt-1 text-xs text-gray-500">{{ $faceRecognitionEnabled ? 'Perbarui data biometrik jika diperlukan.' : 'Face recognition nonaktif: foto hanya disimpan ke server tanpa identifikasi.' }}</p>
                        </div>

                        <div class="mb-4 text-center">
                            @if ($faceRecognitionEnabled && $employee->face_recognition_registered_at)
                                <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">
                                    Terdaftar: {{ \Carbon\Carbon::parse($employee->face_recognition_registered_at)->format('d M Y') }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-md bg-yellow-50 px-2 py-1 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20">
                                    Belum Terdaftar
                                </span>
                            @endif
                        </div>

                        <div class="space-y-4">
                            <div class="relative w-full aspect-square bg-gray-900 rounded-lg overflow-hidden border-2 border-dashed border-gray-300 flex items-center justify-center">
                                <video id="face-recognition-webcam" class="absolute inset-0 w-full h-full object-cover transform -scale-x-100" autoplay playsinline muted></video>
                                <div id="camera-placeholder" class="text-center p-4 z-10 flex flex-col items-center justify-center h-full w-full bg-gray-100">
                                    <svg class="h-10 w-10 text-gray-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    </svg>
                                    <span class="text-xs text-gray-500">Memuat kamera...</span>
                                </div>
                            </div>

                            <div class="text-center">
                                <p id="face-recognition-webcam-status" class="text-xs text-gray-500 mb-2">Menunggu akses...</p>
                                <button type="button" id="btn-retry-camera" class="hidden text-xs text-blue-600 underline hover:text-blue-800">Coba Muat Ulang</button>
                            </div>

                            <button type="button" id="face-recognition-capture" disabled class="w-full rounded-md bg-gray-300 px-3 py-2 text-sm font-semibold text-white shadow-sm cursor-not-allowed transition-all">
                                {{ $faceRecognitionEnabled ? 'Ambil Foto Baru' : 'Ambil Foto Baru (Simpan Server)' }}
                            </button>

                            <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot" value="{{ old('face_recognition_snapshot') }}">
                            <canvas id="face-recognition-canvas" class="hidden"></canvas>
                        </div>

                        <div class="mt-6 border-t border-gray-100 pt-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="text-center">
                                    <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wide mb-2">Saat Ini</p>
                                    @if ($employee->face_recognition_scan_path)
                                        <img src="{{ Storage::url($employee->face_recognition_scan_path) }}" alt="Old Scan" class="w-20 h-20 rounded-lg object-cover border border-gray-200 shadow-sm mx-auto">
                                    @else
                                        <div class="w-20 h-20 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-center mx-auto text-xs text-gray-400">
                                            Kosong
                                        </div>
                                    @endif
                                </div>

                                <div class="text-center">
                                    <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wide mb-2">Scan Baru</p>
                                    <div id="preview-container" class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }}">
                                        <img id="face-recognition-preview" src="{{ old('face_recognition_snapshot') }}" class="w-20 h-20 rounded-lg object-cover border-2 border-blue-500 shadow-sm mx-auto">
                                    </div>
                                    <div id="preview-empty" class="{{ old('face_recognition_snapshot') ? 'hidden' : '' }} w-20 h-20 rounded-lg bg-gray-50 border-2 border-dashed border-gray-300 flex items-center justify-center mx-auto text-xs text-gray-400">
                                        Belum ada
                                    </div>
                                </div>
                            </div>
                        </div>

                        @error('face_recognition_snapshot')
                            <p class="mt-2 text-xs text-red-600 text-center">{{ $message }}</p>
                        @enderror

                        <div class="mt-6 space-y-3 bg-gray-50 p-3 rounded-lg border border-gray-100">
                            <p class="text-xs font-semibold text-gray-700">Opsi Lanjutan:</p>
                            
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="reset_face_recognition" name="reset_face_recognition" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-600" {{ old('reset_face_recognition') ? 'checked' : '' }}>
                                <label for="reset_face_recognition" class="text-xs text-gray-600 cursor-pointer">{{ $faceRecognitionEnabled ? 'Reset/Hapus Wajah Saat Ini' : 'Hapus Data Identifikasi Wajah' }}</label>
                            </div>

                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="remove_face_recognition_scan" name="remove_face_recognition_scan" value="1" class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-600" {{ old('remove_face_recognition_scan') ? 'checked' : '' }}>
                                <label for="remove_face_recognition_scan" class="text-xs text-red-600 cursor-pointer">Hapus File Scan Fisik</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-x-6 border-t border-gray-900/10 pt-4 mt-4">
                <a href="{{ route('employees.index') }}" class="text-sm font-semibold leading-6 text-gray-900 hover:text-gray-700">Batal</a>
                <button type="submit" class="rounded-md bg-blue-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                    Simpan Perubahan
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
            const previewEmpty = document.getElementById('preview-empty');
            const canvasElement = document.getElementById('face-recognition-canvas');
            const retryButton = document.getElementById('btn-retry-camera');

            // 1. Fungsi Menyalakan Kamera (Basic Constraints agar support semua browser)
            const startCamera = async () => {
                statusElement.textContent = 'Menghubungkan ke kamera...';
                statusElement.className = 'text-xs text-gray-500 mb-2';
                retryButton.classList.add('hidden');
                
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    
                    videoElement.srcObject = stream;
                    videoElement.onloadedmetadata = () => {
                        videoElement.play();
                        placeholderElement.classList.add('hidden');
                        
                        statusElement.textContent = 'Kamera siap. Klik "{{ $faceRecognitionEnabled ? 'Ambil Foto Baru' : 'Ambil Foto Baru (Simpan Server)' }}" untuk update.';
                        statusElement.className = 'text-xs text-green-600 font-bold mb-2';
                        
                        captureButton.disabled = false;
                        captureButton.classList.remove('bg-gray-300', 'cursor-not-allowed');
                        captureButton.classList.add('bg-blue-600', 'hover:bg-blue-500');
                    };

                } catch (err) {
                    console.error("Camera Error:", err);
                    placeholderElement.classList.remove('hidden');
                    captureButton.disabled = true;
                    retryButton.classList.remove('hidden');

                    let msg = 'Gagal akses kamera.';
                    if (err.name === 'NotReadableError') {
                        msg = 'Kamera sibuk (digunakan Zoom/Meet?). Tutup aplikasi lain & Coba Lagi.';
                    } else if (err.name === 'NotAllowedError') {
                        msg = 'Izin kamera ditolak. Mohon izinkan di browser.';
                    } else if (err.name === 'NotFoundError') {
                        msg = 'Kamera tidak terdeteksi.';
                    }
                    
                    statusElement.textContent = msg;
                    statusElement.className = 'text-xs text-red-600 font-bold mb-2 leading-tight';
                }
            };

            // 2. Fungsi Capture
            const captureSnapshot = () => {
                if (!videoElement.srcObject || !videoElement.videoWidth) return;

                const width = videoElement.videoWidth;
                const height = videoElement.videoHeight;

                canvasElement.width = width;
                canvasElement.height = height;
                const context = canvasElement.getContext('2d');
                
                // Draw normal (tidak mirror) agar data tersimpan benar
                context.drawImage(videoElement, 0, 0, width, height);

                const dataUrl = canvasElement.toDataURL('image/jpeg', 0.85);
                snapshotInput.value = dataUrl;
                
                // Update UI Preview
                previewImage.src = dataUrl;
                previewContainer.classList.remove('hidden');
                previewEmpty.classList.add('hidden');
                
                statusElement.textContent = 'Foto baru berhasil diambil!';
                setTimeout(() => { statusElement.textContent = 'Kamera aktif.'; }, 2000);
            };

            // 3. Listeners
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
                statusElement.textContent = 'Browser tidak support kamera.';
                statusElement.className = 'text-xs text-red-600 font-bold';
            }
        });
    </script>
</x-app-layout>
