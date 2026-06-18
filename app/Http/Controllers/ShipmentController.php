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
    public function label(Shipment $shipment): View { return view('shipments.label', ['shipment'=>$shipment->load('transaction.customer')]); }
    public function createBilling(Shipment $shipment, TenantManager $tenantManager): RedirectResponse { if ($shipment->awb_no) return back()->withErrors(['shipment'=>'Resi sudah dibuat']); $tenantSlug = $tenantManager->current()?->subdomain; abort_if(! $tenantSlug, 404, 'Tenant context required'); CreateJntShipmentJob::dispatchSync($tenantSlug, $shipment->id); return back()->with('success','Billing J&T diproses.'); }
    public function track(Shipment $shipment, TenantManager $tenantManager): RedirectResponse { $tenantSlug = $tenantManager->current()?->subdomain; abort_if(! $tenantSlug, 404, 'Tenant context required'); SyncJntTrackingJob::dispatchSync($tenantSlug, $shipment->id); return back()->with('success','Tracking disinkronkan.'); }
    public function cancel(Request $request, Shipment $shipment, JntShipmentService $service): RedirectResponse { $service->cancelShipment($shipment, $request->input('remark','Canceled by POS')); $shipment->transaction?->update(['shipping_status'=>$shipment->status]); return back()->with('success','Pengiriman dibatalkan.'); }
}
