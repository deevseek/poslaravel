<x-app-layout title="Tambah Kasbon">
    <div class="mb-6 flex items-center justify-between">
        <div><h1 class="text-2xl font-semibold text-gray-900">Tambah Kasbon</h1><p class="text-gray-600">Ajukan kasbon karyawan baru.</p></div>
        <a href="{{ route('kasbon.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali</a>
    </div>
    <form action="{{ route('kasbon.store') }}" method="POST" class="space-y-6">
        @csrf
        @include('kasbon._form')
        <div class="flex justify-end gap-3"><a href="{{ route('kasbon.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</a><button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Kasbon</button></div>
    </form>
</x-app-layout>
