<?php

namespace App\Http\Controllers;

use App\Events\DashboardRealtimeEvent;
use App\Events\ServiceStatusUpdated;
use App\Http\Controllers\Concerns\EnsuresServiceDetailsEditable;
use App\Models\Category;
use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\ServicePhoto;
use App\Models\ServiceJob;
use App\Models\Setting;
use App\Services\ServiceWhatsAppNotification;
use App\Services\WhatsAppService;
use App\Support\DocumentTemplate;
use App\Support\Realtime;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Barryvdh\DomPDF\Facade\Pdf;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ServiceController extends Controller
{
    use EnsuresServiceDetailsEditable;

    private const WARRANTY_REFUND_NOTE_PREFIX = 'Refund sparepart garansi';
    private const SERVICE_RETURN_NOTE_PREFIX = 'Pengembalian sparepart dari service';
    private const PRICE_TIER_REGULAR = 'regular';
    private const PRICE_TIER_WHOLESALE = 'wholesale';
    private const PRICE_TIER_RETAIL = 'retail';

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $status = in_array($status, Service::STATUSES, true) ? $status : null;
        $requestedSparepartsTab = $request->query('tab') === 'spareparts';
        $canViewSparepartsReport = Gate::allows('service.spareparts_report');

        if ($requestedSparepartsTab && ! $canViewSparepartsReport) {
            abort(403);
        }

        $activeTab = $requestedSparepartsTab ? 'spareparts' : 'services';
        $serviceNumber = $this->normalizeServiceSearchNumber($search);

        $services = Service::with(['customer', 'serviceWarranty', 'transaction'])
            ->withSum('items', 'total')
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($search, function ($query) use ($search, $serviceNumber) {
                $query->where(function ($query) use ($search, $serviceNumber) {
                    $query->where('device', 'like', '%' . $search . '%')
                        ->orWhere('serial_number', 'like', '%' . $search . '%')
                        ->orWhereHas('customer', function ($query) use ($search) {
                            $query->where('name', 'like', '%' . $search . '%');
                        });

                    if ($serviceNumber !== null) {
                        $query->orWhere('id', $serviceNumber);
                    }
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $sparepartReport = $canViewSparepartsReport
            ? $this->buildSparepartsReportData($request, true)
            : [
                'items' => collect(),
                'summary' => ['quantity' => 0, 'total' => 0.0, 'hpp' => 0.0, 'profit' => 0.0],
                'dateFrom' => $request->query('date_from'),
                'dateTo' => $request->query('date_to'),
            ];

        return view('services.index', [
            'services' => $services,
            'search' => $search,
            'status' => $status,
            'statuses' => Service::STATUSES,
            'activeTab' => $activeTab,
            'sparepartItems' => $sparepartReport['items'],
            'sparepartSummary' => $sparepartReport['summary'],
            'dateFrom' => $sparepartReport['dateFrom'],
            'dateTo' => $sparepartReport['dateTo'],
        ]);
    }

    public function downloadSparepartsReportPdf(Request $request)
    {
        $report = $this->buildSparepartsReportData($request, false);
        $printedAt = now();

        $pdf = Pdf::loadView('services.spareparts-report-pdf', [
            'items' => $report['items'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'printedAt' => $printedAt,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('laporan-sparepart-service-' . $printedAt->format('Ymd-His') . '.pdf');
    }

    public function downloadSparepartsReportXlsx(Request $request)
    {
        $report = $this->buildSparepartsReportData($request, false);
        $printedAt = now();
        $filename = 'laporan-sparepart-service-' . $printedAt->format('Ymd-His') . '.xlsx';

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Laporan Sparepart Service')
            ->setSubject('Laporan sparepart yang digunakan pada service');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sparepart Service');

        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'Laporan Sparepart yang Digunakan');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->setCellValue('A2', 'Dicetak');
        $sheet->setCellValue('B2', $printedAt->format('d/m/Y H:i'));
        $sheet->setCellValue('A3', 'Filter');
        $sheet->setCellValue('B3', $report['filters']['label']);

        $headers = [
            'Tanggal Pakai',
            'No. Service',
            'Customer',
            'Perangkat',
            'Status',
            'SKU',
            'Sparepart',
            'Qty',
            'Harga',
            'Subtotal',
            'HPP',
            'Estimasi Laba',
        ];
        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:L5')->getFont()->setBold(true);
        $sheet->getStyle('A5:L5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE5E7EB');

        $row = 6;
        foreach ($report['items'] as $item) {
            $hppTotal = (float) ($item->hpp ?? 0) * (int) $item->quantity;
            $sheet->fromArray([
                $item->created_at?->format('d/m/Y H:i') ?? '-',
                $item->service?->service_number ?? '-',
                $item->service?->customer?->name ?? '-',
                $item->service?->device ?? '-',
                ucfirst((string) ($item->service?->status ?? '-')),
                $item->product?->sku ?? '-',
                $item->product?->name ?? '-',
                (int) $item->quantity,
                (float) $item->price,
                (float) $item->total,
                $hppTotal,
                (float) $item->total - $hppTotal,
            ], null, 'A' . $row);
            $row++;
        }

        $summaryRow = max($row, 6) + 1;
        $sheet->setCellValue('G' . $summaryRow, 'Total');
        $sheet->setCellValue('H' . $summaryRow, $report['summary']['quantity']);
        $sheet->setCellValue('J' . $summaryRow, $report['summary']['total']);
        $sheet->setCellValue('K' . $summaryRow, $report['summary']['hpp']);
        $sheet->setCellValue('L' . $summaryRow, $report['summary']['profit']);
        $sheet->getStyle('G' . $summaryRow . ':L' . $summaryRow)->getFont()->setBold(true);

        $sheet->getStyle('A5:L' . $summaryRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('H6:H' . $summaryRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('I6:L' . $summaryRow)->getNumberFormat()->setFormatCode('#,##0');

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

    private function buildSparepartsReportData(Request $request, bool $paginate): array
    {
        $dateFrom = $this->parseReportDate($request->query('date_from'));
        $dateTo = $this->parseReportDate($request->query('date_to'));
        $status = $request->query('status');
        $status = in_array($status, Service::STATUSES, true) ? $status : null;
        $search = $request->query('search');
        $serviceNumber = $this->normalizeServiceSearchNumber($search);

        $query = ServiceItem::query()
            ->with([
                'product:id,name,sku',
                'service:id,customer_id,device,status,created_at,received_at',
                'service.customer:id,name',
            ]);

        $this->applySparepartsReportFilters($query, $search, $serviceNumber, $status, $dateFrom, $dateTo);

        $summaryQuery = clone $query;
        $summary = [
            'quantity' => (int) (clone $summaryQuery)->sum('quantity'),
            'total' => (float) (clone $summaryQuery)->sum('total'),
            'hpp' => (float) (clone $summaryQuery)->sum(DB::raw('COALESCE(hpp, 0) * quantity')),
        ];
        $summary['profit'] = $summary['total'] - $summary['hpp'];

        $items = $query
            ->latest('service_items.created_at')
            ->latest('service_items.id');

        $items = $paginate
            ? $items->paginate(15, ['*'], 'spareparts_page')->withQueryString()
            : $items->get();

        return [
            'items' => $items,
            'summary' => $summary,
            'dateFrom' => $dateFrom?->toDateString(),
            'dateTo' => $dateTo?->toDateString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'label' => $this->buildSparepartsReportFilterLabel($search, $status, $dateFrom, $dateTo),
            ],
        ];
    }

    private function applySparepartsReportFilters($query, ?string $search, ?int $serviceNumber, ?string $status, ?Carbon $dateFrom, ?Carbon $dateTo): void
    {
        $query
            ->when($status, function ($query, $status): void {
                $query->whereHas('service', function ($serviceQuery) use ($status): void {
                    $serviceQuery->where('status', $status);
                });
            })
            ->when($dateFrom, function ($query, Carbon $dateFrom): void {
                $query->where('service_items.created_at', '>=', $dateFrom->copy()->startOfDay());
            })
            ->when($dateTo, function ($query, Carbon $dateTo): void {
                $query->where('service_items.created_at', '<=', $dateTo->copy()->endOfDay());
            })
            ->when($search, function ($query) use ($search, $serviceNumber): void {
                $query->where(function ($query) use ($search, $serviceNumber): void {
                    $query->whereHas('product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('sku', 'like', '%' . $search . '%');
                    })->orWhereHas('service', function ($serviceQuery) use ($search, $serviceNumber): void {
                        $serviceQuery->where('device', 'like', '%' . $search . '%')
                            ->orWhere('serial_number', 'like', '%' . $search . '%')
                            ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                                $customerQuery->where('name', 'like', '%' . $search . '%');
                            });

                        if ($serviceNumber !== null) {
                            $serviceQuery->orWhere('id', $serviceNumber);
                        }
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

    private function buildSparepartsReportFilterLabel(?string $search, ?string $status, ?Carbon $dateFrom, ?Carbon $dateTo): string
    {
        $filters = [];

        if ($search) {
            $filters[] = 'Pencarian: ' . $search;
        }

        if ($status) {
            $filters[] = 'Status: ' . ucfirst($status);
        }

        if ($dateFrom || $dateTo) {
            $filters[] = 'Periode: ' . ($dateFrom?->format('d/m/Y') ?? 'awal') . ' - ' . ($dateTo?->format('d/m/Y') ?? 'akhir');
        }

        return $filters === [] ? 'Semua data' : implode(' | ', $filters);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('query', ''));

        $suggestions = Service::query()
            ->with('customer:id,name')
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($builder) use ($keyword): void {
                    $builder->where('device', 'like', '%' . $keyword . '%')
                        ->orWhere('serial_number', 'like', '%' . $keyword . '%')
                        ->orWhereHas('customer', function ($customerQuery) use ($keyword): void {
                            $customerQuery->where('name', 'like', '%' . $keyword . '%');
                        });
                });
            })
            ->latest()
            ->limit(8)
            ->get(['id', 'customer_id', 'device', 'serial_number'])
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'service_number' => $service->service_number,
                'customer_name' => $service->customer?->name,
                'device' => $service->device,
                'serial_number' => $service->serial_number,
            ]);

        return response()->json([
            'data' => $suggestions,
        ]);
    }

    public function create(): View
    {
        $customers = Customer::orderBy('name')->get();

        return view('services.create', compact('customers'));
    }

    public function store(Request $request, ServiceWhatsAppNotification $whatsAppNotification): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id', 'required_without:customer_name'],
            'customer_name' => ['nullable', 'string', 'max:255', 'required_without:customer_id'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_address' => ['nullable', 'string'],
            'device' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'accessories' => ['nullable', 'string'],
            'complaint' => ['required', 'string'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'service_fee' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'technician_name' => ['nullable', 'string', 'max:255'],
        ]);

        // Ensure customer_id is either a valid integer or null
        $customerId = null;
        
        if (!empty($validated['customer_id'])) {
            $customerId = (int) $validated['customer_id'];
        } elseif (!empty($validated['customer_name'])) {
            $duplicateCustomer = null;

            if (!empty($validated['customer_email']) || !empty($validated['customer_phone'])) {
                $duplicateCustomer = Customer::query()
                    ->where(function ($query) use ($validated): void {
                        if (!empty($validated['customer_email'])) {
                            $query->where('email', $validated['customer_email']);
                        }

                        if (!empty($validated['customer_phone'])) {
                            if (!empty($validated['customer_email'])) {
                                $query->orWhere('phone', $validated['customer_phone']);
                            } else {
                                $query->where('phone', $validated['customer_phone']);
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
                'name' => $validated['customer_name'],
                'phone' => $validated['customer_phone'] ?? null,
                'email' => $validated['customer_email'] ?? null,
                'address' => $validated['customer_address'] ?? null,
            ]);
            $customerId = $customer->id;
        }

        $serviceFee = (float) ($validated['service_fee'] ?? 0);
        $taxRate = (float) ($validated['tax_rate'] ?? 0);

        $servicePayload = [
            'customer_id' => $customerId,
            'device' => $validated['device'],
            'model' => $validated['model'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'accessories' => $validated['accessories'] ?? null,
            'complaint' => $validated['complaint'],
            'deposit' => $validated['deposit'] ?? 0,
            'service_fee' => $serviceFee,
            'tax_rate' => $taxRate,
            'tax_amount' => $this->calculateInclusiveTaxAmount($serviceFee, $taxRate),
            'warranty_days' => $validated['warranty_days'] ?? 0,
            'status' => Service::STATUS_MENUNGGU,
            'received_at' => now(),
        ];

        // Add technician_name only if column exists in database
        if (Schema::hasColumn('services', 'technician_name')) {
            $servicePayload['technician_name'] = $validated['technician_name'] ?? null;
        }

        $service = Service::create($servicePayload);

        $this->recordServiceDeposit($service, 'DP Service diterima saat service dibuat');

        $service->addLog('Service dibuat');

        Realtime::send(new DashboardRealtimeEvent('service.created', [
            'service_id' => $service->id,
            'service_number' => $service->service_number,
            'status' => $service->status,
        ]));

        $whatsAppLink = null;
        $notifications = $whatsAppNotification->forService($service);
        foreach ($notifications['items'] as $item) {
            if ($item['key'] === 'created') {
                $whatsAppLink = $item['web_link'] ?? $item['link'];
                break;
            }
        }

        $redirect = redirect()->route('services.show', $service)
            ->with('success', 'Service berhasil dicatat.');

        if ($whatsAppLink) {
            $redirect->with('wa_notification_link', $whatsAppLink);
        }

        return $redirect;
    }

    public function show(Service $service, ServiceWhatsAppNotification $whatsAppNotification): View
    {
        $service->load([
            'customer',
            'items.product',
            'logs.user',
            'photos',
            'transaction',
        ]);

        $products = Product::orderBy('name')->get();
        $whatsappNotifications = $whatsAppNotification->forService($service);

        return view('services.show', [
            'service' => $service,
            'products' => $products,
            'statuses' => Service::STATUSES,
            'whatsappNotifications' => $whatsappNotifications,
        ]);
    }


    public function uploadPhotos(Request $request, Service $service): RedirectResponse
    {
        if (! $service->canManagePhotos()) {
            return back()->with('error', 'Foto hanya dapat diupload ketika status service Menunggu atau Dikerjakan.');
        }

        $existingPhotos = $service->photos()->count();
        $remainingSlots = max(10 - $existingPhotos, 0);

        if ($remainingSlots <= 0) {
            return back()->with('error', 'Maksimal 10 foto untuk setiap service sudah tercapai.');
        }

        $validated = $request->validate([
            'photos' => ['required', 'array', 'max:' . $remainingSlots],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
        ], [
            'photos.required' => 'Pilih minimal satu foto untuk diupload.',
            'photos.max' => 'Jumlah foto melebihi batas. Sisa slot foto untuk service ini: ' . $remainingSlots . '.',
            'photos.*.image' => 'File harus berupa gambar jpg, jpeg, png, atau webp.',
            'photos.*.mimes' => 'Format foto harus jpg, jpeg, png, atau webp.',
            'photos.*.max' => 'Ukuran file terlalu besar dan berpotensi gagal diproses server. Upload foto dengan ukuran maksimal 50 MB per file.',
        ]);

        $uploadedCount = 0;

        foreach ($validated['photos'] as $photo) {
            $servicePhoto = $this->storeCompressedServicePhoto($service, $photo);
            if ($servicePhoto) {
                $uploadedCount++;
            }
        }

        if ($uploadedCount === 0) {
            return back()->with('error', 'Foto gagal diproses. Pastikan file gambar valid dan tidak rusak.');
        }

        $service->addLog($uploadedCount . ' foto dokumentasi service diupload');

        return back()->with('success', $uploadedCount . ' foto service berhasil diupload dan dikompres.');
    }

    public function deletePhoto(Service $service, ServicePhoto $photo): RedirectResponse
    {
        if ((int) $photo->service_id !== (int) $service->id) {
            abort(404);
        }

        if (! $service->canManagePhotos()) {
            return back()->with('error', 'Foto hanya dapat dihapus ketika status service Menunggu atau Dikerjakan.');
        }

        Storage::disk('public')->delete($photo->photo_path);
        $photo->delete();
        $service->addLog('Foto dokumentasi service dihapus');

        return back()->with('success', 'Foto service berhasil dihapus.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        if ($this->serviceDetailConflicts($request, $service) !== []) {
            return back()
                ->withErrors(['detail' => $this->serviceDetailLockedMessage($service)])
                ->withInput();
        }

        $validated = $request->validate([
            'diagnosis' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'service_fee' => ['required', 'numeric', 'min:0', 'max:99999999999.99'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'technician_name' => ['nullable', 'string', 'max:255'],
            'items' => ['sometimes', 'array'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $itemsPayload = $validated['items'] ?? [];
        unset($validated['items']);

        if (! Schema::connection($service->getConnectionName())->hasColumn($service->getTable(), 'technician_name')) {
            unset($validated['technician_name']);
        }

        $service->fill($validated);
        $dirty = $service->getDirty();
        $original = $service->getOriginal();

        $service->save();

        $logMessages = [];

        if (array_key_exists('diagnosis', $dirty)) {
            $before = trim((string) ($original['diagnosis'] ?? '')) ?: '-';
            $after = trim((string) ($service->diagnosis ?? '')) ?: '-';
            $logMessages[] = "Diagnosa diperbarui: {$before} → {$after}";
        }

        if (array_key_exists('notes', $dirty)) {
            $before = trim((string) ($original['notes'] ?? '')) ?: '-';
            $after = trim((string) ($service->notes ?? '')) ?: '-';
            $logMessages[] = "Catatan diperbarui: {$before} → {$after}";
        }

        if (array_key_exists('service_fee', $dirty)) {
            $before = $this->formatCurrency((float) ($original['service_fee'] ?? 0));
            $after = $this->formatCurrency((float) ($service->service_fee ?? 0));
            $logMessages[] = "Biaya jasa diperbarui: Rp {$before} → Rp {$after}";
        }

        if (array_key_exists('tax_rate', $dirty)) {
            $before = number_format((float) ($original['tax_rate'] ?? 0), 2, ',', '.');
            $after = number_format((float) ($service->tax_rate ?? 0), 2, ',', '.');
            $logMessages[] = "PPN service diperbarui: {$before}% → {$after}%";
        }

        if (array_key_exists('technician_name', $dirty)) {
            $before = trim((string) ($original['technician_name'] ?? '')) ?: '-';
            $after = trim((string) ($service->technician_name ?? '')) ?: '-';
            $logMessages[] = "Teknisi diperbarui: {$before} → {$after}";
        }

        if (array_key_exists('warranty_days', $dirty)) {
            $before = (int) ($original['warranty_days'] ?? 0);
            $after = (int) ($service->warranty_days ?? 0);
            $logMessages[] = "Garansi diperbarui: {$before} hari → {$after} hari";
        }

        if ($logMessages === []) {
            $logMessages[] = 'Data service diperbarui';
        }

        foreach ($logMessages as $message) {
            $service->addLog($message);
        }

        if ($itemsPayload !== []) {
            $serviceItems = $service->items()->with('product')->get()->keyBy('id');
            foreach ($itemsPayload as $itemId => $itemData) {
                $item = $serviceItems->get((int) $itemId);
                if (! $item) {
                    continue;
                }

                if (array_key_exists('price', $itemData) && $itemData['price'] !== null) {
                    $before = (float) $item->price;
                    $item->price = $itemData['price'];
                    $item->total = round((float) $item->price * (int) $item->quantity, 2);
                    $item->save();

                    if ($before !== (float) $item->price) {
                        $beforeFormatted = $this->formatCurrency($before);
                        $afterFormatted = $this->formatCurrency((float) $item->price);
                        $service->addLog("Harga sparepart {$item->product->name} diperbarui: Rp {$beforeFormatted} → Rp {$afterFormatted}");
                    }
                }
            }
        }

        $service->tax_amount = $this->calculateInclusiveTaxAmount($service->subtotalBeforeTax(), (float) $service->tax_rate);
        $service->save();
        $this->syncPostedServiceTransaction($service);

        return back()->with('success', 'Data service diperbarui.');
    }

    public function destroy(Request $request, Service $service): RedirectResponse
    {
        DB::transaction(function () use ($service) {
            $this->removeServiceFinanceRecords($service);
            $this->removeServiceTransaction($service);
            $this->removeServiceWarranty($service);
            $this->removeServiceStockMovements($service);
            $service->delete();
        });

        return redirect()->route('services.index')->with('success', 'Service berhasil dihapus.');
    }

    protected function formatCurrency(float $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    public function addItem(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'price_tier' => ['nullable', 'in:' . implode(',', [
                self::PRICE_TIER_REGULAR,
                self::PRICE_TIER_WHOLESALE,
                self::PRICE_TIER_RETAIL,
            ])],
        ]);

        try {
            DB::transaction(function () use ($validated, $service) {
                $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

                if ($product->stock < $validated['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok produk tidak mencukupi.',
                    ]);
                }

                $quantity = (int) $validated['quantity'];
                $selectedTier = $this->resolvePriceTierForService(
                    $service,
                    $validated['price_tier'] ?? null
                );
                $unitPrice = $this->resolveProductPriceByTier($product, $selectedTier);
                $hpp = (float) ($product->cost_price ?? 0);
                $warrantyReplacementQty = $this->resolveWarrantyReplacementQuantity($service, $product->id, $quantity);

                if ($warrantyReplacementQty > 0) {
                    ServiceItem::create([
                        'service_id' => $service->id,
                        'product_id' => $product->id,
                        'quantity' => $warrantyReplacementQty,
                        'price' => 0,
                        'total' => 0,
                        'hpp' => $hpp,
                    ]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'type' => StockMovement::TYPE_IN,
                        'source' => 'service',
                        'reference' => $service->id,
                        'quantity' => $warrantyReplacementQty,
                        'note' => sprintf(
                            '%s (service %s) x %d',
                            self::WARRANTY_REFUND_NOTE_PREFIX,
                            $service->service_number,
                            $warrantyReplacementQty
                        ),
                    ]);
                }

                $chargedQty = $quantity - $warrantyReplacementQty;
                if ($chargedQty > 0) {
                    $lineTotal = $unitPrice * $chargedQty;

                    ServiceItem::create([
                        'service_id' => $service->id,
                        'product_id' => $product->id,
                        'quantity' => $chargedQty,
                        'price' => $unitPrice,
                        'total' => $lineTotal,
                        'hpp' => $hpp,
                    ]);
                }

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovement::TYPE_OUT,
                    'source' => 'service',
                    'reference' => $service->id,
                    'quantity' => $quantity,
                    'note' => 'Penggunaan untuk service ' . $service->service_number,
                ]);

                if ($warrantyReplacementQty > 0) {
                    $service->addLog(sprintf(
                        'Garansi: refund sparepart %s x %d ke inventory dan pasang sparepart pengganti tanpa biaya.',
                        $product->name,
                        $warrantyReplacementQty
                    ));
                }

                if ($chargedQty > 0) {
                    $service->addLog(sprintf('Menambahkan sparepart: %s x %d', $product->name, $chargedQty));
                }
            });
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        $service->tax_amount = $this->calculateInclusiveTaxAmount($service->subtotalBeforeTax(), (float) $service->tax_rate);
        $service->save();
        $this->syncPostedServiceTransaction($service);

        return back()->with('success', 'Sparepart ditambahkan.');
    }

    public function deleteItem(Request $request, Service $service, ServiceItem $item): RedirectResponse
    {
        if ($service->id !== $item->service_id) {
            abort(404);
        }

        if ($service->status === Service::STATUS_BATAL) {
            return back()->with('error', 'Sparepart tidak dapat dihapus karena service sudah dibatalkan.');
        }

        DB::transaction(function () use ($service, $item) {
            $item->loadMissing('product');
            $product = Product::lockForUpdate()->findOrFail($item->product_id);
            $itemTotal = (float) $item->total;
            $unitHpp = (float) ($item->hpp ?? $product->cost_price ?? 0);
            $itemHppTotal = $unitHpp * (int) $item->quantity;

            StockMovement::create([
                'product_id' => $product->id,
                'type' => StockMovement::TYPE_IN,
                'source' => 'service',
                'reference' => $service->id,
                'quantity' => $item->quantity,
                'note' => 'Pengembalian sparepart dari service ' . $service->service_number,
            ]);

            if ($service->status === Service::STATUS_DIAMBIL) {
                $this->adjustServiceTransactionAfterItemRemoval($service, $item, $itemTotal, $itemHppTotal);
            }

            $item->delete();

            $service->addLog('Menghapus sparepart: ' . $product->name . ' x ' . $item->quantity);
        });

        return back()->with('success', 'Sparepart dihapus.');
    }

    public function updateStatus(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', Service::STATUSES)],
            'payment_method' => ['nullable', 'in:cash,transfer,e-wallet,debt'],
        ]);

        $statusChanged = false;
        $userId = $request->user()?->id;

        try {
            DB::transaction(function () use (&$statusChanged, $validated, $service, $userId) {
                if ($service->status === $validated['status']) {
                    return;
                }

                $previousStatus = $service->status;
                $updates = ['status' => $validated['status']];

                if ($validated['status'] === Service::STATUS_DIAMBIL && ! $service->picked_up_at) {
                    $updates['picked_up_at'] = now();
                }

                $service->update($updates);
                $service->addLog('Status diubah menjadi ' . $validated['status']);
                $statusChanged = true;

                if ($validated['status'] === Service::STATUS_DIAMBIL) {
                    $this->createServiceWarranty($service);
                    $this->createTransaction($service, $validated['payment_method'] ?? 'cash');
                }

                if (in_array($validated['status'], [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
                    $this->syncWarrantyClaimCompletion($service, $validated['status'], $userId);
                }

                if ($validated['status'] === Service::STATUS_BATAL) {
                    $this->handleServiceCancellation($service, $previousStatus);
                }
            });
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        if ($statusChanged) {
            $service->refresh();

            Realtime::send(new ServiceStatusUpdated($service, $request->user()?->name));

            if (in_array($service->status, [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
                Realtime::send(new DashboardRealtimeEvent('service.completed', [
                    'service_id' => $service->id,
                    'service_number' => $service->service_number,
                    'status' => $service->status,
                ]));
            }
        }

        return back()->with('success', 'Status service diperbarui.');
    }


    public function settleDebt(Request $request, Service $service): RedirectResponse
    {
        $result = DB::transaction(function () use ($service): array {
            $service = Service::query()
                ->with(['transaction', 'items.product'])
                ->lockForUpdate()
                ->findOrFail($service->id);

            if (! $service->transaction) {
                return ['error' => 'Transaksi service belum tersedia.'];
            }

            $transaction = Transaction::query()->lockForUpdate()->find($service->transaction->id);

            if (! $transaction) {
                return ['error' => 'Transaksi service tidak ditemukan.'];
            }

            if ($transaction->payment_method !== 'debt') {
                return ['error' => 'Transaksi service ini bukan hutang.'];
            }

            // Transaksi service lama dapat menyimpan DP hanya pada services.deposit,
            // sementara transactions.paid_amount masih nol. Normalisasikan DP agar
            // pelunasan tidak kembali menagih DP dan membuat saldo piutang negatif.
            $effectivePaidAmount = max(
                (float) $transaction->paid_amount,
                min((float) $service->deposit, (float) $transaction->total)
            );
            $remaining = round((float) $transaction->total - $effectivePaidAmount, 2);

            $ledgerOutstanding = round((float) Finance::query()
                ->where('reference_type', 'service')
                ->where('reference_id', $service->id)
                ->where('category', 'Hutang')
                ->where('debt_direction', 'in')
                ->sum('nominal'), 2);

            if ($remaining < 0.01) {
                return ['error' => 'Hutang service ini sudah lunas.'];
            }

            $amount = round(min($remaining, max($ledgerOutstanding, 0)), 2);

            if ($amount < 0.01) {
                return ['error' => 'Saldo piutang service ini sudah lunas atau perlu direkonsiliasi.'];
            }

            $session = CashSession::active()->latest('opened_at')->first();
            $newPaidAmount = round(min((float) $transaction->total, $effectivePaidAmount + $amount), 2);

            $transaction->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => round(max($newPaidAmount - (float) $transaction->total, 0), 2),
            ]);

            $hasSalesEntry = Finance::query()
                ->where('reference_type', 'service')
                ->where('reference_id', $service->id)
                ->where('type', 'income')
                ->where('category', 'Penjualan')
                ->exists();

            if (! $hasSalesEntry) {
                Finance::create([
                    'cash_session_id' => $session?->id,
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'income',
                    'category' => 'Penjualan',
                    'nominal' => $amount,
                    'note' => 'Pelunasan Hutang Service - ' . $transaction->invoice_number,
                    'recorded_at' => now()->toDateString(),
                    'impact_cash' => true,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            Finance::create([
                'cash_session_id' => $session?->id,
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => -$amount,
                'note' => 'Pengurang Piutang Service - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            $service->addLog('Pelunasan hutang service: Rp ' . number_format($amount, 0, ',', '.'));
            $service->addLog('Status pembayaran service diperbarui: lunas');

            return [
                'remaining_after' => round(max((float) $transaction->total - $newPaidAmount, 0), 2),
            ];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['service' => $result['error']]);
        }

        $remainingAfter = (float) ($result['remaining_after'] ?? 0);

        return back()->with('success', $remainingAfter >= 0.01
            ? 'Pembayaran hutang service berhasil dicatat. Sisa hutang: Rp ' . number_format($remainingAfter, 0, ',', '.')
            : 'Hutang service berhasil dilunasi.')
            ->with('settle_debt_alert_ok', true);
    }

    public function status(Service $service): JsonResponse
    {
        $service->loadMissing('customer');

        return response()->json([
            'id' => $service->id,
            'service_number' => $service->service_number,
            'status' => $service->status,
            'device' => $service->device,
            'model' => $service->model,
            'customer' => $service->customer?->name,
            'received_at' => $service->received_at?->toIso8601String(),
            'picked_up_at' => $service->picked_up_at?->toIso8601String(),
            'updated_at' => $service->updated_at?->toIso8601String(),
        ]);
    }

    protected function syncWarrantyClaimCompletion(Service $service, string $serviceStatus, ?int $userId): void
    {
        if (! $service->warranty_claim_id) {
            return;
        }

        $service->loadMissing(['warrantyClaim.serviceJob', 'warrantyClaim.warranty']);
        $claim = $service->warrantyClaim;

        if (! $claim) {
            return;
        }

        $serviceJob = $claim->serviceJob;

        if (
            $serviceJob
            && $serviceJob->status !== ServiceJob::STATUS_COMPLETED
            && $serviceJob->status !== ServiceJob::STATUS_CANCELLED
        ) {
            $serviceJob->update([
                'status' => ServiceJob::STATUS_COMPLETED,
                'completed_at' => $serviceJob->completed_at ?? now(),
            ]);
        }

        if ($serviceStatus !== Service::STATUS_DIAMBIL) {
            return;
        }

        if ($claim->status !== WarrantyClaim::STATUS_RESOLVED && $claim->status !== WarrantyClaim::STATUS_CLOSED) {
            $claim->transitionStatus(
                WarrantyClaim::STATUS_RESOLVED,
                'Service garansi selesai dan sudah diambil.',
                $userId
            );
        }

        if ($claim->status === WarrantyClaim::STATUS_CLOSED) {
            return;
        }

        $claim->transitionStatus(
            WarrantyClaim::STATUS_CLOSED,
            'Klaim garansi ditutup otomatis setelah perangkat diambil.',
            $userId
        );
        $claim->update(['closed_at' => now()]);

        $warranty = $claim->warranty;
        if ($warranty) {
            $claimsUsed = $warranty->claims_used + 1;
            $warranty->update([
                'claims_used' => $claimsUsed,
                'status' => $warranty->statusAfterClaimUsage($claimsUsed),
            ]);
        }
    }

    protected function handleServiceCancellation(Service $service, string $previousStatus): void
    {
        $this->restockServiceItems($service);
        $this->removeServiceFinanceRecords($service);
        $this->removeServiceTransaction($service);
        $this->removeServiceWarranty($service);
        $this->recordCancelFeeIncome($service, $previousStatus);
    }

    protected function restockServiceItems(Service $service): void
    {
        $items = $service->items()->with('product')->get();

        foreach ($items as $item) {
            $exists = StockMovement::where('source', 'service')
                ->where('reference', $service->id)
                ->where('product_id', $item->product_id)
                ->where('type', StockMovement::TYPE_IN)
                ->where('note', 'like', self::SERVICE_RETURN_NOTE_PREFIX . '%')
                ->exists();

            if ($exists) {
                continue;
            }

            StockMovement::create([
                'product_id' => $item->product_id,
                'type' => StockMovement::TYPE_IN,
                'source' => 'service',
                'reference' => $service->id,
                'quantity' => $item->quantity,
                'note' => self::SERVICE_RETURN_NOTE_PREFIX . ' ' . $service->service_number,
            ]);
        }
    }

    protected function resolvePriceTierForService(Service $service, ?string $requestedTier): string
    {
        if (in_array($requestedTier, [self::PRICE_TIER_REGULAR, self::PRICE_TIER_WHOLESALE, self::PRICE_TIER_RETAIL], true)) {
            return $requestedTier;
        }

        $category = strtolower(trim((string) ($service->customer?->category ?? '')));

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

    protected function resolveWarrantyReplacementQuantity(Service $service, int $productId, int $requestedQty): int
    {
        if (! $service->warranty_claim_id) {
            return 0;
        }

        $service->loadMissing('warrantyClaim.warranty');
        $warranty = $service->warrantyClaim?->warranty;

        if (! $warranty || $warranty->type !== Warranty::TYPE_SERVICE || ! $warranty->reference_id) {
            return 0;
        }

        $previousQty = (int) ServiceItem::query()
            ->where('service_id', $warranty->reference_id)
            ->where('product_id', $productId)
            ->sum('quantity');

        if ($previousQty <= 0) {
            return 0;
        }

        $alreadyRefundedQty = (int) StockMovement::query()
            ->where('source', 'service')
            ->where('reference', $service->id)
            ->where('product_id', $productId)
            ->where('type', StockMovement::TYPE_IN)
            ->where('note', 'like', self::WARRANTY_REFUND_NOTE_PREFIX . '%')
            ->sum('quantity');

        return max(0, min($requestedQty, $previousQty - $alreadyRefundedQty));
    }


    protected function removeServicePhotoFiles(Service $service): void
    {
        Storage::disk('public')->deleteDirectory('service-photos/' . $service->id);
    }

    protected function removeServiceFinanceRecords(Service $service): void
    {
        $financeRecords = Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->get();

        $cashImpact = $financeRecords
            ->where('impact_cash', true)
            ->sum(function (Finance $finance): float {
                $nominal = (float) $finance->nominal;

                return $finance->type === 'expense' ? -$nominal : $nominal;
            });

        if (abs($cashImpact) > 0.00001) {
            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );

            if ($cashImpact > 0) {
                $cashAccount->decrement('balance', $cashImpact);
            } else {
                $cashAccount->increment('balance', abs($cashImpact));
            }
        }

        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->delete();
    }

    protected function removeServiceTransaction(Service $service): void
    {
        if (! $service->transaction_id) {
            return;
        }

        $transaction = $service->transaction()->first();

        $service->update(['transaction_id' => null]);

        if ($transaction) {
            $transaction->delete();
        }
    }

    protected function removeServiceWarranty(Service $service): void
    {
        Warranty::where('type', Warranty::TYPE_SERVICE)
            ->where('reference_id', $service->id)
            ->delete();
    }

    protected function removeServiceStockMovements(Service $service): void
    {
        $movements = StockMovement::where('source', 'service')
            ->where('reference', $service->id)
            ->get(['product_id', 'type', 'quantity']);

        $stockAdjustments = [];
        foreach ($movements as $movement) {
            $quantity = (int) $movement->quantity;
            $adjustment = $movement->type === StockMovement::TYPE_OUT ? $quantity : -$quantity;
            $stockAdjustments[$movement->product_id] = ($stockAdjustments[$movement->product_id] ?? 0) + $adjustment;
        }

        foreach ($stockAdjustments as $productId => $adjustment) {
            if ($adjustment === 0) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->find($productId);

            if (! $product) {
                continue;
            }

            $product->stock = max(0, (int) $product->stock + $adjustment);
            $product->save();
        }

        DB::table('stock_movements')
            ->where('source', 'service')
            ->where('reference', $service->id)
            ->delete();
    }

    protected function recordCancelFeeIncome(Service $service, string $previousStatus): void
    {
        if (! in_array($previousStatus, [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
            return;
        }

        $cancelFee = (float) $service->service_fee;

        if ($cancelFee <= 0) {
            return;
        }

        $session = CashSession::active()->latest('opened_at')->first();

        Finance::create([
            'cash_session_id' => $session?->id,
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => $cancelFee,
            'note' => 'Biaya cancel service - ' . $service->service_number,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'service',
            'created_by' => auth()->id(),
        ]);

        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );
        $cashAccount->increment('balance', $cancelFee);
    }

    protected function adjustServiceTransactionAfterItemRemoval(
        Service $service,
        ServiceItem $item,
        float $itemTotal,
        float $itemHppTotal
    ): void {
        $this->syncPostedServiceTransaction($service, $item);
        $service->addLog('Pendapatan service diperbarui karena penghapusan sparepart.');
    }

    protected function createTransaction(Service $service, string $paymentMethod = 'cash'): void
    {
        DB::transaction(function () use ($service, $paymentMethod) {
            $service = Service::query()->lockForUpdate()->findOrFail($service->id);

            if ($service->transaction_id) {
                return;
            }

            $items = $service->items()->with('product')->get();
            $subtotal = $service->subtotalBeforeTax();
            $taxAmount = $this->calculateInclusiveTaxAmount($subtotal, (float) $service->tax_rate);
            $totalHpp = 0;
            $totalWarrantyHpp = 0;
            $session = CashSession::active()->latest('opened_at')->first();
            $deposit = (float) $service->deposit;

            $maxAttempts = 5;
            $attempt = 0;

            $paidAmount = $paymentMethod === 'debt'
                ? max(0, $deposit)
                : max(0, $subtotal - $deposit);

            do {
                $attempt++;

                try {
                    $transaction = Transaction::create([
                        'invoice_number' => $this->generateInvoiceNumber(),
                        'customer_id' => $service->customer_id,
                        'subtotal' => $subtotal,
                        'discount' => 0,
                        'tax_rate' => $service->tax_rate,
                        'tax_amount' => $taxAmount,
                        'total' => $subtotal,
                        'payment_method' => $paymentMethod,
                        'paid_amount' => $paidAmount,
                        'change_amount' => 0,
                    ]);

                    break;
                } catch (QueryException $exception) {
                    if (
                        $attempt >= $maxAttempts
                        || ! str_contains((string) $exception->getMessage(), 'transactions_invoice_number_unique')
                    ) {
                        throw $exception;
                    }
                }
            } while ($attempt < $maxAttempts);

            foreach ($items as $item) {
                $hpp = $item->hpp ?? $item->product?->cost_price ?? 0;
                $subtotalHpp = $hpp * $item->quantity;

                if ($service->warranty_claim_id && (float) $item->price <= 0) {
                    $totalWarrantyHpp += $subtotalHpp;
                } else {
                    $totalHpp += $subtotalHpp;
                }

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'product_sku' => $item->product?->sku,
                    'product_warranty_days' => $item->product?->warranty_days,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'discount' => 0,
                    'hpp' => $hpp,
                    'subtotal_hpp' => $subtotalHpp,
                    'total' => $item->total,
                ]);
            }

            if ($service->service_fee > 0) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => null,
                    'product_name' => 'Jasa Service',
                    'product_sku' => 'SERVICE-FEE',
                    'product_warranty_days' => 0,
                    'quantity' => 1,
                    'price' => $service->service_fee,
                    'discount' => 0,
                    'hpp' => 0,
                    'subtotal_hpp' => 0,
                    'total' => $service->service_fee,
                ]);
            }

            $service->update(['transaction_id' => $transaction->id]);
            $service->addLog('Transaksi POS otomatis dibuat: ' . $transaction->invoice_number);

            if ($taxAmount > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'PPN Keluaran',
                    'nominal' => $taxAmount,
                    'note' => 'PPN Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            if ($paymentMethod !== 'debt') {
                $this->recordServiceDeposit($service, 'DP Service - ' . $transaction->invoice_number, $transaction->created_at);

                // Pembayaran sisa (total - deposit)
                $remainingPayment = $subtotal - $deposit;
                if ($remainingPayment > 0) {
                    Finance::create([
                        'cash_session_id' => $session?->id,
                        'reference_type' => 'service',
                        'reference_id' => $service->id,
                        'type' => 'income',
                        'category' => 'Penjualan',
                        'nominal' => $remainingPayment,
                        'note' => 'Pembayaran Service - ' . $transaction->invoice_number,
                        'recorded_at' => $transaction->created_at->toDateString(),
                        'impact_cash' => true,
                        'source' => 'service',
                        'created_by' => auth()->id(),
                    ]);
                }

                $cashAccount = CashAccount::query()->firstOrCreate(
                    ['name' => 'Kas Toko'],
                    ['balance' => 0]
                );
                $cashAccount->increment('balance', max(0, $subtotal - $deposit));
            } else {
                $this->recordServiceDeposit($service, 'DP Service - ' . $transaction->invoice_number, $transaction->created_at);

                $debtAmount = max(0, $subtotal - $deposit);
                Finance::create([
                    'cash_session_id' => $session?->id,
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'income',
                    'category' => 'Hutang',
                    'nominal' => $debtAmount,
                    'note' => 'Piutang Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'debt_direction' => 'in',
                    'created_by' => auth()->id(),
                ]);
            }

            if ($totalHpp > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'HPP',
                    'nominal' => $totalHpp,
                    'note' => 'HPP Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            if ($totalWarrantyHpp > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'HPP Garansi',
                    'nominal' => $totalWarrantyHpp,
                    'note' => 'HPP Garansi Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }


    protected function recordServiceDeposit(Service $service, string $note, ?Carbon $recordedAt = null): bool
    {
        $deposit = (float) $service->deposit;

        if ($deposit <= 0) {
            return false;
        }

        $alreadyRecorded = Finance::query()
            ->where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->where('type', 'income')
            ->where('category', 'DP Service')
            ->exists();

        if ($alreadyRecorded) {
            return false;
        }

        $session = CashSession::active()->latest('opened_at')->first();
        $recordedAt ??= now();

        Finance::create([
            'cash_session_id' => $session?->id,
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'DP Service',
            'nominal' => $deposit,
            'note' => $note,
            'recorded_at' => $recordedAt->toDateString(),
            'impact_cash' => true,
            'source' => 'service',
            'created_by' => auth()->id(),
        ]);

        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );
        $cashAccount->increment('balance', $deposit);

        return true;
    }

    protected function calculateInclusiveTaxAmount(float $amount, float $taxRate): float
    {
        $normalizedRate = max(0, min(100, $taxRate));
        $normalizedAmount = max(0, $amount);

        if ($normalizedRate <= 0 || $normalizedAmount <= 0) {
            return 0;
        }

        return round($normalizedAmount - ($normalizedAmount * (100 / (100 + $normalizedRate))), 2);
    }

    protected function syncPostedServiceTransaction(Service $service, ?ServiceItem $removedItem = null): void
    {
        $service->refresh()->load(['items.product', 'transaction.items']);
        $transaction = $service->transaction;

        if (! $transaction) {
            return;
        }

        if ($removedItem) {
            $transactionItem = $transaction->items()
                ->where('product_id', $removedItem->product_id)
                ->where('price', $removedItem->price)
                ->where('quantity', $removedItem->quantity)
                ->first();

            if (! $transactionItem) {
                $transactionItem = $transaction->items()->where('product_id', $removedItem->product_id)->orderByDesc('id')->first();
            }

            $transactionItem?->delete();
        }

        $subtotal = $service->subtotalBeforeTax();
        $taxAmount = $this->calculateInclusiveTaxAmount($subtotal, (float) $service->tax_rate);
        $paidAmount = $transaction->payment_method === 'debt'
            ? min((float) $transaction->paid_amount, $subtotal)
            : $subtotal;

        $transaction->update([
            'subtotal' => $subtotal,
            'tax_rate' => $service->tax_rate,
            'tax_amount' => $taxAmount,
            'total' => $subtotal,
            'paid_amount' => $paidAmount,
            'change_amount' => 0,
        ]);

        $service->updateQuietly(['tax_amount' => $taxAmount]);

        Finance::where('reference_type', 'service')->where('reference_id', $service->id)->where('category', 'PPN Keluaran')->delete();
        if ($taxAmount > 0) {
            Finance::create([
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'expense',
                'category' => 'PPN Keluaran',
                'nominal' => $taxAmount,
                'note' => 'PPN Service - ' . $transaction->invoice_number,
                'recorded_at' => $transaction->created_at->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);
        }

        $salesCategory = $transaction->payment_method === 'debt' ? 'Hutang' : 'Penjualan';
        $salesNote = $transaction->payment_method === 'debt' ? 'Piutang Service - ' : 'Pembayaran Service - ';
        $previousCashIncome = (float) Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->where('category', 'Penjualan')
            ->sum('nominal');
        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->whereIn('category', ['Penjualan', 'Hutang'])
            ->delete();

        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->first()?->id,
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => $salesCategory,
            'nominal' => $subtotal,
            'note' => $salesNote . $transaction->invoice_number,
            'recorded_at' => $transaction->created_at->toDateString(),
            'impact_cash' => $transaction->payment_method !== 'debt',
            'source' => 'service',
            'debt_direction' => $transaction->payment_method === 'debt' ? 'in' : null,
            'created_by' => auth()->id(),
        ]);

        if ($transaction->payment_method !== 'debt') {
            $cashAccount = CashAccount::query()->firstOrCreate(['name' => 'Kas Toko'], ['balance' => 0]);
            $cashAccount->increment('balance', $subtotal - $previousCashIncome);
        } elseif ($previousCashIncome > 0) {
            $cashAccount = CashAccount::query()->firstOrCreate(['name' => 'Kas Toko'], ['balance' => 0]);
            $cashAccount->decrement('balance', $previousCashIncome);
        }

        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->whereIn('category', ['HPP', 'HPP Garansi'])
            ->delete();

        $hppTotals = ['HPP' => 0, 'HPP Garansi' => 0];
        foreach ($service->items as $serviceItem) {
            $category = $this->resolveServiceItemHppCategory($service, $serviceItem);
            $hppTotals[$category] += (float) ($serviceItem->hpp ?? $serviceItem->product?->cost_price ?? 0) * (int) $serviceItem->quantity;
        }

        foreach ($hppTotals as $category => $nominal) {
            if ($nominal <= 0) {
                continue;
            }

            Finance::create([
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'expense',
                'category' => $category,
                'nominal' => $nominal,
                'note' => $category . ' Service - ' . $transaction->invoice_number,
                'recorded_at' => $transaction->created_at->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);
        }
    }

    protected function resolveServiceItemHppCategory(Service $service, ServiceItem $item): string
    {
        if ($service->warranty_claim_id && (float) $item->price <= 0) {
            return 'HPP Garansi';
        }

        return 'HPP';
    }

    protected function createServiceWarranty(Service $service): void
    {
        if ($service->warranty_days <= 0) {
            return;
        }

        if (Warranty::where('type', Warranty::TYPE_SERVICE)->where('reference_id', $service->id)->exists()) {
            return;
        }

        Warranty::create([
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => $service->id,
            'customer_id' => $service->customer_id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays($service->warranty_days)->toDateString(),
            'description' => 'Garansi layanan untuk ' . $service->device,
            'status' => Warranty::STATUS_ACTIVE,
        ]);
    }

    protected function generateInvoiceNumber(): string
    {
        $today = now()->toDateString();
        $date = now()->format('Ymd');
        $prefix = Setting::getValue(Setting::SERVICE_TRANSACTION_PREFIX, 'SRV');
        $padding = (int) Setting::getValue(Setting::SERVICE_TRANSACTION_PADDING, 4);

        $lastNumber = (int) Transaction::query()
            ->whereDate('transactions.created_at', $today)
            ->whereIn('transactions.id', Service::select('transaction_id')->whereNotNull('transaction_id'))
            ->where('transactions.invoice_number', 'like', $prefix . '-' . $date . '-%')
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(transactions.invoice_number, '-', -1) AS UNSIGNED)) as last_number")
            ->value('last_number');

        $nextNumber = $lastNumber + 1;

        do {
            $invoiceNumber = $prefix . '-' . $date . '-' . str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT);
            $exists = Transaction::query()->where('invoice_number', $invoiceNumber)->exists();
            $nextNumber++;
        } while ($exists);

        return $invoiceNumber;
    }

    public function receipt(Service $service): View
    {
        $service->load(['customer']);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'bank_account_number' => Setting::getValue(Setting::STORE_BANK_ACCOUNT_NUMBER),
            'bank_account_numbers' => Setting::getBankAccountNumbers(),
            'npwp_number' => Setting::getValue(Setting::STORE_NPWP_NUMBER),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        $progressPath = URL::signedRoute('services.progress', $service, absolute: false);
        $progressUrl = URL::to($progressPath);
        $progressQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($progressUrl);
        $receiptTermLines = Setting::warrantyTermLines(Setting::SERVICE_RECEIPT_TERMS);

        $customTemplate = $this->resolveCustomTemplate(
            Setting::SERVICE_RECEIPT_TEMPLATE_HTML,
            DocumentTemplate::defaultServiceReceiptTemplate()
        );

        if (! $customTemplate) {
            return view('services.receipt', [
                'service' => $service,
                'store' => $store,
                'progressUrl' => $progressUrl,
                'progressQrUrl' => $progressQrUrl,
                'receiptTermLines' => $receiptTermLines,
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
            'service_number' => e((string) $service->service_number),
            'service_date' => e($service->created_at->format('d/m/Y H:i')),
            'customer_name' => e((string) ($service->customer?->name ?? '-')),
            'service_device' => e((string) ($service->device ?? '-')),
            'service_model' => e((string) ($service->model ?? '-')),
            'technician_name' => e((string) ($service->technician_name ?? '-')),
            'serial_number' => e((string) ($service->serial_number ?? '-')),
            'complaint' => e((string) ($service->complaint ?? '-')),
            'accessories' => e((string) ($service->accessories ?? '-')),
            'deposit' => e(number_format((float) ($service->deposit ?? 0), 0, ',', '.')),
            'progress_url' => e($progressUrl),
            'progress_qr_url' => e($progressQrUrl),
            'receipt_terms' => Setting::warrantyTermsHtml(Setting::SERVICE_RECEIPT_TERMS),
        ]);

        return view('documents.print-template', [
            'title' => 'Tanda Terima Service ' . $service->service_number,
            'renderedHtml' => $renderedHtml,
        ]);
    }

    public function progress(Service $service): View
    {
        $service->load(['customer', 'logs.user', 'photos']);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
        ];

        return view('services.progress', [
            'service' => $service,
            'store' => $store,
        ]);
    }

    public function invoice(Service $service): RedirectResponse|View
    {
        if (! $service->transaction) {
            return redirect()
                ->route('services.show', $service)
                ->with('error', 'Invoice belum tersedia karena transaksi belum dibuat.');
        }

        $service->load(['customer', 'transaction.items.product']);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'bank_account_number' => Setting::getValue(Setting::STORE_BANK_ACCOUNT_NUMBER),
            'bank_account_numbers' => Setting::getBankAccountNumbers(),
            'npwp_number' => Setting::getValue(Setting::STORE_NPWP_NUMBER),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        $warrantyTermLines = Setting::warrantyTermLines(Setting::SERVICE_WARRANTY_TERMS);

        $itemsTable = $service->transaction->items->map(function ($item) {
            $name = strtoupper((string) ($item->product?->name ?? 'Jasa Service'));

            return '<tr><td>' . e((string) $item->quantity) . '</td><td>' . e($name) . '</td><td style="text-align:right;">' . e(number_format((float) $item->total, 0, ',', '.')) . '</td></tr>';
        })->implode('');

        $warrantyText = $service->warranty_days > 0
            ? $service->warranty_days . ' hari (s/d ' . $service->transaction->created_at->copy()->addDays($service->warranty_days)->translatedFormat('d F Y') . ')'
            : '-';
        $serviceModelSerial = trim(implode(' / ', array_filter([
            $service->model,
            $service->serial_number,
        ], fn ($value) => filled($value))));

        $customTemplate = $this->resolveCustomTemplate(
            Setting::SERVICE_INVOICE_TEMPLATE_HTML,
            DocumentTemplate::defaultServiceInvoiceTemplate()
        );

        if (! $customTemplate) {
            return view('services.invoice', [
                'service' => $service,
                'transaction' => $service->transaction,
                'storeName' => $store['name'],
                'storeAddress' => $store['address'],
                'storeLogo' => $store['logo'],
                'store' => $store,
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
            'invoice_number' => e((string) $service->transaction->invoice_number),
            'service_number' => e((string) $service->service_number),
            'invoice_date' => e($service->transaction->created_at->format('d/m/Y H:i')),
            'customer_name' => e((string) ($service->customer?->name ?? '-')),
            'payment_method' => e((string) strtoupper(str_replace('-', ' ', (string) $service->transaction->payment_method))),
            'service_device' => e((string) ($service->device ?? '-')),
            'service_model_serial' => e($serviceModelSerial !== '' ? $serviceModelSerial : '-'),
            'technician_name' => e((string) ($service->technician_name ?? '-')),
            'items_table' => $itemsTable,
            'diagnosis' => e((string) ($service->diagnosis ?? '-')),
            'notes' => e((string) ($service->notes ?? '-')),
            'subtotal' => e(number_format((float) $service->transaction->subtotal, 0, ',', '.')),
            'discount' => e(number_format((float) $service->transaction->discount, 0, ',', '.')),
            'tax_amount' => e(number_format((float) $service->transaction->tax_amount, 0, ',', '.')),
            'total' => e(number_format((float) $service->transaction->total, 0, ',', '.')),
            'paid_amount' => e(number_format((float) $service->transaction->paid_amount, 0, ',', '.')),
            'change_amount' => e(number_format((float) $service->transaction->change_amount, 0, ',', '.')),
            'warranty_text' => e($warrantyText),
            'warranty_terms' => Setting::warrantyTermsHtml(Setting::SERVICE_WARRANTY_TERMS),
        ]);

        return view('documents.print-template', [
            'title' => 'Invoice Service ' . $service->service_number,
            'renderedHtml' => $renderedHtml,
        ]);
    }
    public function downloadInvoicePdf(Service $service)
    {
        if (! $service->transaction) {
            return redirect()
                ->route('services.show', $service)
                ->with('error', 'Invoice belum tersedia karena transaksi belum dibuat.');
        }

        return $this->serviceInvoicePdfResponse($service);
    }

    public function publicInvoicePdf(Service $service)
    {
        abort_unless($service->transaction, 404);

        return $this->serviceInvoicePdfResponse($service);
    }

    public function sendInvoiceWhatsApp(Service $service, WhatsAppService $whatsAppService)
    {
        if (! $service->transaction) {
            return back()->withErrors(['service' => 'Invoice belum tersedia karena transaksi belum dibuat.']);
        }

        $service->load(['customer', 'transaction', 'serviceWarranty']);

        $customerPhone = $service->customer?->phone;
        $customerName = $service->customer?->name ?? 'Pelanggan';
        $message = $this->serviceInvoiceWhatsAppMessage($service, $customerName);
        $whatsAppLink = $whatsAppService->buildWebLink($customerPhone, $message)
            ?? $whatsAppService->buildLink($customerPhone, $message);

        if (! $whatsAppLink) {
            return back()->withErrors(['service' => 'Nomor WhatsApp customer belum tersedia atau tidak valid.']);
        }

        return redirect()->away($whatsAppLink);
    }


    private function serviceInvoiceWhatsAppMessage(Service $service, string $customerName): string
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $invoiceUrl = $this->signedServiceInvoiceDownloadUrl($service);
        $status = str_replace('_', ' ', (string) $service->status);
        $statusLine = $service->status === Service::STATUS_DIAMBIL
            ? 'sudah diambil'
            : 'status ' . $status;
        $warrantyDays = (int) ($service->warranty_days ?? 0);
        $warrantyEnd = $service->serviceWarranty?->end_date?->format('d/m/Y') ?? '-';
        $total = number_format((float) $service->transaction->total, 0, ',', '.');
        $storeContact = filled($storePhone) ? $storePhone : $storeName;

        return implode("\n", [
            "Halo {$customerName}, Terima kasih. Service {$service->service_number} {$statusLine}.",
            '',
            'Ringkasan',
            "- Invoice: {$service->transaction->invoice_number}",
            "- Total: Rp {$total}",
            "- Garansi: {$warrantyDays} hari",
            "- Garansi s/d: {$warrantyEnd}",
            '',
            'Download invoice PDF:',
            $invoiceUrl,
            '',
            "Semoga perangkat berfungsi normal. Jika ada kendala, silakan hubungi kami. Kontak toko: {$storeContact}",
        ]);
    }

    private function serviceInvoicePdfResponse(Service $service)
    {
        $service->load(['customer', 'transaction.items.product']);

        $store = $this->serviceStoreProfile();
        $warrantyTermLines = Setting::warrantyTermLines(Setting::SERVICE_WARRANTY_TERMS);
        $printedAt = now();
        $filenameInvoice = str_replace(['/', '\\'], '-', (string) $service->transaction->invoice_number);
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $html = view('services.invoice-a4-pdf', [
            'service' => $service,
            'transaction' => $service->transaction,
            'store' => $store,
            'warrantyTermLines' => $warrantyTermLines,
            'printedAt' => $printedAt,
            'receiver' => auth()->user(),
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
            'Content-Disposition' => 'attachment; filename="invoice-service-' . $filenameInvoice . '.pdf"',
        ]);
    }

    private function signedServiceInvoiceDownloadUrl(Service $service): string
    {
        $relativeUrl = URL::temporarySignedRoute(
            'services.invoice.public.pdf',
            now()->addDays(7),
            ['service' => $service],
            false
        );

        return url($relativeUrl);
    }

    private function serviceStoreProfile(): array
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





    protected function trackingPayload(Service $service): array
    {
        $progressPath = URL::signedRoute('services.progress', $service, absolute: false);
        $progressUrl = URL::to($progressPath);

        return [
            'service_number' => $service->service_number,
            'progress_url' => $progressUrl,
            'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($progressUrl),
        ];
    }

    protected function storeCompressedServicePhoto(Service $service, UploadedFile $photo): ServicePhoto
    {
        $imageInfo = @getimagesize($photo->getRealPath());

        if (! $imageInfo) {
            throw ValidationException::withMessages([
                'photos' => 'Foto gagal diproses. Pastikan file gambar valid dan tidak rusak.',
            ]);
        }

        [$width, $height] = $imageInfo;
        $mime = $imageInfo['mime'] ?? $photo->getMimeType();
        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($photo->getRealPath()),
            'image/png' => @imagecreatefrompng($photo->getRealPath()),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($photo->getRealPath()) : false,
            default => false,
        };

        if (! $source) {
            throw ValidationException::withMessages([
                'photos' => 'Foto gagal diproses server. Format gambar tidak didukung atau file rusak.',
            ]);
        }

        $maxDimension = 1600;
        $ratio = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $background = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $background);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $directory = 'service-photos/' . $service->id;
        Storage::disk('public')->makeDirectory($directory);

        $filename = Str::uuid() . '.jpg';
        $relativePath = $directory . '/' . $filename;
        $absolutePath = Storage::disk('public')->path($relativePath);

        if (! @imagejpeg($canvas, $absolutePath, 75)) {
            imagedestroy($source);
            imagedestroy($canvas);

            throw ValidationException::withMessages([
                'photos' => 'Foto gagal disimpan setelah kompresi. Coba upload ulang atau gunakan file lain.',
            ]);
        }

        imagedestroy($source);
        imagedestroy($canvas);

        return $service->photos()->create([
            'photo_path' => $relativePath,
            'original_name' => $photo->getClientOriginalName(),
            'file_size' => Storage::disk('public')->size($relativePath),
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
}
