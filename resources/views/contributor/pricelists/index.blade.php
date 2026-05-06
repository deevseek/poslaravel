<h2>Pricelist Produk Importir</h2>
<a href="{{ route('contributor.pricelists.create') }}">+ Tambah</a>
@if(session('success')) <p>{{ session('success') }}</p> @endif
<table border="1" cellpadding="6" cellspacing="0">
    <tr><th>Importir</th><th>Produk</th><th>SKU</th><th>Satuan</th><th>Harga</th><th>Catatan</th><th>Aksi</th></tr>
    @foreach($pricelists as $item)
        <tr>
            <td>{{ $item->importer_name }}</td><td>{{ $item->product_name }}</td><td>{{ $item->sku }}</td><td>{{ $item->unit }}</td>
            <td>{{ number_format($item->price,0,',','.') }}</td><td>{{ $item->notes }}</td>
            <td>
                <a href="{{ route('contributor.pricelists.edit', $item) }}">Edit</a>
                <form action="{{ route('contributor.pricelists.destroy', $item) }}" method="POST" style="display:inline">
                    @csrf @method('DELETE') <button type="submit" onclick="return confirm('Hapus data ini?')">Hapus</button>
                </form>
            </td>
        </tr>
    @endforeach
</table>
{{ $pricelists->links() }}
