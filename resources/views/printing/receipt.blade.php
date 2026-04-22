<!doctype html><html><head><meta charset="utf-8"><title>Nota {{ $order->code }}</title></head><body>
<h2>Nota Pembayaran Percetakan</h2><p>No: {{ $order->code }}</p><p>Pelanggan: {{ $order->customer?->name ?? 'Umum' }}</p>
<ul>@foreach($order->payments as $payment)<li>{{ $payment->payment_date?->format('d/m/Y') }} - Rp {{ number_format($payment->amount,0,',','.') }} ({{ $payment->payment_method }})</li>@endforeach</ul>
<p>Total dibayar: Rp {{ number_format($order->paid_amount,0,',','.') }}</p>
</body></html>
