<x-app-layout title="Tambah Pricelist" header="Tambah Pricelist">
    <div class="mx-auto max-w-3xl space-y-5">
        <p class="text-sm text-slate-500">Lengkapi data berikut untuk menambahkan pricelist baru.</p>

        <form method="POST" action="{{ route('contributor.pricelists.store') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            @include('contributor.pricelists._form')
        </form>

        <a href="{{ route('contributor.pricelists.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            ← Kembali
        </a>
    </div>
</x-app-layout>
