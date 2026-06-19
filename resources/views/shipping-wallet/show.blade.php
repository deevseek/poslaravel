<x-app-layout title="Detail Deposit Ongkir">
    <div class="mb-6">
        <a href="{{ route('shipping-wallet.index') }}" class="text-blue-600">← Saldo Pengiriman</a>
        <h1 class="text-2xl font-semibold">Deposit {{ $order->order_no }}</h1>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded bg-green-50 px-4 py-3 text-green-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded bg-red-50 px-4 py-3 text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="rounded bg-white p-6 shadow">
        <p>Nominal: <b>Rp {{ number_format((float)$order->amount,0,',','.') }}</b></p>
        <p>Status: <b>{{ $order->status }}</b></p>
        <p>Midtrans Order: {{ $order->midtrans_order_id ?? '-' }}</p>
        @if($order->midtrans_transaction_id)
            <p>Midtrans Transaction: {{ $order->midtrans_transaction_id }}</p>
        @endif
        <div class="mt-4 flex flex-wrap gap-2">
            @if($order->snap_redirect_url && $order->status === 'pending')
                <a class="inline-block rounded bg-blue-600 px-4 py-2 text-white" href="{{ $order->snap_redirect_url }}" target="_blank">Buka Pembayaran Midtrans</a>
            @endif
            @if($order->status === 'pending')
                <form method="POST" action="{{ route('shipping-wallet.deposits.refresh', $order) }}">
                    @csrf
                    <button class="rounded border px-4 py-2">{{ $order->midtrans_order_id ? 'Cek Status Pembayaran' : 'Buat Ulang Link Midtrans' }}</button>
                </form>
            @endif
        </div>
        @if($order->status === 'pending')
            <p class="mt-3 text-sm text-amber-700">Jika pembayaran sudah berhasil tetapi saldo belum masuk, klik <b>Cek Status Pembayaran</b>. Sistem juga akan menerima webhook Midtrans di endpoint tanpa CSRF.</p>
        @endif
    </div>
</x-app-layout>
