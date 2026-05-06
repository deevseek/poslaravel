<h2>Tambah Pricelist</h2>
<form method="POST" action="{{ route('contributor.pricelists.store') }}">
    @include('contributor.pricelists._form')
</form>
<a href="{{ route('contributor.pricelists.index') }}">Kembali</a>
