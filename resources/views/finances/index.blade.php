<x-app-layout title="Keuangan">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Keuangan</h1>
                <p class="text-gray-600">Catat pemasukan, pengeluaran, serta kelola kas harian. Hutang/piutang dicatat otomatis dari transaksi.</p>
            </div>
            <form method="GET" action="{{ route('finances.index') }}" class="w-full rounded-xl border border-gray-200 bg-white p-4 shadow-sm xl:w-auto">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 xl:items-end">
                    <div>
                        <label for="month" class="text-sm font-medium text-gray-700">Periode</label>
                        <input type="month" id="month" name="month" value="{{ $month }}"
                            class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="year" class="text-sm font-medium text-gray-700">Tahunan</label>
                        <input type="number" id="year" name="year" min="2000" max="2100" value="{{ $year ?? '' }}" placeholder="YYYY"
                            class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="date" class="text-sm font-medium text-gray-700">Harian</label>
                        <input type="date" id="date" name="date" value="{{ $filterDate ?? '' }}"
                            class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label for="income_category" class="text-sm font-medium text-gray-700">Jenis Pemasukan</label>
                        <select id="income_category" name="income_category"
                            class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua pemasukan</option>
                            @foreach ($incomeCategories as $category)
                                <option value="{{ $category }}" @selected($incomeCategory === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="expense_category" class="text-sm font-medium text-gray-700">Jenis Pengeluaran</label>
                        <select id="expense_category" name="expense_category"
                            class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua pengeluaran</option>
                            @foreach ($expenseCategories as $category)
                                <option value="{{ $category }}" @selected($expenseCategory === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="submit"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Filter</button>
                        <a href="{{ route('finances.index', ['month' => now()->format('Y-m')]) }}"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
                    </div>
                    <div class="flex flex-wrap gap-2 xl:justify-end">
                    <a href="{{ route('finances.export', ['month' => $month, 'year' => $year, 'date' => $filterDate, 'income_category' => $incomeCategory, 'expense_category' => $expenseCategory]) }}"
                        class="rounded-lg border border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-50">📄 CSV</a>
                    <a href="{{ route('finances.export.xlsx', ['month' => $month, 'year' => $year, 'date' => $filterDate, 'income_category' => $incomeCategory, 'expense_category' => $expenseCategory]) }}"
                        class="rounded-lg border border-green-600 px-4 py-2 text-sm font-semibold text-green-600 hover:bg-green-50">📊 XLSX</a>
                    <a href="{{ route('finances.export.pdf', ['month' => $month, 'year' => $year, 'date' => $filterDate, 'income_category' => $incomeCategory, 'expense_category' => $expenseCategory]) }}"
                        class="rounded-lg border border-red-600 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">📋 PDF</a>
                    </div>
                </div>
            </form>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <div class="space-y-6">
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Saldo Kas Toko Saat Ini</h2>
                    <div class="mt-3 rounded-xl bg-gradient-to-r from-blue-600 to-blue-500 px-4 py-4 text-white md:bg-none md:p-0 md:text-gray-900">
                        <p class="text-2xl font-semibold md:text-2xl">Rp {{ number_format($cashAccountBalance, 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs text-blue-100 md:text-gray-500">Saldo kas global (carry-over antar hari).</p>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Kas Harian</h2>
                    @if ($activeSession)
                        <p class="mt-1 text-sm text-gray-600">Kas dibuka pada {{ $activeSession->opened_at->format('d M Y H:i') }}.</p>

                    @php
                        $sessionIncome = $activeSession->finances()->where('type', 'income')->sum('nominal');
                        $sessionExpense = $activeSession->finances()->where('type', 'expense')->sum('nominal');
                        $currentBalance = $activeSession->opening_balance + $sessionIncome - $sessionExpense;
                    @endphp

                    <dl class="mt-4 grid grid-cols-1 gap-2 text-sm text-gray-700 sm:grid-cols-2 md:grid-cols-1">
                        <div class="flex justify-between"><dt>Saldo awal</dt><dd class="font-semibold">Rp {{ number_format($activeSession->opening_balance, 0, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-green-700"><dt>Pemasukan</dt><dd class="font-semibold">+ Rp {{ number_format($sessionIncome, 0, ',', '.') }}</dd></div>
                        <div class="flex justify-between text-red-700"><dt>Pengeluaran</dt><dd class="font-semibold">- Rp {{ number_format($sessionExpense, 0, ',', '.') }}</dd></div>
                        <div class="flex justify-between"><dt>Perkiraan saldo</dt><dd class="font-semibold">Rp {{ number_format($currentBalance, 0, ',', '.') }}</dd></div>
                    </dl>

                    <form action="{{ route('finances.cash.close') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <label class="block text-sm font-medium text-gray-700" for="note">Catatan penutupan (opsional)</label>
                        <textarea id="note" name="note" rows="2"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('note') }}</textarea>
                        @error('note')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Tutup Kas</button>
                    </form>
                    @else
                        <p class="mt-1 text-sm text-gray-600">Belum ada kas yang dibuka hari ini.</p>
                        <form action="{{ route('finances.cash.open') }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="opening_balance">Saldo awal</label>
                            <input type="number" min="0" step="0.01" id="opening_balance" name="opening_balance" required
                                value="{{ old('opening_balance', $cashAccountBalance) }}"
                                class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            @error('opening_balance')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700" for="note">Catatan (opsional)</label>
                            <textarea id="note" name="note" rows="2"
                                class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('note') }}</textarea>
                            @error('note')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Buka Kas</button>
                        </form>
                    @endif

                    <div class="mt-6">
                    <h3 class="text-sm font-semibold text-gray-800">Riwayat Kas Terakhir</h3>
                    <ul class="mt-2 space-y-2 text-sm text-gray-700">
                        @forelse ($recentSessions as $session)
                            <li class="flex justify-between rounded-lg border border-gray-100 px-3 py-2">
                                <div>
                                    <p class="font-semibold">{{ $session->opened_at->format('d M Y') }}</p>
                                    <p class="text-xs text-gray-500">Saldo awal: Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</p>
                                </div>
                                <div class="text-right">
                                    @if ($session->closed_at)
                                        <p class="text-xs text-gray-500">Ditutup {{ $session->closed_at->format('H:i') }}</p>
                                        <p class="font-semibold">Rp {{ number_format($session->closing_balance, 0, ',', '.') }}</p>
                                    @else
                                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">Aktif</span>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500">Belum ada riwayat kas.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            </div>

            <div class="space-y-6 lg:col-span-2">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-semibold text-gray-900">Catat Pemasukan</h2>
                        <form action="{{ route('finances.income.store') }}" method="POST" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="income_recorded_at">Tanggal</label>
                                <input type="date" id="income_recorded_at" name="recorded_at" value="{{ old('recorded_at', now()->toDateString()) }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('recorded_at')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="income_category">Kategori</label>
                                <input type="text" id="income_category" name="category" value="{{ old('category') }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('category')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="income_nominal">Nominal</label>
                                <input type="number" id="income_nominal" name="nominal" min="0" step="0.01" value="{{ old('nominal') }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('nominal')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="income_note">Catatan</label>
                                <textarea id="income_note" name="note" rows="2"
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('note') }}</textarea>
                                @error('note')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="w-full rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Simpan Pemasukan</button>
                        </form>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-lg font-semibold text-gray-900">Catat Pengeluaran</h2>
                        <form action="{{ route('finances.expense.store') }}" method="POST" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="expense_recorded_at">Tanggal</label>
                                <input type="date" id="expense_recorded_at" name="recorded_at" value="{{ old('recorded_at', now()->toDateString()) }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('recorded_at')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="expense_category">Kategori</label>
                                <input type="text" id="expense_category" name="category" value="{{ old('category') }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('category')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="expense_nominal">Nominal</label>
                                <input type="number" id="expense_nominal" name="nominal" min="0" step="0.01" value="{{ old('nominal') }}" required
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                @error('nominal')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="expense_note">Catatan</label>
                                <textarea id="expense_note" name="note" rows="2"
                                    class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('note') }}</textarea>
                                @error('note')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Simpan Pengeluaran</button>
                        </form>
                    </div>

                    
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $periodTitle }}</h2>
                            <p class="text-sm text-gray-600">Periode {{ $periodSubtitle }}</p>
                        </div>
                        @php
                            $periodSurplus = $incomeTotal - $cashExpenseTotal;
                        @endphp
                        <div class="flex flex-col gap-2 text-sm md:items-end">
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <span class="rounded-full bg-green-100 px-3 py-1 font-semibold text-green-700">Total Pemasukan: Rp {{ number_format($incomeTotal, 0, ',', '.') }}</span>
                                <span class="rounded-full bg-red-100 px-3 py-1 font-semibold text-red-700">Total Pengeluaran Kas: Rp {{ number_format($cashExpenseTotal, 0, ',', '.') }}</span>
                                <span class="rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-700">Surplus / Defisit Periode: Rp {{ number_format($periodSurplus, 0, ',', '.') }}</span>
                            </div>
                            <div class="space-y-1 text-xs text-gray-500">
                                <p>Total Beban Usaha: Rp {{ number_format($businessExpense, 0, ',', '.') }}</p>
                                <p>PPN Keluaran Tercatat: Rp {{ number_format($taxExpense, 0, ',', '.') }}</p>
                                <p>Pembentukan Stok: Rp {{ number_format($stockFormationExpense, 0, ',', '.') }}</p>
                                <p>Pencairan Kasbon: Rp {{ number_format($cashAdvanceDisbursement ?? 0, 0, ',', '.') }}</p>
                                <p>Pembayaran Kasbon: Rp {{ number_format($cashAdvanceRepayment ?? 0, 0, ',', '.') }}</p>
                                <p>Pembentukan stok dan kasbon tidak mengurangi laba, hanya mengubah bentuk kas menjadi aset.</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-4">
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Omset POS</p>
                            <p class="text-base font-semibold text-gray-900 sm:text-xl">Rp {{ number_format($posIncome, 0, ',', '.') }}</p>
                        </div>
                        @if($showServiceFinanceCards)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">Omset Service</p>
                                <p class="text-base font-semibold text-gray-900 sm:text-xl">Rp {{ number_format($serviceIncome, 0, ',', '.') }}</p>
                            </div>
                        @endif
                        @if($showPrintingFinanceCards)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">Omset Percetakan</p>
                                <p class="text-base font-semibold text-gray-900 sm:text-xl">Rp {{ number_format($printingIncome ?? 0, 0, ',', '.') }}</p>
                            </div>
                        @endif
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Pemasukan Manual</p>
                            <p class="text-base font-semibold text-gray-900 sm:text-xl">Rp {{ number_format($manual_income ?? 0, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Nilai Persediaan Saat Ini</p>
                            <p class="text-base font-semibold text-gray-900 sm:text-xl">Rp {{ number_format($inventoryAssetValue, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Piutang Customer (Outstanding)</p>
                            <p class="text-base font-semibold text-blue-700 sm:text-xl">Rp {{ number_format($outstandingDebtCustomer, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Hutang Supplier (Outstanding)</p>
                            <p class="text-base font-semibold text-amber-700 sm:text-xl">Rp {{ number_format($outstandingDebtSupplier, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Piutang Kasbon Karyawan</p>
                            <p class="text-base font-semibold text-blue-700 sm:text-xl">Rp {{ number_format($cashAdvanceReceivable ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Sisa kasbon cair yang belum dilunasi.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Pendapatan Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-green-700 sm:text-xl">Rp {{ number_format($employeePartLoanIncome ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Diakui akrual saat barang keluar.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">HPP Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($employeePartLoanHpp ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Masuk kelompok HPP, bukan biaya operasional.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Piutang Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-blue-700 sm:text-xl">Rp {{ number_format($employeePartLoanReceivable ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Outstanding setelah pembayaran manual/payroll.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Pembayaran Piutang Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-blue-700 sm:text-xl">Rp {{ number_format($employeePartLoanPayment ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Kas masuk pelunasan, tidak menambah pendapatan laba rugi.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Laba Kotor Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-green-700 sm:text-xl">Rp {{ number_format($employeePartLoanGrossProfit ?? 0, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Pendapatan bon sparepart dikurangi HPP bon sparepart.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Utang PPN Keluaran</p>
                            <p class="text-base font-semibold text-amber-700 sm:text-xl">Rp {{ number_format($outstandingTaxPayable, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">HPP POS</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($posHpp, 0, ',', '.') }}</p>
                        </div>
                        @if($showServiceFinanceCards)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">HPP Service</p>
                                <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($serviceHpp, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">HPP Garansi Service</p>
                                <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($warrantyHpp ?? $hpp_warranty ?? 0, 0, ',', '.') }}</p>
                            </div>
                        @endif
                        @if($showPrintingFinanceCards)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">HPP Percetakan</p>
                                <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($printingHpp ?? 0, 0, ',', '.') }}</p>
                            </div>
                        @endif
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">HPP Bon Sparepart Karyawan</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($employeePartLoanHpp ?? 0, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">PPN Keluaran</p>
                            <p class="text-base font-semibold text-amber-700 sm:text-xl">Rp {{ number_format($taxExpense, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Tercatat otomatis dari transaksi POS dan tidak mengurangi laba usaha.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Belanja Modal / Pembentukan Stok</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($purchaseExpense, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Pembentukan persediaan, bukan beban laba.</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Total Beban Usaha</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($businessExpense, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                            <p class="text-sm text-gray-600">Biaya Operasional</p>
                            <p class="text-base font-semibold text-red-700 sm:text-xl">Rp {{ number_format($total_expense, 0, ',', '.') }}</p>
                        </div>
                        @if(auth()->user()?->hasRole(['admin', 'owner']))
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">Laba Kotor</p>
                                <p class="text-base font-semibold text-green-700 sm:text-xl">Rp {{ number_format($gross_profit, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:p-4">
                                <p class="text-sm text-gray-600">Laba Bersih</p>
                                <p class="text-base font-semibold text-blue-700 sm:text-xl">Rp {{ number_format($net_profit, 0, ',', '.') }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 overflow-hidden rounded-lg border border-gray-100">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kategori</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nominal</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Catatan</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($finances as $finance)
                                    <tr>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $finance->recorded_at->format('d M Y') }}</td>
                                        <td class="px-4 py-3 text-sm">
                                            @if ($finance->type === 'income')
                                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">Pemasukan</span>
                                            @elseif ($finance->type === 'expense')
                                                <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">Pengeluaran</span>
                                            @else
                                                <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">Lainnya</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                            <div class="flex items-center gap-2">
                                                <span>{{ $finance->category }}</span>
                                                @if ($finance->source === 'pos')
                                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-blue-700">POS</span>
                                                @elseif ($finance->source === 'service')
                                                    <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-purple-700">SERVICE</span>
                                                @elseif ($finance->source === 'kasbon')
                                                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-blue-700">KASBON CAIR</span>
                                                @elseif ($finance->source === 'kasbon_payment')
                                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-green-700">BAYAR KASBON</span>
                                                @endif
                                                @if ($finance->category === 'Hutang')
                                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-amber-700">{{ $finance->debt_direction === 'in' ? 'PIUTANG' : 'HUTANG' }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">Rp {{ number_format($finance->nominal, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-600">{{ $finance->note ?? '-' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            @php
                                                $canEditManualFinance = in_array($finance->type, ['income', 'expense'], true) && is_null($finance->source) && is_null($finance->reference_id) && is_null($finance->reference_type);
                                            @endphp
                                            @if ($canEditManualFinance)
                                                <details class="group">
                                                    <summary class="cursor-pointer rounded-lg border border-blue-200 px-3 py-1 text-center text-xs font-semibold text-blue-700 hover:bg-blue-50">Edit</summary>
                                                    <form action="{{ route('finances.manual.update', $finance) }}" method="POST" class="mt-3 min-w-64 space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-3 shadow-sm">
                                                        @csrf
                                                        @method('PUT')
                                                        <div>
                                                            <label class="block text-xs font-medium text-gray-600" for="finance_{{ $finance->id }}_recorded_at">Tanggal</label>
                                                            <input type="date" id="finance_{{ $finance->id }}_recorded_at" name="recorded_at" value="{{ old('recorded_at', $finance->recorded_at->toDateString()) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-gray-600" for="finance_{{ $finance->id }}_category">Kategori</label>
                                                            <input type="text" id="finance_{{ $finance->id }}_category" name="category" value="{{ old('category', $finance->category) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-gray-600" for="finance_{{ $finance->id }}_nominal">Nominal</label>
                                                            <input type="number" id="finance_{{ $finance->id }}_nominal" name="nominal" min="0" step="0.01" value="{{ old('nominal', $finance->nominal) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-gray-600" for="finance_{{ $finance->id }}_note">Catatan</label>
                                                            <textarea id="finance_{{ $finance->id }}_note" name="note" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('note', $finance->note) }}</textarea>
                                                        </div>
                                                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan Perubahan</button>
                                                    </form>
                                                </details>
                                            @else
                                                <span class="text-xs text-gray-400">Otomatis</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-4 text-center text-sm text-gray-500">Belum ada transaksi untuk periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $finances->appends(['month' => $month, 'year' => $year, 'date' => $filterDate, 'income_category' => $incomeCategory, 'expense_category' => $expenseCategory])->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
