<?php

namespace App\Http\Controllers;

use App\Models\ContributorPricelist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributorPricelistController extends Controller
{
    public function index(): View
    {
        $pricelists = ContributorPricelist::latest()->paginate(15);

        return view('contributor.pricelists.index', compact('pricelists'));
    }

    public function create(): View
    {
        return view('contributor.pricelists.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'importer_name' => ['required', 'string', 'max:120'],
            'product_name' => ['required', 'string', 'max:160'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        ContributorPricelist::create($data);

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil ditambahkan.');
    }

    public function edit(ContributorPricelist $pricelist): View
    {
        return view('contributor.pricelists.edit', compact('pricelist'));
    }

    public function update(Request $request, ContributorPricelist $pricelist): RedirectResponse
    {
        $data = $request->validate([
            'importer_name' => ['required', 'string', 'max:120'],
            'product_name' => ['required', 'string', 'max:160'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $pricelist->update($data);

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil diperbarui.');
    }

    public function destroy(ContributorPricelist $pricelist): RedirectResponse
    {
        $pricelist->delete();

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil dihapus.');
    }
}
