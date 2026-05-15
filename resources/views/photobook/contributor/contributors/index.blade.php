@extends('layouts.desainer')
@section('page-title','Manajemen Contributor')
@section('content')
<a href="{{ route('desainer.contributors.create') }}" class="bg-blue-600 text-white rounded px-3 py-2">Tambah Desainer</a>
<table class="w-full mt-3 bg-white"><tr><th>Nama</th><th>Email</th><th>WA</th><th>Role</th><th>Status</th><th>Total</th><th>Approved</th><th>Last Login</th><th>Aksi</th></tr>@foreach($contributors as $c)<tr><td>{{ $c->name }}</td><td>{{ $c->email }}</td><td>{{ $c->phone }}</td><td>{{ $c->role }}</td><td>{{ $c->status }}</td><td>{{ $c->designs_count }}</td><td>{{ $c->approved_designs_count }}</td><td>{{ optional($c->last_login_at)->format('d M Y H:i') }}</td><td><a href="{{ route('desainer.contributors.show',$c->id) }}">Detail</a> | <a href="{{ route('desainer.contributors.edit',$c->id) }}">Edit</a></td></tr>@endforeach</table>{{ $contributors->links() }}
@endsection
