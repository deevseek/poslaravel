@csrf
<div class="grid gap-4 md:grid-cols-2">
    <input name="kode_voucher" value="{{ old('kode_voucher', $voucher->kode_voucher ?? '') }}" placeholder="Kode Voucher" class="rounded border p-2" required>
    <input name="nama_voucher" value="{{ old('nama_voucher', $voucher->nama_voucher ?? '') }}" placeholder="Nama Voucher" class="rounded border p-2" required>
    <select name="paket_id" class="rounded border p-2">
        <option value="">Semua Paket</option>
        @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected(old('paket_id', $voucher->paket_id ?? '') == $plan->id)>{{ $plan->name }}</option>@endforeach
    </select>
    <input type="number" min="1" name="durasi_gratis_bulan" value="{{ old('durasi_gratis_bulan', $voucher->durasi_gratis_bulan ?? 1) }}" class="rounded border p-2" required>
    <input type="number" min="1" name="kuota_penggunaan" value="{{ old('kuota_penggunaan', $voucher->kuota_penggunaan ?? 1) }}" class="rounded border p-2" required>
    <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', isset($voucher)?optional($voucher->tanggal_mulai)->format('Y-m-d'):'') }}" class="rounded border p-2">
    <input type="date" name="tanggal_berakhir" value="{{ old('tanggal_berakhir', isset($voucher)?optional($voucher->tanggal_berakhir)->format('Y-m-d'):'') }}" class="rounded border p-2">
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active ?? true))> Aktif</label>
</div>
<textarea name="catatan" class="mt-3 w-full rounded border p-2" placeholder="Catatan">{{ old('catatan', $voucher->catatan ?? '') }}</textarea>
<button class="mt-4 rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
