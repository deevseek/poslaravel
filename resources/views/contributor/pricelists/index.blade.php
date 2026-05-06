<x-app-layout title="Pricelist Gateway" header="Pricelist Gateway">
    <div class="space-y-5">
        <div class="flex flex-col gap-3">
            <p class="text-sm text-slate-500">Upload dan kelola pricelist di Gateway. Gunakan format XLSX: MERK | TYPE | DETAIL | HARGA.</p>
            <a href="{{ route('contributor.pricelists.template') }}" class="inline-flex w-fit items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">
                Download Format XLSX
            </a>

            <form action="{{ route('contributor.pricelists.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:flex-row sm:items-center">
                @csrf
                <input type="file" name="xlsx" accept=".xlsx" required class="w-full rounded-lg border border-slate-300 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-200 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-300 sm:max-w-sm">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    Upload Pricelist XLSX
                </button>
            </form>

            <form action="{{ route('contributor.pricelists.destroy-all') }}" method="POST" class="w-fit" onsubmit="return confirm('Hapus semua data pricelist yang sudah Anda upload? Tindakan ini tidak dapat dibatalkan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">
                    Hapus Semua Data Upload
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('contributor.pricelists.index') }}" method="GET" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Cari merk, type, SKU, satuan, atau detail..."
                class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
            >
            <select name="price_change" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 sm:w-52">
                <option value="">Semua perubahan harga</option>
                <option value="UP" {{ $priceChange === 'UP' ? 'selected' : '' }}>Harga Naik (UP)</option>
                <option value="DOWN" {{ $priceChange === 'DOWN' ? 'selected' : '' }}>Harga Turun (DOWN)</option>
            </select>
            <div class="flex items-center gap-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">
                    Cari
                </button>
                @if($search !== '' || $priceChange !== '')
                    <a href="{{ route('contributor.pricelists.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-slate-300">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-900 text-left text-white">
                    <tr>
                        <th class="px-4 py-3 font-semibold">MERK</th>
                        <th class="px-4 py-3 font-semibold">TYPE</th>
                        <th class="px-4 py-3 font-semibold">DETAIL</th>
                        <th class="px-4 py-3 font-semibold text-right">HARGA</th>
                        <th class="px-4 py-3 font-semibold">STATUS</th>
                        <th class="px-4 py-3 font-semibold">UPLOADER TERAKHIR</th>
                        <th class="px-4 py-3 font-semibold">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-700 bg-[#c8e0b9]">
                    @forelse($pricelists as $item)
                        <tr class="align-top">
                            <td class="px-4 py-3 font-semibold italic text-slate-900">{{ $item->importer_name }}</td>
                            <td class="px-4 py-3 text-slate-900">{{ $item->product_name }}</td>
                            <td class="px-4 py-3 text-slate-900">{{ $item->notes ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format($item->price,0,',','.') }}</td>
                            <td class="px-4 py-3 text-slate-900">
                                @if($item->unit === 'UP')
                                    <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700">UP</span>
                                @elseif($item->unit === 'DOWN')
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">DOWN</span>
                                @else
                                    <span class="text-xs text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-900">{{ $item->uploader?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('contributor.pricelists.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                                    <form action="{{ route('contributor.pricelists.destroy', $item) }}" method="POST" class="inline" onsubmit="return confirm('Hapus data ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-600">Belum ada data pricelist.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $pricelists->links() }}
        </div>
    </div>
</x-app-layout>
