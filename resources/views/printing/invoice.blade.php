<!doctype html><html><head><meta charset="utf-8"><title>Invoice {{ $order->code }}</title></head><body>
<h2>Invoice Percetakan</h2><p>No: {{ $order->code }}</p><p>Pelanggan: {{ $order->customer?->name ?? 'Umum' }}</p>
<table border="1" cellspacing="0" cellpadding="6" width="100%"><tr><th>Layanan</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr>@foreach($order->items as $item)<tr><td>{{ $item->product?->name ?? '-' }}</td><td>{{ $item->qty }}</td><td>{{ number_format($item->price,0,',','.') }}</td><td>{{ number_format($item->subtotal,0,',','.') }}</td></tr>@endforeach</table>
<p>Total: Rp {{ number_format($order->total,0,',','.') }}</p><p>Dibayar: Rp {{ number_format($order->paid_amount,0,',','.') }}</p><p>Sisa: Rp {{ number_format($order->remaining_amount,0,',','.') }}</p>
@if(request()->boolean('auto_print'))
<script>
    window.addEventListener('load', function () {
        window.print();
    });
</script>
@endif
</body></html>
