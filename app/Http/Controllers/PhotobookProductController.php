<?php

namespace App\Http\Controllers;

use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PhotobookProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = PhotobookProduct::withCount(['designs as total_designs_count', 'activeDesigns as active_designs_count']);
        if ($request->filled('search')) $query->where('name', 'like', '%'.$request->search.'%');
        return view('photobook.products.index', ['products' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function create(): View { return view('photobook.products.create', ['product' => new PhotobookProduct()]); }
    public function show(PhotobookProduct $product): View { return view('photobook.products.show', $this->detailPayload($product)); }
    public function edit(PhotobookProduct $product): View { return view('photobook.products.edit', $this->detailPayload($product)); }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInput($request);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        PhotobookProduct::create($data);
        return redirect()->route('photobook.products.index')->with('success', 'Produk PhotoBook berhasil dibuat.');
    }

    public function update(Request $request, PhotobookProduct $product): RedirectResponse
    {
        $data = $this->validateInput($request);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $product->update($data);
        return redirect()->route('photobook.products.show', $product)->with('success', 'Produk PhotoBook berhasil diperbarui.');
    }

    public function destroy(PhotobookProduct $product): RedirectResponse
    {
        if ($product->orders()->exists()) return back()->withErrors(['delete' => 'Produk sudah dipakai order dan tidak bisa dihapus.']);
        $product->delete();
        return redirect()->route('photobook.products.index')->with('success', 'Produk PhotoBook berhasil dihapus.');
    }

    public function attachDesign(Request $request, PhotobookProduct $product): RedirectResponse
    {
        $d = $request->validate(['design_id' => 'required|exists:photobook_contributor_designs,id', 'sort_order' => 'nullable|integer|min:0']);
        $design = PhotobookContributorDesign::availableForCustomer()->findOrFail($d['design_id']);
        $product->designs()->syncWithoutDetaching([$design->id => ['is_active' => true, 'sort_order' => (int)($d['sort_order'] ?? 0)]]);
        return back()->with('success', 'Desain berhasil ditautkan ke produk.');
    }

    public function detachDesign(PhotobookProduct $product, PhotobookContributorDesign $design): RedirectResponse
    {
        $product->designs()->detach($design->id);
        return back()->with('success', 'Desain berhasil dilepaskan dari produk.');
    }

    public function toggleDesign(PhotobookProduct $product, PhotobookContributorDesign $design): RedirectResponse
    {
        $pivot = $product->designs()->where('contributor_design_id', $design->id)->firstOrFail()->pivot;
        $product->designs()->updateExistingPivot($design->id, ['is_active' => ! (bool)$pivot->is_active]);
        return back()->with('success', 'Status desain pada produk diperbarui.');
    }

    private function validateInput(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255', 'slug' => 'nullable|string|max:255', 'category' => 'nullable|string|max:255',
            'size' => 'required|string|max:100', 'base_price' => 'required|numeric|min:0', 'default_pages' => 'required|integer|min:1',
            'additional_page_price' => 'required|numeric|min:0', 'cover_type' => 'nullable|string|max:255', 'paper_type' => 'nullable|string|max:255',
            'production_estimate_days' => 'nullable|integer|min:0', 'description' => 'nullable|string', 'image' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean', 'sort_order' => 'nullable|integer|min:0',
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function detailPayload(PhotobookProduct $product): array
    {
        $product->load(['designs.contributor']);
        return [
            'product' => $product,
            'availableDesigns' => PhotobookContributorDesign::with('contributor')->availableForCustomer()->latest()->get(),
        ];
    }
}
