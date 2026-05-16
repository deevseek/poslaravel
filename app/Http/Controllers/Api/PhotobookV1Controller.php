<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookOrder;
use App\Models\PhotobookProduct;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotobookV1Controller extends Controller
{
    public function products(){ $items=PhotobookProduct::where('is_active', true)->withCount(['activeDesigns as active_designs_count'])->orderBy('sort_order')->paginate(20); $items->getCollection()->transform(fn($p)=>$this->mapProduct($p)); return $items; }
    public function showProduct($id){ return $this->mapProduct(PhotobookProduct::where('is_active', true)->withCount(['activeDesigns as active_designs_count'])->findOrFail($id)); }
    public function productDesigns($productId){ $product=PhotobookProduct::where('is_active',true)->findOrFail($productId); $designs=$product->designs()->with('contributor:id,name')->wherePivot('is_active',true)->availableForCustomer()->orderBy('photobook_product_designs.sort_order')->get()->map(fn($d)=>['id'=>$d->id,'title'=>$d->title,'category'=>$d->category,'theme'=>$d->theme,'thumbnail_url'=>$d->thumbnail_url,'total_pages'=>$d->total_pages,'size'=>$d->size,'contributor_name'=>$d->contributor?->name,'design_price'=>$d->price,'commission_type'=>$d->commission_type,'idml_available'=>!empty($d->idml_file)]); return response()->json(['product_id'=>$product->id,'data'=>$designs]); }
    public function designs(){ $designs = PhotobookContributorDesign::with('contributor:id,name')->where('status','approved')->where('is_active',true)->whereNotNull('thumbnail')->whereNotNull('idml_file')->latest()->paginate(20);$designs->getCollection()->transform(fn ($d) => $this->mapDesign($d));return $designs; }
    public function showDesign($id){ return $this->mapDesign(PhotobookContributorDesign::with('contributor:id,name')->where('status','approved')->where('is_active',true)->whereNotNull('thumbnail')->whereNotNull('idml_file')->findOrFail($id)); }
    public function downloadIdml($id){ $d=PhotobookContributorDesign::where('status','approved')->where('is_active',true)->whereNotNull('thumbnail')->whereNotNull('idml_file')->findOrFail($id); abort_unless($d->idml_file,404,'IDML not found'); return response()->json(['idml_file_url'=>asset('storage/'.str_replace('public/','',$d->idml_file))]); }
    private function mapDesign(PhotobookContributorDesign $d): array { return ['id'=>$d->id,'title'=>$d->title,'category'=>$d->category,'theme'=>$d->theme,'thumbnail_url'=>$d->thumbnail_url,'idml_file_url'=>$d->idml_file_url,'download_idml_endpoint'=>url("/api/v1/photobook/designs/{$d->id}/download-idml"),'total_pages'=>$d->total_pages,'page_size'=>$d->page_size,'design_schema'=>$d->design_schema,'contributor_name'=>$d->contributor?->name,'description'=>$d->description]; }
    private function mapProduct(PhotobookProduct $p): array { return ['id'=>$p->id,'name'=>$p->name,'category'=>$p->category,'size'=>$p->size,'base_price'=>(float)$p->base_price,'default_pages'=>(int)$p->default_pages,'additional_page_price'=>(float)$p->additional_page_price,'cover_type'=>$p->cover_type,'paper_type'=>$p->paper_type,'production_estimate_days'=>$p->production_estimate_days,'image_url'=>$p->image?asset('storage/'.ltrim(str_replace('public/','',$p->image),'/')):null,'active_designs_count'=>(int)($p->active_designs_count ?? 0)]; }
    public function calculatePrice(Request $r){$d=$r->validate(['product_id'=>'required|exists:photobook_products,id','design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'required|integer|min:1','print_quantity'=>'required|integer|min:1']);$p=PhotobookProduct::findOrFail($d['product_id']);$extra=max(0,$d['page_count']-(int)$p->default_pages);$add=$extra*(float)$p->additional_page_price*(int)$d['print_quantity'];$subtotal=((float)$p->base_price*(int)$d['print_quantity'])+$add;$design=0;if(!empty($d['design_id'])){$design=(float)(PhotobookContributorDesign::find($d['design_id'])->price??0);}return ['base_price'=>(float)$p->base_price,'additional_page_total'=>$add,'design_price'=>$design,'subtotal_print'=>$subtotal,'total_before_shipping'=>$subtotal+$design];}
    public function uploadPhoto(Request $r){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['order_number'=>'required|exists:photobook_orders,order_number','photo'=>'required|file|mimes:jpg,jpeg,png,webp|max:20480']);$o=PhotobookOrder::where('order_number',$d['order_number'])->where('customer_id',$c->id)->firstOrFail();$path=$r->file('photo')->store("public/photobook/{$o->order_number}/photos");$photo=$o->photos()->create(['original_file'=>$path,'file_name'=>$r->file('photo')->getClientOriginalName(),'file_size'=>$r->file('photo')->getSize(),'mime_type'=>$r->file('photo')->getMimeType()]);return response()->json($photo,201);}

    public function saveProject(Request $r, string $orderNumber){
        $c=$r->attributes->get('photobook_customer');
        $d=$r->validate(['project_json'=>'required','contributor_design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'nullable|integer|min:1','frame_mapping'=>'nullable','photo_mapping'=>'nullable']);
        $o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();
        $payload=is_string($d['project_json'])?$d['project_json']:json_encode($d['project_json']);
        $project=$o->project()->updateOrCreate(['photobook_order_id'=>$o->id],[
            'design_id'=>$d['contributor_design_id'] ?? $o->contributor_design_id,
            'project_json'=>$payload,
            'export_status'=>'pending',
        ]);
        if(isset($d['contributor_design_id'])) $o->update(['contributor_design_id'=>$d['contributor_design_id']]);
        return response()->json(['message'=>'Project tersimpan','project_id'=>$project->id]);
    }

    public function uploadFinalPdf(Request $r, string $orderNumber){
        $c=$r->attributes->get('photobook_customer');
        $maxKb=204800;
        $d=$r->validate(['final_pdf'=>"required|file|mimes:pdf|max:{$maxKb}",'project_json'=>'nullable','page_count'=>'nullable|integer|min:1','checksum'=>'nullable|string|max:255','preview_pdf'=>'nullable|file|mimes:pdf|max:51200']);
        $o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();
        $f=$r->file('final_pdf'); abort_if($f->getSize() <= 0,422,'File PDF tidak valid.');
        $relative="photobook/orders/{$o->order_number}/print/final.pdf";
        Storage::disk('local')->put($relative, file_get_contents($f->getRealPath()));
        $pages=$d['page_count'] ?? null;
        $warning=null;
        if($pages && ($o->page_count ?? $o->pages) && (int)$pages !== (int)($o->page_count ?? $o->pages)) $warning='Jumlah halaman PDF berbeda dari order.';
        $o->update(['final_pdf_path'=>$relative,'final_pdf_status'=>'uploaded','print_file_ready'=>true,'final_pdf_file_name'=>$f->getClientOriginalName(),'final_pdf_file_size'=>$f->getSize(),'final_pdf_page_count'=>$pages,'final_pdf_uploaded_at'=>Carbon::now()]);
        $up=['final_pdf'=>$relative,'export_status'=>'uploaded'];
        if(isset($d['project_json'])) $up['project_json']=is_string($d['project_json'])?$d['project_json']:json_encode($d['project_json']);
        if($r->hasFile('preview_pdf')) $up['preview_pdf']=$r->file('preview_pdf')->store("photobook/orders/{$o->order_number}/print",'local');
        $o->project()->updateOrCreate(['photobook_order_id'=>$o->id],$up);
        return response()->json(['message'=>'Final PDF berhasil diupload','final_pdf_status'=>$o->final_pdf_status,'print_file_ready'=>$o->print_file_ready,'warning'=>$warning]);
    }

    public function printFile(Request $r, string $orderNumber){
        $c=$r->attributes->get('photobook_customer');
        $o=PhotobookOrder::where('order_number',$orderNumber)->where('customer_id',$c->id)->firstOrFail();
        return response()->json(['final_pdf_url'=>$o->final_pdf_path ? route('photobook.orders.download-final-pdf',$o->id) : null,'final_pdf_status'=>$o->final_pdf_status,'print_file_ready'=>$o->print_file_ready,'final_pdf_file_name'=>$o->final_pdf_file_name,'final_pdf_file_size'=>$o->final_pdf_file_size,'final_pdf_page_count'=>$o->final_pdf_page_count,'final_pdf_uploaded_at'=>$o->final_pdf_uploaded_at]);
    }
}
