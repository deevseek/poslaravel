@extends('layouts.desainer')
@section('content')
<div class="p-6"><h1 class="text-xl font-bold">Desain Saya</h1><a href="{{ route('desainer.designs.create') }}" class="bg-blue-600 text-white px-3 py-2 rounded">Tambah</a><table class="w-full mt-4"><tr><th>Judul</th><th>Status</th><th>Aksi</th></tr>@foreach($designs as $d)<tr><td>{{ $d->title }}</td><td>{{ $d->status }}</td><td><a href="{{ route('desainer.designs.edit',$d->id) }}">Edit</a></td></tr>@endforeach</table>{{ $designs->links() }}</div>
@endsection
