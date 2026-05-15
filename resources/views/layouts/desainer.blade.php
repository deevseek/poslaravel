<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Portal Desainer - Profesional Servis' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <header class="bg-white border-b">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <a href="{{ route('desainer.dashboard') }}" class="font-semibold">Profesional Servis - Desainer</a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('desainer.dashboard') }}">Dashboard</a>
                <a href="{{ route('desainer.designs.index') }}">Desain</a>
                <form method="POST" action="{{ route('desainer.logout') }}">@csrf<button type="submit" class="text-red-600">Logout</button></form>
            </nav>
        </div>
    </header>
    <main class="max-w-7xl mx-auto p-4">
        @if(session('success'))<div class="mb-4 rounded border border-green-200 bg-green-50 text-green-700 p-3">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mb-4 rounded border border-red-200 bg-red-50 text-red-700 p-3">{{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</body>
</html>
