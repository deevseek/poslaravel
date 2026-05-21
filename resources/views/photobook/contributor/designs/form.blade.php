@extends('layouts.desainer')
@section('page-title', $design->id ? 'Edit Desain' : 'Upload Desain')
@section('content')
<style>
.design-thumbnail,
.design-thumbnail-fallback {
  width: 72px;
  height: 72px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  background: #F3F4F6;
}
.design-thumbnail { object-fit: cover; display:block; }
.design-thumbnail-fallback { border-style: dashed; }
</style>
<div class="min-h-screen bg-[#F3F6FA] -m-4 p-4 md:p-6">
  <div class="max-w-[1200px] mx-auto space-y-4">
    @include('designer.components.page-header')
    @include('designer.components.step-progress', ['steps' => ['Informasi Desain', 'Spesifikasi PhotoBook', 'Upload IDML manual atau Package ZIP', 'Komisi & Submit'], 'currentStep' => 1])
@php($viewer=auth('photobook_contributor')->user())
@php($isAdminViewer=$viewer?->isAdminDesainer())
@if($isAdminViewer)
<div class="rounded-xl border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">Desain hanya akan tampil di aplikasi customer setelah status approved dan aktif.</div>
<div class="flex flex-wrap gap-2">@if($design->idml_file_url)<a href="{{ $design->idml_file_url }}" class="rounded-xl bg-slate-900 text-white px-4 py-2">Download IDML</a>@endif @if($design->id && $design->status==='approved' && $design->idml_file_url)<div class='flex flex-wrap gap-2 items-center'>@if(!empty($design->design_schema))<span class="inline-flex items-center rounded-xl px-3 py-2 text-sm {{ ($design->design_schema_source ?? 'default') === 'idml' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ ($design->design_schema_source ?? 'default') === 'idml' ? 'Schema dari IDML' : 'Schema default' }}</span>@endif <form method="POST" action="{{ route('desainer.designs.generate-schema',$design->id) }}">@csrf<button class="rounded-xl bg-slate-700 text-white px-4 py-2">Generate Default Schema</button></form><form method="POST" action="{{ route('desainer.designs.parse-idml-schema',$design->id) }}">@csrf<button class="rounded-xl bg-indigo-600 text-white px-4 py-2">Generate dari IDML</button></form></div>@endif @if(in_array($design->status,['submitted','review'],true))<button type="button" id="openApprove" class="rounded-xl bg-emerald-600 text-white px-4 py-2 font-semibold">Approve Desain</button><button type="button" id="openReject" class="rounded-xl bg-red-600 text-white px-4 py-2 font-semibold">Reject Desain</button>@endif</div>
@endif


<div class="rounded-xl border border-slate-200 bg-white p-3 text-sm">
<p id="packageZipStatus"><strong>Package ZIP:</strong> {{ $design->design_package_zip ? 'tersedia' : 'Belum dipilih. Pilih file lalu Simpan/Submit untuk diproses.' }}</p>
<p><strong>Status Package:</strong> {{ $design->package_status ?? 'none' }}</p>
<p><strong>IDML:</strong> {{ $design->package_idml_file ? 'tersedia' : 'tidak tersedia' }}</p>
<p><strong>PDF Preview:</strong> {{ $design->package_pdf_file ? 'tersedia' : 'tidak tersedia' }}</p>
<p><strong>INDD:</strong> {{ $design->package_indd_file ? 'tersedia' : 'tidak tersedia' }}</p>
<p><strong>Links:</strong> {{ $design->package_links_path ? 'tersedia' : 'tidak tersedia' }}</p>
<p><strong>Fonts:</strong> {{ $design->package_fonts_path ? 'tersedia' : 'tidak tersedia' }}</p>
@if($design->package_status==='invalid' && $design->package_error)<p class="text-red-600"><strong>Package Error:</strong> {{ $design->package_error }}</p>@endif
</div>

@php($schemaProgress = (int) ($design->schema_build_progress ?? 0))
@if($design->id)
<div id="schemaProgressCard" class="rounded-xl border border-slate-200 bg-white p-4 text-sm space-y-3"
     data-design-id="{{ $design->id }}"
     data-build-status-url="{{ route('desainer.designs.build-status', $design->id) }}"
     data-schema-status="{{ $design->schema_status ?? 'pending' }}">
  <div class="flex items-center justify-between">
    <p><strong>Status Schema:</strong> <span id="schemaStatusText"></span></p>
    <span id="schemaStatusBadge" class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium"></span>
  </div>
  <p><strong>Progress:</strong> <span id="schemaProgressText">{{ $schemaProgress }}%</span></p>
  <p><strong>Tahap:</strong> <span id="schemaStepText">{{ $design->schema_build_step ?: 'Menunggu diproses' }}</span></p>
  <div class="w-full h-3 bg-slate-200 rounded-full overflow-hidden">
    <div id="schemaProgressBar" class="h-3 bg-blue-600 rounded-full transition-all duration-500" style="width: {{ $schemaProgress }}%"></div>
  </div>
  <p id="schemaErrorText" class="text-red-600 {{ $design->schema_status === 'failed' ? '' : 'hidden' }}"><strong>Detail Error:</strong> {{ $design->schema_error ?: '-' }}</p>
  @if($isAdminViewer)
    <form id="rebuildTemplateForm" method="POST" action="{{ route('desainer.designs.parse-idml-schema',$design->id) }}" class="{{ $design->schema_status === 'failed' || $design->schema_status === 'pending' ? '' : 'hidden' }}">@csrf
      <button class="rounded-xl bg-indigo-600 text-white px-3 py-2 text-sm">Build Ulang Template</button>
    </form>
  @endif
</div>
@endif

@if($design->id && $design->status==='approved')
<div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3"><h4 class="font-semibold">Terhubung ke Produk PhotoBook</h4>
@if($design->products()->count())
<ul class="text-sm mt-2">@foreach($design->products as $prod)<li>{{ $prod->name }} · {{ $prod->size }} · {{ $prod->pivot->is_active ? 'Aktif' : 'Nonaktif' }} · {{ optional($prod->pivot->created_at)->format('d M Y H:i') }}</li>@endforeach</ul>
@else
<p class="text-sm mt-2">Desain sudah approved tetapi belum masuk ke produk PhotoBook.</p><div class="mt-3 flex gap-2"><a href="{{ route('photobook.products.create', ['design_id' => $design->id]) }}" class="px-3 py-2 rounded-xl bg-blue-600 text-white text-sm">Buat Produk dari Desain Ini</a><a href="{{ route('photobook.products.index') }}" class="px-3 py-2 rounded-xl border text-sm">Kaitkan ke Produk PhotoBook</a></div>
@endif
</div>
@endif

    <div class="grid lg:grid-cols-[1.8fr_1fr] gap-5 items-start">
      <form id="designForm" method="POST" enctype="multipart/form-data" action="{{ $design->id ? route('desainer.designs.update',$design->id) : route('desainer.designs.store') }}" class="space-y-4">@csrf @if($design->id) @method('PUT') @endif

        @component('designer.components.form-section', ['title' => '1. Informasi Desain'])
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1">Judul desain <span class="text-red-500">*</span></label><input data-sync="title" class="w-full rounded-xl border-slate-200 focus:border-blue-600 focus:ring-blue-600" name="title" placeholder="Contoh: Album Wedding Elegant Gold" value="{{ old('title',$design->title) }}">@error('title')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium mb-1">Kategori <span class="text-red-500">*</span></label><input data-sync="category" class="w-full rounded-xl border-slate-200 focus:border-blue-600 focus:ring-blue-600" name="category" placeholder="Pilih kategori" value="{{ old('category',$design->category) }}">@error('category')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            <div class="md:col-span-2"><label class="block text-sm font-medium mb-1">Tema <span class="text-red-500">*</span></label><input data-sync="theme" class="w-full rounded-xl border-slate-200 focus:border-blue-600 focus:ring-blue-600" name="theme" placeholder="Contoh: Minimalis, Luxury, Vintage" value="{{ old('theme',$design->theme) }}">@error('theme')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror</div>
            <div class="md:col-span-2"><label class="block text-sm font-medium mb-1">Deskripsi desain</label><textarea class="w-full rounded-xl border-slate-200 focus:border-blue-600 focus:ring-blue-600" rows="4" name="description" placeholder="Jelaskan konsep desain, warna, dan gaya album.">{{ old('description',$design->description) }}</textarea></div>
          </div>
        @endcomponent

        @component('designer.components.form-section', ['title' => '2. Spesifikasi Album', 'helper' => 'Pastikan spesifikasi sesuai dengan template desain yang Anda upload.'])
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium mb-1">Ukuran album <span class="text-red-500">*</span></label><input data-sync="size" class="w-full rounded-xl border-slate-200" name="size" placeholder="Contoh: 20x30 cm" value="{{ old('size',$design->size) }}"></div>
            @php($isPagesAuto = in_array($design->pages_count_source, ['idml','pdf'], true) && (int) ($design->total_pages ?? 0) > 0)
            <div>
              <label class="block text-sm font-medium mb-1">Jumlah halaman</label>
              <input data-sync="total_pages" type="number" min="1" class="w-full rounded-xl border-slate-200 {{ $isPagesAuto ? 'bg-slate-50' : '' }}" name="total_pages" placeholder="Contoh: 24" value="{{ old('total_pages',$design->total_pages) }}" @readonly($isPagesAuto)>
              @if($isPagesAuto)
                <p class="text-xs text-slate-600 mt-1">Sumber: {{ strtoupper((string) $design->pages_count_source) }} · PDF preview: {{ (int) ($design->preview_pages_count ?? 0) }} · Layout editor: {{ (int) ($design->schema_pages_count ?? 0) }}</p>
              @else
                <p class="text-xs text-slate-600 mt-1">Jika menggunakan Package ZIP, jumlah halaman akan dibaca otomatis setelah submit.</p>
              @endif
              @if((int) ($design->preview_pages_count ?? 0) > 0 && (int) ($design->schema_pages_count ?? 0) > 0 && (int) $design->preview_pages_count !== (int) $design->schema_pages_count)
                <p class="text-xs text-amber-700 mt-1">
                  Jumlah halaman PDF dan halaman layout IDML berbeda.<br>
                  PDF preview: {{ (int) $design->preview_pages_count }} halaman<br>
                  Layout IDML: {{ (int) $design->schema_pages_count }} halaman<br>
                  Sistem memakai jumlah halaman PDF untuk produk.
                </p>
              @endif
            </div>
            <div><label class="block text-sm font-medium mb-1">Page size</label><input class="w-full rounded-xl border-slate-200" name="page_size" placeholder="Contoh: 30x20 cm" value="{{ old('page_size',$design->page_size) }}"></div><div><label class="block text-sm font-medium mb-1">Jenis cover</label><input class="w-full rounded-xl border-slate-200" name="cover_type" placeholder="Contoh: Hard Cover" value="{{ old('cover_type',$design->cover_type) }}"></div>
            <div><label class="block text-sm font-medium mb-1">Jenis kertas</label><input class="w-full rounded-xl border-slate-200" name="paper_type" placeholder="Contoh: Luster" value="{{ old('paper_type',$design->paper_type) }}"></div>
          </div>
        @endcomponent

        @component('designer.components.form-section', ['title' => '3. Upload IDML manual atau Package ZIP', 'helper' => 'Minimal upload salah satu: IDML atau Package ZIP. Gunakan Package ZIP jika desain memiliki file IDML, PDF preview, INDD, folder Links, dan Document fonts.'])
          @if($design->thumbnail_url)
            <div class="mb-3">
              <p class="text-xs font-medium text-slate-600 mb-2">Thumbnail saat ini</p>
              <img src="{{ $design->thumbnail_url }}" alt="Thumbnail lama" class="design-thumbnail" onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');">
              <div class="design-thumbnail-fallback hidden text-slate-500 text-[11px] flex flex-col items-center justify-center"><span class="text-base leading-none">🖼️</span><span>No Image</span></div>
            </div>
          @endif
          <div class="grid md:grid-cols-3 gap-3">
            @include('designer.components.upload-dropzone',['name'=>'thumbnail','title'=>'Thumbnail Desain','description'=>'Gambar ini akan tampil di aplikasi customer saat memilih desain.','formats'=>'JPG, JPEG, PNG, WEBP','maxMb'=>4,'accept'=>'.jpg,.jpeg,.png,.webp','previewTarget'=>'thumbPreview'])
            @include('designer.components.upload-dropzone',['name'=>'idml_file','title'=>'File IDML (.idml)','description'=>'File .idml sebenarnya adalah ZIP internal InDesign dan akan dibaca otomatis oleh sistem. Tidak perlu rename ke .zip.','formats'=>'IDML/ZIP(IDML)','maxMb'=>50,'accept'=>'.idml,.zip'])
            @include('designer.components.upload-dropzone',['name'=>'design_package_zip','title'=>'Package ZIP Desain (.zip)','description'=>'Gunakan ini jika Anda upload satu paket berisi IDML, PDF, INDD, Links, dan Document fonts.','formats'=>'ZIP','maxMb'=>200,'accept'=>'.zip'])
          </div>
        @endcomponent

        @component('designer.components.form-section', ['title' => '4. Komisi / Harga'])
          @include('designer.components.alert', ['type' => 'warning', 'message' => 'Komisi akan dihitung ketika desain Anda digunakan pada order Photo Book yang sudah dibayar.'])
          <div class="grid md:grid-cols-3 gap-4 mt-3">
            <div><label class="block text-sm font-medium mb-1">Harga desain</label><input type="number" min="0" step="0.01" class="w-full rounded-xl border-slate-200" name="price" placeholder="Contoh: 250000" value="{{ old('price',$design->price) }}"></div>
            <div><label class="block text-sm font-medium mb-1">Tipe komisi</label><select id="commissionType" name="commission_type" class="w-full rounded-xl border-slate-200"><option value="">Pilih tipe komisi</option><option value="fixed" @selected(old('commission_type',$design->commission_type)==='fixed')>Fixed</option><option value="percentage" @selected(old('commission_type',$design->commission_type)==='percentage')>Percentage</option></select></div>
            <div><label id="commissionLabel" class="block text-sm font-medium mb-1">Nilai komisi</label><input type="number" min="0" step="0.01" class="w-full rounded-xl border-slate-200" name="commission_value" placeholder="Masukkan nilai" value="{{ old('commission_value',$design->commission_value) }}"></div>
          </div>
        @endcomponent

        <div id="fileAlert" class="hidden"></div>
        <div class="sticky bottom-3 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 shadow-sm p-3 flex flex-wrap gap-2 justify-end">
          <a href="{{ route('desainer.designs.index') }}" class="rounded-xl border border-slate-300 text-slate-600 px-4 py-2">Batal</a>
          <button type="submit" class="rounded-xl bg-[#0F172A] text-white px-4 py-2">Simpan Draft</button>
          <button type="button" id="submitReviewBtn" class="rounded-xl bg-[#2563EB] text-white px-4 py-2 font-semibold">Simpan & Submit Review</button>
          <input type="hidden" name="submit_review" id="submitReviewInput" value="0">
        </div>
      </form>

      @include('designer.components.draft-summary')
    </div>
  </div>
</div>

<div id="confirmModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl">
    <h4 class="text-lg font-semibold">Kirim desain ini untuk direview admin?</h4>
    <p class="text-sm text-slate-600 mt-2">Desain tidak bisa langsung approved sebelum admin meninjau konten dan file Anda.</p>
    <div class="mt-4 flex justify-end gap-2">
      <button type="button" id="closeModal" class="px-3 py-2 rounded-xl border">Batal</button>
      <button type="button" id="confirmSubmit" class="px-3 py-2 rounded-xl bg-blue-600 text-white">Ya, Submit Review</button>
    </div>
  </div>
</div>

@if($isAdminViewer && in_array($design->status,['submitted','review'],true))
<div id="approveAdminModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 items-center justify-center p-4"><div class="bg-white rounded-2xl max-w-md w-full p-5"><h4 class="text-lg font-semibold">Approve Desain?</h4><p class="text-sm text-slate-600 mt-2">Desain yang disetujui akan aktif dan muncul di aplikasi customer PhotoBook.</p><div class="mt-4 flex justify-end gap-2"><button type="button" class="px-3 py-2 rounded-xl border close-admin">Batal</button><form method="POST" action="{{ route('desainer.designs.approve',$design->id) }}">@csrf<button class="px-3 py-2 rounded-xl bg-emerald-600 text-white">Approve Desain</button></form></div></div></div>
<div id="rejectAdminModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 items-center justify-center p-4"><div class="bg-white rounded-2xl max-w-md w-full p-5"><h4 class="text-lg font-semibold">Tolak Desain?</h4><p class="text-sm text-slate-600 mt-2">Berikan alasan penolakan agar contributor bisa memperbaiki desain.</p><form method="POST" action="{{ route('desainer.designs.reject',$design->id) }}">@csrf<textarea name="rejection_reason" class="w-full rounded-xl border-slate-300 mt-3" required minlength="5"></textarea>@error('rejection_reason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror<div class="mt-4 flex justify-end gap-2"><button type="button" class="px-3 py-2 rounded-xl border close-admin">Batal</button><button class="px-3 py-2 rounded-xl bg-red-600 text-white">Tolak Desain</button></div></form></div></div>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
  const openApprove=document.getElementById('openApprove'); const openReject=document.getElementById('openReject'); if(openApprove){openApprove.onclick=()=>{const m=document.getElementById('approveAdminModal');m.classList.remove('hidden');m.classList.add('flex');};} if(openReject){openReject.onclick=()=>{const m=document.getElementById('rejectAdminModal');m.classList.remove('hidden');m.classList.add('flex');};} document.querySelectorAll('.close-admin').forEach(b=>b.onclick=()=>{const m=b.closest('.fixed');m.classList.add('hidden');m.classList.remove('flex');});
  const form = document.getElementById('designForm');
  const summaryFields = ['title','category','theme','size','total_pages'];
  const checks = [
    ['Informasi desain lengkap', () => form.title.value && form.category.value && form.theme.value],
    ['Spesifikasi album lengkap', () => form.size.value],
    ['Thumbnail sudah dipilih', () => form.thumbnail.files.length > 0 || {{ $design->thumbnail_url ? 'true' : 'false' }}],
    ['IDML atau Package ZIP tersedia', () => form.idml_file.files.length > 0 || form.design_package_zip.files.length > 0 || {{ (!empty($design->idml_file) || !empty($design->package_idml_file)) ? 'true' : 'false' }}],
    ['Komisi/harga sudah diisi', () => form.price.value && form.commission_type.value && form.commission_value.value],
  ];
  function updateSummary(){
    summaryFields.forEach(k=>{ const el=form.querySelector(`[name="${k}"]`); const target=document.querySelector(`[data-summary="${k}"]`); if(el&&target) target.textContent=el.value||'-'; });
    const ul=document.getElementById('completionList'); ul.innerHTML='';
    checks.forEach(([label,fn])=>{ const ok=!!fn(); ul.innerHTML += `<li class="${ok?'text-emerald-600':'text-slate-400'}">${ok?'✔':'○'} ${label}</li>`; });
  }
  form.querySelectorAll('input,textarea,select').forEach(el=>el.addEventListener('input', updateSummary)); updateSummary();

  document.querySelectorAll('[data-upload-input]').forEach(input=>input.addEventListener('change',()=>{
    const card=input.closest('[data-upload-card]'); const nameEl=card.querySelector('[data-file-name]'); const okEl=card.querySelector('[data-file-success]'); const errEl=card.querySelector('[data-file-error]');
    okEl.classList.add('hidden'); errEl.classList.add('hidden');
    if(!input.files.length) return;
    const file=input.files[0], maxBytes=(+input.dataset.maxMb)*1024*1024;
    if(file.size>maxBytes){ errEl.textContent=`Ukuran file melebihi ${input.dataset.maxMb}MB`; errEl.classList.remove('hidden'); input.value=''; nameEl.textContent='Belum ada file dipilih.'; return; }
    nameEl.textContent=file.name; okEl.classList.remove('hidden');
    if(input.dataset.previewTarget && file.type.startsWith('image/')){ const img=document.getElementById(input.dataset.previewTarget); img.src=URL.createObjectURL(file); img.classList.remove('hidden'); }
    updateSummary();
  }));


  const packageZipInput = form.querySelector('input[name="design_package_zip"]');
  const packageZipStatus = document.getElementById('packageZipStatus');
  if (packageZipInput && packageZipStatus) {
    packageZipInput.addEventListener('change', () => {
      if (packageZipInput.files.length > 0) {
        const name = packageZipInput.files[0].name;
        packageZipStatus.innerHTML = `<strong>Package ZIP baru dipilih:</strong> ${name}<br><span class="text-slate-600">File dipilih. Akan diproses setelah Simpan/Submit.</span>`;
      }
    });
  }

  const modal=document.getElementById('confirmModal');
  document.getElementById('submitReviewBtn').onclick=()=>{ modal.classList.remove('hidden'); modal.classList.add('flex'); };
  document.getElementById('closeModal').onclick=()=>{ modal.classList.add('hidden'); modal.classList.remove('flex'); };
  document.getElementById('confirmSubmit').onclick=()=>{
    const hasThumbnail = form.thumbnail.files.length || {{ $design->thumbnail_url ? 'true' : 'false' }};
    const hasIdmlOrPackage = form.idml_file.files.length || form.design_package_zip.files.length || {{ (!empty($design->idml_file) || !empty($design->package_idml_file)) ? 'true' : 'false' }};
    if(!hasThumbnail){
      document.getElementById('fileAlert').innerHTML = `@include('designer.components.alert', ['type'=>'danger','message'=>'Thumbnail belum dipilih.'])`;
      document.getElementById('fileAlert').classList.remove('hidden'); modal.classList.add('hidden'); modal.classList.remove('flex'); return;
    }
    if(!hasIdmlOrPackage){
      document.getElementById('fileAlert').innerHTML = `@include('designer.components.alert', ['type'=>'danger','message'=>'Upload file IDML atau Package ZIP desain.'])`;
      document.getElementById('fileAlert').classList.remove('hidden'); modal.classList.add('hidden'); modal.classList.remove('flex'); return;
    }
    if(!(form.title.value && form.category.value && form.theme.value && form.size.value)){
      document.getElementById('fileAlert').innerHTML = `@include('designer.components.alert', ['type'=>'danger','message'=>'Lengkapi informasi desain wajib sebelum submit review.'])`;
      document.getElementById('fileAlert').classList.remove('hidden'); modal.classList.add('hidden'); modal.classList.remove('flex'); return;
    }
    document.getElementById('submitReviewInput').value='1'; form.submit();
  };

  const schemaCard = document.getElementById('schemaProgressCard');
  if (schemaCard) {
    const mapStatus = {
      pending: ['Menunggu diproses', 'bg-slate-100 text-slate-700'],
      processing: ['Sedang diproses', 'bg-blue-100 text-blue-700'],
      ready: ['Siap digunakan', 'bg-emerald-100 text-emerald-700'],
      failed: ['Gagal diproses', 'bg-red-100 text-red-700'],
    };
    const statusText = document.getElementById('schemaStatusText');
    const statusBadge = document.getElementById('schemaStatusBadge');
    const progressText = document.getElementById('schemaProgressText');
    const stepText = document.getElementById('schemaStepText');
    const bar = document.getElementById('schemaProgressBar');
    const errorText = document.getElementById('schemaErrorText');
    const rebuildForm = document.getElementById('rebuildTemplateForm');
    const render = (progress, step, status, error = null) => {
      const label = mapStatus[status] || [status, 'bg-slate-100 text-slate-700'];
      statusText.textContent = label[0]; statusBadge.textContent = label[0]; statusBadge.className = `inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${label[1]}`;
      progressText.textContent = `${progress}%`; stepText.textContent = step || '-'; bar.style.width = `${Math.max(0, Math.min(100, progress || 0))}%`;
      if (status === 'failed' && errorText) { errorText.classList.remove('hidden'); errorText.innerHTML = `<strong>Detail Error:</strong> ${error || '-'}`; }
      if (status !== 'failed' && errorText) { errorText.classList.add('hidden'); }
      if (rebuildForm) rebuildForm.classList.toggle('hidden', !['failed','pending'].includes(status));
    };

    render({{ $schemaProgress }}, @json($design->schema_build_step ?: 'Menunggu diproses'), @json($design->schema_status ?? 'pending'), @json($design->schema_error));
    const statusUrl = schemaCard.dataset.buildStatusUrl;
    let poll = null;
    const startPolling = () => {
      if (poll) return;
      poll = setInterval(async () => {
        const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d = json.data || {};
        render(d.schema_build_progress || 0, d.schema_build_step, d.schema_status, d.schema_error);
        if (['ready','failed'].includes(d.schema_status)) { clearInterval(poll); poll = null; }
      }, 2000);
    };
    if ((schemaCard.dataset.schemaStatus || 'pending') === 'processing') startPolling();

    if (window.Echo) {
      const designId = schemaCard.dataset.designId;
      window.Echo.channel(`photobook.design.${designId}`).listen('.photobook.design.build.progress', (e) => {
        render(e.progress || 0, e.step, e.schema_status, e.meta?.error || null);
      });
    }
  }

  const commissionType=document.getElementById('commissionType'), commissionLabel=document.getElementById('commissionLabel');
  function updateCommissionLabel(){ commissionLabel.textContent = commissionType.value==='percentage' ? 'Nilai komisi (%)' : 'Nilai komisi (Rp)'; }
  commissionType.addEventListener('change', updateCommissionLabel); updateCommissionLabel();
});
</script>
@endsection
