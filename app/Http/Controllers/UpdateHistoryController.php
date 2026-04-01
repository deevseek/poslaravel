<?php

namespace App\Http\Controllers;

use App\Tenancy\Models\AppUpdate;
use Illuminate\View\View;

class UpdateHistoryController extends Controller
{
    public function index(): View
    {
        $updates = AppUpdate::query()
            ->where('is_published', true)
            ->latest('released_at')
            ->latest()
            ->paginate(10);

        return view('update-history.index', compact('updates'));
    }
}
