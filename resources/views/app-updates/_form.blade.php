@csrf

<div>
    <x-input-label for="version" value="Versi" />
    <x-text-input id="version" name="version" type="text" class="mt-1 block w-full" :value="old('version', $appUpdate->version ?? '')" required />
    <x-input-error :messages="$errors->get('version')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="title" value="Judul Update" />
    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $appUpdate->title ?? '')" required />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="released_at" value="Tanggal Rilis" />
    <x-text-input id="released_at" name="released_at" type="date" class="mt-1 block w-full" :value="old('released_at', isset($appUpdate) && $appUpdate->released_at ? $appUpdate->released_at->format('Y-m-d') : '')" />
    <x-input-error :messages="$errors->get('released_at')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" value="Deskripsi Update" />
    <div id="description-editor" contenteditable="true" class="mt-1 block min-h-[180px] w-full rounded-md border border-gray-300 p-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{!! old('description', $appUpdate->description ?? '') !!}</div>
    <textarea id="description" name="description" rows="6" class="hidden" required>{{ old('description', $appUpdate->description ?? '') }}</textarea>
    <p class="mt-2 text-xs text-gray-500">Tip: Anda bisa paste screenshot langsung dengan <kbd>Ctrl</kbd>+<kbd>V</kbd>.</p>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<label class="mt-4 inline-flex items-center gap-2">
    <input type="checkbox" name="is_published" value="1" class="rounded border-gray-300" @checked(old('is_published', $appUpdate->is_published ?? true))>
    <span class="text-sm text-gray-700">Tampilkan di landing page</span>
</label>

<div class="mt-6 flex items-center gap-3">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('app-updates.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editor = document.getElementById('description-editor');
        const textarea = document.getElementById('description');

        const syncEditorToTextarea = () => {
            textarea.value = editor.innerHTML.trim();
        };

        editor.addEventListener('input', syncEditorToTextarea);
        editor.addEventListener('paste', function (event) {
            const clipboardItems = event.clipboardData?.items || [];

            for (const item of clipboardItems) {
                if (item.type.startsWith('image/')) {
                    event.preventDefault();
                    const file = item.getAsFile();
                    if (!file) {
                        continue;
                    }

                    const reader = new FileReader();
                    reader.onload = function (loadEvent) {
                        const image = document.createElement('img');
                        image.src = loadEvent.target?.result;
                        image.alt = 'Screenshot';
                        image.className = 'my-2 max-w-full rounded border border-gray-200';

                        const selection = window.getSelection();
                        if (selection && selection.rangeCount > 0) {
                            const range = selection.getRangeAt(0);
                            range.insertNode(image);
                            range.setStartAfter(image);
                            range.setEndAfter(image);
                            selection.removeAllRanges();
                            selection.addRange(range);
                        } else {
                            editor.appendChild(image);
                        }

                        syncEditorToTextarea();
                    };
                    reader.readAsDataURL(file);
                    return;
                }
            }
        });

        editor.closest('form')?.addEventListener('submit', syncEditorToTextarea);
        syncEditorToTextarea();
    });
</script>
