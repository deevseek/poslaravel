<x-app-layout title="Kasbon">
    <div class="mb-6 flex items-center justify-between">
        <div><h1 class="text-2xl font-semibold text-gray-900">Kasbon</h1><p class="text-gray-600">Kelola pinjaman/kasbon karyawan.</p></div>
        <div class="flex gap-2">
            @permission('kasbon.report')<a href="{{ route('kasbon.report') }}" class="rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">Laporan Kasbon</a>@endpermission
            @permission('kasbon.create')<a href="{{ route('kasbon.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Tambah Kasbon</a>@endpermission
        </div>
    </div>
    @if (session('success'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    <form method="GET" class="mb-4 grid gap-3 rounded-lg border border-gray-200 bg-white p-4 md:grid-cols-4">
        <select name="employee_id" class="rounded-lg border border-gray-300 px-3 py-2 text-sm"><option value="">Semua karyawan</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>@endforeach</select>
        <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm"><option value="">Semua status</option>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Nomor</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tanggal</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Karyawan</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Jumlah</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Sisa</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tipe</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($kasbons as $kasbon)
                    <tr><td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $kasbon->kasbon_number }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ $kasbon->request_date->format('d M Y') }}</td><td class="px-4 py-3 text-sm text-gray-700">{{ $kasbon->employee?->name ?? '-' }}</td><td class="px-4 py-3 text-right text-sm text-gray-700">Rp {{ number_format($kasbon->amount,0,',','.') }}</td><td class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Rp {{ number_format($kasbon->remaining_amount,0,',','.') }}</td><td class="px-4 py-3 text-sm"><span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ $statuses[$kasbon->status] ?? $kasbon->status }}</span></td><td class="px-4 py-3 text-sm text-gray-600">{{ $kasbon->installment_type === 'payroll_deduction' ? 'Potong Payroll' : 'Manual' }}</td><td class="px-4 py-3 text-right text-sm"><a href="{{ route('kasbon.show', $kasbon) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50">Detail</a></td></tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data kasbon.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $kasbons->links() }}</div>
</x-app-layout>
