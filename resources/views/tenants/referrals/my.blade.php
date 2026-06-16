<x-app-layout title="Referral Saya">
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Referral Saya</h1>
            <p class="text-gray-600 dark:text-gray-400">Pantau performa link referral, jumlah tenant yang bergabung, dan ajukan withdraw komisi yang sudah available.</p>
        </div>
        <span class="inline-flex w-fit items-center rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700">
            Referral aktif
        </span>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-lg border bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total referral didapat</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ number_format($referralStats['total'] ?? 0, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Referral aktif</p>
            <p class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ number_format($referralStats['active'] ?? 0, 0, ',', '.') }}</p>
        </div>
        @foreach(['pending'=>'Pending','available'=>'Available','paid'=>'Paid'] as $key=>$label)
            <div class="rounded-lg border bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Komisi {{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">Rp {{ number_format((float)($balances[$key] ?? 0),0,',','.') }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-lg border bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold text-gray-900 dark:text-white">Link Referral</h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Bagikan link ini ke calon tenant. Komisi akan masuk setelah pembayaran referral tervalidasi.</p>
            <p class="mt-4 text-sm">Kode: <strong>{{ $tenant?->referral_code ?: '-' }}</strong></p>
            <input readonly value="{{ $tenant?->referral_code ? url('/?ref='.$tenant->referral_code) : '-' }}" class="mt-3 w-full rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        </div>

        <div class="rounded-lg border bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold text-gray-900 dark:text-white">Ajukan Withdraw</h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Minimal withdraw: Rp {{ number_format((float) $minimumWithdrawalAmount,0,',','.') }}. Saldo yang dapat diajukan saat ini: Rp {{ number_format((float)($balances['available'] ?? 0),0,',','.') }}.</p>
            <form method="POST" action="{{ route('tenant-referrals.withdraw.store') }}" class="mt-4 grid gap-3">
                @csrf
                <input name="amount" type="number" min="1" value="{{ old('amount') }}" placeholder="Nominal" class="rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <input name="bank_name" value="{{ old('bank_name') }}" placeholder="Nama bank" class="rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <input name="bank_account_name" value="{{ old('bank_account_name') }}" placeholder="Nama rekening" class="rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <input name="bank_account_number" value="{{ old('bank_account_number') }}" placeholder="Nomor rekening" class="rounded-lg border-gray-300 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Kirim Withdraw</button>
            </form>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="rounded-lg border bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold text-gray-900 dark:text-white">Tenant dari Referral</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="text-left text-gray-500"><th class="py-2">Tenant</th><th>Status</th><th>Mulai</th></tr></thead>
                    <tbody>
                        @forelse($referrals as $referral)
                            <tr class="border-t dark:border-slate-800"><td class="py-2 font-medium">{{ $referral->referred?->name ?? '-' }}</td><td>{{ $referral->status }}</td><td>{{ $referral->started_at?->format('d/m/Y') ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-center text-gray-500">Belum ada tenant yang menggunakan link referral Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-lg border bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold text-gray-900 dark:text-white">Riwayat Withdraw</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="text-left text-gray-500"><th class="py-2">Tanggal</th><th>Amount</th><th>Bank</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($withdrawals as $withdrawal)
                            <tr class="border-t dark:border-slate-800"><td class="py-2">{{ $withdrawal->requested_at?->format('d/m/Y') ?? $withdrawal->created_at?->format('d/m/Y') }}</td><td>Rp {{ number_format((float)$withdrawal->amount,0,',','.') }}</td><td>{{ $withdrawal->bank_name }}</td><td>{{ $withdrawal->status }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-gray-500">Belum ada permintaan withdraw.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-lg border bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <h2 class="font-semibold text-gray-900 dark:text-white">Riwayat Komisi</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead><tr class="text-left text-gray-500"><th class="py-2">Tanggal</th><th>Catatan</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($commissions as $commission)
                        <tr class="border-t dark:border-slate-800"><td class="py-2">{{ $commission->created_at?->format('d/m/Y') }}</td><td>{{ $commission->notes }}</td><td>Rp {{ number_format((float)$commission->commission_amount,0,',','.') }}</td><td>{{ $commission->status }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500">Belum ada komisi referral.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $commissions->links() }}</div>
    </div>
</x-app-layout>
