<?php

namespace App\Http\Controllers;

use App\Models\ShippingWallet;
use App\Models\ShippingWalletTransaction;
use Illuminate\View\View;

class AdminShippingWalletController extends Controller
{
    public function index(): View
    {
        return view('shipping-wallet.admin', ['wallets'=>ShippingWallet::with('tenant')->latest()->paginate(20),'transactions'=>ShippingWalletTransaction::latest()->limit(100)->get()]);
    }
}
