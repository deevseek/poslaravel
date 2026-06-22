<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    @php
        $landingTitle = $seoSetting->meta_title ?? config('app.name', 'POS Dealer') . ' - Solusi Managemen Penjualan dan Servis Multi Tenant';
        $landingDescription = $seoSetting->meta_description ?? 'Aplikasi kasir dan manajemen servis HP/Komputer terbaik dengan fitur subdomain otomatis.';
        $landingKeywords = collect($seoSetting->keywords ?? [])->filter()->implode(', ');
        $landingCanonical = $seoSetting->canonical_url ?: url('/');
        $landingOgImage = $seoSetting->og_image ?: asset('favicon.png');
        $landingStructuredData = $seoSetting->structured_data ?? null;
    @endphp
    <title>{{ $landingTitle }}</title>
    <meta name="description" content="{{ $landingDescription }}">
    @if ($landingKeywords !== '')
        <meta name="keywords" content="{{ $landingKeywords }}">
    @endif
    <link rel="canonical" href="{{ $landingCanonical }}">
    <meta property="og:title" content="{{ $landingTitle }}">
    <meta property="og:description" content="{{ $landingDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $landingCanonical }}">
    <meta property="og:image" content="{{ $landingOgImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $landingTitle }}">
    <meta name="twitter:description" content="{{ $landingDescription }}">
    @if ($landingStructuredData)
        <script type="application/ld+json">@json($landingStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endif
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        html, body { max-width: 100%; overflow-x: hidden; }
        .leaflet-container { 
            background: #0B1120 !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        #dealer-map {
            display: flex !important;
        }
        .leaflet-tile-pane {
            z-index: 2 !important;
        }
        .leaflet-marker-pane {
            z-index: 3 !important;
        }
    </style>


    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if (filled(config('services.midtrans.client_key')))
        <script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
    @endif
    
    </head>
<body class="overflow-x-hidden bg-[#0B1120] text-slate-300 antialiased selection:bg-blue-500/30 selection:text-blue-200">

    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-[20%] -left-[10%] w-[50%] h-[50%] rounded-full bg-blue-600/10 blur-[120px]"></div>
        <div class="absolute top-[40%] -right-[10%] w-[40%] h-[40%] rounded-full bg-cyan-500/10 blur-[100px]"></div>
        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[60%] h-[30%] rounded-full bg-indigo-600/10 blur-[120px]"></div>
    </div>

    <header class="fixed top-0 z-50 w-full border-b border-white/5 bg-[#0B1120]/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-tr from-blue-600 to-cyan-400 text-white shadow-lg shadow-blue-500/20">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-white tracking-tight leading-none">{{ config('app.name', 'Profesional Servis') }}</h1>
                    <p class="text-[10px] uppercase tracking-widest text-blue-400 font-semibold">POS & Service System</p>
                </div>
            </div>
            
            <div class="hidden items-center gap-8 md:flex">
                <a href="#fitur" class="text-sm font-medium hover:text-white transition-colors">Fitur</a>
                <a href="#harga" class="text-sm font-medium hover:text-white transition-colors">Harga</a>
                <a href="#daftar" class="rounded-full bg-white/10 px-5 py-2 text-sm font-semibold text-white transition hover:bg-white/20 border border-white/5 hover:border-white/20">{{ $seoSetting->hero_cta ?: 'Daftar Sekarang' }}</a>
            </div>
        </div>
    </header>

    <main class="relative z-10 overflow-x-hidden pt-24 pb-12 md:pt-32 md:pb-16">
        
        <section class="mx-auto max-w-7xl overflow-hidden px-4 sm:px-6 lg:grid lg:grid-cols-12 lg:gap-16 items-center">
            <div class="mb-10 lg:col-span-7 lg:mb-0">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-500/30 bg-blue-500/10 px-4 py-1.5 text-xs font-semibold text-blue-300 mb-8 backdrop-blur-sm">
                    <span class="relative flex h-2 w-2">
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                      <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
                    </span>
                    {{ $seoSetting->hero_badge ?: 'Sistem Manajemen Servis #1 di Indonesia' }}
                </div>
                
                <h1 class="text-3xl sm:text-4xl md:text-6xl font-bold text-white tracking-tight leading-[1.15] mb-5 break-words">
                    Kelola Bisnis Lebih Kuat <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-cyan-300 to-emerald-300">Dan Terdepan Karena
Kesiapan Akan Bertemu Kesempatan.</span>
                </h1>
                
                <p class="text-base sm:text-lg text-slate-400 mb-8 leading-relaxed max-w-2xl">
                    Lupakan nota kertas yang sering hilang. Pantau status servis pelanggan, stok sparepart, dan laporan keuangan dalam satu dashboard profesional. 
                    <strong class="text-slate-200">Langsung aktif dengan nama website bisnis Anda sendiri.</strong>
                </p>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="#daftar" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-8 py-4 text-base font-semibold text-white shadow-lg shadow-blue-600/25 transition-all hover:bg-blue-500 hover:-translate-y-1">
                        Coba Sekarang
                        <svg class="ml-2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </a>
                    <a href="#fitur" class="inline-flex items-center justify-center rounded-xl border border-white/10 bg-white/5 px-8 py-4 text-base font-semibold text-white transition-all hover:bg-white/10 hover:border-white/20">
                        Pelajari Dulu
                    </a>
                </div>

                <div class="mt-10 flex items-center gap-4 text-sm text-slate-500 border-t border-white/5 pt-6">
                    <div class="flex -space-x-3">
                        <div class="h-9 w-9 rounded-full border-2 border-[#0B1120] bg-slate-700 flex items-center justify-center text-xs text-white">A</div>
                        <div class="h-9 w-9 rounded-full border-2 border-[#0B1120] bg-slate-600 flex items-center justify-center text-xs text-white">B</div>
                        <div class="h-9 w-9 rounded-full border-2 border-[#0B1120] bg-slate-500 flex items-center justify-center text-xs text-white">C</div>
                    </div>
                    <p>Dipercaya oleh <span class="text-white font-semibold">100+</span> teknisi & toko retail.</p>
                </div>
            </div>

            <div class="lg:col-span-5 relative">
                <div class="absolute inset-0 bg-gradient-to-tr from-blue-600/20 to-cyan-400/20 blur-[60px] rounded-full"></div>
                <div class="relative rounded-2xl border border-white/10 bg-[#131B2E]/90 backdrop-blur shadow-2xl overflow-hidden transition duration-500 md:rotate-2 md:hover:rotate-0">
                    <div class="border-b border-white/5 bg-white/5 px-4 py-3 flex items-center gap-2">
                        <div class="h-3 w-3 rounded-full bg-red-500/20 border border-red-500/30"></div>
                        <div class="h-3 w-3 rounded-full bg-yellow-500/20 border border-yellow-500/30"></div>
                        <div class="h-3 w-3 rounded-full bg-green-500/20 border border-green-500/30"></div>
                        <div class="ml-4 h-2 w-32 rounded-full bg-white/5"></div>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <div class="flex justify-between items-end pb-6 border-b border-white/5">
                            <div>
                                <p class="text-[10px] font-bold text-blue-400 uppercase tracking-widest mb-1">Total Pendapatan</p>
                                <p class="text-3xl font-bold text-white">Rp 124.450.000</p>
                            </div>
                            <span class="text-emerald-400 text-xs font-bold bg-emerald-400/10 px-2 py-1 rounded flex items-center gap-1">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
                                +12%
                            </span>
                        </div>
                        
                        <div class="space-y-3">
                            <p class="text-xs text-slate-500 font-medium">Servis Terbaru</p>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 border border-white/5 hover:bg-white/10 transition">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 rounded-lg bg-blue-500/20 flex items-center justify-center text-blue-400 font-bold text-xs">SV</div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Ganti LCD iPhone 11</p>
                                        <p class="text-[10px] text-slate-400">Teknisi: Budi Santoso</p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-yellow-400 bg-yellow-400/10 px-2.5 py-1 rounded-md border border-yellow-400/20">Proses</span>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 border border-white/5 hover:bg-white/10 transition">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 rounded-lg bg-purple-500/20 flex items-center justify-center text-purple-400 font-bold text-xs">SV</div>
                                    <div>
                                        <p class="text-sm font-semibold text-white">Install Ulang Laptop</p>
                                        <p class="text-[10px] text-slate-400">Teknisi: Andi Wijaya</p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-emerald-400 bg-emerald-400/10 px-2.5 py-1 rounded-md border border-emerald-400/20">Selesai</span>
                            </div>
                        </div>

                        <div class="flex items-end gap-2 h-16 pt-2 opacity-50">
                            <div class="w-full bg-white/10 rounded-t-sm h-[40%]"></div>
                            <div class="w-full bg-white/10 rounded-t-sm h-[70%]"></div>
                            <div class="w-full bg-blue-500 rounded-t-sm h-[100%] shadow-[0_0_10px_rgba(59,130,246,0.5)]"></div>
                            <div class="w-full bg-white/10 rounded-t-sm h-[60%]"></div>
                            <div class="w-full bg-white/10 rounded-t-sm h-[80%]"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        @if ($officialPartners->isNotEmpty())
            <section id="official-partner" class="py-16 border-y border-white/5 bg-[#0F1629]/70">
                <div class="mx-auto max-w-7xl px-4 sm:px-6">
                    <div class="mb-10 text-center">
                        <p class="text-blue-400 font-bold tracking-widest text-xs uppercase mb-3">Official Partner</p>
                        <h2 class="text-3xl font-bold text-white">Partner Resmi yang Tergabung</h2>
                        <p class="mt-3 text-slate-400">Logo perusahaan partner ditampilkan langsung dari data tenant aktif.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                        @foreach ($officialPartners as $partner)
                            <div class="group flex min-h-32 flex-col items-center justify-center rounded-2xl border border-white/10 bg-white/[0.04] p-5 text-center transition hover:-translate-y-1 hover:border-blue-400/40 hover:bg-white/[0.07]">
                                <img src="{{ Storage::disk('public')->url($partner->official_partner_logo_path) }}" alt="Logo {{ $partner->official_partner_name }}" class="max-h-14 w-full object-contain brightness-95 transition group-hover:brightness-110">
                                <p class="mt-4 text-xs font-semibold text-slate-300">{{ $partner->official_partner_name }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section id="ai-diagnosis" class="py-24 border-y border-white/5 bg-[#0F1629]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="grid gap-10 lg:grid-cols-12 lg:items-start">
                    <div class="lg:col-span-5">
                        <p class="text-blue-400 font-bold tracking-widest text-xs uppercase mb-3">Konsultan Bisnis Servis</p>
                        <h2 class="text-3xl md:text-4xl font-bold text-white leading-tight">Cek gratis paket yang paling cocok untuk usaha Anda.</h2>
                        <p class="mt-5 text-slate-400 leading-relaxed">Jawab beberapa pertanyaan singkat. Tim kami akan membaca kebutuhan usaha servis Anda, menampilkan risiko operasional, lalu merekomendasikan paket Profesional Servis yang paling relevan.</p>
                        <div class="mt-8 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <p class="text-2xl font-bold text-white">±1 menit</p>
                                <p class="mt-1 text-sm text-slate-400">untuk diagnosis awal</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <p class="text-2xl font-bold text-white">No spam</p>
                                <p class="mt-1 text-sm text-slate-400">hasil bisa langsung dipakai daftar</p>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <div class="rounded-[2rem] border border-white/10 bg-[#0B1120]/80 p-6 md:p-8 shadow-2xl">
                            <form id="sales-ai-diagnosis-form" class="space-y-5">
                                @csrf
                                <input type="hidden" name="source" value="landing_ai_diagnosis">
                                <div class="grid md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Nama Anda</label>
                                        <input type="text" name="name" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" placeholder="Contoh: Budi">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Nomor WhatsApp</label>
                                        <input type="text" name="phone" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" placeholder="0812..." required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Nama Usaha</label>
                                        <input type="text" name="business_name" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" placeholder="Maju Jaya Cell" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Jenis Usaha</label>
                                        <select name="business_type" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" required>
                                            <option value="servis_hp">Servis HP</option>
                                            <option value="servis_laptop">Servis Laptop</option>
                                            <option value="servis_elektronik">Servis Elektronik</option>
                                            <option value="toko_sparepart">Toko Sparepart</option>
                                            <option value="retail_servis">Retail + Servis</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Order servis per bulan</label>
                                        <input type="number" min="0" name="monthly_service_orders" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" placeholder="Contoh: 80">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Jumlah teknisi</label>
                                        <input type="number" min="0" name="technician_count" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" placeholder="Contoh: 3">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-slate-400 mb-2">Masalah utama saat ini</label>
                                        <select name="main_problem" class="w-full rounded-xl border border-white/10 bg-[#131B2E] px-4 py-3 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none" required>
                                            <option value="status_servis">Pelanggan sering tanya status servis</option>
                                            <option value="nota_hilang">Nota servis sering hilang/sulit dicari</option>
                                            <option value="stok_selisih">Stok sparepart sering selisih</option>
                                            <option value="laporan_manual">Laporan masih dibuat manual</option>
                                            <option value="pelanggan_sulit_difollowup">Pelanggan sulit difollow-up</option>
                                            <option value="operasional_belum_rapi">Operasional belum rapi</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid gap-3 md:grid-cols-3">
                                    <label class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4 text-sm text-slate-300">
                                        <input type="checkbox" name="uses_paper_notes" value="1" class="mt-1 rounded border-slate-600 bg-[#0B1120] text-blue-600 focus:ring-blue-500">
                                        Masih pakai nota kertas
                                    </label>
                                    <label class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4 text-sm text-slate-300">
                                        <input type="checkbox" name="has_stock_problem" value="1" class="mt-1 rounded border-slate-600 bg-[#0B1120] text-blue-600 focus:ring-blue-500">
                                        Stok sering selisih
                                    </label>
                                    <label class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4 text-sm text-slate-300">
                                        <input type="checkbox" name="has_finance_report" value="1" class="mt-1 rounded border-slate-600 bg-[#0B1120] text-blue-600 focus:ring-blue-500">
                                        Sudah punya laporan rutin
                                    </label>
                                </div>

                                <div id="sales-ai-error" class="hidden rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-200"></div>

                                <button id="sales-ai-submit" type="submit" class="w-full rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-6 py-4 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:-translate-y-0.5 hover:from-blue-500 hover:to-cyan-400">
                                    <span id="sales-ai-submit-label">Cek Kebutuhan Bisnis Saya</span>
                                </button>
                            </form>

                            <div id="sales-ai-result" class="hidden mt-8 rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-6 text-emerald-50">
                                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-300">Hasil Diagnosis Bisnis</p>
                                        <h3 class="mt-1 text-2xl font-bold text-white">Skor kesiapan: <span id="sales-ai-score">0</span>/100</h3>
                                    </div>
                                    <span id="sales-ai-plan" class="rounded-full bg-white/10 px-4 py-2 text-sm font-bold text-white"></span>
                                </div>
                                <p id="sales-ai-summary" class="mt-5 text-sm leading-relaxed text-emerald-50/90"></p>
                                <div class="mt-5 grid gap-5 md:grid-cols-2">
                                    <div>
                                        <p class="text-sm font-bold text-white">Risiko utama</p>
                                        <ul id="sales-ai-pain-points" class="mt-3 space-y-2 text-sm text-emerald-50/85"></ul>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-white">Fitur yang disarankan</p>
                                        <ul id="sales-ai-features" class="mt-3 space-y-2 text-sm text-emerald-50/85"></ul>
                                    </div>
                                </div>
                                <p id="sales-ai-reason" class="mt-5 rounded-xl border border-white/10 bg-white/10 p-4 text-sm text-white"></p>
                                <a id="sales-ai-cta" href="#daftar" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-white px-6 py-4 text-sm font-bold text-[#0B1120] transition hover:bg-blue-50 md:w-auto">
                                    Lanjutkan Daftar dengan Paket Rekomendasi
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-24 border-y border-white/5 bg-[#0F1629]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 text-center">
                <h2 class="text-3xl font-bold text-white mb-4">Masih Pakai Buku Tulis?</h2>
                <p class="text-slate-400 max-w-2xl mx-auto mb-16">
                    Manajemen manual membuat bisnis rawan boncos. Jangan biarkan profit Anda tergerus karena masalah sepele.
                </p>
                
                <div class="grid md:grid-cols-3 gap-8">
                    <div class="group p-8 rounded-2xl bg-[#0B1120] border border-white/5 hover:border-red-500/30 transition duration-300">
                        <div class="h-14 w-14 mx-auto rounded-xl bg-red-500/10 flex items-center justify-center text-red-400 mb-6 group-hover:scale-110 transition">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Nota Sering Hilang</h3>
                        <p class="text-sm text-slate-400 leading-relaxed">Data servis terselip di tumpukan kertas, membuat pelanggan komplain dan reputasi toko turun.</p>
                    </div>
                    <div class="group p-8 rounded-2xl bg-[#0B1120] border border-white/5 hover:border-red-500/30 transition duration-300">
                        <div class="h-14 w-14 mx-auto rounded-xl bg-red-500/10 flex items-center justify-center text-red-400 mb-6 group-hover:scale-110 transition">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Pengerjaan Molor</h3>
                        <p class="text-sm text-slate-400 leading-relaxed">Tanpa sistem antrian, teknisi bingung mana prioritas. Akibatnya servis selesai lebih lama dari janji.</p>
                    </div>
                    <div class="group p-8 rounded-2xl bg-[#0B1120] border border-white/5 hover:border-red-500/30 transition duration-300">
                        <div class="h-14 w-14 mx-auto rounded-xl bg-red-500/10 flex items-center justify-center text-red-400 mb-6 group-hover:scale-110 transition">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Keuangan Bocor</h3>
                        <p class="text-sm text-slate-400 leading-relaxed">Tidak tahu pasti berapa omzet dan profit harian karena pencatatan manual sering salah hitung.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="update-aplikasi" class="py-20 border-y border-white/5 bg-[#0B1120]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="mb-10 text-center">
                    <h2 class="text-3xl font-bold text-white">Update Aplikasi Terbaru</h2>
                    <p class="mt-3 text-slate-400">Daftar pembaruan yang dirilis di aplikasi kami.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($appUpdates as $update)
                        <article class="rounded-2xl border border-white/10 bg-[#131B2E]/80 p-6 overflow-hidden">
                            <div class="mb-4 flex items-center justify-between">
                                <span class="rounded-full bg-blue-500/15 px-3 py-1 text-xs font-semibold text-blue-300">Versi {{ $update->version }}</span>
                                <span class="text-xs text-slate-400">{{ $update->released_at?->format('d M Y') ?? 'Segera' }}</span>
                            </div>
                            <h3 class="text-lg font-semibold text-white">{{ $update->title }}</h3>
                            <p class="mt-3 line-clamp-4 overflow-hidden break-words text-sm leading-relaxed text-slate-400">{{ \Illuminate\Support\Str::of((string) $update->description)->replaceMatches('/<img[^>]*>/i', ' ')->replaceMatches("/data:image\/[^\s\"']+/i", ' ')->stripTags()->squish() }}</p>
                        </article>
                    @empty
                        <div class="col-span-full rounded-2xl border border-white/10 bg-[#131B2E]/80 p-6 text-center text-slate-400">
                            Belum ada informasi update aplikasi yang dipublikasikan.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>



        <section id="pelanggan-berlangganan" class="py-24 border-y border-white/5 bg-[#0F1629]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="mb-10 text-center">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-300/80">Jaringan Pelanggan Kami</p>
                    <h2 class="mt-3 text-3xl font-bold text-white">Dealer Berlangganan di Seluruh Indonesia</h2>
                    <p class="mx-auto mt-3 max-w-2xl text-slate-400">Berikut persebaran dealer aktif berdasarkan alamat yang mereka input saat pendaftaran. Lokasi ditandai otomatis di peta Indonesia.</p>
                </div>

                <div class="grid gap-8 lg:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-[#131B2E]/80 p-6 lg:col-span-2">
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <h3 class="text-base font-semibold text-white">Peta Sebaran Dealer</h3>
                            <span class="rounded-full border border-cyan-400/20 bg-cyan-400/10 px-3 py-1 text-xs font-semibold text-cyan-200">
                                {{ $subscribedTenants->count() }} Dealer Aktif
                            </span>
                        </div>
                        <div class="relative overflow-hidden rounded-2xl border border-white/10 bg-[#0B1120] p-4">
                            <div id="dealer-map" class="h-[340px] w-full rounded-xl bg-gradient-to-br from-[#1a2847] to-[#0B1120] flex items-center justify-center">
                                <div class="text-center text-slate-400">
                                    <div class="inline-flex items-center justify-center mb-3">
                                        <svg class="animate-spin h-8 w-8 text-cyan-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                    </div>
                                    <p class="text-xs">Memuat peta...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-white/10 bg-[#131B2E]/80 p-6">
                        <h3 class="text-base font-semibold text-white">Highlight Dealer</h3>
                        <div class="mt-4 space-y-3 max-h-[340px] overflow-y-auto pr-2">
                            @forelse ($subscribedTenants->take(15) as $tenant)
                                <div class="rounded-xl border border-white/10 bg-white/5 p-3">
                                    <p class="text-sm font-semibold text-white">{{ $tenant->name }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ $tenant->registration?->address }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-slate-400">Data dealer berlangganan belum tersedia.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', async () => {
                const mapContainer = document.getElementById('dealer-map');
                if (!mapContainer || typeof window.L === 'undefined') {
                    if (mapContainer) {
                        mapContainer.innerHTML = '<div class="flex h-full items-center justify-center text-sm text-slate-400">Peta gagal dimuat. Silakan refresh halaman.</div>';
                    }
                    return;
                }
                const dealers = @json($subscribedTenants->map(fn ($tenant) => [
                    'name' => $tenant->name,
                    'address' => $tenant->registration?->address,
                ])->values());

                console.log('🗺️ Dealer Map - Total dealers:', dealers.length);

                const map = L.map('dealer-map', {
                    zoomControl: true,
                    scrollWheelZoom: false,
                }).setView([-2.5, 118], 4);

                const tileLayers = [
                    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                        attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
                        maxZoom: 19,
                    }),
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }),
                    L.tileLayer('https://{s}.tile.openstreetmap.de/tiles/osmde/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }),
                ];

                let activeTileIndex = 0;
                let activeTile = null;
                let tileLoadTimeout = null;

                const loadTileLayer = (index) => {
                    if (index >= tileLayers.length) {
                        console.warn('⚠️ Semua tile provider gagal, menggunakan fallback warna');
                        mapContainer.style.background = '#1a2847';
                        return false;
                    }

                    if (activeTile) {
                        try {
                            map.removeLayer(activeTile);
                        } catch (e) {
                            console.warn('Gagal remove layer:', e.message);
                        }
                    }

                    activeTileIndex = index;
                    activeTile = tileLayers[activeTileIndex];
                    
                    console.log(`📍 Mencoba tile provider ${activeTileIndex + 1}/${tileLayers.length}`);

                    let tileLoaded = false;
                    const handleTileLoad = () => {
                        tileLoaded = true;
                        clearTimeout(tileLoadTimeout);
                        console.log(`✅ Tile provider ${activeTileIndex + 1} loaded successfully`);
                    };

                    const handleTileError = () => {
                        console.warn(`❌ Tile provider ${activeTileIndex + 1} failed, switching...`);
                        clearTimeout(tileLoadTimeout);
                        loadTileLayer(activeTileIndex + 1);
                    };

                    activeTile.on('load', handleTileLoad);
                    activeTile.on('tileerror', handleTileError);
                    activeTile.addTo(map);

                    // Timeout fallback - jika tiles tidak loading dalam 3 detik, coba provider berikutnya
                    tileLoadTimeout = setTimeout(() => {
                        if (!tileLoaded) {
                            console.warn(`⏱️ Tile provider ${activeTileIndex + 1} timeout, switching...`);
                            handleTileError();
                        }
                    }, 3000);

                    return true;
                };

                loadTileLayer(0);

                const reflowMap = () => map.invalidateSize({ pan: false, animate: false });
                setTimeout(reflowMap, 100);
                window.addEventListener('load', reflowMap, { once: true });

                const cache = new Map();
                const cityFallback = {
                    jakarta: [-6.2088, 106.8456],
                    bandung: [-6.9175, 107.6191],
                    semarang: [-6.9667, 110.4167],
                    surabaya: [-7.2575, 112.7521],
                    yogyakarta: [-7.7956, 110.3695],
                    solo: [-7.5666, 110.8166],
                    medan: [3.5952, 98.6722],
                    palembang: [-2.9761, 104.7754],
                    pekanbaru: [0.5071, 101.4478],
                    padang: [-0.9471, 100.4172],
                    denpasar: [-8.6705, 115.2126],
                    makassar: [-5.1477, 119.4327],
                    banjarmasin: [-3.3186, 114.5944],
                    pontianak: [-0.0263, 109.3425],
                    balikpapan: [-1.2654, 116.8312],
                    samarinda: [-0.5022, 117.1537],
                    manado: [1.4748, 124.8421],
                    jayapura: [-2.5916, 140.669],
                };

                const provinceFallback = {
                    aceh: [5.55, 95.317],
                    sumatera utara: [3.5952, 98.6722],
                    sumatera barat: [-0.9471, 100.4172],
                    riau: [0.5071, 101.4478],
                    jambi: [-1.6101, 103.6131],
                    sumatera selatan: [-2.9761, 104.7754],
                    lampung: [-5.4292, 105.261],
                    banten: [-6.12, 106.15],
                    jakarta: [-6.2088, 106.8456],
                    jawa barat: [-6.9039, 107.6186],
                    jawa tengah: [-6.9667, 110.4167],
                    diy: [-7.7956, 110.3695],
                    yogyakarta: [-7.7956, 110.3695],
                    jawa timur: [-7.2575, 112.7521],
                    bali: [-8.6705, 115.2126],
                    nusa tenggara barat: [-8.5833, 116.1167],
                    nusa tenggara timur: [-10.1772, 123.607],
                    kalimantan barat: [-0.0263, 109.3425],
                    kalimantan tengah: [-2.21, 113.92],
                    kalimantan selatan: [-3.3186, 114.5944],
                    kalimantan timur: [-0.5022, 117.1537],
                    sulawesi selatan: [-5.1477, 119.4327],
                    sulawesi utara: [1.4748, 124.8421],
                    papua: [-2.5916, 140.669],
                };

                const hashAddressToCoordinate = (address) => {
                    const normalized = (address || 'indonesia').toLowerCase();
                    let hash = 0;
                    for (let i = 0; i < normalized.length; i += 1) {
                        hash = ((hash << 5) - hash) + normalized.charCodeAt(i);
                        hash |= 0;
                    }

                    const seedA = Math.abs(hash % 10000) / 10000;
                    const seedB = Math.abs((hash * 31) % 10000) / 10000;

                    // Indonesia approx bounds: lat -10.8 .. 5.8, lon 95 .. 141
                    const lat = -10.8 + (16.6 * seedA);
                    const lon = 95 + (46 * seedB);

                    return { lat, lon, isFallback: true, isApproximate: true };
                };

                const geocode = async (address) => {
                    if (!address) return hashAddressToCoordinate('indonesia');
                    if (cache.has(address)) return cache.get(address);

                    const normalized = address.toLowerCase();

                    for (const [city, coord] of Object.entries(cityFallback)) {
                        if (normalized.includes(city)) {
                            const fallback = { lat: coord[0], lon: coord[1], isFallback: true };
                            cache.set(address, fallback);
                            return fallback;
                        }
                    }

                    for (const [province, coord] of Object.entries(provinceFallback)) {
                        if (normalized.includes(province)) {
                            const fallback = { lat: coord[0], lon: coord[1], isFallback: true };
                            cache.set(address, fallback);
                            return fallback;
                        }
                    }

                    const approximate = hashAddressToCoordinate(address);
                    cache.set(address, approximate);
                    return approximate;
                };

                const bounds = [];
                let markerCount = 0;

                for (const dealer of dealers) {
                    const result = await geocode(dealer.address);
                    if (!result) continue;

                    const lat = parseFloat(result.lat);
                    const lon = parseFloat(result.lon);
                    if (!Number.isFinite(lat) || !Number.isFinite(lon)) continue;

                    const marker = L.circleMarker([lat, lon], {
                        radius: result.isFallback ? 5 : 7,
                        color: result.isFallback ? '#F59E0B' : '#22D3EE',
                        fillColor: result.isFallback ? '#F59E0B' : '#22D3EE',
                        fillOpacity: 0.75,
                        weight: 2,
                    }).addTo(map);

                    const sourceNote = result.isApproximate
                        ? '<br><small>Lokasi estimasi area Indonesia</small>'
                        : (result.isFallback ? '<br><small>Lokasi estimasi kota/provinsi</small>' : '');
                    const safeName = String(dealer.name || 'Dealer');
                    const safeAddress = String(dealer.address || '-');
                    marker.bindPopup(`<strong>${safeName}</strong><br>${safeAddress}${sourceNote}`);
                    bounds.push([lat, lon]);
                    markerCount++;

                    // Hapus loading indicator setelah marker pertama ditambahkan
                    if (markerCount === 1) {
                        mapContainer.innerHTML = '';
                        console.log('✅ Marker ditambahkan, loading indicator dihapus');
                    }
                }

                console.log(`📍 Total markers added: ${markerCount}`);

                if (bounds.length > 0) {
                    map.fitBounds(bounds, { padding: [24, 24], maxZoom: 6 });
                    console.log('✅ Map fitted to bounds');
                } else {
                    console.warn('⚠️ Tidak ada bounds untuk dealer');
                    mapContainer.innerHTML = '<div class="flex h-full items-center justify-center text-sm text-slate-400">Tidak ada data dealer yang dapat ditampilkan.</div>';
                }
            });
        </script>

        <section id="fitur" class="py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="grid lg:grid-cols-2 gap-16 items-center">
                    <div>
                        <h2 class="text-3xl font-bold text-white mb-6">Website Bisnis Profesional <br>Dalam 5 Menit.</h2>
                        <div class="space-y-8">
                            <div class="flex gap-5">
                                <div class="flex-shrink-0 h-12 w-12 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400 text-lg font-bold">1</div>
                                <div>
                                    <h4 class="text-white font-bold text-lg">Subdomain Otomatis</h4>
                                    <p class="text-sm text-slate-400 mt-2 leading-relaxed">Dapatkan alamat `namatoko.profesionalservis.my.id` secara instan. Pelanggan bisa cek status servis dari HP mereka sendiri.</p>
                                </div>
                            </div>
                            <div class="flex gap-5">
                                <div class="flex-shrink-0 h-12 w-12 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400 text-lg font-bold">2</div>
                                <div>
                                    <h4 class="text-white font-bold text-lg">Cetak Struk & Barcode</h4>
                                    <p class="text-sm text-slate-400 mt-2 leading-relaxed">Support printer thermal bluetooth & USB. Tampil lebih bonafit di depan pelanggan dengan nota digital.</p>
                                </div>
                            </div>
                            <div class="flex gap-5">
                                <div class="flex-shrink-0 h-12 w-12 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-400 text-lg font-bold">3</div>
                                <div>
                                    <h4 class="text-white font-bold text-lg">Laporan Keuangan Otomatis</h4>
                                    <p class="text-sm text-slate-400 mt-2 leading-relaxed">Laba rugi, arus kas, dan stok opname terhitung otomatis setiap ada transaksi.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="relative">
                         <div class="absolute -inset-4 bg-gradient-to-r from-blue-600 to-cyan-400 opacity-20 blur-2xl rounded-[3rem]"></div>
                         <div class="relative rounded-[2rem] bg-[#0F1629] border border-white/10 p-10 overflow-hidden">
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-8 text-center">Sangat Cocok Untuk</p>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-5 rounded-2xl bg-white/5 border border-white/5 text-center hover:bg-white/10 transition cursor-default group">
                                    <div class="text-3xl mb-3 group-hover:scale-110 transition duration-300">📱</div>
                                    <p class="font-semibold text-white">Servis HP</p>
                                </div>
                                <div class="p-5 rounded-2xl bg-white/5 border border-white/5 text-center hover:bg-white/10 transition cursor-default group">
                                    <div class="text-3xl mb-3 group-hover:scale-110 transition duration-300">💻</div>
                                    <p class="font-semibold text-white">Servis Laptop</p>
                                </div>
                                <div class="p-5 rounded-2xl bg-white/5 border border-white/5 text-center hover:bg-white/10 transition cursor-default group">
                                    <div class="text-3xl mb-3 group-hover:scale-110 transition duration-300">📷</div>
                                    <p class="font-semibold text-white">Kamera & TV</p>
                                </div>
                                <div class="p-5 rounded-2xl bg-white/5 border border-white/5 text-center hover:bg-white/10 transition cursor-default group">
                                    <div class="text-3xl mb-3 group-hover:scale-110 transition duration-300">🛍️</div>
                                    <p class="font-semibold text-white">Toko Ritel</p>
                                </div>
                            </div>
                         </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="harga" class="py-24 bg-[#0F1629] border-y border-white/5">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="text-center mb-16">
                    <h2 class="text-3xl font-bold text-white">Investasi Kecil, Dampak Besar</h2>
                    <p class="mt-4 text-slate-400">Harga transparan, sudah termasuk hosting, domain, dan maintenance.</p>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8 max-w-6xl mx-auto items-start">
                    @foreach ($plans as $index => $plan)
                    <div class="relative flex flex-col p-8 rounded-3xl border transition duration-300 hover:-translate-y-2
                        {{ $index == 2 ? 'border-blue-500 bg-[#0B1120] shadow-2xl shadow-blue-900/20 z-10 scale-105' : 'border-white/10 bg-[#0B1120]/50' }}">
                        
                        @if($index == 2)
                            <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-gradient-to-r from-blue-600 to-cyan-500 text-white px-4 py-1 rounded-full text-xs font-bold tracking-wide uppercase shadow-lg">
                                Paling Populer
                            </div>
                        @endif
                        
                        <div class="mb-4">
                            <h3 class="text-xl font-bold text-white">{{ $plan->name }}</h3>
                            <p class="text-slate-400 text-xs mt-1 uppercase tracking-wider">{{ $plan->billing_cycle }}</p>
                        </div>
                        
                        <div class="mb-6">
                            @if ($plan->has_discount)
                                <p class="text-sm text-slate-400 line-through">Rp {{ number_format($plan->price, 0, ',', '.') }}</p>
                                <div class="flex items-center gap-3">
                                    <span class="text-4xl font-bold text-white">Rp {{ number_format($plan->discounted_price, 0, ',', '.') }}</span>
                                    <span class="rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-300">-{{ rtrim(rtrim(number_format((float) $plan->discount_percentage, 2, '.', ''), '0'), '.') }}%</span>
                                </div>
                            @else
                                <div class="flex items-baseline gap-1">
                                    <span class="text-4xl font-bold text-white">Rp {{ number_format($plan->price, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        <ul class="space-y-4 mb-8 flex-1">
                            @forelse ($plan->feature_labels ?? ['Unlimited Transaksi', 'Laporan Keuangan', 'Support Prioritas'] as $feature)
                                <li class="flex items-start gap-3 text-sm text-slate-300">
                                    <div class="flex-shrink-0 h-5 w-5 rounded-full bg-emerald-500/20 flex items-center justify-center">
                                        <svg class="h-3 w-3 text-emerald-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                                    </div>
                                    {{ $feature }}
                                </li>
                            @empty
                                <li class="text-slate-500 italic text-sm">Fitur lengkap tersedia</li>
                            @endforelse
                        </ul>

                        <a href="#daftar" data-select-plan="{{ $plan->id }}" class="block w-full py-4 px-6 rounded-xl text-center text-sm font-bold transition shadow-lg
                            {{ $index == 2 ? 'bg-blue-600 text-white hover:bg-blue-500 shadow-blue-600/20' : 'bg-white/10 text-white hover:bg-white/20' }}">
                            Pilih Paket Ini
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="daftar" class="py-24 relative overflow-hidden">
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[600px] h-[600px] bg-blue-600/10 blur-[120px] rounded-full pointer-events-none"></div>

            <div class="mx-auto max-w-4xl px-6 relative z-10">
                <div class="rounded-[2.5rem] border border-white/10 bg-[#131B2E]/80 backdrop-blur-xl p-8 md:p-12 shadow-2xl">
                    <div class="text-center mb-10">
                        <p class="text-blue-400 font-bold tracking-widest text-xs uppercase mb-2">Pendaftaran Mitra Baru</p>
                        <h2 class="text-3xl font-bold text-white">Mulai Era Digital Bisnis Anda</h2>
                        <p class="mt-3 text-slate-400">Isi formulir di bawah. Sistem akan aktif otomatis setelah verifikasi pembayaran.</p>
                    </div>

                    @if (session('success'))
                        <div class="mb-8 flex items-center gap-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-5 text-emerald-200 animate-fade-in-up">
                            <div class="h-10 w-10 rounded-full bg-emerald-500/20 flex items-center justify-center flex-shrink-0">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-white">Berhasil!</h4>
                                <p class="text-sm mt-1 opacity-90">{{ session('success') }}</p>
                                @if (session('payment_url'))
                                    <a href="{{ session('payment_url') }}" target="_blank" class="mt-3 inline-flex rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-500">
                                        Lanjutkan Pembayaran Midtrans
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    <form id="tenant-registration-form" method="POST" action="{{ route('tenant-registrations.store') }}" enctype="multipart/form-data" class="space-y-8">
                        @csrf
                        <input type="hidden" name="landing_visit_id" value="{{ $landingVisit->id ?? '' }}">
                        
                        <div class="space-y-5">
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-3 border-b border-white/5 pb-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">1</span>
                                Identitas Bisnis
                            </h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Nama Toko/Usaha</label>
                                    <input type="text" name="name" value="{{ old('name') }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 placeholder-slate-600 transition outline-none" placeholder="Contoh: Maju Jaya Cell" required>
                                    @error('name')<p class="mt-2 text-xs text-red-400 flex items-center gap-1"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Domain Toko (Subdomain)</label>
                                    <div class="flex rounded-xl border border-white/10 bg-[#0B1120] focus-within:border-blue-500 focus-within:ring-1 focus-within:ring-blue-500 transition overflow-hidden">
                                        <input type="text" name="subdomain" value="{{ old('subdomain') }}" class="w-full bg-transparent px-4 py-3.5 text-sm text-white focus:outline-none placeholder-slate-600" placeholder="namatoko" required>
                                        <div class="flex items-center bg-white/5 px-4 text-xs font-medium text-slate-400 border-l border-white/10">
                                            .profesionalservis.my.id
                                        </div>
                                    </div>
                                    <p class="mt-2 text-[10px] text-slate-500 ml-1">*Gunakan huruf kecil tanpa spasi.</p>
                                    @error('subdomain')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-3 border-b border-white/5 pb-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">2</span>
                                Data Pemilik (Admin)
                            </h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Nama Lengkap</label>
                                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Nomor WhatsApp</label>
                                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" placeholder="0812..." required>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Alamat</label>
                                    <textarea name="address" rows="3" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" placeholder="Alamat lengkap usaha">{{ old('address') }}</textarea>
                                    @error('address')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Email (Untuk Login)</label>
                                    <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" required>
                                    @error('email')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Password</label>
                                    <input type="password" name="password" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" required>
                                    @error('password')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Ulangi Password</label>
                                    <input type="password" name="password_confirmation" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" required>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-blue-900/10 border border-blue-500/20 p-6 space-y-5">
                            <h3 class="text-sm font-bold text-blue-300 uppercase tracking-wider flex items-center gap-3 border-b border-blue-500/20 pb-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-500 text-[10px] text-white">3</span>
                                Pembayaran
                            </h3>
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Pilih Paket</label>
                                    <select id="plan_id" name="plan_id" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none appearance-none cursor-pointer" required>
                                        <option value="">-- Pilih Paket Berlangganan --</option>
                                        @foreach ($plans as $plan)
                                            <option
                                                value="{{ $plan->id }}"
                                                data-price="{{ (int) round((float) $plan->discounted_price) }}"
                                                data-original-price="{{ (int) round((float) $plan->price) }}"
                                                data-discount-percentage="{{ (float) ($plan->discount_percentage ?? 0) }}"
                                                @selected(old('plan_id') == $plan->id)
                                            >
                                                {{ $plan->name }} - Rp {{ number_format($plan->discounted_price, 0, ',', '.') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('plan_id')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Metode Bayar</label>
                                    <input type="text" value="Midtrans Payment Gateway" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white/90 focus:outline-none" readonly>
                                    <input type="hidden" name="payment_method" value="midtrans">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Kode Voucher (Opsional)</label>
                                    <div class="flex gap-2">
                                        <input id="voucher_code" name="voucher_code" type="text" value="{{ old('voucher_code') }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" placeholder="Contoh: FREE3BULAN">
                                        <button id="check-voucher-button" type="button" class="rounded-xl border border-blue-400/40 bg-blue-500/20 px-4 py-3 text-xs font-semibold text-blue-100 hover:bg-blue-500/30">Cek Voucher</button>
                                    </div>
                                    <input type="hidden" id="voucher_valid" name="voucher_valid" value="0">
                                    <p id="voucher-message" class="mt-2 text-xs text-slate-400"></p>
                                    @error('voucher_code')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Kode Referral (Opsional)</label>
                                    <input id="referral_code" name="referral_code" type="text" value="{{ old('referral_code', request('ref')) }}" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition outline-none" placeholder="Kode referral tenant">
                                    @error('referral_code')<p class="mt-2 text-xs text-red-400">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-400 mb-2 ml-1">Harga Total</label>
                                    <input id="total_price_display" type="text" value="Pilih paket terlebih dahulu" class="w-full rounded-xl border border-white/10 bg-[#0B1120] px-4 py-3.5 text-sm text-white/90 focus:outline-none" readonly>
                                    <p id="total_price_original_display" class="mt-2 text-xs text-slate-400"></p>
                                </div>
                                <div class="md:col-span-2">
                                    <div class="rounded-xl border border-blue-500/20 bg-blue-900/10 p-4 text-xs text-slate-300">
                                        <p class="text-[11px] font-semibold uppercase tracking-widest text-blue-300 mb-2">Pembayaran Otomatis Midtrans</p>
                                        <p class="text-sm text-slate-300 leading-relaxed">Setelah klik <strong class="text-white">Aktifkan Sistem Sekarang</strong>, Anda akan diarahkan ke halaman Midtrans untuk menyelesaikan pembayaran dengan metode yang tersedia (VA, e-wallet, QRIS, kartu, dll).</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="registration-general-error" class="hidden rounded-xl border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-200"></div>

                        <div class="flex items-start gap-3 pt-2">
                            <input type="checkbox" name="agreement" id="agreement" value="1" class="mt-1 h-4 w-4 rounded border-white/20 bg-[#0B1120] text-blue-600 focus:ring-blue-500 focus:ring-offset-0" required>
                            <label for="agreement" class="text-xs text-slate-400 leading-relaxed cursor-pointer select-none">
                                Saya setuju data di atas adalah benar dan sesuai. Saya memahami bahwa akun akan diaktifkan otomatis setelah pembayaran Midtrans terverifikasi.
                            </label>
                        </div>

                        <button id="tenant-registration-submit" type="submit" class="group relative w-full overflow-hidden rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-8 py-4 text-base font-bold text-white shadow-lg shadow-blue-500/25 transition hover:scale-[1.01] hover:shadow-blue-500/40 disabled:cursor-not-allowed disabled:opacity-70 disabled:hover:scale-100 disabled:hover:shadow-blue-500/25">
                            <span id="tenant-registration-submit-label" class="relative z-10 flex items-center justify-center gap-2">
                                Aktifkan Sistem Sekarang
                                <svg class="w-5 h-5 transition transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                            </span>
                            <div class="absolute inset-0 bg-white/20 opacity-0 transition group-hover:opacity-100"></div>
                        </button>
                    </form>
                </div>
            </div>
        </section>

    </main>

    <footer class="border-t border-white/5 bg-[#0B1120] py-12">
        <div class="mx-auto max-w-7xl px-6 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-2">
                 <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-tr from-blue-600 to-cyan-400 text-white shadow-lg shadow-blue-500/20">
                    <span class="font-bold text-xs">PD</span>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-300">{{ config('app.name') }}</p>
                    <p class="text-xs text-slate-500">0812-2636-362 · Jl. Sultan Fatah No 3A Kab. Demak</p>
                </div>
            </div>
            <p class="text-xs text-slate-500">&copy; {{ date('Y') }}. Dibuat dengan sepenuh hati untuk pejuang bisnis.</p>
        </div>
    </footer>

    <script>
        const planSelect = document.getElementById('plan_id');
        const totalPriceDisplay = document.getElementById('total_price_display');
        const totalPriceOriginalDisplay = document.getElementById('total_price_original_display');
        const registrationForm = document.getElementById('tenant-registration-form');
        const voucherCodeInput = document.getElementById('voucher_code');
        const submitButton = document.getElementById('tenant-registration-submit');
        const submitLabel = document.getElementById('tenant-registration-submit-label');
        const generalErrorBox = document.getElementById('registration-general-error');
        const checkVoucherButton = document.getElementById('check-voucher-button');
        const voucherMessage = document.getElementById('voucher-message');
        const voucherValidInput = document.getElementById('voucher_valid');
        let voucherState = { valid: false };

        const salesAiForm = document.getElementById('sales-ai-diagnosis-form');
        const salesAiSubmit = document.getElementById('sales-ai-submit');
        const salesAiSubmitLabel = document.getElementById('sales-ai-submit-label');
        const salesAiError = document.getElementById('sales-ai-error');
        const salesAiResult = document.getElementById('sales-ai-result');
        const salesAiScore = document.getElementById('sales-ai-score');
        const salesAiPlan = document.getElementById('sales-ai-plan');
        const salesAiSummary = document.getElementById('sales-ai-summary');
        const salesAiPainPoints = document.getElementById('sales-ai-pain-points');
        const salesAiFeatures = document.getElementById('sales-ai-features');
        const salesAiReason = document.getElementById('sales-ai-reason');
        const salesAiCta = document.getElementById('sales-ai-cta');

        const renderSalesAiList = (target, items) => {
            if (!target) return;
            target.innerHTML = '';
            (Array.isArray(items) ? items : []).forEach((item) => {
                const li = document.createElement('li');
                li.className = 'flex gap-2';
                li.innerHTML = '<span class="text-emerald-300">✓</span><span></span>';
                li.querySelector('span:last-child').textContent = item;
                target.appendChild(li);
            });
        };

        const showSalesAiError = (message) => {
            if (!salesAiError) return;
            salesAiError.textContent = message;
            salesAiError.classList.remove('hidden');
        };

        const hideSalesAiError = () => {
            if (!salesAiError) return;
            salesAiError.textContent = '';
            salesAiError.classList.add('hidden');
        };

        if (salesAiForm) {
            salesAiForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                hideSalesAiError();
                if (salesAiResult) salesAiResult.classList.add('hidden');
                if (salesAiSubmit) salesAiSubmit.disabled = true;
                if (salesAiSubmitLabel) salesAiSubmitLabel.textContent = 'Menganalisis kebutuhan...';

                try {
                    const response = await fetch("{{ route('sales-ai.diagnose') }}", {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: new FormData(salesAiForm),
                    });
                    const payload = await response.json();
                    if (!response.ok) {
                        const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                        throw new Error(firstError || payload?.message || 'Diagnosis gagal dibuat. Silakan cek data dan coba lagi.');
                    }

                    const data = payload.data || {};
                    if (salesAiScore) salesAiScore.textContent = data.score ?? 0;
                    if (salesAiPlan) salesAiPlan.textContent = data.recommended_plan_name ? `Rekomendasi: ${data.recommended_plan_name}` : 'Paket fleksibel';
                    if (salesAiSummary) salesAiSummary.textContent = data.summary || '';
                    if (salesAiReason) salesAiReason.textContent = data.reason || '';
                    renderSalesAiList(salesAiPainPoints, data.pain_points);
                    renderSalesAiList(salesAiFeatures, data.recommended_features);

                    if (salesAiCta) {
                        salesAiCta.dataset.recommendedPlanId = data.recommended_plan_id || '';
                        salesAiCta.textContent = data.recommended_plan_name
                            ? `Lanjutkan Daftar dengan Paket ${data.recommended_plan_name}`
                            : 'Lanjutkan Daftar Sekarang';
                    }

                    if (salesAiResult) {
                        salesAiResult.classList.remove('hidden');
                        salesAiResult.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } catch (error) {
                    showSalesAiError(error?.message || 'Terjadi kendala saat membuat diagnosis. Silakan coba lagi.');
                } finally {
                    if (salesAiSubmit) salesAiSubmit.disabled = false;
                    if (salesAiSubmitLabel) salesAiSubmitLabel.textContent = 'Cek Kebutuhan Bisnis Saya';
                }
            });
        }

        salesAiCta?.addEventListener('click', () => {
            const planId = salesAiCta.dataset.recommendedPlanId;
            if (planId && planSelect) {
                planSelect.value = String(planId);
                planSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (salesAiForm && registrationForm) {
                const diagnosisData = new FormData(salesAiForm);
                const mappings = {
                    business_name: 'name',
                    name: 'admin_name',
                    phone: 'phone',
                    email: 'email',
                };

                Object.entries(mappings).forEach(([from, to]) => {
                    const value = diagnosisData.get(from);
                    const target = registrationForm.querySelector(`[name="${to}"]`);
                    if (target && value && !target.value) {
                        target.value = value;
                    }
                });
            }
        });

        if (planSelect && totalPriceDisplay) {
            const updateTotalPrice = () => {
                const selected = planSelect.options[planSelect.selectedIndex];
                const price = Number(selected?.dataset?.price || 0);
                const originalPrice = Number(selected?.dataset?.originalPrice || 0);
                const discountPercentage = Number(selected?.dataset?.discountPercentage || 0);

                if (! price) {
                    totalPriceDisplay.value = 'Pilih paket terlebih dahulu';
                    if (totalPriceOriginalDisplay) {
                        totalPriceOriginalDisplay.textContent = '';
                    }
                    return;
                }

                if (voucherState.valid) {
                    totalPriceDisplay.value = new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        maximumFractionDigits: 0,
                    }).format(0);

                    if (totalPriceOriginalDisplay) {
                        totalPriceOriginalDisplay.textContent = 'Voucher valid, total pembayaran menjadi Rp 0.';
                    }

                    return;
                }

                totalPriceDisplay.value = new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0,
                }).format(price);

                if (totalPriceOriginalDisplay) {
                    if (discountPercentage > 0 && originalPrice > price) {
                        totalPriceOriginalDisplay.innerHTML = `Harga normal <span class="line-through">${new Intl.NumberFormat('id-ID', {
                            style: 'currency',
                            currency: 'IDR',
                            maximumFractionDigits: 0,
                        }).format(originalPrice)}</span> (Diskon ${discountPercentage}%)`;
                    } else {
                        totalPriceOriginalDisplay.textContent = '';
                    }
                }
            };

            const resetVoucherState = () => {
                voucherState = { valid: false };
                if (voucherValidInput) voucherValidInput.value = '0';
                if (voucherMessage) {
                    voucherMessage.textContent = '';
                    voucherMessage.className = 'mt-2 text-xs text-slate-400';
                }
                updateTotalPrice();
            };

            const selectPlan = (planId) => {
                if (!planId) {
                    return;
                }

                const hasOption = Array.from(planSelect.options).some((option) => option.value === String(planId));
                if (!hasOption) {
                    return;
                }

                planSelect.value = String(planId);
                updateTotalPrice();
            };

            document.querySelectorAll('[data-select-plan]').forEach((element) => {
                element.addEventListener('click', () => {
                    selectPlan(element.getAttribute('data-select-plan'));
                });
            });

            const planFromQuery = new URLSearchParams(window.location.search).get('plan_id');
            if (planFromQuery && !planSelect.value) {
                selectPlan(planFromQuery);
            }

            planSelect.addEventListener('change', resetVoucherState);
            voucherCodeInput?.addEventListener('input', resetVoucherState);

            checkVoucherButton?.addEventListener('click', async () => {
                const kodeVoucher = voucherCodeInput?.value?.trim();
                const paketId = planSelect?.value;

                if (!paketId) {
                    resetVoucherState();
                    if (voucherMessage) {
                        voucherMessage.textContent = 'Pilih paket terlebih dahulu.';
                        voucherMessage.className = 'mt-2 text-xs text-red-400';
                    }
                    return;
                }

                if (!kodeVoucher) {
                    resetVoucherState();
                    if (voucherMessage) {
                        voucherMessage.textContent = 'Masukkan kode voucher terlebih dahulu.';
                        voucherMessage.className = 'mt-2 text-xs text-red-400';
                    }
                    return;
                }

                checkVoucherButton.disabled = true;
                checkVoucherButton.textContent = 'Mengecek...';

                try {
                    const formData = new FormData();
                    formData.append('kode_voucher', kodeVoucher);
                    formData.append('paket_id', paketId);
                    formData.append('_token', "{{ csrf_token() }}");

                    const response = await fetch("{{ route('tenant-registrations.check-voucher') }}", {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: formData,
                    });

                    const data = await response.json();
                    if (data?.valid) {
                        voucherState = { valid: true, data };
                        if (voucherValidInput) voucherValidInput.value = '1';
                        if (voucherMessage) {
                            voucherMessage.textContent = data.message || 'Voucher berhasil digunakan. Total pembayaran menjadi Rp 0.';
                            voucherMessage.className = 'mt-2 text-xs text-green-400';
                        }
                    } else {
                        resetVoucherState();
                        if (voucherMessage) {
                            voucherMessage.textContent = data?.message || 'Voucher tidak valid atau tidak dapat digunakan.';
                            voucherMessage.className = 'mt-2 text-xs text-red-400';
                        }
                    }
                } catch (_) {
                    resetVoucherState();
                    if (voucherMessage) {
                        voucherMessage.textContent = 'Gagal mengecek voucher. Silakan coba lagi.';
                        voucherMessage.className = 'mt-2 text-xs text-red-400';
                    }
                } finally {
                    checkVoucherButton.disabled = false;
                    checkVoucherButton.textContent = 'Cek Voucher';
                    updateTotalPrice();
                }
            });
            updateTotalPrice();
        }

        const defaultSubmitLabel = submitLabel ? submitLabel.innerHTML : '';

        const setSubmittingState = (isSubmitting) => {
            if (!submitButton || !submitLabel) {
                return;
            }

            submitButton.disabled = isSubmitting;
            submitLabel.innerHTML = isSubmitting
                ? 'Memproses, mohon tunggu...'
                : defaultSubmitLabel;
        };

        const showGeneralError = (message) => {
            if (!generalErrorBox) {
                return;
            }

            generalErrorBox.textContent = message;
            generalErrorBox.classList.remove('hidden');
        };

        const hideGeneralError = () => {
            if (!generalErrorBox) {
                return;
            }

            generalErrorBox.classList.add('hidden');
            generalErrorBox.textContent = '';
        };

        if (registrationForm) {
            registrationForm.addEventListener('submit', async (event) => {
                hideGeneralError();

                if (!window.snap) {
                    return;
                }

                event.preventDefault();
                setSubmittingState(true);

                try {
                    const formData = new FormData(registrationForm);
                    const response = await fetch("{{ route('api.tenant-registrations.store-snap') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data?.message || 'Pendaftaran gagal diproses.');
                    }

                    if (data?.snap_token) {
                        window.snap.pay(data.snap_token, {
                            onSuccess: () => {
                                window.location.href = "{{ route('tenant-registrations.payment-finish') }}?order_id=" + encodeURIComponent(data.order_id || '');
                            },
                            onPending: () => {
                                window.location.href = "{{ route('tenant-registrations.payment-finish') }}?order_id=" + encodeURIComponent(data.order_id || '');
                            },
                            onError: () => {
                                window.location.href = "{{ route('tenant-registrations.payment-finish') }}?order_id=" + encodeURIComponent(data.order_id || '');
                            },
                            onClose: () => {
                                setSubmittingState(false);
                                showGeneralError('Pembayaran belum diselesaikan. Silakan lanjutkan pembayaran untuk mengaktifkan sistem.');
                            },
                        });

                        return;
                    }

                    if (data?.is_free_voucher && data?.finish_url) {
                        window.location.href = data.finish_url;
                        return;
                    }

                    if (data?.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }

                    throw new Error('Transaksi tidak memiliki tujuan lanjutan. Silakan hubungi admin.');
                } catch (error) {
                    showGeneralError(error?.message || 'Terjadi kendala saat memproses pendaftaran. Silakan coba lagi.');
                    setSubmittingState(false);
                }
            });
        }
    </script>
</body>
</html>
