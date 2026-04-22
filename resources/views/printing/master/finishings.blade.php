<x-app-layout title="Master Finishing">
    <h1 class="mb-4 text-2xl font-semibold">Master Finishing Percetakan</h1>
    <div class="rounded-xl border bg-white p-4 mb-4">
        <form action="{{ route('printing.finishings.store') }}" method="POST" class="grid grid-cols-3 gap-2">@csrf
            <input name="name" placeholder="Nama finishing" class="rounded border-gray-300 text-sm" required>
            <input name="extra_price" type="number" min="0" step="0.01" placeholder="Harga tambahan" class="rounded border-gray-300 text-sm">
            <button class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Simpan</button>
        </form>
    </div>
    <div class="rounded-xl border bg-white p-4 space-y-2">
        @foreach($finishings as $finishing)
            <form action="{{ route('printing.finishings.update', $finishing) }}" method="POST" class="grid grid-cols-6 gap-2 border rounded p-2 text-sm">@csrf @method('PUT')
                <input name="name" value="{{ $finishing->name }}" class="col-span-3 rounded border-gray-300 text-sm">
                <input name="extra_price" value="{{ $finishing->extra_price }}" class="col-span-2 rounded border-gray-300 text-sm">
                <button class="col-span-1 text-blue-600">Update</button>
            </form>
            <form action="{{ route('printing.finishings.destroy', $finishing) }}" method="POST" class="-mt-2 text-right text-sm">@csrf @method('DELETE')<button class="text-red-600">Hapus</button></form>
        @endforeach
        <div>{{ $finishings->links() }}</div>
    </div>
</x-app-layout>
