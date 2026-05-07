<?php

namespace App\Http\Controllers;

use App\Models\ContributorPricelist;
use App\Models\CentralEmployee;
use App\Models\CentralUser;
use App\Models\Setting;
use App\Support\SubscriptionFeatureService;
use Illuminate\View\View;

class PricelistGatewayController extends Controller
{
    public function __construct(private SubscriptionFeatureService $featureService)
    {
    }

    public function index(): View
    {
        abort_if($this->featureService->hasFeature('printing'), 404);

        $selectedUserId = request('user_id');
        $search = trim((string) request('search', ''));
        $priceChange = strtoupper(trim((string) request('price_change', '')));

        $users = CentralUser::query()
            ->select('id', 'name', 'email')
            ->whereHas('uploadedPricelists')
            ->with(['employee:id,user_id,phone'])->withCount('uploadedPricelists')
            ->orderBy('name')
            ->get();

        $pricelists = ContributorPricelist::query()
            ->with([
                'uploader:id,name',
                'uploader.employee:id,user_id,phone'
            ])
            ->when($selectedUserId, fn ($query) => $query->where('uploaded_by_user_id', $selectedUserId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery->where('importer_name', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(in_array($priceChange, ['UP', 'DOWN'], true), fn ($query) => $query->where('unit', $priceChange))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Build comprehensive phone mapping
        $uploaderIds = $pricelists->getCollection()->pluck('uploaded_by_user_id')->filter()->unique()->values();
        $uploaderNames = $pricelists->getCollection()->pluck('uploader.name')->filter()->unique()->values();
        
        // First, get phones by user_id
        $fallbackPhonesByUploaderId = CentralEmployee::query()
            ->whereNotNull('phone')
            ->whereIn('user_id', $uploaderIds)
            ->pluck('phone', 'user_id');
        
        // Second, get phones by name as additional fallback
        $phonesByName = CentralEmployee::query()
            ->whereNotNull('phone')
            ->whereIn('name', $uploaderNames)
            ->pluck('phone', 'name');

        $selectedUser = $users->firstWhere('id', (int) $selectedUserId);

        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);

        return view('pricelist-gateway.index', [
            'users' => $users,
            'pricelists' => $pricelists,
            'selectedUserId' => (string) $selectedUserId,
            'search' => $search,
            'priceChange' => $priceChange,
            'selectedUser' => $selectedUser,
            'fallbackPhonesByUploaderId' => $fallbackPhonesByUploaderId,
            'phonesByName' => $phonesByName,
            'storeName' => $storeName,
            'storePhone' => $storePhone,
        ]);
    }
}
