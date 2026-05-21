<?php

namespace App\Http\Controllers;

use App\Models\PhotobookContributor;
use App\Models\PhotobookContributorDesign;
use App\Support\DesignerPortalContext;
use App\Models\PhotobookProduct;
use App\Services\PhotobookDesignSchemaService;
use App\Jobs\PhotoBook\BuildPhotobookDesignSchemaJob;
use App\Jobs\PhotoBook\ParsePhotobookIdmlSchemaJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\PhotoBook\PhotobookDesignPackageService;
use ZipArchive;

class PhotobookContributorDesignController extends Controller
{
    public function __construct(private readonly PhotobookDesignPackageService $packageService){}
    public function index(Request $r)
    {
        $user = Auth::guard('photobook_contributor')->user();
        $isAdmin = DesignerPortalContext::isCentralSuperUser() || ($user?->canManageAllDesigns() ?? false);
        $q = PhotobookContributorDesign::with('contributor');

        if (! $isAdmin) {
            $q->where('contributor_id', $user->id);
        } elseif ($r->filled('contributor_id')) {
            $q->where('contributor_id', $r->contributor_id);
        }

        if ($r->filled('search')) $q->where('title', 'like', '%'.$r->search.'%');
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('tab')) {
            if ($r->tab === 'review') $q->whereIn('status', ['submitted', 'review']);
            if ($r->tab === 'approved') $q->where('status', 'approved');
            if ($r->tab === 'rejected') $q->where('status', 'rejected');
        }
        if ($r->filled('category')) $q->where('category', $r->category);

        return view('photobook.contributor.designs.index', [
            'designs' => $q->latest()->paginate(15)->withQueryString(),
            'isAdmin' => $isAdmin,
            'contributors' => PhotobookContributor::orderBy('name')->get(),
        ]);
    }

    public function create(){ return view('photobook.contributor.designs.form', ['design' => new PhotobookContributorDesign()]); }
    public function edit($id){ $design = $this->mine($id); return view('photobook.contributor.designs.form', compact('design')); }

    public function store(Request $r)
    {
        $d = $this->valid($r);

        $submitReview = $r->boolean('submit_review');

        if ($submitReview && ! $r->hasFile('thumbnail')) {
            return back()->withErrors(['thumbnail' => 'Thumbnail wajib diupload sebelum submit review.'])->withInput();
        }

        if ($submitReview && ! $r->hasFile('idml_file') && ! $r->hasFile('design_package_zip')) {
            return back()->withErrors(['design_package_zip' => 'Upload file IDML atau Package ZIP desain.'])->withInput();
        }

        if ($invalid = $this->validateDesignFileExtensions($r)) {
            return $invalid;
        }
        unset($d['thumbnail'], $d['idml_file'], $d['preview_file'], $d['source_file'], $d['page_previews'], $d['design_package_zip']);

        $d['contributor_id'] = Auth::guard('photobook_contributor')->id();
        $d['status'] = $submitReview ? 'submitted' : 'draft';
        if ($submitReview) {
            $d['is_active'] = false;
            $d['rejection_reason'] = null;
        }
        $design = PhotobookContributorDesign::create($d);
        $this->upload($r, $design);
        if ($r->hasFile('design_package_zip')) $this->packageService->extractPackage($design, $r->file('design_package_zip'));
        $design->refresh();

        if ($submitReview) {
            if (empty($design->thumbnail)) {
                return back()->withErrors(['thumbnail' => 'Thumbnail belum dipilih.'])->withInput();
            }
            if (empty($design->idml_file) && empty($design->package_idml_file)) {
                return back()->withErrors(['design_package_zip' => 'Upload file IDML atau Package ZIP desain.'])->withInput();
            }
            return redirect()->route('desainer.designs.index')->with('success', 'Desain berhasil dikirim untuk direview admin.');
        }

        return redirect()->route('desainer.designs.index')->with('success', 'Draft desain berhasil disimpan.');
    }

    public function update(Request $r, $id)
    {
        $design = $this->mine($id);
        $d = $this->valid($r, $id);
        $submitReview = $r->boolean('submit_review');

        if ($submitReview && ! $r->hasFile('thumbnail') && empty($design->thumbnail)) {
            return back()->withErrors(['thumbnail' => 'Thumbnail wajib diupload sebelum submit review.'])->withInput();
        }

        $hasExistingIdml = ! empty($design->idml_file) || ! empty($design->package_idml_file);
        $hasNewIdml = $r->hasFile('idml_file');
        $hasNewPackage = $r->hasFile('design_package_zip');

        if ($submitReview && ! $hasExistingIdml && ! $hasNewIdml && ! $hasNewPackage) {
            return back()->withErrors(['design_package_zip' => 'Upload file IDML atau Package ZIP desain.'])->withInput();
        }

        if ($invalid = $this->validateDesignFileExtensions($r)) {
            return $invalid;
        }
        unset($d['thumbnail'], $d['idml_file'], $d['preview_file'], $d['source_file'], $d['page_previews'], $d['design_package_zip']);

        if ($submitReview) {
            $d['status'] = 'submitted';
            $d['is_active'] = false;
            $d['rejection_reason'] = null;
        }
        $design->update($d);
        $this->upload($r, $design);
        if ($r->hasFile('design_package_zip')) $this->packageService->extractPackage($design, $r->file('design_package_zip'));
        $design->refresh();

        if ($submitReview) {
            if (empty($design->thumbnail)) {
                return back()->withErrors(['thumbnail' => 'Thumbnail belum dipilih.'])->withInput();
            }
            if (empty($design->idml_file) && empty($design->package_idml_file)) {
                return back()->withErrors(['design_package_zip' => 'Upload file IDML atau Package ZIP desain.'])->withInput();
            }
            return back()->with('success', 'Desain berhasil dikirim untuk direview admin.');
        }

        return back()->with('success', 'Desain diperbarui.');
    }

    public function markReview($id): RedirectResponse
    {
        $design = PhotobookContributorDesign::findOrFail($id);
        if ($design->status === 'submitted') $design->update(['status' => 'review', 'schema_status' => 'pending']);
        return redirect()->route('desainer.designs.edit', $id);
    }

    public function approve($id): RedirectResponse
    {
        $design = PhotobookContributorDesign::findOrFail($id);
        if (! in_array($design->status, ['submitted', 'review'], true)) {
            return back()->withErrors(['status' => 'Status desain tidak dapat disetujui.']);
        }
        $hasThumbnail = ! empty($design->thumbnail);
        $hasSize = ! empty($design->size);
        $hasManualIdml = ! empty($design->idml_file);
        $hasPackage = $design->package_status === 'extracted'
            && (! empty($design->package_idml_file) || ! empty($design->idml_file));
        $hasDesignSource = $hasManualIdml || $hasPackage;

        if (! $hasThumbnail || ! $hasSize || ! $hasDesignSource) {
            return back()->withErrors(['approve' => 'Desain belum bisa disetujui karena thumbnail, ukuran, atau file desain belum lengkap.']);
        }

        $design->update([
            'status' => 'approved',
            'is_active' => true,
            'approved_by' => Auth::guard('photobook_contributor')->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        $design->update([
            'schema_status' => 'processing',
            'schema_error' => null,
            'schema_build_progress' => 0,
            'schema_build_step' => 'Menyiapkan proses build template',
            'schema_build_started_at' => now(),
            'schema_build_finished_at' => null,
        ]);

        BuildPhotobookDesignSchemaJob::dispatch($design->id, true);

        $linkedProducts = $this->autoLinkToMatchingProducts($design);

        if ($linkedProducts->count() === 0) {
            return back()->with('warning', 'Desain berhasil approved, tetapi belum ada Produk PhotoBook yang cocok. Silakan buat produk PhotoBook dari desain ini.');
        }

        $message = $linkedProducts->count() === 1
            ? 'Desain disetujui. Template sedang diproses di background. Sudah tersedia di produk PhotoBook: '.$linkedProducts->first().'.'
            : 'Desain disetujui. Template sedang diproses di background. Tersedia di '.$linkedProducts->count().' produk PhotoBook.';

        return back()->with('success', $message);

    }

    public function reject(Request $r, $id): RedirectResponse
    {
        $validated = $r->validate(['rejection_reason' => 'required|string|min:5']);
        $design = PhotobookContributorDesign::findOrFail($id);

        $design->update([
            'status' => 'rejected',
            'is_active' => false,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Desain berhasil ditolak.');
    }

    public function toggleActive($id): RedirectResponse
    {
        $design = PhotobookContributorDesign::findOrFail($id);
        $design->update(['is_active' => ! $design->is_active, 'status' => $design->is_active ? 'inactive' : 'approved']);
        return back()->with('success', 'Status aktif desain diperbarui.');
    }

    public function destroy($id){$design=$this->mine($id);if(method_exists($design,'orders') && $design->orders()->exists()){$design->update(['is_active'=>false,'status'=>'inactive']);return back()->withErrors('Desain sudah dipakai order. Desain dinonaktifkan dan tidak dapat dihapus permanen.');}$design->delete();return back()->with('success','Desain dihapus.');}

    public function generateSchema($id, PhotobookDesignSchemaService $schemaService): RedirectResponse
    {
        $design = $this->mine($id);

        if (empty($design->idml_file)) {
            return back()->withErrors(['schema' => 'Schema tidak dapat dibuat karena file IDML belum tersedia.']);
        }

        if ($design->status !== 'approved') {
            return back()->withErrors(['schema' => 'Schema hanya dapat dibuat untuk desain yang sudah approved.']);
        }

        $schemaService->saveDefaultSchema($design);

        return back()->with('success', 'Design schema default berhasil dibuat.');
    }



    public function parseIdmlSchema($id): RedirectResponse
    {
        $design = $this->mine($id);

        if (empty($design->idml_file)) {
            return back()->withErrors(['schema' => 'Schema IDML tidak dapat dibuat karena file IDML belum tersedia.']);
        }

        $design->update([
            'schema_status' => 'processing',
            'schema_error' => null,
            'schema_build_progress' => 0,
            'schema_build_step' => 'Menyiapkan proses build template',
            'schema_build_started_at' => now(),
            'schema_build_finished_at' => null,
        ]);

        BuildPhotobookDesignSchemaJob::dispatch($design->id, true);

        return back()->with('success', 'Template sedang diproses di background.');
    }

    public function buildStatus($id): JsonResponse
    {
        $design = $this->mine($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $design->id,
                'schema_status' => $design->schema_status,
                'preview_status' => $design->preview_status,
                'schema_build_progress' => (int) ($design->schema_build_progress ?? 0),
                'schema_build_step' => $design->schema_build_step,
                'schema_error' => $design->schema_error,
                'schema_build_started_at' => $design->schema_build_started_at?->toISOString(),
                'schema_build_finished_at' => $design->schema_build_finished_at?->toISOString(),
                'total_pages' => $design->total_pages,
                'preview_pages_count' => $design->preview_pages_count,
                'schema_pages_count' => $design->schema_pages_count,
                'design_schema_source' => $design->design_schema_source,
            ],
        ]);
    }

    private function autoLinkToMatchingProducts(PhotobookContributorDesign $design)
    {
        $normalizedDesignSize = $this->normalizeText($design->size);
        $normalizedDesignCategory = $this->normalizeText($design->category);

        $products = PhotobookProduct::query()
            ->where('is_active', true)
            ->get()
            ->filter(function (PhotobookProduct $product) use ($normalizedDesignSize, $normalizedDesignCategory, $design): bool {
                $isSameSize = $this->normalizeText($product->size) === $normalizedDesignSize;
                $isSameCategory = $normalizedDesignCategory !== '' && $this->normalizeText($product->category) === $normalizedDesignCategory;
                $isSamePages = (int) $product->default_pages === (int) $design->total_pages;
                return $isSameSize || $isSameCategory || $isSamePages;
            });

        foreach ($products as $product) {
            $product->designs()->syncWithoutDetaching([
                $design->id => ['is_active' => true, 'sort_order' => 0],
            ]);
        }

        return $products->pluck('name');
    }

    private function normalizeText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) preg_replace('/\s+/', ' ', Str::lower($value)));
    }


    private function validateDesignFileExtensions(Request $r): ?RedirectResponse
    {
        if ($r->hasFile('idml_file')) {
            $idmlFile = $r->file('idml_file');
            $idmlExt = strtolower((string) $idmlFile->getClientOriginalExtension());
            if (! in_array($idmlExt, ['idml', 'zip'], true)) {
                return back()->withErrors(['idml_file' => 'File IDML harus berupa .idml asli InDesign, atau .zip yang berisi struktur IDML valid seperti designmap.xml dan folder Spreads.'])->withInput();
            }

            if (! $this->isValidIdmlPackage($idmlFile)) {
                return back()->withErrors(['idml_file' => 'File IDML harus berupa .idml asli InDesign, atau .zip yang berisi struktur IDML valid seperti designmap.xml dan folder Spreads.'])->withInput();
            }
        }

        if ($r->hasFile('design_package_zip')) {
            $packageFile = $r->file('design_package_zip');
            $zipExt = strtolower((string) $packageFile->getClientOriginalExtension());
            if ($zipExt !== 'zip') {
                return back()->withErrors(['design_package_zip' => 'Package desain harus berekstensi .zip.'])->withInput();
            }

            if (! $this->isValidPhotobookPackageZip($packageFile)) {
                return back()->withErrors(['design_package_zip' => 'Package ZIP harus berisi minimal file .idml atau .pdf desain.'])->withInput();
            }
        }

        return null;
    }
    private function isValidIdmlPackage(UploadedFile $file): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            return false;
        }

        $hasDesignMap = false;
        $hasSpreads = false;
        $hasStoriesOrResources = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', $zip->getNameIndex($i));
            $normalized = strtolower($name);
            if ($normalized === 'designmap.xml') $hasDesignMap = true;
            if (str_starts_with($normalized, 'spreads/') && str_ends_with($normalized, '.xml')) $hasSpreads = true;
            if (str_starts_with($normalized, 'stories/') || str_starts_with($normalized, 'resources/')) $hasStoriesOrResources = true;
        }

        $zip->close();
        return $hasDesignMap && $hasSpreads && $hasStoriesOrResources;
    }

    private function isValidPhotobookPackageZip(UploadedFile $file): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            return false;
        }

        $hasIdml = false;
        $hasPdf = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = strtolower(str_replace('\\', '/', $zip->getNameIndex($i)));
            if (str_ends_with($name, '.idml')) $hasIdml = true;
            if (str_ends_with($name, '.pdf')) $hasPdf = true;
        }

        $zip->close();
        return $hasIdml || $hasPdf;
    }

    private function mine($id){$user=Auth::guard('photobook_contributor')->user();$isAdmin = DesignerPortalContext::isCentralSuperUser() || ($user?->canManageAllDesigns() ?? false);$q=PhotobookContributorDesign::query();if(!$isAdmin){$q->where('contributor_id',$user->id);}return $q->findOrFail($id);}    
    private function valid(Request $r,$id=null){$isSubmitReview=$r->boolean('submit_review');$requiredIfSubmit=$isSubmitReview?'required':'nullable';return $r->validate(['title'=>'required|string|max:255','category'=>$requiredIfSubmit.'|string|max:255','theme'=>$requiredIfSubmit.'|string|max:255','size'=>$requiredIfSubmit.'|string|max:255','total_pages'=>'nullable|integer|min:1','page_size'=>'nullable|string|max:255','cover_type'=>'nullable|string|max:255','paper_type'=>'nullable|string|max:255','description'=>'nullable|string','price'=>'nullable|numeric|min:0','commission_type'=>'nullable|in:fixed,percentage','commission_value'=>'nullable|numeric|min:0','thumbnail'=>'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096','idml_file'=>'nullable|file|max:51200','preview_file'=>'nullable|file|mimes:pdf,jpg,jpeg,png,zip|max:20480','source_file'=>'nullable|file|mimes:psd,ai,cdr,pdf,zip|max:51200','page_previews'=>'nullable|array','page_previews.*'=>'nullable|file|mimes:jpg,jpeg,png,webp|max:10240','design_package_zip'=>'nullable|file|max:204800'] );}
    private function upload(Request $r,PhotobookContributorDesign $design):void { /* unchanged */
        $baseDir="photobook/contributors/{$design->contributor_id}/designs/{$design->id}";
        $directories=['thumbnail'=>'thumbnail','idml_file'=>'idml','preview_file'=>'preview','source_file'=>'source'];
        foreach($directories as $field=>$folder){ if(!$r->hasFile($field)) continue; $oldPath=$this->normalizePublicPath($design->{$field}); $extension=strtolower($r->file($field)->getClientOriginalExtension()); if($field==='idml_file' && $extension==='zip') $extension='idml'; $safeName=$field.'-'.now()->format('YmdHis').'-'.Str::random(12).'.'.$extension; $newPath=$r->file($field)->storeAs($baseDir.'/'.$folder,$safeName,'public'); $design->{$field}=$newPath; if(!empty($oldPath) && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) Storage::disk('public')->delete($oldPath);} $this->storePagePreviews($r, $design, $baseDir); $design->save();
    }
    private function storePagePreviews(Request $r, PhotobookContributorDesign $design, string $baseDir): void
    {
        $pagesDir = $baseDir.'/pages';
        if ($r->hasFile('page_previews')) {
            $i = 1;
            foreach ($r->file('page_previews') as $file) {
                if (! $file) continue;
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $file->storeAs($pagesDir, "page-{$i}.{$ext}", 'public');
                $i++;
            }
        }
    }

    private function normalizePublicPath(?string $path): ?string { if (empty($path)) return null; $normalized = trim($path); $normalized = preg_replace('#^https?://[^/]+/#', '', $normalized); $normalized = preg_replace('#^/?public/storage/#', '', $normalized); $normalized = preg_replace('#^/?storage/app/public/#', '', $normalized); $normalized = preg_replace('#^/?storage/#', '', $normalized); return ltrim((string) $normalized, '/'); }
}
