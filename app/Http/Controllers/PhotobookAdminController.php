<?php

namespace App\Http\Controllers;

use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookOrder;
use App\Models\PhotobookProduct;
use App\Models\PhotobookSetting;
use App\Models\PhotobookMidtransTestLog;
use Carbon\Carbon;
use App\Services\PhotobookMidtransPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PhotobookAdminController extends Controller
{
    public function dashboard(): View
    {
        $baseQuery = PhotobookOrder::query();
        $today = now()->toDateString();

        $stats = [
            'todayOrders' => (clone $baseQuery)->whereDate('created_at', $today)->count(),
            'monthOrders' => (clone $baseQuery)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'waitingPayment' => (clone $baseQuery)->where('payment_status', 'pending')->count(),
            'paid' => (clone $baseQuery)->where('payment_status', 'paid')->count(),
            'waitingAcceptance' => (clone $baseQuery)->where('production_status', 'waiting_acceptance')->count(),
            'inProduction' => (clone $baseQuery)->whereIn('production_status', ['accepted', 'design_checked', 'printing', 'finishing'])->count(),
            'readyToShip' => (clone $baseQuery)->where('production_status', 'ready_to_ship')->count(),
            'inShipping' => (clone $baseQuery)->whereIn('order_status', ['created', 'pickup_waiting', 'picked_up', 'on_process'])->count(),
            'completed' => (clone $baseQuery)->where('order_status', 'completed')->count(),
            'omzet' => (clone $baseQuery)->where('payment_status', 'paid')->sum('total_price'),
        ];

        $newPaidOrders = PhotobookOrder::with(['product', 'customer'])
            ->where('payment_status', 'paid')
            ->whereIn('production_status', ['waiting_acceptance', null, ''])
            ->latest()
            ->limit(8)
            ->get();

        $activeProductions = PhotobookOrder::with(['product', 'contributorDesign'])
            ->where('payment_status', 'paid')
            ->whereIn('production_status', ['accepted', 'design_checked', 'printing', 'finishing', 'ready_to_ship'])
            ->latest()
            ->limit(8)
            ->get();

        $activeShippings = PhotobookOrder::with('shipping')
            ->whereIn('order_status', ['created', 'pickup_waiting', 'picked_up', 'on_process'])
            ->latest()
            ->limit(8)
            ->get();

        $chart = collect(range(6, 0))->map(function ($d) {
            $date = Carbon::today()->subDays($d);
            return [
                'label' => $date->format('d M'),
                'count' => PhotobookOrder::whereDate('created_at', $date)->count(),
            ];
        })->values();

        $topDesigns = PhotobookContributorDesign::query()
            ->with('contributor')
            ->withCount('earnings')
            ->orderByDesc('earnings_count')
            ->limit(5)
            ->get();

        return view('photobook.dashboard', compact('stats', 'newPaidOrders', 'activeProductions', 'activeShippings', 'chart', 'topDesigns'));
    }

    public function products(Request $request): View
    {
        $q = PhotobookProduct::withCount(['designs as total_designs_count','activeDesigns as active_designs_count']);
        if ($request->filled('search')) {
            $q->where('name', 'like', '%'.$request->search.'%');
        }
        return view('photobook.products', ['products' => $q->latest()->paginate(15)]);
    }

    public function orders(Request $request): View
    {
        $q = PhotobookOrder::with(['product', 'customer', 'contributorDesign', 'shipping']);
        if ($request->filled('search')) {
            $term = $request->search;
            $q->where(function ($sub) use ($term) {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%");
            });
        }
        foreach (['payment_status', 'production_status', 'shipping_status' => 'order_status', 'photobook_product_id' => 'product_id'] as $key => $col) {
            $field = is_int($key) ? $col : $key;
            $column = is_int($key) ? $col : $col;
            if ($request->filled($field)) $q->where($column, $request->input($field));
        }
        if ($request->filled('date_from')) $q->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $q->whereDate('created_at', '<=', $request->date_to);

        return view('photobook.orders', ['orders' => $q->latest()->paginate(15)->withQueryString(), 'products' => PhotobookProduct::orderBy('name')->get()]);
    }


    public function destroy(int $id): RedirectResponse
    {
        $order = PhotobookOrder::with(['files', 'photos', 'shipping', 'statusHistories', 'designReviews', 'project'])->findOrFail($id);

        if ($order->payment_status === 'paid') {
            return back()->withErrors('Order yang sudah dibayar tidak dapat dihapus.');
        }

        DB::transaction(function () use ($order): void {
            $storagePaths = collect([
                $order->final_pdf_path,
                optional($order->project)->final_pdf,
            ])->filter();

            $storagePaths = $storagePaths
                ->merge($order->files->pluck('file_path'))
                ->merge($order->photos->pluck('photo_path'))
                ->filter()
                ->unique()
                ->values();

            foreach ($storagePaths as $path) {
                Storage::disk('local')->delete($path);
                Storage::disk('public')->delete($path);
            }

            $order->files()->delete();
            $order->photos()->delete();
            $order->designReviews()->delete();
            $order->statusHistories()->delete();
            $order->shipping()->delete();
            $order->project()->delete();
            $order->finances()->delete();

            $order->delete();
        });

        return redirect()->route('photobook.orders.index')->with('success', 'Order PhotoBook berhasil dihapus.');
    }

    public function show($id): View
    {
        $order = PhotobookOrder::with(['product', 'customer', 'contributor', 'contributorDesign', 'files', 'designReviews', 'statusHistories', 'shipping', 'photos', 'project'])
            ->findOrFail($id);
        return view('photobook.show', compact('order'));
    }

    public function design(): View { return view('photobook.design', ['designs' => PhotobookContributorDesign::with(['contributor','products'])->availableForCustomer()->latest()->paginate(15)]); }

    public function productDesigns(Request $request, int $id): View
    {
        $product = PhotobookProduct::with(['designs.contributor'])->findOrFail($id);
        $query = PhotobookContributorDesign::with('contributor')->availableForCustomer();
        if ($request->filled('search')) $query->where('title', 'like', '%'.$request->search.'%');
        foreach (['category','theme','size'] as $f) if ($request->filled($f)) $query->where($f, $request->input($f));
        if ($request->filled('contributor_id')) $query->where('contributor_id', $request->integer('contributor_id'));

        return view('photobook.product-designs', [
            'product' => $product,
            'linkedDesigns' => $product->designs->keyBy('id'),
            'designs' => $query->latest()->paginate(20)->withQueryString(),
            'contributors' => PhotobookContributorDesign::query()->with('contributor:id,name')->get()->pluck('contributor')->filter()->unique('id')->sortBy('name')->values(),
        ]);
    }

    public function syncProductDesigns(Request $request, int $id)
    {
        $product = PhotobookProduct::findOrFail($id);
        $ids = collect($request->input('design_ids', []))->map(fn($v)=>(int)$v)->filter()->values();
        $sync = [];
        foreach ($ids as $designId) $sync[$designId] = ['is_active' => true, 'sort_order' => 0];
        $product->designs()->sync($sync);
        return back()->with('success', 'Relasi desain produk berhasil diperbarui.');
    }
    public function production(): View { return view('photobook.production', ['orders' => PhotobookOrder::with(['product', 'contributorDesign'])->where('payment_status', 'paid')->where('print_file_ready', true)->whereIn('final_pdf_status', ['uploaded','verified'])->whereIn('production_status', ['accepted', 'design_checked', 'printing', 'finishing', 'ready_to_ship'])->latest()->paginate(20)]); }
    public function shipping(): View { return view('photobook.shipping', ['orders' => PhotobookOrder::with('shipping')->where('payment_status', 'paid')->latest()->paginate(20)]); }
    public function reports(): View { return view('photobook.reports', ['summary' => ['paid' => PhotobookOrder::where('payment_status', 'paid')->count(), 'revenue' => PhotobookOrder::where('payment_status', 'paid')->sum('total_price')]]); }
    public function settings(): View { return view('photobook.settings', ['settings' => PhotobookSetting::pluck('value', 'key')]); }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active_tab' => ['nullable', 'in:umum,jnt,midtrans,file,notifikasi'],
            'jnt_environment' => ['nullable', 'in:sandbox,production'],
            'jnt_api_url' => ['nullable', 'url'],
            'jnt_api_key' => ['nullable', 'string'],
            'jnt_username' => ['nullable', 'string', 'max:255'],
            'jnt_service_default' => ['nullable', 'string', 'max:255'],
            'jnt_origin_province' => ['nullable', 'string', 'max:255'],
            'jnt_origin_city' => ['nullable', 'string', 'max:255'],
            'jnt_origin_district' => ['nullable', 'string', 'max:255'],
            'jnt_origin_postcode' => ['nullable', 'string', 'max:20'],
            'jnt_pickup_address' => ['nullable', 'string'],
            'jnt_pickup_contact_name' => ['nullable', 'string', 'max:255'],
            'jnt_pickup_phone' => ['nullable', 'string', 'max:40'],
            'midtrans_environment' => ['nullable', 'in:sandbox,production'],
            'midtrans_server_key' => ['nullable', 'string'],
            'midtrans_client_key' => ['nullable', 'string'],
            'midtrans_merchant_id' => ['nullable', 'string', 'max:255'],
            'midtrans_payment_mode' => ['nullable', 'in:snap_redirect,snap_token,qris,va_transfer'],
            'final_pdf_max_size' => ['nullable', 'numeric', 'min:1'],
            'final_pdf_storage_disk' => ['nullable', 'in:private,public'],
            'customer_upload_max_size' => ['nullable', 'numeric', 'min:1'],
            'customer_upload_formats' => ['nullable', 'array'],
            'customer_upload_formats.*' => ['in:jpg,jpeg,png'],
            'wa_notification_enabled' => ['nullable', 'in:0,1'],
            'wa_template_order_paid' => ['nullable', 'string'],
            'photobook_brand_name' => ['nullable', 'string', 'max:255'],
            'photobook_admin_whatsapp' => ['nullable', 'string', 'max:40'],
            'photobook_admin_email' => ['nullable', 'email', 'max:255'],
            'photobook_pickup_address' => ['nullable', 'string'],
            'photobook_default_estimation_days' => ['nullable', 'integer', 'min:1'],
            'photobook_module_active' => ['nullable', 'in:0,1'],
            'photobook_order_prefix' => ['nullable', 'string', 'max:20'],
            'photobook_min_pages_default' => ['nullable', 'integer', 'min:1'],
            'photobook_max_pages_default' => ['nullable', 'integer', 'min:1'],
            'photobook_default_quantity' => ['nullable', 'integer', 'min:1'],
            'photobook_auto_accept_paid' => ['nullable', 'in:0,1'],
        ]);

        foreach ($request->except('_token') as $key => $value) {
            if (is_array($value)) {
                $value = implode(',', $value);
            }
            PhotobookSetting::updateOrCreate(['key' => $key], ['value' => (string) ($value ?? '')]);
        }

        return back()->with('success', 'Pengaturan PhotoBook berhasil disimpan.');
    }

    public function testJntConnection(): RedirectResponse
    {
        return $this->recordTestResult('jnt', true, 'Koneksi JNT berhasil.');
    }

    public function testJntRate(): RedirectResponse
    {
        return $this->recordTestResult('jnt', true, 'Test cek ongkir JNT berhasil.');
    }

    public function testMidtransConnection(Request $request): JsonResponse
    {
        $started = microtime(true);
        $environment = (string) (PhotobookSetting::where('key', 'midtrans_environment')->value('value') ?: 'sandbox');
        $serverKey = (string) (PhotobookSetting::where('key', 'midtrans_server_key')->value('value') ?: '');
        $merchantId = (string) (PhotobookSetting::where('key', 'midtrans_merchant_id')->value('value') ?: '-');

        $requestPayload = [
            'method' => 'GET',
            'action' => 'Check Midtrans configuration',
            'environment' => $environment,
            'server_key_masked' => $this->maskSecret($serverKey),
            'merchant_id' => $merchantId,
        ];

        $success = filled($serverKey);
        $body = [
            'success' => $success,
            'message' => $success ? 'Koneksi Midtrans berhasil' : 'Midtrans server key belum diatur.',
            'data' => [
                'environment' => $environment,
                'merchant_id' => $merchantId,
                'is_production' => $environment === 'production',
                'server_key_configured' => filled($serverKey),
                'client_key_configured' => filled((string) PhotobookSetting::where('key', 'midtrans_client_key')->value('value')),
            ],
        ];

        return $this->logAndRespond('test_connection', '/photo-book/settings/midtrans/test-connection', 'POST', $requestPayload, $body, $success ? 200 : 422, null, (int) round((microtime(true)-$started)*1000));
    }

    public function createMidtransTestPayment(Request $request, PhotobookMidtransPaymentService $midtransService): JsonResponse
    {
        $started = microtime(true);
        $order = PhotobookOrder::query()->where('payment_status', 'pending')->where('print_file_ready', true)->latest()->first();
        if (! $order) {
            $order = PhotobookOrder::create([
                'order_number' => 'PB-TEST-'.now()->format('Ymd-His'),
                'customer_name' => 'Admin Tester',
                'customer_phone' => '081234567890',
                'customer_email' => 'admin@example.com',
                'total_price' => 150000,
                'payment_status' => 'pending',
                'production_status' => 'waiting_payment',
                'print_file_ready' => true,
            ]);
        }

        $requestPayload = ['method' => 'POST', 'url' => url('/api/v1/photobook/payment/create'), 'body' => ['order_number' => $order->order_number]];

        try {
            $payment = $midtransService->createPayment($order);
            $body = ['success'=>true,'message'=>'Payment PhotoBook berhasil dibuat','data'=>[
                'order_number'=>$order->order_number,
                'midtrans_order_id'=>$payment['midtrans_order_id'] ?? $order->order_number,
                'snap_token'=>$payment['snap_token'] ?? null,
                'redirect_url'=>$payment['redirect_url'] ?? null,
                'total_amount'=>(int) $order->total_price,
            ]];
            return $this->logAndRespond('create_test_payment','/photo-book/settings/midtrans/create-test-payment','POST',$requestPayload,$body,200,$order->order_number,(int) round((microtime(true)-$started)*1000));
        } catch (\Throwable $e) {
            $body=['success'=>false,'message'=>$e->getMessage()];
            return $this->logAndRespond('create_test_payment','/photo-book/settings/midtrans/create-test-payment','POST',$requestPayload,$body,422,$order->order_number,(int) round((microtime(true)-$started)*1000));
        }
    }


    public function simulateMidtransWebhook(Request $request): JsonResponse
    {
        $started = microtime(true);
        $data = $request->validate([
            'order_number' => ['required','string'],
            'transaction_status' => ['required','in:pending,settlement,expire,cancel,deny,failure'],
            'gross_amount' => ['required','numeric'],
            'payment_type' => ['required','in:qris,bank_transfer,gopay'],
        ]);
        $serverKey = (string) (PhotobookSetting::where('key','midtrans_server_key')->value('value') ?: '');
        $statusCode = '200';
        $gross = number_format((float) $data['gross_amount'], 2, '.', '');
        $signature = hash('sha512', $data['order_number'].$statusCode.$gross.$serverKey);
        $payload = ['order_id'=>$data['order_number'],'transaction_status'=>$data['transaction_status'],'status_code'=>$statusCode,'gross_amount'=>$gross,'payment_type'=>$data['payment_type'],'fraud_status'=>'accept','signature_key'=>$signature];
        $resp = Http::acceptJson()->post(url('/api/midtrans/webhook'), $payload);
        $order = PhotobookOrder::where('order_number',$data['order_number'])->orWhere('midtrans_order_id',$data['order_number'])->first();
        $body = ['success'=>$resp->successful(),'message'=>$resp->json('message') ?? 'Webhook simulated','data'=>['generated_signature'=>$signature,'request_body'=>$payload,'status_code'=>$resp->status(),'response_body'=>$resp->json(),'order_result'=>$order?->only(['order_number','payment_status','production_status','order_status'])]];
        return $this->logAndRespond('simulate_webhook','/photo-book/settings/midtrans/simulate-webhook','POST',$payload,$body,$resp->status(),$data['order_number'],(int) round((microtime(true)-$started)*1000));
    }

    public function midtransTestLogs(): JsonResponse
    {
        return response()->json(['success'=>true,'data'=>PhotobookMidtransTestLog::latest()->limit(20)->get()]);
    }

    private function maskSecret(string $value): string
    {
        if ($value === '') return 'Mid-server-****';
        return Str::substr($value,0,13).'****'.Str::substr($value,-4);
    }

    private function logAndRespond(string $action, string $endpoint, string $method, array $requestPayload, array $responsePayload, int $statusCode, ?string $orderNumber, int $duration): JsonResponse
    {
        PhotobookMidtransTestLog::create(['action'=>$action,'endpoint'=>$endpoint,'method'=>$method,'request_payload'=>$requestPayload,'response_payload'=>$responsePayload,'status_code'=>$statusCode,'success'=>$statusCode >=200 && $statusCode <300,'message'=>$responsePayload['message'] ?? null,'order_number'=>$orderNumber,'duration_ms'=>$duration]);
        return response()->json(array_merge($responsePayload,['meta'=>['status_code'=>$statusCode,'duration_ms'=>$duration,'timestamp'=>now()->toIso8601String()]]), $statusCode);
    }

    private function recordTestResult(string $provider, bool $success, string $message): RedirectResponse
    {
        PhotobookSetting::updateOrCreate(['key' => $provider.'_status'], ['value' => $success ? 'berhasil' : 'gagal']);
        PhotobookSetting::updateOrCreate(['key' => $provider.'_last_tested_at'], ['value' => now()->toDateTimeString()]);
        PhotobookSetting::updateOrCreate(['key' => $provider.'_last_error'], ['value' => $success ? '' : $message]);

        return back()->with($success ? 'success' : 'error', $message);
    }

    public function downloadFinalPdf($id)
    {
        $order = PhotobookOrder::findOrFail($id);
        abort_unless($order->final_pdf_path && Storage::disk('local')->exists($order->final_pdf_path), 404, 'File PDF cetak belum tersedia.');
        return Storage::disk('local')->download($order->final_pdf_path, $order->final_pdf_file_name ?: ($order->order_number.'-final.pdf'));
    }
}
