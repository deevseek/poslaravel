<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookContributorEarning;
use App\Models\PhotobookFinance;
use App\Models\PhotobookOrder;
use App\Models\PhotobookOrderPhoto;
use App\Models\PhotobookProduct;
use App\Services\PhotobookMidtransPaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PhotobookV1Controller extends Controller
{
    private function ok(string $message, mixed $data = null, int $status = 200){ return response()->json(['success'=>true,'message'=>$message,'data'=>$data],$status); }
    public function products(){ $items=PhotobookProduct::where('is_active', true)->withCount(['activeDesigns as active_designs_count'])->orderBy('sort_order')->paginate(20); $items->getCollection()->transform(fn($p)=>$this->mapProduct($p)); return $this->ok('Produk photobook berhasil diambil',$items); }
    public function showProduct($id){ return $this->ok('Detail produk photobook',$this->mapProduct(PhotobookProduct::where('is_active', true)->withCount(['activeDesigns as active_designs_count'])->findOrFail($id))); }
    public function productDesigns($productId)
    {
        $product = PhotobookProduct::query()->find($productId);

        if (! $product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk PhotoBook tidak ditemukan',
            ], 404);
        }

        $designs = PhotobookContributorDesign::query()
            ->select('photobook_contributor_designs.*')
            ->join(
                'photobook_product_designs',
                'photobook_product_designs.contributor_design_id',
                '=',
                'photobook_contributor_designs.id'
            )
            ->where('photobook_product_designs.photobook_product_id', $product->id)
            ->where('photobook_product_designs.is_active', 1)
            ->where('photobook_contributor_designs.status', 'approved')
            ->where('photobook_contributor_designs.is_active', 1)
            ->whereNotNull('photobook_contributor_designs.design_schema')
            ->where('photobook_contributor_designs.package_status', 'extracted')
            ->where('photobook_contributor_designs.design_schema_source', 'idml_package')
            ->where('photobook_contributor_designs.schema_status', 'ready')
            ->with('contributor:id,name')
            ->orderBy('photobook_product_designs.sort_order')
            ->get();

        $data = $designs
            ->map(fn ($design) => $this->mapDesign($design))
            ->filter(fn (array $design) => $design['preview_status'] === 'ready' || $design['has_background'] === true)
            ->values();

        return response()->json([
            'success' => true,
            'message' => $data->isEmpty()
                ? 'Belum ada desain aktif untuk produk ini'
                : 'Desain PhotoBook berhasil diambil',
            'data' => $data,
        ]);
    }
    public function designs(){ $designs = PhotobookContributorDesign::with('contributor:id,name')->availableForCustomer()->latest()->paginate(20);$designs->getCollection()->transform(fn ($d) => $this->mapDesign($d));return $this->ok('Desain photobook tersedia',$designs); }
    public function showDesign($id)
    {
        $design = PhotobookContributorDesign::with('contributor:id,name')->find($id);

        if (! $design) {
            return response()->json([
                'success' => false,
                'message' => 'Desain PhotoBook tidak ditemukan',
            ], 404);
        }

        return $this->ok('Detail desain berhasil diambil', $this->mapDesign($design));
    }
    public function downloadIdml($id)
    {
        $d = PhotobookContributorDesign::find($id);

        if (! $d || empty($d->idml_file)) {
            return response()->json([
                'success' => false,
                'message' => 'File IDML tidak ditemukan',
            ], 404);
        }

        return $this->ok('URL IDML desain', [
            'idml_file_url' => $this->normalizePhotobookFileUrl($d->idml_file),
        ]);
    }

    private function normalizePhotobookFileUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $path = str_replace('/storage/storage/', '/storage/', $path);
        if (Str::startsWith($path, ['http://', 'https://'])) {
            $parsedPath = parse_url($path, PHP_URL_PATH) ?: '';
            $path = $parsedPath !== '' ? $parsedPath : $path;
        }

        $path = ltrim((string) $path, '/');
        $path = str_replace('storage/storage/', 'storage/', $path);
        if (! str_starts_with($path, 'storage/')) {
            $path = 'storage/'.$path;
        }

        $baseUrl = rtrim((string) config('photobook.public_base_url', 'https://profesionalservis.my.id'), '/');

        return $baseUrl.'/'.ltrim($path, '/');
    }

    private function mapDesign(PhotobookContributorDesign $d): array
    {
        $previews = collect($d->page_previews ?? [])->mapWithKeys(fn ($p, $k) => [(string) $k => $this->normalizePhotobookFileUrl($p)])->all();
        $hasBackground = $this->designHasBackground($d);
        $schema = is_array($d->design_schema)
            ? $d->design_schema
            : (json_decode($d->design_schema ?? '[]', true) ?: []);
        $schemaPagesCount = (int) ($d->schema_pages_count ?? count($schema['pages'] ?? []));
        $previewPagesCount = (int) ($d->preview_pages_count ?? count($previews));

        $normalizedSchema = $this->normalizeDesignSchema($d, $schema, $previews);

        return [
            'id' => $d->id,
            'title' => $d->title,
            'category' => $d->category,
            'theme' => $d->theme,
            'thumbnail_url' => $this->normalizePhotobookFileUrl($d->thumbnail),
            'idml_available' => ! empty($d->idml_file),
            'idml_file_url' => $this->normalizePhotobookFileUrl($d->idml_file),
            'download_idml_endpoint' => url("/api/v1/photobook/designs/{$d->id}/download-idml"),
            'design_price' => (float) ($d->design_price ?? $d->price ?? 0),
            'total_pages' => $d->total_pages,
            'schema_pages_count' => $schemaPagesCount,
            'preview_pages_count' => $previewPagesCount,
            'pages_count_source' => $d->pages_count_source,
            'page_size' => $d->page_size,
            'design_schema_available' => ! empty($d->design_schema),
            'design_schema_source' => $d->design_schema_source,
            'design_schema' => $normalizedSchema,
            'schema_status' => $d->schema_status,
            'schema_error' => $d->schema_error,
            'preview_status' => $d->preview_status,
            'preview_error' => $d->preview_error,
            'package_status' => $d->package_status,
            'page_previews' => $previews,
            'warning' => $this->resolveDesignWarning($d, $hasBackground),
            'has_background' => $hasBackground,
            'background_ready' => $hasBackground,
            'contributor_name' => $d->contributor?->name,
            'description' => $d->description,
        ];
    }

    private function normalizeDesignSchema(PhotobookContributorDesign $design, array $schema, array $previews): ?array
    {
        if (empty($schema)) {
            return null;
        }

        $schemaPages = collect($schema['pages'] ?? [])->keyBy(fn (array $page) => (int) ($page['page_number'] ?? 0));
        $targetPageCount = (int) ($design->preview_pages_count ?? count($previews) ?? count($schemaPages));
        if ($targetPageCount < 1) {
            $targetPageCount = max((int) ($design->schema_pages_count ?? 0), count($schemaPages));
        }

        $pages = [];
        for ($pageNumber = 1; $pageNumber <= $targetPageCount; $pageNumber++) {
            $page = $schemaPages->get($pageNumber, []);
            $backgroundUrl = $previews[(string) $pageNumber] ?? $this->normalizePhotobookFileUrl($page['background_url'] ?? null);
            $previewUrl = $previews[(string) $pageNumber] ?? $this->normalizePhotobookFileUrl($page['preview_url'] ?? null) ?? $backgroundUrl;
            $editorBackgroundUrl = $this->normalizePhotobookFileUrl($page['editor_background_url'] ?? null);
            $cleanBackgroundUrl = $this->normalizePhotobookFileUrl($page['clean_background_url'] ?? null);
            $visualBackgroundUrl = $this->normalizePhotobookFileUrl($page['visual_background_url'] ?? null) ?? $backgroundUrl;
            $originalPreviewUrl = $this->normalizePhotobookFileUrl($page['original_preview_url'] ?? null) ?? $backgroundUrl;
            $cleanBackgroundReady = (bool) ($page['clean_background_ready'] ?? ($schema['clean_background_ready'] ?? false));
            $cleanBackgroundRenderer = (string) ($page['clean_background_renderer'] ?? ($schema['clean_background_renderer'] ?? 'preview_copy_fallback'));


            $schemaRenderer = (string) ($schema['clean_background_renderer'] ?? '');
            $schemaReady = (bool) ($schema['clean_background_ready'] ?? false);
            $validRenderers = ['idml_object_renderer', 'libreoffice', 'scribus_xvfb', 'preview_copy_fallback'];
            if (! $editorBackgroundUrl && ! $cleanBackgroundUrl) {
                $editorRelative = sprintf('photobook/contributors/%d/designs/%d/editor-pages/page-%d.jpg', (int) $design->contributor_id, (int) $design->id, $pageNumber);
                if (Storage::disk('public')->exists($editorRelative)) {
                    $resolvedEditorUrl = $this->normalizePhotobookFileUrl($editorRelative);
                    $editorBackgroundUrl = $resolvedEditorUrl;
                    $cleanBackgroundUrl = $resolvedEditorUrl;
                }
            }

            if (! $cleanBackgroundUrl && $editorBackgroundUrl) {
                $cleanBackgroundUrl = $editorBackgroundUrl;
            }
            if (! $editorBackgroundUrl && $cleanBackgroundUrl) {
                $editorBackgroundUrl = $cleanBackgroundUrl;
            }

            if (in_array($schemaRenderer, $validRenderers, true) && ($schemaReady || ! empty($editorBackgroundUrl) || ! empty($cleanBackgroundUrl))) {
                if (($cleanBackgroundRenderer === '' || $cleanBackgroundRenderer === 'preview_copy_fallback') && $schemaRenderer !== '') {
                    $cleanBackgroundRenderer = $schemaRenderer;
                }
                if ($cleanBackgroundRenderer !== 'preview_copy_fallback' && (! empty($editorBackgroundUrl) || ! empty($cleanBackgroundUrl))) {
                    $cleanBackgroundReady = true;
                }
            }

            $frames = collect($page['frames'] ?? [])->map(fn (array $frame) => $this->normalizeFrame($frame, $pageNumber))->values()->all();
            $texts = collect($page['texts'] ?? [])->map(fn (array $text) => $this->normalizeText($text, $pageNumber))->values()->all();

            $layers = collect($page['layers'] ?? [])->filter(fn ($layer) => is_array($layer))->values();
            foreach (['elements', 'items', 'objects', 'text_frames', 'textFrames', 'editable_texts'] as $aliasKey) {
                if (is_array($page[$aliasKey] ?? null)) {
                    $layers = $layers->concat(collect($page[$aliasKey])->filter(fn ($layer) => is_array($layer))->values());
                }
            }

            $useExistingLayers = $layers->isNotEmpty();
            $frameLayers = collect($frames)->map(fn (array $frame) => [
                'id' => $frame['id'] ?? null,
                'type' => 'photo',
                'page_number' => (int) ($frame['page_number'] ?? $pageNumber),
                'x' => (int) ($frame['x'] ?? 0),
                'y' => (int) ($frame['y'] ?? 0),
                'width' => (int) ($frame['width'] ?? 0),
                'height' => (int) ($frame['height'] ?? 0),
                'rotation' => (float) ($frame['rotation'] ?? 0),
                'opacity' => (float) ($frame['opacity'] ?? 1),
                'placeholder' => $frame['placeholder'] ?? 'Foto',
                'polygon_points' => $frame['polygon_points'] ?? null,
                'border_radius' => (float) ($frame['border_radius'] ?? 0),
                'meta' => (array) ($frame['meta'] ?? []),
            ]);
            $textLayers = collect($texts)->map(fn (array $text) => [
                'id' => $text['id'] ?? null,
                'type' => 'text',
                'page_number' => (int) ($text['page_number'] ?? $pageNumber),
                'content' => $text['text'] ?? ($text['content'] ?? ''),
                'x' => (int) ($text['x'] ?? 0),
                'y' => (int) ($text['y'] ?? 0),
                'width' => (int) ($text['width'] ?? 0),
                'height' => (int) ($text['height'] ?? 0),
                'rotation' => (float) ($text['rotation'] ?? 0),
                'opacity' => (float) ($text['opacity'] ?? 1),
                'fontFamily' => $text['style']['font_family'] ?? null,
                'fontSize' => isset($text['style']['font_size']) ? (float) $text['style']['font_size'] : null,
                'fontWeight' => $text['style']['font_weight'] ?? 'normal',
                'fontStyle' => $text['style']['font_style'] ?? 'normal',
                'color' => $text['style']['color'] ?? '#000000',
                'textAlign' => $text['style']['text_align'] ?? 'left',
                'lineHeight' => isset($text['style']['line_height']) ? (float) $text['style']['line_height'] : null,
                'letterSpacing' => isset($text['style']['letter_spacing']) ? (float) $text['style']['letter_spacing'] : null,
                'source_story' => $text['source_story'] ?? null,
                'source_object_id' => $text['source_object_id'] ?? null,
                'meta' => (array) ($text['meta'] ?? []),
            ]);

            $finalLayerCandidates = $useExistingLayers
                ? $layers->values()->all()
                : $frameLayers->concat($textLayers)->values()->all();

            $finalLayers = $this->dedupeLayersForApi(
                $finalLayerCandidates,
                $design->id,
                $pageNumber,
            );

            $pages[] = [
                'page_number' => $pageNumber,
                'page_width' => (int) ($page['page_width'] ?? $schema['page_width'] ?? 0),
                'page_height' => (int) ($page['page_height'] ?? $schema['page_height'] ?? 0),
                'page_orientation' => (string) ($page['page_orientation'] ?? $schema['page_orientation'] ?? 'portrait'),
                'page_size_source' => (string) ($page['page_size_source'] ?? $schema['page_size_source'] ?? 'fallback'),
                'background_url' => $backgroundUrl,
                'preview_url' => $previewUrl,
                'editor_background_url' => $editorBackgroundUrl,
                'clean_background_url' => $cleanBackgroundUrl,
                'visual_background_url' => $visualBackgroundUrl,
                'original_preview_url' => $originalPreviewUrl,
                'clean_background_ready' => $cleanBackgroundReady,
                'clean_background_renderer' => $cleanBackgroundRenderer,
                'background_missing' => empty($backgroundUrl),
                'frames' => $frames,
                'texts' => $texts,
                'layers' => $finalLayers,
                'meta' => array_merge((array) ($page['meta'] ?? []), [
                    'visual_background_available' => ! empty($visualBackgroundUrl),
                ]),
            ];
        }

        $schema['pages'] = $pages;

        return $schema;
    }


    private function dedupeLayersForApi(array $layers, int $designId, int $pageNumber): array
    {
        $beforeCount = count($layers);
        $seen = [];
        $duplicateKeys = [];

        $result = collect($layers)
            ->filter(fn ($layer) => is_array($layer))
            ->filter(function (array $layer) use (&$seen, &$duplicateKeys) {
                $key = $this->buildLayerDedupKey($layer);
                if (isset($seen[$key])) {
                    $duplicateKeys[] = $key;
                    return false;
                }
                $seen[$key] = true;
                return true;
            })
            ->values()
            ->all();

        Log::info('Photobook API layer dedupe.', [
            'design_id' => $designId,
            'page_number' => $pageNumber,
            'before_dedupe_layers_count' => $beforeCount,
            'after_dedupe_layers_count' => count($result),
            'duplicated_layers_removed' => $beforeCount - count($result),
            'duplicate_keys_removed' => array_values(array_unique($duplicateKeys)),
        ]);

        return $result;
    }

    private function buildLayerDedupKey(array $layer): string
    {
        $type = (string) ($layer['type'] ?? '');
        $pageNumber = (int) ($layer['page_number'] ?? 1);

        if ($type === 'text') {
            $sourceStory = trim((string) ($layer['source_story'] ?? ''));
            $sourceObjectId = trim((string) ($layer['source_object_id'] ?? ''));
            $content = trim((string) ($layer['content'] ?? $layer['text'] ?? ''));
            return implode('|', [$type, $pageNumber, $sourceStory, $sourceObjectId, (string) ($layer['x'] ?? 0), (string) ($layer['y'] ?? 0), (string) ($layer['width'] ?? 0), (string) ($layer['height'] ?? 0), $content]);
        }

        if (in_array($type, ['photo', 'image_placeholder'], true)) {
            $id = trim((string) ($layer['id'] ?? ''));
            $sourceObjectId = trim((string) ($layer['source_object_id'] ?? ''));

            if ($id !== '' || $sourceObjectId !== '') {
                return implode('|', [$type, $pageNumber, $id, $sourceObjectId]);
            }

            $content = trim((string) ($layer['content'] ?? $layer['placeholder'] ?? ''));

            return implode('|', [$type, $pageNumber, (string) ($layer['x'] ?? 0), (string) ($layer['y'] ?? 0), (string) ($layer['width'] ?? 0), (string) ($layer['height'] ?? 0), $content]);
        }

        return implode('|', [$type, $pageNumber, trim((string) ($layer['id'] ?? '')), trim((string) ($layer['source_object_id'] ?? ''))]);
    }

    private function normalizeFrame(array $frame, int $pageNumber): array
    {
        $frame['page_number'] = (int) ($frame['page_number'] ?? $pageNumber);
        $frame['type'] = 'photo';
        $frame['rotation'] = (float) ($frame['rotation'] ?? 0);
        $frame['border_radius'] = (float) ($frame['border_radius'] ?? 0);
        $frame['placeholder'] = $frame['placeholder'] ?? 'Foto';
        $frame['source_object'] = $frame['source_object'] ?? 'Rectangle';
        $frame['polygon_points'] = $frame['polygon_points'] ?? null;
        $frame['meta'] = array_merge(['page_mapping_confidence' => 'high'], (array) ($frame['meta'] ?? []));

        return $frame;
    }

    private function normalizeText(array $text, int $pageNumber): array
    {
        $text['type'] = 'text';
        $text['page_number'] = (int) ($text['page_number'] ?? $pageNumber);
        $text['rotation'] = (float) ($text['rotation'] ?? 0);
        $text['editable'] = (bool) ($text['editable'] ?? true);
        $text['placeholder'] = $text['placeholder'] ?? 'Editable text';
        $text['source_object'] = $text['source_object'] ?? 'TextFrame';
        $text['style'] = array_merge([
            'font_family' => null,
            'font_size' => null,
            'font_weight' => null,
            'font_style' => 'normal',
            'text_align' => null,
            'color' => '#000000',
            'line_height' => 1.2,
        ], (array) ($text['style'] ?? []));

        return $text;
    }

    private function resolveDesignWarning(PhotobookContributorDesign $design, bool $hasBackground): ?string
    {
        if ((int) ($design->preview_pages_count ?? 0) > 0
            && (int) ($design->schema_pages_count ?? 0) > 0
            && (int) $design->preview_pages_count !== (int) $design->schema_pages_count) {
            return 'Jumlah halaman PDF dan layout IDML berbeda. Sistem memakai jumlah halaman PDF untuk produk.';
        }

        return $hasBackground ? null : 'Preview desain belum tersedia. Yang tampil hanya frame dari IDML.';
    }

    private function designHasBackground(PhotobookContributorDesign $design): bool
    {
        $schema = is_array($design->design_schema)
            ? $design->design_schema
            : (json_decode($design->design_schema ?? '[]', true) ?: []);

        foreach (($schema['pages'] ?? []) as $page) {
            if (! empty($page['background_url'])) {
                return true;
            }
        }

        return false;
    }

    private function mapProduct(PhotobookProduct $p): array { return ['id'=>$p->id,'name'=>$p->name,'category'=>$p->category,'size'=>$p->size,'base_price'=>(float)$p->base_price,'default_pages'=>(int)$p->default_pages,'additional_page_price'=>(float)$p->additional_page_price,'cover_type'=>$p->cover_type,'paper_type'=>$p->paper_type,'production_estimate_days'=>$p->production_estimate_days,'image_url'=>$p->image?asset('storage/'.ltrim(str_replace('public/','',$p->image),'/')):null,'active_designs_count'=>(int)($p->active_designs_count ?? 0)]; }
    public function calculatePrice(Request $r){$d=$r->validate(['product_id'=>'required|exists:photobook_products,id','contributor_design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'required|integer|min:1','print_quantity'=>'required|integer|min:1']);$p=PhotobookProduct::where('is_active',true)->findOrFail($d['product_id']);$design=null;$designPrice=0.0;if(!empty($d['contributor_design_id'])){$design=PhotobookContributorDesign::availableForCustomer()->findOrFail($d['contributor_design_id']);$linked=$design->products()->where('photobook_product_id',$p->id)->wherePivot('is_active',true)->exists();abort_unless($linked,422,'Desain tidak terhubung ke produk.');$designPrice=(float)($design->price??0);} $additional=max(0,$d['page_count']-(int)$p->default_pages);$addTotal=max(0,$additional*(float)$p->additional_page_price*(int)$d['print_quantity']);$baseTotal=max(0,(float)$p->base_price*(int)$d['print_quantity']);$subtotal=max(0,$baseTotal+$addTotal+$designPrice);return $this->ok('Perhitungan harga',['base_price'=>(float)$p->base_price,'default_pages'=>(int)$p->default_pages,'additional_pages'=>$additional,'additional_page_price'=>(float)$p->additional_page_price,'additional_page_total'=>$addTotal,'design_price'=>$designPrice,'subtotal_print'=>$subtotal,'total_before_shipping'=>$subtotal]);}
    public function orders(Request $r){$c=$r->attributes->get('photobook_customer');return $this->ok('Daftar order',$r->attributes->get('photobook_customer')? PhotobookOrder::where('customer_id',$c->id)->latest()->paginate(20):[]);}    
    public function showOrder(Request $r,string $orderNumber){$c=$r->attributes->get('photobook_customer');$o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();return $this->ok('Detail order',$o);}    

    public function storeOrder(Request $r){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['product_id'=>'required|exists:photobook_products,id','contributor_design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'required|integer|min:1','print_quantity'=>'required|integer|min:1','shipping_address'=>'nullable|string']);$priceReq=new Request($d);$price=json_decode($this->calculatePrice($priceReq)->getContent(),true)['data'];$product=PhotobookProduct::findOrFail($d['product_id']);$design=!empty($d['contributor_design_id'])?PhotobookContributorDesign::findOrFail($d['contributor_design_id']):null;$order=PhotobookOrder::create(['order_number'=>PhotobookOrder::nextOrderNumber(),'customer_id'=>$c->id,'photobook_product_id'=>$product->id,'product_id'=>$product->id,'contributor_design_id'=>$design?->id,'contributor_id'=>$design?->contributor_id,'page_count'=>$d['page_count'],'pages'=>$d['page_count'],'print_quantity'=>$d['print_quantity'],'quantity'=>$d['print_quantity'],'base_price'=>$price['base_price'],'additional_page_total'=>$price['additional_page_total'],'design_price'=>$price['design_price'],'total_price'=>$price['total_before_shipping'],'shipping_cost'=>0,'payment_status'=>'pending','production_status'=>'draft','shipping_status'=>'pending','order_status'=>'pending']);return $this->ok('Order berhasil dibuat',$order,201);} 
    public function shippingRates(Request $r){$d=$r->validate(['destination'=>'required|string','weight'=>'required|numeric|min:1']);return $this->ok('Estimasi ongkir',[['service'=>'JNT REG','cost'=>20000,'etd_days'=>'2-4']]);}
    public function tracking(Request $r,string $orderNumber){$c=$r->attributes->get('photobook_customer');$o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();return $this->ok('Tracking order',['order_number'=>$o->order_number,'shipping_status'=>$o->shipping_status,'timeline'=>[]]);}
    public function createPayment(Request $r, PhotobookMidtransPaymentService $midtransService){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['order_number'=>'required|string']);$o=PhotobookOrder::where('order_number',$d['order_number'])->where('customer_id',$c->id)->first();if(!$o){return response()->json(['success'=>false,'message'=>'Order PhotoBook tidak ditemukan'],404);}if($o->payment_status==='paid'){return response()->json(['success'=>false,'message'=>'Order sudah dibayar'],422);}if((float)$o->total_price<=0){return response()->json(['success'=>false,'message'=>'Total order tidak valid'],422);}if(($r->boolean('require_print_file_ready', true)) && !$o->print_file_ready){return response()->json(['success'=>false,'message'=>'File final PDF belum siap untuk pembayaran'],422);}try{$data=$midtransService->createPayment($o);return $this->ok('Payment PhotoBook berhasil dibuat',$data);}catch(\Throwable $e){return response()->json(['success'=>false,'message'=>$e->getMessage()],422);}}
    public function webhookMidtrans(Request $r){$d=$r->validate(['order_id'=>'required|string','transaction_status'=>'required|string']);$o=PhotobookOrder::where('midtrans_order_id',$d['order_id'])->orWhere('order_number',$d['order_id'])->firstOrFail();if(in_array($d['transaction_status'],['settlement','capture'])){$o->update(['payment_status'=>'paid','order_status'=>$o->print_file_ready?'paid_waiting_acceptance':'paid']);PhotobookFinance::firstOrCreate(['photobook_order_id'=>$o->id,'type'=>'income'],['transaction_date'=>now()->toDateString(),'category'=>'Pembayaran PhotoBook','amount'=>$o->total_price,'reference_number'=>$o->order_number]);if($o->contributor_id && $o->contributor_design_id && $o->design_price){PhotobookContributorEarning::firstOrCreate(['photobook_order_id'=>$o->id],['contributor_id'=>$o->contributor_id,'design_id'=>$o->contributor_design_id,'order_number'=>$o->order_number,'amount'=>$o->design_price,'status'=>'pending']);}}return $this->ok('Webhook midtrans diproses',['order_number'=>$o->order_number,'payment_status'=>$o->payment_status]);}
    public function webhookJnt(Request $r){$d=$r->validate(['order_number'=>'required|string','status'=>'required|string']);$o=PhotobookOrder::where('order_number',$d['order_number'])->firstOrFail();if(strtolower($d['status'])==='delivered'){$o->update(['shipping_status'=>'delivered','order_status'=>'completed','production_status'=>'completed','completed_at'=>now()]);}return $this->ok('Webhook JNT diproses',['order_number'=>$o->order_number,'shipping_status'=>$o->shipping_status]);}

    public function uploadPhoto(Request $r)
    {
        $customer = $r->attributes->get('photobook_customer');

        $data = $r->validate([
            'order_number' => 'required|string',
            'photo' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:51200',
        ]);

        $order = PhotobookOrder::where('order_number', $data['order_number'])
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        $file = $r->file('photo');
        abort_if($file->getSize() <= 0, 422, 'File foto tidak valid.');

        $path = $file->store("photobook/orders/{$order->order_number}/photos", 'public');

        $photo = PhotobookOrderPhoto::create([
            'photobook_order_id' => $order->id,
            'original_file' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
        ]);

        return $this->ok('Foto order berhasil diupload', [
            'id' => $photo->id,
            'order_number' => $order->order_number,
            'original_file' => $photo->original_file,
            'original_file_url' => asset(Storage::disk('public')->url($photo->original_file)),
            'file_name' => $photo->file_name,
            'file_size' => $photo->file_size,
            'mime_type' => $photo->mime_type,
        ], 201);
    }

    public function saveProject(Request $r, string $orderNumber){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['project_json'=>'required','contributor_design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'nullable|integer|min:1','frame_mapping'=>'nullable','photo_mapping'=>'nullable']);$o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();$payload=is_string($d['project_json'])?$d['project_json']:json_encode($d['project_json']);$project=$o->project()->updateOrCreate(['photobook_order_id'=>$o->id],['design_id'=>$d['contributor_design_id'] ?? $o->contributor_design_id,'project_json'=>$payload,'export_status'=>'pending']);if(isset($d['contributor_design_id'])) $o->update(['contributor_design_id'=>$d['contributor_design_id']]);return $this->ok('Project tersimpan',['project_id'=>$project->id]);}
    public function uploadFinalPdf(Request $r, string $orderNumber){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['final_pdf'=>'required|file|mimes:pdf|max:204800','project_json'=>'nullable','page_count'=>'nullable|integer|min:1']);$o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();$f=$r->file('final_pdf');abort_if($f->getSize() <= 0,422,'File PDF tidak valid.');$relative="photobook/orders/{$o->order_number}/print/final.pdf";Storage::disk('local')->put($relative, file_get_contents($f->getRealPath()));$o->update(['final_pdf_path'=>$relative,'final_pdf_status'=>'uploaded','print_file_ready'=>true,'final_pdf_file_name'=>$f->getClientOriginalName(),'final_pdf_file_size'=>$f->getSize(),'final_pdf_page_count'=>$d['page_count'] ?? null,'final_pdf_uploaded_at'=>Carbon::now()]);$o->project()->updateOrCreate(['photobook_order_id'=>$o->id],['final_pdf'=>$relative,'project_json'=>isset($d['project_json'])?(is_string($d['project_json'])?$d['project_json']:json_encode($d['project_json'])):($o->project?->project_json ?? '{}'),'export_status'=>'uploaded']);return $this->ok('Final PDF berhasil diupload',['final_pdf_status'=>$o->final_pdf_status,'print_file_ready'=>$o->print_file_ready]);}
    public function printFile(Request $r, string $orderNumber){$c=$r->attributes->get('photobook_customer');$o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();return $this->ok('File cetak order',['final_pdf_url'=>$o->final_pdf_path ? route('photobook.orders.download-final-pdf',$o->id) : null,'final_pdf_status'=>$o->final_pdf_status,'print_file_ready'=>$o->print_file_ready,'final_pdf_file_name'=>$o->final_pdf_file_name,'final_pdf_file_size'=>$o->final_pdf_file_size,'final_pdf_page_count'=>$o->final_pdf_page_count,'final_pdf_uploaded_at'=>$o->final_pdf_uploaded_at]);}
}
