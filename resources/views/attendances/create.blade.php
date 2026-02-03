<x-app-layout title="Edit Karyawan">
    <div class="min-h-screen bg-gray-50/50 pb-20">
        
        <div class="bg-white border-b border-gray-200 sticky top-0 z-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between py-4 gap-4">
                    <div>
                        <nav class="flex" aria-label="Breadcrumb">
                            <ol class="flex items-center space-x-2">
                                <li><a href="{{ route('dashboard') }}" class="text-gray-400 hover:text-gray-500"><svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg></a></li>
                                <li><span class="text-gray-300">/</span></li>
                                <li><a href="{{ route('employees.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700">Karyawan</a></li>
                                <li><span class="text-gray-300">/</span></li>
                                <li><span class="text-sm font-medium text-indigo-600" aria-current="page">Edit #{{ $employee->id }}</span></li>
                            </ol>
                        </nav>
                        <h2 class="mt-2 text-2xl font-bold leading-7 text-gray-900 sm:truncate">
                            {{ $employee->name }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('employees.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Batal
                        </a>
                        <button type="submit" form="edit-employee-form" class="inline-flex items-center justify-center rounded-lg border border-transparent bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            <svg class="w-4 h-4 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <form id="edit-employee-form" action="{{ route('employees.update', $employee) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    
                    <div class="lg:col-span-8 space-y-6">
                        
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Informasi Personal</h3>
                                    <p class="text-sm text-gray-500">Data identitas dasar karyawan.</p>
                                </div>
                                <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                </div>
                            </div>
                            
                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Tautkan Akun User</label>
                                    <div class="relative">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        </div>
                                        <select name="user_id" class="block w-full rounded-lg border-gray-300 pl-10 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                            <option value="">-- Pilih Akun Login --</option>
                                            @foreach ($karyawanUsers as $user)
                                                <option value="{{ $user->id }}" {{ (string) old('user_id', $employee->user_id) === (string) $user->id ? 'selected' : '' }}>
                                                    {{ $user->name }} ({{ $user->email }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                                    <div class="relative">
                                        <input type="text" name="name" value="{{ old('name', $employee->name) }}" class="block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Nama sesuai KTP">
                                    </div>
                                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Email</label>
                                    <div class="relative">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                        </div>
                                        <input type="email" name="email" value="{{ old('email', $employee->email) }}" class="block w-full rounded-lg border-gray-300 pl-10 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="contoh@email.com">
                                    </div>
                                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                                    <div class="relative">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                        </div>
                                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="block w-full rounded-lg border-gray-300 pl-10 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="0812...">
                                    </div>
                                    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Domisili</label>
                                    <textarea name="address" rows="3" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">{{ old('address', $employee->address) }}</textarea>
                                    @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Detail Pekerjaan</h3>
                                    <p class="text-sm text-gray-500">Posisi, gaji, dan status kepegawaian.</p>
                                </div>
                                <div class="p-2 bg-green-100 rounded-lg text-green-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </div>
                            </div>

                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Posisi / Jabatan</label>
                                    <div class="relative">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        </div>
                                        <input type="text" name="position" value="{{ old('position', $employee->position) }}" class="block w-full rounded-lg border-gray-300 pl-10 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    </div>
                                    @error('position') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Bergabung</label>
                                    <input type="date" name="join_date" value="{{ old('join_date', optional($employee->join_date)->format('Y-m-d')) }}" class="block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    @error('join_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Gaji Pokok</label>
                                    <div class="relative rounded-md shadow-sm">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <span class="text-gray-500 sm:text-sm">Rp</span>
                                        </div>
                                        <input type="number" name="base_salary" min="0" step="0.01" value="{{ old('base_salary', $employee->base_salary) }}" class="block w-full rounded-lg border-gray-300 pl-10 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    </div>
                                    @error('base_salary') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="flex items-end pb-2">
                                    <div class="flex items-center h-full p-4 border border-gray-200 rounded-lg w-full bg-gray-50">
                                        <input id="is_active" name="is_active" type="checkbox" value="1" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600" {{ old('is_active', $employee->is_active) ? 'checked' : '' }}>
                                        <label for="is_active" class="ml-3 text-sm font-medium text-gray-900 select-none">
                                            Status Karyawan Aktif
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="lg:col-span-4 space-y-6">
                        
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden sticky top-24">
                            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                                <h3 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Biometric Face ID
                                </h3>
                            </div>

                            <div class="p-6">
                                <div class="mb-5 flex justify-center">
                                    @if ($employee->face_recognition_registered_at)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                            <svg class="h-1.5 w-1.5 fill-green-500" viewBox="0 0 6 6" aria-hidden="true"><circle cx="3" cy="3" r="3" /></svg>
                                            Terdaftar sejak {{ \Carbon\Carbon::parse($employee->face_recognition_registered_at)->format('d M Y') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-xs font-medium text-red-700">
                                            <svg class="h-1.5 w-1.5 fill-red-500" viewBox="0 0 6 6" aria-hidden="true"><circle cx="3" cy="3" r="3" /></svg>
                                            Belum Terdaftar
                                        </span>
                                    @endif
                                </div>

                                <div class="relative mx-auto w-full aspect-[4/5] bg-gray-900 rounded-2xl overflow-hidden ring-4 ring-gray-100 shadow-inner">
                                    <video id="face-recognition-webcam" class="absolute inset-0 w-full h-full object-cover transform -scale-x-100" autoplay playsinline muted></video>
                                    
                                    <div class="absolute inset-0 border-[30px] border-gray-900/50 pointer-events-none z-10"></div>
                                    <div class="absolute inset-6 border-2 border-dashed border-white/50 rounded-xl pointer-events-none z-10 flex items-center justify-center">
                                        <div class="w-full h-[1px] bg-red-500/50 absolute top-1/2"></div>
                                        <div class="h-full w-[1px] bg-red-500/50 absolute left-1/2"></div>
                                    </div>

                                    <div id="camera-placeholder" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-800 text-white z-20">
                                        <svg class="animate-spin h-8 w-8 text-indigo-500 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span class="text-xs font-medium tracking-wide">MEMUAT KAMERA...</span>
                                    </div>
                                </div>

                                <div class="mt-4 space-y-3">
                                    <p id="face-recognition-webcam-status" class="text-center text-xs text-gray-500">Menghubungkan perangkat...</p>
                                    
                                    <button type="button" id="face-recognition-capture" disabled class="w-full group relative flex justify-center py-2.5 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:bg-gray-300 disabled:cursor-not-allowed transition-all shadow-md">
                                        <svg class="w-5 h-5 mr-2 -ml-1 group-disabled:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                                        Ambil Foto Wajah
                                    </button>
                                    
                                    <button type="button" id="btn-retry-camera" class="hidden w-full text-xs text-indigo-600 font-medium hover:text-indigo-800 underline text-center">
                                        Muat Ulang Kamera
                                    </button>
                                </div>

                                <input type="hidden" id="face_recognition_snapshot" name="face_recognition_snapshot" value="{{ old('face_recognition_snapshot') }}">
                                <canvas id="face-recognition-canvas" class="hidden"></canvas>

                                <div class="mt-8 bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3 text-center">Preview Perubahan</p>
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-center flex-1">
                                            <div class="relative w-16 h-16 mx-auto mb-2">
                                                @if ($employee->face_recognition_scan_path)
                                                    <img src="{{ Storage::url($employee->face_recognition_scan_path) }}" class="w-16 h-16 rounded-lg object-cover border border-gray-300 shadow-sm">
                                                @else
                                                    <div class="w-16 h-16 rounded-lg bg-gray-200 flex items-center justify-center border border-gray-300">
                                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                    </div>
                                                @endif
                                                <span class="absolute -bottom-2 left-1/2 transform -translate-x-1/2 px-2 py-0.5 bg-gray-600 text-white text-[10px] rounded-full">Lama</span>
                                            </div>
                                        </div>

                                        <div class="text-gray-400">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                        </div>

                                        <div class="text-center flex-1">
                                            <div class="relative w-16 h-16 mx-auto mb-2">
                                                <img id="face-recognition-preview" src="{{ old('face_recognition_snapshot') }}" class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }} w-16 h-16 rounded-lg object-cover border-2 border-indigo-500 shadow-sm">
                                                <div id="preview-empty" class="{{ old('face_recognition_snapshot') ? 'hidden' : '' }} w-16 h-16 rounded-lg bg-white border-2 border-dashed border-gray-300 flex items-center justify-center">
                                                    <span class="text-[10px] text-gray-400">Baru</span>
                                                </div>
                                                <span class="{{ old('face_recognition_snapshot') ? '' : 'hidden' }} absolute -bottom-2 left-1/2 transform -translate-x-1/2 px-2 py-0.5 bg-indigo-600 text-white text-[10px] rounded-full" id="badge-new">Baru</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 pt-4 border-t border-dashed border-gray-200">
                                    <div class="space-y-3">
                                        <label class="flex items-center space-x-3 cursor-pointer group">
                                            <input type="checkbox" name="reset_face_recognition" value="1" class="form-checkbox h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500 transition duration-150 ease-in-out" {{ old('reset_face_recognition') ? 'checked' : '' }}>
                                            <span class="text-xs text-gray-600 group-hover:text-gray-900 transition-colors">Reset data wajah (hapus)</span>
                                        </label>
                                        
                                        <label class="flex items-center space-x-3 cursor-pointer group">
                                            <input type="checkbox" name="remove_face_recognition_scan" value="1" class="form-checkbox h-4 w-4 text-red-600 border-gray-300 rounded focus:ring-red-500 transition duration-150 ease-in-out" {{ old('remove_face_recognition_scan') ? 'checked' : '' }}>
                                            <span class="text-xs text-red-600 group-hover:text-red-800 transition-colors">Hapus file scan fisik dari server</span>
                                        </label>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const videoElement = document.getElementById('face-recognition-webcam');
            const statusElement = document.getElementById('face-recognition-webcam-status');
            const placeholderElement = document.getElementById('camera-placeholder');
            const captureButton = document.getElementById('face-recognition-capture');
            const snapshotInput = document.getElementById('face_recognition_snapshot');
            const previewImage = document.getElementById('face-recognition-preview');
            const previewEmpty = document.getElementById('preview-empty');
            const badgeNew = document.getElementById('badge-new');
            const canvasElement = document.getElementById('face-recognition-canvas');
            const retryButton = document.getElementById('btn-retry-camera');

            // 1. Initialize Camera
            const startCamera = async () => {
                retryButton.classList.add('hidden');
                
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    videoElement.srcObject = stream;
                    
                    videoElement.onloadedmetadata = () => {
                        videoElement.play();
                        placeholderElement.classList.add('hidden');
                        statusElement.textContent = 'Kamera aktif & siap.';
                        statusElement.className = 'text-center text-xs text-green-600 font-bold';
                        
                        captureButton.disabled = false;
                    };
                } catch (err) {
                    console.error("Camera Error:", err);
                    placeholderElement.classList.remove('hidden');
                    // Update text placeholder inside the dark box
                    placeholderElement.innerHTML = `<span class="text-red-400 text-xs font-bold text-center px-4">GAGAL AKSES KAMERA<br><span class="font-normal text-[10px] text-gray-300 mt-1 block">Cek izin browser atau tutup Zoom/Meet</span></span>`;
                    
                    captureButton.disabled = true;
                    retryButton.classList.remove('hidden');
                    
                    statusElement.textContent = 'Gagal memuat kamera.';
                    statusElement.className = 'text-center text-xs text-red-500 font-bold';
                }
            };

            // 2. Capture Logic
            const captureSnapshot = () => {
                if (!videoElement.srcObject || !videoElement.videoWidth) return;

                const width = videoElement.videoWidth;
                const height = videoElement.videoHeight;

                canvasElement.width = width;
                canvasElement.height = height;
                const context = canvasElement.getContext('2d');
                context.drawImage(videoElement, 0, 0, width, height);

                const dataUrl = canvasElement.toDataURL('image/jpeg', 0.85);
                snapshotInput.value = dataUrl;
                
                // Update Comparison Preview
                previewImage.src = dataUrl;
                previewImage.classList.remove('hidden');
                previewEmpty.classList.add('hidden');
                badgeNew.classList.remove('hidden');
                
                // Visual Feedback
                const originalText = captureButton.innerHTML;
                captureButton.innerHTML = `<svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Berhasil`;
                captureButton.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                captureButton.classList.add('bg-green-600', 'hover:bg-green-700');
                
                setTimeout(() => {
                    captureButton.innerHTML = originalText;
                    captureButton.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
                    captureButton.classList.remove('bg-green-600', 'hover:bg-green-700');
                }, 1500);
            };

            // 3. Listeners
            captureButton.addEventListener('click', (e) => { e.preventDefault(); captureSnapshot(); });
            retryButton.addEventListener('click', (e) => { e.preventDefault(); startCamera(); });

            // 4. Run
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                startCamera();
            } else {
                statusElement.textContent = 'Browser tidak support kamera.';
            }
        });
    </script>
</x-app-layout>
