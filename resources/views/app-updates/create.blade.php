<x-app-layout title="Tambah Update Aplikasi">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-semibold text-gray-900">Tambah Update Aplikasi</h1>
        <p class="mt-1 text-sm text-gray-600">Data yang berstatus tampil akan muncul di landing page.</p>

        <form action="{{ route('app-updates.store') }}" method="POST" class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            @include('app-updates._form')
        </form>
    </div>
</x-app-layout>
