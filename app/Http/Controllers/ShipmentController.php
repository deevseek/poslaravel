<?php

namespace App\Http\Controllers;

use App\Jobs\CreateJntShipmentJob;
use App\Jobs\SyncJntTrackingJob;
use App\Models\Shipment;
use App\Services\Jnt\JntShipmentService;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class ShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shipment::with('transaction.customer')->latest();
        $query->when($request->filled('status'), fn($q)=>$q->where('status',$request->status));
        $query->when($request->filled('search'), fn($q)=>$q->where(fn($s)=>$s->where('awb_no','like','%'.$request->search.'%')->orWhereHas('transaction', fn($t)=>$t->where('invoice_number','like','%'.$request->search.'%')->orWhereHas('customer', fn($c)=>$c->where('name','like','%'.$request->search.'%')))));
        return view('shipments.index', ['shipments'=>$query->paginate(15)->withQueryString(), 'stats'=>['total'=>Shipment::count(),'pending'=>Shipment::whereIn('status',['pending_billing','billing_failed'])->count(),'pickup'=>Shipment::where('status','waiting_pickup')->count(),'transit'=>Shipment::where('status','in_transit')->count(),'delivered'=>Shipment::where('status','delivered')->count(),'problem'=>Shipment::where('status','problem')->count()]]);
    }
    public function show(Shipment $shipment): View { return view('shipments.show', ['shipment'=>$shipment->load('transaction.customer')]); }
    public function label(Shipment $shipment): View|RedirectResponse
    {
        if (blank($shipment->awb_no)) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->withErrors(['shipment' => 'Label belum bisa dicetak karena AWB/resi belum dibuat.']);
        }

        return view('shipments.label', ['shipment' => $shipment->load('transaction.customer')]);
    }
    public function createBilling(Shipment $shipment, TenantManager $tenantManager): RedirectResponse
    {
        Log::info('J&T create billing requested', [
            'host' => request()->getHost(),
            'path' => request()->path(),
            'method' => request()->method(),
            'shipment_id' => $shipment->id,
            'current_tenant' => $tenantManager->current()?->subdomain,
            'shipment_status' => $shipment->status,
            'awb_no' => $shipment->awb_no,
        ]);

        if ($shipment->awb_no) {
            return back()->withErrors(['shipment' => 'Resi sudah dibuat.']);
        }

        $tenantSlug = $tenantManager->current()?->subdomain;
        if (! $tenantSlug) {
            Log::warning('J&T create billing missing tenant context', [
                'host' => request()->getHost(),
                'path' => request()->path(),
                'shipment_id' => $shipment->id,
            ]);

            return back()->withErrors([
                'shipment' => 'Tenant context tidak terbaca. Pastikan akses melalui subdomain tenant, bukan domain pusat.',
            ]);
        }

        try {
            CreateJntShipmentJob::dispatchSync($tenantSlug, $shipment->id);
        } catch (\Throwable $e) {
            Log::error('J&T create billing failed', [
                'host' => request()->getHost(),
                'shipment_id' => $shipment->id,
                'tenant_slug' => $tenantSlug,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'shipment' => 'Gagal membuat AWB J&T: '.$e->getMessage(),
            ]);
        }

        return back()->with('success', 'Billing/AWB J&T diproses.');
    }
    public function track(Shipment $shipment, TenantManager $tenantManager): RedirectResponse { $tenantSlug = $tenantManager->current()?->subdomain; abort_if(! $tenantSlug, 404, 'Tenant context required'); SyncJntTrackingJob::dispatchSync($tenantSlug, $shipment->id); return back()->with('success','Tracking disinkronkan.'); }
    public function cancel(Request $request, Shipment $shipment, JntShipmentService $service): RedirectResponse { $service->cancelShipment($shipment, $request->input('remark','Canceled by POS')); $shipment->transaction?->update(['shipping_status'=>$shipment->status]); return back()->with('success','Pengiriman dibatalkan.'); }
}
