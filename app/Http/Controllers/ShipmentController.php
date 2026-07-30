<?php

namespace App\Http\Controllers;

use App\Jobs\CreateJntShipmentJob;
use App\Jobs\SyncJntTrackingJob;
use App\Models\Shipment;
use App\Models\Setting;
use App\Models\ShippingWalletTransaction;
use App\Services\Jnt\JntShipmentService;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
    public function show(Shipment $shipment): View { return view('shipments.show', ['shipment'=>$shipment->load('transaction.customer'), 'walletTransactions'=>ShippingWalletTransaction::where('tenant_shipment_id', $shipment->id)->latest()->get()]); }
    public function label(Shipment $shipment): View|RedirectResponse
    {
        if (blank($shipment->awb_no)) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->withErrors(['shipment' => 'Label belum bisa dicetak karena AWB/resi belum dibuat.']);
        }

        $awbNo = (string) $shipment->awb_no;
        $jntLogoPath = DB::connection(config('tenancy.central_connection', config('database.default')))
            ->table('settings')
            ->where('key', Setting::JNT_LOGO_PATH)
            ->value('value');
        $applicationLogoUrl = asset('favicon.png');
        $jntLogoUrl = $jntLogoPath ? asset(ltrim((string) $jntLogoPath, '/')) : $applicationLogoUrl;

        return view('shipments.label', [
            'shipment' => $shipment->load('transaction.customer'),
            'barcodeUrl' => 'https://bwipjs-api.metafloor.com/?bcid=code128&scale=3&height=21&paddingwidth=4&paddingheight=0&text=' . urlencode($awbNo),
            'qrUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=0&data=' . urlencode($awbNo),
            'applicationLogoUrl' => $applicationLogoUrl,
            'jntLogoUrl' => $jntLogoUrl,
        ]);
    }
    public function createBilling(Shipment $shipment, TenantManager $tenantManager): RedirectResponse
    {
        $validated = request()->validate([
            'service_type' => ['required', 'integer', 'in:1,6'],
        ]);
        $serviceType = (int) $validated['service_type'];
        $tenant = $this->resolveTenantContext($tenantManager);

        if (! $tenant) {
            Log::warning('J&T create billing failed: tenant context missing', [
                'host' => request()->getHost(),
                'path' => request()->path(),
                'method' => request()->method(),
                'shipment_id' => $shipment->id,
            ]);

            return back()->withErrors([
                'shipment' => 'Tenant context tidak terbaca. Pastikan tenant terdaftar dan akses melalui subdomain tenant yang benar.',
            ]);
        }

        $tenantSlug = $tenant->subdomain;

        Log::info('J&T create billing requested', [
            'host' => request()->getHost(),
            'shipment_id' => $shipment->id,
            'tenant_slug' => $tenantSlug,
            'shipment_status' => $shipment->status,
            'awb_no' => $shipment->awb_no,
            'service_type' => $serviceType,
        ]);

        if ($shipment->awb_no) {
            return back()->withErrors(['shipment' => 'Resi sudah dibuat.']);
        }

        try {
            CreateJntShipmentJob::dispatchSync($tenantSlug, $shipment->id, $serviceType);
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

        $handover = $serviceType === 1 ? 'request pickup' : 'kirim ke gerai';

        return back()->with('success', "Billing/AWB J&T untuk {$handover} diproses.");
    }
    public function track(Shipment $shipment, TenantManager $tenantManager): RedirectResponse
    {
        $tenant = $this->resolveTenantContext($tenantManager);

        if (! $tenant) {
            Log::warning('J&T tracking sync failed: tenant context missing', [
                'host' => request()->getHost(),
                'path' => request()->path(),
                'method' => request()->method(),
                'shipment_id' => $shipment->id,
            ]);

            return back()->withErrors([
                'shipment' => 'Tenant context tidak terbaca. Pastikan tenant terdaftar dan akses melalui subdomain tenant yang benar.',
            ]);
        }

        SyncJntTrackingJob::dispatchSync($tenant->subdomain, $shipment->id);

        return back()->with('success','Tracking disinkronkan.');
    }

    public function cancel(Request $request, Shipment $shipment, JntShipmentService $service): RedirectResponse { $service->cancelShipment($shipment, $request->input('remark','Canceled by POS')); $shipment->transaction?->update(['shipping_status'=>$shipment->status]); return back()->with('success','Pengiriman dibatalkan.'); }

    private function resolveTenantContext(TenantManager $tenantManager): ?Tenant
    {
        $tenant = $tenantManager->current();

        if (! $tenant) {
            $tenant = $tenantManager->resolve(request());

            if ($tenant) {
                $tenantManager->setTenant($tenant);
                $tenantManager->switchToTenantConnection($tenant);
            }
        }

        return $tenant;
    }
}
