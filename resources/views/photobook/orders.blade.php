@extends('layouts.app')
@section('content')
<div class="space-y-4">
<h1 class="text-xl font-bold">{{ ucwords(str_replace('.blade.php','',basename(__FILE__))) }}</h1>
<p class="text-sm text-gray-600">Modul Percetakan Photo Book.</p>
</div>
@endsection
