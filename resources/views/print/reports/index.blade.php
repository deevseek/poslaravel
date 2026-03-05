<x-app-layout title="Laporan Print Production">
    <h1 class="mb-4 text-2xl font-semibold">Reporting Percetakan</h1>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
        <div class="rounded bg-white p-4 shadow">Laporan Produksi: {{ $productionCount }}</div>
        <div class="rounded bg-white p-4 shadow">Penggunaan Bahan: {{ $materialUsage }}</div>
        <div class="rounded bg-white p-4 shadow">Penggunaan Tinta: {{ $inkUsage }}</div>
        <div class="rounded bg-white p-4 shadow">Profit: Rp {{ number_format($profit,0,',','.') }}</div>
        <div class="rounded bg-white p-4 shadow">Omset: Rp {{ number_format($turnover,0,',','.') }}</div>
    </div>
</x-app-layout>
