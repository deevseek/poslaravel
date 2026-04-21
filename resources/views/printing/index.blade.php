<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Modul Percetakan</h2>
                <p class="text-sm text-gray-500">Modul khusus untuk operasional bisnis percetakan: dari pesanan, produksi, finishing, hingga pengiriman.</p>
            </div>
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">Paket Add-on</span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-blue-100 bg-blue-50 px-5 py-4 text-sm text-blue-900">
                Modul ini difokuskan untuk kebutuhan usaha percetakan, bukan sekadar halaman cetak lintas modul. Anda dapat mengelola alur kerja produksi percetakan secara end-to-end.
            </div>

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Order Percetakan</h3>
                    <p class="mt-3 text-sm text-gray-600">Input pesanan pelanggan dengan detail ukuran, jumlah, bahan, dan deadline produksi.</p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Estimasi Biaya</h3>
                    <p class="mt-3 text-sm text-gray-600">Hitung otomatis biaya bahan, ongkos cetak, finishing, dan margin untuk menghasilkan harga jual.</p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Jadwal Produksi</h3>
                    <p class="mt-3 text-sm text-gray-600">Pantau antrian kerja berdasarkan status: design, printing, finishing, dan siap kirim.</p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Kontrol Bahan</h3>
                    <p class="mt-3 text-sm text-gray-600">Kelola kebutuhan kertas, tinta, dan material lain agar proses produksi tetap terkontrol.</p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Finishing & QC</h3>
                    <p class="mt-3 text-sm text-gray-600">Catat proses laminasi, potong, jilid, serta quality control sebelum barang diserahkan.</p>
                </div>

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Invoice & Delivery</h3>
                    <p class="mt-3 text-sm text-gray-600">Terbitkan invoice, surat jalan, dan status pengiriman untuk setiap order percetakan.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
