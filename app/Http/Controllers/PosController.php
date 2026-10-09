<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Finance;
use App\Models\JntAreaMapping;
use App\Models\Shipment;
use App\Models\Product;
use App\Models\ProductSerialNumber;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Models\Warranty;
use App\Jobs\CreateJntShipmentJob;
use App\Tenancy\Support\TenantManager;
use App\Services\Jnt\JntShipmentService;
use App\Services\Shipping\ShippingWalletService;
use App\Services\TransactionWhatsAppNotification;
use App\Services\WhatsAppService;
use App\Support\DocumentTemplate;
use App\Support\SequentialDocumentNumber;
use Barryvdh\DomPDF\Facade\Pdf;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PosController extends Controller
{
    private const PRICE_TIER_REGULAR = 'regular';
    private const PRICE_TIER_WHOLESALE = 'wholesale';
    private const PRICE_TIER_RETAIL = 'retail';


    private function centralJntAreaMappingTable(): string
    {
        return (new JntAreaMapping())->getConnectionName().'.'.(new JntAreaMapping())->getTable();
    }

    public function index(Request $request)
    {
        $activeTab = $request->query('tab') === 'sold-products' ? 'sold-products' : 'pos';

        if ($activeTab === 'pos') {
            $this->clearPendingCartWhenEnteringPosFromOutside($request);
        }

        $products = Product::query()
            ->with('serialNumbers')
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->integer('category_id'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhereHas('serialNumbers', function ($serialQuery) use ($search) {
                            $serialQuery->where('serial_number', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        [$cartItems, $subtotal] = $this->cartItems();
        $selectedCustomerId = session('pos_selected_customer_id');
        $defaultTaxRate = $this->defaultTaxRate();
        $taxSummary = $this->calculateTaxSummary($subtotal, 0, $defaultTaxRate);
        $soldProductsReport = $this->buildSoldProductsReportData($request, true);

        return view('pos.index', [
            'products' => $products,
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'defaultTaxRate' => $defaultTaxRate,
            'defaultTaxAmount' => $taxSummary['tax_amount'],
            'defaultGrandTotal' => $taxSummary['grand_total'],
            'selectedCustomerId' => $selectedCustomerId,
            'activeTab' => $activeTab,
            'soldProductItems' => $soldProductsReport['items'],
            'soldProductSummary' => $soldProductsReport['summary'],
            'soldProductDateFrom' => $soldProductsReport['dateFrom'],
            'soldProductDateTo' => $soldProductsReport['dateTo'],
            'customers' => Customer::orderBy('name')->get(),
            'jntAreaMappings' => JntAreaMapping::where('is_active', true)->orderBy('city')->orderBy('district')->get(),
            'productCategories' => Category::withCount('products')->orderBy('name')->get(),
            'selectedProductCategoryId' => $request->integer('category_id') ?: null,
            'transactions' => Transaction::with(['customer', 'service'])
                ->when($request->filled('transaction_search'), function ($query) use ($request) {
                    $search = $request->input('transaction_search');
                    $query->where(function ($searchQuery) use ($search) {
                        $searchQuery->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($customerQuery) use ($search) {
                                $customerQuery->where('name', 'like', "%{$search}%");
                            })
                            ->orWhereHas('service', function ($serviceQuery) use ($search) {
                                $serviceQuery->where('device', 'like', "%{$search}%")
                                    ->orWhere('serial_number', 'like', "%{$search}%");

                                $serviceNumber = $this->normalizeServiceSearchNumber($search);
                                if ($serviceNumber !== null) {
                                    $serviceQuery->orWhere('id', $serviceNumber);
                                }
                            });
                    });
                })
                ->when($request->filled('transaction_from'), function ($query) use ($request) {
                    $query->whereDate('created_at', '>=', $request->input('transaction_from'));
                })
                ->when($request->filled('transaction_to'), function ($query) use ($request) {
                    $query->whereDate('created_at', '<=', $request->input('transaction_to'));
                })
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'paymentMethods' => $this->paymentMethods(),
            'salesUsers' => User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'sales'))->with('employee')->orderBy('name')->get(),
        ]);
    }


    public function downloadSoldProductsReportPdf(Request $request)
    {
        $report = $this->buildSoldProductsReportData($request, false);
        $printedAt = now();

        $pdf = Pdf::loadView('pos.sold-products-report-pdf', [
            'items' => $report['items'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'printedAt' => $printedAt,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-barang-terjual-pos-' . $printedAt->format('Ymd-His') . '.pdf');
    }

    public function downloadSoldProductsReportXlsx(Request $request)
    {
        $report = $this->buildSoldProductsReportData($request, false);
        $printedAt = now();
        $filename = 'laporan-barang-terjual-pos-' . $printedAt->format('Ymd-His') . '.xlsx';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Laporan Barang Terjual POS')
            ->setSubject('Laporan barang yang sudah dijual dari transaksi POS');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Barang Terjual');

        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'Laporan Barang yang Sudah Dijual - POS');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->setCellValue('A2', 'Dicetak');
        $sheet->setCellValue('B2', $printedAt->format('d/m/Y H:i'));
        $sheet->setCellValue('A3', 'Filter');
        $sheet->setCellValue('B3', $report['filters']['label']);

        $headers = [
            'Tanggal Jual',
            'Invoice',
            'Customer',
            'Metode Bayar',
            'SKU',
            'Barang',
            'Qty',
            'Harga',
            'Diskon Item',
            'Subtotal',
            'HPP',
            'Estimasi Laba',
        ];

        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:L5')->getFont()->setBold(true);
        $sheet->getStyle('A5:L5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5E7EB');

        $row = 6;
        foreach ($report['items'] as $item) {
            $hppTotal = (float) ($item->subtotal_hpp ?? ((float) ($item->hpp ?? 0) * (int) $item->quantity));
            $lineTotal = (float) $item->total;

            $sheet->fromArray([
                $item->transaction?->created_at?->format('d/m/Y H:i') ?? $item->created_at?->format('d/m/Y H:i') ?? '-',
                $item->transaction?->invoice_number ?? '-',
                $item->transaction?->customer?->name ?? 'Tanpa customer',
                $this->paymentMethodLabel((string) ($item->transaction?->payment_method ?? '')),
                $item->productDisplaySku(),
                $item->productDisplayName('-'),
                (int) $item->quantity,
                (float) $item->price,
                (float) ($item->discount ?? 0),
                $lineTotal,
                $hppTotal,
                $lineTotal - $hppTotal,
            ], null, 'A' . $row);
            $row++;
        }

        $summaryRow = max($row, 6) + 1;
        $sheet->setCellValue('F' . $summaryRow, 'Total');
        $sheet->setCellValue('G' . $summaryRow, $report['summary']['quantity']);
        $sheet->setCellValue('I' . $summaryRow, $report['summary']['discount']);
        $sheet->setCellValue('J' . $summaryRow, $report['summary']['total']);
        $sheet->setCellValue('K' . $summaryRow, $report['summary']['hpp']);
        $sheet->setCellValue('L' . $summaryRow, $report['summary']['profit']);
        $sheet->getStyle('F' . $summaryRow . ':L' . $summaryRow)->getFont()->setBold(true);

        $sheet->getStyle('A5:L' . $summaryRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('G6:G' . $summaryRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('H6:L' . $summaryRow)->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function addToCart(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'serial_number' => ['nullable', 'string', 'max:255'],
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $customerId = $this->persistSelectedCustomerId($validated['customer_id'] ?? null);

        $product = Product::with('serialNumbers')->findOrFail($validated['product_id']);
        $priceTier = $this->resolvePriceTierForCustomer(Customer::find($customerId));
        $resolvedPrice = $this->resolveProductPriceByTier($product, $priceTier);

        $cart = session('cart', []);
        $existingItem = $cart[$product->id] ?? null;
        $currentQuantity = is_array($existingItem)
            ? (int) ($existingItem['quantity'] ?? 0)
            : (int) $existingItem;
        $newQuantity = $currentQuantity + $validated['quantity'];

        $selectedSerialNumbers = collect(is_array($existingItem) ? ($existingItem['serial_numbers'] ?? []) : []);
        if ($product->serialNumbers->isNotEmpty()) {
            $serialNumber = trim((string) ($validated['serial_number'] ?? ''));
            $availableSerial = $product->serialNumbers->firstWhere('serial_number', $serialNumber);

            if (! $availableSerial) {
                return back()->withErrors(['serial_number' => 'Pilih serial number yang tersedia untuk produk ini.']);
            }

            if ((int) $validated['quantity'] !== 1 || $selectedSerialNumbers->contains($serialNumber)) {
                return back()->withErrors(['serial_number' => 'Setiap serial number hanya dapat ditambahkan satu kali.']);
            }

            $selectedSerialNumbers->push($serialNumber);
        }

        if ($newQuantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Stok produk tidak mencukupi.',
            ]);
        }

        $isManualPrice = is_array($existingItem) && (bool) ($existingItem['manual_price'] ?? false);

        $cart[$product->id] = [
            'quantity' => $newQuantity,
            'price' => $isManualPrice ? (float) ($existingItem['price'] ?? $resolvedPrice) : $resolvedPrice,
            'manual_price' => $isManualPrice,
            'serial_numbers' => $selectedSerialNumbers->values()->all(),
        ];
        session(['cart' => $cart]);

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function addByBarcodeOrSku(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $customerId = $this->persistSelectedCustomerId($validated['customer_id'] ?? null);

        $code = trim($validated['code']);
        $normalizedCode = $this->normalizeCode39Value($code);
        $lookupCodes = collect([$code, $normalizedCode])
            ->filter(fn (?string $value): bool => filled($value))
            ->values();

        if (preg_match('/^([A-Z]{3}-\d{4}-)(\d{3})$/', $normalizedCode, $matches) === 1) {
            $lookupCodes->push($matches[1] . str_pad($matches[2], 4, '0', STR_PAD_LEFT));
        }

        $lookupCodes = $lookupCodes->unique()->values();

        $searchableColumns = collect(['barcode', 'sku', 'code', 'product_code'])
            ->filter(fn (string $column): bool => Schema::hasColumn('products', $column))
            ->values();

        $product = Product::query()
            ->when($searchableColumns->isNotEmpty(), function ($query) use ($searchableColumns, $lookupCodes): void {
                $query->where(function ($nestedQuery) use ($searchableColumns, $lookupCodes): void {
                    foreach ($searchableColumns as $index => $column) {
                        if ($index === 0) {
                            $nestedQuery->whereIn($column, $lookupCodes);
                            continue;
                        }

                        $nestedQuery->orWhereIn($column, $lookupCodes);
                    }
                });
            }, function ($query) use ($lookupCodes): void {
                $query->whereIn('sku', $lookupCodes);
            })
            ->first();

        $scannedSerialNumber = null;
        $serial = ProductSerialNumber::query()->whereIn('serial_number', $lookupCodes)->first();
        if ($serial) {
            $product = $serial->product;
            $scannedSerialNumber = $serial->serial_number;
        }

        if (! $product) {
            $product = Product::query()
                ->get(['id', 'sku'])
                ->first(function (Product $item) use ($normalizedCode): bool {
                    $skuCode = $this->normalizeCode39Value((string) ($item->sku ?? ''));
                    $fallbackProdCode = 'PROD-' . $item->id;

                    return in_array($normalizedCode, [$skuCode, $fallbackProdCode], true);
                });
        }

        if (! $product && preg_match('/^PROD-(\d+)$/', $normalizedCode, $matches) === 1) {
            $product = Product::find((int) $matches[1]);
        }

        if (! $product) {
            $sampleProducts = Product::query()
                ->limit(5)
                ->get(['id', 'sku'])
                ->map(fn (Product $item): array => [
                    'id' => $item->id,
                    'sku' => $item->sku,
                    'normalized_sku' => $this->normalizeCode39Value((string) ($item->sku ?? '')),
                    'fallback_prod_code' => 'PROD-' . $item->id,
                ])
                ->all();

            Log::warning('POS barcode scan product not found', [
                'raw_code' => $code,
                'normalized_code' => $normalizedCode,
                'lookup_codes' => $lookupCodes->all(),
                'searchable_columns' => $searchableColumns->all(),
                'customer_id' => $customerId,
                'sample_products' => $sampleProducts,
            ]);

            return back()->withErrors([
                'scan' => 'Produk tidak ditemukan',
            ]);
        }

        $priceTier = $this->resolvePriceTierForCustomer(Customer::find($customerId));
        $resolvedPrice = $this->resolveProductPriceByTier($product, $priceTier);

        $cart = session('cart', []);
        $existingItem = $cart[$product->id] ?? null;
        $currentQuantity = is_array($existingItem)
            ? (int) ($existingItem['quantity'] ?? 0)
            : (int) $existingItem;
        $newQuantity = $currentQuantity + 1;
        $selectedSerialNumbers = collect(is_array($existingItem) ? ($existingItem['serial_numbers'] ?? []) : []);

        if ($product->serialNumbers()->exists()) {
            if (! $scannedSerialNumber) {
                return back()->withErrors(['scan' => 'Scan serial number unit, bukan SKU produk.']);
            }

            if ($selectedSerialNumbers->contains($scannedSerialNumber)) {
                return back()->withErrors(['scan' => 'Serial number sudah ada di keranjang.']);
            }

            $selectedSerialNumbers->push($scannedSerialNumber);
        }

        if ($newQuantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Stok produk tidak mencukupi.',
            ]);
        }

        $isManualPrice = is_array($existingItem) && (bool) ($existingItem['manual_price'] ?? false);

        $cart[$product->id] = [
            'quantity' => $newQuantity,
            'price' => $isManualPrice ? (float) ($existingItem['price'] ?? $resolvedPrice) : $resolvedPrice,
            'manual_price' => $isManualPrice,
            'serial_numbers' => $selectedSerialNumbers->values()->all(),
        ];
        session(['cart' => $cart]);

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function updateCart(Request $request, Product $product)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        $existingCartItem = session('cart', [])[$product->id] ?? [];
        $serialNumbers = is_array($existingCartItem) ? ($existingCartItem['serial_numbers'] ?? []) : [];
        $quantity = (int) $validated['quantity'];

        if ($product->serialNumbers()->exists() && $quantity !== count($serialNumbers)) {
            return back()->withErrors([
                'quantity' => 'Qty produk berserial harus sama dengan jumlah serial number yang dipilih.',
            ]);
        }

        if ($quantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Stok produk tidak mencukupi.',
            ]);
        }

        $cart = session('cart', []);
        if (! array_key_exists($product->id, $cart)) {
            return back()->withErrors([
                'quantity' => 'Produk tidak ada di keranjang.',
            ]);
        }

        $cart[$product->id] = [
            'quantity' => $quantity,
            'price' => (float) $validated['price'],
            'manual_price' => true,
            'serial_numbers' => $serialNumbers,
        ];
        session(['cart' => $cart]);

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function removeFromCart(Product $product)
    {
        $cart = session('cart', []);
        unset($cart[$product->id]);
        session(['cart' => $cart]);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    public function checkout(Request $request)
    {
        $cart = session('cart', []);
        if (empty($cart)) {
            return back()->withErrors([
                'cart' => 'Keranjang masih kosong.',
            ]);
        }

        $salesUserIds = User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', 'sales'))
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'discount' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'payment_method' => 'required|in:cash,transfer,e-wallet,debt',
            'paid_amount' => 'required|numeric|min:0',
            'customer_id' => ['nullable', 'exists:customers,id'],
            'sales_user_id' => ['nullable', 'integer', Rule::in($salesUserIds)],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_email' => 'nullable|email|max:255',
            'new_customer_phone' => 'nullable|string|max:50',
            'new_customer_address' => 'nullable|string',
            'delivery_method' => ['required', 'in:pickup,jnt'],
            'shipping_quote_id' => ['nullable', 'string'],
            'shipping_service_id' => ['nullable', 'string'],
            'receiver_name' => ['nullable', 'required_if:delivery_method,jnt', 'string', 'max:255'],
            'receiver_phone' => ['nullable', 'required_if:delivery_method,jnt', 'string', 'max:50'],
            'receiver_address' => ['nullable', 'required_if:delivery_method,jnt', 'string', 'max:200'],
            'receiver_zip' => ['nullable', 'string', 'max:20'],
            'mapping_id' => ['nullable', 'required_if:delivery_method,jnt', Rule::exists($this->centralJntAreaMappingTable(), 'id')->where('is_active', true)],
            'weight_kg' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ]);

        $this->recalculateCartPricesForCustomerId(
            ! empty($validated['customer_id']) ? (int) $validated['customer_id'] : null
        );

        [$cartItems, $subtotal] = $this->cartItems();

        if ($subtotal <= 0) {
            return back()->withErrors([
                'cart' => 'Tidak ada item yang dapat diproses.',
            ]);
        }

        $discountAmount = (float) ($validated['discount'] ?? 0);
        $discountPercentage = (float) ($validated['discount_percentage'] ?? 0);
        $percentageDiscount = round($subtotal * ($discountPercentage / 100), 2);
        $discount = min($discountAmount + $percentageDiscount, $subtotal);
        $taxRate = (float) ($validated['tax_rate'] ?? $this->defaultTaxRate());
        $taxSummary = $this->calculateTaxSummary($subtotal, $discount, $taxRate);
        $taxAmount = $taxSummary['tax_amount'];
        $shippingCost = 0.0;
        $shippingQuote = null;
        if (($validated['delivery_method'] ?? 'pickup') === 'jnt') {
            $shippingQuote = session('pos_shipping_quote');
            if (! is_array($shippingQuote) || ($shippingQuote['id'] ?? null) !== ($validated['shipping_quote_id'] ?? null) || now()->greaterThan(\Illuminate\Support\Carbon::parse($shippingQuote['expires_at'] ?? now()->subMinute()))) {
                return back()->withErrors(['shipping_quote_id' => 'Quote ongkir J&T tidak valid atau sudah kedaluwarsa.'])->withInput();
            }
            $selectedService = collect($shippingQuote['services'] ?? [])->firstWhere('id', $validated['shipping_service_id'] ?? null);
            if (! $selectedService) {
                return back()->withErrors(['shipping_service_id' => 'Pilih layanan J&T dari hasil cek ongkir.'])->withInput();
            }
            $shippingCost = (float) ($selectedService['cost'] ?? 0);
            $tenant = app(TenantManager::class)->current() ?: app(TenantManager::class)->resolve($request);
            if (! $tenant) {
                return back()->withErrors(['shipping_wallet' => 'Tenant context tidak terbaca untuk validasi saldo pengiriman.'])->withInput();
            }
            try {
                app(ShippingWalletService::class)->assertSufficientAvailableBalance($tenant, $shippingCost);
            } catch (ValidationException $exception) {
                return back()->withErrors($exception->errors())->withInput();
            }
        }
        $total = $taxSummary['grand_total'] + $shippingCost;
        $paidAmount = $validated['paid_amount'];

        // Ensure customer_id is either a valid integer or null
        $customerId = null;
        
        if (!empty($validated['customer_id'])) {
            $customerId = (int) $validated['customer_id'];
        } elseif (!empty($validated['new_customer_name'])) {
            $duplicateCustomer = null;

            if (!empty($validated['new_customer_email']) || !empty($validated['new_customer_phone'])) {
                $duplicateCustomer = Customer::query()
                    ->where(function ($query) use ($validated): void {
                        if (!empty($validated['new_customer_email'])) {
                            $query->where('email', $validated['new_customer_email']);
                        }

                        if (!empty($validated['new_customer_phone'])) {
                            if (!empty($validated['new_customer_email'])) {
                                $query->orWhere('phone', $validated['new_customer_phone']);
                            } else {
                                $query->where('phone', $validated['new_customer_phone']);
                            }
                        }
                    })
                    ->first();
            }

            if ($duplicateCustomer) {
                return back()
                    ->withInput()
                    ->with('duplicate_customer_alert', 'data pelanggan ini sudah ada di database dengan atas nama ' . $duplicateCustomer->name . ' nomer telp ' . ($duplicateCustomer->phone ?? '-'));
            }

            $customer = Customer::create([
                'name' => $validated['new_customer_name'],
                'email' => $validated['new_customer_email'] ?? null,
                'phone' => $validated['new_customer_phone'] ?? null,
                'address' => $validated['new_customer_address'] ?? null,
            ]);
            $customerId = $customer->id;
        }

        if ($validated['payment_method'] !== 'debt' && $paidAmount < $total) {
            return back()->withErrors([
                'paid_amount' => 'Jumlah pembayaran kurang dari total.',
            ]);
        }

        if ($validated['payment_method'] === 'debt' && $paidAmount > $total) {
            return back()->withErrors([
                'paid_amount' => 'DP tidak boleh melebihi total transaksi.',
            ])->withInput();
        }

        try {
            $transaction = DB::transaction(function () use ($cartItems, $discount, $subtotal, $taxRate, $taxAmount, $shippingCost, $shippingQuote, $total, $customerId, $validated, $paidAmount) {
                $totalHpp = 0;
                $session = CashSession::active()->latest('opened_at')->first();

                $transaction = Transaction::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'customer_id' => $customerId,
                    'sales_user_id' => $validated['sales_user_id'] ?? null,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'shipping_cost' => $shippingCost,
                    'shipping_provider' => ($validated['delivery_method'] ?? 'pickup') === 'jnt' ? 'jnt' : null,
                    'shipping_status' => ($validated['delivery_method'] ?? 'pickup') === 'jnt' ? ($validated['payment_method'] === 'debt' ? Shipment::STATUS_PENDING_PAYMENT : Shipment::STATUS_PENDING_BILLING) : null,
                    'total' => $total,
                    'payment_method' => $validated['payment_method'],
                    'paid_amount' => $paidAmount,
                    'change_amount' => max($paidAmount - $total, 0),
                ]);

                foreach ($cartItems as $item) {
                    $product = Product::lockForUpdate()->find($item['product']->id);

                    if (! $product || $product->stock < $item['quantity']) {
                        throw ValidationException::withMessages([
                            'quantity' => 'Stok produk tidak mencukupi untuk '.$item['product']->name,
                        ]);
                    }

                    $lineTotal = $item['price'] * $item['quantity'];
                    $hpp = $product->cost_price ?? 0;
                    $subtotalHpp = $hpp * $item['quantity'];

                    $serialNumbers = collect($item['serial_numbers'] ?? [])->filter()->values();
                    if ($product->serialNumbers()->exists()) {
                        $lockedSerialNumbers = ProductSerialNumber::query()
                            ->where('product_id', $product->id)
                            ->whereIn('serial_number', $serialNumbers)
                            ->lockForUpdate()
                            ->get();

                        if ($serialNumbers->count() !== $item['quantity'] || $lockedSerialNumbers->count() !== $item['quantity']) {
                            throw ValidationException::withMessages([
                                'serial_number' => 'Serial number produk '.$product->name.' tidak lengkap atau sudah terjual.',
                            ]);
                        }
                    } else {
                        $lockedSerialNumbers = collect();
                    }

                    TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $product->id,
                        ...TransactionItem::snapshotForProduct($product),
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'hpp' => $hpp,
                        'subtotal_hpp' => $subtotalHpp,
                        'total' => $lineTotal,
                        'discount' => 0,
                        'serial_numbers' => $serialNumbers->all(),
                    ]);

                    ProductSerialNumber::whereKey($lockedSerialNumbers->pluck('id'))->delete();

                    $totalHpp += $subtotalHpp;

                    $this->createProductWarranty($transaction, $product, $item['quantity']);

                    $product->decrement('stock', $item['quantity']);

                    StockMovement::withoutEvents(function () use ($product, $transaction, $item) {
                        StockMovement::create([
                            'product_id' => $product->id,
                            'type' => StockMovement::TYPE_OUT,
                            'source' => 'pos',
                            'reference' => $transaction->id,
                            'quantity' => $item['quantity'],
                            'note' => 'Penjualan POS - '.$transaction->invoice_number,
                        ]);
                    });
                }

                if ($taxAmount > 0) {
                    Finance::create([
                        'type' => 'expense',
                        'category' => 'PPN Keluaran',
                        'nominal' => $taxAmount,
                        'note' => 'PPN POS - ' . $transaction->invoice_number,
                        'recorded_at' => $transaction->created_at->toDateString(),
                        'impact_cash' => false,
                        'source' => 'pos',
                        'reference_id' => $transaction->id,
                        'reference_type' => 'pos',
                        'created_by' => auth()->id(),
                    ]);
                }

                if ($validated['payment_method'] !== 'debt') {
                    Finance::create([
                        'cash_session_id' => $session?->id,
                        'type' => 'income',
                        'category' => 'Penjualan',
                        'nominal' => $total,
                        'note' => 'Pembayaran POS - '.$transaction->invoice_number,
                        'recorded_at' => $transaction->created_at->toDateString(),
                        'impact_cash' => true,
                        'source' => 'pos',
                        'reference_id' => $transaction->id,
                        'reference_type' => 'pos',
                        'created_by' => auth()->id(),
                    ]);

                    $cashAccount = CashAccount::query()->firstOrCreate(
                        ['name' => 'Kas Toko'],
                        ['balance' => 0]
                    );
                    $cashAccount->increment('balance', $total);
                } else {
                    $remainingDebt = round(max($total - $paidAmount, 0), 2);

                    if ($paidAmount > 0) {
                        Finance::create([
                            'cash_session_id' => $session?->id,
                            'type' => 'income',
                            'category' => 'Penjualan',
                            'nominal' => $paidAmount,
                            'note' => 'DP POS - '.$transaction->invoice_number.' (DP: Rp '.number_format($paidAmount, 0, ',', '.').', Sisa piutang: Rp '.number_format($remainingDebt, 0, ',', '.').')',
                            'recorded_at' => $transaction->created_at->toDateString(),
                            'impact_cash' => true,
                            'source' => 'pos',
                            'reference_id' => $transaction->id,
                            'reference_type' => 'pos',
                            'created_by' => auth()->id(),
                        ]);

                        $cashAccount = CashAccount::query()->firstOrCreate(
                            ['name' => 'Kas Toko'],
                            ['balance' => 0]
                        );
                        $cashAccount->increment('balance', $paidAmount);
                    }

                    Finance::create([
                        'cash_session_id' => $session?->id,
                        'type' => 'income',
                        'category' => 'Hutang',
                        'nominal' => $remainingDebt,
                        'note' => 'Piutang POS - '.$transaction->invoice_number.' (Total: Rp '.number_format($total, 0, ',', '.').', DP: Rp '.number_format($paidAmount, 0, ',', '.').', Sisa piutang: Rp '.number_format($remainingDebt, 0, ',', '.').')',
                        'recorded_at' => $transaction->created_at->toDateString(),
                        'impact_cash' => false,
                        'source' => 'pos',
                        'reference_id' => $transaction->id,
                        'reference_type' => 'pos',
                        'debt_direction' => 'in',
                        'created_by' => auth()->id(),
                    ]);
                }

                Finance::create([
                    'type' => 'expense',
                    'category' => 'HPP',
                    'nominal' => $totalHpp,
                    'note' => 'HPP POS - '.$transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'pos',
                    'reference_id' => $transaction->id,
                    'reference_type' => 'pos',
                    'created_by' => auth()->id(),
                ]);

                if (($validated['delivery_method'] ?? 'pickup') === 'jnt') {
                    $transaction->load('items.product', 'customer');
                    $shipment = app(JntShipmentService::class)->prepareShipmentFromTransaction($transaction, $validated, $shippingQuote ?? []);
                    Log::info('J&T shipment created from POS checkout', [
                        'transaction_id' => $transaction->id,
                        'invoice_number' => $transaction->invoice_number,
                        'shipment_id' => $shipment->id,
                        'status' => $shipment->status,
                        'tenant_slug' => app(TenantManager::class)->current()?->subdomain,
                        'shipping_cost' => $shipment->shipping_cost,
                    ]);

                    if ($validated['payment_method'] !== 'debt') {
                        $tenantSlug = app(TenantManager::class)->current()?->subdomain;
                        if ($tenantSlug) {
                            DB::afterCommit(function () use ($tenantSlug, $shipment): void {
                                if (filter_var(env('JNT_CREATE_ORDER_SYNC', true), FILTER_VALIDATE_BOOLEAN)) {
                                    CreateJntShipmentJob::dispatchSync($tenantSlug, $shipment->id);
                                    return;
                                }

                                CreateJntShipmentJob::dispatch($tenantSlug, $shipment->id);
                            });
                        }
                    }
                }

                return $transaction;
            });
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        session()->forget(['cart', 'pos_selected_customer_id', 'pos_shipping_quote']);

        return redirect()->route('pos.receipt', $transaction)->with('success', 'Transaksi berhasil disimpan.');
    }


    public function settleDebt(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
        ]);

        $result = DB::transaction(function () use ($transaction, $validated): array {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($transaction->payment_method !== 'debt') {
                return ['error' => 'Transaksi ini bukan pembayaran hutang.'];
            }

            $remaining = round((float) $transaction->total - (float) $transaction->paid_amount, 2);

            if ($remaining < 0.01) {
                return ['error' => 'Hutang transaksi ini sudah lunas.'];
            }

            $requestedAmount = isset($validated['amount'])
                ? round((float) $validated['amount'], 2)
                : $remaining;
            $amount = min($requestedAmount, $remaining);

            if ($amount < 0.01) {
                return ['error' => 'Nominal pelunasan tidak valid.'];
            }

            $session = CashSession::active()->latest('opened_at')->first();
            $newPaidAmount = round(min((float) $transaction->total, (float) $transaction->paid_amount + $amount), 2);

            $transaction->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => round(max($newPaidAmount - (float) $transaction->total, 0), 2),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Penjualan',
                'nominal' => $amount,
                'note' => 'Pelunasan Hutang POS - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => true,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'created_by' => auth()->id(),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => -$amount,
                'note' => 'Pengurang Piutang POS - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            return [
                'remaining_after' => round(max((float) $transaction->total - $newPaidAmount, 0), 2),
            ];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['transaction' => $result['error']]);
        }

        $remainingAfter = (float) ($result['remaining_after'] ?? 0);
        $message = $remainingAfter >= 0.01
            ? 'Pembayaran hutang berhasil dicatat. Sisa hutang: Rp ' . number_format($remainingAfter, 0, ',', '.')
            : 'Hutang transaksi berhasil dilunasi.';

        return back()->with('success', $message);
    }

    public function receipt(Transaction $transaction, TransactionWhatsAppNotification $whatsAppNotification)
    {
        $service = Service::where('transaction_id', $transaction->id)->first();

        if ($service) {
            return redirect()->route('services.invoice', $service);
        }

        $transaction->load(['items.product', 'customer', 'shipment']);

        $store = $this->storeProfile();
        $warrantyTermLines = Setting::warrantyTermLines(Setting::POS_WARRANTY_TERMS);

        $itemsTable = $transaction->items->map(function ($item) {
            $name = strtoupper($item->productDisplayName());
            $serialNumber = $item->serialNumberDisplay();
            $description = e($name);

            if ($serialNumber !== '') {
                $description .= '<br><small>SN: '.e($serialNumber).'</small>';
            }

            return '<tr><td>'.e((string) $item->quantity).'</td><td>'.$description.'</td><td style="text-align:right;">'.e(number_format((float) $item->total, 0, ',', '.')).'</td></tr>';
        })->implode('');

        $customTemplate = $this->resolveCustomTemplate(
            Setting::POS_INVOICE_TEMPLATE_HTML,
            DocumentTemplate::defaultPosInvoiceTemplate()
        );

        if (! $customTemplate) {
            return view('pos.receipt', [
                'transaction' => $transaction,
                'store' => $store,
                'receiver' => auth()->user(),
                'whatsAppReviewNotification' => $whatsAppNotification->forTransaction($transaction),
                'warrantyTermLines' => $warrantyTermLines,
            ]);
        }

        $renderedHtml = DocumentTemplate::render($customTemplate, [
            'store_name' => e((string) ($store['name'] ?? '')),
            'store_address' => e((string) ($store['address'] ?? '')),
            'store_phone' => e((string) ($store['phone'] ?? '')),
            'store_bank_accounts' => DocumentTemplate::bankAccountsHtml($store['bank_account_numbers'] ?? []),
            'store_bank_account_number' => e(implode(', ', $store['bank_account_numbers'] ?? [])),
            'store_npwp' => filled($store['npwp_number'] ?? null) ? '<div>NPWP: '.e((string) $store['npwp_number']).'</div>' : '',
            'store_npwp_number' => e((string) ($store['npwp_number'] ?? '')),
            'invoice_number' => e((string) $transaction->invoice_number),
            'invoice_date' => e($transaction->created_at->format('d/m/Y H:i')),
            'customer_name' => e((string) ($transaction->customer?->name ?? '-')),
            'payment_method' => e((string) strtoupper(str_replace('-', ' ', (string) $transaction->payment_method))),
            'items_table' => $itemsTable,
            'subtotal' => e(number_format((float) $transaction->subtotal, 0, ',', '.')),
            'discount' => e(number_format((float) $transaction->discount, 0, ',', '.')),
            'tax_amount' => e(number_format((float) $transaction->tax_amount, 0, ',', '.')),
            'shipping_cost' => e(number_format((float) $transaction->shipping_cost, 0, ',', '.')),
            'total' => e(number_format((float) $transaction->total, 0, ',', '.')),
            'paid_amount' => e(number_format((float) $transaction->paid_amount, 0, ',', '.')),
            'remaining_amount' => e(number_format(max((float) $transaction->total - (float) $transaction->paid_amount, 0), 0, ',', '.')),
            'change_amount' => e(number_format((float) $transaction->change_amount, 0, ',', '.')),
            'warranty_terms' => Setting::warrantyTermsHtml(Setting::POS_WARRANTY_TERMS),
        ]);

        return view('documents.print-template', [
            'title' => 'Invoice ' . $transaction->invoice_number,
            'renderedHtml' => $renderedHtml,
            'whatsAppReviewNotification' => $whatsAppNotification->forTransaction($transaction),
        ]);
    }


    public function downloadInvoicePdf(Transaction $transaction)
    {
        $service = Service::where('transaction_id', $transaction->id)->first();

        if ($service) {
            return redirect()->route('services.invoice', $service);
        }

        return $this->invoicePdfResponse($transaction);
    }

    public function publicInvoicePdf(Transaction $transaction)
    {
        abort_if(Service::where('transaction_id', $transaction->id)->exists(), 404);

        return $this->invoicePdfResponse($transaction);
    }

    public function sendInvoiceWhatsApp(Transaction $transaction, WhatsAppService $whatsAppService)
    {
        abort_if(Service::where('transaction_id', $transaction->id)->exists(), 404);

        $transaction->load(['customer', 'items']);

        $customerPhone = $transaction->customer?->phone;
        $customerName = $transaction->customer?->name ?? 'Pelanggan';
        $message = $this->posInvoiceWhatsAppMessage($transaction, $customerName);
        $whatsAppLink = $whatsAppService->buildWebLink($customerPhone, $message)
            ?? $whatsAppService->buildLink($customerPhone, $message);

        if (! $whatsAppLink) {
            return back()->withErrors(['transaction' => 'Nomor WhatsApp customer belum tersedia atau tidak valid.']);
        }

        return redirect()->away($whatsAppLink);
    }


    private function posInvoiceWhatsAppMessage(Transaction $transaction, string $customerName): string
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $invoiceUrl = $this->signedInvoiceDownloadUrl($transaction);
        $maxWarrantyDays = (int) $transaction->items->max(fn ($item) => $item->productWarrantyDays()) ?: 0;
        $warrantyEnd = $maxWarrantyDays > 0
            ? $transaction->created_at->copy()->addDays($maxWarrantyDays)->format('d/m/Y')
            : '-';
        $total = number_format((float) $transaction->total, 0, ',', '.');
        $storeContact = filled($storePhone) ? $storePhone : $storeName;

        return implode("\n", [
            "Halo {$customerName}, Terima kasih. Invoice POS {$transaction->invoice_number} sudah dibuat.",
            '',
            'Ringkasan',
            "- Total belanja: Rp {$total}",
            "- Garansi: {$maxWarrantyDays} hari",
            "- Garansi s/d: {$warrantyEnd}",
            '',
            'Download invoice PDF:',
            $invoiceUrl,
            '',
            "Semoga barang berfungsi normal. Jika ada kendala, silakan hubungi kami. Kontak toko: {$storeContact}",
        ]);
    }

    private function invoicePdfResponse(Transaction $transaction)
    {
        $transaction->load(['items.product', 'customer', 'shipment']);

        $store = $this->storeProfile();
        $warrantyTermLines = Setting::warrantyTermLines(Setting::POS_WARRANTY_TERMS);
        $printedAt = now();
        $filenameInvoice = str_replace(['/', '\\'], '-', (string) $transaction->invoice_number);
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $html = view('pos.invoice-a4-pdf', [
            'transaction' => $transaction,
            'store' => $store,
            'receiver' => auth()->user(),
            'warrantyTermLines' => $warrantyTermLines,
            'printedAt' => $printedAt,
        ])->render();

        $pdf = new Mpdf([
            'format' => 'A4',
            'mode' => 'utf-8',
            'margin_left' => 4,
            'margin_right' => 4,
            'margin_top' => 4,
            'margin_bottom' => 4,
            'tempDir' => $tempDir,
        ]);
        $pdf->shrink_tables_to_fit = 1;
        $pdf->WriteHTML($html);

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-pos-' . $filenameInvoice . '.pdf"',
        ]);
    }

    private function signedInvoiceDownloadUrl(Transaction $transaction): string
    {
        $relativeUrl = URL::temporarySignedRoute(
            'pos.invoice.public.pdf',
            now()->addDays(7),
            ['transaction' => $transaction],
            false
        );

        return url($relativeUrl);
    }

    public function getProductPrices(Request $request)
    {
        $customerId = $request->integer('customer_id');
        
        if (!$customerId) {
            return response()->json(['prices' => []]);
        }

        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json(['prices' => []]);
        }

        $priceTier = $this->resolvePriceTierForCustomer($customer);
        
        $products = Product::all();
        $prices = [];

        foreach ($products as $product) {
            $price = $this->resolveProductPriceByTier($product, $priceTier);
            $prices[$product->id] = $price;
        }

        return response()->json([
            'price_tier' => $priceTier,
            'prices' => $prices,
        ]);
    }

    public function recalculateCart(Request $request)
    {
        $customerId = $request->integer('customer_id');
        $cart = session('cart', []);

        if (empty($cart)) {
            return response()->json(['error' => 'Cart is empty'], 400);
        }

        if ($customerId && ! Customer::whereKey($customerId)->exists()) {
            return response()->json(['error' => 'Customer not found'], 404);
        }

        $this->recalculateCartPricesForCustomerId($customerId ?: null);

        [$cartItems, $subtotal] = $this->cartItems();

        return response()->json([
            'cartItems' => array_map(function ($item) {
                return [
                    'product_id' => $item['product']->id,
                    'name' => $item['product']->name,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ];
            }, $cartItems),
            'subtotal' => $subtotal,
        ]);
    }

    private function resolveCustomTemplate(string $key, string $defaultTemplate): ?string
    {
        $stored = Setting::query()->where('key', $key)->value('value');
        if (! is_string($stored)) {
            return null;
        }

        $normalized = trim($stored);

        if ($normalized === '' || $normalized === trim($defaultTemplate)) {
            return null;
        }

        return $stored;
    }

    public function printReceiver(Transaction $transaction)
    {
        $transaction->load('customer');

        if (! $transaction->customer) {
            abort(404);
        }

        return view('pos.receiver-print', [
            'transaction' => $transaction,
            'store' => $this->storeProfile(),
        ]);
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        if (Service::where('transaction_id', $transaction->id)->exists()) {
            return back()->withErrors([
                'transaction' => 'Transaksi ini terhubung dengan data service dan tidak dapat dihapus.',
            ]);
        }

        DB::transaction(function () use ($transaction) {
            $transaction->load('items');

            foreach ($transaction->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $product->increment('stock', $item->quantity);

                foreach ($item->serial_numbers ?? [] as $serialNumber) {
                    $product->serialNumbers()->firstOrCreate([
                        'serial_number' => $serialNumber,
                    ]);
                }
            }

            StockMovement::where('source', 'pos')
                ->where('reference', $transaction->id)
                ->delete();

            Warranty::where('type', Warranty::TYPE_PRODUCT)
                ->where('reference_id', $transaction->id)
                ->delete();

            Finance::where('reference_type', 'pos')
                ->where('reference_id', $transaction->id)
                ->delete();

            $cashAccount = CashAccount::query()->first();
            if ($cashAccount) {
                $cashAccount->decrement('balance', $transaction->total);
            }

            $transaction->items()->delete();
            $transaction->delete();
        });

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }



    private function buildSoldProductsReportData(Request $request, bool $paginate): array
    {
        $dateFrom = $this->parseReportDate($request->query('sold_date_from'));
        $dateTo = $this->parseReportDate($request->query('sold_date_to'));
        $search = trim((string) $request->query('sold_search', ''));
        $paymentMethod = (string) $request->query('sold_payment_method', '');
        $paymentMethod = array_key_exists($paymentMethod, $this->paymentMethods()) ? $paymentMethod : null;

        $query = TransactionItem::query()
            ->whereHas('transaction', function ($transactionQuery): void {
                $transactionQuery->whereDoesntHave('service');
            })
            ->with([
                'product:id,name,sku',
                'transaction:id,invoice_number,customer_id,payment_method,created_at',
                'transaction.customer:id,name',
            ]);

        $this->applySoldProductsReportFilters($query, $search !== '' ? $search : null, $paymentMethod, $dateFrom, $dateTo);

        $summaryQuery = clone $query;
        $summary = [
            'quantity' => (int) (clone $summaryQuery)->sum('quantity'),
            'discount' => (float) (clone $summaryQuery)->sum('discount'),
            'total' => (float) (clone $summaryQuery)->sum('total'),
            'hpp' => (float) (clone $summaryQuery)->sum(DB::raw('COALESCE(subtotal_hpp, COALESCE(hpp, 0) * quantity)')),
        ];
        $summary['profit'] = $summary['total'] - $summary['hpp'];

        $items = $query
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->select('transaction_items.*')
            ->latest('transactions.created_at')
            ->latest('transaction_items.id');

        $items = $paginate
            ? $items->paginate(15, ['transaction_items.*'], 'sold_products_page')->withQueryString()
            : $items->get();

        return [
            'items' => $items,
            'summary' => $summary,
            'dateFrom' => $dateFrom?->toDateString(),
            'dateTo' => $dateTo?->toDateString(),
            'filters' => [
                'search' => $search,
                'paymentMethod' => $paymentMethod,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'label' => $this->buildSoldProductsReportFilterLabel($search !== '' ? $search : null, $paymentMethod, $dateFrom, $dateTo),
            ],
        ];
    }

    private function applySoldProductsReportFilters($query, ?string $search, ?string $paymentMethod, ?Carbon $dateFrom, ?Carbon $dateTo): void
    {
        $query
            ->when($paymentMethod, function ($query, string $paymentMethod): void {
                $query->whereHas('transaction', function ($transactionQuery) use ($paymentMethod): void {
                    $transactionQuery->where('payment_method', $paymentMethod);
                });
            })
            ->when($dateFrom, function ($query, Carbon $dateFrom): void {
                $query->whereHas('transaction', function ($transactionQuery) use ($dateFrom): void {
                    $transactionQuery->where('created_at', '>=', $dateFrom->copy()->startOfDay());
                });
            })
            ->when($dateTo, function ($query, Carbon $dateTo): void {
                $query->whereHas('transaction', function ($transactionQuery) use ($dateTo): void {
                    $transactionQuery->where('created_at', '<=', $dateTo->copy()->endOfDay());
                });
            })
            ->when($search, function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('product_name', 'like', '%' . $search . '%')
                        ->orWhere('product_sku', 'like', '%' . $search . '%')
                        ->orWhereHas('product', function ($productQuery) use ($search): void {
                            $productQuery->where('name', 'like', '%' . $search . '%')
                                ->orWhere('sku', 'like', '%' . $search . '%');
                        })->orWhereHas('transaction', function ($transactionQuery) use ($search): void {
                        $transactionQuery->where('invoice_number', 'like', '%' . $search . '%')
                            ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                                $customerQuery->where('name', 'like', '%' . $search . '%');
                            });
                    });
                });
            });
    }

    private function parseReportDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function buildSoldProductsReportFilterLabel(?string $search, ?string $paymentMethod, ?Carbon $dateFrom, ?Carbon $dateTo): string
    {
        $filters = [];

        if ($search) {
            $filters[] = 'Pencarian: ' . $search;
        }

        if ($paymentMethod) {
            $filters[] = 'Metode bayar: ' . $this->paymentMethodLabel($paymentMethod);
        }

        if ($dateFrom || $dateTo) {
            $filters[] = 'Periode: ' . ($dateFrom?->format('d/m/Y') ?? 'awal') . ' - ' . ($dateTo?->format('d/m/Y') ?? 'akhir');
        }

        return $filters === [] ? 'Semua data' : implode(' | ', $filters);
    }

    private function paymentMethods(): array
    {
        return [
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'e-wallet' => 'E-Wallet',
            'debt' => 'Hutang',
        ];
    }

    private function paymentMethodLabel(string $paymentMethod): string
    {
        return $this->paymentMethods()[$paymentMethod] ?? ($paymentMethod !== '' ? ucfirst($paymentMethod) : '-');
    }

    protected function defaultTaxRate(): float
    {
        return max(0, min(100, (float) (Setting::getNumericValue(Setting::POS_DEFAULT_PPN_RATE) ?? 0)));
    }

    protected function resolvePriceTierForCustomer(?Customer $customer): string
    {
        if (!$customer) {
            return self::PRICE_TIER_REGULAR;
        }

        $category = strtolower(trim((string) ($customer->category ?? '')));

        return match ($category) {
            'pelanggan pedagang besar' => self::PRICE_TIER_WHOLESALE,
            'pelanggan pedagang kecil' => self::PRICE_TIER_RETAIL,
            default => self::PRICE_TIER_REGULAR,
        };
    }

    protected function resolveProductPriceByTier(Product $product, string $tier): float
    {
        return match ($tier) {
            self::PRICE_TIER_WHOLESALE => (float) ($product->wholesale_price ?? $product->price),
            self::PRICE_TIER_RETAIL => (float) ($product->retail_price ?? $product->price),
            default => (float) $product->price,
        };
    }


    protected function persistSelectedCustomerId($customerId): ?int
    {
        $customerId = filled($customerId) ? (int) $customerId : null;

        if ($customerId) {
            session(['pos_selected_customer_id' => $customerId]);

            return $customerId;
        }

        session()->forget('pos_selected_customer_id');

        return null;
    }

    protected function recalculateCartPricesForCustomerId(?int $customerId): void
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return;
        }

        $customer = $customerId ? Customer::find($customerId) : null;
        $priceTier = $this->resolvePriceTierForCustomer($customer);
        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        foreach ($cart as $productId => $cartItem) {
            $product = $products->get($productId);

            if (! $product) {
                continue;
            }

            $quantity = is_array($cartItem) ? (int) ($cartItem['quantity'] ?? 1) : (int) $cartItem;

            if (is_array($cartItem) && (bool) ($cartItem['manual_price'] ?? false)) {
                $cart[$productId] = [
                    'quantity' => $quantity,
                    'price' => (float) ($cartItem['price'] ?? $product->price),
                    'manual_price' => true,
                    ...(! empty($cartItem['serial_numbers']) ? ['serial_numbers' => $cartItem['serial_numbers']] : []),
                ];

                continue;
            }

            $cart[$productId] = [
                'quantity' => $quantity,
                'price' => $this->resolveProductPriceByTier($product, $priceTier),
                ...(is_array($cartItem) && ! empty($cartItem['serial_numbers']) ? ['serial_numbers' => $cartItem['serial_numbers']] : []),
            ];
        }

        session(['cart' => $cart]);
    }

    protected function calculateTaxSummary(float $subtotal, float $discount = 0, float $taxRate = 0): array
    {
        $normalizedRate = max(0, min(100, $taxRate));
        $taxBase = round(max($subtotal - $discount, 0), 2);
        $taxAmount = round($taxBase * ($normalizedRate / 100), 2);
        $grandTotal = round($taxBase + $taxAmount, 2);

        return [
            'grand_total' => $grandTotal,
            'tax_base' => $taxBase,
            'tax_amount' => $taxAmount,
        ];
    }

    protected function clearPendingCartWhenEnteringPosFromOutside(Request $request): void
    {
        $referer = $request->headers->get('referer');

        if (! is_string($referer) || trim($referer) === '') {
            return;
        }

        $previousPath = trim((string) (parse_url($referer, PHP_URL_PATH) ?? ''), '/');
        $previousPath = $previousPath === '' ? '/' : $previousPath;

        if ($previousPath === 'pos' || str_starts_with($previousPath, 'pos/')) {
            return;
        }

        session()->forget(['cart', 'pos_selected_customer_id', 'pos_shipping_quote']);
    }

    protected function cartItems(): array
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return [[], 0];
        }

        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');
        $items = [];
        $subtotal = 0;

        foreach ($cart as $productId => $cartItem) {
            $product = $products->get($productId);

            if (! $product) {
                continue;
            }

            $quantity = is_array($cartItem)
                ? (int) ($cartItem['quantity'] ?? 0)
                : (int) $cartItem;
            $price = is_array($cartItem)
                ? (float) ($cartItem['price'] ?? $product->price)
                : (float) $product->price;
            $lineTotal = $price * $quantity;

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'price' => $price,
                'subtotal' => $lineTotal,
                'serial_numbers' => is_array($cartItem) ? ($cartItem['serial_numbers'] ?? []) : [],
            ];

            $subtotal += $lineTotal;
        }

        return [$items, $subtotal];
    }

    protected function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = Setting::getValue(Setting::TRANSACTION_PREFIX, 'INV');
        $padding = (int) Setting::getValue(Setting::TRANSACTION_PADDING, 4);

        return SequentialDocumentNumber::next(
            Transaction::query()->whereDate('transactions.created_at', now()->toDateString()),
            'transactions.invoice_number',
            $prefix,
            $date,
            $padding
        );
    }

    protected function createProductWarranty(Transaction $transaction, Product $product, int $quantity): void
    {
        if (($product->warranty_days ?? 0) <= 0) {
            return;
        }

        Warranty::create([
            'type' => Warranty::TYPE_PRODUCT,
            'reference_id' => $transaction->id,
            'customer_id' => $transaction->customer_id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays($product->warranty_days)->toDateString(),
            'description' => 'Garansi produk ' . $product->name . ' (Qty: ' . $quantity . ')',
            'status' => Warranty::STATUS_ACTIVE,
        ]);
    }

    protected function storeProfile(): array
    {
        return [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'bank_account_number' => Setting::getValue(Setting::STORE_BANK_ACCOUNT_NUMBER),
            'bank_account_numbers' => Setting::getBankAccountNumbers(),
            'npwp_number' => Setting::getValue(Setting::STORE_NPWP_NUMBER),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];
    }

    private function normalizeServiceSearchNumber(mixed $search): ?int
    {
        if ($search === null) {
            return null;
        }

        $normalizedSearch = strtolower(trim((string) $search));
        $normalizedSearch = ltrim($normalizedSearch, '#');
        if (str_starts_with($normalizedSearch, 'svc/')) {
            $segments = array_values(array_filter(explode('/', $normalizedSearch)));
            $normalizedSearch = end($segments) ?: $normalizedSearch;
        } elseif (preg_match('/^svc-(\d{8})-(\d+)$/i', $normalizedSearch, $matches)) {
            $normalizedSearch = $matches[2];
        }

        if (! is_numeric($normalizedSearch)) {
            return null;
        }

        $serviceNumber = ltrim($normalizedSearch, '0');

        return $serviceNumber === '' ? 0 : (int) $serviceNumber;
    }

    private function normalizeCode39Value(string $value): string
    {
        $normalized = strtoupper(trim($value));
        $normalized = trim($normalized, '*');

        return preg_replace('/[^0-9A-Z .\-\/$+%]/', '-', $normalized) ?? '';
    }

}
