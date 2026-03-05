<x-app-layout title="Dashboard Percetakan">
    <h1 class="mb-4 text-2xl font-semibold">Dashboard Percetakan</h1>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
        <div class="rounded-lg bg-white p-4 shadow">Pesanan Hari Ini: <strong>{{ $orderToday }}</strong></div>
        <div class="rounded-lg bg-white p-4 shadow">Pesanan Diproses: <strong>{{ $orderProcess }}</strong></div>
        <div class="rounded-lg bg-white p-4 shadow">Pesanan Selesai: <strong>{{ $orderDone }}</strong></div>
        <div class="rounded-lg bg-white p-4 shadow md:col-span-2">Estimasi Laba: <strong>Rp {{ number_format($estimatedProfit, 0, ',', '.') }}</strong></div>
    </div>

    <div class="mt-6 rounded-lg bg-white p-4 shadow">
        <h2 class="mb-2 text-lg font-semibold">Material Hampir Habis</h2>
        <ul class="list-disc pl-5 text-sm">
            @forelse($lowMaterials as $material)
                <li>{{ $material->name }} - {{ $material->stock_qty }} {{ $material->unit }}</li>
            @empty
                <li>Tidak ada material kritis.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
