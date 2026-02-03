<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Dealer Management') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            @php
                use App\Models\Setting;

                $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name', 'Dealer Management'));
            @endphp
            <div class="mb-8 flex flex-col items-center text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white shadow">
                    <x-application-logo class="h-12 w-12" />
                </div>
                <h1 class="mt-4 text-2xl font-semibold text-slate-900">{{ $storeName }}</h1>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-lg">
                <div class="mb-6 text-center">
                    <span class="text-sm font-semibold uppercase tracking-[0.2em] text-blue-600">{{ config('app.name', 'Dealer Management') }}</span>
                </div>
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
