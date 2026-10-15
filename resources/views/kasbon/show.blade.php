<x-app-layout title="Detail Kasbon">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detail Kasbon</h1>
            <p class="text-gray-600">{{ $kasbon->kasbon_number }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @permission('kasbon.create')
                @if (! in_array($kasbon->status, ['paid', 'rejected', 'cancelled', 'disbursed', 'partially_paid'], true))
                    <a href="{{ route('kasbon.edit', $kasbon) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Edit</a>
                @endif
            @endpermission
            <a href="{{ route('kasbon.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700">Kembali</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 md:grid-cols-2">
                    <div><p class="text-sm text-gray-500">Karyawan</p><p class="font-semibold text-gray-900">{{ $kasbon->employee?->name ?? '-' }}</p></div>
                    <div><p class="text-sm text-gray-500">Status</p><p class="font-semibold text-gray-900">{{ ucfirst(str_replace('_', ' ', $kasbon->status)) }}</p></div>
                    <div><p class="text-sm text-gray-500">Jumlah</p><p class="font-semibold text-gray-900">Rp {{ number_format($kasbon->amount, 0, ',', '.') }}</p></div>
                    <div><p class="text-sm text-gray-500">Sisa</p><p class="font-semibold text-gray-900">Rp {{ number_format($kasbon->remaining_amount, 0, ',', '.') }}</p></div>
                    <div><p class="text-sm text-gray-500">Tanggal Pengajuan</p><p>{{ $kasbon->request_date->format('d M Y') }}</p></div>
                    <div><p class="text-sm text-gray-500">Pencairan</p><p>{{ $kasbon->disbursement_date?->format('d M Y') ?? '-' }}</p></div>
                </div>
                <div class="mt-4"><p class="text-sm text-gray-500">Keperluan</p><p class="text-gray-700">{{ $kasbon->reason ?? '-' }}</p></div>
                <div class="mt-4"><p class="text-sm text-gray-500">Catatan</p><p class="text-gray-700">{{ $kasbon->note ?? '-' }}</p></div>
                <div class="mt-4 grid gap-3 text-sm md:grid-cols-3">
                    <p>Approved: {{ $kasbon->approvedBy?->name ?? '-' }} {{ $kasbon->approved_date?->format('d M Y') }}</p>
                    <p>Rejected: {{ $kasbon->rejectedBy?->name ?? '-' }} {{ $kasbon->rejected_date?->format('d M Y') }}</p>
                    <p>Disbursed: {{ $kasbon->disbursedBy?->name ?? '-' }}</p>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="mb-3 text-lg font-semibold">Histori Pembayaran</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr>
                                <th class="py-2 text-left">Tanggal</th>
                                <th class="py-2 text-left">Metode</th>
                                <th class="py-2 text-right">Jumlah</th>
                                <th class="py-2 text-left">Payroll</th>
                                <th class="py-2 text-left">Finance</th>
                                <th class="py-2 text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($kasbon->payments as $payment)
                                <tr>
                                    <td class="py-2">{{ $payment->payment_date->format('d M Y') }}</td>
                                    <td class="py-2">{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                                    <td class="py-2 text-right">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="py-2">{{ $payment->payroll_id ? '#'.$payment->payroll_id : '-' }}</td>
                                    <td class="py-2">{{ $payment->finance_id ? '#'.$payment->finance_id : '-' }}</td>
                                    <td class="py-2">{{ $payment->note ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-gray-500">Belum ada pembayaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <h2 class="mb-3 font-semibold">Aksi</h2>
                <div class="space-y-2">
                    @permission('kasbon.approve')
                        @if (in_array($kasbon->status, ['draft', 'pending'], true))
                            <form method="POST" action="{{ route('kasbon.approve', $kasbon) }}">
                                @csrf
                                <button class="w-full rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('kasbon.reject', $kasbon) }}">
                                @csrf
                                <textarea name="note" rows="2" class="mb-2 w-full rounded-lg border px-3 py-2 text-sm" placeholder="Alasan penolakan"></textarea>
                                <button class="w-full rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white">Tolak</button>
                            </form>
                        @endif
                    @endpermission

                    @permission('kasbon.disburse')
                        @if ($kasbon->status === 'approved')
                            <form method="POST" action="{{ route('kasbon.disburse', $kasbon) }}">
                                @csrf
                                <input type="date" name="disbursement_date" value="{{ now()->toDateString() }}" class="mb-2 w-full rounded-lg border px-3 py-2 text-sm">
                                <button class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white">Cairkan</button>
                            </form>
                        @endif
                    @endpermission

                    @permission('kasbon.delete')
                        <form method="POST" action="{{ route('kasbon.destroy', $kasbon) }}" data-confirm="Hapus/batalkan kasbon ini?">
                            @csrf
                            @method('DELETE')
                            <button class="w-full rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700">Hapus/Batalkan</button>
                        </form>
                    @endpermission
                </div>
            </div>

            @permission('kasbon.pay')
                @if (in_array($kasbon->status, ['disbursed', 'partially_paid'], true))
                    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                        <h2 class="mb-3 font-semibold">Pembayaran Manual</h2>
                        <form method="POST" action="{{ route('kasbon.payments.store', $kasbon) }}" class="space-y-3">
                            @csrf
                            <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <input type="number" name="amount" min="1" max="{{ $kasbon->remaining_amount }}" step="0.01" placeholder="Nominal" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <select name="payment_method" class="w-full rounded-lg border px-3 py-2 text-sm">
                                <option value="manual_cash">Manual Cash</option>
                                <option value="manual_transfer">Manual Transfer</option>
                            </select>
                            <textarea name="note" rows="2" class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="Catatan"></textarea>
                            <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white">Catat Pembayaran</button>
                        </form>
                    </div>
                @endif
            @endpermission

            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <h2 class="mb-2 font-semibold">Finance Reference</h2>
                <p class="text-sm text-gray-600">Pencairan: {{ $disbursementFinance ? '#'.$disbursementFinance->id : '-' }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
