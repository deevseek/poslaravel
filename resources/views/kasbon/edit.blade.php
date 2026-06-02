<x-app-layout title="Edit Kasbon">
    <div class="mb-6 flex items-center justify-between">
        <div><h1 class="text-2xl font-semibold text-gray-900">Edit Kasbon</h1><p class="text-gray-600">Perbarui pengajuan kasbon yang belum cair.</p></div>
        <a href="{{ route('kasbon.show', $kasbon) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali</a>
    </div>
    <form action="{{ route('kasbon.update', $kasbon) }}" method="POST" class="space-y-6">
        @csrf @method('PUT')
        @include('kasbon._form')
        <div class="flex justify-end gap-3"><a href="{{ route('kasbon.show', $kasbon) }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a><button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Perubahan</button></div>
    </form>
</x-app-layout>
