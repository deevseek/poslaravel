<x-app-layout title="Riwayat Update">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Riwayat Update Aplikasi</h1>
        <p class="text-gray-600">Daftar pembaruan aplikasi terbaru yang sudah dipublikasikan dari modul App Updates.</p>
    </div>

    <div class="space-y-4">
        @forelse ($updates as $update)
            <article class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-blue-600">Versi {{ $update->version }}</p>
                        <h2 class="mt-1 text-lg font-semibold text-gray-900">{{ $update->title }}</h2>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        {{ $update->released_at?->format('d M Y') ?? 'Tanggal belum diatur' }}
                    </span>
                </div>

                <div class="prose prose-sm mt-4 max-w-none text-gray-700">
                    {!! nl2br(e($update->description)) !!}
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500">
                Belum ada riwayat update yang dipublikasikan.
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $updates->links() }}
    </div>
</x-app-layout>
