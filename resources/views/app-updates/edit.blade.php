<x-app-layout title="Edit Update Aplikasi">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-semibold text-gray-900">Edit Update Aplikasi</h1>
        <p class="mt-1 text-sm text-gray-600">Perbarui detail update aplikasi.</p>

        <form action="{{ route('app-updates.update', $appUpdate) }}" method="POST" class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            @method('PUT')
            @include('app-updates._form')
        </form>
    </div>
</x-app-layout>
