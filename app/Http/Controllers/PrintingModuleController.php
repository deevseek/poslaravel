<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PrintingModuleController extends Controller
{
    public function index(): View
    {
        return view('printing.index');
    }
}
