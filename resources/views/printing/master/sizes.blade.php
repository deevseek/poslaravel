<x-app-layout title="Master Ukuran">
    <h1 class="mb-4 text-2xl font-semibold">Master Ukuran Percetakan</h1>
    <div class="rounded-xl border bg-white p-4 mb-4">
        <form action="{{ route('printing.sizes.store') }}" method="POST" class="grid grid-cols-5 gap-2">@csrf
            <input name="name" placeholder="Nama ukuran" class="rounded border-gray-300 text-sm" required>
            <input name="width" type="number" step="0.01" placeholder="Lebar" class="rounded border-gray-300 text-sm">
            <input name="height" type="number" step="0.01" placeholder="Tinggi" class="rounded border-gray-300 text-sm">
            <input name="unit" placeholder="Unit" value="cm" class="rounded border-gray-300 text-sm">
            <button class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Simpan</button>
        </form>
    </div>
    <div class="rounded-xl border bg-white p-4 space-y-2">
        @foreach($sizes as $size)
            <div class="flex items-center justify-between border rounded p-2 text-sm">
                <span>{{ $size->name }} ({{ $size->width }}x{{ $size->height }} {{ $size->unit }})</span>
                <div class="flex items-center gap-3">
                    <form action="{{ route('printing.sizes.update', $size) }}" method="POST" class="flex gap-1">@csrf @method('PUT')<input type="hidden" name="name" value="{{ $size->name }}"><input type="hidden" name="width" value="{{ $size->width }}"><input type="hidden" name="height" value="{{ $size->height }}"><input type="hidden" name="unit" value="{{ $size->unit }}"><button class="text-blue-600">Update</button></form>
                    <form action="{{ route('printing.sizes.destroy', $size) }}" method="POST">@csrf @method('DELETE')<button class="text-red-600">Hapus</button></form>
                </div>
            </div>
        @endforeach
        <div>{{ $sizes->links() }}</div>
    </div>
</x-app-layout>
