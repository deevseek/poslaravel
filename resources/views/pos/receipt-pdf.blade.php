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
