<x-app-layout title="Pendaftaran Tenant">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pendaftaran Tenant</h1>
            <p class="text-gray-600">Verifikasi pendaftaran dan aktifkan tenant baru.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('general'))
        <div class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first('general') }}
        </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama Usaha</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Subdomain</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Paket</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pembayaran</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kontak</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($registrations as $registration)
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="text-sm font-semibold text-gray-900">{{ $registration->name }}</div>
                            <div class="text-xs text-gray-500">Admin: {{ $registration->admin_name ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $registration->subdomain }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $registration->plan?->name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @php
                                $statusClasses = match ($registration->status) {
                                    'active' => 'bg-green-50 text-green-700',
                                    'paid' => 'bg-blue-50 text-blue-700',
                                    'rejected' => 'bg-red-50 text-red-700',
                                    default => 'bg-yellow-50 text-yellow-700',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                {{ ucfirst($registration->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="text-sm font-semibold text-gray-700">{{ strtoupper($registration->payment_method) }}</div>
                            <div class="text-xs text-gray-500">Rp {{ number_format($registration->payment_amount, 0, ',', '.') }}</div>
                            @if ($registration->midtrans_order_id)
                                <div class="text-xs text-gray-500">Order: {{ $registration->midtrans_order_id }}</div>
                            @endif
                            <div class="mt-1 text-xs">
                                <span class="rounded-full bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">
                                    {{ strtoupper($registration->midtrans_transaction_status ?? 'UNPAID') }}
                                </span>
                            </div>
                            @if ($registration->payment_reference)
                                <div class="text-xs text-gray-500">Ref: {{ $registration->payment_reference }}</div>
                            @endif
                            @if ($registration->midtrans_redirect_url)
                                <a href="{{ $registration->midtrans_redirect_url }}" target="_blank" class="mt-1 inline-flex text-xs font-semibold text-indigo-600 hover:text-indigo-700">Buka Pembayaran Midtrans</a>
                            @endif
                            @if ($registration->paymentProofUrl())
                                <a href="{{ $registration->paymentProofUrl() }}" target="_blank" class="mt-1 inline-flex text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat Bukti</a>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="text-sm text-gray-700">{{ $registration->email }}</div>
                            <div class="text-xs text-gray-500">
                                <x-wa-link :phone="$registration->phone" class="text-xs text-gray-500" />
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if (in_array($registration->status, ['pending_payment', 'paid'], true))
                                <div class="flex flex-col items-end gap-2">
                                    @php
                                        $isPaid = in_array($registration->midtrans_transaction_status, ['settlement', 'capture'], true);
                                    @endphp
                                    @if ($isPaid || ! $registration->midtrans_order_id)
                                        <form method="POST" action="{{ route('tenant-registrations.approve', $registration) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-green-600 px-3 py-1 text-xs font-semibold text-white hover:bg-green-700">
                                                Aktifkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="rounded-lg bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu pembayaran Midtrans</span>
                                    @endif
                                    <details class="w-full max-w-[220px] rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                        <summary class="cursor-pointer list-none text-xs font-semibold text-red-700">
                                            Tolak
                                        </summary>
                                        <form method="POST" action="{{ route('tenant-registrations.reject', $registration) }}" class="mt-2 space-y-2">
                                            @csrf
                                            <label class="block text-[11px] font-medium text-red-700" for="admin_note_{{ $registration->id }}">Catatan (opsional)</label>
                                            <textarea id="admin_note_{{ $registration->id }}" name="admin_note" rows="3" class="w-full rounded-md border border-red-200 px-2 py-1 text-xs text-gray-700"></textarea>
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="submit" class="rounded-md bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Tolak</button>
                                            </div>
                                        </form>
                                    </details>
                                </div>
                            @else
                                <span class="text-sm text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada pendaftaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $registrations->links() }}
    </div>
</x-app-layout>
