<x-app-layout :title="$title ?? 'Dokumen Cetak'">
    <style>
        @media print {
            @page { margin: 0; }
            body * { visibility: hidden; }
            #document-print-area, #document-print-area * { visibility: visible; }
            #document-print-area {
                position: absolute;
                inset: 0;
                padding: 8mm;
                box-sizing: border-box;
                background: #fff;
            }
            .no-print { display: none !important; }
        }

        #document-print-area table {
            border-collapse: collapse;
        }
    </style>

    <div class="no-print mb-4 rounded-lg bg-gray-900 p-4 text-white shadow">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-semibold">Preview dokumen</p>
            <button onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                🖨️ Cetak
            </button>
        </div>
    </div>

    @php
        $waReviewLink = $whatsAppReviewNotification['web_link'] ?? $whatsAppReviewNotification['link'] ?? null;
    @endphp
    @isset($whatsAppReviewNotification)
        <div class="no-print mb-4 rounded-lg bg-emerald-900/90 p-4 text-white shadow">
            @if ($waReviewLink)
                <a href="{{ $waReviewLink }}" target="_blank" class="inline-flex rounded bg-green-500 px-4 py-2 text-xs font-bold hover:bg-green-400">
                    Kirim WA Review Penjualan
                </a>
            @else
                <p class="text-xs">Nomor WhatsApp customer belum tersedia untuk kirim link review.</p>
            @endif
        </div>
    @endisset

    <div id="document-print-area" class="mx-auto max-w-4xl rounded-lg border bg-white p-8 shadow-sm">
        {!! $renderedHtml !!}
    </div>
</x-app-layout>

