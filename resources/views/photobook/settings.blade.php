@extends('layouts.app')

@section('content')
@php
    $activeEnv = ($settings['midtrans_environment'] ?? $settings['jnt_environment'] ?? 'sandbox') === 'production' ? 'Production' : 'Sandbox';
    $activeTab = old('active_tab', request('tab', 'umum'));
    $formats = old('customer_upload_formats', explode(',', $settings['customer_upload_formats'] ?? 'jpg,jpeg,png'));
@endphp
<div class="min-h-screen bg-slate-100 -m-4 p-4 md:p-6">
    <div class="max-w-7xl mx-auto space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Dashboard / PhotoBook / Pengaturan</p>
                <h1 class="text-2xl font-bold text-slate-800">Pengaturan PhotoBook</h1>
                <p class="text-slate-600 mt-1">Atur integrasi JNT, Midtrans, file cetak, dan konfigurasi order PhotoBook.</p>
            </div>
            <span class="inline-flex items-center rounded-full px-4 py-1.5 text-sm font-semibold {{ $activeEnv === 'Production' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">{{ $activeEnv }}</span>
        </div>

        @if(session('success'))<div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-700">{{ session('error') }}</div>@endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3">
            <div class="flex flex-wrap gap-2" id="tabs">
                @foreach(['umum'=>'Umum','jnt'=>'JNT / Pengiriman','midtrans'=>'Midtrans / Pembayaran','file'=>'File Cetak','notifikasi'=>'Notifikasi'] as $key=>$label)
                <button type="button" data-tab="{{ $key }}" class="tab-btn rounded-xl px-4 py-2 text-sm font-semibold {{ $activeTab === $key ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('photobook.settings.update') }}" class="space-y-6">@csrf
            <input type="hidden" name="active_tab" id="active_tab" value="{{ $activeTab }}">
            <div class="tab-panel {{ $activeTab === 'umum' ? '' : 'hidden' }}" data-panel="umum">@include('photobook.settings_tabs.umum')</div>
            <div class="tab-panel {{ $activeTab === 'jnt' ? '' : 'hidden' }}" data-panel="jnt">@include('photobook.settings_tabs.jnt')</div>
            <div class="tab-panel {{ $activeTab === 'midtrans' ? '' : 'hidden' }}" data-panel="midtrans">@include('photobook.settings_tabs.midtrans')</div>
            <div class="tab-panel {{ $activeTab === 'file' ? '' : 'hidden' }}" data-panel="file">@include('photobook.settings_tabs.file')</div>
            <div class="tab-panel {{ $activeTab === 'notifikasi' ? '' : 'hidden' }}" data-panel="notifikasi">@include('photobook.settings_tabs.notifikasi')</div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.tab-btn').forEach(btn=>btn.addEventListener('click',()=>{const tab=btn.dataset.tab;document.getElementById('active_tab').value=tab;document.querySelectorAll('.tab-btn').forEach(b=>b.className='tab-btn rounded-xl px-4 py-2 text-sm font-semibold bg-slate-100 text-slate-600');btn.className='tab-btn rounded-xl px-4 py-2 text-sm font-semibold bg-blue-600 text-white';document.querySelectorAll('.tab-panel').forEach(p=>p.classList.add('hidden'));document.querySelector(`[data-panel="${tab}"]`).classList.remove('hidden');}));
function toggleSecret(id,btn){const input=document.getElementById(id);input.type=input.type==='password'?'text':'password';btn.textContent=input.type==='password'?'Tampilkan':'Sembunyikan';}
function copyWebhook(){const txt='{{ url('/api/v1/webhook/midtrans/photobook') }}';navigator.clipboard.writeText(txt);alert('Webhook URL disalin');}
</script>
@endsection
