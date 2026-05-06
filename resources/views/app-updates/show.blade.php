<x-app-layout title="Detail Update Aplikasi">
    <div class="mx-auto max-w-3xl rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-gray-900">{{ $appUpdate->title }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $appUpdate->is_published ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                {{ $appUpdate->is_published ? 'Tampil di Landing Page' : 'Draft' }}
            </span>
        </div>

        <div class="space-y-2 text-sm text-gray-700">
            <p><span class="font-semibold">Versi:</span> {{ $appUpdate->version }}</p>
            <p><span class="font-semibold">Tanggal Rilis:</span> {{ $appUpdate->released_at?->format('d M Y') ?? '-' }}</p>
        </div>

        <div class="prose prose-sm mt-6 max-w-none rounded-lg bg-gray-50 p-4 text-gray-800">
            {!! $appUpdate->description !!}
        </div>

        <div class="mt-6 flex items-center gap-3">
            <a href="{{ route('app-updates.edit', $appUpdate) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700">Edit</a>
            <a href="{{ route('app-updates.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali</a>
        </div>
    </div>
</x-app-layout>
