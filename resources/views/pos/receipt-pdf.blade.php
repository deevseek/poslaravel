@php
    $paymentMethod = strtoupper(str_replace('-', ' ', (string) ($transaction->payment_method ?? '-')));
    $logo = null;
    if ($store['logo'] ?? null) {
        if (Str::startsWith($store['logo'], ['http', 'https', 'data:'])) {
            $logo = $store['logo'];
        } elseif (is_file(public_path($store['logo']))) {
            $logo = public_path($store['logo']);
        } else {
            $logo = asset($store['logo']);
        }
    }
    $warrantyItems = $transaction->items->filter(fn ($item) => ($item->productWarrantyDays()) > 0);
    $customerName = strtoupper($transaction->customer?->name ?? '-');
    $receiverName = $receiver?->name ?? auth()->user()?->name ?? '-';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $transaction->invoice_number }}</title>
</head>
<body>
    @include('pos.receipt-content', ['pdfMode' => true])
</body>
</html>
