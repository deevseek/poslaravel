<?php

namespace App\Http\Controllers;

use App\Models\ContributorPricelist;
use Illuminate\View\View;

class ContributorDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('contributor.dashboard', [
            'totalPricelists' => ContributorPricelist::count(),
            'latestPricelists' => ContributorPricelist::latest()->take(5)->get(),
        ]);
    }
}
