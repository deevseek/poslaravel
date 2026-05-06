<?php

namespace App\Http\Controllers;

use App\Models\ContributorPricelist;
use App\Models\User;
use Illuminate\View\View;

class ContributorPricelistShareController extends Controller
{
    public function index(): View
    {
        $selectedUserId = request('user_id');

        $users = User::query()
            ->select('id', 'name')
            ->whereHas('uploadedPricelists')
            ->withCount('uploadedPricelists')
            ->orderBy('name')
            ->get();

        $pricelists = ContributorPricelist::query()
            ->with('uploader:id,name')
            ->when($selectedUserId, fn ($query) => $query->where('uploaded_by_user_id', $selectedUserId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('contributor.pricelists.share', [
            'users' => $users,
            'pricelists' => $pricelists,
            'selectedUserId' => (string) $selectedUserId,
        ]);
    }
}
