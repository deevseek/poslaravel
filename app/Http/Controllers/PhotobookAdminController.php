<?php

namespace App\Http\Controllers;

use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookOrder;
use App\Models\PhotobookProduct;
use App\Models\PhotobookSetting;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function downloadFinalPdf($id)
    {
        $order = PhotobookOrder::findOrFail($id);
        abort_unless($order->final_pdf_path && Storage::disk('local')->exists($order->final_pdf_path), 404, 'File PDF cetak belum tersedia.');
        return Storage::disk('local')->download($order->final_pdf_path, $order->final_pdf_file_name ?: ($order->order_number.'-final.pdf'));
    }
}
