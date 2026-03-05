<x-app-layout title="Laporan Percetakan">
    <h1 class="mb-4 text-2xl font-semibold">Laporan Percetakan</h1>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
        <div class="rounded bg-white p-4 shadow">Total Produksi: {{ $productionCount }}</div>
        <div class="rounded bg-white p-4 shadow">Total Penggunaan Bahan: {{ $materialUsage }}</div>
        <div class="rounded bg-white p-4 shadow">Total Penggunaan Tinta: {{ $inkUsage }}</div>
        <div class="rounded bg-white p-4 shadow">Laba: Rp {{ number_format($profit,0,',','.') }}</div>
        <div class="rounded bg-white p-4 shadow">Omzet: Rp {{ number_format($turnover,0,',','.') }}</div>
    </div>
</x-app-layout>
