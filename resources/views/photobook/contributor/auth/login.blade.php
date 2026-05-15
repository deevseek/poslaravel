@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto py-10"><h1 class="text-xl font-bold mb-4">Login Desainer</h1><form method="POST" action="{{ route('desainer.login.post') }}">@csrf<input name="email" type="email" class="w-full border p-2 mb-3" placeholder="Email"><input name="password" type="password" class="w-full border p-2 mb-3" placeholder="Password"><button class="px-4 py-2 bg-blue-600 text-white rounded">Login</button></form></div>
@endsection
