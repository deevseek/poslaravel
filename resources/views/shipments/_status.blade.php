@php
    $trackingEntries = $shipment->tracking_history ?? [];
    if (is_array($trackingEntries) && ! array_is_list($trackingEntries)) {
        $trackingEntries = [$trackingEntries];
    }

    $latestTracking = collect(is_array($trackingEntries) ? $trackingEntries : [])
        ->filter(fn ($entry) => is_array($entry))
        ->sortByDesc(function (array $entry): int {
            $timestamp = strtotime((string) ($entry['date_time'] ?? $entry['scan_time'] ?? ''));

            return $timestamp === false ? PHP_INT_MIN : $timestamp;
        })
        ->first() ?? [];

    $statusCode = (string) ($shipment->jnt_status_code ?: ($latestTracking['status_code'] ?? $latestTracking['scan_status_code'] ?? ''));
    $latestStatus = trim((string) ($latestTracking['status'] ?? $latestTracking['scan_status'] ?? $latestTracking['scanstatus'] ?? $latestTracking['detail'] ?? ''));
    $latestTime = $latestTracking['date_time'] ?? $latestTracking['scan_time'] ?? null;
    $problemNote = trim((string) ($latestTracking['note'] ?? $latestTracking['reason'] ?? $latestTracking['message'] ?? ''));
    $isPickupFailed = $statusCode === '151'
        || ($shipment->status === \App\Models\Shipment::STATUS_PROBLEM && str_contains(strtolower($latestStatus), 'pickup failed'));

    [$badgeLabel, $badgeClasses] = match (true) {
        $isPickupFailed => ['Pickup Gagal', 'bg-red-100 text-red-700'],
        $statusCode === '101' || $shipment->status === \App\Models\Shipment::STATUS_WAITING_PICKUP => ['Menunggu Pickup', 'bg-yellow-100 text-yellow-800'],
        (int) $shipment->service_type === 6 && $shipment->status === \App\Models\Shipment::STATUS_AWAITING_DROPOFF => ['Menunggu Diserahkan ke Gerai', 'bg-blue-100 text-blue-700'],
        $shipment->status === \App\Models\Shipment::STATUS_PICKED_UP => ['Paket Sudah Diambil', 'bg-blue-100 text-blue-700'],
        $shipment->status === \App\Models\Shipment::STATUS_IN_TRANSIT => ['Dalam Pengiriman', 'bg-blue-100 text-blue-700'],
        $shipment->status === \App\Models\Shipment::STATUS_DELIVERED => ['Terkirim', 'bg-green-100 text-green-700'],
        $shipment->status === \App\Models\Shipment::STATUS_CANCELLED => ['Dibatalkan', 'bg-gray-200 text-gray-700'],
        $shipment->status === \App\Models\Shipment::STATUS_RETURNED => ['Retur', 'bg-orange-100 text-orange-700'],
        $shipment->status === \App\Models\Shipment::STATUS_PROBLEM => ['Bermasalah', 'bg-red-100 text-red-700'],
        default => [ucwords(str_replace('_', ' ', (string) $shipment->status)), 'bg-gray-100 text-gray-700'],
    };
@endphp

<span class="rounded px-2 py-1 text-xs font-semibold {{ $badgeClasses }}">{{ $badgeLabel }}</span>

@if($showDetails ?? false)
    <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-[11rem_1fr]">
        <dt class="font-medium text-gray-600">Metode penyerahan</dt>
        <dd>{{ (int) $shipment->service_type === 6 ? 'Kirim ke Gerai' : 'Pickup J&T' }}</dd>
        <dt class="font-medium text-gray-600">Status aktual</dt>
        <dd>{{ $badgeLabel }}</dd>
        <dt class="font-medium text-gray-600">Status code J&T</dt>
        <dd>{{ $statusCode !== '' ? $statusCode : '-' }}</dd>
        <dt class="font-medium text-gray-600">Status terbaru</dt>
        <dd>{{ $latestStatus !== '' ? $latestStatus : '-' }}</dd>
        <dt class="font-medium text-gray-600">Waktu status terbaru</dt>
        <dd>{{ $latestTime ?: '-' }}</dd>
        @if(in_array($statusCode, ['150', '151', '152'], true) || $problemNote !== '')
            <dt class="font-medium text-gray-600">Alasan</dt>
            <dd>{{ $problemNote !== '' ? $problemNote : '-' }}</dd>
        @endif
    </dl>
@endif
