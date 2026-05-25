<?php

namespace App\Http\Controllers;

use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PhotobookProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = PhotobookProduct::with([
                'designs' => fn ($q) => $q->orderBy('photobook_product_designs.sort_order'),
                'activeDesigns' => fn ($q) => $q->orderBy('photobook_product_designs.sort_order'),
            ])
            ->withCount(['designs as total_designs_count', 'activeDesigns as active_designs_count']);

        if ($request->filled('search')) $query->where('name', 'like', '%'.$request->search.'%');

        return view('photobook.products.index', ['products' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $selectedDesign = null;
        if ($request->filled('design_id')) {
            $selectedDesign = PhotobookContributorDesign::availableForCustomer()->with('contributor')->findOrFail($request->integer('design_id'));
        }

        return view('photobook.products.create', [
            'product' => new PhotobookProduct(),
            'selectedDesign' => $selectedDesign,
            'availableDesigns' => $this->availableDesigns(),
        ]);
    }

    public function show(PhotobookProduct $product): View { return view('photobook.products.show', $this->detailPayload($product)); }
    public function edit(PhotobookProduct $product): View { return view('photobook.products.edit', $this->detailPayload($product)); }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInput($request);
        $design = $this->resolveDesign($data['contributor_design_id'] ?? null);

        if ($design) {
            $data = $this->mergeDataFromDesign($data, $design);
        }

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $product = PhotobookProduct::create($data);

        if ($design) {
            $product->designs()->syncWithoutDetaching([$design->id => ['is_active' => true, 'sort_order' => 0]]);
        }

        return redirect()->route('photobook.products.show', $product)->with('success', 'Produk PhotoBook berhasil dibuat.');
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
        if ($product->orders()->exists()) {
            return back()->withErrors(['delete' => 'Produk sudah dipakai order dan tidak bisa dihapus.']);
        }

        try {
            $product->delete();
        } catch (QueryException $e) {
            Log::warning('Photobook product delete blocked by database constraints.', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'delete' => 'Produk tidak bisa dihapus karena masih terhubung ke data lain. Lepaskan relasi desain/order terlebih dahulu.',
            ]);
        }

        return redirect()->route('photobook.products.index')->with('success', 'Produk PhotoBook berhasil dihapus.');
    }

    public function attachDesign(Request $request, PhotobookProduct $product): RedirectResponse
    {
        $d = $request->validate(['design_id' => 'required|exists:photobook_contributor_designs,id']);
        $design = PhotobookContributorDesign::availableForCustomer()->findOrFail($d['design_id']);
        $this->ensureMatchingSize($product->size, $design->size);
        $nextSort = $this->nextDesignSortOrder($product);
        $product->designs()->syncWithoutDetaching([$design->id => ['is_active' => true, 'sort_order' => $nextSort]]);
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

    public function moveDesignUp(PhotobookProduct $product, PhotobookContributorDesign $design): RedirectResponse
    {
        return $this->moveDesign($product, $design, 'up');
    }

    public function moveDesignDown(PhotobookProduct $product, PhotobookContributorDesign $design): RedirectResponse
    {
        return $this->moveDesign($product, $design, 'down');
    }

    private function moveDesign(PhotobookProduct $product, PhotobookContributorDesign $design, string $direction): RedirectResponse
    {
        $current = $product->designs()->where('contributor_design_id', $design->id)->firstOrFail();
        $sortOrder = (int) $current->pivot->sort_order;

        $query = $product->designs();
        if ($direction === 'up') {
            $neighbor = $query->wherePivot('sort_order', '<', $sortOrder)->orderByDesc('photobook_product_designs.sort_order')->first();
        } else {
            $neighbor = $query->wherePivot('sort_order', '>', $sortOrder)->orderBy('photobook_product_designs.sort_order')->first();
        }

        if (! $neighbor) return back();

        $product->designs()->updateExistingPivot($design->id, ['sort_order' => (int) $neighbor->pivot->sort_order]);
        $product->designs()->updateExistingPivot($neighbor->id, ['sort_order' => $sortOrder]);

        return back()->with('success', 'Urutan desain berhasil diperbarui.');
    }

    private function validateInput(Request $request): array
    {
        return $request->validate([
            'source_mode' => 'nullable|in:manual,design',
            'contributor_design_id' => 'nullable|exists:photobook_contributor_designs,id',
            'name' => 'required|string|max:255', 'slug' => 'nullable|string|max:255', 'category' => 'nullable|string|max:255',
            'size' => 'required|string|max:100', 'base_price' => 'required|numeric|min:0', 'default_pages' => 'required|integer|min:1',
            'additional_page_price' => 'required|numeric|min:0', 'cover_type' => 'nullable|string|max:255', 'paper_type' => 'nullable|string|max:255',
            'production_estimate_days' => 'nullable|integer|min:0', 'description' => 'nullable|string', 'image' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean', 'sort_order' => 'nullable|integer|min:0',
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function resolveDesign(?int $id): ?PhotobookContributorDesign
    {
        if (! $id) return null;

        $design = PhotobookContributorDesign::query()->findOrFail($id);

        if (! $this->isDesignReadyForProduct($design)) {
            throw ValidationException::withMessages([
                'contributor_design_id' => 'Template belum siap dipakai. Silakan build ulang template.',
            ]);
        }

        return $design;
    }

    private function mergeDataFromDesign(array $data, PhotobookContributorDesign $design): array
    {
        $data['name'] = 'PhotoBook '.trim(($design->title ?: $design->category ?: $design->theme).' '.$design->size);
        $data['category'] = $design->category;
        $data['size'] = $design->size;
        $data['default_pages'] = $design->total_pages;
        $data['description'] = $design->description;
        $data['image'] = $design->thumbnail;
        return $data;
    }

    private function isDesignReadyForProduct(PhotobookContributorDesign $design): bool
    {
        return $design->status === 'approved'
            && (bool) $design->is_active
            && $design->schema_status === 'ready'
            && in_array($design->design_schema_source, ['idml', 'idml_package'], true)
            && ! empty($design->design_schema)
            && ! is_null($design->total_pages)
            && ! empty($design->thumbnail);
    }

    private function ensureMatchingSize(string $productSize, string $designSize): void
    {
        if ($this->normalizeSize($productSize) !== $this->normalizeSize($designSize)) {
            throw ValidationException::withMessages([
                'design_id' => 'Ukuran desain berbeda dengan ukuran produk.',
            ]);
        }
    }

    private function normalizeSize(?string $size): string
    {
        return strtolower(str_replace(' ', '', (string) $size));
    }

    private function detailPayload(PhotobookProduct $product): array
    {
        $product->load([
            'designs' => fn ($q) => $q->orderBy('photobook_product_designs.sort_order'),
            'designs.contributor',
            'activeDesigns' => fn ($q) => $q->orderBy('photobook_product_designs.sort_order'),
            'activeDesigns.contributor',
        ]);
        return [
            'product' => $product,
            'availableDesigns' => $this->availableDesigns(),
        ];
    }

    private function availableDesigns()
    {
        return PhotobookContributorDesign::with('contributor')->withCount('products')->availableForCustomer()->latest()->get();
    }

    private function nextDesignSortOrder(PhotobookProduct $product): int
    {
        return (int) ($product->designs()->max('photobook_product_designs.sort_order') ?? -1) + 1;
    }
}
