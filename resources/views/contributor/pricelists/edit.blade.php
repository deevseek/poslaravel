<h2>Edit Pricelist</h2>
<form method="POST" action="{{ route('contributor.pricelists.update', $pricelist) }}">
    @method('PUT')
    @include('contributor.pricelists._form')
</form>
<a href="{{ route('contributor.pricelists.index') }}">Kembali</a>
