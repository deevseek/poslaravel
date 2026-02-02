<x-app-layout title="Tambah Karyawan">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tambah Karyawan</h1>
            <p class="text-gray-600">Masukkan data karyawan baru untuk modul HRD.</p>
        </div>
        <a href="{{ route('employees.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali ke daftar</a>
    </div>

    <form action="{{ route('employees.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm space-y-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="user_id">User Karyawan</label>
                    <select id="user_id" name="user_id"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih user karyawan</option>
                        @foreach ($karyawanUsers as $user)
                            <option value="{{ $user->id }}" {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Hanya user dengan role karyawan yang tersedia.</p>
                    @error('user_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="name">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="position">Posisi</label>
                    <input type="text" id="position" name="position" value="{{ old('position') }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('position')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="phone">Telepon</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700" for="address">Alamat</label>
                <textarea id="address" name="address" rows="2"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">{{ old('address') }}</textarea>
                @error('address')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="join_date">Tanggal Bergabung</label>
                    <input type="date" id="join_date" name="join_date" value="{{ old('join_date') }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('join_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700" for="base_salary">Gaji Pokok</label>
                    <input type="number" id="base_salary" name="base_salary" min="0" step="0.01" value="{{ old('base_salary', 0) }}"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @error('base_salary')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600" {{ old('is_active', true) ? 'checked' : '' }}>
                    <label class="text-sm font-semibold text-gray-700" for="is_active">Aktif</label>
                </div>
            </div>

            <div class="rounded-lg border border-blue-100 bg-blue-50 p-4">
                <p class="text-sm font-semibold text-blue-700">Pendaftaran Face Recognition</p>
                <p class="mt-1 text-xs text-blue-600">Rekam pemindaian wajah lewat kamera agar absensi hanya bisa dilakukan oleh pemilik wajah.</p>
                <div class="mt-3 space-y-3">
                    <p class="text-sm text-gray-600">Modul laravel-face-detection akan memastikan wajah terekam dengan jelas.</p>
                    <div class="space-y-3">
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                            <video id="face-recognition-webcam" class="h-56 w-full object-cover" autoplay playsinline muted></video>
                        </div>
                        <p id="face-recognition-webcam-status" class="text-xs text-gray-500">Izinkan akses kamera untuk memulai pemindaian wajah.</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" id="face-recognition-capture"
                                class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow hover:bg-blue-700">
                                Rekam Wajah
                            </button>
                            <span class="text-xs text-gray-500">Pastikan wajah terlihat jelas di kamera sebelum merekam.</span>
                        </div>
                        <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot" value="{{ old('face_recognition_snapshot') }}">
                        <canvas id="face-recognition-canvas" class="hidden"></canvas>
                        <div>
                            <p class="text-xs font-semibold text-gray-700">Hasil Scan Wajah</p>
                            <img id="face-recognition-preview" src="{{ old('face_recognition_snapshot') }}" alt="Pratinjau scan wajah"
                                class="mt-2 {{ old('face_recognition_snapshot') ? '' : 'hidden' }} h-24 w-24 rounded-lg border border-gray-200 object-cover">
                        </div>
                        @error('face_recognition_snapshot')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('employees.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan</button>
        </div>
    </form>

    <script>
        const videoElement = document.getElementById('face-recognition-webcam');
        const statusElement = document.getElementById('face-recognition-webcam-status');
        const captureButton = document.getElementById('face-recognition-capture');
        const snapshotInput = document.getElementById('face_recognition_snapshot');
        const previewImage = document.getElementById('face-recognition-preview');
        const canvasElement = document.getElementById('face-recognition-canvas');

        const updatePreview = (dataUrl) => {
            previewImage.src = dataUrl;
            previewImage.classList.remove('hidden');
        };

        const captureSnapshot = async () => {
            if (! videoElement.srcObject) {
                statusElement.textContent = 'Kamera belum aktif. Pastikan izin kamera sudah diberikan.';
                return false;
            }

            if (!videoElement.videoWidth || !videoElement.videoHeight) {
                statusElement.textContent = 'Kamera belum siap. Tunggu sebentar, lalu coba lagi.';
                return false;
            }

            await new Promise((resolve) => setTimeout(resolve, 200));

            const width = videoElement.videoWidth;
            const height = videoElement.videoHeight;
            canvasElement.width = width;
            canvasElement.height = height;
            const context = canvasElement.getContext('2d');
            context.imageSmoothingEnabled = false;
            context.drawImage(videoElement, 0, 0, width, height);

            const dataUrl = canvasElement.toDataURL('image/jpeg', 0.9);
            snapshotInput.value = dataUrl;
            updatePreview(dataUrl);
            statusElement.textContent = 'Scan wajah berhasil direkam dan siap disimpan.';
            return true;
        };

        if (snapshotInput.value) {
            updatePreview(snapshotInput.value);
        }

        if (navigator.mediaDevices?.getUserMedia) {
            navigator.mediaDevices
                .getUserMedia({ video: { facingMode: 'user' } })
                .then((stream) => {
                    videoElement.srcObject = stream;
                    return videoElement.play();
                })
                .then(() => {
                    statusElement.textContent = 'Arahkan wajah ke kamera. Sistem akan merekam otomatis, atau klik tombol rekam bila diperlukan.';
                    if (! snapshotInput.value) {
                        setTimeout(async () => {
                            if (! await captureSnapshot()) {
                                statusElement.textContent = 'Kamera aktif. Pastikan wajah terlihat jelas, lalu klik tombol rekam untuk menyimpan data wajah.';
                            }
                        }, 1000);
                    }
                })
                .catch(() => {
                    statusElement.textContent = 'Tidak dapat mengakses kamera. Pastikan izin kamera sudah diaktifkan.';
                });
        } else {
            statusElement.textContent = 'Perangkat ini tidak mendukung akses kamera melalui browser.';
        }

        captureButton.addEventListener('click', async () => {
            if (! await captureSnapshot()) {
                statusElement.textContent = 'Kamera aktif. Pastikan wajah terlihat jelas, lalu klik tombol rekam kembali.';
            }
        });
    </script>
</x-app-layout>
