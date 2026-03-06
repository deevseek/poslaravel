<x-app-layout title="Pengaturan Harga Percetakan">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Pengaturan Harga Percetakan</h1>
            <p class="text-sm text-slate-500">Aturan harga ini dipakai di kalkulasi order percetakan saat harga jual tidak diisi manual.</p>
        </div>

        <form action="{{ route('print.settings.update') }}" method="POST" class="grid grid-cols-1 gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-2">
            @csrf

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Markup Harga (%)</label>
                <input type="number" name="markup_percent" min="0" step="0.01" value="{{ old('markup_percent', $settings['markup_percent']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
                <p class="mt-1 text-xs text-slate-500">Harga jual minimal berdasarkan persentase dari biaya produksi.</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Minimum Profit (Rp)</label>
                <input type="number" name="minimum_profit" min="0" step="0.01" value="{{ old('minimum_profit', $settings['minimum_profit']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
                <p class="mt-1 text-xs text-slate-500">Harga jual juga dijaga agar keuntungan minimal tercapai.</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Biaya Operator Default (Rp)</label>
                <input type="number" name="default_operator_cost" min="0" step="0.01" value="{{ old('default_operator_cost', $settings['default_operator_cost']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Biaya Finishing Eyelet (Rp)</label>
                <input type="number" name="finishing_eyelet_cost" min="0" step="0.01" value="{{ old('finishing_eyelet_cost', $settings['finishing_eyelet_cost']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Biaya Finishing Lamination (Rp)</label>
                <input type="number" name="finishing_lamination_cost" min="0" step="0.01" value="{{ old('finishing_lamination_cost', $settings['finishing_lamination_cost']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Biaya Finishing Cutting (Rp)</label>
                <input type="number" name="finishing_cutting_cost" min="0" step="0.01" value="{{ old('finishing_cutting_cost', $settings['finishing_cutting_cost']) }}" class="w-full rounded-lg border-slate-300 text-sm" required>
            </div>

            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</x-app-layout>
