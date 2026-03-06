<x-app-layout title="Order Percetakan">
    <div class="space-y-6" x-data="printOrderForm()">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">Order Percetakan</h1>
                <p class="text-sm text-slate-500">Workflow: Order Masuk → Design → Printing → Finishing → Completed</p>
            </div>
        </div>

        <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
            <p class="font-semibold">Aturan Harga Aktif</p>
            <p>
                Markup: <span class="font-semibold">{{ number_format((float) $printPricingSettings['markup_percent'], 2, ',', '.') }}%</span>,
                Minimum Profit: <span class="font-semibold">Rp {{ number_format((float) $printPricingSettings['minimum_profit'], 0, ',', '.') }}</span>,
                Operator Default: <span class="font-semibold">Rp {{ number_format((float) $printPricingSettings['default_operator_cost'], 0, ',', '.') }}</span>.
                <a href="{{ route('print.settings.index') }}" class="underline font-semibold">Ubah pengaturan</a>
            </p>
        </div>

        <form action="{{ route('print.orders.store') }}" method="POST" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">SECTION: Customer</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Customer</label>
                        <select name="customer_id" class="w-full rounded-lg border-slate-300 text-sm" x-model="customerId">
                            <option value="">Customer Umum</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">SECTION: Print Specification</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Produk Cetak</label>
                        <select name="product_id" class="w-full rounded-lg border-slate-300 text-sm" required>
                            <option value="">Pilih Produk</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lebar (cm)</label>
                        <input x-model.number="width" name="width" type="number" step="0.01" min="0.01" class="w-full rounded-lg border-slate-300 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tinggi (cm)</label>
                        <input x-model.number="height" name="height" type="number" step="0.01" min="0.01" class="w-full rounded-lg border-slate-300 text-sm" required>
                    </div>
                    <input type="hidden" name="unit" value="cm">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Qty</label>
                        <input x-model.number="qty" name="qty" type="number" min="1" class="w-full rounded-lg border-slate-300 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Material</label>
                        <select name="material_id" x-model="materialId" @change="updateMaterialMeta" class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Pilih Material</option>
                            @foreach($materials as $m)
                                <option value="{{ $m->id }}" data-width-cm="{{ (float) $m->width_cm }}" data-cost="{{ (float) $m->cost_per_unit }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Ink Profile (opsional)</label>
                        <select name="ink_profile_id" x-model="inkProfileId" @change="updateInkMeta" class="w-full rounded-lg border-slate-300 text-sm">
                            <option value="">Default</option>
                            @foreach($inkProfiles as $ink)
                                <option value="{{ $ink->id }}" data-ml="{{ (float) $ink->ink_ml_per_m2 }}" data-cost="{{ (float) $ink->cost_per_ml }}">{{ $ink->printer_type }} - {{ $ink->ink_type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">SECTION: Finishing</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm">
                        <input type="checkbox" x-model="finishings.eyelet"> Eyelet
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm">
                        <input type="checkbox" x-model="finishings.lamination"> Lamination
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm">
                        <input type="checkbox" x-model="finishings.cutting"> Cutting
                    </label>
                </div>
                <input type="hidden" name="finishing_cost" :value="finishingCost.toFixed(2)">
                <input type="hidden" name="operator_cost" :value="operatorCost.toFixed(2)">
                <input type="hidden" name="status" value="draft">
            </div>

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">SECTION: Price</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Selling Price</label>
                        <input x-model.number="sellingPrice" name="selling_price" type="number" min="0" step="0.01" class="w-full rounded-lg border-slate-300 text-sm" :placeholder="'Otomatis: ' + currency(suggestedSellingPrice)">
                    </div>
                </div>
            </div>

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">SECTION: Calculation Preview</h2>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Area</p>
                        <p class="text-sm font-semibold" x-text="format(areaM2) + ' m²'"></p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Material Usage</p>
                        <p class="text-sm font-semibold" x-text="format(materialUsage)"></p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Ink Usage</p>
                        <p class="text-sm font-semibold" x-text="format(inkUsage) + ' ml'"></p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <p class="text-xs text-slate-500">Production Cost</p>
                        <p class="text-sm font-semibold" x-text="currency(productionCost)"></p>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-3">
                        <p class="text-xs text-slate-500">Estimated Profit</p>
                        <p class="mt-1 text-[11px] text-slate-500" x-text="'Harga jual dipakai: ' + currency(effectiveSellingPrice)"></p>
                        <p class="text-sm font-semibold text-emerald-700" x-text="currency(profit)"></p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan Order</button>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Daftar Order</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2">Order Number</th>
                            <th class="py-2">Customer</th>
                            <th class="py-2">Product</th>
                            <th class="py-2">Size</th>
                            <th class="py-2">Qty</th>
                            <th class="py-2">Material</th>
                            <th class="py-2">Selling Price</th>
                            <th class="py-2">Status</th>
                            <th class="py-2">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $order)
                            <tr>
                                <td class="py-2 font-medium text-slate-800">{{ $order->order_number }}</td>
                                <td class="py-2">{{ $order->customer?->name ?? 'Umum' }}</td>
                                <td class="py-2">{{ $order->product?->name ?? '-' }}</td>
                                <td class="py-2">{{ $order->width }} x {{ $order->height }} {{ $order->unit }}</td>
                                <td class="py-2">{{ $order->qty }}</td>
                                <td class="py-2">{{ $order->material?->name ?? '-' }}</td>
                                <td class="py-2">Rp {{ number_format((float) $order->selling_price, 0, ',', '.') }}</td>
                                <td class="py-2">
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $order->status }}</span>
                                </td>
                                <td class="py-2">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('print.orders.show', $order) }}" class="rounded bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Detail</a>
                                        <form method="POST" action="{{ route('print.orders.status', $order) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded border-slate-300 text-xs">
                                                @foreach($statusOptions as $st)
                                                    <option value="{{ $st }}" @selected($order->status === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                            <button class="rounded bg-blue-600 px-2 py-1 text-xs text-white">Update</button>
                                        </form>
                                        <form method="POST" action="{{ route('print.orders.destroy', $order) }}" onsubmit="return confirm('Hapus order ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded bg-rose-600 px-2 py-1 text-xs text-white hover:bg-rose-700">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="py-4 text-center text-slate-500">Belum ada data order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $orders->links() }}</div>
        </div>
    </div>

    <script>
        function printOrderForm() {
            return {
                customerId: '',
                materialId: '',
                inkProfileId: '',
                width: 100,
                height: 100,
                qty: 1,
                sellingPrice: null,
                materialWidthCm: 0,
                materialCostPerUnit: 0,
                inkMlPerM2: 0,
                inkCostPerMl: 0,
                operatorCost: Number(@js((float) $printPricingSettings['default_operator_cost'])),
                finishings: {
                    eyelet: false,
                    lamination: false,
                    cutting: false,
                },
                get areaM2() {
                    return ((this.width / 100) * (this.height / 100) * this.qty) || 0;
                },
                get materialUsage() {
                    if (!this.materialWidthCm) return 0;
                    return this.areaM2 / (this.materialWidthCm / 100);
                },
                get inkUsage() {
                    return this.areaM2 * this.inkMlPerM2;
                },
                get finishingCost() {
                    return (this.finishings.eyelet ? Number(@js((float) $printPricingSettings['finishing_eyelet_cost'])) : 0)
                        + (this.finishings.lamination ? Number(@js((float) $printPricingSettings['finishing_lamination_cost'])) : 0)
                        + (this.finishings.cutting ? Number(@js((float) $printPricingSettings['finishing_cutting_cost'])) : 0);
                },
                get materialCost() {
                    return this.materialUsage * this.materialCostPerUnit;
                },
                get inkCost() {
                    return this.inkUsage * this.inkCostPerMl;
                },
                get productionCost() {
                    return this.materialCost + this.inkCost + this.finishingCost + this.operatorCost;
                },
                get suggestedSellingPrice() {
                    const markupPercent = Number(@js((float) $printPricingSettings['markup_percent']));
                    const minimumProfit = Number(@js((float) $printPricingSettings['minimum_profit']));
                    const byMarkup = this.productionCost + (this.productionCost * (markupPercent / 100));
                    const byProfit = this.productionCost + minimumProfit;
                    return Math.max(byMarkup, byProfit);
                },
                get effectiveSellingPrice() {
                    return Number(this.sellingPrice || 0) > 0 ? Number(this.sellingPrice) : this.suggestedSellingPrice;
                },
                get profit() {
                    return this.effectiveSellingPrice - this.productionCost;
                },
                updateMaterialMeta(event) {
                    const selected = event.target.selectedOptions[0];
                    this.materialWidthCm = Number(selected?.dataset?.widthCm || 0);
                    this.materialCostPerUnit = Number(selected?.dataset?.cost || 0);
                },
                updateInkMeta(event) {
                    const selected = event.target.selectedOptions[0];
                    this.inkMlPerM2 = Number(selected?.dataset?.ml || 0);
                    this.inkCostPerMl = Number(selected?.dataset?.cost || 0);
                },
                format(value) {
                    return Number(value || 0).toFixed(2);
                },
                currency(value) {
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                },
            }
        }
    </script>
</x-app-layout>
