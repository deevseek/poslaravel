<x-app-layout title="Pengaturan">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pengaturan</h1>
            <p class="text-gray-600">Sesuaikan identitas toko.</p>
        </div>
    </div>


    @if (isset($tenant) && $tenant)
        @php
            $isExpired = $subscription?->end_date ? $subscription->end_date->isPast() : true;
        @endphp
        <div class="mt-6 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Status Langganan</h2>
                    <p class="mt-1 text-sm text-gray-600">Pantau masa berlaku langganan subdomain Anda.</p>
                    <div class="mt-4 space-y-1 text-sm text-gray-700">
                        <p><span class="font-medium">Paket:</span> {{ $subscription?->plan?->name ?? $tenant->plan?->name ?? '-' }}</p>
                        <p><span class="font-medium">Status:</span>
                            @if ($isExpired)
                                <span class="font-semibold text-red-600">Kadaluarsa</span>
                            @else
                                <span class="font-semibold text-emerald-600">Aktif</span>
                            @endif
                        </p>
                        <p><span class="font-medium">Berakhir:</span> {{ $subscription?->end_date?->translatedFormat('d F Y H:i') ?? '-' }}</p>
                        @if ($latestPayment)
                            <p><span class="font-medium">Pembayaran terakhir:</span> {{ strtoupper($latestPayment->status) }} ({{ $latestPayment->created_at?->format('d M Y H:i') }})</p>
                        @endif
                    </div>
                </div>

                @if ($isExpired)
                    <div class="sm:ml-6">
                        @if ($pendingRenewalPayment)
                            <a href="{{ $pendingRenewalPayment->redirect_url }}" class="inline-flex rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-amber-600">
                                Lanjutkan Pembayaran Perpanjangan
                            </a>
                            <p class="mt-2 text-xs text-gray-500">
                                Anda masih memiliki transaksi perpanjangan yang belum selesai.
                            </p>
                        @else
                            <form action="{{ route('settings.subscription.renew') }}" method="POST">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700">
                                    Perpanjang Langganan (Midtrans)
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
            @error('subscription')
                <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="mt-6">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <form action="{{ route('settings.update') }}" method="POST" class="space-y-5" enctype="multipart/form-data">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_NAME }}">Nama Toko</label>
                    <input type="text" id="{{ App\Models\Setting::STORE_NAME }}"
                        name="{{ App\Models\Setting::STORE_NAME }}"
                        value="{{ old(App\Models\Setting::STORE_NAME, $settings[App\Models\Setting::STORE_NAME] ?? '') }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    @error(App\Models\Setting::STORE_NAME)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_ADDRESS }}">Alamat Toko</label>
                    <textarea id="{{ App\Models\Setting::STORE_ADDRESS }}" name="{{ App\Models\Setting::STORE_ADDRESS }}" rows="2"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>{{ old(App\Models\Setting::STORE_ADDRESS, $settings[App\Models\Setting::STORE_ADDRESS] ?? '') }}</textarea>
                    @error(App\Models\Setting::STORE_ADDRESS)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_PHONE }}">Nomor HP</label>
                        <input type="text" id="{{ App\Models\Setting::STORE_PHONE }}"
                            name="{{ App\Models\Setting::STORE_PHONE }}"
                            value="{{ old(App\Models\Setting::STORE_PHONE, $settings[App\Models\Setting::STORE_PHONE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::STORE_PHONE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_HOURS }}">Jam Operasional</label>
                        <input type="text" id="{{ App\Models\Setting::STORE_HOURS }}"
                            name="{{ App\Models\Setting::STORE_HOURS }}"
                            value="{{ old(App\Models\Setting::STORE_HOURS, $settings[App\Models\Setting::STORE_HOURS] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::STORE_HOURS)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}">URL Google Review</label>
                    <input type="url" id="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}"
                        name="{{ App\Models\Setting::GOOGLE_REVIEW_URL }}"
                        value="{{ old(App\Models\Setting::GOOGLE_REVIEW_URL, $settings[App\Models\Setting::GOOGLE_REVIEW_URL] ?? '') }}"
                        class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="https://g.page/r/.../review">
                    <p class="mt-1 text-xs text-gray-500">Opsional, bisa dikosongkan jika tidak digunakan.</p>
                    @error(App\Models\Setting::GOOGLE_REVIEW_URL)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}">PPN Default POS (%)</label>
                        <input type="number" min="0" max="100" step="0.01" id="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}"
                            name="{{ App\Models\Setting::POS_DEFAULT_PPN_RATE }}"
                            value="{{ old(App\Models\Setting::POS_DEFAULT_PPN_RATE, $settings[App\Models\Setting::POS_DEFAULT_PPN_RATE] ?? 0) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <p class="mt-1 text-xs text-gray-500">Digunakan sebagai nilai awal PPN di checkout POS. Bisa diubah saat transaksi.</p>
                        @error(App\Models\Setting::POS_DEFAULT_PPN_RATE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::TRANSACTION_PREFIX }}">Prefix Nomor Transaksi</label>
                        <input type="text" id="{{ App\Models\Setting::TRANSACTION_PREFIX }}"
                            name="{{ App\Models\Setting::TRANSACTION_PREFIX }}"
                            value="{{ old(App\Models\Setting::TRANSACTION_PREFIX, $settings[App\Models\Setting::TRANSACTION_PREFIX] ?? 'INV') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::TRANSACTION_PREFIX)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::TRANSACTION_PADDING }}">Padding Nomor</label>
                        <input type="number" min="1" max="10" id="{{ App\Models\Setting::TRANSACTION_PADDING }}"
                            name="{{ App\Models\Setting::TRANSACTION_PADDING }}"
                            value="{{ old(App\Models\Setting::TRANSACTION_PADDING, $settings[App\Models\Setting::TRANSACTION_PADDING] ?? 4) }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        @error(App\Models\Setting::TRANSACTION_PADDING)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LATITUDE }}">Latitude Toko</label>
                        <input type="number" step="0.0000001" id="{{ App\Models\Setting::STORE_LATITUDE }}"
                            name="{{ App\Models\Setting::STORE_LATITUDE }}"
                            value="{{ old(App\Models\Setting::STORE_LATITUDE, $settings[App\Models\Setting::STORE_LATITUDE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="-6.2000000">
                        @error(App\Models\Setting::STORE_LATITUDE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LONGITUDE }}">Longitude Toko</label>
                        <input type="number" step="0.0000001" id="{{ App\Models\Setting::STORE_LONGITUDE }}"
                            name="{{ App\Models\Setting::STORE_LONGITUDE }}"
                            value="{{ old(App\Models\Setting::STORE_LONGITUDE, $settings[App\Models\Setting::STORE_LONGITUDE] ?? '') }}"
                            class="mt-2 w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="106.8000000">
                        @error(App\Models\Setting::STORE_LONGITUDE)
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700" for="{{ App\Models\Setting::STORE_LOGO_PATH }}">Logo Toko</label>
                    <input type="file" id="{{ App\Models\Setting::STORE_LOGO_PATH }}"
                        name="{{ App\Models\Setting::STORE_LOGO_PATH }}"
                        accept="image/*"
                        class="mt-2 w-full rounded-lg border-gray-300 bg-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @if (!empty($settings[App\Models\Setting::STORE_LOGO_PATH]))
                        <div class="mt-3 flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <img src="{{ asset($settings[App\Models\Setting::STORE_LOGO_PATH]) }}" alt="Logo toko" class="h-12 w-12 rounded object-cover">
                            <div>
                                <p class="text-sm font-medium text-gray-700">Logo saat ini</p>
                                <p class="text-xs text-gray-500">{{ $settings[App\Models\Setting::STORE_LOGO_PATH] }}</p>
                            </div>
                        </div>
                    @endif
                    @error(App\Models\Setting::STORE_LOGO_PATH)
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-gray-200 p-4">
                    <h3 class="text-base font-semibold text-gray-900">Desain Dokumen (Editor Word-like)</h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Gunakan toolbar untuk format teks seperti Microsoft Word. Placeholder yang didukung:
                        <code>{{ '{' }}{store_name}{{ '}' }}</code>,
                        <code>{{ '{' }}{store_address}{{ '}' }}</code>,
                        <code>{{ '{' }}{store_phone}{{ '}' }}</code>,
                        <code>{{ '{' }}{invoice_number}{{ '}' }}</code>,
                        <code>{{ '{' }}{items_table}{{ '}' }}</code>,
                        <code>{{ '{' }}{customer_name}{{ '}' }}</code>,
                        <code>{{ '{' }}{service_number}{{ '}' }}</code>,
                        <code>{{ '{' }}{progress_url}{{ '}' }}</code>,
                        <code>{{ '{' }}{progress_qr_url}{{ '}' }}</code>.
                        Klik tombol <strong>Gunakan Template Bawaan</strong> lalu simpan untuk kembali ke desain bawaan aplikasi.
                    </p>

                    @php
                        $templateFields = [
                            App\Models\Setting::POS_INVOICE_TEMPLATE_HTML => 'Invoice (POS)',
                            App\Models\Setting::SERVICE_INVOICE_TEMPLATE_HTML => 'Invoice Service',
                            App\Models\Setting::SERVICE_RECEIPT_TEMPLATE_HTML => 'Tanda Terima Service',
                        ];
                        $defaultTemplateValues = [
                            App\Models\Setting::POS_INVOICE_TEMPLATE_HTML => \App\Support\DocumentTemplate::defaultPosInvoiceTemplate(),
                            App\Models\Setting::SERVICE_INVOICE_TEMPLATE_HTML => \App\Support\DocumentTemplate::defaultServiceInvoiceTemplate(),
                            App\Models\Setting::SERVICE_RECEIPT_TEMPLATE_HTML => \App\Support\DocumentTemplate::defaultServiceReceiptTemplate(),
                        ];
                    @endphp

                    <div class="mt-4 space-y-5">
                        @foreach ($templateFields as $field => $label)
                            @php
                                $currentTemplateValue = old($field, $settings[$field] ?? $defaultTemplateValues[$field] ?? '');
                            @endphp
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">{{ $label }}</label>
                                <div class="flex flex-wrap gap-2 rounded-t-lg border border-gray-300 bg-gray-50 p-2">
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs" data-target="editor-{{ $field }}" data-command="bold"><b>B</b></button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs italic" data-target="editor-{{ $field }}" data-command="italic">I</button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs underline" data-target="editor-{{ $field }}" data-command="underline">U</button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs" data-target="editor-{{ $field }}" data-command="insertUnorderedList">• List</button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs" data-target="editor-{{ $field }}" data-command="justifyLeft">Kiri</button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs" data-target="editor-{{ $field }}" data-command="justifyCenter">Tengah</button>
                                    <button type="button" class="editor-btn rounded border px-2 py-1 text-xs" data-target="editor-{{ $field }}" data-command="justifyRight">Kanan</button>
                                    <button type="button" class="reset-template-btn ml-auto rounded border border-blue-200 bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100" data-field="{{ $field }}">
                                        Gunakan Template Bawaan
                                    </button>
                                </div>
                                <div id="editor-{{ $field }}" class="template-editor min-h-[220px] rounded-b-lg border border-t-0 border-gray-300 p-3" contenteditable="true">{!! $currentTemplateValue !!}</div>
                                <textarea name="{{ $field }}" id="input-{{ $field }}" class="hidden">{{ $currentTemplateValue }}</textarea>
                                @error($field)
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const defaultTemplateValues = @json($defaultTemplateValues);

        document.querySelectorAll('.editor-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const targetId = button.dataset.target;
                const command = button.dataset.command;
                const editor = document.getElementById(targetId);
                if (!editor || !command) return;
                editor.focus();
                document.execCommand(command, false, null);
            });
        });

        document.querySelectorAll('.reset-template-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const field = button.dataset.field;
                const editor = document.getElementById(`editor-${field}`);
                const input = document.getElementById(`input-${field}`);
                const defaultTemplate = defaultTemplateValues?.[field] ?? '';
                if (!editor) return;

                editor.innerHTML = defaultTemplate;
                if (input) {
                    input.value = defaultTemplate;
                }
            });
        });

        const form = document.querySelector('form[action="{{ route('settings.update') }}"]');
        form?.addEventListener('submit', () => {
            document.querySelectorAll('.template-editor').forEach((editor) => {
                const input = document.getElementById(editor.id.replace('editor-', 'input-'));
                if (input) {
                    input.value = editor.innerHTML;
                }
            });
        });
    </script>
</x-app-layout>
