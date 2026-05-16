@extends('layouts.app')
@section('content')
<div class="space-y-4"><h1 class="text-xl font-bold">Pengaturan PhotoBook / JNT / Midtrans</h1>
<div class="grid md:grid-cols-2 gap-4">
<div class="bg-white border rounded-xl p-4 space-y-2"><h3 class="font-semibold">JNT</h3><input type="password" value="{{ $settings['jnt_api_key'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly><input value="{{ $settings['jnt_username'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly><input value="{{ $settings['jnt_origin_address'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly></div>
<div class="bg-white border rounded-xl p-4 space-y-2"><h3 class="font-semibold">Midtrans</h3><input type="password" value="{{ $settings['midtrans_server_key'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly><input type="password" value="{{ $settings['midtrans_client_key'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly><input value="{{ $settings['midtrans_environment'] ?? '' }}" class="w-full border rounded px-3 py-2" readonly></div>
</div></div>
@endsection
