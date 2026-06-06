<x-app-layout title="Landing Growth & SEO">
    @php
        $shouldSyncSeoEditForm = ! $errors->any();
        $seoFormValues = session('optimized_seo_form') ?: [
            'meta_title' => $seoSetting->meta_title,
            'meta_description' => $seoSetting->meta_description,
            'keywords' => collect($seoSetting->keywords)->implode(', '),
            'hero_badge' => $seoSetting->hero_badge,
            'hero_cta' => $seoSetting->hero_cta,
            'canonical_url' => $seoSetting->canonical_url,
            'og_image' => $seoSetting->og_image,
        ];
    @endphp
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Landing Growth & SEO</h1>
            <p class="text-gray-600">Pantau pengunjung landing page central, konversi langganan, dan aktifkan optimisasi SEO otomatis berbasis AI.</p>
        </div>
        <form method="GET" action="{{ route('landing-growth.index') }}" class="flex items-center gap-2">
            <select name="days" class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                @foreach ([7, 14, 30, 60, 90] as $option)
                    <option value="{{ $option }}" @selected($days === $option)>{{ $option }} hari</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
        </form>
    </div>

    @if (session('success'))
        <div class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 flex items-center justify-end">
        <span id="landing-growth-realtime-status" class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu koneksi realtime...</span>
    </div>

    <div class="mt-3 grid gap-4 md:grid-cols-4" data-landing-growth-days="{{ $days }}">
        <div class="rounded-2xl border border-blue-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Total Kunjungan</p>
            <p class="mt-2 text-3xl font-extrabold text-blue-900" data-landing-metric="total_visits">{{ number_format($metrics['total_visits'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-cyan-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Pengunjung Unik</p>
            <p class="mt-2 text-3xl font-extrabold text-cyan-900" data-landing-metric="unique_visitors">{{ number_format($metrics['unique_visitors'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Calon Tenant Daftar</p>
            <p class="mt-2 text-3xl font-extrabold text-emerald-900" data-landing-metric="conversions">{{ number_format($metrics['conversions'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Rasio Konversi</p>
            <p class="mt-2 text-3xl font-extrabold text-amber-900" data-landing-metric="conversion_rate">{{ number_format($metrics['conversion_rate'], 2, ',', '.') }}%</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Performa Harian</h2>
                    <p class="text-sm text-gray-500">Kunjungan, visitor unik, dan pendaftaran tenant dari landing.</p>
                </div>
            </div>
            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600">Tanggal</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">Visit</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">Visitor</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">Daftar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($metrics['daily'] as $row)
                            <tr>
                                <td class="px-4 py-3 text-gray-700">{{ \Carbon\Carbon::parse($row->date)->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ number_format($row->visits, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ number_format($row->visitors, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($row->conversions, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada kunjungan landing.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Sumber Traffic</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($metrics['sources'] as $source)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-gray-700">{{ $source->source }}</span>
                                <span class="text-gray-500">{{ number_format($source->visits, 0, ',', '.') }} visit</span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100">
                                <div class="h-2 rounded-full bg-blue-500" style="width: {{ $metrics['total_visits'] > 0 ? min(100, ($source->visits / $metrics['total_visits']) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada data UTM/referral.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Perangkat</h2>
                <div class="mt-4 space-y-2">
                    @forelse ($metrics['devices'] as $device)
                        <div class="flex justify-between rounded-lg bg-gray-50 px-3 py-2 text-sm">
                            <span class="font-medium capitalize text-gray-700">{{ $device->device }}</span>
                            <span class="text-gray-500">{{ number_format($device->visits, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada data perangkat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">SEO Aktif</h2>
                    <p class="text-sm text-gray-500">Meta tag landing page central otomatis memakai konfigurasi ini.</p>
                </div>
                <form method="POST" action="{{ route('landing-growth.seo.optimize') }}" data-confirm="Buat ulang SEO otomatis dengan AI dari data traffic terbaru dan rekomendasi optimisasi paling efektif?">
                    @csrf
                    <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Optimisasi AI Otomatis</button>
                </form>
            </div>
            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="font-semibold text-gray-700">Title</dt>
                    <dd class="mt-1 text-gray-600">{{ $seoSetting->meta_title }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Description</dt>
                    <dd class="mt-1 text-gray-600">{{ $seoSetting->meta_description }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Keyword</dt>
                    <dd class="mt-1 text-gray-600">{{ collect($seoSetting->keywords)->implode(', ') ?: '-' }}</dd>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-gray-700">Hero Badge</dt>
                        <dd class="mt-1 text-gray-600">{{ $seoSetting->hero_badge ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-700">CTA Utama</dt>
                        <dd class="mt-1 text-gray-600">{{ $seoSetting->hero_cta ?: '-' }}</dd>
                    </div>
                </div>
                <div>
                    <dt class="font-semibold text-gray-700">Catatan Optimisasi AI</dt>
                    <dd class="mt-1 space-y-2 text-gray-600">
                        @php
                            $optimizationLabels = [
                                'ai_source' => 'Sumber AI',
                                'effectiveness_score' => 'Skor Efektivitas',
                                'latest_check' => 'Cek Optimisasi Terbaru',
                                'traffic_signal' => 'Sinyal Traffic',
                                'recommendation' => 'Rekomendasi Utama',
                                'why_effective' => 'Alasan Efektif',
                                'next_experiment' => 'Eksperimen Berikutnya',
                            ];
                        @endphp
                        @foreach (collect($seoSetting->optimization_notes) as $key => $note)
                            <p>
                                <span class="font-semibold text-gray-700">{{ $optimizationLabels[$key] ?? \Illuminate\Support\Str::headline($key) }}:</span>
                                {{ is_numeric($note) && $key === 'effectiveness_score' ? $note . '/100' : $note }}
                            </p>
                        @endforeach
                    </dd>
                </div>
            </dl>
        </div>

        <form method="POST" action="{{ route('landing-growth.seo.update') }}" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm" data-seo-edit-form autocomplete="off">
            @csrf
            <h2 class="text-lg font-semibold text-gray-900">Ubah SEO & CTA</h2>
            <p class="text-sm text-gray-500">Gunakan jika ingin override hasil optimisasi otomatis.</p>
            <div class="mt-5 space-y-4">
                <div>
                    <label class="text-sm font-semibold text-gray-700" for="meta_title">Meta Title</label>
                    <input id="meta_title" name="meta_title" value="{{ old('meta_title', $seoFormValues['meta_title']) }}" maxlength="70" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700" for="meta_description">Meta Description</label>
                    <textarea id="meta_description" name="meta_description" rows="3" maxlength="170" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old('meta_description', $seoFormValues['meta_description']) }}</textarea>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700" for="keywords">Keywords (pisahkan koma)</label>
                    <input id="keywords" name="keywords" value="{{ old('keywords', $seoFormValues['keywords']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="hero_badge">Hero Badge</label>
                        <input id="hero_badge" name="hero_badge" value="{{ old('hero_badge', $seoFormValues['hero_badge']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="hero_cta">CTA Utama</label>
                        <input id="hero_cta" name="hero_cta" value="{{ old('hero_cta', $seoFormValues['hero_cta']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700" for="canonical_url">Canonical URL</label>
                    <input id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $seoFormValues['canonical_url']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-sm font-semibold text-gray-700" for="og_image">OG Image URL</label>
                    <input id="og_image" name="og_image" value="{{ old('og_image', $seoFormValues['og_image']) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="flex justify-end">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan SEO</button>
                </div>
            </div>
        </form>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-6 py-4">
            <h2 class="text-lg font-semibold text-gray-900">Kunjungan Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Waktu</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Source</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Perangkat</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Paket</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Konversi</th>
                    </tr>
                </thead>
                <tbody id="landing-growth-recent-visits" class="divide-y divide-gray-100">
                    @forelse ($recentVisits as $visit)
                        <tr data-landing-visit-row="{{ $visit->id }}">
                            <td class="px-4 py-3 text-gray-700">{{ $visit->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $visit->utm_source ?: 'direct' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $visit->device_type }} / {{ $visit->browser }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $visit->plan?->name ?: '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">
                                @if ($visit->registration)
                                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">{{ $visit->registration->name }}</span>
                                @else
                                    <span class="text-gray-400">Belum daftar</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr data-landing-empty-row><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada kunjungan landing.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">
            {{ $recentVisits->links() }}
        </div>
    </div>

    <script>
        (() => {
            const currentDays = @json((string) $days);
            const numberFormatter = new Intl.NumberFormat('id-ID');
            const decimalFormatter = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const statusEl = document.getElementById('landing-growth-realtime-status');
            const recentTable = document.getElementById('landing-growth-recent-visits');
            const optimizedSeoFormValues = @json($seoFormValues);
            const shouldSyncSeoEditForm = @json($shouldSyncSeoEditForm);

            const syncSeoEditForm = () => {
                if (!shouldSyncSeoEditForm) return;

                const form = document.querySelector('[data-seo-edit-form]');
                if (!form) return;

                Object.entries(optimizedSeoFormValues || {}).forEach(([name, value]) => {
                    const field = form.elements.namedItem(name);
                    if (!field || value === null || value === undefined) return;

                    field.value = value;
                });
            };

            syncSeoEditForm();
            window.addEventListener('pageshow', syncSeoEditForm);

            const setStatus = (label, tone = 'success') => {
                if (!statusEl) return;

                const tones = {
                    success: 'bg-emerald-50 text-emerald-700',
                    warning: 'bg-amber-50 text-amber-700',
                    danger: 'bg-red-50 text-red-700',
                };

                statusEl.className = `rounded-full px-3 py-1 text-xs font-semibold ${tones[tone] ?? tones.success}`;
                statusEl.textContent = label;
            };

            const updateMetric = (name, value) => {
                const target = document.querySelector(`[data-landing-metric="${name}"]`);
                if (!target) return;

                target.textContent = name === 'conversion_rate'
                    ? `${decimalFormatter.format(Number(value || 0))}%`
                    : numberFormatter.format(Number(value || 0));
            };

            const conversionCell = (visit) => {
                if (visit.registration_name) {
                    return `<span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">${escapeHtml(visit.registration_name)}</span>`;
                }

                return '<span class="text-gray-400">Belum daftar</span>';
            };

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            }[char]));

            const renderVisitRow = (visit) => {
                const row = document.createElement('tr');
                row.dataset.landingVisitRow = visit.id;
                row.className = 'bg-blue-50/60 transition-colors duration-700';
                row.innerHTML = `
                    <td class="px-4 py-3 text-gray-700">${escapeHtml(visit.created_at_label)}</td>
                    <td class="px-4 py-3 text-gray-700">${escapeHtml(visit.source || 'direct')}</td>
                    <td class="px-4 py-3 text-gray-700">${escapeHtml(visit.device_type || 'unknown')} / ${escapeHtml(visit.browser || 'Lainnya')}</td>
                    <td class="px-4 py-3 text-gray-700">${escapeHtml(visit.plan_name || '-')}</td>
                    <td class="px-4 py-3 text-gray-700">${conversionCell(visit)}</td>
                `;

                window.setTimeout(() => row.classList.remove('bg-blue-50/60'), 1200);

                return row;
            };

            const upsertRecentVisit = (visit) => {
                if (!recentTable || !visit?.id) return;

                recentTable.querySelector('[data-landing-empty-row]')?.remove();

                const existing = recentTable.querySelector(`[data-landing-visit-row="${visit.id}"]`);
                const row = renderVisitRow(visit);

                if (existing) {
                    existing.replaceWith(row);
                    return;
                }

                recentTable.prepend(row);

                while (recentTable.querySelectorAll('[data-landing-visit-row]').length > 15) {
                    recentTable.querySelector('[data-landing-visit-row]:last-child')?.remove();
                }
            };

            window.addEventListener('landing-growth-updated', (event) => {
                const payload = event.detail || {};
                const metrics = payload.metrics_by_days?.[currentDays] || payload.metrics_by_days?.[Number(currentDays)];

                if (metrics) {
                    updateMetric('total_visits', metrics.total_visits);
                    updateMetric('unique_visitors', metrics.unique_visitors);
                    updateMetric('conversions', metrics.conversions);
                    updateMetric('conversion_rate', metrics.conversion_rate);
                }

                upsertRecentVisit(payload.visit);
                setStatus(payload.type === 'visit.converted' ? 'Konversi landing diperbarui realtime' : 'Kunjungan baru diterima realtime');
            });

            window.addEventListener('ws-connection-status', (event) => {
                const detail = event.detail || {};

                if (detail.state === 'connected') {
                    setStatus('Realtime kunjungan aktif');
                    return;
                }

                setStatus(detail.label || 'Realtime belum terhubung', detail.tone || 'warning');
            });
        })();
    </script>

</x-app-layout>
