<x-guest-layout>
    <div class="mx-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Pembayaran Sedang Diproses</h1>
        <p class="mt-3 text-sm text-slate-600">
            Terima kasih, pembayaran Anda telah dikirim ke Midtrans. Status akhir akan diverifikasi otomatis oleh sistem kami.
        </p>

        <dl class="mt-6 space-y-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            @if ($orderId)
                <div class="flex items-start justify-between gap-3">
                    <dt class="font-semibold">Order ID</dt>
                    <dd class="text-right">{{ $orderId }}</dd>
                </div>
            @endif

            @if ($transactionStatus)
                <div class="flex items-start justify-between gap-3">
                    <dt class="font-semibold">Status Midtrans</dt>
                    <dd class="text-right uppercase">{{ $transactionStatus }}</dd>
                </div>
            @endif

            @if ($statusCode)
                <div class="flex items-start justify-between gap-3">
                    <dt class="font-semibold">Status Code</dt>
                    <dd class="text-right">{{ $statusCode }}</dd>
                </div>
            @endif

            @if ($registration)
                <div class="flex items-start justify-between gap-3">
                    <dt class="font-semibold">Paket</dt>
                    <dd class="text-right">{{ $registration->plan?->name ?? '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="font-semibold">Nominal</dt>
                    <dd class="text-right">Rp {{ number_format((float) $registration->payment_amount, 0, ',', '.') }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Jika status masih <strong>pending</strong>, tunggu beberapa menit lalu cek email Anda. Tenant akan aktif otomatis setelah pembayaran tervalidasi.
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('landing') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Kembali ke Halaman Pendaftaran
            </a>
        </div>
    </div>
</x-guest-layout>
