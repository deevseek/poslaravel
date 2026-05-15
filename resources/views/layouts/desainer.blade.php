<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Portal Desainer' }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="designer-body">
@php($user=auth('photobook_contributor')->user())
@php($centralUser=auth()->user())
@php($isCentralSuper=$centralUser && method_exists($centralUser,'hasRole') && $centralUser->hasRole(['owner','admin']))
@php($isAdmin = $isCentralSuper || $user?->isAdminDesainer())
@php($name = $user?->name ?? $centralUser?->name ?? 'Designer')
@php($initial = strtoupper(substr($name,0,1)))
@php($menus=$isAdmin ? [
    ['label'=>'Dashboard','route'=>'desainer.dashboard','icon'=>'🏠'],
    ['label'=>'Semua Desain','route'=>'desainer.designs.index','icon'=>'🗂️'],
    ['label'=>'Upload Desain','route'=>'desainer.designs.create','icon'=>'⬆️'],
    ['label'=>'Contributor','route'=>'desainer.contributors.index','icon'=>'👥'],
    ['label'=>'Role Desainer','route'=>'desainer.roles.index','icon'=>'🛡️'],
    ['label'=>'Komisi','route'=>'desainer.dashboard','icon'=>'💰'],
    ['label'=>'Kategori Desain','route'=>'desainer.dashboard','icon'=>'🏷️'],
    ['label'=>'Profil','route'=>'desainer.dashboard','icon'=>'🙍'],
] : [
    ['label'=>'Dashboard','route'=>'desainer.dashboard','icon'=>'🏠'],
    ['label'=>'Desain Saya','route'=>'desainer.designs.index','icon'=>'🗂️'],
    ['label'=>'Upload Desain','route'=>'desainer.designs.create','icon'=>'⬆️'],
    ['label'=>'Komisi Saya','route'=>'desainer.dashboard','icon'=>'💰'],
    ['label'=>'Profil','route'=>'desainer.dashboard','icon'=>'🙍'],
])
<div class="designer-shell">
    <aside class="designer-sidebar" id="designerSidebar">
        <div class="designer-brand">
            <h1>Profesional Servis</h1>
            <p>Portal Desainer</p>
        </div>
        <div class="designer-profile">
            <div class="avatar">{{ $initial }}</div>
            <div>
                <p class="name">{{ $name }}</p>
                <span class="role {{ $isAdmin ? 'admin' : 'contributor' }}">{{ $isAdmin ? 'Admin Desainer' : 'Contributor' }}</span>
            </div>
        </div>
        <nav class="designer-nav">
            @foreach($menus as $m)
                <a href="{{ route($m['route']) }}" class="nav-item {{ request()->routeIs($m['route'].'*') ? 'active':'' }}">
                    <span>{{ $m['icon'] }}</span><span>{{ $m['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('desainer.logout') }}" class="mt-auto">@csrf
            <button class="nav-item logout" type="submit"><span>↩️</span><span>Logout</span></button>
        </form>
    </aside>

    <div class="designer-main">
        <header class="designer-topbar">
            <button class="menu-btn" id="menuToggle">☰</button>
            <div>
                <p class="crumb">Portal Desainer / @yield('page-title')</p>
                <h2>@yield('page-title')</h2>
                <p class="subtitle">@yield('page-subtitle')</p>
            </div>
        </header>
        <main class="designer-content">
            @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script>document.getElementById("menuToggle")?.addEventListener("click",()=>document.getElementById("designerSidebar")?.classList.toggle("is-open"));</script></body>
</html>
