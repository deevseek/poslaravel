<div class="grid lg:grid-cols-3 gap-4"><div class="lg:col-span-2 bg-white rounded-2xl border p-5 space-y-3"><h3 class="font-semibold">Mode Pembayaran</h3>
<label class="block"><span>Environment</span><select name="midtrans_environment" class="mt-1 w-full rounded-xl border-slate-300"><option value="sandbox">Sandbox</option><option value="production" @selected(old('midtrans_environment',$settings['midtrans_environment']??'sandbox')==='production')>Production</option></select></label>
<label class="block"><span>Midtrans Server Key</span><div class="flex gap-2"><input id="midtrans_server_key" type="password" name="midtrans_server_key" value="{{ old('midtrans_server_key',$settings['midtrans_server_key']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"><button type="button" onclick="toggleSecret('midtrans_server_key',this)" class="px-3 rounded border">Tampilkan</button></div></label>
<label class="block"><span>Midtrans Client Key</span><div class="flex gap-2"><input id="midtrans_client_key" type="password" name="midtrans_client_key" value="{{ old('midtrans_client_key',$settings['midtrans_client_key']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"><button type="button" onclick="toggleSecret('midtrans_client_key',this)" class="px-3 rounded border">Tampilkan</button></div></label>
<label class="block"><span>Merchant ID</span><input name="midtrans_merchant_id" value="{{ old('midtrans_merchant_id',$settings['midtrans_merchant_id']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"></label>
<label class="block"><span>Payment mode</span><select name="midtrans_payment_mode" class="mt-1 w-full rounded-xl border-slate-300"><option value="snap_redirect">Snap Redirect</option><option value="snap_token">Snap Token</option><option value="qris">QRIS</option><option value="va_transfer">VA / Bank Transfer</option></select></label>
<button class="rounded-xl bg-blue-600 px-4 py-2 text-white">Simpan Pengaturan Midtrans</button></div>
<div class="bg-white rounded-2xl border p-5 space-y-2"><p class="text-sm">Webhook URL</p><div class="rounded-xl bg-slate-100 p-2 text-xs">{{ url('/api/midtrans/webhook') }}</div><button type="button" onclick="copyWebhook()" class="w-full rounded-xl border py-2">Copy Webhook URL</button>
<p>Status: {{ $settings['midtrans_status'] ?? 'Belum dites' }}</p><p>Terakhir dites: {{ $settings['midtrans_last_tested_at'] ?? '-' }}</p><button type="submit" formmethod="POST" formaction="{{ route('photobook.settings.midtrans.test-connection') }}" class="w-full rounded-xl bg-slate-800 text-white py-2">Test Koneksi Midtrans</button><button type="submit" formmethod="POST" formaction="{{ route('photobook.settings.midtrans.test-transaction') }}" class="w-full rounded-xl bg-slate-600 text-white py-2">Buat Transaksi Test</button>
@php($lastTestPayment = json_decode($settings['midtrans_last_test_payment'] ?? '{}', true))
@if(!empty($lastTestPayment['snap_token']))
<div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs space-y-1">
<p><strong>Snap Token:</strong> {{ $lastTestPayment['snap_token'] }}</p>
<p><strong>Redirect URL:</strong> {{ $lastTestPayment['redirect_url'] ?? '-' }}</p>
@if(!empty($lastTestPayment['redirect_url']))
<a href="{{ $lastTestPayment['redirect_url'] }}" target="_blank" class="inline-block rounded-lg bg-emerald-600 text-white px-3 py-2">Buka Pembayaran Midtrans</a>
@endif
</div>
@endif
</div></div>
