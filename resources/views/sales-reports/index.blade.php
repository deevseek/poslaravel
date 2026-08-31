<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-bold text-slate-900 dark:text-white">Laporan Penjualan Sales</h2></x-slot>

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <form method="GET" class="grid gap-4 md:grid-cols-4 md:items-end">
                <div><label class="app-label" for="date_from">Dari Tanggal</label><input class="app-input mt-1" type="date" id="date_from" name="date_from" value="{{ $dateFrom }}"></div>
                <div><label class="app-label" for="date_to">Sampai Tanggal</label><input class="app-input mt-1" type="date" id="date_to" name="date_to" value="{{ $dateTo }}"></div>
                <div><label class="app-label" for="sales_user_id">Sales</label><select class="app-select mt-1" id="sales_user_id" name="sales_user_id"><option value="">Semua sales</option>@foreach($salesUsers as $sales)<option value="{{ $sales->id }}" @selected(request('sales_user_id') == $sales->id)>{{ $sales->employee?->name ?: $sales->name }}</option>@endforeach</select></div>
                <button class="app-btn-primary" type="submit"><i class="fas fa-filter"></i> Tampilkan</button>
            </form>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl bg-blue-600 p-5 text-white"><div class="text-sm font-semibold opacity-80">Total Sales</div><div class="mt-1 text-3xl font-extrabold">{{ $summary->count() }}</div></div>
            <div class="rounded-2xl bg-emerald-600 p-5 text-white"><div class="text-sm font-semibold opacity-80">Jumlah Transaksi</div><div class="mt-1 text-3xl font-extrabold">{{ number_format($summary->sum('transaction_count'), 0, ',', '.') }}</div></div>
            <div class="rounded-2xl bg-indigo-600 p-5 text-white"><div class="text-sm font-semibold opacity-80">Total Penjualan</div><div class="mt-1 text-3xl font-extrabold">Rp {{ number_format($summary->sum('total'), 0, ',', '.') }}</div></div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-5 dark:border-slate-700"><h3 class="font-extrabold text-slate-900 dark:text-white">Ringkasan per Sales</h3></div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-5 py-3 text-left">Sales</th><th class="px-5 py-3 text-right">Transaksi</th><th class="px-5 py-3 text-right">Subtotal</th><th class="px-5 py-3 text-right">Diskon</th><th class="px-5 py-3 text-right">Total</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($summary as $row)<tr><td class="px-5 py-3 font-bold">{{ $row->sales_name }}</td><td class="px-5 py-3 text-right">{{ $row->transaction_count }}</td><td class="px-5 py-3 text-right">Rp {{ number_format($row->subtotal, 0, ',', '.') }}</td><td class="px-5 py-3 text-right">Rp {{ number_format($row->discount, 0, ',', '.') }}</td><td class="px-5 py-3 text-right font-bold">Rp {{ number_format($row->total, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada transaksi dengan sales pada periode ini.</td></tr>@endforelse</tbody></table></div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-5 dark:border-slate-700"><h3 class="font-extrabold text-slate-900 dark:text-white">Detail Transaksi</h3></div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-5 py-3 text-left">Tanggal</th><th class="px-5 py-3 text-left">Invoice</th><th class="px-5 py-3 text-left">Sales</th><th class="px-5 py-3 text-left">Customer</th><th class="px-5 py-3 text-right">Total</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($transactions as $transaction)<tr><td class="px-5 py-3">{{ $transaction->created_at->format('d/m/Y H:i') }}</td><td class="px-5 py-3"><a class="font-bold text-blue-600 hover:underline" href="{{ route('pos.receipt', $transaction) }}">{{ $transaction->invoice_number }}</a></td><td class="px-5 py-3">{{ $transaction->salesUser?->employee?->name ?: $transaction->salesUser?->name }}</td><td class="px-5 py-3">{{ $transaction->customer?->name ?: 'Tanpa customer' }}</td><td class="px-5 py-3 text-right font-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada detail transaksi.</td></tr>@endforelse</tbody></table></div><div class="p-5">{{ $transactions->links() }}</div>
        </div>
    </div>
</x-app-layout>
