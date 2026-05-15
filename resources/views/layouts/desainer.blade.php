<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Portal Desainer - Profesional Servis' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
@php($user = auth('photobook_contributor')->user())
<div class="min-h-screen lg:flex">
    <aside class="hidden lg:flex lg:w-72 lg:flex-col bg-slate-900 text-slate-100 shadow-xl">
        <div class="px-6 py-6 border-b border-slate-700">
            <p class="text-xs uppercase tracking-wider text-blue-300">Portal</p>
            <h1 class="text-lg font-bold">Profesional Servis Desainer</h1>
        </div>
        <nav class="px-4 py-5 space-y-1 text-sm">
            @foreach([
                ['label'=>'Dashboard','route'=>'desainer.dashboard','icon'=>'🏠'],
                ['label'=>'Desain Saya','route'=>'desainer.designs.index','icon'=>'🖼️'],
                ['label'=>'Upload Desain','route'=>'desainer.designs.create','icon'=>'⤴️'],
                ['label'=>'Komisi','route'=>'desainer.dashboard','icon'=>'💰'],
                ['label'=>'Profil','route'=>'desainer.dashboard','icon'=>'👤'],
            ] as $menu)
            <a href="{{ route($menu['route']) }}" class="flex items-center gap-3 rounded-xl px-4 py-3 transition {{ request()->routeIs($menu['route']) ? 'bg-blue-600 text-white shadow-md' : 'text-slate-200 hover:bg-slate-800' }}">
                <span>{{ $menu['icon'] }}</span><span>{{ $menu['label'] }}</span>
            </a>
            @endforeach
            <form method="POST" action="{{ route('desainer.logout') }}" class="pt-2">@csrf
                <button type="submit" class="w-full text-left flex items-center gap-3 rounded-xl px-4 py-3 text-red-200 hover:bg-red-500/20">🚪 <span>Logout</span></button>
            </form>
        </nav>
    </aside>

    <div class="flex-1">
        <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200">
            <div class="px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-slate-900">@yield('page-title', 'Dashboard Desainer')</h2>
                    <p class="text-xs text-slate-500">Photo Book Profesional Servis</p>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('desainer.designs.create') }}" class="hidden sm:inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Upload Desain</a>
                    <div class="hidden md:flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5">
                        <span class="text-xs">{{ $user?->name ?? 'Desainer' }}</span>
                        <span class="h-7 w-7 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-semibold">{{ strtoupper(substr($user?->name ?? 'D',0,1)) }}</span>
                    </div>
                    <form method="POST" action="{{ route('desainer.logout') }}">@csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs sm:text-sm hover:bg-slate-50">Logout</button>
                    </form>
                </div>
            </div>
            <nav class="lg:hidden px-4 pb-3 flex gap-2 overflow-x-auto text-xs">
                <a href="{{ route('desainer.dashboard') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('desainer.dashboard') ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700' }}">Dashboard</a>
                <a href="{{ route('desainer.designs.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('desainer.designs.index') ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700' }}">Desain Saya</a>
                <a href="{{ route('desainer.designs.create') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('desainer.designs.create') ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700' }}">Upload</a>
            </nav>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 space-y-6">
            @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 p-3 text-sm">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 text-rose-700 p-3 text-sm">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
