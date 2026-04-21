<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Modul Percetakan</h2>
                <p class="text-sm text-gray-500">Pusat cetak terintegrasi untuk POS, servis, stok, HRD, payroll, customer, dan supplier.</p>
            </div>
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Paket Add-on</span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-blue-100 bg-blue-50 px-5 py-4 text-sm text-blue-900">
                Semua aksi cetak lintas modul dikumpulkan di satu halaman. Modul ini aktif jika tenant berlangganan fitur <strong>printing</strong>.
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">POS</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @forelse($posTransactions as $transaction)
                            <li class="flex items-center justify-between gap-3 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $transaction->invoice_number ?? ('TRX-'.$transaction->id) }}</span>
                                <a href="{{ route('pos.receipt', $transaction) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak Struk</a>
                            </li>
                        @empty
                            <li class="text-gray-500">Belum ada data POS.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Servis</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @forelse($serviceOrders as $service)
                            <li class="flex items-center justify-between gap-3 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $service->service_number }}</span>
                                <div class="flex gap-2">
                                    <a href="{{ route('services.receipt', $service) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Nota</a>
                                    <a href="{{ route('services.invoice', $service) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Invoice</a>
                                </div>
                            </li>
                        @empty
                            <li class="text-gray-500">Belum ada data servis.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Pergerakan Stok</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @forelse($stockOpnames as $opname)
                            <li class="flex items-center justify-between gap-3 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $opname->document_number ?? ('OPN-'.$opname->id) }}</span>
                                <a href="{{ route('stock-movements.opname.print', $opname) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak Opname</a>
                            </li>
                        @empty
                            <li class="text-gray-500">Belum ada data stock opname.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">HRD & Payroll</h3>
                    <div class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2 border-b pb-2">
                            <span class="font-medium text-gray-700">Laporan Absensi</span>
                            <a href="{{ route('attendances.print.report', ['start_date' => $latestAttendanceDate, 'end_date' => $latestAttendanceDate]) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak Absensi</a>
                        </div>
                        @forelse($payrolls as $payroll)
                            <div class="flex items-center justify-between gap-2 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $payroll->employee?->name ?? ('Payroll #'.$payroll->id) }}</span>
                                <a href="{{ route('payrolls.slip', $payroll) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak Slip</a>
                            </div>
                        @empty
                            <div class="text-gray-500">Belum ada data payroll.</div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Customer</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @forelse($customers as $customer)
                            <li class="flex items-center justify-between gap-3 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $customer->name }}</span>
                                <a href="{{ route('customers.print', $customer) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak</a>
                            </li>
                        @empty
                            <li class="text-gray-500">Belum ada data customer.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Supplier</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @forelse($suppliers as $supplier)
                            <li class="flex items-center justify-between gap-3 border-b pb-2">
                                <span class="font-medium text-gray-700">{{ $supplier->name }}</span>
                                <a href="{{ route('suppliers.print', $supplier) }}" class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50" target="_blank">Cetak</a>
                            </li>
                        @empty
                            <li class="text-gray-500">Belum ada data supplier.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
