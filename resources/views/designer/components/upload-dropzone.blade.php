@php($id = $id ?? $name)
<label class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 block cursor-pointer hover:border-blue-400 transition" data-upload-card>
  <input id="{{ $id }}" type="file" name="{{ $name }}" class="hidden" accept="{{ $accept }}" data-max-mb="{{ $maxMb }}" data-upload-input data-preview-target="{{ $previewTarget ?? '' }}" />
  <div class="flex items-start gap-3">
    <div class="h-10 w-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">⬆</div>
    <div class="flex-1">
      <p class="font-semibold text-slate-800">{{ $title }} <span class="text-red-500">*</span></p>
      <p class="text-xs text-slate-500">{{ $description }}</p>
      <p class="text-xs text-slate-500 mt-1">Format: {{ $formats }} · Maks {{ $maxMb }}MB</p>
      <span class="inline-flex mt-3 rounded-lg bg-white border border-slate-300 px-3 py-1.5 text-xs font-medium">Pilih File</span>
      <p class="text-xs mt-2 text-slate-500" data-file-name>Belum ada file dipilih.</p>
      <p class="text-xs mt-1 hidden text-emerald-600" data-file-success>File berhasil dipilih.</p>
      <p class="text-xs mt-1 hidden text-red-600" data-file-error></p>
    </div>
  </div>
</label>
