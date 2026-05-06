<x-app-layout title="Edit Pricelist" header="Edit Pricelist">
    <div class="mx-auto max-w-3xl space-y-5">
        <p class="text-sm text-slate-500">Perbarui informasi pricelist yang dibutuhkan.</p>

        <form method="POST" action="{{ route('contributor.pricelists.update', $pricelist) }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            @method('PUT')
            @include('contributor.pricelists._form')
        </form>

        <a href="{{ route('contributor.pricelists.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            ← Kembali
        </a>
    </div>
</x-app-layout>
