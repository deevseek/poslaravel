@csrf
<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label for="kode_voucher" class="text-sm font-medium text-gray-700">Kode Voucher <span class="text-red-500">*</span></label>
        <input id="kode_voucher" name="kode_voucher" value="{{ old('kode_voucher', $voucher->kode_voucher ?? '') }}" placeholder="Contoh: PROMO2026" class="w-full rounded border p-2" required>
    </div>

    <div class="space-y-1">
        <label for="nama_voucher" class="text-sm font-medium text-gray-700">Nama Voucher <span class="text-red-500">*</span></label>
        <input id="nama_voucher" name="nama_voucher" value="{{ old('nama_voucher', $voucher->nama_voucher ?? '') }}" placeholder="Contoh: Promo Tahunan" class="w-full rounded border p-2" required>
    </div>

    <div class="space-y-1">
        <label for="paket_id" class="text-sm font-medium text-gray-700">Berlaku untuk Paket</label>
        <select id="paket_id" name="paket_id" class="w-full rounded border p-2">
            <option value="">Semua Paket</option>
            @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected(old('paket_id', $voucher->paket_id ?? '') == $plan->id)>{{ $plan->name }}</option>@endforeach
        </select>
        <p class="text-xs text-gray-500">Kosongkan jika voucher bisa dipakai di semua paket.</p>
    </div>

    <div class="space-y-1">
        <label for="durasi_gratis_bulan" class="text-sm font-medium text-gray-700">Durasi Gratis (Bulan) <span class="text-red-500">*</span></label>
        <input id="durasi_gratis_bulan" type="number" min="1" name="durasi_gratis_bulan" value="{{ old('durasi_gratis_bulan', $voucher->durasi_gratis_bulan ?? 1) }}" class="w-full rounded border p-2" required>
        <p class="text-xs text-gray-500">Jumlah bulan gratis yang diberikan saat voucher dipakai.</p>
    </div>

    <div class="space-y-1">
        <label for="kuota_penggunaan" class="text-sm font-medium text-gray-700">Kuota Penggunaan <span class="text-red-500">*</span></label>
        <input id="kuota_penggunaan" type="number" min="1" name="kuota_penggunaan" value="{{ old('kuota_penggunaan', $voucher->kuota_penggunaan ?? 1) }}" class="w-full rounded border p-2" required>
        <p class="text-xs text-gray-500">Batas total berapa kali voucher bisa digunakan.</p>
    </div>

    <div class="space-y-1">
        <label for="tanggal_mulai" class="text-sm font-medium text-gray-700">Tanggal Mulai</label>
        <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', isset($voucher)?optional($voucher->tanggal_mulai)->format('Y-m-d'):'') }}" class="w-full rounded border p-2">
    </div>

    <div class="space-y-1">
        <label for="tanggal_berakhir" class="text-sm font-medium text-gray-700">Tanggal Berakhir</label>
        <input id="tanggal_berakhir" type="date" name="tanggal_berakhir" value="{{ old('tanggal_berakhir', isset($voucher)?optional($voucher->tanggal_berakhir)->format('Y-m-d'):'') }}" class="w-full rounded border p-2">
    </div>

    <div class="md:col-span-2 mt-1">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active ?? true))> Aktif</label>
    </div>
</div>
<div class="mt-3 space-y-1">
    <label for="catatan" class="text-sm font-medium text-gray-700">Catatan</label>
    <textarea id="catatan" name="catatan" class="w-full rounded border p-2" placeholder="Tambahkan catatan internal (opsional)">{{ old('catatan', $voucher->catatan ?? '') }}</textarea>
</div>
<button class="mt-4 rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
